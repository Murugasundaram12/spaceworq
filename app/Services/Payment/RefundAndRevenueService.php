<?php

namespace App\Services\Payment;

use App\Models\Booking;
use App\Models\InventoryReservation;
use App\Models\PaymentTransaction;
use App\Models\Refund;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RefundAndRevenueService
{
    public function __construct(
        private readonly AuditLogService $auditLogService
    ) {}

    /**
     * Authoritative booking revenue metrics across historically settled bookings.
     */
    public function bookingRevenueMetrics(): array
    {
        $grossPaidRevenue = round((float) Booking::query()
            ->whereIn('payment_status', Booking::SETTLED_PAYMENT_STATUSES)
            ->sum('total_amount'), 2);

        $refundsTotal = round((float) Refund::query()
            ->where('status', Refund::STATUS_PROCESSED)
            ->sum('amount'), 2);

        $netRevenue = max(0.00, round($grossPaidRevenue - $refundsTotal, 2));

        $bookingsPaid = Booking::query()
            ->whereIn('payment_status', [
                Booking::PAYMENT_PAID,
                Booking::PAYMENT_PARTIALLY_REFUNDED,
            ])
            ->count();

        return [
            'bookings_paid' => $bookingsPaid,
            'gross_paid_revenue' => $grossPaidRevenue,
            'refunds_total' => $refundsTotal,
            'net_revenue' => $netRevenue,
        ];
    }

    /**
     * Authoritative gateway ledger summary across all historically captured transactions.
     */
    public function paymentLedgerSummary(): array
    {
        $grossCaptured = round((float) PaymentTransaction::query()
            ->whereIn('status', PaymentTransaction::SETTLED_STATUSES)
            ->sum('amount'), 2);

        $refundedAmount = round((float) Refund::query()
            ->where('status', Refund::STATUS_PROCESSED)
            ->sum('amount'), 2);

        $netCollected = max(0.00, round($grossCaptured - $refundedAmount, 2));

        return [
            'gross_captured' => $grossCaptured,
            'refunded_amount' => $refundedAmount,
            'net_collected' => $netCollected,
            'captured_count' => PaymentTransaction::query()
                ->whereIn('status', PaymentTransaction::SETTLED_STATUSES)
                ->count(),
            'failed_count' => PaymentTransaction::query()
                ->where('status', PaymentTransaction::STATUS_FAILED)
                ->count(),
        ];
    }

    /**
     * Refundable balance summary for an individual booking.
     */
    public function bookingRefundSummary(Booking $booking): array
    {
        $settledTx = $booking->paymentTransactions()
            ->whereIn('status', PaymentTransaction::SETTLED_STATUSES)
            ->latest('id')
            ->first();

        $capturedCents = $settledTx
            ? min((int) round((float) $settledTx->amount * 100), (int) round((float) $booking->total_amount * 100))
            : 0;

        $refundedCents = $settledTx
            ? (int) round((float) $booking->refunds()
                ->where('payment_transaction_id', $settledTx->id)
                ->where('status', Refund::STATUS_PROCESSED)
                ->sum('amount') * 100)
            : 0;

        $remainingCents = max(0, $capturedCents - $refundedCents);

        $eligibleStatus = in_array($booking->payment_status, [
            Booking::PAYMENT_PAID,
            Booking::PAYMENT_PARTIALLY_REFUNDED,
        ], true);

        return [
            'captured_amount' => round($capturedCents / 100, 2),
            'refunded_amount' => round($refundedCents / 100, 2),
            'remaining_refundable_amount' => round($remainingCents / 100, 2),
            'is_refundable' => $eligibleStatus && $settledTx !== null && $remainingCents > 0,
        ];
    }

    /**
     * Atomically validate and record a partial or full refund with row-level locking.
     */
    public function recordRefund(Booking $booking, User $admin, array $validated, ?Request $request = null): Refund
    {
        return DB::transaction(function () use ($booking, $admin, $validated, $request): Refund {
            /** @var Booking $lockedBooking */
            $lockedBooking = Booking::query()
                ->whereKey($booking->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! in_array($lockedBooking->payment_status, [
                Booking::PAYMENT_PAID,
                Booking::PAYMENT_PARTIALLY_REFUNDED,
            ], true)) {
                throw ValidationException::withMessages([
                    'payment_status' => ['Only PAID or PARTIALLY_REFUNDED bookings can have a refund recorded.'],
                ]);
            }

            /** @var PaymentTransaction|null $lockedTx */
            $lockedTx = PaymentTransaction::query()
                ->where('booking_id', $lockedBooking->id)
                ->whereIn('status', [
                    PaymentTransaction::STATUS_CAPTURED,
                    PaymentTransaction::STATUS_PARTIALLY_REFUNDED,
                ])
                ->latest('id')
                ->lockForUpdate()
                ->first();

            if (! $lockedTx) {
                throw ValidationException::withMessages([
                    'payment_transaction' => ['No refundable captured payment transaction found for this booking.'],
                ]);
            }

            $alreadyRefunded = (float) Refund::query()
                ->where('payment_transaction_id', $lockedTx->id)
                ->where('status', Refund::STATUS_PROCESSED)
                ->lockForUpdate()
                ->sum('amount');

            $capturedCents = (int) round((float) $lockedTx->amount * 100);
            $bookingTotalCents = (int) round((float) $lockedBooking->total_amount * 100);
            $maxRefundableCents = min($capturedCents, $bookingTotalCents);
            $alreadyRefundedCents = (int) round($alreadyRefunded * 100);
            $remainingCents = max(0, $maxRefundableCents - $alreadyRefundedCents);

            $requestedAmount = round((float) $validated['amount'], 2);
            $requestedCents = (int) round($requestedAmount * 100);

            if ($requestedCents <= 0) {
                throw ValidationException::withMessages([
                    'amount' => ['Refund amount must be greater than zero.'],
                ]);
            }

            if ($remainingCents <= 0) {
                throw ValidationException::withMessages([
                    'amount' => ['This payment has already been fully refunded.'],
                ]);
            }

            if ($requestedCents > $remainingCents) {
                $remainingFormatted = number_format($remainingCents / 100, 2);
                throw ValidationException::withMessages([
                    'amount' => ["Requested refund exceeds remaining refundable balance of ₹{$remainingFormatted}."],
                ]);
            }

            $gatewayRefundId = isset($validated['gateway_refund_id']) && trim((string) $validated['gateway_refund_id']) !== ''
                ? trim((string) $validated['gateway_refund_id'])
                : null;

            if ($gatewayRefundId !== null && Refund::query()->where('gateway_refund_id', $gatewayRefundId)->exists()) {
                throw ValidationException::withMessages([
                    'gateway_refund_id' => ['This gateway refund ID has already been recorded.'],
                ]);
            }

            $lockedBooking->loadMissing('cancellationRecord');

            $refund = Refund::query()->create([
                'booking_id' => $lockedBooking->id,
                'payment_transaction_id' => $lockedTx->id,
                'cancellation_record_id' => $lockedBooking->cancellationRecord?->id,
                'gateway_refund_id' => $gatewayRefundId,
                'amount' => $requestedAmount,
                'status' => Refund::STATUS_PROCESSED,
                'reason' => trim((string) ($validated['reason'] ?? 'Admin processed refund')),
                'processed_at' => now(),
            ]);

            $newTotalRefundedCents = $alreadyRefundedCents + $requestedCents;
            $isFullRefund = $newTotalRefundedCents >= $maxRefundableCents;

            $lockedBooking->forceFill([
                'payment_status' => $isFullRefund
                    ? Booking::PAYMENT_REFUNDED
                    : Booking::PAYMENT_PARTIALLY_REFUNDED,
            ])->save();

            $lockedTx->forceFill([
                'status' => $isFullRefund
                    ? PaymentTransaction::STATUS_REFUNDED
                    : PaymentTransaction::STATUS_PARTIALLY_REFUNDED,
            ])->save();

            // Release held/confirmed inventory only on full refund for non-completed bookings
            // (preserving already Completed historical bookings).
            if ($isFullRefund && $lockedBooking->status !== Booking::STATUS_COMPLETED) {
                InventoryReservation::query()
                    ->where('booking_id', $lockedBooking->id)
                    ->whereIn('status', [
                        InventoryReservation::STATUS_HELD,
                        InventoryReservation::STATUS_CONFIRMED,
                    ])
                    ->lockForUpdate()
                    ->update(['status' => InventoryReservation::STATUS_RELEASED]);

                if ($lockedBooking->status !== Booking::STATUS_CANCELLED) {
                    $lockedBooking->forceFill([
                        'status' => Booking::STATUS_CANCELLED,
                        'cancelled_at' => $lockedBooking->cancelled_at ?? now(),
                    ])->save();
                }
            }

            $this->auditLogService->log('admin.refund_recorded', $admin, $refund, [
                'booking_id' => $lockedBooking->id,
                'booking_reference' => $lockedBooking->booking_reference,
                'payment_transaction_id' => $lockedTx->id,
                'gateway_refund_id' => $gatewayRefundId,
                'amount' => $refund->amount,
                'refund_type' => $isFullRefund ? 'FULL' : 'PARTIAL',
                'total_refunded' => round($newTotalRefundedCents / 100, 2),
                'remaining_refundable' => round(max(0, $maxRefundableCents - $newTotalRefundedCents) / 100, 2),
            ], $lockedBooking->provider_id, $request);

            return $refund;
        });
    }
}

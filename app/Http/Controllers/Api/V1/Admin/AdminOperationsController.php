<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreCouponRequest;
use App\Http\Requests\Admin\UpdateCouponRequest;
use App\Http\Resources\BookingResource;
use App\Http\Resources\PaymentTransactionResource;
use App\Http\Resources\ReserveRequestResource;
use App\Http\Resources\SupportTicketResource;
use App\Http\Resources\UserResource;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\Consultation;
use App\Models\Coupon;
use App\Models\PartnerInquiry;
use App\Models\PaymentTransaction;
use App\Models\Refund;
use App\Models\ReserveRequest;
use App\Models\SupportTicket;
use App\Models\SystemSetting;
use App\Models\User;
use App\Models\WebhookEvent;
use App\Services\Admin\SystemSettingService;
use App\Services\AuditLogService;
use App\Services\Payment\RefundAndRevenueService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

class AdminOperationsController extends Controller
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
        private readonly RefundAndRevenueService $refundAndRevenueService,
        private readonly SystemSettingService $systemSettingService
    ) {
    }

    public function customers(Request $request): JsonResponse
    {
        $perPage = max(1, min(50, (int) $request->integer('per_page', 20)));
        $query = User::query()
            ->where('user_type', User::TYPE_CUSTOMER)
            ->with('customerProfile')
            ->latest('id');

        if ($request->filled('status')) {
            $query->where('status', (string) $request->input('status'));
        }
        if ($request->filled('q')) {
            $term = '%' . strtolower(trim((string) $request->input('q'))) . '%';
            $query->where(function ($q) use ($term): void {
                $q->whereRaw('LOWER(name) LIKE ?', [$term])->orWhereRaw('LOWER(email) LIKE ?', [$term]);
            });
        }

        return UserResource::collection($query->paginate($perPage))->response();
    }

    public function updateCustomerStatus(User $user, Request $request): JsonResponse
    {
        if ($user->user_type !== User::TYPE_CUSTOMER) {
            abort(404, 'Customer account not found.');
        }

        $validated = $request->validate([
            'status' => ['required', 'string', 'in:' . User::STATUS_ACTIVE . ',' . User::STATUS_SUSPENDED . ',' . User::STATUS_INACTIVE],
        ]);

        $user->forceFill(['status' => $validated['status']])->save();

        $this->auditLogService->log('admin.customer_status_updated', $request->user(), $user, [
            'status' => $validated['status'],
        ], null, $request);

        return (new UserResource($user))->response();
    }

    public function bookings(Request $request): JsonResponse
    {
        $perPage = max(1, min(50, (int) $request->integer('per_page', 20)));
        $query = Booking::query()
            ->with(['workspace', 'items', 'paymentTransactions'])
            ->latest('id');

        if ($request->filled('status')) {
            $query->where('status', (string) $request->input('status'));
        }
        if ($request->filled('payment_status')) {
            $query->where('payment_status', (string) $request->input('payment_status'));
        }
        if ($request->filled('provider_id')) {
            $query->where('provider_id', (int) $request->input('provider_id'));
        }

        return BookingResource::collection($query->paginate($perPage))->response();
    }

    public function reserveRequests(Request $request): JsonResponse
    {
        $perPage = max(1, min(50, (int) $request->integer('per_page', 20)));
        $query = ReserveRequest::query()->with(['workspace'])->latest('id');

        if ($request->filled('status')) {
            $query->where('status', (string) $request->input('status'));
        }

        return ReserveRequestResource::collection($query->paginate($perPage))->response();
    }

    public function coupons(Request $request): JsonResponse
    {
        $query = Coupon::query()
            ->when($request->boolean('include_archived'), fn($q) => $q->withTrashed())
            ->withCount('usages')
            ->latest('id');

        return response()->json(['data' => $query->get()]);
    }

    public function storeCoupon(StoreCouponRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $validated['code'] = strtoupper(trim($validated['code']));
        $validated['is_active'] = $request->has('is_active') ? $request->boolean('is_active') : true;
        $coupon = Coupon::query()->create($validated);

        $this->auditLogService->log('admin.coupon_created', $request->user(), $coupon, [
            'code' => $coupon->code,
        ], null, $request);

        return response()->json(['data' => $coupon], 201);
    }

    public function updateCoupon(Coupon $coupon, UpdateCouponRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $validated['code'] = strtoupper(trim($validated['code']));
        if ($request->has('is_active')) {
            $validated['is_active'] = $request->boolean('is_active');
        }
        $coupon->forceFill($validated)->save();

        $this->auditLogService->log('admin.coupon_updated', $request->user(), $coupon, [
            'code' => $coupon->code,
        ], null, $request);

        return response()->json(['data' => $coupon]);
    }

    public function deleteCoupon(Coupon $coupon, Request $request): JsonResponse
    {
        $code = $coupon->code;
        $usageCount = DB::transaction(function () use ($coupon): int {
            $usagesCount = $coupon->usages()->count();
            $coupon->is_active = false;
            $coupon->save();
            $coupon->delete();

            return $usagesCount;
        });

        $this->auditLogService->log('admin.coupon_deleted', $request->user(), $coupon, [
            'code' => $code,
            'archived' => true,
            'usages_preserved' => $usageCount,
        ], null, $request);

        return response()->json([
            'message' => "Coupon [{$code}] archived; historical usage records ({$usageCount}) preserved.",
            'usages_preserved' => $usageCount,
        ]);
    }

    public function payments(Request $request): JsonResponse
    {
        $perPage = max(1, min(50, (int) $request->integer('per_page', 20)));
        $txs = PaymentTransaction::query()->latest('id')->paginate($perPage);

        return PaymentTransactionResource::collection($txs)->response();
    }

    public function webhookEvents(Request $request): JsonResponse
    {
        $perPage = max(1, min(50, (int) $request->integer('per_page', 20)));
        $events = WebhookEvent::query()->latest('id')->paginate($perPage);

        return response()->json($events);
    }

    public function refunds(Request $request): JsonResponse
    {
        $perPage = max(1, min(50, (int) $request->integer('per_page', 20)));

        return response()->json(Refund::query()->with('booking:id,booking_reference')->latest('id')->paginate($perPage));
    }

    public function recordRefund(Booking $booking, Request $request): JsonResponse
    {
        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'gateway_refund_id' => ['nullable', 'string', 'max:120'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $refund = $this->refundAndRevenueService->recordRefund($booking, $request->user(), $validated, $request);

        return response()->json(['data' => $refund], 201);
    }

    public function consultations(Request $request): JsonResponse
    {
        $perPage = max(1, min(50, (int) $request->integer('per_page', 20)));
        $query = Consultation::query()->latest('id');
        if ($request->filled('status')) {
            $query->where('status', (string) $request->input('status'));
        }

        return response()->json($query->paginate($perPage));
    }

    public function updateConsultation(Consultation $consultation, Request $request): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'string', 'in:NEW,CONTACTED,QUALIFIED,CLOSED'],
            'notes' => ['nullable', 'string', 'max:1500'],
        ]);

        $consultation->forceFill(array_merge($validated, [
            'handled_by' => $request->user()->id,
            'handled_at' => now(),
        ]))->save();
        $this->auditLogService->log('admin.consultation_updated', $request->user(), $consultation, $validated, null, $request);

        return response()->json(['data' => $consultation]);
    }

    public function partnerInquiries(Request $request): JsonResponse
    {
        $perPage = max(1, min(50, (int) $request->integer('per_page', 20)));
        $query = PartnerInquiry::query()->latest('id');
        if ($request->filled('status')) {
            $query->where('status', (string) $request->input('status'));
        }
        if ($request->filled('inquiry_type')) {
            $query->where('inquiry_type', (string) $request->input('inquiry_type'));
        }

        return response()->json($query->paginate($perPage));
    }

    public function updatePartnerInquiry(PartnerInquiry $inquiry, Request $request): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'string', 'in:NEW,CONTACTED,ONBOARDING,CLOSED'],
            'admin_notes' => ['nullable', 'string', 'max:1500'],
        ]);

        $inquiry->forceFill(array_merge($validated, [
            'handled_by' => $request->user()->id,
            'handled_at' => now(),
        ]))->save();
        $this->auditLogService->log('admin.partner_inquiry_updated', $request->user(), $inquiry, $validated, null, $request);

        return response()->json(['data' => $inquiry]);
    }

    public function supportTickets(Request $request): JsonResponse
    {
        $perPage = max(1, min(50, (int) $request->integer('per_page', 20)));
        $query = SupportTicket::query()->latest('id');
        if ($request->filled('status')) {
            $query->where('status', (string) $request->input('status'));
        }

        return SupportTicketResource::collection($query->paginate($perPage))->response();
    }

    public function updateSupportTicket(SupportTicket $ticket, Request $request): JsonResponse
    {
        $validated = $request->validate([
            'status' => [
                'required',
                'string',
                'in:' . implode(',', [
                    SupportTicket::STATUS_OPEN,
                    SupportTicket::STATUS_IN_PROGRESS,
                    SupportTicket::STATUS_RESOLVED,
                    SupportTicket::STATUS_CLOSED,
                ])
            ],
            'resolution_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $ticket->forceFill([
            'status' => $validated['status'],
            'resolution_notes' => $validated['resolution_notes'] ?? $ticket->resolution_notes,
            'assigned_admin_id' => $request->user()->id,
        ])->save();

        $this->auditLogService->log('admin.support_ticket_updated', $request->user(), $ticket, [
            'status' => $ticket->status,
        ], null, $request);

        return (new SupportTicketResource($ticket))->response();
    }

    public function settings(): JsonResponse
    {
        return response()->json(['data' => SystemSetting::query()->orderBy('group')->orderBy('key')->get()]);
    }

    public function upsertSetting(Request $request): JsonResponse
    {
        $result = $this->systemSettingService->upsertFromRequest($request);

        return response()->json(['data' => $result]);
    }

    public function roles(): JsonResponse
    {
        return response()->json([
            'data' => Role::query()->with('permissions:id,name')->get(),
        ]);
    }

    public function auditLogs(Request $request): JsonResponse
    {
        $perPage = max(1, min(100, (int) $request->integer('per_page', 30)));
        $query = AuditLog::query()->with(['actor:id,name,email'])->latest('id');

        if ($request->filled('action')) {
            $query->where('action', (string) $request->input('action'));
        }
        if ($request->filled('actor_user_id')) {
            $query->where('actor_user_id', (int) $request->input('actor_user_id'));
        }
        if ($request->filled('provider_id')) {
            $query->where('provider_id', (int) $request->input('provider_id'));
        }

        return response()->json($query->paginate($perPage));
    }
}

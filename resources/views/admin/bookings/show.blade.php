@extends('layouts.adminpanel')

@section('title', $booking->booking_reference . ' — Booking Detail')
@section('portal_mode', 'admin')
@section('active_menu', 'bookings')

@push('styles')
  <link rel="stylesheet" href="{{ asset('vendor-panel/css/workspace-management.css') }}" />
@endpush

@section('content')
  <section class="welcome-banner">
    <div>
      <h1 class="welcome-title">Booking {{ $booking->booking_reference }}</h1>
      <p class="welcome-subtitle">
        Workspace: <strong>{{ $booking->workspace?->name ?? 'Workspace' }}</strong> ·
        Provider: <strong>{{ $booking->provider?->company_name ?? 'Provider' }}</strong>
      </p>
    </div>
    <div class="d-flex flex-wrap gap-2 align-items-center">
      <span class="wm-status-badge {{ $booking->payment_status === \App\Models\Booking::PAYMENT_PAID ? 'wm-status-active' : ($booking->payment_status === \App\Models\Booking::PAYMENT_PARTIALLY_REFUNDED ? 'wm-status-review' : 'wm-status-inactive') }}">
        Payment: {{ $booking->payment_status }}
      </span>
      <span class="wm-status-badge {{ in_array($booking->status, [\App\Models\Booking::STATUS_UPCOMING, \App\Models\Booking::STATUS_ACTIVE, \App\Models\Booking::STATUS_COMPLETED], true) ? 'wm-status-active' : 'wm-status-inactive' }}">
        Status: {{ $booking->status }}
      </span>
      <a href="{{ route('admin.bookings.index') }}" class="btn btn-sm btn-outline-secondary">Back to Bookings</a>
    </div>
  </section>

  <div class="row g-4">
    <div class="col-12 col-lg-7">
      <div class="surface-card mb-4">
        <h2 class="section-card-title">Reservation &amp; Pricing Breakdown</h2>
        <ul class="overview-list">
          <li class="overview-row">
            <span class="overview-key">Booking Date &amp; Slot</span>
            <span class="fw-semibold">{{ optional($booking->booking_date)->format('M d, Y') }} · {{ ucfirst($booking->slot ?? 'fullday') }}</span>
          </li>
          <li class="overview-row">
            <span class="overview-key">Seat Count</span>
            <span>{{ $booking->seat_count }} {{ $booking->seat_count === 1 ? 'Seat' : 'Seats' }}</span>
          </li>
          <li class="overview-row">
            <span class="overview-key">Unit Price</span>
            <span>₹{{ number_format((float) $booking->unit_price, 2) }}</span>
          </li>
          <li class="overview-row">
            <span class="overview-key">Subtotal</span>
            <span>₹{{ number_format((float) $booking->subtotal_amount, 2) }}</span>
          </li>
          @if ((float) $booking->discount_amount > 0 || $booking->coupon_code)
            <li class="overview-row">
              <span class="overview-key">Coupon Discount ({{ $booking->coupon_code ?: 'Applied' }})</span>
              <span class="text-success">-₹{{ number_format((float) $booking->discount_amount, 2) }}</span>
            </li>
          @endif
          <li class="overview-row">
            <span class="overview-key">Tax ({{ number_format((float) $booking->tax_rate, 2) }}%)</span>
            <span>₹{{ number_format((float) $booking->tax_amount, 2) }}</span>
          </li>
          <li class="overview-row">
            <span class="overview-key fw-bold">Total Amount</span>
            <span class="fw-bold fs-6">₹{{ number_format((float) $booking->total_amount, 2) }} {{ $booking->currency ?: 'INR' }}</span>
          </li>
        </ul>
      </div>

      <div class="surface-card mb-4">
        <h2 class="section-card-title">Payment Transactions ({{ $booking->paymentTransactions->count() }})</h2>
        @if ($booking->paymentTransactions->isEmpty())
          <p class="text-muted small mb-0">No gateway payment transactions initiated yet.</p>
        @else
          <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
              <thead>
                <tr>
                  <th>Order ID</th>
                  <th>Payment ID</th>
                  <th>Amount</th>
                  <th>Status</th>
                  <th>Verified</th>
                </tr>
              </thead>
              <tbody>
                @foreach ($booking->paymentTransactions as $tx)
                  <tr>
                    <td class="font-monospace small">{{ $tx->gateway_order_id ?: '—' }}</td>
                    <td class="font-monospace small fw-semibold">{{ $tx->gateway_payment_id ?: '—' }}</td>
                    <td>₹{{ number_format((float) $tx->amount, 2) }}</td>
                    <td>
                      <span class="wm-status-badge {{ $tx->status === 'CAPTURED' ? 'wm-status-active' : ($tx->status === 'PARTIALLY_REFUNDED' ? 'wm-status-review' : 'wm-status-inactive') }}">{{ $tx->status }}</span>
                    </td>
                    <td class="small text-muted">{{ optional($tx->verified_at)->format('M d, Y H:i') ?: '—' }}</td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>
        @endif
      </div>

      @if ($booking->refunds->isNotEmpty())
        <div class="surface-card">
          <h2 class="section-card-title">Recorded Refunds ({{ $booking->refunds->count() }})</h2>
          <ul class="workspace-list">
            @foreach ($booking->refunds as $rf)
              <li class="workspace-list-item">
                <div>
                  <div class="workspace-name">₹{{ number_format((float) $rf->amount, 2) }} ({{ $rf->status }})</div>
                  <div class="small text-muted">{{ $rf->reason }} · {{ $rf->gateway_refund_id ?: 'Manual Ref' }}</div>
                </div>
                <span class="small text-muted">{{ optional($rf->processed_at)->format('M d, Y H:i') }}</span>
              </li>
            @endforeach
          </ul>
        </div>
      @endif
    </div>

    <div class="col-12 col-lg-5">
      <div class="surface-card mb-4">
        <h2 class="section-card-title">Customer &amp; Contact Info</h2>
        <ul class="overview-list">
          <li class="overview-row">
            <span class="overview-key">Name</span>
            <span class="fw-semibold">
              @if ($booking->customer)
                <a href="{{ route('admin.customers.show', $booking->customer) }}" class="text-decoration-none">{{ $booking->customer->name }}</a>
              @else
                {{ $booking->contact_name ?: '—' }}
              @endif
            </span>
          </li>
          <li class="overview-row">
            <span class="overview-key">Email</span>
            <span>{{ $booking->contact_email ?: $booking->customer?->email ?: '—' }}</span>
          </li>
          <li class="overview-row">
            <span class="overview-key">Phone</span>
            <span>{{ $booking->contact_phone ?: $booking->customer?->mobile ?: '—' }}</span>
          </li>
          @if ($booking->cancellationRecord)
            <li class="overview-row">
              <span class="overview-key text-danger">Cancelled Reason</span>
              <span class="text-danger small">{{ $booking->cancellationRecord->reason ?: 'Cancelled' }}</span>
            </li>
          @endif
        </ul>
      </div>

      <div class="surface-card">
        <h2 class="section-card-title">Record Refund</h2>
        @php
          $__refundCap = (float) ($refundSummary['captured_amount'] ?? $booking->total_amount);
          $__refundedSoFar = (float) ($refundSummary['refunded_amount'] ?? 0);
          $__remainingRefundable = (float) ($refundSummary['remaining_refundable_amount'] ?? 0);
          $__isRefundable = (bool) ($refundSummary['is_refundable'] ?? false);
        @endphp
        @if ($__refundedSoFar > 0)
          <div class="small text-muted mb-3 p-2 bg-light rounded border">
            <div>Captured: <strong>₹{{ number_format($__refundCap, 2) }}</strong></div>
            <div>Already Refunded: <strong class="text-danger">₹{{ number_format($__refundedSoFar, 2) }}</strong></div>
            <div>Remaining Refundable: <strong class="text-success">₹{{ number_format($__remainingRefundable, 2) }}</strong></div>
          </div>
        @endif
        @if (! $__isRefundable)
          <p class="text-muted small mb-0">
            Refund recording is available only for <strong>PAID</strong> or <strong>PARTIALLY_REFUNDED</strong> bookings with remaining balance (current payment status: <strong>{{ $booking->payment_status }}</strong>).
          </p>
        @else
          <form id="adminRecordRefundForm" method="POST" action="{{ route('admin.bookings.refund', $booking) }}">
            @csrf
            <div class="mb-3">
              <label class="form-label small fw-semibold">Refund Amount (INR) * (Max ₹{{ number_format($__remainingRefundable, 2) }})</label>
              <input type="number" step="0.01" min="0.01" max="{{ number_format($__remainingRefundable, 2, '.', '') }}" name="amount" value="{{ old('amount', number_format($__remainingRefundable, 2, '.', '')) }}" class="form-control form-control-sm" required />
            </div>
            <div class="mb-3">
              <label class="form-label small fw-semibold">Gateway Refund ID (Optional)</label>
              <input type="text" name="gateway_refund_id" value="{{ old('gateway_refund_id') }}" class="form-control form-control-sm" maxlength="120" placeholder="rfnd_..." />
            </div>
            <div class="mb-3">
              <label class="form-label small fw-semibold">Refund Reason *</label>
              <textarea name="reason" rows="2" class="form-control form-control-sm" required maxlength="500" placeholder="Customer cancellation / SLA adjustment">{{ old('reason') }}</textarea>
            </div>
            <button type="submit" class="btn btn-danger btn-sm fw-semibold px-3">Process &amp; Record Refund</button>
          </form>
        @endif
      </div>
    </div>
  </div>
@endsection

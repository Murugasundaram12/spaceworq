@extends('layouts.adminpanel')

@section('title', 'Payments & Refunds — Super Admin')
@section('portal_mode', 'admin')
@section('active_menu', 'payments')

@push('styles')
  <link rel="stylesheet" href="{{ asset('vendor-panel/css/workspace-management.css') }}" />
@endpush

@section('content')
  <section class="wm-header-row">
    <div>
      <h1 class="wm-page-title">Payments, Refunds &amp; Webhooks</h1>
      <p class="wm-page-subtitle">Gateway payment transactions, processed refunds, and Razorpay webhook audit events.</p>
    </div>
    <form method="GET" action="{{ route('admin.payments.index') }}" class="d-flex flex-wrap gap-2">
      <input type="text" name="q" value="{{ request('q') }}" class="form-control form-control-sm" style="width:210px;" placeholder="Payment ID, Order ID, Booking Ref" />
      <select name="status" class="form-select form-select-sm" style="width:155px;">
        <option value="">All Statuses</option>
        @foreach (['CAPTURED', 'CREATED', 'PENDING', 'FAILED', 'REFUNDED'] as $st)
          <option value="{{ $st }}" {{ request('status') === $st ? 'selected' : '' }}>{{ $st }}</option>
        @endforeach
      </select>
      <button type="submit" class="btn btn-primary btn-sm px-3">Filter</button>
      @if (request()->hasAny(['q', 'status']))
        <a href="{{ route('admin.payments.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
      @endif
    </form>
  </section>

  <section class="row g-3 mb-4">
    <div class="col-12 col-sm-6 col-xl-3">
      <article class="kpi-card">
        <div class="kpi-card-header">
          <span class="kpi-label">Gross Captured</span>
          <span class="kpi-icon-badge kpi-icon-emerald">₹</span>
        </div>
        <div class="kpi-value">₹{{ number_format((float) ($summary['gross_captured'] ?? 0), 2) }}</div>
        <p class="kpi-caption">{{ $summary['captured_count'] ?? 0 }} captured payments</p>
      </article>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
      <article class="kpi-card">
        <div class="kpi-card-header">
          <span class="kpi-label">Processed Refunds</span>
          <span class="kpi-icon-badge kpi-icon-amber">R</span>
        </div>
        <div class="kpi-value">₹{{ number_format((float) ($summary['refunded_amount'] ?? 0), 2) }}</div>
        <p class="kpi-caption">Recorded customer refunds</p>
      </article>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
      <article class="kpi-card">
        <div class="kpi-card-header">
          <span class="kpi-label">Net Collected</span>
          <span class="kpi-icon-badge kpi-icon-indigo">N</span>
        </div>
        <div class="kpi-value">₹{{ number_format((float) ($summary['net_collected'] ?? 0), 2) }}</div>
        <p class="kpi-caption">{{ $summary['failed_count'] ?? 0 }} failed transactions</p>
      </article>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
      <article class="kpi-card">
        <div class="kpi-card-header">
          <span class="kpi-label">Webhook Events</span>
          <span class="kpi-icon-badge kpi-icon-violet">W</span>
        </div>
        <div class="kpi-value">{{ $summary['webhooks_total'] ?? 0 }}</div>
        <p class="kpi-caption">HMAC verified gateway deliveries</p>
      </article>
    </div>
  </section>

  <section class="wm-table-card mb-4">
    <div class="p-3 border-bottom fw-bold">Payment Transactions Ledger</div>
    <div class="wm-table-scroll">
      <table class="wm-table">
        <thead>
          <tr>
            <th>Booking</th>
            <th>Customer</th>
            <th>Gateway Order ID</th>
            <th>Gateway Payment ID</th>
            <th>Amount</th>
            <th>Status</th>
            <th>Verified At</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($transactions as $tx)
            <tr>
              <td>
                @if ($tx->booking)
                  <a href="{{ route('admin.bookings.show', $tx->booking) }}" class="fw-semibold text-decoration-none">{{ $tx->booking->booking_reference }}</a>
                  <div class="small text-muted">{{ $tx->booking->workspace?->name ?? '' }}</div>
                @else
                  <span class="text-muted">—</span>
                @endif
              </td>
              <td>
                <div>{{ $tx->customer?->name ?: '—' }}</div>
                <div class="small text-muted">{{ $tx->customer?->email ?: '' }}</div>
              </td>
              <td class="font-monospace small">{{ $tx->gateway_order_id ?: '—' }}</td>
              <td class="font-monospace small fw-semibold">{{ $tx->gateway_payment_id ?: '—' }}</td>
              <td class="fw-semibold">₹{{ number_format((float) $tx->amount, 2) }}</td>
              <td>
                <span class="wm-status-badge {{ $tx->status === 'CAPTURED' ? 'wm-status-active' : 'wm-status-inactive' }}">{{ $tx->status }}</span>
              </td>
              <td class="small text-muted">{{ optional($tx->verified_at)->format('M d, Y H:i') ?: optional($tx->created_at)->format('M d, Y H:i') }}</td>
            </tr>
          @empty
            <tr>
              <td colspan="7" class="text-center py-4 text-muted">No payment transactions matched your filters.</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
    <div class="p-3">{{ $transactions->withQueryString()->links() }}</div>
  </section>

  <div class="row g-4">
    <div class="col-12 col-lg-6">
      <div class="surface-card">
        <h2 class="section-card-title">Recent Refunds ({{ $refunds->count() }})</h2>
        @if ($refunds->isEmpty())
          <p class="text-muted small mb-0">No refunds recorded yet.</p>
        @else
          <ul class="workspace-list">
            @foreach ($refunds as $rf)
              <li class="workspace-list-item">
                <div>
                  <div class="workspace-name">
                    @if ($rf->booking)
                      <a href="{{ route('admin.bookings.show', $rf->booking) }}" class="text-decoration-none">{{ $rf->booking->booking_reference }}</a>
                    @else
                      Booking #{{ $rf->booking_id }}
                    @endif
                    · ₹{{ number_format((float) $rf->amount, 2) }}
                  </div>
                  <div class="small text-muted">{{ $rf->reason }} · {{ $rf->gateway_refund_id ?: ($rf->paymentTransaction?->gateway_payment_id ?: 'Manual') }}</div>
                </div>
                <span class="status-pill status-pill-active">{{ $rf->status }}</span>
              </li>
            @endforeach
          </ul>
        @endif
      </div>
    </div>

    <div class="col-12 col-lg-6">
      <div class="surface-card">
        <h2 class="section-card-title">Recent Gateway Webhooks ({{ $webhookEvents->count() }})</h2>
        @if ($webhookEvents->isEmpty())
          <p class="text-muted small mb-0">No webhook deliveries logged yet.</p>
        @else
          <ul class="workspace-list">
            @foreach ($webhookEvents as $ev)
              <li class="workspace-list-item">
                <div>
                  <div class="workspace-name">{{ $ev->event_type }} <span class="small text-muted font-monospace">({{ $ev->event_id }})</span></div>
                  <div class="small text-muted">{{ strtoupper($ev->gateway) }} · {{ optional($ev->processed_at ?? $ev->created_at)->format('M d, Y H:i') }}</div>
                </div>
                <span class="status-pill {{ $ev->status === 'PROCESSED' ? 'status-pill-active' : 'status-pill-inactive' }}">{{ $ev->status }}</span>
              </li>
            @endforeach
          </ul>
        @endif
      </div>
    </div>
  </div>
@endsection

@extends('layouts.adminpanel')

@section('title', 'Instant Bookings — Super Admin')
@section('portal_mode', 'admin')
@section('active_menu', 'bookings')

@push('styles')
  <link rel="stylesheet" href="{{ asset('vendor-panel/css/workspace-management.css') }}" />
@endpush

@section('content')
  <section class="wm-header-row">
    <div>
      <h1 class="wm-page-title">Instant Bookings</h1>
      <p class="wm-page-subtitle">Platform-wide instant bookings across all vendors and customers.</p>
    </div>
    <form method="GET" action="{{ route('admin.bookings.index') }}" class="d-flex flex-wrap gap-2">
      <input type="text" name="q" value="{{ request('q') }}" class="form-control form-control-sm" style="width:210px;" placeholder="Ref, customer or workspace" />
      <select name="provider_id" class="form-select form-select-sm" style="width:155px;">
        <option value="">All Providers</option>
        @foreach ($providers as $p)
          <option value="{{ $p->id }}" {{ (string) request('provider_id') === (string) $p->id ? 'selected' : '' }}>{{ $p->company_name }}</option>
        @endforeach
      </select>
      <select name="payment_status" class="form-select form-select-sm" style="width:130px;">
        <option value="">All Payments</option>
        @foreach ([\App\Models\Booking::PAYMENT_PAID, \App\Models\Booking::PAYMENT_PARTIALLY_REFUNDED, \App\Models\Booking::PAYMENT_PENDING, \App\Models\Booking::PAYMENT_UNPAID, \App\Models\Booking::PAYMENT_FAILED, \App\Models\Booking::PAYMENT_REFUNDED] as $ps)
          <option value="{{ $ps }}" {{ request('payment_status') === $ps ? 'selected' : '' }}>{{ $ps }}</option>
        @endforeach
      </select>
      <select name="status" class="form-select form-select-sm" style="width:140px;">
        <option value="">All Statuses</option>
        @foreach (array_merge([\App\Models\Booking::STATUS_PENDING_PAYMENT], \App\Models\Booking::PROVIDER_STATUSES) as $st)
          <option value="{{ $st }}" {{ request('status') === $st ? 'selected' : '' }}>{{ $st }}</option>
        @endforeach
      </select>
      <input type="date" name="from_date" value="{{ request('from_date') }}" class="form-control form-control-sm" style="width:135px;" title="From booking date" />
      <input type="date" name="to_date" value="{{ request('to_date') }}" class="form-control form-control-sm" style="width:135px;" title="To booking date" />
      <button type="submit" class="btn btn-primary btn-sm px-3">Filter</button>
      @if (request()->hasAny(['q', 'provider_id', 'payment_status', 'status', 'from_date', 'to_date']))
        <a href="{{ route('admin.bookings.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
      @endif
    </form>
  </section>

  <section class="wm-table-card">
    <div class="wm-table-scroll">
      <table class="wm-table">
        <thead>
          <tr>
            <th>Booking Ref</th>
            <th>Customer</th>
            <th>Provider &amp; Workspace</th>
            <th>Date &amp; Slot</th>
            <th>Seats</th>
            <th>Amount</th>
            <th>Payment</th>
            <th>Status</th>
            <th class="text-end">Action</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($bookings as $booking)
            @php
              $__capTx = $booking->paymentTransactions?->firstWhere('status', 'CAPTURED') ?? $booking->paymentTransactions?->first();
            @endphp
            <tr>
              <td>
                <div class="fw-semibold">
                  <a href="{{ route('admin.bookings.show', $booking) }}" class="text-decoration-none text-dark">{{ $booking->booking_reference }}</a>
                </div>
                <div class="small text-muted">{{ optional($booking->created_at)->format('M d, Y H:i') }}</div>
              </td>
              <td>
                <div class="fw-semibold">{{ $booking->customer?->name ?? $booking->contact_name ?? 'Customer' }}</div>
                <div class="small text-muted">{{ $booking->customer?->email ?? $booking->contact_email ?? '—' }}</div>
                <div class="small text-muted">{{ $booking->customer?->mobile ?? $booking->contact_phone ?? '' }}</div>
              </td>
              <td>
                <div class="fw-semibold">{{ $booking->workspace?->name ?? 'Workspace' }}</div>
                <div class="small text-muted">{{ $booking->provider?->company_name ?? 'Provider' }}</div>
              </td>
              <td>
                <div>{{ optional($booking->booking_date)->format('M d, Y') ?? '—' }}</div>
                <div class="small text-muted">{{ ucfirst($booking->slot ?? 'fullday') }}</div>
              </td>
              <td>{{ $booking->seat_count }}</td>
              <td>
                <div class="fw-semibold">₹{{ number_format((float) $booking->total_amount, 2) }}</div>
                @if ((float) $booking->discount_amount > 0)
                  <div class="small text-success">Disc: -₹{{ number_format((float) $booking->discount_amount, 2) }}</div>
                @endif
              </td>
              <td>
                <span class="wm-status-badge {{ $booking->payment_status === \App\Models\Booking::PAYMENT_PAID ? 'wm-status-active' : ($booking->payment_status === \App\Models\Booking::PAYMENT_PARTIALLY_REFUNDED ? 'wm-status-review' : 'wm-status-inactive') }}">
                  {{ $booking->payment_status }}
                </span>
                @if ($__capTx?->gateway_payment_id)
                  <div class="small text-muted font-monospace mt-1" style="font-size:11px;">{{ $__capTx->gateway_payment_id }}</div>
                @endif
              </td>
              <td>
                <span class="wm-status-badge {{ in_array($booking->status, [\App\Models\Booking::STATUS_UPCOMING, \App\Models\Booking::STATUS_ACTIVE, \App\Models\Booking::STATUS_COMPLETED], true) ? 'wm-status-active' : 'wm-status-inactive' }}">
                  {{ $booking->status }}
                </span>
              </td>
              <td class="text-end">
                <a href="{{ route('admin.bookings.show', $booking) }}" class="btn btn-sm btn-outline-primary">Inspect</a>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="9" class="text-center py-4 text-muted">No instant bookings found.</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
    <div class="p-3">
      {{ $bookings->withQueryString()->links() }}
    </div>
  </section>
@endsection

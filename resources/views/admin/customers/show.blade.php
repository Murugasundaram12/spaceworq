@extends('layouts.adminpanel')

@section('title', $customer->name . ' — Customer Profile')
@section('portal_mode', 'admin')
@section('active_menu', 'customers')

@push('styles')
  <link rel="stylesheet" href="{{ asset('vendor-panel/css/workspace-management.css') }}" />
@endpush

@section('content')
  <section class="welcome-banner">
    <div>
      <h1 class="welcome-title">{{ trim(($customer->first_name ?? '') . ' ' . ($customer->last_name ?? '')) ?: $customer->name }}</h1>
      <p class="welcome-subtitle">{{ $customer->email }} · {{ $customer->mobile ?: 'No mobile' }}</p>
    </div>
    <div class="d-flex flex-wrap gap-2 align-items-center">
      <span class="wm-status-badge {{ $customer->status === \App\Models\User::STATUS_ACTIVE ? 'wm-status-active' : 'wm-status-inactive' }}">
        {{ $customer->status }}
      </span>
      <a href="{{ route('admin.customers.index') }}" class="btn btn-sm btn-outline-secondary">Back to Customers</a>
    </div>
  </section>

  <div class="row g-4">
    <div class="col-12 col-lg-4">
      <div class="surface-card mb-4">
        <h2 class="section-card-title">Billing &amp; Account Profile</h2>
        <ul class="overview-list mb-3">
          <li class="overview-row">
            <span class="overview-key">Company Name</span>
            <span class="fw-semibold">{{ $customer->customerProfile?->company_name ?: '—' }}</span>
          </li>
          <li class="overview-row">
            <span class="overview-key">GSTIN</span>
            <span>{{ $customer->customerProfile?->gstin ?: '—' }}</span>
          </li>
          <li class="overview-row">
            <span class="overview-key">Preferred City</span>
            <span>{{ $customer->customerProfile?->preferredCity?->name ?: '—' }}</span>
          </li>
          <li class="overview-row">
            <span class="overview-key">Billing Address</span>
            <span class="text-end" style="max-width:200px;">{{ $customer->customerProfile?->billing_address ?: '—' }}</span>
          </li>
          <li class="overview-row">
            <span class="overview-key">Joined</span>
            <span>{{ optional($customer->created_at)->format('M d, Y') }}</span>
          </li>
        </ul>

        <form method="POST" action="{{ route('admin.customers.status', $customer) }}" class="d-flex gap-2">
          @csrf
          @method('PATCH')
          <select name="status" class="form-select form-select-sm">
            @foreach ([\App\Models\User::STATUS_ACTIVE, \App\Models\User::STATUS_SUSPENDED, \App\Models\User::STATUS_INACTIVE] as $st)
              <option value="{{ $st }}" {{ $customer->status === $st ? 'selected' : '' }}>{{ $st }}</option>
            @endforeach
          </select>
          <button type="submit" class="btn btn-sm btn-primary fw-semibold">Update</button>
        </form>
      </div>

      <div class="surface-card">
        <h2 class="section-card-title">Support Tickets ({{ $supportTickets->count() }})</h2>
        @if ($supportTickets->isEmpty())
          <p class="text-muted small mb-0">No support tickets submitted.</p>
        @else
          <ul class="workspace-list">
            @foreach ($supportTickets as $tk)
              <li class="workspace-list-item">
                <div>
                  <div class="workspace-name">{{ $tk->subject }}</div>
                  <div class="small text-muted">{{ $tk->ticket_code }}</div>
                </div>
                <span class="status-pill {{ $tk->status === 'OPEN' ? 'status-pill-inactive' : 'status-pill-active' }}">{{ $tk->status }}</span>
              </li>
            @endforeach
          </ul>
        @endif
      </div>
    </div>

    <div class="col-12 col-lg-8">
      <div class="surface-card mb-4">
        <h2 class="section-card-title">Instant Bookings ({{ $bookings->count() }})</h2>
        @if ($bookings->isEmpty())
          <p class="text-muted small mb-0">No instant bookings placed yet.</p>
        @else
          <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
              <thead>
                <tr>
                  <th>Ref</th>
                  <th>Workspace</th>
                  <th>Date</th>
                  <th>Total</th>
                  <th>Payment</th>
                  <th>Status</th>
                </tr>
              </thead>
              <tbody>
                @foreach ($bookings as $bk)
                  <tr>
                    <td><a href="{{ route('admin.bookings.show', $bk) }}" class="fw-semibold text-decoration-none">{{ $bk->booking_reference }}</a></td>
                    <td>{{ $bk->workspace?->name ?? 'Workspace' }}</td>
                    <td>{{ optional($bk->booking_date)->format('M d, Y') }}</td>
                    <td>₹{{ number_format((float) $bk->total_amount, 2) }}</td>
                    <td>{{ $bk->payment_status }}</td>
                    <td>{{ $bk->status }}</td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>
        @endif
      </div>

      <div class="surface-card">
        <h2 class="section-card-title">Reserve Requests ({{ $reserveRequests->count() }})</h2>
        @if ($reserveRequests->isEmpty())
          <p class="text-muted small mb-0">No reserve requests submitted yet.</p>
        @else
          <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
              <thead>
                <tr>
                  <th>Code</th>
                  <th>Workspace</th>
                  <th>Move-in</th>
                  <th>Seats</th>
                  <th>Status</th>
                </tr>
              </thead>
              <tbody>
                @foreach ($reserveRequests as $rr)
                  <tr>
                    <td class="fw-semibold">{{ $rr->request_code }}</td>
                    <td>{{ $rr->workspace?->name ?? 'Workspace' }}</td>
                    <td>{{ optional($rr->move_in_date)->format('M d, Y') ?: '—' }}</td>
                    <td>{{ $rr->requested_seats ?: '—' }}</td>
                    <td>{{ $rr->status }}</td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>
        @endif
      </div>
    </div>
  </div>
@endsection

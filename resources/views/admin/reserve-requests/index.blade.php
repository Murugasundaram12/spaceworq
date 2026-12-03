@extends('layouts.adminpanel')

@section('title', 'Reserve Requests — Super Admin')
@section('portal_mode', 'admin')
@section('active_menu', 'reserve-requests')

@push('styles')
  <link rel="stylesheet" href="{{ asset('vendor-panel/css/workspace-management.css') }}" />
@endpush

@section('content')
  <section class="wm-header-row">
    <div>
      <h1 class="wm-page-title">Reserve Requests</h1>
      <p class="wm-page-subtitle">All long-term and custom workspace reservation requests across vendors.</p>
    </div>
    <form method="GET" action="{{ route('admin.reserve-requests.index') }}" class="d-flex flex-wrap gap-2">
      <input type="text" name="q" value="{{ request('q') }}" class="form-control form-control-sm" style="width:185px;" placeholder="Code, customer or workspace" />
      <select name="provider_id" class="form-select form-select-sm" style="width:160px;">
        <option value="">All Providers</option>
        @foreach ($providers as $p)
          <option value="{{ $p->id }}" {{ (string) request('provider_id') === (string) $p->id ? 'selected' : '' }}>{{ $p->company_name }}</option>
        @endforeach
      </select>
      <select name="status" class="form-select form-select-sm" style="width:140px;">
        <option value="">All Statuses</option>
        @foreach (\App\Models\ReserveRequest::STATUSES as $st)
          <option value="{{ $st }}" {{ request('status') === $st ? 'selected' : '' }}>{{ $st }}</option>
        @endforeach
      </select>
      <input type="date" name="from_date" value="{{ request('from_date') }}" class="form-control form-control-sm" style="width:135px;" title="From date" />
      <input type="date" name="to_date" value="{{ request('to_date') }}" class="form-control form-control-sm" style="width:135px;" title="To date" />
      <button type="submit" class="btn btn-primary btn-sm px-3">Filter</button>
      @if (request()->hasAny(['q', 'provider_id', 'status', 'from_date', 'to_date']))
        <a href="{{ route('admin.reserve-requests.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
      @endif
    </form>
  </section>

  <section class="wm-table-card">
    <div class="wm-table-scroll">
      <table class="wm-table">
        <thead>
          <tr>
            <th>Request Code</th>
            <th>Customer</th>
            <th>Vendor &amp; Workspace</th>
            <th>Move-in &amp; Seats</th>
            <th>Assigned Staff</th>
            <th>Remarks</th>
            <th>Status</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($reserveRequests as $rr)
            <tr>
              <td>
                <div class="fw-semibold">{{ $rr->request_code }}</div>
                <div class="small text-muted">{{ optional($rr->created_at)->format('M d, Y H:i') }}</div>
              </td>
              <td>
                <div class="fw-semibold">{{ $rr->customer?->name ?? 'Customer' }}</div>
                <div class="small text-muted">{{ $rr->customer?->email ?? '—' }}</div>
                <div class="small text-muted">{{ $rr->customer?->mobile ?? '' }}</div>
              </td>
              <td>
                <div class="fw-semibold">{{ $rr->workspace?->name ?? 'Workspace' }}</div>
                <div class="small text-muted">{{ $rr->provider?->company_name ?? 'Vendor' }}</div>
              </td>
              <td>
                <div>{{ optional($rr->move_in_date)->format('M d, Y') ?? '—' }}</div>
                <div class="small text-muted">{{ $rr->requested_seats ? $rr->requested_seats . ' Seats' : '—' }}</div>
              </td>
              <td class="small">{{ $rr->assignedStaff?->user?->name ?? 'Unassigned' }}</td>
              <td class="small text-muted">{{ $rr->remarks ?: '—' }}</td>
              <td>
                <span class="wm-status-badge {{ in_array($rr->status, ['Completed', 'Open'], true) ? 'wm-status-active' : 'wm-status-inactive' }}">
                  {{ $rr->status }}
                </span>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="7" class="text-center py-4 text-muted">No reserve requests found.</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
    <div class="p-3">
      {{ $reserveRequests->withQueryString()->links() }}
    </div>
  </section>
@endsection

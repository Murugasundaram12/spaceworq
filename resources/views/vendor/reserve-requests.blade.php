@extends('layouts.adminpanel')

@section('title', 'Reserve Requests — Partner Panel')
@section('portal_mode', 'vendor')
@section('active_menu', 'reserve-requests')

@push('styles')
  <link rel="stylesheet" href="{{ asset('vendor-panel/css/reserve-requests.css') }}" />
@endpush

@section('content')
  <!-- Hero Banner Card -->
  <section class="rr-hero-banner" aria-label="Reserve Requests header">
    <div>
      <h1 class="rr-hero-title">Reserve Requests</h1>
      <p class="rr-hero-subtitle">
        Provider admin can review and move each request directly to any status.
      </p>
    </div>

    <div class="rr-hero-filters">
      <!-- Provider Workspace Dropdown -->
      <div class="workspace-filter-wrap rr-workspace-dropdown" id="rrWorkspaceDropdown">
        <span class="workspace-filter-label" id="rrWorkspaceLabel">Provider Workspace</span>
        <button
          type="button"
          id="rrWorkspaceToggle"
          class="workspace-filter-trigger"
          aria-haspopup="listbox"
          aria-expanded="false"
          aria-labelledby="rrWorkspaceLabel rrWorkspaceValue"
        >
          <span id="rrWorkspaceValue">All Workspaces</span>
          <svg class="workspace-filter-caret" width="12" height="12" viewBox="0 0 12 12" fill="currentColor" aria-hidden="true">
            <path d="M2.5 4.25L6 8l3.5-3.75H2.5z"></path>
          </svg>
        </button>
        <ul id="rrWorkspaceMenu" class="workspace-filter-menu" role="listbox" aria-labelledby="rrWorkspaceLabel">
          <li role="option" class="workspace-filter-option active" data-value="all" aria-selected="true" tabindex="0">All Workspaces</li>
          @foreach ($workspaces as $ws)
            <li role="option" class="workspace-filter-option" data-value="ws-{{ $ws->id }}" aria-selected="false" tabindex="0">
              {{ $ws->name }}
            </li>
          @endforeach
        </ul>
      </div>

      <!-- Status Dropdown -->
      <div class="workspace-filter-wrap rr-status-dropdown" id="rrStatusDropdown">
        <span class="workspace-filter-label" id="rrStatusLabel">Status</span>
        <button
          type="button"
          id="rrStatusToggle"
          class="workspace-filter-trigger"
          aria-haspopup="listbox"
          aria-expanded="false"
          aria-labelledby="rrStatusLabel rrStatusValue"
        >
          <span id="rrStatusValue">All Statuses</span>
          <svg class="workspace-filter-caret" width="12" height="12" viewBox="0 0 12 12" fill="currentColor" aria-hidden="true">
            <path d="M2.5 4.25L6 8l3.5-3.75H2.5z"></path>
          </svg>
        </button>
        <ul id="rrStatusMenu" class="workspace-filter-menu" role="listbox" aria-labelledby="rrStatusLabel">
          <li role="option" class="workspace-filter-option active" data-value="all" aria-selected="true" tabindex="0">All Statuses</li>
          @foreach (\App\Models\ReserveRequest::STATUSES as $st)
            <li role="option" class="workspace-filter-option" data-value="{{ $st }}" aria-selected="false" tabindex="0">{{ $st }}</li>
          @endforeach
        </ul>
      </div>
    </div>
  </section>

  <!-- Inline Action Feedback Toast -->
  <div id="rrToastBanner" class="rr-inline-toast" role="status" aria-live="polite">
    <span id="rrToastText"></span>
    <button type="button" id="closeRrToastBtn" class="btn-close btn-sm" aria-label="Dismiss"></button>
  </div>

  <!-- Status Summary Pill Bar -->
  <section id="rrStatusStrip" class="rr-status-strip" aria-label="Filter reserve requests by status">
    <button type="button" class="rr-status-pill rr-pill-total active" data-status="all" aria-pressed="true">
      <span>Total</span>
      <span class="rr-pill-count" data-count-status="all">0</span>
    </button>
    <button type="button" class="rr-status-pill rr-pill-open" data-status="Open" aria-pressed="false">
      <span>Open</span>
      <span class="rr-pill-count" data-count-status="Open">0</span>
    </button>
    <button type="button" class="rr-status-pill rr-pill-progress" data-status="In Progress" aria-pressed="false">
      <span>In Progress</span>
      <span class="rr-pill-count" data-count-status="In Progress">0</span>
    </button>
    <button type="button" class="rr-status-pill rr-pill-review" data-status="Review" aria-pressed="false">
      <span>Review</span>
      <span class="rr-pill-count" data-count-status="Review">0</span>
    </button>
    <button type="button" class="rr-status-pill rr-pill-discussion" data-status="Discussion" aria-pressed="false">
      <span>Discussion</span>
      <span class="rr-pill-count" data-count-status="Discussion">0</span>
    </button>
    <button type="button" class="rr-status-pill rr-pill-completed" data-status="Completed" aria-pressed="false">
      <span>Completed</span>
      <span class="rr-pill-count" data-count-status="Completed">0</span>
    </button>
    <button type="button" class="rr-status-pill rr-pill-cancelled" data-status="Cancelled" aria-pressed="false">
      <span>Cancelled</span>
      <span class="rr-pill-count" data-count-status="Cancelled">0</span>
    </button>
    <button type="button" class="rr-status-pill rr-pill-rejected" data-status="Rejected" aria-pressed="false">
      <span>Rejected</span>
      <span class="rr-pill-count" data-count-status="Rejected">0</span>
    </button>
  </section>

  <!-- Reserve Requests Table Card -->
  <section class="rr-table-card" aria-label="Reserve Requests table">
    <div class="rr-table-scroll">
      <table class="rr-table">
        <thead>
          <tr>
            <th scope="col">Request<br />ID</th>
            <th scope="col">Requester</th>
            <th scope="col">Workspace</th>
            <th scope="col">Request</th>
            <th scope="col">Reminders</th>
            <th scope="col">Current<br />Status</th>
            <th scope="col">Remarks</th>
            <th scope="col">Assigned<br />To</th>
            <th scope="col">Move<br />To</th>
            <th scope="col">Updated</th>
          </tr>
        </thead>
        <tbody id="reserveRequestsBody">
          <tr>
            <td colspan="10" class="rr-empty-cell">Loading reserve requests...</td>
          </tr>
        </tbody>
      </table>
    </div>
  </section>
@endsection

@push('scripts')
  @php
    $__rrRows = $reserveRequests->map(function ($r) {
      return [
        'id' => $r->id,
        'requestCode' => $r->request_code,
        'workspaceKey' => 'ws-' . $r->workspace_id,
        'workspaceName' => $r->workspace?->name ?? 'Workspace',
        'requesterName' => $r->customer?->name ?? 'Customer',
        'requesterEmail' => $r->customer?->email ?? '',
        'requesterMobile' => $r->customer?->mobile ?? '',
        'requestedSeats' => (int) ($r->requested_seats ?? 1),
        'moveInDate' => optional($r->move_in_date)->format('Y-m-d') ?? '',
        'summary' => $r->request_summary ?? '',
        'reminders' => (int) ($r->reminders_count ?? 0),
        'status' => $r->status,
        'remarks' => $r->remarks ?? '',
        'assignedStaffId' => $r->assigned_provider_user_id,
        'assignedStaffName' => $r->assignedStaff?->user?->name ?? 'Unassigned',
        'updatedAt' => optional($r->updated_at)->format('n/j/Y, g:i A') ?? '',
      ];
    })->values();

    $__rrStaff = $staff->map(fn ($s) => [
      'id' => $s->id,
      'name' => $s->user?->name ?? 'Staff #' . $s->id,
    ])->values();

    $__rrBoot = [
      'requests' => $__rrRows,
      'staff' => $__rrStaff,
      'statuses' => \App\Models\ReserveRequest::STATUSES,
      'routes' => [
        'statusTemplate' => route('provider.reserve-requests.status', ['reserveRequest' => '__ID__']),
        'assignTemplate' => route('provider.reserve-requests.assign', ['reserveRequest' => '__ID__']),
      ],
    ];
  @endphp
  <script>
    window.__SW_RESERVE_DATA__ = @json($__rrBoot);
  </script>
  <script src="{{ asset('vendor-panel/js/reserve-requests.js') }}"></script>
@endpush

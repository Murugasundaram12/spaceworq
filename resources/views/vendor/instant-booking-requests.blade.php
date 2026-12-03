@extends('layouts.adminpanel')

@section('title', 'Instant Booking Requests — Partner Panel')
@section('portal_mode', 'vendor')
@section('active_menu', 'instant-bookings')

@push('styles')
  <link rel="stylesheet" href="{{ asset('vendor-panel/css/reserve-requests.css') }}" />
@endpush

@section('content')
  <!-- Hero Banner Card -->
  <section class="rr-hero-banner ibr-hero-banner" aria-label="Instant Booking Requests header">
    <div class="ibr-hero-copy">
      <h1 class="rr-hero-title">Instant Booking<br />Requests</h1>
      <p class="rr-hero-subtitle">
        Provider admin can review pending instant requests and update status after support/payment follow-up.
      </p>
    </div>

    <div class="rr-hero-filters ibr-hero-filters">
      <!-- Reset Past Bookings Button -->
      <button type="button" id="resetPastBookingsBtn" class="btn-reset-past">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <path d="M3 12a9 9 0 1 0 3-6.7L3 8"></path>
          <path d="M3 3v5h5"></path>
        </svg>
        <span>Reset Past Bookings</span>
      </button>

      <!-- Provider Workspace Dropdown -->
      <div class="workspace-filter-wrap rr-workspace-dropdown" id="ibrWorkspaceDropdown">
        <span class="workspace-filter-label" id="ibrWorkspaceLabel">Provider Workspace</span>
        <button
          type="button"
          id="ibrWorkspaceToggle"
          class="workspace-filter-trigger"
          aria-haspopup="listbox"
          aria-expanded="false"
          aria-labelledby="ibrWorkspaceLabel ibrWorkspaceValue"
        >
          <span id="ibrWorkspaceValue">All Workspaces</span>
          <svg class="workspace-filter-caret" width="12" height="12" viewBox="0 0 12 12" fill="currentColor" aria-hidden="true">
            <path d="M2.5 4.25L6 8l3.5-3.75H2.5z"></path>
          </svg>
        </button>
        <ul id="ibrWorkspaceMenu" class="workspace-filter-menu" role="listbox" aria-labelledby="ibrWorkspaceLabel">
          <li role="option" class="workspace-filter-option active" data-value="all" aria-selected="true" tabindex="0">All Workspaces</li>
          @foreach ($workspaces as $ws)
            <li role="option" class="workspace-filter-option" data-value="ws-{{ $ws->id }}" aria-selected="false" tabindex="0">
              {{ $ws->name }}
            </li>
          @endforeach
        </ul>
      </div>

      <!-- Status Dropdown -->
      <div class="workspace-filter-wrap rr-status-dropdown" id="ibrStatusDropdown">
        <span class="workspace-filter-label" id="ibrStatusLabel">Status</span>
        <button
          type="button"
          id="ibrStatusToggle"
          class="workspace-filter-trigger"
          aria-haspopup="listbox"
          aria-expanded="false"
          aria-labelledby="ibrStatusLabel ibrStatusValue"
        >
          <span id="ibrStatusValue">All Statuses</span>
          <svg class="workspace-filter-caret" width="12" height="12" viewBox="0 0 12 12" fill="currentColor" aria-hidden="true">
            <path d="M2.5 4.25L6 8l3.5-3.75H2.5z"></path>
          </svg>
        </button>
        <ul id="ibrStatusMenu" class="workspace-filter-menu" role="listbox" aria-labelledby="ibrStatusLabel">
          <li role="option" class="workspace-filter-option active" data-value="all" aria-selected="true" tabindex="0">All Statuses</li>
          @foreach (\App\Models\Booking::PROVIDER_STATUSES as $st)
            <li role="option" class="workspace-filter-option" data-value="{{ $st }}" aria-selected="false" tabindex="0">{{ $st }}</li>
          @endforeach
        </ul>
      </div>
    </div>
  </section>

  <!-- Reset Feedback Toast -->
  <div id="resetToastBanner" class="rr-inline-toast" role="status" aria-live="polite">
    <span id="resetToastText"></span>
    <button type="button" id="closeResetToastBtn" class="btn-close btn-sm" aria-label="Dismiss"></button>
  </div>

  <!-- Status Summary Pill Bar -->
  <section id="ibrStatusStrip" class="rr-status-strip" aria-label="Filter instant bookings by status">
    <button type="button" class="rr-status-pill rr-pill-total active" data-status="all" aria-pressed="true">
      <span>Total</span>
      <span class="rr-pill-count" data-count-status="all">0</span>
    </button>
    <button type="button" class="rr-status-pill rr-pill-review" data-status="PENDING_PAYMENT" aria-pressed="false">
      <span>Pending Payment</span>
      <span class="rr-pill-count" data-count-status="PENDING_PAYMENT">0</span>
    </button>
    <button type="button" class="rr-status-pill rr-pill-open" data-status="Upcoming" aria-pressed="false">
      <span>Upcoming</span>
      <span class="rr-pill-count" data-count-status="Upcoming">0</span>
    </button>
    <button type="button" class="rr-status-pill rr-pill-progress" data-status="Active" aria-pressed="false">
      <span>Active</span>
      <span class="rr-pill-count" data-count-status="Active">0</span>
    </button>
    <button type="button" class="rr-status-pill rr-pill-progress" data-status="In Progress" aria-pressed="false">
      <span>In Progress</span>
      <span class="rr-pill-count" data-count-status="In Progress">0</span>
    </button>
    <button type="button" class="rr-status-pill rr-pill-review" data-status="Review" aria-pressed="false">
      <span>Review</span>
      <span class="rr-pill-count" data-count-status="Review">0</span>
    </button>
    <button type="button" class="rr-status-pill rr-pill-completed" data-status="Completed" aria-pressed="false">
      <span>Completed</span>
      <span class="rr-pill-count" data-count-status="Completed">0</span>
    </button>
    <button type="button" class="rr-status-pill rr-pill-cancelled" data-status="Cancelled" aria-pressed="false">
      <span>Cancelled</span>
      <span class="rr-pill-count" data-count-status="Cancelled">0</span>
    </button>
  </section>

  <!-- Instant Booking Requests Table Card -->
  <section class="rr-table-card" aria-label="Instant Booking Requests table">
    <div class="rr-table-scroll">
      <table class="rr-table">
        <thead>
          <tr>
            <th scope="col">Request ID</th>
            <th scope="col">Requester</th>
            <th scope="col">Workspace</th>
            <th scope="col">Instant Booking</th>
            <th scope="col">Current Status</th>
            <th scope="col">Remarks</th>
            <th scope="col">Assigned To</th>
            <th scope="col">Move To</th>
            <th scope="col">Updated</th>
          </tr>
        </thead>
        <tbody id="instantBookingBody">
          <tr>
            <td colspan="9" class="rr-empty-cell">Loading instant booking requests...</td>
          </tr>
        </tbody>
      </table>
    </div>
  </section>
@endsection

@push('scripts')
  @php
    $__ibrRows = $bookings->map(function ($b) {
      return [
        'id' => $b->id,
        'bookingRef' => $b->booking_reference,
        'workspaceKey' => 'ws-' . $b->workspace_id,
        'workspaceName' => $b->workspace?->name ?? 'Workspace',
        'requesterName' => $b->contact_name ?: ($b->customer?->name ?? 'Customer'),
        'requesterEmail' => $b->contact_email ?: ($b->customer?->email ?? ''),
        'bookingDate' => optional($b->booking_date)->format('Y-m-d') ?? '',
        'slotType' => $b->slot_type ?? '',
        'seatCount' => (int) ($b->seat_count ?? 1),
        'totalAmount' => (float) ($b->total_amount ?? 0),
        'currency' => $b->currency ?? 'INR',
        'paymentStatus' => $b->payment_status ?? 'UNPAID',
        'status' => $b->status,
        'remarks' => $b->remarks ?? '',
        'assignedStaffId' => $b->assigned_provider_user_id,
        'assignedStaffName' => $b->assignedStaff?->user?->name ?? 'Unassigned',
        'updatedAt' => optional($b->updated_at)->format('n/j/Y, g:i A') ?? '',
      ];
    })->values();

    $__ibrStaff = $staff->map(fn ($s) => [
      'id' => $s->id,
      'name' => $s->user?->name ?? 'Staff #' . $s->id,
    ])->values();

    $__ibrBoot = [
      'bookings' => $__ibrRows,
      'staff' => $__ibrStaff,
      'statuses' => \App\Models\Booking::PROVIDER_STATUSES,
      'routes' => [
        'resetPast' => route('provider.instant-bookings.reset-past'),
        'statusTemplate' => route('provider.instant-bookings.status', ['booking' => '__ID__']),
        'assignTemplate' => route('provider.instant-bookings.assign', ['booking' => '__ID__']),
      ],
    ];
  @endphp
  <script>
    window.__SW_INSTANT_BOOKINGS_DATA__ = @json($__ibrBoot);
  </script>
  <script src="{{ asset('vendor-panel/js/instant-booking-requests.js') }}"></script>
@endpush

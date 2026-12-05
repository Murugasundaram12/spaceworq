@extends('layouts.adminpanel')

@section('title', 'Bookings & Revenue Report — Super Admin')
@section('portal_mode', 'admin')
@section('active_menu', 'admin-reports-bookings')

@push('styles')
  <link rel="stylesheet" href="{{ asset('vendor-panel/css/reports.css') }}" />
@endpush

@section('content')
  <section class="report-shell-card" aria-label="Platform Bookings and Revenue Report">
    <div class="report-header-row">
      <div>
        <h1 class="report-page-title">Platform Report — Bookings &amp; Revenue</h1>
        <p class="report-page-subtitle">
          Cross-provider instant booking volume, status distribution, and revenue CSV export.
        </p>
      </div>
      <span class="report-live-pill">Live platform report</span>
    </div>

    <div class="row g-3 mb-3">
      <div class="col-12 col-md-4">
        <div class="report-kpi-card report-kpi-lavender">
          <div class="report-kpi-label">Filtered Bookings</div>
          <div id="kpiTotalRequests" class="report-kpi-value">0</div>
        </div>
      </div>
      <div class="col-12 col-md-4">
        <div class="report-kpi-card report-kpi-sky">
          <div class="report-kpi-label">Active Workspaces</div>
          <div id="kpiTotalWorkspaces" class="report-kpi-value">0</div>
        </div>
      </div>
      <div class="col-12 col-md-4">
        <div class="report-kpi-card report-kpi-mint">
          <div class="report-kpi-label">Cities Covered</div>
          <div id="kpiTotalLocations" class="report-kpi-value">0</div>
        </div>
      </div>
    </div>

    <div class="row g-3 align-items-start">
      <div class="col-12 col-xl-8">
        <div class="report-filter-box">
          <div class="report-filter-row-top">
            <div class="report-field">
              <label for="reportFromDate" class="report-field-label">From Date</label>
              <input type="date" id="reportFromDate" class="report-input" />
            </div>
            <div class="report-field">
              <label for="reportToDate" class="report-field-label">To Date</label>
              <input type="date" id="reportToDate" class="report-input" />
            </div>
            <div class="report-field">
              <label for="reportStatusFilter" class="report-field-label">Status</label>
              <select id="reportStatusFilter" class="form-select report-select">
                <option value="all" selected>All Statuses</option>
                @foreach (array_merge([\App\Models\Booking::STATUS_PENDING_PAYMENT], \App\Models\Booking::PROVIDER_STATUSES) as $st)
                  <option value="{{ $st }}">{{ $st }}</option>
                @endforeach
              </select>
            </div>
            <button type="button" id="reportResetBtn" class="btn-report-reset">Reset</button>
          </div>

          <div class="report-filter-row-bottom">
            <div class="report-field">
              <label for="reportProviderFilter" class="report-field-label">Provider</label>
              <select id="reportProviderFilter" class="form-select report-select">
                <option value="all" selected>All Providers</option>
                @foreach ($providers as $prov)
                  <option value="prov-{{ $prov->id }}" data-provider-id="{{ $prov->id }}">{{ $prov->company_name }}</option>
                @endforeach
              </select>
            </div>
            <div class="report-field">
              <label for="reportLocationFilter" class="report-field-label label-accent">City</label>
              <select id="reportLocationFilter" class="form-select report-select">
                <option value="all" selected>All Cities</option>
                @foreach ($cities as $c)
                  <option value="{{ $c->name }}" data-city-id="{{ $c->id }}">{{ $c->name }}</option>
                @endforeach
              </select>
            </div>
            <div class="report-field">
              <label for="reportCategoryFilter" class="report-field-label">Category</label>
              <select id="reportCategoryFilter" class="form-select report-select">
                <option value="all" selected>All Categories</option>
                @foreach ($categories as $cat)
                  <option value="{{ $cat->name }}" data-category-id="{{ $cat->id }}">{{ $cat->name }}</option>
                @endforeach
              </select>
            </div>
          </div>
        </div>

        <div class="report-table-card">
          <div class="report-table-scroll">
            <table class="report-table">
              <thead>
                <tr>
                  <th scope="col">Booking Ref</th>
                  <th scope="col">Status</th>
                  <th scope="col">Customer</th>
                  <th scope="col">Workspace &amp; Provider</th>
                  <th scope="col">City</th>
                  <th scope="col">Date &amp; Amount</th>
                  <th scope="col">Updated</th>
                </tr>
              </thead>
              <tbody id="reportTableBody" data-empty-message="No booking records matched selected filters.">
                <tr>
                  <td colspan="7" class="report-empty-cell">No booking records matched selected filters.</td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <div class="col-12 col-xl-4">
        <div class="report-analytics-stack">
          <div class="report-dist-card">
            <h2 class="report-card-heading">Booking Status Distribution</h2>
            <div class="report-donut-wrap">
              <svg class="report-donut-svg" viewBox="0 0 120 120" aria-label="Booking status distribution chart">
                <circle cx="60" cy="60" r="44" fill="#ffffff" stroke="#dbe2ec" stroke-width="18"></circle>
                <g id="donutSegmentsGroup"></g>
                <text id="donutCenterCount" x="60" y="65" text-anchor="middle" class="report-donut-center-text">0</text>
              </svg>
              <div id="donutLegend" class="report-donut-legend"></div>
            </div>
          </div>

          <div class="report-date-card">
            <h2 class="report-card-heading">Bookings by Date</h2>
            <div id="requestsByDateBody" class="report-date-body">
              <p class="report-date-empty">No booking data for selected filters.</p>
            </div>
          </div>

          <div class="report-pills-card">
            <span id="pillTotalRequests" class="report-pill-primary">Total Requests: 0</span>
            <span id="pillTotalWorkspaces" class="report-pill-outline">Workspaces: 0</span>
            <span id="pillTotalLocations" class="report-pill-outline">Locations: 0</span>
          </div>

          <div class="report-export-row">
            <button type="button" id="exportCsvBtn" class="btn-export-csv" disabled>
              Export CSV
            </button>
          </div>
        </div>
      </div>
    </div>
  </section>
@endsection

@push('scripts')
  @php
    $__repRows = $rows->map(function ($b) {
      return [
        'id' => $b->id,
        'requestId' => $b->booking_reference,
        'status' => $b->status,
        'requester' => $b->contact_name ?: ($b->customer?->name ?? 'Customer'),
        'providerKey' => 'prov-' . $b->provider_id,
        'workspaceKey' => 'ws-' . $b->workspace_id,
        'workspaceId' => $b->workspace_id,
        'workspace' => ($b->workspace?->name ?? 'Workspace') . ' (' . ($b->provider?->company_name ?? 'Provider') . ')',
        'location' => $b->workspace?->city?->name ?? '—',
        'category' => $b->workspace?->category?->name ?? '—',
        'metric' => ($b->booking_date ? $b->booking_date->format('Y-m-d') : '') . ' · ₹' . number_format((float) ($b->total_amount ?? 0), 2) . ' [' . $b->payment_status . ']',
        'isoDate' => optional($b->booking_date)->format('Y-m-d') ?? (optional($b->created_at)->format('Y-m-d') ?? ''),
        'updated' => optional($b->updated_at)->format('n/j/Y, g:i A') ?? '',
      ];
    })->values();

    $__repBoot = [
      'type' => 'instant',
      'records' => $__repRows,
      'exportUrl' => route('admin.reports.bookings.export'),
    ];
  @endphp
  <script>
    window.__SW_REPORT_DATA__ = @json($__repBoot);
  </script>
  <script src="{{ asset('vendor-panel/js/reports.js') }}"></script>
@endpush

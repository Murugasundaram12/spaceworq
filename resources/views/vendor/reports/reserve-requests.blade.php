@extends('layouts.adminpanel')

@section('title', 'Reservation Requests Report — Partner Panel')
@section('portal_mode', 'vendor')
@section('active_menu', 'reports-reserve')

@push('styles')
  <link rel="stylesheet" href="{{ asset('vendor-panel/css/reports.css') }}" />
@endpush

@section('content')
  <section class="report-shell-card" aria-label="Detail Report - Reserve Requests">
    <!-- Report Header Row -->
    <div class="report-header-row">
      <div>
        <h1 class="report-page-title">Detail Report - Reserve Requests</h1>
        <p class="report-page-subtitle">
          Dedicated report page with reserve request analytics.
        </p>
      </div>
      <span class="report-live-pill">Live report view</span>
    </div>

    <!-- Top 3 Pastel KPI Summary Cards -->
    <div class="row g-3 mb-3">
      <div class="col-12 col-md-4">
        <div class="report-kpi-card report-kpi-lavender">
          <div class="report-kpi-label">Total Requests</div>
          <div id="kpiTotalRequests" class="report-kpi-value">0</div>
        </div>
      </div>
      <div class="col-12 col-md-4">
        <div class="report-kpi-card report-kpi-sky">
          <div class="report-kpi-label">Workspaces</div>
          <div id="kpiTotalWorkspaces" class="report-kpi-value">0</div>
        </div>
      </div>
      <div class="col-12 col-md-4">
        <div class="report-kpi-card report-kpi-mint">
          <div class="report-kpi-label">Locations</div>
          <div id="kpiTotalLocations" class="report-kpi-value">0</div>
        </div>
      </div>
    </div>

    <!-- Two-Column Main Analytics Body -->
    <div class="row g-3 align-items-start">
      <!-- Left Column: Filter Box + Dark-Header Table -->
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
                @foreach (\App\Models\ReserveRequest::STATUSES as $st)
                  <option value="{{ $st }}">{{ $st }}</option>
                @endforeach
              </select>
            </div>

            <button type="button" id="reportResetBtn" class="btn-report-reset">Reset</button>
          </div>

          <div class="report-filter-row-bottom">
            <div class="report-field">
              <label for="reportWorkspaceFilter" class="report-field-label">Workspace</label>
              <select id="reportWorkspaceFilter" class="form-select report-select">
                <option value="all" selected>All Workspaces</option>
                @foreach ($workspaces as $ws)
                  <option value="ws-{{ $ws->id }}" data-ws-id="{{ $ws->id }}">{{ $ws->name }}</option>
                @endforeach
              </select>
            </div>

            <div class="report-field">
              <label for="reportLocationFilter" class="report-field-label label-accent">Location</label>
              <select id="reportLocationFilter" class="form-select report-select">
                <option value="all" selected>All Locations</option>
                @foreach ($cities as $c)
                  <option value="{{ $c->name }}">{{ $c->name }}</option>
                @endforeach
              </select>
            </div>

            <div class="report-field">
              <label for="reportCategoryFilter" class="report-field-label">Category</label>
              <select id="reportCategoryFilter" class="form-select report-select">
                <option value="all" selected>All Categories</option>
                @foreach ($categories as $cat)
                  <option value="{{ $cat->name }}">{{ $cat->name }}</option>
                @endforeach
              </select>
            </div>
          </div>
        </div>

        <!-- Dark-Header Report Table -->
        <div class="report-table-card">
          <div class="report-table-scroll">
            <table class="report-table">
              <thead>
                <tr>
                  <th scope="col">Request ID</th>
                  <th scope="col">Status</th>
                  <th scope="col">Requester</th>
                  <th scope="col">Workspace</th>
                  <th scope="col">Location</th>
                  <th scope="col">Reminders</th>
                  <th scope="col">Updated</th>
                </tr>
              </thead>
              <tbody
                id="reportTableBody"
                data-empty-message="No reserve request details found for selected filters."
              >
                <tr>
                  <td colspan="7" class="report-empty-cell">
                    No reserve request details found for selected filters.
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- Right Column: Donut Chart, Requests by Date, Summary Pills & Export CSV -->
      <div class="col-12 col-xl-4">
        <div class="report-analytics-stack">
          <div class="report-dist-card">
            <h2 class="report-card-heading">Request Status Distribution</h2>
            <div class="report-donut-wrap">
              <svg class="report-donut-svg" viewBox="0 0 120 120" aria-label="Request status distribution chart">
                <circle cx="60" cy="60" r="44" fill="#ffffff" stroke="#dbe2ec" stroke-width="18"></circle>
                <g id="donutSegmentsGroup"></g>
                <text id="donutCenterCount" x="60" y="65" text-anchor="middle" class="report-donut-center-text">0</text>
              </svg>
              <div id="donutLegend" class="report-donut-legend"></div>
            </div>
          </div>

          <div class="report-date-card">
            <h2 class="report-card-heading">Requests by Date</h2>
            <div id="requestsByDateBody" class="report-date-body">
              <p class="report-date-empty">No request data for selected filters.</p>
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
    $__repRows = $rows->map(function ($r) {
      return [
        'id' => $r->id,
        'requestId' => $r->request_code,
        'status' => $r->status,
        'requester' => $r->customer?->name ?? 'Customer',
        'workspaceKey' => 'ws-' . $r->workspace_id,
        'workspaceId' => $r->workspace_id,
        'workspace' => $r->workspace?->name ?? 'Workspace',
        'location' => $r->workspace?->city?->name ?? '—',
        'category' => $r->workspace?->category?->name ?? '—',
        'metric' => (string) ((int) ($r->reminders_count ?? 0)),
        'isoDate' => optional($r->created_at)->format('Y-m-d') ?? '',
        'updated' => optional($r->updated_at)->format('n/j/Y, g:i A') ?? '',
      ];
    })->values();

    $__repBoot = [
      'type' => 'reserve',
      'records' => $__repRows,
      'exportUrl' => route('provider.reports.reserve-requests.export'),
    ];
  @endphp
  <script>
    window.__SW_REPORT_DATA__ = @json($__repBoot);
  </script>
  <script src="{{ asset('vendor-panel/js/reports.js') }}"></script>
@endpush

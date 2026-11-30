@extends('layouts.adminpanel')

@section('title', $workspace->name . ' — Workspace Moderation')
@section('portal_mode', 'admin')
@section('active_menu', 'workspaces')

@push('styles')
  <link rel="stylesheet" href="{{ asset('vendor-panel/css/workspace-management.css') }}" />
  <style>
    .ws-gallery-grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(130px, 1fr));
      gap: 12px;
      margin-top: 12px;
    }

    .ws-gallery-item {
      position: relative;
      border-radius: 8px;
      overflow: hidden;
      border: 1px solid var(--border-color, #e5e7eb);
      background: #f9fafb;
      aspect-ratio: 4 / 3;
    }

    .ws-gallery-item img {
      width: 100%;
      height: 100%;
      object-fit: cover;
    }

    .ws-primary-badge {
      position: absolute;
      top: 6px;
      left: 6px;
      background: #059669;
      color: #fff;
      font-size: 11px;
      font-weight: 600;
      padding: 2px 6px;
      border-radius: 4px;
    }

    .ws-amenity-pill {
      display: inline-block;
      padding: 4px 10px;
      border-radius: 6px;
      background: #f3f4f6;
      border: 1px solid #e5e7eb;
      font-size: 12px;
      font-weight: 500;
      color: #374151;
      margin: 2px;
    }

    .ws-history-timeline {
      list-style: none;
      padding: 0;
      margin: 0;
    }

    .ws-history-item {
      position: relative;
      padding-left: 20px;
      padding-bottom: 16px;
      border-left: 2px solid #e5e7eb;
    }

    .ws-history-item:last-child {
      padding-bottom: 0;
      border-left: 2px solid transparent;
    }

    .ws-history-dot {
      position: absolute;
      left: -6px;
      top: 2px;
      width: 10px;
      height: 10px;
      border-radius: 50%;
      background: #2563eb;
    }
  </style>
@endpush

@section('content')
  <section class="welcome-banner">
    <div>
      <h1 class="welcome-title">{{ $workspace->name }}</h1>
      <p class="welcome-subtitle">
        Code: <strong>{{ $workspace->code }}</strong> ·
        Provider: <strong>{{ $workspace->provider?->company_name ?: 'Provider' }}</strong> ·
        City: <strong>{{ $workspace->city?->name ?: '—' }}</strong>
      </p>
    </div>
    <div class="d-flex flex-wrap gap-2 align-items-center">
      <span
        class="wm-status-badge {{ $workspace->status === 'ACTIVE' ? 'wm-status-active' : ($workspace->status === 'In Review' ? 'wm-status-review' : 'wm-status-inactive') }}">
        Status: {{ $workspace->status }}
      </span>
      <span class="wm-category-pill">
        Approval: {{ $workspace->approval_status }}
      </span>
      <span class="status-pill {{ $workspace->is_published ? 'status-pill-active' : 'status-pill-inactive' }}">
        {{ $workspace->is_published ? 'Published' : 'Unpublished' }}
      </span>
      <a href="{{ route('admin.workspaces.index') }}" class="btn btn-sm btn-outline-secondary">Back to Workspaces</a>
    </div>
  </section>

  <div class="row g-4">
    <!-- Left Column: Workspace Details, Images, Floors, Amenities -->
    <div class="col-12 col-lg-7">
      <!-- General Information -->
      <div class="surface-card mb-4">
        <h2 class="section-card-title">Workspace Information</h2>
        <ul class="overview-list">
          <li class="overview-row">
            <span class="overview-key">Workspace Name</span>
            <span class="fw-semibold">{{ $workspace->name }}</span>
          </li>
          <li class="overview-row">
            <span class="overview-key">Workspace Code</span>
            <span class="fw-mono text-primary">{{ $workspace->code }}</span>
          </li>
          <li class="overview-row">
            <span class="overview-key">Category</span>
            <span>{{ $workspace->category?->name ?: '—' }}</span>
          </li>
          <li class="overview-row">
            <span class="overview-key">Subcategory</span>
            <span>{{ $workspace->subcategory?->name ?: '—' }}</span>
          </li>
          <li class="overview-row">
            <span class="overview-key">Location</span>
            <span>{{ $workspace->address_line ?: '—' }}{{ $workspace->landmark ? ' (Near: ' . $workspace->landmark . ')' : '' }}</span>
          </li>
          <li class="overview-row">
            <span class="overview-key">City / Locality</span>
            <span>{{ $workspace->city?->name ?: '—' }}
              {{ $workspace->locality ? '· ' . $workspace->locality->name : '' }}</span>
          </li>
          <li class="overview-row">
            <span class="overview-key">Seats Configuration</span>
            <span>{{ $workspace->available_seats }} available / {{ $workspace->total_seats }} total</span>
          </li>
          <li class="overview-row">
            <span class="overview-key">Total Floors</span>
            <span>{{ $workspace->total_floors ?: 1 }} configured</span>
          </li>
          <li class="overview-row">
            <span class="overview-key">Tax &amp; GST</span>
            <span>{{ $workspace->gst_enabled ? 'GST Enabled (' . ($workspace->tax_rate ?: 18) . '%)' : 'GST Disabled' }}</span>
          </li>
          <li class="overview-row">
            <span class="overview-key">Instant Booking</span>
            <span>{{ $workspace->is_instant_bookable ? 'Enabled' : 'Disabled' }}</span>
          </li>
          @if ($workspace->description_html)
            <li class="overview-row flex-column align-items-start">
              <span class="overview-key mb-1">Description</span>
              <div class="small text-muted p-2 bg-light rounded w-100">{!! $workspace->description_html !!}</div>
            </li>
          @endif
        </ul>
      </div>

      <!-- Uploaded Images -->
      <div class="surface-card mb-4">
        <h2 class="section-card-title">Workspace Images ({{ $workspace->images->count() }})</h2>
        @if ($workspace->images->isEmpty())
          <p class="text-muted small mb-0">No images uploaded for this workspace yet.</p>
        @else
          <div class="ws-gallery-grid">
            @foreach ($workspace->images as $img)
              @php
                $imgUrl = route('admin.workspaces.images.show', ['workspace' => $workspace->id, 'image' => $img->id], false);
              @endphp
              <div class="ws-gallery-item">
                <img src="{{ $imgUrl }}" alt="{{ $img->original_filename ?: 'Workspace image' }}" loading="lazy"
                  onerror="this.onerror=null;this.src='{{ asset('assets/images/space1.png') }}';" />
                @if ($img->is_primary)
                  <span class="ws-primary-badge">Primary</span>
                @endif
              </div>
            @endforeach
          </div>
        @endif
      </div>

      <!-- Configured Floors -->
      <div class="surface-card mb-4">
        <h2 class="section-card-title">Floors ({{ $workspace->floors->count() }})</h2>
        @if ($workspace->floors->isEmpty())
          <p class="text-muted small mb-0">No floor breakdown configured. Defaulting to 1 floor.</p>
        @else
          <div class="table-responsive">
            <table class="table table-sm table-bordered mb-0">
              <thead class="table-light">
                <tr>
                  <th>Floor #</th>
                  <th>Label</th>
                  <th>Total Seats</th>
                </tr>
              </thead>
              <tbody>
                @foreach ($workspace->floors as $floor)
                  <tr>
                    <td>Floor {{ $floor->floor_number }}</td>
                    <td>{{ $floor->label ?: 'Floor ' . $floor->floor_number }}</td>
                    <td>{{ $floor->total_seats }} seats</td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>
        @endif
      </div>

      <!-- Amenities & Listing Configs -->
      <div class="surface-card">
        <h2 class="section-card-title">Amenities &amp; Pricing</h2>
        <div class="mb-3">
          <div class="small fw-semibold text-muted mb-1">Amenities:</div>
          @forelse ($workspace->amenities as $am)
            <span class="ws-amenity-pill">{{ $am->name }}</span>
          @empty
            <span class="text-muted small">No amenities specified.</span>
          @endforelse
        </div>
        @if ($workspace->listingConfigs->isNotEmpty())
          <div>
            <div class="small fw-semibold text-muted mb-1">Listing Pricing:</div>
            <ul class="overview-list">
              @foreach ($workspace->listingConfigs as $cfg)
                <li class="overview-row">
                  <span class="overview-key">{{ $cfg->subcategory?->name ?: 'Configuration' }}</span>
                  <span>
                    @if ($cfg->price_per_day) ₹{{ number_format($cfg->price_per_day, 2) }}/day @endif
                    @if ($cfg->price_per_month) · ₹{{ number_format($cfg->price_per_month, 2) }}/month @endif
                  </span>
                </li>
              @endforeach
            </ul>
          </div>
        @endif
      </div>
    </div>

    <!-- Right Column: Moderation Decision, Provider Details, Approval History -->
    <div class="col-12 col-lg-5">
      <!-- Moderation Decision Card -->
      <div class="surface-card mb-4">
        <h2 class="section-card-title">Moderation Decision</h2>

        @if (!$workspace->provider || !$workspace->provider->isVerifiedAndActive())
          <div class="alert alert-warning small py-2 px-3 mb-3">
            <strong>Attention:</strong> Provider account is not ACTIVE and KYC VERIFIED.
            Super Admin approval is blocked until the provider's KYC is verified and account is active.
          </div>
        @endif

        <form method="POST" action="{{ route('admin.workspaces.decision', $workspace) }}">
          @csrf
          <div class="mb-3">
            <label for="adminDecisionSelect" class="form-label small fw-semibold">Decision Action</label>
            <select id="adminDecisionSelect" name="decision" class="form-select form-select-sm">
              <option value="APPROVE" {{ $workspace->status === 'ACTIVE' ? 'disabled' : '' }}>APPROVE (Publish to Customer
                Catalog)</option>
              <option value="REJECT">REJECT (Send Rejection Notes to Provider)</option>
              <option value="SUSPEND">SUSPEND (Temporarily Deactivate)</option>
              <option value="UNPUBLISH">UNPUBLISH (Retract to Inactive)</option>
            </select>
          </div>

          <div class="mb-3">
            <label for="adminNotesInput" class="form-label small fw-semibold">Decision Notes / Reason</label>
            <textarea id="adminNotesInput" name="notes" class="form-control form-control-sm" rows="3"
              placeholder="Provide reason or guidance for the provider (required if REJECT or SUSPEND)"></textarea>
          </div>

          <div class="d-flex justify-content-end gap-2">
            <button type="submit" class="btn btn-primary btn-sm px-3 fw-semibold">
              Apply Decision
            </button>
          </div>
        </form>
      </div>

      <!-- Provider Overview Card -->
      <div class="surface-card mb-4">
        <h2 class="section-card-title">Provider Profile</h2>
        @if ($workspace->provider)
          <ul class="overview-list mb-3">
            <li class="overview-row">
              <span class="overview-key">Company</span>
              <span class="fw-semibold">{{ $workspace->provider->company_name }}</span>
            </li>
            <li class="overview-row">
              <span class="overview-key">Owner Name</span>
              <span>{{ $workspace->provider->owner?->name ?: '—' }}</span>
            </li>
            <li class="overview-row">
              <span class="overview-key">Email</span>
              <span>{{ $workspace->provider->business_email ?: $workspace->provider->owner?->email }}</span>
            </li>
            <li class="overview-row">
              <span class="overview-key">Phone</span>
              <span>{{ $workspace->provider->business_phone ?: $workspace->provider->owner?->mobile ?: '—' }}</span>
            </li>
            <li class="overview-row">
              <span class="overview-key">Account Status</span>
              <span
                class="status-pill {{ $workspace->provider->isApproved() ? 'status-pill-active' : 'status-pill-inactive' }}">
                {{ $workspace->provider->statusLabel() }}
              </span>
            </li>
            <li class="overview-row">
              <span class="overview-key">KYC Status</span>
              <span
                class="status-pill {{ $workspace->provider->kyc_status === \App\Models\Provider::KYC_VERIFIED ? 'status-pill-active' : 'status-pill-inactive' }}">
                {{ $workspace->provider->kycStatusLabel() }}
              </span>
            </li>
          </ul>
          <a href="{{ route('admin.providers.show', $workspace->provider) }}" class="btn btn-sm btn-outline-primary w-100">
            View Provider Profile &amp; KYC
          </a>
        @else
          <p class="text-muted small mb-0">No provider record associated.</p>
        @endif
      </div>

      <!-- Approval & Decision History Timeline -->
      <div class="surface-card">
        <h2 class="section-card-title">Approval History</h2>
        @if ($workspace->approvalHistories->isEmpty())
          <p class="text-muted small mb-0">No decision history recorded yet.</p>
        @else
          <ul class="ws-history-timeline">
            @foreach ($workspace->approvalHistories as $hist)
              <li class="ws-history-item">
                <span class="ws-history-dot"></span>
                <div class="d-flex justify-content-between align-items-center mb-1">
                  <span class="small fw-semibold text-dark">
                    {{ $hist->from_status }} → {{ $hist->to_status }}
                  </span>
                  <span class="small text-muted">
                    {{ $hist->created_at ? $hist->created_at->format('M d, Y H:i') : '—' }}
                  </span>
                </div>
                <div class="small text-muted mb-1">
                  By: {{ $hist->actor?->name ?: 'System' }} ({{ $hist->actor?->email ?: 'N/A' }})
                </div>
                @if ($hist->notes)
                  <div class="small p-2 bg-light rounded text-dark border">
                    {{ $hist->notes }}
                  </div>
                @endif
              </li>
            @endforeach
          </ul>
        @endif
      </div>
    </div>
  </div>
@endsection
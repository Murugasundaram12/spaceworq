@extends('layouts.adminpanel')

@section('title', 'Providers & KYC — Super Admin')
@section('portal_mode', 'admin')
@section('active_menu', 'providers')

@push('styles')
  <link rel="stylesheet" href="{{ asset('vendor-panel/css/workspace-management.css') }}" />
@endpush

@section('content')
  <section class="wm-header-row">
    <div>
      <h1 class="wm-page-title">Providers &amp; KYC</h1>
      <p class="wm-page-subtitle">Review provider onboarding profiles, verify KYC compliance, and onboard partner accounts.</p>
    </div>
    <div class="d-flex flex-wrap gap-2 align-items-center">
      <form method="GET" action="{{ route('admin.providers.index') }}" class="d-flex flex-wrap gap-2">
        <input type="text" name="q" value="{{ request('q') }}" class="form-control form-control-sm" style="width:230px;" placeholder="Company, owner, email, GSTIN" />
        <select name="status" class="form-select form-select-sm" style="width:165px;">
          <option value="">All Statuses</option>
          @foreach (\App\Models\Provider::STATUS_LABELS as $code => $label)
            <option value="{{ $code }}" {{ request('status') === $code ? 'selected' : '' }}>{{ $label }} ({{ $code }})</option>
          @endforeach
        </select>
        <select name="kyc_status" class="form-select form-select-sm" style="width:165px;">
          <option value="">All KYC Statuses</option>
          @foreach (\App\Models\Provider::KYC_STATUS_LABELS as $code => $label)
            <option value="{{ $code }}" {{ request('kyc_status') === $code ? 'selected' : '' }}>{{ $label }}</option>
          @endforeach
        </select>
        <button type="submit" class="btn btn-primary btn-sm px-3">Filter</button>
        @if (request()->hasAny(['q', 'status', 'kyc_status']))
          <a href="{{ route('admin.providers.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
        @endif
      </form>
      <button type="button" class="btn btn-success btn-sm px-3 fw-semibold" data-bs-toggle="modal" data-bs-target="#adminCreateProviderModal">
        + Add Provider
      </button>
    </div>
  </section>

  <section class="wm-table-card">
    <div class="wm-table-scroll">
      <table class="wm-table">
        <thead>
          <tr>
            <th>Company &amp; Brand</th>
            <th>Owner</th>
            <th>City</th>
            <th>Workspaces</th>
            <th>Documents</th>
            <th>Provider Status</th>
            <th>KYC Status</th>
            <th class="text-end">Action</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($providers as $prov)
            <tr>
              <td>
                <div class="fw-semibold">{{ $prov->company_name }}</div>
                <div class="small text-muted">{{ $prov->brand_name ?: '—' }}</div>
              </td>
              <td>
                <div>{{ $prov->owner?->name ?: '—' }}</div>
                <div class="small text-muted">{{ $prov->owner?->email }}</div>
              </td>
              <td>{{ $prov->city?->name ?: '—' }}</td>
              <td>{{ $prov->workspaces_count ?? 0 }}</td>
              <td>{{ $prov->documents_count ?? $prov->documents()->count() }}</td>
              <td>
                <span class="wm-status-badge {{ $prov->isApproved() ? 'wm-status-active' : ($prov->isPending() ? 'wm-status-review' : 'wm-status-inactive') }}">
                  {{ $prov->statusLabel() }}
                </span>
              </td>
              <td>
                <span class="wm-status-badge {{ $prov->kyc_status === \App\Models\Provider::KYC_VERIFIED ? 'wm-status-active' : ($prov->kyc_status === \App\Models\Provider::KYC_PENDING ? 'wm-status-review' : 'wm-status-inactive') }}">
                  {{ $prov->kycStatusLabel() }}
                </span>
              </td>
              <td class="text-end">
                <a href="{{ route('admin.providers.show', $prov) }}" class="btn btn-sm btn-primary">Review</a>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="8" class="text-center py-4 text-muted">No providers matched your filters.</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
    <div class="p-3">{{ $providers->withQueryString()->links() }}</div>
  </section>

  <!-- Add Provider Modal -->
  <div class="modal fade" id="adminCreateProviderModal" tabindex="-1" aria-labelledby="adminCreateProviderLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
      <div class="modal-content">
        <form id="adminCreateProviderForm" method="POST" action="{{ route('admin.providers.store') }}">
          @csrf
          <div class="modal-header">
            <h5 class="modal-title fw-bold" id="adminCreateProviderLabel">Onboard New Provider Account</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div class="modal-body">
            <div class="row g-3">
              <div class="col-md-6">
                <label class="form-label small fw-semibold">Owner First Name *</label>
                <input type="text" name="first_name" value="{{ old('first_name') }}" class="form-control form-control-sm" required maxlength="80" />
              </div>
              <div class="col-md-6">
                <label class="form-label small fw-semibold">Owner Last Name</label>
                <input type="text" name="last_name" value="{{ old('last_name') }}" class="form-control form-control-sm" maxlength="80" />
              </div>
              <div class="col-md-6">
                <label class="form-label small fw-semibold">Owner / Business Email *</label>
                <input type="email" name="email" value="{{ old('email') }}" class="form-control form-control-sm" required maxlength="190" placeholder="partner@company.com" />
              </div>
              <div class="col-md-6">
                <label class="form-label small fw-semibold">10-Digit Mobile *</label>
                <input type="text" name="mobile" value="{{ old('mobile') }}" class="form-control form-control-sm" required pattern="[6-9][0-9]{9}" maxlength="10" placeholder="9876543210" />
              </div>
              <div class="col-md-6">
                <label class="form-label small fw-semibold">Company Legal Name *</label>
                <input type="text" name="company_name" value="{{ old('company_name') }}" class="form-control form-control-sm" required maxlength="160" />
              </div>
              <div class="col-md-6">
                <label class="form-label small fw-semibold">Brand Name</label>
                <input type="text" name="brand_name" value="{{ old('brand_name') }}" class="form-control form-control-sm" maxlength="160" />
              </div>
              <div class="col-md-4">
                <label class="form-label small fw-semibold">Primary City *</label>
                <select name="city_id" class="form-select form-select-sm" required>
                  <option value="">Select city</option>
                  @foreach ($cities ?? [] as $c)
                    <option value="{{ $c->id }}" {{ (string) old('city_id') === (string) $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                  @endforeach
                </select>
              </div>
              <div class="col-md-4">
                <label class="form-label small fw-semibold">GSTIN (Optional)</label>
                <input type="text" name="gstin" value="{{ old('gstin') }}" class="form-control form-control-sm text-uppercase" maxlength="15" placeholder="29ABCDE1234F1Z5" />
              </div>
              <div class="col-md-4">
                <label class="form-label small fw-semibold">PAN (Optional)</label>
                <input type="text" name="pan" value="{{ old('pan') }}" class="form-control form-control-sm text-uppercase" maxlength="10" placeholder="ABCDE1234F" />
              </div>
              <div class="col-12">
                <label class="form-label small fw-semibold">Business Address</label>
                <input type="text" name="address" value="{{ old('address') }}" class="form-control form-control-sm" maxlength="500" />
              </div>
              <div class="col-md-4">
                <label class="form-label small fw-semibold">Initial Password *</label>
                <input type="password" name="password" class="form-control form-control-sm" required minlength="8" autocomplete="new-password" />
              </div>
              <div class="col-md-4">
                <label class="form-label small fw-semibold">Confirm Password *</label>
                <input type="password" name="password_confirmation" class="form-control form-control-sm" required minlength="8" autocomplete="new-password" />
              </div>
              <div class="col-md-4">
                <label class="form-label small fw-semibold">Initial Approval Mode *</label>
                <select name="onboarding_mode" class="form-select form-select-sm" required>
                  <option value="PENDING" {{ old('onboarding_mode') === 'PENDING' ? 'selected' : '' }}>Pending (Provider Uploads KYC)</option>
                  <option value="VERIFIED_ACTIVE" {{ old('onboarding_mode') === 'VERIFIED_ACTIVE' ? 'selected' : '' }}>Active &amp; KYC Verified (Pre-vetted)</option>
                </select>
              </div>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-sm btn-primary fw-semibold px-3">Create Provider Account</button>
          </div>
        </form>
      </div>
    </div>
  </div>
@endsection

@extends('layouts.adminpanel')

@section('title', 'Master Data — Super Admin')
@section('portal_mode', 'admin')
@section('active_menu', 'master-data')

@push('styles')
  <link rel="stylesheet" href="{{ asset('vendor-panel/css/workspace-management.css') }}" />
@endpush

@section('content')
  <section class="wm-header-row">
    <div>
      <h1 class="wm-page-title">Master Data</h1>
      <p class="wm-page-subtitle">Manage active platform cities, localities, and workspace amenities.</p>
    </div>
  </section>

  <div class="row g-4">
    <div class="col-12 col-lg-5">
      <div class="surface-card">
        <h2 class="section-card-title">Add New City</h2>
        <form id="adminCityStoreForm" method="POST" action="{{ route('admin.cities.store') }}">
          @csrf
          <div class="mb-3">
            <label for="cityNameInput" class="form-label fw-semibold">City Name</label>
            <input type="text" id="cityNameInput" name="name" value="{{ old('name') }}" class="form-control" required placeholder="e.g. Pune" />
          </div>
          <div class="mb-3">
            <label for="cityStateInput" class="form-label fw-semibold">State</label>
            <input type="text" id="cityStateInput" name="state" value="{{ old('state') }}" class="form-control" placeholder="e.g. Maharashtra" />
          </div>
          <div class="row g-2 mb-3">
            <div class="col-6">
              <label for="cityCountryInput" class="form-label fw-semibold">Country</label>
              <input type="text" id="cityCountryInput" name="country" value="{{ old('country', 'India') }}" class="form-control" />
            </div>
            <div class="col-6">
              <label for="citySortInput" class="form-label fw-semibold">Sort Order</label>
              <input type="number" id="citySortInput" name="sort_order" value="{{ old('sort_order', 0) }}" class="form-control" min="0" />
            </div>
          </div>
          <div class="d-flex gap-4 mb-3">
            <label class="form-check">
              <input type="checkbox" class="form-check-input" name="is_featured" value="1" />
              <span class="form-check-label">Featured</span>
            </label>
            <label class="form-check">
              <input type="checkbox" class="form-check-input" name="is_active" value="1" checked />
              <span class="form-check-label">Active</span>
            </label>
          </div>
          <button type="submit" class="btn btn-primary fw-semibold">Create City</button>
        </form>
      </div>
    </div>

    <div class="col-12 col-lg-7">
      <section class="wm-table-card mb-4">
        <div class="p-3 border-bottom fw-bold">Configured Cities ({{ $cities->count() }})</div>
        <div class="wm-table-scroll">
          <table class="wm-table">
            <thead>
              <tr>
                <th>City</th>
                <th>State</th>
                <th>Status</th>
                <th>Update</th>
              </tr>
            </thead>
            <tbody>
              @forelse ($cities as $city)
                <tr>
                  <td>
                    <div class="fw-semibold">{{ $city->name }}</div>
                    <div class="small text-muted">{{ $city->slug }}</div>
                  </td>
                  <td>{{ $city->state ?: '—' }}</td>
                  <td>
                    <span class="wm-status-badge {{ $city->is_active ? 'wm-status-active' : 'wm-status-inactive' }}">
                      {{ $city->is_active ? 'ACTIVE' : 'INACTIVE' }}
                    </span>
                  </td>
                  <td>
                    <form method="POST" action="{{ route('admin.cities.update', $city) }}" class="d-flex gap-2 align-items-center">
                      @csrf
                      @method('PATCH')
                      <input type="hidden" name="is_active" value="{{ $city->is_active ? 0 : 1 }}" />
                      <button type="submit" class="btn btn-sm btn-outline-primary">
                        {{ $city->is_active ? 'Disable' : 'Enable' }}
                      </button>
                    </form>
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="4" class="text-center py-3 text-muted">No cities created yet.</td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </section>

      <div class="surface-card mb-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
          <h2 class="section-card-title mb-0">Localities ({{ $localities->count() }})</h2>
        </div>
        <form method="POST" action="{{ route('admin.localities.store') }}" class="row g-2 mb-3">
          @csrf
          <div class="col-md-4">
            <select name="city_id" class="form-select form-select-sm" required>
              <option value="">Select City *</option>
              @foreach ($cities as $c)
                <option value="{{ $c->id }}">{{ $c->name }}</option>
              @endforeach
            </select>
          </div>
          <div class="col-md-4">
            <input type="text" name="name" class="form-control form-control-sm" required placeholder="Locality (e.g. HSR Layout)" />
          </div>
          <div class="col-md-2">
            <input type="text" name="pincode" class="form-control form-control-sm" maxlength="15" placeholder="Pincode" />
          </div>
          <div class="col-md-2">
            <button type="submit" class="btn btn-sm btn-primary w-100">Add</button>
          </div>
        </form>
        <div class="table-responsive" style="max-height:220px; overflow-y:auto;">
          <table class="table table-sm align-middle mb-0">
            <thead>
              <tr>
                <th>Locality</th>
                <th>City</th>
                <th>Status</th>
                <th class="text-end">Toggle</th>
              </tr>
            </thead>
            <tbody>
              @forelse ($localities as $loc)
                <tr>
                  <td class="fw-semibold">{{ $loc->name }} @if($loc->pincode)<span class="text-muted small">({{ $loc->pincode }})</span>@endif</td>
                  <td class="small">{{ $loc->city?->name ?: '—' }}</td>
                  <td><span class="wm-status-badge {{ $loc->is_active ? 'wm-status-active' : 'wm-status-inactive' }}">{{ $loc->is_active ? 'ACTIVE' : 'INACTIVE' }}</span></td>
                  <td class="text-end">
                    <form method="POST" action="{{ route('admin.localities.update', $loc) }}" class="d-inline">
                      @csrf
                      @method('PATCH')
                      <input type="hidden" name="is_active" value="{{ $loc->is_active ? 0 : 1 }}" />
                      <button type="submit" class="btn btn-sm btn-outline-secondary py-0 px-2">{{ $loc->is_active ? 'Disable' : 'Enable' }}</button>
                    </form>
                  </td>
                </tr>
              @empty
                <tr><td colspan="4" class="text-center text-muted small">No localities yet.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>

      <div class="surface-card mb-4">
        <h2 class="section-card-title">Amenities ({{ $amenities->count() }})</h2>
        <form method="POST" action="{{ route('admin.amenities.store') }}" class="row g-2 mb-3">
          @csrf
          <div class="col-md-5">
            <input type="text" name="name" class="form-control form-control-sm" required placeholder="Amenity Name" />
          </div>
          <div class="col-md-4">
            <input type="text" name="icon_key" class="form-control form-control-sm" placeholder="Icon key (e.g. wifi)" />
          </div>
          <div class="col-md-3">
            <button type="submit" class="btn btn-sm btn-primary w-100">Add Amenity</button>
          </div>
        </form>
        <div class="table-responsive" style="max-height:220px; overflow-y:auto;">
          <table class="table table-sm align-middle mb-0">
            <thead>
              <tr>
                <th>ID &amp; Name</th>
                <th>Slug</th>
                <th>Status</th>
                <th class="text-end">Toggle</th>
              </tr>
            </thead>
            <tbody>
              @forelse ($amenities as $am)
                <tr>
                  <td class="fw-semibold">#{{ $am->id }} · {{ $am->name }}</td>
                  <td class="small text-muted">{{ $am->slug }}</td>
                  <td><span class="wm-status-badge {{ $am->is_active ? 'wm-status-active' : 'wm-status-inactive' }}">{{ $am->is_active ? 'ACTIVE' : 'INACTIVE' }}</span></td>
                  <td class="text-end">
                    <form method="POST" action="{{ route('admin.amenities.update', $am) }}" class="d-inline">
                      @csrf
                      @method('PATCH')
                      <input type="hidden" name="is_active" value="{{ $am->is_active ? 0 : 1 }}" />
                      <button type="submit" class="btn btn-sm btn-outline-secondary py-0 px-2">{{ $am->is_active ? 'Disable' : 'Enable' }}</button>
                    </form>
                  </td>
                </tr>
              @empty
                <tr><td colspan="4" class="text-center text-muted small">No amenities yet.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>

      <div class="surface-card">
        <h2 class="section-card-title">Categories &amp; Subcategories ({{ ($categories ?? collect())->count() }})</h2>
        <form method="POST" action="{{ route('admin.subcategories.store') }}" class="row g-2 mb-3">
          @csrf
          <div class="col-md-4">
            <select name="category_id" class="form-select form-select-sm" required>
              <option value="">Category *</option>
              @foreach ($categories ?? [] as $cat)
                <option value="{{ $cat->id }}">{{ $cat->name }}</option>
              @endforeach
            </select>
          </div>
          <div class="col-md-3">
            <input type="text" name="code" class="form-control form-control-sm text-uppercase" required placeholder="CODE" />
          </div>
          <div class="col-md-3">
            <input type="text" name="name" class="form-control form-control-sm" required placeholder="Subcategory Name" />
          </div>
          <div class="col-md-2">
            <button type="submit" class="btn btn-sm btn-primary w-100">Add</button>
          </div>
        </form>
        <ul class="overview-list">
          @foreach ($categories ?? [] as $cat)
            <li class="overview-row flex-column align-items-start">
              <div class="fw-semibold">{{ $cat->name }} <span class="small text-muted">({{ $cat->code }})</span></div>
              <div class="small text-muted">{{ $cat->subcategories->pluck('name')->implode(', ') ?: 'No subcategories' }}</div>
            </li>
          @endforeach
        </ul>
      </div>
    </div>
  </div>
@endsection

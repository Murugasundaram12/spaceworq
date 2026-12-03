@extends('layouts.adminpanel')

@section('title', 'Coupons & Offers — Super Admin')
@section('portal_mode', 'admin')
@section('active_menu', 'coupons')

@push('styles')
  <link rel="stylesheet" href="{{ asset('vendor-panel/css/workspace-management.css') }}" />
@endpush

@section('content')
  <section class="wm-header-row">
    <div>
      <h1 class="wm-page-title">Coupons &amp; Promotional Offers</h1>
      <p class="wm-page-subtitle">Create and manage platform discount codes, usage caps, and validity windows.</p>
    </div>
    <form method="GET" action="{{ route('admin.coupons.index') }}" class="d-flex gap-2">
      <input type="text" name="q" value="{{ request('q') }}" class="form-control form-control-sm" style="width:200px;" placeholder="Search code or title" />
      <button type="submit" class="btn btn-primary btn-sm px-3">Search</button>
      @if (request()->filled('q'))
        <a href="{{ route('admin.coupons.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
      @endif
    </form>
  </section>

  <div class="row g-4">
    <div class="col-12 col-xl-4">
      <div class="surface-card">
        <h2 class="section-card-title">Create New Coupon</h2>
        <form id="adminCouponStoreForm" method="POST" action="{{ route('admin.coupons.store') }}">
          @csrf
          <div class="row g-2 mb-2">
            <div class="col-5">
              <label class="form-label small fw-semibold">Code *</label>
              <input type="text" name="code" value="{{ old('code') }}" class="form-control form-control-sm text-uppercase" required maxlength="50" placeholder="SAVE20" />
            </div>
            <div class="col-7">
              <label class="form-label small fw-semibold">Title *</label>
              <input type="text" name="title" value="{{ old('title') }}" class="form-control form-control-sm" required maxlength="140" placeholder="20% Off Day Pass" />
            </div>
          </div>

          <div class="row g-2 mb-2">
            <div class="col-6">
              <label class="form-label small fw-semibold">Discount Type *</label>
              <select name="discount_type" class="form-select form-select-sm" required>
                <option value="percentage" {{ old('discount_type') === 'percentage' ? 'selected' : '' }}>Percentage (%)</option>
                <option value="fixed" {{ old('discount_type') === 'fixed' ? 'selected' : '' }}>Fixed Amount (₹)</option>
              </select>
            </div>
            <div class="col-6">
              <label class="form-label small fw-semibold">Value *</label>
              <input type="number" step="0.01" min="0.01" name="discount_value" value="{{ old('discount_value') }}" class="form-control form-control-sm" required placeholder="10" />
            </div>
          </div>

          <div class="row g-2 mb-2">
            <div class="col-6">
              <label class="form-label small fw-semibold">Max Discount (₹)</label>
              <input type="number" step="0.01" min="0" name="max_discount_amount" value="{{ old('max_discount_amount') }}" class="form-control form-control-sm" placeholder="Optional" />
            </div>
            <div class="col-6">
              <label class="form-label small fw-semibold">Min Order (₹)</label>
              <input type="number" step="0.01" min="0" name="min_order_amount" value="{{ old('min_order_amount') }}" class="form-control form-control-sm" placeholder="Optional" />
            </div>
          </div>

          <div class="mb-2">
            <label class="form-label small fw-semibold">Category Restriction</label>
            <select name="applicable_category_code" class="form-select form-select-sm">
              <option value="">All Categories</option>
              @foreach ($categories as $cat)
                <option value="{{ $cat->code }}" {{ old('applicable_category_code') === $cat->code ? 'selected' : '' }}>{{ $cat->name }} ({{ $cat->code }})</option>
              @endforeach
            </select>
          </div>

          <div class="row g-2 mb-2">
            <div class="col-6">
              <label class="form-label small fw-semibold">Total Usage Limit</label>
              <input type="number" min="1" name="usage_limit" value="{{ old('usage_limit') }}" class="form-control form-control-sm" placeholder="Unlimited" />
            </div>
            <div class="col-6">
              <label class="form-label small fw-semibold">Per User Limit</label>
              <input type="number" min="1" name="per_user_limit" value="{{ old('per_user_limit', 1) }}" class="form-control form-control-sm" />
            </div>
          </div>

          <div class="row g-2 mb-3">
            <div class="col-6">
              <label class="form-label small fw-semibold">Starts At</label>
              <input type="date" name="starts_at" value="{{ old('starts_at') }}" class="form-control form-control-sm" />
            </div>
            <div class="col-6">
              <label class="form-label small fw-semibold">Expires At</label>
              <input type="date" name="expires_at" value="{{ old('expires_at') }}" class="form-control form-control-sm" />
            </div>
          </div>

          <div class="form-check mb-3">
            <input type="checkbox" class="form-check-input" id="couponActiveCheck" name="is_active" value="1" checked />
            <label class="form-check-label small fw-semibold" for="couponActiveCheck">Active immediately</label>
          </div>

          <button type="submit" class="btn btn-primary btn-sm fw-semibold w-100">Create Coupon</button>
        </form>
      </div>
    </div>

    <div class="col-12 col-xl-8">
      <section class="wm-table-card">
        <div class="wm-table-scroll">
          <table class="wm-table">
            <thead>
              <tr>
                <th>Code &amp; Title</th>
                <th>Discount</th>
                <th>Usage</th>
                <th>Validity</th>
                <th>Status</th>
                <th class="text-end" style="width:145px;">Actions</th>
              </tr>
            </thead>
            <tbody>
              @forelse ($coupons as $cp)
                <tr>
                  <td>
                    <div class="fw-bold font-monospace">{{ $cp->code }}</div>
                    <div class="small text-muted">{{ $cp->title }}</div>
                    @if ($cp->applicable_category_code)
                      <span class="wm-category-pill">{{ $cp->applicable_category_code }}</span>
                    @endif
                  </td>
                  <td>
                    <div class="fw-semibold">
                      {{ $cp->discount_type === 'percentage' ? number_format((float) $cp->discount_value, 0) . '%' : '₹' . number_format((float) $cp->discount_value, 2) }}
                    </div>
                    @if ($cp->min_order_amount)
                      <div class="small text-muted">Min ₹{{ number_format((float) $cp->min_order_amount, 0) }}</div>
                    @endif
                  </td>
                  <td class="small">
                    {{ $cp->used_count ?? 0 }} / {{ $cp->usage_limit ?: '∞' }}
                  </td>
                  <td class="small text-muted">
                    {{ $cp->starts_at ? $cp->starts_at->format('M d, Y') : 'Immediate' }} →
                    {{ $cp->expires_at ? $cp->expires_at->format('M d, Y') : 'No expiry' }}
                  </td>
                  <td>
                    <span class="wm-status-badge {{ $cp->is_active ? 'wm-status-active' : 'wm-status-inactive' }}">
                      {{ $cp->is_active ? 'ACTIVE' : 'INACTIVE' }}
                    </span>
                  </td>
                  <td class="text-end">
                    <div class="d-inline-flex gap-1">
                      <form method="POST" action="{{ route('admin.coupons.update', $cp) }}" class="d-inline">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="code" value="{{ $cp->code }}" />
                        <input type="hidden" name="title" value="{{ $cp->title }}" />
                        <input type="hidden" name="discount_type" value="{{ $cp->discount_type }}" />
                        <input type="hidden" name="discount_value" value="{{ $cp->discount_value }}" />
                        <input type="hidden" name="is_active" value="{{ $cp->is_active ? 0 : 1 }}" />
                        <button type="submit" class="btn btn-sm btn-outline-primary">{{ $cp->is_active ? 'Disable' : 'Enable' }}</button>
                      </form>
                      <form method="POST" action="{{ route('admin.coupons.destroy', $cp) }}" class="d-inline" onsubmit="return confirm('Delete coupon {{ $cp->code }}?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                      </form>
                    </div>
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="6" class="text-center py-4 text-muted">No coupons configured yet.</td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>
        <div class="p-3">{{ $coupons->withQueryString()->links() }}</div>
      </section>
    </div>
  </div>
@endsection

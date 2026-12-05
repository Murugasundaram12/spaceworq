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
              <select name="discount_type" id="createDiscountType" class="form-select form-select-sm" required>
                <option value="percentage" {{ old('discount_type') === 'percentage' ? 'selected' : '' }}>Percentage (%)</option>
                <option value="fixed" {{ old('discount_type') === 'fixed' ? 'selected' : '' }}>Fixed Amount (₹)</option>
              </select>
            </div>
            <div class="col-6">
              <label class="form-label small fw-semibold">Value *</label>
              <input type="number" step="0.01" min="0.01" max="{{ old('discount_type', 'percentage') === 'percentage' ? '100' : '' }}" name="discount_value" id="createDiscountValue" value="{{ old('discount_value') }}" class="form-control form-control-sm" required placeholder="10" />
              <div class="form-text small" id="createDiscountHint">1–100% for percentage, &gt; 0 for fixed.</div>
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
                <th class="text-end" style="width:210px;">Actions</th>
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
                      {{ $cp->discount_type === 'percentage' ? number_format((float) $cp->discount_value, 2) . '%' : '₹' . number_format((float) $cp->discount_value, 2) }}
                    </div>
                    @if ($cp->max_discount_amount)
                      <div class="small text-muted">Cap ₹{{ number_format((float) $cp->max_discount_amount, 0) }}</div>
                    @endif
                    @if ($cp->min_order_amount)
                      <div class="small text-muted">Min ₹{{ number_format((float) $cp->min_order_amount, 0) }}</div>
                    @endif
                  </td>
                  <td class="small">
                    <div>{{ $cp->usages_count ?? $cp->used_count ?? 0 }} / {{ $cp->usage_limit ?: '∞' }}</div>
                    @if ($cp->per_user_limit)
                      <div class="text-muted">Per user: {{ $cp->per_user_limit }}</div>
                    @endif
                  </td>
                  <td class="small text-muted">
                    {{ $cp->starts_at ? $cp->starts_at->format('M d, Y') : 'Immediate' }} →
                    {{ $cp->expires_at ? $cp->expires_at->format('M d, Y') : 'No expiry' }}
                    @if ($cp->expires_at && $cp->expires_at->isPast())
                      <div><span class="badge bg-warning-subtle text-warning-emphasis border">EXPIRED</span></div>
                    @elseif ($cp->starts_at && $cp->starts_at->isFuture())
                      <div><span class="badge bg-info-subtle text-info-emphasis border">SCHEDULED</span></div>
                    @endif
                  </td>
                  <td>
                    <span class="wm-status-badge {{ $cp->is_active ? 'wm-status-active' : 'wm-status-inactive' }}">
                      {{ $cp->is_active ? 'ACTIVE' : 'INACTIVE' }}
                    </span>
                  </td>
                  <td class="text-end">
                    <div class="d-inline-flex gap-1">
                      <button
                        type="button"
                        class="btn btn-sm btn-outline-secondary js-edit-coupon-btn"
                        data-bs-toggle="modal"
                        data-bs-target="#adminEditCouponModal"
                        data-action="{{ route('admin.coupons.update', $cp) }}"
                        data-code="{{ $cp->code }}"
                        data-title="{{ $cp->title }}"
                        data-discount-type="{{ $cp->discount_type }}"
                        data-discount-value="{{ $cp->discount_value }}"
                        data-max-discount="{{ $cp->max_discount_amount !== null ? (string) $cp->max_discount_amount : '' }}"
                        data-min-order="{{ $cp->min_order_amount !== null ? (string) $cp->min_order_amount : '' }}"
                        data-category="{{ $cp->applicable_category_code ?? '' }}"
                        data-usage-limit="{{ $cp->usage_limit !== null ? (string) $cp->usage_limit : '' }}"
                        data-per-user-limit="{{ $cp->per_user_limit !== null ? (string) $cp->per_user_limit : '' }}"
                        data-starts-at="{{ $cp->starts_at ? $cp->starts_at->format('Y-m-d') : '' }}"
                        data-expires-at="{{ $cp->expires_at ? $cp->expires_at->format('Y-m-d') : '' }}"
                        data-is-active="{{ $cp->is_active ? '1' : '0' }}"
                      >Edit</button>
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
                      <form method="POST" action="{{ route('admin.coupons.destroy', $cp) }}" class="d-inline" onsubmit="return confirm('Archive coupon {{ $cp->code }}? Historical usage records will be preserved.');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-sm btn-outline-danger">Archive</button>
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

  <!-- Archived Coupons & Usage Audit History -->
  <div class="row g-4 mt-2">
    <div class="col-12 col-xl-5">
      <section class="wm-table-card">
        <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
          <div>
            <h2 class="section-card-title mb-0">Archived Coupons</h2>
            <p class="small text-muted mb-0">Soft-deleted promos kept for audit &amp; billing traceability.</p>
          </div>
          <span class="badge text-bg-secondary">{{ isset($archivedCoupons) ? $archivedCoupons->count() : 0 }}</span>
        </div>
        <div class="wm-table-scroll">
          <table class="wm-table">
            <thead>
              <tr>
                <th>Code &amp; Title</th>
                <th>Usages</th>
                <th>Archived At</th>
              </tr>
            </thead>
            <tbody>
              @forelse ($archivedCoupons ?? [] as $arch)
                <tr>
                  <td>
                    <div class="fw-bold font-monospace">{{ $arch->code }}</div>
                    <div class="small text-muted">{{ $arch->title }}</div>
                  </td>
                  <td class="small fw-semibold">{{ $arch->usages_count ?? $arch->used_count ?? 0 }}</td>
                  <td class="small text-muted">{{ $arch->deleted_at?->format('M d, Y H:i') }}</td>
                </tr>
              @empty
                <tr>
                  <td colspan="3" class="text-center py-4 text-muted">No archived coupons.</td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </section>
    </div>

    <div class="col-12 col-xl-7">
      <section class="wm-table-card">
        <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
          <div>
            <h2 class="section-card-title mb-0">Coupon Usage Audit History</h2>
            <p class="small text-muted mb-0">Historical customer redemptions preserved across edits &amp; archival.</p>
          </div>
          <span class="badge text-bg-light border text-dark">{{ isset($recentUsages) ? $recentUsages->count() : 0 }} shown</span>
        </div>
        <div class="wm-table-scroll">
          <table class="wm-table">
            <thead>
              <tr>
                <th>Coupon</th>
                <th>Customer</th>
                <th>Booking</th>
                <th class="text-end">Discount</th>
              </tr>
            </thead>
            <tbody>
              @forelse ($recentUsages ?? [] as $usage)
                <tr>
                  <td>
                    <span class="fw-bold font-monospace">{{ $usage->coupon?->code ?? '—' }}</span>
                    @if ($usage->coupon?->trashed())
                      <span class="badge bg-secondary-subtle text-secondary-emphasis ms-1">ARCHIVED</span>
                    @endif
                  </td>
                  <td class="small">
                    <div>{{ $usage->user?->name ?? 'Customer #' . $usage->user_id }}</div>
                    <div class="text-muted">{{ $usage->user?->email }}</div>
                  </td>
                  <td class="small">
                    <div class="font-monospace">{{ $usage->booking?->booking_reference ?? '#' . $usage->booking_id }}</div>
                    <div class="text-muted">{{ $usage->created_at?->format('M d, Y H:i') }}</div>
                  </td>
                  <td class="text-end fw-semibold">₹{{ number_format((float) $usage->discount_amount, 2) }}</td>
                </tr>
              @empty
                <tr>
                  <td colspan="4" class="text-center py-4 text-muted">No coupon usages recorded yet.</td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </section>
    </div>
  </div>

  <!-- Edit Coupon Modal -->
  <div class="modal fade" id="adminEditCouponModal" tabindex="-1" aria-labelledby="adminEditCouponLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
      <div class="modal-content">
        <form id="adminCouponEditForm" method="POST" action="#">
          @csrf
          @method('PATCH')
          <div class="modal-header">
            <h5 class="modal-title fw-bold" id="adminEditCouponLabel">Edit Coupon</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div class="modal-body">
            <div class="row g-3">
              <div class="col-md-4">
                <label class="form-label small fw-semibold" for="editCouponCode">Code *</label>
                <input type="text" name="code" id="editCouponCode" class="form-control form-control-sm text-uppercase" required maxlength="50" />
              </div>
              <div class="col-md-8">
                <label class="form-label small fw-semibold" for="editCouponTitle">Title *</label>
                <input type="text" name="title" id="editCouponTitle" class="form-control form-control-sm" required maxlength="140" />
              </div>

              <div class="col-md-4">
                <label class="form-label small fw-semibold" for="editDiscountType">Discount Type *</label>
                <select name="discount_type" id="editDiscountType" class="form-select form-select-sm" required>
                  <option value="percentage">Percentage (%)</option>
                  <option value="fixed">Fixed Amount (₹)</option>
                </select>
              </div>
              <div class="col-md-4">
                <label class="form-label small fw-semibold" for="editDiscountValue">Value *</label>
                <input type="number" step="0.01" min="0.01" max="100" name="discount_value" id="editDiscountValue" class="form-control form-control-sm" required />
              </div>
              <div class="col-md-4">
                <label class="form-label small fw-semibold" for="editMaxDiscount">Max Discount (₹)</label>
                <input type="number" step="0.01" min="0" name="max_discount_amount" id="editMaxDiscount" class="form-control form-control-sm" placeholder="Optional" />
              </div>

              <div class="col-md-4">
                <label class="form-label small fw-semibold" for="editMinOrder">Min Order (₹)</label>
                <input type="number" step="0.01" min="0" name="min_order_amount" id="editMinOrder" class="form-control form-control-sm" placeholder="Optional" />
              </div>
              <div class="col-md-4">
                <label class="form-label small fw-semibold" for="editCategoryCode">Category Restriction</label>
                <select name="applicable_category_code" id="editCategoryCode" class="form-select form-select-sm">
                  <option value="">All Categories</option>
                  @foreach ($categories as $cat)
                    <option value="{{ $cat->code }}">{{ $cat->name }} ({{ $cat->code }})</option>
                  @endforeach
                </select>
              </div>
              <div class="col-md-2">
                <label class="form-label small fw-semibold" for="editUsageLimit">Total Limit</label>
                <input type="number" min="1" name="usage_limit" id="editUsageLimit" class="form-control form-control-sm" placeholder="Unlimited" />
              </div>
              <div class="col-md-2">
                <label class="form-label small fw-semibold" for="editPerUserLimit">Per User</label>
                <input type="number" min="1" name="per_user_limit" id="editPerUserLimit" class="form-control form-control-sm" placeholder="Unlimited" />
              </div>

              <div class="col-md-4">
                <label class="form-label small fw-semibold" for="editStartsAt">Starts At</label>
                <input type="date" name="starts_at" id="editStartsAt" class="form-control form-control-sm" />
              </div>
              <div class="col-md-4">
                <label class="form-label small fw-semibold" for="editExpiresAt">Expires At</label>
                <input type="date" name="expires_at" id="editExpiresAt" class="form-control form-control-sm" />
              </div>
              <div class="col-md-4 d-flex align-items-end">
                <div class="form-check mb-1">
                  <input type="checkbox" class="form-check-input" id="editCouponActiveCheck" name="is_active" value="1" />
                  <label class="form-check-label small fw-semibold" for="editCouponActiveCheck">Coupon is active</label>
                </div>
              </div>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-sm btn-primary fw-semibold px-3">Save Changes</button>
          </div>
        </form>
      </div>
    </div>
  </div>
@endsection

@push('scripts')
  <script>
    document.addEventListener('DOMContentLoaded', function () {
      function syncDiscountInput(typeSelect, valueInput) {
        if (!typeSelect || !valueInput) return;
        if (typeSelect.value === 'percentage') {
          valueInput.setAttribute('max', '100');
        } else {
          valueInput.removeAttribute('max');
        }
      }

      const createType = document.getElementById('createDiscountType');
      const createValue = document.getElementById('createDiscountValue');
      createType?.addEventListener('change', function () {
        syncDiscountInput(createType, createValue);
      });
      syncDiscountInput(createType, createValue);

      const editForm = document.getElementById('adminCouponEditForm');
      const editType = document.getElementById('editDiscountType');
      const editValue = document.getElementById('editDiscountValue');
      editType?.addEventListener('change', function () {
        syncDiscountInput(editType, editValue);
      });

      document.querySelectorAll('.js-edit-coupon-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
          if (!editForm) return;
          editForm.action = btn.dataset.action || '#';
          document.getElementById('editCouponCode').value = btn.dataset.code || '';
          document.getElementById('editCouponTitle').value = btn.dataset.title || '';
          editType.value = btn.dataset.discountType || 'percentage';
          editValue.value = btn.dataset.discountValue || '';
          syncDiscountInput(editType, editValue);
          document.getElementById('editMaxDiscount').value = btn.dataset.maxDiscount || '';
          document.getElementById('editMinOrder').value = btn.dataset.minOrder || '';
          document.getElementById('editCategoryCode').value = btn.dataset.category || '';
          document.getElementById('editUsageLimit').value = btn.dataset.usageLimit || '';
          document.getElementById('editPerUserLimit').value = btn.dataset.perUserLimit || '';
          document.getElementById('editStartsAt').value = btn.dataset.startsAt || '';
          document.getElementById('editExpiresAt').value = btn.dataset.expiresAt || '';
          document.getElementById('editCouponActiveCheck').checked = btn.dataset.isActive === '1';
        });
      });
    });
  </script>
@endpush

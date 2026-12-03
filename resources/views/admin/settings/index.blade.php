@extends('layouts.adminpanel')

@section('title', 'Platform Settings — Super Admin')
@section('portal_mode', 'admin')
@section('active_menu', 'settings')

@push('styles')
  <link rel="stylesheet" href="{{ asset('vendor-panel/css/workspace-management.css') }}" />
@endpush

@section('content')
  <section class="wm-header-row">
    <div>
      <h1 class="wm-page-title">Platform System Settings</h1>
      <p class="wm-page-subtitle">Configure runtime booking holds, feature flags, and operational parameters.</p>
    </div>
  </section>

  <div class="row g-4">
    <div class="col-12 col-xl-4">
      <div class="surface-card">
        <h2 class="section-card-title">Add / Update Setting</h2>
        <form id="adminSettingUpsertForm" method="POST" action="{{ route('admin.settings.upsert') }}">
          @csrf
          @method('PUT')
          <div class="mb-2">
            <label class="form-label small fw-semibold">Setting Key *</label>
            <input type="text" name="key" id="settingKeyInput" value="{{ old('key') }}" class="form-control form-control-sm font-monospace" required maxlength="100" placeholder="booking_hold_minutes" />
          </div>
          <div class="row g-2 mb-2">
            <div class="col-6">
              <label class="form-label small fw-semibold">Value Type *</label>
              <select name="value_type" id="settingTypeInput" class="form-select form-select-sm" required>
                @foreach (['string', 'boolean', 'integer', 'decimal', 'json'] as $vt)
                  <option value="{{ $vt }}" {{ old('value_type') === $vt ? 'selected' : '' }}>{{ $vt }}</option>
                @endforeach
              </select>
            </div>
            <div class="col-6">
              <label class="form-label small fw-semibold">Group</label>
              <input type="text" name="group" id="settingGroupInput" value="{{ old('group', 'general') }}" class="form-control form-control-sm" maxlength="60" />
            </div>
          </div>
          <div class="mb-2">
            <label class="form-label small fw-semibold">Value</label>
            <textarea name="value" id="settingValueInput" rows="2" class="form-control form-control-sm font-monospace" maxlength="2000" placeholder="e.g. 15 or true">{{ old('value') }}</textarea>
          </div>
          <div class="mb-2">
            <label class="form-label small fw-semibold">Description</label>
            <input type="text" name="description" id="settingDescInput" value="{{ old('description') }}" class="form-control form-control-sm" maxlength="500" />
          </div>
          <div class="form-check mb-3">
            <input type="checkbox" class="form-check-input" name="is_public" id="settingPublicInput" value="1" />
            <label class="form-check-label small fw-semibold" for="settingPublicInput">Expose in public configuration</label>
          </div>
          <button type="submit" class="btn btn-primary btn-sm fw-semibold w-100">Save Setting</button>
        </form>
      </div>
    </div>

    <div class="col-12 col-xl-8">
      <section class="wm-table-card">
        <div class="wm-table-scroll">
          <table class="wm-table">
            <thead>
              <tr>
                <th>Key &amp; Group</th>
                <th>Value</th>
                <th>Type</th>
                <th>Visibility</th>
                <th>Updated By</th>
                <th class="text-end">Action</th>
              </tr>
            </thead>
            <tbody>
              @forelse ($settings as $st)
                <tr>
                  <td>
                    <div class="fw-semibold font-monospace">{{ $st->key }}</div>
                    <span class="wm-category-pill">{{ $st->group ?: 'general' }}</span>
                    @if ($st->description)
                      <div class="small text-muted mt-1">{{ $st->description }}</div>
                    @endif
                  </td>
                  <td class="font-monospace small">{{ \Illuminate\Support\Str::limit((string) $st->value, 80) ?: '—' }}</td>
                  <td><span class="small text-muted">{{ $st->value_type }}</span></td>
                  <td>
                    <span class="wm-status-badge {{ $st->is_public ? 'wm-status-active' : 'wm-status-inactive' }}">
                      {{ $st->is_public ? 'PUBLIC' : 'PRIVATE' }}
                    </span>
                  </td>
                  <td class="small text-muted">{{ $st->updater?->email ?: 'System' }}</td>
                  <td class="text-end">
                    <button
                      type="button"
                      class="btn btn-sm btn-outline-primary js-edit-setting"
                      data-key="{{ $st->key }}"
                      data-type="{{ $st->value_type }}"
                      data-group="{{ $st->group }}"
                      data-value="{{ $st->value }}"
                      data-desc="{{ $st->description }}"
                      data-public="{{ $st->is_public ? '1' : '0' }}"
                    >Edit</button>
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="6" class="text-center py-4 text-muted">No custom system settings stored yet.</td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </section>
    </div>
  </div>
@endsection

@push('scripts')
  <script>
    document.addEventListener('DOMContentLoaded', function () {
      document.querySelectorAll('.js-edit-setting').forEach(function (btn) {
        btn.addEventListener('click', function () {
          document.getElementById('settingKeyInput').value = btn.getAttribute('data-key') || '';
          document.getElementById('settingTypeInput').value = btn.getAttribute('data-type') || 'string';
          document.getElementById('settingGroupInput').value = btn.getAttribute('data-group') || 'general';
          document.getElementById('settingValueInput').value = btn.getAttribute('data-value') || '';
          document.getElementById('settingDescInput').value = btn.getAttribute('data-desc') || '';
          document.getElementById('settingPublicInput').checked = btn.getAttribute('data-public') === '1';
          document.getElementById('settingValueInput').focus();
        });
      });
    });
  </script>
@endpush

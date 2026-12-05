@extends('layouts.website')

@section('title', 'My Profile — SpaceWorq')
@section('body_class', 'expansion-page-body')
@section('active_nav', 'profile')

@push('styles')
  @include('customer.auth._styles')
  <style>
    .customer-profile-shell {
      padding: 40px 0 64px;
    }
    .customer-profile-grid {
      display: grid;
      grid-template-columns: 1.4fr 1fr;
      gap: 24px;
      align-items: start;
    }
    .customer-panel-card {
      background: #FFFFFF;
      border: 1px solid rgba(200, 225, 226, 0.75);
      border-radius: 16px;
      padding: 28px 30px;
      box-shadow: 0 2px 10px rgba(0, 0, 0, 0.03);
    }
    .customer-panel-title {
      font-size: 1.25rem;
      font-weight: 800;
      color: #17363B;
      margin-bottom: 6px;
    }
    .customer-panel-sub {
      font-size: 0.9rem;
      color: #6B858A;
      margin-bottom: 22px;
    }
    .profile-row-2 {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 14px;
    }
    @media (max-width: 900px) {
      .customer-profile-grid,
      .profile-row-2 {
        grid-template-columns: 1fr;
      }
    }
  </style>
@endpush

@section('content')
  <main class="customer-profile-shell">
    <div class="container">
      <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:12px; margin-bottom:24px;">
        <div>
          <span style="font-size:0.78rem; font-weight:700; color:var(--primary); text-transform:uppercase; letter-spacing:1px;">Customer Account</span>
          <h1 style="font-size:1.85rem; font-weight:800; color:#17363B; margin-top:4px;">{{ $user->first_name }} {{ $user->last_name }}</h1>
          <p style="font-size:0.92rem; color:#6B858A;">{{ $user->email }} @if($user->mobile) • {{ $user->mobile }} @endif</p>
        </div>
        <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
          <a href="{{ route('home') }}" class="nav-signin-btn" style="border:1px solid var(--border-color); padding:10px 18px; text-decoration:none; display:inline-flex; align-items:center; gap:6px;">
            &larr; Back to Workspaces
          </a>
          <form method="POST" action="{{ route('logout') }}" style="margin:0;">
            @csrf
            <button type="submit" class="nav-signin-btn" style="border:1px solid var(--border-color); padding:10px 20px;">Sign Out</button>
          </form>
        </div>
      </div>

      <div class="customer-profile-grid">
        <section class="customer-panel-card">
          <h2 class="customer-panel-title">Profile Details</h2>
          <p class="customer-panel-sub">Update your personal details and corporate billing information.</p>

          <form id="customerProfileForm" method="POST" action="{{ route('customer.profile.update') }}">
            @csrf
            @method('PATCH')

            <div class="profile-row-2">
              <div class="auth-field">
                <label class="auth-label" for="profileFirstName">First Name</label>
                <div class="auth-input-wrap">
                  <input type="text" class="auth-input" id="profileFirstName" name="first_name" value="{{ old('first_name', $user->first_name) }}" required />
                </div>
              </div>

              <div class="auth-field">
                <label class="auth-label" for="profileLastName">Last Name</label>
                <div class="auth-input-wrap">
                  <input type="text" class="auth-input" id="profileLastName" name="last_name" value="{{ old('last_name', $user->last_name) }}" required />
                </div>
              </div>
            </div>

            <div class="profile-row-2">
              <div class="auth-field">
                <label class="auth-label" for="profileMobile">Mobile (10 digits)</label>
                <div class="auth-input-wrap">
                  <input type="tel" class="auth-input" id="profileMobile" name="mobile" value="{{ old('mobile', $user->mobile) }}" maxlength="10" placeholder="9876543210" />
                </div>
              </div>

              <div class="auth-field">
                <label class="auth-label" for="profileCity">Preferred City</label>
                <div class="auth-input-wrap">
                  <select class="auth-input" id="profileCity" name="preferred_city_id">
                    <option value="">Select preferred city</option>
                    @foreach ($cities as $city)
                      <option value="{{ $city->id }}" {{ (string) old('preferred_city_id', $profile?->preferred_city_id) === (string) $city->id ? 'selected' : '' }}>
                        {{ $city->name }}
                      </option>
                    @endforeach
                  </select>
                </div>
              </div>
            </div>

            <div class="profile-row-2">
              <div class="auth-field">
                <label class="auth-label" for="profileCompany">Company Name</label>
                <div class="auth-input-wrap">
                  <input type="text" class="auth-input" id="profileCompany" name="company_name" value="{{ old('company_name', $profile?->company_name) }}" placeholder="Acme Labs Pvt Ltd" />
                </div>
              </div>

              <div class="auth-field">
                <label class="auth-label" for="profileGstin">GSTIN (Optional)</label>
                <div class="auth-input-wrap">
                  <input type="text" class="auth-input" id="profileGstin" name="gstin" value="{{ old('gstin', $profile?->gstin) }}" placeholder="29ABCDE1234F1Z5" />
                </div>
              </div>
            </div>

            <div class="auth-field">
              <label class="auth-label" for="profileAddress">Billing Address</label>
              <div class="auth-input-wrap">
                <textarea class="auth-input" id="profileAddress" name="billing_address" rows="3" style="padding:4px 0; resize:vertical;">{{ old('billing_address', $profile?->billing_address) }}</textarea>
              </div>
            </div>

            <button type="submit" class="btn-auth-submit" style="margin-top:8px;">Save Profile Changes</button>
          </form>
        </section>

        <section class="customer-panel-card">
          <h2 class="customer-panel-title">Change Password</h2>
          <p class="customer-panel-sub">Use at least 8 characters to keep your account secure.</p>

          <form id="customerPasswordForm" method="POST" action="{{ route('customer.password.change') }}">
            @csrf

            <div class="auth-field">
              <label class="auth-label" for="currentPassword">Current Password</label>
              <div class="auth-input-wrap">
                <input type="password" class="auth-input" id="currentPassword" name="current_password" required autocomplete="current-password" />
              </div>
            </div>

            <div class="auth-field">
              <label class="auth-label" for="newPassword">New Password</label>
              <div class="auth-input-wrap">
                <input type="password" class="auth-input" id="newPassword" name="password" required autocomplete="new-password" />
              </div>
            </div>

            <div class="auth-field">
              <label class="auth-label" for="newPasswordConfirm">Confirm New Password</label>
              <div class="auth-input-wrap">
                <input type="password" class="auth-input" id="newPasswordConfirm" name="password_confirmation" required autocomplete="new-password" />
              </div>
            </div>

            <button type="submit" class="btn-auth-submit" style="margin-top:8px;">Update Password</button>
          </form>
        </section>
      </div>

      <div class="customer-profile-grid" style="margin-top:24px;">
        <section class="customer-panel-card">
          <h2 class="customer-panel-title">My Instant Bookings</h2>
          <p class="customer-panel-sub">Your recent workspace bookings and payment statuses.</p>
          @if (($bookings ?? collect())->isEmpty())
            <p style="font-size:0.9rem; color:#6B858A;">No instant bookings yet.</p>
          @else
            <div style="overflow-x:auto;">
              <table style="width:100%; border-collapse:collapse; font-size:0.88rem;">
                <thead>
                  <tr style="border-bottom:1px solid #E2ECEE; text-align:left; color:#6B858A;">
                    <th style="padding:8px 6px;">Ref</th>
                    <th style="padding:8px 6px;">Workspace</th>
                    <th style="padding:8px 6px;">Date</th>
                    <th style="padding:8px 6px;">Slot</th>
                    <th style="padding:8px 6px;">Seats</th>
                    <th style="padding:8px 6px;">Total</th>
                    <th style="padding:8px 6px;">Status</th>
                    <th style="padding:8px 6px;">Payment</th>
                    <th style="padding:8px 6px;">Action</th>
                  </tr>
                </thead>
                <tbody>
                  @foreach ($bookings as $bk)
                    @php
                      $__upperStatus = strtoupper((string) $bk->status);
                      $__upperPayment = strtoupper((string) $bk->payment_status);
                      $__isSettled = in_array($__upperPayment, ['PAID', 'PARTIALLY_REFUNDED', 'REFUNDED'], true);
                      $__isPaid = in_array($__upperPayment, ['PAID', 'PARTIALLY_REFUNDED'], true);
                      $__canPay = !$__isSettled && !in_array($__upperStatus, ['CANCELLED', 'EXPIRED', 'COMPLETED'], true);
                      $__canCancel = !in_array($__upperStatus, ['CANCELLED', 'EXPIRED', 'COMPLETED'], true);
                      $__paidPayment = $bk->paymentTransactions->firstWhere('status', 'CAPTURED')
                        ?? $bk->paymentTransactions->firstWhere('status', 'PARTIALLY_REFUNDED')
                        ?? $bk->paymentTransactions->first();
                    @endphp
                    <tr style="border-bottom:1px solid #F1F6F7;">
                      <td style="padding:8px 6px; font-weight:600;">{{ $bk->booking_reference }}</td>
                      <td style="padding:8px 6px;">{{ $bk->workspace?->name ?? 'Workspace' }}</td>
                      <td style="padding:8px 6px;">{{ $bk->booking_date?->toDateString() }}</td>
                      <td style="padding:8px 6px;">{{ ucfirst($bk->slot ?? 'fullday') }}</td>
                      <td style="padding:8px 6px;">{{ $bk->seat_count }}</td>
                      <td style="padding:8px 6px;">₹{{ number_format((float) $bk->total_amount, 2) }}</td>
                      <td style="padding:8px 6px;">{{ $bk->status === 'PENDING_PAYMENT' ? 'Pending Payment' : $bk->status }}</td>
                      <td style="padding:8px 6px;">
                        <div>{{ $bk->payment_status }}</div>
                        @if ($__isPaid && $__paidPayment?->gateway_payment_id)
                          <div style="font-size:0.75rem; color:#6B858A;">{{ $__paidPayment->gateway_payment_id }}</div>
                        @endif
                      </td>
                      <td style="padding:8px 6px; white-space:nowrap;">
                        @if ($__isPaid)
                          <button
                            type="button"
                            class="btn btn-sm btn-outline-primary js-customer-receipt"
                            data-ref="{{ $bk->booking_reference }}"
                            data-workspace="{{ $bk->workspace?->name ?? 'Workspace' }}"
                            data-address="{{ $bk->workspace?->address_line ?? '' }}"
                            data-date="{{ $bk->booking_date?->toDateString() }}"
                            data-slot="{{ ucfirst($bk->slot ?? 'fullday') }}"
                            data-seats="{{ $bk->seat_count }}"
                            data-subtotal="₹{{ number_format((float) $bk->subtotal_amount, 2) }}"
                            data-discount="₹{{ number_format((float) $bk->discount_amount, 2) }}"
                            data-tax="₹{{ number_format((float) $bk->tax_amount, 2) }}"
                            data-total="₹{{ number_format((float) $bk->total_amount, 2) }}"
                            data-payment-id="{{ $__paidPayment?->gateway_payment_id ?? '—' }}"
                            data-order-id="{{ $__paidPayment?->gateway_order_id ?? '—' }}"
                            data-paid-at="{{ optional($__paidPayment?->verified_at ?? $__paidPayment?->created_at)->format('M d, Y H:i') ?? '—' }}"
                            style="padding:4px 10px; font-size:0.78rem; margin-right:4px;"
                          >Receipt</button>
                        @endif
                        @if ($__canPay)
                          <button type="button" class="btn btn-sm btn-primary js-customer-pay-now" data-booking-id="{{ $bk->id }}" data-booking-ref="{{ $bk->booking_reference }}" style="padding:4px 10px; font-size:0.78rem; margin-right:4px;">Pay Now</button>
                        @endif
                        @if ($__canCancel)
                          <button type="button" class="btn btn-sm btn-outline-danger js-customer-cancel-booking" data-booking-id="{{ $bk->id }}" data-booking-ref="{{ $bk->booking_reference }}" style="padding:4px 10px; font-size:0.78rem;">Cancel</button>
                        @endif
                      </td>
                    </tr>
                  @endforeach
                </tbody>
              </table>
            </div>
          @endif
        </section>

        <section class="customer-panel-card">
          <h2 class="customer-panel-title">My Reserve Requests</h2>
          <p class="customer-panel-sub">Your submitted long-term or custom reservation requests.</p>
          @if (($reserveRequests ?? collect())->isEmpty())
            <p style="font-size:0.9rem; color:#6B858A;">No reserve requests submitted yet.</p>
          @else
            <div style="overflow-x:auto;">
              <table style="width:100%; border-collapse:collapse; font-size:0.88rem;">
                <thead>
                  <tr style="border-bottom:1px solid #E2ECEE; text-align:left; color:#6B858A;">
                    <th style="padding:8px 6px;">Code</th>
                    <th style="padding:8px 6px;">Workspace</th>
                    <th style="padding:8px 6px;">Move-in</th>
                    <th style="padding:8px 6px;">Seats</th>
                    <th style="padding:8px 6px;">Status</th>
                  </tr>
                </thead>
                <tbody>
                  @foreach ($reserveRequests as $rr)
                    <tr style="border-bottom:1px solid #F1F6F7;">
                      <td style="padding:8px 6px; font-weight:600;">{{ $rr->request_code }}</td>
                      <td style="padding:8px 6px;">{{ $rr->workspace?->name ?? 'Workspace' }}</td>
                      <td style="padding:8px 6px;">{{ $rr->move_in_date?->toDateString() ?? '—' }}</td>
                      <td style="padding:8px 6px;">{{ $rr->requested_seats ?? '—' }}</td>
                      <td style="padding:8px 6px;">{{ $rr->status }}</td>
                    </tr>
                  @endforeach
                </tbody>
              </table>
            </div>
          @endif
        </section>
      </div>
    </div>
  <div id="customerReceiptModal" style="display:none; position:fixed; inset:0; background:rgba(15,23,42,0.55); z-index:1050; align-items:center; justify-content:center; padding:16px;">
    <div style="background:#fff; border-radius:14px; max-width:480px; width:100%; padding:24px; box-shadow:0 20px 50px rgba(0,0,0,0.2);">
      <div style="display:flex; justify-content:space-between; align-items:center; border-bottom:1px solid #E2ECEE; padding-bottom:12px; margin-bottom:14px;">
        <div>
          <div style="font-size:0.75rem; font-weight:700; color:#0D9488; text-transform:uppercase;">SpaceWorq Payment Receipt</div>
          <h3 id="rcptRef" style="margin:2px 0 0; font-size:1.1rem; font-weight:700; color:#0F172A;"></h3>
        </div>
        <button type="button" id="closeReceiptModalBtn" style="border:none; background:none; font-size:1.4rem; cursor:pointer; color:#64748B;">&times;</button>
      </div>
      <div id="rcptBody" style="font-size:0.88rem; color:#334155; display:grid; gap:8px;"></div>
      <div style="display:flex; justify-content:flex-end; gap:8px; margin-top:18px; border-top:1px solid #E2ECEE; padding-top:14px;">
        <button type="button" id="printReceiptBtn" class="btn btn-sm btn-primary" style="padding:6px 14px;">Print / Save PDF</button>
        <button type="button" id="dismissReceiptBtn" class="btn btn-sm btn-outline-secondary" style="padding:6px 14px;">Close</button>
      </div>
    </div>
  </div>
@endsection

@push('scripts')
  <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
  <script>
    document.addEventListener('DOMContentLoaded', () => {
      // Dropdown + drawer + modal behaviors from website shell
      const partnerDropdownItem = document.getElementById('partnerDropdownItem');
      const partnerDropdownBtn = document.getElementById('partnerDropdownBtn');
      const partnerDropdownMenu = document.getElementById('partnerDropdownMenu');
      partnerDropdownBtn?.addEventListener('click', (e) => {
        e.stopPropagation();
        const isOpen = partnerDropdownMenu?.classList.contains('open');
        partnerDropdownMenu?.classList.toggle('open', !isOpen);
        partnerDropdownItem?.classList.toggle('open', !isOpen);
      });
      document.addEventListener('click', () => {
        partnerDropdownMenu?.classList.remove('open');
        partnerDropdownItem?.classList.remove('open');
      });

      const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

      document.querySelectorAll('.js-customer-pay-now').forEach((btn) => {
        btn.addEventListener('click', async () => {
          const bookingId = btn.getAttribute('data-booking-id');
          const bookingRef = btn.getAttribute('data-booking-ref') || '';
          btn.disabled = true;
          try {
            const resp = await fetch(`/bookings/${bookingId}/payments/initiate`, {
              method: 'POST',
              headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken },
              body: JSON.stringify({})
            });
            const json = await resp.json().catch(() => ({}));
            if (!resp.ok) {
              alert(json.message || 'Unable to initiate payment right now.');
              return;
            }
            const key = json.meta?.gateway_key_id;
            const orderId = json.data?.gateway_order_id;
            if (key && orderId && typeof window.Razorpay === 'function') {
              const rzp = new window.Razorpay({
                key,
                order_id: orderId,
                name: 'SpaceWorq',
                description: `Booking ${bookingRef}`,
                modal: {
                  ondismiss: () => { btn.disabled = false; }
                },
                handler: async (rzpRes) => {
                  const vResp = await fetch(`/bookings/${bookingId}/payments/verify`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken },
                    body: JSON.stringify({
                      razorpay_order_id: rzpRes.razorpay_order_id,
                      razorpay_payment_id: rzpRes.razorpay_payment_id,
                      razorpay_signature: rzpRes.razorpay_signature
                    })
                  });
                  if (vResp.ok) {
                    window.location.reload();
                  } else {
                    btn.disabled = false;
                    alert('Payment verification failed.');
                  }
                }
              });
              rzp.open();
              return;
            } else {
              alert('Razorpay Checkout is unavailable.');
            }
          } catch (err) {
            alert('Unable to initiate payment right now.');
          }
          btn.disabled = false;
        });
      });

      document.querySelectorAll('.js-customer-cancel-booking').forEach((btn) => {
        btn.addEventListener('click', async () => {
          const bookingId = btn.getAttribute('data-booking-id');
          const bookingRef = btn.getAttribute('data-booking-ref') || '';
          if (!window.confirm(`Cancel booking ${bookingRef}?`)) return;
          btn.disabled = true;
          try {
            const resp = await fetch(`/bookings/${bookingId}/cancel`, {
              method: 'POST',
              headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken },
              body: JSON.stringify({ reason: 'Cancelled by customer from profile' })
            });
            const json = await resp.json().catch(() => ({}));
            if (!resp.ok) {
              alert(json.message || 'Unable to cancel this booking.');
              return;
            }
            window.location.reload();
          } finally {
            btn.disabled = false;
          }
        });
      });

      const rcptModal = document.getElementById('customerReceiptModal');
      const rcptRef = document.getElementById('rcptRef');
      const rcptBody = document.getElementById('rcptBody');
      const closeRcpt = () => { if (rcptModal) rcptModal.style.display = 'none'; };
      document.getElementById('closeReceiptModalBtn')?.addEventListener('click', closeRcpt);
      document.getElementById('dismissReceiptBtn')?.addEventListener('click', closeRcpt);
      document.getElementById('printReceiptBtn')?.addEventListener('click', () => window.print());
      rcptModal?.addEventListener('click', (e) => { if (e.target === rcptModal) closeRcpt(); });

      document.querySelectorAll('.js-customer-receipt').forEach((btn) => {
        btn.addEventListener('click', () => {
          if (!rcptModal || !rcptRef || !rcptBody) return;
          rcptRef.textContent = btn.getAttribute('data-ref') || '';
          const rows = [
            ['Workspace', btn.getAttribute('data-workspace')],
            ['Address', btn.getAttribute('data-address') || '—'],
            ['Booking Date', btn.getAttribute('data-date')],
            ['Slot', btn.getAttribute('data-slot')],
            ['Seats', btn.getAttribute('data-seats')],
            ['Subtotal', btn.getAttribute('data-subtotal')],
            ['Discount', btn.getAttribute('data-discount')],
            ['GST', btn.getAttribute('data-tax')],
            ['Total Paid', btn.getAttribute('data-total')],
            ['Payment ID', btn.getAttribute('data-payment-id')],
            ['Order ID', btn.getAttribute('data-order-id')],
            ['Paid At', btn.getAttribute('data-paid-at')],
          ];
          rcptBody.innerHTML = rows.map(([k, v]) => {
            const safeVal = String(v ?? '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
            return `<div style="display:flex; justify-content:space-between; gap:12px;"><span style="color:#64748B;">${k}</span><strong style="text-align:right;">${safeVal}</strong></div>`;
          }).join('');
          rcptModal.style.display = 'flex';
        });
      });
    });
  </script>
@endpush

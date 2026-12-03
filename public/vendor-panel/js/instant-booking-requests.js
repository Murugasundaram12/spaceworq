/**
 * AdminPanel — Instant Booking Requests Filtering, Status Transitions, Staff Assignment & Past Reset
 */
(function () {
  "use strict";

  const BOOT = window.__SW_INSTANT_BOOKINGS_DATA__ || { bookings: [], staff: [], statuses: [], routes: {} };
  const ALL_STATUSES = Array.isArray(BOOT.statuses) && BOOT.statuses.length
    ? BOOT.statuses
    : ["Upcoming", "Active", "In Progress", "Review", "Completed", "Cancelled"];
  const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]')?.getAttribute("content") || "";

  const BOOKINGS = Array.isArray(BOOT.bookings) ? BOOT.bookings : [];
  const STAFF_LIST = Array.isArray(BOOT.staff) ? BOOT.staff : [];

  const state = {
    workspace: "all",
    status: "all",
  };

  function escapeHtml(value) {
    return String(value ?? "")
      .replace(/&/g, "&amp;")
      .replace(/</g, "&lt;")
      .replace(/>/g, "&gt;")
      .replace(/"/g, "&quot;")
      .replace(/'/g, "&#39;");
  }

  function showToast(msg, isError = false) {
    const banner = document.getElementById("resetToastBanner");
    const textEl = document.getElementById("resetToastText");
    if (!banner || !textEl) return;
    textEl.textContent = msg;
    banner.style.background = isError ? "#fef2f2" : "#ecfdf5";
    banner.style.color = isError ? "#991b1b" : "#065f46";
    banner.style.borderColor = isError ? "#fecaca" : "#a7f3d0";
    banner.classList.add("show");
  }

  document.getElementById("closeResetToastBtn")?.addEventListener("click", function () {
    document.getElementById("resetToastBanner")?.classList.remove("show");
  });

  function getWorkspaceFiltered() {
    if (state.workspace === "all") return BOOKINGS;
    return BOOKINGS.filter(function (b) {
      return b.workspaceKey === state.workspace;
    });
  }

  function getFullyFiltered() {
    const byWs = getWorkspaceFiltered();
    if (state.status === "all") return byWs;
    return byWs.filter(function (b) {
      return b.status === state.status;
    });
  }

  function updateStatusCounts() {
    const byWs = getWorkspaceFiltered();
    const counts = { all: byWs.length, PENDING_PAYMENT: 0 };
    ALL_STATUSES.forEach(function (st) {
      counts[st] = 0;
    });
    byWs.forEach(function (b) {
      if (Object.prototype.hasOwnProperty.call(counts, b.status)) {
        counts[b.status]++;
      }
    });

    document.querySelectorAll("[data-count-status]").forEach(function (badge) {
      const key = badge.getAttribute("data-count-status");
      badge.textContent = String(counts[key] ?? 0);
    });
  }

  function formatStatusLabel(status) {
    return status === "PENDING_PAYMENT" ? "Pending Payment" : status;
  }

  function getStatusClass(status) {
    const map = {
      PENDING_PAYMENT: "rr-pill-review",
      Upcoming: "rr-pill-open",
      Active: "rr-pill-progress",
      "In Progress": "rr-pill-progress",
      Review: "rr-pill-review",
      Completed: "rr-pill-completed",
      Cancelled: "rr-pill-cancelled",
    };
    return map[status] || "rr-pill-open";
  }

  function renderTable() {
    const tbody = document.getElementById("instantBookingBody");
    if (!tbody) return;

    const rows = getFullyFiltered();
    if (!rows.length) {
      tbody.innerHTML = `
        <tr>
          <td colspan="9" class="rr-empty-cell">
            No instant booking requests found for this status.
          </td>
        </tr>`;
      return;
    }

    tbody.innerHTML = rows
      .map(function (b) {
        const staffOptions = ['<option value="">Unassigned</option>']
          .concat(
            STAFF_LIST.map(function (st) {
              const sel = Number(b.assignedStaffId) === Number(st.id) ? "selected" : "";
              return `<option value="${st.id}" ${sel}>${escapeHtml(st.name)}</option>`;
            })
          )
          .join("");

        const pendingOpt = b.status === "PENDING_PAYMENT"
          ? '<option value="PENDING_PAYMENT" selected disabled>Pending Payment</option>'
          : "";
        const statusOptions = pendingOpt + ALL_STATUSES.map(function (st) {
          const sel = b.status === st ? "selected" : "";
          return `<option value="${escapeHtml(st)}" ${sel}>${escapeHtml(st)}</option>`;
        }).join("");

        const seatLabel = Number(b.seatCount) === 1 ? "Seat" : "Seats";

        return `
          <tr data-row-id="${b.id}">
            <td><span class="fw-semibold text-primary">${escapeHtml(b.bookingRef)}</span></td>
            <td>
              <div class="fw-semibold">${escapeHtml(b.requesterName)}</div>
              <div class="small text-muted">${escapeHtml(b.requesterEmail)}</div>
            </td>
            <td>${escapeHtml(b.workspaceName)}</td>
            <td>
              <div>${escapeHtml(b.bookingDate)} · ${escapeHtml(b.slotType)}</div>
              <div class="small text-muted">${escapeHtml(b.seatCount)} ${seatLabel} · ₹${Number(b.totalAmount || 0).toLocaleString("en-IN")} (${escapeHtml(b.paymentStatus)})</div>
            </td>
            <td>
              <span class="rr-status-pill ${getStatusClass(b.status)}">${escapeHtml(formatStatusLabel(b.status))}</span>
            </td>
            <td>
              <input type="text" class="form-control form-control-sm rr-remarks-input" data-remarks-id="${b.id}" value="${escapeHtml(b.remarks)}" placeholder="Add remarks..." />
            </td>
            <td>
              <select class="form-select form-select-sm rr-assign-select" data-assign-id="${b.id}">
                ${staffOptions}
              </select>
            </td>
            <td>
              <select class="form-select form-select-sm rr-status-select" data-status-id="${b.id}">
                ${statusOptions}
              </select>
            </td>
            <td class="small text-muted">${escapeHtml(b.updatedAt)}</td>
          </tr>`;
      })
      .join("");
  }

  function initDropdown(wrapId, toggleId, menuId, valueId, onSelect) {
    const wrap = document.getElementById(wrapId);
    const toggle = document.getElementById(toggleId);
    const menu = document.getElementById(menuId);
    const valEl = document.getElementById(valueId);
    if (!wrap || !toggle || !menu) return;

    toggle.addEventListener("click", function (e) {
      e.stopPropagation();
      const open = menu.classList.toggle("open");
      toggle.setAttribute("aria-expanded", String(open));
    });

    menu.addEventListener("click", function (e) {
      const opt = e.target.closest(".workspace-filter-option");
      if (!opt) return;
      const val = opt.getAttribute("data-value") || "all";
      menu.querySelectorAll(".workspace-filter-option").forEach(function (o) {
        o.classList.toggle("active", o === opt);
        o.setAttribute("aria-selected", String(o === opt));
      });
      if (valEl) valEl.textContent = opt.textContent.trim();
      menu.classList.remove("open");
      toggle.setAttribute("aria-expanded", "false");
      onSelect(val);
    });

    document.addEventListener("click", function (e) {
      if (!wrap.contains(e.target)) {
        menu.classList.remove("open");
        toggle.setAttribute("aria-expanded", "false");
      }
    });
  }

  function initStatusStrip() {
    const strip = document.getElementById("ibrStatusStrip");
    if (!strip) return;
    strip.addEventListener("click", function (e) {
      const pill = e.target.closest("[data-status]");
      if (!pill) return;
      state.status = pill.getAttribute("data-status") || "all";
      strip.querySelectorAll("[data-status]").forEach(function (p) {
        const active = p === pill;
        p.classList.toggle("active", active);
        p.setAttribute("aria-pressed", String(active));
      });
      renderTable();
    });
  }

  function initTableActions() {
    const tbody = document.getElementById("instantBookingBody");
    if (!tbody) return;

    tbody.addEventListener("change", async function (e) {
      const statusSel = e.target.closest("[data-status-id]");
      if (statusSel) {
        const id = Number(statusSel.getAttribute("data-status-id"));
        const booking = BOOKINGS.find((b) => b.id === id);
        if (!booking || !BOOT.routes?.statusTemplate) return;
        const remarksInput = tbody.querySelector(`[data-remarks-id="${id}"]`);
        const remarks = remarksInput ? remarksInput.value.trim() : booking.remarks;
        const url = BOOT.routes.statusTemplate.replace("__ID__", String(id));
        try {
          const resp = await fetch(url, {
            method: "PATCH",
            headers: {
              "Content-Type": "application/json",
              Accept: "application/json",
              "X-CSRF-TOKEN": CSRF_TOKEN,
            },
            body: JSON.stringify({ status: statusSel.value, remarks: remarks || null }),
          });
          const data = await resp.json().catch(() => ({}));
          if (!resp.ok) {
            const firstErr = data?.errors ? Object.values(data.errors)[0][0] : (data.message || "Unable to update booking status.");
            showToast(firstErr, true);
            statusSel.value = booking.status;
            return;
          }
          booking.status = statusSel.value;
          booking.remarks = remarks;
          updateStatusCounts();
          renderTable();
          showToast(`Booking ${booking.bookingRef} moved to ${booking.status}.`);
        } catch (_) {
          showToast("Network error updating booking status.", true);
          statusSel.value = booking.status;
        }
        return;
      }

      const assignSel = e.target.closest("[data-assign-id]");
      if (assignSel) {
        const id = Number(assignSel.getAttribute("data-assign-id"));
        const booking = BOOKINGS.find((b) => b.id === id);
        if (!booking || !BOOT.routes?.assignTemplate) return;
        const staffId = assignSel.value ? Number(assignSel.value) : null;
        const url = BOOT.routes.assignTemplate.replace("__ID__", String(id));
        try {
          const resp = await fetch(url, {
            method: "POST",
            headers: {
              "Content-Type": "application/json",
              Accept: "application/json",
              "X-CSRF-TOKEN": CSRF_TOKEN,
            },
            body: JSON.stringify({ assigned_provider_user_id: staffId }),
          });
          const data = await resp.json().catch(() => ({}));
          if (!resp.ok) {
            showToast(data.message || "Unable to assign staff.", true);
            assignSel.value = booking.assignedStaffId ? String(booking.assignedStaffId) : "";
            return;
          }
          booking.assignedStaffId = staffId;
          showToast(`Assigned staff updated for ${booking.bookingRef}.`);
        } catch (_) {
          showToast("Network error assigning staff.", true);
        }
      }
    });

    document.getElementById("resetPastBookingsBtn")?.addEventListener("click", async function () {
      if (!BOOT.routes?.resetPast) return;
      try {
        const resp = await fetch(BOOT.routes.resetPast, {
          method: "POST",
          headers: { Accept: "application/json", "X-CSRF-TOKEN": CSRF_TOKEN },
        });
        const data = await resp.json().catch(() => ({}));
        if (!resp.ok) {
          showToast(data.message || "Unable to reset past bookings.", true);
          return;
        }
        showToast(data.message || "Past bookings processed.");
        window.setTimeout(() => window.location.reload(), 900);
      } catch (_) {
        showToast("Network error resetting past bookings.", true);
      }
    });
  }

  document.addEventListener("DOMContentLoaded", function () {
    initDropdown("ibrWorkspaceDropdown", "ibrWorkspaceToggle", "ibrWorkspaceMenu", "ibrWorkspaceValue", function (val) {
      state.workspace = val;
      updateStatusCounts();
      renderTable();
    });
    initDropdown("ibrStatusDropdown", "ibrStatusToggle", "ibrStatusMenu", "ibrStatusValue", function (val) {
      state.status = val;
      document.querySelectorAll("#ibrStatusStrip [data-status]").forEach(function (p) {
        const active = p.getAttribute("data-status") === val;
        p.classList.toggle("active", active);
        p.setAttribute("aria-pressed", String(active));
      });
      renderTable();
    });
    initStatusStrip();
    initTableActions();
    updateStatusCounts();
    renderTable();
  });
})();

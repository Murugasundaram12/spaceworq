/**
 * AdminPanel — Reserve Requests Filtering, Status Transitions & Staff Assignment
 */
(function () {
  "use strict";

  const BOOT = window.__SW_RESERVE_DATA__ || { requests: [], staff: [], statuses: [], routes: {} };
  const ALL_STATUSES = Array.isArray(BOOT.statuses) && BOOT.statuses.length
    ? BOOT.statuses
    : ["Open", "In Progress", "Review", "Discussion", "Completed", "Cancelled", "Rejected"];
  const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]')?.getAttribute("content") || "";

  const RESERVE_REQUESTS = Array.isArray(BOOT.requests) ? BOOT.requests : [];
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
    const banner = document.getElementById("rrToastBanner");
    const textEl = document.getElementById("rrToastText");
    if (!banner || !textEl) return;
    textEl.textContent = msg;
    banner.style.background = isError ? "#fef2f2" : "#ecfdf5";
    banner.style.color = isError ? "#991b1b" : "#065f46";
    banner.style.borderColor = isError ? "#fecaca" : "#a7f3d0";
    banner.classList.add("show");
  }

  document.getElementById("closeRrToastBtn")?.addEventListener("click", function () {
    document.getElementById("rrToastBanner")?.classList.remove("show");
  });

  function getWorkspaceFiltered() {
    if (state.workspace === "all") return RESERVE_REQUESTS;
    return RESERVE_REQUESTS.filter(function (req) {
      return req.workspaceKey === state.workspace;
    });
  }

  function getFullyFiltered() {
    const byWs = getWorkspaceFiltered();
    if (state.status === "all") return byWs;
    return byWs.filter(function (req) {
      return req.status === state.status;
    });
  }

  function updateStatusCounts() {
    const byWs = getWorkspaceFiltered();
    const counts = { all: byWs.length };
    ALL_STATUSES.forEach(function (st) {
      counts[st] = 0;
    });
    byWs.forEach(function (req) {
      if (Object.prototype.hasOwnProperty.call(counts, req.status)) {
        counts[req.status]++;
      }
    });

    document.querySelectorAll("[data-count-status]").forEach(function (badge) {
      const key = badge.getAttribute("data-count-status");
      badge.textContent = String(counts[key] ?? 0);
    });
  }

  function getStatusClass(status) {
    const map = {
      Open: "rr-pill-open",
      "In Progress": "rr-pill-progress",
      Review: "rr-pill-review",
      Discussion: "rr-pill-discussion",
      Completed: "rr-pill-completed",
      Cancelled: "rr-pill-cancelled",
      Rejected: "rr-pill-rejected",
    };
    return map[status] || "rr-pill-open";
  }

  function renderTable() {
    const tbody = document.getElementById("reserveRequestsBody");
    if (!tbody) return;

    const rows = getFullyFiltered();
    if (!rows.length) {
      tbody.innerHTML = `
        <tr>
          <td colspan="10" class="rr-empty-cell">
            No reserve requests found for this status.
          </td>
        </tr>`;
      return;
    }

    tbody.innerHTML = rows
      .map(function (req) {
        const staffOptions = ['<option value="">Unassigned</option>']
          .concat(
            STAFF_LIST.map(function (st) {
              const sel = Number(req.assignedStaffId) === Number(st.id) ? "selected" : "";
              return `<option value="${st.id}" ${sel}>${escapeHtml(st.name)}</option>`;
            })
          )
          .join("");

        const statusOptions = ALL_STATUSES.map(function (st) {
          const sel = req.status === st ? "selected" : "";
          return `<option value="${escapeHtml(st)}" ${sel}>${escapeHtml(st)}</option>`;
        }).join("");

        return `
          <tr data-row-id="${req.id}">
            <td><span class="fw-semibold text-primary">${escapeHtml(req.requestCode)}</span></td>
            <td>
              <div class="fw-semibold">${escapeHtml(req.requesterName)}</div>
              <div class="small text-muted">${escapeHtml(req.requesterEmail)}</div>
            </td>
            <td>${escapeHtml(req.workspaceName)}</td>
            <td>
              <div>${escapeHtml(req.requestedSeats)} ${Number(req.requestedSeats) === 1 ? "Seat" : "Seats"}</div>
              <div class="small text-muted">${req.moveInDate ? "Move-in: " + escapeHtml(req.moveInDate) : ""}</div>
            </td>
            <td>${escapeHtml(req.reminders)}</td>
            <td>
              <span class="rr-status-pill ${getStatusClass(req.status)}">${escapeHtml(req.status)}</span>
            </td>
            <td>
              <input type="text" class="form-control form-control-sm rr-remarks-input" data-remarks-id="${req.id}" value="${escapeHtml(req.remarks)}" placeholder="Add remarks..." />
            </td>
            <td>
              <select class="form-select form-select-sm rr-assign-select" data-assign-id="${req.id}">
                ${staffOptions}
              </select>
            </td>
            <td>
              <select class="form-select form-select-sm rr-status-select" data-status-id="${req.id}">
                ${statusOptions}
              </select>
            </td>
            <td class="small text-muted">${escapeHtml(req.updatedAt)}</td>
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
    const strip = document.getElementById("rrStatusStrip");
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
    const tbody = document.getElementById("reserveRequestsBody");
    if (!tbody) return;

    tbody.addEventListener("change", async function (e) {
      const statusSel = e.target.closest("[data-status-id]");
      if (statusSel) {
        const id = Number(statusSel.getAttribute("data-status-id"));
        const req = RESERVE_REQUESTS.find((r) => r.id === id);
        if (!req || !BOOT.routes?.statusTemplate) return;
        const remarksInput = tbody.querySelector(`[data-remarks-id="${id}"]`);
        const remarks = remarksInput ? remarksInput.value.trim() : req.remarks;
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
            showToast(data.message || "Unable to update status.", true);
            statusSel.value = req.status;
            return;
          }
          req.status = statusSel.value;
          req.remarks = remarks;
          updateStatusCounts();
          renderTable();
          showToast(`Reserve request ${req.requestCode} moved to ${req.status}.`);
        } catch (_) {
          showToast("Network error updating reserve request.", true);
          statusSel.value = req.status;
        }
        return;
      }

      const assignSel = e.target.closest("[data-assign-id]");
      if (assignSel) {
        const id = Number(assignSel.getAttribute("data-assign-id"));
        const req = RESERVE_REQUESTS.find((r) => r.id === id);
        if (!req || !BOOT.routes?.assignTemplate) return;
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
            assignSel.value = req.assignedStaffId ? String(req.assignedStaffId) : "";
            return;
          }
          req.assignedStaffId = staffId;
          showToast(`Assigned staff updated for ${req.requestCode}.`);
        } catch (_) {
          showToast("Network error assigning staff.", true);
        }
      }
    });
  }

  document.addEventListener("DOMContentLoaded", function () {
    initDropdown("rrWorkspaceDropdown", "rrWorkspaceToggle", "rrWorkspaceMenu", "rrWorkspaceValue", function (val) {
      state.workspace = val;
      updateStatusCounts();
      renderTable();
    });
    initDropdown("rrStatusDropdown", "rrStatusToggle", "rrStatusMenu", "rrStatusValue", function (val) {
      state.status = val;
      document.querySelectorAll("#rrStatusStrip [data-status]").forEach(function (p) {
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

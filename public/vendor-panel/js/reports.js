/**
 * AdminPanel — Detail Report Analytics, Filtering & Server CSV Export
 */
(function () {
  "use strict";

  const BOOT = window.__SW_REPORT_DATA__ || { type: "reserve", records: [], exportUrl: "" };
  const REPORT_RECORDS = Array.isArray(BOOT.records) ? BOOT.records : [];

  const STATUS_COLORS = {
    Open: "#ea6c00",
    "In Progress": "#0284c7",
    Review: "#6366f1",
    "In Review": "#6366f1",
    Discussion: "#0ea5e9",
    Completed: "#16a34a",
    ACTIVE: "#16a34a",
    Active: "#0284c7",
    Upcoming: "#ea6c00",
    PENDING_PAYMENT: "#d97706",
    DRAFT: "#94a3b8",
    INACTIVE: "#64748b",
    SUSPENDED: "#dc2626",
    REJECTED: "#dc2626",
    Cancelled: "#64748b",
    Rejected: "#dc2626",
  };

  function escapeHtml(value) {
    return String(value ?? "")
      .replace(/&/g, "&amp;")
      .replace(/</g, "&lt;")
      .replace(/>/g, "&gt;")
      .replace(/"/g, "&quot;")
      .replace(/'/g, "&#39;");
  }

  function getActiveFilters() {
    const wsSel = document.getElementById("reportWorkspaceFilter");
    const selectedOpt = wsSel?.options[wsSel.selectedIndex];
    const provSel = document.getElementById("reportProviderFilter");
    const selectedProv = provSel?.options[provSel.selectedIndex];
    const locSel = document.getElementById("reportLocationFilter");
    const selectedLoc = locSel?.options[locSel.selectedIndex];
    const catSel = document.getElementById("reportCategoryFilter");
    const selectedCat = catSel?.options[catSel.selectedIndex];
    return {
      fromDate: document.getElementById("reportFromDate")?.value || "",
      toDate: document.getElementById("reportToDate")?.value || "",
      status: document.getElementById("reportStatusFilter")?.value || "all",
      workspace: wsSel?.value || "all",
      workspaceId: selectedOpt?.getAttribute("data-ws-id") || "",
      provider: provSel?.value || "all",
      providerId: selectedProv?.getAttribute("data-provider-id") || "",
      location: locSel?.value || "all",
      cityId: selectedLoc?.getAttribute("data-city-id") || "",
      category: catSel?.value || "all",
      categoryId: selectedCat?.getAttribute("data-category-id") || "",
    };
  }

  function filterRecords() {
    const f = getActiveFilters();
    return REPORT_RECORDS.filter(function (rec) {
      if (f.status !== "all" && rec.status !== f.status) return false;
      if (f.workspace !== "all" && rec.workspaceKey !== f.workspace) return false;
      if (f.provider !== "all" && rec.providerKey !== f.provider) return false;
      if (f.location !== "all" && rec.location !== f.location) return false;
      if (f.category !== "all" && rec.category !== f.category) return false;
      if (f.fromDate && rec.isoDate < f.fromDate) return false;
      if (f.toDate && rec.isoDate > f.toDate) return false;
      return true;
    });
  }

  function renderDonutChart(records) {
    const segmentsGroup = document.getElementById("donutSegmentsGroup");
    const centerText = document.getElementById("donutCenterCount");
    const legendEl = document.getElementById("donutLegend");

    const total = records.length;
    if (centerText) centerText.textContent = String(total);
    if (!segmentsGroup) return;

    if (total === 0) {
      segmentsGroup.innerHTML = "";
      if (legendEl) legendEl.innerHTML = "";
      return;
    }

    const counts = {};
    records.forEach(function (rec) {
      counts[rec.status] = (counts[rec.status] || 0) + 1;
    });

    const radius = 44;
    const circumference = 2 * Math.PI * radius;
    let offset = 0;

    const entries = Object.entries(counts);
    segmentsGroup.innerHTML = entries
      .map(function ([status, count]) {
        const dash = (count / total) * circumference;
        const color = STATUS_COLORS[status] || "#64748b";
        const svg = `<circle cx="60" cy="60" r="${radius}" fill="transparent" stroke="${color}" stroke-width="18" stroke-dasharray="${dash} ${circumference}" stroke-dashoffset="${-offset}" transform="rotate(-90 60 60)"></circle>`;
        offset += dash;
        return svg;
      })
      .join("");

    if (legendEl) {
      legendEl.innerHTML = entries
        .map(function ([status, count]) {
          const color = STATUS_COLORS[status] || "#64748b";
          return `
            <div class="report-legend-row">
              <span class="report-legend-dot" style="background:${color};"></span>
              <span>${escapeHtml(status)} (${count})</span>
            </div>`;
        })
        .join("");
    }
  }

  function renderByDate(records) {
    const body = document.getElementById("requestsByDateBody");
    if (!body) return;
    if (!records.length) {
      body.innerHTML = `<p class="report-date-empty">No request data for selected filters.</p>`;
      return;
    }

    const byDate = {};
    records.forEach(function (rec) {
      const key = rec.isoDate || "Unknown";
      byDate[key] = (byDate[key] || 0) + 1;
    });

    body.innerHTML = Object.entries(byDate)
      .sort((a, b) => b[0].localeCompare(a[0]))
      .slice(0, 7)
      .map(function ([dt, cnt]) {
        return `
          <div class="d-flex justify-content-between align-items-center py-1 border-bottom small">
            <span>${escapeHtml(dt)}</span>
            <strong>${cnt}</strong>
          </div>`;
      })
      .join("");
  }

  function renderReport() {
    const records = filterRecords();
    const tbody = document.getElementById("reportTableBody");
    const emptyMsg = tbody?.getAttribute("data-empty-message") || "No records found.";

    const uniqueWorkspaces = new Set(records.map((r) => r.workspace)).size;
    const uniqueLocations = new Set(records.map((r) => r.location).filter((l) => l && l !== "—")).size;

    const kpiReq = document.getElementById("kpiTotalRequests");
    const kpiWs = document.getElementById("kpiTotalWorkspaces");
    const kpiLoc = document.getElementById("kpiTotalLocations");
    const pillReq = document.getElementById("pillTotalRequests");
    const pillWs = document.getElementById("pillTotalWorkspaces");
    const pillLoc = document.getElementById("pillTotalLocations");
    const exportBtn = document.getElementById("exportCsvBtn");

    const reqLabel = BOOT.type === "inventory" ? "Total Listings" : "Total Requests";
    if (kpiReq) kpiReq.textContent = String(records.length);
    if (kpiWs) kpiWs.textContent = String(uniqueWorkspaces);
    if (kpiLoc) kpiLoc.textContent = String(uniqueLocations);
    if (pillReq) pillReq.textContent = `${reqLabel}: ${records.length}`;
    if (pillWs) pillWs.textContent = `Workspaces: ${uniqueWorkspaces}`;
    if (pillLoc) pillLoc.textContent = `Locations: ${uniqueLocations}`;
    if (exportBtn) exportBtn.disabled = records.length === 0;

    if (tbody) {
      if (!records.length) {
        tbody.innerHTML = `<tr><td colspan="7" class="report-empty-cell">${escapeHtml(emptyMsg)}</td></tr>`;
      } else {
        tbody.innerHTML = records
          .map(function (r) {
            return `
              <tr>
                <td class="fw-semibold">${escapeHtml(r.requestId)}</td>
                <td>${escapeHtml(r.status)}</td>
                <td>${escapeHtml(r.requester)}</td>
                <td>${escapeHtml(r.workspace)}</td>
                <td>${escapeHtml(r.location)}</td>
                <td>${escapeHtml(r.metric)}</td>
                <td class="small text-muted">${escapeHtml(r.updated)}</td>
              </tr>`;
          })
          .join("");
      }
    }

    renderDonutChart(records);
    renderByDate(records);
  }

  document.addEventListener("DOMContentLoaded", function () {
    [
      "reportFromDate",
      "reportToDate",
      "reportStatusFilter",
      "reportWorkspaceFilter",
      "reportProviderFilter",
      "reportLocationFilter",
      "reportCategoryFilter",
    ].forEach(function (id) {
      document.getElementById(id)?.addEventListener("change", renderReport);
    });

    document.getElementById("reportResetBtn")?.addEventListener("click", function () {
      const fd = document.getElementById("reportFromDate");
      const td = document.getElementById("reportToDate");
      const sf = document.getElementById("reportStatusFilter");
      const wf = document.getElementById("reportWorkspaceFilter");
      const pf = document.getElementById("reportProviderFilter");
      const lf = document.getElementById("reportLocationFilter");
      const cf = document.getElementById("reportCategoryFilter");
      if (fd) fd.value = "";
      if (td) td.value = "";
      if (sf) sf.value = "all";
      if (wf) wf.value = "all";
      if (pf) pf.value = "all";
      if (lf) lf.value = "all";
      if (cf) cf.value = "all";
      renderReport();
    });

    document.getElementById("exportCsvBtn")?.addEventListener("click", function () {
      if (!BOOT.exportUrl) return;
      const f = getActiveFilters();
      const params = new URLSearchParams();
      if (f.workspaceId) params.set("workspace_id", f.workspaceId);
      if (f.providerId) params.set("provider_id", f.providerId);
      if (f.cityId) {
        params.set("city_id", f.cityId);
      } else if (f.location && f.location !== "all") {
        params.set("city", f.location);
      }
      if (f.categoryId) {
        params.set("category_id", f.categoryId);
      } else if (f.category && f.category !== "all") {
        params.set("category", f.category);
      }
      if (f.status && f.status !== "all") params.set("status", f.status);
      if (f.fromDate) params.set("from_date", f.fromDate);
      if (f.toDate) params.set("to_date", f.toDate);
      const qs = params.toString();
      window.location.href = BOOT.exportUrl + (qs ? "?" + qs : "");
    });

    renderReport();
  });
})();

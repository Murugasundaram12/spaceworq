// SpaceWorq - Interactive Logic & UI Controller
document.addEventListener('DOMContentLoaded', () => {
  const CANONICAL_CATEGORIES = {
    'LONG_TERM_LEASING': 'LONG_TERM_LEASING',
    'longterm': 'LONG_TERM_LEASING',
    'DAY_PASS': 'DAY_PASS',
    'daypass': 'DAY_PASS',
    'MEETINGS_EVENTS': 'MEETINGS_EVENTS',
    'meetings': 'MEETINGS_EVENTS',
    'VIRTUAL_OFFICE': 'VIRTUAL_OFFICE',
    'virtual': 'VIRTUAL_OFFICE',
  };

  function normalizeCategory(cat) {
    if (!cat) return '';
    return CANONICAL_CATEGORIES[cat] || cat;
  }

  function normalizeCityKey(val) {
    if (!val) return '';
    const v = String(val).trim().toLowerCase();
    if (v === 'delhi' || v === 'delhi ncr' || v === 'delhi-ncr') return 'delhi-ncr';
    return v;
  }

  if (typeof SpaceWorqData !== 'undefined') {
    // Preserve static fallback dataset in memory for explicit demo reference if needed
    SpaceWorqData.demoWorkspaces = Array.isArray(SpaceWorqData.workspaces) ? [...SpaceWorqData.workspaces] : [];

    if (window.__SPACEWORQ_SERVER_DATA__) {
      const srv = window.__SPACEWORQ_SERVER_DATA__;
      if (Array.isArray(srv.cities)) {
        SpaceWorqData.cities = srv.cities;
      }
      // When the server explicitly supplies a workspace array (including an empty array []),
      // treat that server data as authoritative rather than falling back to demo records.
      if (Array.isArray(srv.workspaces)) {
        SpaceWorqData.workspaces = srv.workspaces;
        SpaceWorqData.isServerAuthoritative = true;
      }
    }
  }

  // Application State
  const state = {
    selectedCategory: 'LONG_TERM_LEASING',
    selectedCity: 'all',
    searchQuery: '',
    selectedAmenities: [],
    sortBy: 'recommended',
    savedSpaces: new Set(),
    comparedSpaces: new Set(),
    currentBookingSpace: null,
    bookingSeats: 1,
    bookingSlot: 'fullday',
    discountAmount: 0,
    appliedCoupon: null
  };

  // DOM Elements
  const header = document.querySelector('.site-header');
  const hamburgerBtn = document.getElementById('hamburgerBtn');
  const mobileDrawer = document.getElementById('mobileDrawer');
  const drawerBackdrop = document.getElementById('drawerBackdrop');
  const closeDrawerBtn = document.getElementById('closeDrawerBtn');

  // Hero Controls
  const quickNavChips = document.querySelectorAll('.quick-nav-chip');
  const citySelectorBtn = document.getElementById('heroCitySelector');
  const cityDropdown = document.getElementById('cityDropdown');
  const citySelectorLabel = document.getElementById('selectedCityLabel');
  const searchInput = document.getElementById('heroSearchInput');
  const clearSearchBtn = document.getElementById('clearSearchBtn');
  const searchSuggestions = document.getElementById('searchSuggestions');
  const heroSearchBtn = document.getElementById('heroSearchBtn');

  // Featured Cities Grid
  const citiesGrid = document.getElementById('citiesGrid');
  const cityNavPrev = document.getElementById('cityNavPrev');
  const cityNavNext = document.getElementById('cityNavNext');

  // Categories Showcase
  const categoryCardsGrid = document.getElementById('categoryCardsGrid');

  // Workspace Catalog
  const tabFilterBtns = document.querySelectorAll('.tab-filter-btn');
  const amenityToggleBtn = document.getElementById('amenityToggleBtn');
  const amenitiesPanel = document.getElementById('amenitiesPanel');
  const sortSelect = document.getElementById('sortSelect');
  const workspacesGrid = document.getElementById('workspacesGrid');
  const resultsCount = document.getElementById('resultsCount');
  const clearFiltersBtn = document.getElementById('clearFiltersBtn');
  const vaultBadges = document.querySelectorAll('.vault-count');

  // Comparison
  const comparisonBar = document.getElementById('comparisonFloatingBar');
  const compareCountDisplay = document.getElementById('compareCountDisplay');
  const openCompareModalBtn = document.getElementById('openCompareModalBtn');
  const clearCompareBtn = document.getElementById('clearCompareBtn');
  const comparisonModal = document.getElementById('comparisonModal');
  const comparisonTableHead = document.getElementById('comparisonTableHead');
  const comparisonTableBody = document.getElementById('comparisonTableBody');

  // Booking Modal
  const bookingModal = document.getElementById('bookingModal');
  const bookingSpaceName = document.getElementById('bookingSpaceName');
  const bookingSpaceLocation = document.getElementById('bookingSpaceLocation');
  const seatDecrementBtn = document.getElementById('seatDecrement');
  const seatIncrementBtn = document.getElementById('seatIncrement');
  const seatCountDisplay = document.getElementById('seatCount');
  const slotOptions = document.querySelectorAll('.slot-option');
  const bookingDateInput = document.getElementById('bookingDate');
  const couponInput = document.getElementById('couponInput');
  const applyCouponBtn = document.getElementById('applyCouponBtn');
  const subtotalDisplay = document.getElementById('summarySubtotal');
  const gstDisplay = document.getElementById('summaryGst');
  const discountRow = document.getElementById('discountRow');
  const discountDisplay = document.getElementById('summaryDiscount');
  const totalDisplay = document.getElementById('summaryTotal');
  const bookingForm = document.getElementById('bookingForm');

  // Enterprise Consultation Modal
  const consultationModal = document.getElementById('consultationModal');
  const openConsultationBtns = document.querySelectorAll('.open-consultation-btn');
  const consultationForm = document.getElementById('consultationForm');

  // Sign In Modal
  const authModal = document.getElementById('authModal');
  const openAuthBtns = document.querySelectorAll('.open-auth-btn');
  const authFormStep1 = document.getElementById('authFormStep1');
  const authFormStep2 = document.getElementById('authFormStep2');
  const otpInput = document.getElementById('otpInput');
  const verifyOtpBtn = document.getElementById('verifyOtpBtn');
  const authTargetEmail = document.getElementById('authTargetEmail');

  // Toast Container
  const toastContainer = document.getElementById('toastContainer');

  /* ==========================================================================
     Helper Utilities
     ========================================================================== */
  function showToast(message, type = 'info') {
    const toast = document.createElement('div');
    toast.className = `toast toast-${type}`;
    toast.innerHTML = `
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
        <polyline points="22 4 12 14.01 9 11.01"></polyline>
      </svg>
      <span>${message}</span>
    `;
    toastContainer.appendChild(toast);
    setTimeout(() => {
      toast.style.opacity = '0';
      toast.style.transform = 'translateX(50px)';
      toast.style.transition = 'all 0.3s ease';
      setTimeout(() => toast.remove(), 300);
    }, 3500);
  }

  function formatCurrency(amount) {
    return '₹' + Number(amount).toLocaleString('en-IN');
  }

  /* ==========================================================================
     Navigation & Header Scroll
     ========================================================================== */
  window.addEventListener('scroll', () => {
    if (window.scrollY > 20) {
      header.classList.add('scrolled');
    } else {
      header.classList.remove('scrolled');
    }
  });

  // Mobile Drawer Toggle
  function toggleDrawer(open) {
    if (open) {
      hamburgerBtn.classList.add('active');
      mobileDrawer.classList.add('open');
      drawerBackdrop.classList.add('open');
      document.body.style.overflow = 'hidden';
    } else {
      hamburgerBtn.classList.remove('active');
      mobileDrawer.classList.remove('open');
      drawerBackdrop.classList.remove('open');
      document.body.style.overflow = '';
    }
  }

  if (hamburgerBtn) {
    hamburgerBtn.addEventListener('click', () => {
      const isOpen = mobileDrawer.classList.contains('open');
      toggleDrawer(!isOpen);
    });
  }

  if (closeDrawerBtn) closeDrawerBtn.addEventListener('click', () => toggleDrawer(false));
  if (drawerBackdrop) drawerBackdrop.addEventListener('click', () => toggleDrawer(false));

  /* ==========================================================================
     Partner With Us Dropdown Toggle (Matching Screenshot)
     ========================================================================== */
  const partnerDropdownItem = document.getElementById('partnerDropdownItem');
  const partnerDropdownBtn = document.getElementById('partnerDropdownBtn');
  const partnerDropdownMenu = document.getElementById('partnerDropdownMenu');

  if (partnerDropdownBtn && partnerDropdownItem) {
    partnerDropdownBtn.addEventListener('click', (e) => {
      e.stopPropagation();
      const isOpen = partnerDropdownMenu.classList.contains('open');
      partnerDropdownMenu.classList.toggle('open', !isOpen);
      partnerDropdownItem.classList.toggle('open', !isOpen);
      partnerDropdownBtn.setAttribute('aria-expanded', !isOpen);
    });
  }

  // Mobile Drawer Partner Accordion Toggle
  const drawerPartnerBtn = document.getElementById('drawerPartnerBtn');
  if (drawerPartnerBtn) {
    drawerPartnerBtn.addEventListener('click', (e) => {
      e.stopPropagation();
      const parentLi = drawerPartnerBtn.closest('.drawer-dropdown-section');
      if (parentLi) {
        parentLi.classList.toggle('open');
      }
    });
  }

  // Close dropdown on outside click
  document.addEventListener('click', () => {
    if (partnerDropdownMenu) partnerDropdownMenu.classList.remove('open');
    if (partnerDropdownItem) partnerDropdownItem.classList.remove('open');
    if (cityDropdown) cityDropdown.classList.remove('open');
    if (searchSuggestions) searchSuggestions.classList.remove('open');
  });

  // Partner Menu Links Action
  document.querySelectorAll('.partner-menu-link, .drawer-sublink').forEach(link => {
    link.addEventListener('click', (e) => {
      const href = link.getAttribute('href');
      if (href && !href.startsWith('#') && href !== 'javascript:void(0)') {
        // Allow natural navigation to the target page (e.g. workspace-providers.html)
        if (partnerDropdownMenu) partnerDropdownMenu.classList.remove('open');
        if (partnerDropdownItem) partnerDropdownItem.classList.remove('open');
        toggleDrawer(false);
        return;
      }

      e.preventDefault();
      if (partnerDropdownMenu) partnerDropdownMenu.classList.remove('open');
      if (partnerDropdownItem) partnerDropdownItem.classList.remove('open');
      toggleDrawer(false);

      const title = link.querySelector('.partner-item-title, strong')?.textContent || 'Partner Program';
      showToast(`Selected "${title}". Opening Partner Consultation...`);
      openModal(consultationModal);
    });
  });

  /* ==========================================================================
     City Selector Dropdown Toggle
     ========================================================================== */
  if (citySelectorBtn) {
    citySelectorBtn.addEventListener('click', (e) => {
      e.stopPropagation();
      cityDropdown.classList.toggle('open');
    });
  }

  document.querySelectorAll('.city-dropdown-item').forEach(item => {
    item.addEventListener('click', (e) => {
      const city = e.currentTarget.dataset.city;
      const cityName = e.currentTarget.dataset.name;
      state.selectedCity = city;
      citySelectorLabel.textContent = cityName;

      document.querySelectorAll('.city-dropdown-item').forEach(i => i.classList.remove('selected'));
      e.currentTarget.classList.add('selected');

      cityDropdown.classList.remove('open');
      renderFeaturedCities();
      filterAndRenderWorkspaces();
      showToast(`Filtered by ${cityName}`);
    });
  });

  /* ==========================================================================
     Quick Nav Category Chips
     ========================================================================== */
  quickNavChips.forEach(chip => {
    chip.addEventListener('click', () => {
      quickNavChips.forEach(c => c.classList.remove('active'));
      chip.classList.add('active');
      const cat = chip.dataset.category;
      state.selectedCategory = cat;

      // Sync with catalog category tabs
      tabFilterBtns.forEach(btn => {
        btn.classList.toggle('active', btn.dataset.category === cat);
      });

      filterAndRenderWorkspaces();
    });
  });

  /* ==========================================================================
     Search Input & Suggestions
     ========================================================================== */
  if (searchInput) {
    searchInput.addEventListener('input', (e) => {
      const q = e.target.value.trim();
      state.searchQuery = q;

      if (clearSearchBtn) {
        clearSearchBtn.classList.toggle('visible', q.length > 0);
      }

      if (q.length >= 2) {
        buildSearchSuggestions(q);
      } else {
        searchSuggestions.classList.remove('open');
      }

      filterAndRenderWorkspaces();
    });

    if (clearSearchBtn) {
      clearSearchBtn.addEventListener('click', () => {
        searchInput.value = '';
        state.searchQuery = '';
        clearSearchBtn.classList.remove('visible');
        searchSuggestions.classList.remove('open');
        filterAndRenderWorkspaces();
      });
    }
  }

  function buildSearchSuggestions(query) {
    const qLower = query.toLowerCase();
    const matches = SpaceWorqData.workspaces.filter(s =>
      s.name.toLowerCase().includes(qLower) ||
      s.city.toLowerCase().includes(qLower) ||
      s.locality.toLowerCase().includes(qLower)
    ).slice(0, 5);

    if (matches.length === 0) {
      searchSuggestions.classList.remove('open');
      return;
    }

    const listContainer = searchSuggestions.querySelector('.suggestions-list');
    listContainer.innerHTML = matches.map(s => `
      <div class="suggestion-row" data-name="${s.name}" data-city="${s.city}">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
          <circle cx="12" cy="10" r="3"></circle>
        </svg>
        <div>
          <strong>${s.name}</strong>
          <span style="font-size: 0.8rem; color: #94A3B8; margin-left: 8px;">${s.locality}, ${s.city}</span>
        </div>
      </div>
    `).join('');

    searchSuggestions.classList.add('open');

    listContainer.querySelectorAll('.suggestion-row').forEach(row => {
      row.addEventListener('click', (e) => {
        e.stopPropagation();
        searchInput.value = row.dataset.name;
        state.searchQuery = row.dataset.name;
        searchSuggestions.classList.remove('open');
        clearSearchBtn.classList.add('visible');
        filterAndRenderWorkspaces();
      });
    });
  }

  if (heroSearchBtn) {
    heroSearchBtn.addEventListener('click', () => {
      const catalogEl = document.getElementById('workspacesCatalog');
      if (catalogEl) {
        catalogEl.scrollIntoView({ behavior: 'smooth' });
      }
    });
  }

  /* ==========================================================================
     Featured Cities Carousel
     ========================================================================== */
  function renderFeaturedCities() {
    if (!citiesGrid) return;
    citiesGrid.innerHTML = SpaceWorqData.cities.map(c => {
      const targetCity = normalizeCityKey(state.selectedCity);
      const isActive = targetCity !== 'all' && (targetCity === normalizeCityKey(c.id) || targetCity === normalizeCityKey(c.name));
      return `
        <div class="city-card ${isActive ? 'active' : ''}" data-city="${c.id}" data-name="${c.name}">
          <img src="${c.image}" alt="${c.name} Workspace" loading="lazy" />
          <div class="city-overlay">
            <div class="city-name">${c.name}</div>
            <div class="city-spaces">${c.spaces}</div>
          </div>
        </div>
      `;
    }).join('');

    citiesGrid.querySelectorAll('.city-card').forEach(card => {
      card.addEventListener('click', () => {
        const cityName = card.dataset.name;
        if (state.selectedCity.toLowerCase() === cityName.toLowerCase()) {
          state.selectedCity = 'all';
          citySelectorLabel.textContent = 'All Cities';
        } else {
          state.selectedCity = cityName;
          citySelectorLabel.textContent = cityName;
        }
        const activeCityKey = normalizeCityKey(state.selectedCity);
        document.querySelectorAll('.city-dropdown-item').forEach(i => {
          const itemKey = normalizeCityKey(i.dataset.city || i.dataset.name);
          i.classList.toggle('selected', activeCityKey === 'all' ? i.dataset.city === 'all' : itemKey === activeCityKey);
        });
        renderFeaturedCities();
        filterAndRenderWorkspaces();

        const catalogEl = document.getElementById('workspacesCatalog');
        if (catalogEl) {
          catalogEl.scrollIntoView({ behavior: 'smooth' });
        }
      });
    });
  }

  if (cityNavPrev && cityNavNext && citiesGrid) {
    cityNavPrev.addEventListener('click', () => {
      citiesGrid.scrollBy({ left: -240, behavior: 'smooth' });
    });
    cityNavNext.addEventListener('click', () => {
      citiesGrid.scrollBy({ left: 240, behavior: 'smooth' });
    });
  }

  /* ==========================================================================
     Category Showcase Grid
     ========================================================================== */
  function renderCategories() {
    if (!categoryCardsGrid) return;
    categoryCardsGrid.innerHTML = SpaceWorqData.categories.map(cat => `
      <div class="category-card" data-category="${cat.id}">
        <div class="category-img-wrap">
          <img src="${cat.image}" alt="${cat.title}" loading="lazy" />
          <div class="category-badge-chip">${cat.badge}</div>
        </div>
        <div class="category-body">
          <h3 class="category-card-title">${cat.title}</h3>
          <div class="category-card-subtitle">${cat.subtitle}</div>
          <ul class="category-bullets">
            ${cat.bullets.map(b => `<li>${b}</li>`).join('')}
          </ul>
          <button class="category-explore-btn" data-category="${cat.id}">
            <span>${cat.cta}</span>
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
              <line x1="5" y1="12" x2="19" y2="12"></line>
              <polyline points="12 5 19 12 12 19"></polyline>
            </svg>
          </button>
        </div>
      </div>
    `).join('');

    categoryCardsGrid.querySelectorAll('.category-explore-btn, .category-card').forEach(elem => {
      elem.addEventListener('click', (e) => {
        const cat = elem.dataset.category;
        state.selectedCategory = cat;

        // Update quick chips
        quickNavChips.forEach(c => c.classList.toggle('active', c.dataset.category === cat));
        // Update catalog tabs
        tabFilterBtns.forEach(btn => btn.classList.toggle('active', btn.dataset.category === cat));

        filterAndRenderWorkspaces();
        const catalogEl = document.getElementById('workspacesCatalog');
        if (catalogEl) catalogEl.scrollIntoView({ behavior: 'smooth' });
      });
    });
  }

  /* ==========================================================================
     Amenities Filter Accordion & Multi-Select
     ========================================================================== */
  function setupAmenitiesPanel() {
    if (!amenitiesPanel) return;
    amenitiesPanel.innerHTML = SpaceWorqData.amenitiesList.map(amenity => `
      <button class="amenity-pill" data-amenity="${amenity}">
        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3">
          <polyline points="20 6 9 17 4 12"></polyline>
        </svg>
        <span>${amenity}</span>
      </button>
    `).join('');

    amenitiesPanel.querySelectorAll('.amenity-pill').forEach(pill => {
      pill.addEventListener('click', () => {
        const am = pill.dataset.amenity;
        const idx = state.selectedAmenities.indexOf(am);
        if (idx >= 0) {
          state.selectedAmenities.splice(idx, 1);
          pill.classList.remove('selected');
        } else {
          state.selectedAmenities.push(am);
          pill.classList.add('selected');
        }
        updateAmenityToggleLabel();
        filterAndRenderWorkspaces();
      });
    });
  }

  if (amenityToggleBtn) {
    amenityToggleBtn.addEventListener('click', () => {
      const isOpen = amenitiesPanel.classList.contains('open');
      amenitiesPanel.classList.toggle('open', !isOpen);
      amenityToggleBtn.classList.toggle('active', !isOpen);
    });
  }

  function updateAmenityToggleLabel() {
    const count = state.selectedAmenities.length;
    const countSpan = document.getElementById('amenityCountDisplay');
    if (countSpan) {
      countSpan.textContent = count > 0 ? `(${count})` : '';
    }
  }

  /* ==========================================================================
     Catalog Category Tabs & Sorting
     ========================================================================== */
  tabFilterBtns.forEach(btn => {
    btn.addEventListener('click', () => {
      tabFilterBtns.forEach(b => b.classList.remove('active'));
      btn.classList.add('active');
      const cat = btn.dataset.category;
      state.selectedCategory = cat;

      quickNavChips.forEach(c => c.classList.toggle('active', c.dataset.category === cat));
      filterAndRenderWorkspaces();
    });
  });

  if (sortSelect) {
    sortSelect.addEventListener('change', (e) => {
      state.sortBy = e.target.value;
      filterAndRenderWorkspaces();
    });
  }

  if (clearFiltersBtn) {
    clearFiltersBtn.addEventListener('click', () => {
      state.selectedCategory = 'all';
      state.selectedCity = 'all';
      state.searchQuery = '';
      state.selectedAmenities = [];
      state.sortBy = 'recommended';

      if (searchInput) searchInput.value = '';
      if (clearSearchBtn) clearSearchBtn.classList.remove('visible');
      if (citySelectorLabel) citySelectorLabel.textContent = 'All Cities';
      document.querySelectorAll('.city-dropdown-item').forEach(i => {
        i.classList.toggle('selected', i.dataset.city === 'all');
      });

      quickNavChips.forEach(c => c.classList.remove('active'));
      tabFilterBtns.forEach(b => b.classList.toggle('active', b.dataset.category === 'all'));
      document.querySelectorAll('.amenity-pill').forEach(p => p.classList.remove('selected'));
      updateAmenityToggleLabel();
      renderFeaturedCities();
      filterAndRenderWorkspaces();
      showToast('Filters cleared');
    });
  }

  /* ==========================================================================
     Workspaces Filter, Sort & Render Engine
     ========================================================================== */
  function filterAndRenderWorkspaces() {
    if (!workspacesGrid) return;

    let list = [...SpaceWorqData.workspaces];

    // Filter by category
    if (state.selectedCategory && state.selectedCategory !== 'all') {
      const selectedCanonical = normalizeCategory(state.selectedCategory);
      list = list.filter(item => normalizeCategory(item.category) === selectedCanonical);
    }

    // Filter by city
    if (state.selectedCity && state.selectedCity !== 'all') {
      const targetCity = normalizeCityKey(state.selectedCity);
      list = list.filter(item =>
        normalizeCityKey(item.citySlug) === targetCity ||
        normalizeCityKey(item.city) === targetCity
      );
    }

    // Filter by query
    if (state.searchQuery) {
      const q = state.searchQuery.toLowerCase();
      list = list.filter(item =>
        (item.name || '').toLowerCase().includes(q) ||
        (item.city || '').toLowerCase().includes(q) ||
        (item.locality || '').toLowerCase().includes(q) ||
        (item.nearBy || '').toLowerCase().includes(q)
      );
    }

    // Filter by amenities (must match all selected)
    if (state.selectedAmenities.length > 0) {
      list = list.filter(item =>
        state.selectedAmenities.every(am => Array.isArray(item.amenities) && item.amenities.includes(am))
      );
    }

    // Sort
    const getSortPrice = (item, fallback) => {
      if (item.category === 'Day Pass') return item.priceDay ?? item.priceMonth ?? item.priceMeetingHour ?? fallback;
      if (item.category === 'Meetings & Events') return item.priceMeetingHour ?? item.priceDay ?? item.priceMonth ?? fallback;
      return item.priceMonth ?? item.priceDay ?? item.priceMeetingHour ?? fallback;
    };

    if (state.sortBy === 'priceLowHigh') {
      list.sort((a, b) => getSortPrice(a, 99999999) - getSortPrice(b, 99999999));
    } else if (state.sortBy === 'priceHighLow') {
      list.sort((a, b) => getSortPrice(b, 0) - getSortPrice(a, 0));
    } else if (state.sortBy === 'rating') {
      list.sort((a, b) => (b.rating || 0) - (a.rating || 0) || (b.reviews || 0) - (a.reviews || 0));
    }

    // Update Counter
    if (resultsCount) {
      resultsCount.textContent = `${list.length} Spaces Found`;
    }

    // Check if clear filters button should show
    const isFiltered = state.selectedCategory !== 'all' ||
      state.selectedCity !== 'all' ||
      state.searchQuery !== '' ||
      state.selectedAmenities.length > 0;
    if (clearFiltersBtn) {
      clearFiltersBtn.style.display = isFiltered ? 'inline-block' : 'none';
    }

    // Render Cards
    if (list.length === 0) {
      if (SpaceWorqData.workspaces.length === 0) {
        workspacesGrid.innerHTML = `
          <div style="grid-column: 1 / -1; text-align: center; padding: 48px 20px; background: #FFF; border-radius: 16px; border: 1px solid var(--border-color);">
            <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="var(--primary)" stroke-width="1.5" style="margin-bottom: 12px;">
              <rect x="2" y="7" width="20" height="14" rx="2" ry="2"></rect>
              <path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"></path>
            </svg>
            <h3 style="font-size: 1.25rem; font-weight: 700; color: var(--text-heading); margin-bottom: 8px;">No Workspaces Available Yet</h3>
            <p style="color: var(--text-muted); font-size: 0.95rem; margin-bottom: 20px;">We are actively onboarding premier workspace partners across key cities. Check back soon or request enterprise consultation.</p>
            <button class="btn-primary open-consultation-btn">Request Enterprise Consultation</button>
          </div>
        `;
        const consultBtn = workspacesGrid.querySelector('.open-consultation-btn');
        if (consultBtn && consultationModal) {
          consultBtn.addEventListener('click', () => openModal(consultationModal));
        }
        return;
      }

      workspacesGrid.innerHTML = `
        <div style="grid-column: 1 / -1; text-align: center; padding: 48px 20px; background: #FFF; border-radius: 16px; border: 1px solid var(--border-color);">
          <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="var(--primary)" stroke-width="1.5" style="margin-bottom: 12px;">
            <circle cx="11" cy="11" r="8"></circle>
            <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
          </svg>
          <h3 style="font-size: 1.25rem; font-weight: 700; color: var(--text-heading); margin-bottom: 8px;">No spaces match your filters</h3>
          <p style="color: var(--text-muted); font-size: 0.95rem; margin-bottom: 20px;">Try adjusting your search criteria or clearing active filters to see available spaces.</p>
          <button class="btn-primary" id="emptyStateResetBtn">Reset All Filters</button>
        </div>
      `;
      const resetBtn = document.getElementById('emptyStateResetBtn');
      if (resetBtn) resetBtn.addEventListener('click', () => clearFiltersBtn.click());
      return;
    }

    workspacesGrid.innerHTML = list.map(space => {
      const isFav = state.savedSpaces.has(space.id);
      const isCompared = state.comparedSpaces.has(space.id);
      const img = (Array.isArray(space.images) && space.images[0]) || space.image || 'assets/images/space1.png';

      // Determine pricing string based on category
      let priceLabel = '';
      let priceSub = '';
      const catCanonical = normalizeCategory(space.category);
      if (catCanonical === 'DAY_PASS') {
        if (space.priceDay !== null && space.priceDay !== undefined) {
          priceLabel = `${formatCurrency(space.priceDay)}`;
          priceSub = 'per person / day';
        } else {
          priceLabel = 'On Request';
          priceSub = 'Contact for pricing';
        }
      } else if (catCanonical === 'MEETINGS_EVENTS') {
        if (space.priceMeetingHour !== null && space.priceMeetingHour !== undefined) {
          priceLabel = `${formatCurrency(space.priceMeetingHour)}`;
          priceSub = 'per hour';
        } else if (space.priceDay !== null && space.priceDay !== undefined) {
          priceLabel = `${formatCurrency(space.priceDay)}`;
          priceSub = 'per day';
        } else {
          priceLabel = 'On Request';
          priceSub = 'Contact for pricing';
        }
      } else if (catCanonical === 'VIRTUAL_OFFICE') {
        if (space.priceMonth !== null && space.priceMonth !== undefined) {
          priceLabel = `${formatCurrency(space.priceMonth)}`;
          priceSub = 'per month (Annual plan)';
        } else {
          priceLabel = 'On Request';
          priceSub = 'Contact for pricing';
        }
      } else {
        if (space.priceMonth !== null && space.priceMonth !== undefined) {
          priceLabel = `${formatCurrency(space.priceMonth)}`;
          priceSub = 'per desk / month';
        } else if (space.priceDay !== null && space.priceDay !== undefined) {
          priceLabel = `${formatCurrency(space.priceDay)}`;
          priceSub = 'per person / day';
        } else {
          priceLabel = 'On Request';
          priceSub = 'Contact for pricing';
        }
      }

      const availKey = space.availability || 'available';
      const availLabel = availKey === 'available' ? 'Available' : (availKey === 'unavailable' ? 'Unavailable' : 'Filling Fast');
      const typeLabel = space.typeLabel || space.categoryLabel || 'Workspace';

      return `
        <div class="workspace-card" data-id="${space.id}">
          <div class="workspace-image-container">
            <img src="${img}" alt="${space.name}" loading="lazy" />
            <div class="card-top-badges">
              <span class="badge-verified">
                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                  <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                  <polyline points="22 4 12 14.01 9 11.01"></polyline>
                </svg>
                Verified
              </span>
              <span class="badge-availability ${availKey}">
                ${availLabel}
              </span>
            </div>
            <button class="favorite-btn ${isFav ? 'active' : ''}" data-id="${space.id}" title="${isFav ? 'Remove from Vault' : 'Save to Vault'}">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="${isFav ? 'currentColor' : 'none'}" stroke="currentColor" stroke-width="2">
                <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path>
              </svg>
            </button>
          </div>

          <div class="workspace-card-body">
            <div class="card-type-row">
              <span class="card-type-label">${typeLabel}</span>
              <div class="card-rating-wrap">
                <svg viewBox="0 0 24 24">
                  <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon>
                </svg>
                <span>${space.rating}</span>
                <span style="color: var(--text-muted); font-size: 0.74rem;">(${space.reviews})</span>
              </div>
            </div>

            <h3 class="card-title">${space.name}</h3>
            
            <div class="card-location">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
                <circle cx="12" cy="10" r="3"></circle>
              </svg>
              <span>${space.locality} • ${space.city}</span>
            </div>

            <div class="card-amenities-row">
              ${space.amenities.slice(0, 4).map(am => `<span class="card-amenity-tag">${am}</span>`).join('')}
              ${space.amenities.length > 4 ? `<span class="card-amenity-tag">+${space.amenities.length - 4} more</span>` : ''}
            </div>

            <div class="card-footer-row">
              <div class="card-price-wrap">
                <span class="price-val">${priceLabel}</span>
                <span class="price-sub">${priceSub}</span>
              </div>

              <div class="card-actions-wrap">
                <label class="compare-check-label">
                  <input type="checkbox" class="compare-checkbox" data-id="${space.id}" ${isCompared ? 'checked' : ''} />
                  <span>Compare</span>
                </label>
                <button class="btn-book-card" data-id="${space.id}">Book</button>
              </div>
            </div>
          </div>
        </div>
      `;
    }).join('');

    attachCardEventListeners();
  }

  function attachCardEventListeners() {
    // Favorite Heart buttons
    document.querySelectorAll('.favorite-btn').forEach(btn => {
      btn.addEventListener('click', (e) => {
        e.stopPropagation();
        const id = btn.dataset.id;
        const space = SpaceWorqData.workspaces.find(s => s.id === id);
        if (state.savedSpaces.has(id)) {
          state.savedSpaces.delete(id);
          btn.classList.remove('active');
          showToast(`Removed "${space.name}" from Vault`);
        } else {
          state.savedSpaces.add(id);
          btn.classList.add('active');
          showToast(`Saved "${space.name}" to Vault ❤️`);
        }
        updateVaultBadges();
      });
    });

    // Compare checkboxes
    document.querySelectorAll('.compare-checkbox').forEach(cb => {
      cb.addEventListener('change', (e) => {
        const id = cb.dataset.id;
        if (cb.checked) {
          if (state.comparedSpaces.size >= 3) {
            cb.checked = false;
            showToast('You can compare a maximum of 3 spaces at once.', 'warning');
            return;
          }
          state.comparedSpaces.add(id);
        } else {
          state.comparedSpaces.delete(id);
        }
        updateComparisonBar();
      });
    });

    // Book buttons
    document.querySelectorAll('.btn-book-card').forEach(btn => {
      btn.addEventListener('click', (e) => {
        e.stopPropagation();
        const id = btn.dataset.id;
        openBookingModal(id);
      });
    });
  }

  function updateVaultBadges() {
    const count = state.savedSpaces.size;
    vaultBadges.forEach(badge => {
      badge.textContent = count;
      badge.style.display = count > 0 ? 'inline-block' : 'none';
    });
  }

  /* ==========================================================================
     Space Comparison Engine & Modal
     ========================================================================== */
  function updateComparisonBar() {
    const count = state.comparedSpaces.size;
    if (count > 0) {
      compareCountDisplay.textContent = count;
      comparisonBar.classList.add('visible');
    } else {
      comparisonBar.classList.remove('visible');
    }
  }

  if (clearCompareBtn) {
    clearCompareBtn.addEventListener('click', () => {
      state.comparedSpaces.clear();
      document.querySelectorAll('.compare-checkbox').forEach(cb => cb.checked = false);
      updateComparisonBar();
    });
  }

  if (openCompareModalBtn) {
    openCompareModalBtn.addEventListener('click', () => {
      buildComparisonTable();
      openModal(comparisonModal);
    });
  }

  function buildComparisonTable() {
    const spaces = Array.from(state.comparedSpaces).map(id =>
      SpaceWorqData.workspaces.find(s => s.id === id)
    ).filter(Boolean);

    if (spaces.length === 0) return;

    // Header
    comparisonTableHead.innerHTML = `
      <tr>
        <th style="width: 180px;">Space Attributes</th>
        ${spaces.map(s => `
          <th>
            <div style="font-weight: 700; font-size: 1rem; color: var(--text-heading);">${s.name}</div>
            <div style="font-size: 0.8rem; color: var(--primary); font-weight: 600;">${s.typeLabel || s.categoryLabel || 'Workspace'}</div>
          </th>
        `).join('')}
      </tr>
    `;

    // Body rows
    const rows = [
      {
        label: 'City & Location',
        getter: s => `${s.locality}, ${s.city} (${s.nearBy})`
      },
      {
        label: 'Monthly Rate',
        getter: s => s.priceMonth ? `${formatCurrency(s.priceMonth)} / mo` : 'N/A'
      },
      {
        label: 'Day Pass Rate',
        getter: s => s.priceDay ? `${formatCurrency(s.priceDay)} / day` : 'N/A'
      },
      {
        label: 'Meeting Room Rate',
        getter: s => s.priceMeetingHour ? `${formatCurrency(s.priceMeetingHour)} / hr` : 'N/A'
      },
      {
        label: 'Capacity',
        getter: s => s.capacity
      },
      {
        label: 'Rating & Reviews',
        getter: s => `★ ${s.rating} (${s.reviews} verified reviews)`
      },
      {
        label: 'Availability',
        getter: s => s.availability === 'available' ? '<span style="color:#3E9D8F;font-weight:700;">● Available Now</span>' : '<span style="color:#D89450;font-weight:700;">● Filling Fast</span>'
      },
      {
        label: 'Amenities Included',
        getter: s => s.amenities.map(a => `<span class="card-amenity-tag" style="margin:2px;display:inline-block;">${a}</span>`).join('')
      },
      {
        label: 'Action',
        getter: s => `<button class="btn-primary" style="padding: 6px 16px; font-size: 0.82rem;" onclick="window.triggerBookFromModal('${s.id}')">Instant Book</button>`
      }
    ];

    comparisonTableBody.innerHTML = rows.map(r => `
      <tr>
        <td class="feature-title">${r.label}</td>
        ${spaces.map(s => `<td>${r.getter(s)}</td>`).join('')}
      </tr>
    `).join('');
  }

  window.triggerBookFromModal = function (spaceId) {
    closeModal(comparisonModal);
    openBookingModal(spaceId);
  };

  /* ==========================================================================
     Instant Booking Modal & Calculator
     ========================================================================== */
  function newIdempotencyKey() {
    if (window.crypto && typeof window.crypto.randomUUID === 'function') {
      return window.crypto.randomUUID();
    }
    return 'bk-' + Date.now() + '-' + Math.random().toString(36).slice(2, 10);
  }

  function getCsrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
  }

  function setQuoteLoadingState() {
    state.quoteValid = false;
    state.currentQuote = null;
    if (subtotalDisplay) subtotalDisplay.textContent = 'Fetching quote...';
    if (gstDisplay) gstDisplay.textContent = '...';
    if (discountRow) discountRow.style.display = 'none';
    if (totalDisplay) totalDisplay.textContent = '...';
    const quoteStatusEl = document.getElementById('bookingQuoteStatus');
    if (quoteStatusEl) {
      quoteStatusEl.style.display = 'none';
      quoteStatusEl.textContent = '';
    }
    const submitBtn = bookingForm?.querySelector('.modal-submit-btn');
    if (submitBtn) submitBtn.disabled = true;
  }

  function setQuoteErrorState(message) {
    state.quoteValid = false;
    state.currentQuote = null;
    if (subtotalDisplay) subtotalDisplay.textContent = 'Unavailable';
    if (gstDisplay) gstDisplay.textContent = '—';
    if (discountRow) discountRow.style.display = 'none';
    if (totalDisplay) totalDisplay.textContent = 'Unavailable';
    const quoteStatusEl = document.getElementById('bookingQuoteStatus');
    if (quoteStatusEl) {
      quoteStatusEl.style.display = 'block';
      quoteStatusEl.textContent = message || 'Unable to fetch quote. Booking submission is disabled.';
    }
    const submitBtn = bookingForm?.querySelector('.modal-submit-btn');
    if (submitBtn) submitBtn.disabled = true;
  }

  function applyReserveRequestSummary(space) {
    state.quoteValid = true;
    state.currentQuote = null;
    const rateText = space.priceMonth
      ? `${formatCurrency(Number(space.priceMonth))} / month`
      : (space.priceDay ? `${formatCurrency(Number(space.priceDay))} / day` : 'On Request');
    if (subtotalDisplay) subtotalDisplay.textContent = rateText;
    if (gstDisplay) gstDisplay.textContent = 'As applicable';
    if (discountRow) discountRow.style.display = 'none';
    if (totalDisplay) totalDisplay.textContent = 'On Request';
    const quoteStatusEl = document.getElementById('bookingQuoteStatus');
    if (quoteStatusEl) {
      quoteStatusEl.style.display = 'none';
      quoteStatusEl.textContent = '';
    }
    const submitBtn = bookingForm?.querySelector('.modal-submit-btn');
    if (submitBtn) submitBtn.disabled = false;
  }

  function applyServerQuote(quote) {
    if (!quote) return;
    state.quoteValid = true;
    state.currentQuote = quote;
    if (subtotalDisplay) subtotalDisplay.textContent = formatCurrency(Number(quote.subtotal_amount || 0));
    if (gstDisplay) gstDisplay.textContent = formatCurrency(Number(quote.tax_amount || 0));

    const discount = Number(quote.discount_amount || 0);
    if (discountRow && discountDisplay) {
      if (discount > 0) {
        discountRow.style.display = 'flex';
        discountDisplay.textContent = `-${formatCurrency(discount)}`;
      } else {
        discountRow.style.display = 'none';
      }
    }
    if (totalDisplay) totalDisplay.textContent = formatCurrency(Number(quote.total_amount || 0));
    const quoteStatusEl = document.getElementById('bookingQuoteStatus');
    if (quoteStatusEl) {
      quoteStatusEl.style.display = 'none';
      quoteStatusEl.textContent = '';
    }
    const submitBtn = bookingForm?.querySelector('.modal-submit-btn');
    if (submitBtn) submitBtn.disabled = false;
  }

  async function refreshServerQuote(showCouponFeedback = false) {
    const space = state.currentBookingSpace;
    if (!space || !space.db_id) {
      setQuoteErrorState('Workspace pricing unavailable.');
      return;
    }

    if (!space.instantBookable) {
      applyReserveRequestSummary(space);
      return;
    }

    setQuoteLoadingState();
    const code = couponInput ? couponInput.value.trim().toUpperCase() : '';
    try {
      const resp = await fetch(`/workspaces/published/${space.db_id}/quote`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          'X-CSRF-TOKEN': getCsrfToken()
        },
        body: JSON.stringify({
          booking_date: bookingDateInput?.value || undefined,
          seat_count: state.bookingSeats,
          slot: state.bookingSlot || 'fullday',
          coupon_code: code || null
        })
      });
      const json = await resp.json().catch(() => ({}));
      if (!resp.ok) {
        state.appliedCoupon = null;
        const msg = json.errors?.coupon_code?.[0] || json.errors?.slot?.[0] || json.errors?.workspace_id?.[0] || json.message || 'Unable to fetch quote.';
        if (showCouponFeedback) {
          showToast(msg, 'warning');
        }
        if (code && json.errors?.coupon_code && couponInput) {
          couponInput.value = '';
          await refreshServerQuote(false);
          return;
        }
        setQuoteErrorState(msg);
        return;
      }

      if (json.data) {
        state.appliedCoupon = json.data.coupon_code || null;
        applyServerQuote(json.data);
        if (showCouponFeedback && code) {
          showToast(`Promo code ${code} applied!`);
        }
      } else {
        setQuoteErrorState('Invalid quote response from server.');
      }
    } catch (_) {
      setQuoteErrorState('Network error while fetching quote. Please try again.');
    }
  }

  function openBookingModal(spaceId) {
    const space = SpaceWorqData.workspaces.find(s => s.id === spaceId);
    if (!space) return;

    state.currentBookingSpace = space;
    state.bookingSeats = 1;
    state.bookingSlot = 'fullday';
    state.discountAmount = 0;
    state.appliedCoupon = null;
    state.quoteValid = false;
    state.currentQuote = null;
    state.bookingIdempotencyKey = newIdempotencyKey();
    state.isSubmittingBooking = false;

    if (seatCountDisplay) seatCountDisplay.textContent = '1';
    if (bookingSpaceName) bookingSpaceName.textContent = space.name;
    if (bookingSpaceLocation) bookingSpaceLocation.textContent = `${space.locality}, ${space.city}`;
    if (couponInput) couponInput.value = '';
    if (discountRow) discountRow.style.display = 'none';

    const submitBtn = bookingForm?.querySelector('.modal-submit-btn');
    if (submitBtn) {
      submitBtn.disabled = space.instantBookable;
      submitBtn.textContent = space.instantBookable ? 'Confirm & Instant Book' : 'Submit Reserve Request';
    }

    const serverCustomer = window.__SPACEWORQ_SERVER_DATA__?.customer;
    if (serverCustomer) {
      const nameEl = document.getElementById('bookerName');
      const emailEl = document.getElementById('bookerEmail');
      const phoneEl = document.getElementById('bookerPhone');
      if (nameEl && !nameEl.value) nameEl.value = serverCustomer.name || '';
      if (emailEl && !emailEl.value) emailEl.value = serverCustomer.email || '';
      if (phoneEl && !phoneEl.value) phoneEl.value = serverCustomer.mobile || '';
    }

    // Set default date to today
    if (bookingDateInput) {
      const today = new Date().toISOString().split('T')[0];
      bookingDateInput.value = today;
      bookingDateInput.min = today;
    }

    // Reset slots
    slotOptions.forEach(opt => {
      opt.classList.toggle('selected', opt.dataset.slot === 'fullday');
    });

    openModal(bookingModal);
    refreshServerQuote(false);
  }

  if (bookingDateInput) {
    bookingDateInput.addEventListener('change', () => {
      refreshServerQuote(false);
    });
  }

  // Seat Counter
  if (seatDecrementBtn) {
    seatDecrementBtn.addEventListener('click', () => {
      if (state.bookingSeats > 1) {
        state.bookingSeats--;
        seatCountDisplay.textContent = state.bookingSeats;
        refreshServerQuote(false);
      }
    });
  }

  if (seatIncrementBtn) {
    seatIncrementBtn.addEventListener('click', () => {
      if (state.bookingSeats < 25) {
        state.bookingSeats++;
        seatCountDisplay.textContent = state.bookingSeats;
        refreshServerQuote(false);
      } else {
        showToast('For bookings above 25 seats, please request Enterprise consultation.', 'warning');
      }
    });
  }

  // Slot Option toggles
  slotOptions.forEach(opt => {
    opt.addEventListener('click', () => {
      slotOptions.forEach(o => o.classList.remove('selected'));
      opt.classList.add('selected');
      state.bookingSlot = opt.dataset.slot;
      refreshServerQuote(false);
    });
  });

  // Server-validated Coupon Logic
  if (applyCouponBtn && couponInput) {
    applyCouponBtn.addEventListener('click', () => {
      const code = couponInput.value.trim().toUpperCase();
      if (!code) {
        state.appliedCoupon = null;
        refreshServerQuote(false);
        return;
      }
      refreshServerQuote(true);
    });
  }

  // Booking Form Submission wired to Laravel Instant Booking / Reserve Request & Payment APIs
  if (bookingForm) {
    bookingForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      if (state.isSubmittingBooking) return;

      const space = state.currentBookingSpace;
      if (!space || !space.db_id) {
        showToast('Unable to identify workspace. Please refresh and try again.', 'warning');
        return;
      }

      if (space.instantBookable && !state.quoteValid) {
        showToast('Please wait for a valid server quote before submitting.', 'warning');
        return;
      }

      const bookingDate = bookingDateInput?.value || '';
      const today = new Date().toISOString().split('T')[0];
      const name = document.getElementById('bookerName')?.value.trim();
      const email = document.getElementById('bookerEmail')?.value.trim();
      const phone = document.getElementById('bookerPhone')?.value.trim();

      if (!bookingDate || bookingDate < today) {
        showToast('Please select a valid booking date (today or later).', 'warning');
        return;
      }

      if (!name || !email || !phone) {
        showToast('Please fill in all contact details.', 'warning');
        return;
      }

      const serverData = window.__SPACEWORQ_SERVER_DATA__ || {};
      if (!serverData.isCustomerAuthenticated) {
        showToast('Please sign in as a customer to complete your booking.', 'warning');
        if (serverData.loginUrl) {
          setTimeout(() => { window.location.href = serverData.loginUrl; }, 900);
        }
        return;
      }

      const submitBtn = bookingForm.querySelector('.modal-submit-btn');
      state.isSubmittingBooking = true;
      if (submitBtn) submitBtn.disabled = true;

      try {
        if (space.instantBookable) {
          const bookResp = await fetch(`/workspaces/published/${space.db_id}/instant-book`, {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json',
              'Accept': 'application/json',
              'X-CSRF-TOKEN': getCsrfToken(),
              'Idempotency-Key': state.bookingIdempotencyKey
            },
            body: JSON.stringify({
              booking_date: bookingDate,
              seat_count: state.bookingSeats,
              slot: state.bookingSlot || 'fullday',
              coupon_code: state.appliedCoupon || null,
              idempotency_key: state.bookingIdempotencyKey,
              contact_name: name,
              contact_email: email,
              contact_phone: phone
            })
          });

          const bookJson = await bookResp.json().catch(() => ({}));
          if (bookResp.status === 401) {
            showToast('Please sign in as a customer to complete your booking.', 'warning');
            if (serverData.loginUrl) {
              setTimeout(() => { window.location.href = serverData.loginUrl; }, 900);
            }
            return;
          }

          if (!bookResp.ok) {
            const firstErr = bookJson.errors ? Object.values(bookJson.errors)[0]?.[0] : null;
            showToast(firstErr || bookJson.message || 'Unable to create booking.', 'warning');
            return;
          }

          const booking = bookJson.data || {};
          const bookingId = booking.id;
          const bookingRef = booking.booking_reference || `#${bookingId}`;

          // Initiate payment safely (never mark paid client-side)
          const payResp = await fetch(`/bookings/${bookingId}/payments/initiate`, {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json',
              'Accept': 'application/json',
              'X-CSRF-TOKEN': getCsrfToken(),
              'Idempotency-Key': `${state.bookingIdempotencyKey}-pay`
            },
            body: JSON.stringify({ idempotency_key: `${state.bookingIdempotencyKey}-pay` })
          });
          const payJson = await payResp.json().catch(() => ({}));

          closeModal(bookingModal);
          bookingForm.reset();
          state.bookingIdempotencyKey = newIdempotencyKey();

          if (!payResp.ok) {
            showToast(
              `Booking ${bookingRef} created (Pending Payment). ${payJson.message || 'Online payment is currently unavailable.'}`,
              'warning'
            );
            return;
          }

          const gatewayKey = payJson.meta?.gateway_key_id;
          const orderId = payJson.data?.gateway_order_id;
          if (gatewayKey && orderId && typeof window.Razorpay === 'function') {
            const rzp = new window.Razorpay({
              key: gatewayKey,
              order_id: orderId,
              name: 'SpaceWorq',
              description: `Booking ${bookingRef}`,
              prefill: { name, email, contact: phone },
              handler: async (rzpRes) => {
                const verifyResp = await fetch(`/bookings/${bookingId}/payments/verify`, {
                  method: 'POST',
                  headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken()
                  },
                  body: JSON.stringify({
                    razorpay_order_id: rzpRes.razorpay_order_id,
                    razorpay_payment_id: rzpRes.razorpay_payment_id,
                    razorpay_signature: rzpRes.razorpay_signature
                  })
                });
                if (verifyResp.ok) {
                  showToast(`Booking ${bookingRef} confirmed and paid!`);
                } else {
                  showToast(`Payment verification pending for ${bookingRef}.`, 'warning');
                }
              }
            });
            rzp.open();
            return;
          }

          showToast(`Booking ${bookingRef} created! Complete payment from your profile once checkout is ready.`);
        } else {
          const rrResp = await fetch(`/workspaces/published/${space.db_id}/reserve-request`, {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json',
              'Accept': 'application/json',
              'X-CSRF-TOKEN': getCsrfToken()
            },
            body: JSON.stringify({
              requested_seats: state.bookingSeats,
              move_in_date: bookingDate,
              request_summary: `Homepage reservation inquiry by ${name} (${email}, ${phone})`
            })
          });
          const rrJson = await rrResp.json().catch(() => ({}));
          if (!rrResp.ok) {
            const firstErr = rrJson.errors ? Object.values(rrJson.errors)[0]?.[0] : null;
            showToast(firstErr || rrJson.message || 'Unable to submit reserve request.', 'warning');
            return;
          }

          const reqCode = rrJson.data?.request_code || 'submitted';
          closeModal(bookingModal);
          bookingForm.reset();
          showToast(`Reserve request ${reqCode} submitted! Our team will reach out shortly.`);
        }
      } catch (_) {
        showToast('Network error while submitting booking. Please try again.', 'warning');
      } finally {
        state.isSubmittingBooking = false;
        if (submitBtn) submitBtn.disabled = false;
      }
    });
  }

  /* ==========================================================================
     Enterprise Consultation Modal
     ========================================================================== */
  openConsultationBtns.forEach(btn => {
    btn.addEventListener('click', () => {
      openModal(consultationModal);
    });
  });

  if (consultationForm) {
    consultationForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      const cfg = window.__SPACEWORQ_CONFIG__ || {};
      const endpoint = consultationForm.action || cfg.routes?.consultationStore;
      if (!endpoint) return;

      try {
        const resp = await fetch(endpoint, {
          method: 'POST',
          headers: {
            'Accept': 'application/json',
            'X-CSRF-TOKEN': cfg.csrfToken || '',
          },
          body: new FormData(consultationForm),
        });
        const data = await resp.json();
        if (!resp.ok) {
          const firstErr = data?.errors ? Object.values(data.errors)[0][0] : (data.message || 'Please check your input.');
          showToast(firstErr, 'warning');
          return;
        }
        closeModal(consultationModal);
        showToast(data.message || 'Enterprise inquiry received! Our dedicated manager will contact you shortly.');
        consultationForm.reset();
      } catch (_) {
        showToast('Unable to submit consultation right now.', 'warning');
      }
    });
  }

  /* ==========================================================================
     Auth / Sign In Modal (Laravel Backend OTP Flow)
     ========================================================================== */
  openAuthBtns.forEach(btn => {
    btn.addEventListener('click', () => {
      if (authFormStep1) authFormStep1.style.display = 'block';
      if (authFormStep2) authFormStep2.style.display = 'none';
      openModal(authModal);
    });
  });

  const changeContactBtn = document.getElementById('changeContactBtn');
  if (changeContactBtn) {
    changeContactBtn.addEventListener('click', () => {
      if (authFormStep2) authFormStep2.style.display = 'none';
      if (authFormStep1) authFormStep1.style.display = 'block';
    });
  }

  if (authFormStep1) {
    authFormStep1.addEventListener('submit', async (e) => {
      e.preventDefault();
      const contactVal = document.getElementById('authContactInput')?.value.trim() || '';
      if (!contactVal) return;

      const cfg = window.__SPACEWORQ_CONFIG__ || {};
      const endpoint = authFormStep1.action || cfg.routes?.otpSend;
      try {
        const resp = await fetch(endpoint, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': cfg.csrfToken || '',
          },
          body: JSON.stringify({ identifier: contactVal, purpose: 'login' }),
        });
        const data = await resp.json();
        if (!resp.ok) {
          showToast(data.message || 'Unable to send OTP.', 'warning');
          return;
        }
        if (authTargetEmail) authTargetEmail.textContent = contactVal;
        const hiddenId = document.getElementById('otpVerifyIdentifier');
        if (hiddenId) hiddenId.value = contactVal;
        authFormStep1.style.display = 'none';
        if (authFormStep2) authFormStep2.style.display = 'block';
        showToast(data.message || `Verification code sent to ${contactVal}`);
        if (otpInput) otpInput.focus();
      } catch (_) {
        showToast('Network error sending OTP.', 'warning');
      }
    });
  }

  if (verifyOtpBtn) {
    verifyOtpBtn.addEventListener('click', async () => {
      const code = otpInput?.value.trim() || '';
      const identifier = document.getElementById('otpVerifyIdentifier')?.value.trim()
        || document.getElementById('authContactInput')?.value.trim()
        || '';
      if (!/^\d{6}$/.test(code)) {
        showToast('Please enter the 6-digit OTP', 'warning');
        return;
      }
      const cfg = window.__SPACEWORQ_CONFIG__ || {};
      const endpoint = cfg.routes?.otpVerify || '/auth/otp/verify';
      try {
        const resp = await fetch(endpoint, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': cfg.csrfToken || '',
          },
          body: JSON.stringify({ identifier, otp: code, purpose: 'login' }),
        });
        const data = await resp.json();
        if (!resp.ok) {
          showToast(data.message || 'Invalid OTP', 'warning');
          return;
        }
        closeModal(authModal);
        showToast(data.message || 'Logged in successfully! Welcome to SpaceWorq.');
        if (data.redirect) {
          window.location.href = data.redirect;
        } else {
          window.location.reload();
        }
      } catch (_) {
        showToast('Verification failed.', 'warning');
      }
    });
  }

  /* ==========================================================================
     Floating Instant Booking & Login Required Modal Handlers
     ========================================================================== */
  const floatingInstantBookBtn = document.getElementById('floatingInstantBookBtn');
  const authRequiredModal = document.getElementById('authRequiredModal');
  const btnAuthReqCancel = document.getElementById('btnAuthReqCancel');

  if (floatingInstantBookBtn) {
    floatingInstantBookBtn.addEventListener('click', () => {
      const isLoggedIn = Boolean(window.__SPACEWORQ_SERVER_DATA__?.isCustomerAuthenticated || window.__SPACEWORQ_CONFIG__?.isAuthenticated);

      if (isLoggedIn) {
        const instantSpace = (SpaceWorqData.workspaces || []).find(w => w.instantBookable) || SpaceWorqData.workspaces[0];
        const defaultSpaceId = state.currentBookingSpace ? state.currentBookingSpace.id : (instantSpace ? instantSpace.id : null);
        if (defaultSpaceId) {
          openBookingModal(defaultSpaceId);
        } else {
          const catalog = document.getElementById('workspacesCatalog');
          if (catalog) catalog.scrollIntoView({ behavior: 'smooth' });
        }
      } else {
        const loginUrl = window.__SPACEWORQ_SERVER_DATA__?.loginUrl || '/login';
        if (authRequiredModal && authRequiredModal.querySelector('a, button')) {
          openModal(authRequiredModal);
        } else {
          window.location.href = loginUrl;
        }
      }
    });
  }

  if (btnAuthReqCancel) {
    btnAuthReqCancel.addEventListener('click', () => {
      closeModal(authRequiredModal);
    });
  }

  /* ==========================================================================
     Generic Modal Open / Close Helpers
     ========================================================================== */
  function openModal(modalEl) {
    if (!modalEl) return;
    modalEl.classList.add('open');
    document.body.style.overflow = 'hidden';
  }

  function closeModal(modalEl) {
    if (!modalEl) return;
    modalEl.classList.remove('open');
    document.body.style.overflow = '';
  }

  document.querySelectorAll('.modal-overlay').forEach(modal => {
    modal.addEventListener('click', (e) => {
      if (e.target === modal) closeModal(modal);
    });
    const closeBtn = modal.querySelector('.modal-close-btn');
    if (closeBtn) closeBtn.addEventListener('click', () => closeModal(modal));
  });

  // ESC key closes modals
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
      document.querySelectorAll('.modal-overlay.open').forEach(m => closeModal(m));
      toggleDrawer(false);
    }
  });

  /* ==========================================================================
     Initialize UI
     ========================================================================== */
  renderFeaturedCities();
  renderCategories();
  setupAmenitiesPanel();
  filterAndRenderWorkspaces();
});

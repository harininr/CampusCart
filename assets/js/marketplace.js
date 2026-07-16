/**
 * CampusCart – marketplace.js
 * Marketplace search, filter, live suggestions, pagination
 */

'use strict';

/* ============================================================
   Live Search Suggestions
   ============================================================ */
const SearchSuggestions = {
  input:       null,
  suggestions: null,
  timer:       null,

  init() {
    this.input       = document.getElementById('marketplace-search');
    this.suggestions = document.getElementById('search-suggestions');
    if (!this.input) return;

    this.input.addEventListener('input', debounce(() => this.fetch(), 300));
    this.input.addEventListener('focus', () => {
      if (this.input.value.length >= 2) this.show();
    });

    document.addEventListener('click', (e) => {
      if (!this.input.contains(e.target) && !this.suggestions?.contains(e.target)) {
        this.hide();
      }
    });

    this.input.addEventListener('keydown', (e) => {
      if (e.key === 'Enter') {
        e.preventDefault();
        this.hide();
        this.submitSearch();
      }
      if (e.key === 'Escape') this.hide();
    });
  },

  async fetch() {
    const q = this.input.value.trim();
    if (q.length < 2) { this.hide(); return; }

    try {
      const res  = await fetch(`/CampusCart/api/search.php?q=${encodeURIComponent(q)}`);
      const data = await res.json();
      this.render(data.results || []);
    } catch (e) { this.hide(); }
  },

  render(results) {
    if (!this.suggestions) return;

    if (!results.length) { this.hide(); return; }

    this.suggestions.innerHTML = results.map(r => `
      <div class="suggestion-item" onclick="window.location.href='/CampusCart/marketplace/listing.php?id=${r.id}'">
        <i class="fa-solid fa-magnifying-glass"></i>
        <div>
          <div style="font-weight:600;">${escapeHtml(r.title)}</div>
          <div style="font-size:0.75rem; color:var(--color-muted);">${escapeHtml(r.category)}</div>
        </div>
      </div>
    `).join('');

    this.show();
  },

  show() { this.suggestions?.classList.add('show'); },
  hide() { this.suggestions?.classList.remove('show'); },

  submitSearch() {
    const q = this.input.value.trim();
    if (q) window.location.href = `/CampusCart/marketplace/search.php?q=${encodeURIComponent(q)}`;
  },
};

/* ============================================================
   Filter Form Live Reload
   ============================================================ */
const FilterManager = {
  form: null,

  init() {
    this.form = document.getElementById('filter-form');
    if (!this.form) return;

    // Auto-submit on select change
    this.form.querySelectorAll('select, input[type="radio"]').forEach(el => {
      el.addEventListener('change', () => this.submit());
    });

    // Price range with debounce
    this.form.querySelectorAll('input[type="number"]').forEach(el => {
      el.addEventListener('input', debounce(() => this.submit(), 600));
    });

    // Clear filters
    const clearBtn = document.getElementById('clear-filters');
    if (clearBtn) {
      clearBtn.addEventListener('click', () => {
        window.location.href = window.location.pathname;
      });
    }
  },

  submit() {
    Spinner.show('Filtering...');
    const url = new URL(window.location.href);
    const data = new FormData(this.form);
    data.forEach((val, key) => {
      if (val) url.searchParams.set(key, val);
      else url.searchParams.delete(key);
    });
    url.searchParams.set('page', '1');
    window.location.href = url.toString();
  },
};

/* ============================================================
   Type Tab Switcher
   ============================================================ */
function initTypeTabs() {
  document.querySelectorAll('.type-tab').forEach(tab => {
    tab.addEventListener('click', (e) => {
      e.preventDefault();
      const type = tab.dataset.type;
      const url  = new URL(window.location.href);

      if (type === 'all') url.searchParams.delete('listing_type');
      else url.searchParams.set('listing_type', type);

      url.searchParams.set('page', '1');
      window.location.href = url.toString();
    });
  });
}

/* ============================================================
   Category chip clicks
   ============================================================ */
function initCategoryChips() {
  document.querySelectorAll('.category-chip[data-cat]').forEach(chip => {
    chip.addEventListener('click', (e) => {
      e.preventDefault();
      const catId = chip.dataset.cat;
      const url   = new URL(window.location.href);

      if (chip.classList.contains('active')) {
        url.searchParams.delete('category_id');
      } else {
        url.searchParams.set('category_id', catId);
      }

      url.searchParams.set('page', '1');
      window.location.href = url.toString();
    });
  });
}

/* ============================================================
   Sort selector
   ============================================================ */
function initSortSelector() {
  const sortSel = document.getElementById('sort-select');
  if (!sortSel) return;

  sortSel.addEventListener('change', () => {
    const url = new URL(window.location.href);
    url.searchParams.set('sort', sortSel.value);
    url.searchParams.set('page', '1');
    window.location.href = url.toString();
  });
}

/* ============================================================
   Image Gallery (Listing Detail)
   ============================================================ */
const ListingGallery = {
  currentIndex: 0,
  images: [],

  init() {
    const mainImg  = document.getElementById('gallery-main-img');
    const thumbs   = document.querySelectorAll('.gallery-thumb');
    if (!mainImg || !thumbs.length) return;

    this.images = Array.from(thumbs).map(t => t.querySelector('img')?.src);

    thumbs.forEach((thumb, idx) => {
      thumb.addEventListener('click', () => this.setActive(idx, mainImg, thumbs));
    });
  },

  setActive(idx, mainImg, thumbs) {
    this.currentIndex = idx;
    mainImg.src = this.images[idx];
    thumbs.forEach((t, i) => t.classList.toggle('active', i === idx));
  },
};

/* ============================================================
   Request Modal (Buy/Rent/Borrow)
   ============================================================ */
const RequestModal = {
  init() {
    // Rent date calculation
    const startDate  = document.getElementById('rent-start');
    const endDate    = document.getElementById('rent-end');
    const totalDays  = document.getElementById('rent-total-days');
    const totalCost  = document.getElementById('rent-total-cost');
    const dailyRate  = parseFloat(document.getElementById('rent-daily-rate')?.value || 0);

    if (startDate && endDate) {
      const calc = () => {
        if (!startDate.value || !endDate.value) return;
        const s = new Date(startDate.value);
        const e = new Date(endDate.value);
        const days = Math.max(1, Math.ceil((e - s) / 86400000));
        if (totalDays) totalDays.textContent = days + ' day(s)';
        if (totalCost) totalCost.textContent = formatPrice(days * dailyRate);
        const hiddenDays = document.getElementById('rent-days-hidden');
        if (hiddenDays) hiddenDays.value = days;
        const hiddenAmount = document.getElementById('rent-amount-hidden');
        if (hiddenAmount) hiddenAmount.value = (days * dailyRate).toFixed(2);
      };

      startDate.addEventListener('change', calc);
      endDate.addEventListener('change', calc);

      // Set min date to today
      const today = new Date().toISOString().split('T')[0];
      startDate.min = today;
      endDate.min   = today;

      startDate.addEventListener('change', () => {
        endDate.min = startDate.value;
      });
    }
  },
};

/* ============================================================
   DOM Ready
   ============================================================ */
document.addEventListener('DOMContentLoaded', () => {
  SearchSuggestions.init();
  FilterManager.init();
  initTypeTabs();
  initCategoryChips();
  initSortSelector();
  ListingGallery.init();
  RequestModal.init();
});

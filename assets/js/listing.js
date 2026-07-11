/**
 * CampusCart – listing.js
 * Create / Edit Listing: image preview, form validation, type switching
 */

'use strict';

/* ============================================================
   Listing Type Switcher
   ============================================================ */
function initTypeSwitcher() {
  const typeInputs = document.querySelectorAll('input[name="listing_type"]');
  if (!typeInputs.length) return;

  const priceSell   = document.getElementById('price-fields-sell');
  const priceRent   = document.getElementById('price-fields-rent');
  const priceBorrow = document.getElementById('price-fields-borrow');

  function update(type) {
    if (priceSell)   priceSell.classList.toggle('show',   type === 'sell');
    if (priceRent)   priceRent.classList.toggle('show',   type === 'rent');
    if (priceBorrow) priceBorrow.classList.toggle('show', type === 'borrow');
  }

  typeInputs.forEach(input => {
    input.addEventListener('change', () => update(input.value));
  });

  // Set initial state
  const checked = document.querySelector('input[name="listing_type"]:checked');
  if (checked) update(checked.value);
}

/* ============================================================
   Multi Image Upload with Preview
   ============================================================ */
const ImageUploader = {
  maxImages: 5,
  images:    [],         // { file, dataURL, isPrimary }
  inputEl:   null,
  gridEl:    null,
  zoneEl:    null,
  hiddenEl:  null,

  init() {
    this.inputEl  = document.getElementById('image-input');
    this.gridEl   = document.getElementById('image-preview-grid');
    this.zoneEl   = document.getElementById('upload-zone');
    if (!this.inputEl || !this.gridEl || !this.zoneEl) return;

    // Click to open file picker
    this.zoneEl.addEventListener('click', () => this.inputEl.click());

    // File selection
    this.inputEl.addEventListener('change', (e) => this.handleFiles(e.target.files));

    // Drag & Drop
    this.zoneEl.addEventListener('dragover', (e) => {
      e.preventDefault();
      this.zoneEl.classList.add('dragover');
    });
    this.zoneEl.addEventListener('dragleave', () => this.zoneEl.classList.remove('dragover'));
    this.zoneEl.addEventListener('drop', (e) => {
      e.preventDefault();
      this.zoneEl.classList.remove('dragover');
      this.handleFiles(e.dataTransfer.files);
    });
  },

  handleFiles(files) {
    const remaining = this.maxImages - this.images.length;
    const toAdd     = Array.from(files).slice(0, remaining);

    if (files.length > remaining) {
      Toast.warning('Image limit', `You can upload up to ${this.maxImages} images.`);
    }

    toAdd.forEach(file => {
      if (!file.type.startsWith('image/')) {
        Toast.error('Invalid file', `${file.name} is not an image.`);
        return;
      }
      if (file.size > 5 * 1024 * 1024) {
        Toast.error('File too large', `${file.name} exceeds 5MB limit.`);
        return;
      }

      const reader = new FileReader();
      reader.onload = (e) => {
        const img = { file, dataURL: e.target.result, isPrimary: this.images.length === 0 };
        this.images.push(img);
        this.renderPreviews();
      };
      reader.readAsDataURL(file);
    });
  },

  renderPreviews() {
    this.gridEl.innerHTML = '';

    this.images.forEach((img, idx) => {
      const item = document.createElement('div');
      item.className = 'image-preview-item';
      item.innerHTML = `
        <img src="${img.dataURL}" alt="Preview ${idx + 1}">
        ${img.isPrimary ? '<div class="image-primary-badge">Primary</div>' : ''}
        <button type="button" class="image-remove-btn" onclick="ImageUploader.remove(${idx})">
          <i class="fa-solid fa-xmark"></i>
        </button>
      `;
      this.gridEl.appendChild(item);
    });

    // Update zone text
    const zoneTitle = this.zoneEl.querySelector('.upload-zone-title');
    if (zoneTitle) {
      zoneTitle.textContent = this.images.length > 0
        ? `${this.images.length}/${this.maxImages} images selected – Click to add more`
        : 'Click to upload images or drag & drop';
    }
  },

  remove(idx) {
    this.images.splice(idx, 1);
    // Re-assign primary
    if (this.images.length > 0) this.images[0].isPrimary = true;
    this.renderPreviews();
  },

  // Build a DataTransfer to attach to the real file input (for form submission)
  prepareFormSubmit() {
    // We use hidden inputs generated server-side after AJAX upload
    // For form-based upload, we just let the browser handle it
    return true;
  },
};

/* ============================================================
   Form Validation
   ============================================================ */
function initListingFormValidation() {
  const form = document.getElementById('listing-form');
  if (!form) return;

  form.addEventListener('submit', (e) => {
    let valid = true;
    const errors = [];

    // Required fields
    form.querySelectorAll('[required]').forEach(input => {
      if (!input.value.trim()) {
        input.classList.add('error');
        valid = false;
        errors.push(input.getAttribute('placeholder') || input.name || 'Required field');
      } else {
        input.classList.remove('error');
      }
    });

    // Listing type
    const typeChecked = form.querySelector('input[name="listing_type"]:checked');
    if (!typeChecked) {
      valid = false;
      errors.push('Please select a listing type');
    }

    // Price validation
    if (typeChecked) {
      if (typeChecked.value === 'sell') {
        const priceEl = document.getElementById('price');
        if (!priceEl || !priceEl.value || parseFloat(priceEl.value) <= 0) {
          valid = false;
          errors.push('Enter a valid selling price');
          priceEl?.classList.add('error');
        }
      } else if (typeChecked.value === 'rent') {
        const rentalEl = document.getElementById('rental_price');
        if (!rentalEl || !rentalEl.value || parseFloat(rentalEl.value) <= 0) {
          valid = false;
          errors.push('Enter a valid rental price per day');
          rentalEl?.classList.add('error');
        }
      }
    }

    if (!valid) {
      e.preventDefault();
      Toast.error('Validation Failed', errors[0] || 'Please fill all required fields.');
    } else {
      Spinner.show('Saving listing...');
    }
  });

  // Clear error on input
  form.querySelectorAll('.form-control').forEach(input => {
    input.addEventListener('input', () => input.classList.remove('error'));
  });
}

/* ============================================================
   Character Counter for description
   ============================================================ */
function initCharCounters() {
  document.querySelectorAll('[data-max-chars]').forEach(el => {
    const max     = parseInt(el.dataset.maxChars);
    const counter = document.getElementById(el.dataset.counterEl);
    if (!counter) return;

    function update() {
      const rem = max - el.value.length;
      counter.textContent = `${el.value.length}/${max}`;
      counter.style.color = rem < 50 ? 'var(--color-warning)' : 'var(--color-muted)';
    }

    el.addEventListener('input', update);
    update();
  });
}

/* ============================================================
   Live Listing Preview (sidebar)
   ============================================================ */
function initListingPreview() {
  const titleInput  = document.getElementById('title');
  const priceInput  = document.getElementById('price');
  const rentalInput = document.getElementById('rental_price');

  const previewTitle = document.getElementById('preview-title');
  const previewPrice = document.getElementById('preview-price');

  if (!previewTitle) return;

  if (titleInput) {
    titleInput.addEventListener('input', () => {
      previewTitle.textContent = titleInput.value || 'Your Listing Title';
    });
  }

  if (priceInput) {
    priceInput.addEventListener('input', () => {
      previewPrice.textContent = priceInput.value ? '₹' + priceInput.value : '₹0.00';
    });
  }

  if (rentalInput) {
    rentalInput.addEventListener('input', () => {
      previewPrice.textContent = rentalInput.value ? '₹' + rentalInput.value + '/day' : '₹0/day';
    });
  }
}

/* ============================================================
   DOM Ready
   ============================================================ */
document.addEventListener('DOMContentLoaded', () => {
  initTypeSwitcher();
  ImageUploader.init();
  initListingFormValidation();
  initCharCounters();
  initListingPreview();
});

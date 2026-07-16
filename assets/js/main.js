/**
 * CampusCart – main.js
 * Global utilities: Toast, Modal, Spinner, Sidebar, Dropdown, Notifications
 */

'use strict';

/* ============================================================
   Toast Notifications
   ============================================================ */
const Toast = {
  container: null,

  init() {
    this.container = document.getElementById('toast-container');
    if (!this.container) {
      this.container = document.createElement('div');
      this.container.id = 'toast-container';
      this.container.className = 'toast-container';
      document.body.appendChild(this.container);
    }
  },

  show(type, title, message = '', duration = 4000) {
    const icons = {
      success: 'fa-circle-check',
      error:   'fa-circle-xmark',
      warning: 'fa-triangle-exclamation',
      info:    'fa-circle-info',
    };

    const toast = document.createElement('div');
    toast.className = `toast toast-${type}`;
    toast.innerHTML = `
      <i class="fa-solid ${icons[type] || icons.info} toast-icon"></i>
      <div class="toast-content">
        <div class="toast-title">${escapeHtml(title)}</div>
        ${message ? `<div class="toast-message">${escapeHtml(message)}</div>` : ''}
      </div>
      <button class="toast-close" onclick="Toast.remove(this.parentElement)">
        <i class="fa-solid fa-xmark"></i>
      </button>
    `;

    this.container.appendChild(toast);

    toast.addEventListener('click', () => this.remove(toast));

    if (duration > 0) {
      setTimeout(() => this.remove(toast), duration);
    }

    return toast;
  },

  remove(toast) {
    if (!toast || !toast.parentElement) return;
    toast.classList.add('removing');
    setTimeout(() => toast.remove(), 300);
  },

  success: (title, msg, dur) => Toast.show('success', title, msg, dur),
  error:   (title, msg, dur) => Toast.show('error',   title, msg, dur),
  warning: (title, msg, dur) => Toast.show('warning', title, msg, dur),
  info:    (title, msg, dur) => Toast.show('info',    title, msg, dur),
};

/* ============================================================
   Modal Manager
   ============================================================ */
const Modal = {
  open(id) {
    const overlay = document.getElementById(id);
    if (!overlay) return;
    overlay.classList.add('open');
    document.body.style.overflow = 'hidden';

    // Close on overlay click
    overlay.addEventListener('click', (e) => {
      if (e.target === overlay) Modal.close(id);
    });

    // Close on Escape
    const handler = (e) => {
      if (e.key === 'Escape') {
        Modal.close(id);
        document.removeEventListener('keydown', handler);
      }
    };
    document.addEventListener('keydown', handler);
  },

  close(id) {
    const overlay = document.getElementById(id);
    if (!overlay) return;
    overlay.classList.remove('open');
    document.body.style.overflow = '';
  },

  confirm(title, message, onConfirm, type = 'danger') {
    const id = 'confirm-modal';
    let modal = document.getElementById(id);
    if (!modal) {
      modal = document.createElement('div');
      modal.id = id;
      modal.className = 'modal-overlay';
      modal.innerHTML = `
        <div class="modal modal-sm">
          <div class="modal-body" style="text-align:center; padding: 2rem 1.5rem;">
            <div class="modal-icon-warning">
              <i class="fa-solid fa-triangle-exclamation"></i>
            </div>
            <h3 class="modal-title" style="text-align:center; margin-bottom:0.5rem;" id="confirm-title"></h3>
            <p style="color:var(--color-muted); font-size:0.875rem; margin-bottom:1.5rem;" id="confirm-message"></p>
            <div style="display:flex; gap:0.75rem; justify-content:center;">
              <button class="btn btn-ghost" onclick="Modal.close('confirm-modal')">Cancel</button>
              <button class="btn btn-danger" id="confirm-ok">Confirm</button>
            </div>
          </div>
        </div>
      `;
      document.body.appendChild(modal);
    }

    document.getElementById('confirm-title').textContent   = title;
    document.getElementById('confirm-message').textContent = message;
    const okBtn = document.getElementById('confirm-ok');
    okBtn.className = `btn btn-${type}`;
    okBtn.onclick = () => { onConfirm(); Modal.close(id); };

    Modal.open(id);
  },
};

/* ============================================================
   Loading Spinner
   ============================================================ */
const Spinner = {
  el: null,

  init() {
    this.el = document.getElementById('spinner-overlay');
    if (!this.el) {
      this.el = document.createElement('div');
      this.el.id = 'spinner-overlay';
      this.el.className = 'spinner-overlay';
      this.el.innerHTML = `
        <div class="spinner"></div>
        <span class="spinner-text">Loading...</span>
      `;
      document.body.appendChild(this.el);
    }
  },

  show(text = 'Loading...') {
    this.init();
    this.el.querySelector('.spinner-text').textContent = text;
    this.el.classList.add('active');
  },

  hide() {
    if (this.el) this.el.classList.remove('active');
  },
};

/* ============================================================
   Sidebar Toggle
   ============================================================ */
const Sidebar = {
  init() {
    const toggleBtn = document.getElementById('sidebar-toggle');
    const sidebar   = document.getElementById('sidebar');
    if (!toggleBtn || !sidebar) return;

    toggleBtn.addEventListener('click', () => {
      sidebar.classList.toggle('open');
    });

    // Close on outside click (mobile)
    document.addEventListener('click', (e) => {
      if (window.innerWidth <= 1024 &&
          !sidebar.contains(e.target) &&
          !toggleBtn.contains(e.target)) {
        sidebar.classList.remove('open');
      }
    });
  },
};

/* ============================================================
   Dropdown Toggle
   ============================================================ */
const Dropdown = {
  init() {
    document.querySelectorAll('.dropdown').forEach(dropdown => {
      const trigger = dropdown.querySelector('[data-dropdown-trigger]');
      if (!trigger) return;

      trigger.addEventListener('click', (e) => {
        e.stopPropagation();
        // Close all others
        document.querySelectorAll('.dropdown.open').forEach(d => {
          if (d !== dropdown) d.classList.remove('open');
        });
        dropdown.classList.toggle('open');
      });
    });

    document.addEventListener('click', () => {
      document.querySelectorAll('.dropdown.open').forEach(d => d.classList.remove('open'));
    });
  },
};

/* ============================================================
   Flash Messages (PHP → JS Toast)
   ============================================================ */
function showFlashMessages() {
  const container = document.getElementById('flash-data');
  if (!container) return;

  try {
    const flashes = JSON.parse(container.dataset.flashes || '[]');
    flashes.forEach(flash => {
      setTimeout(() => Toast[flash.type]?.(flash.message) || Toast.info(flash.message), 200);
    });
  } catch (e) {}
}

/* ============================================================
   AJAX Wishlist Toggle
   ============================================================ */
function initWishlistButtons() {
  document.querySelectorAll('.wishlist-btn[data-listing-id]').forEach(btn => {
    btn.addEventListener('click', async (e) => {
      e.preventDefault();
      e.stopPropagation();

      const listingId = btn.dataset.listingId;
      const isWishlisted = btn.classList.contains('wishlisted');

      btn.disabled = true;

      try {
        const res = await fetch('/CampusCart/api/wishlist.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
          body: `action=${isWishlisted ? 'remove' : 'add'}&listing_id=${listingId}&csrf_token=${getCsrfToken()}`,
        });

        const data = await res.json();

        if (data.success) {
          btn.classList.toggle('wishlisted');
          const icon = btn.querySelector('i');
          if (icon) {
            icon.className = btn.classList.contains('wishlisted')
              ? 'fa-solid fa-heart'
              : 'fa-regular fa-heart';
          }
          Toast.success(data.message);
        } else {
          Toast.error(data.message || 'Something went wrong');
        }
      } catch (err) {
        Toast.error('Connection error. Please try again.');
      } finally {
        btn.disabled = false;
      }
    });
  });
}

/* ============================================================
   AJAX Notification Mark Read
   ============================================================ */
async function markNotificationRead(notifId, link = '') {
  try {
    await fetch('/CampusCart/api/notification.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: `action=mark_read&id=${notifId}&csrf_token=${getCsrfToken()}`,
    });

    // Update badge count
    const badge = document.getElementById('notif-badge');
    if (badge) {
      const count = parseInt(badge.textContent) - 1;
      if (count <= 0) badge.style.display = 'none';
      else badge.textContent = count;
    }
  } catch (e) {}

  if (link) window.location.href = link;
}

async function markAllNotificationsRead() {
  try {
    await fetch('/CampusCart/api/notification.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: `action=mark_all&csrf_token=${getCsrfToken()}`,
    });

    document.querySelectorAll('.notification-item.unread').forEach(el => {
      el.classList.remove('unread');
    });
    document.querySelectorAll('.unread-dot').forEach(dot => dot.remove());

    const badge = document.getElementById('notif-badge');
    if (badge) badge.style.display = 'none';

    Toast.success('All notifications marked as read');
  } catch (e) {
    Toast.error('Failed to mark notifications');
  }
}

/* ============================================================
   Utility Functions
   ============================================================ */
function escapeHtml(str) {
  const div = document.createElement('div');
  div.textContent = str;
  return div.innerHTML;
}

function getCsrfToken() {
  const el = document.querySelector('[name="csrf_token"]') ||
             document.getElementById('csrf-token-global');
  return el ? el.value : '';
}

function debounce(fn, delay = 300) {
  let timer;
  return (...args) => {
    clearTimeout(timer);
    timer = setTimeout(() => fn(...args), delay);
  };
}

function formatPrice(amount) {
  return '₹' + parseFloat(amount).toLocaleString('en-IN', {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
  });
}

/* ============================================================
   Image Preview (single input)
   ============================================================ */
function previewImage(input, imgEl) {
  const file = input.files[0];
  if (!file) return;
  const reader = new FileReader();
  reader.onload = (e) => {
    imgEl.src = e.target.result;
  };
  reader.readAsDataURL(file);
}

/* ============================================================
   Delete Confirm Helper
   ============================================================ */
function confirmDelete(url, itemName = 'this item') {
  Modal.confirm(
    'Delete Confirmation',
    `Are you sure you want to delete "${itemName}"? This action cannot be undone.`,
    () => {
      Spinner.show('Deleting...');
      window.location.href = url;
    },
    'danger'
  );
}

/* ============================================================
   Active sidebar item detection
   ============================================================ */
function setActiveSidebarItem() {
  const path = window.location.pathname;
  document.querySelectorAll('.sidebar-item').forEach(item => {
    const href = item.getAttribute('href') || '';
    if (href && path.includes(href.split('?')[0])) {
      item.classList.add('active');
    }
  });
}

/* ============================================================
   Countdown timer for rental
   ============================================================ */
function initCountdowns() {
  document.querySelectorAll('[data-countdown]').forEach(el => {
    const endDate = new Date(el.dataset.countdown);

    function update() {
      const diff = endDate - new Date();
      if (diff <= 0) {
        el.textContent = 'Overdue';
        el.style.color = 'var(--color-danger)';
        return;
      }
      const days  = Math.floor(diff / 86400000);
      const hours = Math.floor((diff % 86400000) / 3600000);
      el.textContent = `${days}d ${hours}h remaining`;
    }

    update();
    setInterval(update, 60000);
  });
}

/* ============================================================
   DOM Ready
   ============================================================ */
document.addEventListener('DOMContentLoaded', () => {
  Toast.init();
  Spinner.init();
  Sidebar.init();
  Dropdown.init();
  showFlashMessages();
  initWishlistButtons();
  setActiveSidebarItem();
  initCountdowns();
});

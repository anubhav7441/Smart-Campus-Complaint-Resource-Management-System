/**
 * Smart Campus — Main JavaScript
 * File: /assets/js/main.js
 *
 * Global utilities: toast, sidebar toggle, AJAX helpers, loaders.
 */

'use strict';

/* ── Toast Notifications ──────────────────────────────────────── */

/**
 * Show a Bootstrap toast.
 * @param {string} message
 * @param {string} type  'success' | 'danger' | 'warning' | 'info'
 * @param {number} delay  ms before auto-hide (default 4000)
 */
function showToast(message, type = 'info', delay = 4000) {
  const container = document.getElementById('toastContainer');
  if (!container) return;

  const icons = { success: 'bi-check-circle-fill', danger: 'bi-x-circle-fill',
                  warning: 'bi-exclamation-triangle-fill', info: 'bi-info-circle-fill' };
  const icon = icons[type] || icons.info;

  const id  = 'toast-' + Date.now();
  const html = `
    <div id="${id}" class="toast toast-${type} align-items-center text-bg-white border-0 show"
         role="alert" aria-live="assertive" aria-atomic="true">
      <div class="d-flex align-items-center gap-2 p-3">
        <i class="bi ${icon} text-${type === 'danger' ? 'danger' : type}"></i>
        <div class="me-auto">${message}</div>
        <button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="Close"></button>
      </div>
    </div>`;

  container.insertAdjacentHTML('beforeend', html);
  const el = document.getElementById(id);
  const toast = new bootstrap.Toast(el, { delay });
  toast.show();
  el.addEventListener('hidden.bs.toast', () => el.remove());
}

/* ── Sidebar Toggle (mobile) ──────────────────────────────────── */

const sidebar  = document.querySelector('.sidebar');
const overlay  = document.querySelector('.sidebar-overlay');
const toggleBtn = document.querySelector('.navbar-toggle');

function openSidebar() {
  sidebar?.classList.add('open');
  overlay?.classList.add('open');
  document.body.style.overflow = 'hidden';
}

function closeSidebar() {
  sidebar?.classList.remove('open');
  overlay?.classList.remove('open');
  document.body.style.overflow = '';
}

toggleBtn?.addEventListener('click', openSidebar);
overlay?.addEventListener('click', closeSidebar);

/* ── Page Loader ──────────────────────────────────────────────── */

window.showLoader = function () {
  let el = document.getElementById('pageLoader');
  if (!el) {
    el = document.createElement('div');
    el.id = 'pageLoader';
    el.className = 'page-loader';
    el.innerHTML = '<div class="spinner-ring"></div>';
    document.body.appendChild(el);
  }
  el.style.display = 'flex';
};

window.hideLoader = function () {
  const el = document.getElementById('pageLoader');
  if (el) el.style.display = 'none';
};

/* ── AJAX Helper ──────────────────────────────────────────────── */

/**
 * Simple fetch wrapper for JSON APIs.
 * Automatically includes CSRF token from meta tag.
 *
 * @param {string} url
 * @param {object} options  fetch options (method, body, etc.)
 * @returns {Promise<object>}
 */
async function apiRequest(url, options = {}) {
  const csrfMeta = document.querySelector('meta[name="csrf-token"]');
  const headers  = {
    'Content-Type': 'application/json',
    'X-Requested-With': 'XMLHttpRequest',
    ...(csrfMeta ? { 'X-CSRF-Token': csrfMeta.content } : {}),
    ...(options.headers || {}),
  };

  try {
    showLoader();
    const res  = await fetch(url, { ...options, headers });
    const data = await res.json();
    if (!res.ok) throw new Error(data.message || 'Request failed');
    return data;
  } catch (err) {
    showToast(err.message || 'An error occurred.', 'danger');
    throw err;
  } finally {
    hideLoader();
  }
}

/**
 * POST a FormData object (for file uploads etc.)
 * CSRF token is appended automatically if a meta tag exists.
 */
async function postForm(url, formData) {
  const csrfMeta = document.querySelector('meta[name="csrf-token"]');
  if (csrfMeta) formData.append('csrf_token', csrfMeta.content);

  try {
    showLoader();
    const res  = await fetch(url, {
      method: 'POST',
      headers: { 'X-Requested-With': 'XMLHttpRequest' },
      body: formData,
    });
    const data = await res.json();
    if (!res.ok) throw new Error(data.message || 'Request failed');
    return data;
  } catch (err) {
    showToast(err.message || 'An error occurred.', 'danger');
    throw err;
  } finally {
    hideLoader();
  }
}

/* ── Confirm Dialog ───────────────────────────────────────────── */

/**
 * Replace native confirm() with a Bootstrap modal confirmation.
 * Returns a Promise<boolean>.
 */
function confirmDialog(message = 'Are you sure?', title = 'Confirm') {
  return new Promise(resolve => {
    const id  = 'confirmModal-' + Date.now();
    const html = `
      <div class="modal fade" id="${id}" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered modal-sm">
          <div class="modal-content">
            <div class="modal-header border-0 pb-0">
              <h6 class="modal-title fw-bold">${title}</h6>
              <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body text-muted" style="font-size:.875rem">${message}</div>
            <div class="modal-footer border-0 pt-0">
              <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
              <button type="button" class="btn btn-sm btn-danger" id="${id}-confirm">Confirm</button>
            </div>
          </div>
        </div>
      </div>`;
    document.body.insertAdjacentHTML('beforeend', html);
    const modalEl = document.getElementById(id);
    const modal   = new bootstrap.Modal(modalEl);

    document.getElementById(`${id}-confirm`).addEventListener('click', () => {
      modal.hide(); resolve(true);
    });
    modalEl.addEventListener('hidden.bs.modal', () => {
      modalEl.remove(); resolve(false);
    });
    modal.show();
  });
}

/* ── Notification Polling ─────────────────────────────────────── */

function updateNotifBadge(count) {
  document.querySelectorAll('.notif-count').forEach(el => {
    el.textContent = count > 99 ? '99+' : count;
    el.style.display = count > 0 ? '' : 'none';
  });
  document.querySelectorAll('.notif-dot').forEach(el => {
    el.style.display = count > 0 ? '' : 'none';
  });
}

// Poll every 60 seconds
async function pollNotifications() {
  try {
    const data = await fetch('/smart_campus/api/notifications.php?action=count', {
      headers: { 'X-Requested-With': 'XMLHttpRequest' }
    }).then(r => r.json());
    if (data.count !== undefined) updateNotifBadge(data.count);
  } catch (_) {}
}

if (document.body.dataset.loggedIn === '1') {
  pollNotifications();
  setInterval(pollNotifications, 60000);
}

/* ── Auto-dismiss alerts ──────────────────────────────────────── */
document.querySelectorAll('.alert-auto-dismiss').forEach(el => {
  setTimeout(() => {
    bootstrap.Alert.getOrCreateInstance(el)?.close();
  }, 5000);
});

/* ── Init tooltips ────────────────────────────────────────────── */
document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(el => {
  new bootstrap.Tooltip(el);
});

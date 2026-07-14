/**
 * CampusCart – admin.js
 * Admin panel: Charts (Canvas API), table search, bulk actions
 */

'use strict';

/* ============================================================
   Canvas Charts (no external library)
   ============================================================ */
const Charts = {
  /* Bar Chart */
  drawBar(canvasId, labels, data, options = {}) {
    const canvas = document.getElementById(canvasId);
    if (!canvas) return;
    const ctx = canvas.getContext('2d');

    // Retina support
    const dpr = window.devicePixelRatio || 1;
    const rect = canvas.getBoundingClientRect();
    canvas.width  = rect.width  * dpr;
    canvas.height = rect.height * dpr;
    ctx.scale(dpr, dpr);
    const W = rect.width;
    const H = rect.height;

    // Config
    const pad  = { top: 30, right: 20, bottom: 60, left: 60 };
    const cW   = W - pad.left - pad.right;
    const cH   = H - pad.top  - pad.bottom;
    const max  = Math.max(...data, 1);
    const colors  = options.colors || ['#22C55E', '#15803D', '#166534', '#4ADE80', '#86EFAC'];

    ctx.clearRect(0, 0, W, H);
    ctx.fillStyle = '#F0FDF4';
    ctx.fillRect(0, 0, W, H);

    // Grid lines
    ctx.strokeStyle = '#BBF7D0';
    ctx.lineWidth = 1;
    const steps = 4;
    for (let i = 0; i <= steps; i++) {
      const y = pad.top + cH - (i / steps) * cH;
      ctx.beginPath();
      ctx.moveTo(pad.left, y);
      ctx.lineTo(pad.left + cW, y);
      ctx.stroke();

      // Y labels
      ctx.fillStyle   = '#6B7280';
      ctx.font        = '11px Inter, sans-serif';
      ctx.textAlign   = 'right';
      ctx.fillText(Math.round((i / steps) * max), pad.left - 8, y + 4);
    }

    // Bars
    const barW = cW / (data.length * 1.6);
    const gap  = (cW - barW * data.length) / (data.length + 1);

    data.forEach((val, i) => {
      const x   = pad.left + gap * (i + 1) + barW * i;
      const bH  = val > 0 ? (val / max) * cH : 0;
      const y   = pad.top + cH - bH;
      const color = colors[i % colors.length];

      // Rounded bar
      ctx.fillStyle = color;
      roundRect(ctx, x, y, barW, bH, 4);
      ctx.fill();

      // Value label
      ctx.fillStyle = '#166534';
      ctx.font = 'bold 12px Inter, sans-serif';
      ctx.textAlign = 'center';
      if (val > 0) ctx.fillText(val, x + barW / 2, y - 6);

      // X label
      ctx.fillStyle = '#6B7280';
      ctx.font = '11px Inter, sans-serif';
      ctx.save();
      ctx.translate(x + barW / 2, pad.top + cH + 16);
      ctx.rotate(-0.4);
      ctx.textAlign = 'right';
      ctx.fillText(labels[i] || '', 0, 0);
      ctx.restore();
    });

    // Axis
    ctx.strokeStyle = '#BBF7D0';
    ctx.lineWidth   = 2;
    ctx.beginPath();
    ctx.moveTo(pad.left, pad.top);
    ctx.lineTo(pad.left, pad.top + cH);
    ctx.lineTo(pad.left + cW, pad.top + cH);
    ctx.stroke();
  },

  /* Line Chart */
  drawLine(canvasId, labels, datasets, options = {}) {
    const canvas = document.getElementById(canvasId);
    if (!canvas) return;
    const ctx = canvas.getContext('2d');

    const dpr  = window.devicePixelRatio || 1;
    const rect  = canvas.getBoundingClientRect();
    canvas.width  = rect.width  * dpr;
    canvas.height = rect.height * dpr;
    ctx.scale(dpr, dpr);
    const W = rect.width;
    const H = rect.height;
    const pad = { top: 30, right: 30, bottom: 60, left: 55 };
    const cW  = W - pad.left - pad.right;
    const cH  = H - pad.top  - pad.bottom;

    const allVals = datasets.flatMap(d => d.data);
    const maxVal  = Math.max(...allVals, 1);

    ctx.clearRect(0, 0, W, H);
    ctx.fillStyle = '#F0FDF4';
    ctx.fillRect(0, 0, W, H);

    // Grid
    const steps = 4;
    for (let i = 0; i <= steps; i++) {
      const y = pad.top + cH - (i / steps) * cH;
      ctx.strokeStyle = '#BBF7D0';
      ctx.lineWidth   = 1;
      ctx.beginPath();
      ctx.moveTo(pad.left, y);
      ctx.lineTo(pad.left + cW, y);
      ctx.stroke();
      ctx.fillStyle = '#6B7280';
      ctx.font = '11px Inter, sans-serif';
      ctx.textAlign = 'right';
      ctx.fillText(Math.round((i / steps) * maxVal), pad.left - 8, y + 4);
    }

    // X labels
    const xStep = cW / (labels.length - 1 || 1);
    labels.forEach((label, i) => {
      const x = pad.left + i * xStep;
      ctx.fillStyle = '#6B7280';
      ctx.font = '11px Inter, sans-serif';
      ctx.textAlign = 'center';
      ctx.fillText(label, x, pad.top + cH + 20);
    });

    // Datasets
    datasets.forEach(ds => {
      const pts = ds.data.map((val, i) => ({
        x: pad.left + i * xStep,
        y: pad.top + cH - (val / maxVal) * cH,
      }));

      // Line
      ctx.strokeStyle = ds.color || '#22C55E';
      ctx.lineWidth   = 2.5;
      ctx.lineJoin    = 'round';
      ctx.beginPath();
      pts.forEach((pt, i) => i === 0 ? ctx.moveTo(pt.x, pt.y) : ctx.lineTo(pt.x, pt.y));
      ctx.stroke();

      // Area fill
      ctx.fillStyle = ds.fillColor || 'rgba(34,197,94,0.08)';
      ctx.beginPath();
      ctx.moveTo(pts[0].x, pad.top + cH);
      pts.forEach(pt => ctx.lineTo(pt.x, pt.y));
      ctx.lineTo(pts[pts.length - 1].x, pad.top + cH);
      ctx.closePath();
      ctx.fill();

      // Points
      pts.forEach(pt => {
        ctx.fillStyle = ds.color || '#22C55E';
        ctx.beginPath();
        ctx.arc(pt.x, pt.y, 4, 0, Math.PI * 2);
        ctx.fill();
        ctx.fillStyle = '#fff';
        ctx.beginPath();
        ctx.arc(pt.x, pt.y, 2, 0, Math.PI * 2);
        ctx.fill();
      });
    });

    // Axis
    ctx.strokeStyle = '#BBF7D0';
    ctx.lineWidth = 2;
    ctx.beginPath();
    ctx.moveTo(pad.left, pad.top);
    ctx.lineTo(pad.left, pad.top + cH);
    ctx.lineTo(pad.left + cW, pad.top + cH);
    ctx.stroke();

    // Legend
    let lx = pad.left;
    datasets.forEach(ds => {
      ctx.fillStyle   = ds.color;
      ctx.fillRect(lx, H - 16, 14, 4);
      ctx.fillStyle   = '#374151';
      ctx.font        = '11px Inter, sans-serif';
      ctx.textAlign   = 'left';
      ctx.fillText(ds.label, lx + 18, H - 10);
      lx += ctx.measureText(ds.label).width + 40;
    });
  },

  /* Donut Chart */
  drawDonut(canvasId, labels, data, colors) {
    const canvas = document.getElementById(canvasId);
    if (!canvas) return;
    const ctx = canvas.getContext('2d');

    const dpr  = window.devicePixelRatio || 1;
    const rect  = canvas.getBoundingClientRect();
    canvas.width  = rect.width  * dpr;
    canvas.height = rect.height * dpr;
    ctx.scale(dpr, dpr);
    const W = rect.width;
    const H = rect.height;

    const cx = W / 2;
    const cy = H / 2;
    const r  = Math.min(cx, cy) - 40;
    const inner = r * 0.55;
    const total = data.reduce((a, b) => a + b, 0) || 1;

    ctx.clearRect(0, 0, W, H);

    let startAngle = -Math.PI / 2;
    data.forEach((val, i) => {
      const slice = (val / total) * 2 * Math.PI;
      ctx.beginPath();
      ctx.moveTo(cx, cy);
      ctx.arc(cx, cy, r, startAngle, startAngle + slice);
      ctx.closePath();
      ctx.fillStyle = colors[i % colors.length];
      ctx.fill();
      ctx.strokeStyle = '#fff';
      ctx.lineWidth = 2;
      ctx.stroke();
      startAngle += slice;
    });

    // Inner circle (donut hole)
    ctx.beginPath();
    ctx.arc(cx, cy, inner, 0, Math.PI * 2);
    ctx.fillStyle = '#F0FDF4';
    ctx.fill();

    // Center text
    ctx.fillStyle = '#166534';
    ctx.font = 'bold 20px Inter, sans-serif';
    ctx.textAlign = 'center';
    ctx.textBaseline = 'middle';
    ctx.fillText(total, cx, cy - 8);
    ctx.fillStyle = '#6B7280';
    ctx.font = '11px Inter, sans-serif';
    ctx.fillText('Total', cx, cy + 12);

    // Legend
    let ly = H - (labels.length * 20) - 10;
    labels.forEach((label, i) => {
      ctx.fillStyle = colors[i % colors.length];
      ctx.fillRect(10, ly, 12, 12);
      ctx.fillStyle = '#374151';
      ctx.font = '11px Inter, sans-serif';
      ctx.textAlign = 'left';
      ctx.textBaseline = 'top';
      ctx.fillText(`${label}: ${data[i]}`, 28, ly + 1);
      ly += 20;
    });
  },
};

function roundRect(ctx, x, y, width, height, radius) {
  if (height < 0) return;
  ctx.beginPath();
  ctx.moveTo(x + radius, y);
  ctx.lineTo(x + width - radius, y);
  ctx.quadraticCurveTo(x + width, y, x + width, y + radius);
  ctx.lineTo(x + width, y + height);
  ctx.lineTo(x, y + height);
  ctx.lineTo(x, y + radius);
  ctx.quadraticCurveTo(x, y, x + radius, y);
  ctx.closePath();
}

/* ============================================================
   Admin Table Live Search
   ============================================================ */
function initAdminTableSearch() {
  const searchInput = document.getElementById('admin-table-search');
  const tableRows   = document.querySelectorAll('tbody tr[data-searchable]');
  if (!searchInput || !tableRows.length) return;

  searchInput.addEventListener('input', debounce(() => {
    const q = searchInput.value.toLowerCase().trim();
    tableRows.forEach(row => {
      const text = row.textContent.toLowerCase();
      row.style.display = !q || text.includes(q) ? '' : 'none';
    });
  }, 200));
}

/* ============================================================
   Bulk Action Handler
   ============================================================ */
function initBulkActions() {
  const selectAll = document.getElementById('select-all');
  const checkboxes = document.querySelectorAll('tbody .row-checkbox');
  const bulkBar    = document.getElementById('bulk-action-bar');

  if (!selectAll) return;

  selectAll.addEventListener('change', () => {
    checkboxes.forEach(cb => cb.checked = selectAll.checked);
    updateBulkBar();
  });

  checkboxes.forEach(cb => {
    cb.addEventListener('change', () => {
      selectAll.checked = Array.from(checkboxes).every(c => c.checked);
      selectAll.indeterminate = !selectAll.checked &&
                                 Array.from(checkboxes).some(c => c.checked);
      updateBulkBar();
    });
  });

  function updateBulkBar() {
    const count = Array.from(checkboxes).filter(c => c.checked).length;
    if (bulkBar) {
      bulkBar.style.display = count > 0 ? 'flex' : 'none';
      const countEl = bulkBar.querySelector('.bulk-count');
      if (countEl) countEl.textContent = `${count} selected`;
    }
  }
}

/* ============================================================
   DOM Ready
   ============================================================ */
document.addEventListener('DOMContentLoaded', () => {
  initAdminTableSearch();
  initBulkActions();

  // Charts are initialized inline in each admin page using Charts.drawBar/drawLine/drawDonut
});

/* =====================================================================
 * SHADIX ESPORTS — Vanilla JavaScript Helpers (Zero React / Zero Build)
 * ===================================================================== */
(function () {
  'use strict';

  // Toast helper
  let toastTimer = null;
  window.showToast = function (msg) {
    let el = document.getElementById('sdx-toast');
    if (!el) {
      el = document.createElement('div');
      el.id = 'sdx-toast';
      el.className = 'toast';
      document.body.appendChild(el);
    }
    el.textContent = msg;
    el.classList.add('show');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => el.classList.remove('show'), 2400);
  };

  // Copy to clipboard
  document.addEventListener('click', async function (e) {
    const btn = e.target.closest('[data-copy]');
    if (!btn) return;
    const text = btn.getAttribute('data-copy') || '';
    try {
      await navigator.clipboard.writeText(text);
      showToast('Copied: ' + text);
    } catch (_) {
      const ta = document.createElement('textarea');
      ta.value = text;
      document.body.appendChild(ta);
      ta.select();
      document.execCommand('copy');
      ta.remove();
      showToast('Copied: ' + text);
    }
  });

  // Mobile drawer toggle
  const mobileBtn = document.getElementById('mobile-menu-btn');
  const mobileDrawer = document.getElementById('mobile-drawer');
  if (mobileBtn && mobileDrawer) {
    mobileBtn.addEventListener('click', () => {
      mobileDrawer.classList.toggle('open');
    });
  }

  // Account dropdown toggle
  const accBtn = document.getElementById('account-menu-btn');
  const accDrop = document.getElementById('account-dropdown');
  if (accBtn && accDrop) {
    accBtn.addEventListener('click', (e) => {
      e.stopPropagation();
      accDrop.classList.toggle('open');
    });
    document.addEventListener('click', (e) => {
      if (!accDrop.contains(e.target) && !accBtn.contains(e.target)) {
        accDrop.classList.remove('open');
      }
    });
  }

  // Tournament filter tabs on index.php
  const filterTabs = document.querySelectorAll('[data-filter-status]');
  const tourneyCards = document.querySelectorAll('[data-tourney-status]');
  if (filterTabs.length && tourneyCards.length) {
    filterTabs.forEach((tab) => {
      tab.addEventListener('click', () => {
        const wanted = tab.getAttribute('data-filter-status');
        filterTabs.forEach((t) => t.classList.toggle('active', t === tab));
        let shown = 0;
        tourneyCards.forEach((card) => {
          const st = card.getAttribute('data-tourney-status');
          const match = wanted === 'all' || st === wanted;
          card.classList.toggle('hidden', !match);
          if (match) shown++;
        });
        const empty = document.getElementById('tourney-filter-empty');
        if (empty) empty.classList.toggle('hidden', shown > 0);
      });
    });
  }

  // Modal helpers
  window.openModal = function (id) {
    const el = document.getElementById(id);
    if (el) {
      el.classList.add('open');
      document.body.style.overflow = 'hidden';
    }
  };
  window.closeModal = function (id) {
    const el = document.getElementById(id);
    if (el) {
      el.classList.remove('open');
      document.body.style.overflow = '';
    }
  };

  document.addEventListener('click', (e) => {
    const opener = e.target.closest('[data-modal-open]');
    if (opener) {
      openModal(opener.getAttribute('data-modal-open'));
      return;
    }
    const closer = e.target.closest('[data-modal-close]');
    if (closer) {
      const m = closer.closest('.modal-backdrop');
      if (m) closeModal(m.id);
      return;
    }
    if (e.target.classList && e.target.classList.contains('modal-backdrop')) {
      closeModal(e.target.id);
    }
  });

  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
      document.querySelectorAll('.modal-backdrop.open').forEach((m) => closeModal(m.id));
    }
  });

  // Join Tournament modal population
  document.addEventListener('click', (e) => {
    const btn = e.target.closest('[data-join-tournament]');
    if (!btn) return;
    let payload = {};
    try { payload = JSON.parse(btn.getAttribute('data-join-tournament') || '{}'); } catch (_) {}
    const idEl = document.getElementById('join-tournament-id');
    const titleEl = document.getElementById('join-modal-title');
    const feeEl = document.getElementById('join-fee-label');
    const upiEl = document.getElementById('join-upi-id');
    const copyBtn = document.getElementById('join-upi-copy');
    const paidBlock = document.getElementById('join-paid-block');
    const freeNote = document.getElementById('join-free-note');
    const methodInput = document.getElementById('join-payment-method');
    const utrInput = document.getElementById('join-utr-input');
    const walletLabel = document.getElementById('join-wallet-btn');

    if (idEl) idEl.value = payload.id || '';
    if (titleEl) titleEl.textContent = 'Join: ' + (payload.title || 'Tournament');
    const fee = Number(payload.entry_fee || 0);
    if (feeEl) feeEl.textContent = fee <= 0 ? 'FREE ENTRY' : '₹' + fee.toLocaleString('en-IN');
    if (upiEl) upiEl.textContent = payload.upi_id || 'shadixesports@upi';
    if (copyBtn) copyBtn.setAttribute('data-copy', payload.upi_id || 'shadixesports@upi');
    if (walletLabel) walletLabel.textContent = 'Pay via Wallet (₹' + fee.toLocaleString('en-IN') + ')';

    if (fee <= 0) {
      if (paidBlock) paidBlock.classList.add('hidden');
      if (freeNote) freeNote.classList.remove('hidden');
      if (methodInput) methodInput.value = 'FREE';
      if (utrInput) utrInput.required = false;
    } else {
      if (paidBlock) paidBlock.classList.remove('hidden');
      if (freeNote) freeNote.classList.add('hidden');
      window.setJoinPaymentMethod('UPI');
    }
    openModal('join-modal');
  });

  // Payment method toggle inside Join Modal
  window.setJoinPaymentMethod = function (method) {
    const methodInput = document.getElementById('join-payment-method');
    const upiFields = document.getElementById('join-upi-fields');
    const walletNote = document.getElementById('join-wallet-note');
    const utrInput = document.getElementById('join-utr-input');
    const btnUpi = document.getElementById('join-upi-btn');
    const btnWallet = document.getElementById('join-wallet-btn');
    if (methodInput) methodInput.value = method;
    if (upiFields) upiFields.classList.toggle('hidden', method !== 'UPI');
    if (walletNote) walletNote.classList.toggle('hidden', method !== 'WALLET');
    if (utrInput) utrInput.required = method === 'UPI';
    if (btnUpi) btnUpi.classList.toggle('active', method === 'UPI');
    if (btnWallet) btnWallet.classList.toggle('active', method === 'WALLET');
  };

  // Tournament Details modal population
  document.addEventListener('click', (e) => {
    const btn = e.target.closest('[data-detail-tournament]');
    if (!btn) return;
    let t = {};
    try { t = JSON.parse(btn.getAttribute('data-detail-tournament') || '{}'); } catch (_) {}
    const set = (id, val) => { const el = document.getElementById(id); if (el) el.textContent = val; };
    set('det-title', t.title || '');
    set('det-mode', (t.mode || '') + ' • ' + (t.map_name || ''));
    set('det-fee', Number(t.entry_fee || 0) <= 0 ? 'Free' : '₹' + Number(t.entry_fee).toLocaleString('en-IN'));
    set('det-prize', '₹' + Number(t.prize_pool || 0).toLocaleString('en-IN'));
    set('det-slots', (t.registered_count || 0) + ' / ' + (t.max_slots || 0));
    set('det-start', t.starts_label || '');
    set('det-rules', t.rules || 'Official Free Fire India mobile-only fair play rules apply.');
    const img = document.getElementById('det-img');
    if (img && t.image_url) img.src = t.image_url;
    openModal('detail-modal');
  });

  // Live 1-second countdown timers for 15-minute Room ID unlock gate
  const countdowns = document.querySelectorAll('[data-unlock-at]');
  if (countdowns.length) {
    const tick = () => {
      const now = Date.now();
      countdowns.forEach((el) => {
        const target = Date.parse(el.getAttribute('data-unlock-at') || '');
        if (!target || isNaN(target)) return;
        const diff = target - now;
        if (diff <= 0) {
          el.textContent = '00:00 — Unlocking!';
          if (!el.dataset.reloaded) {
            el.dataset.reloaded = '1';
            const btn = el.closest('.room-locked')?.querySelector('.refresh-room-btn');
            if (btn) btn.classList.remove('hidden');
          }
          return;
        }
        const totalSec = Math.floor(diff / 1000);
        const h = Math.floor(totalSec / 3600);
        const m = Math.floor((totalSec % 3600) / 60);
        const s = totalSec % 60;
        const pad = (n) => String(n).padStart(2, '0');
        el.textContent = (h > 0 ? pad(h) + ':' : '') + pad(m) + ':' + pad(s);
      });
    };
    tick();
    setInterval(tick, 1000);
  }

  // Admin Live Free Fire India score preview
  const placeInput = document.getElementById('score-placement');
  const killsInput = document.getElementById('score-kills');
  const previewEl = document.getElementById('score-preview');
  const placementTable = { 1: 12, 2: 9, 3: 8, 4: 7, 5: 6, 6: 5, 7: 4, 8: 3, 9: 2, 10: 1 };
  function updateScorePreview() {
    if (!placeInput || !killsInput || !previewEl) return;
    const p = Math.max(1, parseInt(placeInput.value || '1', 10));
    const k = Math.max(0, parseInt(killsInput.value || '0', 10));
    const pp = placementTable[p] || 0;
    previewEl.textContent = 'Preview: ' + pp + ' placement + ' + k + ' kill = ' + (pp + k) + ' pts' + (p === 1 ? ' (BOOYAH!)' : '');
  }
  if (placeInput && killsInput) {
    placeInput.addEventListener('input', updateScorePreview);
    killsInput.addEventListener('input', updateScorePreview);
    updateScorePreview();
  }

  // Pure HTML5 Canvas Area/Line Chart for Admin Platform Overview
  const chartCanvas = document.getElementById('admin-overview-chart');
  if (chartCanvas && chartCanvas.getContext) {
    let chartData = { labels: [], users: [], tournaments: [], matches: [] };
    try { chartData = JSON.parse(chartCanvas.getAttribute('data-chart') || '{}'); } catch (_) {}
    const renderChart = () => {
      const rect = chartCanvas.parentElement.getBoundingClientRect();
      const dpr = window.devicePixelRatio || 1;
      const w = Math.max(300, Math.floor(rect.width));
      const h = 230;
      chartCanvas.width = w * dpr;
      chartCanvas.height = h * dpr;
      chartCanvas.style.width = w + 'px';
      chartCanvas.style.height = h + 'px';
      const ctx = chartCanvas.getContext('2d');
      ctx.scale(dpr, dpr);
      ctx.clearRect(0, 0, w, h);

      const pad = { top: 24, right: 18, bottom: 32, left: 36 };
      const plotW = w - pad.left - pad.right;
      const plotH = h - pad.top - pad.bottom;

      const allVals = [...(chartData.users || []), ...(chartData.tournaments || []), ...(chartData.matches || []), 1];
      const maxV = Math.max(...allVals);
      const labels = chartData.labels || ['Now'];
      const n = Math.max(labels.length, 1);

      // Grid lines
      ctx.strokeStyle = 'rgba(46, 27, 84, 0.7)';
      ctx.lineWidth = 1;
      ctx.font = '11px JetBrains Mono, monospace';
      ctx.fillStyle = '#7C6F9F';
      for (let i = 0; i <= 4; i++) {
        const y = pad.top + (plotH * i) / 4;
        ctx.beginPath();
        ctx.moveTo(pad.left, y);
        ctx.lineTo(w - pad.right, y);
        ctx.stroke();
        const labelVal = Math.round(maxV * (1 - i / 4));
        ctx.fillText(String(labelVal), 4, y + 4);
      }

      // X labels
      ctx.textAlign = 'center';
      labels.forEach((lbl, idx) => {
        const x = n === 1 ? pad.left + plotW / 2 : pad.left + (plotW * idx) / (n - 1);
        ctx.fillText(lbl, x, h - 10);
      });
      ctx.textAlign = 'left';

      const drawSeries = (vals, stroke, fill) => {
        if (!vals || !vals.length) return;
        const pts = vals.map((v, idx) => ({
          x: vals.length === 1 ? pad.left + plotW / 2 : pad.left + (plotW * idx) / (vals.length - 1),
          y: pad.top + plotH - (v / maxV) * plotH,
        }));
        ctx.beginPath();
        pts.forEach((p, i) => (i === 0 ? ctx.moveTo(p.x, p.y) : ctx.lineTo(p.x, p.y)));
        ctx.strokeStyle = stroke;
        ctx.lineWidth = 2.5;
        ctx.stroke();

        // Fill gradient
        ctx.lineTo(pts[pts.length - 1].x, pad.top + plotH);
        ctx.lineTo(pts[0].x, pad.top + plotH);
        ctx.closePath();
        const g = ctx.createLinearGradient(0, pad.top, 0, pad.top + plotH);
        g.addColorStop(0, fill);
        g.addColorStop(1, 'rgba(0,0,0,0)');
        ctx.fillStyle = g;
        ctx.fill();

        pts.forEach((p) => {
          ctx.beginPath();
          ctx.arc(p.x, p.y, 3.5, 0, Math.PI * 2);
          ctx.fillStyle = stroke;
          ctx.fill();
        });
      };

      drawSeries(chartData.users, '#3B82F6', 'rgba(59, 130, 246, 0.22)');
      drawSeries(chartData.tournaments, '#A855F7', 'rgba(168, 85, 247, 0.22)');
      drawSeries(chartData.matches, '#10B981', 'rgba(16, 185, 129, 0.20)');
    };
    renderChart();
    window.addEventListener('resize', renderChart);
  }
})();

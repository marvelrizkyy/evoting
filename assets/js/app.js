/* ============================================================================
   E-VOTING SEKOLAH — GLOBAL INTERACTION SCRIPT
   ============================================================================ */

document.addEventListener('DOMContentLoaded', () => {
  initToasts();
  initDialogHelpers();
  initPasswordToggles();
  initSubmitLocks();
  initPublicNav();
  initAdminSidebar();
  initPhotoPreview();
  initTokenGenerator();
  initVoterTabsAndRfidLogin();
  initAdminRfidRegister();
  initCharts();
  initElectionCountdown();
});

/* ----------------------------------------------------------------------------
   Countdown informasi jadwal pemilihan (validasi hak suara tetap di server)
   ---------------------------------------------------------------------------- */
function initElectionCountdown() {
  const banner = document.querySelector('[data-countdown]');
  if (!banner) return;

  const timer = banner.querySelector('[data-countdown-timer]');
  const label = banner.querySelector('[data-countdown-label]');
  const phase = banner.getAttribute('data-phase') || '';
  const startsAt = banner.getAttribute('data-starts-iso');
  const endsAt = banner.getAttribute('data-ends-iso');
  const serverNow = banner.getAttribute('data-server-now-iso');

  if (!timer) return;
  const initialServerTime = serverNow ? Date.parse(serverNow) : Date.now();
  const offset = initialServerTime - Date.now();

  const formatDuration = (milliseconds) => {
    const totalSeconds = Math.max(0, Math.floor(milliseconds / 1000));
    const days = Math.floor(totalSeconds / 86400);
    const hours = Math.floor((totalSeconds % 86400) / 3600);
    const minutes = Math.floor((totalSeconds % 3600) / 60);
    const seconds = totalSeconds % 60;
    if (days > 0) return `${days}h : ${String(hours).padStart(2, '0')}j : ${String(minutes).padStart(2, '0')}m`;
    return `${String(hours).padStart(2, '0')}j : ${String(minutes).padStart(2, '0')}m : ${String(seconds).padStart(2, '0')}d`;
  };

  const tick = () => {
    const now = Date.now() + offset;
    let target = null;

    if (phase === 'not_started' && startsAt) {
      target = Date.parse(startsAt);
      if (label) label.textContent = 'Pemilihan belum dimulai';
    } else if (phase === 'active' && endsAt) {
      target = Date.parse(endsAt);
      if (label) label.textContent = 'Sisa waktu pemungutan suara';
    } else {
      timer.textContent = '00j : 00m : 00d';
      return;
    }

    if (Number.isFinite(target)) timer.textContent = formatDuration(target - now);
  };

  tick();
  window.setInterval(tick, 1000);
}

/* ----------------------------------------------------------------------------
   1. Toast Notifications (Auto-dismiss & close button)
   ---------------------------------------------------------------------------- */
function initToasts() {
  const region = document.getElementById('toast-region');
  if (!region) return;

  region.querySelectorAll('.toast').forEach((toast) => {
    const closeBtn = toast.querySelector('[data-toast-close]');
    if (closeBtn) {
      closeBtn.addEventListener('click', () => toast.remove());
    }

    const duration = Number(toast.getAttribute('data-auto-dismiss') || 0);
    if (duration > 0) {
      let timer = setTimeout(() => toast.remove(), duration);
      toast.addEventListener('mouseenter', () => clearTimeout(timer));
      toast.addEventListener('focusin', () => clearTimeout(timer));
      toast.addEventListener('mouseleave', () => {
        timer = setTimeout(() => toast.remove(), 2500);
      });
    }
  });
}

/* ----------------------------------------------------------------------------
   2. Native <dialog> Modal Controls & Light-Dismiss Fallback
   ---------------------------------------------------------------------------- */
function initDialogHelpers() {
  document.querySelectorAll('[data-open-dialog]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const targetId = btn.getAttribute('data-open-dialog');
      const dialog = targetId ? document.getElementById(targetId) : null;
      if (dialog && typeof dialog.showModal === 'function') {
        dialog.showModal();
      }
    });
  });

  document.querySelectorAll('[data-confirm-delete]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const dialogId = btn.getAttribute('data-dialog-id');
      const dialog = dialogId ? document.getElementById(dialogId) : null;
      if (!dialog) return;

      const idField = dialog.querySelector('[data-confirm-id]');
      const nameTarget = dialog.querySelector('[data-confirm-name]');
      if (idField) idField.value = btn.getAttribute('data-item-id') || '';
      if (nameTarget) nameTarget.textContent = btn.getAttribute('data-item-name') || '';

      dialog.showModal();
    });
  });

  document.querySelectorAll('[data-dialog-close]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const dialog = btn.closest('dialog');
      if (dialog) dialog.close('cancel');
    });
  });

  if (!('closedBy' in HTMLDialogElement.prototype)) {
    const isOutside = (e, dialog) => {
      const r = dialog.getBoundingClientRect();
      return e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom;
    };
    document.querySelectorAll('dialog[closedby="any"]').forEach((dialog) => {
      let pressedOutside = false;
      dialog.addEventListener('pointerdown', (e) => {
        pressedOutside = isOutside(e, dialog);
      });
      dialog.addEventListener('pointerup', (e) => {
        if (pressedOutside && isOutside(e, dialog)) {
          dialog.close('');
        }
      });
    });
  }
}

/* ----------------------------------------------------------------------------
   3. Password Visibility Toggle
   ---------------------------------------------------------------------------- */
function initPasswordToggles() {
  document.querySelectorAll('[data-password-toggle]').forEach((btn) => {
    const targetSel = btn.getAttribute('data-password-toggle');
    const input = targetSel ? document.querySelector(targetSel) : null;
    if (!input) return;

    const eyeShow = btn.querySelector('[data-eye-show]');
    const eyeHide = btn.querySelector('[data-eye-hide]');

    btn.addEventListener('click', () => {
      const showing = input.type === 'text';
      input.type = showing ? 'password' : 'text';
      btn.setAttribute('aria-pressed', showing ? 'false' : 'true');
      btn.setAttribute('aria-label', showing ? 'Tampilkan password' : 'Sembunyikan password');
      if (eyeShow && eyeHide) {
        eyeShow.hidden = !showing;
        eyeHide.hidden = showing;
      }
    });
  });
}

/* ----------------------------------------------------------------------------
   4. Prevent Double-Submit with Loading State
   ---------------------------------------------------------------------------- */
function initSubmitLocks() {
  document.querySelectorAll('form[data-submit-lock]').forEach((form) => {
    form.addEventListener('submit', (e) => {
      if (typeof form.checkValidity === 'function' && !form.checkValidity()) {
        form.reportValidity();
        e.preventDefault();
        return;
      }

      const submitBtn = form.querySelector('button[type="submit"]');
      if (submitBtn) {
        submitBtn.classList.add('is-loading');
        submitBtn.disabled = true;
      }
    });
  });
}

/* Public mobile navigation */
function initPublicNav() {
  const toggleBtn = document.querySelector('[data-nav-toggle]');
  const menu = document.getElementById('site-menu');
  if (!toggleBtn || !menu) return;

  const setOpen = (open) => {
    menu.classList.toggle('is-open', open);
    toggleBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
  };

  toggleBtn.addEventListener('click', () => {
    setOpen(!menu.classList.contains('is-open'));
  });

  menu.querySelectorAll('a').forEach((link) => {
    link.addEventListener('click', () => setOpen(false));
  });

  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && menu.classList.contains('is-open')) {
      setOpen(false);
      toggleBtn.focus();
    }
  });
}

/* ----------------------------------------------------------------------------
   6. Admin Mobile Sidebar Drawer
   ---------------------------------------------------------------------------- */
function initAdminSidebar() {
  const sidebar = document.getElementById('admin-sidebar');
  const shell = document.querySelector('.admin-shell');
  const openBtn = document.getElementById('sidebar-open-btn');
  const closeBtn = document.getElementById('sidebar-close-btn');
  const backdrop = document.getElementById('sidebar-backdrop');
  if (!sidebar || !openBtn || !shell) return;

  const setSidebarOpen = (open) => {
    sidebar.classList.toggle('is-open', open);
    openBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
    if (backdrop) backdrop.hidden = !open;
  };

  openBtn.addEventListener('click', () => {
    if (window.matchMedia('(max-width: 960px)').matches) {
      setSidebarOpen(!sidebar.classList.contains('is-open'));
      return;
    }

    const collapsed = shell.classList.toggle('is-collapsed');
    openBtn.setAttribute('aria-expanded', collapsed ? 'true' : 'false');
  });
  if (closeBtn) closeBtn.addEventListener('click', () => setSidebarOpen(false));
  if (backdrop) backdrop.addEventListener('click', () => setSidebarOpen(false));

  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && sidebar.classList.contains('is-open')) {
      setSidebarOpen(false);
      openBtn.focus();
    }
  });
}

/* ----------------------------------------------------------------------------
   7. Live Photo Preview on Candidate Form
   ---------------------------------------------------------------------------- */
function initPhotoPreview() {
  document.querySelectorAll('[data-photo-input]').forEach((input) => {
    const previewSel = input.getAttribute('data-photo-input');
    const previewImg = previewSel ? document.querySelector(previewSel) : null;
    if (!previewImg) return;

    input.addEventListener('change', () => {
      const file = input.files && input.files[0];
      if (!file) return;
      const reader = new FileReader();
      reader.onload = (ev) => {
        if (ev.target && typeof ev.target.result === 'string') {
          previewImg.src = ev.target.result;
        }
      };
      reader.readAsDataURL(file);
    });
  });
}

/* ----------------------------------------------------------------------------
   8. AJAX Token Generator on Add/Edit Voter Form
   ---------------------------------------------------------------------------- */
function initTokenGenerator() {
  document.querySelectorAll('[data-generate-token]').forEach((btn) => {
    btn.addEventListener('click', async () => {
      const targetSel = btn.getAttribute('data-generate-token');
      const endpoint = btn.getAttribute('data-endpoint');
      const input = targetSel ? document.querySelector(targetSel) : null;
      if (!input || !endpoint) return;

      btn.disabled = true;
      try {
        const res = await fetch(endpoint, { headers: { Accept: 'application/json' } });
        const data = await res.json();
        if (data && data.token) {
          input.value = data.token;
          input.focus();
        }
      } catch {
        // Fallback token lokal jika request gagal
        const chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        let code = 'EV';
        for (let i = 0; i < 4; i++) {
          code += chars[Math.floor(Math.random() * chars.length)];
        }
        input.value = code;
      } finally {
        btn.disabled = false;
      }
    });
  });
}

/* ----------------------------------------------------------------------------
   9. Segmented Tabs & RFID Wedge Login on login_pemilih.php
   ---------------------------------------------------------------------------- */
function initVoterTabsAndRfidLogin() {
  const tabButtons = Array.from(document.querySelectorAll('[role="tab"][data-tab-target]'));
  if (!tabButtons.length) return;

  const activateTab = (targetBtn) => {
    tabButtons.forEach((btn) => {
      const isSelected = btn === targetBtn;
      btn.setAttribute('aria-selected', isSelected ? 'true' : 'false');
      const panelId = btn.getAttribute('data-tab-target');
      const panel = panelId ? document.getElementById(panelId) : null;
      if (panel) {
        panel.hidden = !isSelected;
      }
    });

    const activePanelId = targetBtn.getAttribute('data-tab-target');
    if (activePanelId === 'panel-token') {
      document.getElementById('voter-token')?.focus();
    } else if (activePanelId === 'panel-rfid') {
      document.getElementById('rfid-uid')?.focus();
    }
  };

  tabButtons.forEach((btn, idx) => {
    btn.addEventListener('click', () => activateTab(btn));
    btn.addEventListener('keydown', (e) => {
      if (e.key === 'ArrowRight' || e.key === 'ArrowLeft') {
        e.preventDefault();
        const nextIdx = e.key === 'ArrowRight'
          ? (idx + 1) % tabButtons.length
          : (idx - 1 + tabButtons.length) % tabButtons.length;
        tabButtons[nextIdx].focus();
        activateTab(tabButtons[nextIdx]);
      }
    });
  });

  const rfidInput = document.getElementById('rfid-uid');
  const rfidStatusBox = document.getElementById('rfid-scan-box');
  const rfidTitle = document.getElementById('rfid-status-title');
  const rfidDesc = document.getElementById('rfid-status-desc');
  const focusBtn = document.getElementById('btn-focus-rfid');

  if (focusBtn && rfidInput) {
    focusBtn.addEventListener('click', () => {
      rfidInput.value = '';
      rfidInput.focus();
      if (rfidStatusBox) rfidStatusBox.setAttribute('data-rfid-status', 'ready');
      if (rfidTitle) rfidTitle.textContent = 'Siap Memindai Kartu RFID';
      if (rfidDesc) rfidDesc.textContent = 'Tempelkan kartu pada RFID reader sekarang...';
    });
  }

  if (rfidInput) {
    rfidInput.addEventListener('input', () => {
      const val = rfidInput.value.trim();
      if (val.length > 0 && rfidStatusBox) {
        rfidStatusBox.setAttribute('data-rfid-status', 'captured');
        if (rfidTitle) rfidTitle.textContent = 'UID Kartu Terdeteksi';
        if (rfidDesc) rfidDesc.textContent = `UID terbaca: ${val.toUpperCase()} — siap diverifikasi.`;
      } else if (rfidStatusBox) {
        rfidStatusBox.setAttribute('data-rfid-status', 'ready');
        if (rfidTitle) rfidTitle.textContent = 'Siap Memindai Kartu RFID';
      }
    });
  }
}

/* ----------------------------------------------------------------------------
   10. Admin RFID Registration Page (USB Keyboard Wedge & Simulation)
   ---------------------------------------------------------------------------- */
function initAdminRfidRegister() {
  const uidInput = document.getElementById('rfid_uid_register');
  const voterSelect = document.getElementById('voter_id');
  const readBtn = document.getElementById('btn-read-rfid');
  const simBtn = document.getElementById('btn-simulate-uid');
  const banner = document.getElementById('admin-rfid-banner');
  const statusTitle = document.getElementById('admin-rfid-status-title');
  const statusDesc = document.getElementById('admin-rfid-status-desc');
  const feedback = document.getElementById('rfid-live-feedback');

  if (!uidInput) return;

  const checkUidAvailability = async (rawUid) => {
    const uid = rawUid.trim().toUpperCase();
    if (!uid) {
      if (feedback) feedback.textContent = '';
      return;
    }

    const endpoint = uidInput.getAttribute('data-check-endpoint');
    const excludeId = voterSelect ? voterSelect.value : '0';
    if (!endpoint) return;

    try {
      const url = `${endpoint}?check_uid=${encodeURIComponent(uid)}&exclude_id=${encodeURIComponent(excludeId || '0')}`;
      const res = await fetch(url, { headers: { Accept: 'application/json' } });
      const data = await res.json();
      if (!feedback) return;
      if (data.used) {
        feedback.textContent = `Peringatan: UID ini sudah digunakan oleh ${data.owner}.`;
        feedback.className = 'rfid-live-feedback text-danger';
      } else {
        feedback.textContent = `UID ${uid} tersedia dan siap disimpan.`;
        feedback.className = 'rfid-live-feedback text-success';
      }
    } catch {
      // Abaikan jika offline error sementara
    }
  };

  if (readBtn) {
    readBtn.addEventListener('click', () => {
      uidInput.value = '';
      uidInput.focus();
      if (banner) banner.setAttribute('data-state', 'listening');
      if (statusTitle) statusTitle.textContent = 'Menunggu Tempelan Kartu RFID...';
      if (statusDesc) statusDesc.textContent = 'Tempelkan kartu RFID pada reader USB sekarang. UID akan masuk otomatis ke kolom input.';
      if (feedback) feedback.textContent = '';
    });
  }

  if (simBtn) {
    simBtn.addEventListener('click', () => {
      const hex = '0123456789ABCDEF';
      let uid = '';
      for (let i = 0; i < 8; i++) {
        uid += hex[Math.floor(Math.random() * hex.length)];
      }
      uidInput.value = uid;
      if (banner) banner.setAttribute('data-state', 'captured');
      if (statusTitle) statusTitle.textContent = 'UID Simulasi Dibuat';
      if (statusDesc) statusDesc.textContent = `UID ${uid} siap dihubungkan dengan siswa terpilih.`;
      checkUidAvailability(uid);
    });
  }

  // USB RFID reader sering mengirim Enter setelah UID; cegah submit tak sengaja saat scanning
  uidInput.addEventListener('keydown', (e) => {
    if (e.key === 'Enter' && !e.isComposing) {
      e.preventDefault();
      uidInput.value = uidInput.value.trim().toUpperCase();
      if (banner) banner.setAttribute('data-state', 'captured');
      if (statusTitle) statusTitle.textContent = 'Kartu RFID Berhasil Dibaca';
      if (statusDesc) statusDesc.textContent = `UID ${uidInput.value} telah masuk. Periksa nama siswa lalu klik "Simpan UID".`;
      checkUidAvailability(uidInput.value);
    }
  });

  let checkTimer = null;
  uidInput.addEventListener('input', () => {
    clearTimeout(checkTimer);
    checkTimer = setTimeout(() => checkUidAvailability(uidInput.value), 250);
  });

  document.querySelectorAll('[data-select-voter]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const id = btn.getAttribute('data-select-voter');
      if (voterSelect && id) {
        voterSelect.value = id;
        voterSelect.focus();
        voterSelect.scrollIntoView({ behavior: 'smooth', block: 'center' });
      }
    });
  });
}

/* ----------------------------------------------------------------------------
   11. Chart.js Visualizations (Dashboard & Quick Count)
   ---------------------------------------------------------------------------- */
function initCharts() {
  if (typeof window.Chart === 'undefined') return;

  const partCanvas = document.getElementById('participationChart');
  if (partCanvas) {
    const sudah = Number(partCanvas.getAttribute('data-sudah') || 0);
    const belum = Number(partCanvas.getAttribute('data-belum') || 0);

    new window.Chart(partCanvas, {
      type: 'doughnut',
      data: {
        labels: ['Sudah Memilih', 'Belum Memilih'],
        datasets: [
          {
            data: [sudah, belum],
            backgroundColor: ['#16A34A', '#E2E8F0'],
            borderColor: '#FFFFFF',
            borderWidth: 3,
          },
        ],
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        cutout: '66%',
        plugins: {
          legend: {
            position: 'bottom',
            labels: {
              padding: 18,
              font: { family: 'Inter, sans-serif', size: 13, weight: '600' },
            },
          },
        },
      },
    });
  }

  const resCanvas = document.getElementById('resultsBarChart');
  if (resCanvas) {
    let labels = [];
    let counts = [];
    try {
      labels = JSON.parse(resCanvas.getAttribute('data-labels') || '[]');
      counts = JSON.parse(resCanvas.getAttribute('data-counts') || '[]');
    } catch {
      return;
    }

    const palette = ['#2563EB', '#142B4A', '#16A34A', '#0EA5E9', '#6366F1', '#0F766E'];
    const colors = labels.map((_, idx) => palette[idx % palette.length]);

    new window.Chart(resCanvas, {
      type: 'bar',
      data: {
        labels,
        datasets: [
          {
            label: 'Jumlah Suara',
            data: counts,
            backgroundColor: colors,
            borderRadius: 10,
            maxBarThickness: 56,
          },
        ],
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          legend: { display: false },
        },
        scales: {
          y: {
            beginAtZero: true,
            ticks: { precision: 0 },
            grid: { color: '#E2E8F0' },
          },
          x: {
            grid: { display: false },
          },
        },
      },
    });
  }

  const classCanvas = document.getElementById('classParticipationChart');
  if (classCanvas) {
    let labels = [];
    let sudah = [];
    let belum = [];
    try {
      labels = JSON.parse(classCanvas.getAttribute('data-labels') || '[]');
      sudah = JSON.parse(classCanvas.getAttribute('data-sudah') || '[]');
      belum = JSON.parse(classCanvas.getAttribute('data-belum') || '[]');
    } catch {
      return;
    }

    new window.Chart(classCanvas, {
      type: 'bar',
      data: {
        labels,
        datasets: [
          {
            label: 'Sudah Memilih',
            data: sudah,
            backgroundColor: '#16A34A',
            borderRadius: 8,
          },
          {
            label: 'Belum Memilih',
            data: belum,
            backgroundColor: '#CBD5E1',
            borderRadius: 8,
          },
        ],
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          legend: { position: 'bottom' },
        },
        scales: {
          x: { stacked: true, grid: { display: false } },
          y: { stacked: true, beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#E2E8F0' } },
        },
      },
    });
  }
}

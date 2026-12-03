<?php
declare(strict_types=1);

/**
 * Sidebar & Topbar Administrator.
 * Membutuhkan $activeMenu (string) dan $currentAdmin (array).
 */
$activeMenu = $activeMenu ?? 'dashboard';
$electionStatusBadge = isset($pdo) ? get_election_status($pdo) : 'ditutup';

$navItems = [
    ['id' => 'dashboard',  'label' => 'Dashboard',            'href' => 'admin/dashboard.php',  'icon' => 'dashboard'],
    ['id' => 'kandidat',   'label' => 'Data Kandidat',        'href' => 'admin/kandidat.php',   'icon' => 'award'],
    ['id' => 'pemilih',    'label' => 'Data Pemilih',         'href' => 'admin/pemilih.php',    'icon' => 'users'],
    ['id' => 'rfid',       'label' => 'Pendaftaran RFID',     'href' => 'admin/daftar_rfid.php','icon' => 'rfid'],
    ['id' => 'import_export', 'label' => 'Import / Export Excel', 'href' => 'admin/import_export.php', 'icon' => 'file-spreadsheet'],
    ['id' => 'statistik_kelas', 'label' => 'Statistik Per Kelas', 'href' => 'admin/statistik_kelas.php', 'icon' => 'bar-chart'],
    ['id' => 'pengaturan', 'label' => 'Pengaturan Pemilihan', 'href' => 'admin/pengaturan.php', 'icon' => 'settings'],
    ['id' => 'hasil',      'label' => 'Hasil Pemilihan',      'href' => 'admin/hasil.php',      'icon' => 'chart'],
    ['id' => 'laporan',    'label' => 'Laporan Pemilihan',    'href' => 'admin/laporan.php',    'icon' => 'printer'],
];
?>
<div class="admin-shell">
  <div class="sidebar-backdrop" id="sidebar-backdrop" hidden></div>

  <aside class="admin-sidebar" id="admin-sidebar" aria-label="Menu Administrator">
    <div class="sidebar-brand">
      <a href="<?= e(app_url('admin/dashboard.php')) ?>" class="brand-link">
        <span class="brand-mark"><?= icon('vote', 22) ?></span>
        <span class="brand-text">
          <strong><?= e(APP_NAME) ?></strong>
          <small>Panel Administrator</small>
        </span>
      </a>
      <button type="button" class="sidebar-close-btn" id="sidebar-close-btn" aria-label="Tutup menu navigasi">
        <?= icon('close', 20) ?>
      </button>
    </div>

    <nav class="sidebar-nav" aria-label="Navigasi utama admin">
      <ul class="sidebar-list">
        <?php foreach ($navItems as $item): ?>
          <?php $isActive = ($activeMenu === $item['id']); ?>
          <li>
            <a
              href="<?= e(app_url($item['href'])) ?>"
              class="sidebar-link <?= $isActive ? 'is-active' : '' ?>"
              title="<?= e($item['label']) ?>"
              <?= $isActive ? 'aria-current="page"' : '' ?>
            >
              <?= icon($item['icon'], 18) ?>
              <span><?= e($item['label']) ?></span>
            </a>
          </li>
        <?php endforeach; ?>
      </ul>
    </nav>

    <div class="sidebar-footer">
      <div class="sidebar-status">
        <span class="status-label">Status Pemilihan</span>
        <span class="badge <?= $electionStatusBadge === 'dibuka' ? 'badge--success' : 'badge--danger' ?>">
          <?= $electionStatusBadge === 'dibuka' ? 'Dibuka' : 'Ditutup' ?>
        </span>
      </div>

      <form method="POST" action="<?= e(app_url('logout.php')) ?>" class="logout-form">
        <?= csrf_field() ?>
        <button type="submit" class="sidebar-link sidebar-link--logout">
          <?= icon('logout', 18) ?>
          <span>Logout</span>
        </button>
      </form>
    </div>
  </aside>

  <div class="admin-main">
    <header class="admin-topbar">
      <div class="topbar-left">
        <button
          type="button"
          class="topbar-menu-btn"
          id="sidebar-open-btn"
          aria-controls="admin-sidebar"
          aria-expanded="false"
          aria-label="Ciutkan atau buka menu navigasi"
        >
          <?= icon('menu', 20) ?>
        </button>
        <div>
          <h1 class="topbar-title"><?= e($pageTitle ?? 'Dashboard') ?></h1>
          <?php if (!empty($pageSubtitle)): ?>
            <p class="topbar-subtitle"><?= e($pageSubtitle) ?></p>
          <?php endif; ?>
        </div>
      </div>

      <div class="topbar-right">
        <span class="badge <?= $electionStatusBadge === 'dibuka' ? 'badge--success' : 'badge--danger' ?>">
          <?= $electionStatusBadge === 'dibuka' ? 'Pemilihan Dibuka' : 'Pemilihan Ditutup' ?>
        </span>
        <a href="<?= e(app_url('index.php')) ?>" class="btn btn--ghost btn--sm" target="_blank" rel="noopener">
          Halaman Publik
        </a>
        <div class="admin-user-chip">
          <span class="user-avatar"><?= e(strtoupper(substr((string) ($currentAdmin['username'] ?? 'A'), 0, 1))) ?></span>
          <span class="user-meta">
            <strong><?= e($currentAdmin['username'] ?? 'Admin') ?></strong>
            <small>Administrator</small>
          </span>
        </div>
      </div>
    </header>

    <main class="admin-content" id="main-content">

<?php
declare(strict_types=1);

function sgmcAdminHeader(string $pageTitle, string $activeNav): void
{
    $pdo = sgmcDb();
    $newRfqCount = (int) $pdo->query("SELECT COUNT(*) FROM inquiries WHERE status = 'New'")->fetchColumn();
    $catCount = (int) $pdo->query("SELECT COUNT(*) FROM catalogue_requests")->fetchColumn();

    $navItems = [
        ['key' => 'dashboard', 'label' => 'Dashboard', 'href' => 'index.php', 'badge' => null],
        ['key' => 'inquiries', 'label' => 'RFQ & Inquiries', 'href' => 'inquiries.php', 'badge' => $newRfqCount > 0 ? $newRfqCount : null],
        ['key' => 'catalogue', 'label' => 'Catalogue & PDF', 'href' => 'catalogue.php', 'badge' => $catCount > 0 ? $catCount : null],
        ['key' => 'products', 'label' => 'Products', 'href' => 'products.php', 'badge' => null],
        ['key' => 'analytics', 'label' => 'Google Analytics', 'href' => 'analytics.php', 'badge' => null],
        ['key' => 'settings', 'label' => 'Settings & Account', 'href' => 'settings.php', 'badge' => null],
    ];
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?= sgmcEsc($pageTitle) ?> | SGMC Admin</title>
  <link rel="icon" type="image/png" href="../assets/images/logo-2.png" />
  <link href="https://fonts.googleapis.com/css2?family=Rajdhani:wght@500;600;700&family=Roboto+Mono:wght@400;500;600&family=Work+Sans:wght@400;500;600;700&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="assets/admin.css" />
</head>
<body class="adm-body">
  <div class="adm-shell">
    <aside class="adm-sidebar" id="admSidebar">
      <a href="index.php" class="adm-brand">
        <img src="../assets/images/logo-2.png" alt="SGMC" />
        <div>
          <div class="adm-brand-title">Shree Gurukrupa</div>
          <div class="adm-brand-sub">Admin Portal</div>
        </div>
      </a>
      <nav class="adm-nav" aria-label="Admin Navigation">
        <?php foreach ($navItems as $item): ?>
          <a
            href="<?= sgmcEsc($item['href']) ?>"
            class="adm-nav-link<?= $activeNav === $item['key'] ? ' is-active' : '' ?>"
          >
            <span class="adm-nav-left"><?= sgmcEsc($item['label']) ?></span>
            <?php if ($item['badge'] !== null): ?>
              <span class="adm-pill-count"><?= (int) $item['badge'] ?></span>
            <?php endif; ?>
          </a>
        <?php endforeach; ?>
      </nav>
      <div class="adm-sidebar-foot">
        <a href="../index.php" target="_blank" rel="noopener" class="adm-btn adm-btn-dark adm-btn-sm">View Live Website</a>
        <a href="logout.php" class="adm-btn adm-btn-sm">Sign Out (<?= sgmcEsc(sgmcAdminUser()) ?>)</a>
      </div>
    </aside>
    <div class="adm-main">
      <header class="adm-topbar">
        <div class="adm-topbar-left">
          <button type="button" class="adm-menu-btn" id="admMenuBtn" aria-label="Toggle Menu">&#9776; Menu</button>
          <h1 class="adm-page-title"><?= sgmcEsc($pageTitle) ?></h1>
        </div>
        <div style="font-size: 12px; color: var(--adm-muted);">
          Signed in as <strong><?= sgmcEsc(sgmcAdminUser()) ?></strong>
        </div>
      </header>
      <main class="adm-content">
    <?php
}

function sgmcAdminFooter(): void
{
    ?>
      </main>
    </div>
  </div>
  <script>
    (function () {
      var btn = document.getElementById('admMenuBtn');
      var sidebar = document.getElementById('admSidebar');
      if (btn && sidebar) {
        btn.addEventListener('click', function () {
          sidebar.classList.toggle('is-open');
        });
      }
    })();
  </script>
</body>
</html>
    <?php
}

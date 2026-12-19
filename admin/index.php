<?php
declare(strict_types=1);

require_once __DIR__ . '/_auth.php';
sgmcRequireAdmin();
require_once __DIR__ . '/_layout.php';
require_once dirname(__DIR__) . '/includes/data.php';

$pdo = sgmcDb();

$totalInquiries = (int) $pdo->query('SELECT COUNT(*) FROM inquiries')->fetchColumn();
$newInquiries = (int) $pdo->query("SELECT COUNT(*) FROM inquiries WHERE status = 'New'")->fetchColumn();
$quotedInquiries = (int) $pdo->query("SELECT COUNT(*) FROM inquiries WHERE status = 'Quoted'")->fetchColumn();
$totalCatalogue = (int) $pdo->query('SELECT COUNT(*) FROM catalogue_requests')->fetchColumn();
$uniqueVisitors = (int) $pdo->query("SELECT COUNT(DISTINCT visitor_hash) FROM analytics_events WHERE event_type = 'pageview' AND visitor_hash != ''")->fetchColumn();
$totalPageviews = (int) $pdo->query("SELECT COUNT(*) FROM analytics_events WHERE event_type = 'pageview'")->fetchColumn();
$catalogueRatio = $uniqueVisitors > 0 ? number_format(($totalCatalogue / $uniqueVisitors) * 100, 1) . '%' : '0.0%';
$rfqRatio = $uniqueVisitors > 0 ? number_format(($totalInquiries / $uniqueVisitors) * 100, 1) . '%' : '0.0%';
$activeProducts = count($PRODUCTS_PAGE_ITEMS);

$recentInquiries = $pdo->query('SELECT * FROM inquiries ORDER BY id DESC LIMIT 8')->fetchAll();
$recentCatalogue = $pdo->query('SELECT * FROM catalogue_requests ORDER BY id DESC LIMIT 5')->fetchAll();

sgmcAdminHeader('Dashboard', 'dashboard');
?>

<div class="adm-kpis">
  <div class="adm-kpi">
    <div class="adm-kpi-label">Website Visitors</div>
    <div class="adm-kpi-val"><?= $uniqueVisitors ?></div>
    <div class="adm-kpi-sub"><?= $totalPageviews ?> total pageviews</div>
  </div>
  <div class="adm-kpi">
    <div class="adm-kpi-label">Catalogue Downloaders</div>
    <div class="adm-kpi-val"><?= $totalCatalogue ?></div>
    <div class="adm-kpi-sub"><?= sgmcEsc($catalogueRatio) ?> of visitors</div>
  </div>
  <div class="adm-kpi">
    <div class="adm-kpi-label">Total RFQs</div>
    <div class="adm-kpi-val"><?= $totalInquiries ?></div>
    <div class="adm-kpi-sub"><?= $newInquiries ?> new · <?= $quotedInquiries ?> quoted</div>
  </div>
  <div class="adm-kpi">
    <div class="adm-kpi-label">Visitor Conversion Ratio</div>
    <div class="adm-kpi-val"><?= sgmcEsc($catalogueRatio) ?></div>
    <div class="adm-kpi-sub">Catalogue: <?= $totalCatalogue ?>/<?= $uniqueVisitors ?> · RFQ: <?= sgmcEsc($rfqRatio) ?></div>
  </div>
</div>

<div class="adm-card">
  <div class="adm-card-head">
    <h2 class="adm-card-title">Recent RFQ Inquiries</h2>
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
      <a href="inquiries.php" class="adm-btn adm-btn-sm">Manage All RFQs</a>
      <a href="inquiries.php?export=csv" class="adm-btn adm-btn-primary adm-btn-sm">Export RFQs (CSV)</a>
    </div>
  </div>
  <?php if ($recentInquiries === []): ?>
    <p style="color:var(--adm-muted);margin:0;">No inquiries submitted yet. New submissions from Contact Us will appear here automatically.</p>
  <?php else: ?>
    <div class="adm-table-wrap">
      <table class="adm-table">
        <thead>
          <tr>
            <th>#</th>
            <th>Company &amp; Contact</th>
            <th>Product Category</th>
            <th>Qty</th>
            <th>Country</th>
            <th>Status</th>
            <th>Date</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($recentInquiries as $row): ?>
            <?php $st = strtolower((string) $row['status']); ?>
            <tr>
              <td>#<?= (int) $row['id'] ?></td>
              <td>
                <strong><?= sgmcEsc((string) $row['company_name']) ?></strong><br />
                <span style="color:var(--adm-muted);"><?= sgmcEsc((string) $row['contact_person']) ?> · <?= sgmcEsc((string) $row['phone']) ?></span>
              </td>
              <td><?= sgmcEsc((string) $row['product_category']) ?></td>
              <td><?= sgmcEsc((string) $row['required_quantity'] . ' ' . (string) $row['quantity_unit']) ?></td>
              <td><?= sgmcEsc((string) $row['country']) ?></td>
              <td><span class="adm-badge adm-badge--<?= sgmcEsc($st) ?>"><?= sgmcEsc((string) $row['status']) ?></span></td>
              <td><?= sgmcEsc(substr((string) $row['created_at'], 0, 16)) ?></td>
              <td><a href="inquiries.php?view=<?= (int) $row['id'] ?>" class="adm-btn adm-btn-sm">Open</a></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<div class="adm-grid-2">
  <div class="adm-card">
    <div class="adm-card-head">
      <h2 class="adm-card-title">Recent Catalogue Requests</h2>
      <a href="catalogue.php" class="adm-btn adm-btn-sm">View All</a>
    </div>
    <?php if ($recentCatalogue === []): ?>
      <p style="color:var(--adm-muted);margin:0;">No catalogue download requests yet.</p>
    <?php else: ?>
      <div class="adm-table-wrap">
        <table class="adm-table">
          <thead>
            <tr>
              <th>Email</th>
              <th>Requested On</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($recentCatalogue as $c): ?>
              <tr>
                <td><strong><?= sgmcEsc((string) $c['email']) ?></strong></td>
                <td><?= sgmcEsc(substr((string) $c['created_at'], 0, 16)) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>

  <div class="adm-card">
    <div class="adm-card-head">
      <h2 class="adm-card-title">Quick Actions</h2>
    </div>
    <div style="display:flex;flex-direction:column;gap:10px;">
      <a href="products.php" class="adm-btn">Edit Product Categories &amp; Descriptions</a>
      <a href="catalogue.php#pdf" class="adm-btn">Upload / Replace Company Profile PDF</a>
      <a href="settings.php" class="adm-btn">Update Contact Phone, WhatsApp, Email &amp; Address</a>
      <a href="settings.php#password" class="adm-btn">Change Admin Password</a>
    </div>
  </div>
</div>

<?php sgmcAdminFooter(); ?>

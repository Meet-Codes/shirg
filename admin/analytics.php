<?php
declare(strict_types=1);

require_once __DIR__ . '/_auth.php';
sgmcRequireAdmin();
require_once __DIR__ . '/_layout.php';
require_once dirname(__DIR__) . '/includes/data.php';

$pdo = sgmcDb();
$flashOk = '';
$flashErr = '';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!sgmcVerifyCsrf()) {
        $flashErr = 'Invalid security token.';
    } else {
        $action = (string) ($_POST['action'] ?? '');
        if ($action === 'save_ga4') {
            $gaId = strtoupper(trim((string) ($_POST['ga4_measurement_id'] ?? '')));
            $gaEnabled = isset($_POST['ga4_enabled']) ? '1' : '0';

            if ($gaEnabled === '1' && !preg_match('/^G-[A-Z0-9]{4,}$/', $gaId)) {
                $flashErr = 'Please enter a valid GA4 Measurement ID (for example: G-XXXXXXXXXX) to enable Google Analytics.';
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO site_settings (setting_key, setting_value, updated_at)
                     VALUES (:k, :v, CURRENT_TIMESTAMP)
                     ON CONFLICT(setting_key) DO UPDATE SET setting_value = excluded.setting_value, updated_at = CURRENT_TIMESTAMP'
                );
                $stmt->execute([':k' => 'ga4_measurement_id', ':v' => $gaId]);
                $stmt->execute([':k' => 'ga4_enabled', ':v' => $gaEnabled]);
                $flashOk = $gaEnabled === '1'
                    ? 'Google Analytics 4 (' . $gaId . ') is now active across all website pages.'
                    : 'Google Analytics settings saved (tracking paused).';
            }
        }
    }
}

$cur = array_merge($SITE_SETTINGS, sgmcGetSettings());
$gaId = (string) ($cur['ga4_measurement_id'] ?? '');
$gaEnabled = (($cur['ga4_enabled'] ?? '0') === '1') && (bool) preg_match('/^G-[A-Z0-9]{4,}$/i', $gaId);

// First-party traffic & conversion metrics from SQLite
$views30 = (int) $pdo->query("SELECT COUNT(*) FROM analytics_events WHERE event_type = 'pageview' AND created_at >= datetime('now', '-30 days')")->fetchColumn();
$viewsToday = (int) $pdo->query("SELECT COUNT(*) FROM analytics_events WHERE event_type = 'pageview' AND date(created_at) = date('now')")->fetchColumn();
$visitors30 = (int) $pdo->query("SELECT COUNT(DISTINCT visitor_hash) FROM analytics_events WHERE event_type = 'pageview' AND visitor_hash != '' AND created_at >= datetime('now', '-30 days')")->fetchColumn();
$rfqCount30 = (int) $pdo->query("SELECT COUNT(*) FROM inquiries WHERE created_at >= datetime('now', '-30 days')")->fetchColumn();
$catCount30 = (int) $pdo->query("SELECT COUNT(*) FROM catalogue_requests WHERE created_at >= datetime('now', '-30 days')")->fetchColumn();
$convRate = $visitors30 > 0 ? number_format((($rfqCount30 + $catCount30) / $visitors30) * 100, 1) . '%' : '0.0%';

// Last 14 days daily pageviews
$dailyRows = $pdo->query(
    "SELECT date(created_at) AS d, COUNT(*) AS c
     FROM analytics_events
     WHERE event_type = 'pageview' AND created_at >= datetime('now', '-13 days')
     GROUP BY date(created_at)
     ORDER BY d ASC"
)->fetchAll();
$dailyMap = [];
foreach ($dailyRows as $r) {
    $dailyMap[(string) $r['d']] = (int) $r['c'];
}
$dailySeries = [];
$maxViews = 1;
for ($i = 13; $i >= 0; $i--) {
    $day = date('Y-m-d', strtotime("-{$i} days"));
    $cnt = $dailyMap[$day] ?? 0;
    if ($cnt > $maxViews) {
        $maxViews = $cnt;
    }
    $dailySeries[] = ['day' => date('M j', strtotime($day)), 'count' => $cnt];
}

$topPages = $pdo->query(
    "SELECT page_path, COUNT(*) AS views, COUNT(DISTINCT visitor_hash) AS visitors
     FROM analytics_events
     WHERE event_type = 'pageview' AND created_at >= datetime('now', '-30 days')
     GROUP BY page_path
     ORDER BY views DESC
     LIMIT 8"
)->fetchAll();

$topProducts = $pdo->query(
    "SELECT product_category, COUNT(*) AS cnt
     FROM inquiries
     GROUP BY product_category
     ORDER BY cnt DESC
     LIMIT 6"
)->fetchAll();

$topCountries = $pdo->query(
    "SELECT country, COUNT(*) AS cnt
     FROM inquiries
     GROUP BY country
     ORDER BY cnt DESC
     LIMIT 6"
)->fetchAll();

sgmcAdminHeader('Google Analytics & Traffic', 'analytics');
?>

<?php if ($flashOk !== ''): ?>
  <div class="adm-alert adm-alert-ok"><?= sgmcEsc($flashOk) ?></div>
<?php endif; ?>
<?php if ($flashErr !== ''): ?>
  <div class="adm-alert adm-alert-err"><?= sgmcEsc($flashErr) ?></div>
<?php endif; ?>

<div class="adm-card">
  <div class="adm-card-head">
    <div>
      <h2 class="adm-card-title">Google Analytics 4 (GA4) Integration</h2>
      <div style="font-size:12px;color:var(--adm-muted);margin-top:2px;">
        Automatically injects the official <code>gtag.js</code> snippet and tracks RFQ, Catalogue, Product Spec, and WhatsApp events.
      </div>
    </div>
    <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
      <span class="adm-badge <?= $gaEnabled ? 'adm-badge--won' : 'adm-badge--reviewed' ?>">
        <?= $gaEnabled ? 'GA4 Active (' . sgmcEsc($gaId) . ')' : 'GA4 Not Configured' ?>
      </span>
      <a href="https://analytics.google.com/" target="_blank" rel="noopener" class="adm-btn adm-btn-dark adm-btn-sm">Open Google Analytics &rarr;</a>
    </div>
  </div>

  <form method="post" action="analytics.php">
    <input type="hidden" name="csrf_token" value="<?= sgmcEsc(sgmcCsrfToken()) ?>" />
    <input type="hidden" name="action" value="save_ga4" />
    <div class="adm-grid-2">
      <div class="adm-field">
        <label for="ga4_measurement_id">GA4 Measurement ID</label>
        <input
          id="ga4_measurement_id"
          name="ga4_measurement_id"
          type="text"
          class="adm-input"
          placeholder="G-XXXXXXXXXX"
          value="<?= sgmcEsc($gaId) ?>"
        />
      </div>
      <div class="adm-field" style="display:flex;flex-direction:column;justify-content:flex-end;">
        <label style="display:flex;align-items:center;gap:8px;cursor:pointer;margin-bottom:10px;">
          <input type="checkbox" name="ga4_enabled" value="1"<?= $gaEnabled || (($cur['ga4_enabled'] ?? '0') === '1') ? ' checked' : '' ?> />
          <span>Enable Google Analytics Tracking on Live Website</span>
        </label>
      </div>
    </div>
    <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;">
      <button type="submit" class="adm-btn adm-btn-primary">Save GA4 Settings</button>
      <div style="font-size:12px;color:var(--adm-muted);">
        Tracked GA4 Events: <code>generate_lead</code>, <code>catalogue_download</code>, <code>view_product_spec</code>
      </div>
    </div>
  </form>
</div>

<div class="adm-kpis">
  <div class="adm-kpi">
    <div class="adm-kpi-label">Pageviews (30d)</div>
    <div class="adm-kpi-val"><?= $views30 ?></div>
    <div class="adm-kpi-sub"><?= $viewsToday ?> views today</div>
  </div>
  <div class="adm-kpi">
    <div class="adm-kpi-label">Unique Visitors (30d)</div>
    <div class="adm-kpi-val"><?= $visitors30 ?></div>
    <div class="adm-kpi-sub">Session-hashed privacy count</div>
  </div>
  <div class="adm-kpi">
    <div class="adm-kpi-label">Lead Conversions (30d)</div>
    <div class="adm-kpi-val"><?= $rfqCount30 + $catCount30 ?></div>
    <div class="adm-kpi-sub"><?= $rfqCount30 ?> RFQs · <?= $catCount30 ?> Catalogue</div>
  </div>
  <div class="adm-kpi">
    <div class="adm-kpi-label">Conversion Rate (30d)</div>
    <div class="adm-kpi-val"><?= sgmcEsc($convRate) ?></div>
    <div class="adm-kpi-sub">RFQs + Catalogue / Visitors</div>
  </div>
</div>

<div class="adm-card">
  <div class="adm-card-head">
    <h2 class="adm-card-title">Daily Pageviews (Last 14 Days)</h2>
  </div>
  <div class="adm-chart-bars">
    <?php foreach ($dailySeries as $pt): ?>
      <?php $pctH = $pt['count'] > 0 ? max(8, (int) round(($pt['count'] / $maxViews) * 100)) : 4; ?>
      <div class="adm-bar-col" title="<?= sgmcEsc($pt['day'] . ': ' . $pt['count'] . ' views') ?>">
        <div class="adm-bar-num"><?= (int) $pt['count'] ?></div>
        <div class="adm-bar-track">
          <div class="adm-bar-fill" style="height:<?= $pctH ?>%;"></div>
        </div>
        <div class="adm-bar-lbl"><?= sgmcEsc($pt['day']) ?></div>
      </div>
    <?php endforeach; ?>
  </div>
</div>

<div class="adm-grid-2">
  <div class="adm-card">
    <div class="adm-card-head">
      <h2 class="adm-card-title">Top Pages (Last 30 Days)</h2>
    </div>
    <?php if ($topPages === []): ?>
      <p style="color:var(--adm-muted);margin:0;">No pageview data yet. Visit public pages to record live traffic.</p>
    <?php else: ?>
      <div class="adm-table-wrap">
        <table class="adm-table">
          <thead>
            <tr>
              <th>Page</th>
              <th>Views</th>
              <th>Visitors</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($topPages as $tp): ?>
              <tr>
                <td><code><?= sgmcEsc((string) $tp['page_path']) ?></code></td>
                <td><strong><?= (int) $tp['views'] ?></strong></td>
                <td><?= (int) $tp['visitors'] ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>

  <div class="adm-card">
    <div class="adm-card-head">
      <h2 class="adm-card-title">Top Inquired Products &amp; Countries</h2>
    </div>
    <?php if ($topProducts === [] && $topCountries === []): ?>
      <p style="color:var(--adm-muted);margin:0;">No RFQ submissions yet.</p>
    <?php else: ?>
      <div class="adm-table-wrap">
        <table class="adm-table">
          <thead>
            <tr>
              <th>Top Product Categories</th>
              <th>RFQs</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($topProducts as $pr): ?>
              <tr>
                <td><?= sgmcEsc((string) $pr['product_category']) ?></td>
                <td><strong><?= (int) $pr['cnt'] ?></strong></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php if ($topCountries !== []): ?>
        <div class="adm-table-wrap" style="margin-top:16px;">
          <table class="adm-table">
            <thead>
              <tr>
                <th>Top Buyer Countries</th>
                <th>RFQs</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($topCountries as $co): ?>
                <tr>
                  <td><?= sgmcEsc((string) $co['country']) ?></td>
                  <td><strong><?= (int) $co['cnt'] ?></strong></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    <?php endif; ?>
  </div>
</div>

<?php sgmcAdminFooter(); ?>

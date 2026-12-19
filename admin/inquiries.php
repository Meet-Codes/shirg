<?php
declare(strict_types=1);

require_once __DIR__ . '/_auth.php';
sgmcRequireAdmin();
require_once __DIR__ . '/_layout.php';

$pdo = sgmcDb();
$VALID_STATUSES = ['New', 'Reviewed', 'Quoted', 'Won', 'Closed'];
$flashOk = '';
$flashErr = '';

if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $rows = $pdo->query('SELECT * FROM inquiries ORDER BY id DESC')->fetchAll();
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="sgmc-rfq-inquiries-' . date('Ymd-His') . '.csv"');
    $out = fopen('php://output', 'wb');
    fputcsv($out, ['ID', 'Company', 'Contact Person', 'Phone', 'Email', 'Country', 'Website', 'Product Category', 'Quantity', 'Unit', 'Est. Order Value', 'Message', 'Status', 'Admin Notes', 'Created At']);
    foreach ($rows as $r) {
        fputcsv($out, [
            $r['id'], $r['company_name'], $r['contact_person'], $r['phone'], $r['email'],
            $r['country'], $r['website'], $r['product_category'], $r['required_quantity'],
            $r['quantity_unit'], $r['estimated_order_value'], $r['message'], $r['status'],
            $r['admin_notes'], $r['created_at'],
        ]);
    }
    fclose($out);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!sgmcVerifyCsrf()) {
        $flashErr = 'Invalid security token.';
    } else {
        $action = (string) ($_POST['action'] ?? '');
        $id = (int) ($_POST['id'] ?? 0);
        if ($action === 'update' && $id > 0) {
            $status = (string) ($_POST['status'] ?? 'New');
            if (!in_array($status, $VALID_STATUSES, true)) {
                $status = 'New';
            }
            $notes = trim((string) ($_POST['admin_notes'] ?? ''));
            $stmt = $pdo->prepare('UPDATE inquiries SET status = :s, admin_notes = :n, updated_at = CURRENT_TIMESTAMP WHERE id = :id');
            $stmt->execute([':s' => $status, ':n' => $notes, ':id' => $id]);
            $flashOk = 'Inquiry #' . $id . ' updated.';
        } elseif ($action === 'delete' && $id > 0) {
            $stmt = $pdo->prepare('DELETE FROM inquiries WHERE id = :id');
            $stmt->execute([':id' => $id]);
            $flashOk = 'Inquiry #' . $id . ' deleted.';
        }
    }
}

$statusFilter = trim((string) ($_GET['status'] ?? ''));
$search = trim((string) ($_GET['q'] ?? ''));
$viewId = (int) ($_GET['view'] ?? 0);

$where = [];
$params = [];
if ($statusFilter !== '' && in_array($statusFilter, $VALID_STATUSES, true)) {
    $where[] = 'status = :st';
    $params[':st'] = $statusFilter;
}
if ($search !== '') {
    $where[] = '(company_name LIKE :q OR contact_person LIKE :q OR email LIKE :q OR product_category LIKE :q OR country LIKE :q)';
    $params[':q'] = '%' . $search . '%';
}

$sql = 'SELECT * FROM inquiries' . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY id DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$detail = null;
if ($viewId > 0) {
    $dStmt = $pdo->prepare('SELECT * FROM inquiries WHERE id = :id LIMIT 1');
    $dStmt->execute([':id' => $viewId]);
    $detail = $dStmt->fetch() ?: null;
}

sgmcAdminHeader('RFQ & Product Inquiries', 'inquiries');
?>

<?php if ($flashOk !== ''): ?>
  <div class="adm-alert adm-alert-ok"><?= sgmcEsc($flashOk) ?></div>
<?php endif; ?>
<?php if ($flashErr !== ''): ?>
  <div class="adm-alert adm-alert-err"><?= sgmcEsc($flashErr) ?></div>
<?php endif; ?>

<?php if ($detail !== null): ?>
  <?php
  $waDigits = preg_replace('/\D+/', '', (string) $detail['phone']);
  $waText = rawurlencode("Hello " . $detail['contact_person'] . ", thank you for your inquiry regarding " . $detail['product_category'] . " (" . $detail['required_quantity'] . " " . $detail['quantity_unit'] . ") at Shree Gurukrupa Metal Cast.");
  ?>
  <div class="adm-card">
    <div class="adm-card-head">
      <h2 class="adm-card-title">Inquiry #<?= (int) $detail['id'] ?> — <?= sgmcEsc((string) $detail['company_name']) ?></h2>
      <a href="inquiries.php" class="adm-btn adm-btn-sm">&larr; All Inquiries</a>
    </div>
    <div class="adm-grid-2">
      <div>
        <p><strong>Contact Person:</strong> <?= sgmcEsc((string) $detail['contact_person']) ?></p>
        <p><strong>Phone:</strong> <?= sgmcEsc((string) $detail['phone']) ?></p>
        <p><strong>Email:</strong> <a href="mailto:<?= sgmcEsc((string) $detail['email']) ?>"><?= sgmcEsc((string) $detail['email']) ?></a></p>
        <p><strong>Country:</strong> <?= sgmcEsc((string) $detail['country']) ?></p>
        <p><strong>Website:</strong> <?= $detail['website'] !== '' ? sgmcEsc((string) $detail['website']) : '—' ?></p>
        <p><strong>Product Category:</strong> <?= sgmcEsc((string) $detail['product_category']) ?></p>
        <p><strong>Required Quantity:</strong> <?= sgmcEsc((string) $detail['required_quantity'] . ' ' . (string) $detail['quantity_unit']) ?></p>
        <p><strong>Est. Order Value:</strong> <?= $detail['estimated_order_value'] !== '' ? sgmcEsc((string) $detail['estimated_order_value']) : '—' ?></p>
        <p><strong>Message:</strong><br /><?= nl2br(sgmcEsc((string) $detail['message'])) ?></p>

        <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:14px;">
          <?php if ($waDigits !== ''): ?>
            <a href="https://wa.me/<?= sgmcEsc($waDigits) ?>?text=<?= $waText ?>" target="_blank" rel="noopener" class="adm-btn adm-btn-primary adm-btn-sm">Reply on WhatsApp</a>
          <?php endif; ?>
          <a href="mailto:<?= sgmcEsc((string) $detail['email']) ?>?subject=<?= rawurlencode('Re: RFQ - ' . $detail['product_category']) ?>" class="adm-btn adm-btn-sm">Reply via Email</a>
          <?php if ($detail['visiting_card_path'] !== ''): ?>
            <a href="download.php?file=<?= rawurlencode((string) $detail['visiting_card_path']) ?>&inline=1" target="_blank" class="adm-btn adm-btn-sm">View Visiting Card</a>
          <?php endif; ?>
          <?php if ($detail['technical_drawing_path'] !== ''): ?>
            <a href="download.php?file=<?= rawurlencode((string) $detail['technical_drawing_path']) ?>" class="adm-btn adm-btn-sm">Download Drawing</a>
          <?php endif; ?>
        </div>
      </div>

      <div>
        <form method="post" action="inquiries.php?view=<?= (int) $detail['id'] ?>">
          <input type="hidden" name="csrf_token" value="<?= sgmcEsc(sgmcCsrfToken()) ?>" />
          <input type="hidden" name="action" value="update" />
          <input type="hidden" name="id" value="<?= (int) $detail['id'] ?>" />
          <div class="adm-field">
            <label for="status">Lead Status</label>
            <select id="status" name="status" class="adm-select">
              <?php foreach ($VALID_STATUSES as $st): ?>
                <option value="<?= sgmcEsc($st) ?>"<?= $detail['status'] === $st ? ' selected' : '' ?>><?= sgmcEsc($st) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="adm-field">
            <label for="admin_notes">Internal Notes</label>
            <textarea id="admin_notes" name="admin_notes" class="adm-textarea" placeholder="Add quote reference, follow-up date, or buyer notes..."><?= sgmcEsc((string) $detail['admin_notes']) ?></textarea>
          </div>
          <button type="submit" class="adm-btn adm-btn-primary">Save Status &amp; Notes</button>
        </form>
      </div>
    </div>
  </div>
<?php endif; ?>

<div class="adm-card">
  <div class="adm-card-head">
    <form method="get" action="inquiries.php" class="adm-filters">
      <input type="text" name="q" value="<?= sgmcEsc($search) ?>" placeholder="Search company, email, country, product..." class="adm-input" style="width:260px;" />
      <select name="status" class="adm-select" style="width:150px;">
        <option value="">All Statuses</option>
        <?php foreach ($VALID_STATUSES as $st): ?>
          <option value="<?= sgmcEsc($st) ?>"<?= $statusFilter === $st ? ' selected' : '' ?>><?= sgmcEsc($st) ?></option>
        <?php endforeach; ?>
      </select>
      <button type="submit" class="adm-btn">Filter</button>
      <?php if ($search !== '' || $statusFilter !== ''): ?>
        <a href="inquiries.php" class="adm-btn">Reset</a>
      <?php endif; ?>
    </form>
    <a href="inquiries.php?export=csv" class="adm-btn adm-btn-primary">Export CSV</a>
  </div>

  <?php if ($rows === []): ?>
    <p style="color:var(--adm-muted);margin:0;">No matching inquiries found.</p>
  <?php else: ?>
    <div class="adm-table-wrap">
      <table class="adm-table">
        <thead>
          <tr>
            <th>#</th>
            <th>Company</th>
            <th>Contact</th>
            <th>Product Category</th>
            <th>Qty</th>
            <th>Country</th>
            <th>Status</th>
            <th>Date</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $r): ?>
            <?php $st = strtolower((string) $r['status']); ?>
            <tr>
              <td>#<?= (int) $r['id'] ?></td>
              <td><strong><?= sgmcEsc((string) $r['company_name']) ?></strong></td>
              <td>
                <?= sgmcEsc((string) $r['contact_person']) ?><br />
                <span style="color:var(--adm-muted);"><?= sgmcEsc((string) $r['phone']) ?></span>
              </td>
              <td><?= sgmcEsc((string) $r['product_category']) ?></td>
              <td><?= sgmcEsc((string) $r['required_quantity'] . ' ' . (string) $r['quantity_unit']) ?></td>
              <td><?= sgmcEsc((string) $r['country']) ?></td>
              <td><span class="adm-badge adm-badge--<?= sgmcEsc($st) ?>"><?= sgmcEsc((string) $r['status']) ?></span></td>
              <td><?= sgmcEsc(substr((string) $r['created_at'], 0, 16)) ?></td>
              <td style="white-space:nowrap;">
                <a href="inquiries.php?view=<?= (int) $r['id'] ?>" class="adm-btn adm-btn-sm">View</a>
                <form method="post" action="inquiries.php" style="display:inline;" onsubmit="return confirm('Delete inquiry #<?= (int) $r['id'] ?>?');">
                  <input type="hidden" name="csrf_token" value="<?= sgmcEsc(sgmcCsrfToken()) ?>" />
                  <input type="hidden" name="action" value="delete" />
                  <input type="hidden" name="id" value="<?= (int) $r['id'] ?>" />
                  <button type="submit" class="adm-btn adm-btn-danger adm-btn-sm">Delete</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<?php sgmcAdminFooter(); ?>

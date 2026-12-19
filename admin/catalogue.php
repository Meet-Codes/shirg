<?php
declare(strict_types=1);

require_once __DIR__ . '/_auth.php';
sgmcRequireAdmin();
require_once __DIR__ . '/_layout.php';

$pdo = sgmcDb();
$pdfRelative = 'assets/docs/shree-gurukrupa-metal-cast-catalogue.pdf';
$pdfFullPath = dirname(__DIR__) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $pdfRelative);

$flashOk = '';
$flashErr = '';

if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $rows = $pdo->query('SELECT * FROM catalogue_requests ORDER BY id DESC')->fetchAll();
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="sgmc-catalogue-leads-' . date('Ymd-His') . '.csv"');
    $out = fopen('php://output', 'wb');
    fputcsv($out, ['ID', 'Company Name', 'Person Name', 'Phone', 'Email', 'City', 'Country', 'Source Page', 'Requested At']);
    foreach ($rows as $r) {
        fputcsv($out, [
            $r['id'],
            $r['company_name'] ?? '',
            $r['person_name'] ?? '',
            $r['phone'] ?? '',
            $r['email'],
            $r['city'] ?? '',
            $r['country'] ?? '',
            $r['source_page'],
            $r['created_at'],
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
        if ($action === 'upload_pdf') {
            if (!isset($_FILES['catalogue_pdf']) || ($_FILES['catalogue_pdf']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                $flashErr = 'Please select a valid PDF file to upload.';
            } else {
                $ext = strtolower(pathinfo((string) ($_FILES['catalogue_pdf']['name'] ?? ''), PATHINFO_EXTENSION));
                $size = (int) ($_FILES['catalogue_pdf']['size'] ?? 0);
                if ($ext !== 'pdf') {
                    $flashErr = 'Only PDF files are allowed.';
                } elseif ($size <= 0 || $size > 25 * 1024 * 1024) {
                    $flashErr = 'PDF file must be under 25 MB.';
                } else {
                    $dir = dirname($pdfFullPath);
                    if (!is_dir($dir)) {
                        @mkdir($dir, 0755, true);
                    }
                    if (@move_uploaded_file((string) $_FILES['catalogue_pdf']['tmp_name'], $pdfFullPath)) {
                        $flashOk = 'Company Profile & Catalogue PDF updated successfully.';
                    } else {
                        $flashErr = 'Failed to save uploaded PDF.';
                    }
                }
            }
        } elseif ($action === 'delete_lead') {
            $id = (int) ($_POST['id'] ?? 0);
            if ($id > 0) {
                $stmt = $pdo->prepare('DELETE FROM catalogue_requests WHERE id = :id');
                $stmt->execute([':id' => $id]);
                $flashOk = 'Catalogue lead #' . $id . ' deleted.';
            }
        }
    }
}

$leads = $pdo->query('SELECT * FROM catalogue_requests ORDER BY id DESC')->fetchAll();
$pdfExists = is_file($pdfFullPath);
$pdfSizeMb = $pdfExists ? number_format(filesize($pdfFullPath) / (1024 * 1024), 2) . ' MB' : 'Missing';
$pdfUpdated = $pdfExists ? date('Y-m-d H:i', (int) filemtime($pdfFullPath)) : '—';

sgmcAdminHeader('Catalogue Leads & PDF', 'catalogue');
?>

<?php if ($flashOk !== ''): ?>
  <div class="adm-alert adm-alert-ok"><?= sgmcEsc($flashOk) ?></div>
<?php endif; ?>
<?php if ($flashErr !== ''): ?>
  <div class="adm-alert adm-alert-err"><?= sgmcEsc($flashErr) ?></div>
<?php endif; ?>

<div class="adm-card" id="pdf">
  <div class="adm-card-head">
    <h2 class="adm-card-title">Active Company Profile &amp; Product Catalogue PDF</h2>
    <?php if ($pdfExists): ?>
      <a href="../<?= sgmcEsc($pdfRelative) ?>" target="_blank" rel="noopener" class="adm-btn adm-btn-sm">Preview Current PDF</a>
    <?php endif; ?>
  </div>
  <div class="adm-grid-2">
    <div>
      <p><strong>File Path:</strong> <code><?= sgmcEsc($pdfRelative) ?></code></p>
      <p><strong>File Size:</strong> <?= sgmcEsc($pdfSizeMb) ?></p>
      <p><strong>Last Updated:</strong> <?= sgmcEsc($pdfUpdated) ?></p>
    </div>
    <form method="post" action="catalogue.php" enctype="multipart/form-data">
      <input type="hidden" name="csrf_token" value="<?= sgmcEsc(sgmcCsrfToken()) ?>" />
      <input type="hidden" name="action" value="upload_pdf" />
      <div class="adm-field">
        <label for="catalogue_pdf">Upload New Company Profile &amp; Catalogue PDF (max 25 MB)</label>
        <input id="catalogue_pdf" name="catalogue_pdf" type="file" accept=".pdf,application/pdf" class="adm-input" required />
      </div>
      <button type="submit" class="adm-btn adm-btn-primary">Replace Active PDF</button>
    </form>
  </div>
</div>

<div class="adm-card">
  <div class="adm-card-head">
    <h2 class="adm-card-title">Catalogue Email Requests (<?= count($leads) ?>)</h2>
    <a href="catalogue.php?export=csv" class="adm-btn adm-btn-primary adm-btn-sm">Export CSV</a>
  </div>
  <?php if ($leads === []): ?>
    <p style="color:var(--adm-muted);margin:0;">No catalogue requests logged yet.</p>
  <?php else: ?>
    <div class="adm-table-wrap">
      <table class="adm-table">
        <thead>
          <tr>
            <th>#</th>
            <th>Company &amp; Person</th>
            <th>Contact</th>
            <th>Location</th>
            <th>Requested On</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($leads as $l): ?>
            <tr>
              <td>#<?= (int) $l['id'] ?></td>
              <td>
                <strong><?= ($l['company_name'] ?? '') !== '' ? sgmcEsc((string) $l['company_name']) : 'Quick Email Request' ?></strong><br />
                <span style="color:var(--adm-muted);"><?= sgmcEsc((string) ($l['person_name'] ?? '')) ?></span>
              </td>
              <td>
                <strong><?= sgmcEsc((string) $l['email']) ?></strong><br />
                <span style="color:var(--adm-muted);"><?= sgmcEsc((string) ($l['phone'] ?? '')) ?></span>
              </td>
              <td>
                <?php
                $locParts = array_filter([(string) ($l['city'] ?? ''), (string) ($l['country'] ?? '')], static fn(string $v): bool => $v !== '' && $v !== '-SELECT-');
                echo $locParts !== [] ? sgmcEsc(implode(', ', $locParts)) : '—';
                ?>
              </td>
              <td><?= sgmcEsc(substr((string) $l['created_at'], 0, 16)) ?></td>
              <td>
                <form method="post" action="catalogue.php" style="display:inline;" onsubmit="return confirm('Delete this entry?');">
                  <input type="hidden" name="csrf_token" value="<?= sgmcEsc(sgmcCsrfToken()) ?>" />
                  <input type="hidden" name="action" value="delete_lead" />
                  <input type="hidden" name="id" value="<?= (int) $l['id'] ?>" />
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

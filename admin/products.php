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
        $slug = trim((string) ($_POST['slug'] ?? ''));

        if ($action === 'save_product' && $slug !== '' && isset($PRODUCT_BY_SLUG[$slug])) {
            $name = trim((string) ($_POST['name'] ?? ''));
            $shortDesc = trim((string) ($_POST['short_desc'] ?? ''));
            $detailedDesc = trim((string) ($_POST['detailed_desc'] ?? ''));
            $isActive = isset($_POST['is_active']) ? 1 : 0;
            $sortOrder = (int) ($_POST['sort_order'] ?? 0);

            if ($name === '') {
                $flashErr = 'Product title cannot be empty.';
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO product_overrides (slug, name, short_desc, detailed_desc, is_active, sort_order, updated_at)
                     VALUES (:slug, :name, :short_desc, :detailed_desc, :is_active, :sort_order, CURRENT_TIMESTAMP)
                     ON CONFLICT(slug) DO UPDATE SET
                       name = excluded.name,
                       short_desc = excluded.short_desc,
                       detailed_desc = excluded.detailed_desc,
                       is_active = excluded.is_active,
                       sort_order = excluded.sort_order,
                       updated_at = CURRENT_TIMESTAMP'
                );
                $stmt->execute([
                    ':slug' => $slug,
                    ':name' => $name,
                    ':short_desc' => $shortDesc,
                    ':detailed_desc' => $detailedDesc,
                    ':is_active' => $isActive,
                    ':sort_order' => $sortOrder,
                ]);

                // Optional primary image replacement.
                if (isset($_FILES['primary_image']) && ($_FILES['primary_image']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
                    $ext = strtolower(pathinfo((string) ($_FILES['primary_image']['name'] ?? ''), PATHINFO_EXTENSION));
                    if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                        $relImg = (string) ($PRODUCT_BY_SLUG[$slug]['image'] ?? '');
                        if ($relImg !== '') {
                            $target = dirname(__DIR__) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relImg);
                            @move_uploaded_file((string) $_FILES['primary_image']['tmp_name'], $target);
                        }
                    }
                }

                $flashOk = 'Updated "' . $name . '" successfully.';
            }
        } elseif ($action === 'reset_product' && $slug !== '') {
            $stmt = $pdo->prepare('DELETE FROM product_overrides WHERE slug = :slug');
            $stmt->execute([':slug' => $slug]);
            $flashOk = 'Reset "' . $slug . '" to default catalogue content.';
        }
    }
}

$overrides = [];
foreach ($pdo->query('SELECT * FROM product_overrides')->fetchAll() as $row) {
    $overrides[(string) $row['slug']] = $row;
}

$editSlug = trim((string) ($_GET['edit'] ?? ''));
$editItem = ($editSlug !== '' && isset($PRODUCT_BY_SLUG[$editSlug])) ? $PRODUCT_BY_SLUG[$editSlug] : null;
$editOv = ($editSlug !== '' && isset($overrides[$editSlug])) ? $overrides[$editSlug] : null;

sgmcAdminHeader('Product Catalogue Manager', 'products');
?>

<?php if ($flashOk !== ''): ?>
  <div class="adm-alert adm-alert-ok"><?= sgmcEsc($flashOk) ?></div>
<?php endif; ?>
<?php if ($flashErr !== ''): ?>
  <div class="adm-alert adm-alert-err"><?= sgmcEsc($flashErr) ?></div>
<?php endif; ?>

<?php if ($editItem !== null): ?>
  <?php
  $curName = ($editOv['name'] ?? '') !== '' ? (string) $editOv['name'] : (string) $editItem['name'];
  $curShort = ($editOv['short_desc'] ?? '') !== '' ? (string) $editOv['short_desc'] : (string) ($editItem['shortDesc'] ?? '');
  $curDetailed = ($editOv['detailed_desc'] ?? '') !== '' ? (string) $editOv['detailed_desc'] : (string) ($editItem['detailedDesc'] ?? '');
  $curActive = $editOv !== null ? ((int) $editOv['is_active'] === 1) : true;
  $curOrder = $editOv !== null ? (int) $editOv['sort_order'] : ((int) array_search($editSlug, $PRODUCTS_PAGE_SLUGS, true) + 1);
  ?>
  <div class="adm-card">
    <div class="adm-card-head">
      <h2 class="adm-card-title">Edit Product: <?= sgmcEsc($curName) ?></h2>
      <a href="products.php" class="adm-btn adm-btn-sm">&larr; Back to All Products</a>
    </div>
    <form method="post" action="products.php?edit=<?= rawurlencode($editSlug) ?>" enctype="multipart/form-data">
      <input type="hidden" name="csrf_token" value="<?= sgmcEsc(sgmcCsrfToken()) ?>" />
      <input type="hidden" name="action" value="save_product" />
      <input type="hidden" name="slug" value="<?= sgmcEsc($editSlug) ?>" />

      <div class="adm-grid-2">
        <div>
          <div class="adm-field">
            <label for="name">Category Title</label>
            <input id="name" name="name" type="text" class="adm-input" value="<?= sgmcEsc($curName) ?>" required />
          </div>
          <div class="adm-field">
            <label for="short_desc">Short Description (Card Preview)</label>
            <textarea id="short_desc" name="short_desc" class="adm-textarea"><?= sgmcEsc($curShort) ?></textarea>
          </div>
          <div class="adm-field">
            <label for="detailed_desc">Detailed Description (Specifications Modal)</label>
            <textarea id="detailed_desc" name="detailed_desc" class="adm-textarea"><?= sgmcEsc($curDetailed) ?></textarea>
          </div>
        </div>
        <div>
          <div class="adm-field">
            <label for="sort_order">Display Order</label>
            <input id="sort_order" name="sort_order" type="number" class="adm-input" value="<?= $curOrder ?>" min="1" max="100" />
          </div>
          <div class="adm-field">
            <label style="display:flex;align-items:center;gap:8px;cursor:pointer;">
              <input type="checkbox" name="is_active" value="1"<?= $curActive ? ' checked' : '' ?> />
              <span>Visible on Products Page</span>
            </label>
          </div>
          <div class="adm-field">
            <label>Current Primary Image</label>
            <img src="../<?= sgmcEsc((string) $editItem['image']) ?>" alt="" style="width:160px;height:110px;object-fit:cover;border-radius:8px;border:1px solid var(--adm-border);display:block;margin-bottom:8px;" />
            <label for="primary_image">Replace Primary Image (JPG/PNG/WEBP)</label>
            <input id="primary_image" name="primary_image" type="file" accept="image/jpeg,image/png,image/webp" class="adm-input" />
          </div>
        </div>
      </div>
      <div style="display:flex;gap:10px;flex-wrap:wrap;">
        <button type="submit" class="adm-btn adm-btn-primary">Save Product Changes</button>
      </div>
    </form>
  </div>
<?php endif; ?>

<div class="adm-card">
  <div class="adm-card-head">
    <h2 class="adm-card-title">All Product Categories (<?= count($PRODUCTS_PAGE_SLUGS) ?>)</h2>
    <a href="../products.php" target="_blank" rel="noopener" class="adm-btn adm-btn-sm">Preview Products Page</a>
  </div>
  <div class="adm-table-wrap">
    <table class="adm-table">
      <thead>
        <tr>
          <th>Order</th>
          <th>Image</th>
          <th>Category Title</th>
          <th>Visibility</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($PRODUCTS_PAGE_SLUGS as $idx => $slug): ?>
          <?php
          $item = $PRODUCT_BY_SLUG[$slug];
          $ov = $overrides[$slug] ?? null;
          $title = ($ov && $ov['name'] !== '') ? (string) $ov['name'] : (string) $item['name'];
          $active = $ov ? ((int) $ov['is_active'] === 1) : true;
          $order = $ov ? (int) $ov['sort_order'] : ($idx + 1);
          ?>
          <tr>
            <td>#<?= $order ?></td>
            <td><img src="../<?= sgmcEsc((string) $item['image']) ?>" alt="" style="width:52px;height:38px;object-fit:cover;border-radius:6px;" /></td>
            <td>
              <strong><?= sgmcEsc($title) ?></strong><br />
              <span style="color:var(--adm-muted);font-size:12px;"><?= sgmcEsc($slug) ?></span>
            </td>
            <td>
              <span class="adm-badge <?= $active ? 'adm-badge--won' : 'adm-badge--closed' ?>">
                <?= $active ? 'Published' : 'Hidden' ?>
              </span>
            </td>
            <td style="white-space:nowrap;">
              <a href="products.php?edit=<?= rawurlencode($slug) ?>" class="adm-btn adm-btn-sm">Edit</a>
              <?php if ($ov !== null): ?>
                <form method="post" action="products.php" style="display:inline;">
                  <input type="hidden" name="csrf_token" value="<?= sgmcEsc(sgmcCsrfToken()) ?>" />
                  <input type="hidden" name="action" value="reset_product" />
                  <input type="hidden" name="slug" value="<?= sgmcEsc($slug) ?>" />
                  <button type="submit" class="adm-btn adm-btn-sm">Reset Default</button>
                </form>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php sgmcAdminFooter(); ?>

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
        if ($action === 'save_settings') {
            $keys = ['company_name', 'contact_person', 'phone', 'whatsapp', 'email', 'address', 'business_hours', 'iso_badge', 'since_badge'];
            $stmt = $pdo->prepare(
                'INSERT INTO site_settings (setting_key, setting_value, updated_at)
                 VALUES (:k, :v, CURRENT_TIMESTAMP)
                 ON CONFLICT(setting_key) DO UPDATE SET setting_value = excluded.setting_value, updated_at = CURRENT_TIMESTAMP'
            );
            foreach ($keys as $k) {
                $val = trim((string) ($_POST[$k] ?? ''));
                if ($val !== '') {
                    $stmt->execute([':k' => $k, ':v' => $val]);
                }
            }
            $flashOk = 'Website contact & business settings saved.';
        } elseif ($action === 'change_password') {
            $curPass = (string) ($_POST['current_password'] ?? '');
            $newPass = (string) ($_POST['new_password'] ?? '');
            $confirmPass = (string) ($_POST['confirm_password'] ?? '');

            $stmt = $pdo->prepare('SELECT password_hash FROM admins WHERE id = :id LIMIT 1');
            $stmt->execute([':id' => (int) $_SESSION['sgmc_admin_id']]);
            $hash = (string) $stmt->fetchColumn();

            if (!password_verify($curPass, $hash)) {
                $flashErr = 'Current password is incorrect.';
            } elseif (strlen($newPass) < 6) {
                $flashErr = 'New password must be at least 6 characters.';
            } elseif ($newPass !== $confirmPass) {
                $flashErr = 'New password and confirmation do not match.';
            } else {
                $up = $pdo->prepare('UPDATE admins SET password_hash = :h WHERE id = :id');
                $up->execute([
                    ':h' => password_hash($newPass, PASSWORD_DEFAULT),
                    ':id' => (int) $_SESSION['sgmc_admin_id'],
                ]);
                $flashOk = 'Admin password updated successfully.';
            }
        }
    }
}

$cur = array_merge($SITE_SETTINGS, sgmcGetSettings());

sgmcAdminHeader('Site Settings & Account', 'settings');
?>

<?php if ($flashOk !== ''): ?>
  <div class="adm-alert adm-alert-ok"><?= sgmcEsc($flashOk) ?></div>
<?php endif; ?>
<?php if ($flashErr !== ''): ?>
  <div class="adm-alert adm-alert-err"><?= sgmcEsc($flashErr) ?></div>
<?php endif; ?>

<div class="adm-grid-2">
  <div class="adm-card">
    <div class="adm-card-head">
      <h2 class="adm-card-title">Business &amp; Contact Settings</h2>
    </div>
    <form method="post" action="settings.php">
      <input type="hidden" name="csrf_token" value="<?= sgmcEsc(sgmcCsrfToken()) ?>" />
      <input type="hidden" name="action" value="save_settings" />

      <div class="adm-field">
        <label for="company_name">Company Name</label>
        <input id="company_name" name="company_name" type="text" class="adm-input" value="<?= sgmcEsc((string) $cur['company_name']) ?>" required />
      </div>
      <div class="adm-field">
        <label for="contact_person">Contact Person</label>
        <input id="contact_person" name="contact_person" type="text" class="adm-input" value="<?= sgmcEsc((string) $cur['contact_person']) ?>" required />
      </div>
      <div class="adm-field">
        <label for="phone">Phone Number</label>
        <input id="phone" name="phone" type="text" class="adm-input" value="<?= sgmcEsc((string) $cur['phone']) ?>" required />
      </div>
      <div class="adm-field">
        <label for="whatsapp">WhatsApp Number (digits with country code)</label>
        <input id="whatsapp" name="whatsapp" type="text" class="adm-input" value="<?= sgmcEsc((string) $cur['whatsapp']) ?>" required />
      </div>
      <div class="adm-field">
        <label for="email">Inquiry Email</label>
        <input id="email" name="email" type="email" class="adm-input" value="<?= sgmcEsc((string) $cur['email']) ?>" required />
      </div>
      <div class="adm-field">
        <label for="business_hours">Business Hours</label>
        <input id="business_hours" name="business_hours" type="text" class="adm-input" value="<?= sgmcEsc((string) $cur['business_hours']) ?>" required />
      </div>
      <div class="adm-field">
        <label for="address">Factory Address</label>
        <textarea id="address" name="address" class="adm-textarea" required><?= sgmcEsc((string) $cur['address']) ?></textarea>
      </div>
      <button type="submit" class="adm-btn adm-btn-primary">Save Settings</button>
    </form>
  </div>

  <div class="adm-card" id="password">
    <div class="adm-card-head">
      <h2 class="adm-card-title">Admin Account Password</h2>
    </div>
    <form method="post" action="settings.php#password">
      <input type="hidden" name="csrf_token" value="<?= sgmcEsc(sgmcCsrfToken()) ?>" />
      <input type="hidden" name="action" value="change_password" />

      <div class="adm-field">
        <label for="current_password">Current Password</label>
        <input id="current_password" name="current_password" type="password" class="adm-input" required />
      </div>
      <div class="adm-field">
        <label for="new_password">New Password (min 6 chars)</label>
        <input id="new_password" name="new_password" type="password" class="adm-input" minlength="6" required />
      </div>
      <div class="adm-field">
        <label for="confirm_password">Confirm New Password</label>
        <input id="confirm_password" name="confirm_password" type="password" class="adm-input" minlength="6" required />
      </div>
      <button type="submit" class="adm-btn adm-btn-dark">Update Password</button>
    </form>
  </div>
</div>

<?php sgmcAdminFooter(); ?>

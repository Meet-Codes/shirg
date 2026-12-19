<?php
declare(strict_types=1);

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Location: index.php');
    exit;
}

$formMode = trim((string) ($_POST['form_mode'] ?? 'quick'));
$companyName = trim((string) ($_POST['company_name'] ?? ''));
$personName = trim((string) ($_POST['person_name'] ?? ''));
$phone = trim((string) ($_POST['phone'] ?? ''));
$email = trim((string) ($_POST['email'] ?? ''));
$city = trim((string) ($_POST['city'] ?? ''));
$country = trim((string) ($_POST['country'] ?? ''));

$isValidEmail = (bool) filter_var($email, FILTER_VALIDATE_EMAIL);
$err = null;
if ($formMode === 'profile') {
    if ($companyName === '') {
        $err = 'Please enter your company name.';
    } elseif ($personName === '') {
        $err = 'Please enter your name.';
    } elseif (strlen($phone) < 6) {
        $err = 'Please enter a valid contact number.';
    } elseif (!$isValidEmail) {
        $err = 'Please enter a valid email address.';
    } elseif ($city === '') {
        $err = 'Please enter your city.';
    } elseif ($country === '' || $country === '-SELECT-') {
        $err = 'Please select your country.';
    }
} elseif (!$isValidEmail) {
    $err = 'Please enter a valid email address.';
}

$isValid = ($err === null);

if ($isValid) {
    require_once __DIR__ . '/includes/db.php';
    try {
        $stmt = sgmcDb()->prepare(
            'INSERT INTO catalogue_requests (company_name, person_name, phone, email, city, country, source_page)
             VALUES (:co, :pe, :ph, :em, :ci, :cn, :src)'
        );
        $stmt->execute([
            ':co' => $companyName,
            ':pe' => $personName,
            ':ph' => $phone,
            ':em' => $email,
            ':ci' => $city,
            ':cn' => $country,
            ':src' => substr((string) ($_SERVER['HTTP_REFERER'] ?? 'website'), 0, 255),
        ]);
        sgmcTrackEvent('catalogue_submit', '/catalogue_submit.php', $companyName !== '' ? $companyName : $email);
    } catch (Throwable $e) {
        // Non-blocking fallback.
    }
}

$ok = $isValid;
$message = $isValid
    ? 'Thank you! Your Company Profile & Catalogue PDF download is starting.'
    : ($err ?? 'Please enter a valid email address.');

$accept = (string) ($_SERVER['HTTP_ACCEPT'] ?? '');
$xhr = strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? ''));

if (str_contains($accept, 'application/json') || $xhr === 'xmlhttprequest') {
    header('Content-Type: application/json; charset=utf-8');
    if (!$ok) {
        http_response_code(422);
    }
    echo json_encode([
        'ok' => $ok,
        'message' => $message,
        'downloadUrl' => $ok ? 'assets/docs/shree-gurukrupa-metal-cast-catalogue.pdf' : null,
    ]);
    exit;
}

require_once __DIR__ . '/includes/data.php';
require_once __DIR__ . '/includes/page-title.php';

$pageTitle = 'Catalogue Request | Shree Gurukrupa Metal Cast';
$activePage = '';

require __DIR__ . '/includes/head.php';
require __DIR__ . '/includes/header.php';
renderPageTitle('Company Catalogue');
?>
      <section class="about-section section-padding">
        <div class="container">
          <div class="row">
            <div class="col col-md-8 col-md-offset-2 text-center">
              <div class="form-feedback-msg <?= $ok ? 'success' : 'error' ?>">
                <?= e($message) ?>
              </div>
              <div class="btns mt-24">
                <?php if ($ok): ?>
                  <a href="assets/docs/shree-gurukrupa-metal-cast-catalogue.pdf" download class="theme-btn-s2">
                    Download Company Catalogue (PDF)
                  </a>
                <?php endif; ?>
                <a href="index.php" class="theme-btn-s2">Back to Home</a>
              </div>
            </div>
          </div>
        </div>
      </section>
<?php
require __DIR__ . '/includes/footer.php';

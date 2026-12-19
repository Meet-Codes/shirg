<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/data.php';
require_once __DIR__ . '/includes/page-title.php';

$QUANTITY_UNITS = ['Pcs', 'Cartons', 'Tons', 'Kgs'];
$VALID_PRODUCT_CATEGORIES = array_merge(
    array_map(static fn(array $p): string => $p['name'], $PRODUCTS_PAGE_ITEMS),
    ['Custom / Other Metal Component']
);

$requestedProduct = trim((string) ($_GET['product'] ?? ''));

$formData = [
    'company_name' => '',
    'your_name' => '',
    'Country' => '-SELECT-',
    'your_email' => '',
    'your_phone' => '',
    'company_website' => '',
    'product_category' => in_array($requestedProduct, $VALID_PRODUCT_CATEGORIES, true) ? $requestedProduct : '',
    'required_quantity' => '',
    'quantity_unit' => 'Pcs',
    'estimated_order_value' => '',
    'your_message' => '',
];
$feedback = null;

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $formData['company_name'] = trim((string) ($_POST['company_name'] ?? ''));
    $formData['your_name'] = trim((string) ($_POST['your_name'] ?? ''));
    $formData['Country'] = trim((string) ($_POST['Country'] ?? '-SELECT-'));
    $formData['your_email'] = trim((string) ($_POST['your_email'] ?? ''));
    $formData['your_phone'] = trim((string) ($_POST['your_phone'] ?? ''));
    $formData['company_website'] = trim((string) ($_POST['company_website'] ?? ''));
    $formData['product_category'] = trim((string) ($_POST['product_category'] ?? ''));
    $formData['required_quantity'] = trim((string) ($_POST['required_quantity'] ?? ''));
    $formData['quantity_unit'] = trim((string) ($_POST['quantity_unit'] ?? 'Pcs'));
    $formData['estimated_order_value'] = trim((string) ($_POST['estimated_order_value'] ?? ''));
    $formData['your_message'] = trim((string) ($_POST['your_message'] ?? ''));

    $errorMsg = null;
    if ($formData['company_name'] === '') {
        $errorMsg = 'Please enter your company name.';
    } elseif ($formData['your_name'] === '') {
        $errorMsg = 'Please enter your name.';
    } elseif (strlen($formData['your_phone']) < 6) {
        $errorMsg = 'Please enter a valid contact number.';
    } elseif (!filter_var($formData['your_email'], FILTER_VALIDATE_EMAIL)) {
        $errorMsg = 'Please enter a valid email address.';
    } elseif ($formData['Country'] === '' || $formData['Country'] === '-SELECT-') {
        $errorMsg = 'Please select your country.';
    } elseif ($formData['product_category'] === '') {
        $errorMsg = 'Please select a product category.';
    } elseif ($formData['required_quantity'] === '' || !is_numeric($formData['required_quantity']) || (float) $formData['required_quantity'] <= 0) {
        $errorMsg = 'Please enter a valid required quantity.';
    } elseif (!in_array($formData['quantity_unit'], $QUANTITY_UNITS, true)) {
        $errorMsg = 'Please select a valid quantity unit.';
    } elseif ($formData['your_message'] === '') {
        $errorMsg = 'Please enter your inquiry message.';
    }

    if ($errorMsg === null && isset($_FILES['visiting_card']) && ($_FILES['visiting_card']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $cardFile = $_FILES['visiting_card'];
        $allowedExt = ['jpg', 'jpeg', 'png', 'webp'];
        $ext = strtolower(pathinfo((string) ($cardFile['name'] ?? ''), PATHINFO_EXTENSION));
        if (($cardFile['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
            $errorMsg = 'Could not upload the visiting card image. Please try again.';
        } elseif (!in_array($ext, $allowedExt, true)) {
            $errorMsg = 'Visiting card must be a JPG, PNG, or WEBP image.';
        } elseif (($cardFile['size'] ?? 0) > 5 * 1024 * 1024) {
            $errorMsg = 'Visiting card image must be 5 MB or smaller.';
        }
    }

    if ($errorMsg === null && isset($_FILES['technical_drawing']) && ($_FILES['technical_drawing']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $drawFile = $_FILES['technical_drawing'];
        $allowedDrawExt = ['pdf', 'jpg', 'jpeg', 'png', 'webp', 'dwg', 'dxf'];
        $drawExt = strtolower(pathinfo((string) ($drawFile['name'] ?? ''), PATHINFO_EXTENSION));
        if (($drawFile['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
            $errorMsg = 'Could not upload the technical drawing file. Please try again.';
        } elseif (!in_array($drawExt, $allowedDrawExt, true)) {
            $errorMsg = 'Technical drawing must be PDF, JPG, PNG, WEBP, DWG, or DXF.';
        } elseif (($drawFile['size'] ?? 0) > 10 * 1024 * 1024) {
            $errorMsg = 'Technical drawing file must be 10 MB or smaller.';
        }
    }

    if ($errorMsg !== null) {
        $feedback = ['ok' => false, 'type' => 'error', 'message' => $errorMsg];
    } else {
        $uploadDir = sgmcStorageDir() . DIRECTORY_SEPARATOR . 'uploads';
        $savedCardPath = '';
        $savedDrawPath = '';

        if (isset($_FILES['visiting_card']) && ($_FILES['visiting_card']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo((string) ($_FILES['visiting_card']['name'] ?? ''), PATHINFO_EXTENSION));
            $fname = 'card_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
            if (@move_uploaded_file((string) $_FILES['visiting_card']['tmp_name'], $uploadDir . DIRECTORY_SEPARATOR . $fname)) {
                $savedCardPath = $fname;
            }
        }

        if (isset($_FILES['technical_drawing']) && ($_FILES['technical_drawing']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
            $dext = strtolower(pathinfo((string) ($_FILES['technical_drawing']['name'] ?? ''), PATHINFO_EXTENSION));
            $dfname = 'draw_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $dext;
            if (@move_uploaded_file((string) $_FILES['technical_drawing']['tmp_name'], $uploadDir . DIRECTORY_SEPARATOR . $dfname)) {
                $savedDrawPath = $dfname;
            }
        }

        try {
            $stmt = sgmcDb()->prepare(
                'INSERT INTO inquiries (
                    company_name, contact_person, phone, email, country, website,
                    product_category, required_quantity, quantity_unit, estimated_order_value,
                    message, visiting_card_path, technical_drawing_path, status
                ) VALUES (
                    :company_name, :contact_person, :phone, :email, :country, :website,
                    :product_category, :required_quantity, :quantity_unit, :estimated_order_value,
                    :message, :visiting_card_path, :technical_drawing_path, "New"
                )'
            );
            $stmt->execute([
                ':company_name' => $formData['company_name'],
                ':contact_person' => $formData['your_name'],
                ':phone' => $formData['your_phone'],
                ':email' => $formData['your_email'],
                ':country' => $formData['Country'],
                ':website' => $formData['company_website'],
                ':product_category' => $formData['product_category'],
                ':required_quantity' => $formData['required_quantity'],
                ':quantity_unit' => $formData['quantity_unit'],
                ':estimated_order_value' => $formData['estimated_order_value'],
                ':message' => $formData['your_message'],
                ':visiting_card_path' => $savedCardPath,
                ':technical_drawing_path' => $savedDrawPath,
            ]);
            sgmcTrackEvent('rfq_submit', '/contacts.php', $formData['product_category']);
        } catch (Throwable $e) {
            // Keep WhatsApp inquiry flow resilient even if DB write fails.
        }

        $feedback = [
            'ok' => true,
            'type' => 'success',
            'message' => 'Thank you for your inquiry. Our team will get back to you shortly.',
        ];
        $formData = [
            'company_name' => '',
            'your_name' => '',
            'Country' => '-SELECT-',
            'your_email' => '',
            'your_phone' => '',
            'company_website' => '',
            'product_category' => '',
            'required_quantity' => '',
            'quantity_unit' => 'Pcs',
            'estimated_order_value' => '',
            'your_message' => '',
        ];
    }

    $accept = (string) ($_SERVER['HTTP_ACCEPT'] ?? '');
    $xhr = strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? ''));
    if (str_contains($accept, 'application/json') || $xhr === 'xmlhttprequest') {
        header('Content-Type: application/json; charset=utf-8');
        if (!$feedback['ok']) {
            http_response_code(422);
        }
        echo json_encode([
            'ok' => $feedback['ok'],
            'message' => $feedback['message'],
        ]);
        exit;
    }
}

$pageTitle = 'Contacts | Shree Gurukrupa Metal Cast';
$activePage = '';

require __DIR__ . '/includes/head.php';
require __DIR__ . '/includes/header.php';
renderPageTitle('Contact Us', 'assets/images/banner-contact.jpg');
?>
      <section class="contact-pg-section section-padding">
        <div class="container">
          <div class="row">
            <div class="col col-md-8 col-md-offset-2">
              <div class="section-title-s3">
                <h2>Shree Gurukrupa Metal Cast</h2>
              </div>
            </div>
          </div>
          <div class="row">
            <div class="col col-xs-12">
              <div class="contact-info clearfix">
                <div>
                  <div class="icon">
                    <i class="ti-target" aria-hidden="true"></i>
                  </div>
                  <h3>Address</h3>
                  <p>
                    Gokul Nagar 4, Opp. Fortune Hotel, 150 FT Ring Road, Rajkot - 360004,
                    Gujarat, India.
                  </p>
                </div>
                <div>
                  <div class="icon">
                    <i class="ti-mobile" aria-hidden="true"></i>
                  </div>
                  <h3>Contact Person</h3>
                  <p>
                    Nayank Akbari :
                    <a href="tel:+917984859934">+91 79848 59934</a>
                  </p>
                  <p class="sg-contact-hours">Mon – Sat · 9:00 AM – 7:00 PM IST</p>
                </div>
                <div>
                  <div class="icon">
                    <i class="ti-email" aria-hidden="true"></i>
                  </div>
                  <h3>Email</h3>
                  <p>
                    <a href="mailto:info@shreegurukrupametal.com">
                      info@shreegurukrupametal.com
                    </a>
                  </p>
                </div>
              </div>

              <div class="row contact-media-row">
                <div class="col col-md-6">
                  <div class="contact-photo-holder">
                    <img src="assets/images/contact.jpg" alt="Shree Gurukrupa Metal Cast office and component samples" />
                  </div>
                </div>
                <div class="col col-md-6">
                  <iframe
                    title="Shree Gurukrupa Metal Cast Location Map"
                    src="https://maps.google.com/maps?q=Gokul+Nagar+4,+150+FT+Ring+Road,+Rajkot,+Gujarat+360004,+India&amp;output=embed"
                    class="contact-map-frame"
                    allowfullscreen=""
                  ></iframe>
                </div>
              </div>
            </div>
          </div>
        </div>
      </section>

      <section id="inquiry" class="about-section section-padding bg-1">
        <div class="container">
          <div class="row">
            <div class="col col-md-10 col-md-offset-1">
              <div class="section-title-s3">
                <h2>Product Inquiry</h2>
              </div>
              <div class="sg-rfq-hours-bar">
                <span class="sg-rfq-hours-item">
                  <i class="fa fa-clock-o" aria-hidden="true"></i>
                  Mon – Sat · 9:00 AM – 7:00 PM IST
                </span>
                <span class="sg-rfq-hours-item">
                  <i class="fa fa-file-text-o" aria-hidden="true"></i>
                  Drawing &amp; sample feasibility review
                </span>
                <a
                  href="assets/docs/shree-gurukrupa-metal-cast-catalogue.pdf"
                  download
                  data-profile-download="true"
                  class="sg-rfq-pdf-btn"
                >
                  <i class="fa fa-download" aria-hidden="true"></i>
                  Download Company Catalogue (PDF)
                </a>
              </div>
            </div>
          </div>
          <div class="row">
            <div class="col col-md-5">
              <div class="inquiry-photo-holder">
                <img src="assets/images/inquiry.jpg" alt="Precision brass components and engineering drawing" />
              </div>
            </div>
            <div class="col col-md-7">
              <div class="contact-form-card">
                <form id="inquiryForm" action="contacts.php" method="post" enctype="multipart/form-data" novalidate>
                <div class="row clearfix">
                  <div class="col-md-6 col-sm-6 col-xs-12">
                    <div class="form-group">
                      <input
                        type="text"
                        name="company_name"
                        autocomplete="organization"
                        aria-label="Company Name"
                        class="form-control"
                        value="<?= e($formData['company_name']) ?>"
                        placeholder="Company Name *"
                        required
                      />
                    </div>
                  </div>
                  <div class="col-md-6 col-sm-6 col-xs-12">
                    <div class="form-group">
                      <input
                        type="text"
                        name="your_name"
                        autocomplete="name"
                        aria-label="Person Name"
                        class="form-control"
                        value="<?= e($formData['your_name']) ?>"
                        placeholder="Person Name *"
                        required
                      />
                    </div>
                  </div>
                  <div class="col-md-6 col-sm-6 col-xs-12">
                    <div class="form-group">
                      <input
                        type="tel"
                        name="your_phone"
                        autocomplete="tel"
                        aria-label="Contact Number"
                        class="form-control"
                        value="<?= e($formData['your_phone']) ?>"
                        placeholder="Contact Number *"
                        required
                      />
                    </div>
                  </div>
                  <div class="col-md-6 col-sm-6 col-xs-12">
                    <div class="form-group">
                      <input
                        type="email"
                        name="your_email"
                        autocomplete="email"
                        aria-label="Email Address"
                        class="form-control required email"
                        value="<?= e($formData['your_email']) ?>"
                        placeholder="Email Address *"
                        required
                      />
                    </div>
                  </div>
                  <div class="col-md-6 col-sm-6 col-xs-12">
                    <div class="form-group">
                      <select
                        id="your_country"
                        name="Country"
                        autocomplete="country-name"
                        aria-label="Country"
                        class="form-control"
                        required
                      >
                        <?php foreach ($COUNTRIES as $c): ?>
                          <option
                            value="<?= e($c[0]) ?>"
                            <?= $formData['Country'] === $c[0] ? 'selected' : '' ?>
                          >
                            <?= e($c[1]) ?>
                          </option>
                        <?php endforeach; ?>
                      </select>
                    </div>
                  </div>
                  <div class="col-md-6 col-sm-6 col-xs-12">
                    <div class="form-group">
                      <input
                        type="url"
                        name="company_website"
                        autocomplete="url"
                        aria-label="Company Website"
                        class="form-control"
                        value="<?= e($formData['company_website']) ?>"
                        placeholder="Company Website (Optional)"
                      />
                    </div>
                  </div>
                  <div class="col-md-6 col-sm-6 col-xs-12">
                    <div class="form-group">
                      <select
                        id="product_category"
                        name="product_category"
                        aria-label="Product Category"
                        class="form-control"
                        required
                      >
                        <option value="">Select Product Category *</option>
                        <?php foreach ($PRODUCTS_PAGE_ITEMS as $prod): ?>
                          <option
                            value="<?= e($prod['name']) ?>"
                            <?= $formData['product_category'] === $prod['name'] ? 'selected' : '' ?>
                          >
                            <?= e($prod['name']) ?>
                          </option>
                        <?php endforeach; ?>
                        <option
                          value="Custom / Other Metal Component"
                          <?= $formData['product_category'] === 'Custom / Other Metal Component' ? 'selected' : '' ?>
                        >
                          Custom / Other Metal Component
                        </option>
                      </select>
                    </div>
                  </div>
                  <div class="col-md-6 col-sm-6 col-xs-12">
                    <div class="form-group inquiry-qty-group">
                      <input
                        type="number"
                        name="required_quantity"
                        min="1"
                        step="any"
                        aria-label="Required Quantity"
                        class="form-control"
                        value="<?= e($formData['required_quantity']) ?>"
                        placeholder="Required Quantity *"
                        required
                      />
                      <select
                        name="quantity_unit"
                        aria-label="Quantity Unit"
                        class="form-control inquiry-qty-unit"
                        required
                      >
                        <?php foreach ($QUANTITY_UNITS as $unit): ?>
                          <option
                            value="<?= e($unit) ?>"
                            <?= $formData['quantity_unit'] === $unit ? 'selected' : '' ?>
                          >
                            <?= e($unit) ?>
                          </option>
                        <?php endforeach; ?>
                      </select>
                    </div>
                  </div>
                  <div class="col-md-6 col-sm-6 col-xs-12">
                    <div class="form-group">
                      <input
                        type="text"
                        name="estimated_order_value"
                        aria-label="Estimated Order Value"
                        class="form-control"
                        value="<?= e($formData['estimated_order_value']) ?>"
                        placeholder="Estimated Order Value (e.g. $5,000)"
                      />
                    </div>
                  </div>
                  <div class="col-md-6 col-sm-6 col-xs-12">
                    <div class="form-group">
                      <label class="inquiry-file-field" for="visiting_card">
                        <span class="inquiry-file-label">Visiting Card (Optional)</span>
                        <input
                          type="file"
                          id="visiting_card"
                          name="visiting_card"
                          accept="image/jpeg,image/png,image/webp"
                          class="form-control inquiry-file-input"
                        />
                      </label>
                    </div>
                  </div>
                  <div class="col-md-12 col-xs-12">
                    <div class="form-group">
                      <label class="inquiry-file-field" for="technical_drawing">
                        <span class="inquiry-file-label">Technical Drawing / Sample (Optional)</span>
                        <input
                          type="file"
                          id="technical_drawing"
                          name="technical_drawing"
                          accept=".pdf,.jpg,.jpeg,.png,.webp,.dwg,.dxf"
                          class="form-control inquiry-file-input"
                        />
                      </label>
                    </div>
                  </div>
                  <div class="col-md-12 col-xs-12">
                    <div class="form-group">
                      <textarea
                        name="your_message"
                        rows="4"
                        aria-label="Your Message"
                        class="form-control textarea required"
                        placeholder="Your Message / Specifications *"
                        required
                      ><?= e($formData['your_message']) ?></textarea>
                    </div>
                  </div>
                </div>
                <div class="row">
                  <div class="col-md-12">
                    <button type="submit" class="theme-btn-s2">Submit now</button>
                    <div
                      id="inquiryFeedback"
                      class="form-feedback-msg<?= $feedback ? ' ' . e($feedback['type']) : '' ?>"
                      <?= $feedback ? '' : 'hidden' ?>
                    ><?= $feedback ? e($feedback['message']) : '' ?></div>
                  </div>
                </div>
              </form>
              </div>
            </div>
          </div>
        </div>
      </section>
<?php
require __DIR__ . '/includes/footer.php';

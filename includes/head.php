<?php
declare(strict_types=1);
$pageTitle = $pageTitle ?? 'Shree Gurukrupa Metal Cast | Metal Components Manufacturer Since 1996';
?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta name="author" content="Shree Gurukrupa Metal Cast" />
    <meta name="description" content="Shree Gurukrupa Metal Cast is a Rajkot-based metal components manufacturer established in 1996. Explore our brass, electrical, sanitary, automotive and precision metal components. ISO 9001:2015 certified." />
    <title><?= e($pageTitle) ?></title>
    <link rel="shortcut icon" type="image/x-icon" href="assets/images/favicon.png" />

    <!-- Google Fonts: Rajdhani, Work Sans, Roboto Mono -->
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link
      href="https://fonts.googleapis.com/css2?family=Rajdhani:wght@500;600;700&family=Roboto+Mono:wght@400;500;600&family=Work+Sans:wght@400;500;600;700&display=swap"
      rel="stylesheet"
    />

    <!-- Icon fonts -->
    <link href="assets/css/font-awesome.min.css" rel="stylesheet" />
    <link href="assets/css/themify-icons.css" rel="stylesheet" />
    <link href="assets/css/flaticon.css" rel="stylesheet" />

    <!-- Bootstrap core CSS -->
    <link href="assets/css/bootstrap.min.css" rel="stylesheet" />

    <!-- Plugins for this template -->
    <link href="assets/css/owl.carousel.css" rel="stylesheet" />
    <link href="assets/css/owl.theme.css" rel="stylesheet" />
    <link href="assets/css/slick.css" rel="stylesheet" />
    <link href="assets/css/slick-theme.css" rel="stylesheet" />
    <link href="assets/css/swiper.min.css" rel="stylesheet" />
    <link href="assets/css/odometer-theme-default.css" rel="stylesheet" />
    <link href="assets/css/jquery.fancybox.css" rel="stylesheet" />
    <link href="assets/css/style.css" rel="stylesheet" />
    <link href="assets/css/brand-design-system.css" rel="stylesheet" />
    <link href="assets/css/custom.css" rel="stylesheet" />
    <link href="assets/css/header.css" rel="stylesheet" />
    <?php
    $gaId = trim((string) ($SITE_SETTINGS['ga4_measurement_id'] ?? ''));
    $gaEnabled = (($SITE_SETTINGS['ga4_enabled'] ?? '0') === '1') && (bool) preg_match('/^G-[A-Z0-9]{4,}$/i', $gaId);
    $reqPath = (string) (parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/index.php'), PHP_URL_PATH) ?: '/index.php');
    if (function_exists('sgmcTrackEvent') && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
        sgmcTrackEvent('pageview', $reqPath);
    }
    if ($gaEnabled):
    ?>
    <!-- Google tag (gtag.js) -->
    <script async src="https://www.googletagmanager.com/gtag/js?id=<?= e($gaId) ?>"></script>
    <script>
      window.dataLayer = window.dataLayer || [];
      function gtag(){dataLayer.push(arguments);}
      gtag('js', new Date());
      gtag('config', <?= json_encode($gaId) ?>);
    </script>
    <?php endif; ?>
    <script>
      window.sgmcTrackGA = function (eventName, params) {
        if (typeof window.gtag === 'function') {
          window.gtag('event', eventName, params || {});
        }
      };
    </script>
  </head>
  <body>
    <div class="page-wrapper" id="pageWrapper">

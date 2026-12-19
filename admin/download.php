<?php
declare(strict_types=1);

require_once __DIR__ . '/_auth.php';
sgmcRequireAdmin();

$file = basename((string) ($_GET['file'] ?? ''));
if ($file === '' || !preg_match('/^[a-zA-Z0-9._-]+$/', $file)) {
    http_response_code(400);
    echo 'Invalid file.';
    exit;
}

$fullPath = sgmcStorageDir() . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . $file;
if (!is_file($fullPath)) {
    http_response_code(404);
    echo 'File not found.';
    exit;
}

$ext = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION));
$mimeMap = [
    'jpg' => 'image/jpeg',
    'jpeg' => 'image/jpeg',
    'png' => 'image/png',
    'webp' => 'image/webp',
    'pdf' => 'application/pdf',
];
$mime = $mimeMap[$ext] ?? 'application/octet-stream';
$inline = isset($_GET['inline']) && in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'pdf'], true);

header('Content-Type: ' . $mime);
header('Content-Length: ' . (string) filesize($fullPath));
header('Content-Disposition: ' . ($inline ? 'inline' : 'attachment') . '; filename="' . $file . '"');
readfile($fullPath);
exit;

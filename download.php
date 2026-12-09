<?php

require_once __DIR__ . '/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// The user must be logged in
if (!isset($_SESSION['profile']['id'])) {
    http_response_code(403);
    echo 'Please log in to download your files.';
    exit;
}
$userId = (int) $_SESSION['profile']['id'];

// item_id = one purchased item (a row in order_items); must be a positive integer
$itemId = filter_input(INPUT_GET, 'item_id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$itemId) {
    http_response_code(400);
    echo 'Invalid download request.';
    exit;
}

try {
    $pdo = db();

    // The item must belong to the logged-in user
    $stmt = $pdo->prepare(
        'SELECT oi.id, oi.downloaded_at, n.filename
         FROM order_items oi
         JOIN orders o ON o.id = oi.order_id
         JOIN notes  n ON n.id = oi.note_id
         WHERE oi.id = ? AND o.user_id = ?'
    );
    $stmt->execute([$itemId, $userId]);
    $item = $stmt->fetch();
} catch (PDOException $e) {
    error_log('Download lookup error: ' . $e->getMessage());
    http_response_code(500);
    echo 'Download is temporarily unavailable.';
    exit;
}

if (!$item) {
    http_response_code(403);
    echo 'You do not have permission to download this file.';
    exit;
}

if ($item['downloaded_at'] !== null) {
    http_response_code(403);
    echo 'This file has already been downloaded. One-time download limit reached.';
    exit;
}

// Path for the PDF notes directory
$baseDirectory = realpath(__DIR__ . DIRECTORY_SEPARATOR . 'pdf notes');
if ($baseDirectory === false) {
    http_response_code(500);
    echo 'Download folder is unavailable.';
    exit;
}

// Normalize the stored filename and build the absolute path
$relativeFilename = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $item['filename']);
$downloadPath = realpath($baseDirectory . DIRECTORY_SEPARATOR . $relativeFilename);

// Prevent directory traversal by verifying the path stays inside the notes folder
$prefix = $baseDirectory . DIRECTORY_SEPARATOR;
if ($downloadPath === false) {
    http_response_code(404);
    echo 'Requested file is missing or unreadable.';
    exit;
}
if (strncmp($downloadPath, $prefix, strlen($prefix)) !== 0) {
    http_response_code(403);
    echo 'Unauthorized file access.';
    exit;
}

// Checked before the download is used up, so a missing file never costs the user their download
if (!is_file($downloadPath) || !is_readable($downloadPath)) {
    http_response_code(404);
    echo 'Requested file is missing or unreadable.';
    exit;
}

// Use up the one-time download atomically: only one request can flip NULL -> now()
try {
    $claim = $pdo->prepare('UPDATE order_items SET downloaded_at = now() WHERE id = ? AND downloaded_at IS NULL');
    $claim->execute([$itemId]);
} catch (PDOException $e) {
    error_log('Download claim error: ' . $e->getMessage());
    http_response_code(500);
    echo 'Download is temporarily unavailable.';
    exit;
}

if ($claim->rowCount() !== 1) {
    http_response_code(403);
    echo 'This file has already been downloaded. One-time download limit reached.';
    exit;
}

$basename = basename($downloadPath);

header('Content-Description: File Transfer');
header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="' . $basename . '"');
header('Content-Transfer-Encoding: binary');
header('Cache-Control: must-revalidate, post-check=0, pre-check=0');
header('Expires: 0');
header('Pragma: public');
header('Content-Length: ' . filesize($downloadPath));

// Clean output buffer before sending the file
if (ob_get_level()) {
    ob_end_clean();
}

readfile($downloadPath);
exit;

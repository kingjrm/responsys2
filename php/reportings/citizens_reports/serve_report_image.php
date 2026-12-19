<?php
session_start();

// Only allow if logged in
// if (!isset($_SESSION['user']) || $_SESSION['user'] !== true) {
//     // http_response_code(403);
//     header('Location: ../../../components/forbidden.php');
//     exit;
// }

// Validate and sanitize the path
if (!isset($_GET['path'])) {
    http_response_code(400);
    exit('No image specified.');
}

$baseDir = realpath(__DIR__ . '/../../../');
$requested = realpath($baseDir . '/' . $_GET['path']);

// Prevent directory traversal
if (!$requested || strpos($requested, $baseDir) !== 0 || !file_exists($requested)) {
    http_response_code(404);
    exit('Image not found.');
}

// Output the image
$mime = mime_content_type($requested);

// If download=1 is set, force download
if (isset($_GET['download']) && $_GET['download'] == '1') {
    header('Content-Description: File Transfer');
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="' . basename($requested) . '"');
    header('Expires: 0');
    header('Cache-Control: must-revalidate');
    header('Pragma: public');
    header('Content-Length: ' . filesize($requested));
    readfile($requested);
    exit;
}

header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($requested));
readfile($requested);
exit;
?>
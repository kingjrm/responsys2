<?php
header("Access-Control-Allow-Origin: *");
// Increase upload limits
ini_set('upload_max_filesize', '10M');
ini_set('post_max_size', '10M');
ini_set('max_execution_time', '300');
ini_set('memory_limit', '256M');

header('Content-Type: application/json');

try {
    if (!isset($_FILES['photo'])) {
        throw new Exception('No photo uploaded');
    }

    // Go up 3 levels from current PHP file to reach project root
    $baseDir = dirname(__FILE__) . '/../../../images/report_pictures/';
    $monthYear = date('F_Y');
    $uploadDir = $baseDir . $monthYear . '/';

    // Create directory if it doesn't exist
    if (!file_exists($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }

    $fileName = $_FILES['photo']['name'];
    $targetPath = $uploadDir . $fileName;

    if (move_uploaded_file($_FILES['photo']['tmp_name'], $targetPath)) {
        echo json_encode([
            'success' => true,
            'path' => 'images/report_pictures/' . $monthYear . '/' . $fileName,
            // Use relative URL without project folder name
            'url' => 'images/report_pictures/' . $monthYear . '/' . $fileName
        ]);
    } else {
        throw new Exception('Failed to move uploaded file');
    }
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
if (isset($conn)) $conn->close();
?>
<?php
session_start();
header('Content-Type: application/json');
include('../../db_config.php');

// Check if user is logged in
if (!isset($_SESSION['user']) || $_SESSION['user'] !== true) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Not authorized']);
    if (isset($conn)) $conn->close();
    exit;
}
session_write_close();

$timeout = 30;
$start = time();
$previousToken = isset($_GET['token']) ? $_GET['token'] : '';

define('ARCHIVE_HAZARD_CACHE_KEY', 'archive_hazards_cache');
define('ARCHIVE_HAZARD_CACHE_TTL', 15);

function getArchiveToken($conn) {
    $sql = "SELECT COUNT(*) AS total, MAX(updated_at) AS last_update FROM archive_hazards";
    $result = $conn->query($sql);
    $row = $result->fetch_assoc();
    return md5($row['total'] . '_' . $row['last_update']);
}

function getArchivedHazards($conn) {
    $sql = "SELECT ah.*, 
            COALESCE(u.first_name, au.first_name) as reporter_name,
            GROUP_CONCAT(b.barangay_name ORDER BY b.barangay_name ASC SEPARATOR ', ') as affected_barangays
            FROM archive_hazards ah
            LEFT JOIN users u ON ah.user_id = u.user_id
            LEFT JOIN archive_users au ON ah.archived_user_id = au.user_id
            LEFT JOIN hazard_barangay hb ON ah.hazard_id = hb.archived_hazard_id
            LEFT JOIN barangays b ON hb.barangay_id = b.barangay_id
            GROUP BY ah.hazard_id, ah.hazard_type, ah.description, ah.status, ah.date_created,
                     ah.user_id, ah.archived_user_id, u.first_name, au.first_name
            ORDER BY ah.hazard_id DESC";

    $result = $conn->query($sql);
    $hazards = [];

    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $hazards[] = [
                'hazard_id' => (int)$row['hazard_id'],
                'hazard_type' => $row['hazard_type'],
                'description' => $row['description'],
                'status' => $row['status'],
                'affected_barangays' => $row['affected_barangays'] ?? 'No barangays affected',
                'date_created' => $row['date_created'],
                'reporter_name' => $row['reporter_name'] ?? '[Deleted User]'
            ];
        }
        $result->free();
    }
    return $hazards;
}

function getArchiveCache($conn, &$cacheStatus = null) {
    $ttl = ARCHIVE_HAZARD_CACHE_TTL;
    $cache = function_exists('apcu_fetch') ? apcu_fetch(ARCHIVE_HAZARD_CACHE_KEY) : null;

    if ($cache && (time() - $cache['cached_at'] < $ttl)) {
        $cacheStatus = "APCu cache hit";
        return $cache;
    }

    $token = getArchiveToken($conn);

    if ($cache && $cache['token'] === $token) {
        $cache['cached_at'] = time();
        if (function_exists('apcu_store')) apcu_store(ARCHIVE_HAZARD_CACHE_KEY, $cache, $ttl);
        $cacheStatus = "APCu cache renewed (data unchanged)";
        return $cache;
    } else {
        $hazards = getArchivedHazards($conn);
        $newCache = [
            'token'     => $token,
            'hazards'   => $hazards,
            'cached_at' => time()
        ];
        if (function_exists('apcu_store')) apcu_store(ARCHIVE_HAZARD_CACHE_KEY, $newCache, $ttl);
        $cacheStatus = $cache ? "APCu cache expired and data changed" : "APCu cache miss";
        return $newCache;
    }
}

try {
    while (time() - $start < $timeout) {
        $cacheStatus = '';
        $cache = getArchiveCache($conn, $cacheStatus);
        $currentToken = $cache['token'];

        if ($currentToken !== $previousToken) {
            echo json_encode([
                'token' => $currentToken,
                'hazards' => $cache['hazards'],
                'cache_status' => $cacheStatus
            ]);
            if (isset($conn)) $conn->close();
            exit;
        }
        sleep(1);
    }

    // Timeout: return current state
    $cacheStatus = '';
    $cache = getArchiveCache($conn, $cacheStatus);
    echo json_encode([
        'token' => $cache['token'],
        'hazards' => $cache['hazards'],
        'cache_status' => $cacheStatus ?: 'timeout'
    ]);
} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
    if (isset($conn)) $conn->close();
    exit;
}
if (isset($conn)) $conn->close();
?>
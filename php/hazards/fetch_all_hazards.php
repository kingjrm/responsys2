<?php
session_start();
header('Content-Type: application/json');
include('../db_config.php');

// Check if user is logged in
if (!isset($_SESSION['user']) || $_SESSION['user'] !== true) {
    if (php_sapi_name() !== 'cli' && (!isset($_SERVER['HTTP_X_REQUESTED_WITH']) || strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) !== 'xmlhttprequest')) {
        header('Location: ../../components/not_authorized.php');
        if (isset($conn)) $conn->close();
        exit;
    }
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Not authorized']);
    if (isset($conn)) $conn->close();
    exit;
}

session_write_close();

// --- CLEANUP: Remove floating hazard_barangay records ---
$cleanup_sql = "
    DELETE FROM hazard_barangay
    WHERE 
        (hazard_id IS NOT NULL AND hazard_id NOT IN (SELECT hazard_id FROM hazards) AND hazard_id NOT IN (SELECT hazard_id FROM archive_hazards))
        OR
        (hazard_id IS NULL AND archived_hazard_id IS NULL)
";
$conn->query($cleanup_sql);

$timeout = 30;
$start = time();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    $previousToken = isset($input['token']) ? $input['token'] : '';
} else {
    $previousToken = '';
}

define('ALL_HAZARDS_CACHE_KEY', 'all_hazards_cache');
define('ALL_HAZARDS_CACHE_TTL', 10); // seconds

function getHazardsToken($conn) {
    $sql = "SELECT COUNT(*) AS total, MAX(updated_at) AS last_update FROM hazards";
    $result = $conn->query($sql);
    $row = $result->fetch_assoc();
    return md5($row['total'] . '_' . $row['last_update']);
}

function getHazards($conn) {
    $sql = "SELECT h.hazard_id, h.hazard_type, h.description, h.status, h.date_created,
            GROUP_CONCAT(b.barangay_name ORDER BY b.barangay_name ASC SEPARATOR ', ') as affected_barangays
            FROM hazards h
            LEFT JOIN hazard_barangay hb ON h.hazard_id = hb.hazard_id
            LEFT JOIN barangays b ON hb.barangay_id = b.barangay_id
            GROUP BY h.hazard_id, h.hazard_type, h.description, h.status, h.date_created
            ORDER BY h.hazard_id DESC";
    $result = $conn->query($sql);

    $hazards = [];
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $hazards[] = [
                "hazard_id" => (int) $row["hazard_id"],
                "hazard_type" => $row["hazard_type"],
                "description" => $row["description"],
                "affected_barangays" => $row["affected_barangays"] ?? 'No barangays affected',
                "status" => $row["status"],
                "date_created" => $row["date_created"]
            ];
        }
        $result->free();
    }
    return $hazards;
}

function getCache($conn, &$cacheStatus = null) {
    $ttl = ALL_HAZARDS_CACHE_TTL;
    $cache = function_exists('apcu_fetch') ? apcu_fetch(ALL_HAZARDS_CACHE_KEY) : null;

    if ($cache && (time() - $cache['cached_at'] < $ttl)) {
        $cacheStatus = "APCu cache hit";
        return $cache;
    }

    $token = getHazardsToken($conn);
    $hazards = getHazards($conn);

    if ($cache && $cache['token'] === $token) {
        // Data unchanged, just renew timestamp
        $cache['cached_at'] = time();
        if (function_exists('apcu_store')) apcu_store(ALL_HAZARDS_CACHE_KEY, $cache, $ttl);
        $cacheStatus = "APCu cache renewed (data unchanged)";
        return $cache;
    } else {
        // Data changed, update cache
        $newCache = [
            'token' => $token,
            'hazards' => $hazards,
            'cached_at' => time()
        ];
        if (function_exists('apcu_store')) apcu_store(ALL_HAZARDS_CACHE_KEY, $newCache, $ttl);
        $cacheStatus = $cache ? "APCu cache expired and data changed" : "APCu cache miss";
        return $newCache;
    }
}

try {
    while (time() - $start < $timeout) {
        $cacheStatus = '';
        $cache = getCache($conn, $cacheStatus);
        $currentToken = $cache['token'];
        $hazards = $cache['hazards'];

        if ($currentToken !== $previousToken) {
            $response = [
                'token' => $currentToken,
                'hazards' => $hazards,
                'cache_status' => $cacheStatus
            ];
            echo json_encode($response);
            if (isset($conn)) $conn->close();
            exit;
        }
        sleep(2);
    }

    // Timeout, return current state
    $cacheStatus = '';
    $cache = getCache($conn, $cacheStatus);
    $hazards = $cache['hazards'];
    echo json_encode([
        'token' => $previousToken,
        'hazards' => $hazards,
        'cache_status' => $cacheStatus
    ]);
} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
    if (isset($conn)) $conn->close();
    exit;
}
if (isset($conn)) $conn->close();
?>
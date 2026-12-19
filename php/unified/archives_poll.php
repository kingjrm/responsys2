<?php
session_start();
header('Content-Type: application/json');
require '../db_config.php';

// Auth check (admin only)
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

$timeout = 30;
$start = time();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    $prevUserToken = $input['user_token'] ?? '';
    $prevReportToken = $input['report_token'] ?? '';
    $prevIncidentToken = $input['incident_token'] ?? '';
    $prevHazardToken = $input['hazard_token'] ?? '';
} else {
    $prevUserToken = '';
    $prevReportToken = '';
    $prevIncidentToken = '';
    $prevHazardToken = '';
}

// --- USERS ---
define('ARCHIVE_USERS_CACHE_KEY', 'archive_users_cache');
define('ARCHIVE_USERS_CACHE_TTL', 15);

function getArchiveUsersToken($conn) {
    $sql = "SELECT COUNT(*) as total, MAX(updated_at) as last_update FROM archive_users";
    $result = $conn->query($sql);
    $row = $result->fetch_assoc();
    return md5($row['total'] . '_' . $row['last_update']);
}
function getArchivedUsers($conn) {
    $sql = "SELECT user_id, first_name, middle_name, last_name, email, contact_no, address, account_type, role, position, account_status, profile_picture FROM archive_users";
    $stmt = $conn->prepare($sql);
    $stmt->execute();
    $result = $stmt->get_result();
    $users = [];
    while ($row = $result->fetch_assoc()) {
        $fullName = $row['first_name'];
        if (!empty($row['middle_name'])) $fullName .= ' ' . substr($row['middle_name'], 0, 1) . '.';
        $fullName .= ' ' . $row['last_name'];
        $users[] = [
            'user_id' => $row['user_id'],
            'full_name' => $fullName,
            'email' => $row['email'],
            'contact_no' => $row['contact_no'],
            'address' => $row['address'],
            'account_type' => $row['account_type'],
            'role' => $row['role'],
            'position' => $row['position'],
            'account_status' => $row['account_status'],
            'profile_picture' => $row['profile_picture']
        ];
    }
    $stmt->close();
    return $users;
}
function getArchiveUsersCache($conn, &$cacheStatus = null) {
    $ttl = ARCHIVE_USERS_CACHE_TTL;
    $cache = function_exists('apcu_fetch') ? apcu_fetch(ARCHIVE_USERS_CACHE_KEY) : null;
    if ($cache && (time() - $cache['cached_at'] < $ttl)) {
        $cacheStatus = "APCu cache hit";
        return $cache;
    }
    $token = getArchiveUsersToken($conn);
    if ($cache && $cache['token'] === $token) {
        $cache['cached_at'] = time();
        if (function_exists('apcu_store')) apcu_store(ARCHIVE_USERS_CACHE_KEY, $cache, $ttl);
        $cacheStatus = "APCu cache renewed (data unchanged)";
        return $cache;
    } else {
        $users = getArchivedUsers($conn);
        $newCache = [
            'token'     => $token,
            'users'     => $users,
            'cached_at' => time()
        ];
        if (function_exists('apcu_store')) apcu_store(ARCHIVE_USERS_CACHE_KEY, $newCache, $ttl);
        $cacheStatus = $cache ? "APCu cache expired and data changed" : "APCu cache miss";
        return $newCache;
    }
}

// --- REPORTS ---
define('ARCHIVE_REPORTS_CACHE_KEY', 'archive_reports_cache');
define('ARCHIVE_REPORTS_CACHE_TTL', 15);

function getArchiveReportsToken($conn) {
    $sql = "SELECT COUNT(*) as total, MAX(updated_at) as last_update FROM archive_reports";
    $result = $conn->query($sql);
    $row = $result->fetch_assoc();
    return md5($row['total'] . '_' . $row['last_update']);
}
function getArchivedReports($conn) {
    $sql = "SELECT report_id, description, date, time, baranggay, status, reporter_user_id, reporter_name, reporter_contact, incident_type FROM archive_reports ORDER BY report_id DESC";
    $stmt = $conn->prepare($sql);
    $stmt->execute();
    $result = $stmt->get_result();
    $reports = [];
    while ($row = $result->fetch_assoc()) {
        $reports[] = [
            'report_id' => $row['report_id'],
            'description' => $row['description'],
            'date' => $row['date'],
            'time' => $row['time'],
            'barangay' => $row['baranggay'],
            'status' => $row['status'],
            'reporter_user_id' => $row['reporter_user_id'],
            'incident_type' => $row['incident_type'],
            'reporter_name' => $row['reporter_name'],
            'reporter_contact' => $row['reporter_contact']
        ];
    }
    $stmt->close();
    return $reports;
}
function getArchiveReportsCache($conn, &$cacheStatus = null) {
    $ttl = ARCHIVE_REPORTS_CACHE_TTL;
    $cache = function_exists('apcu_fetch') ? apcu_fetch(ARCHIVE_REPORTS_CACHE_KEY) : null;
    if ($cache && (time() - $cache['cached_at'] < $ttl)) {
        $cacheStatus = "APCu cache hit";
        return $cache;
    }
    $token = getArchiveReportsToken($conn);
    if ($cache && $cache['token'] === $token) {
        $cache['cached_at'] = time();
        if (function_exists('apcu_store')) apcu_store(ARCHIVE_REPORTS_CACHE_KEY, $cache, $ttl);
        $cacheStatus = "APCu cache renewed (data unchanged)";
        return $cache;
    } else {
        $reports = getArchivedReports($conn);
        $newCache = [
            'token'     => $token,
            'reports'   => $reports,
            'cached_at' => time()
        ];
        if (function_exists('apcu_store')) apcu_store(ARCHIVE_REPORTS_CACHE_KEY, $newCache, $ttl);
        $cacheStatus = $cache ? "APCu cache expired and data changed" : "APCu cache miss";
        return $newCache;
    }
}

// --- INCIDENTS ---
define('ARCHIVE_INCIDENT_CACHE_KEY', 'archive_incidents_cache');
define('ARCHIVE_INCIDENT_CACHE_TTL', 15);

function getArchiveIncidentsToken($conn) {
    $sql = "SELECT COUNT(*) as total, MAX(updated_at) as last_update FROM archive_incidents";
    $result = $conn->query($sql);
    $row = $result->fetch_assoc();
    return md5($row['total'] . '_' . $row['last_update']);
}
function getArchivedIncidents($conn) {
    $sql = "SELECT * FROM archive_incidents ORDER BY incident_id DESC";
    $result = $conn->query($sql);
    $incidents = [];
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $incidents[] = [
                'incident_id' => (int)$row['incident_id'],
                'linked_report' => $row['report_id'] ? "Report #" . $row['report_id'] : "Not associated with a report",
                'incident_type' => $row['incident_type'],
                'date' => $row['date'],
                'time' => date('h:i A', strtotime($row['time'])),
                'location' => $row['location'],
                'casualties' => (int)$row['casualties'],
                'damage_assessment' => $row['damage_assessment'] ? $row['damage_assessment'] : "No damage assessment",
                'action_taken' => $row['action_taken'] ? $row['action_taken'] : "No action taken",
                'remarks' => $row['remarks']
            ];
        }
        $result->free();
    }
    return $incidents;
}
function getArchiveIncidentsCache($conn, &$cacheStatus = null) {
    $ttl = ARCHIVE_INCIDENT_CACHE_TTL;
    $cache = function_exists('apcu_fetch') ? apcu_fetch(ARCHIVE_INCIDENT_CACHE_KEY) : null;
    if ($cache && (time() - $cache['cached_at'] < $ttl)) {
        $cacheStatus = "APCu cache hit";
        return $cache;
    }
    $token = getArchiveIncidentsToken($conn);
    if ($cache && $cache['token'] === $token) {
        $cache['cached_at'] = time();
        if (function_exists('apcu_store')) apcu_store(ARCHIVE_INCIDENT_CACHE_KEY, $cache, $ttl);
        $cacheStatus = "APCu cache renewed (data unchanged)";
        return $cache;
    } else {
        $incidents = getArchivedIncidents($conn);
        $newCache = [
            'token'     => $token,
            'incidents' => $incidents,
            'cached_at' => time()
        ];
        if (function_exists('apcu_store')) apcu_store(ARCHIVE_INCIDENT_CACHE_KEY, $newCache, $ttl);
        $cacheStatus = $cache ? "APCu cache expired and data changed" : "APCu cache miss";
        return $newCache;
    }
}

// --- HAZARDS ---
define('ARCHIVE_HAZARD_CACHE_KEY', 'archive_hazards_cache');
define('ARCHIVE_HAZARD_CACHE_TTL', 15);

function getArchiveHazardsToken($conn) {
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
function getArchiveHazardsCache($conn, &$cacheStatus = null) {
    $ttl = ARCHIVE_HAZARD_CACHE_TTL;
    $cache = function_exists('apcu_fetch') ? apcu_fetch(ARCHIVE_HAZARD_CACHE_KEY) : null;
    if ($cache && (time() - $cache['cached_at'] < $ttl)) {
        $cacheStatus = "APCu cache hit";
        return $cache;
    }
    $token = getArchiveHazardsToken($conn);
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
        // Users
        $userCacheStatus = '';
        $userCache = getArchiveUsersCache($conn, $userCacheStatus);
        $userToken = $userCache['token'];

        // Reports
        $reportCacheStatus = '';
        $reportCache = getArchiveReportsCache($conn, $reportCacheStatus);
        $reportToken = $reportCache['token'];

        // Incidents
        $incidentCacheStatus = '';
        $incidentCache = getArchiveIncidentsCache($conn, $incidentCacheStatus);
        $incidentToken = $incidentCache['token'];

        // Hazards
        $hazardCacheStatus = '';
        $hazardCache = getArchiveHazardsCache($conn, $hazardCacheStatus);
        $hazardToken = $hazardCache['token'];

        // If any token changed, respond immediately
        if ($userToken !== $prevUserToken || $reportToken !== $prevReportToken || $incidentToken !== $prevIncidentToken || $hazardToken !== $prevHazardToken) {
            echo json_encode([
                'users' => [
                    'token' => $userToken,
                    'users' => $userCache['users'],
                    'cache_status' => $userCacheStatus
                ],
                'reports' => [
                    'token' => $reportToken,
                    'reports' => $reportCache['reports'],
                    'cache_status' => $reportCacheStatus
                ],
                'incidents' => [
                    'token' => $incidentToken,
                    'incidents' => $incidentCache['incidents'],
                    'cache_status' => $incidentCacheStatus
                ],
                'hazards' => [
                    'token' => $hazardToken,
                    'hazards' => $hazardCache['hazards'],
                    'cache_status' => $hazardCacheStatus
                ]
            ]);
            if (isset($conn)) $conn->close();
            exit;
        }
        sleep(2);
    }

    // Timeout: return current state
    $userCacheStatus = '';
    $userCache = getArchiveUsersCache($conn, $userCacheStatus);
    
    $reportCacheStatus = '';
    $reportCache = getArchiveReportsCache($conn, $reportCacheStatus);
    
    $incidentCacheStatus = '';
    $incidentCache = getArchiveIncidentsCache($conn, $incidentCacheStatus);

    $hazardCacheStatus = '';
    $hazardCache = getArchiveHazardsCache($conn, $hazardCacheStatus);

    echo json_encode([
        'users' => [
            'token' => $userCache['token'],
            'users' => $userCache['users'],
            'cache_status' => $userCacheStatus
        ],
        'reports' => [
            'token' => $reportCache['token'],
            'reports' => $reportCache['reports'],
            'cache_status' => $reportCacheStatus
        ],
        'incidents' => [
            'token' => $incidentCache['token'],
            'incidents' => $incidentCache['incidents'],
            'cache_status' => $incidentCacheStatus
        ],
        'hazards' => [
            'token' => $hazardCache['token'],
            'hazards' => $hazardCache['hazards'],
            'cache_status' => $hazardCacheStatus
        ]
    ]);
    if (isset($conn)) $conn->close();
    exit;
} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
    if (isset($conn)) $conn->close();
    exit;
}
?>
<?php
session_start();
require_once('../db_config.php');

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

header('Content-Type: application/json');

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


try {
    if (!$conn) {
        throw new Exception("Database connection failed");
    }
    
    // Get year filter from request
    $yearFilter = isset($_GET['year']) && $_GET['year'] !== 'all' 
    ? intval($_GET['year']) 
    : null;

    $cacheKey = 'chart_stats_cache_' . $yearFilter;
    $cacheTTL = 60;

    if (function_exists('apcu_fetch')) {
        $cache = apcu_fetch($cacheKey);
        if ($cache && (time() - $cache['cached_at'] < $cacheTTL)) {
            $cache['cache_status'] = 'APCu cache hit';
            echo json_encode($cache);
            if (isset($conn)) $conn->close();
            exit;
        }
    }

    $baseDate = date('Y-m-01'); // Always the first day of the current month
    $currentMonth = date('m', strtotime($baseDate));
    $currentYear = date('Y', strtotime($baseDate));
    $lastMonthDate = strtotime('-1 month', strtotime($baseDate));
    $lastMonth = date('m', $lastMonthDate);
    $lastYear = date('Y', $lastMonthDate);

    // Use filter year if set, otherwise use current year
    $filterYear = $yearFilter ?? $currentYear;

    // Debug variables
    $debug = [
        'current_month' => $currentMonth,
        'last_month' => $lastMonth,
        'current_year' => $currentYear,
        'last_year' => $lastYear,
        'year_filter' => $yearFilter
    ];

    // Get current month total incidents (combined reports and incidents)
    $currentQuery = "
        SELECT COUNT(*) as current_count 
        FROM (
            SELECT date 
            FROM reports 
            WHERE MONTH(date) = ? AND YEAR(date) = ?
            UNION ALL
            SELECT date 
            FROM incidents 
            WHERE MONTH(date) = ? AND YEAR(date) = ?
            AND report_id IS NULL
        ) combined";

    $stmt = $conn->prepare($currentQuery);
    if (!$stmt) {
        throw new Exception("Prepare failed: " . $conn->error);
    }

    $stmt->bind_param("ssss", $currentMonth, $filterYear, $currentMonth, $filterYear);
    if (!$stmt->execute()) {
        throw new Exception("Execute failed: " . $stmt->error);
    }
    
    $currentResult = $stmt->get_result();
    $currentCount = $currentResult->fetch_assoc()['current_count'];
    $debug['current_count'] = $currentCount;

    // Get last month total incidents
    $lastQuery = "
        SELECT COUNT(*) as last_count 
        FROM (
            SELECT date 
            FROM reports 
            WHERE MONTH(date) = ? AND YEAR(date) = ?
            UNION ALL
            SELECT date 
            FROM incidents 
            WHERE MONTH(date) = ? AND YEAR(date) = ?
            AND report_id IS NULL
        ) combined";

    $stmt = $conn->prepare($lastQuery);
    $stmt->bind_param("ssss", $lastMonth, $filterYear, $lastMonth, $filterYear);
    $stmt->execute();
    $lastResult = $stmt->get_result();
    $lastCount = $lastResult->fetch_assoc()['last_count'];
    $debug['last_count'] = $lastCount;

    // Calculate percentage change for incidents
    $percentChange = 0;
    if ($lastCount > 0) {
        $percentChange = (($currentCount - $lastCount) / $lastCount) * 100;
    } elseif ($currentCount > 0) {
        $percentChange = 100;
    } else { // both zero
        $percentChange = 0;
    }

    $debug['percent_change'] = $percentChange;
    $debug['calculation'] = [
        'current' => $currentCount,
        'last' => $lastCount,
        'formula' => "($currentCount - $lastCount) / $lastCount * 100",
        'result' => $percentChange
    ];

    // Get active cases
    $activeQuery = "SELECT COUNT(*) as active_count 
                   FROM reports 
                   WHERE status = 'Active' AND YEAR(date) = ?";
    
    $stmt = $conn->prepare($activeQuery);
    $stmt->bind_param("s", $filterYear);
    $stmt->execute();
    $activeResult = $stmt->get_result();
    $activeCount = $activeResult->fetch_assoc()['active_count'];
    $debug['active_count'] = $activeCount;

    // Get current month casualties
    $currentCasualtiesQuery = "
        SELECT COALESCE(SUM(casualties), 0) as current_casualties
        FROM incidents 
        WHERE MONTH(date) = ? AND YEAR(date) = ?";

    $stmt = $conn->prepare($currentCasualtiesQuery);
    $stmt->bind_param("ss", $currentMonth, $filterYear);
    $stmt->execute();
    $currentCasualtiesResult = $stmt->get_result();
    $currentCasualties = $currentCasualtiesResult->fetch_assoc()['current_casualties'];

    // Get last month casualties
    $lastCasualtiesQuery = "
        SELECT COALESCE(SUM(casualties), 0) as last_casualties
        FROM incidents 
        WHERE MONTH(date) = ? AND YEAR(date) = ?";

    $stmt = $conn->prepare($lastCasualtiesQuery);
    $stmt->bind_param("ss", $lastMonth, $filterYear);
    $stmt->execute();
    $lastCasualtiesResult = $stmt->get_result();
    $lastCasualties = $lastCasualtiesResult->fetch_assoc()['last_casualties'];

    // Calculate casualties percentage change
    $casualtiesPercentChange = 0;
    if ($lastCasualties > 0) {
        $casualtiesPercentChange = (($currentCasualties - $lastCasualties) / $lastCasualties) * 100;
    } elseif ($currentCasualties > 0) {
        $casualtiesPercentChange = 100;
    } else {
        $casualtiesPercentChange = 0;
    }

    // Get current month active hazards
    $currentHazardsQuery = "
        SELECT COUNT(*) as current_count 
        FROM hazards 
        WHERE MONTH(date_created) = ? 
        AND YEAR(date_created) = ?
        AND status = 'Active'";

    $stmt = $conn->prepare($currentHazardsQuery);
    $stmt->bind_param("ss", $currentMonth, $filterYear);
    $stmt->execute();
    $currentHazardsResult = $stmt->get_result();
    $currentHazards = $currentHazardsResult->fetch_assoc()['current_count'];

    // Get last month active hazards
    $lastHazardsQuery = "
        SELECT COUNT(*) as last_count 
        FROM hazards 
        WHERE MONTH(date_created) = ? 
        AND YEAR(date_created) = ?
        AND status = 'Active'";

    $stmt = $conn->prepare($lastHazardsQuery);
    $stmt->bind_param("ss", $lastMonth, $filterYear);
    $stmt->execute();
    $lastHazardsResult = $stmt->get_result();
    $lastHazards = $lastHazardsResult->fetch_assoc()['last_count'];

    // Calculate hazards percentage change
    $hazardsPercentChange = 0;
    if ($lastHazards > 0) {
        $hazardsPercentChange = (($currentHazards - $lastHazards) / $lastHazards) * 100;
    } elseif ($currentHazards > 0) {
        $hazardsPercentChange = 100;
    } else {
        $hazardsPercentChange = 0;
    }

    $debug['hazards_calculation'] = [
        'current_hazards' => $currentHazards,
        'last_hazards' => $lastHazards,
        'formula' => "($currentHazards - $lastHazards) / $lastHazards * 100",
        'result' => $hazardsPercentChange
    ];

    // Trend logic
    // INCIDENTS
    if ($percentChange > 0) {
        $trend_direction = 'up';
        $trend_color = 'red';
    } elseif ($percentChange < 0) {
        $trend_direction = 'down';
        $trend_color = 'green';
    } else {
        $trend_direction = 'neutral';
        $trend_color = 'gray';
    }

    // CASUALTIES
    if ($casualtiesPercentChange > 0) {
        $casualties_trend_direction = 'up';
        $casualties_trend_color = 'red';
    } elseif ($casualtiesPercentChange < 0) {
        $casualties_trend_direction = 'down';
        $casualties_trend_color = 'green';
    } else {
        $casualties_trend_direction = 'neutral';
        $casualties_trend_color = 'gray';
    }

    // HAZARDS
    if ($hazardsPercentChange > 0) {
        $hazards_trend_direction = 'up';
        $hazards_trend_color = 'red';
    } elseif ($hazardsPercentChange < 0) {
        $hazards_trend_direction = 'down';
        $hazards_trend_color = 'green';
    } else {
        $hazards_trend_direction = 'neutral';
        $hazards_trend_color = 'gray';
    }

    $response = [
        'total_incidents' => $currentCount,
        'percent_change' => round($percentChange, 1),
        'trend_direction' => $trend_direction,
        'trend_color' => $trend_color,
        'active_cases' => $activeCount,
        'total_casualties' => $currentCasualties,
        'casualties_percent_change' => round($casualtiesPercentChange, 1),
        'casualties_trend_direction' => $casualties_trend_direction,
        'casualties_trend_color' => $casualties_trend_color,
        'active_hazards' => $currentHazards,
        'hazards_percent_change' => round($hazardsPercentChange, 1),
        'hazards_trend_direction' => $hazards_trend_direction,
        'hazards_trend_color' => $hazards_trend_color,
        'debug' => $debug,
        'cached_at' => time(),
        'cache_status' => 'File cache miss'
    ];

    if (function_exists('apcu_store')) {
        apcu_store($cacheKey, $response, $cacheTTL);
    }

    echo json_encode($response);

} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
    if (isset($conn)) $conn->close();
    exit;
}
if (isset($conn)) $conn->close();
?>
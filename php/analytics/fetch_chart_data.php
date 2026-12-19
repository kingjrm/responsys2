<?php
session_start();
require_once('../db_config.php');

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
    // Get year filter from request
    $yearFilter = isset($_GET['year']) && $_GET['year'] !== 'all' 
        ? intval($_GET['year']) 
        : null;

    $cacheKey = 'chart_data_cache_' . $yearFilter;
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

    // Monthly incident trends
    $monthlyData = [];
    $monthLabels = [];

    if ($yearFilter) {
        for ($m = 1; $m <= 12; $m++) {
            $month = str_pad($m, 2, '0', STR_PAD_LEFT);
            $year = $yearFilter;
            $date = "$year-$month";
    
            $query = "
                SELECT COUNT(*) as count 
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
    
            $stmt = $conn->prepare($query);
            $stmt->bind_param("ssss", $month, $year, $month, $year);
            $stmt->execute();
            $result = $stmt->get_result();
            $count = $result->fetch_assoc()['count'];
    
            $monthLabels[] = date('M Y', strtotime($date));
            $monthlyData[] = (int)$count;
        }
    } else {
        // For "All Years" view (last 6 months)
        $baseDate = date('Y-m-01');
        for ($i = 5; $i >= 0; $i--) {
            $timestamp = strtotime("-$i months", strtotime($baseDate));
            $date = date('Y-m', $timestamp);
            $month = date('m', $timestamp);
            $year = date('Y', $timestamp);
    
            $query = "
                SELECT COUNT(*) as count 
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
    
            $stmt = $conn->prepare($query);
            $stmt->bind_param("ssss", $month, $year, $month, $year);
            $stmt->execute();
            $result = $stmt->get_result();
            $count = $result->fetch_assoc()['count'];
    
            $monthLabels[] = date('M Y', strtotime($date));
            $monthlyData[] = (int)$count;
        }
    }

    // Hazard trends
    $hazardMonthlyData = [
        'Active' => [],
        'Resolved' => []
    ];
    $hazardLabels = [];

    if ($yearFilter) {
        for ($m = 1; $m <= 12; $m++) {
            $month = str_pad($m, 2, '0', STR_PAD_LEFT);
            $year = $yearFilter;
            $monthYear = "$year-$month";
            $label = date('M Y', strtotime($monthYear));

            $hazardQuery = "SELECT 
                status,
                COUNT(*) as count
                FROM hazards 
                WHERE MONTH(date_created) = ? AND YEAR(date_created) = ?
                GROUP BY status";

            $stmt = $conn->prepare($hazardQuery);
            $stmt->bind_param("ss", $month, $year);
            $stmt->execute();
            $result = $stmt->get_result();

            $active = 0;
            $resolved = 0;

            while ($row = $result->fetch_assoc()) {
                if ($row['status'] === 'Active') {
                    $active = (int)$row['count'];
                } else if ($row['status'] === 'Resolved') {
                    $resolved = (int)$row['count'];
                }
            }

            $hazardMonthlyData['Active'][] = $active;
            $hazardMonthlyData['Resolved'][] = $resolved;
            $hazardLabels[] = $label;
        }
    } else {
        $baseDate = date('Y-m-01');
        for ($i = 5; $i >= 0; $i--) {
            $timestamp = strtotime("-$i months", strtotime($baseDate));
            $month = date('m', $timestamp);
            $year = date('Y', $timestamp);
            $monthYear = date('Y-m', $timestamp);
            $label = date('M Y', $timestamp);

            $hazardQuery = "SELECT 
                status,
                COUNT(*) as count
                FROM hazards 
                WHERE MONTH(date_created) = ? AND YEAR(date_created) = ?
                GROUP BY status";

            $stmt = $conn->prepare($hazardQuery);
            $stmt->bind_param("ss", $month, $year);
            $stmt->execute();
            $result = $stmt->get_result();

            $active = 0;
            $resolved = 0;

            while ($row = $result->fetch_assoc()) {
                if ($row['status'] === 'Active') {
                    $active = (int)$row['count'];
                } else if ($row['status'] === 'Resolved') {
                    $resolved = (int)$row['count'];
                }
            }

            $hazardMonthlyData['Active'][] = $active;
            $hazardMonthlyData['Resolved'][] = $resolved;
            $hazardLabels[] = $label;
        }
    }

    // Incident types distribution (stacked bar)
    if ($yearFilter) {
        $typeQuery = "SELECT 
            incident_type as type,
            MONTH(date) as month,
            YEAR(date) as year,
            COUNT(*) as count
            FROM incidents
            WHERE YEAR(date) = $yearFilter
            GROUP BY incident_type, MONTH(date), YEAR(date)
            ORDER BY count DESC";
    } else {
        $typeQuery = "SELECT 
            incident_type as type,
            MONTH(date) as month,
            YEAR(date) as year,
            COUNT(*) as count
            FROM incidents
            WHERE date >= DATE_SUB(CURRENT_DATE, INTERVAL 6 MONTH)
            GROUP BY incident_type, MONTH(date), YEAR(date)
            ORDER BY count DESC";
    }

    $typeResult = $conn->query($typeQuery);
    $typeData = [];
    $types = [];
    $months = [];

    while ($row = $typeResult->fetch_assoc()) {
        if (!in_array($row['type'], $types)) {
            $types[] = $row['type'];
        }
        $monthKey = date('M Y', strtotime($row['year'] . '-' . $row['month'] . '-01'));
        if (!in_array($monthKey, $months)) {
            $months[] = $monthKey;
        }
        $typeData[$row['type']][$monthKey] = (int)$row['count'];
    }

    $barSeries = [];
    foreach ($months as $month) {
        $monthData = [];
        foreach ($types as $type) {
            $monthData[] = $typeData[$type][$month] ?? 0;
        }
        $barSeries[] = [
            'name' => $month,
            'data' => $monthData
        ];
    }

    // Hazard types distribution
    $hazardTypeQuery = "SELECT 
        hazard_type,
        status,
        COUNT(*) as count
        FROM hazards " .
        ($yearFilter ? "WHERE YEAR(date_created) = $yearFilter" : "") . "
        GROUP BY hazard_type, status
        ORDER BY hazard_type, status";

    $result = $conn->query($hazardTypeQuery);
    $hazardTypeData = [];

    while ($row = $result->fetch_assoc()) {
        if (!isset($hazardTypeData[$row['hazard_type']])) {
            $hazardTypeData[$row['hazard_type']] = [
                'Active' => 0,
                'Resolved' => 0
            ];
        }
        $hazardTypeData[$row['hazard_type']][$row['status']] = (int)$row['count'];
    }

    $hazardTypes = array_keys($hazardTypeData);
    $activeData = array_column($hazardTypeData, 'Active');
    $resolvedData = array_column($hazardTypeData, 'Resolved');

    // Incidents per barangay
    $barangayQuery = "SELECT 
            COALESCE(r.baranggay, i.location) as barangay,
            COUNT(DISTINCT CASE 
                WHEN i.report_id IS NOT NULL THEN r.report_id
                ELSE COALESCE(r.report_id, i.incident_id)
                END) as incident_count
            FROM (
                SELECT report_id, baranggay, date FROM reports
                UNION ALL
                SELECT incident_id, location, date FROM incidents WHERE report_id IS NULL
            ) r
            LEFT JOIN incidents i ON i.report_id = r.report_id " .
            ($yearFilter ? "WHERE YEAR(r.date) = $yearFilter" : "") . "
            GROUP BY COALESCE(r.baranggay, i.location)
            ORDER BY incident_count DESC";

    $barangayResult = $conn->query($barangayQuery);
    $barangays = [];
    $counts = [];
    
    while ($row = $barangayResult->fetch_assoc()) {
        $barangays[] = $row['barangay'];
        $counts[] = (int)$row['incident_count'];
    }

    // Monthly casualties data
    $casualtiesData = [];
    $casualtiesLabels = [];
    
    if ($yearFilter) {
        // Show all months for selected year
        for ($m = 1; $m <= 12; $m++) {
            $month = str_pad($m, 2, '0', STR_PAD_LEFT);
            $year = $yearFilter;
            $date = "$year-$month";
    
            $query = "
                SELECT COALESCE(SUM(casualties), 0) as total_casualties
                FROM incidents 
                WHERE MONTH(date) = ? AND YEAR(date) = ?";
    
            $stmt = $conn->prepare($query);
            $stmt->bind_param("ss", $month, $year);
            $stmt->execute();
            $result = $stmt->get_result();
            $casualties = $result->fetch_assoc()['total_casualties'];
    
            $casualtiesLabels[] = date('M Y', strtotime($date));
            $casualtiesData[] = (int)$casualties;
        }
    } else {
        // Show last 6 months
        $baseDate = date('Y-m-01');
        for ($i = 5; $i >= 0; $i--) {
            $timestamp = strtotime("-$i months", strtotime($baseDate));
            $month = date('m', $timestamp);
            $year = date('Y', $timestamp);
    
            $query = "
                SELECT COALESCE(SUM(casualties), 0) as total_casualties
                FROM incidents 
                WHERE MONTH(date) = ? AND YEAR(date) = ?";
    
            $stmt = $conn->prepare($query);
            $stmt->bind_param("ss", $month, $year);
            $stmt->execute();
            $result = $stmt->get_result();
            $casualties = $result->fetch_assoc()['total_casualties'];
    
            $casualtiesLabels[] = date('M Y', $timestamp);
            $casualtiesData[] = (int)$casualties;
        }
    }

    // Incident status distribution
    $incidentStatusQuery = "SELECT status, COUNT(*) as count 
                           FROM reports " .
                           ($yearFilter ? "WHERE YEAR(date) = $yearFilter" : "") . "
                           GROUP BY status";
    $incidentStatusResult = $conn->query($incidentStatusQuery);
    $incidentStatusLabels = [];
    $incidentStatusData = [];

    while ($row = $incidentStatusResult->fetch_assoc()) {
        $incidentStatusLabels[] = $row['status'];
        $incidentStatusData[] = (int)$row['count'];
    }

    // Hazard status distribution
    $hazardStatusQuery = "SELECT status, COUNT(*) as count 
                         FROM hazards " .
                         ($yearFilter ? "WHERE YEAR(date_created) = $yearFilter" : "") . "
                         GROUP BY status";
    $hazardStatusResult = $conn->query($hazardStatusQuery);
    $hazardStatusLabels = [];
    $hazardStatusData = [];

    while ($row = $hazardStatusResult->fetch_assoc()) {
        $hazardStatusLabels[] = $row['status'];
        $hazardStatusData[] = (int)$row['count'];
    }

    $response = [
        'line' => [
            'labels' => $monthLabels,
            'data' => $monthlyData
        ],
        'hazard_trends' => [
            'labels' => $hazardLabels,
            'series' => [
                [
                    'name' => 'Active',
                    'data' => $hazardMonthlyData['Active']
                ],
                [
                    'name' => 'Resolved',
                    'data' => $hazardMonthlyData['Resolved']
                ]
            ]
        ],
        'bar' => [
            'categories' => $types,
            'series' => $barSeries
        ],
        'hazard_types' => [
            'categories' => $hazardTypes,
            'series' => [
                [
                    'name' => 'Active',
                    'data' => $activeData
                ],
                [
                    'name' => 'Resolved',
                    'data' => $resolvedData
                ]
            ]
        ],
        'area' => [
            'categories' => $barangays,
            'data' => $counts
        ],
        'casualties' => [
            'labels' => $casualtiesLabels,
            'data' => $casualtiesData
        ],
        'incident_status' => [
            'labels' => $incidentStatusLabels,
            'data' => $incidentStatusData
        ],
        'hazard_status' => [
            'labels' => $hazardStatusLabels,
            'data' => $hazardStatusData
        ],
        'cached_at' => time(),
        'cache_status' => 'File cache miss'
    ];

    if (function_exists('apcu_store')) {
        apcu_store($cacheKey, $response, $cacheTTL);
    }

    // Output the response
    echo json_encode($response);

} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
    if (isset($conn)) $conn->close();
    exit;
}
if (isset($conn)) $conn->close();
?>
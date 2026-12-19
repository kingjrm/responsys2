<?php
session_start();

date_default_timezone_set('Asia/Manila');
$currentTime = date('H:i:s'); 

// Define the session timeout limit (in seconds)
$inactive_limit = 300; // 5 minutes of inactivity

// Check if the user is logged in and authorized (MDRRMO/Barangay only, not Citizen)
if (
    !isset($_SESSION['user']) || $_SESSION['user'] !== true ||
    !isset($_SESSION['account_type'], $_SESSION['role'], $_SESSION['position']) ||
    !in_array($_SESSION['account_type'], ['MDRRMO Account', 'Barangay Account']) ||
    strtolower($_SESSION['role']) === 'user' ||
    strtolower($_SESSION['position']) === 'citizen'
) {
    // Redirect to login if not authorized
    header('Location: ../login.php');
    exit;
}

// Check if the last activity time exists
if (isset($_SESSION['last_activity'])) {
    // Calculate the session inactivity time
    $session_lifetime = time() - $_SESSION['last_activity'];

    // If the inactivity time exceeds the limit, destroy the session and log out
    if ($session_lifetime > $inactive_limit) {
        session_unset();  // Unset all session variables
        session_destroy();  // Destroy the session
        header('Location: logout.php');  // Redirect to logout page
        exit;
    }
}

// Update the last activity time after processing the page
$_SESSION['last_activity'] = time();
?>

<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="initial-scale=1,user-scalable=no,maximum-scale=1,width=device-width">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <title>Dashboard</title>
    <!-- Standard PNG favicon -->
    <link rel="icon" type="image/png" href="../images/logo.png">

    <!-- Optional: for iOS / Apple devices -->
    <link rel="apple-touch-icon" href="../images/logo.png">
    <link rel="stylesheet" href="../css/tailwind/output.css">
    <link rel="stylesheet" href="../css/tailwind/style.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <!-- Poppins font -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" integrity="sha512-DTOQO9RWCH3ppGqcWaEA1BIZOC6xxalwEsw9c2QQeAIftl+Vegovlnee1c9QX4TctnWMn13TZye+giMm8e2LwA==" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <link rel="preload" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/webfonts/fa-regular-400.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/webfonts/fa-solid-900.woff2" as="font" type="font/woff2" crossorigin>
    <!-- Apex Charts -->
    <script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
    <!-- Driver.js -->
    <script src="https://cdn.jsdelivr.net/npm/driver.js@latest/dist/driver.js.iife.js"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/driver.js@latest/dist/driver.css"/>
   
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.7.1/dist/leaflet.css" />
    <link rel="stylesheet" href="../css/tailwind/style.css">
    <link rel="stylesheet" href="../css/tailwind/output.css">

    <!-- Other Required CSS -->
    <link rel="stylesheet" href="../css/L.Control.Locate.min.css">
    <link rel="stylesheet" href="../css/qgis2web.css">
    <link rel="stylesheet" href="../css/fontawesome-all.min.css">
    <link rel="stylesheet" href="../css/leaflet-search.css">
    <link rel="stylesheet" href="../css/leaflet-measure.css">
    
    <script src="https://unpkg.com/leaflet@1.7.1/dist/leaflet.js"></script>  
    <style>
        /* Responsive: Move Leaflet controls and filter button down on small screens */
        @media (max-width: 640px) {
            .leaflet-top.leaflet-left,
            .leaflet-top.leaflet-right {
                top: 80px !important; /* Adjust as needed for your search bar height */
            }
            #custom-search-bar {
                min-width: 300px !important;
            }
        }
    </style>  
</head>
<body class="h-full overflow-hidden">
    <audio id="emergencySound" loop controlsList="noplayback nodownload" style="display: none">
        <source src="../sounds/emergency.mp3" type="audio/mpeg">
        Your browser does not support the audio element.
    </audio>

    <main class="flex h-full w-full overflow-hidden">
        <?php include("../components/sidebar.php"); ?>
        <div class="flex-1 flex flex-col min-h-0 w-full">
            <!-- Header -->
            <header class="sticky top-0 z-40 w-full bg-[#fffdfd] border shadow backdrop-blur supports-[backdrop-filter]:bg-background/60">
                <div class="px-3 py-3 mx-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">

                    <!-- Title + Date/Notif (Grouped on mobile) -->
                    <div class="flex justify-between items-center w-full sm:w-auto">
                        <div class="flex items-center gap-2">
                            <?php include("../components/mobile-sidebar.php"); ?>
                            <p class="text-[21px] font-medium skeleton-text">Dashboard</p>
                        </div>
                        <button id="dashboardGuide" class="p-2 rounded-full transition-colors">
                            <i class="fa-regular fa-circle-question text-gray-400 hover:text-gray-800 transition-colors skeleton-text"></i>
                        </button>

                        <!-- Date and Icon (Mobile Only) -->
                        <div class="flex items-center gap-4 sm:hidden relative">
                            <p class="text-gray-600 skeleton-text"><?php echo date('F d, Y'); ?></p>
                            <!-- Mobile Notif -->
                            <div class="flex items-center gap-4 sm:hidden relative">
                                <!-- Mobile notification bell -->
                                <button id="notifBtnMobile" class="p-2 hover:bg-gray-100 rounded-full relative skeleton-box">
                                    <i class="fa-regular fa-bell text-gray-600 skeleton-text"></i>
                                    <span id="notifCountMobile" class="hidden absolute -top-1 -right-1 bg-red-500 text-white text-xs w-5 h-5 flex items-center justify-center rounded-full skeleton-text"></span>
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Date and Icon (Desktop Only) -->
                    <div class="hidden sm:flex items-center gap-4 relative">
                        <p class="text-gray-600 skeleton-text"><?php echo date('F d, Y'); ?></p>
                        <!-- Desktop Notif -->
                        <div class="hidden sm:flex items-center gap-4 relative">
                            <!-- Desktop notification bell -->
                            <button id="notifBtnDesktop" class="p-2 hover:bg-gray-100 rounded-full relative skeleton-text">
                                <i class="fa-regular fa-bell text-gray-600 skeleton-text"></i>
                                <span id="notifCountDesktop" class="hidden absolute -top-1 -right-1 bg-red-500 text-white text-xs w-5 h-5 flex items-center justify-center rounded-full skeleton-text"></span>
                            </button>
                        </div>
                    </div>
                </div>
            </header>

            <div id="notificationPanel" class="hidden absolute right-4 top-16 w-[400px] bg-white rounded-lg shadow-lg border border-gray-200 z-50">
                <div class="flex items-center justify-between p-4 border-b">
                    <h3 class="text-lg font-medium">Notifications</h3>
                    <button class="text-gray-400 hover:text-gray-600" onclick="closeNotificationPanel()">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>
                <div id="notificationsList" class="max-h-[300px] overflow-y-auto divide-y divide-gray-200"></div>
            </div>

            <!-- Main Content -->
            <section class="flex-1 bg-zinc-50 p-4 sm:p-6 overflow-y-auto min-h-0 w-full">
                <!-- Year Filter -->
                <div class="mb-6">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center space-x-4">
                            <select id="yearFilter" class="bg-white border border-gray-300 text-gray-700 rounded-lg px-4 py-2 focus:ring-indigo-500 focus:border-indigo-500 skeleton-text">
                                <!-- Will be populated dynamically -->
                            </select>
                            <button id="resetFilter" class="text-sm text-gray-500 hover:text-gray-700 disabled:text-gray-500 disabled:opacity-50 disabled:cursor-not-allowed skeleton-text">
                                <i class="fa-solid fa-rotate-left mr-1 skeleton-text"></i>
                                Reset
                            </button>
                        </div>
                        <div class="text-sm text-gray-500 skeleton-text">
                            <i class="fa-solid fa-info-circle mr-1 skeleton-text"></i>
                            Select year to filter dashboard data
                        </div>
                    </div>
                </div>

                <!-- Analytics Grid -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-6 mb-6">
                    <!-- Total Incidents Card -->
                    <div class="bg-white p-4 sm:p-6 rounded-xl shadow-sm border w-full">
                        <div class="flex justify-between items-center">
                            <h3 class="text-gray-500 text-sm skeleton-text">Total Incidents</h3>
                            <span class="hidden md:inline-flex bg-blue-100 text-blue-800 px-2 py-0.5 rounded-full text-xs skeleton-text">This Month</span>
                        </div>
                        <p class="text-2xl font-semibold mt-2 skeleton-box" id="totalIncidents">-</p>
                        <div class="flex items-center mt-2 text-sm">
                            <i id="totalTrend" class="fa-solid mr-1 skeleton-text"></i>
                            <span id="totalPercent" class="mr-2 skeleton-text">-% </span>
                            <span class="text-gray-400 skeleton-text">vs last month</span>
                        </div>
                    </div>

                    <!-- Active Cases Card -->
                    <div class="bg-white p-4 sm:p-6 rounded-xl shadow-sm border w-full">
                        <div class="flex justify-between items-center">
                            <h3 class="text-gray-500 text-sm skeleton-text">Active Cases</h3>
                            <span class="bg-red-100 text-red-800 px-2 py-0.5 rounded-full text-xs skeleton-text">Live</span>
                        </div>
                        <p class="text-2xl font-semibold mt-2 skeleton-box" id="activeCases">-</p>
                        <div class="flex items-center mt-2 text-sm">
                            <i class="fa-solid fa-circle text-red-500 mr-1 skeleton-text"></i>
                            <span class="text-gray-400 skeleton-text">Currently Active</span>
                        </div>
                    </div>

                    <!-- Total Casualties Card -->
                    <div class="bg-white p-4 sm:p-6 rounded-xl shadow-sm border w-full">
                        <div class="flex justify-between items-center">
                            <h3 class="text-gray-500 text-sm skeleton-text">Total Casualties</h3>
                            <span class="hidden md:inline-flex bg-blue-100 text-blue-800 px-2 py-0.5 rounded-full text-xs skeleton-text">This Month</span>
                        </div>
                        <p class="text-2xl font-semibold mt-2 skeleton-box" id="totalCasualties">-</p>
                        <div class="flex items-center mt-2 text-sm">
                            <i id="casualtiesTrend" class="fa-solid mr-1 skeleton-text"></i>
                            <span id="casualtiesPercent" class="mr-2 skeleton-text">-% </span>
                            <span class="text-gray-400 skeleton-text">vs last month</span>
                        </div>
                    </div>

                    <!-- Active Hazards Card -->
                    <div class="bg-white p-4 sm:p-6 rounded-xl shadow-sm border w-full">
                        <div class="flex justify-between items-center">
                            <h3 class="text-gray-500 text-sm skeleton-text">Total Hazards</h3>
                            <span class="hidden md:inline-flex bg-blue-100 text-blue-800 px-2 py-0.5 rounded-full text-xs skeleton-text">This Month</span>
                        </div>
                        <p class="text-2xl font-semibold mt-2 skeleton-box" id="activeHazards">-</p>
                        <div class="flex items-center mt-2 text-sm">
                            <i id="hazardTrend" class="fa-solid mr-1 skeleton-text"></i>
                            <span id="hazardPercent" class="mr-2 skeleton-text">-% </span>
                            <span class="text-gray-400 skeleton-text">vs last month</span>
                        </div>
                    </div>
                </div>
    
                <!-- Charts -->
                <!-- Monthy Incidents & Incident Types -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 sm:gap-6 mb-6">
                    <!-- Line Chart -->
                    <div class="bg-white rounded-xl shadow-sm border p-4 sm:p-6">
                        <h2 class="text-lg font-semibold mb-4 skeleton-text">Monthly Incident Trends</h2>
                        <div id="monthlyTrendsChart" class="w-full h-[300px] skeleton-box"></div>
                    </div>

                    <!-- Hazard Trends Chart -->
                    <div class="bg-white rounded-xl shadow-sm border p-4 sm:p-6">
                        <h2 class="text-lg font-semibold mb-4 skeleton-text">Monthly Hazard Trends</h2>
                        <div id="hazardTrendsChart" class="w-full h-[300px] skeleton-box"></div>
                    </div>

                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 sm:gap-6 mb-6">
                    <!-- Bar Chart -->
                    <div class="bg-white rounded-xl shadow-sm border p-4 sm:p-6">
                        <h2 class="text-lg font-semibold mb-4 skeleton-text">Incident Types Distribution (Post-Incident)</h2>
                        <div id="incidentTypesChart" class="w-full h-[300px] skeleton-box"></div>
                    </div>

                    <!-- Hazard Types Chart -->
                    <div class="bg-white rounded-xl shadow-sm border p-4 sm:p-6">
                        <h2 class="text-lg font-semibold mb-4 skeleton-text">Hazard Types Distribution</h2>
                        <div id="hazardTypesChart" class="w-full h-[300px] skeleton-box"></div>
                    </div>
                </div>

                <!-- Incidents per Barangay and Monthly Casualties -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 sm:gap-6 mb-6">
                    <!-- Incidents per Barangay -->
                    <div class="bg-white rounded-xl shadow-sm border p-4 sm:p-6">
                        <h2 class="text-lg font-semibold mb-4 skeleton-text">Incidents per Location</h2>
                        <div id="barangayChart" class="w-full h-[300px] skeleton-box"></div>
                    </div>
                
                    <!-- Monthly Casualties -->
                    <div class="bg-white rounded-xl shadow-sm border p-4 sm:p-6">
                        <h2 class="text-lg font-semibold mb-4 skeleton-text">Monthly Casualties</h2>
                        <div id="monthlyCasualtiesChart" class="w-full h-[300px] skeleton-box"></div>
                    </div>
                </div>

                <!-- Incidents and Hazards status distrbution -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 sm:gap-6 mb-6">
                    <!-- Pie Chart: Incidents -->
                    <div class="bg-white rounded-xl shadow-sm border p-4 sm:p-6">
                        <h2 class="text-lg font-semibold mb-4 skeleton-text">Incident Status Distribution (Report Only)</h2>
                        <div id="incidentStatusChart" class="w-full h-[300px] skeleton-box"></div>
                    </div>

                    <!-- Pie Chart: Hazards -->
                    <div class="bg-white rounded-xl shadow-sm border p-4 sm:p-6">
                        <h2 class="text-lg font-semibold mb-4 skeleton-text">Hazard Status Distribution</h2>
                        <div id="hazardStatusChart" class="w-full h-[300px] skeleton-box"></div>
                    </div>
                </div>

                <!-- Heat map of the incidents -->
                <div id="minimapContainer" class="fixed bottom-4 right-4 z-40 bg-white rounded-xl shadow-lg border cursor-move" style="width: 200px;">
                    <div class="flex justify-between items-center p-2 border-b bg-gray-50 rounded-t-xl">
                        <h3 class="text-sm font-medium skeleton-text">Heat Incident Map</h3>
                        <button onclick="expandMap()" class="text-gray-600 hover:text-gray-800 skeleton-box">
                            <i class="fas fa-expand"></i>
                        </button>
                    </div>
                    <div id="minimapSpot" class="w-full skeleton-box" style="height: 160px !important;">
                        <div id="map2" class="w-full h-full rounded-b-xl relative">    
                            <div class="absolute left-1/2 top-8 z-[999] -translate-x-1/2">
                                <div id="custom-search-bar" class="flex items-center bg-white rounded-xl shadow px-4 py-2 border border-gray-200 relative" style="min-width: 300px;">
                                    <img src="../images/logo.png" alt="Logo" class="w-8 h-8 mr-3" />
                                    <input id="search-input" type="text" placeholder="Search buildings..." autocomplete="off"
                                        class="flex-1 bg-transparent border-0 focus:ring-0 text-base text-gray-800 placeholder-gray-400 pr-10" />
                                    <button id="search-btn" class="absolute right-4 top-1/2 -translate-y-1/2 text-gray-400 hover:text-indigo-600 text-xl">
                                        <i class="fa fa-search" id="search-icon"></i>
                                        <i class="fa fa-times" id="clear-icon" style="display: none;"></i>
                                    </button>
                                </div>
                                <div id="search-suggestions" class="hidden absolute left-0 right-0 mt-2 bg-white rounded-xl shadow border border-gray-200 overflow-y-auto"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Map Overlay -->
                <div id="mapOverlay" class="hidden fixed inset-0 bg-black/50 z-50 flex items-center justify-center">
                    <div class="relative w-[95%] h-[90%] bg-white rounded-lg shadow-xl">
                        <div class="absolute top-4 right-4 z-[999]">
                            <button onclick="closeExpandedMap()" class="text-black p-2 rounded-full shadow-md transition-colors">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                        <div id="expandedMapSpot" class="w-full h-full rounded-lg z-[998]"></div>
                    </div>
                </div>

            </section>
        </div>
    </main>

<script src="../js/skeleton-loading.js"></script>

<!-- Driver.js Tour -->
<script>
    // Define driverObj globally
    let driverObj;

    document.addEventListener('DOMContentLoaded', function() {
        // Check if user has seen the dashboard tour before
        const hasSeenDashboardTour = localStorage.getItem('hasSeenDashboardTour');

        // Initialize Driver.js with dashboard tour configuration
        driverObj = window.driver.js.driver({
            animate: true,
            opacity: 0.7,
            smoothScroll: true,
            showProgress: true,
            stagePadding: 4,
            overlayColor: '#232A67',
            allowClose: true,
            showButtons: ['next', 'previous', 'close'],
            steps: [
                {
                    element: '#notifBtnDesktop',
                    popover: {
                        title: '<i class="fa-solid fa-bullhorn"></i> Notifications',
                        description: 'Stay updated with real-time system notifications, including new incidents, account changes, and other important updates.',
                        position: 'bottom'
                    }
                },
                {
                    element: '#minimapContainer',
                    popover: {
                        title: '<i class="fa-solid fa-map"></i> Incident Heat Map',
                        description: 'This map shows incident density across Padre Garcia. Click to expand for a detailed view.',
                        position: 'left'
                    }
                },
                {
                    element: '.grid.grid-cols-1.sm\\:grid-cols-2.lg\\:grid-cols-4',
                    popover: {
                        title: '<i class="fa-solid fa-chart-line"></i> Analytics Overview',
                        description: 'These cards show key metrics including total incidents, active cases, casualties, and hazards.',
                        position: 'bottom'
                    }
                },
                {
                    element: '#monthlyTrendsChart',
                    popover: {
                        title: '<i class="fa-solid fa-chart-area"></i> Monthly Trends',
                        description: 'Track incident patterns over time with this monthly trend analysis.',
                        position: 'right'
                    }
                },
                {
                    element: '#hazardTrendsChart',
                    popover: {
                        title: '<i class="fa-solid fa-chart-column"></i> Hazard Trends',
                        description: 'Monitor hazard patterns and their resolution status over time.',
                        position: 'left'
                    }
                },
                {
                    element: '#incidentTypesChart',
                    popover: {
                        title: '<i class="fa-solid fa-chart-bar"></i> Incident Distribution',
                        description: 'View the breakdown of different types of incidents reported.',
                        position: 'right'
                    }
                },
                {
                    element: '#hazardTypesChart',
                    popover: {
                        title: '<i class="fa-solid fa-chart-bar"></i> Hazard Types',
                        description: 'See the distribution of different types of hazards and their status.',
                        position: 'left'
                    }
                },
                {
                    element: '#barangayChart',
                    popover: {
                        title: '<i class="fa-solid fa-map-marked-alt"></i> Barangay Statistics',
                        description: 'See incident distribution across different barangays.',
                        position: 'top'
                    }
                },
                {
                    element: '#incidentStatusChart',
                    popover: {
                        title: '<i class="fa-solid fa-pie-chart"></i> Incident Status',
                        description: 'View the current status distribution of all reported incidents.',
                        position: 'right'
                    }
                },
                {
                    element: '#hazardStatusChart',
                    popover: {
                        title: '<i class="fa-solid fa-pie-chart"></i> Hazard Status',
                        description: 'Monitor the current status of all reported hazards.',
                        position: 'left'
                    }
                },
                {
                    popover: {
                        title: '<i class="fa-solid fa-circle-check"></i> Ready to Monitor!',
                        description: 'You\'re all set to monitor and manage incidents in Padre Garcia. Click any chart for detailed information.',
                        position: 'center'
                    }
                }
            ],
            onReset: () => {
                // Mark tour as seen when completed or closed
                localStorage.setItem('hasSeenDashboardTour', 'true');
            },
            onDestroyed: () => {
                // Also mark as seen when destroyed
                localStorage.setItem('hasSeenDashboardTour', 'true');
            }
        });

        // Only show tour for first-time visitors
        if (!hasSeenDashboardTour) {
            setTimeout(() => {
                driverObj.drive();
            }, 1000);
        }
    });

    // Add click handler for the guide button
    document.getElementById('dashboardGuide').addEventListener('click', () => {
        if (driverObj) {
            driverObj.drive();
        }
    });
</script>

<!-- Dashboard Stats -->
<script>
    // Store chart instances globally
    let monthlyTrendsChart = null;
    let hazardTrendsChart = null;
    let incidentTypesChart = null;
    let hazardTypesChart = null;
    let barangayChart = null;
    let monthlyCasualtiesChart = null;
    let incidentStatusChart = null;
    let hazardStatusChart = null;
    let selectedYear = 'all';

    function escapeHtml(str) {
        if (str === null || str === undefined) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    // Function to fetch and render monthly trends
    function updateDashboardStats(year = selectedYear) {
        fetch(`../php/analytics/fetch_stats.php?year=${year}`)
            .then(response => {
                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                return response.json();
            })
            .then(data => {
                console.log('Fetch stats:', data.cache_status);

                if (data.error) {
                    console.error('Server error:', data.error);
                    // console.log('Debug info:', data.debug);
                    return;
                }

                // Update Total Incidents
                document.getElementById('totalIncidents').textContent = data.total_incidents || '0';
                const percentElement = document.getElementById('totalPercent');
                const trendIcon = document.getElementById('totalTrend');

                // Set arrow color based on comparison with last month
                if (data.trend_direction === 'up') {
                    percentElement.textContent = `+${data.percent_change}% `;
                    percentElement.className = 'text-red-500 mr-2';
                    trendIcon.className = 'fa-solid fa-arrow-up text-red-500 mr-1';
                } else {
                    percentElement.textContent = `${data.percent_change}% `;
                    percentElement.className = 'text-green-500 mr-2';
                    trendIcon.className = 'fa-solid fa-arrow-down text-green-500 mr-1';
                }

                // Update Active Cases
                document.getElementById('activeCases').textContent = data.active_cases || '0';

                // Update Total Casualties
                document.getElementById('totalCasualties').textContent = data.total_casualties || '0';
                const casualtiesPercentElement = document.getElementById('casualtiesPercent');
                const casualtiesTrendIcon = document.getElementById('casualtiesTrend');

                if (data.casualties_trend_direction === 'up') {
                    casualtiesPercentElement.textContent = `+${data.casualties_percent_change}% `;
                    casualtiesPercentElement.className = 'text-red-500 mr-2';
                    casualtiesTrendIcon.className = 'fa-solid fa-arrow-up text-red-500 mr-1';
                } else {
                    casualtiesPercentElement.textContent = `${data.casualties_percent_change}% `;
                    casualtiesPercentElement.className = 'text-green-500 mr-2';
                    casualtiesTrendIcon.className = 'fa-solid fa-arrow-down text-green-500 mr-1';
                }

                // Update Active Hazards
                document.getElementById('activeHazards').textContent = data.active_hazards || '0';
                const hazardPercentElement = document.getElementById('hazardPercent');
                const hazardTrendIcon = document.getElementById('hazardTrend');

                if (data.hazards_trend_direction === 'up') {
                    hazardPercentElement.textContent = `+${data.hazards_percent_change}% `;
                    hazardPercentElement.className = 'text-red-500 mr-2';
                    hazardTrendIcon.className = 'fa-solid fa-arrow-up text-red-500 mr-1';
                } else {
                    hazardPercentElement.textContent = `${data.hazards_percent_change}% `;
                    hazardPercentElement.className = 'text-green-500 mr-2';
                    hazardTrendIcon.className = 'fa-solid fa-arrow-down text-green-500 mr-1';
                }
            })
            .catch(error => {
                console.error('Error fetching stats:', error);
                // Set default values if there's an error
                document.getElementById('totalIncidents').textContent = '0';
                document.getElementById('totalPercent').textContent = '0% ';
                document.getElementById('activeCases').textContent = '0';
                document.getElementById('totalCasualties').textContent = '0';
                document.getElementById('activeHazards').textContent = '0';
                document.getElementById('hazardPercent').textContent = '0% ';
            });
    }

    // Function to initialize/update charts
    function initializeUpdateCharts(year = selectedYear) {
        fetch(`../php/analytics/fetch_chart_data.php?year=${year}`)
            .then(response => response.json())
            .then(data => {
                console.log('Fetch chart data:', data.cache_status);
                const customPalette = [
                    '#062A74',
                    '#0F3B99',
                    '#2862DC',
                    '#5566FC',
                    '#5572AF',
                    '#5886E9',
                    '#FF5005',
                    '#FF9705',
                    '#ff9f19',
                    '#f3c465',
                    '#FFD580',
                    '#ffd18b',
                ];
                // Line Chart
                const lineOptions = {
                    chart: {
                        type: 'line',
                        height: 300,
                        toolbar: {
                            show: true
                        }
                    },
                    noData: {
                        text: 'No data available',
                        align: 'center',
                        verticalAlign: 'middle',
                        style: { color: '#888', fontSize: '16px' }
                    },      
                    series: [{
                        name: 'Incidents',
                        data: data.line.data
                    }],
                    xaxis: {
                        categories: data.line.labels
                    },
                    stroke: {
                        curve: 'smooth',
                        width: 3
                    },
                    colors: ['#062A74'],
                    markers: {
                        size: 4
                    },
                    yaxis: {
                        title: {
                            text: 'Number of Incidents'
                        }
                    }
                };

                const hazardTrendsOptions = {
                    chart: {
                        type: 'bar',
                        height: 300,
                        stacked: true,
                        stackedType: '100%',
                        toolbar: {
                            show: true
                        }
                    },
                    noData: {
                        text: 'No data available',
                        align: 'center',
                        verticalAlign: 'middle',
                        style: { color: '#888', fontSize: '16px' }
                    },  
                    plotOptions: {
                        bar: {
                            horizontal: false,
                            columnWidth: '55%',
                            borderRadius: 5
                        }
                    },
                    series: data.hazard_trends.series,
                    xaxis: {
                        categories: data.hazard_trends.labels,
                        labels: {
                            rotate: -45,
                            style: {
                                fontSize: '12px'
                            }
                        }
                    },
                    yaxis: {
                        title: {
                            text: 'Number of Hazards'
                        }
                    },
                    colors: ['#062A74', '#FF9705'],
                    legend: {
                        position: 'top'
                    },
                    dataLabels: {
                        enabled: true
                    }
                };
    
                const monthOrder = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];    

                const orderedSeries = data.bar.series.slice().sort((a, b) => {
                    // Extract month abbreviation from series name
                    const monthA = a.name.split(' ')[0];
                    const monthB = b.name.split(' ')[0];
                    return monthOrder.indexOf(monthA) - monthOrder.indexOf(monthB);
                });

                const orderedColors = orderedSeries.map((series, idx) => customPalette[idx % customPalette.length]);

                // Bar Chart
                const barOptions = {
                    chart: {
                        type: 'bar',
                        height: 300,
                        stacked: true,
                        stackedType: '100%',
                        toolbar: {
                            show: true
                        }
                    },
                    noData: {
                        text: 'No data available',
                        align: 'center',
                        verticalAlign: 'middle',
                        style: { color: '#888', fontSize: '16px' }
                    },  
                    plotOptions: {
                        bar: {
                            horizontal: true,
                            borderRadius: 4
                        }
                    },
                    series: orderedSeries,
                    xaxis: {
                        categories: data.bar.categories,
                        title: {
                            text: 'Number of Occurrences'
                        }
                    },
                    yaxis: {
                        title: {
                            text: 'Incident Types'
                        }
                    },
                    legend: {
                        position: 'top'
                    },
                    colors: orderedColors,
                };

                const hazardTypeOptions = {
                    chart: {
                        type: 'bar',
                        height: 300,
                        stacked: true,
                        stackedType: '100%',
                        toolbar: {
                            show: true
                        }
                    },
                    noData: {
                        text: 'No data available',
                        align: 'center',
                        verticalAlign: 'middle',
                        style: { color: '#888', fontSize: '16px' }
                    },  
                    plotOptions: {
                        bar: {
                            horizontal: true,
                            columnWidth: '55%',
                            borderRadius: 5
                        }
                    },
                    series: data.hazard_types.series,
                    xaxis: {
                        categories: data.hazard_types.categories,
                        title: {
                            text: 'Number of Hazards'
                        }
                    },
                    yaxis: {
                        title: {
                            text: 'Hazard Types'
                        }
                    },
                    colors: ['#062A74', '#FF9705'],
                    legend: {
                        position: 'top'
                    },
                    dataLabels: {
                        enabled: true
                    }
                };

                // Area Chart for Barangay Data
                const areaOptions = {
                    chart: {
                        type: 'area',
                        height: 300,
                        toolbar: {
                            show: true
                        }
                    },
                    noData: {
                        text: 'No data available',
                        align: 'center',
                        verticalAlign: 'middle',
                        style: { color: '#888', fontSize: '16px' }
                    },  
                    series: [{
                        name: 'Incidents',
                        data: data.area.data
                    }],
                    xaxis: {
                        categories: data.area.categories,
                        labels: {
                            rotate: -45,
                            style: {
                                fontSize: '12px'
                            }
                        }
                    },
                    yaxis: {
                        title: {
                            text: 'Number of Incidents'
                        }
                    },
                    dataLabels: {
                        enabled: false
                    },
                    fill: {
                        type: 'gradient',
                        gradient: {
                            shadeIntensity: 1,
                            opacityFrom: 0.7,
                            opacityTo: 0.9,
                            stops: [0, 90, 100]
                        }
                    },
                    colors: ['#0F3B99'],
                    stroke: {
                        curve: 'smooth',
                        width: 2  // Added thinner line width for cleaner look
                    },
                    tooltip: {  // Added tooltip for hover information
                        enabled: true,
                        y: {
                            formatter: function(val) {
                                return val + " incidents"
                            }
                        }
                    }
                };

                // Bar Chart for Monthly Casualties
                const casualtiesOptions = {
                    chart: {
                        type: 'area',
                        height: 300,
                        toolbar: {
                            show: true
                        }
                    },
                    series: [{
                        name: 'Casualties',
                        data: data.casualties.data
                    }],
                    xaxis: {
                        categories: data.casualties.labels,
                        labels: {
                            rotate: -45,
                            style: {
                                fontSize: '12px'
                            }
                        }
                    },
                    yaxis: {
                        title: {
                            text: 'Number of Casualties'
                        },
                        min: 0,
                        tickAmount: 5
                    },
                    colors: ['#0F3B99'],
                    fill: {
                        type: 'gradient',
                        gradient: {
                            shadeIntensity: 1,
                            opacityFrom: 0.7,
                            opacityTo: 0.9,
                            stops: [0, 90, 100]
                        }
                    },
                    stroke: {
                        curve: 'smooth',
                        width: 2
                    },
                    // markers: {
                    //     size: 4
                    // },
                    dataLabels: {
                        enabled: false
                    }
                };

                const statusOrder = ['False', 'Resolved', 'Active'];
                const statusColors = ['#FF5005', '#FF9705', '#062A74'];

                // Map data to the correct order
                const statusData = statusOrder.map(status => {
                    const idx = data.incident_status.labels.indexOf(status);
                    return idx !== -1 ? data.incident_status.data[idx] : 0;
                });

                // Combine into objects for filtering
                const statusPieData = statusOrder.map((status, i) => ({
                    label: status,
                    value: statusData[i],
                    color: statusColors[i]
                }));

                // Only keep statuses with value > 0
                const filteredStatusPieData = statusPieData.filter(item => item.value > 0);
                // Pie Chart: Incident Status
                const incidentPieOptions = {
                    chart: {
                        type: 'pie',
                        height: 300,
                        toolbar: {
                            show: true
                        }
                    },
                    noData: {
                        text: 'No data available',
                        align: 'center',
                        verticalAlign: 'middle',
                        style: { color: '#888', fontSize: '16px' }
                    },  
                    series: filteredStatusPieData.map(item => item.value),
                    labels: filteredStatusPieData.map(item => item.label),
                    colors: filteredStatusPieData.map(item => item.color),
                    legend: { position: 'bottom' },
                    tooltip: {
                        y: { formatter: function(val) { return val + " incidents"; } }
                    }
                };

                // Pie Chart: Hazard Status
                const hazardPieOptions = {
                    chart: {
                        type: 'pie',
                        height: 300,
                        toolbar: {
                            show: true
                        }
                    },
                    noData: {
                        text: 'No data available',
                        align: 'center',
                        verticalAlign: 'middle',
                        style: { color: '#888', fontSize: '16px' }
                    },  
                    series: data.hazard_status.data,
                    labels: data.hazard_status.labels,
                    colors: ['#062A74', '#FF9705'],
                    legend: {
                        position: 'bottom'
                    },
                    tooltip: {
                        y: {
                            formatter: function(val) {
                                return val + " hazards"
                            }
                        }
                    }
                };
    
                // Update or create charts
                if (monthlyTrendsChart) {
                    monthlyTrendsChart.updateOptions(lineOptions);
                } else {
                    monthlyTrendsChart = new ApexCharts(document.querySelector("#monthlyTrendsChart"), lineOptions);
                    monthlyTrendsChart.render();
                }

                if (hazardTrendsChart) {
                    hazardTrendsChart.updateOptions(hazardTrendsOptions);
                } else {
                    hazardTrendsChart = new ApexCharts(document.querySelector("#hazardTrendsChart"), hazardTrendsOptions);
                    hazardTrendsChart.render();
                }
                
                if (incidentTypesChart) {
                    incidentTypesChart.updateOptions(barOptions);
                } else {
                    incidentTypesChart = new ApexCharts(document.querySelector("#incidentTypesChart"), barOptions);
                    incidentTypesChart.render();
                }

                if (hazardTypesChart) {
                    hazardTypesChart.updateOptions(hazardTypeOptions);
                } else {
                    hazardTypesChart = new ApexCharts(document.querySelector("#hazardTypesChart"), hazardTypeOptions);
                    hazardTypesChart.render();
                }

                if (barangayChart) {
                    barangayChart.updateOptions(areaOptions);
                } else {
                    barangayChart = new ApexCharts(document.querySelector("#barangayChart"), areaOptions);
                    barangayChart.render();
                }

                if (monthlyCasualtiesChart) {
                    monthlyCasualtiesChart.updateOptions(casualtiesOptions);
                } else {
                    monthlyCasualtiesChart = new ApexCharts(document.querySelector("#monthlyCasualtiesChart"), casualtiesOptions);
                    monthlyCasualtiesChart.render();
                }

                if (incidentStatusChart) {
                    incidentStatusChart.updateOptions(incidentPieOptions);
                } else {
                    incidentStatusChart = new ApexCharts(document.querySelector("#incidentStatusChart"), incidentPieOptions);
                    incidentStatusChart.render();
                }

                if (hazardStatusChart) {
                    hazardStatusChart.updateOptions(hazardPieOptions);
                } else {
                    hazardStatusChart = new ApexCharts(document.querySelector("#hazardStatusChart"), hazardPieOptions);
                    hazardStatusChart.render();
                }
            })
            .catch(error => console.error('Error loading charts:', error));
    }

    document.addEventListener('DOMContentLoaded', function() {
        const yearFilter = document.getElementById('yearFilter');
        const resetFilter = document.getElementById('resetFilter');
        const currentYear = new Date().getFullYear();
    
        // Fetch years dynamically from backend
        fetch('../php/analytics/fetch_years.php')
            .then(response => response.json())
            .then(data => {
                if (data.years && Array.isArray(data.years) && data.years.length > 0) {
                    data.years.sort((a, b) => b - a).forEach((year, idx) => {
                        const option = document.createElement('option');
                        option.value = year;
                        option.textContent = year;
                        // Select the latest year (first in sorted list)
                        if (idx === 0) {
                            option.selected = true;
                        }
                        yearFilter.appendChild(option);
                    });

                    // Use latest year from data, not system year
                    const latestYear = data.years[0];
                    selectedYear = yearFilter.value;

                    yearFilter.disabled = false;
                    resetFilter.disabled = true; // Disabled initially (already at latest year)
                    updateDashboardStats(selectedYear);
                    initializeUpdateCharts(selectedYear);

                    // Store latestYear for later use
                    yearFilter.dataset.latestYear = latestYear;
                } else {
                    // No years available
                    yearFilter.innerHTML = '<option>No data</option>';
                    yearFilter.disabled = true;
                    resetFilter.disabled = true;
                
                    updateDashboardStats('all');
                    initializeUpdateCharts('all');
                }
            });
    
        yearFilter.addEventListener('change', function() {
            selectedYear = this.value;
            updateDashboardStats(selectedYear);
            initializeUpdateCharts(selectedYear);

            // Enable reset if not at latest year
            const latestYear = yearFilter.dataset.latestYear;
            resetFilter.disabled = (yearFilter.value == latestYear);
        });

        resetFilter.addEventListener('click', function() {
            const latestYear = yearFilter.dataset.latestYear;
            if (latestYear) {
                yearFilter.value = latestYear;
                selectedYear = latestYear;
                updateDashboardStats(selectedYear);
                initializeUpdateCharts(selectedYear);
                resetFilter.disabled = true;
            }
        });
    });
</script>

<!-- Map Overlaying -->
<script>
    // Make the minimap draggable
    const minimapContainer = document.getElementById('minimapContainer');
    let mapElement = null;
    let mainMap = null;
    let mapInstance = null;
    let isDragging = false;
    let currentX;
    let currentY;
    let initialX;
    let initialY;
    let xOffset = 0;
    let yOffset = 0;

    minimapContainer.addEventListener('mousedown', dragStart);
    document.addEventListener('mousemove', drag);
    document.addEventListener('mouseup', dragEnd);

    // Initialize the minimap
    function dragStart(e) {
        initialX = e.clientX - xOffset;
        initialY = e.clientY - yOffset;

        if (e.target === minimapContainer || minimapContainer.contains(e.target)) {
            isDragging = true;
        }
    }

    // Handle dragging
    function drag(e) {
        if (isDragging) {
            e.preventDefault();
            currentX = e.clientX - initialX;
            currentY = e.clientY - initialY;
            xOffset = currentX;
            yOffset = currentY;
            
            minimapContainer.style.transform = 
                `translate(${currentX}px, ${currentY}px)`;
        }
    }

    // End dragging
    function dragEnd(e) {
        initialX = currentX;
        initialY = currentY;
        isDragging = false;
    }

    // Expand the minimap to a full screen map
    function expandMap() {
        const mapOverlay = document.getElementById('mapOverlay');
        const mapContainer = document.getElementById('map2');
        const expandedSpot = document.getElementById('expandedMapSpot');
        
        if (mapContainer && expandedSpot) {
            mapOverlay.classList.remove('hidden');
            expandedSpot.appendChild(mapContainer);
            
            // Force map to redraw after moving it
            setTimeout(() => {
                if (map) {
                    map.invalidateSize();
                }
            }, 100);
        }
    }
    
    // Function to close the expanded map and return it to the minimap
    function closeExpandedMap() {
        const mapOverlay = document.getElementById('mapOverlay');
        const mapContainer = document.getElementById('map2');
        const minimapSpot = document.getElementById('minimapSpot');
        
        if (mapContainer && minimapSpot) {
            mapOverlay.classList.add('hidden');
            minimapSpot.appendChild(mapContainer);
            
            // Force map to redraw after moving it back
            setTimeout(() => {
                if (map) {
                    map.invalidateSize();
                }
            }, 100);
        }
    }

    // Add event listener for clicking outside the map to close it
    document.getElementById('mapOverlay').addEventListener('click', function(e) {
        if (e.target === this) {
            closeExpandedMap();
        }
    });

    // Add event listener for Escape key to close the expanded map
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeExpandedMap();
        }
    });
</script>

<!-- Tracking of activity -->
<script>
    let lastActivityTime = Date.now();
    const inactivityLimit = 300000; // 5 minutes in milliseconds
    let inactivityTimer;

    // Debounce function to prevent multiple rapid calls
    function debounce(func, wait) {
        let timeout;
        return function() {
            clearTimeout(timeout);
            timeout = setTimeout(() => {
                func.apply(this, arguments);
            }, wait);
        };
    }

    // Function to reset the inactivity timer
    function resetInactivityTimer() {
        // Only update if enough time has passed since last update (1 second)
        if (Date.now() - lastActivityTime >= 1000) {
            clearTimeout(inactivityTimer);
            inactivityTimer = setTimeout(logout, inactivityLimit);
            updateLastActivityTime();
            lastActivityTime = Date.now();
        }
    }

    // Debounced version of resetInactivityTimer
    const debouncedReset = debounce(resetInactivityTimer, 1000);

    // Function to log out the user
    function logout() {
        window.location.href = 'logout.php';
    }

    // Function to update the session on user activity
    function updateLastActivityTime() {
        fetch("update_act.php", {
            method: "POST",
            headers: {
                "Content-Type": "application/x-www-form-urlencoded",
            },
            body: "action=update_activity"
        }).catch(error => console.error('Error updating activity:', error));
    }

    // Event listeners to detect user activity
    document.addEventListener('mousemove', debouncedReset, { passive: true });
    document.addEventListener('keypress', debouncedReset, { passive: true });
    document.addEventListener('click', debouncedReset, { passive: true });

    // Initialize the inactivity timer when the page loads
    resetInactivityTimer();
</script>

<!-- Realtime Notifications-->
<script>
    let lastCheck = Math.floor(Date.now() / 1000);
    let notificationCount = 0;

    // Fetch notifications
    function fetchNotifications() {
        fetch(`../php/account/fetch_notifications.php`)
            .then(response => response.json())
            .then(data => {
                console.log('Fetch notifications:', data.cache_status);
                updateNotifications(data.notifications || []);
                const unreadCount = (data.notifications || []).filter(n => !n.is_read).length;
                updateNotificationBadge(unreadCount);
            });
    }

    // Update notification badge count
    function updateNotificationBadge(count) {
        ['Mobile', 'Desktop'].forEach(device => {
            const badge = document.getElementById(`notifCount${device}`);
            if (badge) {
                if (count > 0) {
                    badge.textContent = count;
                    badge.classList.remove('hidden');
                } else {
                    badge.textContent = '';
                    badge.classList.add('hidden');
                }
            }
        });
    }

    // Update notifications in the panel
    function updateNotifications(notifications) {
        const container = document.getElementById('notificationsList');
        if (!container) return;

        if (!Array.isArray(notifications) || notifications.length === 0) {
            container.innerHTML = `
                <div class="flex flex-col items-center justify-center py-6">
                    <i class="fa-regular fa-bell-slash text-6xl text-gray-300 mb-2"></i>
                    <div class="text-center text-gray-500 text-sm">No notifications</div>
                </div>
            `;           
            return;
        }

        const header = `
            <div class="p-4 border-b border-gray-100">
                <button onclick="markAllAsRead()" class="text-sm text-indigo-600 hover:text-indigo-800">
                    <i class="fa-solid fa-check-double mr-1"></i>
                    Mark all as read
                </button>
            </div>
        `;

        const content = notifications.map(notif => `
            <div data-notif-id="${notif.id}" 
                class="relative border-b border-gray-100 last:border-0 transition-all duration-200 
                ${ !notif.is_read 
                        ? (notif.action === 'Report')
                            ? 'bg-red-50' 
                            : 'bg-blue-50' 
                        : 'bg-white' }">
                <div class="p-4">
                    <div class="flex items-start justify-between">
                        <div class="flex items-center gap-2">
                            <div class="flex-shrink-0 w-5 h-5 rounded-full ${
                                (notif.action === 'Report') 
                                    ? 'bg-red-50' 
                                    : 'bg-indigo-50'
                            } flex items-center justify-center">
                                <i class="fa-solid ${
                                    (notif.action === 'Report')
                                        ? 'fa-triangle-exclamation text-red-500' 
                                        : 'fa-bell text-indigo-500'
                                } text-lg"></i>
                            </div>
                            <div class="min-w-0">
                                <p class="text-sm text-gray-900">${escapeHtml(notif.message)}</p>
                                <p class="text-xs text-gray-500 mt-0.5">${escapeHtml(notif.time_ago)}</p>
                            </div>
                        </div>
                        <button onclick="toggleNotifMenu(${notif.id})" class="p-0.5 text-gray-400 hover:text-gray-600">
                            <i class="fa-solid fa-ellipsis-vertical text-xs"></i>
                        </button>
                    </div>
                </div>
                <div id="notifMenu${notif.id}" class="hidden absolute right-2 top-6 w-28 bg-white rounded-md shadow-lg border border-gray-200 z-50">
                    <button onclick="markAsRead(${notif.id})" class="w-full px-2 py-1 text-xs text-left text-gray-700 hover:bg-gray-50">
                        Mark as read
                    </button>
                </div>
            </div>
        `).join('');

        container.innerHTML = header + content;
    }
    
    // Toggle notification panel visibility
    function toggleNotificationPanel() {
        const panel = document.getElementById('notificationPanel');
        panel.classList.toggle('hidden');
    }
    
    // Update the markAllAsRead function:
    function markAllAsRead() {
        // First check if there are any unread notifications
        const unreadNotifs = document.querySelectorAll('[data-notif-id].bg-blue-50, [data-notif-id].bg-red-50');
        
        if (unreadNotifs.length === 0) {
            // No unread notifications, don't show toast or make API call
            return;
        }

        fetch('../php/account/mark_notifications.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'mark_all=1'  // Add this parameter to indicate marking all
        }).then(() => {
            fetchNotifications(); // Refresh the notifications
            // Show success message
            Swal.fire({
                icon: 'success',
                title: 'All notifications marked as read',
                toast: true,
                position: 'top-end',
                showConfirmButton: false,
                timer: 2000
            });
        });
    }

    // Mark a single notification as read
    function markAsRead(notifId) {
        fetch('../php/account/mark_notifications.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `notif_id=${notifId}`
        }).then(() => {
                // Visual feedback
                const notifElement = document.querySelector(`[data-notif-id="${notifId}"]`);
                if (notifElement) {
                    notifElement.classList.remove('bg-blue-50');
                    notifElement.classList.add('bg-white');
                }
                // Close the menu
                document.getElementById(`notifMenu${notifId}`).classList.add('hidden');
                // Refresh notifications immediately
                fetchNotifications();
        });
    }

    // Toggle notification menu
    function toggleNotifMenu(notifId) {
        const menu = document.getElementById(`notifMenu${notifId}`);
        const allMenus = document.querySelectorAll('[id^="notifMenu"]');
        
        allMenus.forEach(m => {
            if (m.id !== `notifMenu${notifId}`) {
                m.classList.add('hidden');
            }
        });
        
        menu.classList.toggle('hidden');
    }

    // Toggle notification panel
    ['Mobile', 'Desktop'].forEach(device => {
        const btn = document.getElementById(`notifBtn${device}`);
        if (btn) {
            btn.addEventListener('click', (e) => {
                e.stopPropagation();
                toggleNotificationPanel();
            });
        }
    });

    function closeNotificationPanel() {
        const panel = document.getElementById('notificationPanel');
        panel.classList.add('hidden');
    }

    // Close panel when clicking outside
    document.addEventListener('click', (e) => {
        const panel = document.getElementById('notificationPanel');
        const notifBtns = document.querySelectorAll('[id^="notifBtn"]');
        
        if (!panel) return;
        
        let clickedButton = false;
        notifBtns.forEach(btn => {
            if (btn.contains(e.target)) clickedButton = true;
        });
        
        if (!panel.contains(e.target) && !clickedButton) {
            panel.classList.add('hidden');
        }
    });

    // Initial fetch and start polling
    // setInterval(fetchNotifications, 2500);
    fetchNotifications();
</script>

<!-- Role/Status Change and Incident Alert -->
<script>
    let lastStatusToken = '';
    let lastReportsToken = '';
    let sessionChangedHandled = false;
    let incidentAlertHandled = false;
    let emergencySound = null;
    let isEmergencyPlaying = false;

    function handleEmergencySound(action) {
        if (!emergencySound) {
            emergencySound = document.getElementById('emergencySound');
            emergencySound.volume = 0.5;
        }
        
        if (action === 'play' && !isEmergencyPlaying) {
            emergencySound.currentTime = 0;
            emergencySound.play()
                .then(() => {
                    isEmergencyPlaying = true;
                })
                .catch(error => {
                    console.error('Error playing sound:', error);
                });
        } else if (action === 'stop' && isEmergencyPlaying) {
            emergencySound.pause();
            emergencySound.currentTime = 0;
            isEmergencyPlaying = false;
        }
    }

    function updateIncidentBadges(count) {
        const badgeIds = [
            'activeIncidentBadge',
            'activeIncidentBadgeDropdown',
            'activeIncidentBadgeIncidents',
            'activeIncidentBadgeMobile',
            'activeIncidentBadgeDropdownMobile',
            'activeIncidentBadgeHamburger'
        ];
        badgeIds.forEach(id => {
            const badge = document.getElementById(id);
            if (badge) {
                if (count > 0) {
                    badge.textContent = count;
                    badge.classList.remove('hidden');
                    badge.classList.add('flex');
                } else {
                    badge.textContent = '';
                    badge.classList.remove('flex');
                    badge.classList.add('hidden');
                }
            }
        });
    }

    // Optimized unified polling
    function unifiedDashboardPoll() {
        fetch('../php/unified/acc_status_new_reports.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                status_token: lastStatusToken,
                reports_token: lastReportsToken
            })
        })                
            .then((response) => {
                if (!response.ok) throw new Error("Network response was not ok");
                return response.json();
            })
            .then(data => {
                const status = data.status;
                const reports = data.reports;

                if (status && status.token) lastStatusToken = status.token;
                if (reports && reports.token) lastReportsToken = reports.token;

                console.log('Unified poll - Account Status:', status ? status.cache_status : 'No status data', 'Reports:', reports ? reports.cache_status : 'No reports data');

                // --- Handle Account Status ---
                if (status && status.accountStatus && status.accountStatus.hasChanges && !sessionChangedHandled) {
                    sessionChangedHandled = true;
                    Swal.fire({
                        icon: 'warning',
                        title: 'Session Notice',
                        text: status.accountStatus.message,
                        allowOutsideClick: false,
                        allowEscapeKey: false,
                        confirmButtonText: 'OK',
                        confirmButtonColor: '#52b855',
                        timer: 3000,
                        timerProgressBar: true,
                    }).then(() => {
                        window.location.href = 'logout.php';
                    });
                    return; // Do not schedule next poll
                }

                // --- Handle New Reports ---
                if (reports) {
                    updateIncidentBadges(reports.activeReportIds.length);

                    const lastAlertedIds = JSON.parse(localStorage.getItem('lastAlertedReportIds') || '[]');
                    const newIds = reports.activeReportIds.filter(id => !lastAlertedIds.includes(id));
                    if (newIds.length > 0 && !incidentAlertHandled) {
                        incidentAlertHandled = true;
                        localStorage.setItem('lastAlertedReportIds', JSON.stringify(reports.activeReportIds));
                       
                        // Start playing emergency sound
                        handleEmergencySound('play');

                        Swal.fire({
                            title: 'New Incident Report!',
                            text: 'A new incident has been reported. Would you like to view it on the Incident Map?',
                            icon: 'warning',
                            showCancelButton: true,
                            confirmButtonColor: '#d33',
                            cancelButtonColor: '#d1d5db',
                            confirmButtonText: 'View Report',
                            cancelButtonText: 'Dismiss',
                            allowOutsideClick: false,
                            allowEscapeKey: true,
                        }).then((result) => {
                            // Stop emergency sound
                            handleEmergencySound('stop');
                            incidentAlertHandled = false;

                            if (result.isConfirmed) {
                                window.location.href = 'incident_map.php';
                            } else {
                                setTimeout(unifiedDashboardPoll, 1000);
                            }
                        });
                        return; // Do not schedule next poll here
                    }
                }

                // Only schedule next poll if no Swal is open
                setTimeout(unifiedDashboardPoll, 1000);
            })
            .catch(error => {
                console.error('Error in unified dashboard poll:', error);
                setTimeout(unifiedDashboardPoll, 5000);
            });
    }

    document.addEventListener('DOMContentLoaded', function() {
        lastStatusToken = localStorage.getItem('lastStatusToken') || '';
        lastReportsToken = localStorage.getItem('lastReportsToken') || '';
        unifiedDashboardPoll();
    });
</script>

<!-- Scripts -->
<script src="../js/qgis2web_expressions.js"></script>
<script src="../js/L.Control.Locate.min.js"></script>
<script src="../js/leaflet.rotatedMarker.js"></script>
<script src="../js/leaflet.pattern.js"></script>
<script src="../js/leaflet-hash.js"></script>
<script src="../js/Autolinker.min.js"></script>
<script src="../js/rbush.min.js"></script>
<script src="../js/labelgun.min.js"></script>
<script src="../js/labels.js"></script>
<script src="../js/leaflet-measure.js"></script>
<script src="../js/leaflet-search.js"></script>

<!-- GeoJSON Data -->
<script src="../data/PG_Brgy_Boundary_Cadastral_edited_1.js"></script>
<script src="../data/Buildings_2.js"></script>

<!-- Initialize Map (Make sure it's the last script to load) -->
<script src="../js/incidents/heat_map.js"></script>

<script>
    if ('serviceWorker' in navigator) {
    navigator.serviceWorker.register('../sw.js')
        // .then(reg => console.log('Service Worker registered', reg))
        .catch(err => console.error('Service Worker registration failed', err));
    }
</script>
</body>
</html>
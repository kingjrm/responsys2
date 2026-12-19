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

<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="initial-scale=1,user-scalable=no,maximum-scale=1,width=device-width">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <!-- Standard PNG favicon -->
    <link rel="icon" type="image/png" href="../images/logo.png">

    <!-- Optional: for iOS / Apple devices -->
    <link rel="apple-touch-icon" href="../images/logo.png">
    <!-- Poppins font -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" integrity="sha512-DTOQO9RWCH3ppGqcWaEA1BIZOC6xxalwEsw9c2QQeAIftl+Vegovlnee1c9QX4TctnWMn13TZye+giMm8e2LwA==" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <link rel="preload" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/webfonts/fa-regular-400.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/webfonts/fa-solid-900.woff2" as="font" type="font/woff2" crossorigin>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Turf.js/6.5.0/turf.min.js"></script>
    <!-- Driver.js -->
    <script src="https://cdn.jsdelivr.net/npm/driver.js@latest/dist/driver.js.iife.js"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/driver.js@latest/dist/driver.css"/>

    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.7.1/dist/leaflet.css" />
    <link rel="stylesheet" href="../css/tailwind/style.css">
    <link rel="stylesheet" href="../css/tailwind/output.css">
    <!-- Add Leaflet Draw CSS -->
    <link rel="stylesheet" href="../css/leaflet.draw.css">

    <!-- Other Required CSS -->
    <link rel="stylesheet" href="../css/L.Control.Locate.min.css">
    <link rel="stylesheet" href="../css/qgis2web.css">
    <link rel="stylesheet" href="../css/fontawesome-all.min.css">
    <link rel="stylesheet" href="../css/leaflet-search.css">
    <!-- <link rel="stylesheet" href="css/leaflet-control-geocoder.Geocoder.css"> -->
    <link rel="stylesheet" href="../css/leaflet-measure.css">
    
    <script src="https://unpkg.com/leaflet@1.7.1/dist/leaflet.js"></script>    

    <!-- Add Leaflet Draw JS -->
    <script src="../js/leaflet.draw.js"></script>
    
    <title>Hazard Map</title>
    <style>
        @media print {
            body > *:not(#print-area) {
                display: none !important;
            }
            .leaflet-control-container,
            .leaflet-top,
            .leaflet-bottom {
                display: none !important;
                visibility: hidden !important;
            }
            @page { size: landscape; }
            #print-area {
                display: block !important;
                top: 0;
                left: 0;
                margin: 0 !important;
                position: static !important;
                width: 100vw !important;
                height: 100vh !important;
            }
            #legend {
                display: none !important;
            }
            #print-legend-wrapper #legend {
                display: block !important;
                position: static !important;
                margin: 0 !important;
                left: auto !important;
                bottom: auto !important;
            }
        }
        /* Responsive: Move Leaflet controls and filter button down on small screens */
        @media (max-width: 640px) {
            .leaflet-top.leaflet-left,
            .leaflet-top.leaflet-right {
                top: 80px !important; /* Adjust as needed for your search bar height */
            }
            #filter-container {
                top: 100px !important;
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
                            <p class="text-[21px] font-medium skeleton-text">Hazard Map</p>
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
                                <button id="notifBtnMobile" class="p-2 hover:bg-gray-100 rounded-full relative">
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
                        <div class="hidden sm:flex items-center gap-4 relative skeleton-text">
                            <!-- Desktop notification bell -->
                            <button id="notifBtnDesktop" class="p-2 hover:bg-gray-100 rounded-full relative">
                                <i class="fa-regular fa-bell text-gray-600 skeleton-text"></i>
                                <span id="notifCountDesktop" class="hidden absolute -top-1 -right-1 bg-red-500 text-white text-xs w-5 h-5 flex items-center justify-center rounded-full skeleton-text"></span>
                            </button>
                        </div>
                    </div>
                </div>
            </header>

            <div id="notificationPanel" class="hidden absolute right-4 top-16 w-[400px] bg-white rounded-lg shadow-lg border border-gray-200 z-[1000]">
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
                <div class="bg-white rounded-xl shadow-sm border p-4 sm:p-6 mb-6 w-full h-100vh">
                    <div class="restore-map relative w-full h-full rounded-md border">
                        <div id="loader-container" class="absolute inset-0 bg-white/90 flex items-center justify-center">
                            <img id="loading-gif" src="../images/loading.gif" alt="Loading..." class="loader-gif">                            
                            <!-- <div class="loader"></div>
                            <div class="loader-text">Loading map...</div> -->
                        </div>
                        
                        <!-- Map Container -->
                        <div id="map" class="w-full h-full relative"></div>

                        <!-- Form Container (Positioned inside the map) -->
                        <div id="form-container2" class="absolute top-4 right-4 bg-white p-4 rounded-lg shadow-md z-10" style="display: none;">
                            <form id="locationForm" class="mb-4">
                                <!-- Hazard Type -->
                                <label for="hazard_type" class="block text-sm font-medium text-gray-700">Hazard Type:</label>
                                <select id="hazard_type" name="hazard_type" required class="block w-full rounded-md bg-white px-3 py-1.5 text-base text-gray-900 ring-1 ring-inset ring-gray-300 focus:outline-indigo-600 sm:text-sm">
                                    <option value="" disabled selected>Select Hazard Type</option>
                                    <option value="Landslide">Landslide</option>
                                    <option value="Accident Prone">Accident Prone</option>
                                    <option value="Flood">Flood</option>
                                    <option value="Fire">Fire</option>
                                    <option value="Earthquake">Earthquake</option>
                                </select><br>

                                <!-- Description -->
                                <label for="description" class="block text-sm font-medium text-gray-700">Description:</label>
                                <textarea id="description" name="description" required class="block w-full rounded-md bg-white px-3 py-1.5 text-base text-gray-900 border border-gray-300 focus:outline-indigo-600 sm:text-sm"></textarea><br>

                                <!-- Form Buttons -->
                                <button type="submit" class="w-full rounded-md bg-indigo-600 px-3 py-2 text-sm font-semibold text-white shadow-xs hover:bg-indigo-500 focus:outline-indigo-600">
                                    Add to Map
                                </button>

                                <button type="button" onclick="cancelForm()" class="mt-2 w-full rounded-md bg-gray-600 px-3 py-2 text-sm font-semibold text-white shadow-xs hover:bg-gray-500 focus:outline-gray-600">
                                    Cancel
                                </button>

                            </form>
                        </div>

                        <div class="absolute left-1/2 top-8 z-30 -translate-x-1/2">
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

                        <!-- Legend Container -->
                        <div id="legend" class="absolute bottom-4 text-[14px] left-4 bg-white rounded-lg shadow-md border border-gray-200" style="color: #444444;">
                            <h4 class="mb-2 font-semibold">Legend</h4>
                            <ul id="legend-list" class="list-none p-0 m-0">
                                <li class="flex items-center">
                                    <span style="background: rgba(190,178,151,1.0); width: 10px; height: 10px; border-radius: 50%; display: inline-block; margin-right: 5px;"></span>
                                    <span>Buildings</span>
                                </li>
                            </ul>
                        </div>

                        <!-- Filter Button & Dropdown -->
                        <div id="filter-container" class="absolute top-4 right-4 z-[999] flex flex-col scale-90 sm:scale-100 transform-origin-top-right">
                            <div class="flex flex-row gap-2">
                                <button id="printMapBtn" class="bg-white p-1.5 sm:p-2 rounded-full shadow hover:bg-gray-100 hover:scale-105 hover:shadow-lg transition-all duration-300 w-9 h-9 sm:w-11 sm:h-11 flex items-center justify-center">
                                    <i class="fa-solid fa-print text-gray-700 text-sm sm:text-base"></i>
                                </button>

                                <span id="sessionFullName" style="display:none;">
                                <?php
                                    $fullName = '';
                                    if (isset($_SESSION['first_name'])) {
                                        $fullName = $_SESSION['first_name'];
                                        if (isset($_SESSION['middle_name']) && !empty($_SESSION['middle_name'])) {
                                            $fullName .= ' ' . substr($_SESSION['middle_name'], 0, 1) . '. ';
                                        }
                                        if (isset($_SESSION['last_name'])) {
                                            if (!isset($_SESSION['middle_name']) || empty(trim($_SESSION['middle_name']))) {
                                                $fullName .= ' ';
                                            }
                                            $fullName .= $_SESSION['last_name'];
                                        }
                                        if (isset($_SESSION['suffix']) && !empty($_SESSION['suffix'])) {
                                            $fullName .= ' ' . $_SESSION['suffix'];
                                        }
                                    }
                                    echo htmlspecialchars($fullName);
                                ?>
                                </span>
                                <span id="sessionPosition" style="display:none;">
                                <?php
                                    $position = '';
                                    if (isset($_SESSION['position'])) {
                                        $position = $_SESSION['position'];
                                    }
                                    echo htmlspecialchars($position);
                                ?>
                                </span>

                                <button id="filterBtn" class="bg-white p-1.5 sm:p-2 rounded-full shadow hover:bg-gray-100 hover:scale-105 hover:shadow-lg transition-all duration-300 w-9 h-9 sm:w-11 sm:h-11 flex items-center justify-center">
                                    <i class="fa-solid fa-filter text-gray-700 text-sm sm:text-base"></i>
                                </button>
                            </div>
                            
                            <div id="filterDropdown" class="hidden mt-2 bg-white rounded-xl shadow-lg border border-gray-200 p-1.5 sm:p-2 min-w-[160px] sm:min-w-[200px] max-w-[240px] sm:max-w-[280px]">
                                <p class="font-semibold mb-2 text-xs sm:text-sm text-gray-700 px-1.5 sm:px-2">Filter by Hazard Type</p>
                                <ul id="filter-list" class="space-y-0.5 sm:space-y-1 text-xs sm:text-sm"></ul>
                                <button id="clearFilterBtn" class="w-full bg-gray-100 text-gray-600 hover:bg-gray-200 hover:text-gray-800 rounded-lg py-2 px-2.5 text-xs sm:text-sm font-medium cursor-pointer transition-all mt-1.5 sm:mt-2">Show All Hazards</button>
                            </div>
                        </div>

                    </div>
                </div>
            </section>
        </div>
    </main>

    <!-- Print Area -->
    <div id="print-area" style="display:none;">
        <div style="display:flex; align-items:center; justify-content:center; width:100vw; height:100vh;">
            <div style="display:flex; flex-direction:row; align-items:center; justify-content:center; gap:3vw; width:98vw; height:90vh;">
                <!-- Map -->
                <div id="print-map-wrapper" style="width:70vw; height:100vh; max-width:70vw; max-height:90vh; position:relative; overflow:hidden; border-radius:5px; box-shadow:0 2px 16px rgba(0,0,0,0.08); background:#fff; z-index:10; border:2px dashed #333;">
                    <!-- JS will move #map here -->
                    <img src="../images/compass.png" alt="Compass" style="position:absolute;top:5px;right:10px;width:130px;height:130px;z-index:20;pointer-events:none;">
                </div>
                <!-- Right Panel-->
                <div style="width:20vw; height:90vh; display:flex; flex-direction:column; align-items:center; justify-content:center; text-align:center;">
                    <!-- Logo -->
                    <img src="../images/pg_logo.png" alt="PG Logo" style="max-width:120px; max-height:120px; margin-bottom:18px;">
                    <!-- Municipality/Province -->
                    <div style="margin-bottom:18px;">
                        <div style="font-size:22px; font-weight:700;">Municipality of Padre Garcia</div>
                        <div style="font-size:18px; color:#444;">Province of Batangas</div>
                    </div>
                    <!-- Date/Time -->
                    <div id="print-date" style="font-size:16px; color:#333; margin-bottom:18px;"></div>
                    <!-- Legend -->
                    <div id="print-legend-wrapper" style="width:100%; margin-bottom:32px; display:flex; justify-content:center;">
                        <!-- JS will move #legend here -->
                    </div>
                    <!-- Spacer to push "Prepared by" to bottom -->
                    <div style="flex:1;"></div>
                    <!-- Prepared by -->
                    <div style="width:100%;">
                        <div style="font-size:18px; font-weight:600; text-align:left;">Prepared by:</div>
                        <div style="margin-top:50px; width:100%; position:relative;">
                            <div style="font-size:17px; font-weight:500; text-align:left; margin-top:8px;">
                                <span id="print-prepared-by"></span><br>
                                <span id="print-position" style="font-size: 14px !important; color: #444 !important; font-weight: normal !important;"></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="../js/qgis2web_expressions.js"></script>
    <!-- <script src="js/leaflet.js"></script> -->
    <!-- <script src="js/L.Control.Layers.Tree.min.js"></script> -->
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
    <!-- <script src="js/map-init.js"></script> -->
    <script src="../js/hazards/hazards.js?v=2"></script>
    <script src="../js/skeleton-loading.js"></script>

<!-- Driver.js Tour -->
<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Initialize variables
        let driverObj;
        const hasSeenHazardMapTour = localStorage.getItem('hasSeenHazardMapTour');
        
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
                    element: '#filter-container',
                    popover: {
                        title: '<i class="fa-solid fa-filter"></i> Map Controls',
                        description: 'Filter hazards and generate printable hazard map for your selected area.',
                        position: 'left'
                    }
                },
                {
                    element: '.leaflet-draw',
                    popover: {
                        title: '<i class="fa-solid fa-draw-polygon"></i> Drawing Tools',
                        description: 'Use these tools to mark hazard areas. You can draw and update polygons or rectangles to indicate affected regions. <br><br>After drawing, a form will appear where you can enter the hazard type and description.',
                        position: 'right'
                    }
                },
                {
                    element: '#map',
                    popover: {
                        title: '<i class="fa-solid fa-map"></i> Hazard Map Overview',
                        description: 'This map displays all marked hazard zones in Padre Garcia. Click on any marked area to view its details.',
                        position: 'center'
                    }
                },
                {
                    popover: {
                        title: '<i class="fa-solid fa-circle-check"></i> Ready to Navigate!',
                        description: 'You\'re all set to explore and monitor hazards across Padre Garcia.',
                        position: 'center'
                    }
                }
            ],
            onReset: () => {
                localStorage.setItem('hasSeenHazardMapTour', 'true');
            },
            onDestroyed: () => {
                localStorage.setItem('hasSeenHazardMapTour', 'true');
            }
        });

        // Only show tour for first-time visitors
        if (!hasSeenHazardMapTour) {
            setTimeout(() => {
                driverObj.drive();
            }, 1000);
        }

        // Add guide button click handler
        document.getElementById('dashboardGuide').addEventListener('click', () => {
            driverObj.drive();
        });
    });
</script>

<!-- Reset GIF Animation -->
<script>
    // Function to reset GIF animation
    function resetGif() {
        const gif = document.getElementById('loading-gif');
        const src = gif.src;
        gif.src = '';
        gif.src = src + '?t=' + new Date().getTime();
    }

    // Reset GIF on page load
    // window.addEventListener('load', resetGif);

    // Reset GIF when showing loader
    const observer = new MutationObserver((mutations) => {
        mutations.forEach((mutation) => {
            // Only reset GIF when loader becomes visible (remove 'loader-hidden' class)
            if (!mutation.target.classList.contains('loader-hidden')) {
                resetGif();
            }
        });
    });

    // Start observing the loader container for class changes
    observer.observe(document.getElementById('loader-container'), {
        attributes: true,
        attributeFilter: ['class']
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

    function escapeHtml(str) {
        if (str === null || str === undefined) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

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

<script>
    if ('serviceWorker' in navigator) {
    navigator.serviceWorker.register('../sw.js')
        // .then(reg => console.log('Service Worker registered', reg))
        .catch(err => console.error('Service Worker registration failed', err));
    }
</script>

</body>
</html>

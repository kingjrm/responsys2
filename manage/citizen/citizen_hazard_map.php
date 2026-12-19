<?php
session_start();

date_default_timezone_set('Asia/Manila');
$currentTime = date('H:i:s'); 

// Check if user is logged in and is a Citizen Account
if (
    !isset($_SESSION['user']) || $_SESSION['user'] !== true ||
    !isset($_SESSION['account_type'], $_SESSION['role'], $_SESSION['position']) ||
    $_SESSION['account_type'] !== 'Citizen Account' ||
    strtolower($_SESSION['role']) !== 'user' ||
    strtolower($_SESSION['position']) !== 'citizen'
) {
    // Redirect to login if not authorized
    header('Location: ../../login.php');
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="initial-scale=1,user-scalable=no,maximum-scale=1,width=device-width">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <!-- Standard PNG favicon -->
    <link rel="icon" type="image/png" href="../../images/logo.png">

    <!-- Optional: for iOS / Apple devices -->
    <link rel="apple-touch-icon" href="../../images/logo.png">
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
    <link rel="stylesheet" href="../../css/tailwind/style.css">
    <link rel="stylesheet" href="../../css/tailwind/output.css">
    <!-- Add Leaflet Draw CSS -->
    <link rel="stylesheet" href="../../css/leaflet.draw.css">

    <!-- Other Required CSS -->
    <link rel="stylesheet" href="../../css/L.Control.Locate.min.css">
    <link rel="stylesheet" href="../../css/qgis2web.css">
    <link rel="stylesheet" href="../../css/fontawesome-all.min.css">
    <link rel="stylesheet" href="../../css/leaflet-search.css">
    <!-- <link rel="stylesheet" href="css/leaflet-control-geocoder.Geocoder.css"> -->
    <link rel="stylesheet" href="../../css/leaflet-measure.css">
    
    <script src="https://unpkg.com/leaflet@1.7.1/dist/leaflet.js"></script>    

    <!-- Add Leaflet Draw JS -->
    <script src="../../js/leaflet.draw.js"></script>
    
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
    <main class="flex h-full w-full overflow-hidden">
        <div class="flex-1 flex flex-col min-h-0 w-full">
            <!-- Header -->
            <header class="sticky top-0 z-40 w-full bg-[#fffdfd] border shadow backdrop-blur supports-[backdrop-filter]:bg-background/60">
                <div class="px-3 py-3 mx-4 flex flex-row items-center justify-between gap-4">
                    <!-- Title + Date/Notif (Grouped on mobile) -->
                    <div class="flex justify-between items-center w-full">
                        <div class="flex items-center gap-2">
                            <?php include("../../components/citizen_sidebar.php"); ?>
                            <p class="font-medium skeleton-text text-lg sm:text-xl">Hazard Map</p>
                        </div>

                        <!-- Date and Icon (Mobile Only) -->
                        <div class="flex items-center gap-4 relative">
                            <p class="text-gray-600 skeleton-text text-xs sm:text-sm md:text-base ml-2"><?php echo date('F d, Y'); ?></p>
                            <!-- Mobile Notif -->
                            <div class="flex items-center gap-4 relative">
                                <!-- Mobile notification bell -->
                                <button id="notifBtnMobile" class="p-2 hover:bg-gray-100 rounded-full relative">
                                    <i class="fa-regular fa-bell text-gray-600 skeleton-text"></i>
                                    <span id="notifCountMobile" class="hidden absolute -top-1 -right-1 bg-red-500 text-white text-xs w-5 h-5 flex items-center justify-center rounded-full skeleton-text"></span>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </header>

            <div id="notificationPanel" class="hidden absolute right-4 top-16 w-[280px] bg-white rounded-lg shadow-lg border border-gray-200 z-[1000]">
                <div class="flex items-center justify-between p-4 border-b">
                    <h3 class="text-lg font-medium">Notifications</h3>
                    <button class="text-gray-400 hover:text-gray-600" onclick="closeNotificationPanel()">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>
                <div id="notificationsList" class="max-h-[300px] overflow-y-auto divide-y divide-gray-200"></div>
            </div>

            <!-- Main Content -->
            <section id="hazard-map-section" class="flex-1 bg-zinc-50 p-4 sm:p-6 overflow-y-auto min-h-0 w-full">
                <div class="relative bg-white rounded-xl shadow-sm border p-4 sm:p-6 mb-6 w-full h-100vh">
                    <div id="loader-container2" class="absolute inset-0 bg-white/90 flex items-center justify-center">
                        <img id="loading-gif" src="../../images/loading.gif" alt="Loading..." class="loader-gif">                            
                    </div>
                        
                    <!-- Map Container -->
                    <div id="citizenMap" class="w-full h-full relative" style="min-height: 85vh; z-index: 1;"></div>

                    <div class="absolute left-1/2 top-8 z-30 -translate-x-1/2">
                        <div id="custom-search-bar" class="flex items-center bg-white rounded-xl shadow px-4 py-2 border border-gray-200 relative" style="min-width: 300px;">
                            <img src="../../images/logo.png" alt="Logo" class="w-8 h-8 mr-3" />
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
                    <div id="legend" class="absolute bottom-4 text-[14px] sm:text-base left-4 bg-white rounded-lg shadow-md border border-gray-200 scale-90 sm:scale-100 transform-origin-bottom-left" style="color: #444444;">
                        <h4 class="mb-2 font-semibold text-sm sm:text-base">Legend</h4>
                        <ul id="legend-list" class="list-none p-0 m-0 text-xs sm:text-sm">
                            <li class="flex items-center">
                                <span style="background: rgba(190,178,151,1.0); width: 10px; height: 10px; border-radius: 50%; display: inline-block; margin-right: 5px;"></span>
                                <span>Buildings</span>
                            </li>
                        </ul>
                    </div>
                        
                    <!-- Filter Button & Dropdown -->
                    <div id="filter-container" class="absolute top-4 right-4 z-30 scale-90 sm:scale-100 transform-origin-top-right">
                        <button id="filterBtn" class="bg-white p-1.5 sm:p-2 rounded-full shadow hover:bg-gray-100 hover:scale-105 hover:shadow-lg transition-all duration-300 w-9 h-9 sm:w-11 sm:h-11 flex items-center justify-center">
                            <i class="fa-solid fa-filter text-gray-700 text-sm sm:text-base"></i>
                        </button>
                        <div id="filterDropdown" class="hidden mt-2 bg-white rounded-xl shadow-lg border border-gray-200 p-1.5 sm:p-2 min-w-[160px] sm:min-w-[200px] max-w-[240px] sm:max-w-[280px]">
                            <p class="font-semibold mb-2 text-xs sm:text-sm text-gray-700 px-1.5 sm:px-2">Filter by Hazard Type</p>
                            <ul id="filter-list" class="space-y-0.5 sm:space-y-1 text-xs sm:text-sm">
                                <!-- Filter options will be added here dynamically -->
                            </ul>
                            <button id="clearFilterBtn" class="w-full bg-gray-100 text-gray-600 hover:bg-gray-200 hover:text-gray-800 rounded-lg py-2 px-2.5 text-xs sm:text-sm font-medium cursor-pointer transition-all mt-1.5 sm:mt-2">Show All Hazards</button>
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </main>

    <!-- Scripts -->
    <script src="../../js/qgis2web_expressions.js"></script>
    <!-- <script src="js/leaflet.js"></script> -->
    <!-- <script src="js/L.Control.Layers.Tree.min.js"></script> -->
    <script src="../../js/L.Control.Locate.min.js"></script>
    <script src="../../js/leaflet.rotatedMarker.js"></script>
    <script src="../../js/leaflet.pattern.js"></script>
    <script src="../../js/leaflet-hash.js"></script>
    <script src="../../js/Autolinker.min.js"></script>
    <script src="../../js/rbush.min.js"></script>
    <script src="../../js/labelgun.min.js"></script>
    <script src="../../js/labels.js"></script>
    <script src="../../js/leaflet-measure.js"></script>
    <script src="../../js/leaflet-search.js"></script>

    <!-- GeoJSON Data -->
    <script src="../../data/PG_Brgy_Boundary_Cadastral_edited_1.js"></script>
    <script src="../../data/Buildings_2.js"></script>

    <!-- Initialize Map (Make sure it's the last script to load) -->
    <!-- <script src="js/map-init.js"></script> -->
    <script src="../../js/hazards/citizen_hazards2.js"></script>
    <script src="../../js/skeleton-loading.js"></script>
<!-- Notifications -->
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
        fetch(`../../php/account/fetch_notifications.php`)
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

        fetch('../../php/account/mark_notifications.php', {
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
        fetch('../../php/account/mark_notifications.php', {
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

    fetchNotifications();
</script>

<!-- Role or Status Change -->
<script>
    let sessionChangedHandled = false;
    let lastStatusToken = '';

    function checkAccountStatus() {
        fetch(`../../php/account/check_status.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ token: lastStatusToken })
        })
            .then(response => response.json())
            .then(data => {
                // Store new token if provided
                if (data.token) {
                    lastStatusToken = data.token;
                }
                // Check for changes in status
                if (data.hasChanges) {
                    sessionChangedHandled = true;

                    Swal.fire({
                        icon: 'warning',
                        title: 'Session Notice',
                        text: data.message,
                        allowOutsideClick: false,
                        allowEscapeKey: false,
                        confirmButtonText: 'OK',
                        confirmButtonColor: '#52b855',
                        timer: 3000,
                        timerProgressBar: true,
                    }).then(() => {
                        window.location.href = '../logout.php';
                    });
                }

                // Immediately check again after receiving response
                if (!sessionChangedHandled) {
                    setTimeout(checkAccountStatus, 1000);
                }
            })
            .catch(error => {
                console.error('Error checking account status:', error);
                // On error, wait 5 seconds before retrying
                if (!sessionChangedHandled) {
                    setTimeout(checkAccountStatus, 5000);
                }
            });
    }

    // Start the long polling when page loads
    document.addEventListener('DOMContentLoaded', function() {
        checkAccountStatus();
    });
</script>

</body>
</html>
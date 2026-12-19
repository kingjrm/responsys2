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
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Turf.js/6.5.0/turf.min.js"></script>

    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.7.1/dist/leaflet.css" />
    <link rel="stylesheet" href="../css/tailwind/style.css">
    <link rel="stylesheet" href="../css/tailwind/output.css">

    <!-- Other Required CSS -->
    <link rel="stylesheet" href="../css/L.Control.Locate.min.css">
    <link rel="stylesheet" href="../css/qgis2web.css">
    <link rel="stylesheet" href="../css/fontawesome-all.min.css">
    <link rel="stylesheet" href="../css/leaflet-search.css">
    <!-- <link rel="stylesheet" href="css/leaflet-control-geocoder.Geocoder.css"> -->
    <link rel="stylesheet" href="../css/leaflet-measure.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster/dist/MarkerCluster.css" />
    <link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster/dist/MarkerCluster.Default.css" />
    
    <script src="https://unpkg.com/leaflet@1.7.1/dist/leaflet.js"></script>    
    <script src="https://unpkg.com/leaflet.markercluster/dist/leaflet.markercluster.js"></script>
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" integrity="sha512-DTOQO9RWCH3ppGqcWaEA1BIZOC6xxalwEsw9c2QQeAIftl+Vegovlnee1c9QX4TctnWMn13TZye+giMm8e2LwA==" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <link rel="preload" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/webfonts/fa-regular-400.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/webfonts/fa-solid-900.woff2" as="font" type="font/woff2" crossorigin>

    <!-- Photo Swipe -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/photoswipe/5.3.8/photoswipe.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/photoswipe/5.3.8/umd/photoswipe.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/photoswipe/5.3.8/umd/photoswipe-lightbox.umd.min.js"></script>
    <!-- Driver.js -->
    <script src="https://cdn.jsdelivr.net/npm/driver.js@latest/dist/driver.js.iife.js"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/driver.js@latest/dist/driver.css"/>

    <title>Incident Map</title>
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
                            <p class="text-[21px] font-medium skeleton-text">Incident Map</p>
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
                        <div class="hidden sm:flex items-center gap-4 relative">
                            <!-- Desktop notification bell -->
                            <button id="notifBtnDesktop" class="p-2 hover:bg-gray-100 rounded-full relative">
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
                <div class="bg-white rounded-xl shadow-sm border p-4 sm:p-6 mb-6 w-full h-100vh">
                    <div class="relative w-full h-full rounded-md border">
                        <div id="loader-container" class="absolute inset-0 bg-white/90 flex flex-col items-center justify-center">
                            <img id="loading-gif" src="../images/loading.gif" alt="Loading..." class="loader-gif">                            
                            <!-- <div class="loader"></div> -->
                            <!-- <div class="loader-text">Loading map...</div> -->
                        </div>

                        
                        <!-- Map Container -->
                        <div id="map" class="w-full h-full relative"></div>
                        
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
                        <div id="legend" class="absolute bottom-4 left-4 text-[14px] bg-white rounded-lg shadow-md border border-gray-200" style="color: #444444;">
                            <h4 class="mb-2 font-semibold">Legend</h4>
                            <ul id="legend-list" class="list-none p-0 m-0">
                                <li class="flex items-center">
                                    <span class="inline-block mr-2 w-[10px] h-[10px] rounded-full" style="background: rgba(190,178,151,1.0);"></span>
                                    <span>Buildings</span>
                                </li>
                            </ul>
                        </div>
                    </div>
                    </div>
                </div>
            </section>
        </div>
    </main>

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
    <!-- <script src="../data/road_updated_2_2.js"></script> -->

    <!-- Initialize Map (Make sure it's the last script to load) -->
    <!-- <script src="js/map-init.js"></script> -->
    <script src="../js/incidents/incidents.js"></script>
    <script src="../js/skeleton-loading.js"></script>

<!-- Driver.js Tour -->
<script>
    // Initialize Driver.js
    document.addEventListener('DOMContentLoaded', function() {
        // Initialize variables
        let driverObj;
        const hasSeenMapTour = localStorage.getItem('hasSeenMapTour');
        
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
                    element: '#custom-search-bar',
                    popover: {
                        title: '<i class="fa-solid fa-magnifying-glass-location"></i> Search Buildings',
                        description: 'Use this search bar to quickly find specific buildings or locations in Padre Garcia.',
                        position: 'bottom'
                    }
                },
                {
                    element: '.leaflet-control-zoom',
                    popover: {
                        title: '<i class="fa-solid fa-plus-minus"></i> Map Controls',
                        description: 'Zoom in and out to adjust your view of the map.',
                        position: 'right'
                    }
                },
                {
                    element: '.leaflet-control-locate',
                    popover: {
                        title: '<i class="fa-solid fa-location-crosshairs"></i> Location Control',
                        description: 'Click here to find and track your current location on the map.',
                        position: 'right'
                    }
                },
                {
                    element: '.leaflet-control-measure',
                    popover: {
                        title: '<i class="fa-solid fa-ruler"></i> Measurement Tool',
                        description: 'Measure distances and areas on the map.',
                        position: 'right'
                    }
                },
                {
                    element: '#map',
                    popover: {
                        title: '<i class="fa-solid fa-map-pin"></i> Interactive Incident Map',
                        description: 'This interactive map displays incident markers from reported cases. Click anywhere on the map to explore and view incident details in different barangays.',
                        position: 'center'
                    },
                    onBefore: () => {
                        map.setView([13.8723, 121.2475], 14);
                        return new Promise(resolve => setTimeout(resolve, 500));
                    }
                },
                {
                    element: '#legend',
                    popover: {
                        title: '<i class="fa-solid fa-list"></i> Map Legend',
                        description: 'Reference this legend to understand map markers and symbols.',
                        position: 'right'
                    }
                },
                {
                    popover: {
                        title: '<i class="fa-solid fa-circle-check"></i> Ready to Navigate!',
                        description: 'You\'re all set to explore and monitor incidents across Padre Garcia.',
                        position: 'center'
                    }
                }
            ],
            onReset: () => {
                localStorage.setItem('hasSeenMapTour', 'true');
            },
            onDestroyed: () => {
                localStorage.setItem('hasSeenMapTour', 'true');
            }
        });
    
        // Only show tour for first-time visitors
        if (!hasSeenMapTour) {
            setTimeout(() => {
                driverObj.drive();
            }, 1000);
        }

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

<!-- Image Modal Script -->
<script>
    let lightbox = null;
    let currentRotation = 0; // Track rotation in degrees

    function initPhotoSwipe() {
        lightbox = new PhotoSwipeLightbox({
            gallery: '#reports',
            children: 'a.image-link',
            showHideAnimationType: 'fade',
            pswpModule: PhotoSwipe,
            padding: { top: 20, bottom: 20, left: 20, right: 20 },
            bgOpacity: 0.85,
            allowPanToNext: false,
            allowMouseDrag: true,
            wheelToZoom: true,
            zoom: {
                mouseWheel: true,
                pinch: true,
                maxZoomLevel: 4,
                minZoomLevel: 0.5,
                step: 0.5
            }
        });

        // Add download and rotate buttons
        lightbox.on('uiRegister', function() {
            // Rotate Left
            lightbox.pswp.ui.registerElement({
                name: 'rotateLeft',
                order: 7,
                isButton: true,
                html: '<i class="fas fa-undo"></i>',
                className: 'pswp__button--rotate-left',
                title: 'Rotate Left',
                onClick: () => rotateImage(-90)
            });
            // Rotate Right
            lightbox.pswp.ui.registerElement({
                name: 'rotateRight',
                order: 7,
                isButton: true,
                html: '<i class="fas fa-redo"></i>',
                className: 'pswp__button--rotate-right',
                title: 'Rotate Right',
                onClick: () => rotateImage(90)
            });
        });

        lightbox.init();
    }

    // Rotate the image by a given degree
    function rotateImage(deg) {
        currentRotation = (currentRotation + deg) % 360;
        const img = document.querySelector('.pswp__img');
        if (img) {
            img.style.transition = 'transform 0.2s';
            img.style.transform = `rotate(${currentRotation}deg)`;
            // Adjust max-width/max-height for portrait/landscape
            if (currentRotation % 180 !== 0) {
                img.style.maxWidth = '80vh';
                img.style.maxHeight = '80vw';
            } else {
                img.style.maxWidth = '';
                img.style.maxHeight = '';
            }
        }
    }

    function setZoomLevel(level) {
        if (lightbox && lightbox.pswp) {
            const center = {
                x: lightbox.pswp.viewportSize.x / 2,
                y: lightbox.pswp.viewportSize.y / 2
            };
            lightbox.pswp.zoomTo(level, { x: center.x, y: center.y }, 300);
            updateZoomSliderUI(level);
        }
    }

    function viewImage(imagePath) {
        try {
            if (!lightbox) {
                initPhotoSwipe();
            }

            // Create a temporary image to get actual dimensions
            const img = new Image();
            img.src = "../php/reportings/citizens_reports/serve_report_image.php?path=" + encodeURIComponent(imagePath);
                
            img.onload = function() {
                // Create a temporary link with actual image dimensions
                const tempLink = document.createElement('a');
                tempLink.href = this.src;
                tempLink.className = 'image-link';
                tempLink.setAttribute('data-pswp-width', this.naturalWidth);
                tempLink.setAttribute('data-pswp-height', this.naturalHeight);
                document.body.appendChild(tempLink);
                
                lightbox.loadAndOpen(0, { gallery: document.body });
                
                // Clean up temporary link after a short delay
                setTimeout(() => {
                    document.body.removeChild(tempLink);
                }, 100);
            };

            img.onerror = function() {
                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: 'error',
                    title: 'Image not found or cannot be loaded.',
                    showConfirmButton: false,
                    timer: 2000
                });
            };

        } catch (error) {
            console.error('Error viewing image:', error);
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: 'error',
                title: 'Error loading image.',
                showConfirmButton: false,
                timer: 2000
            });
        }
    }

    // Initialize PhotoSwipe when document is ready
    document.addEventListener('DOMContentLoaded', function() {
        initPhotoSwipe();
    });
</script>

<!-- Role or Status Change -->
<script>
    let sessionChangedHandled = false;
    let lastStatusToken = '';

    function checkAccountStatus() {
        fetch(`../php/account/check_status.php`, {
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
                console.log("Account status: " + data.cache_status);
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
                        window.location.href = 'logout.php';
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

<script>
    if ('serviceWorker' in navigator) {
    navigator.serviceWorker.register('../sw.js')
        // .then(reg => console.log('Service Worker registered', reg))
        .catch(err => console.error('Service Worker registration failed', err));
    }
</script>

</body>
</html>

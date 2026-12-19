<?php
session_start();

require_once __DIR__ . '/../../php/load_env.php';
loadEnv(dirname(__DIR__, 2) . '/.env');

$siteKey = $_ENV['TURNSTILE_SITE_KEY'] ?? '';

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
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Turf.js/6.5.0/turf.min.js"></script>

    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.7.1/dist/leaflet.css" />
    <link rel="stylesheet" href="../../css/tailwind/output.css">
    <link rel="stylesheet" href="../../css/tailwind/style.css">

    <!-- Other Required CSS -->
    <link rel="stylesheet" href="../../css/L.Control.Locate.min.css">
    <link rel="stylesheet" href="../../css/qgis2web.css">
    <link rel="stylesheet" href="../../css/fontawesome-all.min.css">
    <link rel="stylesheet" href="../../css/leaflet-search.css">
    <link rel="stylesheet" href="../../css/leaflet-measure.css">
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
    <!-- Cloudflare -->
    <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>

    <title>Incident Map</title>
    <style>
        #form-container {
            transition: opacity 0.3s ease;
            align-items: flex-end !important; /* Always align to bottom on mobile */
        }
        
        #form-container .bg-white {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            width: 100% !important;
            max-width: 100% !important;
            margin: 0 !important;
            padding-bottom: env(safe-area-inset-bottom, 0); /* Support for iOS notches */
            border-radius: 16px 16px 0 0;
            box-shadow: 0 -4px 20px rgba(0, 0, 0, 0.15);
            transition: transform 0.4s cubic-bezier(0.33, 1, 0.68, 1);
            max-height: 90vh;
            overflow-y: auto;
            transform: translateY(0);
        }
        
        /* Add a drag handle at the top of the sheet */
        #form-container .drag-handle {
            width: 36px;
            height: 4px;
            background-color: #CBD5E1;
            border-radius: 2px;
            margin: 8px auto;
        }
        
        /* Make form look better in bottom sheet */
        #form-container .px-3 {
            padding-left: 16px;
            padding-right: 16px;
        }
        
        #form-container .py-4 {
            padding-top: 0;
            padding-bottom: 16px;
        }
        
        /* Add subtle bounce animation for the submit button */
        #submit-button:not(:disabled) {
            animation: subtle-bounce 2s infinite;
        }
        
        @keyframes subtle-bounce {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-3px); }
        }
        
        /* Responsive adjustments */
        @media (min-width: 640px) {
            #form-container {
                align-items: center !important;
            }
            
            #form-container .bg-white {
                position: relative;
                max-width: 500px !important;
                width: 500px !important;
                margin: 1.5rem auto !important;
                border-radius: 16px;
                bottom: auto;
                left: 50%;
                right: auto;
                transform: translateX(-50%) translateY(0);
            }
            
            #form-container .bg-white.translate-y-full {
                transform: translateX(-50%) translateY(calc(100% + 20px));
            }
        }
        
        .swal-toast-tailwind.swal2-popup {
            font-size: 1rem;    /* text-base */
            line-height: 1.5rem; /* text-base */
            padding: 0.75rem;   /* p-3 */
        }

        @media (max-width: 640px) {
            .leaflet-top.leaflet-left,
            .leaflet-top.leaflet-right {
                top: 80px !important;
            }
            #custom-search-bar {
                margin-top: -20px !important;
                min-width: 300px !important;
            }
            .swal-toast-tailwind.swal2-popup {
                font-size: 0.875rem; /* sm:text-sm */
                line-height: 1.25rem; /* sm:text-sm */
                padding: 0.5rem;     /* sm:p-2 */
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
                            <p class="font-medium skeleton-text text-lg sm:text-xl">Incident Map</p>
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

            <div id="notificationPanel" class="hidden absolute right-4 top-16 w-[280px] bg-white rounded-lg shadow-lg border border-gray-200 z-50">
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
                        <div id="loader_container" class="absolute inset-0 bg-white/90 flex flex-col items-center justify-center">
                            <img id="loading-gif" src="../../images/loading.gif" alt="Loading..." class="loader_gif">                            
                        </div>

                        <div id="form-container" class="hidden fixed inset-0 overflow-y-auto flex items-end justify-center z-[10000]">
                            <div class="fixed inset-0 bg-black/40 z-0"></div>
                            <div class="bg-white w-full max-w-md rounded-t-xl shadow-xl transform transition-all relative">
                                <!-- Drag handle -->
                                <div class="drag-handle"></div>
                                
                                <!-- Close button -->
                                <button id="close-modal" class="absolute top-3 right-3 text-gray-500 hover:text-gray-700">
                                    <i class="fas fa-times"></i>
                                </button>

                                <div class="px-3 sm:px-5 py-4">
                                    <!-- Form title -->
                                    <h2 id="form-title" class="text-lg sm:text-xl font-bold text-[#232A67] mb-4 text-center">Report an Incident</h2>
                                    
                                    <form id="locationForm" class="space-y-4">
                                        <!-- Location -->
                                        <div>
                                            <label class="block text-xs sm:text-sm font-medium text-gray-700 mb-1">Location (Latitude, Longitude)</label>
                                            <div class="w-full px-2 sm:px-3 py-2 border border-gray-300 rounded-lg bg-gray-50">
                                                <input type="text" id="location" name="location" readonly required 
                                                    class="block w-full bg-transparent border-0 focus:outline-none text-xs sm:text-sm">
                                            </div>
                                        </div>
                                
                                        <!-- Barangay -->
                                        <div>
                                            <label class="block text-xs sm:text-sm font-medium text-gray-700 mb-1">Barangay</label>
                                            <div class="w-full px-2 sm:px-3 py-2 border border-gray-300 rounded-lg bg-gray-50">
                                                <input type="text" id="barangay" name="barangay" readonly required 
                                                    class="block w-full bg-transparent border-0 focus:outline-none text-xs sm:text-sm">
                                            </div>
                                        </div>
                                
                                        <!-- Photo Container -->
                                        <div class="w-full border border-gray-300 rounded-lg p-3 sm:p-5">
                                            <div class="flex flex-col items-center justify-center">
                                                <img id="capturedPhoto" class="hidden w-full max-h-40 object-cover rounded-lg mb-3" alt="Captured photo">
                                                <div id="camera-placeholder" class="flex flex-col items-center justify-center py-4">
                                                    <i class="fas fa-camera text-2xl sm:text-3xl text-gray-400"></i>
                                                </div>
                                                <button type="button" id="openCamera" 
                                                    class="bg-[#232A67] text-white rounded-full px-4 sm:px-6 py-2 font-medium flex items-center text-xs sm:text-sm">
                                                    <i class="fas fa-camera mr-2"></i>
                                                    <span id="camera-button-text">Take Photo</span>
                                                </button>
                                                <p class="text-gray-500 text-xs mt-1 text-center">Make sure it's clear and not blurred</p>
                                                <input type="hidden" id="photoData" name="photoData">
                                            </div>
                                        </div>
                                
                                        <!-- Incident Type -->
                                        <div>
                                            <label class="block text-xs sm:text-sm font-medium text-gray-700 mb-1">Incident Type</label>
                                            <div class="w-full px-2 sm:px-3 py-2 border border-gray-300 rounded-lg bg-gray-50">
                                                <select id="incident_type" name="incident_type" required
                                                    class="block w-full bg-transparent border-0 focus:outline-none text-xs sm:text-sm">
                                                    <option value="">Select incident type</option>
                                                    <option value="Fire">Fire</option>
                                                    <option value="Flood">Flood</option>
                                                    <option value="Accident">Accident</option>
                                                    <option value="Landslide">Landslide</option>
                                                    <option value="Medical Emergency">Medical Emergency</option>
                                                    <option value="Crime">Crime</option>
                                                    <option value="Other">Other</option>
                                                </select>
                                            </div>
                                            <!-- Show this only if "Other" is selected -->
                                            <div id="incident_type_other_container" class="mt-2 hidden">
                                                <input type="text" id="incident_type_other" name="incident_type_other"
                                                    class="block w-full bg-transparent border border-gray-300 rounded-lg px-2 py-2 text-xs sm:text-sm"
                                                    placeholder="Please specify other incident type">
                                            </div>
                                        </div>

                                        <!-- Description -->
                                        <div>
                                            <label class="block text-xs sm:text-sm font-medium text-gray-700 mb-1">Description</label>
                                            <div class="w-full px-2 sm:px-3 py-2 border border-gray-300 rounded-lg">
                                                <textarea id="description" name="description" required rows="3" placeholder="Briefly describe the incident you saw, including nearby landmarks to help pinpoint the location."
                                                    class="block w-full bg-transparent border-0 focus:outline-none text-xs sm:text-sm resize-none"></textarea>
                                            </div>
                                        </div>
                        
                                        <div class="flex items-center justify-center w-full">
                                            <div class="cf-turnstile"
                                                data-sitekey="<?php echo htmlspecialchars($siteKey, ENT_QUOTES, 'UTF-8'); ?>"
                                                data-callback="enableSubmitButton"
                                                data-theme="light">
                                            </div>
                                        </div>
                                
                                        <!-- Submit Button -->
                                        <div class="flex justify-center mt-6">
                                            <button type="submit" id="submit-button"
                                                class="bg-[#232A67] text-white font-medium rounded-full px-6 sm:px-8 py-2.5 text-xs sm:text-base disabled:opacity-50">
                                                Submit Report
                                            </button>
                                        </div>
                                        
                                        <!-- Terms and Privacy -->
                                        <div class="text-center text-[10px] sm:text-xs text-gray-600 mt-4">
                                            By submitting this report, you are agreeing to our<br>
                                            <a href="javascript:void(0);" onclick="openModal('termsModal')" class="text-[#232A67] font-semibold underline">Terms and Conditions</a>
                                            and
                                            <a href="javascript:void(0);" onclick="openModal('privacyModal')" class="text-[#232A67] font-semibold underline">Privacy Policy</a>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Map Container -->
                        <div id="resident-map" class="w-full h-full relative" style="min-height: 85vh; z-index: 1;"></div>
                        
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

                        <div id="camera-overlay" class="hidden fixed inset-0 flex items-center justify-center bg-black/50">
                            <div class="relative">
                                <video id="camera" 
                                    class="w-[370px] h-[550px] object-cover rounded-lg" 
                                    autoplay playsinline>
                                </video>
                        
                                <button id="closeCamera" 
                                    class="absolute -top-2 -right-2 bg-white text-black rounded-full w-8 h-8 flex items-center justify-center z-10 shadow-lg">
                                    ✕
                                </button>
                        
                                <button id="capturePhoto" 
                                    class="absolute -bottom-4 left-1/2 transform -translate-x-1/2 bg-white border border-gray-200 px-4 py-2 
                                    text-gray-600 rounded-full text-sm font-medium shadow-lg hover:bg-gray-50">
                                    Capture Photo
                                </button>
                            </div>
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

                        <!-- Terms and Conditions Modal -->
                        <div id="termsModal" class="fixed inset-0 z-[9999] hidden flex items-center justify-center p-4 sm:p-0">
                            <div class="absolute inset-0 bg-black/40 backdrop-blur-sm transition-opacity duration-300" id="termsOverlay"></div>
                            <div class="relative bg-white w-full max-w-2xl rounded-xl shadow-2xl transform transition-all duration-300 max-h-[80vh] flex flex-col opacity-0 scale-95">
                                <!-- Header -->
                                <div class="flex justify-between items-center p-4 border-b border-gray-200 bg-gradient-to-r from-blue-50 to-indigo-50 rounded-t-xl sticky top-0 z-10">
                                    <h2 class="text-xl font-bold text-gray-800">Terms and Conditions</h2>
                                    <button id="closeTerms" class="text-gray-500 hover:text-gray-700 transition-colors p-2 rounded-full hover:bg-gray-100">
                                        <i class="fas fa-times"></i>
                                    </button>
                                </div>
                                <!-- Scrollable Content -->
                                <div class="overflow-y-auto p-4 custom-scrollbar flex-grow">
                                    <div class="prose prose-sm max-w-none text-gray-600">
                                        <div class="mb-4">
                                            <h3 class="text-blue-700 font-semibold text-base mb-1">1. Acceptance of Terms</h3>
                                            <p class="text-sm">By using this system, you agree to these Terms and Conditions. If you do not agree, please do not use the service.</p>
                                        </div>
                                        <div class="mb-4">
                                            <h3 class="text-blue-700 font-semibold text-base mb-1">2. User Responsibilities</h3>
                                            <ul class="text-sm space-y-1 pl-4">
                                                <li class="term-list-item">Provide accurate and truthful information when reporting incidents.</li>
                                                <li class="term-list-item">Do not submit false, misleading, or malicious reports.</li>
                                                <li class="term-list-item">Comply with all applicable laws and regulations.</li>
                                                <li class="term-list-item">Understand that your personal information (name, contact number, and other identifiers) will be collected for tracking and accountability.</li>
                                            </ul>
                                        </div>
                                        <div class="mb-4">
                                            <h3 class="text-blue-700 font-semibold text-base mb-1">3. Content Submission</h3>
                                            <ul class="text-sm space-y-1 pl-4">
                                                <li class="term-list-item">Incident reports must include a description, image, and your personal details.</li>
                                                <li class="term-list-item">By submitting, you grant MDRRMO permission to use your report and personal information for emergency response, disaster monitoring, and public safety.</li>
                                            </ul>
                                        </div>
                                        <div class="mb-4">
                                            <h3 class="text-blue-700 font-semibold text-base mb-1">4. Data Storage</h3>
                                            <ul class="text-sm space-y-1 pl-4">
                                                <li class="term-list-item">Your reports and personal information are stored securely in the municipal database and may be retained for accountability and legal compliance.</li>
                                            </ul>
                                        </div>
                                        <div class="mb-4">
                                            <h3 class="text-blue-700 font-semibold text-base mb-1">5. Updates to Reports</h3>
                                            <ul class="text-sm space-y-1 pl-4">
                                                <li class="term-list-item">You may update or correct your reports as allowed by the system.</li>
                                            </ul>
                                        </div>
                                        <div class="mb-4">
                                            <h3 class="text-blue-700 font-semibold text-base mb-1">6. Limitation of Liability</h3>
                                            <ul class="text-sm space-y-1 pl-4">
                                                <li class="term-list-item">The LGU of Padre Garcia is not responsible for use of submitted data beyond its intended purpose.</li>
                                            </ul>
                                        </div>
                                        <div class="mb-4">
                                            <h3 class="text-blue-700 font-semibold text-base mb-1">7. Changes to These Terms</h3>
                                            <ul class="text-sm space-y-1 pl-4">
                                                <li class="term-list-item">Terms may change without prior notice. Continued use means you accept the current terms.</li>
                                            </ul>
                                        </div>

                                        <div class="text-xs text-gray-500 text-right mt-6">
                                            Last updated: November 15, 2025
                                        </div>
                                    </div>
                                </div>
                                <!-- Footer with action button -->
                                <div class="p-4 border-t border-gray-200 bg-gradient-to-r from-blue-50 to-indigo-50 rounded-b-xl sticky bottom-0">
                                    <div class="flex justify-end">
                                        <button id="acceptTerms" class="px-4 py-2 bg-blue-600 text-white text-sm rounded-lg hover:bg-blue-700 transition shadow-md hover:shadow-lg transform hover:-translate-y-0.5 active:translate-y-0 font-medium">
                                            I Understand
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Privacy Policy Modal -->
                        <div id="privacyModal" class="fixed inset-0 z-[9999] hidden flex items-center justify-center p-4 sm:p-0">
                            <div class="absolute inset-0 bg-black/40 backdrop-blur-sm transition-opacity duration-300" id="privacyOverlay"></div>
                            <div class="relative bg-white w-full max-w-2xl rounded-xl shadow-2xl transform transition-all duration-300 max-h-[80vh] flex flex-col opacity-0 scale-95">
                                <!-- Header -->
                                <div class="flex justify-between items-center p-4 border-b border-gray-200 bg-gradient-to-r from-blue-50 to-indigo-50 rounded-t-xl sticky top-0 z-10">
                                    <h2 class="text-xl font-bold text-gray-800">Privacy Policy</h2>
                                    <button onclick="closeModal('privacyModal')" class="text-gray-500 hover:text-gray-700 transition-colors p-2 rounded-full hover:bg-gray-100">
                                        <i class="fas fa-times"></i>
                                    </button>
                                </div>
                                <!-- Scrollable Content -->
                                <div class="overflow-y-auto p-4 custom-scrollbar flex-grow">
                                    <div class="prose prose-sm max-w-none text-gray-600">
                                        <div class="mb-4">
                                            <h3 class="text-indigo-700 font-semibold text-base mb-1">1. Data Collected</h3>
                                            <ul class="text-sm space-y-1 pl-4">
                                                <li class="privacy-list-item">Personal identification information (name, contact number, and other identifiers)</li>
                                                <li class="privacy-list-item">Incident description and image (with date, time, and location)</li>
                                                <li class="privacy-list-item">Device location (latitude, longitude)</li>
                                                <li class="privacy-list-item">Barangay of the incident</li>
                                                <li class="privacy-list-item">Date and time of submission</li>
                                            </ul>
                                        </div>
                                        <div class="mb-4">
                                            <h3 class="text-indigo-700 font-semibold text-base mb-1">2. How We Use the Data</h3>
                                            <ul class="text-sm space-y-1 pl-4">
                                                <li class="privacy-list-item">To verify, track, and respond to incidents</li>
                                                <li class="privacy-list-item">To contact you for follow-up or clarification if needed</li>
                                                <li class="privacy-list-item">For disaster management, accountability, and legal compliance</li>
                                            </ul>
                                        </div>
                                        <div class="mb-4">
                                            <h3 class="text-indigo-700 font-semibold text-base mb-1">3. Data Storage & Security</h3>
                                            <ul class="text-sm space-y-1 pl-4">
                                                <li class="privacy-list-item">Your personal information and reports are stored securely in the municipal database</li>
                                                <li class="privacy-list-item">Access is restricted to authorized LGU personnel only</li>
                                                <li class="privacy-list-item">We apply data validation and security measures to protect your information</li>
                                            </ul>
                                        </div>
                                        <div class="mb-4">
                                            <h3 class="text-indigo-700 font-semibold text-base mb-1">4. Data Sharing</h3>
                                            <ul class="text-sm space-y-1 pl-4">
                                                <li class="privacy-list-item">Your data is not sold or shared with third parties</li>
                                                <li class="privacy-list-item">It may be shared with emergency responders or authorities as required by law</li>
                                            </ul>
                                        </div>
                                        <div class="mb-4">
                                            <h3 class="text-indigo-700 font-semibold text-base mb-1">5. Your Rights</h3>
                                            <ul class="text-sm space-y-1 pl-4">
                                                <li class="privacy-list-item">You may request access, correction, or deletion of your personal data by contacting MDRRMO</li>
                                            </ul>
                                        </div>
                                        <div class="mb-4">
                                            <h3 class="text-indigo-700 font-semibold text-base mb-1">6. Policy Updates</h3>
                                            <ul class="text-sm space-y-1 pl-4">
                                                <li class="privacy-list-item">This policy may be updated. Continued use means you accept the current policy.</li>
                                            </ul>
                                        </div>

                                        <div class="text-xs text-gray-500 text-right mt-6">
                                            Last updated: November 15, 2025
                                        </div>
                                    </div>
                                </div>
                                <!-- Footer with action button -->
                                <div class="p-4 border-t border-gray-200 bg-gradient-to-r from-blue-50 to-indigo-50 rounded-b-xl sticky bottom-0">
                                    <div class="flex justify-end">
                                        <button onclick="closeModal('privacyModal')" class="px-4 py-2 bg-indigo-600 text-white text-sm rounded-lg hover:bg-indigo-700 transition shadow-md hover:shadow-lg transform hover:-translate-y-0.5 active:translate-y-0 font-medium">
                                            I Understand
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </main>

    <!-- Scripts -->
    <script src="../../js/qgis2web_expressions.js"></script>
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
    <script src="../../js/skeleton-loading.js"></script>
    <script src="../../js/login.js"></script>
    <script src="../../js/incidents/user_reports.js"></script>

<!-- Reset GIF Animation -->
<script>
    // Function to reset GIF animation
    function resetGif() {
        const gif = document.getElementById('loading_gif');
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
            if (!mutation.target.classList.contains('loader_hidden')) {
                resetGif();
            }
        });
    });

    // Start observing the loader container for class changes
    observer.observe(document.getElementById('loader_container'), {
        attributes: true,
        attributeFilter: ['class']
    });
</script>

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
    let lastStatusToken2 = '';

    function checkAccountStatus() {
        fetch(`../../php/account/check_status.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ token: lastStatusToken2 })
        })
            .then(response => response.json())
            .then(data => {
                // Store new token if provided
                if (data.token) {
                    lastStatusToken2 = data.token;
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

<script>
    // Show/hide "Other" field for incident type
    document.getElementById("incident_type").addEventListener("change", function() {
        const otherContainer = document.getElementById("incident_type_other_container");
        if (this.value === "Other") {
            otherContainer.classList.remove("hidden");
        } else {
            otherContainer.classList.add("hidden");
            document.getElementById("incident_type_other").value = "";
        }
        validateForm();
    });

    if ('serviceWorker' in navigator) {
    navigator.serviceWorker.register('../../sw.js')
        // .then(reg => console.log('Service Worker registered', reg))
        .catch(err => console.error('Service Worker registration failed', err));
    }
</script>

</body>
</html>
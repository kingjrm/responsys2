<?php
require_once __DIR__ . '/php/load_env.php';
loadEnv(__DIR__ . '/.env');

$siteKey = $_ENV['TURNSTILE_SITE_KEY'] ?? '';

$user_id = $_SESSION['user_id'] ?? null;
$user_name = '';
$user_contact = '';
if ($user_id) {
    include_once("../../php/db_config.php");
    $stmt = $conn->prepare("SELECT name, contact_no FROM users WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        $user_name = $row['name'];
        $user_contact = $row['contact_no'];
    }
    $stmt->close();
    $conn->close();
}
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
    <link rel="icon" type="image/png" href="images/logo.png">

    <!-- Optional: for iOS / Apple devices -->
    <link rel="apple-touch-icon" href="images/logo.png">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <!-- Poppins font -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Turf.js/6.5.0/turf.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" integrity="sha512-DTOQO9RWCH3ppGqcWaEA1BIZOC6xxalwEsw9c2QQeAIftl+Vegovlnee1c9QX4TctnWMn13TZye+giMm8e2LwA==" crossorigin="anonymous" referrerpolicy="no-referrer" />
    
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.7.1/dist/leaflet.css" />
    <link rel="stylesheet" href="css/tailwind/style.css?v=3">
    <link rel="stylesheet" href="css/tailwind/output.css?v=2">

    <!-- Other Required CSS -->
    <link rel="stylesheet" href="css/L.Control.Locate.min.css">
    <link rel="stylesheet" href="css/qgis2web.css">
    <link rel="stylesheet" href="css/fontawesome-all.min.css">
    <link rel="stylesheet" href="css/leaflet-search.css">
    <!-- <link rel="stylesheet" href="css/leaflet-control-geocoder.Geocoder.css"> -->
    <link rel="stylesheet" href="css/leaflet-measure.css">
    
    <script src="https://unpkg.com/leaflet@1.7.1/dist/leaflet.js"></script>    
    <!-- Driver.js CSS and JS -->
    <script src="https://cdn.jsdelivr.net/npm/driver.js@latest/dist/driver.js.iife.js"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/driver.js@latest/dist/driver.css"/>
    <!-- JQuery -->
    <script src="https://code.jquery.com/jquery-3.7.1.js" integrity="sha256-eKhayi8LEQwp4NKxN+CfCh+3qOVUtJn3QNZ0TciWLP4=" crossorigin="anonymous"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery-validate/1.21.0/jquery.validate.min.js" integrity="sha512-KFHXdr2oObHKI9w4Hv1XPKc898mE4kgYx58oqsc/JqqdLMDI4YjOLzom+EMlW8HFUd0QfjfAvxSL6sEq/a42fQ==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
    <!-- Cloudflare -->
    <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
    <title>Report an Incident</title>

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
        
        /* Existing styles remain unchanged */
        .swal-toast-tailwind.swal2-popup {
            font-size: 1rem;    /* text-base */
            line-height: 1.5rem; /* text-base */
            padding: 0.75rem;   /* p-3 */
        }
        
        /* Responsive: Move Leaflet controls and filter button down on small screens */
        @media (max-width: 640px) {
            .leaflet-top.leaflet-left,
            .leaflet-top.leaflet-right {
                top: 80px !important;
            }
            .back-btn {
                top: 5px !important;
            }
            #filter-container {
                top: 100px !important;
            }
            #custom-search-bar {
                min-width: 300px !important;
                margin-top: 5px;
            }
            .swal-toast-tailwind.swal2-popup {
                font-size: 0.875rem; /* sm:text-sm */
                line-height: 1.25rem; /* sm:text-sm */
                padding: 0.5rem;     /* sm:p-2 */
            }
        }
    </style>
</head>
<body>
    <div id="loader_container">
        <img id="loading_gif" src="images/loading.gif" alt="Loading..." class="loader_gif">                            
        <!-- <div class="loader-text">Loading map...</div> -->
    </div>
    
    <!-- Back Button -->
    <button onclick="window.location.href='index.html'"
            class="back-btn fixed sm:top-8 right-0 bg-white border border-gray-300 rounded-full px-4 sm:px-4 py-2 shadow text-gray-700 hover:bg-gray-100 mr-2 flex items-center gap-2" style="z-index: 1000 !important;">
        <i class="fas fa-arrow-left text-xs sm:text-base"></i>
        <span class="hidden sm:inline">Back</span>
    </button>

    <!-- Submit Report Form -->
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
                    <div class="flex flex-row gap-2">
                        <!-- Name -->
                        <div class="w-1/2">
                            <label class="block text-xs sm:text-sm font-medium text-gray-700 mb-1">Name</label>
                            <div class="w-full px-2 sm:px-3 py-2 border border-gray-300 rounded-lg bg-gray-50">
                                <input type="text" id="reporter_name" name="reporter_name" required
                                    class="block w-full bg-transparent border-0 focus:outline-none text-xs sm:text-sm"
                                    placeholder="Your name">
                            </div>
                        </div>
                        <!-- Contact -->
                        <div class="w-1/2">
                            <label class="block text-xs sm:text-sm font-medium text-gray-700 mb-1">Contact Number</label>
                            <div class="w-full px-2 sm:px-3 py-2 border border-gray-300 rounded-lg bg-gray-50">
                                <input type="text" id="reporter_contact" name="reporter_contact" required
                                    class="block w-full bg-transparent border-0 focus:outline-none text-xs sm:text-sm"
                                    placeholder="09XXXXXXXXX">
                            </div>
                        </div>
                    </div>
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

    <div id="legend" class="absolute bottom-4 left-4 text-[14px] bg-white rounded-lg shadow-md border border-gray-200" style="color: #444444; z-index: 900 !important;">
        <h4 class="mb-2 font-semibold">Legend</h4>
        <ul id="legend-list" class="list-none p-0 m-0">
            <li class="flex items-center">
                <span class="inline-block mr-2 w-[10px] h-[10px] rounded-full" style="background: rgba(190,178,151,1.0);"></span>
                <span>Buildings</span>
            </li>
        </ul>
    </div>
    
    <div id="resident-map" class="relative">
    </div>

    <div class="absolute left-1/2 top-8 z-[1000] -translate-x-1/2">
        <div id="custom-search-bar" class="flex items-center bg-white rounded-xl shadow px-4 py-2 border border-gray-200 relative" style="min-width: 300px;">
            <img src="images/logo.png" alt="Logo" class="w-8 h-8 mr-3" />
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

    <!-- Terms and Conditions Modal -->
    <div id="termsModal" class="fixed inset-0 z-[9999] hidden flex items-center justify-center p-4 sm:p-0">
        <div class="absolute inset-0 bg-black/40 backdrop-blur-sm transition-opacity duration-300" id="termsOverlay"></div>
        <div class="relative bg-white w-full max-w-2xl rounded-xl shadow-2xl transform transition-all duration-300 max-h-[80vh] flex flex-col opacity-0 scale-95">
            <!-- Header -->
            <div class="flex justify-between items-center p-4 border-b border-gray-200 bg-gradient-to-r from-blue-50 to-indigo-50 rounded-t-xl sticky top-0 z-10">
                <h2 class="text-xl font-bold text-gray-800">Terms and Conditions</h2>
                <button onclick="closeModal('termsModal')" class="text-gray-500 hover:text-gray-700 transition-colors p-2 rounded-full hover:bg-gray-100">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <!-- Scrollable Content -->
            <div class="overflow-y-auto p-4 custom-scrollbar flex-grow">
                <div class="prose prose-sm max-w-none text-gray-600">
                    <div class="mb-4">
                        <h3 class="text-blue-700 font-semibold text-base mb-1">1. Purpose</h3>
                        <p class="text-sm">This system allows citizens to report incidents and hazards to the Municipal Disaster Risk Reduction and Management Office (MDRRMO). Personal information (such as your name and contact number) is collected for tracking, accountability, and follow-up purposes.</p>
                    </div>
                    <div class="mb-4">
                        <h3 class="text-blue-700 font-semibold text-base mb-1">2. Use of the System</h3>
                        <ul class="text-sm space-y-1 pl-4">
                            <li class="term-list-item">Submit only real incidents within Padre Garcia.</li>
                            <li class="term-list-item">False or malicious reports are prohibited.</li>
                            <li class="term-list-item">Personal information you provide must be accurate and truthful.</li>
                        </ul>
                    </div>
                    <div class="mb-4">
                        <h3 class="text-blue-700 font-semibold text-base mb-1">3. Content Submitted</h3>
                        <ul class="text-sm space-y-1 pl-4">
                            <li class="term-list-item">Reports must include a description, image, and your personal details.</li>
                            <li class="term-list-item">By submitting, you allow MDRRMO to use your report and personal information for emergency response, disaster monitoring, and public safety.</li>
                        </ul>
                    </div>
                    <div class="mb-4">
                        <h3 class="text-blue-700 font-semibold text-base mb-1">4. Data Storage</h3>
                        <ul class="text-sm space-y-1 pl-4">
                            <li class="term-list-item">Your reports and personal information are stored in the municipal database and may be retained for accountability and legal compliance.</li>
                        </ul>
                    </div>
                    <div class="mb-4">
                        <h3 class="text-blue-700 font-semibold text-base mb-1">5. Updates to Reports</h3>
                        <ul class="text-sm space-y-1 pl-4">
                            <li class="term-list-item">You may update reports from the device where they were submitted, if supported.</li>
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
                    <button onclick="closeModal('termsModal')" class="px-4 py-2 bg-blue-600 text-white text-sm rounded-lg hover:bg-blue-700 transition shadow-md hover:shadow-lg transform hover:-translate-y-0.5 active:translate-y-0 font-medium">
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
                        <p class="text-sm mb-2">When you submit a report, we collect:</p>
                        <ul class="text-sm space-y-1 pl-4">
                            <li class="privacy-list-item">Your name and contact number</li>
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

    <!-- Guest Reporting Modal -->
    <div id="guestModal" class="fixed inset-0 z-[9999] hidden flex items-center justify-center p-4 sm:p-0">
        <div class="absolute inset-0 bg-black/40 backdrop-blur-sm transition-opacity duration-300" id="guestOverlay"></div>
        <div class="relative bg-white w-full max-w-md rounded-2xl shadow-2xl transform transition-all duration-300 max-h-[80vh] flex flex-col opacity-0 scale-95">
            <!-- Header -->
            <div class="flex justify-between items-center p-6 border-b border-gray-100 bg-gradient-to-r from-blue-50 to-indigo-50 rounded-t-2xl">
                <h2 class="font-bold text-[#232A67] text-lg sm:text-xl md:text-2xl">Guest Reporting</h2>
                <button onclick="closeModal('guestModal')" class="text-gray-400 hover:text-gray-700 transition-colors p-2 rounded-full hover:bg-gray-100">
                    <i class="fas fa-times text-base sm:text-lg"></i>
                </button>
            </div>
            <!-- Content -->
            <div class="overflow-y-auto p-6 flex-grow flex flex-col justify-center items-center">
                <div class="text-center">
                    <div class="mb-2 font-semibold text-[#232A67] text-base sm:text-lg md:text-xl">No Account? No Problem!</div>
                    <div class="text-gray-700 mb-4 text-sm sm:text-base">
                        You can report an incident right away, no login required.<br>
                        <span class="text-gray-500 text-xs sm:text-sm">Create an account later to track your reports and receive updates.</span>
                    </div>
                </div>
            </div>
            <!-- Footer -->
            <div class="p-6 border-t border-gray-100 bg-gradient-to-r from-blue-50 to-indigo-50 rounded-b-2xl flex justify-end">
                <a href="register"
                   class="group flex items-center gap-2 px-4 sm:px-6 md:px-8 py-2 sm:py-2.5 md:py-3 bg-[#232A67] text-white text-xs sm:text-sm md:text-base rounded-lg font-semibold shadow-md hover:bg-[#1a1f4d] transition-all duration-200 focus:outline-none"
                   style="min-width: 140px;">
                    Sign Up Now
                    <span class="inline-block transition-transform duration-200 group-hover:translate-x-1 group-active:translate-x-2">
                        <i class="fas fa-arrow-right"></i>
                    </span>
                </a>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="js/qgis2web_expressions.js"></script>
    <script src="js/L.Control.Locate.min.js"></script>
    <script src="js/leaflet.rotatedMarker.js"></script>
    <script src="js/leaflet.pattern.js"></script>
    <script src="js/leaflet-hash.js"></script>
    <script src="js/Autolinker.min.js"></script>
    <script src="js/rbush.min.js"></script>
    <script src="js/labelgun.min.js"></script>
    <script src="js/labels.js"></script>
    <script src="js/leaflet-measure.js"></script>
    <script src="js/leaflet-search.js"></script>

    <!-- GeoJSON Data -->
    <script src="data/PG_Brgy_Boundary_Cadastral_edited_1.js"></script>
    <script src="data/Buildings_2.js"></script>
    <script src="js/incidents/report_incidents.js?v=2"></script>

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
        navigator.serviceWorker.register('sw.js')
            // .then(reg => console.log('Service Worker registered', reg))
            .catch(err => console.error('Service Worker registration failed', err));
        }
    </script>
</body>
</html>

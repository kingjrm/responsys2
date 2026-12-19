<?php
session_start();

require_once '../php/db_config.php';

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

// Initialize default values
$fullName = '';
$email = '';
$profile_picture = '../images/default-profile.png'; // Default profile picture path

// Check if user is logged in and session variables exist
if (isset($_SESSION['user_id'])) {
    // Format full name with middle initial
    if (isset($_SESSION['first_name'])) {
        $fullName = $_SESSION['first_name'];
        if (isset($_SESSION['middle_name']) && !empty($_SESSION['middle_name'])) {
            $fullName .= ' ' . substr($_SESSION['middle_name'], 0, 1) . '.';
        }
        if (isset($_SESSION['last_name'])) {
            // Check if middle name was not added, then add space after first name
            if (!isset($_SESSION['middle_name']) || empty(trim($_SESSION['middle_name']))) {
                $fullName .= ' ';
            }
            $fullName .= $_SESSION['last_name'];
        }
        // Add suffix if present
        if (isset($_SESSION['suffix']) && !empty($_SESSION['suffix'])) {
            $fullName .= ' ' . $_SESSION['suffix'];
        }
    }
    
    // Set other info
    $email = $_SESSION['email'] ?? '';
    $contact_no = $_SESSION['contact_no'] ?? '';
    $address = $_SESSION['address'] ?? '';
    $role = $_SESSION['role'] ?? '';
    $status = $_SESSION['account_status'] ?? '';
    $position = $_SESSION['position'] ?? '';
    // Handle profile picture path
    if (isset($_SESSION['profile_picture']) && !empty($_SESSION['profile_picture'])) {
        $profile_picture = '../' . $_SESSION['profile_picture'] . '?v=' . urlencode($_SESSION['updated_at']);  // Prepend ../ to the stored path
    }
}
?>

<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings</title>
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
    <!-- jQuery Validation -->
    <script src="https://code.jquery.com/jquery-3.7.1.js" integrity="sha256-eKhayi8LEQwp4NKxN+CfCh+3qOVUtJn3QNZ0TciWLP4=" crossorigin="anonymous"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery-validate/1.21.0/jquery.validate.min.js" integrity="sha512-KFHXdr2oObHKI9w4Hv1XPKc898mE4kgYx58oqsc/JqqdLMDI4YjOLzom+EMlW8HFUd0QfjfAvxSL6sEq/a42fQ==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>

    <!-- DataTables CSS -->
    <!-- <link href="https://cdn.datatables.net/2.2.2/css/dataTables.dataTables.css" rel="stylesheet" /> -->
    <link href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css" rel="stylesheet" />
    <link href="https://cdn.datatables.net/buttons/2.4.1/css/buttons.dataTables.min.css" rel="stylesheet" />

    <!-- jQuery -->
    <!-- <script src="https://code.jquery.com/jquery-3.7.1.js"></script> -->

    <!-- DataTables JS -->
    <!-- <script src="https://cdn.datatables.net/2.2.2/js/dataTables.js"></script> -->
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>

    <!-- Buttons Extension -->
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/dataTables.buttons.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.html5.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.print.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.colVis.min.js"></script>

    <!-- File Export Dependencies -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/pdfmake.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/vfs_fonts.js"></script>

    <!-- Date Range Picker -->
    <script src="https://cdn.jsdelivr.net/momentjs/latest/moment.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.min.js"></script>
    <link rel="stylesheet" type="text/css" href="https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.css" />
    <!-- Driver.js -->
    <script src="https://cdn.jsdelivr.net/npm/driver.js@latest/dist/driver.js.iife.js"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/driver.js@latest/dist/driver.css"/>

    <style>
        /* Hide the default select arrow */
        .select-hide-arrow {
            appearance: none;
            -webkit-appearance: none;
            -moz-appearance: none;
            background-image: none !important;
        }
        
        /* Show custom arrow only when editing */
        .select-custom-arrow {
            background-image: url("data:image/svg+xml,%3Csvg width='16' height='16' fill='none' stroke='gray' stroke-width='2' viewBox='0 0 24 24'%3E%3Cpath d='M6 9l6 6 6-6'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 1.5rem center;
            background-size: 1rem;
        }        
        #suffix-arrow {
            cursor: pointer;
        }

        select:disabled {
            color: #111827 !important;
            opacity: 1 !important;
            background-color: #f9fafb !important;
        }

        button:disabled {
            opacity: 0.5;
            cursor: not-allowed;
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
                            <p class="text-[21px] font-medium skeleton-text">Settings</p>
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
                <!-- Caption (Dynamic, updates based on active tab) -->
                <div id="settings-caption" class="text-xs text-gray-500 mb-4 skeleton-text">
                    Settings &gt; Activity Logs
                </div>

                <!-- Main Card Container -->
                <div class="bg-[#fdfdfd] rounded-xl border p-4 sm:p-6 mb-6 w-full">
                    <div class="overflow-x-auto">
                        <div class="inline-block min-w-full align-middle">
                            <!-- Main Tabbed Navbar -->
                            <div class="border-b border-gray-200 mb-6">
                                <nav class="-mb-px flex space-x-8" aria-label="Tabs">
                                    <!-- Profile Tab (default active) -->
                                    <button id="tab-profile" class="tab-btn text-indigo-600 whitespace-nowrap py-4 px-1 border-b-2 border-indigo-500 font-medium text-sm focus:outline-none hover:text-indigo-600 hover:border-indigo-400" onclick="switchMainTab('profile')">
                                        <span class="skeleton-text">User Settings</span>
                                    </button>
                                    <!-- Activity Logs Tab -->
                                    <button id="tab-activity" class="tab-btn text-gray-500 whitespace-nowrap py-4 px-1 border-b-2 border-transparent font-medium text-sm focus:outline-none hover:text-indigo-600 hover:border-indigo-400" onclick="switchMainTab('activity')">
                                        <span class="skeleton-text">Activity Logs</span>
                                    </button>
                                    <?php if (isset($_SESSION['account_type']) && $_SESSION['account_type'] === 'MDRRMO Account'): ?>
                                        <!-- Archives Tab -->
                                        <button id="tab-archives" class="tab-btn text-gray-500 whitespace-nowrap py-4 px-1 border-b-2 border-transparent font-medium text-sm focus:outline-none hover:text-indigo-600 hover:border-indigo-400" onclick="switchMainTab('archives')">
                                            <span class="skeleton-text">Archives</span>
                                        </button>
                                    <?php endif; ?>
                                </nav>
                            </div>
                            <!-- Submenu for Archives (Only visible when Archives is active) -->
                            <div id="archives-submenu" class="mb-4 hidden">
                                <nav class="flex space-x-4 border-b border-gray-200">
                                    <!-- Report Archives Subtab -->
                                    <button id="subtab-report" class="subtab-btn text-gray-500 py-2 px-3 border-b-2 border-transparent focus:outline-none hover:text-indigo-600 hover:border-indigo-400" onclick="switchSubTab('report')">
                                        <span class="skeleton-text">Report Archives</span>
                                    </button>
                                    <!-- Incident Archives Subtab -->
                                    <button id="subtab-incident" class="subtab-btn text-indigo-600 py-2 px-3 border-b-2 border-indigo-500 focus:outline-none hover:text-indigo-600 hover:border-indigo-400 font-semibold" onclick="switchSubTab('incident')">
                                        <span class="skeleton-text">Incident Archives</span>
                                    </button>
                                    <!-- Hazard Archives Subtab -->
                                    <button id="subtab-hazard" class="subtab-btn text-gray-500 py-2 px-3 border-b-2 border-transparent focus:outline-none hover:text-indigo-600 hover:border-indigo-400" onclick="switchSubTab('hazard')">
                                        <span class="skeleton-text">Hazard Archives</span>
                                    </button>
                                    <!-- Account Archives Subtab (default active when Archives is selected) -->
                                    <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                                    <button id="subtab-account" class="subtab-btn text-indigo-600 py-2 px-3 border-b-2 border-indigo-500 focus:outline-none hover:text-indigo-600 hover:border-indigo-400 font-semibold" onclick="switchSubTab('account')">
                                        <span class="skeleton-text">Account Archives</span>
                                    </button>
                                    <?php endif; ?>
                                </nav>
                            </div>
                            
                            <!-- Tab Content Areas -->
                            <div id="content-profile" class="tab-content">
                                <h2 class="text-xl font-semibold mb-4 skeleton-text">My Account</h2>

                                <div class="mx-auto bg-[#fdfdfd] overflow-x-auto p-3 sm:p-5">
                                    <div class="flex flex-col sm:flex-row items-center sm:items-start justify-between border-b pb-6 mb-6">
                                        <div class="flex items-center gap-4">
                                            <div class="relative w-20 h-20">
                                                <div id="profileSkeletonSettings" class="absolute inset-0 bg-gray-200 animate-pulse rounded-full"></div>
                                                <img id="profileImgSettings"
                                                    src="<?php echo htmlspecialchars($profile_picture, ENT_QUOTES, 'UTF-8'); ?>"
                                                    alt="Profile"
                                                    class="w-20 h-20 rounded-full object-cover border-2 border-gray-200"
                                                    style="display:none;">
                                            </div>              
                                            <div>
                                                <div class="font-semibold text-md skeleton-text"><?php echo htmlspecialchars($fullName, ENT_QUOTES, 'UTF-8'); ?></div>
                                                <div class="text-gray-400 text-xs skeleton-text"><?php echo htmlspecialchars($email, ENT_QUOTES, 'UTF-8'); ?></div>
                                                <button type="button" 
                                                    onclick="openPasswordModal()"
                                                    class="mt-2 px-4 py-1.5 bg-indigo-50 text-indigo-600 rounded-full text-sm font-medium hover:bg-indigo-100 transition-colors flex items-center gap-2">
                                                    <i class="fa-solid fa-lock text-xs skeleton-text"></i>
                                                    <span class="skeleton-text">Change Password</span>
                                                </button>
                                            </div>
                                        </div>
                                        <button id="uploadNewButton" class="mt-4 sm:mt-0 px-5 py-2 bg-gray-100 text-gray-700 rounded-full font-medium hover:bg-indigo-50 transition text-sm">
                                            <span class="skeleton-text">Upload new</span>
                                        </button>
                                    </div>

                                    <!-- Change Password Modal -->
                                    <div id="changePasswordModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
                                        <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-2xl bg-white">
                                            <div class="flex flex-col items-start p-4">
                                                <div class="flex items-center w-full justify-between">
                                                    <h2 class="text-lg font-semibold text-gray-900">Change Password</h2>
                                                    <button onclick="closePasswordModal()" class="text-gray-400 hover:text-gray-600">
                                                        <i class="fa-solid fa-times"></i>
                                                    </button>
                                                </div>
                                                
                                                <form id="changePasswordForm" method="POST" class="mt-6 w-full">
                                                    <!-- Current Password -->
                                                    <div class="mb-4 relative">
                                                        <label class="block text-sm font-medium text-gray-700 mb-1">Current Password</label>
                                                        <div class="relative">
                                                            <input type="password" id="currentPassword" name="currentPassword" 
                                                                class="text-xs w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-400 focus:outline-none" autocomplete="off">
                                                            <button type="button" onclick="togglePassword('currentPassword')" 
                                                                class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600">
                                                                <i class="fa-solid fa-eye"></i>
                                                            </button>
                                                            <div class="text-red-500 text-xs mt-1 absolute"></div>
                                                        </div>
                                                    </div>
                                    
                                                    <!-- New Password -->
                                                    <div class="mb-4">
                                                        <label class="block text-sm font-medium text-gray-700 mb-1">New Password</label>
                                                        <div class="relative">
                                                            <input type="password" id="newPassword" name="newPassword" 
                                                                class="text-xs w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-400 focus:outline-none" autocomplete="off">
                                                            <button type="button" onclick="togglePassword('newPassword')" 
                                                                class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600">
                                                                <i class="fa-solid fa-eye"></i>
                                                            </button>
                                                        </div>
                                                        <!-- Password Requirements -->
                                                        <div class="mt-2 text-xs space-y-1">
                                                            <p class="text-gray-500">Password must contain:</p>
                                                            <p id="length" class="text-gray-500"><i class="fa-solid fa-circle text-[8px] mr-2"></i>At least 8 characters</p>
                                                            <p id="uppercase" class="text-gray-500"><i class="fa-solid fa-circle text-[8px] mr-2"></i>One uppercase letter</p>
                                                            <p id="lowercase" class="text-gray-500"><i class="fa-solid fa-circle text-[8px] mr-2"></i>One lowercase letter</p>
                                                            <p id="number" class="text-gray-500"><i class="fa-solid fa-circle text-[8px] mr-2"></i>One number</p>
                                                            <p id="special" class="text-gray-500"><i class="fa-solid fa-circle text-[8px] mr-2"></i>One special character</p>
                                                        </div>
                                                    </div>
                                    
                                                    <!-- Confirm Password -->
                                                    <div class="mb-6">
                                                        <label class="block text-sm font-medium text-gray-700 mb-1">Confirm Password</label>
                                                        <div class="relative">
                                                            <input type="password" id="confirmPassword" name="confirmPassword" 
                                                                class="text-xs w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-400 focus:outline-none" autocomplete="off">
                                                            <button type="button" onclick="togglePassword('confirmPassword')" 
                                                                class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600">
                                                                <i class="fa-solid fa-eye"></i>
                                                            </button>
                                                        </div>
                                                    </div>
                                    
                                                    <div class="flex justify-end gap-3">
                                                        <button type="button" onclick="closePasswordModal()" 
                                                            class="text-sm px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300">
                                                            Cancel
                                                        </button>
                                                        <button type="submit" 
                                                            class="text-sm px-4 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700">
                                                            Change Password
                                                        </button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Basic Information -->
                                    <div>
                                        <h3 class="font-semibold text-lg mb-1 skeleton-text">Basic information</h3>
                                        <p class="text-gray-400 text-sm mb-6 skeleton-text">Core personal details used to identify your account.</p>
                                        <form id="profileForm" method="POST" class="space-y-6" autocomplete="off">
                                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                                                <!-- First Name -->
                                                <div class="relative">
                                                    <label class="block text-sm font-medium text-gray-700 mb-1 skeleton-text" for="firstName">First name</label>
                                                    <input type="text" id="firstName" name="firstName"
                                                        value="<?php echo htmlspecialchars($_SESSION['first_name'], ENT_QUOTES, 'UTF-8'); ?>"
                                                        class="text-sm w-full px-5 py-3 border border-gray-200 rounded-full bg-gray-50 pr-10 skeleton-text"
                                                        readonly>
                                                    <button type="button" onclick="editField('firstName')" class="absolute right-3 top-9 text-gray-400 hover:text-indigo-600">
                                                        <i class="fa-solid fa-pen skeleton-text"></i>
                                                    </button>
                                                    <div id="firstName-actions" class="hidden mt-2 gap-2">
                                                        <button type="button" onclick="saveField('firstName')" class="bg-indigo-600 text-white px-4 py-1 rounded-full text-sm font-medium hover:bg-indigo-700">Save</button>
                                                        <button type="button" onclick="cancelEdit('firstName')" class="bg-gray-200 text-gray-700 px-4 py-1 rounded-full text-sm font-medium hover:bg-gray-300">Cancel</button>
                                                    </div>
                                                </div>
                                                <!-- Last Name -->
                                                <div class="relative">
                                                    <label class="block text-sm font-medium text-gray-700 mb-1 skeleton-text" for="lastName">Last name</label>
                                                    <input type="text" id="lastName" name="lastName"
                                                        value="<?php echo htmlspecialchars($_SESSION['last_name'], ENT_QUOTES, 'UTF-8'); ?>"
                                                        class="text-sm w-full px-5 py-3 border border-gray-200 rounded-full bg-gray-50 pr-10 skeleton-text"
                                                        readonly>
                                                    <button type="button" onclick="editField('lastName')" class="absolute right-3 top-9 text-gray-400 hover:text-indigo-600">
                                                        <i class="fa-solid fa-pen skeleton-text"></i>
                                                    </button>
                                                    <div id="lastName-actions" class="hidden mt-2 gap-2">
                                                        <button type="button" onclick="saveField('lastName')" class="bg-indigo-600 text-white px-4 py-1 rounded-full text-sm font-medium hover:bg-indigo-700">Save</button>
                                                        <button type="button" onclick="cancelEdit('lastName')" class="bg-gray-200 text-gray-700 px-4 py-1 rounded-full text-sm font-medium hover:bg-gray-300">Cancel</button>
                                                    </div>
                                                </div>
                                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                                                    <!-- Middle Name -->
                                                    <div class="relative">
                                                        <label class="block text-sm font-medium text-gray-700 mb-1 skeleton-text" for="middleName">Middle name</label>
                                                        <input type="text" id="middleName" name="middleName"
                                                            value="<?php echo !empty($_SESSION['middle_name']) ? htmlspecialchars($_SESSION['middle_name'], ENT_QUOTES, 'UTF-8') : 'N/A'; ?>"
                                                            class="text-sm w-full px-5 py-3 border border-gray-200 rounded-full bg-gray-50 pr-10 skeleton-text"
                                                            readonly>
                                                        <button type="button" onclick="editField('middleName')" class="absolute right-3 top-9 text-gray-400 hover:text-indigo-600">
                                                            <i class="fa-solid fa-pen skeleton-text"></i>
                                                        </button>
                                                        <div id="middleName-actions" class="hidden mt-2 gap-2">
                                                            <button type="button" onclick="saveField('middleName')" class="bg-indigo-600 text-white px-4 py-1 rounded-full text-sm font-medium hover:bg-indigo-700">Save</button>
                                                            <button type="button" onclick="cancelEdit('middleName')" class="bg-gray-200 text-gray-700 px-4 py-1 rounded-full text-sm font-medium hover:bg-gray-300">Cancel</button>
                                                        </div>
                                                    </div>
                                                    <?php
                                                    $suffixOptions = [
                                                        '' => 'N/A',
                                                        'Jr' => 'Jr',
                                                        'Sr' => 'Sr',
                                                        'I' => 'I',
                                                        'II' => 'II',
                                                        'III' => 'III',
                                                        'IV' => 'IV',
                                                        'V' => 'V',
                                                        'VI' => 'VI',
                                                        'VII' => 'VII',
                                                        'VIII' => 'VIII',
                                                        'IX' => 'IX',
                                                        'X' => 'X',
                                                        'XX' => 'XX'
                                                    ];
                                                    $currentSuffix = !empty($_SESSION['suffix']) ? $_SESSION['suffix'] : '';
                                                    ?>
                                                    <div class="relative">
                                                        <label class="block text-sm font-medium text-gray-700 mb-1 skeleton-text" for="suffix">Suffix</label>
                                                        <select id="suffix" name="suffix"
                                                            class="text-sm w-full px-5 py-3 border border-gray-200 rounded-full cursor-pointer bg-gray-50 pr-10 focus:ring-2 focus:ring-indigo-400 focus:outline-none select-hide-arrow skeleton-box"
                                                            disabled>
                                                            <?php foreach ($suffixOptions as $value => $label): ?>
                                                                <option value="<?php echo htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); ?>" <?php echo $currentSuffix == $value ? 'selected' : ''; ?>>
                                                                    <?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?>
                                                                </option>
                                                            <?php endforeach; ?>
                                                        </select>
                                                        <button type="button" id="suffix-edit-btn" onclick="editField('suffix')" class="absolute right-3 top-9 text-gray-400 hover:text-indigo-600">
                                                            <i class="fa-solid fa-pen skeleton-text"></i>
                                                        </button>
                                                        <span id="suffix-arrow" class="absolute right-3 top-9 text-gray-400 hidden">
                                                            <i class="fa-solid fa-chevron-down skeleton-text"></i>
                                                        </span>
                                                        <div id="suffix-actions" class="hidden mt-2 gap-2">
                                                            <button type="button" onclick="saveField('suffix')" class="bg-indigo-600 text-white px-4 py-1 rounded-full text-sm font-medium hover:bg-indigo-700">Save</button>
                                                            <button type="button" onclick="cancelEdit('suffix')" class="bg-gray-200 text-gray-700 px-4 py-1 rounded-full text-sm font-medium hover:bg-gray-300">Cancel</button>
                                                        </div>
                                                    </div>
                                                </div>
                                                <!-- Email -->
                                                <div class="relative">
                                                    <label class="block text-sm font-medium text-gray-700 mb-1 skeleton-text" for="email">Email address</label>
                                                    <input type="email" id="email" name="email"
                                                        value="<?php echo htmlspecialchars($email, ENT_QUOTES, 'UTF-8'); ?>"
                                                        class="text-sm w-full px-5 py-3 border border-gray-200 rounded-full bg-gray-50 pr-10 skeleton-text"
                                                        readonly>
                                                    <button type="button" onclick="editField('email')" class="absolute right-3 top-9 text-gray-400 hover:text-indigo-600">
                                                        <i class="fa-solid fa-pen skeleton-text"></i>
                                                    </button>
                                                    <div id="email-actions" class="hidden mt-2 gap-2">
                                                        <button type="button" onclick="saveField('email')" class="bg-indigo-600 text-white px-4 py-1 rounded-full text-sm font-medium hover:bg-blue-700">Save</button>
                                                        <button type="button" onclick="cancelEdit('email')" class="bg-gray-200 text-gray-700 px-4 py-1 rounded-full text-sm font-medium hover:bg-gray-300">Cancel</button>
                                                    </div>
                                                </div>
                                            </div>
                                            <!-- Biography -->
                                            <!-- <div class="mt-6">
                                                <label class="block text-sm font-medium text-gray-700 mb-1" for="bio">About biography</label>
                                                <textarea id="bio" name="bio" rows="3" class="w-full px-5 py-3 border border-gray-200 rounded-2xl focus:ring-2 focus:ring-indigo-400 focus:outline-none bg-gray-50 resize-none" placeholder="Say something about you..."><?= htmlspecialchars($profile_bio) ?></textarea>
                                            </div> -->
                                        </form>
                                    </div>

                                    <hr class="my-8">

                                    <!-- More Information -->
                                    <div>
                                        <h3 class="font-semibold text-lg mb-1 skeleton-text">More information</h3>
                                        <p class="text-gray-400 text-sm mb-6 skeleton-text">Additional contact and account-related details.</p>
                                        <form id="moreInfoForm" method="POST" class="space-y-6" autocomplete="off">
                                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                                                <!-- Phone -->
                                                <div class="relative">
                                                    <label class="block text-sm font-medium text-gray-700 mb-1 skeleton-text" for="phone">Phone number</label>
                                                    <input type="text" id="phone" name="phone" value="<?php echo htmlspecialchars($contact_no, ENT_QUOTES, 'UTF-8'); ?>" class="text-sm w-full px-5 py-3 border border-gray-200 rounded-full bg-gray-50 pr-10 skeleton-text" readonly>
                                                    <button type="button" onclick="editField('phone')" class="absolute right-3 top-9 text-gray-400 hover:text-indigo-600">
                                                        <i class="fa-solid fa-pen skeleton-text"></i>
                                                    </button>
                                                    <div id="phone-actions" class="hidden mt-2 gap-2">
                                                        <button type="button" onclick="saveField('phone')" class="bg-indigo-600 text-white px-4 py-1 rounded-full text-sm font-medium hover:bg-blue-700">Save</button>
                                                        <button type="button" onclick="cancelEdit('phone')" class="bg-gray-200 text-gray-700 px-4 py-1 rounded-full text-sm font-medium hover:bg-gray-300">Cancel</button>
                                                    </div>
                                                </div>
                                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                                                    <!-- Role -->
                                                    <div class="relative">
                                                        <label class="block text-sm font-medium text-gray-700 mb-1 skeleton-text" for="role">Role</label>
                                                        <input type="text" id="role" name="role" value="<?php echo htmlspecialchars(ucfirst($role), ENT_QUOTES, 'UTF-8'); ?>" class="text-sm w-full px-5 py-3 border border-gray-200 rounded-full bg-gray-50 pr-10 skeleton-text" readonly>
                                                    </div>
                                                    <!-- Position -->
                                                    <div class="relative">
                                                        <label class="block text-sm font-medium text-gray-700 mb-1 skeleton-text" for="position">Position</label>
                                                        <input type="text" id="position" name="position"
                                                            value="<?php echo htmlspecialchars($position, ENT_QUOTES, 'UTF-8'); ?>"
                                                            class="text-sm w-full px-5 py-3 border border-gray-200 rounded-full bg-gray-50 pr-10 skeleton-text"
                                                            readonly>
                                                        <button type="button" onclick="editField('position')" class="absolute right-3 top-9 text-gray-400 hover:text-indigo-600">
                                                            <i class="fa-solid fa-pen skeleton-text"></i>
                                                        </button>
                                                        <div id="position-actions" class="hidden mt-2 gap-2">
                                                            <button type="button" onclick="saveField('position')" class="bg-indigo-600 text-white px-4 py-1 rounded-full text-sm font-medium hover:bg-indigo-700">Save</button>
                                                            <button type="button" onclick="cancelEdit('position')" class="bg-gray-200 text-gray-700 px-4 py-1 rounded-full text-sm font-medium hover:bg-gray-300">Cancel</button>
                                                        </div>
                                                    </div>
                                                </div>
                                                <!-- Location -->
                                                <div class="relative">
                                                    <label class="block text-sm font-medium text-gray-700 mb-1 skeleton-text" for="location">Address</label>
                                                    <input type="text" id="location" name="location" value="<?php echo htmlspecialchars($address, ENT_QUOTES, 'UTF-8'); ?>" class="text-sm w-full px-5 py-3 border border-gray-200 rounded-full bg-gray-50 pr-10 skeleton-text" readonly>
                                                    <button type="button" onclick="editField('location')" class="absolute right-3 top-9 text-gray-400 hover:text-indigo-600">
                                                        <i class="fa-solid fa-pen skeleton-text"></i>
                                                    </button>
                                                    <div id="location-actions" class="hidden mt-2 gap-2">
                                                        <button type="button" onclick="saveField('location')" class="bg-indigo-600 text-white px-4 py-1 rounded-full text-sm font-medium hover:bg-blue-700">Save</button>
                                                        <button type="button" onclick="cancelEdit('location')" class="bg-gray-200 text-gray-700 px-4 py-1 rounded-full text-sm font-medium hover:bg-gray-300">Cancel</button>
                                                    </div>
                                                </div>
                                                <!-- Account Status -->
                                                <div class="relative">
                                                    <label class="block text-sm font-medium text-gray-700 mb-1 skeleton-text" for="status">Account Status</label>
                                                    <input type="text" id="status" name="status" value="<?php echo htmlspecialchars(ucfirst($status), ENT_QUOTES, 'UTF-8'); ?>" class="text-sm w-full px-5 py-3 border border-gray-200 rounded-full bg-gray-50 pr-10 skeleton-text" readonly>
                                                    <!-- <button type="button" onclick="editField('status')" class="absolute right-3 top-9 text-gray-400 hover:text-indigo-600">
                                                        <i class="fa-solid fa-pen"></i>
                                                    </button>
                                                    <div id="status-actions" class="hidden mt-2 gap-2">
                                                        <button type="button" onclick="saveField('status')" class="bg-indigo-600 text-white px-4 py-1 rounded-full text-sm font-medium hover:bg-blue-700">Save</button>
                                                        <button type="button" onclick="cancelEdit('status')" class="bg-gray-200 text-gray-700 px-4 py-1 rounded-full text-sm font-medium hover:bg-gray-300">Cancel</button>
                                                    </div> -->
                                                </div>
                                            </div>
                                            <!-- <div class="mt-8">
                                                <button type="submit" class="bg-blue-600 text-white px-8 py-3 rounded-full font-semibold shadow hover:bg-blue-700 transition">Save changes</button>
                                            </div> -->
                                        </form>
                                    </div>

                                    <hr class="my-8">
                                </div>
                            </div>

                            <!-- Activity Logs Table -->
                            <?php include ("activity_logs.php"); ?>
                            <?php if (isset($_SESSION['account_type']) && $_SESSION['account_type'] === 'MDRRMO Account'): ?>
                                <!-- Report Archives Table -->
                                <?php include ("archives/report_archives.php"); ?>
                                <!-- Incident Archives Table -->
                                <?php include ("archives/incident_archives.php"); ?>
                                <!-- Hazard Archives Table -->
                                <?php include ("archives/hazard_archives.php"); ?>
                            <?php endif; ?>
                            <!-- User Archives Table -->
                            <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin') include("archives/user_archives.php"); ?>
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </main>

    <!-- Email Change Password Verification Modal -->
    <div id="verifyEmailPasswordModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 flex items-center justify-center z-50">
        <div class="bg-white rounded-xl shadow-lg p-6 w-96">
            <h2 class="text-md font-semibold mb-4">Verify Password</h2>
            <form id="verifyEmailPasswordForm" method="POST" autocomplete="off">
                <label class="block text-sm mb-2">Enter your password to confirm email change:</label>
                <div class="relative">
                    <input type="password" id="verifyEmailPasswordInput" name="verifyEmailPasswordInput" 
                        class="text-xs w-full px-4 py-2 pr-10 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-400 focus:outline-none" autocomplete="off">
                    <button type="button" id="toggleVerifyPassword" 
                        class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600">
                        <i class="fa-solid fa-eye"></i>
                    </button>
                </div>
                <div class="flex justify-end gap-2 text-xs mt-3">
                    <button type="button" onclick="closeVerifyEmailPasswordModal()" class="px-4 py-2 bg-gray-200 rounded hover:bg-gray-300">Cancel</button>
                    <button type="submit" class="px-4 py-2 bg-indigo-600 text-white rounded hover:bg-indigo-700">Verify</button>
                </div>
            </form>
        </div>
    </div>

<script src="../js/formValidation.js"></script>
<script src="../js/skeleton-loading.js"></script>

<!-- Driver.js Tour -->
<script>
    document.addEventListener('DOMContentLoaded', function() {
        let mainTour;
        let activityTour;
        let archiveReportsTour;
        let archiveIncidentsTour;
        let archiveHazardsTour;
        let archiveAccountsTour;

        const hasSeenMainTour = localStorage.getItem('hasSeenSettingsTour');
        const hasSeenActivityTour = localStorage.getItem('hasSeenActivityTour');
        const hasSeenArchiveReportsTour = localStorage.getItem('hasSeenArchiveReportsTour');
        const hasSeenArchiveIncidentsTour = localStorage.getItem('hasSeenArchiveIncidentsTour');
        const hasSeenArchiveHazardsTour = localStorage.getItem('hasSeenArchiveHazardsTour');
        const hasSeenArchiveAccountsTour = localStorage.getItem('hasSeenArchiveAccountsTour');

        // Initialize main settings tour (Profile tab)
        function initMainTour() {
            return window.driver.js.driver({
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
                        element: '#tab-profile',
                        popover: {
                            title: '<i class="fa-solid fa-user"></i> Profile Settings',
                            description: 'Access your profile settings to manage personal information and account preferences.',
                            position: 'bottom'
                        }
                    },
                    {
                        element: '#tab-activity',
                        popover: {
                            title: '<i class="fa-solid fa-list-check"></i> Activity Logs',
                            description: 'View all system activities and user actions with detailed timestamps.',
                            position: 'bottom'
                        }
                    },
                    {
                        element: '#tab-archives',
                        popover: {
                            title: '<i class="fa-solid fa-box-archive"></i> Archives',
                            description: 'Access archived records of incidents, hazards, and user accounts.',
                            position: 'bottom'
                        }
                    },
                    {
                        element: 'button[onclick="openPasswordModal()"]',
                        popover: {
                            title: '<i class="fa-solid fa-lock"></i> Change Password',
                            description: 'Update your account password securely.',
                            position: 'left'
                        }
                    },
                    {
                        element: '#uploadNewButton',
                        popover: {
                            title: '<i class="fa-solid fa-image"></i> Profile Picture',
                            description: 'Click to upload or update your profile picture.',
                            position: 'right'
                        }
                    },
                    {
                        element: '#profileForm',
                        popover: {
                            title: '<i class="fa-solid fa-user-pen"></i> Personal Information',
                            description: 'View your basic information including name and email address.',
                            position: 'bottom'
                        }
                    },
                    {
                        element: '.fa-pen',
                        popover: {
                            title: '<i class="fa-solid fa-pen"></i> Edit Information',
                            description: 'Click this icon to modify your personal information fields.',
                            position: 'left'
                        }
                    },
                    {
                        element: '#moreInfoForm',
                        popover: {
                            title: '<i class="fa-solid fa-circle-info"></i> More Information',
                            description: 'View additional details like contact number, role, address, and account status.',
                            position: 'bottom'
                        }
                    }
                ],
                onReset: () => {
                    localStorage.setItem('hasSeenSettingsTour', 'true');
                },
                onDestroyed: () => {
                    localStorage.setItem('hasSeenSettingsTour', 'true');
                }
            });
        }

        // Initialize activity logs tour
        function initActivityTour() {
            return window.driver.js.driver({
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
                        element: '#activityLogs_length',
                        popover: {
                            title: '<i class="fa-solid fa-list"></i> Show Entries',
                            description: 'Choose how many activity logs to display per page.',
                            position: 'right'
                        }
                    },
                    {
                        element: '.dt-buttons',
                        popover: {
                            title: '<i class="fa-solid fa-file-export"></i> Export Options',
                            description: 'Export activity logs in various formats like CSV, Excel, or PDF.',
                            position: 'left'
                        }
                    },
                    {
                        element: '#activityLogs_filter',
                        popover: {
                            title: '<i class="fa-solid fa-magnifying-glass"></i> Search',
                            description: 'Search through activity logs using keywords.',
                            position: 'left'
                        }
                    },
                    {
                        element: '#activity-logs-toolbar',
                        popover: {
                            title: '<i class="fa-solid fa-filter"></i> Filters',
                            description: 'Filter activity logs by date range, user, or action.',
                            position: 'bottom'
                        }
                    },
                    {
                        element: '#activityLogs',
                        popover: {
                            title: '<i class="fa-solid fa-table"></i> Activity Log Records',
                            description: 'Here you can review detailed records of all system activities and user actions. Use this table to track what happened, when, and who performed it.',
                            position: 'bottom'
                        }
                    }
                ],
                onReset: () => {
                    localStorage.setItem('hasSeenActivityTour', 'true');
                },
                onDestroyed: () => {
                    localStorage.setItem('hasSeenActivityTour', 'true');
                }
            });
        }

        // Initialize archive reports tour
        window.initArchiveReportsTour = function() {
            return window.driver.js.driver({
                animate: true,
                opacity: 0.7,
                smoothScroll: true,
                showProgress: true,
                stagePadding: 4,
                overlayColor: '#232A67',
                allowClose: true,
                showButtons: ['next', 'close'],
                steps: [
                    {
                        element: '#archivedReports',
                        popover: {
                            title: '<i class="fa-solid fa-table"></i> Archived Reports',
                            description: 'This table shows all archived reports. Use filters and search to locate specific records. For each archived report, you can review its details or restore it back into the active records.',
                            position: 'bottom'
                        }
                    }
                ],
                onReset: () => {
                    localStorage.setItem('hasSeenArchiveReportsTour', 'true');
                },
                onDestroyed: () => {
                    localStorage.setItem('hasSeenArchiveReportsTour', 'true');
                }
            });
        }

        window.initArchiveIncidentsTour = function() {
            return window.driver.js.driver({
                animate: true,
                opacity: 0.7,
                smoothScroll: true,
                showProgress: true,
                stagePadding: 4,
                overlayColor: '#232A67',
                allowClose: true,
                showButtons: ['next', 'close'],
                steps: [
                    {
                        element: '#archivedIncidents',
                        popover: {
                            title: '<i class="fa-solid fa-table"></i> Archived Incidents',
                            description: 'This table shows all archived incident reports. Use filters and search to locate specific records. For each archived incident, you can review its details or restore it back into the active records.',
                            position: 'bottom'
                        }
                    }
                ],
                onReset: () => {
                    localStorage.setItem('hasSeenArchiveIncidentsTour', 'true');
                },
                onDestroyed: () => {
                    localStorage.setItem('hasSeenArchiveIncidentsTour', 'true');
                }
            });
        }

        // Initialize archive hazards tour
        window.initArchiveHazardsTour = function() {
            return window.driver.js.driver({
                animate: true,
                opacity: 0.7,
                smoothScroll: true,
                showProgress: true,
                stagePadding: 4,
                overlayColor: '#232A67',
                allowClose: true,
                showButtons: ['next', 'close'],
                steps: [
                    {
                        element: '#archivedHazards',
                        popover: {
                            title: '<i class="fa-solid fa-table"></i> Archived Hazards',
                            description: 'This table lists all archived hazard reports. Use filters and search to narrow down results. For each archived hazard, you can view its details or restore it if needed.',
                            position: 'bottom'
                        }
                    }
                ],
                onReset: () => {
                    localStorage.setItem('hasSeenArchiveHazardsTour', 'true');
                },
                onDestroyed: () => {
                    localStorage.setItem('hasSeenArchiveHazardsTour', 'true');
                }
            });
        }

        // Initialize archive accounts tour (admin only)
        window.initArchiveAccountsTour = function() {
            return window.driver.js.driver({
                animate: true,
                opacity: 0.7,
                smoothScroll: true,
                showProgress: true,
                stagePadding: 4,
                overlayColor: '#232A67',
                allowClose: true,
                showButtons: ['next', 'close'],
                steps: [
                    {
                        element: '#archivedUsers',
                        popover: {
                            title: '<i class="fa-solid fa-table"></i> Archived Accounts',
                            description: 'Here you’ll find all archived user accounts. Use filters and search to quickly find users. For each archived account, you can review its details or restore it to active status.',
                            position: 'bottom'
                        }
                    }
                ],
                onReset: () => {
                    localStorage.setItem('hasSeenArchiveAccountsTour', 'true');
                },
                onDestroyed: () => {
                    localStorage.setItem('hasSeenArchiveAccountsTour', 'true');
                }
            });
        }

        // Modify switchMainTab function to handle tours
        const originalSwitchMainTab = window.switchMainTab;
        window.switchMainTab = function(tab) {
            originalSwitchMainTab(tab);
            
            if (tab === 'activity' && !localStorage.getItem('hasSeenActivityTour')) {
                setTimeout(() => {
                    activityTour = initActivityTour();
                    activityTour.drive();
                }, 300);
            }
            else if (tab === 'archives') {
                const activeSubtab = document.querySelector('.subtab-btn.text-indigo-600').id.replace('subtab-', '');
                showArchiveTour(activeSubtab);
            }
        };

        function showArchiveTour(subtab) {
            // Only proceed if the archives tab is active
            const archivesContent = document.getElementById('content-archives');
            if (archivesContent && archivesContent.classList.contains('hidden')) return;
            
            const tourChecks = {
                'report': 'hasSeenArchiveReportsTour',
                'incident': 'hasSeenArchiveIncidentsTour',
                'hazard': 'hasSeenArchiveHazardsTour',
                'account': 'hasSeenArchiveAccountsTour'
            };

            const hasSeenTour = localStorage.getItem(tourChecks[subtab]);
            if (hasSeenTour) return; // stop if already seen

            switch(subtab) {
                case 'report':
                    archiveReportsTour = initArchiveReportsTour();
                    archiveReportsTour.drive();
                    break;
                case 'incident':
                    archiveIncidentsTour = initArchiveIncidentsTour();
                    archiveIncidentsTour.drive();
                    break;
                case 'hazard':
                    archiveHazardsTour = initArchiveHazardsTour();
                    archiveHazardsTour.drive();
                    break;
                case 'account':
                    archiveAccountsTour = initArchiveAccountsTour();
                    archiveAccountsTour.drive();
                    break;
            }
        }

        // Show main tour for first-time visitors
        if (!hasSeenMainTour) {
            setTimeout(() => {
                mainTour = initMainTour();
                mainTour.drive();
            }, 1000);
        }

        // Help icon click handler
        document.getElementById('dashboardGuide').addEventListener('click', () => {
            const activeTab = document.querySelector('.tab-btn.text-indigo-600').id.replace('tab-', '');
            
            if (activeTab === 'profile') {
                mainTour = initMainTour();
                mainTour.drive();
            }
            else if (activeTab === 'activity') {
                activityTour = initActivityTour();
                activityTour.drive();
            }
            else if (activeTab === 'archives') {
                const activeSubtab = document.querySelector('.subtab-btn.text-indigo-600').id.replace('subtab-', '');
                // Force run tour ignoring localStorage
                switch (activeSubtab) {
                    case 'report':
                        archiveReportsTour = initArchiveReportsTour();
                        archiveReportsTour.drive();
                        break;
                    case 'incident':
                        archiveIncidentsTour = initArchiveIncidentsTour();
                        archiveIncidentsTour.drive();
                        break;
                    case 'hazard':
                        archiveHazardsTour = initArchiveHazardsTour();
                        archiveHazardsTour.drive();
                        break;
                    case 'account':
                        archiveAccountsTour = initArchiveAccountsTour();
                        archiveAccountsTour.drive();
                        break;
                }
            }
        });
    });
</script>

<!-- Updating Nav Link -->
<script>
    // Update the caption above the tabs based on the active tab/submenu
    function updateCaption(mainTab, subTab) {
        const caption = document.getElementById('settings-caption');
        if (mainTab === 'activity') {
            caption.textContent = 'Settings > Activity Logs';
        } else if (mainTab === 'archives') {
            if (subTab === 'hazard') {
                caption.textContent = 'Settings > Archives > Hazard Archives';
            } else if (subTab === 'incident') {
                caption.textContent = 'Settings > Archives > Incident Archives';
            } else if (subTab === 'account') {
                caption.textContent = 'Settings > Archives > Account Archives';
            } else if (subTab === 'report') {
                caption.textContent = 'Settings > Archives > Report Archives';
            }
        } else if (mainTab === 'profile') {
            caption.textContent = 'Settings > Profile';
        }
        
    }

    // Switch between main tabs (Activity Logs, Archives)
    function switchMainTab(tab) {
        // Remove active styles from all main tab buttons
        document.querySelectorAll('.tab-btn').forEach(btn => {
            btn.classList.remove('text-indigo-600', 'border-indigo-500', 'active');
            btn.classList.add('text-gray-500', 'border-transparent');
        });
        
        // Hide all content sections
        document.getElementById('content-profile').classList.add('hidden');
        const contentAccount = document.getElementById('content-account');

        if (contentAccount) contentAccount.classList.add('hidden');        

        if (document.getElementById('content-activity')) document.getElementById('content-activity').classList.add('hidden');
        if (document.getElementById('content-report')) document.getElementById('content-report').classList.add('hidden');
        if (document.getElementById('content-incident')) document.getElementById('content-incident').classList.add('hidden');
        if (document.getElementById('content-hazard')) document.getElementById('content-hazard').classList.add('hidden');

        // Hide submenu by default
        document.getElementById('archives-submenu').classList.add('hidden');

        // Add active styles to the selected main tab
        const activeTab = document.getElementById('tab-' + tab);

        if (activeTab) {
            activeTab.classList.add('text-indigo-600', 'border-indigo-500', 'active');
            activeTab.classList.remove('text-gray-500', 'border-transparent');
        }

        if (tab === 'activity') {
            // Show Activity Logs content
            document.getElementById('content-activity').classList.remove('hidden');
            updateCaption('activity');
        } else if (tab === 'archives') {
            // Show submenu and default to Incident Archives
            document.getElementById('archives-submenu').classList.remove('hidden');
            switchSubTab('report');
        } else if (tab === 'profile') {
            document.getElementById('content-profile').classList.remove('hidden');
            updateCaption('profile');
        }
    }

    // Switch between submenu tabs (Incident Archives, Hazard Archives)
    function switchSubTab(subtab) {
        // Remove active styles from all submenu buttons
        document.querySelectorAll('.subtab-btn').forEach(btn => {
            btn.classList.remove('text-indigo-600', 'border-indigo-500', 'font-semibold');
            btn.classList.add('text-gray-500', 'border-transparent');
        });

        // Hide both archive content sections
        const contentAccount = document.getElementById('content-account');

        if (contentAccount) contentAccount.classList.add('hidden');  

        if (document.getElementById('content-report')) document.getElementById('content-report').classList.add('hidden');
        if (document.getElementById('content-incident')) document.getElementById('content-incident').classList.add('hidden');
        if (document.getElementById('content-hazard')) document.getElementById('content-hazard').classList.add('hidden');

        // Add active styles to the selected submenu
        const activeSubtab = document.getElementById('subtab-' + subtab);
        activeSubtab.classList.add('text-indigo-600', 'border-indigo-500', 'font-semibold');
        activeSubtab.classList.remove('text-gray-500', 'border-transparent');

        // Show the selected archive content
        document.getElementById('content-' + subtab).classList.remove('hidden');
        updateCaption('archives', subtab);

        // Check which tour should be shown based on subtab
        const tourChecks = {
            'report': 'hasSeenArchiveReportsTour',
            'incident': 'hasSeenArchiveIncidentsTour',
            'hazard': 'hasSeenArchiveHazardsTour',
            'account': 'hasSeenArchiveAccountsTour'
        };

        // Only show tour if it hasn't been seen before
        const hasSeenTour = localStorage.getItem(tourChecks[subtab]);
        if (!hasSeenTour) {
            setTimeout(() => {
                switch(subtab) {
                    case 'report':
                        archiveReportsTour = window.initArchiveReportsTour();
                        archiveReportsTour.drive();
                        break;
                    case 'incident':
                        archiveIncidentsTour = window.initArchiveIncidentsTour();
                        archiveIncidentsTour.drive();
                        break;
                    case 'hazard':
                        archiveHazardsTour = window.initArchiveHazardsTour();
                        archiveHazardsTour.drive();
                        break;
                    case 'account':
                        archiveAccountsTour = window.initArchiveAccountsTour();
                        archiveAccountsTour.drive();
                        break;
                }
            }, 300);
        }
    }

    // Set default tab on page load
    switchMainTab('profile');
</script>

<!-- Submiting Update Form -->
<script>
    let editing = null;

    // Toggle password visibility for email verification modal
    $('#toggleVerifyPassword').on('click', function() {
        const input = $('#verifyEmailPasswordInput');
        const icon = $(this).find('i');
        if (input.attr('type') === 'password') {
            input.attr('type', 'text');
            icon.removeClass('fa-eye').addClass('fa-eye-slash');
        } else {
            input.attr('type', 'password');
            icon.removeClass('fa-eye-slash').addClass('fa-eye');
        }
    });

    function openVerifyEmailPasswordModal() {
        document.getElementById('verifyEmailPasswordModal').classList.remove('hidden');
        document.getElementById('verifyEmailPasswordInput').value = '';
        // Reset validation state
        const validator = $('#verifyEmailPasswordForm').validate();
        validator.resetForm(); // Clear error messages
        $('#verifyEmailPasswordForm').find('.error').removeClass('error'); // Remove error classes
        $('#verifyEmailPasswordForm').find('.border-red-500').removeClass('border-red-500 ring-2 ring-red-200');
        document.getElementById('verifyEmailPasswordInput').focus();
    }

    function closeVerifyEmailPasswordModal() {
        document.getElementById('verifyEmailPasswordModal').classList.add('hidden');
        window.pendingEmailValue = null;
        // Reset validation state
        const validator = $('#verifyEmailPasswordForm').validate();
        validator.resetForm(); // Clear error messages
        $('#verifyEmailPasswordForm').find('.error').removeClass('error'); // Remove error classes
        $('#verifyEmailPasswordForm').find('.border-red-500').removeClass('border-red-500 ring-2 ring-red-200');
    }

    function editField(field) {
        if (editing) cancelEdit(editing);
        const input = document.getElementById(field);
    
        // Store the current displayed value
        const currentValue = input.value;
        input.dataset.originalValue = currentValue;
    
        input.readOnly = false;
        input.disabled = false;
        input.classList.remove('bg-gray-50');
        document.getElementById(field + '-actions').classList.remove('hidden');
        document.getElementById(field + '-actions').classList.add('flex');
    
        // Select the Save button inside the actions div
        const saveBtn = document.querySelector(`#${field}-actions button[onclick="saveField('${field}')"]`);
    
        // Initial state: disabled if no change
        saveBtn.disabled = true;
    
        // Listen for input changes to enable/disable Save button
        $(input).off('input').on('input', function() {
            // For middle name, allow empty but only enable if changed
            if (field === 'middleName') {
                saveBtn.disabled = (input.value === input.dataset.originalValue);
            } else {
                // For other fields, use jQuery Validate and check for changes
                const formId = input.closest('form').id;
                const validator = window.formValidators[formId];
                const isValid = validator.element(input);
                const isChanged = input.value !== input.dataset.originalValue;
                saveBtn.disabled = !(isValid && isChanged);
            }
        });
    
        editing = field;
    
        // Suffix: show arrow, hide pencil, show custom arrow style
        if (field === 'suffix') {
            document.getElementById('suffix-edit-btn').classList.add('hidden');
            document.getElementById('suffix-arrow').classList.remove('hidden');
            input.classList.add('select-custom-arrow');
        }
    
        // Hide "N/A" on edit for middleName
        if (field === 'middleName' && input.value === 'N/A') {
            input.value = '';
            saveBtn.disabled = true;
        }
    }

    function cancelEdit(field) {
        const input = document.getElementById(field);
        // Restore the original value
        input.value = input.dataset.originalValue;
        input.readOnly = true;
        input.disabled = field === 'suffix'; 
        input.classList.add('bg-gray-50');
        document.getElementById(field + '-actions').classList.remove('flex');
        document.getElementById(field + '-actions').classList.add('hidden');
        // Clear validation for the specific form
        const formId = input.closest('form').id;
        const validator = window.formValidators[formId];
        
        if (validator) {
            $(input).off('input');
            validator.resetForm();
        }
        
        editing = null;

        if (field === 'suffix') {
            document.getElementById('suffix-edit-btn').classList.remove('hidden');
            document.getElementById('suffix-arrow').classList.add('hidden');
            input.classList.remove('select-custom-arrow');
        }
    }
    
    function saveField(field) {
        const input = document.getElementById(field);
        input.readOnly = true;
        input.classList.add('bg-gray-50');
        document.getElementById(field + '-actions').classList.add('hidden');
        const value = input.value.trim();
    
        if (!value && field !== 'middleName' && field !== 'suffix') {
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: 'Field cannot be empty',
                confirmButtonColor: "#d32f2f",
                timer: 1000
            }).then(function() {
                location.reload();
            });
            return;
        }

        // If updating email, show password modal first
        if (field === 'email') {
            window.pendingEmailValue = value;
            openVerifyEmailPasswordModal();
            return;
        }

        const formData = new FormData();
        formData.append(field, value);

        $.ajax({
            url: '../php/account/update_self_account.php',
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                if (response.status === 'success') {
                    input.value = value;
                    input.dataset.originalValue = value;
                    input.defaultValue = value;
                    
                    input.readOnly = true;
                    input.classList.add('bg-gray-50');
                    document.getElementById(field + '-actions').classList.remove('flex');
                    document.getElementById(field + '-actions').classList.add('hidden');
                    
                    Swal.fire({
                        icon: 'success',
                        title: 'Success!',
                        text: response.message,
                        confirmButtonColor: "#52b855",
                        timer: 1000
                    }).then(function() {
                        location.reload();
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: response.message || 'Failed to update field',
                        confirmButtonColor: "#d32f2f",
                        timer: 1000
                    }).then(function() {
                        location.reload();
                    });
                }
            },
            error: function(xhr, status, error) {
                console.error('AJAX Error:', status, error);
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Failed to update field',
                    confirmButtonColor: "#d32f2f",
                    timer: 1000
                }).then(function() {
                    location.reload();
                });
            }
        });

    }

    document.addEventListener('mousedown', function(e) {
        if (!editing) return;
        // Get the input and actions container for the currently editing field
        const input = document.getElementById(editing);
        const actions = document.getElementById(editing + '-actions');
        // If click is outside the input and its actions, cancel edit
        if (input && actions && !input.contains(e.target) && !actions.contains(e.target)) {
            cancelEdit(editing);
        }
    });
    
    document.addEventListener('keydown', function(e) {
        if (!editing) return;
        if (e.key === "Escape") {
            cancelEdit(editing);
        }
    });
   
    // Profile picture upload
    $(document).ready(function() {
        // Trigger file input when "Upload new" button is clicked
        $('.mt-4.sm\\:mt-0.px-5.py-2.bg-gray-100').click(function() {
            $('<input type="file" class="hidden" accept="image/*">').appendTo('body')
                .change(function(e) {
                    const file = e.target.files[0];
                    if (file) {
                        uploadProfilePicture(file);
                    }
                    $(this).remove(); // Remove the temporary input
                }).click();
        });

        function uploadProfilePicture(file) {
            // Validate file
            const validTypes = ['image/jpeg', 'image/png', 'image/gif'];
            if (!validTypes.includes(file.type)) {
                Swal.fire({
                    icon: 'error',
                    title: 'Invalid File Type',
                    text: 'Please upload an image file (JPEG, PNG, or GIF)'
                });
                return;
            }

            if (file.size > 5 * 1024 * 1024) { // 5MB limit
                Swal.fire({
                    icon: 'error',
                    title: 'File Too Large',
                    text: 'Image must be less than 5MB'
                });
                return;
            }

            const formData = new FormData();
            formData.append('profile_picture', file);

            $.ajax({
                url: '../php/account/update_self_account.php',
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: function(response) {
                    if (response.status === 'success') {
                        // Update the profile picture preview
                        const reader = new FileReader();
                        reader.onload = function(e) {
                            $('.w-20.h-20.rounded-full').attr('src', e.target.result);
                        }
                        reader.readAsDataURL(file);

                        Swal.fire({
                            icon: 'success',
                            title: 'Success!',
                            text: 'Profile picture updated successfully',
                            confirmButtonColor: "#52b855",
                            timer: 1000
                        }).then(function() {
                            location.reload(); // Add page reload after successful update
                        });
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: response.message || 'Failed to update profile picture',
                            confirmButtonColor: "#d32f2f",
                            timer: 1000
                        }).then(function() {
                            location.reload(); // Add page reload
                        });
                    }
                },
                error: function() {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Failed to update profile picture',
                        confirmButtonColor: "#d32f2f",
                        timer: 1000
                    }).then(function() {
                        location.reload(); // Add page reload
                    });
                }
            });
        }

        $('#verifyEmailPasswordForm').validate({
            errorClass: "error",
            errorElement: "span",
            rules: {
                verifyEmailPasswordInput: {
                    required: true
                }
            },
            messages: {
                verifyEmailPasswordInput: {
                    required: "Password is required"
                }
            },
            errorPlacement: function(error, element) {
                error.insertAfter(element.parent());
            },
            submitHandler: function(form, event) {
                event.preventDefault();
                const password = document.getElementById('verifyEmailPasswordInput').value;
                const email = window.pendingEmailValue;
            
                // Send raw password (no hashing)
                const formData = new FormData();
                formData.append('email', email);
                formData.append('verifyPassword', password);
            
                $.ajax({
                    url: '../php/account/update_self_account.php',
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function(response) {
                        closeVerifyEmailPasswordModal();
                        if (response.status === 'success') {
                            Swal.fire({
                                icon: 'success',
                                title: 'Success!',
                                text: response.message,
                                confirmButtonColor: "#52b855",
                                timer: 1000
                            }).then(function() {
                                location.reload();
                            });
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error',
                                text: response.message || 'Failed to update email',
                                confirmButtonColor: "#d32f2f",
                                timer: 1500
                            });
                        }
                    },
                    error: function() {
                        closeVerifyEmailPasswordModal();
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: 'Failed to update email',
                            confirmButtonColor: "#d32f2f",
                            timer: 1500
                        });
                    }
                });
            }
        });
    });
</script>

<!-- For Password Change -->
<script>
    function openPasswordModal() {
        document.getElementById('changePasswordModal').classList.remove('hidden');
        document.getElementById('changePasswordForm').reset();
        // Reset validation state
        const validator = $('#changePasswordForm').validate();
        validator.resetForm(); // Clear error messages
        $('#changePasswordForm').find('.error').removeClass('error'); // Remove error classes
        $('#changePasswordForm').find('.border-red-500').removeClass('border-red-500 ring-2 ring-red-200');
        resetPasswordValidation(); // Reset password requirements indicators
    }

    $(document).ready(function() {
        // Close modal when clicking outside
        $(document).mouseup(function(e) {
            const modal = $('#changePasswordModal');
            const modalContent = modal.find('.relative');
            
            if (!modalContent.is(e.target) && modalContent.has(e.target).length === 0 && modal.is(':visible')) {
                closePasswordModal();
                // location.reload();
            }
        });

        // Close modal with Escape key
        $(document).keydown(function(e) {
            if (e.key === "Escape" && $('#changePasswordModal').is(':visible')) {
                closePasswordModal();
                // location.reload();
            }
        });
    });
    
    function closePasswordModal() {
        document.getElementById('changePasswordModal').classList.add('hidden');
        document.getElementById('changePasswordForm').reset();
        // Reset validation state
        const validator = $('#changePasswordForm').validate();
        validator.resetForm(); // Clear error messages
        $('#changePasswordForm').find('.error').removeClass('error'); // Remove error classes
        $('#changePasswordForm').find('.border-red-500').removeClass('border-red-500 ring-2 ring-red-200');
        resetPasswordValidation(); // Reset password requirements indicators
    }
    
    function togglePassword(fieldId) {
        const field = document.getElementById(fieldId);
        const button = field.nextElementSibling;
        const type = field.getAttribute('type') === 'password' ? 'text' : 'password';
        field.setAttribute('type', type);
        button.innerHTML = type === 'password' ? 
            '<i class="fa-solid fa-eye"></i>' : 
            '<i class="fa-solid fa-eye-slash"></i>';
    }
    
    function validatePassword(password) {
        const requirements = {
            length: password.length >= 8,
            uppercase: /[A-Z]/.test(password),
            lowercase: /[a-z]/.test(password),
            number: /[0-9]/.test(password),
            special: /[!@#$%^&*(),.?":{}|<>]/.test(password)
        };
    
        Object.keys(requirements).forEach(req => {
            const element = document.getElementById(req);
            if (requirements[req]) {
                element.classList.remove('text-gray-500');
                element.classList.add('text-green-500');
                element.querySelector('i').classList.add('text-green-500');
            } else {
                element.classList.remove('text-green-500');
                element.classList.add('text-gray-500');
                element.querySelector('i').classList.remove('text-green-500');
            }
        });
    
        return Object.values(requirements).every(Boolean);
    }
    
    function resetPasswordValidation() {
        const requirements = ['length', 'uppercase', 'lowercase', 'number', 'special'];
        requirements.forEach(req => {
            const element = document.getElementById(req);
            element.classList.remove('text-green-500');
            element.classList.add('text-gray-500');
            element.querySelector('i').classList.remove('text-green-500');
        });
    }
    
    // Add event listener to new password field
    document.getElementById('newPassword').addEventListener('input', function() {
        validatePassword(this.value);
    });
    
    // Add form submission handler
    document.getElementById('changePasswordForm').addEventListener('submit', function(e) {
        e.preventDefault();
        
        const currentPassword = document.getElementById('currentPassword').value;
        const newPassword = document.getElementById('newPassword').value;
        const confirmPassword = document.getElementById('confirmPassword').value;

        // Client-side validation
        if (newPassword.length > 72) { // bcrypt max length
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: 'Password is too long',
                confirmButtonColor: "#d32f2f",
                timer: 1000
            });
            return;
        }
    
        if (!validatePassword(newPassword)) {
            Swal.fire({
                icon: 'error',
                title: 'Invalid Password',
                text: 'Please meet all password requirements',
                confirmButtonColor: "#d32f2f",
                timer: 1000
            });
            return;
        }
    
        if (newPassword !== confirmPassword) {
            Swal.fire({
                icon: 'error',
                title: 'Password Mismatch',
                text: 'New password and confirm password do not match',
                confirmButtonColor: "#d32f2f",
                timer: 1000
            });
            return;
        }

        // Send raw passwords to backend
        const formData = new FormData();
        formData.append('currentPassword', currentPassword);
        formData.append('newPassword', newPassword);

        $.ajax({
            url: '../php/account/update_self_account.php',
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                if (response.status === 'success') {
                    Swal.fire({
                        icon: 'success',
                        title: 'Success!',
                        text: 'Password updated successfully',
                        confirmButtonColor: "#52b855",
                        timer: 1000
                    }).then(function() {
                        closePasswordModal();
                        window.location.href = 'logout.php';
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: response.message,
                        confirmButtonColor: "#d32f2f",
                        timer: 1000
                    });
                }
            },
            error: function() {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Failed to update password',
                    confirmButtonColor: "#d32f2f",
                    timer: 1000
                });
            }
        });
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

<!-- Archive Polling -->
<script>
    let lastUserArchiveToken = '';
    let lastReportArchiveToken = '';
    let lastIncidentArchiveToken = '';
    let lastHazardArchiveToken = '';

    function unifiedArchivesPoll() {
        fetch('../php/unified/archives_poll.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                user_token: lastUserArchiveToken,
                report_token: lastReportArchiveToken,
                incident_token: lastIncidentArchiveToken,
                hazard_token: lastHazardArchiveToken
            })
        })
        .then((response) => {
            if (!response.ok) throw new Error("Network response was not ok");
            return response.json();
        })
        .then(data => {
            console.log('Unified archives poll:', {
                users: data.users ? data.users.cache_status : 'No user data',
                reports: data.reports ? data.reports.cache_status : 'No report data',
                incidents: data.incidents ? data.incidents.cache_status : 'No incident data',
                hazards: data.hazards ? data.hazards.cache_status : 'No hazard data'
            });

            // --- User Archives ---
            if (data.users && data.users.token && data.users.token !== lastUserArchiveToken) {
                lastUserArchiveToken = data.users.token;
                if (typeof archiveTable !== 'undefined') {
                    const currentPage = archiveTable.page();
                    archiveTable.clear();
                    if (Array.isArray(data.users.users)) {
                        data.users.users.forEach(user => {
                            archiveTable.row.add([
                                `<div class="flex items-center gap-3">
                                    <img src="../${escapeHtml(user.profile_picture)}" alt="Profile" class="w-10 h-10 rounded-full object-cover">
                                    <span>${escapeHtml(user.full_name)}</span>
                                </div>`,
                                escapeHtml(user.email),
                                escapeHtml(user.contact_no),
                                escapeHtml(user.address),
                                `<span class="rounded-full px-2 py-0.5 text-sm ${
                                    user.role === 'admin' ? 'bg-blue-100 text-blue-800' : 'bg-gray-100 text-gray-800'
                                }">${escapeHtml(user.role.charAt(0).toUpperCase() + user.role.slice(1))}</span>`,
                                escapeHtml(user.position),
                                `<span class="rounded-full px-2 py-0.5 text-sm ${
                                    user.account_status === 'active' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'
                                }">${escapeHtml(user.account_status.charAt(0).toUpperCase() + user.account_status.slice(1))}</span>`,
                                `<div class="flex justify-center">
                                    <button class="text-blue-600 hover:text-blue-800" onclick="restoreUser(${user.user_id})">
                                        <i class="fas fa-undo"></i>
                                    </button>
                                </div>`,
                                escapeHtml(user.account_type)
                            ]);
                        });
                    }
                    archiveTable.draw(false);
                    archiveTable.page(currentPage).draw('page');
                }
            }

            // --- Report Archives ---
            if (data.reports && data.reports.token && data.reports.token !== lastReportArchiveToken) {
                lastReportArchiveToken = data.reports.token;
                if (typeof reportArchiveTable !== 'undefined') {
                    const currentPage = reportArchiveTable.page();
                    reportArchiveTable.clear();
                    if (Array.isArray(data.reports.reports)) {
                        data.reports.reports.forEach(report => {
                            function getReporterDetails(report) {
                                if (report.reporter_user_id && (!report.reporter_name || report.reporter_name.trim() === '') && (!report.reporter_contact || report.reporter_contact.trim() === '')) {
                                    return `<span>Registered User</span>`;
                                }
                                if (report.reporter_name && report.reporter_contact) {
                                    return `<span>${escapeHtml(report.reporter_name)} - ${escapeHtml(report.reporter_contact)}</span> (<span style="color:#666;font-style:italic;">Guest Report</span>)`;
                                }
                                return `<span>Unknown reporter</span>`;
                            }
                            reportArchiveTable.row.add([
                                report.report_id,
                                getReporterDetails(report),
                                escapeHtml(report.incident_type) || '<span>Not specified</span>',
                                `<div class="scrollable-cell">${escapeHtml(report.description)}</div>`,
                                report.date
                                    ? (new Date(report.date).toLocaleDateString('en-US', { month: 'short', day: '2-digit', year: 'numeric' }) + ' ' + (report.time || ''))
                                    : '',
                                escapeHtml(report.barangay),
                                `<span class="rounded-full px-2 py-0.5 text-sm ${
                                    report.status === 'Active' ? 'bg-red-100 text-red-800' :
                                    report.status === 'Resolved' ? 'bg-green-100 text-green-800' :
                                    report.status === 'False' ? 'bg-amber-100 text-amber-800' : 'bg-gray-100 text-gray-800'
                                }">${escapeHtml(report.status)}</span>`,
                                `<div class="flex justify-center">
                                    <button class="text-blue-600 hover:text-blue-800" onclick="restoreReport(${report.report_id})">
                                        <i class="fas fa-undo"></i>
                                    </button>
                                </div>`
                            ]);
                        });
                    }
                    let reportTypes = new Set();
                    if (Array.isArray(data.reports.reports)) {
                        data.reports.reports.forEach(report => {
                            if (report.incident_type) {
                                reportTypes.add(report.incident_type);
                            }
                        });
                    }
                    const $typeFilter = $('#incident-type-filter');
                    const currentVal = $typeFilter.val();
                    $typeFilter.empty().append('<option value="">All Incident Types</option>');
                    Array.from(reportTypes).sort((a, b) =>
                        a.toLowerCase().localeCompare(b.toLowerCase())
                    ).forEach(type => {
                        $typeFilter.append(`<option value="${type}">${type}</option>`);
                    });
                    $typeFilter.val(currentVal);


                    reportArchiveTable.draw(false);
                    reportArchiveTable.page(currentPage).draw('page');
                }
            }

            // --- Incident Archives ---
            if (data.incidents && data.incidents.token && data.incidents.token !== lastIncidentArchiveToken) {
                lastIncidentArchiveToken = data.incidents.token;
                if (typeof incidentArchiveTable !== 'undefined') {
                    const currentPage = incidentArchiveTable.page();
                    incidentArchiveTable.clear();
                    if (Array.isArray(data.incidents.incidents)) {
                        data.incidents.incidents.forEach(incident => {
                            const reportDetails = `Incident <span>#${incident.incident_id}
                                                    </span>: <span style="font-weight:500;">${escapeHtml(incident.incident_type)}</span> 
                                                    (<span style="color:#666;font-style:italic;">${incident.linked_report}</span>)`;
                            incidentArchiveTable.row.add([
                                reportDetails,
                                incident.date && incident.time
                                    ? `${moment(incident.date + ' ' + incident.time, ['YYYY-MM-DD HH:mm', 'YYYY-MM-DD hh:mm A']).format('MMM DD, YYYY hh:mm A')}`
                                    : '',
                                escapeHtml(incident.location),
                                incident.casualties,
                                `<div class="scrollable-cell">${escapeHtml(incident.damage_assessment ? incident.damage_assessment : "No damage assessment")}</div>`,
                                `<div class="scrollable-cell">${escapeHtml(incident.action_taken ? incident.action_taken : "No action taken")}</div>`,
                                `<div class="scrollable-cell">${escapeHtml(incident.remarks ? incident.remarks : "")}</div>`,
                                `<div class="flex justify-center">
                                    <button class="text-blue-600 hover:text-blue-800" onclick="restoreIncident(${incident.incident_id})">
                                        <i class="fas fa-undo"></i>
                                    </button>
                                </div>`
                            ]);
                        });
                    }

                    // Update incident type filter
                    let incidentTypes = new Set();
                    if (Array.isArray(data.incidents.incidents)) {
                        data.incidents.incidents.forEach(incident => {
                            if (incident.incident_type) {
                                incidentTypes.add(incident.incident_type);
                            }
                        });
                    }
                    const $typeFilter = $('#incident-type-filter2');
                    const currentVal = $typeFilter.val();
                    $typeFilter.empty().append('<option value="">All Incident Types</option>');
                    Array.from(incidentTypes).sort((a, b) =>
                        a.toLowerCase().localeCompare(b.toLowerCase())
                    ).forEach(type => {
                        $typeFilter.append(`<option value="${type}">${type}</option>`);
                    });
                    $typeFilter.val(currentVal);

                    incidentArchiveTable.draw(false);
                    incidentArchiveTable.page(currentPage).draw('page');
                }
            }

            // --- Hazard Archives ---
            if (data.hazards && data.hazards.token && data.hazards.token !== lastHazardArchiveToken) {
                lastHazardArchiveToken = data.hazards.token;
                if (typeof hazardTable !== 'undefined') {
                    const currentPage = hazardTable.page();
                    hazardTable.clear();
                    if (Array.isArray(data.hazards.hazards)) {
                        data.hazards.hazards.forEach(hazard => {
                            const hazardTypeClass = getHazardTypeClass(hazard.hazard_type);
                            hazardTable.row.add([
                                hazard.hazard_id,
                                `<span class='px-3 py-0.5 rounded-full ${hazardTypeClass}'>${escapeHtml(ucFirst(hazard.hazard_type))}</span>`,
                                escapeHtml(hazard.description),
                                `<span class="rounded-full px-2 py-0.5 text-sm ${
                                    hazard.status.toLowerCase() === 'active' ? 'bg-red-100 text-red-800' : 'bg-green-100 text-green-800'
                                }">${escapeHtml(hazard.status)}</span>`,
                                escapeHtml(hazard.affected_barangays || 'No barangays affected'),
                                hazard.date_created
                                    ? new Date(hazard.date_created).toLocaleDateString('en-US', { month: 'short', day: '2-digit', year: 'numeric' })
                                    : '',
                                `<div class="flex justify-center">
                                    <button class="text-blue-600 hover:text-blue-800" onclick="restoreHazard(${hazard.hazard_id})">
                                        <i class="fas fa-undo"></i>
                                    </button>
                                </div>`
                            ]);
                        });
                    }
                    hazardTable.draw(false);
                    hazardTable.page(currentPage).draw('page');
                }
            }

            setTimeout(unifiedArchivesPoll, 2000);
        })
        .catch(error => {
            console.error('Unified archives poll error:', error);
            setTimeout(unifiedArchivesPoll, 3000);
        });
    }

    document.addEventListener('DOMContentLoaded', function() {
        unifiedArchivesPoll();
    });
</script>

</body>
</html>
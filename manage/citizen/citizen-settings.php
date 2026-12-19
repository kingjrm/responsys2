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

// Initialize default values
$fullName = '';
$email = '';
$profile_picture = '../../images/default.webp'; // Default profile picture path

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
    <link rel="icon" type="image/png" href="../../images/logo.png">

    <!-- Optional: for iOS / Apple devices -->
    <link rel="apple-touch-icon" href="../../images/logo.png">
    <link rel="stylesheet" href="../../css/tailwind/output.css">
    <link rel="stylesheet" href="../../css/tailwind/style.css">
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

    <!-- DataTables JS -->
    <!-- <script src="https://cdn.datatables.net/2.2.2/js/dataTables.js"></script> -->
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>

    <!-- Date Range Picker -->
    <script src="https://cdn.jsdelivr.net/momentjs/latest/moment.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.min.js"></script>
    <link rel="stylesheet" type="text/css" href="https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.css" />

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

    <main class="flex h-full w-full overflow-hidden">
        <div class="flex-1 flex flex-col min-h-0 w-full">
            <!-- Header -->
            <header class="sticky top-0 z-40 w-full bg-[#fffdfd] border shadow backdrop-blur supports-[backdrop-filter]:bg-background/60">
                <div class="px-3 py-3 mx-4 flex flex-row items-center justify-between gap-4">
                    <!-- Title + Date/Notif (Grouped on mobile) -->
                    <div class="flex justify-between items-center w-full">
                        <div class="flex items-center gap-2">
                            <?php include("../../components/citizen_sidebar.php"); ?>
                            <p class="font-medium skeleton-text text-lg sm:text-xl">Settings</p>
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
                <!-- Caption (Dynamic, updates based on active tab) -->
                <div id="settings-caption" class="text-xs text-gray-500 mb-4 skeleton-text">
                    Settings &gt; History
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
                                    <!-- History Tab -->
                                    <button id="tab-history" class="tab-btn text-gray-500 whitespace-nowrap py-4 px-1 border-b-2 border-transparent font-medium text-sm focus:outline-none hover:text-indigo-600 hover:border-indigo-400" onclick="switchMainTab('history')">
                                        <span class="skeleton-text">History</span>
                                    </button>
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
                                                </div>
                                            </div>
                                        </form>
                                    </div>

                                    <hr class="my-8">
                                </div>
                            </div>

                            <!-- History Table -->
                            <?php include ("history.php"); ?>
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

<script src="../../js/formValidation.js"></script>
<script src="../../js/skeleton-loading.js"></script>

<!-- Updating Nav Link -->
<script>
    // Update the caption above the tabs based on the active tab/submenu
    function updateCaption(mainTab, subTab) {
        const caption = document.getElementById('settings-caption');
        if (mainTab === 'history') {
            caption.textContent = 'Settings > History Logs';
        } else if (mainTab === 'profile') {
            caption.textContent = 'Settings > Profile';
        }
        
    }

    // Switch between main tabs (Profile and History Logs)
    function switchMainTab(tab) {
        // Remove active styles from all main tab buttons
        document.querySelectorAll('.tab-btn').forEach(btn => {
            btn.classList.remove('text-indigo-600', 'border-indigo-500', 'active');
            btn.classList.add('text-gray-500', 'border-transparent');
        });
        
        // Hide all content sections
        document.getElementById('content-profile').classList.add('hidden');    
        document.getElementById('content-history').classList.add('hidden');

        // Add active styles to the selected main tab
        const activeTab = document.getElementById('tab-' + tab);

        if (activeTab) {
            activeTab.classList.add('text-indigo-600', 'border-indigo-500', 'active');
            activeTab.classList.remove('text-gray-500', 'border-transparent');
        }

        if (tab === 'history') {
            // Show History Logs content
            document.getElementById('content-history').classList.remove('hidden');
            updateCaption('history');
        } else if (tab === 'profile') {
            document.getElementById('content-profile').classList.remove('hidden');
            updateCaption('profile');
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
            url: '../../php/account/update_self_account.php',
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
                url: '../../php/account/update_self_account.php',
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
                    url: '../../php/account/update_self_account.php',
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
            url: '../../php/account/update_self_account.php',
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
                        window.location.href = '../logout.php';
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

<!-- Notifications-->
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
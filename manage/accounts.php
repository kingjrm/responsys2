<?php
session_start();
include('../php/db_config.php');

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
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Accounts</title>
    <!-- Standard PNG favicon -->
    <link rel="icon" type="image/png" href="../images/logo.png">

    <!-- Optional: for iOS / Apple devices -->
    <link rel="apple-touch-icon" href="../images/logo.png">
    <link rel="stylesheet" href="../css/tailwind/output.css">
    <link rel="stylesheet" href="../css/tailwind/style.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <!-- Poppins font -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <!-- DataTables CSS -->
    <!-- <link href="https://cdn.datatables.net/2.2.2/css/dataTables.dataTables.css" rel="stylesheet" /> -->
    <link href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css" rel="stylesheet" />
    <link href="https://cdn.datatables.net/buttons/2.4.1/css/buttons.dataTables.min.css" rel="stylesheet" />

    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.7.1.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery-validate/1.21.0/jquery.validate.min.js" integrity="sha512-KFHXdr2oObHKI9w4Hv1XPKc898mE4kgYx58oqsc/JqqdLMDI4YjOLzom+EMlW8HFUd0QfjfAvxSL6sEq/a42fQ==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>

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
</head>
<body class="h-full overflow-hidden">
    <audio id="emergencySound" loop controlsList="noplayback nodownload" style="display: none">
        <source src="../sounds/emergency.mp3" type="audio/mpeg">
        Your browser does not support the audio element.
    </audio>

    <main class="flex h-full w-full overflow-hidden">
        <?php include("../components/sidebar.php"); ?>
        <div class="flex-1 flex flex-col min-h-0 w-full">
            <header class="sticky top-0 z-40 w-full bg-[#fffdfd] border shadow backdrop-blur supports-[backdrop-filter]:bg-background/60">
                <div class="px-3 py-3 mx-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">

                    <!-- Title + Date/Notif (Grouped on mobile) -->
                    <div class="flex justify-between items-center w-full sm:w-auto">
                        <div class="flex items-center gap-2">
                            <?php include("../components/mobile-sidebar.php"); ?>
                            <p class="text-[21px] font-medium skeleton-text">Accounts</p>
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
            <section class="wrapper flex-1 p-6 overflow-y-auto text-[15px]">
                <div class="bg-white rounded-xl shadow-sm border p-4 sm:p-6 mb-6">
                    <div class="overflow-x-auto -mx-4 sm:mx-0">
                        <div class="inline-block min-w-full align-middle">
                            <!-- Main Tabbed Navbar -->
                            <div class="flex justify-between items-start">
                                <div class="border-b border-gray-200 mb-6 w-full">
                                    <nav class="-mb-px flex space-x-8 items-center justify-between" aria-label="Tabs">
                                        <div class="flex space-x-8">
                                            <!-- MDRRMO Users Tab (default active) -->
                                            <button id="tab-mdrrmo" class="tab-btn text-gray-500 whitespace-nowrap py-4 px-1 border-b-2 border-transparent font-medium text-sm focus:outline-none hover:text-indigo-600 hover:border-indigo-400" onclick="switchAccountTab('mdrrmo')">
                                                <span class="skeleton-text">MDRRMO Users</span>
                                            </button>
                                            <!-- Barangay Users Tab -->
                                            <button id="tab-barangay" class="tab-btn text-gray-500 whitespace-nowrap py-4 px-1 border-b-2 border-transparent font-medium text-sm focus:outline-none hover:text-indigo-600 hover:border-indigo-400" onclick="switchAccountTab('barangay')">
                                                <span class="skeleton-text">Barangay Users</span>
                                            </button>
                                            <!-- Citizen Users Tab -->
                                            <button id="tab-citizen" class="tab-btn text-gray-500 whitespace-nowrap py-4 px-1 border-b-2 border-transparent font-medium text-sm focus:outline-none hover:text-indigo-600 hover:border-indigo-400" onclick="switchAccountTab('citizen')">
                                                <span class="skeleton-text">Citizen Accounts</span>
                                            </button>
                                        </div>
                                        <!-- Create Account Button -->
                                        <button id="createAccountBtn" class="bg-white border border-[#d1d5db] px-4 py-2 text-gray-500 rounded-md text-sm font-medium hover:bg-[#f3f4f6] hover:border-[#d1d5db] transition-all duration-200">
                                            <i class="fa-solid fa-plus skeleton-text"></i>
                                            <span class="skeleton-text">Create Account</span>
                                        </button>
                                    </nav>
                                </div>
                            </div>
            
                            <!-- Tab Content Areas -->
                            <div id="content-mdrrmo-users" class="tab-content">
                                <table id="accounts" class="!min-w-full !divide-y !divide-gray-300">
                                    <caption style="caption-side: top; text-align: left;">
                                        <div class="flex flex-row flex-wrap items-center mb-2 gap-2">
                                            <span class="text-[13.6px] text-[#4b5563]  ml-1 skeleton-text">Filter by</span>
                                            <select id="role-filter" class="w-[150px] sm:w-[170px] px-3 py-2 rounded-lg border border-gray-300 text-[13.6px] text-[#4b5563] skeleton-text">
                                                <option value="">All Roles</option>
                                                <option value="admin">Admin</option>
                                                <option value="member">Member</option>
                                            </select>
                                            <select id="barangay-filter-mdrrmo" class="w-[150px] sm:w-[170px] px-3 py-2 rounded-lg border border-gray-300 text-[13.6px] text-[#4b5563] skeleton-text">
                                                <option value="">All Barangay</option>
                                                <option value="Banaba">Banaba</option>
                                                <option value="Banay-Banay">Banay-Banay</option>
                                                <option value="Bawi">Bawi</option>
                                                <option value="Bukal">Bukal</option>
                                                <option value="Castillo">Castillo</option>
                                                <option value="Cawongan">Cawongan</option>
                                                <option value="Manggas">Manggas</option>
                                                <option value="Maugat East">Maugat East</option>
                                                <option value="Maugat West">Maugat West</option>
                                                <option value="Pansol">Pansol</option>
                                                <option value="Payapa">Payapa</option>
                                                <option value="Poblacion">Poblacion</option>
                                                <option value="Quilo-quilo North">Quilo-quilo North</option>
                                                <option value="Quilo-quilo South">Quilo-quilo South</option>
                                                <option value="San Felipe">San Felipe</option>
                                                <option value="San Miguel">San Miguel</option>
                                                <option value="Tamak">Tamak</option>
                                                <option value="Tangob">Tangob</option>
                                            </select>
                                            <select id="status-filter-account" class="w-[120px] sm:w-[140px] px-3 py-2 rounded-lg border border-gray-300 text-[13.6px] text-[#4b5563] skeleton-text">
                                                <option value="">All Status</option>
                                                <option value="active">Active</option>
                                                <option value="banned">Banned</option>
                                            </select>
                                            <button id="clear-all-filters-account" class="ml-auto px-4 py-2 rounded-lg bg-indigo-600 text-white text-xs font-semibold hover:bg-indigo-700 transition-all skeleton-text">Clear Filter</button>
                                        </div>
                                    </caption>
                                    
                                    <thead class="bg-gray-50">
                                        <tr>
                                            <th class="text-left text-xs text-gray-500 uppercase tracking-wider">User</th>
                                            <th class="text-left text-xs text-gray-500 uppercase tracking-wider">Email</th>
                                            <th class="text-left text-xs text-gray-500 uppercase tracking-wider">Contact Number</th>
                                            <th class="text-left text-xs text-gray-500 uppercase tracking-wider">Address</th>
                                            <th class="text-left text-xs text-gray-500 uppercase tracking-wider">Role</th>
                                            <th class="text-left text-xs text-gray-500 uppercase tracking-wider">Position</th>
                                            <th class="text-left text-xs text-gray-500 uppercase tracking-wider">Account Status</th>
                                        </tr>
                                    </thead>
                                    <tbody class="text-sm">
                                        <?php
                                        $sql = "SELECT user_id, first_name, middle_name, last_name, email, contact_no, address, role, account_status, profile_picture 
                                                FROM users WHERE user_id != ?";
                                        $stmt = $conn->prepare($sql);
                    
                                        if ($stmt) {
                                            $stmt->bind_param("i", $_SESSION['user_id']);
                                            $stmt->execute();
                                            $result = $stmt->get_result();
                    
                                            if ($result->num_rows > 0) {
                                                while($row = $result->fetch_assoc()) {
                                                    // Format full name
                                                    $fullName = $row['first_name'];
                                                    if (!empty($row['middle_name'])) {
                                                        $fullName .= ' ' . substr($row['middle_name'], 0, 1) . '.';
                                                    }
                                                    $fullName .= ' ' . $row['last_name'];
                    
                                                    echo "<tr class='hover:bg-gray-50'>";
                                                    // Profile & Name column
                                                    echo "<td class='!py-3 !px-4'>
                                                            <div class='flex flex-col md:flex-row items-center gap-2 md:gap-3'>
                                                                <img src='../" . (htmlspecialchars($row["profile_picture"])) . "' 
                                                                    alt='Profile' class='w-10 h-10 rounded-full object-cover'>
                                                                <span>" . htmlspecialchars($fullName) . "</span>
                                                            </div>
                                                        </td>";
                                                    echo "<td class='!py-3 !px-4'>" . htmlspecialchars($row["email"]) . "</td>";
                                                    echo "<td class='!py-3 !px-4'>" . htmlspecialchars($row["contact_no"]) . "</td>";
                                                    echo "<td class='!py-3 !px-4'>" . htmlspecialchars($row["address"]) . "</td>";
                                                    // Role column with dropdown
                                                    echo "<td class='!py-3 !px-4'>
                                                            <select class='cursor-pointer rounded-full px-2 py-0.5 text-sm " . 
                                                                ($row["role"] === 'admin' ? 'bg-blue-100 text-blue-800' : 'bg-gray-100 text-gray-800') . "'
                                                                onchange='updateRole(" . $row["user_id"] . ", this.value)'
                                                                data-user-id-role='" . $row["user_id"] . "'>
                                                                <option class='bg-blue-100 text-blue-800' value='admin' " . 
                                                                    ($row["role"] === 'admin' ? 'selected' : '') . ">Admin</option>
                                                                <option class='bg-gray-100 text-gray-800' value='member' " . 
                                                                    ($row["role"] === 'member' ? 'selected' : '') . ">Member</option>
                                                            </select>
                                                        </td>";
                                                    // Status column with dropdown
                                                    echo "<td class='!py-3 !px-4'>
                                                            <select class='cursor-pointer rounded-full px-2 py-0.5 text-sm " . 
                                                                ($row["account_status"] === 'active' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800') . "'
                                                                onchange='updateStatus(" . $row["user_id"] . ", this.value)'
                                                                data-user-id-status='" . $row["user_id"] . "'>
                                                                <option class='bg-green-100 text-green-800' value='active' " . 
                                                                    ($row["account_status"] === 'active' ? 'selected' : '') . ">Active</option>
                                                                <option class='bg-red-100 text-red-800' value='banned' " . 
                                                                    ($row["account_status"] === 'banned' ? 'selected' : '') . ">Banned</option>
                                                            </select>";
                                                        echo "<button class='text-red-600 hover:text-red-800 transition-all hover:-translate-y-[1px]' 
                                                                    onclick='deleteAccount(" . (int)$row["user_id"] . ")'
                                                                    data-account-id='" . (int)$row["user_id"] . "'>
                                                                <i class='fas fa-archive'></i>
                                                            </button>
                                                        </td>";
                                                    echo "</tr>";
                                                }
                                            } else {
                                                echo "<tr><td colspan='6' class='text-center py-4'>No accounts found</td></tr>";
                                            }
                                            $stmt->close();
                                        } else {
                                            echo "<tr><td colspan='6' class='text-center py-4 text-red-600'>Error preparing database query</td></tr>";
                                        }
                                        $conn->close();
                                        ?>
                                    </tbody>
                                </table>
                            </div>
                            <?php include("barangay-accounts.php"); ?>
                            <?php include("citizen-accounts.php"); ?>
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </main>

    <!-- Create Account Modal -->
    <div id="createAccountModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
        <div class="relative top-10 mx-auto p-5 border w-11/12 max-w-lg shadow-lg rounded-2xl bg-white">
            <div class="flex flex-col items-start p-4">
                <div class="flex items-center w-full justify-between">
                    <h2 class="text-lg font-semibold text-gray-900">Create New Account</h2>
                    <button onclick="closeCreateAccountModal()" class="text-gray-400 hover:text-gray-600">
                        <i class="fa-solid fa-times"></i>
                    </button>
                </div>
                
                <form id="createAccountForm" method="POST" action="../php/account/create_account.php" class="mt-6 w-full" enctype="multipart/form-data">
                    <!-- Profile Picture Upload -->
                    <div class="mb-4 flex flex-col items-center">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Profile Picture</label>
                        <div class="relative w-24 h-24 mb-2">
                            <img id="profilePicturePreview" src="../images/profile_pics/default.webp" alt="Profile Preview" class="w-full h-full rounded-full object-cover border-2 border-gray-200">
                            <button type="button" onclick="$('#profilePictureInput').click()" class="absolute bottom-0 right-0 bg-white rounded-full p-1 shadow-md border border-gray-200 hover:bg-gray-100">
                                <i class="fa-solid fa-camera text-gray-600 text-sm"></i>
                            </button>
                        </div>
                        <input type="file" id="profilePictureInput" name="profile_picture" class="hidden" accept="image/*">
                        <p class="text-xs text-gray-500">Optional. Max 5MB (JPEG, PNG, GIF)</p>
                    </div>

                    <!-- Name Fields -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1" for="firstName">First Name <span class="text-red-500">*</span></label>
                            <input type="text" id="firstName" name="first_name" class="text-xs w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-400 focus:outline-none" placeholder="e.g., Juan">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1" for="lastName">Last Name <span class="text-red-500">*</span></label>
                            <input type="text" id="lastName" name="last_name" class="text-xs w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-400 focus:outline-none" placeholder="e.g., Cruz">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1" for="middleName">Middle Name (Optional)</label>
                            <input type="text" id="middleName" name="middle_name" class="text-xs w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-400 focus:outline-none" placeholder="e.g., Dela Cruz">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1" for="suffix">Suffix (Optional)</label>
                            <select id="suffix" name="suffix" class="text-xs w-full px-[10px] py-[6px] border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-400 focus:outline-none">
                                <option value="">N/A</option>
                                <option value="Jr">Jr</option>
                                <option value="Sr">Sr</option>
                                <option value="I">I</option>
                                <option value="II">II</option>
                                <option value="III">III</option>
                                <option value="IV">IV</option>
                                <option value="V">V</option>
                                <option value="VI">VI</option>
                                <option value="VII">VII</option>
                                <option value="VIII">VIII</option>
                                <option value="IX">IX</option>
                                <option value="X">X</option>
                                <option value="XX">XX</option>
                            </select>
                        </div>
                        <!-- Account Type -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1" for="account_type">Account Type <span class="text-red-500">*</span></label>
                            <select id="account_type" name="account_type" class="text-xs w-full px-[10px] py-[6px] border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-400 focus:outline-none">
                                <option value="">Select Account Type</option>
                                <option value="MDRRMO Account">MDRRMO Account</option>
                                <option value="Barangay Account">Barangay Account</option>
                            </select>
                        </div>

                        <!-- Address -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1" for="address">Address <span class="text-red-500">*</span></label>
                            <select id="address" name="address" class="text-xs w-full px-[10px] py-[6px] border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-400 focus:outline-none">
                                <option value="">Select Address</option>
                                <!-- Placeholder options - replace with dynamic data -->
                                <option value="Banaba">Banaba</option>
                                <option value="Banay-Banay">Banay-Banay</option>
                                <option value="Bawi">Bawi</option>
                                <option value="Bukal">Bukal</option>
                                <option value="Castillo">Castillo</option>
                                <option value="Cawongan">Cawongan</option>
                                <option value="Manggas">Manggas</option>
                                <option value="Maugat East">Maugat East</option>
                                <option value="Maugat West">Maugat West</option>
                                <option value="Pansol">Pansol</option>
                                <option value="Payapa">Payapa</option>
                                <option value="Poblacion">Poblacion</option>
                                <option value="Quilo-quilo North">Quilo-quilo North</option>
                                <option value="Quilo-quilo South">Quilo-quilo South</option>
                                <option value="San Felipe">San Felipe</option>
                                <option value="San Miguel">San Miguel</option>
                                <option value="Tamak">Tamak</option>
                                <option value="Tangob">Tangob</option>
                            </select>
                        </div>
                    </div>

                    <!-- Other Fields -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-4">
                        <!-- Contact Number -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1" for="contactNumber">Contact Number <span class="text-red-500">*</span></label>
                            <input type="text" id="contactNumber" name="contact_no" class="text-xs w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-400 focus:outline-none" placeholder="e.g., 09171234567">
                        </div>

                        <!-- Email -->
                        <div class="relative">
                            <div class="flex items-center justify-between">
                                <label class="block text-sm font-medium text-gray-700" for="email">
                                    Email Address 
                                    <span class="text-red-500">*</span>
                                </label>
                                <div class="group">
                                    <i class="fa-regular fa-circle-question text-gray-400 hover:text-gray-600 cursor-help"></i>
                                    <div class="hidden group-hover:block absolute z-10 w-48 bg-[#fffdfd] border border-[#d1d5db] bg-opacity-75 text-gray-600 text-[10px] p-2 rounded-lg -right-2 top-6 mt-1">
                                        <div class="absolute -top-[4px] right-[10px] w-2 h-2 bg-[#fffdfd] border-t border-l border-[#d1d5db] bg-opacity-75 transform rotate-45"></div>
                                        The default password format is: FirstNameLastName_YYYY (e.g., JuanCruz_2025).
                                    </div>
                                </div>
                            </div>
                            <input type="email" id="email" name="email" class="text-xs w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-400 focus:outline-none" placeholder="e.g., juan.cruz@example.com">
                        </div>

                        <!-- Role -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1" for="role">Role <span class="text-red-500">*</span></label>
                            <span id="role-field-container">
                                <select id="role" name="role" class="text-xs w-full px-[10px] py-[6px] border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-400 focus:outline-none">
                                    <option value="">Select Role</option>
                                    <option value="admin">Admin</option>
                                    <option value="member">Member</option>
                                </select>
                            </span>
                        </div>

                        <!-- Position (Required) -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1" for="position">Position <span class="text-red-500">*</span></label>
                            <input type="text" id="position" name="position" class="text-xs w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-400 focus:outline-none" placeholder="e.g., Officer, Barangay Captain">
                        </div>
                    </div>

                    <div class="flex justify-end gap-3">
                        <button type="button" onclick="closeCreateAccountModal()" 
                            class="text-sm px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300">
                            Cancel
                        </button>
                        <button type="submit" 
                            class="text-sm px-4 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700">
                            Create Account
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

<script src="../js/formValidation.js"></script>
<script src="../js/skeleton-loading.js"></script>

<!-- Driver.js Tour -->
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const hasSeenAccountsTour = localStorage.getItem('hasSeenAccountsTour');
        const driver = window.driver.js.driver({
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
                    element: '#createAccountBtn',
                    popover: {
                        title: '<i class="fa-solid fa-plus"></i> Create Account',
                        description: 'Click here to add a new user account to the system.',
                        position: 'bottom'
                    }
                },
                {
                    element: '#accounts_length',
                    popover: {
                        title: '<i class="fa-solid fa-list"></i> Entries',
                        description: 'Select how many accounts to show per page.',
                        position: 'left'
                    }
                },
                {
                    element: '.dt-buttons',
                    popover: {
                        title: '<i class="fa-solid fa-file-export"></i> Export & Print',
                        description: 'Export the table data to CSV, Excel, PDF, or print the table directly.',
                        position: 'left'
                    }
                },
                {
                    element: '#accounts_filter',
                    popover: {
                        title: '<i class="fa-solid fa-magnifying-glass"></i> Search',
                        description: 'Quickly search through accounts using keywords.',
                        position: 'left'
                    }
                },
                {
                    element: '#accounts caption',
                    popover: {
                        title: '<i class="fa-solid fa-filter"></i> Filters',
                        description: 'Use these filters to narrow down the accounts by role or status.',
                        position: 'bottom'
                    }
                },
                {
                    element: '#accounts',
                    popover: {
                        title: '<i class="fa-solid fa-users"></i> Accounts Table',
                        description: 'Here you can see all user accounts in the system. Use this table to review usernames, roles, and statuses. For each account, you can update its status or archive it directly.',
                        position: 'bottom'
                    }
                },
                {
                    popover: {
                        title: '<i class="fa-solid fa-circle-check"></i> All Set!',
                        description: 'You are now ready to manage user accounts efficiently.',
                        position: 'center'
                    }
                }
            ],
            onReset: () => {
                localStorage.setItem('hasSeenAccountsTour', 'true');
            },
            onDestroyed: () => {
                localStorage.setItem('hasSeenAccountsTour', 'true');
            }
        });

        // Only show tour for first-time visitors
        if (!hasSeenAccountsTour) {
            setTimeout(() => {
                driver.drive();
            }, 1000);
        }

        // Help icon triggers tour
        document.getElementById('dashboardGuide').addEventListener('click', () => {
            driver.drive();
        });
    });
</script>

<!-- DataTable Initialization Script -->
<script>    
    let table;

    $(document).ready(function () {
        function capitalizeFirst(str) {
            return str.charAt(0).toUpperCase() + str.slice(1);
        }

        table = new DataTable('#accounts', {
            dom: '<"top"lBf>rt<"bottom"ip><"clear">', // Keeps your current structure
            responsive: false,
            autoWidth: false,
            buttons: [
                {
                    extend: 'collection',
                    text: 'Generate',
                    autoClose: true,
                    fade: 0,
                    buttons: [
                        {
                            extend: 'csv',
                            exportOptions: {
                                columns: [0, 1, 2, 3, 4, 5],
                                stripHtml: true,
                                header: true,
                                footer: false,
                                format: {
                                    body: function(data, row, column, node) {
                                        // Role column (4)
                                        if (column === 4) {
                                            const select = $(node).find('select');
                                            const val = select.length ? select.val() : data;
                                            return capitalizeFirst(val);
                                        }
                                        // Status column (5)
                                        if (column === 5) {
                                            const select = $(node).find('select');
                                            const val = select.length ? select.val() : data;
                                            return capitalizeFirst(val);
                                        }
                                        // User column (0) - just name for CSV
                                        if (column === 0) {
                                            const tempDiv = document.createElement('div');
                                            tempDiv.innerHTML = data;
                                            const span = tempDiv.querySelector('span');
                                            return span ? span.textContent : data;
                                        }
                                        return data;
                                    }
                                }
                            },
                            customize: function(csv) {
                                return csv.split('\n')
                                    .filter(line => !line.trim().startsWith('Accounts'))
                                    .filter(line => !line.includes('Filter by'))
                                    .join('\n');
                            }
                        },
                        {
                            extend: 'excel',
                            exportOptions: {
                                columns: [0, 1, 2, 3, 4, 5],
                                stripHtml: true,
                                header: true,
                                footer: false,
                                format: {
                                    body: function(data, row, column, node) {
                                        if (column === 4) {
                                            const select = $(node).find('select');
                                            const val = select.length ? select.val() : data;
                                            return capitalizeFirst(val);
                                        }
                                        if (column === 5) {
                                            const select = $(node).find('select');
                                            const val = select.length ? select.val() : data;
                                            return capitalizeFirst(val);
                                        }
                                        if (column === 0) {
                                            const tempDiv = document.createElement('div');
                                            tempDiv.innerHTML = data;
                                            const span = tempDiv.querySelector('span');
                                            return span ? span.textContent : data;
                                        }
                                        return data;
                                    }
                                }
                            },
                            customize: function(xlsx) {
                                var sheet = xlsx.xl.worksheets['sheet1.xml'];
                                $('row', sheet).each(function () {
                                    if ($(this).text().includes('Accounts') || $(this).text().includes('Filter by')) {
                                        $(this).remove();
                                    }
                                });
                            }
                        },
                        {
                            extend: 'print',
                            text: 'PDF',
                            exportOptions: {
                                columns: [0, 1, 2, 3, 4, 5], // Exclude Actions column
                                stripHtml: true,
                                header: true,
                                footer: false,
                                format: {
                                    body: function(data, row, column, node) {
                                        // Role column (4)
                                        if (column === 4) {
                                            const select = $(node).find('select');
                                            const val = select.length ? select.val() : data;
                                            return capitalizeFirst(val);
                                        }
                                        // Status column (5)
                                        if (column === 5) {
                                            const select = $(node).find('select');
                                            const val = select.length ? select.val() : data;
                                            return capitalizeFirst(val);
                                        }
                                        // User column (0) - include image and name for print
                                        if (column === 0) {
                                            const tempDiv = document.createElement('div');
                                            tempDiv.innerHTML = data;
                                            const img = tempDiv.querySelector('img');
                                            const span = tempDiv.querySelector('span');
                                            if (img && span) {
                                                return `<div style="display:flex;align-items:center;gap:8px;">
                                                    <img src="${img.src}" style="width:30px;height:30px;border-radius:50%;object-fit:cover;">
                                                    <span>${span.textContent}</span>
                                                </div>`;
                                            }
                                            return span ? span.textContent : data;
                                        }
                                        return data;
                                    }
                                }
                            },
                            customize: function(win) {
                                // Remove filter UI and caption
                                $(win.document.body).find('caption').remove();
                                $(win.document.body).find('*').filter(function () {
                                    return $(this).text().trim() === 'Accounts';
                                }).remove();
                                $(win.document.body).find('div').filter(function () {
                                    return $(this).text().includes('Filter by');
                                }).remove();
                        
                                // Add background image
                                $(win.document.body).prepend(`<div class="print-bg-image"></div>`);
                        
                                // Add header
                                $(win.document.body).prepend(`
                                    <div id="print-header" style="padding:20px;">
                                        <div style="display:flex;align-items:center;justify-content:space-between;width:100%;">
                                            <img src="../images/bagong-pilipinas.png" style="height:130px;width:130px;">
                                            <img src="../images/batangas-logo.png" style="height:130px;width:130px;margin-left:30px;">
                                            <div style="text-align:center;flex:1; margin: 0 20px;">
                                                <div style="font-size:18px;">Republic of the Philippines</div>
                                                <div style="font-size:16px;">Province of Batangas</div>
                                                <div style="font-size:18px;font-weight:600;margin-top:4px;">MUNICIPALITY OF PADRE GARCIA</div>
                                                <div style="font-size:20px;font-weight:800;margin-top:4px;">OFFICE OF THE MUNICIPAL MAYOR</div>
                                            </div>
                                            <img src="../images/pg_logo.png" style="height:130px;width:130px;">
                                        </div>
                                        <hr style="margin:18px 0 0 0;border:2.5px solid #222;">
                                    </div>
                                `);
                        
                                // Wrap table in content area
                                $(win.document.body).find('table').wrap('<div class="print-content-area"></div>');
                        
                                let preparedBy = <?php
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
                                    echo json_encode($fullName);
                                ?>;
                        
                                let position = <?php
                                    $position = '';
                                    if (isset($_SESSION['position'])) {
                                        $position = $_SESSION['position'];
                                    }
                                    echo json_encode($position);
                                ?>;
                        
                                // Insert "Prepared by"
                                $(win.document.body).find('.print-content-area').after(`
                                    <div id="prepared-by-section" style="max-width:900px;margin:48px 0 0 0;padding:0 40px 24px 40px;">
                                        <div style="font-size:17px;font-weight:600;text-align:left;">Prepared by:</div>
                                        <div style="margin-top:50px;width:260px;position:relative;">
                                            <div style="font-size:16px;font-weight:500;text-align:left;margin-top:12px;">
                                               <span>${preparedBy}</span> <br>
                                               <span style="font-size: 14px !important; color: #444 !important; font-weight: normal !important;">${position}</span>
                                            </div>
                                        </div>
                                    </div>
                                    <div id="print-footer" style="margin-top:53px;">
                                        <img src="../images/footer.jpg"
                                            style="display:block;width:100%;height:auto;margin:0;padding:0;border:none;max-height:190px;">
                                    </div>
                                `);
                        
                                // Print CSS
                                $(win.document.head).append(`
                                    <style>
                                        @media print {
                                            #print-header, #print-footer {
                                                position: static !important;
                                                width: 100vw;
                                                background: #fff;
                                                z-index: 1;
                                            }
                                            .print-content-area table.dataTable thead th {
                                                font-size: 13px !important;
                                                padding: 6px 8px !important;
                                            }
                                            #print-footer {
                                                margin-top: 53px;
                                                padding-bottom: 0;
                                                height: 190px;
                                            }
                                            #prepared-by-section {
                                                margin-top: 80px;
                                                padding: 0 60px 24px 60px;
                                            }
                                            .print-content-area {
                                                padding: 0 30px;
                                                background: transparent;
                                            }
                                            tr, td, th {
                                                page-break-inside: avoid !important;
                                            }
                                            .print-bg-image {
                                                position: fixed !important;
                                                top: 50% !important;
                                                left: 50% !important;
                                                transform: translate(-50%, -50%) !important;
                                                width: 70vw;
                                                height: 70vh;
                                                z-index: 0;
                                                opacity: 0.09;
                                                pointer-events: none;
                                                background: url('../images/body-bg.jpg') center center no-repeat;
                                                background-size: contain;
                                            }
                                        }
                                        /* For screen preview */
                                        .print-bg-image {
                                            position: fixed !important;
                                            top: 50% !important;
                                            left: 50% !important;
                                            transform: translate(-50%, -50%) !important;
                                            width: 70vw;
                                            height: 70vh;
                                            z-index: 0;
                                            opacity: 0.09;
                                            pointer-events: none;
                                            background: url('../images/body-bg.jpg') center center no-repeat;
                                            background-size: contain;
                                        }
                                    </style>
                                `);
                        
                                // If table body has only header row, add "No data available"
                                var $table = $(win.document.body).find('table');
                                var $tbody = $table.find('tbody');
                                if ($tbody.find('tr').length === 0) {
                                    $tbody.append(`<tr>
                                        <td colspan="6" style="text-align:center;color:#888;font-size:13px;">No data available in table</td>
                                    </tr>`);
                                }
                            }
                        }
                    ]
                }
            ],
            "language": {
                "paginate": {
                    "first": "<<",   // Use << for first page
                    "previous": "<", // Use < for previous page
                    "next": ">",     // Use > for next page
                    "last": ">>"     // Use >> for last page
                },
            },
            pagingType: "full_numbers",
            data: [],
            columns: [
                { title: "<span class='skeleton-text'>User</span>" },
                { title: "<span class='skeleton-text'>Email</span>" },
                { title: "<span class='skeleton-text'>Contact Number</span>" },
                { title: "<span class='skeleton-text'>Address</span>" },
                { 
                    title: "<span class='skeleton-text'>Role</span>",
                    render: function (data, type, row) {
                        if (type === 'filter' || type === 'sort') {
                            // Extract the actual selected value
                            const tempDiv = document.createElement('div');
                            tempDiv.innerHTML = data;
                            const selectElement = tempDiv.querySelector('select');
                            return selectElement ? selectElement.value : '';
                        }
                        return data; // For display
                    }
                },
                { title: "<span class='skeleton-text'>Position</span>" },
                { 
                    title: "<span class='skeleton-text'>Account Status</span>",
                    render: function (data, type, row) {
                        if (type === 'filter' || type === 'sort') {
                            // Extract the actual selected value
                            const tempDiv = document.createElement('div');
                            tempDiv.innerHTML = data;
                            const selectElement = tempDiv.querySelector('select');
                            return selectElement ? selectElement.value : '';
                        }
                        return data; // For display
                    }
                },
            ],
            columnDefs: [
                { targets: [4, 5], orderable: false } // Disable sorting for role and status columns
            ],
            initComplete: function() {
                if (typeof removeSkeleton === 'function') removeSkeleton();
            },
            drawCallback: function() {
                if (typeof removeSkeleton === 'function') removeSkeleton();
            }
        });

        // Role filter
        $('#role-filter').on('change', function () {
            var val = $(this).val();
            if (typeof table !== 'undefined') {
                // Using more direct approach to filter - specify exact column index
                table.column(4).search(val ? val : '', true, false).draw();
            }
        });

        // Barangay Filter
        $('#barangay-filter-mdrrmo').on('change', function () {
            var val = $(this).val();
            if (typeof table !== 'undefined') {
                // Address is column 3 (zero-based)
                table.column(3).search(val ? '^' + val + ',' : '', true, false).draw();
            }
        });

        // Status filter
        $('#status-filter-account').on('change', function () {
            var val = $(this).val();
            if (typeof table !== 'undefined') {
                // Using more direct approach to filter - specify exact column index
                table.column(6).search(val ? val : '', true, false).draw();
            }
        });

        // Clear all filters
        $('#clear-all-filters-account').on('click', function() {
            $('#role-filter').val('');
            $('#barangay-filter-mdrrmo').val('');
            $('#status-filter-account').val('');
            
            if (typeof table !== 'undefined') {
                table.column(4).search('', true, false);
                table.column(3).search('', true, false);
                table.column(6).search('', true, false);
                table.draw();
            }
        });
    });

    // Add skeletons
    setTimeout(function() {
        $('.dataTables_length label').addClass('skeleton-text');
        $('.dataTables_length select').addClass('skeleton-text');
        $('.dt-buttons span').addClass('skeleton-text');
        $('div.dataTables_filter input[type="search"]').addClass('skeleton-text');
        $('div.dataTables_info').addClass('skeleton-text');
    }, 10);

    function toggleActionMenu(btn) {
        // Close other open menus
        document.querySelectorAll('.action-menu-dropdown').forEach(menu => {
            if (menu !== btn.nextElementSibling) menu.classList.add('hidden');
        });
        btn.nextElementSibling.classList.toggle('hidden');
    }
    document.addEventListener('click', function(e) {
        if (!e.target.closest('.action-menu-container')) {
            document.querySelectorAll('.action-menu-dropdown').forEach(menu => menu.classList.add('hidden'));
        }
    });

    let lastAccountsToken = '';
    
    function escapeHtml(str) {
        if (str === null || str === undefined) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }
     
    function unifiedAccountsPoll() {
        fetch('../php/account/fetch_all_accounts.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                accounts_token: lastAccountsToken
            })
        })
        .then(res => res.json())
        .then(data => {
            if (data.token && data.token !== lastAccountsToken) {
                lastAccountsToken = data.token;
    
                // --- MDRRMO Users ---
                if (typeof table !== 'undefined') {
                    const currentPage = table.page();
                    table.clear();
                    if (Array.isArray(data.mdrrmo)) {
                        data.mdrrmo.forEach(account => {
                            const cacheBuster = account.updated_at ? `?v=${encodeURIComponent(account.updated_at)}` : '';
                            table.row.add([
                                `<div class='flex flex-col md:flex-row items-center gap-2 md:gap-3'>
                                    <img src='../${escapeHtml(account.profile_picture) || 'images/profile_pics/default.webp'}${cacheBuster}' alt='Profile' class='w-10 h-10 rounded-full object-cover'>
                                    <span>${escapeHtml(account.full_name)}</span>
                                </div>`,
                                escapeHtml(account.email),
                                escapeHtml(account.contact_no),
                                escapeHtml(account.address),
                                `<select class='cursor-pointer rounded-full px-2 py-0.5 text-sm ${
                                    account.role === 'admin' ? 'bg-blue-100 text-blue-800' : 'bg-gray-100 text-gray-800'}'
                                    onchange='updateRole(${account.user_id}, this.value)'
                                    data-user-id-role='${account.user_id}'>
                                    <option class='bg-blue-100 text-blue-800' value='admin' ${account.role === 'admin' ? 'selected' : ''}>Admin</option>
                                    <option class='bg-gray-100 text-gray-800' value='member' ${account.role === 'member' ? 'selected' : ''}>Member</option>
                                </select>`,
                                escapeHtml(account.position),
                                `<select class='cursor-pointer rounded-full px-2 py-0.5 mr-2 text-sm ${account.account_status === 'active' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'} mr-2'
                                    onchange='updateStatus(${account.user_id}, this.value)'
                                    data-user-id-status='${account.user_id}'>
                                    <option class='bg-green-100 text-green-800' value='active' ${account.account_status === 'active' ? 'selected' : ''}>Active</option>
                                    <option class='bg-red-100 text-red-800' value='banned' ${account.account_status === 'banned' ? 'selected' : ''}>Banned</option>
                                </select>
                                <button class='text-red-600 hover:text-red-800 transition-all hover:-translate-y-[1px]' onclick='deleteAccount(${account.user_id})' title='Archive'>
                                    <i class='fas fa-archive'></i>
                                </button>`
                            ]);
                        });
                    }
                    table.draw(false);
                    table.page(currentPage).draw('page');
                }
    
                // --- Barangay Users ---
                if (typeof barangayTable !== 'undefined') {
                    const currentPage = barangayTable.page();
                    barangayTable.clear();
                    if (Array.isArray(data.barangay)) {
                        data.barangay.forEach(account => {
                            const cacheBuster = account.updated_at ? `?v=${encodeURIComponent(account.updated_at)}` : '';
                            barangayTable.row.add([
                                `<div class='flex flex-col md:flex-row items-center gap-2 md:gap-3'>
                                    <img src='../${escapeHtml(account.profile_picture) || 'images/profile_pics/default.webp'}${cacheBuster}' alt='Profile' class='w-10 h-10 rounded-full object-cover'>
                                    <span>${escapeHtml(account.full_name)}</span>
                                </div>`,
                                escapeHtml(account.email),
                                escapeHtml(account.contact_no),
                                escapeHtml(account.address),
                                `<span class='rounded-full px-2 py-0.5 text-sm bg-gray-100 text-gray-800'>${escapeHtml(account.role.charAt(0).toUpperCase() + account.role.slice(1))}</span>`,
                                escapeHtml(account.position),
                                `<select class='cursor-pointer rounded-full px-2 py-0.5 text-sm ${account.account_status === 'active' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'} mr-2'
                                    onchange='updateStatus(${account.user_id}, this.value)'
                                    data-user-id-status='${account.user_id}'>
                                    <option class='bg-green-100 text-green-800' value='active' ${account.account_status === 'active' ? 'selected' : ''}>Active</option>
                                    <option class='bg-red-100 text-red-800' value='banned' ${account.account_status === 'banned' ? 'selected' : ''}>Banned</option>
                                </select>
                                <button class='text-red-600 hover:text-red-800 transition-all hover:-translate-y-[1px]' onclick='deleteAccount(${account.user_id})' title='Archive'>
                                    <i class='fas fa-archive'></i>
                                </button>`
                            ]);
                        });
                    }
                    barangayTable.draw(false);
                    barangayTable.page(currentPage).draw('page');
                }

                // --- Citizen Accounts ---
                if (typeof citizenTable !== 'undefined') {
                    const currentPage = citizenTable.page();
                    citizenTable.clear();
                    if (Array.isArray(data.citizen)) {
                        data.citizen.forEach(account => {
                            const cacheBuster = account.updated_at ? `?v=${encodeURIComponent(account.updated_at)}` : '';
                            citizenTable.row.add([
                                account.user_id,
                                `<div class='flex flex-col md:flex-row items-center gap-2 md:gap-3'>
                                    <img src='../${escapeHtml(account.profile_picture) || 'images/profile_pics/default.webp'}${cacheBuster}' alt='Profile' class='w-10 h-10 rounded-full object-cover'>
                                    <span>${escapeHtml(account.full_name)}</span>
                                </div>`,
                                escapeHtml(account.email),
                                escapeHtml(account.contact_no),
                                escapeHtml(account.address),
                                `<span class='rounded-full px-2 py-0.5 text-sm bg-gray-100 text-gray-800'>${escapeHtml(account.role.charAt(0).toUpperCase() + account.role.slice(1))}</span>`,
                                escapeHtml(account.position),
                                `<select class='cursor-pointer rounded-full px-2 py-0.5 text-sm ${account.account_status === 'active' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'}'
                                    onchange='updateStatus(${account.user_id}, this.value)'
                                    data-user-id-status='${account.user_id}'>
                                    <option class='bg-green-100 text-green-800' value='active' ${account.account_status === 'active' ? 'selected' : ''}>Active</option>
                                    <option class='bg-red-100 text-red-800' value='banned' ${account.account_status === 'banned' ? 'selected' : ''}>Banned</option>
                                </select>`,
                                `<div class="relative action-menu-container flex justify-center">
                                    <button type="button" class="action-menu-btn flex items-center justify-center w-8 h-8 rounded-full hover:bg-gray-100 focus:outline-none" onclick="toggleActionMenu(this)">
                                        <svg class="w-5 h-5 text-gray-500" fill="currentColor" viewBox="0 0 20 20">
                                            <circle cx="10" cy="4" r="1.5"/>
                                            <circle cx="10" cy="10" r="1.5"/>
                                            <circle cx="10" cy="16" r="1.5"/>
                                        </svg>
                                    </button>
                                    <div class="action-menu-dropdown hidden absolute right-0 z-50 w-48 bg-white border border-gray-200 rounded-xl shadow-lg left-0 -translate-x-full">
                                        <button class="w-full text-left px-4 py-2 text-gray-700 hover:bg-gray-100 text-[13px] flex items-center gap-2"
                                            onclick="viewImage('${escapeHtml(account.legal_document)}')">
                                            <i class='fas fa-file-image w-3 mr-3'></i>View Document Proof
                                        </button>
                                        <div class="border-t my-1"></div>
                                        <button class="w-full text-left px-4 py-2 text-red-600 hover:bg-gray-100 text-[13px] flex items-center gap-2"
                                            onclick="deleteAccount(${account.user_id})">
                                            <i class="fas fa-archive w-3 mr-3"></i> Archive
                                        </button>
                                    </div>
                                </div>`
                            ]);
                        });
                    }
                    citizenTable.draw(false);
                    citizenTable.page(currentPage).draw('page');
                }
            }
            setTimeout(unifiedAccountsPoll, 2000);
        })
        .catch(() => setTimeout(unifiedAccountsPoll, 3000));
    }
    
    $(document).ready(function () {
        unifiedAccountsPoll();
    });

    // Function to update role
    function updateRole(userId, newRole) {
        const formData = new FormData();
        formData.append('user_id', userId);
        formData.append('role', newRole);

        fetch('../php/account/update_role.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const select = document.querySelector(`select[data-user-id-role="${userId}"]`);
                select.className = `cursor-pointer rounded-full px-2 py-0.5 text-sm ${
                    newRole === 'admin' ? 'bg-blue-100 text-blue-800' : 'bg-gray-100 text-gray-800'}`;

                Swal.fire({
                    icon: 'success',
                    title: 'Role Updated',
                    text: 'User role has been updated successfully!',
                    confirmButtonColor: "#52b855",
                    timer: 1000
                });
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'Update Failed',
                    text: 'Failed to update the role. Please try again.',
                    confirmButtonColor: "#d32f2f",
                    timer: 1000
                });
            }
        })
        .catch(error => {
            console.error('Error:', error);
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: 'An error occurred while updating the role.',
                confirmButtonColor: "#d32f2f",
                timer: 1000
            });
        });
    }

    // Function to update status
    function updateStatus(userId, newStatus) {
        const formData = new FormData();
        formData.append('user_id', userId);
        formData.append('status', newStatus);

        fetch('../php/account/update_status.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const select = document.querySelector(`select[data-user-id-status="${userId}"]`);
                select.className = `cursor-pointer rounded-full px-2 py-0.5 mr-2 text-sm ${
                    newStatus === 'active' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'}`;

                Swal.fire({
                    icon: 'success',
                    title: 'Status Updated',
                    text: 'Account status has been updated successfully!',
                    confirmButtonColor: "#52b855",
                    timer: 1000
                });
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'Update Failed',
                    text: 'Failed to update the status. Please try again.',
                    confirmButtonColor: "#d32f2f",
                    timer: 1000
                });
            }
        })
        .catch(error => {
            console.error('Error:', error);
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: 'An error occurred while updating the status.',
                confirmButtonColor: "#d32f2f",
                timer: 1000
            });
        });
    }
    
    // Function to delete account
    function deleteAccount(userId) {
        Swal.fire({
            title: 'Are you sure?',
            text: "This account will be moved to archives. You can restore it later.",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#52b855',
            cancelButtonColor: '#e5e7eb',
            confirmButtonText: 'Yes, archive it!',
            customClass: {
                cancelButton: 'text-gray-400'
            }
        }).then((result) => {
            if (result.isConfirmed) {
                const formData = new FormData();
                formData.append('user_id', userId);
    
                fetch('../php/account/archive/archive_account.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Archived!',
                            text: 'The account has been moved to archives.',
                            confirmButtonColor: '#52b855',
                            timer: 1000
                        });
                        // The table will update automatically through your existing polling mechanism
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: data.message || 'Failed to archive account',
                            confirmButtonColor: '#d32f2f',
                            timer: 1000
                        });
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'An error occurred while archiving the account',
                        confirmButtonColor: '#d32f2f',
                        timer: 1000
                    });
                });
            }
        });
    }

    $(document).ready(function () {
        // Remove the label for the accounts search box
        $('#accounts_filter label').each(function() {
            // Move the input out of the label and remove the label
            var $input = $(this).find('input');
            $(this).parent().append($input);
            $(this).remove();
        });
        // Remove the label for the barangay-accounts search box
        $('#barangay-accounts_filter label').each(function() {
            var $input = $(this).find('input');
            $(this).parent().append($input);
            $(this).remove();
        });
        
        $('#citizen-accounts_filter label').each(function() {
            var $input = $(this).find('input');
            $(this).parent().append($input);
            $(this).remove();
        });
    
        // Set placeholder text
        $('#accounts_filter input[type="search"]').attr('placeholder', 'Search here...');
        $('#barangay-accounts_filter input[type="search"]').attr('placeholder', 'Search here...');
        $('#citizen-accounts_filter input[type="search"]').attr('placeholder', 'Search here...');
    
        // Remove any duplicate search boxes if present
        $('#accounts_filter input[type="search"]:gt(0)').remove();
        $('#barangay-accounts_filter input[type="search"]:gt(0)').remove();
        $('#citizen-accounts_filter input[type="search"]:gt(0)').remove();
    });
</script>

<!-- Modal and Creation of Account -->
<script>
    function switchAccountTab(tab) {
        document.querySelectorAll('.tab-content').forEach(content => content.classList.add('hidden'));
        document.querySelectorAll('.tab-btn').forEach(btn => btn.classList.remove('text-indigo-600', 'border-indigo-500', 'active'));
        document.querySelectorAll('.tab-btn').forEach(btn => btn.classList.add('text-gray-500', 'border-transparent'));
        document.getElementById('tab-' + tab).classList.remove('text-gray-500', 'border-transparent');
        document.getElementById('tab-' + tab).classList.add('text-indigo-600', 'border-indigo-500', 'active');
        document.getElementById('content-' + tab + '-users').classList.remove('hidden');
    }

    // Set default tab on page load
    document.addEventListener('DOMContentLoaded', function() {
        switchAccountTab('mdrrmo');
    });

    // Function to open the create account modal
    function openCreateAccountModal() {
        document.getElementById('createAccountModal').classList.remove('hidden');
        // Reset form on open
        document.getElementById('createAccountForm').reset();
        // Reset profile picture preview
        document.getElementById('profilePicturePreview').src = '../images/profile_pics/default.webp';
        // Reset validation
        if (window.createAccountValidator) {
            window.createAccountValidator.resetForm();
            $('#createAccountForm .error').removeClass('error').hide(); // Hide error messages
            $('#createAccountForm input, #createAccountForm select').removeClass('border-red-500 ring-2 ring-red-200 focus:outline-red-600 outline-red-300')
                                                                    .addClass('border-gray-300 focus:ring-indigo-400 focus:outline-none');
        }
        // Restore all barangays by default
        updateAddressDropdown([]);

    }

    // Function to close the create account modal
    function closeCreateAccountModal() {
        document.getElementById('createAccountModal').classList.add('hidden');
         // Reset form and validation on close
        document.getElementById('createAccountForm').reset();
         // Reset profile picture preview
        document.getElementById('profilePicturePreview').src = '../images/profile_pics/default.webp';
        if (window.createAccountValidator) {
            window.createAccountValidator.resetForm();
             $('#createAccountForm .error').removeClass('error').hide(); // Hide error messages
            $('#createAccountForm input, #createAccountForm select').removeClass('border-red-500 ring-2 ring-red-200 focus:outline-red-600 outline-red-300')
                                                                    .addClass('border-gray-300 focus:ring-indigo-400 focus:outline-none');
        }
    }

    // Attach click listeners to the buttons
    $(document).ready(function() {
        $('#createAccountBtn').on('click', openCreateAccountModal);
        $('#createAccountBtnMobile').on('click', openCreateAccountModal);

        // Close modal when clicking outside
        $(document).mouseup(function(e) {
            const modal = $('#createAccountModal');
            const modalContent = modal.find('.relative');
            
            if (!modalContent.is(e.target) && modalContent.has(e.target).length === 0) {
                closeCreateAccountModal();
            }
        });

        // Close modal with Escape key
        $(document).keydown(function(e) {
            if (e.key === "Escape" && $('#createAccountModal').is(':visible')) {
                closePasswordModal();
            }
        });

        // Profile Picture Preview
        $('#profilePictureInput').change(function(e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    $('#profilePicturePreview').attr('src', e.target.result);
                }
                reader.readAsDataURL(file);
            } else {
                $('#profilePicturePreview').attr('src', '../images/profile_pics/default.webp');
            }
        });

        // List of all barangays
        const allBarangays = [
            "Banaba", "Banay-Banay", "Bawi", "Bukal", "Castillo", "Cawongan", "Manggas",
            "Maugat East", "Maugat West", "Pansol", "Payapa", "Poblacion",
            "Quilo-quilo North", "Quilo-quilo South", "San Felipe", "San Miguel",
            "Tamak", "Tangob"
        ];

        // Helper to update address dropdown
        function updateAddressDropdown(usedBarangays) {
            const $address = $('#address');
            const currentVal = $address.val();
            $address.empty();
            $address.append(`<option value="">Select Address</option>`);
            allBarangays.forEach(function(barangay) {
                if (!usedBarangays.includes(barangay)) {
                    $address.append(`<option value="${barangay}">${barangay}</option>`);
                }
            });
            // If current value is still valid, keep it selected
            if (currentVal && !usedBarangays.includes(currentVal)) {
                $address.val(currentVal);
            }
        }

        // Listen for account type change
        $('#account_type').on('change', function() {
            if ($(this).val() === 'Barangay Account') {
                // Get used barangays from the Barangay Accounts DataTable
                let usedBarangays = [];
                if (typeof barangayTable !== 'undefined') {
                    // Address is column 3 (zero-based)
                    barangayTable.column(3).data().each(function(address) {
                        // Only get the barangay part (before the first comma)
                        let barangay = address.split(',')[0].trim();
                        if (barangay && !usedBarangays.includes(barangay)) {
                            usedBarangays.push(barangay);
                        }
                    });
                }
                updateAddressDropdown(usedBarangays);

                // Set role to Member and make it readonly
                $('#role-field-container').html(
                    `<input type="text" id="role" name="role" value="Member" readonly
                        class="text-xs w-full px-[10px] py-[6px] border border-gray-300 rounded-lg bg-gray-100 text-gray-700 focus:ring-2 focus:ring-indigo-400 focus:outline-none" />`
                );
            } else {
                // Restore all barangays if not Barangay Account
                updateAddressDropdown([]);
                $('#role-field-container').html(
                    `<select id="role" name="role" class="text-xs w-full px-[10px] py-[6px] border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-400 focus:outline-none">
                        <option value="">Select Role</option>
                        <option value="admin">Admin</option>
                        <option value="member">Member</option>
                    </select>`
                );
            }
        });

        // Custom validation method for file type and size
        $.validator.addMethod("fileTypeAndSize", function(value, element) {
            if (element.files && element.files[0]) {
                const file = element.files[0];
                const validTypes = ['image/jpeg', 'image/png', 'image/gif'];
                const maxSize = 5 * 1024 * 1024; // 5MB
                
                if (!validTypes.includes(file.type)) {
                    return false; // Invalid file type
                }
                
                if (file.size > maxSize) {
                    return false; // File too large
                }
            }
            return true; // No file selected or valid file
        }, "Invalid file (JPEG, PNG, GIF, max 5MB)");

        // Initialize the validator for the create account form
        window.createAccountValidator = $("#createAccountForm").validate({
            rules: {
                first_name: {
                    required: true,
                    minlength: 2
                },
                last_name: {
                    required: true,
                    minlength: 2
                },
                account_type: {
                    required: true
                },
                contact_no: {
                    required: true,
                    minlength: 11,
                    maxlength: 11,
                    digits: true,
                    validContact: true
                },
                email: {
                    required: true,
                    email: true
                },
                role: {
                    required: true
                },
                position: {
                    required: true
                },
                address: {
                    required: true
                },
                profile_picture: {
                    fileTypeAndSize: true
                }
            },
            messages: {
                first_name: {
                    required: "Please enter the first name",
                    minlength: "First name must be at least 2 characters long"
                },
                last_name: {
                    required: "Please enter the last name",
                    minlength: "Last name must be at least 2 characters long"
                },
                account_type: {
                    required: "Please select an account type"
                },
                contact_no: {
                    required: "Please enter the contact number",
                    minlength: "Contact number must be 11 digits",
                    maxlength: "Contact number must be 11 digits",
                    digits: "Please enter only digits",
                    validContact: "Contact number must start with 09 and be 11 digits."
                },
                email: {
                    required: "Please enter the email address",
                    email: "Please enter a valid email address"
                },
                role: {
                    required: "Please select a role"
                },
                position: {
                    required: "Please enter the position"
                },
                address: {
                    required: "Please select an address"
                }
                 // No specific message for profile_picture as the method handles it
            },
             highlight: function(element) {
                $(element)
                    .addClass('border-red-500')
                    .removeClass('border-gray-300')
                    .removeClass('focus:ring-indigo-400')
                    .addClass('ring-2')
                    .addClass('ring-red-200')
                    .addClass('focus:outline-red-600')
                    .addClass('outline-red-300');
            },
            unhighlight: function(element) {
                $(element)
                    .removeClass('border-red-500')
                    .addClass('border-gray-300')
                    .addClass('focus:ring-indigo-400')
                    .removeClass('ring-2')
                    .removeClass('ring-red-200')
                    .removeClass('focus:outline-red-600')
                    .removeClass('outline-red-300');
            },
            errorPlacement: function(error, element) {
                if (element.attr("name") == "profile_picture") {
                     error.insertAfter(element.closest('.flex.flex-col.items-center').find('p'));
                } else {
                     error.insertAfter(element);
                }
            }
        });
    });

    // Submit and receive feedback message
    document.getElementById("createAccountForm").addEventListener("submit", function(e) {
        e.preventDefault(); // Prevent normal form submission

        const form = e.target;
        const formData = new FormData(form);

        fetch(form.action, {
            method: "POST",
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                Swal.fire({
                    icon: 'success',
                    title: 'Success!',
                    text: data.message,
                    confirmButtonColor: '#52b855',
                    timer: 1000
                }).then(() => {
                    closeCreateAccountModal(); // Close the modal
                    // fetchAndUpdateTable(); // Refresh the table data
                });
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'Validation Error',
                    text: data.message || 'Something went wrong.',
                    // confirmButtonColor: '#d32f2f',
                    showConfirmButton: false,
                    timer: 1500
                });
            }
        })
        .catch(error => {
            console.error('Error:', error);
            Swal.fire({
                icon: 'error',
                title: 'Oops!',
                text: 'Failed to submit form.',
                confirmButtonColor: '#d32f2f',
                timer: 1000
            });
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

</body>
</html>
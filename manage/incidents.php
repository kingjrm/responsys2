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
    <title>Incidents</title>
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

    <!-- Date Range Picker CSS -->
    <link rel="stylesheet" type="text/css" href="https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.css" />
    <!-- Moment.js for daterangepicker -->
    <script src="https://cdn.jsdelivr.net/momentjs/latest/moment.min.js"></script>
    <!-- Date Range Picker JS -->
    <script src="https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.min.js"></script>
    <!-- Photo Swipe -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/photoswipe/5.3.8/photoswipe.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/photoswipe/5.3.8/umd/photoswipe.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/photoswipe/5.3.8/umd/photoswipe-lightbox.umd.min.js"></script>
    <!-- Driver.js -->
    <script src="https://cdn.jsdelivr.net/npm/driver.js@latest/dist/driver.js.iife.js"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/driver.js@latest/dist/driver.css"/>
</head>
<body class="h-full">
    <audio id="emergencySound" loop controlsList="noplayback nodownload" style="display: none">
        <source src="../sounds/emergency.mp3" type="audio/mpeg">
        Your browser does not support the audio element.
    </audio>

    <main class="flex h-full w-full">
        <?php include("../components/sidebar.php"); ?>
        <div class="flex-1 flex flex-col min-h-0 w-full">
            <!-- Header -->
            <header class="sticky top-0 z-40 w-full bg-[#fffdfd] border shadow backdrop-blur supports-[backdrop-filter]:bg-background/60">
                <div class="px-3 py-3 mx-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">

                    <!-- Title + Date/Notif (Grouped on mobile) -->
                    <div class="flex justify-between items-center w-full sm:w-auto">
                        <div class="flex items-center gap-2">
                            <?php include("../components/mobile-sidebar.php"); ?>
                            <p class="text-[21px] font-medium skeleton-text">Incidents</p>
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
                                            <!-- Report Tab (default active) -->
                                            <button id="tab-report" class="tab-btn text-indigo-600 whitespace-nowrap py-4 px-1 border-b-2 border-indigo-500 font-medium text-sm focus:outline-none hover:text-indigo-600 hover:border-indigo-400" onclick="switchMainTab('report')">
                                                <span class="skeleton-text">Report Records</span>
                                            </button>
                                            <!-- Post-Incident Report Tab -->
                                            <button id="tab-incident" class="tab-btn text-gray-500 whitespace-nowrap py-4 px-1 border-b-2 border-transparent font-medium text-sm focus:outline-none hover:text-indigo-600 hover:border-indigo-400" onclick="switchMainTab('incident')">
                                                <span class="skeleton-text">Post-Incident Report</span>
                                            </button>
                                        </div>
                                        
                                        <!-- Create Post Incident Report Button -->
                                        <button id="createReportBtn" class="bg-white border border-[#d1d5db] px-4 py-2 text-gray-500 rounded-md text-sm font-medium hover:bg-[#f3f4f6] hover:border-[#d1d5db] transition-all duration-200">
                                            <i class="fa-solid fa-plus skeleton-text"></i> <span class="skeleton-text">Create Post Incident Report</span>
                                        </button>
                                    </nav>
                                </div>
                            </div>

                            <!-- Tab Content Areas -->
                            <div id="content-report" class="tab-content">
                                <table id="reports" class="min-w-full divide-y divide-gray-400 overflow-x-auto">
                                    <caption style="caption-side: top; text-align: left;">
                                        <div class="flex flex-row flex-wrap items-center mb-2 gap-2">
                                            <span class="text-[13.6px] text-[#4b5563] ml-1 skeleton-text">Filter by</span>
                                            <input type="text" id="incident-date-range" class="w-[180px] sm:w-[200px] px-3 py-2 rounded-lg border border-gray-300 focus:outline-none focus:ring-2 focus:ring-indigo-400 text-sm skeleton-text" placeholder="Date range..." readonly />
                                            <button id="clear-date-range" class="px-3 py-2 rounded-lg bg-gray-200 text-gray-700 text-xs font-semibold hover:bg-gray-300 hidden skeleton-text">Clear</button>
                                            <select id="barangay-filter" class="w-[150px] sm:w-[170px] px-3 py-2 rounded-lg border border-gray-300 text-[13.6px] text-[#4b5563] skeleton-text">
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
                                            <select id="incident-type-filter" class="w-[150px] sm:w-[170px] px-3 py-2 rounded-lg border border-gray-300 text-[13.6px] text-[#4b5563] skeleton-text" style="margin-left:8px;">
                                                <option value="">All Incident Types</option>
                                            </select>
                                            <select id="status-filter" class="w-[120px] sm:w-[140px] px-3 py-2 rounded-lg border border-gray-300 text-[13.6px] text-[#4b5563] skeleton-text">
                                                <option value="">All Status</option>
                                                <option value="Active">Active</option>
                                                <option value="False">False</option>
                                                <option value="Resolved">Resolved</option>
                                            </select>
                                            <button id="clear-all-filters" class="ml-auto px-4 py-2 rounded-lg bg-indigo-600 text-white text-xs font-semibold hover:bg-indigo-700 transition-all skeleton-text">Clear Filter</button>
                                        </div>
                                    </caption> 
                                    
                                    <thead class="bg-gray-50">
                                        <tr>
                                            <th class="text-xs text-gray-500 tracking-wider">Report ID</th>
                                            <th class="text-xs text-gray-500 tracking-wider">Reporter Details</th>
                                            <th class="text-xs text-gray-500 tracking-wider">Incident Type</th>
                                            <th class="text-xs text-gray-500 tracking-wider">Description</th>
                                            <th class="text-xs text-gray-500 tracking-wider">Date & Time</th>
                                            <th class="text-xs text-gray-500 tracking-wider">Barangay</th>
                                            <th class="text-xs text-gray-500 tracking-wider">Status</th>
                                            <th class="text-xs text-gray-500 tracking-wider">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody class="text-sm">
                                        <?php
                                        // Prepare statement
                                        $sql = "SELECT report_id, latitude, longitude, description, baranggay, status, photo, date, time FROM reports ORDER BY report_id DESC";
                                        $stmt = $conn->prepare($sql);

                                        if ($stmt) {
                                            $stmt->execute();
                                            $result = $stmt->get_result();

                                            if ($result->num_rows > 0) {
                                                while($row = $result->fetch_assoc()) {
                                                    // Modified date output to include data-date attribute
                                                    // $date = new DateTime($row["date"]);
                                                    // $monthYear = $date->format('F Y'); // This will give "Month Year" format
                                                    // echo "<td class='!py-3 !px-4' data-month-year='" . $monthYear . "'>" . htmlspecialchars($row["date"], ENT_QUOTES, 'UTF-8') . "</td>";

                                                    echo "<tr class='hover:bg-gray-50'>";
                                                    echo "<td class='!py-3 !px-4'>" . htmlspecialchars($row["report_id"], ENT_QUOTES, 'UTF-8') . "</td>";
                                                    echo "<td class='!py-3 !px-4'>" . htmlspecialchars($row["description"], ENT_QUOTES, 'UTF-8') . "</td>";
                                                    echo "<td class='!py-3 !px-4'>" . date('M d, Y', strtotime($row["date"])) . "</td>";
                                                    echo "<td class='!py-3 !px-4'>" . htmlspecialchars($row["time"], ENT_QUOTES, 'UTF-8') . "</td>";
                                                    echo "<td class='!py-3 !px-4'>" . htmlspecialchars($row["baranggay"], ENT_QUOTES, 'UTF-8') . "</td>";
                                                    // echo "<td class='!py-3 !px-4'>" . htmlspecialchars($row["latitude"], ENT_QUOTES, 'UTF-8') .' - ' . htmlspecialchars($row["longitude"], ENT_QUOTES, 'UTF-8') . "</td>";
                                                    echo "<td class='!py-3 !px-4'>
                                                        <select class='cursor-pointer rounded-full px-2 py-0.5 text-sm " . 
                                                            ($row["status"] === 'Active' ? 'bg-red-100 text-red-800' : 
                                                            ($row["status"] === 'False' ? 'bg-amber-100 text-amber-800' : 
                                                            'bg-green-100 text-green-800')) . "'
                                                            onchange='updateStatus(" . (int)$row["report_id"] . ", this.value)'
                                                            data-report-id='" . (int)$row["report_id"] . "'>
                                                            <option class='bg-red-100 text-red-800' value='Active' " . 
                                                                ($row["status"] === 'Active' ? 'selected' : '') . ">Active</option>
                                                            <option class='bg-amber-100 text-amber-800' value='False' " . 
                                                                ($row["status"] === 'False' ? 'selected' : '') . ">False</option>
                                                            <option class='bg-green-100 text-green-800' value='Resolved' " . 
                                                                ($row["status"] === 'Resolved' ? 'selected' : '') . ">Resolved</option>
                                                        </select>
                                                    </td>";                                            
                                                    echo "<td class='!py-3 !px-4'>
                                                            <button class='text-blue-600 hover:text-blue-800' 
                                                                    onclick='viewReport(" . (int)$row["report_id"] . ")' 
                                                                    data-report-id='" . (int)$row["report_id"] . "'>
                                                                <i class='fas fa-eye'></i>
                                                            </button>
                                                            <button class='text-green-600 hover:text-green-800'
                                                                    onclick='viewImage(\"" . htmlspecialchars($row["photo"], ENT_QUOTES, 'UTF-8') . "\")'
                                                                    data-photo=\"" . htmlspecialchars($row["photo"], ENT_QUOTES, 'UTF-8') . "\">
                                                                <i class='fas fa-image'></i>
                                                            </button>
                                                        </td>";
                                                    echo "</tr>";
                                                }
                                            } else {
                                                echo "<tr><td colspan='5' class='text-center py-4'>No reports found</td></tr>";
                                            }
                                            $stmt->close();
                                        } else {
                                            echo "<tr><td colspan='5' class='text-center py-4 text-red-600'>Error preparing database query</td></tr>";
                                        }
                                        $conn->close();
                                        ?>
                                    </tbody>
                                </table>
                            </div>

                            <!-- Post-Incident Reports Table -->
                            <?php include ("post-incidents.php"); ?>
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </main>

    <!-- Create Post Incident Report Modal -->
    <div id="createReportModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
        <div class="relative top-10 mx-auto p-5 border w-11/12 max-w-lg shadow-lg rounded-2xl bg-white">
            <div class="flex flex-col items-start p-4">
                <div class="flex items-center w-full justify-between">
                    <h2 class="text-lg font-semibold text-gray-900">Create Post Incident Report</h2>
                    <button onclick="closeCreateReportModal()" class="text-gray-400 hover:text-gray-600">
                        <i class="fa-solid fa-times"></i>
                    </button>
                </div>
                
                <form id="createReportForm" method="POST" action="../php/reportings/incidents/save_incident.php" class="mt-6 w-full">
                    <!-- Incident Type & Link to Report -->
                    <div class="mb-4 flex gap-4">
                        <div class="w-1/2">
                            <label class="block text-sm font-medium text-gray-700 mb-1" for="incident_type">Incident Category <span class="text-red-500">*</span></label>
                            <select id="incident_type" name="incident_type" class="text-xs w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-400 focus:outline-none">
                                <option value="">Select Incident Category</option>
                                <option value="Earthquake">Earthquake</option>
                                <option value="Fire">Fire</option>
                                <option value="Flood">Flood</option>
                                <option value="Landslide">Landslide</option>
                                <option value="Vehicular Accident">Vehicular Accident</option>
                                <option value="Other">Other</option>
                            </select>
                            <input type="text" id="incident_type_other" name="incident_type_other" class="text-xs w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-400 focus:outline-none mt-2 hidden" placeholder="Please specify incident type">
                        </div>
                        <!-- Link to Report -->
                        <div class="w-1/2">
                            <div class="flex items-center justify-between">
                                <label class="block text-sm font-medium text-gray-700" for="report_id">
                                    Link to Report
                                </label>
                                <div class="group">
                                    <i class="fa-regular fa-circle-question text-gray-400 hover:text-gray-600 cursor-help"></i>
                                    <div class="hidden group-hover:block absolute z-10 w-48 bg-[#fffdfd] border border-[#d1d5db] text-gray-600 text-[10px] p-2 rounded-lg -translate-x-[168px] mt-1">
                                        Leave blank if not associated to a report.
                                        <div class="absolute -top-[1px] right-3 w-2 h-2 bg-[#fffdfd] border-t border-l border-[#d1d5db] -translate-y-1/2 rotate-45"></div>
                                    </div>
                                </div>
                            </div>
                            <select id="report_id" name="report_id" class="text-xs w-full px-[10px] py-[6px] border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-400 focus:outline-none">
                                <option value="">Select a resolved report</option>
                                <!-- Options will be populated via AJAX -->
                            </select>
                        </div>
                    </div>
    
                    <!-- Date & Time -->
                    <div class="mb-4 flex gap-4">
                        <div class="w-1/2">
                            <label class="block text-sm font-medium text-gray-700 mb-1" for="date">Date <span class="text-red-500">*</span></label>
                            <input type="date" id="date" name="date" class="text-xs w-full px-[10px] py-[6px] border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-400 focus:outline-none">
                        </div>
                        <div class="w-1/2">
                            <label class="block text-sm font-medium text-gray-700 mb-1" for="time">Time <span class="text-red-500">*</span></label>
                            <input type="time" id="time" name="time" class="text-xs w-full px-[10px] py-[6px] border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-400 focus:outline-none">
                        </div>
                    </div>
    
                    <!-- Latitude & Longitude -->
                    <div class="mb-4">
                        <div class="flex gap-4">
                            <div class="w-1/2">
                                <label for="latitude" class="block text-sm font-medium text-gray-700 mb-1">Latitude</label>
                                <input type="number" id="latitude" name="latitude" step="any" class="w-full text-xs px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-400" placeholder="Enter latitude">
                            </div>
                            <div class="w-1/2">
                                <label for="longitude" class="block text-sm font-medium text-gray-700 mb-1">Longitude</label>
                                <input type="number" id="longitude" name="longitude" step="any" class="w-full text-xs px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-400" placeholder="Enter longitude">
                            </div>
                        </div>
                        <!-- Map Selection Button -->
                        <button type="button" onclick="redirectToMapSelection()" class="w-full mt-2 px-4 py-2 text-sm bg-indigo-600 text-white rounded-md hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-400">
                            <i class="fas fa-map-marker-alt mr-2"></i>Select on Map
                        </button>
                    </div>
    
                    <!-- Location & Casualties -->
                    <div class="mb-4 flex gap-4">
                        <div class="w-1/2">
                            <label class="block text-sm font-medium text-gray-700 mb-1" for="location">
                                Location <span class="text-red-500">*</span>
                            </label>
                            <select id="location" name="location" class="text-xs w-full px-[10px] py-[6px] border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-400 focus:outline-none">
                                <option value="">Select Location</option>
                                <option value="Padre Garcia (Entire Municipality)">Padre Garcia (Entire Municipality)</option>                                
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
                        <div class="w-1/2">
                            <label class="block text-sm font-medium text-gray-700 mb-1" for="casualties">Casualties <span class="text-red-500">*</span></label>
                            <input type="number" id="casualties" name="casualties" min="0" class="text-xs w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-400 focus:outline-none" placeholder="Number of casualties">
                        </div>
                    </div>

                    <!-- Damage Assessment & Response Action Taken (NEW ROW) -->
                    <div class="mb-4 flex gap-4">
                        <div class="w-1/2">
                            <label class="block text-sm font-medium text-gray-700 mb-1" for="damage_assessment">
                                Damage Assessment <span class="text-red-500">*</span>
                            </label>
                            <textarea id="damage_assessment" name="damage_assessment" class="text-xs w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-400 focus:outline-none" placeholder="Describe damages..."></textarea>
                        </div>
                        <div class="w-1/2">
                            <label class="block text-sm font-medium text-gray-700 mb-1" for="action_taken">
                                Response Action Taken <span class="text-red-500">*</span>
                            </label>
                            <textarea id="action_taken" name="action_taken" class="text-xs w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-400 focus:outline-none" placeholder="Describe response actions..."></textarea>
                        </div>
                    </div>
    
                    <!-- Remarks -->
                    <div class="mb-6">
                        <label class="block text-sm font-medium text-gray-700 mb-1" for="remarks">Remarks <span class="text-red-500">*</span></label>
                        <textarea id="remarks" name="remarks" rows="3" class="text-xs w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-400 focus:outline-none" placeholder="Enter remarks..."></textarea>
                    </div>
    
                    <div class="flex justify-end gap-3">
                        <button type="button" onclick="closeCreateReportModal()" class="text-sm px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300">
                            Cancel
                        </button>
                        <button type="submit" id="submitReportBtn" class="text-sm px-4 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700">
                            Create Report
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Image Modal -->
    <div class="pswp" tabindex="-1" role="dialog" aria-hidden="true"></div>

<script src="../js/skeleton-loading.js"></script>

<!-- Driver.js Tour -->
<script>
    document.addEventListener('DOMContentLoaded', function() {
        let mainTour;
        let postIncidentsTour;
        const hasSeenMainTour = localStorage.getItem('hasSeenIncidentsTour');
        const hasSeenPostTour = localStorage.getItem('hasSeenPostIncidentsTour');
    
        // Initialize main tour for Reports tab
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
                        element: '#createReportBtn',
                        popover: {
                            title: '<i class="fa-solid fa-plus"></i> Create Post Incident Report',
                            description: 'Click here to create a new post-incident report. This opens a form for entering incident details.',
                            position: 'bottom'
                        }
                    },
                    {
                        element: '#reports_length',
                        popover: {
                            title: '<i class="fa-solid fa-list"></i> Entries',
                            description: 'Select how many entries to show per page in the incident reports table.',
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
                        element: '#reports_filter',
                        popover: {
                            title: '<i class="fa-solid fa-magnifying-glass"></i> Search',
                            description: 'Quickly search through incident reports using keywords.',
                            position: 'left'
                        }
                    },
                    {
                        element: '#content-report caption',
                        popover: {
                            title: '<i class="fa-solid fa-filter"></i> Filters',
                            description: 'Use these filters to narrow down the incident reports by date, barangay, or status.',
                            position: 'bottom'
                        }
                    },
                    {
                        element: '#reports',
                        popover: {
                            title: '<i class="fa-solid fa-table"></i> Incident Report Records',
                            description: 'This section shows all incident reports that have been submitted. Explore the table to check report details, timestamps, and who submitted them. For each incident, you can view it on the map or open its captured image.',
                            position: 'bottom'
                        }
                    },
                    {
                        element: '#reports_paginate',
                        popover: {
                            title: '<i class="fa-solid fa-arrow-right-arrow-left"></i> Pagination',
                            description: 'Use these controls to navigate through multiple pages of incident reports.',
                            position: 'top'
                        }
                    },
                    {
                        element: '#tab-incident',
                        popover: {
                            title: '<i class="fa-solid fa-layer-group"></i> Post-Incident Report Tab',
                            description: 'Switch to this tab to view post-incident reports which contain detailed assessments of resolved incidents including casualties, damage evaluations, and response actions taken.',
                            position: 'bottom'
                        }
                    },
                    {
                        popover: {
                            title: '<i class="fa-solid fa-circle-check"></i> Ready to Go!',
                            description: 'You are now familiar with the Incidents management page. Use the tabs to switch between report types and manage your data efficiently.',
                            position: 'center'
                        }
                    }
                ],
                onReset: () => {
                    localStorage.setItem('hasSeenIncidentsTour', 'true');
                },
                onDestroyed: () => {
                    localStorage.setItem('hasSeenIncidentsTour', 'true');
                }
            });
        }
    
        // Initialize post-incidents tour
        window.initPostIncidentsTour = function() {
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
                        element: '#p-incidents_length',
                        popover: {
                            title: '<i class="fa-solid fa-list"></i> Entries',
                            description: 'Control how many post-incident records to display per page.',
                            position: 'left'
                        }
                    },
                    {
                        element: '#content-incident .dt-buttons',
                        popover: {
                            title: '<i class="fa-solid fa-file-export"></i> Export Options',
                            description: 'Export post-incident reports in various formats like CSV, Excel, or PDF.',
                            position: 'left'
                        }
                    },
                    {
                        element: '#p-incidents_filter',
                        popover: {
                            title: '<i class="fa-solid fa-magnifying-glass"></i> Search',
                            description: 'Search through post-incident reports using any keywords.',
                            position: 'left'
                        }
                    },
                    {
                        element: '#content-incident caption',
                        popover: {
                            title: '<i class="fa-solid fa-filter"></i> Filters',
                            description: 'Filter post-incident reports by date range and barangay.',
                            position: 'bottom'
                        }
                    },
                    {
                        element: '#p-incidents',
                        popover: {
                            title: '<i class="fa-solid fa-table"></i> Post-Incident Reports',
                            description: 'Here you’ll find post-incident assessments with casualty data, locations, and remarks. For each report, you can edit the details, archive it, or quickly locate it on the map.',
                            position: 'bottom'
                        }
                    },
                    {
                        element: '#p-incidents_paginate',
                        popover: {
                            title: '<i class="fa-solid fa-arrow-right-arrow-left"></i> Page Navigation',
                            description: 'Navigate through multiple pages of post-incident reports.',
                            position: 'top'
                        }
                    }
                ],
                onReset: () => {
                    localStorage.setItem('hasSeenPostIncidentsTour', 'true');
                },
                onDestroyed: () => {
                    localStorage.setItem('hasSeenPostIncidentsTour', 'true');
                }
            });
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
            const isPostIncidentsTab = !document.getElementById('content-incident').classList.contains('hidden');
            const isReportsTab = !document.getElementById('content-report').classList.contains('hidden');
            
            if (isReportsTab) {
                mainTour = initMainTour();
                mainTour.drive();
            } else if (isPostIncidentsTab) {
                postIncidentsTour = window.initPostIncidentsTour();
                postIncidentsTour.drive();
            }
        });
    });
</script>

<!-- Updating Nav Link -->
<script>
    // Switch between main tabs (Report Records, Post-Incident Report)
    function switchMainTab(tab) {
        // Remove active styles from all main tab buttons
        document.querySelectorAll('.tab-btn').forEach(btn => {
            btn.classList.remove('text-indigo-600', 'border-indigo-500', 'active');
            btn.classList.add('text-gray-500', 'border-transparent');
        });

        // Hide all content sections
        document.getElementById('content-report').classList.add('hidden');
        document.getElementById('content-incident').classList.add('hidden');

        // Add active styles to the selected main tab
        const activeTab = document.getElementById('tab-' + tab);
        activeTab.classList.add('text-indigo-600', 'border-indigo-500', 'active');
        activeTab.classList.remove('text-gray-500', 'border-transparent');

        // Show the selected content
        if (tab === 'report') {
            document.getElementById('content-report').classList.remove('hidden');
        } else if (tab === 'incident') {
            document.getElementById('content-incident').classList.remove('hidden');
            
            // Check if post-incidents tour has been seen
            const hasSeenPostTour = localStorage.getItem('hasSeenPostIncidentsTour');
            
            // If not seen, initialize and start post-incidents tour
            if (!hasSeenPostTour) {
                setTimeout(() => {
                    postIncidentsTour = initPostIncidentsTour();
                    postIncidentsTour.drive();
                }, 300);
            }
        }
    }

    // Set default tab on page load
    document.addEventListener('DOMContentLoaded', function() {
        switchMainTab('report');
    });
</script>

<!-- DataTable Initialization Script -->
<script>    
    let table;
    $(document).ready(function () {
        table = new DataTable('#reports', {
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
                                columns: [0, 1, 2, 3, 4, 5, 6], // Exclude Actions column (index 6)
                                stripHtml: true,
                                header: true,
                                footer: false,
                            },
                            customize: function(csv) {
                                return csv.split('\n')
                                    .filter(line => !line.trim().startsWith('Incidents'))
                                    .filter(line => !line.includes('Filter by'))
                                    .join('\n');
                            }
                        },
                        {
                            extend: 'excel',
                            exportOptions: {
                                columns: [0, 1, 2, 3, 4, 5, 6],
                                stripHtml: true,
                                header: true,
                                footer: false,
                            },
                            customize: function(xlsx) {
                                var sheet = xlsx.xl.worksheets['sheet1.xml'];
                                $('row', sheet).each(function () {
                                    if ($(this).text().includes('Incidents') || $(this).text().includes('Filter by')) {
                                        $(this).remove();
                                    }
                                });
                            }
                        },
                        {
                            extend: 'print',
                            text: 'PDF',
                            exportOptions: {
                                columns: [0, 1, 2, 3, 4, 5, 6], // Exclude Actions column
                                stripHtml: true,
                                header: true,
                                footer: false,
                                format: {
                                    body: function(data, row, column, node) {
                                        if (column === 6) {
                                            const select = $(node).find('select');
                                            return select.length ? select.val() : data;
                                        }
                                        return data;
                                    },
                                    header: function(data, columnIdx) {
                                        return columnIdx === 6 ? 'Status' : data;
                                    }
                                }
                            },
                            customize: function(win) {
                                // Remove filter UI and caption
                                $(win.document.body).find('caption').remove();
                                $(win.document.body).find('*').filter(function () {
                                    return $(this).text().trim() === 'Incidents';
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
                                            .scrollable-cell {
                                                max-height: none !important;
                                                overflow: visible !important;
                                                white-space: pre-wrap !important;
                                            }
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
            "columnDefs": [
                {
                    "defaultContent": "-",
                    "targets": "_all"
                },
                { "orderable": false, "targets": [1, 3, 4, 6] },
                {
                    targets: -1, // Target the actions column (last column)
                    className: 'text-center',
                }
            ],
            data: [],
            order: [[0, 'desc']],
            columns: [
                { title: "<span class='skeleton-text'>Report ID</span>" },
                { title: "<span class='skeleton-text'>Reporter Details</span>" },
                { title: "<span class='skeleton-text'>Incident Type</span>" },
                { title: "<span class='skeleton-text'>Description</span>" },
                { 
                    title: "<span class='skeleton-text'>Date & Time</span>",
                    render: function(data, type, row) {
                        if (type === 'sort' || type === 'type') {
                            let d = moment(data, 'MMM DD, YYYY hh:mm A', true);
                            if (!d.isValid()) {
                                // Try without AM/PM
                                d = moment(data, 'MMM DD, YYYY HH:mm', true);
                            }
                            if (d.isValid()) return d.format('YYYY-MM-DD HH:mm');
                            return data;
                        }
                        if (data) {
                            // Display as "Aug 14, 2025 01:45 PM"
                            let d = moment(data, ['MMM DD, YYYY hh:mm A', 'MMM DD, YYYY HH:mm'], true);
                            if (d.isValid()) return d.format('MMM DD, YYYY hh:mm A');
                            return data;
                        }
                        return '';
                    }
                }, 
                { title: "<span class='skeleton-text'>Barangay</span>" },
                { 
                    title: "<span class='skeleton-text'>Status</span>",
                    render: function(data, type, row) {
                        if (type === 'display') {
                            return data; // Show the dropdown as usual
                        }
                        // For filtering/sorting, extract the selected value from the HTML
                        const tempDiv = document.createElement('div');
                        tempDiv.innerHTML = data;
                        const select = tempDiv.querySelector('select');
                        return select ? select.value : '';
                    }
                },
                { title: "<span class='skeleton-text'>Actions</span>", orderable: false },
            ],
            initComplete: function() {
                if (typeof removeSkeleton === 'function') removeSkeleton();
            },
            drawCallback: function() {
                if (typeof removeSkeleton === 'function') removeSkeleton();
            },
        });

        // Add skeletons
        setTimeout(function() {
            $('.dataTables_length label').addClass('skeleton-text');
            $('.dataTables_length select').addClass('skeleton-text');
            $('.dt-buttons span').addClass('skeleton-text');
            $('div.dataTables_filter input[type="search"]').addClass('skeleton-text');
            $('div.dataTables_info').addClass('skeleton-text');
        }, 10);

        // Barangay filter logic
        $('#barangay-filter').on('change', function () {
            var val = $(this).val();
            if (typeof table !== 'undefined') {
                table.column(5).search(val ? '^' + $.fn.dataTable.util.escapeRegex(val) + '$' : '', true, false).draw();
            }
        });

        $('#incident-type-filter').on('change', function () {
            var val = $(this).val();
            if (val) {
                table.column(2).search(val, true, false).draw();
            } else {
                table.column(2).search('', true, false).draw();
            }
        });

        // Status filter logic
        $('#status-filter').on('change', function () {
            var val = $(this).val();
            if (typeof table !== 'undefined') {
                table.column(6).search(val ? '^' + $.fn.dataTable.util.escapeRegex(val) + '$' : '', true, false).draw();
            }
        });

        // Fix search functionality for Report Records
        setTimeout(function() {
            // Use a more direct approach to completely rebuild the search box without the "Search:" text
            $('#content-report .dataTables_filter').each(function() {
                // Extract the input element
                var $input = $(this).find('input[type="search"]');
                
                // Save the original event handlers before modifying
                var inputEvents = $._data($input[0], "events");
                
                // Save input's attributes and styling
                var placeholder = 'Search here...';
                var classes = 'px-3 py-2 rounded-lg border border-gray-300 focus:outline-none focus:ring-2 focus:ring-indigo-400';
                var width = '220px';
                
                // Clear the filter div and add back just the input (without the label containing "Search:")
                $(this).empty().append($input);
                
                // Apply styling to the input
                $input.attr('placeholder', placeholder);
                $input.addClass(classes);
                $input.css('width', width);
                
                // Ensure search functionality works by manually binding to the input event
                $input.off('keyup search input').on('keyup search input', function() {
                    table.search(this.value).draw();
                });
            });
        }, 400);

        // Remove any duplicate search boxes
        setTimeout(function() {
            $('#content-report .dataTables_filter:gt(0)').remove();
        }, 500);
    });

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

    let lastTableReportsToken = '';

    function escapeHtml(str) {
        if (str === null || str === undefined) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function escapeJs(str) {
        if (str === null || str === undefined) return '';
        return String(str)
            .replace(/\\/g, '\\\\')
            .replace(/'/g, "\\'")
            .replace(/"/g, '\\"');
    }

    let resolvedReportIds = [];
    
    function fetchResolvedReportIds() {
        return fetch('../php/reportings/incidents/fetch_resolved_reports.php')
            .then(res => res.json())
            .then(data => {
                resolvedReportIds = (data.reports || []).map(r => Number(r.report_id));
                return resolvedReportIds;
            });
    }

    function updateFollowUpButtons(resolvedReportIds) {
        $('#reports tbody tr').each(function() {
            const $row = $(this);
            const reportId = Number($row.find('td').eq(0).text());
            const status = $row.find('select[data-report-id]').val();
    
            // Find the action menu dropdown
            const $dropdown = $row.find('.action-menu-dropdown');
            if ($dropdown.length === 0) return;
    
            // Remove any existing follow-up button
            $dropdown.find('.create-followup-btn').remove();
    
            // Only add if status is Resolved and report is in resolvedReportIds
            if (status === 'Resolved' && resolvedReportIds.includes(reportId)) {
                // Insert before the archive button
                const $archiveBtn = $dropdown.find('.fa-archive').closest('button');
                const $btn = $(`
                    <button class="create-followup-btn w-full text-left px-4 py-2 text-gray-700 hover:bg-gray-100 text-[13px] flex items-center gap-2" onclick="openCreatePostIncidentForReport(${reportId})">
                        <i class="fas fa-file-circle-plus w-3 mr-3"></i> Create Follow-up Report
                    </button>
                `);
                $archiveBtn.before($btn);
            }
        });
    }

    // Realtime data fetching and table update
    function fetchAndUpdateTable() {
        fetch('../php/reportings/fetch_all_reports.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ token: lastTableReportsToken })
        })
            .then((response) => {
                if (!response.ok) throw new Error("Network response was not ok");
                return response.json();
            })
            .then(data => {
                console.log('Fetched reports:', data.cache_status);
                if (data.token && data.token !== lastTableReportsToken) {
                    lastTableReportsToken = data.token;
                    const currentPage = table.page();

                    const openDropdowns = {};
                    table.$('select').each(function () {
                        if (document.activeElement === this) {
                            openDropdowns[$(this).data('report-id')] = true;
                        }
                    });

                    const currentData = table.data().toArray();
                    let hasChanges = currentData.length !== data.length;

                    if (!hasChanges) {
                        data.reports.forEach((report, index) => {
                            const current = currentData[index];
                            if (current && (
                                current[0] !== report.report_id ||
                                current[1] !== report.reporter_name + '<br><span class="text-sm text-gray-500">' + report.reporter_contact + '</span>' ||
                                current[2] !== report.incident_type ||
                                current[3] !== report.description ||
                                current[6] !== report.baranggay ||
                                (current[7].includes('Active') !== (report.status === 'Active')) ||
                                (current[7].includes('False') !== (report.status === 'False')) ||
                                (current[7].includes('Resolved') !== (report.status === 'Resolved'))
                            )) {
                                hasChanges = true;
                            }
                        });
                    }

                    function getReporterDetails(report) {
                        // Registered user report
                        if (
                            report.reporter_user_id && report.user_id &&
                            (!report.reporter_name || report.reporter_name.trim() === '') &&
                            (!report.reporter_contact || report.reporter_contact.trim() === '')
                        ) {
                            return `<span>${escapeHtml(report.user_first_name || '')} ${escapeHtml(report.user_last_name || '')} - ${escapeHtml(report.user_contact || '')}</span> (<span style="color:#666;font-style:italic;">Registered User Report</span>)`;
                        }
                        // Guest report
                        if (
                            (!report.reporter_user_id || report.reporter_user_id === '') &&
                            (!report.user_id || report.user_id === '') &&
                            report.reporter_name && report.reporter_contact
                        ) {
                            return `<span>${escapeHtml(report.reporter_name)} - ${escapeHtml(report.reporter_contact)}</span> (<span style="color:#666;font-style:italic;">Guest Report</span>)`;
                        }
                        // Archived user
                        if (
                            report.archived_user_id &&
                            (!report.user_id || report.user_id === '') &&
                            (!report.reporter_name || report.reporter_name.trim() === '') &&
                            (!report.reporter_contact || report.reporter_contact.trim() === '')
                        ) {
                            return `<span>Reporter account archived</span>`;
                        }
                        // Deleted user
                        if (
                            (!report.reporter_user_id || report.reporter_user_id === '') &&
                            (!report.user_id || report.user_id === '') &&
                            (!report.archived_user_id || report.archived_user_id === '') &&
                            (!report.reporter_name || report.reporter_name.trim() === '') &&
                            (!report.reporter_contact || report.reporter_contact.trim() === '')
                        ) {
                            return `<span>Reporter account deleted</span>`;
                        }
                        // Legacy/empty
                        return `<span>Unknown reporter (legacy report)</span>`;
                    }

                    if (hasChanges && Object.keys(openDropdowns).length === 0) {
                        table.clear();
                        data.reports.forEach(report => {
                            table.row.add([
                                report.report_id,
                                getReporterDetails(report),
                                escapeHtml(report.incident_type) || '<span>Not specified</span>',
                                `<div class="scrollable-cell">${escapeHtml(report.description)}</div>`,
                                report.date
                                    ? (new Date(report.date).toLocaleDateString('en-US', { month: 'short', day: '2-digit', year: 'numeric' }) + ' ' + (report.time || ''))
                                    : '',
                                escapeHtml(report.baranggay),
                                // `${report.latitude} - ${report.longitude}`,
                                `<select class='cursor-pointer rounded-full px-2 py-0.5 text-sm ${
                                    report.status === 'Active' ? 'bg-red-100 text-red-800' : 
                                    (report.status === 'False' ? 'bg-amber-100 text-amber-800' : 
                                    'bg-green-100 text-green-800')}'
                                    onchange='updateStatus(${report.report_id}, this.value)'
                                    data-report-id='${report.report_id}'>
                                    <option class='bg-red-100 text-red-800' value='Active' ${report.status === 'Active' ? 'selected' : ''}>Active</option>
                                    <option class='bg-amber-100 text-amber-800' value='False' ${report.status === 'False' ? 'selected' : ''}>False</option>
                                    <option class='bg-green-100 text-green-800' value='Resolved' ${report.status === 'Resolved' ? 'selected' : ''}>Resolved</option>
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
                                        <button class="w-full text-left px-4 py-2 text-gray-700 hover:bg-gray-100 text-[13px] flex items-center gap-2" onclick='viewReport(${report.report_id})'>
                                            <i class='fas fa-eye w-3 mr-3'></i>View in Map
                                        </button>
                                        <button class="w-full text-left px-4 py-2 text-gray-700 hover:bg-gray-100 text-[13px] flex items-center gap-2" onclick='viewImage("${escapeJs(report.photo)}")'
                                            data-photo="${escapeHtml(report.photo)}">
                                            <i class='fas fa-image w-3 mr-3'></i>View Image
                                        </button>
                                        <div class="border-t my-1"></div>
                                        <button class="w-full text-left px-4 py-2 text-red-600 hover:bg-gray-100 text-[13px] flex items-center gap-2" onclick="archiveReport(${report.report_id})">
                                            <i class="fas fa-archive w-3 mr-3"></i> Archive
                                        </button>
                                    </div>
                                </div>`
                                // `<div class="flex items-center justify-center space-x-2">
                                //     <button class='text-blue-600 hover:text-blue-800' 
                                //             onclick='viewReport(${report.report_id})' 
                                //             title='View'>
                                //         <i class='fas fa-eye'></i>
                                //     </button>
                                //     <span class="text-gray-300">|</span>
                                //     <button class='text-green-600 hover:text-green-800'
                                //             onclick='viewImage("${escapeJs(report.photo)}")'
                                //             data-photo="${escapeHtml(report.photo)}"
                                //             title='View Image'>
                                //         <i class='fas fa-image'></i>
                                //     </button>
                                // </div>`
                            ]);
                        });

                        let incidentTypes = new Set();
                        data.reports.forEach(report => {
                            if (report.incident_type) {
                                incidentTypes.add(report.incident_type);
                            }
                        });

                        // Populate the incident type filter dropdown
                        const $typeFilter = $('#incident-type-filter');
                        const currentVal = $typeFilter.val();
                        
                        // Clear and add default option
                        $typeFilter.empty().append('<option value="">All Incident Types</option>');
                        
                        // Sort incident types alphabetically and add them
                        Array.from(incidentTypes).sort((a, b) => 
                            a.toLowerCase().localeCompare(b.toLowerCase())
                        ).forEach(type => {
                            $typeFilter.append(`<option value="${escapeHtml(type)}">${escapeHtml(type)}</option>`);
                        });
                        
                        // Restore previous selection if it exists
                        $typeFilter.val(currentVal);

                        table.draw(false);
                        fetchResolvedReportIds().then(updateFollowUpButtons);
                        table.page(currentPage).draw('page');
                    }
                    
                }
                // Re-trigger after processing
                setTimeout(fetchAndUpdateTable, 2000);
            })
            .catch(error => {
                console.error('Error:', error);
                setTimeout(fetchAndUpdateTable, 3000); // Retry on error
            });
    }

    // Start long polling
    $(document).ready(function () {
        fetchAndUpdateTable();
    });

    function archiveReport(reportId) {
        Swal.fire({
            title: 'Are you sure?',
            text: "This report will be moved to archives. You can restore it later.",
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
                formData.append('report_id', reportId);
    
                fetch('../php/reportings/archive/archive_report.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Archived!',
                            text: 'The report has been moved to archives.',
                            confirmButtonColor: '#52b855',
                            timer: 1000
                        });
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: data.message || 'Failed to archive report',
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
                        text: 'An error occurred while archiving the report',
                        confirmButtonColor: '#d32f2f',
                        timer: 1000
                    });
                });
            }
        });
    }

    $(document).ready(function () {
        // Extract the input from the label
        const $label = $('div.dataTables_filter label');
        const $input = $label.find('input');

        // Append input outside of label and remove label
        $label.parent().append($input);
        $label.remove();

        // Set placeholder text
        $input.attr('placeholder', 'Search here...');
    });
</script>

<!-- Filters -->
<script>
    $(document).ready(function() {
        // --- Date Range Filtering for DataTables ---
        let dateRange = null;

        // Initialize daterangepicker
        $('#incident-date-range').daterangepicker({
            autoUpdateInput: false,
            locale: { cancelLabel: 'Clear' },
            opens: 'center',
            showDropdowns: true,
            minYear: 2000,
            maxYear: parseInt(moment().format('YYYY'),10),
            linkedCalendars: false,
            alwaysShowCalendars: true,
            showCustomRangeLabel: true,
            ranges: {
                'Today': [moment(), moment()],
                'Yesterday': [moment().subtract(1, 'days'), moment().subtract(1, 'days')],
                'Last 7 Days': [moment().subtract(6, 'days'), moment()],
                'Last 30 Days': [moment().subtract(29, 'days'), moment()],
                'This Month': [moment().startOf('month'), moment().endOf('month')],
                'Last Month': [moment().subtract(1, 'month').startOf('month'), moment().subtract(1, 'month').endOf('month')]
            },
            parentEl: "body",
            showWeekNumbers: true,
            showISOWeekNumbers: true,
            numberOfMonths: 4
        });

        // Apply filter on date range selection
        $('#incident-date-range').on('apply.daterangepicker', function(ev, picker) {
            dateRange = {
                start: picker.startDate.startOf('day'),
                end: picker.endDate.endOf('day')
            };
            $(this).val(dateRange.start.format('YYYY-MM-DD') + ' to ' + dateRange.end.format('YYYY-MM-DD'));
            $('#clear-date-range').removeClass('hidden');
            if (typeof table !== 'undefined') table.draw();
        });

        // Custom filter for DataTables
        $.fn.dataTable.ext.search.push(function incidentDateRangeFilter(settings, data, dataIndex) {
            if (!settings.nTable || settings.nTable.id !== 'reports') return true;
            if (!dateRange) return true;
        
            // Date & Time column index (update if needed)
            var dateTimeStr = data[4];
            // Extract date part (e.g., "Aug 14, 2025 02:30 PM" -> "Aug 14, 2025")
            var datePart = dateTimeStr.split(' ')[0] + ' ' + dateTimeStr.split(' ')[1] + ' ' + dateTimeStr.split(' ')[2];
            var d = moment(datePart, 'MMM DD, YYYY', true);
            if (!d.isValid()) return false;
        
            return d.isBetween(dateRange.start, dateRange.end, null, '[]');
        });

        // Clear filter
        $('#incident-date-range, #clear-date-range').on('cancel.daterangepicker click', function(ev) {
            $('#incident-date-range').val('');
            $('#clear-date-range').addClass('hidden');
            dateRange = null;
            if (typeof table !== 'undefined') table.draw();
        });

        // Clear all filters button logic
        $('#clear-all-filters').on('click', function() {
            // Reset date range
            $('#incident-date-range').val('');
            $('#clear-date-range').addClass('hidden');
            dateRange = null;

            // Reset barangay and status filters
            $('#barangay-filter').val('');
            $('#incident-type-filter').val('');
            $('#status-filter').val('');

            // Redraw DataTable with all filters cleared
            if (typeof table !== 'undefined') {
                table.column(2).search('', true, false);
                table.column(5).search('', true, false);
                table.column(6).search('', true, false);
                table.draw();
            }
        });

        // Re-apply filter after table is updated by polling
        // if (typeof fetchAndUpdateTable === 'function') {
        //     var originalFetchAndUpdateTable = fetchAndUpdateTable;
        //     fetchAndUpdateTable = function() {
        //         originalFetchAndUpdateTable();
        //         setTimeout(function() {
        //             if (typeof table !== 'undefined') table.draw();
        //         }, 100);
        //     };
        // }
    });
</script>

<!-- Map Location Selection Script -->
<script>
    // Function to store form data before redirecting
    function redirectToMapSelection() {
        const form = document.getElementById('createReportForm');
        const formData = {};
        const formElements = form.elements;
        
        // Get the incident_id if it exists (for edit mode)
        const incidentId = document.getElementById('incident_id')?.value;
        
        // Store the original linked report ID if we're editing
        if (incidentId) {
            const originalLinkedReportId = document.getElementById('report_id').getAttribute('data-original-report-id');
            sessionStorage.setItem('originalLinkedReportId', originalLinkedReportId);
        }
        
        for (let i = 0; i < formElements.length; i++) {
            const element = formElements[i];
            if (element.name) {
                formData[element.name] = element.value;
            }
        }

        // Also store the incident_type_other value if visible
        formData['incident_type_other'] = document.getElementById('incident_type_other').value;
        
        sessionStorage.setItem('tempFormData', JSON.stringify(formData));
        sessionStorage.setItem('startingLocationSelect', 'true');
        sessionStorage.setItem('isEditing', incidentId ? 'true' : 'false');
        
        // Include edit parameter if we're editing
        const returnUrl = incidentId ? 
            `incident_map.php?mode=location_select&edit=${incidentId}` : 
            'incident_map.php?mode=location_select';
        
        window.location.href = returnUrl;
    }

    // Function to restore form data when returning from map
    document.addEventListener('DOMContentLoaded', function() {
        const urlParams = new URLSearchParams(window.location.search);
        if (urlParams.get('return') === 'location_select') {
            const selectedLocation = JSON.parse(sessionStorage.getItem('selectedLocation'));
            const storedFormData = JSON.parse(sessionStorage.getItem('tempFormData'));
            const isEditing = sessionStorage.getItem('isEditing') === 'true';
            const originalLinkedReportId = sessionStorage.getItem('originalLinkedReportId');
    
            if (selectedLocation && storedFormData) {
                openCreateReportModal(isEditing);
    
                const form = document.getElementById('createReportForm');
                Object.keys(storedFormData).forEach(key => {
                    const input = form.querySelector(`[name="${key}"]`);
                    if (input && key !== 'report_id') {  // Skip report_id as we'll handle it separately
                        input.value = storedFormData[key];
                    }
                });
    
                // Restore incident_id for editing
                if (isEditing && storedFormData.incident_id) {
                    let hiddenIdInput = document.getElementById('incident_id');
                    if (!hiddenIdInput) {
                        hiddenIdInput = document.createElement('input');
                        hiddenIdInput.type = 'hidden';
                        hiddenIdInput.id = 'incident_id';
                        hiddenIdInput.name = 'incident_id';
                        form.appendChild(hiddenIdInput);
                    }
                    hiddenIdInput.value = storedFormData.incident_id;
                }
    
                // Set the coordinates
                document.getElementById('latitude').value = selectedLocation.lat;
                document.getElementById('longitude').value = selectedLocation.lng;

                // Restore incident_type and show/hide "Other" input
                if (storedFormData.incident_type === 'Other') {
                    $('#incident_type').val('Other').trigger('change');
                    $('#incident_type_other').val(storedFormData.incident_type_other).removeClass('hidden');
                } else {
                    $('#incident_type').val(storedFormData.incident_type).trigger('change');
                    $('#incident_type_other').addClass('hidden').val('');
                }
    
                // Populate the reports dropdown and restore the selected value
                populateResolvedReports(originalLinkedReportId).then(() => {
                    const reportSelect = document.getElementById('report_id');
                    reportSelect.value = storedFormData.report_id || "";
                });
    
                // Clean up storage
                sessionStorage.removeItem('selectedLocation');
                sessionStorage.removeItem('tempFormData');
                sessionStorage.removeItem('isEditing');
                sessionStorage.removeItem('originalLinkedReportId');
            }
    
            // Remove the query string from the URL (no reload)
            if (window.history.replaceState) {
                window.history.replaceState({}, document.title, window.location.pathname);
            }
        }
    });
</script>

<!-- Realtime status updates through polling -->
<script>
    function updateStatus(reportId, newStatus) {
        const formData = new FormData();
        formData.append('report_id', reportId);
        formData.append('status', newStatus);

        fetch('../php/reportings/update_status.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const select = document.querySelector(`select[data-report-id="${reportId}"]`);
                select.className = 'cursor-pointer rounded-full px-2 py-0.5 text-sm ' + 
                    (newStatus === 'Active' ? 'bg-red-100 text-red-800' : 
                    (newStatus === 'False' ? 'bg-amber-100 text-amber-800' : 
                    'bg-green-100 text-green-800'));

                if (data.archived && data.archive_message) {
                    Swal.fire({
                        icon: 'info',
                        title: 'Report Archived',
                        text: data.archive_message,
                        confirmButtonColor: "#52b855",
                    });
                } else {
                    Swal.fire({
                        icon: 'success',
                        title: 'Status Updated',
                        text: 'The report status has been updated successfully!',
                        confirmButtonColor: "#52b855",
                        timer: 1000
                    });
                }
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

    // let lastReportStatusToken = '';
    
    // function checkStatusUpdates() {
    //     fetch(`../php/reportings/get_status.php?token=${encodeURIComponent(lastReportStatusToken)}`)
    //         .then(response => response.json())
    //         .then(data => {
    //             // Update token if provided
    //             if (data.token) {
    //                 lastReportStatusToken = data.token;
    //             }
    
    //             // Update statuses if we have new data
    //             if (data.statuses && Array.isArray(data.statuses)) {
    //                 data.statuses.forEach(status => {
    //                     const select = document.querySelector(`select[data-report-id="${status.report_id}"]`);
    //                     if (select && select.value !== status.status && document.activeElement !== select) {
    //                         // Update select value
    //                         select.value = status.status;
                            
    //                         // Update select styling
    //                         select.className = 'cursor-pointer rounded-full px-2 py-0.5 text-sm ' + 
    //                             (status.status === 'Active' ? 'bg-red-100 text-red-800' : 
    //                             (status.status === 'False' ? 'bg-amber-100 text-amber-800' : 
    //                             'bg-green-100 text-green-800'));
    //                     }
    //                 });
    //             }
    
    //             // Immediately call again for long polling
    //             checkStatusUpdates();
    //         })
    //         .catch(error => {
    //             console.error('Error fetching status updates:', error);
    //             // On error, wait 3 seconds before retrying
    //             setTimeout(checkStatusUpdates, 3000);
    //         });
    // }
    
    // // Start the status updates when the document is ready
    // document.addEventListener('DOMContentLoaded', function() {
    //     checkStatusUpdates();
    // });
</script>

<!-- Viewing of Report on the Map -->
<script>
    function viewReport(reportId) {
        // Simply redirect to incident_map.php with the report ID as a parameter
        window.location.href = `incident_map.php?highlight=${reportId}`;
    }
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

<!-- Create Post Incident Report Modal Script -->
<script>
    function openCreatePostIncidentForReport(reportId) {
        openCreateReportModal(false);
        setTimeout(function() {
            populateResolvedReports(reportId).then(() => {
                document.getElementById('report_id').value = reportId;
            });
        }, 200);
    }

    // Function to open the create report modal
    function openCreateReportModal(isEdit = false) {
        const modal = document.getElementById('createReportModal');
        modal.classList.remove('hidden');
        
        // Only reset the form if it's a new incident (not editing)
        if (isEdit) {
            document.querySelector('#createReportModal h2').textContent = 'Edit Incident Report';
            document.getElementById('submitReportBtn').textContent = 'Update Report';
        } else {
            document.getElementById('createReportForm').reset();
            document.querySelector('#createReportModal h2').textContent = 'Create Post Incident Report';
            document.getElementById('submitReportBtn').textContent = 'Create Report';
            // Always hide and clear the "Other" input when creating a new report
            $('#incident_type_other').addClass('hidden').val('');
        }
    
        // Populate resolved reports when modal opens
        populateResolvedReports();
    
        // Reset validation
        if (window.createReportValidator) {
            window.createReportValidator.resetForm();
            $('#createReportForm .error').removeClass('error').hide();
            $('#createReportForm input, #createReportForm textarea')
                .removeClass('border-red-500 ring-2 ring-red-200 focus:outline-red-600 outline-red-300')
                .addClass('border-gray-300 focus:ring-indigo-400 focus:outline-none');
        }
    }

    // Function to close the create report modal
    function closeCreateReportModal() {
        const modal = document.getElementById('createReportModal');
        modal.classList.add('hidden');
        
        // Reset form and validation
        document.getElementById('createReportForm').reset();
        
        // Reset modal title and submit button text back to creation state
        document.querySelector('#createReportModal h2').textContent = 'Create Post Incident Report';
        document.getElementById('submitReportBtn').textContent = 'Create Report';
        
        // Remove the hidden incident_id input if it exists
        const hiddenIdInput = document.getElementById('incident_id');
        if (hiddenIdInput) {
            hiddenIdInput.remove();
        }
        
        // Reset validation if exists
        if (window.createReportValidator) {
            window.createReportValidator.resetForm();
            $('#createReportForm .error').removeClass('error').hide();
            $('#createReportForm input, #createReportForm textarea')
                .removeClass('border-red-500 ring-2 ring-red-200 focus:outline-red-600 outline-red-300')
                .addClass('border-gray-300 focus:ring-indigo-400 focus:outline-none');
        }

        // Clean the report_id dropdown so it doesn't keep old options
        const reportSelect = document.getElementById('report_id');
        if (reportSelect) {
            reportSelect.innerHTML = '<option value="">Select a resolved report</option>';
            reportSelect.removeAttribute('data-original-report-id');
        }
    }

    // Attach click listeners to the buttons
    $(document).ready(function() {
        // $('#createReportBtn').on('click', openCreateReportModal);
        $('#createReportBtn').on('click', function() {
            openCreateReportModal(false);
        });

        // Close modal when clicking outside
        $(document).mouseup(function(e) {
            const modal = $('#createReportModal');
            const modalContent = modal.find('.relative');
            
            if (!modalContent.is(e.target) && modalContent.has(e.target).length === 0) {
                closeCreateReportModal();
            }
        });

        // Close modal with Escape key
        $(document).keydown(function(e) {
            if (e.key === "Escape" && $('#createReportModal').is(':visible')) {
                closeCreateReportModal();
            }
        });

        $('#incident_type').on('change', function() {
            if ($(this).val() === 'Other') {
                $('#incident_type_other').removeClass('hidden').focus();
            } else {
                $('#incident_type_other').addClass('hidden').val('');
            }
        });

        // Initialize the validator for the create report form
        window.createReportValidator = $("#createReportForm").validate({
            rules: {
                incident_type: {
                    required: true,
                    // minlength: 2
                },
                incident_type_other: {
                    required: function(element) {
                        return $('#incident_type').val() === 'Other';
                    },
                    minlength: 2
                },
                date: {
                    required: true
                },
                time: {
                    required: true
                },
                latitude: {
                    number: true,
                    range: [-90, 90]
                },
                longitude: {
                    number: true,
                    range: [-180, 180]
                },
                location: {
                    required: true,
                    // minlength: 3
                },
                casualties: {
                    required: true,
                    min: 0,
                    digits: true
                },
                damage_assessment: {
                    required: true,
                    minlength: 10
                },
                action_taken: {
                    required: true,
                    minlength: 10
                },
                remarks: {
                    required: true,
                    minlength: 10
                },
                report_id: {
                    digits: true
                }
            },
            messages: {
                incident_type: {
                    required: "Please enter the incident type",
                    minlength: "Incident type must be at least 2 characters long"
                },
                incident_type_other: {
                    required: "Please specify the incident type",
                    minlength: "Incident type must be at least 2 characters"
                },
                date: {
                    required: "Please select a date"
                },
                time: {
                    required: "Please select a time"
                },
                latitude: {
                    number: "Please enter a valid number",
                    range: "Latitude must be between -90 and 90"
                },
                longitude: {
                    number: "Please enter a valid number",
                    range: "Longitude must be between -180 and 180"
                },
                location: {
                    required: "Please enter the location",
                    // minlength: "Location must be at least 3 characters long"
                },
                casualties: {
                    required: "Please enter the number of casualties",
                    min: "Casualties cannot be negative",
                    digits: "Please enter a valid number"
                },
                damage_assessment: {
                    required: "Please enter damage assessment",
                    minlength: "Damage assessment must be at least 10 characters long"
                },
                action_taken: {
                    required: "Please enter action taken",
                    minlength: "Action taken must be at least 10 characters long"
                },
                remarks: {
                    required: "Please enter remarks",
                    minlength: "Remarks must be at least 10 characters long"
                },
                report_id: {
                    digits: "Please enter a valid report ID"
                }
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
            }
        });
    });

    // Function to populate resolved reports in the select dropdown
    function populateResolvedReports(currentLinkedReportId = null) {
        return new Promise((resolve, reject) => {
            const reportSelect = document.getElementById('report_id');
            
            // Get both the current value and original report ID
            const currentValue = currentLinkedReportId || reportSelect.value;
            const originalReportId = reportSelect.getAttribute('data-original-report-id');
    
            fetch('../php/reportings/incidents/fetch_resolved_reports.php')
                .then(response => response.json())
                .then(data => {
                    // Always add the blank option first
                    reportSelect.innerHTML = '<option value="">Select a resolved report</option>';
    
                    // If we have a current linked report ID, make sure it's in the list
                    if (currentValue && currentValue !== "null" && !isNaN(currentValue)) {
                        const currentOption = document.createElement('option');
                        currentOption.value = currentValue;
                        currentOption.textContent = `Report #${currentValue}`;
                        reportSelect.appendChild(currentOption);
                        
                        // Store the original report ID as a data attribute if not already set
                        if (!originalReportId) {
                            reportSelect.setAttribute('data-original-report-id', currentValue);
                        }
                    }
    
                    // Add other resolved reports
                    if (data.success && data.reports) {
                        data.reports.forEach(report => {
                            // Only add if not already the current report
                            if (report.report_id != currentValue) {
                                const option = document.createElement('option');
                                option.value = report.report_id;
                                option.textContent = `Report #${report.report_id}`;
                                reportSelect.appendChild(option);
                            }
                        });
                    }
    
                    // Set the current value
                    reportSelect.value = (currentValue && currentValue !== "null" && !isNaN(currentValue)) ? currentValue : "";
                    
                    resolve();
                })
                .catch(error => {
                    console.error('Error fetching resolved reports:', error);
                    reject(error);
                });
        });
    }
    
    // Submit and receive feedback message
    document.getElementById("createReportForm").addEventListener("submit", function(e) {
        e.preventDefault();

        // Check if form is valid using jQuery Validate
        if (!$("#createReportForm").valid()) {
            Swal.fire({
                icon: 'error',
                title: 'Validation Error',
                text: 'Please fill in all required fields correctly.',
                // confirmButtonColor: '#d32f2f',
                showConfirmButton: false,
                timer: 1500
            });
            return false;
        }

        const form = e.target;
        const formData = new FormData(form);

        // If "Other" is selected, set incident_type to the custom value
        if ($('#incident_type').val() === 'Other') {
            const otherVal = $('#incident_type_other').val();
            // Set the value in the FormData so PHP receives it as incident_type
            formData.set('incident_type', otherVal);
        }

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
                    closeCreateReportModal();
                    // location.reload(); // Reload the page to reflect changes
                    fetchResolvedReportIds().then(() => {
                        updateFollowUpButtons(resolvedReportIds);
                    });
                });
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: data.message || 'Something went wrong.',
                    confirmButtonColor: '#d32f2f',
                    timer: 1000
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
            // Download button (existing)
            lightbox.pswp.ui.registerElement({
                name: 'download',
                order: 8,
                isButton: true,
                html: '<i class="fas fa-download"></i>',
                className: 'pswp__button--download',
                title: 'Download Image',
                onClick: (event, el) => {
                    let image = lightbox.pswp.currSlide.data.src;
                    // Add &download=1 to force download via PHP
                    if (image.indexOf('?') === -1) {
                        image += '?download=1';
                    } else {
                        image += '&download=1';
                    }
                    const filename = image.split('/').pop().split('?')[0].split('#')[0];
                    const link = document.createElement('a');
                    link.href = image;
                    link.download = filename || 'incident-image.jpg';
                    document.body.appendChild(link);
                    link.click();
                    document.body.removeChild(link);
                }
            });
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
            // Always zoom to the center of the viewport
            const center = {
                x: lightbox.pswp.viewportSize.x / 2,
                y: lightbox.pswp.viewportSize.y / 2
            };
            lightbox.pswp.zoomTo(level, center, 300);
            // Optionally update your zoom slider UI here
            if (typeof updateZoomSliderUI === 'function') {
                updateZoomSliderUI(level);
            }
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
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
    <title>Hazards</title>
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

    <!-- Driver.js -->
    <script src="https://cdn.jsdelivr.net/npm/driver.js@latest/dist/driver.js.iife.js"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/driver.js@latest/dist/driver.css"/>
    <!-- Date Range Picker CSS -->
    <link rel="stylesheet" type="text/css" href="https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.css" />
    <!-- Moment.js for daterangepicker -->
    <script src="https://cdn.jsdelivr.net/momentjs/latest/moment.min.js"></script>
    <!-- Date Range Picker JS -->
    <script src="https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.min.js"></script>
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
                            <p class="text-[21px] font-medium skeleton-text">Hazards</p>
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
            <section class="wrapper flex-1 p-6 overflow-y-auto text-[15px]">
                <div class="bg-white rounded-xl shadow-sm border p-4 sm:p-6 mb-6 w-full">
                    <div class="overflow-x-auto -mx-4 sm:mx-0">
                        <div class="inline-block min-w-full align-middle">
                            <table id="hazards" class="!min-w-full !divide-y !divide-gray-300">
                                <caption style="caption-side: top; text-align: left;">
                                    <div class="flex flex-row flex-wrap items-center mb-2 gap-2">
                                        <span class="text-[13.6px] text-[#4b5563] ml-1 skeleton-text">Filter by</span>
                                        <input type="text" id="hazard-date-range" class="w-[150px] sm:w-[170px] px-3 py-2 rounded-lg border border-gray-300 focus:outline-none focus:ring-2 focus:ring-indigo-400 text-sm skeleton-text" placeholder="Date range..." readonly />
                                        <button id="clear-date-range" class="px-3 py-2 rounded-lg bg-gray-200 text-gray-700 text-xs font-semibold hover:bg-gray-300 hidden skeleton-text">Clear</button>
                                        <select id="hazard-type-filter" class="w-[150px] sm:w-[170px] px-3 py-2 rounded-lg border border-gray-300 text-[13.6px] text-[#4b5563] skeleton-text">
                                            <option value="">All Hazard Types</option>
                                        </select>
                                        <select id="status-filter-hazard" class="w-[120px] sm:w-[140px] px-3 py-2 rounded-lg border border-gray-300 text-[13.6px] text-[#4b5563] skeleton-text">
                                            <option value="">All Status</option>
                                            <option value="Active">Active</option>
                                            <option value="Resolved">Resolved</option>
                                        </select>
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
                                        <button id="clear-all-filters-hazard" class="ml-auto px-4 py-2 rounded-lg bg-indigo-600 text-white text-xs font-semibold hover:bg-indigo-700 transition-all skeleton-text">Clear Filter</button>
                                    </div>
                                </caption>

                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="text-left text-xs text-gray-500 uppercase tracking-wider" style="max-width: 30px !important;">Hazard ID</th>
                                        <th class="text-left text-xs text-gray-500 uppercase tracking-wider">Hazard Type</th>
                                        <th class="text-left text-xs text-gray-500 uppercase tracking-wider">Description</th>
                                        <th class="text-left text-xs text-gray-500 uppercase tracking-wider">Status</th>
                                        <th class="text-left text-xs text-gray-500 uppercase tracking-wider">Location/s</th>
                                        <th class="text-left text-xs text-gray-500 uppercase tracking-wider">Date Created</th>
                                        <th class="text-left text-xs text-gray-500 uppercase tracking-wider">Actions</th>
                                    </tr>
                                </thead>
                                <tbody class="text-sm">
                                    <?php
                                    // Prepare statement
                                    $sql = "SELECT h.hazard_id, h.hazard_type, h.description, h.status, h.location, h.date_created,
                                            GROUP_CONCAT(b.barangay_name ORDER BY b.barangay_name ASC SEPARATOR ', ') as affected_barangays
                                            FROM hazards h
                                            LEFT JOIN hazard_barangay hb ON h.hazard_id = hb.hazard_id 
                                            LEFT JOIN barangays b ON hb.barangay_id = b.barangay_id
                                            GROUP BY h.hazard_id";                                    
                                            $stmt = $conn->prepare($sql);

                                    if ($stmt) {
                                        $stmt->execute();
                                        $result = $stmt->get_result();

                                        if ($result->num_rows > 0) {
                                            while($row = $result->fetch_assoc()) {
                                                // Define hazard type colors
                                                $hazardTypeClass = '';
                                                switch(strtolower($row["hazard_type"])) {
                                                    case 'fire':
                                                        $hazardTypeClass = 'bg-red-100 text-red-800';
                                                        break;
                                                    case 'flood':
                                                        $hazardTypeClass = 'bg-blue-100 text-blue-800';
                                                        break;
                                                    case 'earthquake':
                                                        $hazardTypeClass = 'bg-yellow-100 text-yellow-800';
                                                        break;
                                                    case 'landslide':
                                                        $hazardTypeClass = 'bg-[#E4DCCF] text-[#a52a2a]';
                                                        break;
                                                    case 'accident prone':
                                                        $hazardTypeClass = 'bg-[#ffc5a366] text-[#ff6106]';
                                                        break;
                                                    default:
                                                        $hazardTypeClass = 'bg-gray-100 text-gray-800';
                                                }

                                                // Define status colors
                                                $statusClass = $row["status"] === 'Active' ? 'bg-red-100 text-red-800' : 'bg-green-100 text-green-800';

                                                echo "<tr class='hover:bg-gray-50'>";
                                                echo "<td class='py-4'>" . htmlspecialchars($row["hazard_id"], ENT_QUOTES, 'UTF-8') . "</td>";
                                                echo "<td class='py-4'><span class='px-3 py-0.5 rounded-full {$hazardTypeClass}'>" 
                                                    . htmlspecialchars($row["hazard_type"], ENT_QUOTES, 'UTF-8') . "</span></td>";
                                                echo "<td class='py-4'>" . htmlspecialchars($row["description"], ENT_QUOTES, 'UTF-8') . "</td>";
                                                echo "<td class='py-4'>
                                                    <select class='cursor-pointer rounded-full px-2 py-0.5 text-sm " . 
                                                        ($row["status"] === 'Active' ? 'bg-red-100 text-red-800' : 'bg-green-100 text-green-800') . "'
                                                        onchange='updateStatus(" . (int)$row["hazard_id"] . ", this.value)'
                                                        data-hazard-id='" . (int)$row["hazard_id"] . "'>
                                                        <option class='bg-red-100 text-red-800' value='Active' " . 
                                                            ($row["status"] === 'Active' ? 'selected' : '') . ">Active</option>
                                                        <option class='bg-green-100 text-green-800' value='Resolved' " . 
                                                            ($row["status"] === 'Resolved' ? 'selected' : '') . ">Resolved</option>
                                                    </select>
                                                </td>";
                                                echo "<td class='py-4'>" . htmlspecialchars($row["affected_barangays"] ?? "Unknown", ENT_QUOTES, 'UTF-8') . "</td>";
                                                echo "<td class='py-4'>" . date('M d, Y', strtotime($row["date_created"])) . "</td>";
                                                echo "<td class='py-4'>
                                                        <button class='text-blue-600 hover:text-blue-800' title='Edit'
                                                                onclick='toggleEditMode(" . (int)$row["hazard_id"] . ")'
                                                                data-report-id='" . (int)$row["hazard_id"] . "'>
                                                            <i class='fas fa-pencil-alt'></i>
                                                        </button>
                                                        <button class='text-blue-600 hover:text-blue-800 mr-2' title='View' 
                                                                onclick='viewReport(" . (int)$row["hazard_id"] . ")' 
                                                                data-report-id='" . (int)$row["hazard_id"] . "'>
                                                            <i class='fas fa-eye'></i>
                                                        </button>
                                                        <button class='text-red-600 hover:text-red-800' title='Archive' 
                                                                onclick='deleteHazard(" . (int)$row["hazard_id"] . ")'
                                                                data-report-id='" . (int)$row["hazard_id"] . "'>
                                                            <i class='fas fa-archive'></i>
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
                    </div>
                </div>
            </section>
        </div>
    </main>

<script src="../js/skeleton-loading.js"></script>

<!-- Driver.js Tour -->
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const hasSeenHazardsTour = localStorage.getItem('hasSeenHazardsTour');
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
                    element: '#hazards_length',
                    popover: {
                        title: '<i class="fa-solid fa-list"></i> Entries',
                        description: 'Select how many entries to show per page in the hazards table.',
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
                    element: '#hazards_filter',
                    popover: {
                        title: '<i class="fa-solid fa-magnifying-glass"></i> Search',
                        description: 'Quickly search through hazards using keywords.',
                        position: 'left'
                    }
                },
                {
                    element: '#hazards caption',
                    popover: {
                        title: '<i class="fa-solid fa-filter"></i> Filters',
                        description: 'Use these filters to narrow down the hazards by date, barangay, or status.',
                        position: 'bottom'
                    }
                },
                {
                    element: '#hazards',
                    popover: {
                        title: '<i class="fa-solid fa-triangle-exclamation"></i> Hazards Table',
                        description: 'This table displays all reported hazards by type and current status. For each hazard, you can review the details and archive the record when necessary.',
                        position: 'bottom'
                    }
                },
                {
                    popover: {
                        title: '<i class="fa-solid fa-circle-check"></i> Ready to Monitor!',
                        description: 'You can now effectively monitor and manage hazards across Padre Garcia. Use the filters to focus on specific areas or types of hazards.',
                        position: 'center'
                    }
                }
            ],
            onReset: () => {
                localStorage.setItem('hasSeenHazardsTour', 'true');
            },
            onDestroyed: () => {
                localStorage.setItem('hasSeenHazardsTour', 'true');
            }
        });

        // Only show tour for first-time visitors
        if (!hasSeenHazardsTour) {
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
    let hazardDateRange = null;
    $(document).ready(function () {
        table = new DataTable('#hazards', {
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
                                columns: [0, 1, 2, 3, 4],
                                stripHtml: true,
                                header: true,
                                footer: false,
                                format: {
                                    body: function(data, row, column, node) {
                                        // For status column (index 3)
                                        if (column === 3) {
                                            const select = $(node).find('select');
                                            return select.length ? select.val() : data;
                                        }
                                        return data;
                                    }
                                }
                            },
                            customize: function(csv) {
                                return csv.split('\n')
                                    .filter(line => !line.trim().startsWith('Hazards'))
                                    .filter(line => !line.includes('Filter by'))
                                    .join('\n');
                            }
                        },
                        {
                            extend: 'excel',
                            exportOptions: {
                                columns: [0, 1, 2, 3, 4],
                                stripHtml: true,
                                header: true,
                                footer: false,
                                format: {
                                    body: function(data, row, column, node) {
                                        if (column === 3) {
                                            const select = $(node).find('select');
                                            return select.length ? select.val() : data;
                                        }
                                        // For hazard type column (index 1), remove all HTML and styling
                                        if (column === 1) {
                                            // If it's a span, get only the text
                                            const tempDiv = document.createElement('div');
                                            tempDiv.innerHTML = data;
                                            return tempDiv.textContent || tempDiv.innerText || '';
                                        }
                                        return data;
                                    }
                                }
                            },
                            customize: function(xlsx) {
                                var sheet = xlsx.xl.worksheets['sheet1.xml'];
                                $('row', sheet).each(function () {
                                    if ($(this).text().includes('Hazards') || $(this).text().includes('Filter by')) {
                                        $(this).remove();
                                    }
                                });
                            }
                        },
                        {
                            extend: 'print',
                            text: 'PDF',
                            exportOptions: {
                                columns: [0, 1, 2, 3, 5, 4], // Exclude Actions column
                                stripHtml: true,
                                header: true,
                                footer: false,
                                format: {
                                    body: function(data, row, column, node) {
                                        if (column === 3) {
                                            const select = $(node).find('select');
                                            return select.length ? select.val() : data;
                                        }
                                        // For hazard type column (index 1), remove all HTML and styling
                                        if (column === 1) {
                                            // If it's a span, get only the text
                                            const tempDiv = document.createElement('div');
                                            tempDiv.innerHTML = data;
                                            return tempDiv.textContent || tempDiv.innerText || '';
                                        }
                                        return data;
                                    }
                                }
                            },
                            customize: function(win) {
                                // Remove filter UI and caption
                                $(win.document.body).find('caption').remove();
                                $(win.document.body).find('*').filter(function () {
                                    return $(this).text().trim() === 'Hazards';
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
                        
                                // Insert "Prepared by"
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
                }
            },
            "pagingType": "full_numbers", // This ensures that the First and Last buttons appear
            "columnDefs": [
                {
                    "defaultContent": "-", // Default value for empty cells
                    "targets": "_all" // Apply to all columns
                },
                { 
                    targets: [3, 4, 6], 
                    orderable: false 
                },
                {
                    targets: -1, // Target the actions column
                    className: 'text-center',
                }
            ],
            data: [],
            order: [[0, 'desc']],
            columns: [
                { title: "<span class='skeleton-text'>Hazard ID</span>" },
                { title: "<span class='skeleton-text'>Hazard Type</span>" },
                { title: "<span class='skeleton-text'>Description</span>" },
                { 
                    title: "<span class='skeleton-text'>Status</span>",
                    // Add dropdown filter for Status column
                    render: function(data, type, row) {
                        if (type === 'display') {
                            return data; // Return the full HTML for display
                        }
                        // Extract just the status value for filtering/sorting
                        // Parse the HTML string to find the selected option's value
                        const tempDiv = document.createElement('div');
                        tempDiv.innerHTML = data;
                        const selectElement = tempDiv.querySelector('select');
                        return selectElement ? selectElement.value : '';
                    } 
                },
                { title: "<span class='skeleton-text'>Location/s</span>" },
                { 
                    title: "<span class='skeleton-text'>Date Created</span>",
                    render: function(data, type, row) {
                        if (type === 'sort' || type === 'type') {
                            // Parse "Aug 14, 2025" to "2025-08-14" for sorting
                            let d = moment(data, 'MMM DD, YYYY', true);
                            if (d.isValid()) return d.format('YYYY-MM-DD');
                            return data;
                        }
                        // Display formatted date
                        if (data)
                            return new Date(data).toLocaleDateString('en-US', { month: 'short', day: '2-digit', year: 'numeric' });
                        return '';
                    }
                },
                { title: "<span class='skeleton-text'>Actions</span>" }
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

        // Style the search box and remove "Search:" text
        setTimeout(function() {
            // Use a more direct approach to completely rebuild the search box without the "Search:" text
            $('#hazards_wrapper .dataTables_filter').each(function() {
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

        // Initialize daterangepicker
        $('#hazard-date-range').daterangepicker({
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
        $('#hazard-date-range').on('apply.daterangepicker', function(ev, picker) {
            hazardDateRange = {
                start: picker.startDate.startOf('day'),
                end: picker.endDate.endOf('day')
            };
            $(this).val(hazardDateRange.start.format('YYYY-MM-DD') + ' to ' + hazardDateRange.end.format('YYYY-MM-DD'));
            $('#clear-date-range').removeClass('hidden');
            if (typeof table !== 'undefined') table.draw();
        });

        // Custom filter for DataTables
        if (!$.fn.dataTable.ext.search.some(f => f.name === 'hazardDateRangeFilter')) {
            $.fn.dataTable.ext.search.push(function hazardDateRangeFilter(settings, data, dataIndex) {
                // Only apply to the hazards table
                if (!settings.nTable || settings.nTable.id !== 'hazards') return true;
                if (!hazardDateRange) return true; // No filter, show all

                var dateStr = data[5]; // Date Created column index
                if (!dateStr) return false;

                // Parse the displayed date format: "Aug 14, 2025"
                var d = moment(dateStr, 'MMM DD, YYYY', true);
                if (!d.isValid()) return false;

                return d.isBetween(hazardDateRange.start, hazardDateRange.end, null, '[]');
            });
        }

        // Clear filter
        $('#hazard-date-range, #clear-date-range').on('cancel.daterangepicker click', function(ev) {
            $('#hazard-date-range').val('');
            $('#clear-date-range').addClass('hidden');
            hazardDateRange = null;
            if (typeof table !== 'undefined') table.draw();
        });
        
        // Hazard type filter
        $('#hazard-type-filter').on('change', function () {
            var val = $(this).val();
            if (typeof table !== 'undefined') {
                table.column(1).search(val ? val : '', true, false).draw();
            }
        });
        
        // Status filter
        $('#status-filter-hazard').on('change', function () {
            var val = $(this).val();
            if (typeof table !== 'undefined') {
                table.column(3).search(val ? val : '', true, false).draw();
            }
        });

        // Barangay filter logic
        $('#barangay-filter').on('change', function () {
            var val = $(this).val();
            if (typeof table !== 'undefined') {
                // Match any occurrence of the barangay in the cell (works for multiple barangays)
                table.column(4).search(val ? $.fn.dataTable.util.escapeRegex(val) : '', true, false).draw();
            }
        });
        
        // Clear all filters
        $('#clear-all-filters-hazard').on('click', function() {
            $('#hazard-date-range').val('');
            $('#clear-date-range').addClass('hidden');
            dateRange = null;

            $('#hazard-type-filter').val('');
            $('#status-filter-hazard').val('');
            $('#barangay-filter').val('');
            
            if (typeof table !== 'undefined') {
                table.column(1).search('', true, false);
                table.column(3).search('', true, false);
                table.column(4).search('', true, false);
                table.column(5).search('', true, false);
                table.draw();
            }
        });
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

    // Realtime data fetching and table update
    function getHazardTypeClass(type) {
        switch(type.toLowerCase()) {
            case 'fire': return 'bg-red-100 text-red-800';
            case 'flood': return 'bg-blue-100 text-blue-800';
            case 'earthquake': return 'bg-yellow-100 text-yellow-800';
            case 'landslide': return 'bg-[#E4DCCF] text-[#a52a2a]';
            case 'accident prone': return 'bg-[#ffc5a366] text-[#ff6106]';
            default: return 'bg-gray-100 text-gray-800';
        }
    }

    let lastHazardToken = '';

    function escapeHtml(str) {
        if (str === null || str === undefined) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }
    
    // Realtime data fetching and table update
    function fetchAndUpdateHazardsTable() {
        // Don't update if any row is being edited
        if (table.$('tr.editing').length > 0) {
            setTimeout(fetchAndUpdateHazardsTable, 1000);
            return;
        }

        fetch('../php/hazards/fetch_all_hazards.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ token: lastHazardToken })
        })
            .then((response) => {
                if (!response.ok) throw new Error("Network response was not ok");
                return response.json();
            })
            .then(data => {
                console.log('Fetched hazards:', data.cache_status); // Debug log
                if (data.token && data.token !== lastHazardToken) {
                    lastHazardToken = data.token;
                    const currentPage = table.page();

                    // Track open dropdowns (e.g., user is editing)
                    const openDropdowns = {};
                    table.$('select').each(function () {
                        if (document.activeElement === this) {
                            openDropdowns[$(this).data('hazard-id')] = true;
                        }
                    });

                    const currentData = table.data().toArray();
                    let hasChanges = currentData.length !== data.length;

                    if (!hasChanges) {
                        data.hazards.forEach((hazard, index) => {
                            const current = currentData[index];
                            if (current && (
                                current[0] !== hazard.hazard_id ||
                                current[1].includes(hazard.hazard_type) ||
                                current[2] !== hazard.description ||
                                (current[3].includes('Active') !== (hazard.status === 'Active')) ||
                                (current[3].includes('Resolved') !== (hazard.status === 'Resolved'))
                            )) {
                                hasChanges = true;
                            }
                        });
                    }

                    if (hasChanges && Object.keys(openDropdowns).length === 0) {
                        table.clear();
                        data.hazards.forEach(hazard => {
                            const hazardTypeClass = getHazardTypeClass(hazard.hazard_type);
                            table.row.add([
                                hazard.hazard_id,
                                `<span class='px-3 py-0.5 rounded-full ${hazardTypeClass}'>${escapeHtml(hazard.hazard_type)}</span>`,
                                escapeHtml(hazard.description),
                                `<select class='cursor-pointer rounded-full px-2 py-0.5 text-sm ${
                                    hazard.status === 'Active' ? 'bg-red-100 text-red-800' :
                                    'bg-green-100 text-green-800'}'
                                    onchange='updateStatus(${hazard.hazard_id}, this.value)'
                                    data-hazard-id='${hazard.hazard_id}'>
                                    <option class='bg-red-100 text-red-800' value='Active' ${hazard.status === 'Active' ? 'selected' : ''}>Active</option>
                                    <option class='bg-green-100 text-green-800' value='Resolved' ${hazard.status === 'Resolved' ? 'selected' : ''}>Resolved</option>
                                </select>`,
                                escapeHtml(hazard.affected_barangays) || 'Unknown',
                                hazard.date_created
                                    ? new Date(hazard.date_created).toLocaleDateString('en-US', { month: 'short', day: '2-digit', year: 'numeric' })
                                    : '',      
                                `<div class="relative action-menu-container flex justify-center">
                                    <button type="button" class="action-menu-btn flex items-center justify-center w-8 h-8 rounded-full hover:bg-gray-100 focus:outline-none" onclick="toggleActionMenu(this)">
                                        <svg class="w-5 h-5 text-gray-500" fill="currentColor" viewBox="0 0 20 20">
                                            <circle cx="10" cy="4" r="1.5"/>
                                            <circle cx="10" cy="10" r="1.5"/>
                                            <circle cx="10" cy="16" r="1.5"/>
                                        </svg>
                                    </button>
                                    <div class="action-menu-dropdown hidden absolute right-0 z-50 w-48 bg-white border border-gray-200 rounded-xl shadow-lg left-0 -translate-x-full">
                                        <button class="w-full text-left px-4 py-2 text-gray-700 hover:bg-gray-100 text-[13px] flex items-center gap-2" onclick="toggleEditMode(${hazard.hazard_id})"
                                            data-report-id="${hazard.hazard_id}">
                                            <i class="fas fa-pencil-alt w-3 mr-3"></i> Edit
                                        </button>
                                        <button class="w-full text-left px-4 py-2 text-gray-700 hover:bg-gray-100 text-[13px] flex items-center gap-2" onclick="viewReport(${hazard.hazard_id})">
                                            <i class="fas fa-eye w-3 mr-3"></i> View in Map
                                        </button>
                                        <div class="border-t my-1"></div>
                                        <button class="w-full text-left px-4 py-2 text-red-600 hover:bg-gray-100 text-[13px] flex items-center gap-2" onclick="deleteHazard(${hazard.hazard_id})">
                                            <i class="fas fa-archive w-3 mr-3"></i> Archive
                                        </button>
                                    </div>
                                </div>`                          
                                // `<div class="flex items-center justify-center space-x-2">
                                //     <button class='text-blue-600 hover:text-blue-800' title='Edit'
                                //             onclick='toggleEditMode(${hazard.hazard_id})'
                                //             data-report-id='${hazard.hazard_id}'>
                                //         <i class='fas fa-pencil-alt'></i>
                                //     </button>
                                //     <span class="text-gray-300">|</span>
                                //     <button class='text-red-600 hover:text-red-800' 
                                //         onclick='deleteHazard(${hazard.hazard_id})' 
                                //         title='Archive'>
                                //         <i class='fas fa-archive'></i>
                                //     </button>
                                //     <span class="text-gray-300">|</span>
                                //     <button class='text-blue-600 hover:text-blue-800' 
                                //         onclick='viewReport(${hazard.hazard_id})' 
                                //         title='View'>
                                //         <i class='fas fa-eye'></i>
                                //     </button>
                                // </div>`
                            ]);
                        });

                        // Populate hazard type filter
                        if (data.hazards && data.hazards.length > 0) {
                            // Extract unique hazard types
                            const hazardTypes = [...new Set(data.hazards.map(h => h.hazard_type))];

                            // Get the filter select element
                            const $hazardTypeFilter = $('#hazard-type-filter');

                            // Save current selection
                            const currentVal = $hazardTypeFilter.val();

                            // Clear and repopulate options
                            $hazardTypeFilter.empty();
                            $hazardTypeFilter.append('<option value="">All Hazard Types</option>');
                            // Sort hazard types alphabetically
                            hazardTypes.sort((a, b) => a.localeCompare(b));

                            // Add sorted options
                            hazardTypes.forEach(type => {
                                $hazardTypeFilter.append(`<option value="${escapeHtml(type)}">${escapeHtml(type)}</option>`);
                            });

                            // Restore previous selection if still available
                            if (hazardTypes.includes(currentVal)) {
                                $hazardTypeFilter.val(currentVal);
                            }
                        }

                        table.draw(false);
                        table.page(currentPage).draw('page');
                    }
                }

                // Re-trigger polling
                setTimeout(fetchAndUpdateHazardsTable, 2000);
            })
            .catch(error => {
                console.error('Error fetching hazards:', error);
                setTimeout(fetchAndUpdateHazardsTable, 3000);
            });
    }

    function deleteHazard(hazardId) {
        Swal.fire({
            title: 'Are you sure?',
            text: "This hazard will be moved to archives. You can restore it later.",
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
                formData.append('hazard_id', hazardId);
    
                fetch('../php/hazards/archive/archive_hazard.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Archived!',
                            text: 'The hazard has been moved to archives.',
                            confirmButtonColor: '#52b855',
                            timer: 1000
                        });
                        // The table will update automatically through your existing polling mechanism
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: data.message || 'Failed to archive hazard',
                            // text: 'Failed to archive hazard',
                            confirmButtonColor: '#d32f2f',
                            // timer: 1000
                        });
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'An error occurred while archiving the hazard',
                        confirmButtonColor: '#d32f2f',
                        timer: 1000
                    });
                });
            }
        });
    }

    function toggleEditMode(hazardId) {
        const row = table.row($(`button[onclick="toggleEditMode(${hazardId})"]`).closest('tr'));
        const data = row.data();
        
        // Check if any row is currently being edited
        if (table.$('tr.editing').length > 0) {
            // If this is not the current row being edited, prevent editing
            if (!row.nodes().to$().hasClass('editing')) {
                Swal.fire({
                    toast: true,
                    icon: 'warning',
                    title: 'Please finish editing the current hazard first.',
                    position: 'top-end',
                    showConfirmButton: false,
                    timer: 2000,
                    timerProgressBar: true
                });
                return;
            }
        }
        
        // If already in edit mode, cancel editing
        if (row.nodes().to$().hasClass('editing')) {
            cancelEdit(row);
            return;
        }
    
        // Store original data for cancel functionality
        row.nodes().to$().data('original', {
            hazardType: data[1],
            description: data[2]
        });
        
        const cells = row.nodes().to$().find('td');
        
        // Hazard Type (cell 1)
        cells.eq(1).html(`
            <select class="w-full rounded-md border-gray-300 px-2 py-1">
                <option value="Landslide" ${data[1].includes('Landslide') ? 'selected' : ''}>Landslide</option>
                <option value="Flood" ${data[1].includes('Flood') ? 'selected' : ''}>Flood</option>
                <option value="Fire" ${data[1].includes('Fire') ? 'selected' : ''}>Fire</option>
                <option value="Earthquake" ${data[1].includes('Earthquake') ? 'selected' : ''}>Earthquake</option>
                <option value="Accident Prone" ${data[1].includes('Accident Prone') ? 'selected' : ''}>Accident Prone</option>
            </select>
        `);
    
        // Description (cell 2)
        cells.eq(2).html(`
            <textarea class="w-full rounded-md border-gray-300 px-2 py-1">${data[2]}</textarea>
        `);
    
        // Replace edit button with save/cancel
        const actionCell = cells.eq(6);
        actionCell.html(`
            <div class="flex items-center justify-center space-x-2">
                <button onclick="saveChanges(${hazardId}, $(this).closest('tr'))" class="text-green-600 hover:text-green-800" title="Save">
                    <i class="fas fa-save"></i>
                </button>
                <span class="text-gray-300">|</span>
                <button onclick="cancelEdit($(this).closest('tr'))" class="text-red-600 hover:text-red-800" title="Cancel">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        `);
    
        // Add editing class to row
        row.nodes().to$().addClass('editing');
    }
    
    function saveChanges(hazardId, row) {
        const $row = $(row);
        const cells = $row.find('td');
        const newHazardType = cells.eq(1).find('select').val();
        const newDescription = cells.eq(2).find('textarea').val();
    
        // Get original values stored in data
        const originalData = $row.data('original');
        // Extract original hazard type text (remove HTML tags if needed)
        const originalHazardType = $(originalData.hazardType).text() || originalData.hazardType;
        const originalDescription = originalData.description;
    
        // If nothing changed, just cancel edit and do not send update
        if (
            newHazardType === originalHazardType &&
            newDescription === originalDescription
        ) {
            cancelEdit($row);
            // Swal.fire({
            //     icon: 'info',
            //     title: 'No changes detected',
            //     text: 'No changes were made to this hazard.',
            //     confirmButtonColor: '#52b855',
            //     timer: 1200
            // });
            return;
        }
    
        fetch('../php/hazards/update_hazard_details.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `hazard_id=${hazardId}&hazard_type=${encodeURIComponent(newHazardType)}&description=${encodeURIComponent(newDescription)}`
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const hazardTypeClass = getHazardTypeClass(newHazardType);
                
                // Update only hazard type and description cells
                cells.eq(1).html(`<span class='px-3 py-0.5 rounded-full ${hazardTypeClass}'>${newHazardType}</span>`);
                cells.eq(2).html(newDescription);
                
                // Restore action buttons
                cells.eq(5).html(`
                    <div class="flex items-center justify-center space-x-2">
                        <button onclick="toggleEditMode(${hazardId})" class="text-blue-600 hover:text-blue-800" title="Edit">
                            <i class="fas fa-pencil-alt"></i>
                        </button>
                        <span class="text-gray-300">|</span>
                        <button onclick="deleteHazard(${hazardId})" class="text-red-600 hover:text-red-800" title="Archive">
                            <i class="fas fa-archive"></i>
                        </button>
                        <span class="text-gray-300">|</span>
                        <button onclick="viewReport(${hazardId})" class="text-blue-600 hover:text-blue-800" title="View">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                `);
                
                // Remove editing class
                $row.removeClass('editing');
    
                Swal.fire({
                    icon: 'success',
                    title: 'Updated!',
                    text: 'Hazard details updated successfully',
                    confirmButtonColor: '#52b855',
                    timer: 1500
                });
            } else {
                throw new Error(data.error || 'Failed to update hazard');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: error.message || 'Failed to update hazard',
                confirmButtonColor: '#d32f2f'
            });
        });
    }

    function cancelEdit(row) {
        const originalData = row.data('original');
        const cells = row.find('td');
        
        // Restore original values
        const hazardTypeClass = getHazardTypeClass(originalData.hazardType.replace(/[^a-zA-Z]/g, ''));
        cells.eq(1).html(originalData.hazardType);
        cells.eq(2).html(originalData.description);
        
        // Restore action buttons
        // cells.eq(6).html(`
        //     <div class="flex items-center justify-center space-x-2">
        //         <button onclick="toggleEditMode(${row.find('td:first').text()})" class="text-blue-600 hover:text-blue-800" title="Edit">
        //             <i class="fas fa-pencil-alt"></i>
        //         </button>
        //         <span class="text-gray-300">|</span>
        //         <button onclick="deleteHazard(${row.find('td:first').text()})" class="text-red-600 hover:text-red-800" title="Archive">
        //             <i class="fas fa-archive"></i>
        //         </button>
        //         <span class="text-gray-300">|</span>
        //         <button onclick="viewReport(${row.find('td:first').text()})" class="text-blue-600 hover:text-blue-800" title="View">
        //             <i class="fas fa-eye"></i>
        //         </button>
        //     </div>
        // `);
        cells.eq(6).html(`
            <div class="relative action-menu-container flex justify-center">
                <button type="button" class="action-menu-btn flex items-center justify-center w-8 h-8 rounded-full hover:bg-gray-100 focus:outline-none" onclick="toggleActionMenu(this)">
                    <svg class="w-5 h-5 text-gray-500" fill="currentColor" viewBox="0 0 20 20">
                        <circle cx="10" cy="4" r="1.5"/>
                        <circle cx="10" cy="10" r="1.5"/>
                        <circle cx="10" cy="16" r="1.5"/>
                    </svg>
                </button>
                <div class="action-menu-dropdown hidden absolute left-0 -translate-x-full z-50 w-48 bg-white border border-gray-200 rounded-xl shadow-lg">
                    <button class="w-full text-left px-4 py-2 text-gray-700 hover:bg-gray-100 text-[13px] flex items-center gap-2" onclick="toggleEditMode(${row.find('td:first').text()})">
                        <i class="fas fa-pencil-alt w-3 mr-3"></i> Edit
                    </button>
                    <button class="w-full text-left px-4 py-2 text-gray-700 hover:bg-gray-100 text-[13px] flex items-center gap-2" onclick="viewReport(${row.find('td:first').text()})">
                        <i class="fas fa-eye w-3 mr-3"></i> View in Map
                    </button>
                    <div class="border-t my-1"></div>
                    <button class="w-full text-left px-4 py-2 text-red-600 hover:bg-gray-100 text-[13px] flex items-center gap-2" onclick="deleteHazard(${row.find('td:first').text()})">
                        <i class="fas fa-archive w-3 mr-3"></i> Archive
                    </button>
                </div>
            </div>
        `);
        
        // Remove editing class
        row.removeClass('editing');
    }

    $(document).ready(function () {
        fetchAndUpdateHazardsTable();
    });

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

<!-- Realtime status updates through polling -->
<script>
    function updateStatus(hazardId, newStatus) {
        const formData = new FormData();
        formData.append('hazard_id', hazardId);
        formData.append('status', newStatus);

        fetch('../php/hazards/update_status.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Update styling immediately for the user who made the change
                const select = document.querySelector(`select[data-hazard-id="${hazardId}"]`);
                select.className = 'cursor-pointer rounded-full px-2 py-0.5 text-sm ' + 
                    (newStatus === 'Active' ? 'bg-red-100 text-red-800' : 
                    'bg-green-100 text-green-800');

                Swal.fire({
                    icon: 'success',
                    title: 'Status Updated',
                    text: 'The report status has been updated successfully!',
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

    // let lastHazardStatusToken = '';
    
    // function checkStatusUpdates() {
    //     fetch(`../php/hazards/get_status.php?token=${encodeURIComponent(lastHazardStatusToken)}`)
    //         .then(response => response.json())
    //         .then(data => {
    //             // Store new token if provided
    //             if (data.token) {
    //                 lastHazardStatusToken = data.token;
    //             }
    
    //             // Update statuses if we have new data
    //             if (data.statuses && Array.isArray(data.statuses)) {
    //                 data.statuses.forEach(status => {
    //                     const select = document.querySelector(`select[data-hazard-id="${status.hazard_id}"]`);
    //                     if (select && select.value !== status.status && document.activeElement !== select) {
    //                         // Update select value
    //                         select.value = status.status;
                            
    //                         // Update select styling
    //                         select.className = 'cursor-pointer rounded-full px-2 py-0.5 text-sm ' + 
    //                             (status.status === 'Active' ? 'bg-red-100 text-red-800' : 
    //                             'bg-green-100 text-green-800');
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

<!-- Viewing of Hazard on the Map -->
<script>
    function viewReport(hazardId) {
        // Simply redirect to hazard_map.php with the hazard ID as a parameter
        window.location.href = `hazard_map.php?highlight=${hazardId}`;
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
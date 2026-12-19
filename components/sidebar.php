<?php
require_once 'navigation.php';

require_once '../php/db_config.php';

// Initialize default values
$fullName = '';
$email = '';
$profile_picture = '../images/profile_pics/default.webp'; // Default profile picture path

// Check if user is logged in and session variables exist
if (isset($_SESSION['user_id'])) {
    // Format full name with middle initial
    if (isset($_SESSION['first_name'])) {
        $fullName = $_SESSION['first_name'];
        if (isset($_SESSION['middle_name']) && !empty($_SESSION['middle_name'])) {
            $fullName .= ' ' . substr($_SESSION['middle_name'], 0, 1) . '. ';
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
    
    // Set email and profile picture
    $email = $_SESSION['email'] ?? '';
    $position = $_SESSION['position'] ?? '';
    // Handle profile picture path
    if (isset($_SESSION['profile_picture']) && !empty($_SESSION['profile_picture'])) {
        $profile_picture = '../' . $_SESSION['profile_picture'] . '?v=' . urlencode($_SESSION['updated_at']);  // Prepend ../ to the stored path
    }
}
?>

<!-- <div class="relative"> -->
    <!-- Sidebar -->
    <aside id="sidebar" class="hidden lg:flex overflow-y-auto bg-[#fffdfd] border-r flex-col transition-all duration-300 ease-in-out w-[342px]">
        
        <!-- Top Section-->
        <div>
            <!-- Responsys Logo -->
            <div class="flex items-center w-full p-3 gap-3 sidebar-section transition-all duration-300">
                <div class="bg-[#D9D9D9] w-[56px] h-[56px] rounded-full shrink-0 flex items-center justify-center overflow-hidden relative">
                    <div id="logoSkeleton" class="absolute inset-0 bg-gray-200 animate-pulse rounded-full"></div>
                    <img id="logoImg" src="../images/logo.png" class="w-full h-full object-cover rounded-full" alt="ResponSys" style="display: none;">
                </div>
                <div class="sidebar-content transition-all duration-300">
                    <p class="font-semibold text-xl skeleton-text">Responsys</p>
                    <p class="font-normal text-xs skeleton-text">Incident Management System</p>
                </div>
            </div>

            <!-- Profile -->
            <!-- <a href="profile.php" class="w-full no-underline"> -->
                <div class="profile-section flex items-center p-3 gap-3 w-full max-w-[304px] min-h-[74px] ring-1 ring-[#DDDDDD] rounded-xl mx-auto mt-8 mb-5 sidebar-section justify-start 
                    transition-all duration-200 <?php echo isActive('profile.php'); ?>">
                    <div class="bg-[#D9D9D9] w-[43px] h-[43px] rounded-full overflow-hidden shrink-0 relative">
                        <div id="profileSkeleton" class="absolute inset-0 bg-gray-200 animate-pulse rounded-full"></div>
                        <img id="profileImg" src="<?php echo htmlspecialchars($profile_picture, ENT_QUOTES, 'UTF-8'); ?>" alt="Profile Picture"
                             class="w-full h-full object-cover rounded-full" style="display:none;">
                    </div>
                    <div class="sidebar-content transition-all duration-300 w-full">
                        <p class="font-normal text-[17px] skeleton-text"><?php echo htmlspecialchars($fullName, ENT_QUOTES, 'UTF-8'); ?></p>
                        <p class="font-normal text-xs text-[#6E6E6E] skeleton-text"><?php echo htmlspecialchars($position, ENT_QUOTES, 'UTF-8'); ?></p>
                    </div>
                    <!-- <div class="ml-auto cursor-pointer sidebar-content transition-all duration-300">
                        <i class="fa-solid fa-caret-down w-6 h-6" id="caret"></i>
                    </div> -->
                </div>
            <!-- </a> -->

            <!-- Menu Items -->
            <a href="dashboard" class="w-full no-underline">
                <div class="flex p-4 gap-3 items-center w-full max-w-[304px] h-[44px] rounded-xl mx-auto menu-section
                hover:bg-indigo-100 hover:text-indigo-500 active:bg-indigo-100 focus:outline-none focus:ring focus:ring-indigo-300 
                transition-all duration-200 <?php echo isActive('dashboard.php'); ?>">
                    <i class="fa-solid fa-chart-line skeleton-text"></i>
                    <span class="font-normal text-[15px] sidebar-content w-full max-w-[304px] skeleton-text">Dashboard</span>
                </div>
            </a>

            <div class="flex p-4 gap-3 items-center w-full max-w-[304px] h-[44px] rounded-xl mx-auto menu-section hover:bg-indigo-100 hover:text-indigo-500 active:bg-indigo-100 focus:outline-none focus:ring focus:ring-indigo-300 transition-all duration-200 
            <?php echo isMapActive() ? 'bg-indigo-100 text-indigo-500' : ''; ?>" id="maps-menu">                
                <i class="fa-solid fa-location-dot skeleton-text" id="map-icon"></i>
                <p class="font-normal text-[15px] sidebar-content skeleton-text">Maps</p>
                <div class="ml-auto flex items-center gap-2">
                    <span id="activeIncidentBadgeDropdown" class="hidden bg-red-500 text-white text-xs min-w-[20px] h-5 flex items-center justify-center rounded-full font-semibold skeleton-text"></span>
                    <span class="sidebar-content" id="maps-dropdown-icon">
                        <i class="fa-solid fa-caret-down w-6 h-6 skeleton-text" id="caret2"></i>
                    </span>
                </div>
            </div>

            <!-- Dropdown -->
            <div id="dropdown-content" class="max-h-0 overflow-hidden bg-gray-200 rounded-xl w-full max-w-[304px] mx-auto transition-all duration-500 ease-in-out">
                <div class="bg-gray-100">
                    <a href="incident_map" class="w-full no-underline">
                        <div class="flex gap-3 p-4 items-center hover:bg-indigo-100 hover:text-indigo-500 active:bg-indigo-100 focus:outline-none focus:ring focus:ring-indigo-300 menu-section
                        <?php echo isActive('incident_map.php'); ?>" style="padding-left: 35px !important; margin-bottom: 10px !important;">
                            <i class="fa-solid fa-map-location-dot skeleton-text"></i>
                            <span class="font-normal text-[15px] w-full max-w-[304px] skeleton-text">Incident Map</span>
                            <span id="activeIncidentBadge" class="hidden ml-2 bg-red-500 text-white text-xs min-w-[20px] h-5 flex items-center justify-center rounded-full font-semibold skeleton-text"></span>
                        </div>
                    </a>

                    <a href="hazard_map" class="w-full no-underline">
                        <div class="flex gap-3 p-4 items-center hover:bg-indigo-100 hover:text-indigo-500 active:bg-indigo-100 focus:outline-none focus:ring focus:ring-indigo-300 menu-section
                        <?php echo isActive('hazard_map.php'); ?>" style="padding-left: 35px !important; margin-bottom: 0px !important;">
                            <i class="fa-solid fa-exclamation-circle skeleton-text"></i>
                            <p class="font-normal text-[15px] skeleton-text">Hazard Map</p>
                        </div>
                    </a>
                </div>
            </div>

            <!-- Manage Divider -->
            <div class="flex p-4 gap-3 items-center w-full max-w-[304px] h-[44px] rounded-xl mx-auto manage-divider">
                <p class="text[17px] text-gray-400 skeleton-text">Manage</p>
                <div class="flex-grow border-t border-gray-300"></div>
            </div>
            
            <a href="incidents" class="w-full no-underline">
                <div class="flex p-4 gap-3 items-center w-full max-w-[304px] h-[44px] rounded-xl mx-auto menu-section hover:bg-indigo-100 hover:text-indigo-500 active:bg-indigo-100 focus:outline-none focus:ring focus:ring-indigo-300 
                transition-all duration-200 <?php echo isActive('incidents.php'); ?>">
                    <i class="fa-solid fa-magnifying-glass-chart skeleton-text"></i>
                    <p class="font-normal text-[15px] sidebar-content skeleton-text">Manage Incident Reports</p>
                </div>
            </a>
            <a href="hazards" class="w-full no-underline">
                <div class="flex p-4 gap-3 items-center w-full max-w-[304px] h-[44px] rounded-xl mx-auto menu-section hover:bg-indigo-100 hover:text-indigo-500 active:bg-indigo-100 focus:outline-none focus:ring focus:ring-indigo-300 
                transition-all duration-200 <?php echo isActive('hazards.php'); ?>">
                    <i class="fa-solid fa-house-circle-exclamation skeleton-text"></i>
                    <p class="font-normal text-[15px] sidebar-content skeleton-text">Manage Hazards</p>
                </div>
            </a>

            <?php if (isset($_SESSION['role']) && $_SESSION['role'] == 'admin'): ?>
                <a href="accounts" class="w-full no-underline">
                    <div class="flex p-4 gap-3 items-center w-full max-w-[304px] h-[44px] rounded-xl mx-auto menu-section hover:bg-indigo-100 hover:text-indigo-500 active:bg-indigo-100 focus:outline-none 
                    focus:ring focus:ring-indigo-300 transition-all duration-200 <?php echo isActive('accounts.php'); ?>">
                        <i class="fa-solid fa-users skeleton-text"></i>
                        <p class="font-normal text-[15px] sidebar-content skeleton-text">Manage Accounts</p>
                    </div>
                </a>
            <?php endif; ?>
        </div>

        <!-- Spacer to maintain consistent spacing -->
        <div class="h-6 shrink-0"></div> <!-- Adjust height to taste -->

        <!-- Bottom Section -->
        <div class="flex flex-col mt-5">
            <!-- Settings -->
            <a href="settings" class="w-full no-underline mb-5">
                <div class="flex p-4 gap-3 items-center w-full max-w-[304px] h-[44px] rounded-xl mx-auto menu-section 
                    hover:bg-indigo-100 hover:text-indigo-500 active:bg-indigo-100 focus:outline-none focus:ring focus:ring-indigo-300 transition-all duration-200 <?php echo isActive('settings.php'); ?>">
                    <i class="fa-solid fa-gear skeleton-text"></i>
                    <p class="font-normal text-[15px] sidebar-content skeleton-text">Settings</p>
                </div>
            </a>

            <!-- Logout -->
            <a href="logout" class="w-full no-underline">
                <div class="flex p-4 gap-3 items-center w-full max-w-[304px] h-[44px] rounded-xl mx-auto menu-section
                    hover:bg-red-100 hover:text-red-500 active:bg-red-100 focus:outline-none focus:ring focus:ring-red-300 transition-all duration-200 <?php echo isActive('logout.php'); ?>">
                    <i class="fa-solid fa-arrow-right-from-bracket skeleton-text"></i>
                    <p class="font-normal text-[15px] sidebar-content skeleton-text">Logout</p>
                </div>
            </a>
        </div>
    </aside>
    
    <button id="sidebar-toggle"
            class="absolute hidden lg:flex top-[26px] left-[342px] w-9 h-9 rounded-md border
            bg-white hover:bg-gray-100 text-gray-600 shadow-md z-50 items-center justify-center 
            transition-all duration-300 ease-in-out hover:text-gray-800 cursor-pointer skeleton-text"
            style="transform: translateX(-50%) translateY(-10px);">
            <i id="sidebar-icon" class="fa-solid fa-angle-left text-lg"></i>
    </button>
<!-- </div> -->

<script>
    const sidebar = document.getElementById("sidebar");
    const sidebarToggle = document.getElementById("sidebar-toggle");
    const sidebarIcon = document.getElementById("sidebar-icon");
    const sidebarContent = document.querySelectorAll(".sidebar-content");

    const mapsMenu = document.getElementById("maps-menu");
    const mapIcon = document.getElementById("map-icon");
    const dropdownContent = document.getElementById("dropdown-content");
    const caretIcon2 = document.getElementById("caret2");

    const profileCaret = document.getElementById("caret");
    const profileDropdownToggle = profileCaret?.parentElement;

    let isSidebarOpen = true;
    let isDropdownOpen = false;

    // Hover-based sidebar expansion (only when collapsed)
    let hoverOpenTimeout;

    sidebar.addEventListener("mouseenter", () => {
        if (!isSidebarOpen) {
            hoverOpenTimeout = setTimeout(() => {
                sidebarToggle.click(); // Trigger sidebar toggle
            }, 400); // Delay in ms (adjust as needed)
        }
    });

    sidebar.addEventListener("mouseleave", () => {
        clearTimeout(hoverOpenTimeout);
    });

    sidebarToggle.addEventListener("click", () => {
        isSidebarOpen = !isSidebarOpen;
        
        if (isSidebarOpen) {
            sidebar.classList.remove("w-[70px]");
            sidebar.classList.add("w-[342px]", "overflow-x-hidden");
            sidebarToggle.style.left = "342px";
            sidebarIcon.classList.replace("fa-angle-right", "fa-angle-left");

            // Show all content (sidebar)
            sidebarContent.forEach(el => el.classList.remove("hidden"));

            // Show caret icon if we're on a map page
            caretIcon2.classList.remove("hidden");
            if (isDropdownOpen) {
                caretIcon2.classList.remove("fa-caret-down");
                caretIcon2.classList.add("fa-caret-up");
            } else {
                caretIcon2.classList.remove("fa-caret-up");
                caretIcon2.classList.add("fa-caret-down");
            }

            // Adjust profile section width when sidebar is open
            document.querySelectorAll(".profile-section").forEach(el => {
                el.classList.remove("!w-[55px]");
                el.classList.add("max-w-[304px]");
                el.classList.add("ring-1", "ring-[#DDDDDD]");
                el.classList.remove("py-1");
                el.classList.add("py-3");
            });

            // Adjust sidebar-section when sidebar is open
            document.querySelectorAll(".sidebar-section").forEach(el => {
                el.classList.remove("w-[80px]");
                el.classList.add("w-[342px]");  // Full width when sidebar is open
                el.classList.remove("justify-center");
                el.classList.add("justify-start");
            });

            // Adjust menu items' width and content when sidebar is open
            document.querySelectorAll(".menu-section").forEach(el => {
                el.classList.remove("!w-[45px]");
                el.classList.add("w-[304px]");  // Full width when sidebar is open
                el.classList.remove("justify-center");
                el.classList.add("justify-start");
            });

            // Show text labels for menu items
            document.querySelectorAll(".sidebar-content").forEach(el => {
                el.classList.remove("hidden");
            });

            // Show Manage Divider when sidebar is open
            const manageDivider = document.querySelector(".manage-divider");
            if (manageDivider) {
                manageDivider.classList.remove("hidden");
                // console.log("Manage divider is shown");
            }

            document.querySelectorAll(".sidebar-section, .menu-section, .profile-section").forEach(el => {
                el.classList.remove("w-[100%]"); // Remove 100% width when open
                el.classList.add("w-[304px]");
            });

            mapIcon.classList.remove("ml-3");

        } else {
            sidebar.classList.remove("w-[342px]");
            sidebar.classList.add("w-[70px]", "overflow-x-hidden");
            sidebarToggle.style.left = "65px";
            sidebarIcon.classList.replace("fa-angle-left", "fa-angle-right");

            // Hide all content (sidebar)
            sidebarContent.forEach(el => el.classList.add("hidden"));

            // Adjust profile section width when sidebar is closed
            document.querySelectorAll(".profile-section").forEach(el => {
                el.classList.remove("max-w-[304px]");
                el.classList.add("!w-[55px]");  // Set to the profile image width
                el.classList.remove("py-3");
                // el.classList.remove("ring-1", "ring-[#DDDDDD]");
                el.classList.add("py-1");
            });

            // Adjust sidebar-section when sidebar is closed
            document.querySelectorAll(".sidebar-section").forEach(el => {
                el.classList.remove("w-[342px]");
                el.classList.add("w-[80px]");  // Reduce width when sidebar is closed
                el.classList.remove("justify-start");
                el.classList.add("justify-center");
            });

            // Adjust menu items' width and content when sidebar is closed
            document.querySelectorAll(".menu-section").forEach(el => {
                el.classList.remove("w-[304px]");
                el.classList.add("!w-[45px]");  // Reduce width when sidebar is closed
                el.classList.remove("justify-start");
                el.classList.add("justify-center");
            });

            // Hide text labels for menu items
            document.querySelectorAll(".sidebar-content").forEach(el => {
                el.classList.add("hidden");
            });

            // Show Manage Divider when sidebar is open
            const manageDivider = document.querySelector(".manage-divider");
            if (manageDivider) {
                manageDivider.classList.add("hidden");
                // console.log("Manage divider is shown");
            }

            mapIcon.classList.add("ml-3");

            // Set 100% width for sections when sidebar is closed
            // document.querySelectorAll(".sidebar-section, .menu-section, .profile-section").forEach(el => {
            //     el.classList.remove("w-[304px]"); // Remove original width when closed
            //     el.classList.add("w-[100%]");    // Set width to 100% when collapsed
            // });

            mapsMenu.classList.remove("justify-start");
            mapsMenu.classList.add("justify-center");

            // Collapse maps dropdown
            dropdownContent.classList.remove("max-h-[200px]");
            dropdownContent.classList.add("max-h-0");
            dropdownContent.classList.remove("mb-4");
            caretIcon2.classList.replace("fa-caret-up", "fa-caret-down");
            caretIcon2.classList.add("hidden");
            profileCaret?.classList.replace("fa-caret-up", "fa-caret-down");

            isDropdownOpen = false;
        }
    });

    // Check if we're on a map page
    const isMapPage = window.location.pathname.includes('incident_map.php') || 
                     window.location.pathname.includes('hazard_map.php');

    // Initialize dropdown state based on current page
    if (isMapPage && isSidebarOpen) {
        dropdownContent.classList.remove("max-h-0");
        dropdownContent.classList.add("max-h-[200px]", "mb-4");
        caretIcon2.classList.remove("fa-caret-down");
        caretIcon2.classList.add("fa-caret-up");
        isDropdownOpen = true;
    }

    // Modified click outside handler
    document.addEventListener("click", function (event) {
        if (!mapsMenu.contains(event.target) && 
            !dropdownContent.contains(event.target) && 
            isDropdownOpen) {
            dropdownContent.classList.remove("max-h-[200px]", "mb-4");
            dropdownContent.classList.add("max-h-0");
            caretIcon2.classList.remove("fa-caret-up");
            caretIcon2.classList.add("fa-caret-down");
            isDropdownOpen = false;
        }
    });

    const caretPath = document.getElementById("caretPath");
    mapsMenu.addEventListener("click", () => {
        if (!isSidebarOpen) return;

        isDropdownOpen = !isDropdownOpen;

        if (isDropdownOpen) {
            dropdownContent.classList.remove("max-h-0");
            dropdownContent.classList.add("max-h-[200px]");
            dropdownContent.classList.add("mb-4"); // Add margin when the dropdown is open
            caretIcon2.classList.remove("fa-caret-down");
            caretIcon2.classList.add("fa-caret-up");
        } else {
            dropdownContent.classList.remove("max-h-[200px]");
            dropdownContent.classList.add("max-h-0");
            dropdownContent.classList.remove("mb-4"); // Add margin when the dropdown is open
            caretIcon2.classList.remove("fa-caret-up");
            caretIcon2.classList.add("fa-caret-down");
        }
    });

    profileDropdownToggle?.addEventListener("click", () => {
        if (profileCaret.classList.contains("fa-caret-down")) {
            profileCaret.classList.remove("fa-caret-down");
            profileCaret.classList.add("fa-caret-up");
        } else {
            profileCaret.classList.remove("fa-caret-up");
            profileCaret.classList.add("fa-caret-down");
        }
    });
</script>

<script>
    // Select all menu items
    const menuItems = document.querySelectorAll(".menu-section");

    // Function to handle the active state toggle
    function handleActiveState(event) {
        // Remove active class from all menu items
        menuItems.forEach(item => {
            item.classList.remove("bg-indigo-100", "text-indigo-500");
        });

        // Add active class to the clicked item
        event.currentTarget.classList.add("bg-indigo-100", "text-indigo-500");
    }

    // Add event listeners for click events on all menu items
    menuItems.forEach(item => {
        item.addEventListener("click", handleActiveState);
    });
</script>
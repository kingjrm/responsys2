<?php
require_once 'navigation.php';

require_once '../../php/db_config.php';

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
        $profile_picture = '../../' . $_SESSION['profile_picture'] . '?v=' . urlencode($_SESSION['updated_at']);  // Prepend ../ to the stored path
    }
}
?>

<!-- Mobile Trigger Button (visible only on md and below) -->
<div>
    <button id="mobile-trigger" 
            class="inline-flex items-center justify-center whitespace-nowrap rounded-md text-sm font-medium 
            transition-colors focus-visible:outline-none focus-visible:ring-1 
            focus-visible:ring-ring disabled:pointer-events-none disabled:opacity-50 
            border border-input bg-background shadow-sm 
            hover:bg-accent hover:text-accent-foreground w-9 h-8 relative skeleton-box">
        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" 
            stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" 
            class="lucide lucide-menu">
            <line x1="4" x2="20" y1="12" y2="12"></line>
            <line x1="4" x2="20" y1="6" y2="6"></line>
            <line x1="4" x2="20" y1="18" y2="18"></line>
        </svg>
        <span id="activeIncidentBadgeHamburger" class="hidden absolute -top-1 -right-1 bg-red-500 text-white text-xs min-w-[20px] h-5 flex items-center justify-center rounded-full font-semibold"></span>
    </button>
</div>

<!-- Mobile Overlay -->
<div id="mobile-overlay" class="fixed inset-0 hidden !z-[10000] bg-black/50 h-screen"></div>

<!-- Mobile Sidebar -->
<aside id="mobile-sidebar" class="fixed inset-y-0 left-0 !z-[10000] bg-[#fffdfd] border-r flex flex-col 
    transition-transform duration-300 ease-in-out w-[342px] h-screen -translate-x-full overflow-y-auto">
    <!-- Top Section-->
    <div class="flex flex-col flex-grow">
        <!-- Close Button -->
        <div class="absolute right-4 top-4">
            <button id="mobile-close" class="p-2 hover:bg-gray-100 rounded-lg transition-colors">
                <i class="fa-solid fa-xmark text-gray-500 text-xl skeleton-text"></i>
            </button>
        </div>

        <!-- Responsys Logo -->
        <div class="flex items-center w-full p-3 gap-3 sidebar-section transition-all duration-300">
            <div class="bg-[#D9D9D9] w-[56px] h-[56px] rounded-full shrink-0 flex items-center justify-center overflow-hidden">
                <img src="../../images/logo.png" alt="ResponSys" class="skeleton-box">
            </div>
            <div class="sidebar-content2 transition-all duration-300">
                <p class="font-semibold text-xl skeleton-text">Responsys</p>
                <p class="font-normal text-xs skeleton-text">Incident Management System</p>
            </div>
        </div>

        <!-- Profile -->
        <div class="profile-section flex items-center p-3 gap-3 w-full max-w-[304px] h-[74px] ring-1 ring-[#DDDDDD] rounded-xl mx-auto mt-8 mb-5 sidebar-section justify-start 
            <?php echo isActive('profile.php'); ?>">
            <div class="bg-[#D9D9D9] w-[43px] h-[43px] rounded-full overflow-hidden shrink-0" >
                <img src="<?php echo htmlspecialchars($profile_picture, ENT_QUOTES, 'UTF-8'); ?>Z>" alt="Profile Picture" class="skeleton-box">
            </div>
            <div class="sidebar-content transition-all duration-300 w-full">
                <p class="font-normal text-[17px] skeleton-text"><?php echo htmlspecialchars($fullName, ENT_QUOTES, 'UTF-8'); ?></p>
                <p class="font-normal text-xs text-[#6E6E6E] skeleton-text"><?php echo htmlspecialchars($position, ENT_QUOTES, 'UTF-8'); ?></p>
            </div>
        </div>

        <div class="flex p-4 gap-3 items-center w-full max-w-[304px] h-[44px] rounded-xl mx-auto menu-section2 hover:bg-indigo-100 hover:text-indigo-500 active:bg-indigo-100 focus:outline-none focus:ring focus:ring-indigo-300 
        transition-all duration-200 <?php echo isMapActive2() ? 'bg-indigo-100 text-indigo-500' : ''; ?>" id="maps-menu2">                
            <i class="fa-solid fa-location-dot skeleton-text"></i>
            <p class="font-normal text-[15px] sidebar-content2 skeleton-text">Maps</p>
            <div class="ml-auto flex items-center gap-2">
                <span id="activeIncidentBadgeDropdownMobile" class="hidden bg-red-500 text-white text-xs min-w-[20px] h-5 flex items-center justify-center rounded-full font-semibold skeleton-text"></span>
                <span class="sidebar-content2" id="maps-dropdown-icon">
                    <i class="fa-solid fa-caret-down w-6 h-6 skeleton-text" id="caret4"></i>
                </span>
            </div>
        </div>

        <!-- Dropdown -->
        <div id="dropdown-content2" class="max-h-0 overflow-hidden bg-gray-100 rounded-xl w-full max-w-[304px] mx-auto transition-all duration-500 ease-in-out">
            <div class="bg-gray-100">
                <a href="citizen_home" class="w-full no-underline">
                    <div class="flex gap-3 p-4 items-center hover:bg-indigo-100 hover:text-indigo-500 active:bg-indigo-100 focus:outline-none focus:ring focus:ring-indigo-300 menu-section
                    <?php echo isActive('citizen_home.php'); ?>" style="margin-lefy: 16px; margin-bottom: 10px !important;">
                        <i class="fa-solid fa-map-location-dot skeleton-text"></i>
                        <span class="font-normal text-[15px] w-full max-w-[304px] skeleton-text">Incident Map</span>
                        <span id="activeIncidentBadgeMobile" class="hidden ml-2 bg-red-500 text-white text-xs min-w-[20px] h-5 flex items-center justify-center rounded-full font-semibold skeleton-text"></span>
                    </div>
                </a>

                <a href="citizen_hazard_map" class="w-full no-underline">
                    <div class="flex gap-3 p-4 items-center hover:bg-indigo-100 hover:text-indigo-500 active:bg-indigo-100 focus:outline-none focus:ring focus:ring-indigo-300 menu-section
                    <?php echo isActive('citizen_hazard_map.php'); ?>" style="margin-lefy: 16px; margin-bottom: 0px !important;">
                        <i class="fa-solid fa-exclamation-circle skeleton-text"></i>
                        <p class="font-normal text-[15px] skeleton-text">Hazard Map</p>
                    </div>
                </a>
            </div>
        </div>

        <!-- Settings -->
        <a href="citizen-settings" class="w-full no-underline">
            <div class="flex p-4 gap-3 items-center w-full max-w-[304px] h-[44px] rounded-xl mx-auto menu-section2 
                hover:bg-indigo-100 hover:text-indigo-500 active:bg-indigo-100 focus:outline-none focus:ring focus:ring-indigo-300 transition-all duration-200 <?php echo isActive('citizen-settings.php'); ?>">
                <i class="fa-solid fa-gear skeleton-text"></i>
                <p class="font-normal text-[15px] sidebar-content skeleton-text">Settings</p>
            </div>
        </a>

        <div class="h-60 shrink-0"></div>

        <a href="../logout" class="w-full no-underline">
            <div class="flex p-4 gap-3 items-center w-full max-w-[304px] h-[44px] rounded-xl mx-auto menu-section
                hover:bg-red-100 hover:text-red-500 active:bg-red-100 focus:outline-none focus:ring focus:ring-red-300 transition-all duration-200 <?php echo isActive('../logout.php'); ?>">
                <i class="fa-solid fa-arrow-right-from-bracket skeleton-text"></i>
                <p class="font-normal text-[15px] sidebar-content skeleton-text">Logout</p>
            </div>
        </a>
    </div>
</aside>

<script>
    // Mobile sidebar elements
    const mobileTrigger = document.getElementById('mobile-trigger');
    const mobileSidebar = document.getElementById('mobile-sidebar');
    const mobileOverlay = document.getElementById('mobile-overlay');
    const mobileClose = document.getElementById('mobile-close');
    const helpButton = document.querySelector('.fixed.bottom-16.right-4');
    
    const mapsMenu2 = document.getElementById("maps-menu2");
    const dropdownContent2 = document.getElementById("dropdown-content2");
    const caretIcon4 = document.getElementById("caret4");

    let isDropdownOpen2 = false;
    
    // Function to reset mobile sidebar to default state
    const resetMobileSidebar = () => {
        // Reset ALL sidebar contents
        document.querySelectorAll('.sidebar-content2, .sidebar-content').forEach(el => {
            el.classList.remove('hidden', 'opacity-0', 'w-0');
            el.style.display = '';
            el.style.width = '';
        });
    
        // Reset ALL sections width including dropdown items
        document.querySelectorAll('.profile-section, .sidebar-section').forEach(el => {
            el.classList.remove('w-[80px]', 'justify-center', '!w-[45px]', '!w-[55px]');
            el.classList.add('w-[304px]', 'justify-start');
            el.style.width = '';
            
            // Reset text content within menu items
            const textElem = el.querySelector('p, span');
            if (textElem) {
                textElem.classList.remove('hidden');
                textElem.style.display = '';
            }
        });
    
        // Reset profile section specifically
        document.querySelectorAll('.profile-section').forEach(el => {
            el.classList.remove('w-[45px]', 'py-1');
            el.classList.add('max-w-[304px]', 'ring-1', 'ring-[#DDDDDD]', 'py-3', 'px-3');
        });
    
        // Reset dropdown menu items specifically
        document.querySelectorAll('#dropdown-content2').forEach(el => {
            // el.style.paddingLeft = '35px';
            if (el.classList.contains('bg-indigo-100')) {
                el.classList.add('text-indigo-500');
            }
        });
    
        // If on map page and a dropdown item is active
        if (isMapPage2) {
            dropdownContent2.classList.remove('max-h-0');
            dropdownContent2.classList.add('max-h-[200px]', 'mb-4');
            caretIcon4.classList.replace('fa-caret-down', 'fa-caret-up');
            mapsMenu2.classList.add('bg-indigo-100', 'text-indigo-500');
            isDropdownOpen2 = true;
        }
    };

    // Function to close mobile sidebar
    const closeMobileSidebar = () => {
        mobileSidebar.classList.add('-translate-x-full');
        mobileOverlay.classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
        // Reset dropdown states
        dropdownContent2.classList.remove('max-h-[200px]', 'mb-4');
        dropdownContent2.classList.add('max-h-0');
        caretIcon4.classList.replace('fa-caret-up', 'fa-caret-down');
        isDropdownOpen2 = false;
    };

    // Toggle mobile sidebar
    mobileTrigger?.addEventListener('click', () => {
        mobileSidebar.classList.toggle('-translate-x-full');
        mobileOverlay.classList.toggle('hidden');
        document.body.classList.toggle('overflow-hidden');
        resetMobileSidebar();
    });

    // Close button and overlay handlers
    mobileClose?.addEventListener('click', closeMobileSidebar);
    mobileOverlay?.addEventListener('click', closeMobileSidebar);

    // Check if we're on a map page
    const isMapPage2 = window.location.pathname.includes('citizen_home.php') || 
                     window.location.pathname.includes('citizen_hazard_map.php');

    // Initialize dropdown state based on current page
    if (isMapPage2) {
        dropdownContent2.classList.remove("max-h-0");
        dropdownContent2.classList.add("max-h-[200px]", "mb-4");
        caretIcon4.classList.remove("fa-caret-down");
        caretIcon4.classList.add("fa-caret-up");
        isDropdownOpen2 = true;
    }

    // Modified click outside handler
    document.addEventListener("click", function (event) {
        if (!mapsMenu2.contains(event.target) && 
            !dropdownContent2.contains(event.target) && 
            isDropdownOpen2) {
            dropdownContent2.classList.remove("max-h-[200px]", "mb-4");
            dropdownContent2.classList.add("max-h-0");
            caretIcon4.classList.remove("fa-caret-up");
            caretIcon4.classList.add("fa-caret-down");
            isDropdownOpen2 = false;
        }
    });

    // const caretPath2 = document.getElementById("caretPath2");
    mapsMenu2.addEventListener("click", () => {
        isDropdownOpen2 = !isDropdownOpen2;

        if (isDropdownOpen2) {
            dropdownContent2.classList.remove("max-h-0");
            dropdownContent2.classList.add("max-h-[200px]");
            dropdownContent2.classList.add("mb-4"); // Add margin when the dropdown is open
            caretIcon4.classList.remove("fa-caret-down");
            caretIcon4.classList.add("fa-caret-up");
            // Flip the SVG to "up"
        // caretPath.setAttribute("d", "M14.77 12.79a.75.75 0 01-1.06-.02L10 8.707l-3.71 4.06a.75.75 0 11-1.08-1.04l4.25-4.667a.75.75 0 011.08 0l4.25 4.667a.75.75 0 01-.02 1.06z");
        } else {
            dropdownContent2.classList.remove("max-h-[200px]");
            dropdownContent2.classList.add("max-h-0");
            dropdownContent2.classList.remove("mb-4"); // Add margin when the dropdown is open
            caretIcon4.classList.remove("fa-caret-up");
            caretIcon4.classList.add("fa-caret-down");
                    // Flip the SVG back to "down"
            // caretPath2.setAttribute("d", "M5.23 7.21a.75.75 0 011.06.02L10 11.293l3.71-4.06a.75.75 0 111.08 1.04l-4.25 4.667a.75.75 0 01-1.08 0L5.21 8.27a.75.75 0 01.02-1.06z");
        }
    });
</script>

<script>
    // Select all menu items
    const menuItems2 = document.querySelectorAll(".menu-section2");

    // Function to handle the active state toggle
    function handleActiveState(event) {
        // Remove active class from all menu items
        menuItems2.forEach(item => {
            item.classList.remove("bg-indigo-100", "text-indigo-500");
        });

        // Add active class to the clicked item
        event.currentTarget.classList.add("bg-indigo-100", "text-indigo-500");
    }

    // Add event listeners for click events on all menu items
    menuItems2.forEach(item => {
        item.addEventListener("click", handleActiveState);
    });
</script>
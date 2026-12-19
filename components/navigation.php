<?php
function isActive($page) {
    if($page === 'profile.php') {
        return basename($_SERVER['PHP_SELF']) === $page ? 'bg-indigo-100 text-indigo-500 ring-1 ring-indigo-400' 
                                                        : 'ring-1 ring-[#DDDDDD]';
    } else{
        return basename($_SERVER['PHP_SELF']) === $page ? 'bg-indigo-100 text-indigo-500' : '';
    }
}

function isMapActive() {
    $current = basename($_SERVER['PHP_SELF']);
    return ($current === 'incident_map.php' || $current === 'hazard_map.php');
}

function isMapActive2() {
    $current = basename($_SERVER['PHP_SELF']);
    return ($current === 'citizen_home.php' || $current === 'citizen_hazard_map.php');
}
?>
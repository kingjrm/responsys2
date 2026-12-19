<?php
session_start();

// Check if the request is to update activity
if (isset($_POST['action']) && $_POST['action'] === 'update_activity') {
    // Update the last activity timestamp in the session
    $_SESSION['last_activity'] = time();
}
?>
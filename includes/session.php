<?php
// Function to check if a session exists and start it if it doesn't
function init_session() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}
?>

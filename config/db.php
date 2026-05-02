<?php
define('DB_HOST', '127.0.0.1:3307');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'complaint_system');

// તમારા Enrollment 230210107069 (U=69) મુજબના SLA Rules
define('INITIAL_RESPONSE_SLA_HRS', 5); // 5 Hours
define('RESOLUTION_SLA_HRS', 36);      // 36 Hours

function getDBConnection() {
    static $conn = null;
    if ($conn === null) {
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        if ($conn->connect_error) {
            die('DB Connection Failed: ' . $conn->connect_error);
        }
        $conn->set_charset('utf8mb4');
    }
    return $conn;
}

function getDB() {
    return getDBConnection();
}
?>
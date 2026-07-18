<?php
// Mga eksaktong detalye sa koneksyon ng MySQL gikan sa imong InfinityFree account
$host = 'sql110.infinityfree.com'; // Ang MySQL Hostname gikan sa screenshot
$db_user = 'if0_37140188';         // Ang imong MySQL Username
$db_pass = '47rYLPJTwg3g'; // I-ilis dinhi ang imong tinuod nga password (makita sa imong Client Area)
$db_name = 'if0_37140188_iptv';    // Ang ngalan sa database nga imong gihimo

// Paghimo og koneksyon gamit ang mysqli
$conn = new mysqli($host, $db_user, $db_pass, $db_name);

// Susiha kon duna ba'y error sa koneksyon
if ($conn->connect_error) {
    error_log("Connection failed: " . $conn->connect_error);
    die("Duna'y problema sa pagkonektar sa server. Palihug sulayi pag-usab sa ulahi.");
}

// I-set ang charset ngadto sa utf8mb4 para sa saktong character display sa mga channel names
$conn->set_charset("utf8mb4");
?>
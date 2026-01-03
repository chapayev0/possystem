<?php
// index.php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// If logged in, load the POS system
require_once 'pos.php';
?>

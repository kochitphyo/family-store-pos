<?php
// index.php

require_once 'config/database.php';
require_once 'includes/functions.php';

if (isLoggedIn()) {
    if (isAdmin()) {
        header('Location: admin/dashboard.php');
    } else {
        header('Location: staff/dashboard.php');
    }
} else {
    header('Location: login.php');
}
exit();
?>
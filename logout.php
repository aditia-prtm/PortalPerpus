<?php
define('AUTH_PUBLIC', true);
require_once __DIR__ . '/config/database.php';

logoutUser();
header('Location: login.php');
exit;

<?php
require_once __DIR__ . '/auth.php';
logoutUser($pdo);
header('Location: login.php');
exit;

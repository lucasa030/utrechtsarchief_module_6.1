<?php
require __DIR__ . '/_boot.php';
csrf_check();
$_SESSION = [];
session_destroy();
header('Location: login.php');

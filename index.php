<?php
require_once __DIR__ . '/includes/functions.php';
redirect(!empty($_SESSION['role']) ? dashboard_path($_SESSION['role']) : 'auth/login.php');

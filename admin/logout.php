<?php
require_once __DIR__ . '/includes/auth.php';
session_destroy();
redirect(ADMIN_URL . '/login.php');

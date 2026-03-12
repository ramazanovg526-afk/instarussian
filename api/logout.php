<?php
require_once __DIR__ . '/includes/config.php';
auth_logout();
redirect(SITE_URL . '/login.php');

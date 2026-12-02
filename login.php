<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$loginRole = 'admin';
$loginRoles = ['admin_pusat', 'admin'];
$loginRoleLabel = 'Admin';
$loginIdentifierField = 'username';
$loginIdentifierLabel = 'Username';
$loginIdentifierType = 'text';
$dashboardUrl = 'index.php';
$pagePrefix = '../';
$assetPrefix = '../';
$homeUrl = '../index.php';
$adminExists = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='admin_pusat'")->fetchColumn() > 0;
require __DIR__ . '/../includes/login_form.php';

<?php
/**
 * 管理后台 - 权限认证
 */
require_once __DIR__ . '/../includes/functions.php';

session_start();

function is_logged_in() {
    return !empty($_SESSION['admin_id']);
}

function require_login() {
    if (!is_logged_in()) {
        if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest') {
            fail('未登录或会话已过期', 401);
        }
        header('Location: index.php');
        exit;
    }
}

function admin_user() {
    if (!is_logged_in()) return null;
    return ['id' => $_SESSION['admin_id'], 'username' => $_SESSION['admin_user'] ?? ''];
}

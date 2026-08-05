<?php
/**
 * PHP 内置服务器路由脚本
 * 用法：php -S localhost:8000 router.php
 * 作用：将 /api/xxx 请求转发到 api/index.php?action=xxx，其余交给内置服务器处理
 */
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$uri = trim($uri, '/');

// API 路由：/api/weather → api/index.php?action=weather
if (strpos($uri, 'api/') === 0 || $uri === 'api') {
    $action = substr($uri, 4); // 去掉 'api/'
    $_GET['action'] = $action;
    require __DIR__ . '/api/index.php';
    return true;
}

// admin 后台路由：交给对应 PHP 文件处理
if (strpos($uri, 'admin/') === 0 || $uri === 'admin') {
    $file = __DIR__ . '/' . $uri;
    if (is_file($file)) {
        return false; // 让内置服务器处理静态文件
    }
    // admin 目录默认 index.php
    if ($uri === 'admin') {
        require __DIR__ . '/admin/index.php';
        return true;
    }
    // admin/xxx → admin/xxx.php
    $phpFile = __DIR__ . '/' . $uri . '.php';
    if (is_file($phpFile)) {
        require $phpFile;
        return true;
    }
    // admin/api/xxx → admin/api 路由
    if (strpos($uri, 'admin/api') === 0) {
        require __DIR__ . '/admin/api.php';
        return true;
    }
}

// 其余请求交给内置服务器（index.php、静态资源等）
return false;

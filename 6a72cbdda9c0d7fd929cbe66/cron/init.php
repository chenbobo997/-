<?php
/**
 * 定时任务公共初始化
 * 所有 cron 脚本 require 此文件即可获得数据库与函数支持
 */
require_once __DIR__ . '/../includes/functions.php';

// CLI 模式下不输出 HTML
if (php_sapi_name() === 'cli') {
    ini_set('display_errors', '1');
    error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE);
}

function cron_log($task, $status, $msg = '') {
    log_cron($task, $status, $msg);
    if (php_sapi_name() === 'cli') {
        echo "[" . date('Y-m-d H:i:s') . "] [{$task}] [{$status}] {$msg}\n";
    }
}

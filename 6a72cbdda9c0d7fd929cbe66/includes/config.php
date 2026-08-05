<?php
/**
 * Agent人生工作台 - 全局配置文件
 * 版本：v1.2.9
 * 运行环境：PHP 8.2.31
 */

// 错误报告（生产环境可关闭）
error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE);
ini_set('display_errors', '1');

// 时区设置
date_default_timezone_set('Asia/Shanghai');

// 站点基础信息
define('SITE_NAME', 'Agent人生工作台');
define('SITE_VERSION', 'v1.2.9');
define('PHP_VERSION_REQUIRED', '8.2.31');

// 路径常量
define('ROOT_PATH', dirname(__DIR__));
define('INCLUDES_PATH', ROOT_PATH . '/includes');
define('DATA_PATH', ROOT_PATH . '/data');
define('ASSETS_PATH', ROOT_PATH . '/assets');

// 数据库配置（SQLite，文件型，无需额外服务）
define('DB_PATH', DATA_PATH . '/agent_workshop.db');
define('DB_DSN', 'sqlite:' . DB_PATH);

// 默认管理员账号（首次部署后请修改密码）
define('ADMIN_DEFAULT_USER', 'admin');
define('ADMIN_DEFAULT_PASS', 'admin123');

// RSS 资讯抓取配置
define('RSS_FETCH_INTERVAL', 3600);       // 抓取间隔（秒），默认1小时
define('RSS_FETCH_TIMEOUT', 15);          // 单源超时秒数
define('RSS_MAX_ITEMS_PER_SOURCE', 20);   // 单源最大条数

// 天气同步配置
define('WEATHER_SYNC_INTERVAL', 1800);    // 天气同步间隔（秒），默认30分钟

// 塔罗牌配置
define('TAROT_DAILY_RESET_HOUR', 0);      // 每日0点重置抽取

// AI文案配置（占位，实际接入时替换为真实API密钥）
define('AI_COPY_API_URL', '');
define('AI_COPY_API_KEY', '');

// 会话配置
define('SESSION_LIFETIME', 7200);          // 后台会话有效期2小时

// 确保数据目录存在
if (!is_dir(DATA_PATH)) {
    @mkdir(DATA_PATH, 0755, true);
}

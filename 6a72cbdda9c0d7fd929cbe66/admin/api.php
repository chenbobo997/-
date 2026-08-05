<?php
/**
 * 管理后台 - API 路由
 */
require_once __DIR__ . '/auth.php';

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-Requested-With');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit;

$action = gp('action', '');
if (!$action) {
    $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    $path = trim($path, '/');
    if (strpos($path, 'admin/api') === 0) $path = substr($path, strlen('admin/api'));
    $action = trim($path, '/');
}
$method = $_SERVER['REQUEST_METHOD'];

// 登录相关接口无需鉴权
if ($action === 'login') { handle_login(); exit; }

// 其余接口需要登录
require_login();

switch ($action) {
    case 'logout':          handle_logout(); break;
    case 'dashboard':       handle_dashboard(); break;
    // 内容管理 - action名与前端表名一致
    case 'content_quotes':             handle_content('quotes'); break;
    case 'content_news_items':         handle_content('news_items'); break;
    case 'content_copywriting_records':handle_content('copywriting_records'); break;
    case 'content_mood_notes':         handle_content('mood_notes'); break;
    case 'content_tarot_cards':        handle_content('tarot_cards'); break;
    case 'content_festivals':          handle_content('festivals'); break;
    case 'content_weather_cities':     handle_content('weather_cities'); break;
    case 'content_rss_sources':        handle_content('rss_sources'); break;
    // 八字档案
    case 'bazi':            handle_bazi(); break;
    // 规则配置
    case 'rules_news':      handle_rules('news_block_keywords', 'keyword'); break;
    case 'rules_copy':      handle_config_table('copywriting_rules'); break;
    case 'rules_almanac':   handle_config_table('almanac_config'); break;
    case 'rules_period':    handle_config_table('menstruation_config'); break;
    case 'rules_tarot':     handle_config_table('tarot_rules'); break;
    // 系统设置
    case 'settings':        handle_settings(); break;
    case 'admin_users':     handle_admin_users(); break;
    // 运维中心
    case 'cron_logs':       handle_logs('cron_logs'); break;
    case 'system_logs':     handle_logs('system_logs'); break;
    case 'cache_clear':     handle_cache_clear(); break;
    case 'backup':          handle_backup(); break;
    case 'run_cron':        handle_run_cron(); break;
    default:                fail('未知接口: ' . $action, 404);
}

// ====== 登录/登出 ======
function handle_login() {
    $body = post_body();
    $username = $body['username'] ?? '';
    $password = $body['password'] ?? '';
    if (!$username || !$password) fail('请输入账号密码');
    $pdo = db();
    $stmt = $pdo->prepare("SELECT * FROM admin_users WHERE username=?");
    $stmt->execute([$username]);
    $user = $stmt->fetch();
    if (!$user || !password_verify($password, $user['password'])) {
        log_system('warning', 'auth', "登录失败: {$username}");
        fail('账号或密码错误');
    }
    $_SESSION['admin_id'] = $user['id'];
    $_SESSION['admin_user'] = $user['username'];
    $pdo->prepare("UPDATE admin_users SET last_login=datetime('now','localtime') WHERE id=?")->execute([$user['id']]);
    log_system('info', 'auth', "登录成功: {$username}");
    ok(['username' => $user['username']], '登录成功');
}

function handle_logout() {
    session_destroy();
    ok(null, '已退出登录');
}

// ====== 仪表盘 ======
function handle_dashboard() {
    $pdo = db();
    $stats = [
        'todo_pending' => (int)$pdo->query("SELECT COUNT(*) FROM todos WHERE status=0")->fetchColumn(),
        'todo_total' => (int)$pdo->query("SELECT COUNT(*) FROM todos")->fetchColumn(),
        'copywriting' => (int)$pdo->query("SELECT COUNT(*) FROM copywriting_records")->fetchColumn(),
        'news' => (int)$pdo->query("SELECT COUNT(*) FROM news_items")->fetchColumn(),
        'mood' => (int)$pdo->query("SELECT COUNT(*) FROM mood_notes")->fetchColumn(),
        'tarot_draws' => (int)$pdo->query("SELECT COUNT(*) FROM tarot_draws")->fetchColumn(),
        'bazi' => (int)$pdo->query("SELECT COUNT(*) FROM bazi_profiles")->fetchColumn(),
        'quotes' => (int)$pdo->query("SELECT COUNT(*) FROM quotes")->fetchColumn(),
        'cities' => (int)$pdo->query("SELECT COUNT(*) FROM weather_cities")->fetchColumn(),
    ];
    // RSS抓取状态
    $rss_total = (int)$pdo->query("SELECT COUNT(*) FROM rss_sources")->fetchColumn();
    $rss_normal = (int)$pdo->query("SELECT COUNT(*) FROM rss_sources WHERE status=1")->fetchColumn();
    $rss_error = (int)$pdo->query("SELECT COUNT(*) FROM rss_sources WHERE status=2")->fetchColumn();
    $stats['rss_total'] = $rss_total;
    $stats['rss_normal'] = $rss_normal;
    $stats['rss_error'] = $rss_error;
    // 最近抓取时间
    $last_fetch = $pdo->query("SELECT executed_at FROM cron_logs WHERE task_name='rss_fetch' AND status='success' ORDER BY id DESC LIMIT 1")->fetchColumn();
    $stats['last_rss_fetch'] = $last_fetch ?: '暂无记录';
    // PHP版本与服务器时间
    $stats['php_version'] = PHP_VERSION;
    $stats['server_time'] = date('Y-m-d H:i:s');
    ok($stats);
}

// ====== 通用内容管理 CRUD ======
function handle_content($table) {
    $pdo = db();
    $method = $_SERVER['REQUEST_METHOD'];
    // 各表显示字段映射
    $display = [
        'quotes' => ['id','content_cn','content_en','status','created_at'],
        'news_items' => ['id','category','title','source_name','published_at','is_blocked'],
        'copywriting_records' => ['id','platform','topic','style','word_count','created_at'],
        'mood_notes' => ['id','mood_type','content','created_at'],
        'tarot_cards' => ['id','card_name','arcana','suit','status'],
        'festivals' => ['id','name','festival_date','is_lunar','status'],
        'weather_cities' => ['id','city_name','city_code','is_default','status'],
        'rss_sources' => ['id','name','category','status','last_fetch_at'],
    ];
    $fields = $display[$table] ?? ['id'];

    if ($method === 'GET') {
        $id = (int)gp('id');
        if ($id) {
            $stmt = $pdo->prepare("SELECT * FROM {$table} WHERE id=?");
            $stmt->execute([$id]);
            ok($stmt->fetch());
            return;
        }
        $page = max(1, (int)gp('page', 1));
        $size = min(100, (int)gp('size', 20));
        $offset = ($page - 1) * $size;
        $total = (int)$pdo->query("SELECT COUNT(*) FROM {$table}")->fetchColumn();
        $rows = $pdo->query("SELECT * FROM {$table} ORDER BY id DESC LIMIT {$size} OFFSET {$offset}")->fetchAll();
        ok(['list' => $rows, 'total' => $total, 'page' => $page, 'size' => $size, 'fields' => $fields]);
    } elseif ($method === 'POST') {
        $body = post_body();
        unset($body['id']);
        if (empty($body)) fail('无数据');
        $cols = array_keys($body);
        $vals = array_values($body);
        $placeholders = implode(',', array_fill(0, count($cols), '?'));
        $colsStr = implode(',', $cols);
        $stmt = $pdo->prepare("INSERT INTO {$table} ({$colsStr}) VALUES ({$placeholders})");
        $stmt->execute($vals);
        ok(['id' => $pdo->lastInsertId()], '新增成功');
    } elseif ($method === 'PUT') {
        $body = post_body();
        $id = (int)($body['id'] ?? gp('id'));
        if (!$id) fail('缺少ID');
        unset($body['id']);
        if (empty($body)) fail('无更新数据');
        $sets = implode(',', array_map(fn($c) => "{$c}=?", array_keys($body)));
        $vals = array_values($body);
        $vals[] = $id;
        $stmt = $pdo->prepare("UPDATE {$table} SET {$sets} WHERE id=?");
        $stmt->execute($vals);
        ok(null, '更新成功');
    } elseif ($method === 'DELETE') {
        $id = (int)gp('id');
        $stmt = $pdo->prepare("DELETE FROM {$table} WHERE id=?");
        $stmt->execute([$id]);
        ok(null, '删除成功');
    }
}

// ====== 八字档案 ======
function handle_bazi() {
    $pdo = db();
    $method = $_SERVER['REQUEST_METHOD'];
    if ($method === 'GET') {
        $rows = $pdo->query("SELECT * FROM bazi_profiles ORDER BY id DESC")->fetchAll();
        ok($rows);
    } elseif ($method === 'POST') {
        $body = post_body();
        $stmt = $pdo->prepare("INSERT INTO bazi_profiles (name,gender,birth_date,birth_time,bazi_text,five_elements,constitution,tea_recommend,diet_advice,exercise_advice,notes) VALUES (?,?,?,?,?,?,?,?,?,?,?)");
        $stmt->execute([
            $body['name']??'', $body['gender']??'男', $body['birth_date']??'', $body['birth_time']??'',
            $body['bazi_text']??'', $body['five_elements']??'', $body['constitution']??'',
            $body['tea_recommend']??'', $body['diet_advice']??'', $body['exercise_advice']??'', $body['notes']??''
        ]);
        ok(['id'=>$pdo->lastInsertId()], '添加成功');
    } elseif ($method === 'PUT') {
        $body = post_body();
        $id = (int)$body['id'];
        $stmt = $pdo->prepare("UPDATE bazi_profiles SET name=?,gender=?,birth_date=?,birth_time=?,bazi_text=?,five_elements=?,constitution=?,tea_recommend=?,diet_advice=?,exercise_advice=?,notes=? WHERE id=?");
        $stmt->execute([
            $body['name']??'', $body['gender']??'男', $body['birth_date']??'', $body['birth_time']??'',
            $body['bazi_text']??'', $body['five_elements']??'', $body['constitution']??'',
            $body['tea_recommend']??'', $body['diet_advice']??'', $body['exercise_advice']??'', $body['notes']??'', $id
        ]);
        ok(null, '更新成功');
    } elseif ($method === 'DELETE') {
        $id = (int)gp('id');
        $pdo->prepare("DELETE FROM bazi_profiles WHERE id=?")->execute([$id]);
        ok(null, '删除成功');
    }
}

// ====== 屏蔽关键词管理 ======
function handle_rules($table, $label_col) {
    $pdo = db();
    $method = $_SERVER['REQUEST_METHOD'];
    if ($method === 'GET') {
        ok($pdo->query("SELECT * FROM {$table} ORDER BY id DESC")->fetchAll());
    } elseif ($method === 'POST') {
        $val = pp($label_col);
        if (!$val) fail('内容不能为空');
        $stmt = $pdo->prepare("INSERT INTO {$table} ({$label_col}) VALUES (?)");
        $stmt->execute([$val]);
        ok(null, '已添加');
    } elseif ($method === 'DELETE') {
        $id = (int)gp('id');
        $pdo->prepare("DELETE FROM {$table} WHERE id=?")->execute([$id]);
        ok(null, '已删除');
    }
}

// ====== 配置表管理（key-value） ======
function handle_config_table($table) {
    $pdo = db();
    $method = $_SERVER['REQUEST_METHOD'];
    $key_col = 'config_key';
    $val_col = 'config_value';
    $desc_col = 'config_desc';
    if ($method === 'GET') {
        ok($pdo->query("SELECT * FROM {$table} ORDER BY id")->fetchAll());
    } elseif ($method === 'PUT') {
        $body = post_body();
        foreach ($body as $k => $v) {
            set_setting($table, $k, $v);
        }
        ok(null, '配置已保存');
    }
}

// ====== 系统设置 ======
function handle_settings() {
    $pdo = db();
    $method = $_SERVER['REQUEST_METHOD'];
    if ($method === 'GET') {
        ok($pdo->query("SELECT * FROM system_settings ORDER BY id")->fetchAll());
    } elseif ($method === 'PUT') {
        $body = post_body();
        foreach ($body as $k => $v) {
            set_setting('system_settings', $k, $v);
        }
        ok(null, '设置已保存');
    }
}

// ====== 管理员账号 ======
function handle_admin_users() {
    $pdo = db();
    $method = $_SERVER['REQUEST_METHOD'];
    if ($method === 'GET') {
        $rows = $pdo->query("SELECT id, username, last_login, created_at FROM admin_users ORDER BY id")->fetchAll();
        ok($rows);
    } elseif ($method === 'POST') {
        $body = post_body();
        if (empty($body['username']) || empty($body['password'])) fail('请输入账号密码');
        $stmt = $pdo->prepare("INSERT INTO admin_users (username, password) VALUES (?, ?)");
        $stmt->execute([$body['username'], password_hash($body['password'], PASSWORD_DEFAULT)]);
        ok(null, '账号已创建');
    } elseif ($method === 'PUT') {
        $body = post_body();
        $id = (int)$body['id'];
        if (!empty($body['password'])) {
            $stmt = $pdo->prepare("UPDATE admin_users SET password=? WHERE id=?");
            $stmt->execute([password_hash($body['password'], PASSWORD_DEFAULT), $id]);
            ok(null, '密码已修改');
        }
        fail('未提供新密码');
    } elseif ($method === 'DELETE') {
        $id = (int)gp('id');
        if ($id == $_SESSION['admin_id']) fail('不能删除当前登录账号');
        $pdo->prepare("DELETE FROM admin_users WHERE id=?")->execute([$id]);
        ok(null, '已删除');
    }
}

// ====== 日志查看 ======
function handle_logs($table) {
    $pdo = db();
    $page = max(1, (int)gp('page', 1));
    $size = min(200, (int)gp('size', 50));
    $offset = ($page - 1) * $size;
    $total = (int)$pdo->query("SELECT COUNT(*) FROM {$table}")->fetchColumn();
    $rows = $pdo->query("SELECT * FROM {$table} ORDER BY id DESC LIMIT {$size} OFFSET {$offset}")->fetchAll();
    ok(['list' => $rows, 'total' => $total, 'page' => $page, 'size' => $size]);
}

// ====== 清理缓存 ======
function handle_cache_clear() {
    // 清理7天前的天气数据缓存
    $pdo = db();
    $pdo->exec("DELETE FROM weather_data WHERE synced_at < datetime('now','localtime','-7 days')");
    log_system('info', 'cache', '缓存已清理');
    ok(null, '缓存清理完成');
}

// ====== 数据备份 ======
function handle_backup() {
    $db_path = DB_PATH;
    if (!file_exists($db_path)) fail('数据库文件不存在');
    $backup_name = 'agent_workshop_' . date('Ymd_His') . '.db';
    $backup_path = DATA_PATH . '/backups/' . $backup_name;
    if (!is_dir(dirname($backup_path))) @mkdir(dirname($backup_path), 0755, true);
    if (copy($db_path, $backup_path)) {
        log_system('info', 'backup', "数据库已备份: {$backup_name}");
        ok(['file' => $backup_name, 'size' => filesize($backup_path)], '备份成功');
    }
    fail('备份失败');
}

// ====== 手动触发定时任务 ======
function handle_run_cron() {
    $task = pp('task', '');
    if (empty($task)) $task = gp('task', '');
    $allowed = ['rss_fetch', 'weather_sync', 'tarot_draw'];
    if (!in_array($task, $allowed)) fail('未知任务: ' . $task);
    $cron_file = ROOT_PATH . '/cron/' . $task . '.php';
    if (!file_exists($cron_file)) fail('任务脚本不存在: ' . $task);
    
    // 直接执行脚本（同步方式，确保结果可查）
    log_system('info', 'cron', "手动触发任务: {$task}");
    
    // 使用输出缓冲捕获执行结果
    ob_start();
    try {
        include $cron_file;
        $output = ob_get_clean();
        ok(['output' => $output], '任务执行完成');
    } catch (\Throwable $e) {
        ob_end_clean();
        log_system('error', 'cron', "任务 {$task} 执行异常: " . $e->getMessage());
        fail('执行异常: ' . $e->getMessage());
    }
}

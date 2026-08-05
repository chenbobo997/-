<?php
/**
 * Agent人生工作台 - API 路由入口
 * 所有前端请求统一经此路由分发
 */
require_once __DIR__ . '/../includes/functions.php';

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit;

// 解析 action：优先 query 参数，其次 PATH_INFO
$action = gp('action', '');
if (!$action) {
    $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    $path = trim($path, '/');
    // 去掉 api/ 前缀
    if (strpos($path, 'api/') === 0) $path = substr($path, 4);
    $action = $path;
}
$method = $_SERVER['REQUEST_METHOD'];

switch ($action) {
    case 'weather':       handle_weather($method); break;
    case 'quote':         handle_quote($method); break;
    case 'todo':          handle_todo($method); break;
    case 'festival':      handle_festival($method); break;
    case 'news':          handle_news($method); break;
    case 'news_block':    handle_news_block($method); break;
    case 'almanac':       handle_almanac($method); break;
    case 'copywriting':   handle_copywriting($method); break;
    case 'health':        handle_health($method); break;
    case 'menstruation':  handle_menstruation($method); break;
    case 'mood':          handle_mood($method); break;
    case 'tarot':         handle_tarot($method); break;
    case 'settings':      handle_settings($method); break;
    default:              fail('未知接口: ' . $action, 404);
}

// ====== 天气预警+预报 ======
function handle_weather($method) {
    $city = gp('city', '');
    if (!$city) $city = get_setting('user_preferences', 'default_city', '北京');
    $pdo = db();
    // 查城市配置
    $stmt = $pdo->prepare("SELECT * FROM weather_cities WHERE city_name=? AND status=1 LIMIT 1");
    $stmt->execute([$city]);
    $cityRow = $stmt->fetch();
    if (!$cityRow) {
        $stmt = $pdo->query("SELECT * FROM weather_cities WHERE is_default=1 AND status=1 LIMIT 1");
        $cityRow = $stmt->fetch();
        if (!$cityRow) $cityRow = ['id'=>0, 'city_name'=>$city];
    }
    // 优先取数据库缓存
    $stmt = $pdo->prepare("SELECT data_json FROM weather_data WHERE city_id=? ORDER BY id DESC LIMIT 1");
    $stmt->execute([$cityRow['id']]);
    $cached = $stmt->fetchColumn();
    $weather = $cached ? json_decode($cached, true) : null;
    if (!$weather) {
        $weather = mock_weather($cityRow['city_name']);
    }
    // 预警数据
    $stmt = $pdo->prepare("SELECT * FROM weather_alerts WHERE city_id=? ORDER BY id DESC LIMIT 1");
    $stmt->execute([$cityRow['id']]);
    $alertRow = $stmt->fetch();
    if ($alertRow) {
        $weather['alert'] = [
            'has_alert' => true,
            'type' => $alertRow['alert_type'],
            'level' => $alertRow['alert_level'],
            'title' => $alertRow['alert_title'],
            'content' => $alertRow['alert_content'],
            'publish_time' => $alertRow['publish_time'],
            'effective_period' => $alertRow['effective_period'],
        ];
    } else {
        $weather['alert'] = mock_weather_alert($cityRow['city_name']);
    }
    ok($weather);
}

// ====== 每日语录 ======
function handle_quote($method) {
    $pdo = db();
    $refresh = gp('refresh', '0');
    if ($refresh) {
        $stmt = $pdo->query("SELECT * FROM quotes WHERE status=1 ORDER BY RANDOM() LIMIT 1");
    } else {
        // 每日固定（基于日期）
        $today = date('Y-m-d');
        $stmt = $pdo->query("SELECT COUNT(*) FROM quotes WHERE status=1");
        $total = (int)$stmt->fetchColumn();
        $offset = abs(crc32($today)) % max(1, $total);
        $stmt = $pdo->prepare("SELECT * FROM quotes WHERE status=1 LIMIT 1 OFFSET ?");
        $stmt->execute([$offset]);
    }
    $quote = $stmt->fetch();
    if (!$quote) {
        ok(['content_cn' => '每一天都值得被认真对待。', 'content_en' => 'Every day is worth living seriously.']);
        return;
    }
    ok(['content_cn' => $quote['content_cn'], 'content_en' => $quote['content_en']]);
}

// ====== 待办事项 ======
function handle_todo($method) {
    $pdo = db();
    if ($method === 'GET') {
        $rows = $pdo->query("SELECT * FROM todos ORDER BY sort_order, id DESC")->fetchAll();
        ok($rows);
    } elseif ($method === 'POST') {
        $title = pp('title');
        if (!$title) fail('请输入待办内容');
        $stmt = $pdo->prepare("INSERT INTO todos (title) VALUES (?)");
        $stmt->execute([$title]);
        ok(['id' => $pdo->lastInsertId()], '添加成功');
    } elseif ($method === 'PUT') {
        $body = post_body();
        $id = (int)($body['id'] ?? 0);
        $action = $body['action'] ?? '';
        if ($action === 'toggle') {
            $stmt = $pdo->prepare("UPDATE todos SET status = CASE status WHEN 0 THEN 1 ELSE 0 END, completed_at = CASE status WHEN 0 THEN datetime('now','localtime') ELSE NULL END WHERE id=?");
            $stmt->execute([$id]);
            ok(null, '更新成功');
        }
        fail('未知操作');
    } elseif ($method === 'DELETE') {
        $body = post_body();
        $id = (int)($body['id'] ?? gp('id'));
        if (!$id) fail('缺少ID');
        $stmt = $pdo->prepare("DELETE FROM todos WHERE id=?");
        $stmt->execute([$id]);
        ok(null, '删除成功');
    }
}

// ====== 节日倒计时 ======
function handle_festival($method) {
    $pdo = db();
    $today = date('Y-m-d');
    $rows = $pdo->query("SELECT * FROM festivals WHERE status=1 AND festival_date >= '{$today}' ORDER BY festival_date LIMIT 8")->fetchAll();
    foreach ($rows as &$f) {
        $f['days_left'] = days_between($f['festival_date'], $today);
    }
    ok($rows);
}

// ====== 新闻资讯 ======
function handle_news($method) {
    $pdo = db();
    $id = (int)gp('id');
    if ($id) {
        $stmt = $pdo->prepare("SELECT * FROM news_items WHERE id=?");
        $stmt->execute([$id]);
        ok($stmt->fetch());
        return;
    }
    $category = gp('category', '');
    $sql = "SELECT * FROM news_items WHERE is_blocked=0";
    $params = [];
    if ($category && $category !== '综合') {
        $sql .= " AND category=?";
        $params[] = $category;
    }
    $sql .= " ORDER BY published_at DESC, id DESC LIMIT 50";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    ok($stmt->fetchAll());
}

// ====== 资讯屏蔽词 ======
function handle_news_block($method) {
    $pdo = db();
    if ($method === 'GET') {
        ok($pdo->query("SELECT * FROM news_block_keywords ORDER BY id DESC")->fetchAll());
    } elseif ($method === 'POST') {
        $kw = pp('keyword');
        if (!$kw) fail('请输入关键词');
        // 去重
        $stmt = $pdo->prepare("SELECT id FROM news_block_keywords WHERE keyword=?");
        $stmt->execute([$kw]);
        if ($stmt->fetch()) fail('该屏蔽词已存在');
        $stmt = $pdo->prepare("INSERT INTO news_block_keywords (keyword) VALUES (?)");
        $stmt->execute([$kw]);
        // 应用屏蔽：标记匹配的资讯
        $stmt = $pdo->prepare("UPDATE news_items SET is_blocked=1 WHERE title LIKE ? OR summary LIKE ?");
        $like = "%{$kw}%";
        $stmt->execute([$like, $like]);
        ok(null, '已添加并应用屏蔽');
    } elseif ($method === 'DELETE') {
        $id = (int)gp('id');
        $stmt = $pdo->prepare("DELETE FROM news_block_keywords WHERE id=?");
        $stmt->execute([$id]);
        ok(null, '已删除屏蔽词');
    }
}

// ====== 黄历宜忌 ======
function handle_almanac($method) {
    $date = gp('date', date('Y-m-d'));
    $ts = strtotime($date);
    $ganzhi = get_ganzhi_year((int)date('Y', $ts));
    $lunar = solar_to_lunar($date);
    $term = get_current_solar_term($date);
    $weekdays = ['日','一','二','三','四','五','六'];
    $weekday = '星期' . $weekdays[(int)date('w', $ts)];
    // 从配置取宜忌事项池
    $yi_pool = explode(',', get_setting('almanac_config', 'yi_items', '祭祀,祈福,出行'));
    $ji_pool = explode(',', get_setting('almanac_config', 'ji_items', '开市,动土,嫁娶'));
    // 基于日期种子随机抽取若干
    $seed = crc32($date);
    mt_srand($seed);
    shuffle($yi_pool); shuffle($ji_pool);
    $yi = array_slice($yi_pool, 0, min(5, count($yi_pool)));
    $ji = array_slice($ji_pool, 0, min(5, count($ji_pool)));
    mt_srand();
    $gods = explode(',', get_setting('almanac_config', 'gods', '财神,喜神,福神'));
    ok([
        'date' => $date,
        'weekday' => $weekday,
        'lunar' => $lunar,
        'ganzhi' => $ganzhi['ganzhi'],
        'zodiac' => $ganzhi['zodiac'],
        'solar_term' => $term,
        'yi' => $yi,
        'ji' => $ji,
        'gods' => $gods,
    ]);
}

// ====== 智能文案 ======
function handle_copywriting($method) {
    $pdo = db();
    if ($method === 'GET') {
        $id = (int)gp('id');
        if ($id) {
            $stmt = $pdo->prepare("SELECT * FROM copywriting_records WHERE id=?");
            $stmt->execute([$id]);
            ok($stmt->fetch());
            return;
        }
        $rows = $pdo->query("SELECT * FROM copywriting_records ORDER BY id DESC LIMIT 50")->fetchAll();
        ok($rows);
    } elseif ($method === 'POST') {
        $body = post_body();
        if (empty($body['topic'])) fail('请输入文案主题');
        // 生成文案
        if (defined('AI_COPY_API_KEY') && AI_COPY_API_KEY) {
            // 实际调用AI API（此处为占位，结构已就绪）
            $result = generate_copy_mock($body);
        } else {
            $result = generate_copy_mock($body);
        }
        $content = ($result['title'] ? "【{$result['title']}】\n\n" : '') . $result['content'];
        $stmt = $pdo->prepare("INSERT INTO copywriting_records (platform, topic, industry, style, word_count, keywords, emoji_enabled, content) VALUES (?,?,?,?,?,?,?,?)");
        $stmt->execute([
            $body['platform'] ?? '朋友圈',
            $body['topic'] ?? '',
            $body['industry'] ?? '',
            $body['style'] ?? '种草',
            (int)($body['word_count'] ?? 500),
            $body['keywords'] ?? '',
            !empty($body['emoji_enabled']) ? 1 : 0,
            $content,
        ]);
        ok(['title' => $result['title'], 'content' => $content, 'id' => $pdo->lastInsertId()], '生成成功');
    }
}

// ====== 八字养生 ======
function handle_health($method) {
    $pdo = db();
    // 取第一条档案作为当前用户档案（单用户场景）
    $profile = $pdo->query("SELECT * FROM bazi_profiles ORDER BY id LIMIT 1")->fetch();
    $term = get_current_solar_term();
    ok([
        'profile' => $profile ?: null,
        'solar_term' => $term['current'],
    ]);
}

// ====== 月经周期 ======
function handle_menstruation($method) {
    $pdo = db();
    if ($method === 'POST') {
        $body = post_body();
        $start = $body['start_date'] ?? '';
        $end = $body['end_date'] ?? '';
        if (!$start) fail('请选择开始日期');
        $duration = $end ? days_between($end, $start) + 1 : 0;
        $stmt = $pdo->prepare("INSERT INTO menstruation_records (start_date, end_date, duration, cycle_length) VALUES (?,?,?,?)");
        $cycle_len = (int)get_setting('menstruation_config', 'default_cycle_length', '28');
        $stmt->execute([$start, $end, $duration, $cycle_len]);
        ok(null, '记录已添加');
        return;
    }
    // GET
    $records = $pdo->query("SELECT * FROM menstruation_records ORDER BY start_date DESC")->fetchAll();
    $cycle_len = (int)get_setting('menstruation_config', 'default_cycle_length', '28');
    $period_dur = (int)get_setting('menstruation_config', 'default_period_duration', '5');
    $luteal_len = (int)get_setting('menstruation_config', 'luteal_phase_length', '14');
    $ovulation_off = (int)get_setting('menstruation_config', 'ovulation_offset', '14');

    $result = ['records' => $records];
    if (!empty($records)) {
        $last_start = $records[0]['start_date'];
        $days_since = days_between(date('Y-m-d'), $last_start);
        if ($days_since < 0) $days_since = 0;
        $phase = get_menstruation_phase($days_since, $cycle_len, $period_dur, $luteal_len);
        $result['phase'] = $phase;
        // 下次经期
        $next_period_date = date('Y-m-d', strtotime($last_start . " +{$cycle_len} days"));
        $result['next_period'] = [
            'date' => $next_period_date,
            'days' => max(0, days_between($next_period_date, date('Y-m-d'))),
        ];
        // 排卵日
        $ovulation_date = date('Y-m-d', strtotime($last_start . " +{$ovulation_off} days"));
        $result['ovulation'] = ['date' => $ovulation_date];
        // 易孕期
        $fertile_before = (int)get_setting('menstruation_config', 'fertile_window_before', '5');
        $fertile_after = (int)get_setting('menstruation_config', 'fertile_window_after', '1');
        $result['fertile'] = [
            'start' => date('Y-m-d', strtotime($ovulation_date . " -{$fertile_before} days")),
            'end' => date('Y-m-d', strtotime($ovulation_date . " +{$fertile_after} days")),
        ];
        // 平均数据
        $avg = $pdo->query("SELECT AVG(cycle_length) as avg_cycle, AVG(duration) as avg_dur FROM menstruation_records WHERE duration>0")->fetch();
        $result['avg_cycle'] = $avg['avg_cycle'] ? round($avg['avg_cycle']) : $cycle_len;
        $result['avg_duration'] = $avg['avg_dur'] ? round($avg['avg_dur']) : $period_dur;
    }
    ok($result);
}

// ====== 心情树洞 ======
function handle_mood($method) {
    $pdo = db();
    if ($method === 'GET') {
        ok($pdo->query("SELECT * FROM mood_notes ORDER BY id DESC LIMIT 100")->fetchAll());
    } elseif ($method === 'POST') {
        $body = post_body();
        $content = $body['content'] ?? '';
        $mood = $body['mood_type'] ?? '平静';
        if (!$content) fail('请输入心情内容');
        $stmt = $pdo->prepare("INSERT INTO mood_notes (mood_type, content) VALUES (?, ?)");
        $stmt->execute([$mood, $content]);
        ok(null, '已记录到树洞');
    }
}

// ====== 每日塔罗 ======
function handle_tarot($method) {
    $pdo = db();
    $date = gp('date', date('Y-m-d'));
    // 检查当天是否已抽取
    $stmt = $pdo->prepare("SELECT * FROM tarot_draws WHERE draw_date=? ORDER BY id DESC LIMIT 1");
    $stmt->execute([$date]);
    $draw = $stmt->fetch();
    if ($draw) {
        $card_stmt = $pdo->prepare("SELECT * FROM tarot_cards WHERE id=?");
        $card_stmt->execute([$draw['card_id']]);
        $card = $card_stmt->fetch();
        ok([
            'card' => $card,
            'orientation' => $draw['orientation'],
            'interpretation' => $draw['interpretation'],
            'advice' => $draw['advice'],
            'draw_date' => $draw['draw_date'],
        ]);
        return;
    }
    // 当天未抽取，生成并记录
    $result = daily_tarot_seed($date);
    $stmt = $pdo->prepare("INSERT INTO tarot_draws (card_id, orientation, draw_date, interpretation, advice) VALUES (?,?,?,?,?)");
    $stmt->execute([$result['card']['id'], $result['orientation'], $date, $result['interpretation'], $result['advice']]);
    ok($result);
}

// ====== 偏好设置 ======
function handle_settings($method) {
    $pdo = db();
    if ($method === 'GET') {
        $rows = $pdo->query("SELECT pref_key, pref_value FROM user_preferences")->fetchAll();
        $prefs = [];
        foreach ($rows as $r) $prefs[$r['pref_key']] = $r['pref_value'];
        ok($prefs);
    } elseif ($method === 'PUT') {
        $body = post_body();
        foreach ($body as $k => $v) {
            set_setting('user_preferences', $k, $v);
        }
        ok(null, '设置已保存');
    }
}

<?php
/**
 * Agent人生工作台 - 公共函数库
 */

require_once __DIR__ . '/db.php';

/**
 * JSON输出
 */
function json_out($data, $code = 200) {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/** 统一成功响应 */
function ok($data = null, $msg = '操作成功') {
    json_out(['code' => 0, 'msg' => $msg, 'data' => $data]);
}

/** 统一失败响应 */
function fail($msg = '操作失败', $code = 1) {
    json_out(['code' => $code, 'msg' => $msg, 'data' => null]);
}

/** 获取GET参数 */
function gp($key, $default = '') {
    return isset($_GET[$key]) ? trim($_GET[$key]) : $default;
}

/** 获取POST参数（支持JSON body） */
function pp($key, $default = '') {
    if (!empty($_POST[$key])) return trim($_POST[$key]);
    static $cached_body = null;
    if ($cached_body === null) {
        $raw = file_get_contents('php://input');
        $cached_body = json_decode($raw, true) ?: [];
    }
    if (is_array($cached_body) && isset($cached_body[$key])) return trim($cached_body[$key]);
    return $default;
}

/** 获取原始POST body */
function post_body() {
    static $cached = null;
    if ($cached === null) {
        $cached = json_decode(file_get_contents('php://input'), true) ?: [];
    }
    return $cached;
}

/**
 * 农历日期转换（简化版，基于查表/算法）
 * 返回农历字符串
 */
function solar_to_lunar($date_str = '') {
    $date = $date_str ? strtotime($date_str) : time();
    // 简化处理：返回模拟农历日期
    $lunar_months = ['正月','二月','三月','四月','五月','六月','七月','八月','九月','十月','冬月','腊月'];
    $lunar_days = ['初一','初二','初三','初四','初五','初六','初七','初八','初九','初十',
                   '十一','十二','十三','十四','十五','十六','十七','十八','十九','二十',
                   '廿一','廿二','廿三','廿四','廿五','廿六','廿七','廿八','廿九','三十'];
    $m = (int)date('n', $date) - 1;
    $d = (int)date('j', $date) - 1;
    $m = max(0, min(11, $m));
    $d = max(0, min(29, $d));
    return '丙午年' . $lunar_months[$m] . $lunar_days[$d];
}

/**
 * 干支纪年计算
 */
function get_ganzhi_year($year) {
    $tiangan = ['甲','乙','丙','丁','戊','己','庚','辛','壬','癸'];
    $dizhi = ['子','丑','寅','卯','辰','巳','午','未','申','酉','戌','亥'];
    $zodiac = ['鼠','牛','虎','兔','龙','蛇','马','羊','猴','鸡','狗','猪'];
    $g = ($year - 4) % 10;
    $z = ($year - 4) % 12;
    return [
        'ganzhi' => $tiangan[$g] . $dizhi[$z],
        'zodiac' => $zodiac[$z]
    ];
}

/**
 * 获取当前节气
 */
function get_current_solar_term($date_str = '') {
    $date = $date_str ? strtotime($date_str) : time();
    $month = (int)date('n', $date);
    $day = (int)date('j', $date);
    // 二十四节气近似日期表
    $terms = [
        [2, 4, '立春'], [2, 19, '雨水'], [3, 6, '惊蛰'], [3, 21, '春分'],
        [4, 5, '清明'], [4, 20, '谷雨'], [5, 6, '立夏'], [5, 21, '小满'],
        [6, 6, '芒种'], [6, 21, '夏至'], [7, 7, '小暑'], [7, 23, '大暑'],
        [8, 8, '立秋'], [8, 23, '处暑'], [9, 8, '白露'], [9, 23, '秋分'],
        [10, 8, '寒露'], [10, 24, '霜降'], [11, 7, '立冬'], [11, 22, '小雪'],
        [12, 7, '大雪'], [12, 22, '冬至'], [1, 6, '小寒'], [1, 20, '大寒'],
    ];
    $current_idx = 0;
    foreach ($terms as $i => $t) {
        if ($t[0] == $month && $t[1] <= $day) $current_idx = $i;
    }
    $current = $terms[$current_idx];
    $next_idx = ($current_idx + 1) % count($terms);
    $next = $terms[$next_idx];
    // 计算下一个节气日期
    $next_date = mktime(0, 0, 0, $next[0], $next[1], (int)date('Y', $date));
    if ($next_date < $date) {
        $next_date = mktime(0, 0, 0, $next[0], $next[1], (int)date('Y', $date) + 1);
    }
    $diff_days = ceil(($next_date - $date) / 86400);
    return [
        'current' => $current[2],
        'next' => $next[2],
        'next_date' => date('Y-m-d', $next_date),
        'days_to_next' => $diff_days
    ];
}

/**
 * 计算两个日期相差天数
 */
function days_between($date1, $date2 = '') {
    $d1 = strtotime($date1);
    $d2 = $date2 ? strtotime($date2) : time();
    return (int)ceil(($d1 - $d2) / 86400);
}

/**
 * 模拟天气数据（无外部API时使用）
 */
function mock_weather($city_name) {
    $conditions = ['晴', '多云', '阴', '小雨', '中雨', '雷阵雨'];
    $today = [
        'date' => date('Y-m-d'),
        'day_weather' => $conditions[array_rand($conditions)],
        'night_weather' => $conditions[array_rand($conditions)],
        'high' => rand(25, 36),
        'low' => rand(18, 26),
    ];
    $forecast = [$today];
    for ($i = 1; $i <= 2; $i++) {
        $forecast[] = [
            'date' => date('Y-m-d', strtotime("+{$i} days")),
            'day_weather' => $conditions[array_rand($conditions)],
            'night_weather' => $conditions[array_rand($conditions)],
            'high' => rand(25, 36),
            'low' => rand(18, 26),
        ];
    }
    return [
        'city' => $city_name,
        'forecast' => $forecast,
        'update_time' => date('Y-m-d H:i:s')
    ];
}

/**
 * 模拟气象预警数据
 */
function mock_weather_alert($city_name) {
    // 随机决定是否有预警
    if (rand(0, 3) === 0) {
        $types = [
            ['雷电', '黄色', '雷电黄色预警', '预计未来6小时内可能发生雷电活动，可能会造成雷电灾害事故，请注意防范。'],
            ['暴雨', '橙色', '暴雨橙色预警', '预计未来3小时内降雨量将达50毫米以上，可能引发山洪、地质灾害，请注意防范。'],
            ['高温', '红色', '高温红色预警', '预计今日最高气温将达40℃以上，请注意防暑降温。'],
            ['大风', '蓝色', '大风蓝色预警', '预计未来24小时内将出现6级以上大风，请注意防范。'],
        ];
        $alert = $types[array_rand($types)];
        return [
            'city' => $city_name,
            'has_alert' => true,
            'type' => $alert[0],
            'level' => $alert[1],
            'title' => $alert[2],
            'content' => $alert[3],
            'publish_time' => date('Y-m-d H:i:s', strtotime('-1 hour')),
            'effective_period' => '未来6小时'
        ];
    }
    return ['city' => $city_name, 'has_alert' => false];
}

/**
 * 每日固定塔罗抽取（基于日期种子）
 */
function daily_tarot_seed($date_str = '') {
    $date = $date_str ?: date('Y-m-d');
    // 使用日期作为种子，保证当天抽取结果固定
    $seed = crc32($date);
    $pdo = db();
    $rule_arcana = get_setting('tarot_rules', 'daily_arcana', '小阿卡纳');
    $rule_reversed_prob = (int)get_setting('tarot_rules', 'reversed_probability', '50');

    $stmt = $pdo->prepare("SELECT * FROM tarot_cards WHERE status=1 AND arcana=? ORDER BY id");
    $stmt->execute([$rule_arcana]);
    $cards = $stmt->fetchAll();
    if (empty($cards)) {
        $cards = $pdo->query("SELECT * FROM tarot_cards WHERE status=1")->fetchAll();
    }
    // 使用种子确定性选取牌（保证当日结果固定）
    mt_srand($seed);
    $card_idx = mt_rand(0, count($cards) - 1);
    $card = $cards[$card_idx];
    $reversed = (mt_rand(1, 100) <= $rule_reversed_prob) ? '逆位' : '正位';
    mt_srand();

    $interpretation = ($reversed == '正位') ? $card['upright_meaning'] : $card['reversed_meaning'];
    $advice = ($reversed == '正位') ? $card['upright_advice'] : $card['reversed_advice'];

    return [
        'card' => $card,
        'orientation' => $reversed,
        'interpretation' => $interpretation,
        'advice' => $advice,
        'draw_date' => $date
    ];
}

/**
 * 获取配置表的列名映射
 */
function get_config_columns($table) {
    $map = [
        'system_settings'    => ['key' => 'setting_key', 'val' => 'setting_value'],
        'user_preferences'   => ['key' => 'pref_key',    'val' => 'pref_value'],
        'almanac_config'     => ['key' => 'config_key',  'val' => 'config_value'],
        'menstruation_config'=> ['key' => 'config_key',  'val' => 'config_value'],
        'copywriting_rules'  => ['key' => 'rule_key',    'val' => 'rule_value'],
        'tarot_rules'        => ['key' => 'rule_key',    'val' => 'rule_value'],
    ];
    return $map[$table] ?? ['key' => 'config_key', 'val' => 'config_value'];
}

/**
 * 获取配置值
 */
function get_setting($table, $key, $default = '') {
    $pdo = db();
    $cols = get_config_columns($table);
    $stmt = $pdo->prepare("SELECT {$cols['val']} FROM {$table} WHERE {$cols['key']}=?");
    $stmt->execute([$key]);
    $val = $stmt->fetchColumn();
    return $val !== false ? $val : $default;
}

/**
 * 设置配置值
 */
function set_setting($table, $key, $value) {
    $pdo = db();
    $cols = get_config_columns($table);
    $stmt = $pdo->prepare("UPDATE {$table} SET {$cols['val']}=? WHERE {$cols['key']}=?");
    $stmt->execute([$value, $key]);
    if ($stmt->rowCount() == 0) {
        $stmt = $pdo->prepare("INSERT INTO {$table} ({$cols['key']}, {$cols['val']}) VALUES (?, ?)");
        $stmt->execute([$key, $value]);
    }
    return true;
}

/**
 * 记录系统日志
 */
function log_system($level, $module, $content) {
    $pdo = db();
    $stmt = $pdo->prepare("INSERT INTO system_logs (log_level, log_module, log_content) VALUES (?, ?, ?)");
    $stmt->execute([$level, $module, $content]);
}

/**
 * 记录定时任务日志
 */
function log_cron($task_name, $status, $message = '') {
    $pdo = db();
    $stmt = $pdo->prepare("INSERT INTO cron_logs (task_name, status, message) VALUES (?, ?, ?)");
    $stmt->execute([$task_name, $status, $message]);
}

/**
 * 简单模拟AI文案生成（无外部API时使用本地模板）
 */
function generate_copy_mock($params) {
    $platform = $params['platform'] ?? '朋友圈';
    $topic = $params['topic'] ?? '生活';
    $industry = $params['industry'] ?? '';
    $style = $params['style'] ?? '种草';
    $word_count = (int)($params['word_count'] ?? 500);
    $keywords = $params['keywords'] ?? '';
    $emoji_on = !empty($params['emoji_enabled']);

    $emojis = ['✨', '🌟', '💫', '🎈', '🌸', '🍃', '☕', '🌙', '☀️', '💖', '🎯', '💡'];
    $e = function() use ($emojis, $emoji_on) {
        return $emoji_on ? ' ' . $emojis[array_rand($emojis)] . ' ' : '';
    };

    $templates = [
        '种草' => "今天想和大家分享一个超赞的发现{$e()}——{$topic}！\n\n说实话，一开始我也是抱着试试看的心态，没想到用过之后真的被圈粉了。从选材到体验，每一个细节都能感受到用心{$e()}\n\n" .
                  "特别推荐给追求品质生活的你们，无论是日常使用还是送礼都非常合适。性价比真的没话说，用过就知道有多值{$e()}\n\n" .
                  "如果你也在寻找这样一款{$topic}，真心建议入手试试，相信你会和我一样爱上它{$e()}",
        '干货' => "{$topic}干货分享{$e()}一分钟带你搞懂核心要点\n\n" .
                  "第一步：明确目标，想清楚自己到底要什么，这是所有行动的起点{$e()}\n\n" .
                  "第二步：拆解任务，把大目标分解成可执行的小步骤，逐个击破{$e()}\n\n" .
                  "第三步：持续复盘，每周回顾进度，及时调整方向，避免走弯路{$e()}\n\n" .
                  "收藏起来慢慢看，希望对你有帮助{$e()}",
        '情绪' => "有些话想说说给自己听{$e()}\n\n关于{$topic}，我们总是在意太多，却忘了最初的简单。生活不需要那么多比较，按自己的节奏来就好{$e()}\n\n" .
                  "允许自己偶尔脆弱，也允许自己慢慢来。每一个认真的日子都值得被记住{$e()}\n\n" .
                  "愿你我都能成为温柔且有力量的人{$e()}",
        '测评' => "{$topic}真实测评来啦{$e()}看完再决定要不要入手\n\n" .
                  "外观设计：简约大气，质感在线，细节处理到位{$e()}\n" .
                  "使用体验：上手简单，效果明显，日常使用完全够用{$e()}\n" .
                  "性价比：同等价位里表现优秀，值得入手{$e()}\n\n" .
                  "综合推荐指数：⭐⭐⭐⭐⭐ 适合追求品质的你",
        '教程' => "保姆级{$topic}教程{$e()}新手也能轻松学会\n\n" .
                  "准备材料：基础工具一套即可，不需要太复杂{$e()}\n\n" .
                  "操作步骤：\n1. 先做好基础准备，理清思路\n2. 按步骤逐一执行，不要跳步\n3. 完成后检查细节，确保质量{$e()}\n\n" .
                  "小贴士：第一次做不用追求完美，多练几次就熟练了{$e()}",
    ];

    $content = $templates[$style] ?? $templates['种草'];

    // 补充行业内容
    if ($industry) {
        $content .= "\n\n{$industry}领域的朋友尤其值得参考{$e()}";
    }

    // 补充关键词
    if ($keywords) {
        $kw_arr = array_map('trim', explode(',', $keywords));
        $content .= "\n\n关键词：" . implode(' · ', $kw_arr) . "{$e()}";
    }

    // 挂载话题标签
    $hashtag = get_setting('copywriting_rules', "platform_{$platform}_hashtag", "#{$platform}");
    $content .= "\n\n{$hashtag}";

    // 标题生成
    $title_pool = [
        "{$topic}｜超实用分享",
        "关于{$topic}，你需要知道的",
        "{$topic}完整指南",
        "手把手教你{$topic}",
        "{$topic}避坑攻略",
    ];
    $title = mb_substr($title_pool[array_rand($title_pool)], 0, 20);

    return ['title' => $title, 'content' => $content];
}

/**
 * 经期阶段判定
 */
function get_menstruation_phase($days_since_last_period, $cycle_length = 28, $period_duration = 5, $luteal_length = 14) {
    if ($days_since_last_period < $period_duration) {
        return ['phase' => '经期', 'day' => $days_since_last_period + 1, 'desc' => '注意休息保暖，避免生冷食物'];
    }
    $ovulation_day = $cycle_length - $luteal_length;
    if ($days_since_last_period < $ovulation_day - 5) {
        return ['phase' => '卵泡期', 'day' => $days_since_last_period + 1, 'desc' => '精力充沛，适合运动与挑战'];
    }
    if ($days_since_last_period < $ovulation_day + 1) {
        return ['phase' => '排卵期', 'day' => $days_since_last_period + 1, 'desc' => '身体状态佳，注意营养补充'];
    }
    return ['phase' => '黄体期', 'day' => $days_since_last_period + 1, 'desc' => '易水肿情绪波动，舒缓情绪控盐饮食'];
}

<?php
/**
 * Agent人生工作台 - 数据库连接与Schema初始化
 * 使用 SQLite 文件型数据库，开箱即用
 */

require_once __DIR__ . '/config.php';

/**
 * 获取PDO数据库连接（单例）
 */
function db() {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdo = new PDO(DB_DSN);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
            // 启用外键约束
            $pdo->exec('PRAGMA foreign_keys = ON');
        } catch (PDOException $e) {
            die('数据库连接失败: ' . $e->getMessage());
        }
    }
    return $pdo;
}

/**
 * 初始化数据库表结构（首次运行时自动创建）
 */
function init_database() {
    $pdo = db();
    $sql = "
    -- 待办事项表
    CREATE TABLE IF NOT EXISTS todos (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        title TEXT NOT NULL,
        status INTEGER DEFAULT 0,        -- 0未完成 1已完成
        sort_order INTEGER DEFAULT 0,
        created_at TEXT DEFAULT (datetime('now','localtime')),
        completed_at TEXT DEFAULT NULL
    );

    -- 每日语录库
    CREATE TABLE IF NOT EXISTS quotes (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        content_cn TEXT NOT NULL,        -- 中文语录
        content_en TEXT DEFAULT '',       -- 英文对照
        status INTEGER DEFAULT 1,        -- 1启用 0停用
        created_at TEXT DEFAULT (datetime('now','localtime'))
    );

    -- 节日数据
    CREATE TABLE IF NOT EXISTS festivals (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        name TEXT NOT NULL,
        festival_date TEXT NOT NULL,     -- YYYY-MM-DD
        is_lunar INTEGER DEFAULT 0,      -- 是否农历节日
        description TEXT DEFAULT '',
        status INTEGER DEFAULT 1
    );

    -- 天气城市配置
    CREATE TABLE IF NOT EXISTS weather_cities (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        city_name TEXT NOT NULL,
        city_code TEXT DEFAULT '',       -- 城市编码
        ad_code TEXT DEFAULT '',         -- 行政区划编码
        is_default INTEGER DEFAULT 0,
        status INTEGER DEFAULT 1
    );

    -- 天气数据缓存
    CREATE TABLE IF NOT EXISTS weather_data (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        city_id INTEGER,
        data_json TEXT NOT NULL,         -- 完整天气JSON
        synced_at TEXT DEFAULT (datetime('now','localtime')),
        FOREIGN KEY (city_id) REFERENCES weather_cities(id)
    );

    -- 气象预警数据
    CREATE TABLE IF NOT EXISTS weather_alerts (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        city_id INTEGER,
        alert_type TEXT DEFAULT '',
        alert_level TEXT DEFAULT '',
        alert_title TEXT NOT NULL,
        alert_content TEXT DEFAULT '',
        publish_time TEXT DEFAULT '',
        effective_period TEXT DEFAULT '',
        synced_at TEXT DEFAULT (datetime('now','localtime')),
        FOREIGN KEY (city_id) REFERENCES weather_cities(id)
    );

    -- RSS资讯源
    CREATE TABLE IF NOT EXISTS rss_sources (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        name TEXT NOT NULL,
        url TEXT NOT NULL,
        category TEXT DEFAULT '综合',     -- 综合/财经/AI科技/社会
        status INTEGER DEFAULT 1,         -- 1正常 0停用 2异常
        last_fetch_at TEXT DEFAULT NULL,
        last_fetch_status TEXT DEFAULT '',
        created_at TEXT DEFAULT (datetime('now','localtime'))
    );

    -- 资讯条目
    CREATE TABLE IF NOT EXISTS news_items (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        source_id INTEGER,
        category TEXT DEFAULT '综合',
        title TEXT NOT NULL,
        source_name TEXT DEFAULT '',
        summary TEXT DEFAULT '',
        content TEXT DEFAULT '',
        link TEXT DEFAULT '',
        published_at TEXT DEFAULT '',
        fetched_at TEXT DEFAULT (datetime('now','localtime')),
        is_blocked INTEGER DEFAULT 0,
        FOREIGN KEY (source_id) REFERENCES rss_sources(id)
    );

    -- 资讯屏蔽关键词
    CREATE TABLE IF NOT EXISTS news_block_keywords (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        keyword TEXT NOT NULL,
        created_at TEXT DEFAULT (datetime('now','localtime'))
    );

    -- 黄历配置
    CREATE TABLE IF NOT EXISTS almanac_config (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        config_key TEXT UNIQUE NOT NULL,
        config_value TEXT DEFAULT '',
        config_desc TEXT DEFAULT ''
    );

    -- AI文案记录
    CREATE TABLE IF NOT EXISTS copywriting_records (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        platform TEXT DEFAULT '',         -- 朋友圈/小红书/抖音
        topic TEXT DEFAULT '',
        industry TEXT DEFAULT '',
        style TEXT DEFAULT '',
        word_count INTEGER DEFAULT 500,
        keywords TEXT DEFAULT '',
        emoji_enabled INTEGER DEFAULT 1,
        content TEXT NOT NULL,
        created_at TEXT DEFAULT (datetime('now','localtime'))
    );

    -- AI文案基础规则
    CREATE TABLE IF NOT EXISTS copywriting_rules (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        rule_key TEXT UNIQUE NOT NULL,
        rule_value TEXT DEFAULT '',
        rule_desc TEXT DEFAULT ''
    );

    -- 八字档案
    CREATE TABLE IF NOT EXISTS bazi_profiles (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        name TEXT DEFAULT '',
        gender TEXT DEFAULT '男',
        birth_date TEXT DEFAULT '',
        birth_time TEXT DEFAULT '',
        bazi_text TEXT DEFAULT '',        -- 八字字符串
        five_elements TEXT DEFAULT '',    -- 五行属性
        constitution TEXT DEFAULT '',     -- 体质判定
        tea_recommend TEXT DEFAULT '',    -- 代茶饮推荐
        diet_advice TEXT DEFAULT '',      -- 饮食建议
        exercise_advice TEXT DEFAULT '',  -- 运动建议
        notes TEXT DEFAULT '',
        created_at TEXT DEFAULT (datetime('now','localtime'))
    );

    -- 经期记录
    CREATE TABLE IF NOT EXISTS menstruation_records (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        start_date TEXT NOT NULL,
        end_date TEXT DEFAULT '',
        duration INTEGER DEFAULT 0,
        cycle_length INTEGER DEFAULT 28,
        symptoms TEXT DEFAULT '',
        notes TEXT DEFAULT '',
        created_at TEXT DEFAULT (datetime('now','localtime'))
    );

    -- 经期算法参数
    CREATE TABLE IF NOT EXISTS menstruation_config (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        config_key TEXT UNIQUE NOT NULL,
        config_value TEXT DEFAULT '',
        config_desc TEXT DEFAULT ''
    );

    -- 心情树洞
    CREATE TABLE IF NOT EXISTS mood_notes (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        mood_type TEXT DEFAULT '平静',     -- 开心/平静/低落/焦虑/愤怒
        content TEXT NOT NULL,
        created_at TEXT DEFAULT (datetime('now','localtime'))
    );

    -- 塔罗牌库
    CREATE TABLE IF NOT EXISTS tarot_cards (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        card_name TEXT NOT NULL,
        arcana TEXT DEFAULT '小阿卡纳',     -- 大阿卡纳/小阿卡纳
        suit TEXT DEFAULT '',              -- 权杖/圣杯/宝剑/星币
        upright_meaning TEXT DEFAULT '',   -- 正位牌义
        reversed_meaning TEXT DEFAULT '',  -- 逆位牌义
        upright_advice TEXT DEFAULT '',    -- 正位建议
        reversed_advice TEXT DEFAULT '',   -- 逆位建议
        image_url TEXT DEFAULT '',
        status INTEGER DEFAULT 1
    );

    -- 塔罗抽取记录
    CREATE TABLE IF NOT EXISTS tarot_draws (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        card_id INTEGER,
        orientation TEXT DEFAULT '正位',   -- 正位/逆位
        draw_date TEXT NOT NULL,
        interpretation TEXT DEFAULT '',
        advice TEXT DEFAULT '',
        created_at TEXT DEFAULT (datetime('now','localtime')),
        FOREIGN KEY (card_id) REFERENCES tarot_cards(id)
    );

    -- 塔罗判定规则
    CREATE TABLE IF NOT EXISTS tarot_rules (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        rule_key TEXT UNIQUE NOT NULL,
        rule_value TEXT DEFAULT '',
        rule_desc TEXT DEFAULT ''
    );

    -- 管理员账号
    CREATE TABLE IF NOT EXISTS admin_users (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        username TEXT UNIQUE NOT NULL,
        password TEXT NOT NULL,
        last_login TEXT DEFAULT NULL,
        created_at TEXT DEFAULT (datetime('now','localtime'))
    );

    -- 系统设置
    CREATE TABLE IF NOT EXISTS system_settings (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        setting_key TEXT UNIQUE NOT NULL,
        setting_value TEXT DEFAULT '',
        setting_desc TEXT DEFAULT ''
    );

    -- 用户偏好设置
    CREATE TABLE IF NOT EXISTS user_preferences (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        pref_key TEXT UNIQUE NOT NULL,
        pref_value TEXT DEFAULT '',
        pref_desc TEXT DEFAULT ''
    );

    -- 定时任务日志
    CREATE TABLE IF NOT EXISTS cron_logs (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        task_name TEXT NOT NULL,
        status TEXT DEFAULT '',           -- success/fail
        message TEXT DEFAULT '',
        executed_at TEXT DEFAULT (datetime('now','localtime'))
    );

    -- 系统运行日志
    CREATE TABLE IF NOT EXISTS system_logs (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        log_level TEXT DEFAULT 'info',    -- info/warning/error
        log_module TEXT DEFAULT '',
        log_content TEXT NOT NULL,
        created_at TEXT DEFAULT (datetime('now','localtime'))
    );
    ";
    $pdo->exec($sql);
    
    // 数据库迁移：检查并添加缺失的列
    ensure_schema_updates();
}

/**
 * 确保数据库表结构是最新的（增量迁移）
 */
function ensure_schema_updates() {
    $pdo = db();
    
    // 检查 tarot_draws 表是否缺少 orientation 列
    $columns = $pdo->query("PRAGMA table_info(tarot_draws)")->fetchAll();
    $colNames = array_column($columns, 'name');
    if (!in_array('orientation', $colNames)) {
        $pdo->exec("ALTER TABLE tarot_draws ADD COLUMN orientation TEXT DEFAULT '正位'");
    }
    
    // 检查 news_items 表结构
    $columns = $pdo->query("PRAGMA table_info(news_items)")->fetchAll();
    $colNames = array_column($columns, 'name');
    if (!in_array('source_id', $colNames)) {
        $pdo->exec("ALTER TABLE news_items ADD COLUMN source_id INTEGER DEFAULT 0");
    }
    if (!in_array('is_read', $colNames)) {
        $pdo->exec("ALTER TABLE news_items ADD COLUMN is_read INTEGER DEFAULT 0");
    }
    if (!in_array('is_starred', $colNames)) {
        $pdo->exec("ALTER TABLE news_items ADD COLUMN is_starred INTEGER DEFAULT 0");
    }
    
    // 检查 weather_alerts 表
    $columns = $pdo->query("PRAGMA table_info(weather_alerts)")->fetchAll();
    $colNames = array_column($columns, 'name');
    if (!in_array('city_id', $colNames)) {
        $pdo->exec("ALTER TABLE weather_alerts ADD COLUMN city_id INTEGER DEFAULT 0");
    }
}

/**
 * 初始化默认数据（仅首次运行）
 */
function seed_default_data() {
    $pdo = db();

    // 检查是否已初始化
    $count = $pdo->query("SELECT COUNT(*) FROM admin_users")->fetchColumn();
    if ($count == 0) {
        // 默认管理员
        $stmt = $pdo->prepare("INSERT INTO admin_users (username, password) VALUES (?, ?)");
        $stmt->execute([ADMIN_DEFAULT_USER, password_hash(ADMIN_DEFAULT_PASS, PASSWORD_DEFAULT)]);
    }

    // 默认语录
    $count = $pdo->query("SELECT COUNT(*) FROM quotes")->fetchColumn();
    if ($count == 0) {
        $quotes = [
            ['每一个清晨，都是重新开始的机会。', 'Every morning is a new chance to start again.'],
            ['生活不是等待暴风雨过去，而是学会在雨中跳舞。', 'Life is not about waiting for the storm to pass, it is about learning to dance in the rain.'],
            ['你今天的努力，是幸运的伏笔。', "Today's effort is the foreshadowing of luck."],
            ['心若向阳，无谓悲伤。', 'If the heart faces the sun, there is no sorrow.'],
            ['慢慢来，比较快。', 'Slow and steady wins the race.'],
            ['愿你成为自己的太阳，无需凭借谁的光。', 'May you become your own sun, needing no one else\'s light.'],
            ['所有的美好，都值得耐心等待。', 'All good things are worth waiting for.'],
            ['做一个温柔且有力量的人。', 'Be a gentle yet strong person.'],
        ];
        $stmt = $pdo->prepare("INSERT INTO quotes (content_cn, content_en) VALUES (?, ?)");
        foreach ($quotes as $q) {
            $stmt->execute($q);
        }
    }

    // 默认节日
    $count = $pdo->query("SELECT COUNT(*) FROM festivals")->fetchColumn();
    if ($count == 0) {
        $festivals = [
            ['七夕节', '2026-08-19', 0, '中国情人节'],
            ['中秋节', '2026-09-25', 1, '团圆佳节'],
            ['国庆节', '2026-10-01', 0, '祖国华诞'],
            ['重阳节', '2026-10-18', 1, '敬老节'],
            ['元旦', '2027-01-01', 0, '新年伊始'],
            ['春节', '2027-02-06', 1, '农历新年'],
            ['元宵节', '2027-02-20', 1, '花灯佳节'],
            ['清明节', '2027-04-05', 1, '祭祖扫墓'],
            ['端午节', '2027-06-09', 1, '龙舟粽子'],
        ];
        $stmt = $pdo->prepare("INSERT INTO festivals (name, festival_date, is_lunar, description) VALUES (?, ?, ?, ?)");
        foreach ($festivals as $f) {
            $stmt->execute($f);
        }
    }

    // 默认天气城市
    $count = $pdo->query("SELECT COUNT(*) FROM weather_cities")->fetchColumn();
    if ($count == 0) {
        $cities = [
            ['北京', '101010100', '110000', 1],
            ['上海', '101020100', '310000', 0],
            ['广州', '101280101', '440100', 0],
            ['深圳', '101280601', '440300', 0],
            ['杭州', '101210101', '330100', 0],
        ];
        $stmt = $pdo->prepare("INSERT INTO weather_cities (city_name, city_code, ad_code, is_default) VALUES (?, ?, ?, ?)");
        foreach ($cities as $c) {
            $stmt->execute($c);
        }
    }

    // 默认RSS源
    $count = $pdo->query("SELECT COUNT(*) FROM rss_sources")->fetchColumn();
    if ($count == 0) {
        $sources = [
            ['新华网-综合', 'http://www.xinhuanet.com/politics/news_politics.xml', '综合'],
            ['人民网-财经', 'http://www.people.com.cn/rss/finance.xml', '财经'],
            ['36氪-AI科技', 'https://36kr.com/feed', 'AI科技'],
            ['澎湃新闻-社会', 'https://rss.feedspot.com/folder/pLkSRD6GcgE=/', '社会'],
        ];
        $stmt = $pdo->prepare("INSERT INTO rss_sources (name, url, category) VALUES (?, ?, ?)");
        foreach ($sources as $s) {
            $stmt->execute($s);
        }
    }

    // 默认塔罗牌（小阿卡纳示例 + 大阿卡纳部分）
    $count = $pdo->query("SELECT COUNT(*) FROM tarot_cards")->fetchColumn();
    if ($count == 0) {
        $cards = [
            // 小阿卡纳 - 权杖
            ['权杖骑士', '小阿卡纳', '权杖', '行动力强、充满热情、冒险精神', '冲动急躁、方向感缺失、半途而废', '把握时机大胆前行', '收敛急躁，聚焦做事节奏'],
            ['权杖侍从', '小阿卡纳', '权杖', '好奇心旺盛、新消息来临、探索精神', '缺乏计划、拖延犹豫、消息受阻', '保持学习心态迎接新知', '制定明确计划再行动'],
            ['权杖首牌', '小阿卡纳', '权杖', '新机遇降临、灵感迸发、活力满满', '时机未熟、热情消退、计划搁浅', '勇敢抓住新机会', '静待时机成熟再启动'],
            // 小阿卡纳 - 圣杯
            ['圣杯骑士', '小阿卡纳', '圣杯', '浪漫优雅、情感丰富、理想主义', '情绪化、逃避现实、不切实际', '以真诚表达情感', '面对现实勿过度浪漫化'],
            ['圣杯侍从', '小阿卡纳', '圣杯', '直觉敏锐、情感萌芽、艺术天赋', '敏感脆弱、缺乏专注、情绪波动', '倾听内心直觉', '稳定情绪专注当下'],
            // 小阿卡纳 - 宝剑
            ['宝剑骑士', '小阿卡纳', '宝剑', '思维敏捷、果断直接、行动迅速', '言辞伤人、急躁冒进、缺乏深思', '果断决策但保持理性', '三思而后行勿冲动'],
            ['宝剑侍从', '小阿卡纳', '宝剑', '求知若渴、思维活跃、警觉敏锐', '多疑焦虑、信息过载、注意力分散', '保持求知但需甄别信息', '聚焦核心勿过度焦虑'],
            // 小阿卡纳 - 星币
            ['星币骑士', '小阿卡纳', '星币', '踏实稳重、勤勉可靠、积累财富', '固执保守、缺乏变通、安于现状', '坚持积累终有回报', '适当灵活勿过于保守'],
            ['星币侍从', '小阿卡纳', '星币', '勤学好问、脚踏实地、学习理财', '好高骛远、缺乏实践、停滞不前', '从基础做起稳步前行', '付诸行动勿只停留于想法'],
            // 大阿卡纳
            ['愚者', '大阿卡纳', '', '新的旅程、天真无畏、无限可能', '鲁莽冲动、不负责任、盲目乐观', '勇敢迈出全新一步', '审慎评估风险再行动'],
            ['魔术师', '大阿卡纳', '', '才能出众、心想事成、创造无限', '欺骗虚伪、能力滥用、弄巧成拙', '善用才能创造价值', '诚实面对勿投机取巧'],
            ['女祭司', '大阿卡纳', '', '直觉智慧、内省深思、神秘洞察', '封闭压抑、过度敏感、信息隐瞒', '倾听直觉向内探索', '适当开放勿过度封闭'],
        ];
        $stmt = $pdo->prepare("INSERT INTO tarot_cards (card_name, arcana, suit, upright_meaning, reversed_meaning, upright_advice, reversed_advice) VALUES (?, ?, ?, ?, ?, ?, ?)");
        foreach ($cards as $c) {
            $stmt->execute($c);
        }
    }

    // 默认系统设置
    $count = $pdo->query("SELECT COUNT(*) FROM system_settings")->fetchColumn();
    if ($count == 0) {
        $settings = [
            ['site_title', 'Agent人生工作台', '站点标题'],
            ['site_description', '个人一站式智能生活管理工作台', '站点描述'],
            ['rss_cron_enabled', '1', 'RSS定时抓取开关'],
            ['weather_cron_enabled', '1', '天气定时同步开关'],
            ['tarot_cron_enabled', '1', '每日塔罗抽取开关'],
            ['push_enabled', '0', '消息推送开关'],
            ['theme_default', 'light', '默认主题'],
        ];
        $stmt = $pdo->prepare("INSERT INTO system_settings (setting_key, setting_value, setting_desc) VALUES (?, ?, ?)");
        foreach ($settings as $s) {
            $stmt->execute($s);
        }
    }

    // 默认用户偏好
    $count = $pdo->query("SELECT COUNT(*) FROM user_preferences")->fetchColumn();
    if ($count == 0) {
        $prefs = [
            ['theme', 'light', '界面主题'],
            ['default_city', '北京', '默认城市'],
            ['notification_enabled', '1', '消息提醒'],
            ['weather_push', '1', '天气预警推送'],
            ['todo_reminder', '1', '待办提醒'],
            ['language', 'zh-CN', '界面语言'],
        ];
        $stmt = $pdo->prepare("INSERT INTO user_preferences (pref_key, pref_value, pref_desc) VALUES (?, ?, ?)");
        foreach ($prefs as $p) {
            $stmt->execute($p);
        }
    }

    // 默认经期算法参数
    $count = $pdo->query("SELECT COUNT(*) FROM menstruation_config")->fetchColumn();
    if ($count == 0) {
        $cfg = [
            ['default_cycle_length', '28', '默认周期天数'],
            ['default_period_duration', '5', '默认经期持续天数'],
            ['ovulation_offset', '14', '排卵日距经期天数'],
            ['fertile_window_before', '5', '易孕期前推天数'],
            ['fertile_window_after', '1', '易孕期后延天数'],
            ['luteal_phase_length', '14', '黄体期天数'],
        ];
        $stmt = $pdo->prepare("INSERT INTO menstruation_config (config_key, config_value, config_desc) VALUES (?, ?, ?)");
        foreach ($cfg as $c) {
            $stmt->execute($c);
        }
    }

    // 默认黄历配置
    $count = $pdo->query("SELECT COUNT(*) FROM almanac_config")->fetchColumn();
    if ($count == 0) {
        $cfg = [
            ['yi_items', '祭祀,祈福,求嗣,开光,出行,解除,伐木,拆卸,修造,动土,起基,上梁,盖屋,合脊,掘井,除服,成服,移柩,破土,安葬,启钻', '宜做事项列表'],
            ['ji_items', '开市,动土,破土,嫁娶,修造,安葬,掘井,作灶,伐木,斋醮,谢土,出行,移徙,入宅,安香,开仓,出货财,探病', '忌做事项列表'],
            ['gods', '财神,喜神,福神,贵神,吉门,生门,开门', '吉神方位列表'],
        ];
        $stmt = $pdo->prepare("INSERT INTO almanac_config (config_key, config_value, config_desc) VALUES (?, ?, ?)");
        foreach ($cfg as $c) {
            $stmt->execute($c);
        }
    }

    // 默认文案规则
    $count = $pdo->query("SELECT COUNT(*) FROM copywriting_rules")->fetchColumn();
    if ($count == 0) {
        $rules = [
            ['title_max_length', '20', '标题最大字数'],
            ['auto_paragraph', '1', '正文自动分段'],
            ['hashtag_enabled', '1', '结尾话题标签'],
            ['platform_朋友圈_hashtag', '#生活记录 #日常分享', '朋友圈默认标签'],
            ['platform_小红书_hashtag', '#小红书 #种草 #好物推荐', '小红书默认标签'],
            ['platform_抖音_hashtag', '#抖音 #热门 #短视频', '抖音默认标签'],
        ];
        $stmt = $pdo->prepare("INSERT INTO copywriting_rules (rule_key, rule_value, rule_desc) VALUES (?, ?, ?)");
        foreach ($rules as $r) {
            $stmt->execute($r);
        }
    }

    // 默认塔罗规则
    $count = $pdo->query("SELECT COUNT(*) FROM tarot_rules")->fetchColumn();
    if ($count == 0) {
        $rules = [
            ['daily_arcana', '小阿卡纳', '每日抽取牌系'],
            ['allow_redraw', '0', '是否允许重抽'],
            ['reversed_probability', '50', '逆位出现概率(%)'],
        ];
        $stmt = $pdo->prepare("INSERT INTO tarot_rules (rule_key, rule_value, rule_desc) VALUES (?, ?, ?)");
        foreach ($rules as $r) {
            $stmt->execute($r);
        }
    }

    // 默认资讯条目
    $count = $pdo->query("SELECT COUNT(*) FROM news_items")->fetchColumn();
    if ($count == 0) {
        $news = [
            ['综合', '国务院发布最新经济政策解读', '新华网', '政策强调稳中求进总基调，重点支持实体经济和科技创新。', 'http://www.xinhuanet.com/politics/news_politics.xml', date('Y-m-d H:i:s', strtotime('-2 hour'))],
            ['财经', 'A股三大指数集体收涨，沪指重回3300点', '人民网', '截至收盘，沪指涨0.85%，深成指涨1.12%，创业板指涨1.35%。', 'http://www.people.com.cn/rss/finance.xml', date('Y-m-d H:i:s', strtotime('-3 hour'))],
            ['AI科技', 'OpenAI发布GPT-5模型，多模态能力大幅提升', '36氪', '新模型在推理、编程和视觉理解方面均有显著提升，支持更长上下文。', 'https://36kr.com/feed', date('Y-m-d H:i:s', strtotime('-5 hour'))],
            ['AI科技', '国产大模型百花齐放，百度文心一言用户突破3亿', '36氪', '百度宣布文心一言APP月活用户突破3亿，持续领跑国产大模型赛道。', 'https://36kr.com/feed', date('Y-m-d H:i:s', strtotime('-6 hour'))],
            ['社会', '全国多地迎来高温天气，多地发布红色预警', '澎湃新闻', '中央气象台发布高温红色预警，多地最高气温超40℃。', 'https://rss.feedspot.com/folder/pLkSRD6GcgE=/', date('Y-m-d H:i:s', strtotime('-8 hour'))],
            ['财经', '央行宣布降准0.5个百分点，释放长期资金约1万亿', '人民网', '此次降准旨在支持实体经济发展，降低社会融资成本。', 'http://www.people.com.cn/rss/finance.xml', date('Y-m-d H:i:s', strtotime('-12 hour'))],
            ['综合', '教育部发布2026年高考改革方案', '新华网', '新方案重点推进综合素质评价，减少唯分数论倾向。', 'http://www.xinhuanet.com/politics/news_politics.xml', date('Y-m-d H:i:s', strtotime('-1 day'))],
            ['社会', '全国铁路暑运发送旅客突破3亿人次', '澎湃新闻', '暑期旅游持续升温，多条热门线路加开列车应对客流高峰。', 'https://rss.feedspot.com/folder/pLkSRD6GcgE=/', date('Y-m-d H:i:s', strtotime('-1 day'))],
        ];
        $stmt = $pdo->prepare("INSERT INTO news_items (category, title, source_name, summary, link, published_at) VALUES (?, ?, ?, ?, ?, ?)");
        foreach ($news as $n) {
            $stmt->execute($n);
        }
    }

    // 默认AI文案记录
    $count = $pdo->query("SELECT COUNT(*) FROM copywriting_records")->fetchColumn();
    if ($count == 0) {
        $records = [
            ['朋友圈', '周末咖啡时光', '餐饮', '种草', 300, '咖啡,周末,慢生活', 1, "今天想和大家分享一个超赞的发现 ✨ ——周末咖啡时光！\n\n说实话，一开始我也是抱着试试看的心态，没想到用过之后真的被圈粉了。从选材到体验，每一个细节都能感受到用心 💫\n\n特别推荐给追求品质生活的你们，无论是日常使用还是送礼都非常合适。性价比真的没话说，用过就知道有多值 🌟\n\n如果你也在寻找这样一款周末咖啡，真心建议入手试试，相信你会和我一样爱上它 🎈\n\n#生活记录 #日常分享"],
            ['小红书', '夏季防晒霜测评', '美妆', '测评', 500, '防晒,测评,夏季', 1, "夏季防晒霜真实测评来啦 ☀️ 看完再决定要不要入手\n\n外观设计：简约大气，质感在线，细节处理到位 ✨\n使用体验：上手简单，效果明显，日常使用完全够用 💫\n性价比：同等价位里表现优秀，值得入手 🌸\n\n综合推荐指数：⭐⭐⭐⭐⭐ 适合追求品质的你\n\n美妆领域的朋友尤其值得参考 💖\n\n关键词：防晒 · 测评 · 夏季 🎯\n\n#小红书 #种草 #好物推荐"],
            ['抖音', '新手如何快速学会做饭', '生活', '教程', 400, '做饭,新手,教程', 1, "保姆级做饭教程 🍳 新手也能轻松学会\n\n准备材料：基础工具一套即可，不需要太复杂 ☕\n\n操作步骤：\n1. 先做好基础准备，理清思路\n2. 按步骤逐一执行，不要跳步\n3. 完成后检查细节，确保质量 🌿\n\n小贴士：第一次做不用追求完美，多练几次就熟练了 🌙\n\n生活领域的朋友尤其值得参考 ☀️\n\n关键词：做饭 · 新手 · 教程 💡\n\n#抖音 #热门 #短视频"],
            ['朋友圈', '夏日晚风的心情', '', '情绪', 250, '心情,夏天,感悟', 1, "有些话想说说给自己听 🌙\n\n关于夏天的晚风，我们总是在意太多，却忘了最初的简单。生活不需要那么多比较，按自己的节奏来就好 🍃\n\n允许自己偶尔脆弱，也允许自己慢慢来。每一个认真的日子都值得被记住 💫\n\n愿你我都能成为温柔且有力量的人 🌸\n\n#生活记录 #日常分享"],
        ];
        $stmt = $pdo->prepare("INSERT INTO copywriting_records (platform, topic, industry, style, word_count, keywords, emoji_enabled, content) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        foreach ($records as $r) {
            $stmt->execute($r);
        }
    }

    // 默认心情树洞
    $count = $pdo->query("SELECT COUNT(*) FROM mood_notes")->fetchColumn();
    if ($count == 0) {
        $moods = [
            ['开心', '今天完成了所有待办事项，效率超高！奖励自己一杯咖啡，生活真美好。'],
            ['平静', '周末的下午，窗外下着小雨，泡一杯茶，看一本好书，岁月静好。'],
            ['低落', '最近工作压力有点大，总觉得自己做得不够好。也许该给自己放个假了。'],
            ['焦虑', '项目deadline快到了，还有很多事情没做完。深呼吸，一件一件来吧。'],
            ['开心', '收到了朋友的惊喜礼物，被人惦记着的感觉真好！'],
        ];
        $stmt = $pdo->prepare("INSERT INTO mood_notes (mood_type, content) VALUES (?, ?)");
        foreach ($moods as $m) {
            $stmt->execute($m);
        }
    }
}

// 自动初始化（首次访问时）
init_database();
seed_default_data();

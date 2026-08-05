<?php
/**
 * 天气数据同步定时任务
 * 用法：php cron/weather_sync.php
 * 建议频率：每30分钟一次
 * 说明：无外部天气API密钥时使用模拟数据，保证功能可用
 */
require_once __DIR__ . '/init.php';

$pdo = db();
$cities = $pdo->query("SELECT * FROM weather_cities WHERE status=1")->fetchAll();
$count = 0;

foreach ($cities as $city) {
    // 生成模拟天气数据（实际部署可替换为高德/和风天气等API调用）
    $weather = mock_weather($city['city_name']);
    $weather_json = json_encode($weather, JSON_UNESCAPED_UNICODE);

    // 清除旧缓存，写入新数据
    $pdo->prepare("DELETE FROM weather_data WHERE city_id=?")->execute([$city['id']]);
    $stmt = $pdo->prepare("INSERT INTO weather_data (city_id, data_json) VALUES (?, ?)");
    $stmt->execute([$city['id'], $weather_json]);

    // 模拟预警数据（实际部署可调用官方预警API）
    $alert = mock_weather_alert($city['city_name']);
    $pdo->prepare("DELETE FROM weather_alerts WHERE city_id=?")->execute([$city['id']]);
    if (!empty($alert['has_alert'])) {
        $stmt = $pdo->prepare("INSERT INTO weather_alerts (city_id, alert_type, alert_level, alert_title, alert_content, publish_time, effective_period) VALUES (?,?,?,?,?,?,?)");
        $stmt->execute([$city['id'], $alert['type'], $alert['level'], $alert['title'], $alert['content'], $alert['publish_time'], $alert['effective_period']]);
    }
    $count++;
}

log_system('info', 'weather', "天气数据同步完成: {$count}个城市");
cron_log('weather_sync', 'success', "同步完成: {$count}个城市");

<?php
/**
 * 定时任务诊断脚本
 * 用于测试各定时任务是否正常工作
 */
require_once __DIR__ . '/includes/functions.php';

echo "<pre style='background:#1a0a3e;color:#e0d4f5;padding:20px;border-radius:10px;font-family:monospace;font-size:13px;'>";
echo "========================================\n";
echo " 定时任务诊断工具\n";
echo "========================================\n\n";

$pdo = db();

// 1. 检查PHP配置
echo "【1】PHP环境检查\n";
echo "PHP版本: " . PHP_VERSION . "\n";
echo "SAPI: " . php_sapi_name() . "\n";
echo "allow_url_fopen: " . (ini_get('allow_url_fopen') ? '启用' : '禁用') . "\n";
echo "file_get_contents可用: " . (function_exists('file_get_contents') ? '是' : '否') . "\n";
echo "simplexml_load_string可用: " . (function_exists('simplexml_load_string') ? '是' : '否') . "\n\n";

// 2. 检查数据库表
echo "【2】数据库表检查\n";
$tables = ['rss_sources', 'news_items', 'weather_cities', 'weather_data', 'weather_alerts', 'tarot_draws', 'cron_logs', 'system_logs'];
foreach ($tables as $table) {
    try {
        $count = (int)$pdo->query("SELECT COUNT(*) FROM {$table}")->fetchColumn();
        echo "  {$table}: {$count} 条记录\n";
    } catch (\Exception $e) {
        echo "  {$table}: ❌ 错误 - " . $e->getMessage() . "\n";
    }
}
echo "\n";

// 3. 检查RSS源
echo "【3】RSS源检查\n";
try {
    $sources = $pdo->query("SELECT * FROM rss_sources")->fetchAll();
    foreach ($sources as $src) {
        $status = $src['status'] == 1 ? '✅ 正常' : ($src['status'] == 2 ? '❌ 异常' : '⏸️ 停用');
        echo "  [{$src['id']}] {$src['name']} - {$status}\n";
        echo "      URL: {$src['url']}\n";
        echo "      最后抓取: " . ($src['last_fetch_at'] ?? '从未') . "\n";
        echo "      状态信息: " . ($src['last_fetch_status'] ?? '无') . "\n\n";
    }
} catch (\Exception $e) {
    echo "  ❌ 错误: " . $e->getMessage() . "\n\n";
}

// 4. 测试RSS抓取
echo "【4】RSS抓取测试（使用第一个源）\n";
$sources = $pdo->query("SELECT * FROM rss_sources WHERE status IN (0,1) LIMIT 1")->fetchAll();
if (!empty($sources)) {
    $src = $sources[0];
    echo "  测试源: {$src['name']}\n";
    echo "  URL: {$src['url']}\n";
    
    // 测试网络连接
    $ctx = stream_context_create(['http' => ['timeout' => 10, 'user_agent' => 'AgentWorkshop/1.0']]);
    $start_time = microtime(true);
    $xml_str = @file_get_contents($src['url'], false, $ctx);
    $elapsed = round(microtime(true) - $start_time, 2);
    
    if (!$xml_str) {
        echo "  ❌ 无法获取内容 (耗时 {$elapsed}s)\n";
        $http_response = $http_response_header ?? [];
        if (!empty($http_response)) {
            echo "  HTTP响应: " . implode(' | ', array_slice($http_response, 0, 3)) . "\n";
        } else {
            echo "  无HTTP响应，可能是网络问题或URL无法访问\n";
        }
    } else {
        echo "  ✅ 获取成功 (耗时 {$elapsed}s, 大小: " . strlen($xml_str) . " bytes)\n";
        
        // 测试XML解析
        $xml = @simplexml_load_string($xml_str);
        if (!$xml) {
            echo "  ❌ XML解析失败\n";
            echo "  前200字符: " . substr($xml_str, 0, 200) . "...\n";
        } else {
            echo "  ✅ XML解析成功\n";
            $item_count = 0;
            if (isset($xml->channel->item)) {
                $item_count = count($xml->channel->item);
                echo "  类型: RSS 2.0, 条目数: {$item_count}\n";
            } elseif (isset($xml->entry)) {
                $item_count = count($xml->entry);
                echo "  类型: Atom, 条目数: {$item_count}\n";
            } else {
                echo "  类型: 未知\n";
            }
        }
    }
} else {
    echo "  ⚠️ 无可用的RSS源\n";
}
echo "\n";

// 5. 测试天气同步
echo "【5】天气同步测试\n";
try {
    $cities = $pdo->query("SELECT * FROM weather_cities WHERE status=1")->fetchAll();
    echo "  可用城市数: " . count($cities) . "\n";
    foreach (array_slice($cities, 0, 3) as $city) {
        $weather = mock_weather($city['city_name']);
        echo "  ✅ {$city['city_name']}: " . $weather['forecast'][0]['day_weather'] . " " . $weather['forecast'][0]['high'] . "°C\n";
    }
} catch (\Exception $e) {
    echo "  ❌ 错误: " . $e->getMessage() . "\n";
}
echo "\n";

// 6. 测试塔罗抽取
echo "【6】塔罗抽取测试\n";
try {
    $today = date('Y-m-d');
    $stmt = $pdo->prepare("SELECT id FROM tarot_draws WHERE draw_date=? LIMIT 1");
    $stmt->execute([$today]);
    $exists = $stmt->fetch();
    
    if ($exists) {
        echo "  今日塔罗已抽取\n";
        $stmt = $pdo->prepare("SELECT * FROM tarot_draws WHERE draw_date=? LIMIT 1");
        $stmt->execute([$today]);
        $draw = $stmt->fetch();
        $cardStmt = $pdo->prepare("SELECT card_name FROM tarot_cards WHERE id=?");
        $cardStmt->execute([$draw['card_id']]);
        $card = $cardStmt->fetch();
        echo "  牌名: {$card['card_name']}\n";
        echo "  方位: " . ($draw['orientation'] ?? '正位') . "\n";
    } else {
        echo "  今日塔罗未抽取，正在生成...\n";
        $result = daily_tarot_seed($today);
        echo "  ✅ {$result['card']['card_name']} ({$result['orientation']})\n";
    }
} catch (\Exception $e) {
    echo "  ❌ 错误: " . $e->getMessage() . "\n";
}
echo "\n";

// 7. 显示最近的cron日志
echo "【7】最近的定时任务日志\n";
try {
    $logs = $pdo->query("SELECT * FROM cron_logs ORDER BY id DESC LIMIT 10")->fetchAll();
    if (empty($logs)) {
        echo "  暂无日志记录\n";
        echo "  💡 提示: 定时任务日志会在cron脚本执行时生成\n";
    } else {
        foreach ($logs as $log) {
            $status = $log['status'] == 'success' ? '✅' : '❌';
            echo "  {$status} [{$log['task_name']}] {$log['message']} ({$log['executed_at']})\n";
        }
    }
} catch (\Exception $e) {
    echo "  ❌ 错误: " . $e->getMessage() . "\n";
}

echo "\n========================================\n";
echo " 诊断完成\n";
echo "========================================\n";
echo "</pre>";
<?php
/**
 * 数据库结构修复脚本
 * 直接执行必要的表结构更新
 */
require_once __DIR__ . '/includes/db.php';

echo "<pre style='background:#1a0a3e;color:#e0d4f5;padding:20px;border-radius:10px;font-family:monospace;font-size:13px;'>";
echo "========================================\n";
echo " 数据库结构修复工具\n";
echo "========================================\n\n";

$pdo = db();

// 修复 tarot_draws 表
echo "【1】检查 tarot_draws 表\n";
$columns = $pdo->query("PRAGMA table_info(tarot_draws)")->fetchAll();
$colNames = array_column($columns, 'name');
echo "  当前列: " . implode(', ', $colNames) . "\n";

if (!in_array('orientation', $colNames)) {
    echo "  🔧 添加 orientation 列...\n";
    $pdo->exec("ALTER TABLE tarot_draws ADD COLUMN orientation TEXT DEFAULT '正位'");
    echo "  ✅ orientation 列已添加\n";
} else {
    echo "  ✅ orientation 列已存在\n";
}

// 重新获取列
$columns = $pdo->query("PRAGMA table_info(tarot_draws)")->fetchAll();
$colNames = array_column($columns, 'name');
echo "  修复后列: " . implode(', ', $colNames) . "\n\n";

// 修复 news_items 表
echo "【2】检查 news_items 表\n";
$columns = $pdo->query("PRAGMA table_info(news_items)")->fetchAll();
$colNames = array_column($columns, 'name');
echo "  当前列: " . implode(', ', $colNames) . "\n";

$requiredCols = [
    'source_id' => 'INTEGER DEFAULT 0',
    'is_read' => 'INTEGER DEFAULT 0',
    'is_starred' => 'INTEGER DEFAULT 0',
];

foreach ($requiredCols as $col => $def) {
    if (!in_array($col, $colNames)) {
        echo "  🔧 添加 {$col} 列...\n";
        $pdo->exec("ALTER TABLE news_items ADD COLUMN {$col} {$def}");
        echo "  ✅ {$col} 列已添加\n";
    } else {
        echo "  ✅ {$col} 列已存在\n";
    }
}
echo "\n";

// 修复 weather_alerts 表
echo "【3】检查 weather_alerts 表\n";
$columns = $pdo->query("PRAGMA table_info(weather_alerts)")->fetchAll();
$colNames = array_column($columns, 'name');
echo "  当前列: " . implode(', ', $colNames) . "\n";

if (!in_array('city_id', $colNames)) {
    echo "  🔧 添加 city_id 列...\n";
    $pdo->exec("ALTER TABLE weather_alerts ADD COLUMN city_id INTEGER DEFAULT 0");
    echo "  ✅ city_id 列已添加\n";
} else {
    echo "  ✅ city_id 列已存在\n";
}
echo "\n";

// 验证修复结果
echo "【4】验证修复结果\n";
try {
    $today = date('Y-m-d');
    $stmt = $pdo->prepare("SELECT orientation FROM tarot_draws LIMIT 1");
    $stmt->execute();
    $result = $stmt->fetch();
    echo "  ✅ tarot_draws 表查询成功\n";
} catch (\Exception $e) {
    echo "  ❌ 查询失败: " . $e->getMessage() . "\n";
}

// 尝试执行塔罗抽取
echo "\n【5】测试塔罗抽取\n";
try {
    $today = date('Y-m-d');
    $stmt = $pdo->prepare("SELECT id FROM tarot_draws WHERE draw_date=? LIMIT 1");
    $stmt->execute([$today]);
    $exists = $stmt->fetch();
    
    if ($exists) {
        $stmt = $pdo->prepare("SELECT td.*, tc.card_name, tc.orientation as card_orientation FROM tarot_draws td JOIN tarot_cards tc ON td.card_id = tc.id WHERE td.draw_date=? LIMIT 1");
        $stmt->execute([$today]);
        $draw = $stmt->fetch();
        echo "  今日塔罗: {$draw['card_name']} ({$draw['card_orientation']})\n";
    } else {
        echo "  今日塔罗未抽取，正在生成...\n";
        require_once __DIR__ . '/includes/functions.php';
        $result = daily_tarot_seed($today);
        echo "  ✅ 生成成功: {$result['card']['card_name']} ({$result['orientation']})\n";
    }
} catch (\Exception $e) {
    echo "  ❌ 错误: " . $e->getMessage() . "\n";
}

echo "\n========================================\n";
echo " 修复完成！\n";
echo "========================================\n";
echo "</pre>";
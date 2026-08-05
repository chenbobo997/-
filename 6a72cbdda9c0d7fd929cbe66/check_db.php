<?php
require_once __DIR__ . '/includes/db.php';

$pdo = db();

// 检查 tarot_draws 表结构
echo "=== tarot_draws 表结构 ===\n";
$columns = $pdo->query("PRAGMA table_info(tarot_draws)")->fetchAll();
foreach ($columns as $col) {
    echo "{$col['name']} ({$col['type']})\n";
}

echo "\n=== 测试查询 ===\n";
try {
    $stmt = $pdo->query("SELECT * FROM tarot_draws LIMIT 1");
    $row = $stmt->fetch();
    if ($row) {
        echo "查询成功！\n";
        echo "orientation 值: " . ($row['orientation'] ?? 'NULL') . "\n";
    } else {
        echo "表为空，可以插入测试\n";
    }
} catch (Exception $e) {
    echo "错误: " . $e->getMessage() . "\n";
}

echo "\n=== 尝试修复 ===\n";
$colNames = array_column($columns, 'name');
if (!in_array('orientation', $colNames)) {
    echo "orientation 列不存在，正在添加...\n";
    $pdo->exec("ALTER TABLE tarot_draws ADD COLUMN orientation TEXT DEFAULT '正位'");
    echo "已添加\n";
} else {
    echo "orientation 列已存在\n";
}

// 再次验证
echo "\n=== 再次验证 ===\n";
$columns2 = $pdo->query("PRAGMA table_info(tarot_draws)")->fetchAll();
$colNames2 = array_column($columns2, 'name');
echo "当前列: " . implode(', ', $colNames2) . "\n";
echo "orientation 存在: " . (in_array('orientation', $colNames2) ? '是' : '否') . "\n";
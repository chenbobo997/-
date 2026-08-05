<?php
/**
 * 每日塔罗抽取定时任务
 * 用法：php cron/tarot_draw.php
 * 建议频率：每日0点执行
 * 说明：提前为当日生成塔罗牌抽取结果，前端读取时直接返回
 */
require_once __DIR__ . '/init.php';

$pdo = db();
$today = date('Y-m-d');

// 检查今日是否已抽取
$stmt = $pdo->prepare("SELECT id FROM tarot_draws WHERE draw_date=? LIMIT 1");
$stmt->execute([$today]);
if ($stmt->fetch()) {
    cron_log('tarot_draw', 'success', "今日({$today})已存在抽取记录，跳过");
    return;
}

// 生成当日塔罗
$result = daily_tarot_seed($today);
$stmt = $pdo->prepare("INSERT INTO tarot_draws (card_id, orientation, draw_date, interpretation, advice) VALUES (?,?,?,?,?)");
$stmt->execute([$result['card']['id'], $result['orientation'], $today, $result['interpretation'], $result['advice']]);

cron_log('tarot_draw', 'success', "抽取完成: {$result['card']['card_name']}({$result['orientation']})");

<?php
/**
 * RSS 资讯抓取定时任务
 * 用法：php cron/rss_fetch.php
 * 建议频率：每小时一次
 */
require_once __DIR__ . '/init.php';

// mbstring 兼容处理
if (!function_exists('mb_strlen')) {
    function mb_strlen($str, $encoding = 'UTF-8') { return strlen($str); }
    function mb_substr($str, $start, $length = null, $encoding = 'UTF-8') { 
        return $length === null ? substr($str, $start) : substr($str, $start, $length); 
    }
}

$pdo = db();
$sources = $pdo->query("SELECT * FROM rss_sources WHERE status IN (0,1)")->fetchAll();
$total_new = 0;
$total_fail = 0;

foreach ($sources as $src) {
    try {
        $ctx = stream_context_create(['http' => ['timeout' => RSS_FETCH_TIMEOUT, 'user_agent' => 'AgentWorkshop/1.0']]);
        $xml_str = @file_get_contents($src['url'], false, $ctx);
        if (!$xml_str) {
            $pdo->prepare("UPDATE rss_sources SET status=2, last_fetch_status='获取失败', last_fetch_at=datetime('now','localtime') WHERE id=?")->execute([$src['id']]);
            $total_fail++;
            cron_log('rss_fetch', 'fail', "源[{$src['name']}]获取失败: 无法读取内容");
            continue;
        }
        $xml = @simplexml_load_string($xml_str);
        if (!$xml) {
            $pdo->prepare("UPDATE rss_sources SET status=2, last_fetch_status='XML解析失败', last_fetch_at=datetime('now','localtime') WHERE id=?")->execute([$src['id']]);
            $total_fail++;
            cron_log('rss_fetch', 'fail', "源[{$src['name']}]XML解析失败");
            continue;
        }

        $items = [];
        // RSS 2.0
        if (isset($xml->channel->item)) {
            foreach ($xml->channel->item as $item) {
                $items[] = $item;
            }
        }
        // Atom
        elseif (isset($xml->entry)) {
            foreach ($xml->entry as $item) {
                $items[] = $item;
            }
        }

        $count = 0;
        $stmt_insert = $pdo->prepare("INSERT OR IGNORE INTO news_items (source_id, category, title, source_name, summary, content, link, published_at) VALUES (?,?,?,?,?,?,?,?)");

        foreach ($items as $item) {
            if ($count >= RSS_MAX_ITEMS_PER_SOURCE) break;
            $title = (string)($item->title ?? '');
            $link = (string)($item->link ?? '');
            // Atom 的 link 可能是属性
            if (!$link && $item->link['href']) $link = (string)$item->link['href'];
            $pub_date = (string)($item->pubDate ?? $item->published ?? $item->updated ?? '');
            $summary = (string)($item->description ?? $item->summary ?? '');
            $summary = trim(strip_tags($summary));
            if (mb_strlen($summary) > 200) $summary = mb_substr($summary, 0, 200) . '...';

            if (!$title) continue;
            // 日期格式统一
            if ($pub_date) {
                $ts = strtotime($pub_date);
                if ($ts) $pub_date = date('Y-m-d H:i:s', $ts);
            }

            // 去重：标题已存在则跳过
            $check = $pdo->prepare("SELECT id FROM news_items WHERE title=? LIMIT 1");
            $check->execute([$title]);
            if ($check->fetch()) continue;

            $stmt_insert->execute([$src['id'], $src['category'], $title, $src['name'], $summary, '', $link, $pub_date]);
            $count++;
            $total_new++;
        }

        $pdo->prepare("UPDATE rss_sources SET status=1, last_fetch_status='成功抓取{$count}条', last_fetch_at=datetime('now','localtime') WHERE id=?")->execute([$src['id']]);
        cron_log('rss_fetch', 'success', "源[{$src['name']}]抓取{$count}条");

    } catch (Exception $e) {
        $pdo->prepare("UPDATE rss_sources SET status=2, last_fetch_status='异常:'.?, last_fetch_at=datetime('now','localtime') WHERE id=?")->execute([mb_substr($e->getMessage(), 0, 100), $src['id']]);
        $total_fail++;
        cron_log('rss_fetch', 'fail', "源[{$src['name']}]异常: " . $e->getMessage());
    }
}

// 应用屏蔽关键词
$block_words = $pdo->query("SELECT keyword FROM news_block_keywords")->fetchAll(PDO::FETCH_COLUMN);
foreach ($block_words as $kw) {
    $stmt = $pdo->prepare("UPDATE news_items SET is_blocked=1 WHERE title LIKE ? OR summary LIKE ?");
    $like = "%{$kw}%";
    $stmt->execute([$like, $like]);
}

cron_log('rss_fetch', 'success', "抓取完成: 新增{$total_new}条, 失败源{$total_fail}个, 屏蔽词" . count($block_words) . "个");

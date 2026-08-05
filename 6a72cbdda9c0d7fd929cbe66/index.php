<?php
require_once __DIR__ . '/includes/functions.php';
$navItems = [
  ['home', '🏠', '首页概览'],
  ['news', '📰', '新闻热点'],
  ['almanac', '📅', '黄历宜忌'],
  ['copywriting', '✍️', '智能文案'],
  ['health', '🌿', '八字养生'],
  ['menstruation', '🌸', '月经周期'],
  ['mood', '💭', '心情树洞'],
  ['tarot', '🔮', '每日塔罗'],
  ['settings', '⚙️', '偏好设置'],
  ['admin', '🛠️', '管理后台'],
];
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Agent人生工作台</title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="app-layout">
  <!-- 移动端遮罩 -->
  <div class="sidebar-overlay" id="sidebar-overlay" onclick="closeSidebar()"></div>

  <!-- 侧边栏 -->
  <aside class="sidebar">
    <div class="sidebar-header">
      <div class="logo">Agent人生工作台</div>
      <div class="version"><?= SITE_VERSION ?> · PHP <?= PHP_VERSION ?></div>
    </div>
    <nav class="sidebar-nav">
      <?php foreach ($navItems as $item): ?>
      <div class="nav-item" data-module="<?= $item[0] ?>" data-title="<?= $item[2] ?>" onclick="switchModule('<?= $item[0] ?>')">
        <span class="nav-icon"><?= $item[1] ?></span><span><?= $item[2] ?></span>
      </div>
      <?php endforeach; ?>
    </nav>
    <div class="sidebar-footer">
      <div class="server-time" id="server-time">--:--:--</div>
    </div>
  </aside>

  <!-- 主内容区 -->
  <main class="main-content">
    <div class="topbar">
      <div style="display:flex;align-items:center;gap:12px;">
        <button class="mobile-menu-btn">☰</button>
        <span class="page-title">首页概览</span>
      </div>
      <div class="topbar-actions">
        <button class="theme-toggle" title="切换主题">🌙</button>
      </div>
    </div>

    <!-- 模块1：首页概览 -->
    <section class="module active" id="module-home">
      <div class="grid grid-2 mb-16">
        <div class="card" id="home-weather"><div class="loading">加载天气中...</div></div>
        <div class="card">
          <div class="quote-card">
            <div class="quote-cn" id="quote-cn">加载中...</div>
            <div class="quote-en" id="quote-en"></div>
            <div class="quote-actions">
              <button class="btn" onclick="copyText($('#quote-cn').textContent)">📋 复制</button>
              <button class="btn" onclick="refreshQuote()">🔄 换一句</button>
            </div>
          </div>
        </div>
      </div>
      <div class="grid grid-2">
        <div class="card">
          <div class="card-title"><span class="icon">📝</span>待办事项</div>
          <div class="todo-input-wrap">
            <input type="text" class="form-input" id="todo-input" placeholder="输入待办事项，回车快速添加">
            <button class="btn btn-primary" onclick="addTodo()">添加</button>
          </div>
          <div class="todo-stats">共 <span class="num" id="todo-total">0</span> 项 · 已完成 <span class="num" id="todo-done">0</span> 项</div>
          <div class="todo-list" id="todo-list"><div class="loading">加载中...</div></div>
        </div>
        <div class="card">
          <div class="card-title"><span class="icon">🎉</span>节日倒计时</div>
          <div id="home-festivals"><div class="loading">加载中...</div></div>
        </div>
      </div>
    </section>

    <!-- 模块2：新闻热点 -->
    <section class="module" id="module-news">
      <div class="card mb-16">
        <div class="card-title"><span class="icon">🚫</span>屏蔽关键词</div>
        <div class="news-block-bar">
          <input type="text" class="form-input" id="block-keyword" placeholder="输入屏蔽词，如：广告、推广">
          <button class="btn btn-primary" onclick="addBlockKeyword()">添加</button>
        </div>
        <div id="block-keywords"></div>
      </div>
      <div class="card">
        <div class="card-title"><span class="icon">📰</span>新闻热点</div>
        <div class="news-tabs">
          <span class="tag tag-cat active" data-cat="综合" onclick="switchNewsCat('综合')">综合资讯</span>
          <span class="tag tag-cat" data-cat="财经" onclick="switchNewsCat('财经')">财经</span>
          <span class="tag tag-cat" data-cat="AI科技" onclick="switchNewsCat('AI科技')">AI科技</span>
          <span class="tag tag-cat" data-cat="社会" onclick="switchNewsCat('社会')">社会</span>
        </div>
        <div id="news-list"><div class="loading">加载中...</div></div>
      </div>
    </section>

    <!-- 模块3：黄历宜忌 -->
    <section class="module" id="module-almanac">
      <div class="card">
        <div class="almanac-date-bar">
          <button class="btn" onclick="almanacPrev()">‹</button>
          <div class="almanac-date-display">
            <div class="solar" id="almanac-solar">--</div>
            <div class="lunar" id="almanac-lunar">--</div>
          </div>
          <button class="btn" onclick="almanacNext()">›</button>
        </div>
        <div style="text-align:center;margin-bottom:16px;">
          <button class="btn btn-ghost btn-sm" onclick="almanacToday()">📍 回到今日</button>
        </div>
        <div class="almanac-info-row" id="almanac-term-row">
          <div class="almanac-info-item"><div class="label">节气</div><div class="value" id="almanac-term">--</div></div>
        </div>
        <div class="almanac-section">
          <div class="section-title" style="color:var(--success)">✅ 宜</div>
          <div id="almanac-yi"></div>
        </div>
        <div class="almanac-section">
          <div class="section-title" style="color:var(--danger)">❌ 忌</div>
          <div id="almanac-ji"></div>
        </div>
        <div class="almanac-section">
          <div class="section-title">🧭 吉神方位</div>
          <div id="almanac-gods"></div>
        </div>
      </div>
    </section>

    <!-- 模块4：智能文案 -->
    <section class="module" id="module-copywriting">
      <div class="grid grid-2">
        <div class="card">
          <div class="card-title"><span class="icon">✍️</span>文案参数配置</div>
          <div class="form-group">
            <label class="form-label">发布平台</label>
            <select class="form-select" id="copy-platform">
              <option value="朋友圈">微信朋友圈</option>
              <option value="小红书">小红书</option>
              <option value="抖音">抖音</option>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">文案主题 *</label>
            <input type="text" class="form-input" id="copy-topic" placeholder="如：夏日防晒好物">
          </div>
          <div class="form-group">
            <label class="form-label">行业/领域（可留空）</label>
            <input type="text" class="form-input" id="copy-industry" placeholder="如：美妆、美食、家居">
          </div>
          <div class="form-group">
            <label class="form-label">文案风格</label>
            <select class="form-select" id="copy-style">
              <option value="种草">种草</option>
              <option value="干货">干货</option>
              <option value="情绪">情绪</option>
              <option value="测评">测评</option>
              <option value="教程">教程</option>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">字数档位</label>
            <select class="form-select" id="copy-wordcount">
              <option value="300">300字（偏短）</option>
              <option value="500" selected>500字（推荐）</option>
              <option value="800">800字（偏长）</option>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">关键词定向（逗号分隔）</label>
            <input type="text" class="form-input" id="copy-keywords" placeholder="氛围感,高级,平价">
          </div>
          <div class="form-group">
            <label><input type="checkbox" id="copy-emoji" checked> Emoji表情开关</label>
          </div>
          <button class="btn btn-primary btn-block" id="copy-generate-btn" onclick="generateCopy()">🚀 一键生成</button>
        </div>
        <div>
          <div class="card mb-16">
            <div class="card-title"><span class="icon">📄</span>生成结果</div>
            <div class="copy-result hidden" id="copy-result">
              <div class="result-title" id="copy-result-title"></div>
              <div class="result-content" id="copy-result-content"></div>
              <div class="mt-16"><button class="btn btn-ghost btn-sm" onclick="copyText($('#copy-result-content').textContent)">📋 复制全文</button></div>
            </div>
            <div id="copy-result-empty" class="text-muted text-center" style="padding:40px;">填写参数后点击生成</div>
          </div>
          <div class="card">
            <div class="card-title"><span class="icon">🕰️</span>历史记录</div>
            <div id="copy-history"><div class="loading">加载中...</div></div>
          </div>
        </div>
      </div>
    </section>

    <!-- 模块5：八字养生 -->
    <section class="module" id="module-health">
      <div class="card mb-16" id="health-default">
        <div class="card-title"><span class="icon">🌿</span>通用养生方案</div>
        <div class="almanac-info-row">
          <div class="almanac-info-item"><div class="label">当前节气</div><div class="value" id="health-term">大暑</div></div>
        </div>
        <p class="text-muted mb-16">尚未录入个人八字档案，以下为通用养生建议。可在后台「八字档案」中录入个性化信息。</p>
      </div>
      <div class="card mb-16 hidden" id="health-profile">
        <div class="card-title"><span class="icon">📋</span>专属养生档案</div>
        <div class="almanac-info-row">
          <div class="almanac-info-item"><div class="label">姓名</div><div class="value" id="health-name">--</div></div>
          <div class="almanac-info-item"><div class="label">八字</div><div class="value" id="health-bazi">--</div></div>
          <div class="almanac-info-item"><div class="label">五行属性</div><div class="value" id="health-elements">--</div></div>
          <div class="almanac-info-item"><div class="label">体质判定</div><div class="value" id="health-constitution">--</div></div>
        </div>
      </div>
      <div class="grid grid-3">
        <div class="card">
          <div class="card-title"><span class="icon">🍵</span>代茶饮推荐</div>
          <p style="font-size:14px;line-height:1.8;" id="health-tea">枸杞菊花茶：滋补肝肾、清肝明目。适合长期用眼、熬夜人群。</p>
        </div>
        <div class="card">
          <div class="card-title"><span class="icon">🥗</span>日常饮食建议</div>
          <p style="font-size:14px;line-height:1.8;" id="health-diet">倡导均衡饮食、顺时而食。夏季多食清淡，少油少盐，多补充水分。</p>
        </div>
        <div class="card">
          <div class="card-title"><span class="icon">🏃</span>运动养生建议</div>
          <p style="font-size:14px;line-height:1.8;" id="health-exercise">推荐散步、太极、游泳等舒缓运动。强调规律作息、劳逸结合。</p>
        </div>
      </div>
      <div class="card mt-16">
        <div class="card-title"><span class="icon">🌞</span>节气专属养生指南</div>
        <p style="font-size:14px;line-height:1.8;"><strong id="health-term-2">大暑</strong>时节养生要点：避暑养阴、补水避冷风。宜清淡饮食，多食绿豆、薏米、苦瓜等清热解暑之品；避免长时间暴晒，午间适当小憩；保持心情舒畅，避免情绪中暑。</p>
      </div>
    </section>

    <!-- 模块6：月经周期 -->
    <section class="module" id="module-menstruation">
      <div class="period-phase-card">
        <div class="phase-name" id="period-phase-name">--</div>
        <div class="phase-day" id="period-phase-day">--</div>
        <div class="phase-desc" id="period-phase-desc">--</div>
      </div>
      <div class="period-countdown">
        <div class="period-countdown-item"><div class="label">距下次经期</div><div class="value" id="period-next">--</div><div class="label" id="period-next-date">-</div></div>
        <div class="period-countdown-item"><div class="label">排卵日</div><div class="value" id="period-ovulation">--</div></div>
        <div class="period-countdown-item"><div class="label">易孕期</div><div class="value" style="font-size:13px;" id="period-fertile">--</div></div>
      </div>
      <div class="card mb-16">
        <div class="card-title"><span class="icon">📊</span>周期数据</div>
        <div class="period-countdown">
          <div class="period-countdown-item"><div class="label">平均周期</div><div class="value" id="period-avg-cycle">--</div></div>
          <div class="period-countdown-item"><div class="label">平均经期</div><div class="value" id="period-avg-duration">--</div></div>
        </div>
      </div>
      <div class="grid grid-2">
        <div class="card">
          <div class="card-title"><span class="icon">📝</span>补录经期记录</div>
          <div class="form-group"><label class="form-label">开始日期</label><input type="date" class="form-input" id="period-start"></div>
          <div class="form-group"><label class="form-label">结束日期（可选）</label><input type="date" class="form-input" id="period-end"></div>
          <button class="btn btn-primary btn-block" onclick="addPeriodRecord()">添加记录</button>
        </div>
        <div class="card">
          <div class="card-title"><span class="icon">💊</span>分阶段养生方案</div>
          <div style="font-size:13px;line-height:1.8;">
            <p><strong>饮食：</strong>少盐少糖、补钙镁缓解经期胀痛</p>
            <p><strong>运动：</strong>瑜伽、慢走等中低强度舒缓运动</p>
            <p><strong>护肤：</strong>控油抗炎、针对性维稳护肤</p>
          </div>
        </div>
      </div>
      <div class="card mt-16">
        <div class="card-title"><span class="icon">🗓️</span>历史记录</div>
        <div id="period-records"></div>
      </div>
    </section>

    <!-- 模块7：心情树洞 -->
    <section class="module" id="module-mood">
      <div class="card mb-16">
        <div class="card-title"><span class="icon">💭</span>记录心情</div>
        <div class="mood-selector">
          <span class="mood-btn active" data-mood="开心" onclick="selectMood('开心')">😊 开心</span>
          <span class="mood-btn" data-mood="平静" onclick="selectMood('平静')">😌 平静</span>
          <span class="mood-btn" data-mood="低落" onclick="selectMood('低落')">😢 低落</span>
          <span class="mood-btn" data-mood="焦虑" onclick="selectMood('焦虑')">😰 焦虑</span>
          <span class="mood-btn" data-mood="愤怒" onclick="selectMood('愤怒')">😤 愤怒</span>
        </div>
        <textarea class="form-textarea" id="mood-content" placeholder="写下此刻的心情..." style="min-height:120px;"></textarea>
        <div class="mt-16"><button class="btn btn-primary" onclick="addMood()">投递到树洞</button></div>
      </div>
      <div class="card">
        <div class="card-title"><span class="icon">🌳</span>我的树洞</div>
        <div id="mood-list"><div class="loading">加载中...</div></div>
      </div>
    </section>

    <!-- 模块8：每日塔罗 -->
    <section class="module" id="module-tarot">
      <div class="card">
        <div class="card-title"><span class="icon">🔮</span>今日塔罗</div>
        <div id="tarot-display" class="tarot-card-display"><div class="loading">抽牌中...</div></div>
        <p class="text-muted text-center" style="font-size:12px;">每日0点自动重置 · 当日牌面固定</p>
      </div>
    </section>

    <!-- 模块9：偏好设置 -->
    <section class="module" id="module-settings">
      <div class="card">
        <div class="card-title"><span class="icon">⚙️</span>个性化偏好设置</div>
        <div class="form-group"><label class="form-label">界面主题</label>
          <select class="form-select" id="pref-theme"><option value="light">浅色模式</option><option value="dark">深色模式</option></select>
        </div>
        <div class="form-group"><label class="form-label">默认城市</label><input type="text" class="form-input" id="pref-default_city"></div>
        <div class="form-group"><label class="form-label">消息提醒</label>
          <select class="form-select" id="pref-notification_enabled"><option value="1">开启</option><option value="0">关闭</option></select>
        </div>
        <div class="form-group"><label class="form-label">天气预警推送</label>
          <select class="form-select" id="pref-weather_push"><option value="1">开启</option><option value="0">关闭</option></select>
        </div>
        <div class="form-group"><label class="form-label">待办提醒</label>
          <select class="form-select" id="pref-todo_reminder"><option value="1">开启</option><option value="0">关闭</option></select>
        </div>
        <button class="btn btn-primary" onclick="saveSettings()">💾 保存设置</button>
      </div>
    </section>

    <!-- 模块10：管理后台入口 -->
    <section class="module" id="module-admin">
      <div class="card text-center" style="padding:60px 20px;">
        <div style="font-size:60px;">🛠️</div>
        <h2 style="margin:16px 0;">管理后台</h2>
        <p class="text-muted mb-16">点击进入后端运维管理系统，进行数据管控、内容运维、参数配置</p>
        <a href="admin/" class="btn btn-primary" style="display:inline-flex;">进入管理后台 →</a>
      </div>
    </section>
  </main>

  <!-- 移动端底部导航 -->
  <nav class="bottom-nav" id="bottom-nav">
    <div class="bottom-nav-item active" data-module="home" onclick="switchModule('home')">
      <span class="nav-icon">🏠</span><span>首页</span>
    </div>
    <div class="bottom-nav-item" data-module="news" onclick="switchModule('news')">
      <span class="nav-icon">📰</span><span>资讯</span>
    </div>
    <div class="bottom-nav-item" data-module="copywriting" onclick="switchModule('copywriting')">
      <span class="nav-icon">✍️</span><span>文案</span>
    </div>
    <div class="bottom-nav-item" data-module="tarot" onclick="switchModule('tarot')">
      <span class="nav-icon">🔮</span><span>塔罗</span>
    </div>
    <div class="bottom-nav-more" onclick="toggleMoreMenu(event)">
      <span class="bottom-nav-item" style="pointer-events:none;">
        <span class="nav-icon">⋯</span><span>更多</span>
      </span>
      <div class="more-menu" id="more-menu">
        <div class="more-item" onclick="switchModule('almanac')"><span class="nav-icon">📅</span><span>黄历</span></div>
        <div class="more-item" onclick="switchModule('health')"><span class="nav-icon">🌿</span><span>养生</span></div>
        <div class="more-item" onclick="switchModule('menstruation')"><span class="nav-icon">🌸</span><span>周期</span></div>
        <div class="more-item" onclick="switchModule('mood')"><span class="nav-icon">💭</span><span>树洞</span></div>
        <div class="more-item" onclick="switchModule('settings')"><span class="nav-icon">⚙️</span><span>设置</span></div>
        <div class="more-item" onclick="switchModule('admin')"><span class="nav-icon">🛠️</span><span>后台</span></div>
      </div>
    </div>
  </nav>
</div>

<!-- 资讯详情弹窗 -->
<div id="news-modal" class="module" style="position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.5);z-index:1000;display:none;align-items:center;justify-content:center;padding:20px;">
  <div class="card" style="max-width:600px;width:100%;max-height:80vh;overflow-y:auto;">
    <div class="flex-between mb-16"><h3 id="news-detail-title"></h3><button class="btn btn-ghost btn-sm" onclick="$('#news-modal').style.display='none'">✕</button></div>
    <div class="text-muted mb-16" id="news-detail-meta" style="font-size:12px;"></div>
    <div id="news-detail-content" style="line-height:1.8;font-size:14px;"></div>
  </div>
</div>

<script src="assets/js/app.js"></script>
</body>
</html>

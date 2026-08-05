<?php
require_once __DIR__ . '/auth.php';
$logged_in = is_logged_in();
$admin = admin_user();
$navItems = [
  ['dashboard', '📊', '仪表盘'],
  ['content', '📦', '内容管理'],
  ['bazi', '🗂️', '八字档案'],
  ['rules', '⚙️', '规则配置'],
  ['settings', '🔧', '系统设置'],
  ['ops', '🛠️', '运维中心'],
];
$contentSections = [
  ['quotes', '💬', '每日语录'],
  ['news_items', '📰', '资讯内容'],
  ['copywriting_records', '✍️', 'AI文案记录'],
  ['mood_notes', '💭', '树洞内容'],
  ['tarot_cards', '🔮', '塔罗牌库'],
  ['festivals', '🎉', '节日数据'],
  ['weather_cities', '🌤️', '天气城市'],
  ['rss_sources', '📡', 'RSS源'],
];
$rulesSections = [
  ['rules_news', '🚫', '资讯屏蔽词'],
  ['rules_copy', '✍️', '文案生成规则'],
  ['rules_almanac', '📅', '黄历基础配置'],
  ['rules_period', '🌸', '经期算法参数'],
  ['rules_tarot', '🔮', '塔罗判定规则'],
];
?>
<!DOCTYPE html>
<html lang="zh-CN" data-theme="light">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>管理后台 - Agent人生工作台</title>
<link rel="stylesheet" href="../assets/css/style.css">
<style>
.admin-body { background: var(--bg); }
.admin-nav-item { cursor: pointer; }
.content-tabs { display:flex; gap:8px; flex-wrap:wrap; margin-bottom:16px; }
.content-tab { padding:6px 14px; border-radius:8px; background:var(--bg); font-size:13px; cursor:pointer; }
.content-tab.active { background:var(--primary); color:#fff; }
.modal { position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); z-index:1000; display:none; align-items:center; justify-content:center; padding:20px; }
.modal.show { display:flex; }
.modal-content { background:var(--bg-card); border-radius:12px; padding:24px; max-width:600px; width:100%; max-height:80vh; overflow-y:auto; }
.kv-row { display:flex; gap:8px; align-items:center; padding:8px 0; border-bottom:1px solid var(--border); }
.kv-row .k { flex:0 0 200px; font-size:13px; color:var(--text-secondary); }
.kv-row .v { flex:1; }
.kv-row input, .kv-row select, .kv-row textarea { width:100%; padding:6px 10px; background:var(--bg); border:1px solid var(--border); border-radius:6px; color:var(--text); }
</style>
</head>
<body class="admin-body">
<?php if (!$logged_in): ?>
<!-- 登录页 -->
<div class="admin-login">
  <div style="text-align:center;margin-bottom:24px;">
    <div style="font-size:48px;">🛠️</div>
    <h2 style="margin-top:8px;">管理后台登录</h2>
    <p class="text-muted" style="font-size:13px;margin-top:4px;">Agent人生工作台 · <?= SITE_VERSION ?></p>
  </div>
  <div class="form-group">
    <label class="form-label">管理员账号</label>
    <input type="text" class="form-input" id="login-user" placeholder="请输入账号" value="admin">
  </div>
  <div class="form-group">
    <label class="form-label">密码</label>
    <input type="password" class="form-input" id="login-pass" placeholder="请输入密码" value="admin123">
  </div>
  <button class="btn btn-primary btn-block" onclick="doLogin()">登 录</button>
  <p class="text-muted text-center" style="font-size:12px;margin-top:16px;">默认账号 admin / admin123，登录后请修改密码</p>
</div>
<script>
async function doLogin() {
  const username = document.getElementById('login-user').value;
  const password = document.getElementById('login-pass').value;
  try {
    const res = await fetch('api.php?action=login', { method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify({username,password}) });
    const json = await res.json();
    if (json.code === 0) { location.reload(); }
    else { alert(json.msg); }
  } catch(e) { alert('网络错误'); }
}
document.getElementById('login-pass').addEventListener('keydown', e => { if(e.key==='Enter') doLogin(); });
</script>
<?php else: ?>
<!-- 后台主界面 -->
<div class="admin-layout">
  <aside class="sidebar">
    <div class="sidebar-header">
      <div class="logo">管理后台</div>
      <div class="version"><?= SITE_VERSION ?></div>
    </div>
    <nav class="sidebar-nav">
      <?php foreach ($navItems as $item): ?>
      <div class="nav-item admin-nav-item" data-section="<?= $item[0] ?>" onclick="switchSection('<?= $item[0] ?>')">
        <span class="nav-icon"><?= $item[1] ?></span><span><?= $item[2] ?></span>
      </div>
      <?php endforeach; ?>
    </nav>
    <div class="sidebar-footer">
      <div style="color:var(--text-sidebar);font-size:12px;text-align:center;margin-bottom:8px;"><?= htmlspecialchars($admin['username']) ?></div>
      <button class="btn btn-ghost btn-sm btn-block" style="color:var(--text-sidebar);border-color:rgba(255,255,255,0.2);" onclick="doLogout()">退出登录</button>
    </div>
  </aside>

  <main class="admin-main">
    <div class="topbar">
      <div style="display:flex;align-items:center;gap:12px;">
        <button class="mobile-menu-btn">☰</button>
        <span class="page-title" id="section-title">仪表盘</span>
      </div>
      <div class="topbar-actions">
        <a href="../" class="btn btn-ghost btn-sm">← 返回前端</a>
      </div>
    </div>

    <!-- 仪表盘 -->
    <section class="module active" id="section-dashboard">
      <div class="grid grid-4 mb-16">
        <div class="stat-card"><div class="stat-icon" style="background:#dcfce7;color:#166534;">📝</div><div class="stat-info"><div class="stat-label">待办未完成</div><div class="stat-value" id="stat-todo-pending">-</div></div></div>
        <div class="stat-card"><div class="stat-icon" style="background:#eef3ff;color:#4f7cff;">✍️</div><div class="stat-info"><div class="stat-label">文案记录</div><div class="stat-value" id="stat-copywriting">-</div></div></div>
        <div class="stat-card"><div class="stat-icon" style="background:#fef3c7;color:#92400e;">📰</div><div class="stat-info"><div class="stat-label">新闻条目</div><div class="stat-value" id="stat-news">-</div></div></div>
        <div class="stat-card"><div class="stat-icon" style="background:#fce4ec;color:#880e4f;">💭</div><div class="stat-info"><div class="stat-label">树洞数据</div><div class="stat-value" id="stat-mood">-</div></div></div>
        <div class="stat-card"><div class="stat-icon" style="background:#f3e8ff;color:#7c3aed;">🔮</div><div class="stat-info"><div class="stat-label">塔罗抽取</div><div class="stat-value" id="stat-tarot">-</div></div></div>
        <div class="stat-card"><div class="stat-icon" style="background:#d1fae5;color:#065f46;">🌿</div><div class="stat-info"><div class="stat-label">八字档案</div><div class="stat-value" id="stat-bazi">-</div></div></div>
        <div class="stat-card"><div class="stat-icon" style="background:#ffedd5;color:#ea580c;">💬</div><div class="stat-info"><div class="stat-label">一言库</div><div class="stat-value" id="stat-quotes">-</div></div></div>
        <div class="stat-card"><div class="stat-icon" style="background:#dbeafe;color:#1e3a8a;">🌤️</div><div class="stat-info"><div class="stat-label">天气城市</div><div class="stat-value" id="stat-cities">-</div></div></div>
      </div>
      <div class="card">
        <div class="card-title"><span class="icon">📡</span>资讯抓取状态</div>
        <div class="almanac-info-row">
          <div class="almanac-info-item"><div class="label">总抓取源</div><div class="value" id="stat-rss-total">-</div></div>
          <div class="almanac-info-item"><div class="label">正常运行</div><div class="value" style="color:var(--success)" id="stat-rss-normal">-</div></div>
          <div class="almanac-info-item"><div class="label">异常失效</div><div class="value" style="color:var(--danger)" id="stat-rss-error">-</div></div>
          <div class="almanac-info-item"><div class="label">最近抓取时间</div><div class="value" style="font-size:13px;" id="stat-last-fetch">-</div></div>
        </div>
      </div>
      <div class="card mt-16">
        <div class="card-title"><span class="icon">ℹ️</span>基础环境信息</div>
        <div class="almanac-info-row">
          <div class="almanac-info-item"><div class="label">PHP版本</div><div class="value" id="stat-php">-</div></div>
          <div class="almanac-info-item"><div class="label">系统版本</div><div class="value"><?= SITE_VERSION ?></div></div>
          <div class="almanac-info-item"><div class="label">服务器时间</div><div class="value" style="font-size:13px;" id="stat-server-time">-</div></div>
        </div>
      </div>
    </section>

    <!-- 内容管理 -->
    <section class="module" id="section-content">
      <div class="card">
        <div class="content-tabs">
          <?php foreach ($contentSections as $i => $s): ?>
          <span class="content-tab <?= $i===0?'active':'' ?>" data-table="<?= $s[0] ?>" onclick="switchContent('<?= $s[0] ?>')"><?= $s[1] ?> <?= $s[2] ?></span>
          <?php endforeach; ?>
        </div>
        <div class="flex-between mb-16">
          <h3 id="content-title">每日语录</h3>
          <button class="btn btn-primary btn-sm" onclick="openEditModal()">+ 新增</button>
        </div>
        <div style="overflow-x:auto;">
          <table class="admin-table" id="content-table"><tbody><tr><td class="loading">加载中...</td></tr></tbody></table>
        </div>
        <div id="content-pager" class="mt-16 text-center"></div>
      </div>
    </section>

    <!-- 八字档案 -->
    <section class="module" id="section-bazi">
      <div class="card">
        <div class="flex-between mb-16"><h3>八字档案管理</h3><button class="btn btn-primary btn-sm" onclick="openBaziModal()">+ 新增档案</button></div>
        <div id="bazi-list"><div class="loading">加载中...</div></div>
      </div>
    </section>

    <!-- 规则配置 -->
    <section class="module" id="section-rules">
      <div class="card">
        <div class="content-tabs">
          <?php foreach ($rulesSections as $i => $r): ?>
          <span class="content-tab <?= $i===0?'active':'' ?>" data-rules="<?= $r[0] ?>" onclick="switchRules('<?= $r[0] ?>')"><?= $r[1] ?> <?= $r[2] ?></span>
          <?php endforeach; ?>
        </div>
        <div id="rules-content"><div class="loading">加载中...</div></div>
      </div>
    </section>

    <!-- 系统设置 -->
    <section class="module" id="section-settings">
      <div class="card mb-16">
        <div class="card-title"><span class="icon">🔧</span>站点基础信息</div>
        <div id="settings-list"><div class="loading">加载中...</div></div>
        <div class="mt-16"><button class="btn btn-primary" onclick="saveSettings()">💾 保存设置</button></div>
      </div>
      <div class="card">
        <div class="card-title"><span class="icon">👤</span>权限账号管理</div>
        <div id="admin-users-list"><div class="loading">加载中...</div></div>
        <div class="mt-16">
          <h4>新增账号</h4>
          <div style="display:flex;gap:8px;margin-top:8px;">
            <input type="text" class="form-input" id="new-admin-user" placeholder="账号" style="flex:1;">
            <input type="password" class="form-input" id="new-admin-pass" placeholder="密码" style="flex:1;">
            <button class="btn btn-primary" onclick="addAdminUser()">添加</button>
          </div>
        </div>
      </div>
    </section>

    <!-- 运维中心 -->
    <section class="module" id="section-ops">
      <div class="grid grid-2 mb-16">
        <div class="card">
          <div class="card-title"><span class="icon">⏰</span>定时任务管理</div>
          <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <button class="btn btn-ghost btn-sm" onclick="runCron('rss_fetch')">📡 抓取资讯</button>
            <button class="btn btn-ghost btn-sm" onclick="runCron('weather_sync')">🌤️ 同步天气</button>
            <button class="btn btn-ghost btn-sm" onclick="runCron('tarot_draw')">🔮 塔罗抽取</button>
          </div>
          <p class="text-muted mt-16" style="font-size:12px;">点击按钮可手动触发对应定时任务立即执行</p>
        </div>
        <div class="card">
          <div class="card-title"><span class="icon">💾</span>数据备份与清理</div>
          <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <button class="btn btn-primary btn-sm" onclick="backupDB()">💾 立即备份</button>
            <button class="btn btn-danger btn-sm" onclick="clearCache()">🗑️ 清理缓存</button>
          </div>
        </div>
      </div>
      <div class="card mb-16">
        <div class="card-title"><span class="icon">📋</span>定时任务日志</div>
        <div id="cron-logs" style="max-height:300px;overflow-y:auto;"><div class="loading">加载中...</div></div>
      </div>
      <div class="card">
        <div class="card-title"><span class="icon">📝</span>系统运行日志</div>
        <div id="system-logs" style="max-height:300px;overflow-y:auto;"><div class="loading">加载中...</div></div>
      </div>
    </section>
  </main>
</div>

<!-- 编辑弹窗 -->
<div class="modal" id="edit-modal">
  <div class="modal-content">
    <div class="flex-between mb-16"><h3 id="modal-title">编辑</h3><button class="btn btn-ghost btn-sm" onclick="closeModal('edit-modal')">✕</button></div>
    <div id="modal-body"></div>
  </div>
</div>

<script>window.ADMIN_ID = <?= (int)$admin['id'] ?>;</script>
<script src="admin.js"></script>
<?php endif; ?>
</body>
</html>

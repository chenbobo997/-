/* 管理后台交互逻辑 */
const AAPI = 'api.php?action=';
let currentContentTable = 'quotes';
let currentRulesAction = 'rules_news';
let contentPage = 1;

function $(s, p=document){ return p.querySelector(s); }
function $$(s, p=document){ return [...p.querySelectorAll(s)]; }
async function aapi(action, params={}, method='GET') {
  const opts = { method, headers: {'Content-Type':'application/json','X-Requested-With':'XMLHttpRequest'} };
  let url = AAPI + action;
  if (method === 'GET' && Object.keys(params).length) url += '&' + new URLSearchParams(params).toString();
  else if (method !== 'GET') opts.body = JSON.stringify(params);
  try {
    const res = await fetch(url, opts);
    const json = await res.json();
    if (json.code !== 0) { alert(json.msg); return null; }
    return json.data;
  } catch(e) { alert('请求异常: '+e.message); return null; }
}
function esc(s){ if(s===null||s===undefined) return ''; return String(s).replace(/[&<>"']/g, c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c])); }

// ====== 退出登录 ======
async function doLogout() {
  if (!confirm('确定退出登录？')) return;
  await aapi('logout', {}, 'POST');
  location.reload();
}

// ====== 导航切换 ======
function switchSection(name) {
  $$('.module').forEach(m => m.classList.remove('active'));
  $('#section-'+name).classList.add('active');
  $$('.admin-nav-item').forEach(n => n.classList.toggle('active', n.dataset.section === name));
  $('#section-title').textContent = $$('.admin-nav-item').find(n=>n.dataset.section===name)?.textContent.trim() || '';
  $('.sidebar')?.classList.remove('open');
  const loaders = { dashboard: loadDashboard, content: loadContent, bazi: loadBazi, rules: loadRules, settings: loadSettingsPage, ops: loadOps };
  if (loaders[name]) loaders[name]();
}

// ====== 仪表盘 ======
async function loadDashboard() {
  const d = await aapi('dashboard');
  if (!d) return;
  $('#stat-todo-pending').textContent = d.todo_pending;
  $('#stat-copywriting').textContent = d.copywriting;
  $('#stat-news').textContent = d.news;
  $('#stat-mood').textContent = d.mood;
  $('#stat-tarot').textContent = d.tarot_draws;
  $('#stat-bazi').textContent = d.bazi;
  $('#stat-quotes').textContent = d.quotes;
  $('#stat-cities').textContent = d.cities;
  $('#stat-rss-total').textContent = d.rss_total;
  $('#stat-rss-normal').textContent = d.rss_normal;
  $('#stat-rss-error').textContent = d.rss_error;
  $('#stat-last-fetch').textContent = d.last_rss_fetch;
  $('#stat-php').textContent = d.php_version;
  $('#stat-server-time').textContent = d.server_time;
}

// ====== 内容管理 ======
const contentLabels = {
  quotes: '每日语录', news_items: '资讯内容', copywriting_records: 'AI文案记录',
  mood_notes: '树洞内容', tarot_cards: '塔罗牌库', festivals: '节日数据',
  weather_cities: '天气城市', rss_sources: 'RSS源'
};
const contentFields = {
  quotes: [['content_cn','语录中文','textarea'],['content_en','英文对照','textarea'],['status','状态(1启用0停用)','select']],
  news_items: [['category','分类'],['title','标题'],['source_name','来源'],['summary','摘要','textarea'],['link','链接'],['is_blocked','屏蔽(1是0否)','select']],
  copywriting_records: [['platform','平台'],['topic','主题'],['style','风格'],['word_count','字数'],['keywords','关键词'],['content','内容','textarea']],
  mood_notes: [['mood_type','心情'],['content','内容','textarea']],
  tarot_cards: [['card_name','牌名'],['arcana','阿卡纳'],['suit','牌系'],['upright_meaning','正位牌义','textarea'],['reversed_meaning','逆位牌义','textarea'],['upright_advice','正位建议','textarea'],['reversed_advice','逆位建议','textarea'],['status','状态(1启用0停用)','select']],
  festivals: [['name','节日名称'],['festival_date','日期(YYYY-MM-DD)'],['is_lunar','农历(1是0否)','select'],['description','描述'],['status','状态(1启用0停用)','select']],
  weather_cities: [['city_name','城市名'],['city_code','城市编码'],['ad_code','行政区编码'],['is_default','默认(1是0否)','select'],['status','状态(1启用0停用)','select']],
  rss_sources: [['name','源名称'],['url','RSS地址'],['category','分类'],['status','状态(1正常0停用2异常)','select']],
};

function switchContent(table) {
  currentContentTable = table;
  contentPage = 1;
  $$('.content-tab[data-table]').forEach(t => t.classList.toggle('active', t.dataset.table === table));
  $('#content-title').textContent = contentLabels[table] || table;
  loadContent();
}

async function loadContent() {
  const d = await aapi('content_'+currentContentTable, {page:contentPage, size:20});
  if (!d) return;
  const list = d.list || [];
  const fields = d.fields || [];
  const tbody = $('#content-table tbody');
  if (!list.length) { tbody.innerHTML = '<tr><td class="loading">暂无数据</td></tr>'; return; }
  tbody.innerHTML = `<tr>${fields.map(f=>`<th>${f}</th>`).join('')}<th>操作</th></tr>` + list.map(row => 
    `<tr>${fields.map(f=>`<td>${esc(row[f])}</td>`).join('')}<td>
      <button class="btn btn-ghost btn-sm" onclick="editContent(${row.id})">编辑</button>
      <button class="btn btn-danger btn-sm" onclick="delContent(${row.id})">删除</button>
    </td></tr>`).join('');
  // 分页
  const totalPages = Math.ceil(d.total / d.size);
  $('#content-pager').innerHTML = totalPages > 1 ? `第 ${d.page}/${totalPages} 页 · 共${d.total}条 
    ${d.page>1?`<button class="btn btn-ghost btn-sm" onclick="contentPage--;loadContent()">上一页</button>`:''}
    ${d.page<totalPages?`<button class="btn btn-ghost btn-sm" onclick="contentPage++;loadContent()">下一页</button>`:''}` : `共${d.total}条`;
}

async function openEditModal(id=0) {
  const table = currentContentTable;
  const fields = contentFields[table] || [];
  let row = {};
  if (id) {
    const d = await aapi('content_'+table, {id});
    if (!d) return;
    row = d;
  }
  $('#modal-title').textContent = (id?'编辑':'新增') + (contentLabels[table]||'');
  $('#modal-body').innerHTML = fields.map(f => {
    const [key, label, type] = Array.isArray(f) ? f : [f, f, 'text'];
    const val = row[key] !== undefined ? esc(row[key]) : '';
    if (type === 'textarea') return `<div class="form-group"><label class="form-label">${label}</label><textarea class="form-input" id="field-${key}" style="min-height:60px;">${val}</textarea></div>`;
    if (type === 'select') return `<div class="form-group"><label class="form-label">${label}</label><select class="form-input" id="field-${key}"><option value="1" ${val==='1'||val===1?'selected':''}>1</option><option value="0" ${val==='0'||val===0?'selected':''}>0</option><option value="2" ${val==='2'||val===2?'selected':''}>2</option></select></div>`;
    return `<div class="form-group"><label class="form-label">${label}</label><input type="text" class="form-input" id="field-${key}" value="${val}"></div>`;
  }).join('') + `<input type="hidden" id="edit-id" value="${id}">`;
  $('#modal-body').innerHTML += `<div class="mt-16"><button class="btn btn-primary btn-block" onclick="saveContent()">保存</button></div>`;
  $('#edit-modal').classList.add('show');
}

async function saveContent() {
  const id = parseInt($('#edit-id').value) || 0;
  const fields = contentFields[currentContentTable] || [];
  const data = {};
  fields.forEach(f => {
    const key = Array.isArray(f) ? f[0] : f;
    const el = $('#field-'+key);
    if (el) data[key] = el.value;
  });
  if (id) data.id = id;
  const method = id ? 'PUT' : 'POST';
  const res = await aapi('content_'+currentContentTable, data, method);
  if (res !== null) { closeModal('edit-modal'); loadContent(); }
}

async function editContent(id) { openEditModal(id); }
async function delContent(id) {
  if (!confirm('确定删除此条数据？')) return;
  await aapi('content_'+currentContentTable, {id}, 'DELETE');
  loadContent();
}

// ====== 八字档案 ======
async function loadBazi() {
  const list = await aapi('bazi');
  if (!list) return;
  const el = $('#bazi-list');
  if (!list.length) { el.innerHTML = '<div class="loading">暂无档案</div>'; return; }
  el.innerHTML = list.map(r => `
    <div class="card mb-16" style="background:var(--bg);">
      <div class="flex-between">
        <div><strong>${esc(r.name)}</strong> · ${esc(r.gender)} · ${esc(r.birth_date)} ${esc(r.birth_time)}</div>
        <div>
          <button class="btn btn-ghost btn-sm" onclick="editBazi(${r.id})">编辑</button>
          <button class="btn btn-danger btn-sm" onclick="delBazi(${r.id})">删除</button>
        </div>
      </div>
      <div class="mt-16" style="font-size:13px;line-height:1.8;">
        <p>八字：${esc(r.bazi_text)||'未录入'} | 五行：${esc(r.five_elements)||'未判定'} | 体质：${esc(r.constitution)||'未判定'}</p>
        <p>代茶饮：${esc(r.tea_recommend)||'-'}</p>
        <p>饮食：${esc(r.diet_advice)||'-'}</p>
        <p>运动：${esc(r.exercise_advice)||'-'}</p>
      </div>
    </div>`).join('');
}

function openBaziModal(id=0) {
  $('#modal-title').textContent = id ? '编辑八字档案' : '新增八字档案';
  $('#modal-body').innerHTML = `
    <input type="hidden" id="bazi-id" value="${id}">
    <div class="form-group"><label class="form-label">姓名</label><input type="text" class="form-input" id="bazi-name"></div>
    <div class="form-group"><label class="form-label">性别</label><select class="form-input" id="bazi-gender"><option value="男">男</option><option value="女">女</option></select></div>
    <div class="form-group"><label class="form-label">出生日期</label><input type="date" class="form-input" id="bazi-birth_date"></div>
    <div class="form-group"><label class="form-label">出生时辰</label><input type="text" class="form-input" id="bazi-birth_time" placeholder="如：子时"></div>
    <div class="form-group"><label class="form-label">八字</label><input type="text" class="form-input" id="bazi-bazi_text" placeholder="如：丙午年 丙申月 戊子日 壬子时"></div>
    <div class="form-group"><label class="form-label">五行属性</label><input type="text" class="form-input" id="bazi-five_elements"></div>
    <div class="form-group"><label class="form-label">体质判定</label><input type="text" class="form-input" id="bazi-constitution"></div>
    <div class="form-group"><label class="form-label">代茶饮推荐</label><textarea class="form-input" id="bazi-tea_recommend"></textarea></div>
    <div class="form-group"><label class="form-label">饮食建议</label><textarea class="form-input" id="bazi-diet_advice"></textarea></div>
    <div class="form-group"><label class="form-label">运动建议</label><textarea class="form-input" id="bazi-exercise_advice"></textarea></div>
    <div class="form-group"><label class="form-label">备注</label><textarea class="form-input" id="bazi-notes"></textarea></div>
    <div class="mt-16"><button class="btn btn-primary btn-block" onclick="saveBazi()">保存</button></div>`;
  if (id) {
    aapi('bazi').then(list => {
      const r = list.find(x => x.id == id);
      if (r) Object.keys(r).forEach(k => { const el = $('#bazi-'+k); if (el) el.value = r[k] || ''; });
    });
  }
  $('#edit-modal').classList.add('show');
}

async function saveBazi() {
  const id = parseInt($('#bazi-id').value) || 0;
  const data = {};
  ['name','gender','birth_date','birth_time','bazi_text','five_elements','constitution','tea_recommend','diet_advice','exercise_advice','notes'].forEach(k => {
    const el = $('#bazi-'+k); if (el) data[k] = el.value;
  });
  if (id) data.id = id;
  const res = await aapi('bazi', data, id?'PUT':'POST');
  if (res !== null) { closeModal('edit-modal'); loadBazi(); }
}

async function editBazi(id) { openBaziModal(id); }
async function delBazi(id) {
  if (!confirm('确定删除此档案？')) return;
  await aapi('bazi', {id}, 'DELETE');
  loadBazi();
}

// ====== 规则配置 ======
const rulesLabels = { rules_news:'资讯屏蔽词', rules_copy:'文案生成规则', rules_almanac:'黄历基础配置', rules_period:'经期算法参数', rules_tarot:'塔罗判定规则' };

function switchRules(action) {
  currentRulesAction = action;
  $$('.content-tab[data-rules]').forEach(t => t.classList.toggle('active', t.dataset.rules === action));
  loadRules();
}

async function loadRules() {
  const el = $('#rules-content');
  if (currentRulesAction === 'rules_news') {
    const list = await aapi('rules_news');
    if (!list) return;
    el.innerHTML = `
      <div style="display:flex;gap:8px;margin-bottom:16px;">
        <input type="text" class="form-input" id="rule-new-keyword" placeholder="输入屏蔽关键词">
        <button class="btn btn-primary" onclick="addRuleKeyword()">添加</button>
      </div>
      <div>${list.map(k => `<span class="tag tag-ji" style="cursor:pointer;margin:3px;" onclick="delRuleKeyword(${k.id})">${esc(k.keyword)} ✕</span>`).join('') || '<span class="text-muted">暂无</span>'}</div>`;
  } else {
    const tableMap = { rules_copy:'copywriting_rules', rules_almanac:'almanac_config', rules_period:'menstruation_config', rules_tarot:'tarot_rules' };
    const list = await aapi(currentRulesAction);
    if (!list) return;
    el.innerHTML = `
      <div id="rules-kv-list">${list.map(r => `
        <div class="kv-row">
          <div class="k">${esc(r.config_desc||r.config_key)}</div>
          <div class="v"><input type="text" data-key="${esc(r.config_key)}" value="${esc(r.config_value)}"></div>
        </div>`).join('')}</div>
      <div class="mt-16"><button class="btn btn-primary" onclick="saveRulesConfig()">💾 保存配置</button></div>`;
  }
}

async function addRuleKeyword() {
  const kw = $('#rule-new-keyword').value.trim();
  if (!kw) return;
  await aapi('rules_news', {keyword:kw}, 'POST');
  loadRules();
}

async function delRuleKeyword(id) {
  if (!confirm('删除此屏蔽词？')) return;
  await aapi('rules_news', {id}, 'DELETE');
  loadRules();
}

async function saveRulesConfig() {
  const tableMap = { rules_copy:'copywriting_rules', rules_almanac:'almanac_config', rules_period:'menstruation_config', rules_tarot:'tarot_rules' };
  const data = {};
  $$('#rules-kv-list input').forEach(inp => { data[inp.dataset.key] = inp.value; });
  await aapi(currentRulesAction, data, 'PUT');
  alert('配置已保存');
}

// ====== 系统设置 ======
async function loadSettingsPage() {
  const list = await aapi('settings');
  if (!list) return;
  $('#settings-list').innerHTML = list.map(s => `
    <div class="kv-row">
      <div class="k">${esc(s.setting_desc||s.setting_key)}</div>
      <div class="v"><input type="text" data-key="${esc(s.setting_key)}" value="${esc(s.setting_value)}"></div>
    </div>`).join('');
  // 管理员账号
  const users = await aapi('admin_users');
  if (users) {
    $('#admin-users-list').innerHTML = `<table class="admin-table"><tr><th>ID</th><th>账号</th><th>最后登录</th><th>操作</th></tr>` +
      users.map(u => `<tr><td>${u.id}</td><td>${esc(u.username)}</td><td>${esc(u.last_login)||'-'}</td><td><button class="btn btn-ghost btn-sm" onclick="resetPass(${u.id})">改密</button> ${u.id!=window.ADMIN_ID?'<button class="btn btn-danger btn-sm" onclick="delAdminUser('+u.id+')">删除</button>':''}</td></tr>`).join('') + '</table>';
  }
}

async function saveSettings() {
  const data = {};
  $$('#settings-list input').forEach(inp => { data[inp.dataset.key] = inp.value; });
  await aapi('settings', data, 'PUT');
  alert('设置已保存');
}

async function addAdminUser() {
  const u = $('#new-admin-user').value.trim();
  const p = $('#new-admin-pass').value;
  if (!u || !p) { alert('请输入账号和密码'); return; }
  await aapi('admin_users', {username:u, password:p}, 'POST');
  loadSettingsPage();
  $('#new-admin-user').value = ''; $('#new-admin-pass').value = '';
}

async function delAdminUser(id) {
  if (!confirm('确定删除此账号？')) return;
  await aapi('admin_users', {id}, 'DELETE');
  loadSettingsPage();
}

async function resetPass(id) {
  const p = prompt('请输入新密码');
  if (!p) return;
  await aapi('admin_users', {id, password:p}, 'PUT');
  alert('密码已修改');
}

// ====== 运维中心 ======
async function loadOps() { loadCronLogs(); loadSystemLogs(); }
async function loadCronLogs() {
  const d = await aapi('cron_logs', {page:1, size:50});
  if (!d) return;
  const list = d.list || [];
  $('#cron-logs').innerHTML = list.length ? list.map(l => 
    `<div style="padding:6px 0;border-bottom:1px solid var(--border);font-size:13px;"><span class="badge ${l.status==='success'?'badge-success':'badge-danger'}">${esc(l.status)}</span> ${esc(l.task_name)} - ${esc(l.message||'')} <span class="text-muted">${esc(l.executed_at)}</span></div>`).join('') : '<div class="text-muted">暂无日志</div>';
}
async function loadSystemLogs() {
  const d = await aapi('system_logs', {page:1, size:50});
  if (!d) return;
  const list = d.list || [];
  $('#system-logs').innerHTML = list.length ? list.map(l => 
    `<div style="padding:6px 0;border-bottom:1px solid var(--border);font-size:13px;"><span class="badge ${l.log_level==='error'?'badge-danger':l.log_level==='warning'?'badge-warning':'badge-success'}">${esc(l.log_level)}</span> [${esc(l.log_module)}] ${esc(l.log_content)} <span class="text-muted">${esc(l.created_at)}</span></div>`).join('') : '<div class="text-muted">暂无日志</div>';
}

async function runCron(task) {
  const res = await aapi('run_cron', {task}, 'POST');
  if (res !== null) { alert('任务已触发，请稍后查看日志'); setTimeout(loadCronLogs, 2000); }
}

async function backupDB() {
  const res = await aapi('backup', {}, 'POST');
  if (res) alert('备份成功: ' + res.file + ' (' + res.size + ' bytes)');
}

async function clearCache() {
  if (!confirm('确定清理7天前的缓存数据？')) return;
  await aapi('cache_clear', {}, 'POST');
  alert('缓存已清理');
}

// ====== 弹窗 ======
function closeModal(id) { $('#'+id).classList.remove('show'); }

// ====== 初始化 ======
document.addEventListener('DOMContentLoaded', () => {
  $('.mobile-menu-btn')?.addEventListener('click', () => $('.sidebar')?.classList.toggle('open'));
  loadDashboard();
});

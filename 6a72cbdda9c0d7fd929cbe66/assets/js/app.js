/* Agent人生工作台 - 前端交互逻辑 */
const API_BASE = 'api/';
let currentTheme = localStorage.getItem('theme') || 'light';

// ====== 工具函数 ======
function $(sel, parent = document) { return parent.querySelector(sel); }
function $$(sel, parent = document) { return [...parent.querySelectorAll(sel)]; }
async function api(action, params = {}, method = 'GET') {
  const opts = { method, headers: { 'Content-Type': 'application/json' } };
  let url = API_BASE + action;
  if (method === 'GET' && Object.keys(params).length) {
    url += '?' + new URLSearchParams(params).toString();
  } else if (method !== 'GET') {
    opts.body = JSON.stringify(params);
  }
  try {
    const res = await fetch(url, opts);
    const json = await res.json();
    if (json.code !== 0) { toast(json.msg || '请求失败'); return null; }
    return json.data;
  } catch (e) {
    toast('网络请求异常: ' + e.message);
    return null;
  }
}
function toast(msg) {
  const t = document.createElement('div');
  t.className = 'toast';
  t.textContent = msg;
  document.body.appendChild(t);
  setTimeout(() => t.remove(), 2500);
}
function fmtDate(d) { return new Date(d).toLocaleDateString('zh-CN'); }
function copyText(text) {
  navigator.clipboard.writeText(text).then(() => toast('已复制到剪贴板')).catch(() => {
    const ta = document.createElement('textarea');
    ta.value = text; document.body.appendChild(ta); ta.select();
    document.execCommand('copy'); ta.remove(); toast('已复制');
  });
}

// ====== 主题切换 ======
function applyTheme(theme) {
  document.documentElement.setAttribute('data-theme', theme);
  localStorage.setItem('theme', theme);
  currentTheme = theme;
  const icon = $('.theme-toggle');
  if (icon) icon.textContent = theme === 'dark' ? '☀️' : '🌙';
}
function toggleTheme() { applyTheme(currentTheme === 'dark' ? 'light' : 'dark'); }

// ====== 导航切换 ======
function switchModule(name) {
  $$('.module').forEach(m => m.classList.remove('active'));
  const target = $('#module-' + name);
  if (target) target.classList.add('active');
  $$('.sidebar-nav .nav-item').forEach(n => n.classList.remove('active'));
  const navItem = $(`.nav-item[data-module="${name}"]`);
  if (navItem) navItem.classList.add('active');
  $('.page-title').textContent = navItem ? navItem.dataset.title : '';
  
  // 同步底部导航
  $$('.bottom-nav-item').forEach(n => n.classList.remove('active'));
  const bottomItem = $(`.bottom-nav-item[data-module="${name}"]`);
  if (bottomItem) bottomItem.classList.add('active');
  
  // 移动端关闭侧边栏
  closeSidebar();
  
  // 关闭更多菜单
  const moreMenu = $('#more-menu');
  if (moreMenu) moreMenu.parentElement.classList.remove('open');
  
  // 加载模块数据
  loadModuleData(name);
}

// ====== 侧边栏控制 ======
function openSidebar() {
  $('.sidebar').classList.add('open');
  $('.sidebar-overlay').classList.add('show');
}
function closeSidebar() {
  $('.sidebar').classList.remove('open');
  $('.sidebar-overlay').classList.remove('show');
  $('#more-menu')?.parentElement?.classList.remove('open');
}
function toggleMoreMenu(e) {
  e.stopPropagation();
  $('#more-menu').parentElement.classList.toggle('open');
}

function loadModuleData(name) {
  const loaders = {
    home: loadHome, news: loadNews, almanac: loadAlmanac, copywriting: loadCopywriting,
    health: loadHealth, menstruation: loadMenstruation, mood: loadMood, tarot: loadTarot,
    settings: loadSettings
  };
  if (loaders[name]) loaders[name]();
}

// ====== 首页概览 ======
async function loadHome() {
  loadWeather(); loadQuote(); loadTodos(); loadFestivals();
}
async function loadWeather() {
  const data = await api('weather');
  if (!data) return;
  const el = $('#home-weather');
  const fc = data.forecast.map(f => {
    const icons = { '晴': '☀️', '多云': '⛅', '阴': '☁️', '小雨': '🌦️', '中雨': '🌧️', '雷阵雨': '⛈️' };
    const icon = icons[f.day_weather] || '🌤️';
    const dayLabel = f.date === new Date().toISOString().slice(0,10) ? '今天' : ['周日','周一','周二','周三','周四','周五','周六'][new Date(f.date).getDay()];
    return `<div class="weather-forecast-item"><div class="day">${dayLabel}</div><div class="icon">${icon}</div><div class="temp">${f.low}~${f.high}°</div></div>`;
  }).join('');
  let alertHtml = '';
  if (data.alert && data.alert.has_alert) {
    const levelClass = { '红色':'level-red','橙色':'level-orange','黄色':'','蓝色':'level-blue' }[data.alert.level] || '';
    alertHtml = `<div class="weather-alert ${levelClass}">
      <div class="alert-title">⚠️ ${data.alert.title}</div>
      <div class="alert-content">${data.alert.content}</div>
      <div class="alert-content" style="margin-top:4px;font-size:12px;">发布时间：${data.alert.publish_time} · 生效时段：${data.alert.effective_period}</div>
    </div>`;
  }
  const today = data.forecast[0];
  const icons = { '晴': '☀️', '多云': '⛅', '阴': '☁️', '小雨': '🌦️', '中雨': '🌧️', '雷阵雨': '⛈️' };
  el.innerHTML = `${alertHtml}
    <div class="weather-main">
      <div class="weather-icon">${icons[today.day_weather] || '🌤️'}</div>
      <div>
        <div class="weather-temp">${today.high}°<span style="font-size:16px;color:var(--text-secondary)">/${today.low}°</span></div>
        <div class="weather-city">${data.city} · ${today.day_weather}</div>
      </div>
    </div>
    <div class="weather-forecast">${fc}</div>`;
}
async function loadQuote() {
  const data = await api('quote');
  if (!data) return;
  $('#quote-cn').textContent = data.content_cn;
  $('#quote-en').textContent = data.content_en || '';
}
async function refreshQuote() {
  const data = await api('quote', { 'refresh': 1 });
  if (data) { $('#quote-cn').textContent = data.content_cn; $('#quote-en').textContent = data.content_en || ''; toast('已换一句'); }
}
async function loadTodos() {
  const data = await api('todo');
  if (data === null) return;
  const total = data.length;
  const done = data.filter(t => t.status == 1).length;
  $('#todo-total').textContent = total;
  $('#todo-done').textContent = done;
  const list = $('#todo-list');
  if (!total) {
    list.innerHTML = '<div class="todo-empty"><span class="emoji">📝</span>暂无待办事项，开始添加吧～</div>';
    return;
  }
  list.innerHTML = data.map(t => `
    <div class="todo-item ${t.status==1?'done':''}">
      <div class="checkbox ${t.status==1?'done':''}" onclick="toggleTodo(${t.id})"></div>
      <span class="todo-text">${escapeHtml(t.title)}</span>
      <span class="todo-del" onclick="delTodo(${t.id})">✕</span>
    </div>`).join('');
}
async function addTodo() {
  const input = $('#todo-input');
  const title = input.value.trim();
  if (!title) return;
  const res = await api('todo', { title }, 'POST');
  if (res !== null) { input.value = ''; loadTodos(); }
}
async function toggleTodo(id) { await api('todo', { id, action: 'toggle' }, 'PUT'); loadTodos(); }
async function delTodo(id) { await api('todo', { id }, 'DELETE'); loadTodos(); }
async function loadFestivals() {
  const data = await api('festival');
  if (!data) return;
  $('#home-festivals').innerHTML = data.map(f => `
    <div class="festival-item">
      <div><div class="f-name">${f.name}</div><div class="f-date">${f.festival_date} ${f.is_lunar?'(农历)':''}</div></div>
      <div class="f-days">${f.days_left}天</div>
    </div>`).join('');
}

// ====== 新闻热点 ======
let newsCategory = '综合';
async function loadNews() {
  loadBlockKeywords();
  const data = await api('news', { category: newsCategory });
  if (!data) return;
  const list = $('#news-list');
  if (!data.length) { list.innerHTML = '<div class="todo-empty"><span class="emoji">📰</span>暂无资讯</div>'; return; }
  list.innerHTML = data.map(n => `
    <div class="news-card" onclick="viewNews(${n.id})">
      <div class="news-title">${escapeHtml(n.title)}</div>
      <div class="news-meta">${escapeHtml(n.source_name)} · ${n.published_at || n.fetched_at}</div>
      <div class="news-summary">${escapeHtml(n.summary || '')}</div>
    </div>`).join('');
}
function switchNewsCat(cat) {
  newsCategory = cat;
  $$('.tag-cat').forEach(t => t.classList.toggle('active', t.dataset.cat === cat));
  loadNews();
}
async function viewNews(id) {
  const data = await api('news', { id });
  if (!data) return;
  $('#news-detail-title').textContent = data.title;
  $('#news-detail-meta').textContent = `${data.source_name} · ${data.published_at}`;
  $('#news-detail-content').textContent = data.content || data.summary;
  $('#news-modal').style.display = 'flex';
}
async function addBlockKeyword() {
  const input = $('#block-keyword');
  const kw = input.value.trim();
  if (!kw) return;
  const res = await api('news_block', { keyword: kw }, 'POST');
  if (res !== null) { input.value = ''; loadBlockKeywords(); loadNews(); toast('已添加屏蔽词'); }
}
async function loadBlockKeywords() {
  const data = await api('news_block');
  if (!data) return;
  $('#block-keywords').innerHTML = data.map(k => `<span class="tag tag-ji" style="cursor:pointer" onclick="delBlockKeyword(${k.id})">${escapeHtml(k.keyword)} ✕</span>`).join('') || '<span class="text-muted" style="font-size:12px">暂无屏蔽词</span>';
}
async function delBlockKeyword(id) {
  await api('news_block', { id }, 'DELETE'); loadBlockKeywords(); loadNews();
}

// ====== 黄历宜忌 ======
let almanacDate = new Date().toISOString().slice(0,10);
async function loadAlmanac() {
  const data = await api('almanac', { date: almanacDate });
  if (!data) return;
  $('#almanac-solar').textContent = `${data.date} ${data.weekday}`;
  $('#almanac-lunar').textContent = `${data.lunar} | ${data.ganzhi}年 ${data.zodiac}年`;
  $('#almanac-term').textContent = `${data.solar_term.current} · 距${data.solar_term.next}还有${data.solar_term.days_to_next}天`;
  $('#almanac-yi').innerHTML = data.yi.map(y => `<span class="tag tag-yi">${y}</span>`).join('');
  $('#almanac-ji').innerHTML = data.ji.map(j => `<span class="tag tag-ji">${j}</span>`).join('');
  $('#almanac-gods').innerHTML = data.gods.map(g => `<span class="tag tag-info">${g}</span>`).join('');
}
function almanacPrev() { almanacDate = new Date(new Date(almanacDate).getTime()-86400000).toISOString().slice(0,10); loadAlmanac(); }
function almanacNext() { almanacDate = new Date(new Date(almanacDate).getTime()+86400000).toISOString().slice(0,10); loadAlmanac(); }
function almanacToday() { almanacDate = new Date().toISOString().slice(0,10); loadAlmanac(); }

// ====== 智能文案 ======
async function loadCopywriting() { loadCopyHistory(); }
async function generateCopy() {
  const params = {
    platform: $('#copy-platform').value,
    topic: $('#copy-topic').value,
    industry: $('#copy-industry').value,
    style: $('#copy-style').value,
    word_count: $('#copy-wordcount').value,
    keywords: $('#copy-keywords').value,
    emoji_enabled: $('#copy-emoji').checked ? 1 : 0
  };
  if (!params.topic) { toast('请输入文案主题'); return; }
  const btn = $('#copy-generate-btn');
  btn.textContent = '生成中...'; btn.disabled = true;
  const data = await api('copywriting', params, 'POST');
  btn.textContent = '一键生成'; btn.disabled = false;
  if (!data) return;
  $('#copy-result').classList.remove('hidden');
  $('#copy-result-title').textContent = data.title;
  $('#copy-result-content').textContent = data.content;
  loadCopyHistory();
}
async function loadCopyHistory() {
  const data = await api('copywriting');
  if (!data) return;
  const el = $('#copy-history');
  if (!data.length) { el.innerHTML = '<div class="text-muted text-center" style="padding:20px;font-size:13px">暂无历史记录</div>'; return; }
  el.innerHTML = data.map(c => `
    <div class="copy-history-item" onclick="viewCopyHistory(${c.id})">
      <div class="ch-title">${escapeHtml(c.topic)} · ${c.platform}</div>
      <div class="ch-meta">${c.style} | ${c.word_count}字 | ${c.created_at}</div>
    </div>`).join('');
}
async function viewCopyHistory(id) {
  const data = await api('copywriting', { id });
  if (!data) return;
  $('#copy-result').classList.remove('hidden');
  $('#copy-result-title').textContent = data.title || data.topic;
  $('#copy-result-content').textContent = data.content;
}

// ====== 八字养生 ======
async function loadHealth() {
  const data = await api('health');
  if (!data) return;
  if (data.profile) {
    $('#health-profile').classList.remove('hidden');
    $('#health-name').textContent = data.profile.name || '未命名';
    $('#health-bazi').textContent = data.profile.bazi_text || '未录入';
    $('#health-elements').textContent = data.profile.five_elements || '未判定';
    $('#health-constitution').textContent = data.profile.constitution || '未判定';
    $('#health-tea').textContent = data.profile.tea_recommend || '枸杞菊花茶（默认推荐）';
    $('#health-diet').textContent = data.profile.diet_advice || '均衡饮食、顺时而食';
    $('#health-exercise').textContent = data.profile.exercise_advice || '散步、太极、游泳';
  } else {
    $('#health-profile').classList.add('hidden');
    $('#health-default').classList.remove('hidden');
  }
  // 节气养生
  $('#health-term').textContent = data.solar_term || '大暑';
}

// ====== 月经周期 ======
async function loadMenstruation() {
  const data = await api('menstruation');
  if (!data) return;
  if (data.phase) {
    $('#period-phase-name').textContent = data.phase.phase;
    $('#period-phase-day').textContent = `周期第${data.phase.day}天`;
    $('#period-phase-desc').textContent = data.phase.desc;
  }
  if (data.next_period) {
    $('#period-next').textContent = data.next_period.days + '天';
    $('#period-next-date').textContent = data.next_period.date || '-';
  }
  if (data.ovulation) {
    $('#period-ovulation').textContent = data.ovulation.date || '-';
  }
  if (data.fertile) {
    $('#period-fertile').textContent = data.fertile.start + ' ~ ' + data.fertile.end;
  }
  if (data.avg_cycle) {
    $('#period-avg-cycle').textContent = data.avg_cycle + '天';
    $('#period-avg-duration').textContent = data.avg_duration + '天';
  }
  // 历史记录
  if (data.records) {
    const el = $('#period-records');
    el.innerHTML = data.records.map(r => `<div class="copy-history-item"><div class="ch-title">${r.start_date} ~ ${r.end_date||'进行中'}</div><div class="ch-meta">持续${r.duration}天 | 周期${r.cycle_length}天</div></div>`).join('') || '<div class="text-muted text-center" style="padding:20px;font-size:13px">暂无记录</div>';
  }
}
async function addPeriodRecord() {
  const start = $('#period-start').value;
  const end = $('#period-end').value;
  if (!start) { toast('请选择开始日期'); return; }
  await api('menstruation', { start_date: start, end_date: end }, 'POST');
  loadMenstruation();
  toast('已添加经期记录');
}

// ====== 心情树洞 ======
let currentMood = '平静';
function selectMood(m) { currentMood = m; $$('.mood-btn').forEach(b => b.classList.toggle('active', b.dataset.mood === m)); }
async function loadMood() {
  const data = await api('mood');
  if (!data) return;
  const el = $('#mood-list');
  el.innerHTML = data.map(n => `
    <div class="mood-list-item">
      <div class="ml-head"><span class="ml-mood">${n.mood_type}</span><span class="ml-time">${n.created_at}</span></div>
      <div class="ml-content">${escapeHtml(n.content)}</div>
    </div>`).join('') || '<div class="text-muted text-center" style="padding:20px;font-size:13px">树洞空空如也，记录第一笔心情吧～</div>';
}
async function addMood() {
  const content = $('#mood-content').value.trim();
  if (!content) { toast('请输入心情内容'); return; }
  await api('mood', { mood_type: currentMood, content }, 'POST');
  $('#mood-content').value = '';
  loadMood();
  toast('已记录到树洞');
}

// ====== 每日塔罗 ======
async function loadTarot() {
  const data = await api('tarot');
  if (!data) return;
  const card = data.card;
  const reversed = data.orientation === '逆位';
  const symbols = { '权杖': '🔥', '圣杯': '💧', '宝剑': '💨', '星币': '🪙' };
  const suitLabels = { '权杖': 'WANDS', '圣杯': 'CUPS', '宝剑': 'SWORDS', '星币': 'PENTACLES' };
  const symbol = symbols[card.suit] || '🌟';
  const suitLabel = suitLabels[card.suit] || card.suit || '';
  
  $('#tarot-display').innerHTML = `
    <div class="card-wrapper">
      <div class="card-frame ${reversed?'reversed':''}">
        <!-- 卡牌背面 -->
        <div class="card-back" style="display:none;">
          <div class="card-back-pattern"></div>
          <div class="card-back-symbol">✦</div>
        </div>
        <!-- 卡牌正面 -->
        <div class="card-face">
          <div class="card-corner tl">✦</div>
          <div class="card-corner tr">✦</div>
          <div class="card-corner bl">✦</div>
          <div class="card-corner br">✦</div>
          <div class="card-symbol-area">
            <div class="card-symbol">${symbol}</div>
            ${suitLabel ? `<div class="card-suit-label">${suitLabel}</div>` : ''}
          </div>
          <div class="card-name-inner">${card.card_name}</div>
        </div>
      </div>
    </div>
    <div class="card-name">${card.card_name}</div>
    <div class="card-meta">${card.arcana}${card.suit?' · '+card.suit:''} · ${data.draw_date}</div>
    <div class="card-orientation ${reversed?'reversed':''}">${data.orientation}</div>
    <div class="tarot-reading mt-16">
      <div class="reading-label">✦ 牌义解读</div>
      <div style="font-size:14px;">${escapeHtml(data.interpretation)}</div>
      <div class="reading-label mt-16">✦ 行动建议</div>
      <div style="font-size:14px;">${escapeHtml(data.advice)}</div>
    </div>`;
}

// ====== 偏好设置 ======
async function loadSettings() {
  const data = await api('settings');
  if (!data) return;
  Object.keys(data).forEach(k => {
    const el = $('#pref-' + k);
    if (el) {
      if (el.type === 'checkbox') el.checked = data[k] == '1' || data[k] === true;
      else el.value = data[k];
    }
  });
}
async function saveSettings() {
  const prefs = {};
  $$('[id^="pref-"]').forEach(el => {
    const k = el.id.replace('pref-', '');
    prefs[k] = el.type === 'checkbox' ? (el.checked ? '1' : '0') : el.value;
  });
  await api('settings', prefs, 'PUT');
  toast('设置已保存');
}

// ====== 辅助 ======
function escapeHtml(s) {
  if (!s) return '';
  return String(s).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
}

// ====== 初始化 ======
document.addEventListener('DOMContentLoaded', () => {
  applyTheme(currentTheme);
  $('.theme-toggle').addEventListener('click', toggleTheme);
  // 移动端菜单按钮
  $('.mobile-menu-btn')?.addEventListener('click', openSidebar);
  // 回车添加待办
  $('#todo-input')?.addEventListener('keydown', e => { if (e.key === 'Enter') addTodo(); });
  // 点击外部关闭更多菜单
  document.addEventListener('click', (e) => {
    if (!e.target.closest('.bottom-nav-more')) {
      $('#more-menu')?.parentElement?.classList.remove('open');
    }
  });
  // ESC关闭侧边栏
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') closeSidebar();
  });
  // 服务器时间
  updateServerTime();
  setInterval(updateServerTime, 1000);
  // 默认加载首页
  switchModule('home');
});
function updateServerTime() {
  const el = $('#server-time');
  if (el) el.textContent = new Date().toLocaleString('zh-CN', { hour12: false });
}

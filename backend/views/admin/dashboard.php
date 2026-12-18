<?php
/**
 * لوحة الإدارة — أثر
 * تتطلب جلسة مشرف وتتعامل مع API الحقيقي، لا مع بيانات معاينة.
 */
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
if (empty($_SESSION['admin_id'])) {
    header('Location: admin-login.html');
    exit;
}
$adminName = $_SESSION['admin_name'] ?? 'المشرف';
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>لوحة الإدارة — أثر</title>
<link href="https://fonts.googleapis.com/css2?family=Cairo:wght@700;800&family=Tajawal:wght@400;500;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/assets/css/style.css?v=20261020-2">
<style>
  .admin-shell { background: var(--color-cream); min-height:100vh; }
  .admin-topbar { background:var(--color-paper); border-bottom:1px solid var(--color-border); padding:16px 0; }
  .admin-toolbar { display:flex; gap:12px; flex-wrap:wrap; align-items:center; justify-content:space-between; margin-bottom:20px; }
  .admin-tabs { display:flex; gap:8px; border-bottom:1px solid var(--color-border); margin-bottom:24px; }
  .admin-tab { border:0; background:transparent; color:var(--color-text-soft); padding:11px 16px; border-bottom:2px solid transparent; font:inherit; cursor:pointer; }
  .admin-tab.active { color:var(--color-primary); border-bottom-color:var(--color-accent); font-weight:700; }
  .admin-view { display:none; }
  .admin-view.active { display:block; }
  .admin-stats { display:grid; grid-template-columns:repeat(4, 1fr); gap:14px; margin-bottom:24px; }
  .admin-stat { background:var(--color-paper); border:1px solid var(--color-border); border-radius:var(--radius-frame); padding:18px; }
  .admin-stat small { color:var(--color-text-soft); display:block; margin-bottom:8px; }
  .admin-stat strong { color:var(--color-primary); font-size:28px; }
  .admin-filter { display:flex; gap:12px; align-items:center; flex-wrap:wrap; margin-bottom:18px; }
  .admin-filter .form-control, .admin-filter .form-select { max-width:280px; border:1px solid var(--color-border); border-radius:12px; padding:10px 14px; }
  .admin-table-wrap { overflow-x:auto; background:var(--color-paper); border:1px solid var(--color-border); border-radius:var(--radius-frame); }
  .admin-table { width:100%; border-collapse:collapse; min-width:850px; }
  .admin-table th, .admin-table td { padding:13px 15px; border-bottom:1px solid var(--color-border); text-align:right; vertical-align:top; }
  .admin-table th { background:#f7f5ef; color:var(--color-primary); font-size:13px; }
  .admin-table td { color:var(--color-text); font-size:14px; }
  .admin-table tr:last-child td { border-bottom:0; }
  .admin-actions { display:flex; gap:7px; flex-wrap:wrap; }
  .program-admin-grid { display:grid; grid-template-columns:1.1fr .9fr; gap:18px; align-items:start; }
  .admin-form-card { background:var(--color-paper); border:1px solid var(--color-border); border-radius:var(--radius-frame); padding:22px; }
  .admin-form-card h2 { font-size:19px; margin:0 0 18px; }
  .admin-form-card .field { margin-bottom:12px; }
  .admin-form-card label { display:block; font-size:13px; font-weight:700; margin-bottom:6px; }
  .admin-form-card input, .admin-form-card textarea, .admin-form-card select { width:100%; border:1px solid var(--color-border); border-radius:10px; padding:10px 12px; font:inherit; }
  .admin-form-card textarea { min-height:90px; resize:vertical; }
  .check-row { display:flex; gap:16px; flex-wrap:wrap; margin:14px 0; }
  .check-row label { display:flex; gap:6px; align-items:center; font-weight:500; }
  .program-item { background:var(--color-paper); border:1px solid var(--color-border); border-radius:14px; padding:15px; margin-bottom:10px; }
  .program-item-head { display:flex; gap:10px; align-items:flex-start; justify-content:space-between; }
  .program-item h3 { font-size:16px; margin:0 0 5px; }
  .program-item p { color:var(--color-text-soft); font-size:13px; margin:0; }
  .program-badges { display:flex; gap:5px; flex-wrap:wrap; margin-top:10px; }
  .admin-badge { background:#edf5ef; color:var(--color-primary); padding:3px 8px; border-radius:20px; font-size:11px; }
  .admin-badge.off { background:#f3eded; color:#9b4a4a; }
  .empty-admin { padding:35px; text-align:center; color:var(--color-text-soft); }
  .error-admin { background:#fff1f1; color:#a53a3a; padding:11px 14px; border-radius:10px; margin-bottom:14px; display:none; }
  @media (max-width:900px) { .admin-stats { grid-template-columns:repeat(2,1fr); } .program-admin-grid { grid-template-columns:1fr; } }
  @media (max-width:560px) { .admin-stats { grid-template-columns:1fr 1fr; } .container-athar { padding-left:16px !important; padding-right:16px !important; } }
</style>
</head>
<body class="admin-shell">

<div class="admin-topbar">
  <div class="container-athar" style="display:flex;align-items:center;justify-content:space-between;gap:16px;">
    <div class="brand"><span class="mark"></span> لوحة إدارة أثر</div>
    <div style="display:flex;align-items:center;gap:14px;">
      <span style="font-size:14px;color:var(--color-text-soft);">مرحباً، <?= htmlspecialchars($adminName, ENT_QUOTES, 'UTF-8') ?></span>
      <button id="logoutBtn" class="btn-athar btn-outline btn-sm" type="button">تسجيل الخروج</button>
    </div>
  </div>
</div>

<main class="container-athar" style="padding:36px 28px;">
  <div id="adminError" class="error-admin" role="alert"></div>

  <section class="admin-stats" aria-label="إحصاءات الإدارة">
    <div class="admin-stat"><small>إجمالي البرامج</small><strong id="statPrograms">—</strong></div>
    <div class="admin-stat"><small>البرامج الظاهرة</small><strong id="statActive">—</strong></div>
    <div class="admin-stat"><small>آثار قيد الانتظار</small><strong id="statPending">—</strong></div>
    <div class="admin-stat"><small>آثار منشورة</small><strong id="statApproved">—</strong></div>
  </section>

  <nav class="admin-tabs" aria-label="أقسام لوحة الإدارة">
    <button class="admin-tab active" type="button" data-tab="tracesView">مراجعة الآثار</button>
    <button class="admin-tab" type="button" data-tab="programsView">إدارة البرامج</button>
  </nav>

  <section id="tracesView" class="admin-view active">
    <div class="admin-toolbar">
      <div>
        <h1 style="font-size:26px;margin:0 0 5px;">الآثار المرسلة</h1>
        <p style="color:var(--color-text-soft);margin:0;font-size:14px;">راجع المشاركات ثم اختر النشر أو الرفض. لا يظهر الأثر للزوار قبل اعتماده.</p>
      </div>
      <button class="btn-athar btn-outline btn-sm" type="button" id="refreshTraces">تحديث</button>
    </div>
    <div class="admin-filter">
      <input type="search" id="searchInput" class="form-control" placeholder="بحث بالاسم أو البرنامج أو الدفعة..." autocomplete="off">
      <select id="statusFilter" class="form-select" aria-label="تصفية الحالة">
        <option value="all">كل الحالات</option>
        <option value="pending" selected>قيد الانتظار</option>
        <option value="approved">منشور</option>
        <option value="rejected">مرفوض</option>
      </select>
    </div>
    <div class="admin-table-wrap">
      <table class="admin-table">
        <thead><tr><th>المشارك</th><th>البرنامج</th><th>الدفعة</th><th>الأثر</th><th>التاريخ</th><th>الحالة</th><th>إجراءات</th></tr></thead>
        <tbody id="tableBody"><tr><td colspan="7" class="empty-admin">جارٍ تحميل الآثار...</td></tr></tbody>
      </table>
    </div>
  </section>

  <section id="programsView" class="admin-view">
    <div class="admin-toolbar">
      <div>
        <h1 style="font-size:26px;margin:0 0 5px;">إدارة البرامج</h1>
        <p style="color:var(--color-text-soft);margin:0;font-size:14px;">أضف أو عدّل البرامج، وقرر أيها يظهر وأيها يبرز في الواجهة الرئيسية.</p>
      </div>
      <button class="btn-athar btn-outline btn-sm" type="button" id="newProgramBtn">برنامج جديد</button>
    </div>
    <div class="program-admin-grid">
      <form id="programForm" class="admin-form-card">
        <h2 id="programFormTitle">إضافة برنامج</h2>
        <input type="hidden" id="programId" value="">
        <div class="field"><label for="programSlug">الرابط المختصر</label><input id="programSlug" required pattern="[a-z0-9]+(-[a-z0-9]+)*" placeholder="program-name" autocomplete="off"></div>
        <div class="field"><label for="programName">اسم البرنامج</label><input id="programName" required autocomplete="off"></div>
        <div class="field"><label for="programCategory">التصنيف</label><input id="programCategory" value="عام" required autocomplete="off"></div>
        <div class="field"><label for="programShort">الوصف المختصر</label><textarea id="programShort" maxlength="500" required></textarea></div>
        <div class="field"><label for="programFull">الوصف الكامل</label><textarea id="programFull" required></textarea></div>
        <div class="field"><label for="programOrder">ترتيب العرض</label><input id="programOrder" type="number" min="0" value="0"></div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;"><div class="field"><label for="programColorFrom">اللون الأول</label><input id="programColorFrom" type="text" value="#0F5132" pattern="#[0-9A-Fa-f]{6}"></div><div class="field"><label for="programColorTo">اللون الثاني</label><input id="programColorTo" type="text" value="#2E7D5A" pattern="#[0-9A-Fa-f]{6}"></div></div>
        <div class="field"><label for="programIcon">مفتاح الأيقونة</label><input id="programIcon" type="text" placeholder="icon-name" autocomplete="off"></div>
        <div class="check-row">
          <label><input type="checkbox" id="programActive" checked> ظاهر للزوار</label>
          <label><input type="checkbox" id="programFeatured"> مميز في الرئيسية</label>
          <label><input type="checkbox" id="requiresActivity"> يطلب اسم النشاط</label>
          <label><input type="checkbox" id="requiresMaterial"> يطلب اسم المادة</label>
          <label><input type="checkbox" id="requiresTrack"> يطلب المسار</label>
        </div>
        <button class="btn-athar btn-primary" type="submit">حفظ البرنامج</button>
        <button class="btn-athar btn-outline" type="button" id="cancelProgramBtn" style="display:none;margin-right:7px;">إلغاء التعديل</button>
      </form>
      <div><div id="programsList"><div class="empty-admin">جارٍ تحميل البرامج...</div></div></div>
    </div>
  </section>
</main>

<script>
(function () {
  'use strict';
  var apiBase = 'index.php?route=';
  var traceApi = apiBase + 'admin/traces';
  var programApi = apiBase + 'admin/programs';
  var currentPrograms = [];
  var searchTimer;

  function escapeHtml(value) {
    return String(value == null ? '' : value).replace(/[&<>'"]/g, function (char) {
      return {'&':'&amp;','<':'&lt;','>':'&gt;',"'":'&#039;', '"':'&quot;'}[char];
    });
  }
  function showError(message) {
    var box = document.getElementById('adminError');
    box.textContent = message || 'تعذر تنفيذ العملية.';
    box.style.display = 'block';
    window.setTimeout(function () { box.style.display = 'none'; }, 5000);
  }
  function jsonFetch(url, options) {
    return fetch(url, options || {}).then(function (response) {
      return response.json().catch(function () { return {}; }).then(function (data) {
        if (!response.ok) throw new Error(data.error || (data.errors || []).join('، ') || 'تعذر تنفيذ العملية');
        return data;
      });
    });
  }
  function statusLabel(status) { return {pending:'قيد الانتظار', approved:'منشور', rejected:'مرفوض'}[status] || status; }
  function statusClass(status) { return {pending:'status-pending', approved:'status-approved', rejected:'status-rejected'}[status] || ''; }
  function loadStats() {
    jsonFetch(apiBase + 'admin/stats').then(function (data) {
      document.getElementById('statPrograms').textContent = data.programs_total || 0;
      document.getElementById('statActive').textContent = data.programs_active || 0;
      document.getElementById('statPending').textContent = data.traces_pending || 0;
      document.getElementById('statApproved').textContent = data.traces_approved || 0;
    }).catch(function (error) { showError(error.message); });
  }
  function loadTraces() {
    var status = document.getElementById('statusFilter').value;
    var search = document.getElementById('searchInput').value.trim();
    var body = document.getElementById('tableBody');
    body.innerHTML = '<tr><td colspan="7" class="empty-admin">جارٍ التحميل...</td></tr>';
jsonFetch(traceApi + '&status=' + encodeURIComponent(status) + '&search=' + encodeURIComponent(search))      .then(renderTraces).catch(function (error) { body.innerHTML = '<tr><td colspan="7" class="empty-admin">تعذر تحميل الآثار.</td></tr>'; showError(error.message); });
  }
  function renderTraces(rows) {
    var body = document.getElementById('tableBody');
    if (!Array.isArray(rows) || !rows.length) { body.innerHTML = '<tr><td colspan="7" class="empty-admin">لا توجد مشاركات بهذه المواصفات.</td></tr>'; return; }
    body.innerHTML = rows.map(function (row) {
      var actions = '<button class="btn-athar btn-sm btn-outline" data-action="approve" data-id="' + row.id + '">نشر</button>' +
        '<button class="btn-athar btn-sm btn-outline" data-action="reject" data-id="' + row.id + '">رفض</button>' +
        '<button class="btn-athar btn-sm btn-outline" data-action="delete" data-id="' + row.id + '">حذف</button>';
      return '<tr><td>' + escapeHtml(row.participant_name || 'مشارك مجهول') + '</td>' +
        '<td>' + escapeHtml(row.program_name) + '</td>' +
        '<td>' + escapeHtml(row.batch) + '</td>' +
        '<td style="max-width:300px;line-height:1.7;">' + escapeHtml(row.body) + (row.review_note ? '<br><small>ملاحظة: ' + escapeHtml(row.review_note) + '</small>' : '') + '</td>' +
        '<td>' + escapeHtml(row.submitted_at) + '</td>' +
        '<td><span class="status-pill ' + statusClass(row.status) + '">' + statusLabel(row.status) + '</span></td>' +
        '<td><div class="admin-actions">' + actions + '</div></td></tr>';
    }).join('');
  }
  function reviewTrace(id, status) {
    var note = window.prompt(status === 'approved' ? 'ملاحظة اختيارية قبل النشر:' : 'سبب الرفض (اختياري):', '');
    if (note === null) return;
    jsonFetch(traceApi + '/' + id + '/status', {method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify({status:status, note:note})})
      .then(function () { loadStats(); loadTraces(); }).catch(function (error) { showError(error.message); });
  }
  function removeTrace(id) {
    if (!window.confirm('هل تريد حذف هذا الأثر نهائياً؟')) return;
    jsonFetch(traceApi + '/' + id, {method:'DELETE'}).then(function () { loadStats(); loadTraces(); }).catch(function (error) { showError(error.message); });
  }
  function loadPrograms() {
    jsonFetch(programApi).then(function (rows) { currentPrograms = rows; renderPrograms(rows); }).catch(function (error) { showError(error.message); });
  }
  function renderPrograms(rows) {
    var list = document.getElementById('programsList');
    if (!rows.length) { list.innerHTML = '<div class="empty-admin">لا توجد برامج.</div>'; return; }
    list.innerHTML = rows.map(function (p) {
      var active = Number(p.is_active) === 1;
      var featured = Number(p.is_featured) === 1;
      return '<article class="program-item"><div class="program-item-head"><div><h3>' + escapeHtml(p.name) + '</h3><p>' + escapeHtml(p.short_desc) + '</p></div>' +
        '<button class="btn-athar btn-outline btn-sm" data-program-edit="' + p.id + '">تعديل</button></div>' +
        '<div class="program-badges"><span class="admin-badge">' + escapeHtml(p.category) + '</span><span class="admin-badge">' + p.traces_count + ' أثر</span>' +
        '<span class="admin-badge ' + (active ? '' : 'off') + '">' + (active ? 'ظاهر' : 'مخفي') + '</span><span class="admin-badge ' + (featured ? '' : 'off') + '">' + (featured ? 'مميز' : 'غير مميز') + '</span></div>' +
        '<div class="admin-actions" style="margin-top:12px;"><button class="btn-athar btn-sm btn-outline" data-program-active="' + p.id + '" data-value="' + (active ? '0' : '1') + '">' + (active ? 'إخفاء' : 'إظهار') + '</button>' +
        '<button class="btn-athar btn-sm btn-outline" data-program-featured="' + p.id + '" data-value="' + (featured ? '0' : '1') + '">' + (featured ? 'إلغاء التمييز' : 'تمييز في الرئيسية') + '</button></div></article>';
    }).join('');
  }
  function editProgram(id) {
    var p = currentPrograms.find(function (item) { return Number(item.id) === Number(id); });
    if (!p) return;
    document.getElementById('programFormTitle').textContent = 'تعديل برنامج';
    document.getElementById('programId').value = p.id;
    document.getElementById('programSlug').value = p.slug || '';
    document.getElementById('programName').value = p.name || '';
    document.getElementById('programCategory').value = p.category || 'عام';
    document.getElementById('programShort').value = p.short_desc || '';
    document.getElementById('programFull').value = p.full_desc || '';
    document.getElementById('programOrder').value = p.sort_order || 0;
    document.getElementById('programColorFrom').value = p.color_from || '#0F5132';
    document.getElementById('programColorTo').value = p.color_to || '#2E7D5A';
    document.getElementById('programIcon').value = p.icon_key || '';
    document.getElementById('programActive').checked = Number(p.is_active) === 1;
    document.getElementById('programFeatured').checked = Number(p.is_featured) === 1;
    document.getElementById('requiresActivity').checked = Number(p.requires_activity_name) === 1;
    document.getElementById('requiresMaterial').checked = Number(p.requires_material_name) === 1;
    document.getElementById('requiresTrack').checked = Number(p.requires_track) === 1;
    document.getElementById('cancelProgramBtn').style.display = 'inline-block';
    document.getElementById('programForm').scrollIntoView({behavior:'smooth', block:'start'});
  }
  function resetProgramForm() {
    document.getElementById('programForm').reset();
    document.getElementById('programId').value = '';
    document.getElementById('programCategory').value = 'عام';
    document.getElementById('programColorFrom').value = '#0F5132';
    document.getElementById('programColorTo').value = '#2E7D5A';
    document.getElementById('programIcon').value = '';
    document.getElementById('programFormTitle').textContent = 'إضافة برنامج';
    document.getElementById('cancelProgramBtn').style.display = 'none';
  }
  document.getElementById('tableBody').addEventListener('click', function (event) {
    var button = event.target.closest('[data-action]'); if (!button) return;
    if (button.dataset.action === 'delete') removeTrace(button.dataset.id);
    else reviewTrace(button.dataset.id, button.dataset.action === 'approve' ? 'approved' : 'rejected');
  });
  document.getElementById('programsList').addEventListener('click', function (event) {
    var edit = event.target.closest('[data-program-edit]');
    if (edit) { editProgram(edit.dataset.programEdit); return; }
    var active = event.target.closest('[data-program-active]');
    if (active) { jsonFetch(programApi + '/' + active.dataset.programActive + '/active', {method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify({active:active.dataset.value === '1'})}).then(loadPrograms).catch(function (e) { showError(e.message); }); return; }
    var featured = event.target.closest('[data-program-featured]');
    if (featured) { jsonFetch(programApi + '/' + featured.dataset.programFeatured + '/featured', {method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify({featured:featured.dataset.value === '1'})}).then(loadPrograms).catch(function (e) { showError(e.message); }); }
  });
  document.getElementById('programForm').addEventListener('submit', function (event) {
    event.preventDefault();
    var id = document.getElementById('programId').value;
    var payload = {slug:document.getElementById('programSlug').value.trim(), name:document.getElementById('programName').value.trim(), category:document.getElementById('programCategory').value.trim(), short_desc:document.getElementById('programShort').value.trim(), full_desc:document.getElementById('programFull').value.trim(), color_from:document.getElementById('programColorFrom').value.trim(), color_to:document.getElementById('programColorTo').value.trim(), icon_key:document.getElementById('programIcon').value.trim(), sort_order:Number(document.getElementById('programOrder').value || 0), is_active:document.getElementById('programActive').checked, is_featured:document.getElementById('programFeatured').checked, requires_activity_name:document.getElementById('requiresActivity').checked, requires_material_name:document.getElementById('requiresMaterial').checked, requires_track:document.getElementById('requiresTrack').checked};
    jsonFetch(id ? programApi + '/' + id : programApi, {method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify(payload)}).then(function () { resetProgramForm(); loadPrograms(); loadStats(); }).catch(function (e) { showError(e.message); });
  });
  document.getElementById('statusFilter').addEventListener('change', loadTraces);
  document.getElementById('searchInput').addEventListener('input', function () { window.clearTimeout(searchTimer); searchTimer = window.setTimeout(loadTraces, 250); });
  document.getElementById('refreshTraces').addEventListener('click', function () { loadStats(); loadTraces(); });
  document.getElementById('newProgramBtn').addEventListener('click', resetProgramForm);
  document.getElementById('cancelProgramBtn').addEventListener('click', resetProgramForm);
  document.querySelectorAll('.admin-tab').forEach(function (tab) { tab.addEventListener('click', function () { document.querySelectorAll('.admin-tab').forEach(function (t) { t.classList.remove('active'); }); document.querySelectorAll('.admin-view').forEach(function (v) { v.classList.remove('active'); }); tab.classList.add('active'); document.getElementById(tab.dataset.tab).classList.add('active'); if (tab.dataset.tab === 'programsView') loadPrograms(); }); });
  document.getElementById('logoutBtn').addEventListener('click', function () { jsonFetch(apiBase + 'admin/logout', {method:'POST'}).then(function () { window.location.href = 'admin-login.html'; }).catch(function (e) { showError(e.message); }); });
  loadStats(); loadTraces();
}());
</script>
</body>
</html>

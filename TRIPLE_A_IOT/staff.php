<?php
require_once __DIR__ . '/auth.php';
requireStaff();
$isRefillingStaff = ($_SESSION['staff_role'] ?? '') === 'Refilling';
$staffRole = $_SESSION['staff_role'] ?? 'Staff';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="csrf-token" content="<?= htmlspecialchars(ensureCsrfToken(), ENT_QUOTES, 'UTF-8') ?>">
  <title>Staff Portal | Double A Water Refilling Station</title>
  <style>
    :root {
      --primary:#2563eb; --primary-dark:#1d4ed8; --sky:#eff6ff;
      --bg:#f4f7fb; --surface:#fff; --text:#172033; --muted:#718096;
      --border:#e5eaf1; --success:#16a34a; --warning:#d97706;
    }
    * { box-sizing:border-box; font-family:Inter,"Segoe UI",Arial,sans-serif; }
    .d-none { display:none !important; }
    body { margin:0; background:var(--bg); color:var(--text); }
    .staff-shell { min-height:100vh; display:grid; grid-template-columns:248px minmax(0,1fr); }
    .sidebar { position:sticky; top:0; height:100vh; background:#10233f; color:#fff; padding:22px 16px; display:flex; flex-direction:column; z-index:20; }
    .brand { display:flex; align-items:center; gap:11px; padding:2px 8px 22px; border-bottom:1px solid rgba(255,255,255,.09); }
    .brand-mark { width:42px; height:42px; border-radius:12px; display:grid; place-items:center; background:linear-gradient(135deg,#38bdf8,#2563eb); font-size:1.35rem; font-weight:800; box-shadow:0 8px 18px rgba(37,99,235,.35); }
    .brand strong { display:block; font-size:.92rem; }
    .brand small { display:block; color:#aebdd1; margin-top:2px; }
    .nav { display:grid; gap:6px; margin-top:22px; }
    .nav-button { width:100%; border:0; border-radius:9px; padding:11px 12px; display:flex; align-items:center; gap:10px; background:transparent; color:#bdc9da; font-weight:650; cursor:pointer; text-align:left; }
    .nav-button svg { width:18px; height:18px; }
    .nav-button.active, .nav-button:hover { background:#1f3b63; color:#fff; }
    .sidebar-footer { margin-top:auto; }
    .logout-link { display:flex; justify-content:center; align-items:center; gap:8px; height:42px; border:1px solid rgba(255,255,255,.12); border-radius:9px; color:#fff; text-decoration:none; font-weight:700; }
    .main { min-width:0; }
    .topbar { height:74px; background:var(--surface); border-bottom:1px solid var(--border); display:flex; align-items:center; justify-content:space-between; padding:0 30px; position:sticky; top:0; z-index:10; }
    .topbar h1 { margin:0; font-size:1.35rem; }
    .topbar-meta { display:flex; align-items:center; gap:10px; color:var(--muted); font-size:.88rem; }
    .staff-avatar { width:38px; height:38px; border-radius:50%; background:#dbeafe; color:#1d4ed8; display:grid; place-items:center; font-weight:800; }
    .content { max-width:1180px; margin:0 auto; padding:26px 30px 38px; }
    .view { display:none; animation:fadeIn .22s ease; }
    .view.active { display:block; }
    @keyframes fadeIn { from { opacity:0; transform:translateY(4px); } to { opacity:1; transform:none; } }
    .welcome-row { display:flex; justify-content:space-between; gap:16px; align-items:flex-end; margin-bottom:18px; }
    .welcome-row h2 { margin:0 0 5px; font-size:1.28rem; }
    .welcome-row p { margin:0; color:var(--muted); }
    .date-chip { padding:9px 12px; border:1px solid var(--border); border-radius:9px; background:#fff; color:var(--muted); font-size:.82rem; white-space:nowrap; }
    .stats { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:14px; margin-bottom:18px; }
    .stat-card { background:var(--surface); border:1px solid var(--border); border-radius:14px; padding:16px; box-shadow:0 7px 22px rgba(31,41,55,.045); display:flex; align-items:center; gap:12px; }
    .stat-icon { width:44px; height:44px; border-radius:11px; display:grid; place-items:center; background:var(--sky); color:var(--primary); font-weight:800; }
    .stat-icon.green { background:#ecfdf3; color:var(--success); }
    .stat-icon.amber { background:#fff7ed; color:var(--warning); }
    .stat-card span { display:block; color:var(--muted); font-size:.78rem; }
    .stat-card strong { display:block; margin-top:3px; font-size:1.35rem; }
    .grid { display:grid; grid-template-columns:minmax(0,1.55fr) minmax(280px,.75fr); gap:18px; }
    .card { background:var(--surface); border:1px solid var(--border); border-radius:14px; box-shadow:0 7px 22px rgba(31,41,55,.045); }
    .card-header { min-height:58px; padding:15px 18px; border-bottom:1px solid var(--border); display:flex; justify-content:space-between; align-items:center; }
    .card-header h2 { margin:0; font-size:.98rem; }
    .card-header span { color:var(--muted); font-size:.78rem; }
    .card-body { padding:18px; }
    .request-list { display:grid; gap:10px; max-height:520px; overflow:auto; }
    .request-item { display:grid; grid-template-columns:42px minmax(0,1fr) auto; gap:11px; align-items:center; padding:12px; border:1px solid var(--border); border-radius:11px; background:#fbfdff; }
    .request-badge { width:42px; height:42px; border-radius:10px; display:grid; place-items:center; background:#eaf2ff; color:var(--primary); font-weight:800; }
    .request-item strong { display:block; font-size:.9rem; }
    .request-item small { color:var(--muted); }
    .status-pill { border-radius:999px; padding:6px 9px; background:#fff7ed; color:#b45309; font-size:.72rem; font-weight:800; }
    .status-pill.pending { background:#fff7ed; color:#b45309; }
    .status-pill.approved { background:#eff6ff; color:#1d4ed8; }
    .status-pill.completed { background:#ecfdf3; color:#15803d; }
    .status-pill.rejected { background:#fef2f2; color:#b91c1c; }
    .request-toolbar { display:grid; grid-template-columns:minmax(180px,1fr) 150px; gap:10px; margin-bottom:14px; }
    .request-toolbar input, .request-toolbar select { height:42px; width:100%; border:1px solid var(--border); border-radius:8px; padding:9px 11px; background:#fff; }
    .request-details { grid-column:2 / -1; color:var(--muted); font-size:.78rem; line-height:1.55; }
    .request-actions { grid-column:2 / -1; display:flex; flex-wrap:wrap; gap:6px; }
    .request-schedule { flex-basis:100%; display:grid; grid-template-columns:1fr 1fr; gap:8px; }
    .request-schedule label { margin:0; display:grid; gap:5px; color:var(--muted); font-size:.72rem; }
    .request-schedule input { height:38px; }
    .request-action { height:32px; border:1px solid var(--border); border-radius:7px; background:#fff; color:var(--text); font-size:.75rem; font-weight:750; cursor:pointer; }
    .request-action:hover { border-color:#93c5fd; background:#eff6ff; }
    .request-action.approve { color:#1d4ed8; border-color:#bfdbfe; }
    .request-action.reject { color:#b91c1c; border-color:#fecaca; }
    .request-action.complete { color:#15803d; border-color:#bbf7d0; }
    .request-action:disabled { opacity:.55; cursor:wait; }
    .new-request-badge { display:inline-grid; place-items:center; min-width:20px; height:20px; margin-left:auto; border-radius:999px; background:#ef4444; color:#fff; font-size:.68rem; }
    .profile-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:10px; }
    .field { padding:12px; border-radius:9px; background:#f8fafc; border:1px solid #edf1f5; overflow-wrap:anywhere; }
    .field small { display:block; margin-bottom:5px; color:var(--muted); }
    label { display:block; margin:12px 0 6px; font-size:.82rem; font-weight:700; }
    input { width:100%; height:42px; padding:9px 11px; border:1px solid var(--border); border-radius:8px; outline:none; }
    input:focus { border-color:#60a5fa; box-shadow:0 0 0 3px rgba(96,165,250,.14); }
    .primary-button { width:100%; height:42px; margin-top:14px; border:0; border-radius:8px; background:var(--primary); color:#fff; font-weight:750; cursor:pointer; }
    .primary-button:disabled { opacity:.65; cursor:wait; }
    .notice { min-height:20px; margin:10px 0 0; font-size:.82rem; }
    .table-wrap { overflow:auto; }
    table { width:100%; border-collapse:collapse; font-size:.84rem; }
    th,td { padding:12px 10px; border-bottom:1px solid var(--border); text-align:left; white-space:nowrap; }
    th { color:var(--muted); font-size:.76rem; text-transform:uppercase; letter-spacing:.04em; }
    .mobile-menu { display:none; border:0; background:transparent; color:var(--text); font-size:1.35rem; cursor:pointer; }
    @media(max-width:900px) {
      .staff-shell { grid-template-columns:1fr; }
      .sidebar { position:fixed; left:-260px; width:248px; transition:left .25s ease; box-shadow:12px 0 30px rgba(15,23,42,.18); }
      .sidebar.open { left:0; }
      .mobile-menu { display:block; }
      .topbar { padding:0 18px; }
      .content { padding:22px 18px; }
      .grid { grid-template-columns:1fr; }
    }
    @media(max-width:620px) {
      .stats { grid-template-columns:1fr; }
      .welcome-row { align-items:flex-start; }
      .date-chip { display:none; }
      .profile-grid { grid-template-columns:1fr; }
      .request-item { grid-template-columns:40px minmax(0,1fr); }
      .status-pill { grid-column:2; justify-self:start; }
      .topbar-meta span { display:none; }
    }
  </style>
</head>
<body>
  <div class="staff-shell">
    <aside class="sidebar" id="staff-sidebar">
      <div class="brand">
        <div class="brand-mark">A</div>
        <div>
          <strong>Double A Water Refilling Station</strong>
        </div>
      </div>
      <nav class="nav" aria-label="Staff navigation">
        <button type="button" class="nav-button active" data-view="dashboard">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>
          Dashboard
        </button>
        <button type="button" class="nav-button" data-view="requests">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
          Gallon Requests
          <span class="new-request-badge d-none" id="pending-request-badge">0</span>
        </button>
        <button type="button" class="nav-button" data-view="attendance">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
          Attendance
        </button>
        <button type="button" class="nav-button" data-view="profile">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 3.6-7 8-7s8 3 8 7"/></svg>
          My Profile
        </button>
      </nav>
      <div class="sidebar-footer">
        <a class="logout-link" href="../Index(Login)/index.php?logout=staff">Log out</a>
      </div>
    </aside>

    <main class="main">
      <header class="topbar">
        <div style="display:flex;align-items:center;gap:10px;">
          <button type="button" class="mobile-menu" id="mobile-menu" aria-label="Open menu">â˜°</button>
        </div>
        <div class="topbar-meta">
          <span><?= htmlspecialchars($staffRole, ENT_QUOTES, 'UTF-8') ?></span>
          <div class="staff-avatar" id="staff-avatar">S</div>
        </div>
      </header>

      <div class="content">
        <section class="view active" data-view-panel="dashboard">
          <div class="welcome-row">
            <div>
              <h2 id="welcome">Staff Overview</h2>
              <p>Manage your assigned tasks and daily activity.</p>
            </div>
            <div class="date-chip" id="today-date"></div>
          </div>
          <div class="stats">
            <div class="stat-card"><div class="stat-icon">#</div><div><span>Total requests</span><strong id="stat-total">0</strong></div></div>
            <div class="stat-card"><div class="stat-icon amber">â—‹</div><div><span>Pending</span><strong id="stat-pending">0</strong></div></div>
            <div class="stat-card"><div class="stat-icon green">âœ“</div><div><span>Completed</span><strong id="stat-completed">0</strong></div></div>
          </div>
          <div class="grid">
            <section class="card">
              <div class="card-header"><h2>Recent Gallon Requests</h2><span id="request-count">0 requests</span></div>
              <div class="card-body">
                <div id="gallon-request-list" class="request-list">
                  <span style="color:var(--muted);">Loading gallon requests...</span>
                </div>
              </div>
            </section>
            <section class="card">
              <div class="card-header"><h2>My Profile</h2><span>Staff account</span></div>
              <div class="card-body">
                <div class="profile-grid">
                  <div class="field"><small>Full name</small><strong id="staff-name">Loadingâ€¦</strong></div>
                  <div class="field"><small>Username</small><strong id="staff-username">â€”</strong></div>
                  <div class="field"><small>Assigned to</small><strong id="staff-assignment">â€”</strong></div>
                  <div class="field"><small>Contact number</small><strong id="staff-contact">â€”</strong></div>
                </div>
              </div>
            </section>
          </div>
        </section>

        <section class="view" data-view-panel="requests">
          <div class="welcome-row"><div><h2>Gallon Requests</h2><p>Customer refill, repair, and replacement requests.</p></div></div>
          <section class="card">
            <div class="card-header"><h2>Customer Requests</h2><span id="requests-view-count">0 requests</span></div>
            <div class="card-body">
              <div class="request-toolbar">
                <input type="search" id="request-search" placeholder="Search customer, type, or gallon..." aria-label="Search gallon requests" />
                <select id="request-status-filter" aria-label="Filter request status">
                  <option value="">All statuses</option>
                  <option value="Pending">Pending</option>
                  <option value="Approved">Approved</option>
                  <option value="Rejected">Rejected</option>
                  <option value="Completed">Completed</option>
                </select>
              </div>
              <div id="gallon-request-list-full" class="request-list"></div>
            </div>
          </section>
        </section>

        <section class="view" data-view-panel="attendance">
          <div class="welcome-row"><div><h2>My Attendance</h2><p>Your staff sign-in and sign-out history.</p></div></div>
          <section class="card">
            <div class="card-header"><h2>Attendance History</h2><span>Latest records</span></div>
            <div class="card-body table-wrap">
              <table>
                <thead><tr><th>Time in</th><th>Time out</th></tr></thead>
                <tbody id="attendance-body"><tr><td colspan="2">Loading attendanceâ€¦</td></tr></tbody>
              </table>
            </div>
          </section>
        </section>

        <section class="view" data-view-panel="profile">
          <div class="welcome-row"><div><h2>Account Settings</h2><p>Manage your staff profile and password.</p></div></div>
          <div class="grid">
            <section class="card">
              <div class="card-header"><h2>Profile Information</h2><span>Account details</span></div>
              <div class="card-body"><div class="profile-grid">
                <div class="field"><small>Full name</small><strong id="profile-full-name">â€”</strong></div>
                <div class="field"><small>Username</small><strong id="profile-username">â€”</strong></div>
                <div class="field"><small>Assigned to</small><strong id="profile-assignment">â€”</strong></div>
                <div class="field"><small>Contact number</small><strong id="profile-contact">â€”</strong></div>
              </div></div>
            </section>
            <section class="card">
              <div class="card-header"><h2>Change Password</h2><span>Security</span></div>
              <div class="card-body">
                <form id="password-form">
                  <label for="current-password">Current password</label>
                  <input id="current-password" type="password" autocomplete="current-password" required />
                  <label for="new-password">New password (at least 8 characters)</label>
                  <input id="new-password" type="password" minlength="8" autocomplete="new-password" required />
                  <label for="confirm-password">Confirm new password</label>
                  <input id="confirm-password" type="password" minlength="8" autocomplete="new-password" required />
                  <button type="submit" class="primary-button">Update Password</button>
                </form>
                <p id="password-notice" class="notice" role="status" aria-live="polite"></p>
              </div>
            </section>
          </div>
        </section>
      </div>
    </main>
  </div>
  <script>
    function securityHeaders() {
      const csrfMeta = document.querySelector('meta[name="csrf-token"]');
      return {'Content-Type':'application/json','X-CSRF-Token':csrfMeta ? csrfMeta.content : ''};
    }

    function escapeHtml(value) {
      return String(value ?? '').replace(/[&<>"']/g, function (character) {
        return {'&':'&amp;', '<':'&lt;', '>':'&gt;', '"':'&quot;', "'":'&#039;'}[character];
      });
    }

    document.getElementById('today-date').textContent = new Intl.DateTimeFormat('en-PH', {
      weekday:'short', month:'short', day:'numeric', year:'numeric'
    }).format(new Date());

    document.querySelectorAll('.nav-button').forEach(function (button) {
      button.addEventListener('click', function () {
        document.querySelectorAll('.nav-button').forEach(function (item) { item.classList.remove('active'); });
        button.classList.add('active');
        document.querySelectorAll('[data-view-panel]').forEach(function (panel) { panel.classList.remove('active'); });
        document.querySelector('[data-view-panel="' + button.dataset.view + '"]').classList.add('active');
        document.getElementById('staff-sidebar').classList.remove('open');
      });
    });

    document.getElementById('mobile-menu').addEventListener('click', function () {
      document.getElementById('staff-sidebar').classList.toggle('open');
    });

    function formatDate(value) {
      if (!value) return 'Currently signed in';
      const date = new Date(String(value).replace(' ', 'T'));
      return Number.isNaN(date.getTime()) ? String(value) : date.toLocaleString();
    }

    function formatSchedule(dateValue, timeValue) {
      if (!dateValue) return 'Date not set';
      const date = new Date(`${dateValue}T${timeValue || '00:00'}:00`);
      return Number.isNaN(date.getTime())
        ? `${dateValue}${timeValue ? ' ' + timeValue : ''}`
        : date.toLocaleString([], {dateStyle:'medium', timeStyle:'short'});
    }

    let staffRequests = [];
    let staffCanManageRequests = false;

    function statusClass(status) {
      return String(status).toLowerCase();
    }

    function requestActions(request) {
      if (!staffCanManageRequests) return '<span class="status-pill pending">Waiting for Staff Approval</span>';
      if (request.request_status === 'Pending') {
        return '<div class="request-schedule">' +
          '<label>Scheduled date<input type="date" class="schedule-date" value="' + (request.scheduled_date || '') + '" min="' + new Date().toISOString().slice(0, 10) + '" required></label>' +
          '<label>Scheduled time<input type="time" class="schedule-time" value="' + (request.scheduled_time || '') + '" required></label>' +
          '</div>' +
          '<button type="button" class="request-action approve" data-request-id="' + request.request_id + '" data-status="Approved">Approve</button>' +
          '<button type="button" class="request-action reject" data-request-id="' + request.request_id + '" data-status="Rejected">Reject</button>';
      }
      if (request.request_status === 'Approved') {
        return '<span class="status-pill approved">Approved ' + escapeHtml(formatDate(request.approved_at)) + '</span>' +
          (request.scheduled_date ? '<small>Scheduled: ' + escapeHtml(formatSchedule(request.scheduled_date, request.scheduled_time)) + '</small>' : '');
      }
      if (request.request_status === 'Rejected') {
        return '<span class="status-pill rejected">Rejected ' + escapeHtml(formatDate(request.rejected_at)) + '</span>';
      }
      if (request.request_status === 'Completed') {
        return '<span class="status-pill completed">Completed ' + escapeHtml(formatDate(request.completed_at)) + '</span>';
      }
      return '';
    }

    function renderRequestLists() {
      const search = (document.getElementById('request-search')?.value || '').trim().toLowerCase();
      const status = document.getElementById('request-status-filter')?.value || '';
      const filtered = staffRequests.filter(request => {
        const searchable = [
          request.customer_name, request.customer_phone, request.address_line, request.landmark,
          request.barangay, request.request_type, request.gallon_type, request.request_status,
          request.notes
        ].join(' ').toLowerCase();
        return (!search || searchable.includes(search)) && (!status || request.request_status === status);
      });

      const markup = filtered.map(request => `
        <div class="request-item">
          <div class="request-badge">#${request.request_id}</div>
          <div>
            <strong>${escapeHtml(request.request_type)} Â· ${escapeHtml(request.gallon_type)} Ã— ${Number(request.quantity)}</strong>
            <small>${escapeHtml(request.customer_name)} Â· ${escapeHtml(request.barangay)} Â· ${formatDate(request.created_at)}</small>
          </div>
          <span class="status-pill ${statusClass(request.request_status)}">${escapeHtml(request.request_status)}</span>
          <div class="request-details">
            ${request.customer_phone ? `Phone: ${escapeHtml(request.customer_phone)}<br>` : ''}
            ${request.address_line ? `Address: ${escapeHtml(request.address_line)}` : ''}
            ${request.landmark ? ` Â· Landmark: ${escapeHtml(request.landmark)}` : ''}
            ${request.notes ? `<br>Notes: ${escapeHtml(request.notes)}` : ''}
          </div>
          <div class="request-actions">${requestActions(request)}</div>
        </div>
      `).join('') || '<span style="color:var(--muted);">No matching gallon requests.</span>';

      document.getElementById('gallon-request-list').innerHTML = filtered.slice(0, 6).map(request => `
        <div class="request-item">
          <div class="request-badge">#${request.request_id}</div>
          <div>
            <strong>${escapeHtml(request.request_type)} Â· ${escapeHtml(request.gallon_type)} Ã— ${Number(request.quantity)}</strong>
            <small>${escapeHtml(request.customer_name)} Â· ${escapeHtml(request.barangay)} Â· ${formatDate(request.created_at)}</small>
          </div>
          <span class="status-pill ${statusClass(request.request_status)}">${escapeHtml(request.request_status)}</span>
        </div>
      `).join('') || '<span style="color:var(--muted);">No gallon requests yet.</span>';
      document.getElementById('gallon-request-list-full').innerHTML = markup;
      document.getElementById('requests-view-count').textContent = filtered.length + (filtered.length === 1 ? ' request' : ' requests');

      document.querySelectorAll('.request-action').forEach(function (button) {
        button.addEventListener('click', function () {
          const requestItem = button.closest('.request-item');
          const scheduledDate = requestItem?.querySelector('.schedule-date')?.value || '';
          const scheduledTime = requestItem?.querySelector('.schedule-time')?.value || '';
          updateGallonRequest(Number(button.dataset.requestId), button.dataset.status, button, scheduledDate, scheduledTime);
        });
      });
    }

    async function updateGallonRequest(requestId, status, button, scheduledDate = '', scheduledTime = '') {
      if (status === 'Approved' && (!scheduledDate || !scheduledTime)) {
        alert('Choose a scheduled delivery date and time before approving.');
        return;
      }
      button.disabled = true;
      try {
        const response = await fetch('api.php?action=update_gallon_request', {
          method: 'POST',
          headers: securityHeaders(),
          body: JSON.stringify({
            request_id: requestId,
            request_status: status,
            scheduled_date: scheduledDate,
            scheduled_time: scheduledTime
          })
        });
        const data = await response.json();
        if (!response.ok || !data.success) throw new Error(data.error || 'Unable to update request.');
        await loadStaffData();
      } catch (error) {
        alert(error.message || 'Unable to update request.');
        button.disabled = false;
      }
    }

    document.getElementById('request-search')?.addEventListener('input', renderRequestLists);
    document.getElementById('request-status-filter')?.addEventListener('change', renderRequestLists);

    async function loadStaffData() {
      const response = await fetch('api.php?action=staff_data');
      const data = await response.json();
      if (!response.ok || !data.success) {
        throw new Error(data.error || 'Unable to load your staff profile.');
      }

      document.getElementById('welcome').textContent = `Hello, ${data.profile.full_name}`;
      staffCanManageRequests = data.profile.assigned_to === 'Refilling';
      document.getElementById('staff-name').textContent = data.profile.full_name;
      document.getElementById('staff-username').textContent = data.profile.username;
      document.getElementById('staff-assignment').textContent = data.profile.assigned_to;
      document.getElementById('staff-contact').textContent = data.profile.contact_no;
      document.getElementById('profile-full-name').textContent = data.profile.full_name;
      document.getElementById('profile-username').textContent = data.profile.username;
      document.getElementById('profile-assignment').textContent = data.profile.assigned_to;
      document.getElementById('profile-contact').textContent = data.profile.contact_no;
      document.getElementById('staff-avatar').textContent = data.profile.full_name.charAt(0).toUpperCase();
      document.getElementById('attendance-body').innerHTML = data.attendance.map(entry => `
        <tr><td>${formatDate(entry.time_in)}</td><td>${formatDate(entry.time_out)}</td></tr>
      `).join('') || '<tr><td colspan="2">No attendance records yet.</td></tr>';
      const requests = data.gallon_requests || [];
      staffRequests = requests;
      renderRequestLists();
      document.getElementById('stat-total').textContent = requests.length;
      document.getElementById('stat-pending').textContent = requests.filter(request => request.request_status === 'Pending').length;
      document.getElementById('stat-completed').textContent = requests.filter(request => request.request_status === 'Completed').length;
      document.getElementById('request-count').textContent = requests.length + (requests.length === 1 ? ' request' : ' requests');
      document.getElementById('requests-view-count').textContent = requests.length + (requests.length === 1 ? ' request' : ' requests');
      const pendingCount = requests.filter(request => request.request_status === 'Pending').length;
      const badge = document.getElementById('pending-request-badge');
      badge.textContent = pendingCount;
      badge.classList.toggle('d-none', pendingCount === 0);
    }

    document.getElementById('password-form').addEventListener('submit', async function (event) {
      event.preventDefault();
      const button = this.querySelector('button[type="submit"]');
      const notice = document.getElementById('password-notice');
      button.disabled = true;
      notice.textContent = '';
      try {
        const response = await fetch('api.php?action=change_staff_password', {
          method: 'POST',
          headers: securityHeaders(),
          body: JSON.stringify({
            current_password: document.getElementById('current-password').value,
            new_password: document.getElementById('new-password').value,
            confirm_password: document.getElementById('confirm-password').value
          })
        });
        const data = await response.json();
        if (!response.ok || !data.success) {
          throw new Error(data.error || 'Unable to update password.');
        }
        this.reset();
        notice.style.color = '#059669';
        notice.textContent = 'Password updated successfully.';
      } catch (error) {
        notice.style.color = '#dc2626';
        notice.textContent = error.message || 'Unable to update password.';
      } finally {
        button.disabled = false;
      }
    });

    loadStaffData().catch(error => {
      document.getElementById('staff-name').textContent = error.message || 'Unable to load profile.';
    });

    setInterval(function () {
      loadStaffData().catch(function () {});
    }, 15000);
  </script>
</body>
</html>

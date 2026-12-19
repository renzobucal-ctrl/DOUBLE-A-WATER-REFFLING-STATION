<?php
require_once __DIR__ . '/auth.php';
requireAdmin();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="csrf-token" content="<?= htmlspecialchars(ensureCsrfToken(), ENT_QUOTES, 'UTF-8') ?>">
  <title>Triple A Water Station â€” Admin Control Panel</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <style>
    :root {
      --bg-main: #f3f7fc;
      --sidebar-bg: #ffffff;
      --primary: #176fa6;
      --primary-light: #eaf5fc;
      --cyan: #08a5bf;
      --emerald: #10b981;
      --amber: #f59e0b;
      --rose: #ef4444;
      --text-dark: #1e293b;
      --text-muted: #64748b;
      --border: #e5edf5;
      --card-shadow: 0 8px 24px rgba(22, 52, 77, 0.055);
    }
    * { box-sizing: border-box; font-family: 'Inter', sans-serif; }
    body { margin: 0; display: flex; min-height: 100vh; background: radial-gradient(ellipse at 85% 0%, #eaf5fc 0, transparent 34%), var(--bg-main); color: var(--text-dark); }

    .sidebar {
      width: 258px; flex: 0 0 258px; background: var(--sidebar-bg); border-right: 1px solid var(--border);
      display: flex; flex-direction: column; padding: 22px 14px 16px; position: sticky; top: 0; height: 100vh;
      overflow-x: hidden; overflow-y: auto; box-shadow: 4px 0 22px rgba(22, 52, 77, 0.035); z-index: 5;
      transition: width .28s ease, flex-basis .28s ease, padding .28s ease;
    }
    .brand {
      display: flex; align-items: center; gap: 11px; padding: 2px 10px 24px;
      font-size: 1.05rem; font-weight: 700; color: var(--text-dark);
    }
    .brand-icon {
      width: 40px; height: 40px; border-radius: 13px;
      background: linear-gradient(145deg, #1675ad, #08a9c1);
      color: white; display: grid; place-items: center; font-weight: 700; font-size: 1.25rem;
      box-shadow: 0 7px 15px rgba(23, 111, 166, .2); flex: 0 0 40px;
    }
    .brand-copy { display: flex; flex-direction: column; gap: 2px; letter-spacing: .01em; min-width: 0; }
    .brand-copy small { color: #8a9bad; font-size: .64rem; font-weight: 700; letter-spacing: .12em; }
    .sidebar-toggle {
      display: grid; place-items: center; flex: 0 0 34px; width: 34px; height: 34px; margin-left: auto;
      border: 1px solid var(--border); border-radius: 10px; background: #f8fafc; color: #64778a;
      cursor: pointer; font-size: 1.15rem; line-height: 1;
    }
    .sidebar-toggle:hover { background: var(--primary-light); color: var(--primary); }
    .sidebar-toggle:focus-visible { outline: 3px solid rgba(23, 111, 166, .25); outline-offset: 2px; }
    .sidebar-toggle span { transition: transform .28s ease; }
    .brand-copy, .nav-btn > span:last-child {
      transition: opacity .16s ease, max-width .28s ease, max-height .28s ease;
    }
    .brand-copy { max-height: 60px; overflow: hidden; }
    .nav-btn > span:last-child { max-width: 180px; min-width: 0; overflow: hidden; white-space: nowrap; }
    .menu-label {
      font-size: 0.67rem; text-transform: uppercase; letter-spacing: 0.11em;
      color: #93a2b3; padding: 16px 13px 8px; font-weight: 700; max-height: 50px; overflow: hidden;
      transition: opacity .16s ease, max-height .28s ease, padding .28s ease;
    }
    .nav-btn {
      display: flex; align-items: center; gap: 10px;
      position: relative; width: 100%; background: transparent; border: 0; color: #64778a;
      text-align: left; padding: 8px 10px; border-radius: 11px; min-height: 44px;
      cursor: pointer; font-size: 0.84rem; font-weight: 550; margin-bottom: 4px;
      transition: background .18s ease, color .18s ease, transform .18s ease;
    }
    .nav-btn:hover { background: #f4f8fc; color: var(--primary); transform: translateX(2px); }
    .nav-btn.active { background: linear-gradient(100deg, #eaf5fc, #f3f9fd); color: var(--primary); font-weight: 700; }
    .nav-btn.active::before { content: ""; position: absolute; left: -14px; top: 8px; bottom: 8px; width: 3px; border-radius: 0 4px 4px 0; background: var(--primary); }
    .nav-icon {
      display: grid; place-items: center; flex: 0 0 31px; height: 31px;
      border-radius: 9px; background: #f4f7fa; color: #111827;
    }
    .nav-icon svg { display: block; width: 18px; height: 18px; }
    .nav-btn.active .nav-icon { background: #fff; box-shadow: 0 2px 7px rgba(23, 111, 166, .09); }
    .nav-btn.logout { margin-top: auto; color: #b94a51; background: #fff5f5; font-weight: 650; }
    .nav-btn.logout:hover { background: #ffecec; transform: none; }

    @media (min-width: 821px) {
      .sidebar.is-collapsed {
        width: 82px; flex-basis: 82px; padding-right: 12px; padding-left: 12px;
      }
      .sidebar.is-collapsed .brand {
        flex-direction: column; justify-content: center; gap: 8px; padding-right: 0; padding-bottom: 16px; padding-left: 0;
      }
      .sidebar.is-collapsed .brand-copy,
      .sidebar.is-collapsed .nav-btn > span:last-child {
        max-width: 0; opacity: 0; pointer-events: none;
      }
      .sidebar.is-collapsed .brand-copy { max-height: 0; }
      .sidebar.is-collapsed .sidebar-toggle { margin-left: 0; }
      .sidebar.is-collapsed .sidebar-toggle span { transform: rotate(180deg); }
      .sidebar.is-collapsed .menu-label { max-height: 0; opacity: 0; padding-top: 0; padding-bottom: 0; }
      .sidebar.is-collapsed .nav-btn { justify-content: center; gap: 0; padding-right: 0; padding-left: 0; }
      .sidebar.is-collapsed .nav-btn.active::before { left: -12px; }
    }

    .main-wrapper { flex: 1; display: flex; flex-direction: column; min-width: 0; }
    .topbar {
      min-height: 70px; background: rgba(255,255,255,.92); border-bottom: 1px solid var(--border);
      padding: 0 32px; display: flex; align-items: center; justify-content: space-between;
      position: sticky; top: 0; z-index: 4; backdrop-filter: blur(12px);
    }
    .search-box {
      display: flex; align-items: center; background: #f5f8fb; border: 1px solid #eef2f6;
      border-radius: 12px; padding: 9px 14px; width: min(360px, 42vw); gap: 9px; color: #91a0b0;
    }
    .search-box input {
      border: none; background: transparent; outline: none; width: 100%; font-size: 0.84rem; color: var(--text-dark);
    }
    .top-actions { display: flex; align-items: center; gap: 18px; }
    .switch-pill {
      display: inline-flex; align-items: center; gap: 8px;
      background: linear-gradient(135deg, #176fa6, #138baa); color: white; text-decoration: none;
      padding: 10px 15px; border-radius: 10px; font-size: 0.8rem; font-weight: 650;
      white-space: nowrap; box-shadow: 0 5px 12px rgba(23, 111, 166, .16); transition: transform .18s ease, box-shadow .18s ease;
    }
    .switch-pill:hover { color: #fff; transform: translateY(-1px); box-shadow: 0 8px 16px rgba(23, 111, 166, .2); }
    .admin-identity { display: flex; align-items: center; gap: 10px; }
    .admin-copy { display: flex; flex-direction: column; gap: 3px; text-align: right; }
    .admin-copy small { color: #91a0b0; font-size: .68rem; }
    .admin-copy strong { color: var(--text-dark); font-size: .8rem; }
    .avatar {
      width: 40px; height: 40px; border-radius: 13px; background: linear-gradient(145deg, #e1f3fb, #dce9fc);
      color: var(--primary); display: grid; place-items: center; font-weight: 750; font-size: 0.82rem;
      border: 2px solid #fff; box-shadow: 0 2px 9px rgba(22, 52, 77, .12);
    }

    .content { padding: 28px clamp(18px, 3vw, 38px) 36px; }
    .page-header { display: flex; justify-content: space-between; align-items: center; gap: 18px; margin-bottom: 24px; }
    .page-header h1 { margin: 0; font-size: clamp(1.35rem, 2vw, 1.7rem); font-weight: 750; letter-spacing: -.035em; }
    .page-header span { display: block; font-size: 0.83rem; font-weight: 450; color: var(--text-muted); margin: 6px 0 0; letter-spacing: 0; }
    .breadcrumb { font-size: 0.78rem; color: #8292a4; background: #fff; border: 1px solid var(--border); padding: 8px 12px; border-radius: 9px; }

    .kpi-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 16px; margin-bottom: 22px; }
    .kpi-card {
      position: relative; overflow: hidden; background: linear-gradient(145deg, #fff 60%, #f8fbfe);
      border-radius: 15px; padding: 19px; min-height: 140px;
      box-shadow: var(--card-shadow); border: 1px solid rgba(226,232,240,0.78);
      display: flex; flex-direction: column; justify-content: space-between;
      transition: transform .2s ease, box-shadow .2s ease;
    }
    .kpi-card:hover { transform: translateY(-3px); box-shadow: 0 12px 28px rgba(22,52,77,.09); }
    .kpi-top { display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px; }
    .kpi-title { font-size: 0.82rem; font-weight: 650; color: #53677b; }
    .kpi-pill { font-size: 0.67rem; padding: 5px 9px; border-radius: 999px; font-weight: 650; }
    .pill-blue { background: #dbeafe; color: #2563eb; }
    .pill-cyan { background: #cffafe; color: #0891b2; }
    .pill-green { background: #d1fae5; color: #059669; }
    .pill-amber { background: #fef3c7; color: #d97706; }
    .kpi-body { display: flex; align-items: center; justify-content: space-between; }
    .kpi-left { display: flex; align-items: center; gap: 12px; }
    .kpi-icon { width: 46px; height: 46px; border-radius: 13px; display: grid; place-items: center; font-size: 1.25rem; box-shadow: inset 0 0 0 1px rgba(255,255,255,.7); }
    .kpi-value { font-size: 1.5rem; font-weight: 750; color: var(--text-dark); letter-spacing: -.03em; }
    .kpi-sub { font-size: 0.75rem; color: var(--text-muted); }
    .mini-bars { display: flex; align-items: flex-end; gap: 4px; height: 36px; }
    .mini-bars span { width: 5px; border-radius: 3px; display: block; }

    .mid-grid { display: grid; grid-template-columns: minmax(0, 1.8fr) minmax(270px, 1fr); gap: 18px; margin-bottom: 20px; }
    .bottom-grid { display: grid; grid-template-columns: minmax(250px, .85fr) minmax(0, 1.6fr); gap: 18px; }
    .card {
      min-width: 0; background: rgba(255,255,255,.96); border-radius: 15px; padding: 21px;
      box-shadow: var(--card-shadow); border: 1px solid rgba(226,232,240,0.78); margin-bottom: 18px;
    }
    .card-header { display: flex; justify-content: space-between; align-items: center; gap: 12px; margin-bottom: 16px; }
    .card-header h3 { margin: 0; font-size: .98rem; font-weight: 700; letter-spacing: -.015em; }

    .brgy-item {
      display: flex; justify-content: space-between; align-items: center;
      padding: 11px 4px; border-bottom: 1px solid #f1f5f9; font-size: 0.88rem;
    }
    .brgy-item:last-child { border-bottom: none; }
    .brgy-location { display: inline-flex; align-items: center; gap: 6px; }
    .brgy-pin { width: 15px; height: 18px; flex: 0 0 15px; color: #111827; }
    .brgy-count { padding: 3px 10px; border-radius: 12px; font-size: 0.76rem; font-weight: 700; }

    table { width: 100%; border-collapse: collapse; font-size: 0.82rem; }
    th, td { text-align: left; padding: 12px 10px; border-bottom: 1px solid #eef3f8; }
    th { color: #8797a8; font-weight: 650; font-size: 0.72rem; text-transform: uppercase; letter-spacing: .045em; background: #f8fafc; }
    tbody tr { transition: background .15s ease; }
    tbody tr:hover { background: #f7fbfe; }
    .badge { padding: 4px 10px; border-radius: 6px; font-size: 0.74rem; font-weight: 600; display: inline-block; }
    .b-green { background: #d1fae5; color: #059669; }
    .b-cyan { background: #cffafe; color: #0891b2; }
    .b-amber { background: #fef3c7; color: #d97706; }
    .b-red { background: #fee2e2; color: #dc2626; }

    .section { display: none; }
    .section.active { display: block; }
    .form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 10px; margin-bottom: 14px; }
    input.ctrl, select.ctrl {
      padding: 9px 12px; border: 1px solid var(--border); border-radius: 8px; font-size: 0.86rem; width: 100%;
    }
    input.ctrl:focus, select.ctrl:focus { outline: none; border-color: #7ab5ce; box-shadow: 0 0 0 3px rgba(23,111,166,.1); }
    .staff-create-form { grid-template-columns: repeat(3, minmax(0, 1fr)); }
    button.primary {
      background: linear-gradient(135deg, var(--primary), #168eaa); color: white; border: none; padding: 10px 16px;
      border-radius: 9px; cursor: pointer; font-weight: 650; font-size: 0.84rem; transition: filter .16s ease, transform .16s ease;
    }
    button.primary:hover { filter: brightness(1.06); transform: translateY(-1px); }
    .staff-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)); gap: 14px; }
    .staff-card {
      display: flex; align-items: flex-start; gap: 12px; width: 100%; padding: 16px;
      border: 1px solid var(--border); border-radius: 12px; background: #fff; text-align: left;
      cursor: pointer; transition: box-shadow 0.2s, transform 0.2s;
    }
    .staff-card:hover { box-shadow: var(--card-shadow); transform: translateY(-2px); }
    .staff-avatar {
      flex: 0 0 46px; height: 46px; border-radius: 15px; display: grid; place-items: center;
      background: linear-gradient(145deg, #eaf5fc, #e8f3f8); color: #8ca3b4; font-weight: 700;
      border: 1px solid #e3eef5; overflow: hidden;
    }
    .staff-avatar svg { width: 30px; height: 30px; }
    .staff-card-info { min-width: 0; }
    .staff-card-name { display: block; color: var(--text-dark); font-weight: 700; }
    .staff-card-detail { display: block; color: var(--text-muted); font-size: 0.8rem; margin-top: 4px; overflow-wrap: anywhere; }
    .staff-notice { margin: 0 0 14px; font-size: 0.88rem; }
    .staff-dialog { width: min(620px, calc(100% - 28px)); max-height: 85vh; border: 0; border-radius: 14px; padding: 0; box-shadow: 0 20px 60px rgba(15,23,42,.25); }
    .staff-dialog::backdrop { background: rgba(15,23,42,.5); }
    .staff-dialog-inner { padding: 22px; }
    .staff-dialog-header { display: flex; align-items: center; justify-content: space-between; gap: 16px; margin-bottom: 18px; }
    .staff-dialog-header h2 { margin: 0; font-size: 1.15rem; }
    .staff-profile-identity { display: flex; align-items: center; gap: 14px; padding: 14px; border-radius: 12px; background: linear-gradient(110deg, #f3f9fd, #f8fbfd); margin-bottom: 16px; }
    .staff-profile-avatar { width: 62px; height: 62px; flex: 0 0 62px; border-radius: 18px; display: grid; place-items: center; background: #e4f0f7; border: 1px solid #dceaf2; color: #8299aa; }
    .staff-profile-avatar svg { width: 42px; height: 42px; }
    .staff-profile-identity strong { display: block; font-size: 1.05rem; }
    .staff-profile-identity small { display: block; margin-top: 5px; color: var(--text-muted); }
    .staff-profile-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; margin-bottom: 20px; }
    .staff-profile-field { padding: 12px; border-radius: 9px; background: #f8fafc; overflow-wrap: anywhere; }
    .staff-profile-field small { display: block; margin-bottom: 4px; color: var(--text-muted); }
    .staff-attendance-list { max-height: 240px; overflow: auto; }
    .staff-attendance-list td, .staff-attendance-list th { padding: 8px; }
    .staff-close { border: 0; border-radius: 8px; padding: 7px 10px; cursor: pointer; background: #f1f5f9; color: var(--text-dark); }

    @media (max-width: 1100px) {
      .kpi-grid { grid-template-columns: repeat(2, 1fr); }
      .mid-grid, .bottom-grid { grid-template-columns: 1fr; }
      .topbar { padding-right: 20px; padding-left: 20px; }
      .search-box { width: min(300px, 32vw); }
      .top-actions { gap: 12px; }
      .switch-pill { padding: 9px 11px; font-size: .75rem; }
    }
    @media (max-width: 820px) {
      body { display: block; }
      .sidebar {
        position: relative; width: 100%; height: auto; overflow: visible; display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 5px; padding: 12px;
        border-right: 0; border-bottom: 1px solid var(--border); transition: none;
      }
      .sidebar-toggle { display: none; }
      .brand, .menu-label { grid-column: 1 / -1; }
      .brand { padding: 3px 8px 10px; }
      .menu-label { padding: 8px 10px 4px; }
      .nav-btn { flex-direction: column; justify-content: center; gap: 4px; min-height: 66px; padding: 6px 3px; margin: 0; font-size: .68rem; text-align: center; }
      .nav-btn.active::before { left: 18%; right: 18%; top: auto; bottom: -1px; width: auto; height: 3px; border-radius: 4px 4px 0 0; }
      .nav-btn:hover { transform: translateY(-1px); }
      .nav-btn.logout { margin-top: 0; }
      .main-wrapper { min-height: calc(100vh - 100px); }
      .topbar { padding: 0 18px; }
      .staff-create-form { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    @media (max-width: 600px) {
      .topbar { gap: 12px; min-height: 64px; }
      .top-actions { gap: 10px; }
      .top-actions .switch-pill { font-size: .7rem; padding: 9px 10px; }
      .card-header { flex-wrap: wrap; }
      .admin-copy { display: none; }
      .content { padding: 20px 14px 28px; }
      .page-header { align-items: flex-start; }
      .breadcrumb { display: none; }
      .kpi-grid { gap: 10px; }
      .kpi-card { padding: 14px; min-height: 128px; }
      .kpi-title { font-size: .75rem; }
      .mini-bars { display: none; }
      .card { padding: 16px; }
      .mid-grid > *, .bottom-grid > * { min-width: 0; }
      table { display: block; width: 100%; max-width: 100%; overflow-x: auto; }
      .staff-grid { grid-template-columns: 1fr; }
      .staff-create-form { grid-template-columns: 1fr; }
      .staff-profile-grid { grid-template-columns: 1fr; }
    }
    @media (max-width: 390px) {
      .search-box { width: auto; flex: 1; padding: 8px 10px; }
      .search-box input { min-width: 0; font-size: .75rem; }
      .topbar { padding: 0 12px; }
      .top-actions .switch-pill { max-width: 126px; }
      .kpi-grid { grid-template-columns: 1fr 1fr; }
    }
    @media (prefers-reduced-motion: reduce) {
      .sidebar, .sidebar-toggle span, .brand-copy, .nav-btn > span:last-child, .menu-label { transition-duration: .01ms; }
    }
  </style>
</head>
<body>

<aside class="sidebar" id="admin-sidebar">
  <div class="brand">
    <div class="brand-icon">ðŸ’§</div>
    <div class="brand-copy"><strong>Triple A Water</strong><small>STATION ADMIN</small></div>
    <button class="sidebar-toggle" id="sidebar-toggle" type="button" aria-label="Collapse sidebar" aria-expanded="true" aria-controls="admin-sidebar" title="Collapse sidebar" onclick="toggleSidebar()"><span aria-hidden="true">â€¹</span></button>
  </div>

  <button class="nav-btn active" data-label="Dashboard" onclick="showTab('dashboard', this)"><span class="nav-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="8" height="8" rx="1.5"></rect><rect x="13" y="3" width="8" height="5" rx="1.5"></rect><rect x="13" y="10" width="8" height="11" rx="1.5"></rect><rect x="3" y="13" width="8" height="8" rx="1.5"></rect></svg></span><span>Dashboard</span></button>

  <div class="menu-label">Management</div>
  <button class="nav-btn" data-label="Orders & Status" onclick="showTab('orders', this)"><span class="nav-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="3"></rect><path d="m7 15 3-3 3 2 4-5M14 9h3v3"></path></svg></span><span>Orders & Status</span></button>
  <button class="nav-btn" data-label="Products" onclick="showTab('products', this)"><span class="nav-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 3h6M10 3v4l-3 3v10a1 1 0 0 0 1 1h8a1 1 0 0 0 1-1V10l-3-3V3M7 11h10M10 16h4"></path></svg></span><span>Products</span></button>
  <button class="nav-btn" data-label="Customers" onclick="showTab('customers', this)"><span class="nav-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="9" cy="8" r="3"></circle><path d="M3 20v-1a6 6 0 0 1 12 0v1M17 11a3 3 0 1 0-1-5.8M18 14a5 5 0 0 1 3 4.6V20"></path></svg></span><span>Customers</span></button>
  <button class="nav-btn" data-label="Staff Members" onclick="showTab('staff', this); loadStaff()"><span class="nav-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="3.5"></circle><path d="M5 21v-1a7 7 0 0 1 14 0v1M17 16l1.5 1.5L21 15"></path></svg></span><span>Staff Members</span></button>
  <button class="nav-btn" data-label="Drivers (Live)" onclick="showTab('drivers', this)"><span class="nav-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h11v11H3zM14 10h4l3 3v4h-7z"></path><circle cx="7.5" cy="18.5" r="1.5"></circle><circle cx="17.5" cy="18.5" r="1.5"></circle><path d="M14 13h7"></path></svg></span><span>Drivers (Live)</span></button>
  <button class="nav-btn" data-label="Inventory" onclick="showTab('inventory', this)"><span class="nav-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 20V12h4v8M10 20V7h4v13M16 20V4h4v16M3 20h18"></path></svg></span><span>Inventory</span></button>
  <button class="nav-btn" data-label="Record" onclick="showTab('records', this)"><span class="nav-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="4" width="14" height="17" rx="2"></rect><path d="M9 4.5h6M9 10h6M9 14h6M9 18h4"></path><path d="M9 2h6v4H9z"></path></svg></span><span>Record</span></button>
  <button class="nav-btn" data-label="Salary" onclick="showTab('salary', this)"><span class="nav-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="6" width="18" height="15" rx="2"></rect><path d="M3 10h18M7 6V4a2 2 0 0 1 2-2h6a2 2 0 0 1 2 2v2"></path><circle cx="15" cy="15" r="2"></circle><path d="M6 15h1"></path></svg></span><span>Salary</span></button>

  <button class="nav-btn logout" data-label="Logout" onclick="logout()"><span class="nav-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 4H5v16h5M14 16l4-4-4-4M8 12h10"></path></svg></span><span>Logout</span></button>
</aside>

<div class="main-wrapper">
  <header class="topbar">
    <div class="search-box">
      <span>ðŸ”</span>
      <input type="text" id="global-search" placeholder="Search customer, order #, or barangay..." onkeyup="filterTables()" />
    </div>
    <div class="top-actions">
      <a class="switch-pill" href="delivery.php">ðŸšš Open Delivery Dashboard</a>
      <div class="admin-identity">
        <div class="admin-copy"><small>Signed in as</small><strong>Administrator</strong></div>
        <div class="avatar" title="Admin - Brgy. Wawa">AA</div>
      </div>
    </div>
  </header>

  <div class="content">

    <!-- OVERVIEW TAB -->
    <div id="tab-dashboard" class="section active">
      <div class="kpi-grid">
        <div class="kpi-card">
          <div class="kpi-top"><span class="kpi-title">Customers</span><span class="kpi-pill pill-blue">Active</span></div>
          <div class="kpi-body">
            <div class="kpi-left">
              <div class="kpi-icon" style="background:#eff6ff; color:#2563eb;">ðŸ‘¥</div>
              <div><div class="kpi-value" id="kpi-customers">0</div><div class="kpi-sub">Registered</div></div>
            </div>
            <div class="mini-bars">
              <span style="height:16px; background:#93c5fd;"></span><span style="height:28px; background:#2563eb;"></span>
              <span style="height:20px; background:#93c5fd;"></span><span style="height:34px; background:#2563eb;"></span>
            </div>
          </div>
        </div>

        <div class="kpi-card">
          <div class="kpi-top"><span class="kpi-title">Orders</span><span class="kpi-pill pill-cyan">Total</span></div>
          <div class="kpi-body">
            <div class="kpi-left">
              <div class="kpi-icon" style="background:#ecfeff; color:#06b6d4;">ðŸ›ï¸</div>
              <div><div class="kpi-value" id="kpi-orders">0</div><div class="kpi-sub">Water Orders</div></div>
            </div>
            <div class="mini-bars">
              <span style="height:22px; background:#67e8f9;"></span><span style="height:34px; background:#06b6d4;"></span>
              <span style="height:18px; background:#67e8f9;"></span><span style="height:30px; background:#06b6d4;"></span>
            </div>
          </div>
        </div>

        <div class="kpi-card">
          <div class="kpi-top"><span class="kpi-title">Active Drivers</span><span class="kpi-pill pill-green">Live GPS</span></div>
          <div class="kpi-body">
            <div class="kpi-left">
              <div class="kpi-icon" style="background:#ecfdf5; color:#10b981;">ðŸšš</div>
              <div><div class="kpi-value" id="kpi-drivers">0</div><div class="kpi-sub" id="kpi-drivers-sub">Available / On Delivery</div></div>
            </div>
            <div class="mini-bars">
              <span style="height:26px; background:#6ee7b7;"></span><span style="height:20px; background:#10b981;"></span>
              <span style="height:34px; background:#10b981;"></span><span style="height:24px; background:#6ee7b7;"></span>
            </div>
          </div>
        </div>

        <div class="kpi-card">
          <div class="kpi-top">
            <span class="kpi-title">Income</span>
            <select id="income-period" class="ctrl" onchange="loadIncomeFilter()" style="width:auto;padding:5px 8px;font-size:.72rem;">
              <option value="today">Today</option>
              <option value="month">This Month</option>
              <option value="year">This Year</option>
              <option value="custom">Custom Date</option>
            </select>
          </div>
          <input id="income-date" type="date" class="ctrl" onchange="loadIncomeFilter()" style="display:none;margin:-4px 0 8px;padding:6px 8px;font-size:.78rem;" />
          <div class="kpi-body">
            <div class="kpi-left">
              <div class="kpi-icon" style="background:#fffbeb; color:#f59e0b;">ðŸ’°</div>
              <div><div class="kpi-value" id="kpi-sales">â‚±0</div><div class="kpi-sub">Paid Income</div></div>
            </div>
            <div class="mini-bars">
              <span style="height:14px; background:#fcd34d;"></span><span style="height:24px; background:#f59e0b;"></span>
              <span style="height:34px; background:#f59e0b;"></span><span style="height:28px; background:#fcd34d;"></span>
            </div>
          </div>
        </div>
      </div>

      <div class="mid-grid">
        <div class="card" style="margin-bottom:0;">
          <div class="card-header">
            <h3>Delivery & Gallon Volume Overview</h3>
            <span style="font-size:0.78rem; color:#64748b;">Brgy. Wawa & Nearby Areas</span>
          </div>
          <canvas id="deliveryChart" height="115"></canvas>
        </div>

        <div class="card" style="margin-bottom:0;">
          <div class="card-header">
            <h3>Barangay Orders List</h3>
            <span style="font-size:0.78rem; color:#2563eb; font-weight:600;">Nasugbu</span>
          </div>
          <div id="barangay-summary-list"></div>
        </div>
      </div>

      <div class="bottom-grid" style="margin-top:22px;">
        <div class="card" style="margin-bottom:0;">
          <div class="card-header"><h3>Gallon Stock Share</h3></div>
          <div style="max-width:230px; margin:0 auto;"><canvas id="stockDonutChart"></canvas></div>
        </div>

        <div class="card" style="margin-bottom:0;">
          <div class="card-header">
            <h3>Recent Orders & Assigned Driver</h3>
            <button class="primary" onclick="showTab('orders', document.querySelectorAll('.nav-btn')[1])">+ New Order</button>
          </div>
          <table>
            <thead><tr><th>#</th><th>Customer</th><th>Driver</th><th>Status</th><th>Amount</th></tr></thead>
            <tbody id="overview-orders-body"></tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- ORDERS & STATUS TAB -->
    <div id="tab-orders" class="section">
      <div class="card">
        <div class="card-header"><h3>Create New Water Order</h3></div>
        <form onsubmit="createOrder(event)" class="form-grid">
          <select class="ctrl" id="ord-customer" required></select>
          <select class="ctrl" id="ord-product" required></select>
          <input class="ctrl" type="number" id="ord-qty" min="1" value="1" placeholder="Quantity (Galon)" required />
          <button type="submit" class="primary">+ Add Order</button>
        </form>
      </div>

      <div class="card">
        <div class="card-header"><h3>All Orders & Status (with Driver Name)</h3></div>
        <table>
          <thead>
            <tr><th>Order #</th><th>Customer</th><th>Barangay</th><th>Items</th><th>Total</th><th>Assigned Driver</th><th>Delivery Status</th></tr>
          </thead>
          <tbody id="admin-orders-body"></tbody>
        </table>
      </div>
    </div>

    <!-- PRODUCTS TAB -->
    <div id="tab-products" class="section">
      <div class="card">
        <div class="card-header"><h3>Products Management</h3></div>
        <form onsubmit="addProduct(event)" class="form-grid">
          <input class="ctrl" type="text" id="prod-name" placeholder="Product Name" required />
          <input class="ctrl" type="text" id="prod-unit" placeholder="Unit (e.g. Slim Gallon)" required />
          <input class="ctrl" type="number" step="0.01" id="prod-price" placeholder="Price (PHP)" required />
          <input class="ctrl" type="number" id="prod-stock" placeholder="Initial Stock" required />
          <button type="submit" class="primary">+ Save Product</button>
        </form>
        <table>
          <thead><tr><th>ID</th><th>Product Name</th><th>Unit</th><th>Price</th><th>Stock</th></tr></thead>
          <tbody id="admin-products-body"></tbody>
        </table>
      </div>
    </div>

    <!-- CUSTOMERS TAB -->
    <div id="tab-customers" class="section">
      <div class="card">
        <div class="card-header"><h3>Customer Directory</h3></div>
        <table>
          <thead><tr><th>Name</th><th>Phone</th><th>Barangay</th><th>Address</th><th>Landmark</th></tr></thead>
          <tbody id="admin-customers-body"></tbody>
        </table>
      </div>
    </div>

    <!-- STAFF MEMBERS TAB -->
    <div id="tab-staff" class="section">
      <div class="card">
        <div class="card-header">
          <div>
            <h3>Staff Members</h3>
            <small style="color:var(--text-muted);">Create accounts, set assignments, and view attendance.</small>
          </div>
        </div>
        <p id="staff-notice" class="staff-notice" role="status" aria-live="polite"></p>
        <form onsubmit="createStaff(event)" class="form-grid staff-create-form">
          <input class="ctrl" type="text" id="staff-name" placeholder="Staff full name" maxlength="120" required />
          <select class="ctrl" id="staff-assignment" required>
            <option value="" disabled selected>Select assigned role</option>
            <option value="Delivery Rider">Delivery Rider</option>
            <option value="Partner Rider">Partner Rider</option>
            <option value="Refilling">Refilling</option>
          </select>
          <input class="ctrl" type="tel" id="staff-contact" placeholder="Contact number" maxlength="25" required />
          <input class="ctrl" type="text" id="staff-username" placeholder="Login username" minlength="3" maxlength="40" required />
          <input class="ctrl" type="password" id="staff-password" placeholder="Temporary password (8+ characters)" minlength="8" required />
          <button type="submit" class="primary">+ Create Staff Account</button>
        </form>
        <p style="color:var(--text-muted);font-size:.82rem;">Give the username and temporary password to the staff member. They can change their password after signing in.</p>
      </div>
      <div class="card">
        <div class="card-header"><h3>Staff Directory</h3><span id="staff-count" class="badge b-cyan">0 members</span></div>
        <div id="staff-grid" class="staff-grid"></div>
      </div>
    </div>

    <!-- DRIVERS TAB -->
    <div id="tab-drivers" class="section">
      <div class="card">
        <div class="card-header"><h3>Drivers (Available / On Delivery + Kasalukuyang Order)</h3></div>
        <table>
          <thead><tr><th>Driver</th><th>RFID UID</th><th>Vehicle</th><th>Status Ngayon</th><th>Kasalukuyang Order</th><th>Last GPS</th></tr></thead>
          <tbody id="admin-drivers-body"></tbody>
        </table>
      </div>
    </div>

    <!-- INVENTORY TAB -->
    <div id="tab-inventory" class="section">
      <div class="card">
        <div class="card-header"><h3>Gallon & Water Inventory</h3></div>
        <table>
          <thead><tr><th>Product</th><th>Unit</th><th>Price</th><th>Current Stock</th><th>Update Stock</th></tr></thead>
          <tbody id="admin-inventory-body"></tbody>
        </table>
      </div>
      <div class="card">
        <div class="card-header"><h3>Customer Gallon Requests</h3></div>
        <table>
          <thead><tr><th>Request</th><th>Customer</th><th>Type</th><th>Gallon / Qty</th><th>Notes</th><th>Status</th></tr></thead>
          <tbody id="admin-gallon-request-body"></tbody>
        </table>
      </div>
    </div>

    <!-- RECORD TAB -->
    <div id="tab-records" class="section">
      <div class="card">
        <div class="card-header"><h3>Completed Delivery Records</h3></div>
        <table>
          <thead><tr><th>Order #</th><th>Date Delivered</th><th>Customer</th><th>Barangay</th><th>Driver</th><th>Items</th><th>Amount</th></tr></thead>
          <tbody id="admin-records-body"></tbody>
        </table>
      </div>
    </div>

    <!-- SALARY TAB -->
    <div id="tab-salary" class="section">
      <div class="card">
        <div class="card-header"><h3>Driver Salary Computation</h3></div>
        <table>
          <thead><tr><th>Driver</th><th>Daily Base Rate</th><th>Rate / Delivery</th><th>Completed Deliveries</th><th>Total Estimated Pay</th></tr></thead>
          <tbody id="admin-salary-body"></tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<dialog id="staff-profile-modal" class="staff-dialog" aria-labelledby="staff-profile-title">
  <div class="staff-dialog-inner">
    <div class="staff-dialog-header">
      <h2 id="staff-profile-title">Staff Profile</h2>
      <button type="button" class="staff-close" onclick="document.getElementById('staff-profile-modal').close()" aria-label="Close profile">âœ•</button>
    </div>
    <div class="staff-profile-identity">
      <span class="staff-profile-avatar" aria-hidden="true">
        <svg viewBox="0 0 64 64" role="img">
          <circle cx="32" cy="21" r="13" fill="currentColor"></circle>
          <path d="M8 58c1.8-14 10.7-22 24-22s22.2 8 24 22H8z" fill="currentColor"></path>
        </svg>
      </span>
      <div><strong id="profile-name"></strong><small id="profile-assignment-summary"></small></div>
    </div>
    <div class="staff-profile-grid">
      <div class="staff-profile-field"><small>Username</small><strong id="profile-username"></strong></div>
      <div class="staff-profile-field"><small>Assigned to</small><strong id="profile-assignment"></strong></div>
      <div class="staff-profile-field"><small>Contact number</small><strong id="profile-contact"></strong></div>
      <div class="staff-profile-field"><small>Account status</small><strong id="profile-status"></strong></div>
      <div class="staff-profile-field"><small>Last login</small><strong id="profile-last-login"></strong></div>
      <div class="staff-profile-field" id="profile-driver-field">
        <small>Linked delivery driver</small>
        <select class="ctrl" id="profile-linked-driver"></select>
        <button type="button" class="primary" style="margin-top:8px;" onclick="saveStaffDriverLink()">Save driver link</button>
      </div>
    </div>
    <h3 style="font-size:1rem;margin:0 0 10px;">Attendance</h3>
    <div class="staff-attendance-list">
      <table>
        <thead><tr><th>Time in</th><th>Time out</th></tr></thead>
        <tbody id="profile-attendance-body"></tbody>
      </table>
    </div>
  </div>
</dialog>

<script>
  function securityHeaders() {
    const csrfMeta = document.querySelector('meta[name="csrf-token"]');
    return {'Content-Type':'application/json','X-CSRF-Token':csrfMeta ? csrfMeta.content : ''};
  }
let appData = {};
let lineChartInstance = null;
let donutChartInstance = null;

function showTab(tab, btn) {
  document.querySelectorAll('.section').forEach(s => s.classList.remove('active'));
  document.querySelectorAll('.nav-btn').forEach(b => b.classList.remove('active'));
  document.getElementById('tab-' + tab).classList.add('active');
  if (btn) btn.classList.add('active');
}

function toggleSidebar() {
  const sidebar = document.getElementById('admin-sidebar');
  const toggle = document.getElementById('sidebar-toggle');
  const isCollapsed = sidebar.classList.toggle('is-collapsed');
  const label = isCollapsed ? 'Expand sidebar' : 'Collapse sidebar';

  toggle.setAttribute('aria-expanded', String(!isCollapsed));
  toggle.setAttribute('aria-label', label);
  toggle.title = label;
  document.querySelectorAll('.sidebar .nav-btn').forEach(button => {
    if (isCollapsed) {
      button.title = button.dataset.label;
    } else {
      button.removeAttribute('title');
    }
  });
}

function logout() {
  if (confirm('Sigurado ka bang gusto mong mag-logout?')) {
    window.location.href = '../Index(Login)/index.php?logout=admin';
  }
}

function escapeHtml(value) {
  return String(value ?? '').replace(/[&<>"']/g, function (char) {
    return {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[char];
  });
}

function formatStaffDate(value) {
  if (!value) return 'No login yet';
  const parsed = new Date(String(value).replace(' ', 'T'));
  return Number.isNaN(parsed.getTime()) ? String(value) : parsed.toLocaleString();
}

function showStaffNotice(message, isError) {
  const notice = document.getElementById('staff-notice');
  notice.textContent = message;
  notice.style.color = isError ? '#dc2626' : '#059669';
}

async function loadStaff() {
  try {
    const response = await fetch('api.php?action=staff_list');
    const data = await response.json();
    if (!response.ok || !data.success) {
      throw new Error(data.error || 'Unable to load staff members.');
    }

    document.getElementById('staff-count').textContent =
      `${data.staff.length} ${data.staff.length === 1 ? 'member' : 'members'}`;
    document.getElementById('staff-grid').innerHTML = data.staff.map(staff => {
      return `
        <button type="button" class="staff-card" onclick="openStaffProfile(${Number(staff.staff_id)})">
          <span class="staff-avatar" aria-hidden="true">
            <svg viewBox="0 0 64 64"><circle cx="32" cy="21" r="13" fill="currentColor"></circle><path d="M8 58c1.8-14 10.7-22 24-22s22.2 8 24 22H8z" fill="currentColor"></path></svg>
          </span>
          <span class="staff-card-info">
            <span class="staff-card-name">${escapeHtml(staff.full_name)}</span>
            <span class="staff-card-detail">${escapeHtml(staff.assigned_to)}</span>
            <span class="staff-card-detail">${escapeHtml(staff.contact_no)}</span>
            <span class="staff-card-detail">${staff.driver_name ? `Driver: ${escapeHtml(staff.driver_name)}` : 'Driver: Not linked'}</span>
            <span class="staff-card-detail">Last login: ${escapeHtml(formatStaffDate(staff.last_time_in))}</span>
          </span>
        </button>
      `;
    }).join('') || '<p style="color:#64748b;">No staff accounts yet.</p>';
  } catch (error) {
    showStaffNotice(error.message || 'Unable to load staff members.', true);
  }
}

async function createStaff(event) {
  event.preventDefault();
  const form = event.currentTarget;
  const button = form.querySelector('button[type="submit"]');
  button.disabled = true;
  try {
    const response = await fetch('api.php?action=create_staff', {
      method: 'POST',
      headers: securityHeaders(),
      body: JSON.stringify({
        full_name: document.getElementById('staff-name').value,
        assigned_to: document.getElementById('staff-assignment').value,
        contact_no: document.getElementById('staff-contact').value,
        username: document.getElementById('staff-username').value,
        password: document.getElementById('staff-password').value
      })
    });
    const data = await response.json();
    if (!response.ok || !data.success) {
      throw new Error(data.error || 'Unable to create staff account.');
    }
    form.reset();
    showStaffNotice('Staff account created. Share the temporary login details with the staff member.', false);
    await loadStaff();
  } catch (error) {
    showStaffNotice(error.message || 'Unable to create staff account.', true);
  } finally {
    button.disabled = false;
  }
}

async function openStaffProfile(staffId) {
  try {
    const response = await fetch(`api.php?action=staff_profile&staff_id=${encodeURIComponent(staffId)}`);
    const data = await response.json();
    if (!response.ok || !data.success) {
      throw new Error(data.error || 'Unable to load staff profile.');
    }

    const profile = data.profile;
    document.getElementById('profile-name').textContent = profile.full_name;
    document.getElementById('profile-username').textContent = profile.username;
    document.getElementById('profile-assignment').textContent = profile.assigned_to;
    document.getElementById('profile-assignment-summary').textContent = profile.assigned_to;
    document.getElementById('profile-contact').textContent = profile.contact_no;
    document.getElementById('profile-status').textContent = Number(profile.is_active) ? 'Active' : 'Inactive';
    document.getElementById('profile-last-login').textContent = formatStaffDate(profile.last_login_at);
    document.getElementById('profile-linked-driver').dataset.staffId = String(staffId);
    document.getElementById('profile-driver-field').style.display =
      profile.assigned_to === 'Delivery Rider' || profile.assigned_to === 'Partner Rider' ? 'block' : 'none';
    document.getElementById('profile-linked-driver').innerHTML =
      `<option value="">-- Not linked --</option>` +
      appData.drivers.map(driver =>
        `<option value="${driver.driver_id}" ${Number(profile.driver_id) === Number(driver.driver_id) ? 'selected' : ''}>${escapeHtml(driver.full_name)}</option>`
      ).join('');
    document.getElementById('profile-attendance-body').innerHTML = data.attendance.map(entry => `
      <tr><td>${escapeHtml(formatStaffDate(entry.time_in))}</td><td>${escapeHtml(entry.time_out ? formatStaffDate(entry.time_out) : 'Currently signed in')}</td></tr>
    `).join('') || '<tr><td colspan="2">No attendance records yet.</td></tr>';
    document.getElementById('staff-profile-modal').showModal();
  } catch (error) {
    showStaffNotice(error.message || 'Unable to load staff profile.', true);
  }
}

async function saveStaffDriverLink() {
  const select = document.getElementById('profile-linked-driver');
  const staffId = Number(select.dataset.staffId || 0);
  const driverId = Number(select.value || 0);
  if (!staffId) return;
  try {
    const response = await fetch('api.php?action=update_staff_driver', {
      method: 'POST',
      headers: securityHeaders(),
      body: JSON.stringify({ staff_id: staffId, driver_id: driverId })
    });
    const data = await response.json();
    if (!response.ok || !data.success) {
      throw new Error(data.error || 'Unable to save driver link.');
    }
    showStaffNotice(driverId ? 'Staff account linked to driver.' : 'Driver link removed.', false);
    await loadStaff();
  } catch (error) {
    showStaffNotice(error.message || 'Unable to save driver link.', true);
  }
}

function statusBadge(status) {
  if (status === 'Delivered' || status === 'Paid' || status === 'Available') return `<span class="badge b-green">${status}</span>`;
  if (status === 'Out for delivery' || status === 'On Delivery') return `<span class="badge b-amber">${status}</span>`;
  return `<span class="badge b-red">${status}</span>`;
}

async function loadIncomeFilter() {
  const period = document.getElementById('income-period').value;
  const dateInput = document.getElementById('income-date');
  dateInput.style.display = period === 'custom' ? 'block' : 'none';
  if (period === 'custom' && !dateInput.value) {
    dateInput.value = new Date().toISOString().slice(0, 10);
  }
  await loadData();
}

async function updateGallonRequest(requestId, status) {
  const response = await fetch('api.php?action=update_gallon_request', {
    method: 'POST',
    headers: securityHeaders(),
    body: JSON.stringify({ request_id: requestId, request_status: status })
  });
  const data = await response.json();
  if (!response.ok || !data.success) {
    alert(data.error || 'Unable to update gallon request.');
    return;
  }
  await loadData();
}

async function loadData() {
  const period = document.getElementById('income-period').value;
  const date = document.getElementById('income-date').value;
  const params = new URLSearchParams({
    action: 'dashboard_data',
    income_period: period,
    income_date: date
  });
  const res = await fetch(`api.php?${params.toString()}`);
  appData = await res.json();
  if (!appData.success) return;

  document.getElementById('kpi-customers').textContent = appData.customers.length;
  document.getElementById('kpi-orders').textContent = appData.orders.length;
  const availDrv = appData.drivers.filter(d => d.status === 'Available').length;
  const onDelDrv = appData.drivers.filter(d => d.status === 'On Delivery').length;
  document.getElementById('kpi-drivers').textContent = `${availDrv} / ${onDelDrv}`;
  document.getElementById('kpi-drivers-sub').textContent = `${availDrv} Available Â· ${onDelDrv} On Delivery`;

  const totalSales = parseFloat(appData.income || 0);
  document.getElementById('kpi-sales').textContent = 'â‚±' + totalSales.toLocaleString('en-PH', {minimumFractionDigits: 2});

  const brgyCounts = {};
  appData.orders.forEach(o => { brgyCounts[o.barangay] = (brgyCounts[o.barangay] || 0) + 1; });
  const pillColors = ['b-green', 'b-cyan', 'b-amber', 'b-red'];
  document.getElementById('barangay-summary-list').innerHTML = Object.entries(brgyCounts).map(([brgy, cnt], idx) => `
    <div class="brgy-item">
      <span class="brgy-location"><svg class="brgy-pin" viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M12 22s8-7.2 8-13a8 8 0 1 0-16 0c0 5.8 8 13 8 13Z"></path><circle cx="12" cy="9" r="3" fill="#fff"></circle></svg><strong>${brgy}</strong></span>
      <span class="brgy-count ${pillColors[idx % pillColors.length]}">${cnt} Orders</span>
    </div>
  `).join('') || '<p style="color:#94a3b8; font-size:0.85rem;">No orders yet.</p>';

  document.getElementById('overview-orders-body').innerHTML = appData.orders.slice(0, 5).map(o => `
    <tr>
      <td><strong>#${o.order_id}</strong></td>
      <td>${o.customer_name}<br><small style="color:#64748b;">${o.barangay}</small></td>
      <td>${o.driver_name || '<span style="color:#94a3b8;">Unassigned</span>'}</td>
      <td>${statusBadge(o.delivery_status)}</td>
      <td><strong>â‚±${parseFloat(o.total_amount).toFixed(2)}</strong></td>
    </tr>
  `).join('');

  renderCharts(appData.products);

  document.getElementById('ord-customer').innerHTML = appData.customers.map(c => `<option value="${c.customer_id}">${c.full_name} (${c.barangay})</option>`).join('');
  document.getElementById('ord-product').innerHTML = appData.products.map(p => `<option value="${p.product_id}">${p.product_name} - â‚±${p.price}</option>`).join('');

  document.getElementById('admin-orders-body').innerHTML = appData.orders.map(o => `
    <tr>
      <td>#${o.order_id}</td><td>${o.customer_name}</td><td>${o.barangay}</td>
      <td>${o.items_summary || '-'}</td><td>â‚±${parseFloat(o.total_amount).toFixed(2)}</td>
      <td><strong>${o.driver_name || '<span style="color:#94a3b8">Unassigned</span>'}</strong></td>
      <td>${statusBadge(o.delivery_status)}</td>
    </tr>
  `).join('');

  document.getElementById('admin-products-body').innerHTML = appData.products.map(p => `
    <tr><td>${p.product_id}</td><td>${p.product_name}</td><td>${p.unit_label}</td><td>â‚±${p.price}</td><td>${p.stock_qty}</td></tr>
  `).join('');

  document.getElementById('admin-customers-body').innerHTML = appData.customers.map(c => `
    <tr><td>${c.full_name}</td><td>${c.phone}</td><td>${c.barangay}</td><td>${c.address_line}</td><td>${c.landmark || '-'}</td></tr>
  `).join('');

  document.getElementById('admin-drivers-body').innerHTML = appData.drivers.map(d => `
    <tr>
      <td><strong>${d.full_name}</strong></td><td><code>${d.rfid_uid}</code></td><td>${d.vehicle_plate || '-'}</td>
      <td>${statusBadge(d.status)}</td><td>${d.current_order || 'Wala'}</td>
      <td>${d.live_lat ? `${parseFloat(d.live_lat).toFixed(5)}, ${parseFloat(d.live_lng).toFixed(5)}` : 'No GPS yet'}</td>
    </tr>
  `).join('');

  document.getElementById('admin-inventory-body').innerHTML = appData.products.map(p => `
    <tr>
      <td>${p.product_name}</td><td>${p.unit_label}</td><td>â‚±${p.price}</td><td><strong>${p.stock_qty}</strong></td>
      <td>
        <input class="ctrl" type="number" id="stk-${p.product_id}" value="${p.stock_qty}" style="width:85px; display:inline-block;" />
        <button class="primary" onclick="updateStock(${p.product_id}, ${p.price})">Save</button>
      </td>
    </tr>
  `).join('');

  document.getElementById('admin-gallon-request-body').innerHTML =
    (appData.gallon_requests || []).map(request => `
      <tr>
        <td>#${request.request_id}<br><small>${escapeHtml(request.created_at)}</small></td>
        <td><strong>${escapeHtml(request.customer_name)}</strong><br><small>${escapeHtml(request.barangay)}</small></td>
        <td>${escapeHtml(request.request_type)}</td>
        <td>${escapeHtml(request.gallon_type)} Ã— ${Number(request.quantity)}</td>
        <td>${escapeHtml(request.notes || '-')}</td>
        <td>
          <select class="ctrl" onchange="updateGallonRequest(${request.request_id}, this.value)">
            ${['Pending','Approved','Rejected','Completed'].map(status =>
              `<option value="${status}" ${request.request_status === status ? 'selected' : ''}>${status}</option>`
            ).join('')}
          </select>
        </td>
      </tr>
    `).join('') || '<tr><td colspan="6">No gallon requests yet.</td></tr>';

  const delivered = appData.orders.filter(o => o.delivery_status === 'Delivered');
  document.getElementById('admin-records-body').innerHTML = delivered.map(o => `
    <tr>
      <td>#${o.order_id}</td><td>${o.delivered_at || o.order_date}</td><td>${o.customer_name}</td>
      <td>${o.barangay}</td><td>${o.driver_name || '-'}</td><td>${o.items_summary}</td>
      <td>â‚±${parseFloat(o.total_amount).toFixed(2)}</td>
    </tr>
  `).join('');

  document.getElementById('admin-salary-body').innerHTML = appData.salaries.map(s => `
    <tr>
      <td><strong>${s.full_name}</strong></td><td>â‚±${parseFloat(s.daily_rate).toFixed(2)}</td>
      <td>â‚±${parseFloat(s.per_delivery_rate).toFixed(2)}</td><td>${s.completed_deliveries}</td>
      <td><strong>â‚±${parseFloat(s.estimated_pay).toFixed(2)}</strong></td>
    </tr>
  `).join('');
}

function renderCharts(products) {
  const ctx1 = document.getElementById('deliveryChart').getContext('2d');
  const volumeRows = appData.daily_volume || [];
  const dates = [];
  for (let i = 6; i >= 0; i -= 1) {
    const date = new Date();
    date.setDate(date.getDate() - i);
    dates.push(date.toISOString().slice(0, 10));
  }
  const labels = dates.map(date => new Date(date + 'T00:00:00').toLocaleDateString('en-PH', { weekday: 'short' }));
  const productNames = [...new Set(volumeRows.map(row => row.product_name))];
  if (!productNames.length) {
    products.slice(0, 3).forEach(product => productNames.push(product.product_name));
  }
  const colors = ['#2563eb', '#06b6d4', '#f59e0b', '#10b981', '#ef4444'];
  const volumeDatasets = productNames.slice(0, 5).map((name, index) => ({
    label: name,
    data: dates.map(date => {
      const row = volumeRows.find(item => item.volume_date === date && item.product_name === name);
      return row ? Number(row.quantity) : 0;
    }),
    borderColor: colors[index % colors.length],
    tension: 0.35,
    fill: false
  }));
  if (!lineChartInstance) {
    lineChartInstance = new Chart(ctx1, {
      type: 'line',
      data: {
        labels: labels,
        datasets: volumeDatasets
      },
      options: { responsive: true, plugins: { legend: { position: 'top' } }, scales: { y: { beginAtZero: true } } }
    });
  } else {
    lineChartInstance.data.labels = labels;
    lineChartInstance.data.datasets = volumeDatasets;
    lineChartInstance.update();
  }

  const ctx2 = document.getElementById('stockDonutChart').getContext('2d');
  if (donutChartInstance) donutChartInstance.destroy();
  donutChartInstance = new Chart(ctx2, {
    type: 'doughnut',
    data: {
      labels: products.map(p => p.unit_label),
      datasets: [{ data: products.map(p => p.stock_qty), backgroundColor: ['#2563eb', '#06b6d4', '#10b981', '#f59e0b'] }]
    },
    options: { cutout: '68%', plugins: { legend: { position: 'bottom' } } }
  });
}

function filterTables() {
  const q = document.getElementById('global-search').value.toLowerCase();
  document.querySelectorAll('tbody tr').forEach(tr => {
    tr.style.display = tr.textContent.toLowerCase().includes(q) ? '' : 'none';
  });
}

async function createOrder(e) {
  e.preventDefault();
  await fetch('api.php?action=create_order', {
    method: 'POST', headers: securityHeaders(),
    body: JSON.stringify({
      customer_id: document.getElementById('ord-customer').value,
      product_id: document.getElementById('ord-product').value,
      quantity: document.getElementById('ord-qty').value
    })
  });
  loadData();
}

async function addProduct(e) {
  e.preventDefault();
  await fetch('api.php?action=save_product', {
    method: 'POST', headers: securityHeaders(),
    body: JSON.stringify({
      product_name: document.getElementById('prod-name').value,
      unit_label: document.getElementById('prod-unit').value,
      price: document.getElementById('prod-price').value,
      stock_qty: document.getElementById('prod-stock').value
    })
  });
  e.target.reset();
  loadData();
}

async function updateStock(id, price) {
  const stock = document.getElementById('stk-' + id).value;
  await fetch('api.php?action=save_product', {
    method: 'POST', headers: securityHeaders(),
    body: JSON.stringify({ product_id: id, price: price, stock_qty: stock })
  });
  loadData();
}

async function addCustomer(e) {
  e.preventDefault();
  await fetch('api.php?action=add_customer', {
    method: 'POST', headers: securityHeaders(),
    body: JSON.stringify({
      full_name: document.getElementById('cust-name').value,
      phone: document.getElementById('cust-phone').value,
      barangay: document.getElementById('cust-brgy').value,
      address_line: document.getElementById('cust-addr').value,
      landmark: document.getElementById('cust-landmark').value,
      latitude: document.getElementById('cust-lat').value || null,
      longitude: document.getElementById('cust-lng').value || null
    })
  });
  e.target.reset();
  loadData();
}

async function addDriver(e) {
  e.preventDefault();
  await fetch('api.php?action=add_driver', {
    method: 'POST', headers: securityHeaders(),
    body: JSON.stringify({
      rfid_uid: document.getElementById('drv-uid').value,
      full_name: document.getElementById('drv-name').value,
      contact_no: document.getElementById('drv-phone').value,
      vehicle_plate: document.getElementById('drv-plate').value,
      daily_rate: document.getElementById('drv-daily').value,
      per_delivery_rate: document.getElementById('drv-perdel').value
    })
  });
  e.target.reset();
  loadData();
}

loadData();
loadStaff();
setInterval(loadData, 8000);
setInterval(loadStaff, 15000);
</script>
</body>
</html>

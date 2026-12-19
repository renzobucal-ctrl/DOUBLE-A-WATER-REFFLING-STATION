<?php
require_once __DIR__ . '/auth.php';
requireDeliveryAccess();
$isDeliveryRider = isStaffInRole(['Delivery Rider', 'Partner Rider']);
$loggedInRiderName = $isDeliveryRider ? (string)($_SESSION['staff_name'] ?? '') : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="csrf-token" content="<?= htmlspecialchars(ensureCsrfToken(), ENT_QUOTES, 'UTF-8') ?>">
  <title>Double AA Water Station â€” Delivery Control Panel</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
  <style>
    :root {
      --bg-main: #f4f6fb;
      --primary: #2563eb;
      --primary-light: #eff6ff;
      --text-dark: #1e293b;
      --text-muted: #64748b;
      --border: #e2e8f0;
      --card-shadow: 0 4px 20px rgba(15, 23, 42, 0.04);
    }
    * { box-sizing: border-box; font-family: 'Inter', sans-serif; }
    body { margin: 0; display: flex; min-height: 100vh; background: var(--bg-main); color: var(--text-dark); }

    .sidebar {
      width: 240px; background: linear-gradient(180deg, #fff 0%, #fbfdff 100%); border-right: 1px solid var(--border);
      display: flex; flex-direction: column; padding: 20px 14px; position: sticky; top: 0; height: 100vh;
      box-shadow: 8px 0 24px rgba(15, 23, 42, .035); z-index: 3;
    }
    .brand {
      display: flex; align-items: center; gap: 11px; padding: 4px 8px 19px; margin-bottom: 14px;
      border-bottom: 1px solid var(--border); font-size: 1.15rem; font-weight: 700; letter-spacing: -.025em;
    }
    .brand-icon {
      width: 40px; height: 40px; flex: 0 0 40px; border-radius: 13px;
      background: linear-gradient(135deg, #2563eb, #06b6d4);
      color: white; display: grid; place-items: center; box-shadow: 0 7px 15px rgba(37, 99, 235, .2);
    }
    .nav-item {
      display: flex; align-items: center; gap: 11px; min-height: 50px; padding: 6px 10px; margin-bottom: 6px;
      position: relative; border: 1px solid transparent; border-radius: 12px;
      text-decoration: none; color: var(--text-muted); font-size: 0.88rem; font-weight: 550; line-height: 1.35;
      transition: background .18s ease, color .18s ease, border-color .18s ease, box-shadow .18s ease, transform .18s ease;
    }
    .nav-item-icon {
      width: 36px; height: 36px; flex: 0 0 36px; padding: 9px; border-radius: 11px;
      background: #f1f5f9; color: #111827; transition: background .18s ease, box-shadow .18s ease, transform .18s ease;
    }
    .nav-item.active {
      background: linear-gradient(105deg, #eaf4ff, #f5f9ff); border-color: #dbeafe;
      color: var(--primary); font-weight: 650; box-shadow: 0 6px 16px rgba(37, 99, 235, .08);
    }
    .nav-item.active::before {
      content: ""; position: absolute; left: -1px; top: 10px; bottom: 10px; width: 3px;
      border-radius: 0 4px 4px 0; background: var(--primary);
    }
    .nav-item.active .nav-item-icon { background: #fff; box-shadow: 0 3px 9px rgba(37, 99, 235, .1); }
    .nav-item:hover { background: #f5f9ff; border-color: #e2ebf5; color: var(--primary); transform: translateX(2px); }
    .nav-item:hover .nav-item-icon { background: #fff; }
    @media (prefers-reduced-motion: reduce) {
      .nav-item, .nav-item-icon { transition-duration: .01ms; }
    }

    .main-wrapper { flex: 1; display: flex; flex-direction: column; min-width: 0; }
    .topbar {
      height: 68px; background: #ffffff; border-bottom: 1px solid var(--border);
      padding: 0 28px; display: flex; align-items: center; justify-content: space-between;
    }
    .switch-pill {
      background: #0f172a; color: white; text-decoration: none;
      padding: 8px 14px; border-radius: 8px; font-size: 0.82rem; font-weight: 600;
    }
    .content { padding: 24px 28px; }
    .page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
    .page-header h1 { margin: 0; font-size: 1.35rem; font-weight: 700; }
    .page-header span { font-size: 0.88rem; font-weight: 400; color: var(--text-muted); margin-left: 6px; }
    .gps-status { margin: 0 0 12px; color: var(--text-muted); font-size: .86rem; }
    .phone-gps-control {
      display: flex; flex-wrap: wrap; align-items: end; gap: 10px;
      margin: 0 0 14px; padding: 14px; border: 1px solid var(--border);
      border-radius: 12px; background: #f8fafc;
    }
    .phone-gps-control label { display: grid; gap: 5px; color: var(--text-muted); font-size: .8rem; font-weight: 600; }
    .phone-gps-control select { min-width: 190px; background: white; }
    .phone-gps-control button { padding: 8px 12px; border: 0; border-radius: 7px; background: var(--primary); color: white; font-weight: 600; cursor: pointer; }
    .phone-gps-control button.secondary { background: #475569; }
    .phone-gps-control button:disabled { opacity: .6; cursor: wait; }
    .phone-gps-status { flex: 1 1 100%; margin: 0; color: var(--text-muted); font-size: .82rem; }
    .route-controls, .order-toolbar { display:flex; flex-wrap:wrap; gap:8px; }
    .route-controls { margin-bottom:12px; }
    .route-controls button, .toolbar-button {
      border:1px solid #cbd5e1; background:#fff; color:#334155; border-radius:7px;
      padding:7px 10px; font-size:.78rem; font-weight:650; cursor:pointer;
    }
    .route-controls button:hover, .toolbar-button:hover { border-color:#93c5fd; color:#2563eb; background:#eff6ff; }
    .order-toolbar { align-items:center; margin-bottom:12px; }
    .order-toolbar input, .order-toolbar select {
      height:38px; border:1px solid #cbd5e1; border-radius:7px; background:#fff;
      padding:7px 9px; font-size:.82rem;
    }
    .order-toolbar input { flex:1 1 220px; }
    .order-toolbar select { min-width:170px; }
    .delivery-notice { display:none; position:fixed; right:18px; bottom:18px; z-index:2000;
      max-width:330px; padding:12px 14px; border-radius:10px; background:#0f172a; color:#fff;
      box-shadow:0 12px 30px rgba(15,23,42,.25); font-size:.82rem; }
    .delivery-notice.show { display:block; }
    .proof-modal-backdrop { display:none; position:fixed; inset:0; z-index:3000; background:rgba(15,23,42,.48);
      align-items:center; justify-content:center; padding:16px; }
    .proof-modal-backdrop.show { display:flex; }
    .proof-modal { width:min(420px,100%); background:#fff; border-radius:14px; padding:18px; box-shadow:0 20px 50px rgba(15,23,42,.28); }
    .proof-modal h3 { margin:0 0 14px; font-size:1rem; }
    .proof-modal label { display:grid; gap:6px; margin-bottom:10px; color:#475569; font-size:.78rem; font-weight:650; }
    .proof-modal input, .proof-modal textarea { width:100%; border:1px solid #cbd5e1; border-radius:8px; padding:9px 10px; font-size:.86rem; }
    .proof-modal textarea { min-height:70px; resize:vertical; }
    .proof-actions { display:flex; justify-content:flex-end; gap:8px; margin-top:12px; }

    .kpi-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; margin-bottom: 22px; }
    .kpi-card {
      background: white; border-radius: 14px; padding: 16px 18px;
      box-shadow: var(--card-shadow); border: 1px solid rgba(226,232,240,0.6);
      display: flex; align-items: center; gap: 14px;
    }
    .kpi-icon { width: 44px; height: 44px; border-radius: 12px; display: grid; place-items: center; font-size: 1.25rem; }
    .kpi-val { font-size: 1.35rem; font-weight: 700; }
    .kpi-lbl { font-size: 0.78rem; color: var(--text-muted); }

    .card {
      background: white; border-radius: 14px; padding: 20px;
      box-shadow: var(--card-shadow); border: 1px solid rgba(226,232,240,0.6); margin-bottom: 22px;
    }
    .card h2 { margin: 0 0 14px; font-size: 1.05rem; font-weight: 700; }
    .delivery-map-layout {
      display: grid; grid-template-columns: minmax(280px, 360px) minmax(0, 1fr);
      align-items: start; gap: 16px; margin-bottom: 22px;
    }
    .delivery-map-panel { max-height: min(82vh, 1000px); overflow-y: auto; margin-bottom: 0; }
    .delivery-map-panel .gps-status { line-height: 1.5; }
    .delivery-map-panel .phone-gps-control { display: grid; align-items: stretch; margin-bottom: 0; }
    .delivery-map-panel .phone-gps-control label,
    .delivery-map-panel .phone-gps-control select,
    .delivery-map-panel .phone-gps-control button { width: 100%; min-width: 0; }
    .delivery-map-panel .phone-gps-status { flex: initial; }
    .driver-active-orders { margin-top: 16px; padding-top: 14px; border-top: 1px solid var(--border); }
    .driver-active-orders h3 { margin: 0 0 10px; font-size: .92rem; font-weight: 700; }
    .driver-map-order-list { display: grid; gap: 8px; }
    .driver-map-order-card { padding: 10px; border: 1px solid var(--border); border-radius: 10px; background: #fff; }
    .driver-map-order-card strong { display: block; color: var(--primary); font-size: .84rem; }
    .driver-map-order-card p { margin: 5px 0 0; color: var(--text-muted); font-size: .78rem; line-height: 1.4; overflow-wrap: anywhere; }
    .driver-map-order-card .btn-pin { width: 100%; }
    .delivery-map-card { min-width: 0; margin-bottom: 0; }
    #map { height: min(82vh, 1000px); min-height: 560px; width: 100%; border-radius: 12px; }

    .brgy-group { margin-bottom: 18px; border: 1px solid var(--border); border-radius: 12px; overflow: hidden; }
    .brgy-header {
      background: #eff6ff; color: #1d4ed8; padding: 11px 16px;
      font-weight: 700; font-size: 0.9rem; display: flex; justify-content: space-between;
    }
    table { width: 100%; border-collapse: collapse; font-size: 0.86rem; }
    th, td { text-align: left; padding: 11px 12px; border-bottom: 1px solid #f1f5f9; vertical-align: top; }
    th { background: #f8fafc; color: var(--text-muted); font-size: 0.8rem; }
    select { padding: 6px 8px; border-radius: 7px; border: 1px solid #cbd5e1; font-size: 0.82rem; }
    .btn-pin {
      background: var(--primary); color: white; border: none; padding: 5px 10px;
      border-radius: 6px; cursor: pointer; font-size: 0.76rem; font-weight: 600; margin-top: 5px;
    }
    .badge { padding: 4px 9px; border-radius: 6px; font-size: 0.74rem; font-weight: 600; }
    .paid { background: #d1fae5; color: #059669; }
    .unpaid { background: #fee2e2; color: #dc2626; }

    @media (max-width: 900px) {
      .kpi-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; }
      .kpi-card { padding: 14px; gap: 10px; }
    }

    @media (max-width: 820px) {
      body { display: block; }
      .sidebar {
        position: sticky; top: 0; width: 100%; height: auto; min-height: 60px;
        flex-direction: row; align-items: center; gap: 6px; padding: 8px 10px;
        overflow-x: auto; border-right: 0; border-bottom: 1px solid var(--border);
        box-shadow: 0 4px 14px rgba(15, 23, 42, .06);
      }
      .brand { flex: 0 0 auto; padding: 0; margin: 0 4px 0 0; border: 0; }
      .brand > div:last-child { display: none; }
      .brand-icon { width: 36px; height: 36px; flex-basis: 36px; }
      .nav-item { flex: 0 0 auto; min-height: 42px; gap: 7px; padding: 4px 8px; margin: 0; font-size: .78rem; }
      .nav-item-icon { width: 30px; height: 30px; flex-basis: 30px; padding: 7px; }
      .main-wrapper { width: 100%; }
      .topbar { min-height: 60px; height: auto; gap: 10px; padding: 10px 16px; }
      .content { padding: 18px 16px; }
      .card { padding: 16px; margin-bottom: 16px; }
      .delivery-map-layout { grid-template-columns: minmax(250px, 300px) minmax(0, 1fr); gap: 12px; }
      .delivery-map-panel, .delivery-map-card { padding: 14px; }
      #map { height: min(78vh, 900px); min-height: 520px; }
      #orders-sec table, #history-sec table { min-width: 720px; }
    }

    @media (max-width: 560px) {
      .topbar { padding: 10px 12px; }
      .topbar > div:first-child { max-width: 58%; font-size: .76rem; line-height: 1.35; }
      .switch-pill { padding: 8px 10px; font-size: .72rem; white-space: nowrap; }
      .content { padding: 14px 10px; }
      .page-header { margin-bottom: 14px; }
      .page-header h1 { font-size: 1.15rem; line-height: 1.3; }
      .page-header span { display: block; margin: 4px 0 0; font-size: .78rem; }
      .kpi-grid { gap: 9px; margin-bottom: 14px; }
      .kpi-card { min-width: 0; padding: 11px 9px; gap: 8px; border-radius: 12px; }
      .kpi-icon { width: 34px; height: 34px; flex: 0 0 34px; border-radius: 10px; font-size: 1rem; }
      .kpi-val { font-size: 1.12rem; }
      .kpi-lbl { font-size: .68rem; line-height: 1.25; }
      .card { padding: 12px; border-radius: 12px; }
      .card h2 { font-size: .95rem; line-height: 1.4; }
      .gps-status { font-size: .8rem; line-height: 1.45; }
      .phone-gps-control { align-items: stretch; }
      .phone-gps-control label, .phone-gps-control select, .phone-gps-control button { width: 100%; }
      .delivery-map-layout { grid-template-columns: minmax(0, 1fr); }
      .delivery-map-panel { max-height: none; }
      #map { height: min(72vh, 760px); min-height: 480px; }
      .brgy-header { align-items: flex-start; gap: 6px; padding: 10px; font-size: .8rem; }
      .brgy-header > span:last-child { white-space: nowrap; }
    }
    @media (max-width: 700px) {
      .delivery-map-layout { grid-template-columns: minmax(0, 1fr); }
      .delivery-map-panel { max-height: none; }
    }
  </style>
</head>
<body>

<aside class="sidebar">
  <div class="brand">
    <div class="brand-icon" aria-hidden="true">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
        <path d="M3 6h11v12H3zM14 10h4l3 4v4h-7z"></path>
        <circle cx="7.5" cy="18" r="1.5"></circle>
        <circle cx="17.5" cy="18" r="1.5"></circle>
      </svg>
    </div>
    <div>Double AA <span style="color:#2563eb; font-weight:400;">Delivery</span></div>
  </div>
  <a class="nav-item active" href="#map-sec"><svg class="nav-item-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z"></path><circle cx="12" cy="10" r="2.5"></circle></svg>Live Map &amp; Routes</a>
  <a class="nav-item" href="#orders-sec"><svg class="nav-item-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="4" width="14" height="17" rx="2"></rect><path d="M9 4.5h6M9 10h6M9 14h6M9 18h4"></path><path d="M9 2h6v4H9z"></path></svg>Order Today (Barangay)</a>
  <a class="nav-item" href="#history-sec"><svg class="nav-item-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"></circle><path d="M12 7v5l3 2"></path></svg>Delivery History</a>
</aside>

<div class="main-wrapper">
  <header class="topbar">
    <div style="font-weight:600; color:#475569;">Brgy. Wawa, Nasugbu â€” Delivery Dispatch</div>
    <a class="switch-pill" href="<?= isAdminAuthenticated() ? 'admin.php' : '../Index(Login)/index.php?logout=staff' ?>"><?= isAdminAuthenticated() ? 'â† Back to Admin Dashboard' : 'Log out' ?></a>
  </header>

  <div class="content">
    <div class="page-header">
      <h1>Delivery Dashboard <span>Live Route & Order Dispatch</span></h1>
    </div>

    <div class="kpi-grid">
      <div class="kpi-card">
        <div class="kpi-icon" style="background:#fef3c7; color:#d97706;" aria-hidden="true">P</div>
        <div><div class="kpi-val" id="d-pending">0</div><div class="kpi-lbl">Pending Orders</div></div>
      </div>
      <div class="kpi-card">
        <div class="kpi-icon" style="background:#dbeafe; color:#2563eb;" aria-hidden="true">D</div>
        <div><div class="kpi-val" id="d-transit">0</div><div class="kpi-lbl">Out for Delivery</div></div>
      </div>
      <div class="kpi-card">
        <div class="kpi-icon" style="background:#d1fae5; color:#059669;" aria-hidden="true">âœ“</div>
        <div><div class="kpi-val" id="d-delivered">0</div><div class="kpi-lbl">Delivered Today</div></div>
      </div>
      <div class="kpi-card">
        <div class="kpi-icon" style="background:#ecfeff; color:#0891b2;" aria-hidden="true">B</div>
        <div><div class="kpi-val" id="d-brgy">0</div><div class="kpi-lbl">Active Barangays</div></div>
      </div>
    </div>

    <div class="delivery-map-layout">
      <aside class="card delivery-map-panel" aria-label="Driver GPS and route controls">
        <h2>Live tracking</h2>
        <p id="gps-status" class="gps-status" role="status" aria-live="polite">Waiting for GPS tracker dataâ€¦</p>
        <p id="route-status" class="gps-status" role="status" aria-live="polite"></p>
        <div class="route-controls">
          <button type="button" onclick="fitAllMapLocations()">Fit all locations</button>
          <button type="button" onclick="clearDrivingRoute()">Clear route</button>
        </div>
        <div class="phone-gps-control">
          <?php if ($isDeliveryRider): ?>
          <p class="phone-gps-status">Driver: <strong><?= htmlspecialchars($loggedInRiderName, ENT_QUOTES, 'UTF-8') ?></strong> (naka-link sa account na ito)</p>
          <?php else: ?>
          <label for="phone-gps-driver">Driver na gagamit ng cellphone GPS
            <select id="phone-gps-driver"><option value="">Loading drivers...</option></select>
          </label>
          <?php endif; ?>
          <button type="button" id="start-phone-gps">Start cellphone GPS</button>
          <button type="button" id="stop-phone-gps" class="secondary" disabled>Stop GPS</button>
          <p id="phone-gps-status" class="phone-gps-status" role="status" aria-live="polite">
          </p>
        </div>
        <div class="driver-active-orders">
          <h3>Active deliveries</h3>
          <div id="map-orders" class="driver-map-order-list">
            <p class="gps-status">Loading active orders...</p>
          </div>
        </div>
      </aside>
      <div id="map-sec" class="card delivery-map-card">
        <h2>Map â€” Lokasyon ng Customer & Live Driver Tracking</h2>
        <div id="map"></div>
      </div>
    </div>

    <div id="orders-sec" class="card">
      <h2>Order Today (Naka-group bawat Barangay)</h2>
      <div class="order-toolbar">
        <input type="search" id="delivery-order-search" placeholder="Search customer, barangay, order, or phone..." aria-label="Search deliveries" />
        <select id="delivery-order-status" aria-label="Filter delivery status">
          <option value="">All active statuses</option>
          <option value="Pending">Pending</option>
          <option value="Out for delivery">Out for delivery</option>
        </select>
        <button type="button" class="toolbar-button" onclick="clearOrderFilters()">Clear filters</button>
        <button type="button" class="toolbar-button" onclick="markFilteredDelivered()">Mark filtered delivered</button>
      </div>
      <div id="barangay-groups">Loading orders...</div>
    </div>

    <div id="history-sec" class="card">
      <h2>Delivery History</h2>
      <div style="overflow-x:auto;">
        <table>
          <thead>
            <tr><th>Order #</th><th>Customer & Phone</th><th>Barangay & Landmark</th><th>Items</th><th>Total</th><th>Payment</th><th>Driver</th><th>Delivered At</th></tr>
          </thead>
          <tbody id="history-body"></tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<div id="delivery-notice" class="delivery-notice" role="status" aria-live="polite"></div>
<div id="delivery-proof-modal" class="proof-modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="proof-modal-title">
  <div class="proof-modal">
    <h3 id="proof-modal-title">Confirm delivery</h3>
    <form id="delivery-proof-form">
      <input type="hidden" id="proof-order-id" />
      <label for="proof-received-by">Received by
        <input type="text" id="proof-received-by" maxlength="100" placeholder="Customer or representative name" required />
      </label>
      <label for="proof-notes">Delivery notes
        <textarea id="proof-notes" maxlength="255" placeholder="Optional proof or delivery notes"></textarea>
      </label>
      <div class="proof-actions">
        <button type="button" class="toolbar-button" id="proof-cancel">Cancel</button>
        <button type="submit" class="btn-pin">Mark delivered</button>
      </div>
    </form>
  </div>
</div>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
  function securityHeaders() {
    const csrfMeta = document.querySelector('meta[name="csrf-token"]');
    return { 'Content-Type':'application/json', 'X-CSRF-Token':csrfMeta ? csrfMeta.content : '' };
  }

let map = null;
let markersLayer = null;
let routeLayer = null;
let hasFittedDashboardLocations = false;
let hasFittedLiveDriver = false;
let deliveryDashboardData = null;
let knownOrderIds = new Set();
let knownRequestIds = new Set();
const NASUGBU_MAP_CENTER = [14.0675, 120.641];
const NASUGBU_MAP_ZOOM = 14;

function initializeMap() {
  if (map) return true;
  if (typeof L === 'undefined') {
    document.getElementById('route-status').textContent = 'Hindi nag-load ang map library. Makikita pa rin ang mga order, pero hindi muna available ang map.';
    return false;
  }

  try {
    map = L.map('map').setView(NASUGBU_MAP_CENTER, NASUGBU_MAP_ZOOM);
    map.attributionControl.setPrefix(false);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { attribution: '&copy; OpenStreetMap contributors' }).addTo(map);
    markersLayer = L.layerGroup().addTo(map);
    routeLayer = L.layerGroup().addTo(map);
    return true;
  } catch (error) {
    map = null;
    document.getElementById('route-status').textContent =
      `Hindi ma-initialize ang map: ${error.message}. Makikita pa rin ang mga order.`;
    return false;
  }
}

function validCoordinate(lat, lng) {
  return lat !== null && lat !== '' && lng !== null && lng !== '' &&
    Number.isFinite(Number(lat)) && Number.isFinite(Number(lng)) &&
    Number(lat) >= -90 && Number(lat) <= 90 && Number(lng) >= -180 && Number(lng) <= 180;
}

function isGpsLive(driver) {
  const recordedAt = new Date(String(driver.last_gps_time || '').replace(' ', 'T'));
  const ageMs = Date.now() - recordedAt.getTime();
  return Number.isFinite(ageMs) && ageMs >= -5000 && ageMs <= 30000;
}

function updatePhoneDriverOptions(drivers) {
  const select = document.getElementById('phone-gps-driver');
  const previousValue = select.value;
  select.replaceChildren();

  const placeholder = document.createElement('option');
  placeholder.value = '';
  placeholder.textContent = 'Pumili ng driver';
  select.appendChild(placeholder);

  drivers.forEach(driver => {
    const option = document.createElement('option');
    option.value = String(driver.driver_id);
    option.textContent = driver.full_name;
    select.appendChild(option);
  });

  if (drivers.some(driver => String(driver.driver_id) === previousValue)) {
    select.value = previousValue;
  }
}

let phoneGpsWatchId = null;
let phoneGpsReportTimer = null;
let latestPhonePosition = null;
let phoneReportInProgress = false;
let lastPhoneReportAt = 0;
const isLoggedInDeliveryRider = <?= $isDeliveryRider ? 'true' : 'false' ?>;

async function reportPhoneGps() {
  if (!latestPhonePosition || phoneReportInProgress || Date.now() - lastPhoneReportAt < 8000) return;
  const status = document.getElementById('phone-gps-status');
  if (Date.now() - latestPhonePosition.timestamp > 30000) {
    status.textContent = 'Wala nang bagong GPS reading mula sa cellphone. Tingnan ang location permission at signal.';
    return;
  }

  const accuracy = Number(latestPhonePosition.coords.accuracy);
  if (!Number.isFinite(accuracy) || accuracy > 50) {
    const accuracyLabel = Number.isFinite(accuracy) ? `Â±${Math.round(accuracy)} m` : 'unknown';
    status.textContent = `Mahina ang GPS signal (accuracy ${accuracyLabel}). Hindi ipapadala ang lokasyon hangga't hindi ito mas tumpak.`;
    return;
  }

  const driverSelect = document.getElementById('phone-gps-driver');
  const driverId = driverSelect ? driverSelect.value : null;
  if (!isLoggedInDeliveryRider && !driverId) {
    status.textContent = 'Pumili muna ng driver.';
    return;
  }

  phoneReportInProgress = true;
  lastPhoneReportAt = Date.now();
  try {
    const response = await fetch('api.php?action=driver_phone_telemetry', {
      method: 'POST',
      headers: securityHeaders(),
      body: JSON.stringify({
        ...(driverId ? { driver_id: Number(driverId) } : {}),
        latitude: latestPhonePosition.coords.latitude,
        longitude: latestPhonePosition.coords.longitude,
        accuracy_m: accuracy,
        speed_kmh: Number.isFinite(latestPhonePosition.coords.speed)
          ? latestPhonePosition.coords.speed * 3.6
          : 0
      })
    });
    const data = await response.json();
    if (!response.ok || !data.success) {
      throw new Error(data.error || 'Hindi naipadala ang cellphone GPS.');
    }

    status.textContent = `Cellphone GPS live Â· accuracy Â±${Math.round(latestPhonePosition.coords.accuracy)} m Â· nag-u-update kada 8 segundo.`;
  } catch (error) {
    status.textContent = error.message || 'Hindi naipadala ang cellphone GPS.';
  } finally {
    phoneReportInProgress = false;
  }
}

function stopPhoneGps() {
  if (phoneGpsWatchId !== null) {
    navigator.geolocation.clearWatch(phoneGpsWatchId);
    phoneGpsWatchId = null;
  }
  if (phoneGpsReportTimer !== null) {
    window.clearInterval(phoneGpsReportTimer);
    phoneGpsReportTimer = null;
  }
  latestPhonePosition = null;
  lastPhoneReportAt = 0;
  document.getElementById('start-phone-gps').disabled = false;
  document.getElementById('stop-phone-gps').disabled = true;
  document.getElementById('phone-gps-status').textContent = 'Cellphone GPS stopped.';
}

function startPhoneGps() {
  const status = document.getElementById('phone-gps-status');
  if (!navigator.geolocation) {
    status.textContent = 'Hindi suportado ng browser ang GPS location.';
    return;
  }
  if (!window.isSecureContext) {
    status.textContent = 'Kailangan ng HTTPS para gumana ang GPS sa cellphone. Hindi sapat ang HTTP gamit ang local IP.';
    return;
  }
  const driverSelect = document.getElementById('phone-gps-driver');
  if (!isLoggedInDeliveryRider && (!driverSelect || !driverSelect.value)) {
    status.textContent = 'Pumili muna ng driver.';
    return;
  }

  document.getElementById('start-phone-gps').disabled = true;
  document.getElementById('stop-phone-gps').disabled = false;
  lastPhoneReportAt = 0;
  status.textContent = 'Humihingi ng GPS location permission sa cellphone...';
  phoneGpsWatchId = navigator.geolocation.watchPosition(
    function (position) {
      latestPhonePosition = position;
      reportPhoneGps();
    },
    function (error) {
      status.textContent = error.code === error.PERMISSION_DENIED
        ? 'Hindi pinayagan ang GPS. Payagan ang location access ng browser.'
        : 'Hindi makakuha ng GPS reading. Tiyaking naka-on ang location sa cellphone.';
    },
    { enableHighAccuracy: true, maximumAge: 0, timeout: 20000 }
  );
  phoneGpsReportTimer = window.setInterval(reportPhoneGps, 8000);
}

async function showDrivingRoute(driverLat, driverLng, customerLat, customerLng) {
  const status = document.getElementById('route-status');
  if (!map || !routeLayer) {
    status.textContent = 'Hindi available ang map ngayon.';
    return;
  }
  if (!validCoordinate(driverLat, driverLng) || !validCoordinate(customerLat, customerLng)) {
    status.textContent = 'Kailangan ng verified customer pin at valid driver GPS para makagawa ng ruta.';
    return;
  }

  status.textContent = 'Kinukuha ang road route mula sa public OpenStreetMap routing service...';
  routeLayer.clearLayers();
  const coordinates = `${Number(driverLng)},${Number(driverLat)};${Number(customerLng)},${Number(customerLat)}`;
  try {
    const response = await fetch(`https://router.project-osrm.org/route/v1/driving/${coordinates}?overview=full&geometries=geojson&steps=false`);
    if (!response.ok) throw new Error('Hindi makuha ang road route.');
    const data = await response.json();
    if (data.code !== 'Ok' || !data.routes || !data.routes.length) {
      throw new Error('Walang road route para sa lokasyong ito.');
    }

    const path = data.routes[0].geometry.coordinates.map(([lng, lat]) => [lat, lng]);
    const route = L.polyline(path, { color: '#2563eb', weight: 5, opacity: 0.85 }).addTo(routeLayer);
    map.fitBounds(route.getBounds(), { padding: [30, 30], maxZoom: 16 });
    const distanceKm = (data.routes[0].distance / 1000).toFixed(1);
    const durationMin = Math.round(data.routes[0].duration / 60);
    status.textContent = `Road route: ${distanceKm} km, humigit-kumulang ${durationMin} minuto.`;
  } catch (error) {
    status.textContent = error.message || 'Hindi makuha ang road route.';
  }
}

function clearDrivingRoute() {
  if (routeLayer) routeLayer.clearLayers();
  document.getElementById('route-status').textContent = '';
  if (map) map.invalidateSize();
}

function fitAllMapLocations() {
  if (!map || !deliveryDashboardData) return;
  const bounds = [];
  deliveryDashboardData.orders.forEach(order => {
    if (validCoordinate(order.cust_lat, order.cust_lng)) {
      bounds.push([Number(order.cust_lat), Number(order.cust_lng)]);
    }
  });
  deliveryDashboardData.drivers.forEach(driver => {
    if (isGpsLive(driver) && validCoordinate(driver.live_lat, driver.live_lng)) {
      bounds.push([Number(driver.live_lat), Number(driver.live_lng)]);
    }
  });
  if (bounds.length) map.fitBounds(bounds, { padding: [30, 30], maxZoom: 16 });
}

function focusCustomer(lat, lng, label) {
  if (!map) return;
  map.setView([lat, lng], 17);
  L.popup().setLatLng([lat, lng]).setContent(label).openOn(map);
}

function navigateToCustomer(orderId) {
  if (!deliveryDashboardData) return;

  const order = deliveryDashboardData.orders.find(item =>
    Number(item.order_id) === Number(orderId)
  );
  if (!order || !validCoordinate(order.cust_lat, order.cust_lng)) {
    document.getElementById('route-status').textContent =
      'Set the customer delivery pin before starting navigation.';
    return;
  }

  focusCustomer(
    Number(order.cust_lat),
    Number(order.cust_lng),
    `<strong>${order.customer_name}</strong><br>${order.address_line}`
  );

  const driver = deliveryDashboardData.drivers.find(item =>
    Number(item.driver_id) === Number(order.driver_id)
  );
  if (
    order.delivery_status === 'Out for delivery' &&
    driver &&
    isGpsLive(driver) &&
    validCoordinate(driver.live_lat, driver.live_lng)
  ) {
    showDrivingRoute(
      Number(driver.live_lat),
      Number(driver.live_lng),
      Number(order.cust_lat),
      Number(order.cust_lng)
    );
  } else {
    document.getElementById('route-status').textContent =
      'Customer pin opened in the system map. Start the driver GPS and set the order to Out for delivery to show the road route.';
  }
}

function renderMapOrderCards(orders) {
  const container = document.getElementById('map-orders');
  container.replaceChildren();

  if (!orders.length) {
    const empty = document.createElement('p');
    empty.className = 'gps-status';
    empty.textContent = 'Walang active delivery ngayon.';
    container.appendChild(empty);
    return;
  }

  orders.forEach(order => {
    const card = document.createElement('div');
    card.className = 'driver-map-order-card';

    const heading = document.createElement('strong');
    heading.textContent = `Order #${order.order_id} Â· ${order.delivery_status}`;
    card.appendChild(heading);

    const customer = document.createElement('p');
    customer.textContent = [order.customer_name, order.barangay].filter(Boolean).join(' Â· ');
    card.appendChild(customer);

    const address = [order.address_line, order.landmark].filter(Boolean).join(' Â· ');
    if (address) {
      const location = document.createElement('p');
      location.textContent = address;
      card.appendChild(location);
    }

    if (map && validCoordinate(order.cust_lat, order.cust_lng)) {
      const button = document.createElement('button');
      button.type = 'button';
      button.className = 'btn-pin';
      button.textContent = 'View on map';
      button.addEventListener('click', () => {
        map.setView([Number(order.cust_lat), Number(order.cust_lng)], 16);
      });
      card.appendChild(button);
    }

    container.appendChild(card);
  });
}

function renderGallonRequests(requests) {
  const container = document.getElementById('map-orders');
  const visibleRequests = (requests || []).filter(request =>
    request.request_status === 'Pending' || request.request_status === 'Approved'
  ).slice(0, 8);
  if (!visibleRequests.length) return;

  const heading = document.createElement('h3');
  heading.textContent = 'Gallon requests';
  container.appendChild(heading);

  visibleRequests.forEach(request => {
    const card = document.createElement('div');
    card.className = 'driver-map-order-card';
    const title = document.createElement('strong');
    title.textContent = `${request.request_type} Â· ${request.gallon_type} Ã— ${request.quantity}`;
    card.appendChild(title);
    const detail = document.createElement('p');
    detail.textContent = `${request.customer_name || 'Customer'} Â· ${request.barangay || ''}`;
    card.appendChild(detail);
    if (request.notes) {
      const notes = document.createElement('p');
      notes.textContent = request.notes;
      card.appendChild(notes);
    }
    const statusDate = request.request_status === 'Approved'
      ? request.approved_at
      : request.request_status === 'Rejected'
        ? request.rejected_at
        : request.request_status === 'Completed'
          ? request.completed_at
          : request.created_at;
    const status = document.createElement('p');
    status.textContent = `${request.request_status} Â· ${statusDate ? new Date(String(statusDate).replace(' ', 'T')).toLocaleString() : 'No date'}`;
    card.appendChild(status);
    if (request.request_status === 'Approved' && request.scheduled_date) {
      const schedule = document.createElement('p');
      const time = request.scheduled_time ? ` ${request.scheduled_time}` : '';
      schedule.textContent = `Scheduled delivery: ${request.scheduled_date}${time}`;
      card.appendChild(schedule);
    }
    container.appendChild(card);
  });
}

function showDeliveryNotice(message) {
  const notice = document.getElementById('delivery-notice');
  notice.textContent = message;
  notice.classList.add('show');
  window.clearTimeout(showDeliveryNotice.timer);
  showDeliveryNotice.timer = window.setTimeout(() => notice.classList.remove('show'), 4000);
}

async function loadDeliveryDashboard() {
  const gpsStatus = document.getElementById('gps-status');
  const mapReady = initializeMap();
  const fitLayers = [];
  let activeTrackers = 0;
  let data;
  try {
    const res = await fetch('api.php?action=dashboard_data');
    data = await res.json();
    if (!res.ok || !data.success) {
      throw new Error(data.error || 'Unable to load GPS tracker data.');
    }
    if (!Array.isArray(data.orders) || !Array.isArray(data.drivers)) {
      throw new Error('Dashboard API returned incomplete order or driver data.');
    }
    const previousOrderIds = new Set(knownOrderIds);
    const previousRequestIds = new Set(knownRequestIds);
    const newOrders = data.orders.filter(order => !previousOrderIds.has(Number(order.order_id)));
    const newRequests = (data.gallon_requests || []).filter(request => !previousRequestIds.has(Number(request.request_id)));
    if (knownOrderIds.size > 0 && newOrders.length) showDeliveryNotice(`${newOrders.length} bagong delivery order.`);
    if (knownRequestIds.size > 0 && newRequests.length) showDeliveryNotice(`${newRequests.length} bagong gallon request.`);
    knownOrderIds = new Set(data.orders.map(order => Number(order.order_id)));
    knownRequestIds = new Set((data.gallon_requests || []).map(request => Number(request.request_id)));
    deliveryDashboardData = data;
    if (!isLoggedInDeliveryRider) updatePhoneDriverOptions(data.drivers);

    if (mapReady) markersLayer.clearLayers();
    data.drivers.forEach(d => {
      if (!validCoordinate(d.live_lat, d.live_lng)) {
        return;
      }

      const isLive = isGpsLive(d);
      if (isLive) activeTrackers += 1;

      if (mapReady && isLive) {
        const marker = L.marker([parseFloat(d.live_lat), parseFloat(d.live_lng)])
          .addTo(markersLayer)
          .bindPopup(`<strong>Driver: ${d.full_name}</strong><br>Status: ${d.status}<br>Tracker: Live<br>Last GPS: ${d.last_gps_time || 'Unknown'}`);
        fitLayers.push(marker);
      }
    });

    gpsStatus.textContent = data.drivers.length === 0
      ? 'No riders are registered yet.'
      : `Live GPS: ${activeTrackers} of ${data.drivers.length} rider tracker(s) reporting.`;
  } catch (error) {
    const message = error.message || 'Unable to load GPS tracker data.';
    gpsStatus.textContent = message;
    document.getElementById('map-orders').textContent = `Hindi ma-load ang active orders: ${message}`;
    document.getElementById('barangay-groups').textContent = `Hindi ma-load ang orders: ${message}`;
    document.getElementById('history-body').innerHTML =
      `<tr><td colspan="8">Hindi ma-load ang delivery history: ${message}</td></tr>`;
    return;
  }

  try {
  const allActiveOrders = data.orders.filter(o => o.delivery_status !== 'Delivered');
  let activeOrders = allActiveOrders.slice();
  const orderSearch = (document.getElementById('delivery-order-search')?.value || '').trim().toLowerCase();
  const orderStatus = document.getElementById('delivery-order-status')?.value || '';
  if (orderSearch) {
    activeOrders = activeOrders.filter(o =>
      `${o.order_id} ${o.customer_name} ${o.customer_phone} ${o.barangay} ${o.address_line} ${o.landmark || ''}`
        .toLowerCase().includes(orderSearch)
    );
  }
  if (orderStatus) activeOrders = activeOrders.filter(o => o.delivery_status === orderStatus);
  const history = data.orders.filter(o => o.delivery_status === 'Delivered');
  renderMapOrderCards(activeOrders);
  renderGallonRequests(data.gallon_requests);

  document.getElementById('d-pending').textContent = allActiveOrders.filter(o => o.delivery_status === 'Pending').length;
  document.getElementById('d-transit').textContent = allActiveOrders.filter(o => o.delivery_status === 'Out for delivery').length;
  document.getElementById('d-delivered').textContent = history.length;

  activeOrders.forEach(o => {
  if (mapReady && validCoordinate(o.cust_lat, o.cust_lng)) {
      const marker = L.circleMarker([parseFloat(o.cust_lat), parseFloat(o.cust_lng)], {
        radius: 8, color: '#dc2626', fillColor: '#ef4444', fillOpacity: 0.85
      }).addTo(markersLayer)
        .bindPopup(`<strong>${o.customer_name}</strong><br>${o.barangay} - ${o.address_line}<br>Landmark: ${o.landmark || 'N/A'}<br>Items: ${o.items_summary}`);
      fitLayers.push(marker);
    }
  });

  if (mapReady && fitLayers.length &&
      (!hasFittedDashboardLocations || (activeTrackers > 0 && !hasFittedLiveDriver))) {
    map.fitBounds(L.featureGroup(fitLayers).getBounds(), { padding: [30, 30], maxZoom: 15 });
    hasFittedDashboardLocations = true;
    if (activeTrackers > 0) hasFittedLiveDriver = true;
  }

  const grouped = {};
  activeOrders.forEach(o => {
    const brgy = o.barangay || 'Uncategorized';
    if (!grouped[brgy]) grouped[brgy] = [];
    grouped[brgy].push(o);
  });

  const container = document.getElementById('barangay-groups');
  const brgyNames = Object.keys(grouped);
  document.getElementById('d-brgy').textContent = brgyNames.length;

  if (brgyNames.length === 0) {
    container.innerHTML = '<p style="color:#64748b;">Walang pending o out-for-delivery orders ngayon.</p>';
  } else {
    container.innerHTML = brgyNames.map(brgy => `
      <div class="brgy-group">
        <div class="brgy-header"><span>${brgy}</span><span>${grouped[brgy].length} Order(s)</span></div>
        <div style="overflow-x:auto;">
          <table>
            <thead>
              <tr><th>Customer, Phone, Address & Landmark</th><th>Items (Galon)</th><th>Total</th><th>Payment Status</th><th>Assign Driver</th><th>Delivery Status</th></tr>
            </thead>
            <tbody>
              ${grouped[brgy].map(o => `
                <tr>
                  <td>
                    <strong>${o.customer_name}</strong> Â· ${o.customer_phone}<br>
                    <small>${o.address_line}</small><br>
                    <small style="color:#2563eb;">Landmark: ${o.landmark || 'Wala'}</small><br>
                    ${validCoordinate(o.cust_lat, o.cust_lng) ? `
                      ${mapReady ? `<button class="btn-pin" onclick="focusCustomer(${Number(o.cust_lat)}, ${Number(o.cust_lng)}, '<strong>${o.customer_name}</strong><br>${o.address_line}')">View on Map</button>` : ''}
                      <button class="btn-pin" onclick="navigateToCustomer(${Number(o.order_id)})">Navigate</button>
                      ${(() => {
                        const driver = data.drivers.find(d => Number(d.driver_id) === Number(o.driver_id));
                        return mapReady && o.delivery_status === 'Out for delivery' && driver && isGpsLive(driver) &&
                          validCoordinate(driver.live_lat, driver.live_lng)
                          ? `<button class="btn-pin" onclick="showDrivingRoute(${Number(driver.live_lat)}, ${Number(driver.live_lng)}, ${Number(o.cust_lat)}, ${Number(o.cust_lng)})">Show road route</button>`
                          : '';
                      })()}
                    ` : '<small>Set the customer delivery pin to enable map and navigation.</small>'}
                  </td>
                  <td>${o.items_summary}</td>
                  <td><strong>â‚±${parseFloat(o.total_amount).toFixed(2)}</strong></td>
                  <td>
                    <select onchange="updateStatus(${o.order_id}, 'payment_status', this.value)">
                      <option value="Unpaid" ${o.payment_status === 'Unpaid' ? 'selected' : ''}>Unpaid</option>
                      <option value="Paid" ${o.payment_status === 'Paid' ? 'selected' : ''}>Paid</option>
                    </select>
                  </td>
                  <td>
                    <select onchange="assignDriver(${o.order_id}, this.value)">
                      <option value="">-- Select Driver --</option>
                      ${data.drivers.map(d => `<option value="${d.driver_id}" ${o.driver_id == d.driver_id ? 'selected' : ''}>${d.full_name} (${d.status})</option>`).join('')}
                    </select>
                  </td>
                  <td>
                    <select onchange="handleDeliveryStatusChange(${o.order_id}, this.value)">
                      <option value="Pending" ${o.delivery_status === 'Pending' ? 'selected' : ''}>Pending</option>
                      <option value="Out for delivery" ${o.delivery_status === 'Out for delivery' ? 'selected' : ''}>Out for delivery</option>
                      <option value="Delivered" ${o.delivery_status === 'Delivered' ? 'selected' : ''}>Delivered</option>
                    </select>
                    ${o.delivery_status !== 'Delivered' ? `<button class="btn-pin" type="button" onclick="openDeliveryProof(${o.order_id})">Confirm delivery</button>` : ''}
                  </td>
                </tr>
              `).join('')}
            </tbody>
          </table>
        </div>
      </div>
    `).join('');
  }

  document.getElementById('history-body').innerHTML = history.map(o => `
    <tr>
      <td>#${o.order_id}</td>
      <td><strong>${o.customer_name}</strong><br><small>${o.customer_phone}</small></td>
      <td>${o.barangay} â€” ${o.address_line}<br><small>Landmark: ${o.landmark || '-'}</small></td>
      <td>${o.items_summary}</td>
      <td>â‚±${parseFloat(o.total_amount).toFixed(2)}</td>
      <td><span class="badge ${o.payment_status === 'Paid' ? 'paid' : 'unpaid'}">${o.payment_status}</span></td>
      <td>${o.driver_name || '-'}</td>
      <td>${o.delivered_at || o.order_date}</td>
    </tr>
  `).join('');
  } catch (error) {
    const message = error.message || 'Unexpected error while displaying orders.';
    gpsStatus.textContent = `Order display error: ${message}`;
    document.getElementById('barangay-groups').textContent = `Hindi maipakita ang orders: ${message}`;
    document.getElementById('history-body').innerHTML =
      `<tr><td colspan="8">Hindi maipakita ang delivery history: ${message}</td></tr>`;
  }
}

async function assignDriver(orderId, driverId) {
  await fetch('api.php?action=assign_driver', {
    method: 'POST', headers: securityHeaders(),
    body: JSON.stringify({ order_id: orderId, driver_id: driverId })
  });
  loadDeliveryDashboard();
}

async function updateStatus(orderId, field, value) {
  const payload = { order_id: orderId };
  payload[field] = value;
  const response = await fetch('api.php?action=update_order_status', {
    method: 'POST', headers: securityHeaders(),
    body: JSON.stringify(payload)
  });
  const data = await response.json();
  if (!response.ok || !data.success) {
    showDeliveryNotice(data.error || 'Unable to update order.');
  }
  loadDeliveryDashboard();
}

function handleDeliveryStatusChange(orderId, value) {
  if (value === 'Delivered') {
    openDeliveryProof(orderId);
  } else {
    updateStatus(orderId, 'delivery_status', value);
  }
}

function openDeliveryProof(orderId) {
  document.getElementById('proof-order-id').value = orderId;
  document.getElementById('proof-received-by').value = '';
  document.getElementById('proof-notes').value = '';
  document.getElementById('delivery-proof-modal').classList.add('show');
  window.setTimeout(() => document.getElementById('proof-received-by').focus(), 50);
}

function closeDeliveryProof() {
  document.getElementById('delivery-proof-modal').classList.remove('show');
}

async function updateGallonRequestStatus(requestId, status) {
  try {
    const response = await fetch('api.php?action=update_gallon_request', {
      method: 'POST', headers: securityHeaders(),
      body: JSON.stringify({ request_id: requestId, request_status: status })
    });
    const data = await response.json();
    if (!response.ok || !data.success) throw new Error(data.error || 'Unable to update gallon request.');
    showDeliveryNotice(`Gallon request #${requestId} marked ${status}.`);
    loadDeliveryDashboard();
  } catch (error) {
    showDeliveryNotice(error.message || 'Unable to update gallon request.');
  }
}

function clearOrderFilters() {
  document.getElementById('delivery-order-search').value = '';
  document.getElementById('delivery-order-status').value = '';
  loadDeliveryDashboard();
}

async function markFilteredDelivered() {
  if (!deliveryDashboardData) return;
  const search = (document.getElementById('delivery-order-search')?.value || '').trim().toLowerCase();
  const status = document.getElementById('delivery-order-status')?.value || '';
  let filtered = deliveryDashboardData.orders.filter(order => order.delivery_status !== 'Delivered');
  if (search) {
    filtered = filtered.filter(order =>
      `${order.order_id} ${order.customer_name} ${order.customer_phone} ${order.barangay} ${order.address_line} ${order.landmark || ''}`
        .toLowerCase().includes(search)
    );
  }
  if (status) filtered = filtered.filter(order => order.delivery_status === status);
  if (!filtered.length) {
    showDeliveryNotice('No matching active orders.');
    return;
  }
  if (!window.confirm(`Mark ${filtered.length} filtered order(s) as delivered?`)) return;
  for (const order of filtered) {
    await updateStatusWithProof(Number(order.order_id), 'Bulk delivery confirmation', '');
  }
  showDeliveryNotice(`${filtered.length} order(s) marked delivered.`);
  loadDeliveryDashboard();
}

document.getElementById('delivery-order-search').addEventListener('input', loadDeliveryDashboard);
document.getElementById('delivery-order-status').addEventListener('change', loadDeliveryDashboard);
document.getElementById('proof-cancel').addEventListener('click', closeDeliveryProof);
document.getElementById('delivery-proof-modal').addEventListener('click', function (event) {
  if (event.target === this) closeDeliveryProof();
});
document.getElementById('delivery-proof-form').addEventListener('submit', async function (event) {
  event.preventDefault();
  const orderId = Number(document.getElementById('proof-order-id').value);
  const receivedBy = document.getElementById('proof-received-by').value.trim();
  const deliveryNotes = document.getElementById('proof-notes').value.trim();
  if (!orderId || !receivedBy) return;
  const submit = this.querySelector('button[type="submit"]');
  submit.disabled = true;
  await updateStatusWithProof(orderId, receivedBy, deliveryNotes);
  submit.disabled = false;
  closeDeliveryProof();
});

async function updateStatusWithProof(orderId, receivedBy, deliveryNotes) {
  const response = await fetch('api.php?action=update_order_status', {
    method: 'POST', headers: securityHeaders(),
    body: JSON.stringify({
      order_id: orderId,
      delivery_status: 'Delivered',
      received_by: receivedBy,
      delivery_notes: deliveryNotes
    })
  });
  const data = await response.json();
  if (!response.ok || !data.success) {
    showDeliveryNotice(data.error || 'Unable to confirm delivery.');
    return;
  }
  showDeliveryNotice(`Order #${orderId} confirmed delivered.`);
  loadDeliveryDashboard();
}

document.getElementById('start-phone-gps').addEventListener('click', startPhoneGps);
document.getElementById('stop-phone-gps').addEventListener('click', stopPhoneGps);
loadDeliveryDashboard();
setInterval(loadDeliveryDashboard, 8000);
</script>
</body>
</html>

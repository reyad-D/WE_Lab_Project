<?php
// admin/includes/header.php
$admin = currentAdmin();
$activeMenu = $activeMenu ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <title><?= e($pageTitle ?? 'Admin') ?> – HomeLandBD Admin</title>
  <link rel="preconnect" href="https://fonts.googleapis.com"/>
  <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet"/>
  <link rel="stylesheet" href="/realestate/admin/admin.css"/>
  <style>
    .nav-icon-img { width:18px; height:18px; object-fit:contain; flex-shrink:0; }
    .sidebar-nav-item { display:flex; align-items:center; gap:10px; }
  </style>
</head>
<body>
<div class="admin-layout">

<!-- ===== SIDEBAR ===== -->
<aside class="admin-sidebar" id="adminSidebar">
  <div class="sidebar-logo">
    <img src="/realestate/assets/logo/logo.jpg" alt="HomeLandBD"
         style="height:40px;width:40px;object-fit:cover;border-radius:50%;flex-shrink:0;border:2px solid rgba(255,255,255,0.15);"
         onerror="this.style.display='none';document.getElementById('logo-fallback').style.display='flex'" />
    <div id="logo-fallback" style="display:none;width:40px;height:40px;background:#0d9f6e;border-radius:50%;align-items:center;justify-content:center;color:white;font-weight:800;font-size:1rem;">H</div>
    <div>
      <span>HomeLandBD</span><br>
      <span class="badge">ADMIN</span>
    </div>
  </div>

  <div class="sidebar-section">
    <div class="sidebar-section-label">Main</div>
    <a href="index.php" class="sidebar-nav-item <?= $activeMenu==='dashboard'?'active':'' ?>">
      <img src="/realestate/assets/icons/dashboard.svg" class="nav-icon-img" alt=""
           onerror="this.outerHTML='<span class=nav-icon>📊</span>'" />
      Dashboard
    </a>
  </div>

  <div class="sidebar-section">
    <div class="sidebar-section-label">Manage</div>
    <a href="users.php" class="sidebar-nav-item <?= $activeMenu==='users'?'active':'' ?>">
      <img src="/realestate/assets/icons/users.svg" class="nav-icon-img" alt=""
           onerror="this.outerHTML='<span class=nav-icon>👥</span>'" />
      Users
    </a>
    <a href="properties.php" class="sidebar-nav-item <?= $activeMenu==='properties'?'active':'' ?>">
      <img src="/realestate/assets/icons/property.svg" class="nav-icon-img" alt=""
           onerror="this.outerHTML='<span class=nav-icon>🏠</span>'" />
      Properties
    </a>
    <a href="investment.php" class="sidebar-nav-item <?= $activeMenu==='investment'?'active':'' ?>">
      <img src="/realestate/assets/icons/handshake.svg" class="nav-icon-img" alt=""
           onerror="this.outerHTML='<span class=nav-icon>🤝</span>'" />
      Investment
    </a>
    <a href="dev_requests.php" class="sidebar-nav-item <?= $activeMenu==='dev_requests'?'active':'' ?>">
      <img src="/realestate/assets/icons/devreq.svg" class="nav-icon-img" alt=""
           onerror="this.outerHTML='<span class=nav-icon>🏗</span>'" />
      Dev Requests
    </a>
    <a href="wishlist.php" class="sidebar-nav-item <?= $activeMenu==='wishlist'?'active':'' ?>">
      <img src="/realestate/assets/icons/wishlist.svg" class="nav-icon-img" alt=""
           onerror="this.outerHTML='<span class=nav-icon>❤</span>'" />
      Wishlist
    </a>
    <a href="payments.php" class="sidebar-nav-item <?= $activeMenu==='payments'?'active':'' ?>">
      <span style="font-size:18px;width:18px;display:inline-block;">💳</span>
      Payments
    </a>
  </div>

  <div class="sidebar-section">
    <div class="sidebar-section-label">Settings</div>
    <a href="admins.php" class="sidebar-nav-item <?= $activeMenu==='admins'?'active':'' ?>">
      <img src="/realestate/assets/icons/admin-key.svg" class="nav-icon-img" alt=""
           onerror="this.outerHTML='<span class=nav-icon>🔑</span>'" />
      Admin Accounts
    </a>
    <a href="../index.php" class="sidebar-nav-item" target="_blank">
      <img src="/realestate/assets/icons/globe.svg" class="nav-icon-img" alt=""
           onerror="this.outerHTML='<span class=nav-icon>🌐</span>'" />
      View Website
    </a>
  </div>

  <div class="sidebar-footer">
    <div class="admin-avatar" onclick="window.location.href='logout.php'">
      <div class="avatar-circle">
        <?= strtoupper(substr($admin['name'] ?? 'A', 0, 2)) ?>
      </div>
      <div>
        <div class="avatar-name"><?= e($admin['name'] ?? 'Admin') ?></div>
        <div class="avatar-role"><?= ucfirst($admin['role'] ?? 'admin') ?> • Sign Out</div>
      </div>
    </div>
  </div>
</aside>

<!-- ===== MAIN ===== -->
<div class="admin-main">
  <header class="admin-topbar">
    <div>
      <div class="topbar-title"><?= e($pageTitle ?? '') ?></div>
      <div class="topbar-breadcrumb">Admin Panel › <?= e($pageTitle ?? '') ?></div>
    </div>
    <div class="topbar-actions">
      <a href="../home.php" class="btn-admin btn-outline-admin btn-sm-admin" target="_blank">
        <img src="/realestate/assets/icons/globe.svg" style="width:14px;height:14px;vertical-align:middle;margin-right:4px;" alt="" onerror="this.outerHTML='🌐'" />
        View Site
      </a>
      <a href="logout.php" class="btn-admin btn-danger btn-sm-admin">
        <img src="/realestate/assets/icons/logout.svg" style="width:14px;height:14px;vertical-align:middle;margin-right:4px;filter:brightness(0) invert(1);" alt="" onerror="this.outerHTML=''" />
        Sign Out
      </a>
    </div>
  </header>

  <?php
  $sFlash = flash('success');
  $eFlash = flash('error');
  if ($sFlash || $eFlash):
  ?>
  <div style="padding:0 24px;margin-top:16px;">
    <?php if ($sFlash): ?><div class="alert alert-success">
      <img src="/realestate/assets/icons/check.svg" style="width:16px;height:16px;vertical-align:middle;margin-right:6px;" alt="" onerror="this.outerHTML='✅'" />
      <?= e($sFlash) ?>
    </div><?php endif; ?>
    <?php if ($eFlash): ?><div class="alert alert-error">
      <img src="/realestate/assets/icons/close.svg" style="width:16px;height:16px;vertical-align:middle;margin-right:6px;" alt="" onerror="this.outerHTML='❌'" />
      <?= e($eFlash) ?>
    </div><?php endif; ?>
  </div>
  <?php endif; ?>

  <div class="admin-content">

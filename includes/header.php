<?php
// includes/header.php
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?= e($pageTitle ?? SITE_NAME) ?> – <?= SITE_NAME ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="/realestate/styles.css" />
  <style>
    .drawer-user-section {
      background: linear-gradient(135deg, #0d9f6e 0%, #0a7d57 100%) !important;
      padding: 24px 20px 20px !important; color: white !important;
    }
    .drawer-user-avatar {
      width:52px; height:52px; border-radius:50%;
      background:rgba(255,255,255,0.25);
      display:flex; align-items:center; justify-content:center;
      font-size:1.2rem; font-weight:800; margin-bottom:10px;
      border:2px solid rgba(255,255,255,0.4); color:white;
    }
    .drawer-user-name  { font-weight:700; font-size:.95rem; margin-bottom:2px; color:white; }
    .drawer-user-email { font-size:.75rem; opacity:.85; margin-bottom:14px; color:white; }
    .drawer-user-actions { display:flex; gap:8px; }
    .drawer-user-btn {
      flex:1; text-align:center; padding:6px 10px;
      background:rgba(255,255,255,0.18); border:1px solid rgba(255,255,255,0.3);
      border-radius:6px; font-size:.75rem; font-weight:600;
      color:white !important; cursor:pointer; text-decoration:none;
    }
    .drawer-section-label {
      font-size:.68rem; font-weight:700; letter-spacing:.08em;
      text-transform:uppercase; color:#9ca3af;
      padding:0 8px; margin:14px 0 6px; display:block;
    }
    .drawer-body { flex:1; padding:16px 12px; overflow-y:auto; }
    .drawer-nav-icon { width:22px; height:22px; flex-shrink:0; display:flex; align-items:center; justify-content:center; }
    .drawer-nav-icon img { width:18px; height:18px; object-fit:contain; }
    .drawer-nav-badge {
      margin-left:auto; background:#0d9f6e; color:white;
      font-size:.65rem; font-weight:700; padding:2px 7px; border-radius:20px;
    }
    .drawer-nav-badge.red { background:#ef4444; }
    @keyframes fadeInDown {
      from { opacity:0; transform:translateY(-6px); }
      to   { opacity:1; transform:translateY(0); }
    }
    .drawer-footer { padding:12px 16px 20px; border-top:1px solid #e5e7eb; margin-top:auto; }
    .nav-icon-img { width:20px; height:20px; object-fit:contain; }
  </style>
  <?php if (!empty($extraCss)) echo $extraCss; ?>
</head>
<body>

<?php
$user   = currentUser();
$active = $activePage ?? '';
// Get real unread notification count
$notifCount = 0;
if ($user) {
    try {
        $ns = db()->prepare("SELECT COUNT(*) FROM notifications WHERE user_id=? AND is_read=0");
        $ns->execute([$user['id']]);
        $notifCount = (int)$ns->fetchColumn();
    } catch (Exception $e) { $notifCount = 0; }
}
?>

<!-- DRAWER OVERLAY -->
<div class="drawer-overlay" id="drawerOverlay"></div>

<!-- SIDE DRAWER -->
<div class="side-drawer" id="sideDrawer">

  <!-- DRAWER HEADER -->
  <div class="drawer-header">
    <a href="/realestate/home.php" class="navbar-logo" style="font-size:.95rem;gap:8px;">
      <img src="/realestate/assets/logo/logo.jpg" alt="HomeLandBD"
           style="height:36px;width:36px;object-fit:cover;border-radius:50%;flex-shrink:0;"
           onerror="this.style.display='none'" />
      <span>HomeLandBD</span>
    </a>
    <button id="drawerClose"
            style="background:none;border:none;font-size:1.3rem;cursor:pointer;color:var(--gray-500);padding:4px 8px;border-radius:6px;">
      <img src="/realestate/assets/icons/close.svg" style="width:20px;height:20px;" alt="Close"
           onerror="this.outerHTML='✕'" />
    </button>
  </div>

  <!-- USER PROFILE SECTION -->
  <?php if ($user): ?>
  <div class="drawer-user-section">
    <div class="drawer-user-avatar" style="<?= !empty($user['profile_picture']) ? 'padding:0;overflow:hidden;' : '' ?>">
      <?php if (!empty($user['profile_picture'])): ?>
        <img src="/realestate/uploads/<?= e($user['profile_picture']) ?>"
             style="width:100%;height:100%;object-fit:cover;border-radius:50%;" alt="Profile" />
      <?php else: ?>
        <?= strtoupper(substr($user['first_name'],0,1).substr($user['last_name'],0,1)) ?>
      <?php endif; ?>
    </div>
    <div class="drawer-user-name"><?= e($user['first_name'].' '.$user['last_name']) ?></div>
    <div class="drawer-user-email"><?= e($user['email']) ?></div>
  </div>
  <?php else: ?>
  <div class="drawer-user-section">
    <div class="drawer-user-avatar">
      <img src="/realestate/assets/icons/user.svg" style="width:28px;height:28px;filter:brightness(0) invert(1);" alt="" />
    </div>
    <div class="drawer-user-name">Welcome!</div>
    <div class="drawer-user-email">Sign in to access all features</div>
    <div class="drawer-user-actions">
      <a href="/realestate/auth.php" class="drawer-user-btn" style="flex:2;">
        <img src="/realestate/assets/icons/key.svg" style="width:13px;height:13px;filter:brightness(0) invert(1);vertical-align:middle;" alt="" />
        Sign In / Register
      </a>
    </div>
  </div>
  <?php endif; ?>

  <!-- DRAWER BODY -->
  <div class="drawer-body">
    <nav class="drawer-nav">

      <div class="drawer-section-label">Main</div>
      <a href="/realestate/home.php" class="<?= $active==='home'?'active':'' ?>">
        <span class="drawer-nav-icon"><img src="/realestate/assets/icons/home.svg" alt="Home" onerror="this.outerHTML='🏠'" /></span> Home
      </a>

      <div class="drawer-section-label">Properties</div>
      <a href="/realestate/buy.php" class="<?= $active==='buy'?'active':'' ?>">
        <span class="drawer-nav-icon"><img src="/realestate/assets/icons/search.svg" alt="Buy" onerror="this.outerHTML='🔍'" /></span> Buy Property
      </a>
      <a href="/realestate/sell.php" class="<?= $active==='sell'?'active':'' ?>">
        <span class="drawer-nav-icon"><img src="/realestate/assets/icons/sell.svg" alt="Sell" onerror="this.outerHTML='💰'" /></span> Sell Property
      </a>
      <a href="/realestate/development.php" class="<?= $active==='dev'?'active':'' ?>">
        <span class="drawer-nav-icon"><img src="/realestate/assets/icons/build.svg" alt="Dev" onerror="this.outerHTML='🏗'" /></span> Development
      </a>

      <div class="drawer-section-label">Investment</div>
      <a href="/realestate/invest.php" class="<?= $active==='invest'?'active':'' ?>">
        <span class="drawer-nav-icon"><img src="/realestate/assets/icons/invest.svg" alt="Invest" onerror="this.outerHTML='📈'" /></span> Invest
      </a>

      <div class="drawer-section-label">Account</div>
      <a href="/realestate/notifications.php" class="<?= $active==='notifications'?'active':'' ?>">
        <span class="drawer-nav-icon"><img src="/realestate/assets/icons/bell.svg" alt="Notifications" onerror="this.outerHTML='🔔'" /></span>
        Notifications
      <a href="/realestate/payment_history.php" class="<?= $active==='payments'?'active':'' ?>">
        <span class="drawer-nav-icon">💳</span>
        Payment History
      </a>
        <?php if ($notifCount > 0): ?>
          <span class="drawer-nav-badge red"><?= $notifCount ?></span>
        <?php endif; ?>
      </a>
      <a href="/realestate/wishlist.php" class="<?= $active==='wish'?'active':'' ?>">
        <span class="drawer-nav-icon"><img src="/realestate/assets/icons/heart.svg" alt="Wishlist" onerror="this.outerHTML='❤'" /></span> Wishlist
      </a>
      <a href="/realestate/profile.php" class="<?= $active==='profile'?'active':'' ?>">
        <span class="drawer-nav-icon"><img src="/realestate/assets/icons/user.svg" alt="Profile" onerror="this.outerHTML='👤'" /></span> My Profile
      </a>
      <a href="/realestate/settings.php">
        <span class="drawer-nav-icon"><img src="/realestate/assets/icons/settings.svg" alt="Settings" onerror="this.outerHTML='⚙'" /></span> Settings
      </a>
      <a href="/realestate/help.php">
        <span class="drawer-nav-icon"><img src="/realestate/assets/icons/help.svg" alt="Help" onerror="this.outerHTML='❓'" /></span> Help &amp; Support
      </a>

      <div class="drawer-section-label">Other</div>
      <a href="/realestate/developers.php" class="<?= $active==='developers'?'active':'' ?>">
        <span class="drawer-nav-icon"><img src="/realestate/assets/icons/code.svg" alt="Developers" onerror="this.outerHTML='💻'" /></span> Developers
      </a>
      <a href="/realestate/about.php" class="<?= $active==='about'?'active':'' ?>">
        <span class="drawer-nav-icon"><img src="/realestate/assets/icons/info.svg" alt="About" onerror="this.outerHTML='ℹ'" /></span> About HomeLandBD
      </a>

      <?php if ($user): ?>
      <a href="/realestate/logout.php"
         style="margin-top:8px;background:#fef2f2;color:#dc2626;border:1.5px solid #fecaca;">
        <span class="drawer-nav-icon"><img src="/realestate/assets/icons/logout.svg" alt="Sign Out" onerror="this.outerHTML='🚪'" /></span> Sign Out
      </a>
      <?php else: ?>
      <a href="/realestate/auth.php" style="margin-top:8px;background:var(--primary-light);color:var(--primary);">
        <span class="drawer-nav-icon"><img src="/realestate/assets/icons/key.svg" alt="Sign In" onerror="this.outerHTML='🔑'" /></span> Sign In
      </a>
      <?php endif; ?>

    </nav>
  </div>

  <div class="drawer-footer">
    <div style="font-size:.72rem;color:var(--gray-400);text-align:center;">
      © <?= date('Y') ?> HomeLandBD. All rights reserved.
    </div>
  </div>

</div>

<!-- NAVBAR -->
<nav class="navbar">
  <div class="navbar-inner">
    <button class="hamburger-btn" id="drawerBtn">
      <img src="/realestate/assets/icons/menu.svg" style="width:22px;height:22px;" alt="Menu"
           onerror="this.outerHTML='☰'" />
    </button>
    <a href="/realestate/home.php" class="navbar-logo">
      <img src="/realestate/assets/logo/logo.jpg" alt="HomeLandBD"
           style="height:36px;width:36px;object-fit:cover;border-radius:50%;flex-shrink:0;"
           onerror="this.style.display='none'" />
      HomeLandBD
    </a>
    <div class="navbar-search">
      <img src="/realestate/assets/icons/search.svg" class="search-icon" style="width:16px;height:16px;" alt=""
           onerror="this.outerHTML='<span class=search-icon>🔍</span>'" />
      <input type="text" placeholder="Search properties, cities..."
             onkeydown="if(event.key==='Enter'&&this.value.trim())window.location.href='/realestate/buy.php?q='+encodeURIComponent(this.value.trim())" />
    </div>
    <div class="navbar-actions">
      <!-- Notifications bell -->
      <div style="position:relative;">
        <a href="/realestate/notifications.php" class="icon-btn" title="Notifications"
           style="display:flex;align-items:center;justify-content:center;">
          <img src="/realestate/assets/icons/bell.svg" style="width:20px;height:20px;" alt="Notifications"
               onerror="this.outerHTML='🔔'" />
        </a>
        <?php if ($notifCount > 0): ?>
        <span style="position:absolute;top:-4px;right:-4px;background:#ef4444;color:white;
                      font-size:.6rem;font-weight:800;min-width:16px;height:16px;border-radius:50%;
                      display:flex;align-items:center;justify-content:center;padding:0 3px;">
          <?= $notifCount ?>
        </span>
        <?php endif; ?>
      </div>
      <!-- Settings Dropdown -->
      <div style="position:relative;" id="settingsDropdownWrap"
           onmouseenter="clearTimeout(window._sdTimer);document.getElementById('settingsDropdown').style.display='block'"
           onmouseleave="window._sdTimer=setTimeout(function(){document.getElementById('settingsDropdown').style.display='none'},120)">
        <button class="icon-btn" title="Settings"
                style="display:flex;align-items:center;justify-content:center;background:none;border:1.5px solid var(--gray-200);cursor:pointer;">
          <img src="/realestate/assets/icons/settings.svg" style="width:20px;height:20px;" alt="Settings"
               onerror="this.outerHTML='⚙'" />
        </button>

        <!-- DROPDOWN MENU -->
        <div id="settingsDropdown"
             onmouseenter="clearTimeout(window._sdTimer)"
             onmouseleave="window._sdTimer=setTimeout(function(){document.getElementById('settingsDropdown').style.display='none'},120)"
             style="display:none;position:absolute;top:100%;right:0;padding-top:8px;
                    min-width:210px;z-index:9999;">
          <div style="background:white;border:1.5px solid var(--gray-200);border-radius:var(--radius-lg);
                    box-shadow:0 8px 32px rgba(0,0,0,0.12);overflow:hidden;animation:fadeInDown 0.15s ease;">
          <?php if ($user): ?>
          <!-- User info header -->
          <div style="padding:14px 16px;background:var(--primary-light);border-bottom:1px solid var(--gray-100);">
            <div style="font-weight:800;font-size:0.88rem;color:var(--primary);"><?= e($user['first_name'].' '.$user['last_name']) ?></div>
            <div style="font-size:0.75rem;color:var(--gray-500);margin-top:1px;"><?= e($user['email']) ?></div>
          </div>
          <?php endif; ?>

          <!-- Menu items -->
          <div style="padding:6px 0;">
            <a href="/realestate/settings.php#security"
               style="display:flex;align-items:center;gap:10px;padding:10px 16px;text-decoration:none;
                      color:var(--gray-700);font-size:0.85rem;font-weight:600;transition:background 0.15s;"
               onmouseover="this.style.background='var(--gray-50)'" onmouseout="this.style.background=''">
              <span style="font-size:1rem;width:20px;text-align:center;">🔒</span> Security
            </a>
            <a href="/realestate/settings.php#account"
               style="display:flex;align-items:center;gap:10px;padding:10px 16px;text-decoration:none;
                      color:var(--gray-700);font-size:0.85rem;font-weight:600;transition:background 0.15s;"
               onmouseover="this.style.background='var(--gray-50)'" onmouseout="this.style.background=''">
              <span style="font-size:1rem;width:20px;text-align:center;">👤</span> Account Info
            </a>
            <a href="/realestate/settings.php#privacy"
               style="display:flex;align-items:center;gap:10px;padding:10px 16px;text-decoration:none;
                      color:var(--gray-700);font-size:0.85rem;font-weight:600;transition:background 0.15s;"
               onmouseover="this.style.background='var(--gray-50)'" onmouseout="this.style.background=''">
              <span style="font-size:1rem;width:20px;text-align:center;">🛡</span> Privacy
            </a>
            <a href="/realestate/settings.php#danger"
               style="display:flex;align-items:center;gap:10px;padding:10px 16px;text-decoration:none;
                      color:var(--gray-700);font-size:0.85rem;font-weight:600;transition:background 0.15s;"
               onmouseover="this.style.background='var(--gray-50)'" onmouseout="this.style.background=''">
              <span style="font-size:1rem;width:20px;text-align:center;">⚠</span> Danger Zone
            </a>

            <div style="border-top:1px solid var(--gray-100);margin:4px 0;"></div>

            <?php if ($user): ?>
            <a href="/realestate/logout.php"
               style="display:flex;align-items:center;gap:10px;padding:10px 16px;text-decoration:none;
                      color:#dc2626;font-size:0.85rem;font-weight:600;transition:background 0.15s;"
               onmouseover="this.style.background='#fef2f2'" onmouseout="this.style.background=''">
              <span style="font-size:1rem;width:20px;text-align:center;">🚪</span> Sign Out
            </a>
            <?php else: ?>
            <a href="/realestate/auth.php"
               style="display:flex;align-items:center;gap:10px;padding:10px 16px;text-decoration:none;
                      color:var(--primary);font-size:0.85rem;font-weight:600;transition:background 0.15s;"
               onmouseover="this.style.background='var(--primary-light)'" onmouseout="this.style.background=''">
              <span style="font-size:1rem;width:20px;text-align:center;">🔑</span> Sign In
            </a>
            <?php endif; ?>
          </div>
          </div><!-- /inner white card -->
        </div>
      </div>

      <!-- Profile -->
      <?php if ($user): ?>
        <a href="/realestate/profile.php" class="icon-btn"
           title="<?= e($user['first_name'].' '.$user['last_name']) ?>"
           style="<?= !empty($user['profile_picture']) ? 'padding:0;overflow:hidden;' : 'font-size:.7rem;font-weight:800;background:var(--primary);color:white;border-color:var(--primary);' ?>">
          <?php if (!empty($user['profile_picture'])): ?>
            <img src="/realestate/uploads/<?= e($user['profile_picture']) ?>"
                 style="width:100%;height:100%;object-fit:cover;border-radius:50%;" alt="Profile" />
          <?php else: ?>
            <?= strtoupper(substr($user['first_name'],0,1).substr($user['last_name'],0,1)) ?>
          <?php endif; ?>
        </a>
      <?php else: ?>
        <a href="/realestate/auth.php" class="icon-btn" title="Sign In"
           style="display:flex;align-items:center;justify-content:center;">
          <img src="/realestate/assets/icons/user.svg" style="width:20px;height:20px;" alt="Sign In"
               onerror="this.outerHTML='👤'" />
        </a>
      <?php endif; ?>
    </div>
  </div>
</nav>

<?php
$successFlash = flash('success');
$errorFlash   = flash('error');
if ($successFlash || $errorFlash):
?>
<script>
document.addEventListener('DOMContentLoaded', function() {
  <?php if ($successFlash): ?>
    showToast('<?= addslashes(e($successFlash)) ?>', 'success');
  <?php endif; ?>
  <?php if ($errorFlash): ?>
    showToast('<?= addslashes(e($errorFlash)) ?>', 'error');
  <?php endif; ?>
});
</script>
<?php endif; ?>

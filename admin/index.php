<?php
require '../config.php';
require 'admin_config.php';
requireAdmin();

// Stats
$stats = [];
$stats['users']        = db()->query("SELECT COUNT(*) FROM users")->fetchColumn();
$stats['properties']   = db()->query("SELECT COUNT(*) FROM properties")->fetchColumn();
$stats['hotels']       = db()->query("SELECT COUNT(*) FROM hotels")->fetchColumn();
$stats['dev_requests'] = db()->query("SELECT COUNT(*) FROM development_requests")->fetchColumn();
$stats['bookings']     = db()->query("SELECT COUNT(*) FROM hotel_bookings")->fetchColumn();
$stats['pending_bookings'] = db()->query("SELECT COUNT(*) FROM hotel_bookings WHERE status='pending'")->fetchColumn();
$pendingDev = db()->query("SELECT COUNT(*) FROM development_requests WHERE status='pending'")->fetchColumn();
$stats['payments']       = db()->query("SELECT COUNT(*) FROM appointments WHERE status='completed'")->fetchColumn();
$stats['payment_revenue'] = db()->query("SELECT COALESCE(SUM(amount),0) FROM appointments WHERE status='completed'")->fetchColumn();

// Recent users
$recentUsers = db()->query("SELECT * FROM users ORDER BY created_at DESC LIMIT 5")->fetchAll();

// Recent properties
$recentProps = db()->query("SELECT * FROM properties ORDER BY created_at DESC LIMIT 5")->fetchAll();

$pageTitle  = 'Dashboard';
$activeMenu = 'dashboard';
require 'includes/header.php';
?>

<style>
.stat-card-admin {
  cursor: pointer;
  transition: transform 0.18s, box-shadow 0.18s;
}
.stat-card-admin:hover {
  transform: translateY(-3px);
  box-shadow: 0 8px 24px rgba(0,0,0,0.12);
}
.stat-card-admin a.stat-link {
  display: flex;
  align-items: center;
  gap: 14px;
  text-decoration: none;
  color: inherit;
  width: 100%;
}
</style>

<!-- STAT CARDS — clicking each opens the relevant page -->
<div class="stats-grid" style="margin-bottom:24px;">

  <!-- Total Users → users.php -->
  <div class="stat-card-admin" onclick="window.location.href='users.php'" title="View all users">
    <a href="users.php" class="stat-link">
      <div class="stat-icon-box" style="background:#dbeafe;color:#2563eb;">
        <img src="/realestate/assets/icons/users.svg" style="width:22px;height:22px;" alt="" onerror="this.outerHTML='👥'" />
      </div>
      <div>
        <div class="stat-card-label">Total Users</div>
        <div class="stat-card-value"><?= number_format($stats['users']) ?></div>
        <div class="stat-card-change">↑ Registered</div>
      </div>
    </a>
  </div>

  <!-- Properties → properties.php -->
  <div class="stat-card-admin" onclick="window.location.href='properties.php'" title="View all properties">
    <a href="properties.php" class="stat-link">
      <div class="stat-icon-box" style="background:#d1fae5;color:#065f46;">
        <img src="/realestate/assets/icons/property.svg" style="width:22px;height:22px;" alt="" onerror="this.outerHTML='🏠'" />
      </div>
      <div>
        <div class="stat-card-label">Properties</div>
        <div class="stat-card-value"><?= number_format($stats['properties']) ?></div>
        <div class="stat-card-change">Active listings</div>
      </div>
    </a>
  </div>

  <!-- Hotels → investment.php?tab=hotels -->
  <div class="stat-card-admin" onclick="window.location.href='investment.php?tab=hotels'" title="View all hotels">
    <a href="investment.php?tab=hotels" class="stat-link">
      <div class="stat-icon-box" style="background:#fce7f3;color:#be185d;">
        <img src="/realestate/assets/icons/hotel.svg" style="width:22px;height:22px;" alt="" onerror="this.outerHTML='🏨'" />
      </div>
      <div>
        <div class="stat-card-label">Hotels</div>
        <div class="stat-card-value"><?= number_format($stats['hotels']) ?></div>
        <div class="stat-card-change">Listed for investment</div>
      </div>
    </a>
  </div>

  <!-- Dev Requests → dev_requests.php -->
  <div class="stat-card-admin" onclick="window.location.href='dev_requests.php'" title="View all dev requests">
    <a href="dev_requests.php" class="stat-link">
      <div class="stat-icon-box" style="background:#fef3c7;color:#b45309;">
        <img src="/realestate/assets/icons/devreq.svg" style="width:22px;height:22px;" alt="" onerror="this.outerHTML='🏗'" />
      </div>
      <div>
        <div class="stat-card-label">Dev Requests</div>
        <div class="stat-card-value"><?= number_format($stats['dev_requests']) ?></div>
        <div class="stat-card-change" style="color:<?= $pendingDev > 0 ? '#d97706' : '#0d9f6e' ?>">
          <?= $pendingDev ?> pending review
        </div>
      </div>
    </a>
  </div>

  <!-- Share Bookings → investment.php?tab=bookings -->
  <div class="stat-card-admin" onclick="window.location.href='investment.php?tab=bookings'" title="View all share bookings">
    <a href="investment.php?tab=bookings" class="stat-link">
      <div class="stat-icon-box" style="background:#dbeafe;color:#1d4ed8;">
        <img src="/realestate/assets/icons/handshake.svg" style="width:22px;height:22px;" alt="" onerror="this.outerHTML='🛎'" />
      </div>
      <div>
        <div class="stat-card-label">Share Booking</div>
        <div class="stat-card-value"><?= number_format($stats['bookings']) ?></div>
        <?php if ($stats['pending_bookings'] > 0): ?>
          <div class="stat-card-change" style="color:#d97706;">
            ⏳ <?= $stats['pending_bookings'] ?> pending
          </div>
        <?php else: ?>
          <div class="stat-card-change">All handled</div>
        <?php endif; ?>
      </div>
    </a>
  </div>

</div>
  <!-- Payment Revenue Stat Card -->
  <div class="stat-card-admin" onclick="window.location.href='payments.php'" title="View all payments">
    <a href="payments.php" class="stat-link">
      <div class="stat-icon-box" style="background:#dcfce7;color:#15803d;">💳</div>
      <div>
        <div class="stat-card-label">Appointment Revenue</div>
        <div class="stat-card-value">৳<?= number_format($stats['payment_revenue'],0) ?></div>
        <div class="stat-card-change"><?= $stats['payments'] ?> completed bookings</div>
      </div>
    </a>
  </div>


<!-- TABLES ROW -->
<div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-bottom:24px;">

  <!-- Recent Users -->
  <div class="table-card">
    <div class="table-header">
      <div class="table-title">
        <img src="/realestate/assets/icons/users.svg" style="width:16px;height:16px;vertical-align:middle;margin-right:6px;" alt="" onerror="this.outerHTML='👥'" />
        Recent Users
      </div>
      <a href="users.php" class="btn-admin btn-view btn-sm-admin">View All</a>
    </div>
    <table>
      <thead><tr><th>Name</th><th>Email</th><th>Joined</th></tr></thead>
      <tbody>
        <?php if (empty($recentUsers)): ?>
          <tr><td colspan="3" class="empty-table"><div>👥</div>No users yet</td></tr>
        <?php else: ?>
          <?php foreach ($recentUsers as $u): ?>
          <tr>
            <td><div class="td-name"><?= e($u['first_name'].' '.$u['last_name']) ?></div></td>
            <td style="color:var(--gray-500);font-size:0.8rem;"><?= e($u['email']) ?></td>
            <td style="font-size:0.78rem;color:var(--gray-400);"><?= date('M j', strtotime($u['created_at'])) ?></td>
          </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <!-- Recent Properties -->
  <div class="table-card">
    <div class="table-header">
      <div class="table-title">
        <img src="/realestate/assets/icons/property.svg" style="width:16px;height:16px;vertical-align:middle;margin-right:6px;" alt="" onerror="this.outerHTML='🏠'" />
        Recent Properties
      </div>
      <a href="properties.php" class="btn-admin btn-view btn-sm-admin">View All</a>
    </div>
    <table>
      <thead><tr><th>Image</th><th>Title</th><th>Price</th><th>Status</th></tr></thead>
      <tbody>
        <?php if (empty($recentProps)): ?>
          <tr><td colspan="4" class="empty-table"><div>🏠</div>No properties yet</td></tr>
        <?php else: ?>
          <?php foreach ($recentProps as $p):
            $imgPrefix = ['apartment'=>'a','house'=>'h','land'=>'l','villa'=>'v','commercial'=>'c'];
            $pfx  = $imgPrefix[$p['type']] ?? 'h';
            $dImg = $p['image'] ?: "/realestate/assets/images/{$pfx}1.jpg";
          ?>
          <tr>
            <td>
              <div style="width:48px;height:36px;border-radius:5px;overflow:hidden;background:var(--gray-100);">
                <img src="<?= e($dImg) ?>" alt=""
                     style="width:48px;height:36px;object-fit:cover;"
                     onerror="this.style.display='none'" />
              </div>
            </td>
            <td><div class="td-name" style="font-size:0.82rem;"><?= e(substr($p['title'],0,26)) ?><?= strlen($p['title'])>26?'…':'' ?></div></td>
            <td style="font-weight:700;color:var(--primary);font-size:0.82rem;"><?= formatPrice((float)$p['price']) ?></td>
            <td>
              <span class="badge <?= $p['status']==='available'?'badge-green':'badge-yellow' ?>">
                <?= ucfirst(e($p['status'])) ?>
              </span>
            </td>
          </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

</div>

<?php require 'includes/footer.php'; ?>

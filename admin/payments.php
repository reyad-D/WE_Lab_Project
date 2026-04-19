<?php
require '../config.php';
require 'admin_config.php';
requireAdmin();

$search = trim($_GET['q'] ?? '');
$status = $_GET['status'] ?? '';
$page   = max(1,(int)($_GET['page']??1));
$perPage = 20;

$where  = "WHERE 1=1";
$params = [];
if ($search) {
    $where .= " AND (a.invoice_no LIKE ? OR a.tran_id LIKE ? OR a.visitor_name LIKE ? OR u.email LIKE ? OR p.title LIKE ?)";
    $params = array_merge($params, ["%$search%","%$search%","%$search%","%$search%","%$search%"]);
}
if ($status) {
    $where .= " AND a.status = ?";
    $params[] = $status;
}

$total = db()->prepare("SELECT COUNT(*) FROM appointments a JOIN users u ON u.id=a.user_id JOIN properties p ON p.id=a.property_id $where");
$total->execute($params); $total = (int)$total->fetchColumn();
$pages = ceil($total / $perPage);
$offset = ($page-1)*$perPage;

$stmt = db()->prepare("
    SELECT a.*, u.first_name, u.last_name, u.email, u.nid_number,
           p.title AS prop_title, p.city, p.state
    FROM appointments a
    JOIN users u ON u.id = a.user_id
    JOIN properties p ON p.id = a.property_id
    $where
    ORDER BY a.created_at DESC
    LIMIT ? OFFSET ?
");
$stmt->execute(array_merge($params, [$perPage, $offset]));
$rows = $stmt->fetchAll();

// Summary stats
$stats = db()->query("SELECT status, COUNT(*) as cnt, COALESCE(SUM(amount),0) as total FROM appointments GROUP BY status")->fetchAll();
$statMap = [];
foreach ($stats as $s) $statMap[$s['status']] = $s;

$pageTitle  = 'Payments';
$activeMenu = 'payments';
require 'includes/header.php';
?>

<style>
.status-pill{display:inline-block;padding:3px 10px;border-radius:20px;font-size:0.72rem;font-weight:700;}
.pill-completed{background:#dcfce7;color:#15803d;}
.pill-pending{background:#fef3c7;color:#b45309;}
.pill-failed{background:#fee2e2;color:#dc2626;}
.pill-cancelled{background:#f3f4f6;color:#6b7280;}
</style>

<!-- STAT CARDS -->
<div class="stats-grid" style="margin-bottom:24px;">
  <div class="stat-card">
    <div class="stat-icon-box" style="background:#dcfce7;color:#15803d;">💰</div>
    <div>
      <div class="stat-card-label">Total Revenue</div>
      <div class="stat-card-value">৳<?= number_format($statMap['completed']['total'] ?? 0, 0) ?></div>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-icon-box" style="background:#dbeafe;color:#2563eb;">✅</div>
    <div>
      <div class="stat-card-label">Completed</div>
      <div class="stat-card-value"><?= $statMap['completed']['cnt'] ?? 0 ?></div>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-icon-box" style="background:#fef3c7;color:#b45309;">⏳</div>
    <div>
      <div class="stat-card-label">Pending</div>
      <div class="stat-card-value"><?= $statMap['pending']['cnt'] ?? 0 ?></div>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-icon-box" style="background:#fee2e2;color:#dc2626;">❌</div>
    <div>
      <div class="stat-card-label">Failed / Cancelled</div>
      <div class="stat-card-value"><?= ($statMap['failed']['cnt']??0) + ($statMap['cancelled']['cnt']??0) ?></div>
    </div>
  </div>
</div>

<!-- TABLE -->
<div class="table-card">
  <div class="table-header">
    <div class="table-title">💳 All Payments (<?= $total ?>)</div>
    <form method="GET" style="display:flex;gap:8px;flex-wrap:wrap;">
      <select name="status" class="form-input-admin" style="padding:7px 10px;font-size:0.83rem;width:auto;" onchange="this.form.submit()">
        <option value="">All Status</option>
        <option value="completed" <?= $status==='completed'?'selected':'' ?>>Completed</option>
        <option value="pending"   <?= $status==='pending'  ?'selected':'' ?>>Pending</option>
        <option value="failed"    <?= $status==='failed'   ?'selected':'' ?>>Failed</option>
        <option value="cancelled" <?= $status==='cancelled'?'selected':'' ?>>Cancelled</option>
      </select>
      <div class="search-wrap">
        <span class="si">🔍</span>
        <input type="text" name="q" class="table-search" placeholder="Invoice, user, property..." value="<?= e($search) ?>" />
      </div>
      <button type="submit" class="btn-admin btn-primary-admin btn-sm-admin">Search</button>
      <?php if ($search||$status): ?><a href="payments.php" class="btn-admin btn-outline-admin btn-sm-admin">✕ Clear</a><?php endif; ?>
    </form>
  </div>

  <table>
    <thead>
      <tr>
        <th>Invoice</th><th>User</th><th>Property</th>
        <th>Visit Date</th><th>Amount</th><th>Status</th>
        <th>Date</th><th>Actions</th>
      </tr>
    </thead>
    <tbody>
      <?php if (empty($rows)): ?>
        <tr><td colspan="8" class="empty-table"><div>💳</div>No payments found</td></tr>
      <?php else: ?>
        <?php foreach ($rows as $r): ?>
        <tr>
          <td style="font-size:0.78rem;font-weight:700;color:var(--primary);"><?= e($r['invoice_no']) ?></td>
          <td>
            <div class="td-name"><?= e($r['first_name'].' '.$r['last_name']) ?></div>
            <div style="font-size:0.75rem;color:var(--gray-400);"><?= e($r['email']) ?></div>
            <?php if ($r['nid_number']): ?>
            <div style="font-size:0.72rem;color:var(--gray-400);">NID: <?= e($r['nid_number']) ?></div>
            <?php endif; ?>
          </td>
          <td>
            <div style="font-size:0.83rem;font-weight:600;"><?= e(substr($r['prop_title'],0,30)) ?></div>
            <div style="font-size:0.75rem;color:var(--gray-400);"><?= e($r['city'].', '.$r['state']) ?></div>
          </td>
          <td style="font-size:0.82rem;"><?= $r['visit_date'] ? date('d M Y', strtotime($r['visit_date'])) : '—' ?></td>
          <td style="font-weight:700;color:var(--primary);">৳<?= number_format($r['amount'],0) ?></td>
          <td><span class="status-pill pill-<?= e($r['status']) ?>"><?= ucfirst(e($r['status'])) ?></span></td>
          <td style="font-size:0.78rem;color:var(--gray-400);"><?= date('d M Y', strtotime($r['created_at'])) ?></td>
          <td>
            <?php if ($r['status'] === 'completed'): ?>
              <a href="../invoice_pdf.php?id=<?= $r['id'] ?>" target="_blank" class="btn-admin btn-edit btn-sm-admin">📄 Invoice</a>
            <?php else: ?>
              <span style="font-size:0.75rem;color:var(--gray-400);">—</span>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
      <?php endif; ?>
    </tbody>
  </table>

  <?php if ($pages > 1): ?>
  <div class="pagination">
    <span class="page-info">Showing <?= $offset+1 ?>–<?= min($offset+$perPage,$total) ?> of <?= $total ?></span>
    <?php for ($i=1;$i<=$pages;$i++): ?>
      <a href="?page=<?=$i?>&q=<?=urlencode($search)?>&status=<?=urlencode($status)?>"
         class="page-btn <?= $i===$page?'active':'' ?>"><?= $i ?></a>
    <?php endfor; ?>
  </div>
  <?php endif; ?>
</div>

<?php require 'includes/footer.php'; ?>

<?php
require '../config.php';
require 'admin_config.php';
requireAdmin();

$tab = in_array($_GET['tab'] ?? '', ['bookings','hotels']) ? $_GET['tab'] : 'bookings';

// ── BOOKING ACTIONS ──────────────────────────────────────────
if (isset($_GET['delete_booking'])) {
    db()->prepare("DELETE FROM hotel_bookings WHERE id=?")->execute([(int)$_GET['delete_booking']]);
    flash('success', 'Booking deleted.');
    redirect('investment.php?tab=bookings');
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['status_update'])) {
    $bid    = (int)$_POST['booking_id'];
    $status = in_array($_POST['status'], ['pending','confirmed','cancelled','completed'])
              ? $_POST['status'] : 'pending';
    db()->prepare("UPDATE hotel_bookings SET status=? WHERE id=?")->execute([$status, $bid]);

    // Send notification if status is confirmed or cancelled
    if (in_array($status, ['confirmed','cancelled','completed'])) {
        $bInfo = db()->prepare("SELECT b.*, h.name AS hotel_name FROM hotel_bookings b JOIN hotels h ON h.id=b.hotel_id WHERE b.id=?");
        $bInfo->execute([$bid]);
        $bRow = $bInfo->fetch();
        if ($bRow && $bRow['user_id']) {
            $msgs = [
                'confirmed'  => ['title' => '✅ Booking Confirmed!',
                                 'msg'   => 'Your share booking interest for "' . $bRow['hotel_name'] . '" has been confirmed. Our team will contact you shortly.',
                                 'type'  => 'booking_confirmed'],
                'cancelled'  => ['title' => '❌ Booking Cancelled',
                                 'msg'   => 'Your booking request for "' . $bRow['hotel_name'] . '" has been cancelled. Contact us for more info.',
                                 'type'  => 'booking_cancelled'],
                'completed'  => ['title' => '🏁 Booking Completed',
                                 'msg'   => 'Your investment booking for "' . $bRow['hotel_name'] . '" is marked as completed. Thank you!',
                                 'type'  => 'booking_completed'],
            ];
            if (isset($msgs[$status])) {
                notify((int)$bRow['user_id'], $msgs[$status]['type'], $msgs[$status]['title'], $msgs[$status]['msg'], 'hotel-detail.php?id=' . $bRow['hotel_id']);
            }
        }
    }

    flash('success', 'Booking status updated to ' . ucfirst($status) . '.');
    redirect('investment.php?tab=bookings');
}

// ── HOTEL ACTIONS ─────────────────────────────────────────────
if (isset($_GET['delete_hotel'])) {
    db()->prepare("DELETE FROM hotels WHERE id=?")->execute([(int)$_GET['delete_hotel']]);
    flash('success', 'Hotel deleted.');
    redirect('investment.php?tab=hotels');
}

$hotelEditing = null;
$hotelErrors  = [];

if (isset($_GET['edit_hotel'])) {
    $s = db()->prepare("SELECT * FROM hotels WHERE id=?");
    $s->execute([(int)$_GET['edit_hotel']]);
    $hotelEditing = $s->fetch();
    if (!$hotelEditing) redirect('investment.php?tab=hotels');
    $tab = 'hotels';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($_POST['action'] ?? '', ['create_hotel','update_hotel'])) {
    $tab      = 'hotels';
    $name     = trim($_POST['name']         ?? '');
    $location = trim($_POST['location']     ?? '');
    $desc     = trim($_POST['description']  ?? '');
    $pps      = (float)($_POST['price_per_share'] ?? 0);
    $roi      = (float)($_POST['expected_roi']     ?? 0);
    $total    = (int)($_POST['total_shares']        ?? 0);
    $sold     = (int)($_POST['sold_shares']         ?? 0);
    $amenJson = trim($_POST['amenities'] ?? '[]');
    $status   = $_POST['status'] ?? 'available';
    $hid      = (int)($_POST['hotel_id'] ?? 0);

    if (!$name)    $hotelErrors[] = 'Hotel name required.';
    if ($pps <= 0) $hotelErrors[] = 'Valid price per share required.';
    if ($roi <= 0) $hotelErrors[] = 'Valid ROI required.';
    if ($total < 1) $hotelErrors[] = 'Total shares required.';

    $imagePath = $_POST['existing_image'] ?? null;
    if (!empty($_FILES['image']['name'])) {
        $ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
        $fn  = uniqid('hotel_') . '.' . $ext;
        if (move_uploaded_file($_FILES['image']['tmp_name'], UPLOAD_DIR . $fn)) {
            $imagePath = UPLOAD_URL . $fn;
        }
    }

    if (empty($hotelErrors)) {
        if ($_POST['action'] === 'create_hotel') {
            db()->prepare("INSERT INTO hotels (name,location,description,price_per_share,expected_roi,total_shares,sold_shares,image,amenities,status) VALUES (?,?,?,?,?,?,?,?,?,?)")
               ->execute([$name,$location,$desc,$pps,$roi,$total,$sold,$imagePath,$amenJson,$status]);
            flash('success','Hotel added! ✅');
        } else {
            db()->prepare("UPDATE hotels SET name=?,location=?,description=?,price_per_share=?,expected_roi=?,total_shares=?,sold_shares=?,image=?,amenities=?,status=? WHERE id=?")
               ->execute([$name,$location,$desc,$pps,$roi,$total,$sold,$imagePath,$amenJson,$status,$hid]);
            flash('success','Hotel updated! ✅');
        }
        redirect('investment.php?tab=hotels');
    }
    if (!empty($hotelErrors) && $hid) {
        $s = db()->prepare("SELECT * FROM hotels WHERE id=?");
        $s->execute([$hid]);
        $hotelEditing = $s->fetch();
    }
}

// ── DATA FETCHING ─────────────────────────────────────────────
// Bookings
$bSearch = trim($_GET['q']      ?? '');
$bFilter = $_GET['bstatus']     ?? '';
$bPage   = max(1,(int)($_GET['bpage'] ?? 1));
$bWhere  = ['1=1']; $bParams = [];
if ($bSearch) {
    $bWhere[]  = "(b.guest_name LIKE ? OR b.guest_email LIKE ? OR b.guest_phone LIKE ? OR h.name LIKE ?)";
    $bParams   = array_merge($bParams, ["%$bSearch%","%$bSearch%","%$bSearch%","%$bSearch%"]);
}
if ($bFilter && in_array($bFilter, ['pending','confirmed','cancelled','completed'])) {
    $bWhere[]  = "b.status = ?";
    $bParams[] = $bFilter;
}
$bWhereStr = implode(' AND ', $bWhere);

$bTotal = db()->prepare("SELECT COUNT(*) FROM hotel_bookings b JOIN hotels h ON h.id=b.hotel_id WHERE $bWhereStr");
$bTotal->execute($bParams); $bTotal = (int)$bTotal->fetchColumn();
$bPg = paginate($bTotal, 15, $bPage);

$bStmt = db()->prepare(
    "SELECT b.*, h.name AS hotel_name, h.location AS hotel_location,
            u.first_name, u.last_name
     FROM hotel_bookings b
     JOIN hotels h ON h.id = b.hotel_id
     LEFT JOIN users u ON u.id = b.user_id
     WHERE $bWhereStr
     ORDER BY b.created_at DESC LIMIT ? OFFSET ?"
);
$bStmt->execute(array_merge($bParams, [$bPg['perPage'], $bPg['offset']]));
$bookings = $bStmt->fetchAll();

// Booking stats
$bStats = db()->query(
    "SELECT COUNT(*) AS total,
            SUM(status='pending')   AS pending,
            SUM(status='confirmed') AS confirmed,
            SUM(status='cancelled') AS cancelled,
            SUM(status='completed') AS completed
     FROM hotel_bookings"
)->fetch();

// Hotels list
$hotels = db()->query("SELECT * FROM hotels ORDER BY id")->fetchAll();

// Overall investment stats
$invStats = db()->query("SELECT COUNT(*) as hotels, SUM(sold_shares) as sold_shares FROM hotels")->fetch();

$pageTitle  = 'Investment Management';
$activeMenu = 'investment';
require 'includes/header.php';
?>

<style>
/* Tab nav */
.inv-tabs { display:flex; gap:4px; margin-bottom:24px; border-bottom:2px solid var(--gray-200); }
.inv-tab {
  padding:10px 22px; font-size:.88rem; font-weight:600;
  color:var(--gray-500); cursor:pointer; text-decoration:none;
  border-radius:8px 8px 0 0; border:none; background:none;
  transition:all .15s; font-family:inherit;
}
.inv-tab.active { color:var(--primary); background:var(--primary-light,#f0fdf4); border-bottom:2px solid var(--primary); margin-bottom:-2px; }
.inv-tab:hover:not(.active) { color:var(--gray-700); background:var(--gray-100); }

/* Concept card */
.concept-card {
  background:linear-gradient(135deg,#f0fdf4,#ecfdf5);
  border:1.5px solid #6ee7b7; border-radius:12px;
  padding:16px 20px; margin-bottom:22px;
  font-size:.84rem; color:#065f46; line-height:1.6;
}
.concept-card strong { color:#047857; }
</style>

<!-- Concept banner -->
<div class="concept-card">
  🤝 <strong>HomeLandBD Investment Model:</strong> We are a <strong>middleman platform</strong>. Hotels list their available shares here as advertisements. Users browse and submit booking requests. Our team contacts the user and connects them directly with the hotel company to complete the share purchase. We do not handle money or shares directly.
</div>

<!-- Summary stats -->
<div style="display:grid;grid-template-columns:repeat(4,1fr);gap:14px;margin-bottom:24px;">
  <div class="stat-card-admin">
    <div class="stat-icon-box" style="background:#dbeafe;color:#1d4ed8;">🏨</div>
    <div><div class="stat-card-label">Hotels Listed</div>
         <div class="stat-card-value"><?= number_format(count($hotels)) ?></div></div>
  </div>
  <div class="stat-card-admin">
    <div class="stat-icon-box" style="background:#fef3c7;color:#d97706;">⏳</div>
    <div><div class="stat-card-label">Pending Bookings</div>
         <div class="stat-card-value" style="color:#d97706;"><?= number_format($bStats['pending']) ?></div></div>
  </div>
  <div class="stat-card-admin">
    <div class="stat-icon-box" style="background:#d1fae5;color:#065f46;">✅</div>
    <div><div class="stat-card-label">Confirmed</div>
         <div class="stat-card-value" style="color:#065f46;"><?= number_format($bStats['confirmed']) ?></div></div>
  </div>
  <div class="stat-card-admin">
    <div class="stat-icon-box" style="background:#ede9fe;color:#6d28d9;">📋</div>
    <div><div class="stat-card-label">Total Bookings</div>
         <div class="stat-card-value"><?= number_format($bStats['total']) ?></div></div>
  </div>
</div>

<!-- Tab navigation -->
<div class="inv-tabs">
  <a href="investment.php?tab=bookings" class="inv-tab <?= $tab==='bookings'?'active':'' ?>">
    🤝 Share Bookings (<?= $bStats['total'] ?>)
  </a>
  <a href="investment.php?tab=hotels" class="inv-tab <?= $tab==='hotels'?'active':'' ?>">
    🏨 Hotels (<?= count($hotels) ?>)
  </a>
</div>

<!-- ══════════════════ TAB: BOOKINGS ══════════════════ -->
<?php if ($tab === 'bookings'): ?>

<div class="table-card">
  <div class="table-header">
    <div class="table-title">📋 Share Booking Requests</div>
    <form method="GET" style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
      <input type="hidden" name="tab" value="bookings" />
      <div class="search-wrap">
        <span class="si">🔍</span>
        <input type="text" name="q" class="table-search"
               placeholder="Search guest, email, phone, hotel..."
               value="<?= e($bSearch) ?>" />
      </div>
      <select name="bstatus"
              style="padding:7px 12px;font-size:.83rem;border-radius:8px;border:1.5px solid var(--gray-200);font-family:inherit;outline:none;cursor:pointer;">
        <option value="">All Status</option>
        <option value="pending"   <?= $bFilter==='pending'  ?'selected':'' ?>>⏳ Pending</option>
        <option value="confirmed" <?= $bFilter==='confirmed'?'selected':'' ?>>✅ Confirmed</option>
        <option value="cancelled" <?= $bFilter==='cancelled'?'selected':'' ?>>❌ Cancelled</option>
        <option value="completed" <?= $bFilter==='completed'?'selected':'' ?>>🏁 Completed</option>
      </select>
      <button type="submit" class="btn-admin btn-primary-admin btn-sm-admin">Filter</button>
      <?php if ($bSearch || $bFilter): ?>
        <a href="investment.php?tab=bookings" class="btn-admin btn-outline-admin btn-sm-admin">✕ Clear</a>
      <?php endif; ?>
    </form>
  </div>

  <table>
    <thead>
      <tr>
        <th>#</th>
        <th>Guest</th>
        <th>Hotel</th>
        <th>Shares Interest</th>
        <th>Message</th>
        <th>Registered User</th>
        <th>Status</th>
        <th>Date</th>
        <th>Actions</th>
      </tr>
    </thead>
    <tbody>
      <?php if (empty($bookings)): ?>
        <tr><td colspan="9" class="empty-table"><div>📋</div>No booking requests yet</td></tr>
      <?php else: ?>
        <?php foreach ($bookings as $b):
          $sc = [
            'pending'   => 'background:#fef3c7;color:#d97706',
            'confirmed' => 'background:#d1fae5;color:#065f46',
            'cancelled' => 'background:#fee2e2;color:#991b1b',
            'completed' => 'background:#ede9fe;color:#6d28d9',
          ][$b['status']] ?? 'background:#f1f5f9;color:#374151';
        ?>
        <tr>
          <td style="color:var(--gray-400);font-size:.8rem;">#<?= $b['id'] ?></td>
          <td>
            <div class="td-name"><?= e($b['guest_name']) ?></div>
            <div class="td-sub">✉ <?= e($b['guest_email']) ?></div>
            <?php if ($b['guest_phone']): ?>
              <div class="td-sub">📞 <?= e($b['guest_phone']) ?></div>
            <?php endif; ?>
          </td>
          <td>
            <div class="td-name" style="font-size:.82rem;"><?= e($b['hotel_name']) ?></div>
            <div class="td-sub">📍 <?= e($b['hotel_location']) ?></div>
          </td>
          <td style="font-weight:700;text-align:center;">
            <?php
              // Extract shares_interest from notes if stored
              preg_match('/Shares: (\d+)/', $b['notes'] ?? '', $sm);
              echo !empty($sm[1]) ? number_format((int)$sm[1]) : '—';
            ?>
          </td>
          <td style="max-width:160px;">
            <?php
              $note = preg_replace('/Shares: \d+\. ?/', '', $b['notes'] ?? '');
              echo $note ? '<span style="font-size:.8rem;color:var(--gray-600);font-style:italic;">' . e(mb_substr($note,0,50)) . (mb_strlen($note)>50?'…':'') . '</span>' : '<span class="td-sub">—</span>';
            ?>
          </td>
          <td>
            <?php if ($b['first_name']): ?>
              <div class="td-name" style="font-size:.82rem;"><?= e($b['first_name'].' '.$b['last_name']) ?></div>
              <div class="td-sub">Registered</div>
            <?php else: ?>
              <span class="td-sub">Guest</span>
            <?php endif; ?>
          </td>
          <td>
            <span style="<?= $sc ?>;padding:4px 12px;border-radius:20px;font-size:.76rem;font-weight:700;display:inline-block;">
              <?= ucfirst($b['status']) ?>
            </span>
          </td>
          <td style="font-size:.78rem;color:var(--gray-400);">
            <?= date('M j, Y', strtotime($b['created_at'])) ?><br>
            <span style="font-size:.72rem;"><?= date('g:i A', strtotime($b['created_at'])) ?></span>
          </td>
          <td>
            <div style="display:flex;flex-direction:column;gap:5px;">
              <form method="POST" action="investment.php?tab=bookings">
                <input type="hidden" name="status_update" value="1" />
                <input type="hidden" name="booking_id" value="<?= $b['id'] ?>" />
                <select name="status" onchange="this.form.submit()"
                        style="padding:5px 8px;font-size:.76rem;border-radius:6px;border:1.5px solid var(--gray-200);cursor:pointer;width:100%;font-family:inherit;outline:none;">
                  <option value="pending"   <?= $b['status']==='pending'  ?'selected':'' ?>>⏳ Pending</option>
                  <option value="confirmed" <?= $b['status']==='confirmed'?'selected':'' ?>>✅ Confirm</option>
                  <option value="cancelled" <?= $b['status']==='cancelled'?'selected':'' ?>>❌ Cancel</option>
                  <option value="completed" <?= $b['status']==='completed'?'selected':'' ?>>🏁 Complete</option>
                </select>
              </form>
              <button class="btn-admin btn-danger btn-sm-admin"
                      onclick="confirmDelete('investment.php?tab=bookings&delete_booking=<?= $b['id'] ?>','booking from <?= e(addslashes($b['guest_name'])) ?>')">
                🗑 Delete
              </button>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
      <?php endif; ?>
    </tbody>
  </table>

  <?php if ($bPg['pages'] > 1): ?>
  <div class="pagination">
    <span class="page-info">Showing <?= $bPg['offset']+1 ?>–<?= min($bPg['offset']+$bPg['perPage'], $bTotal) ?> of <?= $bTotal ?></span>
    <?php for ($i=1;$i<=$bPg['pages'];$i++): ?>
      <a href="investment.php?tab=bookings&bpage=<?= $i ?>&q=<?= urlencode($bSearch) ?>&bstatus=<?= urlencode($bFilter) ?>"
         class="page-btn <?= $i===$bPg['current']?'active':'' ?>"><?= $i ?></a>
    <?php endfor; ?>
  </div>
  <?php endif; ?>
</div>

<?php endif; // end bookings tab ?>

<!-- ══════════════════ TAB: HOTELS ══════════════════ -->
<?php if ($tab === 'hotels'): ?>

<!-- Add/Edit hotel form -->
<div class="form-card" style="margin-bottom:28px;">
  <div class="form-card-title"><?= $hotelEditing ? '✏ Edit Hotel Listing' : '➕ Add Hotel Listing' ?></div>
  <?php foreach ($hotelErrors as $err): ?>
    <div class="alert alert-error">❌ <?= e($err) ?></div>
  <?php endforeach; ?>

  <form method="POST" action="investment.php?tab=hotels" enctype="multipart/form-data">
    <input type="hidden" name="action" value="<?= $hotelEditing ? 'update_hotel' : 'create_hotel' ?>" />
    <?php if ($hotelEditing): ?>
      <input type="hidden" name="hotel_id" value="<?= $hotelEditing['id'] ?>" />
      <input type="hidden" name="existing_image" value="<?= e($hotelEditing['image'] ?? '') ?>" />
    <?php endif; ?>

    <div class="form-row-admin c2">
      <div class="form-group-admin">
        <label class="form-label-admin">Hotel Name *</label>
        <input type="text" name="name" class="form-input-admin" placeholder="Grand Paradise Resort"
               value="<?= e($hotelEditing['name'] ?? '') ?>" required />
      </div>
      <div class="form-group-admin">
        <label class="form-label-admin">Location</label>
        <input type="text" name="location" class="form-input-admin" placeholder="Cox's Bazar, Bangladesh"
               value="<?= e($hotelEditing['location'] ?? '') ?>" />
      </div>
    </div>

    <div class="form-group-admin">
      <label class="form-label-admin">Description</label>
      <textarea name="description" class="form-input-admin" rows="3"
                placeholder="Describe the hotel and investment opportunity..."><?= e($hotelEditing['description'] ?? '') ?></textarea>
    </div>

    <div class="form-row-admin c3">
      <div class="form-group-admin">
        <label class="form-label-admin">Price per Share (৳) *</label>
        <input type="number" name="price_per_share" class="form-input-admin" step="0.01" min="1"
               placeholder="55000" value="<?= $hotelEditing['price_per_share'] ?? '' ?>" required />
      </div>
      <div class="form-group-admin">
        <label class="form-label-admin">Expected ROI (%) *</label>
        <input type="number" name="expected_roi" class="form-input-admin" step="0.01" min="0.01"
               placeholder="12.50" value="<?= $hotelEditing['expected_roi'] ?? '' ?>" required />
      </div>
      <div class="form-group-admin">
        <label class="form-label-admin">Status</label>
        <select name="status" class="form-input-admin form-select-admin">
          <option value="available" <?= ($hotelEditing['status'] ?? 'available')==='available'?'selected':'' ?>>Available</option>
          <option value="closed"    <?= ($hotelEditing['status'] ?? '')==='closed'?'selected':'' ?>>Closed</option>
        </select>
      </div>
    </div>

    <div class="form-row-admin c2">
      <div class="form-group-admin">
        <label class="form-label-admin">Total Shares *</label>
        <input type="number" name="total_shares" class="form-input-admin" min="1"
               placeholder="10000" value="<?= $hotelEditing['total_shares'] ?? '' ?>" required />
      </div>
      <div class="form-group-admin">
        <label class="form-label-admin">Sold / Reserved Shares</label>
        <input type="number" name="sold_shares" class="form-input-admin" min="0"
               placeholder="0" value="<?= $hotelEditing['sold_shares'] ?? 0 ?>" />
      </div>
    </div>

    <div class="form-row-admin c2">
      <div class="form-group-admin">
        <label class="form-label-admin">Amenities (JSON array)</label>
        <input type="text" name="amenities" class="form-input-admin"
               placeholder='["Pool","Spa","Restaurant"]'
               value="<?= e($hotelEditing['amenities'] ?? '[]') ?>" />
      </div>
      <div class="form-group-admin">
        <label class="form-label-admin">Hotel Image</label>
        <input type="file" name="image" class="form-input-admin" accept="image/*" />
        <?php if (!empty($hotelEditing['image'])): ?>
          <div style="margin-top:6px;font-size:.78rem;color:var(--gray-500);">
            Current: <img src="<?= e($hotelEditing['image']) ?>" style="height:36px;border-radius:4px;vertical-align:middle;margin-left:4px;" onerror="this.style.display='none'" />
          </div>
        <?php endif; ?>
      </div>
    </div>

    <div style="display:flex;gap:10px;margin-top:8px;">
      <button type="submit" class="btn-admin btn-primary-admin">
        <?= $hotelEditing ? '✅ Update Hotel' : '➕ Add Hotel' ?>
      </button>
      <?php if ($hotelEditing): ?>
        <a href="investment.php?tab=hotels" class="btn-admin btn-outline-admin">✕ Cancel</a>
      <?php endif; ?>
    </div>
  </form>
</div>

<!-- Hotels table -->
<div class="table-card">
  <div class="table-header">
    <div class="table-title">🏨 Hotel Listings (<?= count($hotels) ?>)</div>
  </div>
  <table>
    <thead>
      <tr><th>#</th><th>Image</th><th>Hotel</th><th>Price/Share</th><th>ROI</th><th>Shares</th><th>Status</th><th>Actions</th></tr>
    </thead>
    <tbody>
      <?php if (empty($hotels)): ?>
        <tr><td colspan="8" class="empty-table"><div>🏨</div>No hotels added yet</td></tr>
      <?php else: ?>
        <?php foreach ($hotels as $h):
          $avail = $h['total_shares'] - $h['sold_shares'];
          $pct   = $h['total_shares'] > 0 ? round($h['sold_shares'] / $h['total_shares'] * 100) : 0;
        ?>
        <tr>
          <td style="color:var(--gray-400);font-size:.8rem;"><?= $h['id'] ?></td>
          <td>
            <?php if ($h['image']): ?>
              <img src="<?= e($h['image']) ?>" style="width:54px;height:40px;object-fit:cover;border-radius:6px;"
                   onerror="this.style.display='none'" />
            <?php else: ?><span class="td-sub">No image</span><?php endif; ?>
          </td>
          <td>
            <div class="td-name"><?= e($h['name']) ?></div>
            <div class="td-sub">📍 <?= e($h['location']) ?></div>
          </td>
          <td style="font-weight:700;">৳<?= number_format((float)$h['price_per_share'],0) ?></td>
          <td style="font-weight:700;color:var(--primary);"><?= $h['expected_roi'] ?>%</td>
          <td>
            <div style="font-size:.8rem;">
              <span style="font-weight:700;"><?= number_format($avail) ?></span>
              <span class="td-sub"> / <?= number_format($h['total_shares']) ?></span>
            </div>
            <div style="height:4px;background:var(--gray-200);border-radius:4px;margin-top:3px;width:80px;">
              <div style="height:100%;background:var(--primary);border-radius:4px;width:<?= 100-$pct ?>%;"></div>
            </div>
          </td>
          <td>
            <span class="badge badge-<?= $h['status']==='available'?'green':'gray' ?>">
              <?= ucfirst($h['status']) ?>
            </span>
          </td>
          <td>
            <div style="display:flex;gap:6px;">
              <a href="investment.php?tab=hotels&edit_hotel=<?= $h['id'] ?>"
                 class="btn-admin btn-outline-admin btn-sm-admin">✏ Edit</a>
              <button class="btn-admin btn-danger btn-sm-admin"
                      onclick="confirmDelete('investment.php?tab=hotels&delete_hotel=<?= $h['id'] ?>','hotel <?= e(addslashes($h['name'])) ?>')">
                🗑
              </button>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
      <?php endif; ?>
    </tbody>
  </table>
</div>

<?php endif; // end hotels tab ?>

<?php require 'includes/footer.php'; ?>

<?php
// api/invest.php – process hotel investment
require '../config.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit;
}

$body    = json_decode(file_get_contents('php://input'), true);
$hotelId = (int)($body['hotel_id'] ?? 0);
$shares  = (int)($body['shares']   ?? 0);
$payment = trim($body['payment']   ?? 'Bank Transfer');

if (!$hotelId || $shares < 1) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid hotel or share count']);
    exit;
}

$stmt = db()->prepare("SELECT * FROM hotels WHERE id = ? AND status = 'available'");
$stmt->execute([$hotelId]);
$hotel = $stmt->fetch();

if (!$hotel) {
    echo json_encode(['success' => false, 'message' => 'Hotel not found']);
    exit;
}

$available = $hotel['total_shares'] - $hotel['sold_shares'];
if ($shares > $available) {
    echo json_encode(['success' => false, 'message' => "Only $available shares available"]);
    exit;
}

$total = $shares * $hotel['price_per_share'];

// Save investment
db()->prepare('INSERT INTO investments (user_id, hotel_id, shares, total_amount, payment_method) VALUES (?,?,?,?,?)')
   ->execute([$_SESSION['user_id'], $hotelId, $shares, $total, $payment]);

// Update sold count
db()->prepare('UPDATE hotels SET sold_shares = sold_shares + ? WHERE id = ?')
   ->execute([$shares, $hotelId]);

echo json_encode([
    'success' => true,
    'total'   => number_format($total, 2),
    'shares'  => $shares,
    'hotel'   => $hotel['name'],
]);

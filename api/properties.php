<?php
// api/properties.php – JSON search for live property search
require '../config.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['error' => 'Not authenticated']);
    exit;
}

$q     = trim($_GET['q']     ?? '');
$type  = trim($_GET['type']  ?? '');
$limit = min((int)($_GET['limit'] ?? 12), 50);

$where  = ["status = 'available'"];
$params = [];

if ($q) {
    $where[]  = "(title LIKE ? OR city LIKE ? OR description LIKE ?)";
    $params[] = "%$q%"; $params[] = "%$q%"; $params[] = "%$q%";
}
if ($type) {
    $where[]  = "type = ?";
    $params[] = $type;
}

$sql   = "SELECT id, title, type, price, city, state, bedrooms, bathrooms, area, image, status
          FROM properties WHERE " . implode(' AND ', $where) . " ORDER BY created_at DESC LIMIT ?";
$params[] = $limit;

$stmt = db()->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

// Format prices
foreach ($rows as &$r) {
    $r['price_formatted'] = '$' . number_format((float)$r['price'], 0);
}

echo json_encode(['properties' => $rows, 'count' => count($rows)]);

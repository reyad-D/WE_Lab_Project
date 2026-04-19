<?php
// api/wishlist.php – toggle wishlist (add / remove)
require '../config.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['error' => 'Not authenticated']);
    exit;
}

$body       = json_decode(file_get_contents('php://input'), true);
$propertyId = (int)($body['property_id'] ?? 0);

if (!$propertyId) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid property_id']);
    exit;
}

// Check if already wishlisted
$check = db()->prepare('SELECT id FROM wishlist WHERE user_id = ? AND property_id = ?');
$check->execute([$_SESSION['user_id'], $propertyId]);
$existing = $check->fetch();

if ($existing) {
    // Remove
    db()->prepare('DELETE FROM wishlist WHERE user_id = ? AND property_id = ?')
       ->execute([$_SESSION['user_id'], $propertyId]);
    echo json_encode(['action' => 'removed']);
} else {
    // Add – verify property exists
    $propCheck = db()->prepare('SELECT id FROM properties WHERE id = ?');
    $propCheck->execute([$propertyId]);
    if (!$propCheck->fetch()) {
        http_response_code(404);
        echo json_encode(['error' => 'Property not found']);
        exit;
    }
    db()->prepare('INSERT INTO wishlist (user_id, property_id) VALUES (?,?)')
       ->execute([$_SESSION['user_id'], $propertyId]);
    echo json_encode(['action' => 'added']);
}

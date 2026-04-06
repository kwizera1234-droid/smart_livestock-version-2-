<?php
ob_start();
// ══════════════════════════════════════
//  register.php — NFC tag registration
// ══════════════════════════════════════

error_reporting(0);
ini_set('display_errors', 0);

header('Content-Type: application/json; charset=UTF-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit(); }

require_once __DIR__ . '/db.php';

$method = $_SERVER['REQUEST_METHOD'];

// ── POST: save tag into pending_tags ──
if ($method === 'POST') {
    $data  = json_decode(file_get_contents('php://input'), true);
    $tagId = trim($data['tagId'] ?? '');

    if ($tagId === '') {
        ob_clean(); echo json_encode(['success' => false, 'message' => 'tagId required']); exit();
    }

    // Check register mode
    $modeResult = $conn->query('SELECT registerMode FROM system_mode WHERE id = 1 LIMIT 1');
    $modeRow    = $modeResult ? $modeResult->fetch_assoc() : null;

    if (!$modeRow || (int)$modeRow['registerMode'] !== 1) {
        ob_clean(); echo json_encode(['success' => false, 'message' => 'Register mode is OFF']); exit();
    }

    $stmt = $conn->prepare('INSERT IGNORE INTO pending_tags (tagId) VALUES (?)');
    $stmt->bind_param('s', $tagId);
    $stmt->execute();
    $stmt->close();

    ob_clean(); echo json_encode(['success' => true, 'message' => 'Tag saved', 'tagId' => $tagId]); exit();
}

// ── GET: fetch latest pending tag (for dashboard polling) ──
if ($method === 'GET') {
    if (($_GET['action'] ?? '') !== 'fetch') {
        ob_clean(); echo json_encode(['success' => false, 'message' => 'Invalid action']); exit();
    }

    $result = $conn->query('SELECT tagId FROM pending_tags ORDER BY createdAt DESC LIMIT 1');
    if ($result && $row = $result->fetch_assoc()) {
        $tagId = $row['tagId'];

        $del = $conn->prepare('DELETE FROM pending_tags WHERE tagId = ?');
        $del->bind_param('s', $tagId);
        $del->execute();
        $del->close();

        ob_clean(); echo json_encode(['success' => true, 'tagId' => $tagId]);
    } else {
        ob_clean(); echo json_encode(['success' => false]);
    }
    exit();
}

ob_clean(); echo json_encode(['success' => false, 'message' => 'Method not allowed']);

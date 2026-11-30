<?php
require_once "db.php";

header("Content-Type: application/json; charset=utf-8");

function respond($data, $status = 200) {
    http_response_code($status);
    echo json_encode($data);
    exit;
}

$input = json_decode(file_get_contents("php://input"), true) ?? [];
$action = $input["action"] ?? "";

if (!hash_equals($_SESSION["csrf_token"], $input["csrf_token"] ?? "")) {
    respond(["success" => false, "message" => "Security token mismatch. Refresh the page and try again."], 403);
}

if ($action === "login") {
    $name = trim($input["username"] ?? "");
    if (!preg_match('/^[\p{L}\p{N}_ -]{2,20}$/u', $name)) {
        respond(["success" => false, "message" => "Use 2–20 letters, numbers, spaces, _ or -."], 422);
    }

    session_regenerate_id(true);
    $_SESSION["username"] = $name;
    $sessionId = session_id();

    $stmt = $pdo->prepare(
        "INSERT INTO presence (session_id, username, room_id, last_seen)
         VALUES (?, ?, NULL, NOW())
         ON DUPLICATE KEY UPDATE username = VALUES(username), last_seen = NOW()"
    );
    $stmt->execute([$sessionId, $name]);
    respond(["success" => true]);
}

if (empty($_SESSION["username"])) {
    respond(["success" => false, "message" => "Please sign in first."], 401);
}

$username = $_SESSION["username"];
$sessionId = session_id();

if ($action === "rooms") {
    $rooms = $pdo->query("SELECT id, name, description FROM rooms ORDER BY id")->fetchAll();
    respond(["success" => true, "rooms" => $rooms]);
}

if ($action === "messages") {
    $roomId = (int)($input["room_id"] ?? 0);
    $check = $pdo->prepare("SELECT id FROM rooms WHERE id = ?");
    $check->execute([$roomId]);
    if (!$check->fetch()) respond(["success" => false, "message" => "Room not found."], 404);

    $presence = $pdo->prepare("UPDATE presence SET room_id = ?, last_seen = NOW() WHERE session_id = ?");
    $presence->execute([$roomId, $sessionId]);

    $stmt = $pdo->prepare(
        "SELECT id, username, message, DATE_FORMAT(created_at, '%b %e, %Y · %h:%i %p') AS sent_at
         FROM messages WHERE room_id = ? ORDER BY id DESC LIMIT 100"
    );
    $stmt->execute([$roomId]);
    $messages = array_reverse($stmt->fetchAll());

    $online = $pdo->prepare(
        "SELECT username, COUNT(*) AS sessions
         FROM presence
         WHERE room_id = ? AND last_seen >= (NOW() - INTERVAL 25 SECOND)
         GROUP BY username ORDER BY username"
    );
    $online->execute([$roomId]);

    respond(["success" => true, "messages" => $messages, "online" => $online->fetchAll()]);
}

if ($action === "send") {
    $roomId = (int)($input["room_id"] ?? 0);
    $message = trim($input["message"] ?? "");

    if ($message === "" || mb_strlen($message) > 1000) {
        respond(["success" => false, "message" => "Message must contain 1–1000 characters."], 422);
    }

    $check = $pdo->prepare("SELECT id FROM rooms WHERE id = ?");
    $check->execute([$roomId]);
    if (!$check->fetch()) respond(["success" => false, "message" => "Room not found."], 404);

    $stmt = $pdo->prepare("INSERT INTO messages (room_id, username, message) VALUES (?, ?, ?)");
    $stmt->execute([$roomId, $username, $message]);

    $presence = $pdo->prepare("UPDATE presence SET room_id = ?, last_seen = NOW() WHERE session_id = ?");
    $presence->execute([$roomId, $sessionId]);

    respond(["success" => true]);
}

if ($action === "heartbeat") {
    $roomId = isset($input["room_id"]) ? (int)$input["room_id"] : null;
    $stmt = $pdo->prepare("UPDATE presence SET room_id = ?, last_seen = NOW() WHERE session_id = ?");
    $stmt->execute([$roomId ?: null, $sessionId]);
    respond(["success" => true]);
}

if ($action === "logout") {
    $stmt = $pdo->prepare("DELETE FROM presence WHERE session_id = ?");
    $stmt->execute([$sessionId]);
    $_SESSION = [];
    session_destroy();
    respond(["success" => true]);
}

respond(["success" => false, "message" => "Unknown action."], 400);

<?php
session_start();

require_once __DIR__ . "/config/database.php";

// Check login and role
$userId = (int)($_SESSION["user_id"] ?? 0);
$role = $_SESSION["role"] ?? "";

if (
    $userId <= 0 ||
    !in_array($role, ["member", "admin"], true)
) {
    header("Location: login.html");
    exit;
}

// POST only
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: explore-ideas.php");
    exit;
}

// CSRF protection
$csrfToken = $_POST["csrf_token"] ?? "";

if (
    !isset($_SESSION["csrf_token"]) ||
    !is_string($csrfToken) ||
    !hash_equals($_SESSION["csrf_token"], $csrfToken)
) {
    http_response_code(403);
    exit("Invalid security token. Please refresh the page.");
}

// Read comment ID
$commentId = filter_input(INPUT_POST, "comment_id", FILTER_VALIDATE_INT);

if (!$commentId) {
    header("Location: explore-ideas.php");
    exit;
}

// Find comment
$check = $pdo->prepare(
    "SELECT id, idea_id, user_id
     FROM idea_comments
     WHERE id = ?"
);

$check->execute([$commentId]);
$comment = $check->fetch(PDO::FETCH_ASSOC);

if (!$comment) {
    header("Location: explore-ideas.php");
    exit;
}

// Check permission
$isOwner = (int)$comment["user_id"] === $userId;
$canDelete = $role === "admin" || ($role === "member" && $isOwner);

if (!$canDelete) {
    http_response_code(403);
    exit("You are not allowed to delete this comment.");
}

// Delete comment
$delete = $pdo->prepare(
    "DELETE FROM idea_comments WHERE id = ?"
);

$delete->execute([$commentId]);

header("Location: explore-ideas.php#idea-" . (int)$comment["idea_id"]);
exit;
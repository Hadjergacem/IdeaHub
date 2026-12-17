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

// Read form data
$ideaId = filter_input(INPUT_POST, "idea_id", FILTER_VALIDATE_INT);
$comment = trim($_POST["comment"] ?? "");

if (!$ideaId || $comment === "" || strlen($comment) > 2000) {
    header("Location: explore-ideas.php");
    exit;
}

// Check approved idea
$checkIdea = $pdo->prepare(
    "SELECT id FROM ideas WHERE id = ? AND status = 'approved'"
);

$checkIdea->execute([$ideaId]);

if (!$checkIdea->fetch()) {
    header("Location: explore-ideas.php");
    exit;
}

// Insert comment
$insert = $pdo->prepare(
    "INSERT INTO idea_comments (idea_id, user_id, comment)
     VALUES (?, ?, ?)"
);

$insert->execute([$ideaId, $userId, $comment]);

header("Location: explore-ideas.php#idea-" . $ideaId);
exit;
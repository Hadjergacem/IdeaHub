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

// Check CSRF token
$csrfToken = $_POST["csrf_token"] ?? "";

if (
    !isset($_SESSION["csrf_token"]) ||
    !is_string($csrfToken) ||
    !hash_equals($_SESSION["csrf_token"], $csrfToken)
) {
    http_response_code(403);
    exit("Invalid security token. Please refresh the page.");
}

// Read data
$ideaId = filter_input(INPUT_POST, "idea_id", FILTER_VALIDATE_INT);
$reaction = $_POST["reaction"] ?? "";

if (!$ideaId || !in_array($reaction, ["like", "dislike"], true)) {
    header("Location: explore-ideas.php");
    exit;
}

// Check that the idea exists and is approved
$checkIdea = $pdo->prepare(
    "SELECT id FROM ideas WHERE id = ? AND status = 'approved'"
);
$checkIdea->execute([$ideaId]);

if (!$checkIdea->fetch()) {
    header("Location: explore-ideas.php");
    exit;
}

// Check existing reaction
$checkReaction = $pdo->prepare(
    "SELECT reaction
     FROM idea_reactions
     WHERE idea_id = ? AND user_id = ?"
);

$checkReaction->execute([$ideaId, $userId]);
$existingReaction = $checkReaction->fetchColumn();

if ($existingReaction === $reaction) {

    // Clicking the same reaction removes it
    $delete = $pdo->prepare(
        "DELETE FROM idea_reactions
         WHERE idea_id = ? AND user_id = ?"
    );

    $delete->execute([$ideaId, $userId]);

} else {

    // Insert or update the user's reaction
    $insert = $pdo->prepare(
        "INSERT INTO idea_reactions
            (idea_id, user_id, reaction)
         VALUES (?, ?, ?)
         ON DUPLICATE KEY UPDATE
            reaction = VALUES(reaction)"
    );

    $insert->execute([$ideaId, $userId, $reaction]);
}

// Return to the same idea
header("Location: explore-ideas.php#idea-" . $ideaId);
exit;
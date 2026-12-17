
<?php
session_start();

if (!isset($_SESSION["user_id"]) || !isset($_SESSION["role"]) || $_SESSION["role"] !== "admin") {
    header("Location: ../login.html");
    exit;
}

require_once __DIR__ . "/../config/database.php";

$adminName = htmlspecialchars($_SESSION["username"], ENT_QUOTES, "UTF-8");

$stmt = $pdo->prepare(
    "SELECT email, created_at FROM users WHERE id = ?"
);

$stmt->execute([$_SESSION["user_id"]]);
$admin = $stmt->fetch(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Settings | IdeaHub</title>

    <link rel="stylesheet" href="../css/dashboard.css">

    <style>
        .settings-card {
            background: #151c30;
            border: 1px solid #293451;
            border-radius: 12px;
            padding: 25px;
            margin-top: 25px;
            max-width: 650px;
        }

        .setting-item {
            margin-top: 20px;
        }

        .setting-item p {
            color: #aab2c8;
            margin-top: 7px;
        }
    </style>
</head>

<body>

<div class="layout">

    <aside class="sidebar">

        <div class="logo">Idea<span>Hub</span></div>

        <div class="side-label">Menu</div>

        <nav class="nav">
            <a href="dashboard.php">Dashboard</a>
            <a href="users.php">Users</a>
            <a href="ideas.php">Ideas</a>
            <a class="active" href="settings.php">Settings</a>
        </nav>

        <a class="nav logout" href="../logout.php">↪ Logout</a>

    </aside>

    <main class="main">

        <header class="topbar">

            <h1>Settings</h1>

            <span class="muted">
                Welcome back, <?= $adminName ?>
            </span>

        </header>

        <section class="settings-card">

            <h2>Admin Account</h2>

            <div class="setting-item">
                <strong>Username</strong>
                <p><?= $adminName ?></p>
            </div>

            <div class="setting-item">
                <strong>Email</strong>
                <p><?= htmlspecialchars($admin["email"] ?? "") ?></p>
            </div>

            <div class="setting-item">
                <strong>Account Role</strong>
                <p>Administrator</p>
            </div>

            <div class="setting-item">
                <strong>Member Since</strong>
                <p><?= htmlspecialchars($admin["created_at"] ?? "") ?></p>
            </div>

        </section>

        <section class="settings-card">

            <h2>About IdeaHub</h2>

            <div class="setting-item">
                <strong>Platform</strong>
                <p>IdeaHub - CSCC Ideas Management Platform</p>
            </div>

            <div class="setting-item">
                <strong>Administration</strong>
                <p>Manage members and review submitted ideas.</p>
            </div>

        </section>

    </main>

</div>

<script src="../js/dashboard.js"></script>

</body>
</html>

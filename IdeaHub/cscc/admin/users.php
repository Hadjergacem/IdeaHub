
<?php
session_start();

if (!isset($_SESSION["user_id"]) || !isset($_SESSION["role"]) || $_SESSION["role"] !== "admin") {
    header("Location: ../login.html");
    exit;
}

require_once __DIR__ . "/../config/database.php";

$adminName = htmlspecialchars($_SESSION["username"], ENT_QUOTES, "UTF-8");

$sql = "SELECT id, username, email, role, created_at
        FROM users
        ORDER BY id DESC";

$users = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Manage Users | IdeaHub</title>

    <link rel="stylesheet" href="../css/dashboard.css">

    <style>
        .table-wrap {
            overflow-x: auto;
        }

        .role {
            padding: 6px 10px;
            border-radius: 6px;
            font-size: 13px;
        }

        .role.admin {
            background: #30295a;
            color: #b6aaff;
        }

        .role.member {
            background: #194a37;
            color: #7be0ac;
        }

        .empty-message {
            color: #aab2c8;
            text-align: center;
            padding: 25px;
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
            <a class="active" href="users.php">Users</a>
            <a href="ideas.php">Ideas</a>
            <a href="settings.php">Settings</a>
        </nav>

        <a class="nav logout" href="../logout.php">↪ Logout</a>

    </aside>

    <main class="main">

        <header class="topbar">
            <h1>Manage Users</h1>

            <span class="muted">
                Welcome back, <?= $adminName ?>
            </span>
        </header>

        <section class="panel">

            <h2>Registered Users</h2>

            <p class="muted">
                Total users: <?= count($users) ?>
            </p>

            <div class="table-wrap">

                <table>

                    <tr>
                        <th>ID</th>
                        <th>Username</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Registration Date</th>
                    </tr>

                    <?php if (empty($users)): ?>

                        <tr>
                            <td colspan="5" class="empty-message">
                                No users found.
                            </td>
                        </tr>

                    <?php else: ?>

                        <?php foreach ($users as $user): ?>

                            <tr>

                                <td>
                                    <?= (int)$user["id"] ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($user["username"]) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($user["email"]) ?>
                                </td>

                                <td>
                                    <span class="role <?= htmlspecialchars($user["role"]) ?>">
                                        <?= htmlspecialchars(ucfirst($user["role"])) ?>
                                    </span>
                                </td>

                                <td>
                                    <?= htmlspecialchars($user["created_at"]) ?>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php endif; ?>

                </table>

            </div>

        </section>

    </main>

</div>

<script src="../js/dashboard.js"></script>

</body>
</html>

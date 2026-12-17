
<?php
session_start();

// Protect admin page
if (
    !isset($_SESSION["user_id"]) ||
    !isset($_SESSION["role"]) ||
    $_SESSION["role"] !== "admin"
) {
    header("Location: ../login.html");
    exit;
}

require_once __DIR__ . "/../config/database.php";

$adminName = htmlspecialchars(
    $_SESSION["username"],
    ENT_QUOTES,
    "UTF-8"
);

// CSRF protection
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

// Handle Accept / Reject
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $idea_id = filter_input(
        INPUT_POST,
        "idea_id",
        FILTER_VALIDATE_INT
    );

    $action = $_POST["action"] ?? "";

    $csrfToken = $_POST["csrf_token"] ?? "";

    if (
        !hash_equals($_SESSION["csrf_token"], $csrfToken) ||
        !$idea_id ||
        !in_array($action, ["approve", "reject"], true)
    ) {
        header("Location: ideas.php?result=error");
        exit;
    }

    // Accept idea
    if ($action === "approve") {

        $sql = "UPDATE ideas
                SET status = 'approved',
                    published_at = NOW(),
                    rejection_reason = NULL,
                    updated_at = NOW()
                WHERE id = ?
                AND status = 'pending'";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([$idea_id]);

        if ($stmt->rowCount() > 0) {
            header("Location: ideas.php?result=approved");
        } else {
            header("Location: ideas.php?result=unchanged");
        }

        exit;
    }

    // Reject idea
    if ($action === "reject") {

        $reason = trim($_POST["rejection_reason"] ?? "");

        if ($reason === "") {
            header("Location: ideas.php?result=missing_reason");
            exit;
        }

        if (mb_strlen($reason, "UTF-8") > 1000) {
            header("Location: ideas.php?result=long_reason");
            exit;
        }

        $sql = "UPDATE ideas
                SET status = 'rejected',
                    rejection_reason = ?,
                    published_at = NULL,
                    updated_at = NOW()
                WHERE id = ?
                AND status = 'pending'";

        $stmt = $pdo->prepare($sql);

        $stmt->execute([
            $reason,
            $idea_id
        ]);

        if ($stmt->rowCount() > 0) {
            header("Location: ideas.php?result=rejected");
        } else {
            header("Location: ideas.php?result=unchanged");
        }

        exit;
    }
}

// Messages
$message = "";
$messageType = "";

$result = $_GET["result"] ?? "";

if ($result === "approved") {
    $message = "Idea approved and published successfully!";
    $messageType = "success";

} elseif ($result === "rejected") {
    $message = "Idea rejected successfully. The reason has been saved.";
    $messageType = "success";

} elseif ($result === "missing_reason") {
    $message = "Please enter a reason before rejecting the idea.";
    $messageType = "error";

} elseif ($result === "long_reason") {
    $message = "The rejection reason must not exceed 1000 characters.";
    $messageType = "error";

} elseif ($result === "unchanged") {
    $message = "This idea has already been reviewed or does not exist.";
    $messageType = "error";

} elseif ($result === "error") {
    $message = "Invalid request. Please try again.";
    $messageType = "error";
}

// Get ideas and their owners
$sql = "SELECT
            ideas.id,
            ideas.title,
            ideas.description,
            ideas.category,
            ideas.status,
            ideas.rejection_reason,
            ideas.created_at,
            users.username
        FROM ideas
        LEFT JOIN users ON ideas.user_id = users.id
        ORDER BY
            CASE WHEN ideas.status = 'pending' THEN 0 ELSE 1 END,
            ideas.created_at DESC";

$stmt = $pdo->query($sql);
$ideas = $stmt->fetchAll(PDO::FETCH_ASSOC);

$pendingIdeas = 0;

foreach ($ideas as $idea) {
    if ($idea["status"] === "pending") {
        $pendingIdeas++;
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Manage Ideas | IdeaHub</title>

    <link rel="stylesheet" href="../css/dashboard.css">

    <style>

        .table-wrap {
            overflow-x: auto;
        }

        .idea-description {
            max-width: 250px;
            min-width: 180px;
            overflow-wrap: anywhere;
            color: #aab2c8;
            font-size: 13px;
        }

        .actions {
            display: flex;
            flex-direction: column;
            gap: 10px;
            min-width: 190px;
        }

        .actions form {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .action-btn {
            border: none;
            padding: 9px 13px;
            border-radius: 6px;
            cursor: pointer;
            color: white;
            font-weight: bold;
        }

        .accept-btn {
            background: #23875b;
        }

        .accept-btn:hover {
            background: #196b47;
        }

        .reject-btn {
            background: #b83e50;
        }

        .reject-btn:hover {
            background: #922e3d;
        }

        .reason-input {
            width: 100%;
            min-height: 75px;
            padding: 10px;
            border: 1px solid #394563;
            border-radius: 7px;
            background: #0d1324;
            color: white;
            resize: vertical;
            font-size: 13px;
        }

        .reason-input:focus {
            outline: none;
            border-color: #8b7cff;
        }

        .status.rejected {
            background: #48252d;
            color: #ff8998;
        }

        .status.approved {
            background: #194a37;
            color: #7be0ac;
        }

        .message {
            padding: 13px;
            border-radius: 8px;
            margin: 20px 0;
        }

        .message.success {
            background: #194a37;
            color: #7be0ac;
        }

        .message.error {
            background: #48252d;
            color: #ff8998;
        }

        .reason-display {
            color: #ff8998;
            font-size: 13px;
            max-width: 200px;
            overflow-wrap: anywhere;
        }

        .empty-message {
            text-align: center;
            padding: 30px;
            color: #aab2c8;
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

            <a class="active" href="ideas.php">Ideas</a>

            <a href="settings.php">Settings</a>

        </nav>

        <a class="nav logout" href="../logout.php">
            ↪ Logout
        </a>

    </aside>

    <main class="main">

        <header class="topbar">

            <h1>Manage Ideas</h1>

            <span class="muted">
                Welcome back, <?= $adminName ?>
            </span>

        </header>

        <section class="panel">

            <h2>Submitted Ideas</h2>

            <p class="muted" style="margin: 15px 0;">

                Total ideas: <?= count($ideas) ?>

                |

                Waiting review: <?= $pendingIdeas ?>

            </p>

            <?php if ($message !== ""): ?>

                <div class="message <?= $messageType ?>">
                    <?= htmlspecialchars($message) ?>
                </div>

            <?php endif; ?>

            <div class="table-wrap">

                <table>

                    <tr>
                        <th>Title</th>
                        <th>Owner</th>
                        <th>Category</th>
                        <th>Description</th>
                        <th>Status</th>
                        <th>Rejection Reason</th>
                        <th>Actions</th>
                    </tr>

                    <?php if (empty($ideas)): ?>

                        <tr>
                            <td colspan="7" class="empty-message">
                                No ideas submitted yet.
                            </td>
                        </tr>

                    <?php else: ?>

                        <?php foreach ($ideas as $idea): ?>

                            <tr>

                                <td>
                                    <?= htmlspecialchars($idea["title"]) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($idea["username"] ?? "Unknown") ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($idea["category"]) ?>
                                </td>

                                <td class="idea-description">
                                    <?= htmlspecialchars($idea["description"]) ?>
                                </td>

                                <td>

                                    <span class="status <?= htmlspecialchars($idea["status"]) ?>">
                                        <?= htmlspecialchars(ucfirst($idea["status"])) ?>
                                    </span>

                                </td>

                                <td class="reason-display">

                                    <?php if (!empty($idea["rejection_reason"])): ?>

                                        <?= nl2br(htmlspecialchars($idea["rejection_reason"])) ?>

                                    <?php else: ?>

                                        -

                                    <?php endif; ?>

                                </td>

                                <td>

                                    <?php if ($idea["status"] === "pending"): ?>

                                        <div class="actions">

                                            <!-- Accept Form -->

                                            <form method="POST" action="ideas.php">

                                                <input
                                                    type="hidden"
                                                    name="idea_id"
                                                    value="<?= (int)$idea["id"] ?>"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="csrf_token"
                                                    value="<?= htmlspecialchars($_SESSION["csrf_token"]) ?>"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="action"
                                                    value="approve"
                                                >

                                                <button
                                                    type="submit"
                                                    class="action-btn accept-btn"
                                                >
                                                    Accept
                                                </button>

                                            </form>

                                            <!-- Reject Form -->

                                            <form
                                                method="POST"
                                                action="ideas.php"
                                                onsubmit="return confirm('Are you sure you want to reject this idea?');"
                                            >

                                                <input
                                                    type="hidden"
                                                    name="idea_id"
                                                    value="<?= (int)$idea["id"] ?>"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="csrf_token"
                                                    value="<?= htmlspecialchars($_SESSION["csrf_token"]) ?>"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="action"
                                                    value="reject"
                                                >

                                                <textarea
                                                    name="rejection_reason"
                                                    class="reason-input"
                                                    placeholder="Write the reason for rejection..."
                                                    maxlength="1000"
                                                    required
                                                ></textarea>

                                                <button
                                                    type="submit"
                                                    class="action-btn reject-btn"
                                                >
                                                    Reject
                                                </button>

                                            </form>

                                        </div>

                                    <?php else: ?>

                                        <span class="muted">
                                            Reviewed
                                        </span>

                                    <?php endif; ?>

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


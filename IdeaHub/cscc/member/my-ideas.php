
<?php
session_start();

// Protect the page
if (
    !isset($_SESSION["user_id"]) ||
    !isset($_SESSION["role"]) ||
    $_SESSION["role"] !== "member"
) {
    header("Location: ../login.html");
    exit;
}

require_once __DIR__ . "/../config/database.php";

// Get current user information
$user_id = $_SESSION["user_id"];

$userStmt = $pdo->prepare("
    SELECT username, avatar_url
    FROM users
    WHERE id = ?
");

$userStmt->execute([$user_id]);
$user = $userStmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    die("User not found.");
}

$username = htmlspecialchars(
    $user["username"],
    ENT_QUOTES,
    "UTF-8"
);

$avatar = $user["avatar_url"];

// Get ideas belonging to the logged-in member
$sql = "SELECT
            id,
            title,
            description,
            category,
            status,
            rejection_reason,
            created_at,
            published_at
        FROM ideas
        WHERE user_id = ?
        ORDER BY created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute([$user_id]);

$ideas = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Count ideas by status
$totalIdeas = count($ideas);

$pendingCount = 0;
$approvedCount = 0;
$rejectedCount = 0;

foreach ($ideas as $idea) {

    if ($idea["status"] === "pending") {
        $pendingCount++;

    } elseif ($idea["status"] === "approved") {
        $approvedCount++;

    } elseif ($idea["status"] === "rejected") {
        $rejectedCount++;
    }
}

// Resubmission success message
$resubmitted = isset($_GET["resubmitted"]) &&
               $_GET["resubmitted"] === "1";
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Ideas - IdeaHub</title>

    <style>

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            background: #0d1324;
            color: #ffffff;
            min-height: 100vh;
            display: flex;
        }

        /* Sidebar */

        .sidebar {
            width: 240px;
            background: #151c30;
            padding: 30px 20px;
            min-height: 100vh;
            flex-shrink: 0;
        }

        .logo {
            color: #8b7cff;
            font-size: 25px;
            font-weight: bold;
            margin-bottom: 45px;
            text-align: center;
        }

        .sidebar nav {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .sidebar a {
            display: block;
            color: #aab2c8;
            text-decoration: none;
            padding: 14px;
            border-radius: 8px;
            transition: 0.3s;
        }

        .sidebar a:hover,
        .sidebar a.active {
            background: #293451;
            color: white;
        }

        .sidebar .logout {
            margin-top: 40px;
            color: #ff7777;
        }

        /* Main Content */

        .main-content {
            flex: 1;
            padding: 40px;
            min-width: 0;
        }

        /* Header */

        .header {
            margin-bottom: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
        }

        .header h1 {
            font-size: 30px;
            margin-bottom: 10px;
        }

        .header p {
            color: #aab2c8;
            line-height: 1.5;
        }

        /* User Profile */

        .user-profile {
            display: flex;
            align-items: center;
            gap: 12px;
            background: #151c30;
            border: 1px solid #293451;
            padding: 9px 16px 9px 9px;
            border-radius: 50px;
            flex-shrink: 0;
        }

        .user-avatar {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            background: #292448;
            color: #a99aff;
            display: flex;
            justify-content: center;
            align-items: center;
            font-size: 19px;
            font-weight: bold;
            overflow: hidden;
            flex-shrink: 0;
        }

        .user-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            border-radius: 50%;
        }

        .user-name {
            color: #ffffff;
            font-size: 14px;
            font-weight: bold;
        }

        .user-role {
            color: #9ca3b8;
            font-size: 12px;
            margin-top: 4px;
        }

        .profile-link {
            text-decoration: none;
        }

        /* Ideas Container */

        .ideas-container {
            background: #151c30;
            border: 1px solid #293451;
            border-radius: 15px;
            padding: 30px;
        }

        .ideas-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            margin-bottom: 25px;
        }

        .ideas-header h2 {
            font-size: 21px;
        }

        .count {
            color: #aab2c8;
            margin-top: 8px;
            font-size: 14px;
        }

        .add-btn {
            background: #7565e8;
            color: white;
            text-decoration: none;
            padding: 12px 18px;
            border-radius: 8px;
            font-weight: bold;
            display: inline-block;
            transition: 0.3s;
        }

        .add-btn:hover {
            background: #6252d2;
        }

        /* Statistics */

        .stats {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 15px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: #0d1324;
            border: 1px solid #293451;
            padding: 18px;
            border-radius: 10px;
        }

        .stat-card p {
            color: #aab2c8;
            font-size: 13px;
            margin-bottom: 10px;
        }

        .stat-card h3 {
            font-size: 25px;
        }

        .pending-number {
            color: #ffd36a;
        }

        .approved-number {
            color: #6ee7ad;
        }

        .rejected-number {
            color: #ff8998;
        }

        /* Success Message */

        .success-notice {
            background: #173d31;
            color: #6ee7ad;
            border: 1px solid #28634b;
            padding: 15px;
            border-radius: 9px;
            margin-bottom: 25px;
            line-height: 1.6;
        }

        /* Empty State */

        .empty-state {
            text-align: center;
            padding: 65px 20px;
            border: 1px dashed #394563;
            border-radius: 12px;
        }

        .empty-state h3 {
            font-size: 21px;
            margin-bottom: 12px;
        }

        .empty-state p {
            color: #aab2c8;
            margin-bottom: 25px;
            line-height: 1.6;
        }

        /* Idea Card */

        .idea-card {
            background: #0d1324;
            border: 1px solid #293451;
            border-radius: 12px;
            padding: 22px;
            margin-bottom: 18px;
        }

        .idea-card:last-child {
            margin-bottom: 0;
        }

        .idea-card h3 {
            font-size: 20px;
            margin-bottom: 12px;
        }

        .idea-description {
            color: #aab2c8;
            line-height: 1.6;
            margin-bottom: 18px;
            overflow-wrap: anywhere;
        }

        .idea-info {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            align-items: center;
            color: #aab2c8;
            font-size: 13px;
        }

        /* Status */

        .status {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            text-transform: capitalize;
            display: inline-block;
        }

        .pending {
            background: #493c20;
            color: #ffd36a;
        }

        .approved {
            background: #173d31;
            color: #6ee7ad;
        }

        .rejected {
            background: #48252d;
            color: #ff8998;
        }

        /* Status Information */

        .status-message {
            margin-top: 18px;
            padding: 13px 15px;
            border-radius: 8px;
            font-size: 13px;
            line-height: 1.6;
        }

        .pending-message {
            background: #302a1c;
            color: #ffd36a;
            border-left: 3px solid #ffd36a;
        }

        .approved-message {
            background: #173d31;
            color: #6ee7ad;
            border-left: 3px solid #6ee7ad;
        }

        .rejected-message {
            background: #48252d;
            color: #ff8998;
            border-left: 3px solid #ff8998;
        }

        .rejection-reason {
            margin-top: 8px;
            color: #ffb2bc;
            overflow-wrap: anywhere;
        }

        /* Explore Link */

        .explore-link {
            display: inline-block;
            margin-top: 10px;
            color: #a99aff;
            text-decoration: none;
            font-weight: bold;
        }

        .explore-link:hover {
            text-decoration: underline;
        }

        /* Edit & Resubmit Button */

        .edit-btn {
            display: inline-block;
            margin-top: 12px;
            background: #7565e8;
            color: white;
            padding: 11px 16px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: bold;
            font-size: 13px;
            transition: 0.3s;
        }

        .edit-btn:hover {
            background: #6252d2;
        }

        /* Responsive */

        @media (max-width: 900px) {

            .stats {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 700px) {

            body {
                flex-direction: column;
            }

            .sidebar {
                width: 100%;
                min-height: auto;
            }

            .logo {
                margin-bottom: 20px;
            }

            .main-content {
                padding: 22px;
            }

            .header {
                align-items: flex-start;
                flex-direction: column;
            }

            .ideas-header {
                align-items: flex-start;
                flex-direction: column;
            }

            .ideas-container {
                padding: 20px;
            }

            .stats {
                grid-template-columns: 1fr;
            }
        }

    </style>

</head>

<body>

    <!-- Sidebar -->

    <aside class="sidebar">

        <div class="logo">IdeaHub</div>

        <nav>

            <a href="dashboard.php">
                Dashboard
            </a>

            <a href="my-ideas.php" class="active">
                My Ideas
            </a>

            <a href="add-idea.php">
                Add New Idea
            </a>

            <a href="profile.php">
                My Profile
            </a>

            <a href="../logout.php" class="logout">
                Logout
            </a>

        </nav>

    </aside>

    <!-- Main Content -->

    <main class="main-content">

        <header class="header">

            <div>

                <h1>My Ideas</h1>

                <p>
                    Welcome, <?= $username ?>!
                    Manage your submitted ideas here.
                </p>

            </div>

            <!-- User Profile -->

            <a href="profile.php" class="profile-link">

                <div class="user-profile">

                    <div class="user-avatar">

                        <?php if (!empty($avatar)): ?>

                            <img
                                src="<?= htmlspecialchars($avatar, ENT_QUOTES, "UTF-8") ?>"
                                alt="Profile Picture"
                            >

                        <?php else: ?>

                            <?= strtoupper(substr($user["username"], 0, 1)) ?>

                        <?php endif; ?>

                    </div>

                    <div>

                        <div class="user-name">
                            <?= $username ?>
                        </div>

                        <div class="user-role">
                            Member
                        </div>

                    </div>

                </div>

            </a>

        </header>

        <section class="ideas-container">

            <div class="ideas-header">

                <div>

                    <h2>Your Submitted Ideas</h2>

                    <p class="count">
                        Total Ideas: <?= $totalIdeas ?>
                    </p>

                </div>

                <a href="add-idea.php" class="add-btn">
                    + Add New Idea
                </a>

            </div>

            <!-- Ideas Statistics -->

            <div class="stats">

                <div class="stat-card">

                    <p>Pending Ideas</p>

                    <h3 class="pending-number">
                        <?= $pendingCount ?>
                    </h3>

                </div>

                <div class="stat-card">

                    <p>Approved Ideas</p>

                    <h3 class="approved-number">
                        <?= $approvedCount ?>
                    </h3>

                </div>

                <div class="stat-card">

                    <p>Rejected Ideas</p>

                    <h3 class="rejected-number">
                        <?= $rejectedCount ?>
                    </h3>

                </div>

            </div>

            <!-- Resubmission Success Message -->

            <?php if ($resubmitted): ?>

                <div class="success-notice">

                    Your idea has been updated and resubmitted successfully.
                    It is now waiting for admin review.

                </div>

            <?php endif; ?>

            <!-- Ideas List -->

            <?php if ($totalIdeas === 0): ?>

                <div class="empty-state">

                    <h3>No ideas yet</h3>

                    <p>
                        You haven't shared any ideas yet.
                        Start by submitting your first idea!
                    </p>

                    <a href="add-idea.php" class="add-btn">
                        Share Your First Idea
                    </a>

                </div>

            <?php else: ?>

                <?php foreach ($ideas as $idea): ?>

                    <?php

                    $status = $idea["status"];

                    $allowedStatuses = [
                        "pending",
                        "approved",
                        "rejected"
                    ];

                    if (!in_array($status, $allowedStatuses, true)) {
                        $status = "pending";
                    }

                    ?>

                    <article class="idea-card">

                        <h3>
                            <?= htmlspecialchars(
                                $idea["title"],
                                ENT_QUOTES,
                                "UTF-8"
                            ) ?>
                        </h3>

                        <p class="idea-description">

                            <?= nl2br(
                                htmlspecialchars(
                                    $idea["description"],
                                    ENT_QUOTES,
                                    "UTF-8"
                                )
                            ) ?>

                        </p>

                        <div class="idea-info">

                            <span>
                                Category:
                                <?= htmlspecialchars(
                                    $idea["category"],
                                    ENT_QUOTES,
                                    "UTF-8"
                                ) ?>
                            </span>

                            <span>
                                Submitted:
                                <?= date(
                                    "d/m/Y",
                                    strtotime($idea["created_at"])
                                ) ?>
                            </span>

                            <span class="status <?= $status ?>">
                                <?= htmlspecialchars(
                                    ucfirst($status),
                                    ENT_QUOTES,
                                    "UTF-8"
                                ) ?>
                            </span>

                        </div>

                        <!-- Pending Information -->

                        <?php if ($status === "pending"): ?>

                            <div class="status-message pending-message">

                                Your idea has been submitted successfully
                                and is waiting for admin review.

                            </div>

                        <!-- Approved Information -->

                        <?php elseif ($status === "approved"): ?>

                            <div class="status-message approved-message">

                                Congratulations! Your idea has been approved
                                and published successfully.

                                <?php if (!empty($idea["published_at"])): ?>

                                    <p>
                                        Published on:

                                        <?= date(
                                            "d/m/Y",
                                            strtotime($idea["published_at"])
                                        ) ?>
                                    </p>

                                <?php endif; ?>

                                <a
                                    href="../explore-ideas.php"
                                    class="explore-link"
                                >
                                    View Published Ideas →
                                </a>

                            </div>

                        <!-- Rejected Information -->

                        <?php elseif ($status === "rejected"): ?>

                            <div class="status-message rejected-message">

                                Unfortunately, your idea was not approved.

                                <?php if (!empty($idea["rejection_reason"])): ?>

                                    <p class="rejection-reason">

                                        Reason:

                                        <?= htmlspecialchars(
                                            $idea["rejection_reason"],
                                            ENT_QUOTES,
                                            "UTF-8"
                                        ) ?>

                                    </p>

                                <?php endif; ?>

                            </div>

                            <!-- Edit & Resubmit Button -->

                            <a
                                href="edit-idea.php?id=<?= (int)$idea["id"] ?>"
                                class="edit-btn"
                            >
                                Edit & Resubmit
                            </a>

                        <?php endif; ?>

                    </article>

                <?php endforeach; ?>

            <?php endif; ?>

        </section>

    </main>

</body>
</html>

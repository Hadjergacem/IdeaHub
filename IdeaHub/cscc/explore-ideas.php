<?php
session_start();

require_once __DIR__ . "/config/database.php";

// Current user
$userId = (int)($_SESSION["user_id"] ?? 0);
$role = $_SESSION["role"] ?? "";

$isMember = $userId > 0 && $role === "member";
$isAdmin = $userId > 0 && $role === "admin";

// Both members and admins can interact
$canInteract = $isMember || $isAdmin;

// CSRF token
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION["csrf_token"];

// Safe output
function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

// Get approved ideas and reaction counts
$sql = "SELECT
            i.id,
            i.title,
            i.description,
            i.category,
            i.published_at,
            i.created_at,
            u.username,

            (SELECT COUNT(*)
             FROM idea_reactions r
             WHERE r.idea_id = i.id
             AND r.reaction = 'like') AS likes,

            (SELECT COUNT(*)
             FROM idea_reactions r
             WHERE r.idea_id = i.id
             AND r.reaction = 'dislike') AS dislikes,

            COALESCE(
                (SELECT r.reaction
                 FROM idea_reactions r
                 WHERE r.idea_id = i.id
                 AND r.user_id = :user_id),
                ''
            ) AS my_reaction,

            (SELECT COUNT(*)
             FROM idea_comments c
             WHERE c.idea_id = i.id) AS comments_count

        FROM ideas i
        LEFT JOIN users u ON i.user_id = u.id
        WHERE i.status = 'approved'
        ORDER BY COALESCE(i.published_at, i.created_at) DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute(["user_id" => $userId]);
$ideas = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get comments belonging to approved ideas
$commentSql = "SELECT
                    c.id,
                    c.idea_id,
                    c.user_id,
                    c.comment,
                    c.created_at,
                    u.username
               FROM idea_comments c
               INNER JOIN ideas i ON c.idea_id = i.id
               LEFT JOIN users u ON c.user_id = u.id
               WHERE i.status = 'approved'
               ORDER BY c.created_at DESC";

$commentStmt = $pdo->query($commentSql);
$allComments = $commentStmt->fetchAll(PDO::FETCH_ASSOC);

// Group comments by idea
$commentsByIdea = [];

foreach ($allComments as $comment) {
    $commentsByIdea[$comment["idea_id"]][] = $comment;
}

$totalIdeas = count($ideas);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Explore Ideas | IdeaHub</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            background: #0d1324;
            color: #fff;
            min-height: 100vh;
        }

        header {
            background: #151c30;
            padding: 20px 7%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid #293451;
        }

        .logo {
            color: #8b7cff;
            font-size: 27px;
            font-weight: bold;
        }

        nav {
            display: flex;
            gap: 22px;
            flex-wrap: wrap;
        }

        nav a {
            color: #aab2c8;
            text-decoration: none;
            font-size: 14px;
        }

        nav a:hover {
            color: #fff;
        }

        .hero {
            text-align: center;
            padding: 65px 20px 45px;
        }

        .hero h1 {
            font-size: 36px;
            margin-bottom: 15px;
        }

        .hero h1 span {
            color: #8b7cff;
        }

        .hero p {
            color: #aab2c8;
            line-height: 1.7;
        }

        .ideas-section {
            width: 86%;
            max-width: 1200px;
            margin: 0 auto 60px;
        }

        .section-heading {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
        }

        .section-heading p {
            color: #aab2c8;
            font-size: 14px;
        }

        .ideas-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 24px;
        }

        .idea-card {
            background: #151c30;
            border: 1px solid #293451;
            border-radius: 16px;
            padding: 25px;
            transition: 0.3s;
        }

        .idea-card:hover {
            border-color: #8b7cff;
            transform: translateY(-3px);
        }

        .category {
            display: inline-block;
            background: #30295a;
            color: #b6aaff;
            padding: 7px 12px;
            border-radius: 20px;
            font-size: 12px;
            margin-bottom: 17px;
        }

        .idea-card h2 {
            font-size: 21px;
            margin-bottom: 13px;
        }

        .description {
            color: #aab2c8;
            line-height: 1.7;
            font-size: 14px;
            overflow-wrap: anywhere;
            margin-bottom: 20px;
        }

        .idea-footer {
            border-top: 1px solid #293451;
            border-bottom: 1px solid #293451;
            padding: 14px 0;
            display: flex;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 10px;
            color: #8993ad;
            font-size: 12px;
        }

        /* Reaction buttons */
        .reaction-section {
            display: flex;
            gap: 12px;
            margin: 20px 0;
            flex-wrap: wrap;
        }

        .reaction-form {
            display: inline-block;
        }

        .reaction-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: #202a42;
            border: 1px solid #34415f;
            color: #c3cbe0;
            padding: 11px 18px;
            border-radius: 30px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            transition: 0.25s ease;
        }

        .reaction-btn:hover {
            transform: translateY(-2px);
        }

        .like-btn:hover,
        .like-btn.active {
            background: #173b32;
            border-color: #34d399;
            color: #6ee7b7;
        }

        .dislike-btn:hover,
        .dislike-btn.active {
            background: #42232d;
            border-color: #fb7185;
            color: #fda4af;
        }

        .guest-count {
            cursor: default;
        }

        /* Comments */
        .comments-section {
            border-top: 1px solid #293451;
            padding-top: 18px;
            margin-top: 12px;
        }

        .comments-title {
            font-size: 15px;
            margin-bottom: 16px;
        }

        .comment {
            background: #10182b;
            padding: 13px;
            border-radius: 10px;
            margin-bottom: 10px;
        }

        .comment-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            margin-bottom: 8px;
            flex-wrap: wrap;
        }

        .comment-author {
            color: #b6aaff;
            font-size: 13px;
            font-weight: bold;
        }

        .comment-date {
            color: #8993ad;
            font-size: 11px;
        }

        .comment-text {
            color: #d1d5e2;
            font-size: 13px;
            line-height: 1.6;
            overflow-wrap: anywhere;
        }

        .delete-form {
            margin-top: 10px;
            text-align: right;
        }

        .delete-btn {
            background: none;
            border: none;
            color: #fb7185;
            cursor: pointer;
            font-size: 12px;
        }

        .delete-btn:hover {
            text-decoration: underline;
        }

        .comment-form {
            margin-top: 16px;
        }

        .comment-form textarea {
            width: 100%;
            min-height: 75px;
            resize: vertical;
            background: #0e1528;
            border: 1px solid #34415f;
            border-radius: 9px;
            padding: 12px;
            color: #fff;
            outline: none;
            font-size: 13px;
        }

        .comment-form textarea:focus {
            border-color: #8b7cff;
        }

        .comment-submit {
            margin-top: 10px;
            background: #7565e8;
            color: #fff;
            border: none;
            padding: 10px 18px;
            border-radius: 8px;
            cursor: pointer;
        }

        .comment-submit:hover {
            background: #8b7cff;
        }

        .login-message {
            color: #aab2c8;
            font-size: 13px;
            margin-top: 14px;
        }

        .login-message a {
            color: #a99cff;
            text-decoration: none;
        }

        .empty-state {
            background: #151c30;
            border: 1px solid #293451;
            border-radius: 14px;
            padding: 45px 20px;
            text-align: center;
            grid-column: 1 / -1;
        }

        .empty-state p {
            color: #aab2c8;
            margin-top: 12px;
        }

        footer {
            text-align: center;
            color: #8993ad;
            padding: 25px;
            border-top: 1px solid #293451;
            font-size: 13px;
        }

        @media (max-width: 750px) {
            .ideas-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 600px) {
            header {
                flex-direction: column;
                gap: 20px;
            }

            nav {
                justify-content: center;
            }

            .hero h1 {
                font-size: 28px;
            }

            .ideas-section {
                width: 90%;
            }

            .section-heading {
                align-items: flex-start;
                flex-direction: column;
                gap: 10px;
            }
        }
    </style>
</head>

<body>

<header>
    <div class="logo">IdeaHub</div>

    <nav>
        <a href="index.html">Home</a>
        <a href="explore-ideas.php">Explore Ideas</a>

        <?php if ($isMember): ?>
            <a href="member/dashboard.php">Dashboard</a>
            <a href="member/my-ideas.php">My Ideas</a>
            <a href="member/profile.php">My Profile</a>
            <a href="logout.php">Logout</a>

        <?php elseif ($isAdmin): ?>
            <a href="admin/dashboard.php">Admin Dashboard</a>
            <a href="logout.php">Logout</a>

        <?php else: ?>
            <a href="login.html">Login</a>
            <a href="signup.html">Sign Up</a>
        <?php endif; ?>
    </nav>
</header>

<section class="hero">
    <h1>Explore <span>Ideas</span></h1>
    <p>
        Discover creative ideas shared by our community.
        <br>
        Like, discuss and share your thoughts!
    </p>
</section>

<main class="ideas-section">

    <div class="section-heading">
        <h2>Published Ideas</h2>
        <p>
            <?= $totalIdeas ?>
            <?= $totalIdeas === 1 ? "idea" : "ideas" ?>
        </p>
    </div>

    <div class="ideas-grid">

        <?php if (empty($ideas)): ?>

            <div class="empty-state">
                <h2>No published ideas yet</h2>
                <p>There are no approved ideas at the moment. Come back later!</p>
            </div>

        <?php else: ?>

            <?php foreach ($ideas as $idea): ?>

                <article class="idea-card" id="idea-<?= (int)$idea["id"] ?>">

                    <span class="category"><?= e($idea["category"]) ?></span>

                    <h2><?= e($idea["title"]) ?></h2>

                    <p class="description">
                        <?= nl2br(e($idea["description"])) ?>
                    </p>

                    <div class="idea-footer">
                        <span>By: <?= e($idea["username"] ?? "Unknown") ?></span>

                        <span>
                            <?php
                            $date = $idea["published_at"] ?: $idea["created_at"];
                            echo e(date("M d, Y", strtotime($date)));
                            ?>
                        </span>
                    </div>

                    <!-- LIKE AND DISLIKE -->
                    <div class="reaction-section">

                        <?php if ($canInteract): ?>

                            <form action="like-dislike.php" method="POST" class="reaction-form">
                                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                <input type="hidden" name="idea_id" value="<?= (int)$idea["id"] ?>">
                                <input type="hidden" name="reaction" value="like">

                                <button type="submit"
                                    class="reaction-btn like-btn <?= $idea["my_reaction"] === "like" ? "active" : "" ?>">
                                    <span>👍</span>
                                    <span>Like</span>
                                    <span><?= (int)$idea["likes"] ?></span>
                                </button>
                            </form>

                            <form action="like-dislike.php" method="POST" class="reaction-form">
                                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                <input type="hidden" name="idea_id" value="<?= (int)$idea["id"] ?>">
                                <input type="hidden" name="reaction" value="dislike">

                                <button type="submit"
                                    class="reaction-btn dislike-btn <?= $idea["my_reaction"] === "dislike" ? "active" : "" ?>">
                                    <span>👎</span>
                                    <span>Dislike</span>
                                    <span><?= (int)$idea["dislikes"] ?></span>
                                </button>
                            </form>

                        <?php else: ?>

                            <span class="reaction-btn guest-count">
                                👍 <?= (int)$idea["likes"] ?>
                            </span>

                            <span class="reaction-btn guest-count">
                                👎 <?= (int)$idea["dislikes"] ?>
                            </span>

                        <?php endif; ?>

                    </div>

                    <!-- COMMENTS -->
                    <div class="comments-section">

                        <h3 class="comments-title">
                            💬 Comments (<?= (int)$idea["comments_count"] ?>)
                        </h3>

                        <?php
                        $ideaComments = $commentsByIdea[$idea["id"]] ?? [];
                        ?>

                        <?php if (empty($ideaComments)): ?>

                            <p class="login-message">No comments yet. Be the first to comment!</p>

                        <?php else: ?>

                            <?php foreach ($ideaComments as $comment): ?>

                                <div class="comment">

                                    <div class="comment-header">
                                        <span class="comment-author">
                                            <?= e($comment["username"] ?? "Unknown") ?>
                                        </span>

                                        <span class="comment-date">
                                            <?= e(date("M d, Y H:i", strtotime($comment["created_at"]))) ?>
                                        </span>
                                    </div>

                                    <p class="comment-text">
                                        <?= nl2br(e($comment["comment"])) ?>
                                    </p>

                                    <?php
                                    $canDelete = $isAdmin ||
                                        ($isMember && $userId === (int)$comment["user_id"]);
                                    ?>

                                    <?php if ($canDelete): ?>

                                        <form action="delete-comment.php"
                                            method="POST"
                                            class="delete-form"
                                            onsubmit="return confirm('Delete this comment?');">

                                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                            <input type="hidden" name="comment_id" value="<?= (int)$comment["id"] ?>">

                                            <button type="submit" class="delete-btn">
                                                Delete comment
                                            </button>
                                        </form>

                                    <?php endif; ?>

                                </div>

                            <?php endforeach; ?>

                        <?php endif; ?>

                        <!-- ADD COMMENT -->
                        <?php if ($canInteract): ?>

                            <form action="add-comment.php" method="POST" class="comment-form">

                                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                <input type="hidden" name="idea_id" value="<?= (int)$idea["id"] ?>">

                                <textarea
                                    name="comment"
                                    placeholder="Write your comment..."
                                    maxlength="2000"
                                    required
                                ></textarea>

                                <button type="submit" class="comment-submit">
                                    Post Comment
                                </button>

                            </form>

                        <?php else: ?>

                            <p class="login-message">
                                <a href="login.html">Login</a>
                                to like, dislike and comment.
                            </p>

                        <?php endif; ?>

                    </div>

                </article>

            <?php endforeach; ?>

        <?php endif; ?>

    </div>
</main>

<footer>
    <?= date("Y") ?> IdeaHub. All rights reserved.
</footer>

</body>
</html>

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

$user_id = (int) $_SESSION["user_id"];

// Get idea ID
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $idea_id = filter_var(
        $_POST["idea_id"] ?? null,
        FILTER_VALIDATE_INT
    );
} else {
    $idea_id = filter_var(
        $_GET["id"] ?? null,
        FILTER_VALIDATE_INT
    );
}

if (!$idea_id) {
    exit("Invalid idea ID. Please return to My Ideas.");
}

// Get the idea belonging to the logged-in member
$stmt = $pdo->prepare("
    SELECT id, title, description, category, status, rejection_reason
    FROM ideas
    WHERE id = ? AND user_id = ?
");

$stmt->execute([$idea_id, $user_id]);

$idea = $stmt->fetch(PDO::FETCH_ASSOC);

// Check whether the idea exists
if (!$idea) {
    http_response_code(404);
    exit("Idea not found or this idea does not belong to your account.");
}

// Only rejected ideas can be edited
if ($idea["status"] !== "rejected") {
    exit(
        "This idea cannot be edited because its status is not rejected. "
        . '<a href="my-ideas.php">Return to My Ideas</a>'
    );
}

// Create CSRF token
if (empty($_SESSION["edit_idea_token"])) {
    $_SESSION["edit_idea_token"] = bin2hex(random_bytes(32));
}

$error = "";

// Default values
$title = $idea["title"];
$description = $idea["description"];
$category = $idea["category"];

// Available categories
$categories = [
    "Technology",
    "Education",
    "Environment",
    "Health",
    "Business",
    "Other"
];

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $title = trim($_POST["title"] ?? "");
    $description = trim($_POST["description"] ?? "");
    $category = trim($_POST["category"] ?? "");

    $csrfToken = $_POST["csrf_token"] ?? "";

    // Verify CSRF token
    if (
        !is_string($csrfToken) ||
        !hash_equals($_SESSION["edit_idea_token"], $csrfToken)
    ) {

        $error = "Invalid request. Please refresh the page.";

    } elseif (
        $title === "" ||
        $description === "" ||
        $category === ""
    ) {

        $error = "Please fill in all fields.";

    } elseif (strlen($title) > 150) {

        $error = "Title must not exceed 150 characters.";

    } elseif (!in_array($category, $categories, true)) {

        $error = "Please select a valid category.";

    } else {

        try {

            // Update the rejected idea and send it for review again
            $sql = "UPDATE ideas
                    SET title = ?,
                        description = ?,
                        category = ?,
                        status = 'pending',
                        rejection_reason = NULL,
                        published_at = NULL,
                        updated_at = NOW()
                    WHERE id = ?
                    AND user_id = ?
                    AND status = 'rejected'";

            $updateStmt = $pdo->prepare($sql);

            $updateStmt->execute([
                $title,
                $description,
                $category,
                $idea_id,
                $user_id
            ]);

            if ($updateStmt->rowCount() === 1) {

                unset($_SESSION["edit_idea_token"]);

                header("Location: my-ideas.php?resubmitted=1");
                exit;

            } else {

                $error = "The idea could not be updated. Please try again.";

            }

        } catch (PDOException $e) {

            $error = "A database error occurred. Please try again.";

        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Edit Idea | IdeaHub</title>

    <style>

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            background: #0d1324;
            color: white;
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

        .header {
            margin-bottom: 30px;
        }

        .header h1 {
            font-size: 30px;
            margin-bottom: 10px;
        }

        .header p {
            color: #aab2c8;
            line-height: 1.6;
        }

        /* Form */

        .form-container {
            max-width: 800px;
            background: #151c30;
            border: 1px solid #293451;
            border-radius: 15px;
            padding: 30px;
        }

        .form-heading {
            margin-bottom: 25px;
        }

        .form-heading h2 {
            margin-bottom: 10px;
        }

        .form-heading p {
            color: #aab2c8;
            line-height: 1.6;
        }

        .notice {
            background: #48252d;
            color: #ff8998;
            padding: 13px;
            border-radius: 8px;
            margin-bottom: 22px;
            line-height: 1.6;
        }

        .form-group {
            margin-bottom: 22px;
        }

        label {
            display: block;
            margin-bottom: 10px;
            font-weight: bold;
        }

        input,
        textarea,
        select {
            width: 100%;
            padding: 13px;
            background: #0d1324;
            border: 1px solid #394563;
            border-radius: 8px;
            color: white;
            font-size: 15px;
        }

        textarea {
            min-height: 160px;
            resize: vertical;
            line-height: 1.6;
        }

        input:focus,
        textarea:focus,
        select:focus {
            outline: none;
            border-color: #8b7cff;
        }

        .error {
            background: #48252d;
            color: #ff8998;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            line-height: 1.5;
        }

        .buttons {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
        }

        .submit-btn {
            background: #7565e8;
            color: white;
            border: none;
            padding: 13px 22px;
            border-radius: 8px;
            cursor: pointer;
            font-weight: bold;
            font-size: 15px;
        }

        .submit-btn:hover {
            background: #6252d2;
        }

        .cancel-btn {
            background: #293451;
            color: white;
            padding: 13px 22px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: bold;
        }

        .cancel-btn:hover {
            background: #394563;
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

            .form-container {
                padding: 20px;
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

            <h1>Edit Your Idea</h1>

            <p>
                Update your idea and submit it again for review.
            </p>

        </header>

        <section class="form-container">

            <div class="form-heading">

                <h2>Update Your Idea</h2>

                <p>
                    Improve your idea based on the admin's feedback.
                    After resubmission, it will return to Pending status.
                </p>

            </div>

            <div class="notice">

                Your idea was previously rejected.

                <?php if (!empty($idea["rejection_reason"])): ?>

                    <br>

                    Admin feedback:
                    <?= htmlspecialchars(
                        $idea["rejection_reason"],
                        ENT_QUOTES,
                        "UTF-8"
                    ) ?>

                <?php endif; ?>

            </div>

            <?php if ($error !== ""): ?>

                <div class="error">
                    <?= htmlspecialchars($error, ENT_QUOTES, "UTF-8") ?>
                </div>

            <?php endif; ?>

            <form method="POST" action="edit-idea.php">

                <input
                    type="hidden"
                    name="idea_id"
                    value="<?= (int)$idea_id ?>"
                >

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= htmlspecialchars($_SESSION["edit_idea_token"]) ?>"
                >

                <div class="form-group">

                    <label for="title">
                        Idea Title
                    </label>

                    <input
                        type="text"
                        id="title"
                        name="title"
                        maxlength="150"
                        value="<?= htmlspecialchars($title, ENT_QUOTES, "UTF-8") ?>"
                        required
                    >

                </div>

                <div class="form-group">

                    <label for="description">
                        Description
                    </label>

                    <textarea
                        id="description"
                        name="description"
                        required
                    ><?= htmlspecialchars($description, ENT_QUOTES, "UTF-8") ?></textarea>

                </div>

                <div class="form-group">

                    <label for="category">
                        Category
                    </label>

                    <select id="category" name="category" required>

                        <option value="">Select a category</option>

                        <?php foreach ($categories as $cat): ?>

                            <option
                                value="<?= htmlspecialchars($cat) ?>"
                                <?= $category === $cat ? "selected" : "" ?>
                            >
                                <?= htmlspecialchars($cat) ?>
                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <div class="buttons">

                    <button type="submit" class="submit-btn">
                        Resubmit Idea
                    </button>

                    <a href="my-ideas.php" class="cancel-btn">
                        Cancel
                    </a>

                </div>

            </form>

        </section>

    </main>

</body>
</html>

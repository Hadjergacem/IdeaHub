
<?php
session_start();

// Protect the page
if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.html");
    exit;
}

if ($_SESSION["role"] !== "member") {
    header("Location: ../login.html");
    exit;
}

require_once __DIR__ . "/../config/database.php";

$username = htmlspecialchars($_SESSION["username"]);

$error = "";

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $title = trim($_POST["title"] ?? "");
    $description = trim($_POST["description"] ?? "");
    $category = trim($_POST["category"] ?? "");

    // Check empty fields
    if ($title === "" || $description === "" || $category === "") {

        $error = "Please fill in all fields.";

    } elseif (strlen($title) > 150) {

        $error = "Title must not exceed 150 characters.";

    } elseif (strlen($category) > 50) {

        $error = "Category must not exceed 50 characters.";

    } else {

        try {

            // Insert the idea with pending status
            $sql = "INSERT INTO ideas
                    (user_id, title, description, category, status)
                    VALUES (?, ?, ?, ?, 'pending')";

            $stmt = $pdo->prepare($sql);

            $stmt->execute([
                $_SESSION["user_id"],
                $title,
                $description,
                $category
            ]);

            // Redirect after successful submission
            header("Location: my-ideas.php");
            exit;

        } catch (PDOException $e) {

            $error = "Something went wrong. Please try again.";

        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Add New Idea - IdeaHub</title>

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

        .sidebar {
            width: 240px;
            background: #151c30;
            padding: 30px 20px;
            min-height: 100vh;
        }

        .logo {
            color: #8b7cff;
            font-size: 25px;
            font-weight: bold;
            margin-bottom: 45px;
        }

        .sidebar a {
            display: block;
            color: #aab2c8;
            text-decoration: none;
            padding: 14px;
            margin-bottom: 10px;
            border-radius: 8px;
        }

        .sidebar a:hover,
        .sidebar a.active {
            background: #293451;
            color: white;
        }

        .sidebar .logout {
            margin-top: 50px;
            color: #ff7777;
        }

        .main-content {
            flex: 1;
            padding: 40px;
        }

        .header {
            margin-bottom: 30px;
        }

        .header h1 {
            font-size: 30px;
        }

        .header p {
            color: #aab2c8;
            margin-top: 10px;
        }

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
            min-height: 150px;
            resize: vertical;
        }

        input:focus,
        textarea:focus,
        select:focus {
            outline: none;
            border-color: #8b7cff;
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

        .error {
            background: #48252d;
            color: #ff8998;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        @media (max-width: 700px) {

            body {
                flex-direction: column;
            }

            .sidebar {
                width: 100%;
                min-height: auto;
            }

            .main-content {
                padding: 22px;
            }
        }

    </style>
</head>

<body>

    <aside class="sidebar">

        <div class="logo">IdeaHub</div>

        <nav>

            <a href="dashboard.php">
                Dashboard
            </a>

            <a href="my-ideas.php">
                My Ideas
            </a>

            <a href="add-idea.php" class="active">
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

    <main class="main-content">

        <header class="header">

            <h1>Share a New Idea</h1>

            <p>
                Welcome, <?= $username ?>!
                Share your idea with the community.
            </p>

        </header>

        <section class="form-container">

            <div class="form-heading">
                <h2>Submit Your Idea</h2>
                <p>Fill in the information below.</p>
            </div>

            <?php if ($error !== ""): ?>

                <div class="error">
                    <?= htmlspecialchars($error) ?>
                </div>

            <?php endif; ?>

            <form method="POST" action="add-idea.php">

                <div class="form-group">

                    <label for="title">
                        Idea Title
                    </label>

                    <input
                        type="text"
                        id="title"
                        name="title"
                        maxlength="150"
                        placeholder="Enter your idea title"
                        value="<?= htmlspecialchars($_POST["title"] ?? "") ?>"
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
                        placeholder="Describe your idea..."
                        required
                    ><?= htmlspecialchars($_POST["description"] ?? "") ?></textarea>

                </div>

                <div class="form-group">

                    <label for="category">
                        Category
                    </label>

                    <select id="category" name="category" required>

                        <option value="">Select a category</option>

                        <?php
                        $categories = [
                            "Technology",
                            "Education",
                            "Environment",
                            "Health",
                            "Business",
                            "Other"
                        ];

                        foreach ($categories as $cat):
                        ?>

                            <option
                                value="<?= $cat ?>"
                                <?= (($_POST["category"] ?? "") === $cat) ? "selected" : "" ?>
                            >
                                <?= $cat ?>
                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <button type="submit" class="submit-btn">
                    Submit Idea
                </button>

            </form>

        </section>

    </main>

</body>
</html>

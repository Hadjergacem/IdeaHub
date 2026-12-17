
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

require_once "../config/database.php";

$user_id = $_SESSION["user_id"];

function e($value) {
    return htmlspecialchars($value ?? "", ENT_QUOTES, "UTF-8");
}

// Get user information
$stmt = $pdo->prepare("
    SELECT username, email, full_name, bio, avatar_url, created_at
    FROM users
    WHERE id = ?
");

$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    die("User not found.");
}

$error = "";

// Update profile
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $username = trim($_POST["username"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $full_name = trim($_POST["full_name"] ?? "");
    $bio = trim($_POST["bio"] ?? "");

    if ($username === "" || $email === "") {
        $error = "Username and email are required.";

    } elseif (strlen($username) > 50 || strlen($full_name) > 100) {
        $error = "Some fields are too long.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";

    } else {

        // Check username and email uniqueness
        $check = $pdo->prepare("
            SELECT id
            FROM users
            WHERE (username = ? OR email = ?)
            AND id != ?
        ");

        $check->execute([$username, $email, $user_id]);

        if ($check->fetch()) {
            $error = "Username or email already exists.";

        } else {

            // Keep the old image if no new image is uploaded
            $avatar_url = $user["avatar_url"];
            $newAvatarPath = null;
            $uploadError = "";

            // Check uploaded image
            if (
                isset($_FILES["avatar"]) &&
                $_FILES["avatar"]["error"] !== UPLOAD_ERR_NO_FILE
            ) {

                if ($_FILES["avatar"]["error"] !== UPLOAD_ERR_OK) {
                    $uploadError = "Image upload failed.";

                } elseif ($_FILES["avatar"]["size"] > 2 * 1024 * 1024) {
                    $uploadError = "Image size must not exceed 2 MB.";

                } else {

                    // Check actual image type
                    $finfo = new finfo(FILEINFO_MIME_TYPE);
                    $mime = $finfo->file($_FILES["avatar"]["tmp_name"]);

                    $allowedTypes = [
                        "image/jpeg" => "jpg",
                        "image/png"  => "png",
                        "image/webp" => "webp"
                    ];

                    $imageInfo = @getimagesize($_FILES["avatar"]["tmp_name"]);

                    if (
                        !isset($allowedTypes[$mime]) ||
                        !$imageInfo ||
                        $imageInfo["mime"] !== $mime
                    ) {
                        $uploadError = "Only JPG, PNG and WEBP images are allowed.";

                    } else {

                        // Upload folder
                        $uploadDir = __DIR__ . "/../uploads/avatars/";

                        if (!is_dir($uploadDir)) {
                            mkdir($uploadDir, 0755, true);
                        }

                        // Generate a unique filename
                        $filename = bin2hex(random_bytes(16))
                            . "." . $allowedTypes[$mime];

                        $destination = $uploadDir . $filename;

                        if (
                            move_uploaded_file(
                                $_FILES["avatar"]["tmp_name"],
                                $destination
                            )
                        ) {
                            $avatar_url = "../uploads/avatars/" . $filename;
                            $newAvatarPath = $avatar_url;

                        } else {
                            $uploadError = "Could not save the uploaded image.";
                        }
                    }
                }
            }

            if ($uploadError !== "") {
                $error = $uploadError;

            } else {

                // Update user information and avatar
                $update = $pdo->prepare("
                    UPDATE users
                    SET username = ?,
                        email = ?,
                        full_name = ?,
                        bio = ?,
                        avatar_url = ?
                    WHERE id = ?
                ");

                $update->execute([
                    $username,
                    $email,
                    $full_name,
                    $bio,
                    $avatar_url,
                    $user_id
                ]);

                // Update session username
                $_SESSION["username"] = $username;

                // Delete previous uploaded avatar if it belongs to our folder
                $oldAvatar = $user["avatar_url"];

                if (
                    $newAvatarPath !== null &&
                    !empty($oldAvatar) &&
                    str_starts_with($oldAvatar, "../uploads/avatars/")
                ) {
                    $oldFile = __DIR__ . "/../uploads/avatars/"
                        . basename($oldAvatar);

                    if (is_file($oldFile)) {
                        unlink($oldFile);
                    }
                }

                header("Location: profile.php?updated=1");
                exit;
            }
        }
    }

    // Keep entered values if there is an error
    $user["username"] = $username;
    $user["email"] = $email;
    $user["full_name"] = $full_name;
    $user["bio"] = $bio;
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Profile - IdeaHub</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: #0d1324;
            color: #ffffff;
            min-height: 100vh;
        }

        /* Navbar */
        .navbar {
            background: #151c30;
            padding: 20px 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid #293451;
        }

        .logo {
            font-size: 24px;
            font-weight: bold;
            color: #9b8cff;
        }

        .nav-links {
            display: flex;
            gap: 25px;
            flex-wrap: wrap;
        }

        .nav-links a {
            color: #c5c9d6;
            text-decoration: none;
            font-size: 14px;
            transition: 0.3s;
        }

        .nav-links a:hover,
        .nav-links a.active {
            color: #9b8cff;
        }

        /* Main */
        .container {
            max-width: 850px;
            margin: 50px auto;
            padding: 0 20px;
        }

        .page-title {
            font-size: 30px;
            margin-bottom: 10px;
        }

        .page-description {
            color: #9ca3b8;
            margin-bottom: 30px;
        }

        /* Profile Card */
        .profile-card {
            background: #151c30;
            border: 1px solid #293451;
            border-radius: 16px;
            padding: 35px;
        }

        .profile-header {
            display: flex;
            align-items: center;
            gap: 20px;
            margin-bottom: 35px;
        }

        .profile-avatar {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            background: #292448;
            color: #a99cff;
            display: flex;
            justify-content: center;
            align-items: center;
            font-size: 35px;
            font-weight: bold;
            overflow: hidden;
            flex-shrink: 0;
        }

        .avatar-image {
            width: 100%;
            height: 100%;
            object-fit: cover;
            border-radius: 50%;
        }

        .profile-header h2 {
            font-size: 22px;
            margin-bottom: 7px;
        }

        .profile-header p {
            color: #9ca3b8;
            font-size: 14px;
        }

        /* Form */
        .form-group {
            margin-bottom: 22px;
        }

        .form-group label {
            display: block;
            margin-bottom: 9px;
            font-size: 14px;
            color: #d6d9e4;
        }

        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 13px 15px;
            background: #0d1324;
            border: 1px solid #293451;
            border-radius: 8px;
            color: white;
            font-size: 14px;
            outline: none;
        }

        .form-group input:focus,
        .form-group textarea:focus {
            border-color: #8b7cff;
        }

        .form-group textarea {
            min-height: 120px;
            resize: vertical;
        }

        /* File input */
        .form-group input[type="file"] {
            cursor: pointer;
            padding: 12px;
        }

        .file-help {
            color: #9ca3b8;
            font-size: 12px;
            margin-top: 8px;
        }

        /* Button */
        .save-btn {
            background: #8b7cff;
            color: white;
            border: none;
            padding: 13px 25px;
            border-radius: 8px;
            font-size: 14px;
            font-weight: bold;
            cursor: pointer;
            transition: 0.3s;
        }

        .save-btn:hover {
            background: #7564f5;
        }

        /* Messages */
        .success-message {
            background: #153d32;
            color: #75e0b3;
            padding: 13px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .error-message {
            background: #451f2a;
            color: #ff9aa8;
            padding: 13px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .member-since {
            margin-top: 25px;
            padding-top: 20px;
            border-top: 1px solid #293451;
            color: #9ca3b8;
            font-size: 13px;
        }

        @media (max-width: 650px) {
            .navbar {
                padding: 20px;
                flex-direction: column;
                gap: 20px;
            }

            .nav-links {
                justify-content: center;
                gap: 15px;
            }

            .profile-card {
                padding: 22px;
            }
        }
    </style>
</head>

<body>

    <nav class="navbar">

        <div class="logo">IdeaHub</div>

        <div class="nav-links">
            <a href="dashboard.php">Dashboard</a>
            <a href="my-ideas.php">My Ideas</a>
            <a href="add-idea.php">Add New Idea</a>
            <a href="profile.php" class="active">My Profile</a>
            <a href="../logout.php">Logout</a>
        </div>

    </nav>

    <main class="container">

        <h1 class="page-title">My Profile</h1>

        <p class="page-description">
            Manage your personal information and account details.
        </p>

        <section class="profile-card">

            <div class="profile-header">

                <div class="profile-avatar">

                    <?php if (!empty($user["avatar_url"])): ?>

                        <img
                            src="<?php echo e($user["avatar_url"]); ?>"
                            alt="Profile Picture"
                            class="avatar-image"
                        >

                    <?php else: ?>

                        <?php echo strtoupper(substr($user["username"], 0, 1)); ?>

                    <?php endif; ?>

                </div>

                <div>
                    <h2><?php echo e($user["username"]); ?></h2>
                    <p>IdeaHub Member</p>
                </div>

            </div>

            <?php if (isset($_GET["updated"])): ?>
                <div class="success-message">
                    Profile updated successfully!
                </div>
            <?php endif; ?>

            <?php if ($error !== ""): ?>
                <div class="error-message">
                    <?php echo e($error); ?>
                </div>
            <?php endif; ?>

            <!-- enctype is required for file uploads -->
            <form method="POST" action="" enctype="multipart/form-data">

                <div class="form-group">
                    <label>Profile Picture</label>

                    <input
                        type="file"
                        name="avatar"
                        accept="image/jpeg,image/png,image/webp"
                    >

                    <p class="file-help">
                        JPG, PNG or WEBP. Maximum size: 2 MB.
                    </p>
                </div>

                <div class="form-group">
                    <label>Username</label>

                    <input
                        type="text"
                        name="username"
                        maxlength="50"
                        value="<?php echo e($user["username"]); ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label>Email Address</label>

                    <input
                        type="email"
                        name="email"
                        maxlength="100"
                        value="<?php echo e($user["email"]); ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label>Full Name</label>

                    <input
                        type="text"
                        name="full_name"
                        maxlength="100"
                        value="<?php echo e($user["full_name"]); ?>"
                    >
                </div>

                <div class="form-group">
                    <label>Bio</label>

                    <textarea name="bio"><?php echo e($user["bio"]); ?></textarea>
                </div>

                <button type="submit" class="save-btn">
                    Save Changes
                </button>

            </form>

            <div class="member-since">
                Member since:
                <?php echo e($user["created_at"]); ?>
            </div>

        </section>

    </main>

</body>
</html>


<?php

require_once __DIR__ . "/../config/database.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    exit("Invalid request method.");
}

$username = trim($_POST["username"] ?? "");
$email = trim($_POST["email"] ?? "");
$password = $_POST["password"] ?? "";
$full_name = trim($_POST["full_name"] ?? "");

if ($username === "" || $email === "" || $password === "") {
    exit("Please fill in all required fields.");
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    exit("Invalid email address.");
}

if (strlen($password) < 8) {
    exit("Password must contain at least 8 characters.");
}

try {
    // Check if email already exists
    $check = $pdo->prepare(
        "SELECT id FROM users WHERE email = ?"
    );

    $check->execute([$email]);

    if ($check->fetch()) {
        exit("This email is already registered.");
    }

    // Hash the password
    $hashedPassword = password_hash(
        $password,
        PASSWORD_DEFAULT
    );

    // Insert new member
    $sql = "INSERT INTO users
            (username, email, password_hash, full_name, role)
            VALUES (?, ?, ?, ?, 'member')";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        $username,
        $email,
        $hashedPassword,
        $full_name
    ]);

    header("Location: ../success.php");
exit;

} catch (PDOException $e) {
    http_response_code(500);
    echo "Registration failed.";
}

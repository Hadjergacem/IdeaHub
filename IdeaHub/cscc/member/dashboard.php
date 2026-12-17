
<?php
session_start();

if (
    !isset($_SESSION["user_id"]) ||
    ($_SESSION["role"] ?? "") !== "member"
) {
    header("Location: ../login.html");
    exit;
}

$username = htmlspecialchars($_SESSION["username"] ?? "Member");
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>IdeaHub | Member Dashboard</title>

<style>
*{margin:0;padding:0;box-sizing:border-box;font-family:Arial,sans-serif}
body{background:#0b1020;color:#f5f6ff;min-height:100vh}
.layout{display:flex;min-height:100vh}
.sidebar{width:250px;background:#111a2e;padding:30px 20px;border-right:1px solid #293653}
.logo{font-size:27px;font-weight:bold;color:#8b9cff;margin-bottom:40px}
.user-info{text-align:center;padding:20px 5px;border-bottom:1px solid #293653}
.avatar{width:55px;height:55px;border-radius:50%;background:linear-gradient(135deg,#6679ed,#a477d8);display:grid;place-items:center;margin:auto auto 12px;font-size:22px;font-weight:bold}
.user-info h3{font-size:16px;margin-bottom:6px}
.user-info p{font-size:12px;color:#9ba8c3}
.sidebar-nav{display:flex;flex-direction:column;gap:9px;margin-top:30px}
.sidebar-nav a{color:#aab6d0;padding:13px 15px;border-radius:9px;text-decoration:none;font-size:14px;transition:.2s}
.sidebar-nav a:hover,.sidebar-nav a.active{background:#28365b;color:#fff}
.main-content{flex:1;padding:35px 5%}
.topbar{display:flex;justify-content:space-between;gap:15px;align-items:center;margin-bottom:35px}
.topbar h2{font-size:22px}
.topbar span{color:#aab6d0;font-size:14px}
.welcome-section{padding:35px;background:linear-gradient(120deg,#202d55,#292345);border:1px solid #35456e;border-radius:17px;margin-bottom:30px}
.welcome-section h1{font-size:30px;margin-bottom:12px}
.welcome-section p{color:#c1cbe0;line-height:1.7;font-size:14px}
.dashboard-cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:20px}
.dashboard-card{background:#151f35;border:1px solid #293653;border-radius:15px;padding:25px;transition:.25s}
.dashboard-card:hover{transform:translateY(-4px);border-color:#7789ed}
.dashboard-card h3{font-size:17px;margin-bottom:12px}
.dashboard-card p{color:#9ba8c3;font-size:13px;line-height:1.7;margin-bottom:22px}
.dashboard-card a{display:inline-block;background:#6478e9;color:white;text-decoration:none;padding:10px 16px;border-radius:8px;font-size:12px;font-weight:bold}
.dashboard-card a:hover{background:#8293ff}
@media(max-width:750px){.layout{flex-direction:column}.sidebar{width:100%}.sidebar-nav{display:grid;grid-template-columns:repeat(2,1fr)}.main-content{padding:25px 5%}.topbar{align-items:flex-start;flex-direction:column}.welcome-section{padding:25px}.welcome-section h1{font-size:24px}}
</style>
</head>

<body>
<div class="layout">

<aside class="sidebar">
    <div class="logo">IdeaHub</div>

    <div class="user-info">
        <div class="avatar">M</div>
        <h3><?php echo $username; ?></h3>
        <p>Member Account</p>
    </div>

    <nav class="sidebar-nav">
        <a href="dashboard.php" class="active">Dashboard</a>
        <a href="../explore-ideas.php">Explore Ideas</a>
        <a href="my-ideas.php">My Ideas</a>
        <a href="add-idea.php">Add New Idea</a>
        <a href="profile.php">My Profile</a>
        <a href="../logout.php">Logout</a>
    </nav>
</aside>

<main class="main-content">
    <header class="topbar">
        <h2>Dashboard</h2>
        <span>Welcome, <?php echo $username; ?>!</span>
    </header>

    <section class="welcome-section">
        <h1>Welcome to IdeaHub</h1>
        <p>Share your creativity, discover new ideas, and collaborate with the community.</p>
    </section>

    <section class="dashboard-cards">

        <div class="dashboard-card">
            <h3>Explore Ideas</h3>
            <p>Discover ideas shared by other members and interact with the community.</p>
            <a href="../explore-ideas.php">Explore Now</a>
        </div>

        <div class="dashboard-card">
            <h3>My Ideas</h3>
            <p>Manage and follow your submitted ideas.</p>
            <a href="my-ideas.php">View My Ideas</a>
        </div>

        <div class="dashboard-card">
            <h3>Submit an Idea</h3>
            <p>Share your creativity with the community.</p>
            <a href="add-idea.php">Add New Idea</a>
        </div>

    </section>
</main>
</div>
</body>
</html>

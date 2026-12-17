
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registration Successful | IdeaHub</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            min-height: 100vh;
            background: #0b1020;
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .success-card {
            width: 100%;
            max-width: 450px;
            background: #151c30;
            border: 1px solid #293451;
            border-radius: 20px;
            padding: 45px 30px;
            text-align: center;
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.3);
            animation: appear 0.6s ease;
        }

        @keyframes appear {
            from {
                opacity: 0;
                transform: translateY(25px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .success-icon {
            width: 85px;
            height: 85px;
            margin: 0 auto 25px;
            background: rgba(88, 214, 165, 0.12);
            border: 2px solid #58d6a5;
            border-radius: 50%;
            display: flex;
            justify-content: center;
            align-items: center;
            color: #58d6a5;
            font-size: 42px;
            animation: pop 0.5s ease 0.2s both;
        }

        @keyframes pop {
            from {
                transform: scale(0.5);
            }
            to {
                transform: scale(1);
            }
        }

        .logo {
            color: #8b82ff;
            font-size: 25px;
            font-weight: bold;
            margin-bottom: 30px;
        }

        h1 {
            font-size: 25px;
            margin-bottom: 15px;
        }

        p {
            color: #aab3c8;
            font-size: 14px;
            line-height: 1.7;
            margin-bottom: 30px;
        }

        .login-btn {
            display: inline-block;
            width: 100%;
            padding: 14px;
            background: #5145e5;
            color: white;
            text-decoration: none;
            border-radius: 9px;
            font-weight: bold;
            transition: 0.3s;
        }

        .login-btn:hover {
            background: #6b60f0;
            transform: translateY(-2px);
        }

        .home-link {
            display: inline-block;
            margin-top: 20px;
            color: #8b82ff;
            text-decoration: none;
            font-size: 13px;
        }

        .home-link:hover {
            text-decoration: underline;
        }
    </style>
</head>

<body>

    <div class="success-card">

        <div class="logo">IdeaHub</div>

        <div class="success-icon">✓</div>

        <h1>Account Created!</h1>

        <p>
            Congratulations! Your account has been created successfully.
            You can now log in and start sharing your ideas with the community.
        </p>

        <a href="login.html" class="login-btn">
            Go to Login →
        </a>

        <a href="index.html" class="home-link">
            Back to Home
        </a>

    </div>

</body>
</html>

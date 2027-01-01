
<?php
session_start();
require_once "db.php";

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";

    if ($email === "" || $password === "") {

        $message = "يرجى إدخال البريد الإلكتروني وكلمة المرور.";

    } else {

        try {

            $stmt = $conn->prepare(
                "SELECT
                    id,
                    COALESCE(NULLIF(full_name, ''), name) AS full_name,
                    email,
                    password,
                    role
                 FROM users
                 WHERE email = ?"
            );

            $stmt->execute([$email]);

            $user = $stmt->fetch();

            if ($user && password_verify($password, $user["password"])) {

                session_regenerate_id(true);

                $_SESSION["user_id"] = $user["id"];
                $_SESSION["full_name"] = $user["full_name"];
                $_SESSION["email"] = $user["email"];
                $_SESSION["role"] = $user["role"];

                if ($user["role"] === "admin") {

                    header("Location: admin.php");

                } else {

                    header("Location: index.php");

                }

                exit;

            } else {

                $message = "البريد الإلكتروني أو كلمة المرور غير صحيحة.";

            }

        } catch (PDOException $e) {

            $message = "تعذر إكمال تسجيل الدخول.";

        }
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>تسجيل الدخول</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Tahoma, Arial, sans-serif;
            background: #f2f5f9;
            color: #263238;
        }

        header {
            background: #173b57;
            color: white;
            text-align: center;
            padding: 25px 15px;
        }

        .container {
            max-width: 450px;
            margin: 40px auto;
            padding: 25px;
            background: white;
            border-radius: 12px;
            box-shadow: 0 3px 12px #00000012;
        }

        h2 {
            text-align: center;
            color: #173b57;
        }

        label {
            display: block;
            margin-top: 18px;
            margin-bottom: 7px;
            font-weight: bold;
        }

        input {
            width: 100%;
            padding: 12px;
            border: 1px solid #ccd5df;
            border-radius: 6px;
            font-family: inherit;
            font-size: 15px;
        }

        button {
            width: 100%;
            margin-top: 25px;
            padding: 13px;
            border: none;
            border-radius: 6px;
            background: #16845b;
            color: white;
            font-size: 16px;
            cursor: pointer;
        }

        .message {
            background: #e8f2fa;
            padding: 12px;
            border-radius: 6px;
            margin-bottom: 15px;
            line-height: 1.8;
        }

        .register-link {
            text-align: center;
            margin-top: 20px;
        }

        .register-link a {
            color: #16845b;
            text-decoration: none;
        }
    </style>
</head>

<body>

<header>
    <h1>منصة بيع وتبادل الهواتف الذكية المستعملة</h1>
    <p>أهلاً بعودتك</p>
</header>

<div class="container">

    <h2>تسجيل الدخول</h2>

    <?php if ($message !== ""): ?>
        <div class="message">
            <?= htmlspecialchars($message, ENT_QUOTES, "UTF-8") ?>
        </div>
    <?php endif; ?>

    <form action="login.php" method="post">

        <label for="email">البريد الإلكتروني</label>

        <input
            type="email"
            id="email"
            name="email"
            required
        >

        <label for="password">كلمة المرور</label>

        <input
            type="password"
            id="password"
            name="password"
            required
        >

        <button type="submit">تسجيل الدخول</button>

    </form>

    <div class="register-link">
        ليس لديك حساب؟
        <a href="register.php">إنشاء حساب جديد</a>
    </div>

</div>

</body>
</html>
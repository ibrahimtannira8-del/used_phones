<?php
session_start();

require_once "db.php";

// التأكد أن المستخدم مسجل الدخول
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

try {
    // جلب بيانات المستخدم من قاعدة البيانات
    $stmt = $conn->prepare(
        "SELECT id, full_name, email, phone
         FROM users
         WHERE id = ?"
    );

    $stmt->execute([$_SESSION["user_id"]]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    // جلب هواتف المستخدم
    $stmt = $conn->prepare(
        "SELECT id, brand, model, phone_condition, price
         FROM phones
         WHERE user_id = ?
         ORDER BY id DESC"
    );

    $stmt->execute([$_SESSION["user_id"]]);
    $myPhones = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // إذا لم يتم العثور على المستخدم
    if (!$user) {
        session_destroy();
        header("Location: login.php");
        exit;
    }

} catch (PDOException $e) {
    $error = "حدث خطأ أثناء جلب بيانات الملف الشخصي.";
}

// حماية البيانات عند عرضها في الصفحة
function safe($value) {
    return htmlspecialchars(
        (string) ($value ?? ""),
        ENT_QUOTES,
        "UTF-8"
    );
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>الملف الشخصي</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f1f5f9;
            margin: 0;
            padding: 0;
        }

        header {
            background: #1e293b;
            color: white;
            text-align: center;
            padding: 20px;
        }

        .container {
            max-width: 600px;
            margin: 40px auto;
            padding: 25px;
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }

        h2 {
            color: #1e293b;
            text-align: center;
        }

        .info {
            background: #f8fafc;
            padding: 15px;
            margin: 12px 0;
            border-radius: 8px;
            border-right: 4px solid #2563eb;
        }

        .label {
            font-weight: bold;
            color: #475569;
        }

        .buttons {
            text-align: center;
            margin-top: 25px;
        }

        .buttons a {
            display: inline-block;
            background: #2563eb;
            color: white;
            text-decoration: none;
            padding: 10px 18px;
            margin: 5px;
            border-radius: 6px;
        }

        .buttons a:hover {
            background: #1d4ed8;
        }

        .error {
            color: #b91c1c;
            text-align: center;
        }
    </style>
</head>

<body>

<header>
    <h1>منصة بيع وتبادل الهواتف الذكية المستعملة</h1>
</header>

<div class="container">

    <h2>الملف الشخصي</h2>

    <?php if (isset($error)): ?>

        <p class="error"><?= safe($error) ?></p>

    <?php else: ?>

        <div class="info">
            <span class="label">الاسم الكامل:</span>
            <?= safe($user["full_name"]) ?>
        </div>

        <div class="info">
            <span class="label">البريد الإلكتروني:</span>
            <?= safe($user["email"]) ?>
        </div>

        <div class="info">
            <span class="label">رقم الهاتف:</span>
            <?= safe($user["phone"]) ?: "لم يتم إدخال رقم هاتف" ?>
        </div>

        <div class="buttons">
            <a href="index.php">الصفحة الرئيسية</a>
            <a href="my_phones.php">هواتفي</a>
            <a href="phones.php">تصفح الهواتف</a>
            <a href="logout.php">تسجيل الخروج</a>
        </div>

    <?php endif; ?>

</div>

</body>
</html>
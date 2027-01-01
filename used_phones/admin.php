
<?php
session_start();
require_once "db.php";

// التحقق من تسجيل الدخول وصلاحية الأدمن
if (empty($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$stmt = $conn->prepare("SELECT role FROM users WHERE id = ?");
$stmt->execute([$_SESSION["user_id"]]);

if ($stmt->fetchColumn() !== "admin") {
    header("Location: index.php");
    exit;
}

// إحصائيات المنصة
$total_users = $conn->query(
    "SELECT COUNT(*) FROM users"
)->fetchColumn();

$total_phones = $conn->query(
    "SELECT COUNT(*) FROM phones"
)->fetchColumn();

$available_phones = $conn->query(
    "SELECT COUNT(*) FROM phones WHERE status = 'available'"
)->fetchColumn();

$total_exchanges = $conn->query(
    "SELECT COUNT(*) FROM exchange_requests"
)->fetchColumn();

$total_messages = $conn->query(
    "SELECT COUNT(*) FROM messages"
)->fetchColumn();

$total_reviews = $conn->query(
    "SELECT COUNT(*) FROM reviews"
)->fetchColumn();
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة تحكم الأدمن</title>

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
            padding: 25px;
        }

        nav {
            background: #244c69;
            padding: 15px;
            text-align: center;
        }

        nav a {
            color: white;
            text-decoration: none;
            display: inline-block;
            margin: 8px 15px;
        }

        .container {
            max-width: 1100px;
            margin: 30px auto;
            padding: 20px;
        }

        .cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 20px;
        }

        .card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            text-align: center;
            border-top: 5px solid #16845b;
            box-shadow: 0 3px 12px #00000012;
        }

        .card h2 {
            color: #16845b;
            font-size: 36px;
        }

        .actions {
            background: white;
            margin-top: 30px;
            padding: 25px;
            border-radius: 12px;
        }

        .btn {
            display: inline-block;
            padding: 14px 20px;
            background: #16845b;
            color: white;
            text-decoration: none;
            border-radius: 6px;
            margin: 8px;
        }

        .logout {
            background: #b83232;
        }

        footer {
            text-align: center;
            padding: 25px;
            color: #666;
        }
    </style>
</head>

<body>

<header>
    <h1>لوحة تحكم الأدمن</h1>
    <p>منصة بيع وتبادل الهواتف الذكية المستعملة</p>
</header>

<nav>
    <a href="admin.php">لوحة التحكم</a>
    <a href="admin_phones.php">إدارة الهواتف والإعلانات</a>
    <a href="admin_reports.php">التقارير</a>
    <a href="index.php">عرض المنصة</a>
    <a href="logout.php">تسجيل الخروج</a>
</nav>

<div class="container">

    <h2>
        مرحباً،
        <?= htmlspecialchars($_SESSION["full_name"] ?? "", ENT_QUOTES, "UTF-8") ?>
    </h2>

    <h3>إحصائيات المنصة</h3>

    <div class="cards">

        <div class="card">
            <h3>إجمالي المستخدمين</h3>
            <h2><?= $total_users ?></h2>
        </div>

        <div class="card">
            <h3>إجمالي الهواتف</h3>
            <h2><?= $total_phones ?></h2>
        </div>

        <div class="card">
            <h3>الهواتف المتاحة</h3>
            <h2><?= $available_phones ?></h2>
        </div>

        <div class="card">
            <h3>طلبات التبادل</h3>
            <h2><?= $total_exchanges ?></h2>
        </div>

        <div class="card">
            <h3>الرسائل</h3>
            <h2><?= $total_messages ?></h2>
        </div>

        <div class="card">
            <h3>التقييمات</h3>
            <h2><?= $total_reviews ?></h2>
        </div>

    </div>

    <div class="actions">

        <h3>إدارة المنصة</h3>

        <a class="btn" href="admin_phones.php">
            إدارة الهواتف والإعلانات
        </a>

        <a class="btn" href="admin_reports.php">
            عرض التقارير
        </a>

        <a class="btn logout" href="logout.php">
            تسجيل الخروج
        </a>

    </div>

</div>

<footer>
    نظام إدارة منصة بيع وتبادل الهواتف الذكية المستعملة
</footer>

</body>
</html>

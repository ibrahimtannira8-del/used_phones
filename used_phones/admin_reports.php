
<?php
session_start();
require_once "db.php";

// التحقق من صلاحيات الأدمن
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

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

// إحصائيات المستخدمين
$total_users = $conn->query(
    "SELECT COUNT(*) FROM users"
)->fetchColumn();

// إحصائيات الهواتف
$total_phones = $conn->query(
    "SELECT COUNT(*) FROM phones"
)->fetchColumn();

$available = $conn->query(
    "SELECT COUNT(*) FROM phones WHERE status = 'available'"
)->fetchColumn();

$sold = $conn->query(
    "SELECT COUNT(*) FROM phones WHERE status = 'sold'"
)->fetchColumn();

$exchanged = $conn->query(
    "SELECT COUNT(*) FROM phones WHERE status = 'exchanged'"
)->fetchColumn();

// أنواع الإعلانات
$sale = $conn->query(
    "SELECT COUNT(*) FROM phones WHERE listing_type = 'sale'"
)->fetchColumn();

$exchange = $conn->query(
    "SELECT COUNT(*) FROM phones WHERE listing_type = 'exchange'"
)->fetchColumn();

$both = $conn->query(
    "SELECT COUNT(*) FROM phones WHERE listing_type = 'both'"
)->fetchColumn();

// إحصائيات إضافية
$requests = $conn->query(
    "SELECT COUNT(*) FROM exchange_requests"
)->fetchColumn();

$messages = $conn->query(
    "SELECT COUNT(*) FROM messages"
)->fetchColumn();

$reviews = $conn->query(
    "SELECT COUNT(*) FROM reviews"
)->fetchColumn();

// توزيع الهواتف حسب الشركة
$brands = $conn->query(
    "SELECT brand, COUNT(*) AS total
     FROM phones
     GROUP BY brand
     ORDER BY total DESC"
)->fetchAll();

// عدد الإعلانات لكل مستخدم
$users = $conn->query(
    "SELECT users.id,
        COALESCE(NULLIF(users.full_name, ''), users.name) AS full_name,
        COUNT(phones.id) AS total
     FROM users
     LEFT JOIN phones ON users.id = phones.user_id
     GROUP BY users.id, users.full_name, users.name
     ORDER BY total DESC"
)->fetchAll();

function percentage($value, $total) {
    return $total > 0 ? round(($value / $total) * 100, 1) : 0;
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>تقارير المنصة</title>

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
            text-align: center;
            padding: 15px;
        }

        nav a {
            color: white;
            text-decoration: none;
            display: inline-block;
            margin: 8px 15px;
        }

        .container {
            max-width: 1100px;
            margin: 25px auto;
            padding: 20px;
        }

        .panel {
            background: white;
            padding: 25px;
            border-radius: 12px;
            margin-bottom: 25px;
            box-shadow: 0 3px 12px #00000012;
        }

        h2 {
            color: #173b57;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            padding: 13px;
            text-align: center;
            border-bottom: 1px solid #ddd;
        }

        th {
            background: #173b57;
            color: white;
        }

        .bar-bg {
            background: #e4e9ed;
            height: 24px;
            border-radius: 6px;
            overflow: hidden;
            margin: 10px 0 20px;
        }

        .bar {
            background: #16845b;
            height: 100%;
        }

        .sold {
            background: #246da3;
        }

        .exchanged {
            background: #d99826;
        }

        .btn {
            background: #16845b;
            color: white;
            padding: 13px 20px;
            border: none;
            border-radius: 6px;
            font-family: inherit;
            cursor: pointer;
            margin-bottom: 20px;
        }

        .date {
            color: #666;
            margin-bottom: 20px;
        }

        @media print {

            nav, .btn {
                display: none;
            }

            body {
                background: white;
            }

            .container {
                max-width: 100%;
                padding: 0;
            }

            .panel {
                box-shadow: none;
                border: 1px solid #ddd;
                break-inside: avoid;
            }

            * {
                print-color-adjust: exact;
                -webkit-print-color-adjust: exact;
            }
        }
    </style>
</head>

<body>

<header>
    <h1>تقارير المنصة</h1>
    <p>منصة بيع وتبادل الهواتف الذكية المستعملة</p>
</header>

<nav>
    <a href="admin.php">لوحة التحكم</a>
    <a href="admin_phones.php">إدارة الإعلانات</a>
    <a href="admin_reports.php">التقارير</a>
    <a href="logout.php">تسجيل الخروج</a>
</nav>

<div class="container">

    <p class="date">
        تاريخ إعداد التقرير:
        <?= date("Y-m-d") ?>
    </p>

    <button class="btn" onclick="window.print()">
        طباعة التقرير / حفظ PDF
    </button>

    <div class="panel">

        <h2>التقرير العام للمنصة</h2>

        <table>
            <tr>
                <th>البيان</th>
                <th>العدد</th>
            </tr>

            <tr>
                <td>إجمالي المستخدمين</td>
                <td><?= $total_users ?></td>
            </tr>

            <tr>
                <td>إجمالي الهواتف</td>
                <td><?= $total_phones ?></td>
            </tr>

            <tr>
                <td>الهواتف المتاحة</td>
                <td><?= $available ?></td>
            </tr>

            <tr>
                <td>الهواتف المباعة</td>
                <td><?= $sold ?></td>
            </tr>

            <tr>
                <td>الهواتف التي تم تبادلها</td>
                <td><?= $exchanged ?></td>
            </tr>

            <tr>
                <td>طلبات التبادل</td>
                <td><?= $requests ?></td>
            </tr>

            <tr>
                <td>الرسائل</td>
                <td><?= $messages ?></td>
            </tr>

            <tr>
                <td>التقييمات</td>
                <td><?= $reviews ?></td>
            </tr>

        </table>

    </div>

    <div class="panel">

        <h2>تقرير حالات الهواتف</h2>

        <p>
            الهواتف المتاحة:
            <?= $available ?>
            (<?= percentage($available, $total_phones) ?>%)
        </p>

        <div class="bar-bg">
            <div class="bar"
                 style="width: <?= percentage($available, $total_phones) ?>%">
            </div>
        </div>

        <p>
            الهواتف المباعة:
            <?= $sold ?>
            (<?= percentage($sold, $total_phones) ?>%)
        </p>

        <div class="bar-bg">
            <div class="bar sold"
                 style="width: <?= percentage($sold, $total_phones) ?>%">
            </div>
        </div>

        <p>
            الهواتف التي تم تبادلها:
            <?= $exchanged ?>
            (<?= percentage($exchanged, $total_phones) ?>%)
        </p>

        <div class="bar-bg">
            <div class="bar exchanged"
                 style="width: <?= percentage($exchanged, $total_phones) ?>%">
            </div>
        </div>

    </div>

    <div class="panel">

        <h2>تقرير أنواع الإعلانات</h2>

        <table>

            <tr>
                <th>نوع الإعلان</th>
                <th>العدد</th>
            </tr>

            <tr>
                <td>بيع</td>
                <td><?= $sale ?></td>
            </tr>

            <tr>
                <td>تبادل</td>
                <td><?= $exchange ?></td>
            </tr>

            <tr>
                <td>بيع وتبادل</td>
                <td><?= $both ?></td>
            </tr>

        </table>

    </div>

    <div class="panel">

        <h2>تقرير الهواتف حسب الشركة</h2>

        <?php foreach ($brands as $brand): ?>

            <p>
                <?= e($brand["brand"]) ?>:
                <?= e($brand["total"]) ?> هاتف
            </p>

            <div class="bar-bg">
                <div class="bar"
                     style="width: <?= percentage($brand["total"], $total_phones) ?>%">
                </div>
            </div>

        <?php endforeach; ?>

    </div>

    <div class="panel">

        <h2>تقرير إعلانات المستخدمين</h2>

        <table>

            <tr>
                <th>اسم المستخدم</th>
                <th>عدد الإعلانات</th>
            </tr>

            <?php foreach ($users as $user): ?>

                <tr>
                    <td><?= e($user["full_name"]) ?></td>
                    <td><?= e($user["total"]) ?></td>
                </tr>

            <?php endforeach; ?>

        </table>

    </div>

</div>

</body>
</html>

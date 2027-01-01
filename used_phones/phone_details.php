
<?php
session_start();
require_once "db.php";

// التأكد من وجود رقم الهاتف في الرابط
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("رقم الهاتف غير صحيح.");
}

$phone_id = (int) $_GET['id'];

try {
    // جلب بيانات الهاتف واسم صاحبه
    $stmt = $conn->prepare("
        SELECT 
            phones.*,
            users.full_name
        FROM phones
        JOIN users ON phones.user_id = users.id
        WHERE phones.id = ?
        AND phones.status = 'available'
    ");

    $stmt->execute([$phone_id]);
    $phone = $stmt->fetch(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die("حدث خطأ أثناء جلب بيانات الهاتف.");
}

// التأكد من وجود الهاتف
if (!$phone) {
    die("الهاتف غير موجود أو غير متاح حالياً.");
}

// حماية النصوص
function safe($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>تفاصيل الهاتف</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 25px;
            font-family: Arial, sans-serif;
            background: #f2f5f7;
            color: #263746;
        }

        .container {
            max-width: 850px;
            margin: 30px auto;
        }

        .details-card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.08);
        }

        h2 {
            color: #173b57;
            margin-top: 0;
            text-align: center;
        }

        .phone-image {
            width: 100%;
            max-height: 380px;
            object-fit: contain;
            background: #f7f7f7;
            border-radius: 10px;
            margin-bottom: 20px;
        }

        .no-image {
            padding: 60px 10px;
            background: #f1f1f1;
            text-align: center;
            border-radius: 10px;
            margin-bottom: 20px;
            color: #777;
        }

        .info {
            padding: 12px 0;
            border-bottom: 1px solid #eee;
            line-height: 1.8;
        }

        .info strong {
            color: #173b57;
        }

        .price {
            color: #198754;
            font-size: 22px;
            font-weight: bold;
        }

        .back-button {
            display: block;
            width: fit-content;
            margin: 25px auto 0;
            padding: 12px 25px;
            background: #173b57;
            color: white;
            text-decoration: none;
            border-radius: 7px;
        }

        .back-button:hover {
            background: #245574;
        }
    </style>
</head>

<body>

<div class="container">

    <div class="details-card">

        <h2>تفاصيل الهاتف</h2>

        <?php if (!empty($phone['image'])): ?>

            <img
                src="<?= safe($phone['image']) ?>"
                alt="صورة الهاتف"
                class="phone-image"
            >

        <?php else: ?>

            <div class="no-image">
                لا توجد صورة لهذا الهاتف
            </div>

        <?php endif; ?>

        <div class="info">
            <strong>الماركة:</strong>
            <?= safe($phone['brand']) ?>
        </div>

        <div class="info">
            <strong>الموديل:</strong>
            <?= safe($phone['model']) ?>
        </div>

        <div class="info">
            <strong>حالة الهاتف:</strong>
            <?= safe($phone['phone_condition']) ?>
        </div>

        <div class="info">
            <strong>السعر:</strong>
            <span class="price">
                <?= safe($phone['price']) ?>
            </span>
        </div>

        <div class="info">
            <strong>نوع العرض:</strong>
            <?= safe($phone['listing_type']) ?>
        </div>

        <div class="info">
            <strong>الوصف:</strong>
            <?= nl2br(safe($phone['description'])) ?>
        </div>

        <div class="info">
            <strong>صاحب الهاتف:</strong>
            <?= safe($phone['full_name']) ?>
        </div>

        <a href="phones.php" class="back-button">
            العودة إلى قائمة الهواتف
        </a>

    </div>

</div>

</body>
</html>

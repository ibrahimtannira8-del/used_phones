
<?php
session_start();
require_once "Db.php";

// معرفة المستخدم الحالي
$currentUserId = isset($_SESSION['user_id'])
    ? (int)$_SESSION['user_id']
    : 0;

// جلب الهواتف المتاحة
$stmt = $conn->prepare("
    SELECT phones.*, users.full_name
    FROM phones
    JOIN users ON phones.user_id = users.id
    WHERE phones.status = 'available'
    ORDER BY phones.created_at DESC
");

$stmt->execute();
$phones = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>الهواتف المعروضة</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: #f4f6f9;
            margin: 0;
            padding: 20px;
            color: #263238;
        }

        h1 {
            text-align: center;
            color: #173b57;
            margin: 25px 0;
        }

        .top-bar {
            max-width: 1200px;
            margin: 0 auto 20px;
        }

        .home-button {
            display: inline-block;
            background: #173b57;
            color: white;
            padding: 11px 20px;
            border-radius: 7px;
            text-decoration: none;
        }

        .home-button:hover {
            background: #245574;
        }

        .container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            max-width: 1200px;
            margin: auto;
        }

        .card {
            background: white;
            padding: 15px;
            border-radius: 10px;
            box-shadow: 0 2px 8px #ccc;
        }

        .card img {
            width: 100%;
            height: 180px;
            object-fit: contain;
            border-radius: 8px;
            background: #f8f9fa;
        }

        .price {
            color: green;
            font-weight: bold;
        }

        .exchange {
            color: #245574;
            font-weight: bold;
        }

        .details-button,
        .message-button {
            display: block;
            text-align: center;
            padding: 11px;
            margin-top: 12px;
            border-radius: 7px;
            text-decoration: none;
            color: white;
        }

        .details-button {
            background: #173b57;
        }

        .details-button:hover {
            background: #245574;
        }

        .message-button {
            background: #16845b;
        }

        .message-button:hover {
            background: #116b49;
        }

        .own-phone {
            display: block;
            text-align: center;
            background: #e8f1f7;
            color: #173b57;
            padding: 11px;
            margin-top: 12px;
            border-radius: 7px;
        }

        .no-phones {
            text-align: center;
            color: #666;
            grid-column: 1 / -1;
            background: white;
            padding: 25px;
            border-radius: 10px;
        }

        footer {
            text-align: center;
            padding: 20px;
            margin-top: 30px;
            background: #173b57;
            color: white;
        }
    </style>
</head>

<body>

    <div class="top-bar">
        <a href="index.php" class="home-button">
            🏠 العودة إلى الرئيسية
        </a>
    </div>

    <h1>الهواتف المعروضة للبيع والتبادل</h1>

    <div class="container">

        <?php if (count($phones) > 0): ?>

            <?php foreach ($phones as $phone): ?>

                <div class="card">

                    <!-- صورة الهاتف -->
                    <?php if (!empty($phone['image'])): ?>

                        <img
                            src="<?= htmlspecialchars($phone['image'], ENT_QUOTES, 'UTF-8') ?>"
                            alt="صورة الهاتف"
                            loading="lazy"
                        >

                    <?php else: ?>

                        <p>لا توجد صورة لهذا الهاتف</p>

                    <?php endif; ?>

                    <!-- اسم الهاتف -->
                    <h3>
                        <?= htmlspecialchars($phone['brand'], ENT_QUOTES, 'UTF-8') ?>
                        <?= htmlspecialchars($phone['model'], ENT_QUOTES, 'UTF-8') ?>
                    </h3>

                    <!-- حالة الهاتف -->
                    <p>
                        الحالة:
                        <?= htmlspecialchars($phone['phone_condition'], ENT_QUOTES, 'UTF-8') ?>
                    </p>

                    <!-- السعر أو التبادل -->
                    <?php if ($phone['listing_type'] === 'exchange'): ?>

                        <p class="exchange">
                            نوع العرض: متاح للتبادل
                        </p>

                    <?php else: ?>

                        <p class="price">
                            السعر:
                            <?= htmlspecialchars((string)$phone['price'], ENT_QUOTES, 'UTF-8') ?>
                            $
                        </p>

                    <?php endif; ?>

                    <!-- الوصف -->
                    <p>
                        <?= htmlspecialchars($phone['description'], ENT_QUOTES, 'UTF-8') ?>
                    </p>

                    <!-- نوع الإعلان -->
                    <p>
                        نوع الإعلان:
                        <?= $phone['listing_type'] === 'exchange' ? 'تبادل' : 'بيع' ?>
                    </p>

                    <!-- صاحب الإعلان -->
                    <p>
                        صاحب الإعلان:
                        <?= htmlspecialchars($phone['full_name'], ENT_QUOTES, 'UTF-8') ?>
                    </p>

                    <!-- زر التفاصيل -->
                    <a
                        href="phone_details.php?id=<?= (int)$phone['id'] ?>"
                        class="details-button"
                    >
                        عرض التفاصيل
                    </a>

                    <!-- زر مراسلة صاحب الهاتف -->
                    <?php if ($currentUserId > 0): ?>

                        <?php if ($currentUserId !== (int)$phone['user_id']): ?>

                            <a
                                href="messages.php?phone_id=<?= (int)$phone['id'] ?>"
                                class="message-button"
                            >
                                ✉ مراسلة صاحب الهاتف
                            </a>

                        <?php else: ?>

                            <div class="own-phone">
                                هذا إعلانك
                            </div>

                        <?php endif; ?>

                    <?php else: ?>

                        <a
                            href="login.php"
                            class="message-button"
                        >
                            ✉ سجل الدخول لمراسلة صاحب الهاتف
                        </a>

                    <?php endif; ?>

                </div>

            <?php endforeach; ?>

        <?php else: ?>

            <p class="no-phones">
                لا توجد هواتف معروضة حالياً.
            </p>

        <?php endif; ?>

    </div>

    <footer>
        جميع الحقوق محفوظة © 2026
    </footer>

</body>
</html>

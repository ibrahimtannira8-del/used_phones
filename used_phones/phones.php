<?php
require_once "Db.php";

$stmt = $conn->prepare("
    SELECT phones.*, users.full_name
    FROM phones
    JOIN users ON phones.user_id = users.id
    WHERE phones.status = 'available'
    ORDER BY phones.created_at DESC
");

$stmt->execute();
$phones = $stmt->fetchAll();
?><!DOCTYPE html><html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>الهواتف المعروضة</title>
    <style>
        body {
            font-family: Arial;
            background: #f4f6f9;
            margin: 0;
            padding: 20px;
        }    h1 {
        text-align: center;
        color: #222;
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
    }

    .price {
        color: green;
        font-weight: bold;
    }

    a {
        display: inline-block;
        background: #007bff;
        color: white;
        padding: 10px;
        text-decoration: none;
        border-radius: 5px;
        margin-top: 10px;
    }
</style>

</head><body><h1>الهواتف المعروضة للبيع والتبادل</h1><div class="container"><?php foreach ($phones as $phone): ?><div class="card">

    <?php if (!empty($phone['image'])): ?>
        <img src="<?= htmlspecialchars($phone['image']) ?>" alt="صورة الهاتف">
    <?php endif; ?>

    <h3>
        <?= htmlspecialchars($phone['brand']) ?>
        <?= htmlspecialchars($phone['model']) ?>
    </h3>

    <p>
        الحالة:
        <?= htmlspecialchars($phone['phone_condition']) ?>
    </p>

    <p class="price">
        السعر: <?= htmlspecialchars($phone['price']) ?>
    </p>

    <p>
        <?= htmlspecialchars($phone['description']) ?>
    </p>

    <p>
        نوع الإعلان:
        <?= htmlspecialchars($phone['listing_type']) ?>
    </p>

    <p>
        صاحب الإعلان:
        <?= htmlspecialchars($phone['full_name']) ?>
    </p>

</div>

<?php endforeach; ?></div></body>
</html>
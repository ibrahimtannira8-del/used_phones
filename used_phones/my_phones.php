<?php
session_start();
require_once 'db.php';

// التأكد من تسجيل الدخول
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// جلب الهواتف الخاصة بالمستخدم الحالي فقط
try {
    $stmt = $conn->prepare("SELECT * FROM phones WHERE user_id = ? ORDER BY id DESC");
    $stmt->execute([$user_id]);
    $phones = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $phones = [];
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>هواتفي - متجر الهواتف</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
</head>
<body class="bg-light">

    <!-- شريط التنقل العلوي -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="index.php">متجر الهواتف</a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="index.php">الرئيسية</a>
                <a class="nav-link" href="add_phone.php">إضافة هاتف</a>
                <a class="nav-link active" href="my_phones.php">هواتفي</a>
                <a class="nav-link" href="exchange.php">الاستبدال</a>
                <a class="nav-link text-danger" href="logout.php">تسجيل خروج</a>
            </div>
        </div>
    </nav>

    <!-- محتوى الصفحة -->
    <div class="container mt-5">
        <h2 class="mb-4 text-center">هواتفي المعروضة للبيع</h2>

        <?php if (empty($phones)): ?>
            <div class="alert alert-info text-center">
                لم تقم بإضافة أي هواتف للبيع حتى الآن. <a href="add_phone.php" class="alert-link">أضف هاتفاً الآن</a>
            </div>
        <?php else: ?>
            <div class="row">
                <?php foreach ($phones as $phone): ?>
                    <div class="col-md-4 mb-4">
                        <div class="card shadow-sm h-100">
                            <div class="card-body">
                                <h5 class="card-title text-primary"><?php echo htmlspecialchars($phone['name']); ?></h5>
                                <h6 class="card-subtitle mb-2 text-success fw-bold"><?php echo htmlspecialchars($phone['price']); ?> $</h6>
                                <p class="card-text"><?php echo nl2br(htmlspecialchars($phone['description'])); ?></p>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

</body>
</html>
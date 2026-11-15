<?php
// إظهار أي أخطاء برمجية إن وجدت
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
require_once 'db.php';

// التأكد من تسجيل الدخول
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = trim($_POST['name']);
    $price = trim($_POST['price']);
    $description = trim($_POST['description']);
    $user_id = $_SESSION['user_id'];

    if (!empty($name) && !empty($price) && !empty($description)) {
        try {
            $stmt = $conn->prepare("INSERT INTO phones (user_id, name, price, description) VALUES (?, ?, ?, ?)");
            if ($stmt->execute([$user_id, $name, $price, $description])) {
                $success = "تم إضافة الهاتف بنجاح!";
            } else {
                $error = "حدث خطأ أثناء إضافة الهاتف، حاول مرة أخرى.";
            }
        } catch (PDOException $e) {
            $error = "خطأ في قاعدة البيانات: " . $e->getMessage();
        }
    } else {
        $error = "الرجاء تعبئة جميع الحقول المطلوبة!";
    }
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>إضافة هاتف جديد - متجر الهواتف</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
</head>
<body class="bg-light">

    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="index.php">متجر الهواتف</a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="index.php">الرئيسية</a>
                <a class="nav-link active" href="add_phone.php">إضافة هاتف</a>
                <a class="nav-link" href="my_phones.php">هواتفي</a>
                <a class="nav-link" href="exchange.php">الاستبدال</a>
                <a class="nav-link text-danger" href="logout.php">تسجيل خروج</a>
            </div>
        </div>
    </nav>

    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="card shadow">
                    <div class="card-body">
                        <h3 class="text-center mb-4">إضافة هاتف جديد للبيع</h3>

                        <?php if (!empty($error)): ?>
                            <div class="alert alert-danger"><?php echo $error; ?></div>
                        <?php endif; ?>

                        <?php if (!empty($success)): ?>
                            <div class="alert alert-success"><?php echo $success; ?></div>
                        <?php endif; ?>

                        <form method="POST">
                            <div class="mb-3">
                                <label class="form-label">اسم الهاتف (الماركة والموديل)</label>
                                <input type="text" name="name" class="form-control" required placeholder="مثال: Samsung Galaxy A52">
                            </div>
                            <div class="mb-3">
                                <label class="form-label">السعر ($)</label>
                                <input type="number" step="0.01" name="price" class="form-control" required placeholder="مثال: 200">
                            </div>
                            <div class="mb-3">
                                <label class="form-label">تفاصيل وصف الهاتف</label>
                                <textarea name="description" class="form-control" rows="4" required placeholder="اكتب حالة الهاتف، الذاكرة، واللون..."></textarea>
                            </div>
                            <button type="submit" class="btn btn-primary w-100">نشر الهاتف</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

</body>
</html>
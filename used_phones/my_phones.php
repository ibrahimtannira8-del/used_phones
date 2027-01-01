
<?php
session_start();
require_once 'db.php';

// التأكد من تسجيل الدخول
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = (int) $_SESSION['user_id'];

$message = '';
$message_type = 'success';

// إنشاء رمز الحماية
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// معالجة حذف الهاتف
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_phone'])) {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        $message = 'طلب غير صالح.';
        $message_type = 'danger';

    } else {

        $phone_id = (int) $_POST['phone_id'];

        try {
            $delete = $conn->prepare("
                DELETE FROM phones
                WHERE id = ? AND user_id = ?
            ");

            $delete->execute([$phone_id, $user_id]);

            if ($delete->rowCount() > 0) {
                $message = 'تم حذف الهاتف بنجاح.';
            } else {
                $message = 'لم يتم العثور على الهاتف أو أنه لا يخص حسابك.';
                $message_type = 'warning';
            }

        } catch (PDOException $e) {
            $message = 'تعذر حذف الهاتف. قد يكون مرتبطاً ببيانات أخرى.';
            $message_type = 'danger';
        }
    }
}

// جلب هواتف المستخدم
try {
    $stmt = $conn->prepare("
        SELECT *
        FROM phones
        WHERE user_id = ?
        ORDER BY id DESC
    ");

    $stmt->execute([$user_id]);
    $phones = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    $phones = [];
    $message = 'حدث خطأ أثناء جلب الهواتف.';
    $message_type = 'danger';
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>هواتفي - متجر الهواتف</title>

    <link rel="stylesheet"
          href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">

    <style>
        body {
            font-family: Arial, sans-serif;
        }

        .card-img-top {
            height: 200px;
            object-fit: contain;
            padding: 10px;
        }

        .card {
            transition: 0.2s;
        }

        .card:hover {
            transform: translateY(-3px);
        }

        .delete-button {
            width: 100%;
        }
    </style>

</head>

<body class="bg-light">

    <!-- القائمة الرئيسية -->

    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">

        <div class="container">

            <a class="navbar-brand" href="index.php">
                متجر الهواتف
            </a>

            <div class="navbar-nav ms-auto">

                <a class="nav-link" href="index.php">الرئيسية</a>

                <a class="nav-link" href="add_phone.php">
                    إضافة هاتف
                </a>

                <a class="nav-link active" href="my_phones.php">
                    هواتفي
                </a>

                <a class="nav-link" href="exchange.php">
                    الاستبدال
                </a>

                <a class="nav-link text-danger" href="logout.php">
                    تسجيل خروج
                </a>

            </div>

        </div>

    </nav>


    <div class="container mt-5">

        <h2 class="mb-4 text-center">
            هواتفي المعروضة للبيع
        </h2>


        <!-- رسائل النظام -->

        <?php if (!empty($message)): ?>

            <div class="alert alert-<?php echo $message_type; ?> text-center">
                <?php echo htmlspecialchars($message); ?>
            </div>

        <?php endif; ?>


        <?php if (empty($phones)): ?>

            <div class="alert alert-info text-center">

                لم تقم بإضافة أي هواتف حتى الآن.

                <a href="add_phone.php" class="alert-link">
                    أضف هاتفاً الآن
                </a>

            </div>

        <?php else: ?>

            <div class="row">

                <?php foreach ($phones as $phone): ?>

                    <div class="col-md-4 mb-4">

                        <div class="card shadow-sm h-100">

                            <!-- صورة الهاتف -->

                            <?php if (!empty($phone['image'])): ?>

                                <img
                                    src="<?php echo htmlspecialchars($phone['image']); ?>"
                                    class="card-img-top"
                                    alt="صورة الهاتف"
                                >

                            <?php else: ?>

                                <div class="text-center p-4 bg-light">
                                    لا توجد صورة لهذا الهاتف
                                </div>

                            <?php endif; ?>


                            <div class="card-body">

                                <!-- اسم الهاتف -->

                                <h5 class="card-title text-primary">

                                    <?php
                                    echo htmlspecialchars(
                                        $phone['brand'] . ' ' . $phone['model']
                                    );
                                    ?>

                                </h5>


                                <!-- السعر -->

                                <h6 class="text-success fw-bold">

                                    السعر:
                                    <?php echo htmlspecialchars((string)$phone['price']); ?> $

                                </h6>


                                <!-- حالة الهاتف -->

                                <p class="card-text">

                                    <strong>الحالة:</strong>

                                    <?php
                                    echo htmlspecialchars($phone['phone_condition']);
                                    ?>

                                </p>


                                <!-- الوصف -->

                                <p class="card-text">

                                    <strong>الوصف:</strong>

                                    <?php
                                    echo nl2br(htmlspecialchars($phone['description']));
                                    ?>

                                </p>


                                <!-- نوع الإعلان -->

                                <p class="card-text">

                                    <strong>نوع الإعلان:</strong>

                                    <?php
                                    echo htmlspecialchars($phone['listing_type']);
                                    ?>

                                </p>


                                <!-- حالة الإعلان -->

                                <p class="card-text">

                                    <strong>حالة الإعلان:</strong>

                                    <?php
                                    echo htmlspecialchars($phone['status']);
                                    ?>

                                </p>


                                <!-- عرض التفاصيل -->

                                <a
                                    href="phone_details.php?id=<?php echo (int)$phone['id']; ?>"
                                    class="btn btn-primary w-100 mb-2"
                                >
                                    عرض التفاصيل
                                </a>


                                <!-- حذف الهاتف -->

                                <form
                                    method="POST"
                                    onsubmit="return confirm('هل أنت متأكد من حذف هذا الهاتف؟');"
                                >

                                    <input
                                        type="hidden"
                                        name="phone_id"
                                        value="<?php echo (int)$phone['id']; ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="csrf_token"
                                        value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>"
                                    >

                                    <button
                                        type="submit"
                                        name="delete_phone"
                                        class="btn btn-danger delete-button"
                                    >
                                        🗑️ حذف الهاتف
                                    </button>

                                </form>

                            </div>

                        </div>

                    </div>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>

    </div>

</body>
</html>

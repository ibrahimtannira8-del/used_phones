
<?php
session_start();
require_once 'db.php';

// التأكد من تسجيل الدخول
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $brand = trim($_POST['brand'] ?? '');
    $model = trim($_POST['model'] ?? '');
    $condition = trim($_POST['phone_condition'] ?? '');
    $listing_type = trim($_POST['listing_type'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $price = 0;

    $destination = '';

    // التحقق من البيانات
    if ($brand === '' || $model === '' || $condition === '' || $description === '') {
        $error = 'يرجى تعبئة جميع الحقول المطلوبة.';
    } elseif (!in_array($listing_type, ['sale', 'exchange'], true)) {
        $error = 'نوع الإعلان غير صحيح.';
    } elseif ($listing_type === 'sale') {

        if (!isset($_POST['price']) || !is_numeric($_POST['price']) || (float)$_POST['price'] <= 0) {
            $error = 'يرجى إدخال سعر صحيح للهاتف.';
        } else {
            $price = (float)$_POST['price'];
        }
    }

    // التحقق من الصورة
    if ($error === '') {

        if (!isset($_FILES['image']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
            $error = 'يرجى اختيار صورة للهاتف.';
        } elseif ($_FILES['image']['size'] > 5 * 1024 * 1024) {
            $error = 'حجم الصورة يجب ألا يتجاوز 5 ميجابايت.';
        } else {

            $allowedTypes = [
                'image/jpeg' => 'jpg',
                'image/png'  => 'png',
                'image/webp' => 'webp'
            ];

            $fileInfo = finfo_open(FILEINFO_MIME_TYPE);
            $mimeType = finfo_file($fileInfo, $_FILES['image']['tmp_name']);
            finfo_close($fileInfo);

            if (!isset($allowedTypes[$mimeType])) {
                $error = 'صيغة الصورة غير مدعومة. استخدم JPG أو PNG أو WEBP.';
            } else {

                $uploadDir = __DIR__ . '/uploads/phones/';

                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0777, true);
                }

                $fileName = 'phone_' . uniqid() . '.' . $allowedTypes[$mimeType];

                $destination = $uploadDir . $fileName;
                $imagePath = 'uploads/phones/' . $fileName;

                if (!move_uploaded_file($_FILES['image']['tmp_name'], $destination)) {
                    $error = 'فشل رفع الصورة. حاول مرة أخرى.';
                }
            }
        }
    }

    // حفظ الهاتف في قاعدة البيانات
    if ($error === '') {

        try {

            $sql = "INSERT INTO phones
                    (user_id, brand, model, phone_condition, price,
                     description, image, listing_type, status)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";

            $stmt = $conn->prepare($sql);

            $stmt->execute([
                $_SESSION['user_id'],
                $brand,
                $model,
                $condition,
                $price,
                $description,
                $imagePath,
                $listing_type,
                'available'
            ]);

            $success = 'تم نشر الهاتف بنجاح!';

        } catch (PDOException $e) {

            // حذف الصورة إذا فشل الحفظ
            if ($destination !== '' && file_exists($destination)) {
                unlink($destination);
            }

            // رسالة مؤقتة لمعرفة سبب الخطأ أثناء التجربة
            $error = 'سبب الخطأ: ' . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>إضافة هاتف جديد</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.rtl.min.css" rel="stylesheet">

    <style>
        body {
            background: #f4f6f9;
            font-family: Arial, sans-serif;
        }

        .form-container {
            max-width: 650px;
            margin: 40px auto;
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 3px 15px rgba(0,0,0,0.08);
        }

        h2 {
            color: #173b57;
            text-align: center;
            margin-bottom: 25px;
        }

        .btn-primary {
            background: #173b57;
            border: none;
        }

        .btn-primary:hover {
            background: #245574;
        }
    </style>
</head>

<body>

<div class="container">

    <div class="form-container">

        <h2>إضافة هاتف جديد</h2>

        <?php if ($error !== ''): ?>
            <div class="alert alert-danger">
                <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <?php if ($success !== ''): ?>
            <div class="alert alert-success">
                <?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data">

            <div class="mb-3">
                <label class="form-label">الشركة المصنعة</label>
                <input type="text" name="brand" class="form-control"
                       value="<?= htmlspecialchars($_POST['brand'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                       required>
            </div>

            <div class="mb-3">
                <label class="form-label">موديل الهاتف</label>
                <input type="text" name="model" class="form-control"
                       value="<?= htmlspecialchars($_POST['model'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                       required>
            </div>

            <div class="mb-3">
                <label class="form-label">حالة الهاتف</label>
                <select name="phone_condition" class="form-select" required>
                    <option value="">اختر حالة الهاتف</option>
                    <option value="ممتاز">ممتاز</option>
                    <option value="جيد جداً">جيد جداً</option>
                    <option value="جيد">جيد</option>
                </select>
            </div>

            <div class="mb-3">
                <label class="form-label">نوع الإعلان</label>
                <select name="listing_type" id="listing_type"
                        class="form-select" required>
                    <option value="sale">للبيع</option>
                    <option value="exchange">للتبادل</option>
                </select>
            </div>

            <div class="mb-3" id="price_box">
                <label class="form-label">السعر بالدولار</label>
                <input type="number" name="price" id="price"
                       class="form-control" min="1" step="0.01">
            </div>

            <div class="mb-3">
                <label class="form-label">وصف الهاتف</label>
                <textarea name="description" class="form-control"
                          rows="4" required><?= htmlspecialchars($_POST['description'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
            </div>

            <div class="mb-3">
                <label class="form-label">صورة الهاتف</label>
                <input type="file" name="image" class="form-control"
                       accept="image/jpeg,image/png,image/webp" required>
                <small class="text-muted">الحد الأقصى 5 ميجابايت.</small>
            </div>

            <button type="submit" class="btn btn-primary w-100">
                نشر الهاتف
            </button>

            <a href="index.php" class="btn btn-secondary w-100 mt-2">
                العودة للرئيسية
            </a>

        </form>

    </div>

</div>

<script>
const listingType = document.getElementById('listing_type');
const priceBox = document.getElementById('price_box');
const priceInput = document.getElementById('price');

function updatePriceField() {
    if (listingType.value === 'exchange') {
        priceBox.style.display = 'none';
        priceInput.required = false;
        priceInput.value = '';
    } else {
        priceBox.style.display = 'block';
        priceInput.required = true;
    }
}

listingType.addEventListener('change', updatePriceField);
updatePriceField();
</script>

</body>
</html>


<?php
session_start();
require_once "db.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$error = '';
$success = '';

function safe($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// إضافة تقييم جديد
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $reviewed_id = (int)($_POST['reviewed_id'] ?? 0);
    $rating = (int)($_POST['rating'] ?? 0);
    $comment = trim($_POST['comment'] ?? '');

    if ($reviewed_id <= 0) {
        $error = 'يرجى اختيار المستخدم المراد تقييمه.';
    } elseif ($reviewed_id == $user_id) {
        $error = 'لا يمكنك تقييم نفسك.';
    } elseif ($rating < 1 || $rating > 5) {
        $error = 'يرجى اختيار تقييم من نجمة إلى خمس نجوم.';
    } elseif ($comment === '') {
        $error = 'يرجى كتابة تعليق قبل إرسال التقييم.';
    } else {

        try {
            // التأكد من وجود المستخدم
            $check = $conn->prepare("SELECT id FROM users WHERE id = ?");
            $check->execute([$reviewed_id]);

            if (!$check->fetch()) {
                $error = 'المستخدم الذي اخترته غير موجود.';
            } else {

                $stmt = $conn->prepare("
                    INSERT INTO reviews
                    (reviewer_id, reviewed_id, rating, comment)
                    VALUES (?, ?, ?, ?)
                ");

                $stmt->execute([
                    $user_id,
                    $reviewed_id,
                    $rating,
                    $comment
                ]);

                header("Location: reviews.php?success=1");
                exit();
            }

        } catch (PDOException $e) {
            $error = 'تعذر إرسال التقييم. يرجى المحاولة مرة أخرى.';
        }
    }
}

if (isset($_GET['success'])) {
    $success = 'تم إرسال تقييمك بنجاح.';
}

// جلب المستخدمين باستثناء المستخدم الحالي
$stmt = $conn->prepare("
    SELECT id, full_name
    FROM users
    WHERE id != ?
    ORDER BY full_name ASC
");
$stmt->execute([$user_id]);
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

// جلب جميع التقييمات
$stmt = $conn->query("
    SELECT
        r.*,
        reviewer.full_name AS reviewer_name,
        reviewed.full_name AS reviewed_name
    FROM reviews r
    JOIN users reviewer ON r.reviewer_id = reviewer.id
    JOIN users reviewed ON r.reviewed_id = reviewed.id
    ORDER BY r.created_at DESC
");
$reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);

// حساب متوسط التقييمات وعددها
$stmt = $conn->query("
    SELECT
        COUNT(*) AS total_reviews,
        AVG(rating) AS average_rating
    FROM reviews
");
$stats = $stmt->fetch(PDO::FETCH_ASSOC);

$totalReviews = (int)$stats['total_reviews'];
$averageRating = $stats['average_rating'] !== null
    ? number_format((float)$stats['average_rating'], 1)
    : '0.0';

?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>التقييمات - متجر الهواتف</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.rtl.min.css" rel="stylesheet">

    <style>
        body {
            background: #f2f5f9;
            font-family: Arial, sans-serif;
        }

        .navbar {
            background: #173b57;
        }

        .navbar-brand {
            color: white;
            font-weight: bold;
        }

        .navbar .nav-link {
            color: white;
            margin-right: 10px;
        }

        .navbar .nav-link:hover {
            color: #d5e8f5;
        }

        .page-title {
            color: #173b57;
            font-weight: bold;
        }

        .main-card {
            background: white;
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.06);
            margin-bottom: 25px;
        }

        .stat-card {
            background: white;
            border-radius: 12px;
            padding: 22px;
            text-align: center;
            box-shadow: 0 3px 12px rgba(0,0,0,0.06);
            height: 100%;
        }

        .stat-number {
            color: #173b57;
            font-size: 28px;
            font-weight: bold;
        }

        .stars {
            color: #f5b400;
            font-size: 22px;
            letter-spacing: 2px;
        }

        .review-card {
            background: white;
            border-radius: 12px;
            padding: 22px;
            margin-bottom: 15px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.05);
            border-right: 4px solid #245574;
        }

        .review-name {
            color: #173b57;
            font-weight: bold;
        }

        .review-date {
            color: #777;
            font-size: 13px;
        }

        .btn-main {
            background: #173b57;
            color: white;
            border: none;
        }

        .btn-main:hover {
            background: #245574;
            color: white;
        }

        .section-title {
            color: #173b57;
            font-weight: bold;
            margin-bottom: 20px;
        }

        footer {
            background: #173b57;
            color: white;
            text-align: center;
            padding: 15px;
            margin-top: 35px;
        }
    </style>
</head>

<body>

<!-- شريط التنقل -->
<nav class="navbar navbar-expand-lg">
    <div class="container">

        <a class="navbar-brand" href="index.php">
            متجر الهواتف
        </a>

        <button class="navbar-toggler bg-light" type="button"
                data-bs-toggle="collapse" data-bs-target="#navbarMenu">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarMenu">

            <ul class="navbar-nav me-auto">

                <li class="nav-item">
                    <a class="nav-link" href="index.php">الرئيسية</a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="phones.php">الهواتف المعروضة</a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="my_phones.php">هواتفي</a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="reviews.php">التقييمات</a>
                </li>

            </ul>

        </div>
    </div>
</nav>


<div class="container py-4">

    <h2 class="page-title mb-4">تقييمات المستخدمين</h2>

    <!-- رسائل النجاح والخطأ -->
    <?php if ($error !== ''): ?>
        <div class="alert alert-danger">
            <?= safe($error) ?>
        </div>
    <?php endif; ?>

    <?php if ($success !== ''): ?>
        <div class="alert alert-success">
            <?= safe($success) ?>
        </div>
    <?php endif; ?>


    <!-- إحصائيات التقييمات -->
    <div class="row g-3 mb-4">

        <div class="col-md-6">
            <div class="stat-card">
                <div class="text-muted">إجمالي التقييمات</div>
                <div class="stat-number">
                    <?= $totalReviews ?>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="stat-card">
                <div class="text-muted">متوسط التقييمات</div>
                <div class="stat-number">
                    <?= safe($averageRating) ?> / 5
                </div>
                <div class="stars">★★★★★</div>
            </div>
        </div>

    </div>


    <!-- نموذج إضافة تقييم -->
    <div class="main-card">

        <h4 class="section-title">أرسل تقييماً لمستخدم</h4>

        <form method="POST" action="reviews.php">

            <div class="mb-3">

                <label class="form-label">اختر المستخدم</label>

                <select name="reviewed_id" class="form-select" required>

                    <option value="">اختر المستخدم المراد تقييمه</option>

                    <?php foreach ($users as $user): ?>

                        <option value="<?= (int)$user['id'] ?>">
                            <?= safe($user['full_name']) ?>
                        </option>

                    <?php endforeach; ?>

                </select>

            </div>


            <div class="mb-3">

                <label class="form-label">التقييم</label>

                <select name="rating" class="form-select" required>

                    <option value="">اختر عدد النجوم</option>
                    <option value="1">★ - ضعيف</option>
                    <option value="2">★★ - مقبول</option>
                    <option value="3">★★★ - جيد</option>
                    <option value="4">★★★★ - جيد جداً</option>
                    <option value="5">★★★★★ - ممتاز</option>

                </select>

            </div>


            <div class="mb-3">

                <label class="form-label">التعليق</label>

                <textarea name="comment"
                          class="form-control"
                          rows="4"
                          placeholder="اكتب رأيك عن المستخدم..."
                          required></textarea>

            </div>


            <button type="submit" class="btn btn-main px-4">
                إرسال التقييم
            </button>

        </form>

    </div>


    <!-- التقييمات السابقة -->
    <h4 class="section-title mt-4">التقييمات السابقة</h4>

    <?php if (count($reviews) > 0): ?>

        <?php foreach ($reviews as $review): ?>

            <div class="review-card">

                <div class="d-flex justify-content-between flex-wrap gap-2">

                    <div>
                        <span class="review-name">
                            <?= safe($review['reviewer_name']) ?>
                        </span>

                        <span class="text-muted"> قيّم المستخدم </span>

                        <span class="review-name">
                            <?= safe($review['reviewed_name']) ?>
                        </span>
                    </div>

                    <div class="review-date">
                        <?= safe(date('Y-m-d', strtotime($review['created_at']))) ?>
                    </div>

                </div>

                <div class="stars mt-2">
                    <?= str_repeat('★', (int)$review['rating']) ?>
                    <span class="text-muted">
                        <?= (int)$review['rating'] ?>/5
                    </span>
                </div>

                <p class="mt-3 mb-0">
                    <?= nl2br(safe($review['comment'])) ?>
                </p>

            </div>

        <?php endforeach; ?>

    <?php else: ?>

        <div class="alert alert-info text-center">
            لا توجد تقييمات حتى الآن.
            كن أول من يضيف تقييماً!
        </div>

    <?php endif; ?>

</div>


<footer>
    جميع الحقوق محفوظة © متجر الهواتف
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>

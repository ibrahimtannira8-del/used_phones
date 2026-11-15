<?php
session_start();
require_once "db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$userId = (int) $_SESSION["user_id"];
$message = "";

// إرسال تقييم جديد
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $reviewedId = (int) ($_POST["reviewed_id"] ?? 0);
    $rating = (int) ($_POST["rating"] ?? 0);
    $comment = trim($_POST["comment"] ?? "");

    if ($reviewedId <= 0 || $rating < 1 || $rating > 5) {
        $message = "يرجى اختيار المستخدم والتقييم بشكل صحيح.";
    } elseif ($reviewedId === $userId) {
        $message = "لا يمكنك تقييم نفسك.";
    } else {
        $stmt = $conn->prepare(
            "INSERT INTO reviews
            (reviewer_id, reviewed_id, rating, comment)
            VALUES (?, ?, ?, ?)"
        );

        $stmt->execute([
            $userId,
            $reviewedId,
            $rating,
            $comment
        ]);

        $message = "تم إرسال التقييم بنجاح.";
    }
}

// جلب المستخدمين
$stmt = $conn->prepare(
    "SELECT id, full_name FROM users WHERE id != ?"
);

$stmt->execute([$userId]);
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);
// جلب التقييمات
$stmt = $conn->prepare(
    "SELECT r.*, 
            reviewer.full_name AS reviewer_name,
            reviewed.full_name AS reviewed_name
     FROM reviews r
     JOIN users reviewer ON r.reviewer_id = reviewer.id
     JOIN users reviewed ON r.reviewed_id = reviewed.id
     ORDER BY r.created_at DESC"
);

$stmt->execute();
$reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تقييمات المستخدمين</title>
</head>
<body>

<h1>تقييم المستخدمين</h1>

<?php if ($message !== ""): ?>
    <p><?= htmlspecialchars($message) ?></p>
<?php endif; ?>

<form method="POST">

    <label>اختر المستخدم</label>

    <select name="reviewed_id" required>
        <option value="">اختر المستخدم</option>

        <?php foreach ($users as $user): ?>
            <option value="<?= (int)$user["id"] ?>">
                <?= htmlspecialchars($user["full_name"]) ?>
            </option>
        <?php endforeach; ?>

    </select>

    <br><br>

    <label>التقييم</label>

    <select name="rating" required>
        <option value="">اختر عدد النجوم</option>
        <option value="5">⭐⭐⭐⭐⭐ ممتاز</option>
        <option value="4">⭐⭐⭐⭐ جيد جداً</option>
        <option value="3">⭐⭐⭐ جيد</option>
        <option value="2">⭐⭐ مقبول</option>
        <option value="1">⭐ ضعيف</option>
    </select>

    <br><br>

    <label>تعليقك</label>

    <textarea name="comment" rows="5" required></textarea>

    <br><br>

    <button type="submit">إرسال التقييم</button>

</form>
<hr>

<h2>تقييمات المستخدمين السابقة</h2>

<?php if (count($reviews) > 0): ?>

    <?php foreach ($reviews as $review): ?>

        <div style="
            background:#f2f5f9;
            padding:15px;
            margin:15px 0;
            border-radius:10px;
        ">

            <h3>
                <?= htmlspecialchars($review["reviewer_name"]) ?>
                قيّم:
                <?= htmlspecialchars($review["reviewed_name"]) ?>
            </h3>

            <p>
                التقييم:
                <?= str_repeat("⭐", (int)$review["rating"]) ?>
            </p>

            <p>
                <?= nl2br(htmlspecialchars($review["comment"])) ?>
            </p>

            <small>
                <?= htmlspecialchars($review["created_at"]) ?>
            </small>

        </div>

    <?php endforeach; ?>

<?php else: ?>

    <p>لا توجد تقييمات حتى الآن.</p>

<?php endif; ?>

</body>
</html>
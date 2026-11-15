PHP

<?php
session_start();
require_once "db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$userId = (int) $_SESSION["user_id"];

$success = "";
$error = "";

// إرسال رسالة
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $phoneId = filter_input(INPUT_POST, "phone_id", FILTER_VALIDATE_INT);
    $message = trim($_POST["message"] ?? "");

    if (!$phoneId || $message === "") {
        $error = "يرجى اختيار الهاتف وكتابة الرسالة.";
    } else {
        // معرفة صاحب الهاتف
        $stmt = $conn->prepare(
            "SELECT id, user_id FROM phones WHERE id = ?"
        );
        $stmt->execute([$phoneId]);
        $phone = $stmt->fetch();

        if (!$phone) {
            $error = "الهاتف غير موجود.";
        } elseif ((int)$phone["user_id"] === $userId) {
            $error = "لا يمكنك مراسلة نفسك.";
        } else {
            // حفظ الرسالة
            $stmt = $conn->prepare(
                "INSERT INTO messages
                (sender_id, receiver_id, phone_id, message, is_read, created_at)
                VALUES (?, ?, ?, ?, 0, NOW())"
            );

            $stmt->execute([
                $userId,
                $phone["user_id"],
                $phoneId,
                $message
            ]);

            $success = "تم إرسال الرسالة بنجاح.";
        }
    }
}

// جلب الهواتف المعروضة من المستخدمين الآخرين
$stmt = $conn->prepare(
    "SELECT p.id, p.brand, p.model, u.full_name
     FROM phones p
     JOIN users u ON p.user_id = u.id
     WHERE p.user_id != ?
     ORDER BY p.id DESC"
);
$stmt->execute([$userId]);
$phones = $stmt->fetchAll();

// جلب الرسائل الواردة والمرسلة
$stmt = $conn->prepare(
    "SELECT m.*, 
            s.full_name AS sender_name,
            r.full_name AS receiver_name,
            p.brand,
            p.model
     FROM messages m
     JOIN users s ON m.sender_id = s.id
     JOIN users r ON m.receiver_id = r.id
     LEFT JOIN phones p ON m.phone_id = p.id
     WHERE m.sender_id = ? OR m.receiver_id = ?
     ORDER BY m.created_at DESC"
);

$stmt->execute([$userId, $userId]);
$messages = $stmt->fetchAll();

function safe($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>الرسائل</title>

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    font-family: Tahoma, Arial;
    background: #f2f5f9;
    color: #263238;
}

header {
    background: #173b57;
    color: white;
    text-align: center;
    padding: 20px;
}

nav {
    background: #245574;
    padding: 15px;
    text-align: center;
}

nav a {
    color: white;
    text-decoration: none;
    margin: 8px;
}

.container {
    max-width: 850px;
    margin: 30px auto;
    padding: 15px;
}

.card {
    background: white;
    padding: 22px;
    margin-bottom: 25px;
    border-radius: 12px;
    box-shadow: 0 3px 12px #00000012;
}

h2 {
    color: #173b57;
    text-align: center;
}

label {
    display: block;
    margin: 15px 0 8px;
    font-weight: bold;
}

select, textarea {
    width: 100%;
    padding: 12px;
    border: 1px solid #ccd5df;
    border-radius: 7px;
    font-family: inherit;
    font-size: 15px;
}

button {
    width: 100%;
    padding: 13px;
    margin-top: 18px;
    background: #16845b;
    color: white;
    border: none;
    border-radius: 7px;
    font-size: 16px;
    cursor: pointer;
}

.message {
    background: #eef4f8;
    padding: 15px;
    margin: 12px 0;
    border-radius: 8px;
    line-height: 1.9;
}

.success {
    background: #d8f5e4;
    padding: 12px;
    border-radius: 7px;
}

.error {
    background: #ffe0e0;
    padding: 12px;
    border-radius: 7px;
}

footer {
    text-align: center;
    padding: 20px;
}
</style>
</head>

<body>

<header>
    <h1>منصة بيع وتبادل الهواتف الذكية المستعملة</h1>
    <p>التواصل بين المستخدمين</p>
</header>

<nav>
    <a href="index.php">الرئيسية</a>
    <a href="phones.php">الهواتف</a>
    <a href="exchange.php">التبادل</a>
    <a href="profile.php">ملفي الشخصي</a>
</nav>

<div class="container">

    <div class="card">

        <h2>إرسال رسالة جديدة</h2>

        <?php if ($success): ?>
            <p class="success"><?= safe($success) ?></p>
        <?php endif; ?>

        <?php if ($error): ?>
            <p class="error"><?= safe($error) ?></p>
        <?php endif; ?>

        <form method="POST">

            <label>اختر الهاتف الذي تريد الاستفسار عنه</label>

            <select name="phone_id" required>
                <option value="">اختر الهاتف</option>

                <?php foreach ($phones as $phone): ?>
                    <option value="<?= (int)$phone["id"] ?>">
                        <?= safe($phone["brand"]) ?>
                        <?= safe($phone["model"]) ?>
                        - <?= safe($phone["full_name"]) ?>
                    </option>
                <?php endforeach; ?>

            </select>

            <label>نص الرسالة</label>

            <textarea
                name="message"
                rows="5"
                maxlength="3000"
                required
                placeholder="اكتب رسالتك هنا..."
            ></textarea>

            <button type="submit">إرسال الرسالة</button>

        </form>

    </div>

    <div class="card">

        <h2>صندوق الرسائل</h2>

        <?php if (count($messages) > 0): ?>

            <?php foreach ($messages as $msg): ?>

                <div class="message">

                    <strong>
                        <?= (int)$msg["sender_id"] === $userId
                            ? "رسالة مرسلة إلى: " . safe($msg["receiver_name"])
                            : "رسالة واردة من: " . safe($msg["sender_name"]) ?>
                    </strong>

                    <p>
                        الهاتف:
                        <?= safe($msg["brand"] ?? "غير محدد") ?>
                        <?= safe($msg["model"] ?? "") ?>
                    </p>

                    <p><?= nl2br(safe($msg["message"])) ?></p>

                    <small>
                        <?= safe($msg["created_at"]) ?>
                    </small>

                </div>

            <?php endforeach; ?>

        <?php else: ?>

            <p>لا توجد رسائل حتى الآن.</p>

        <?php endif; ?>

    </div>

</div>

<footer>
    جميع الحقوق محفوظة © 2026
</footer>

</body>
</html>
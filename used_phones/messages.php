
<?php
session_start();
require_once "db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$userId = (int)$_SESSION["user_id"];

$success = "";
$error = "";

// إنشاء رمز حماية للنموذج
if (empty($_SESSION["messages_token"])) {
    $_SESSION["messages_token"] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION["messages_token"];

// معالجة الطلبات
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $submittedToken = $_POST["csrf_token"] ?? "";

    if (!hash_equals($csrfToken, $submittedToken)) {
        $error = "انتهت صلاحية الطلب. يرجى تحديث الصفحة والمحاولة مجدداً.";

    } elseif (($_POST["action"] ?? "") === "mark_read") {

        // تحديد الرسائل الواردة كمقروءة
        $stmt = $conn->prepare("
            UPDATE messages
            SET is_read = 1
            WHERE receiver_id = ? AND is_read = 0
        ");

        $stmt->execute([$userId]);

        header("Location: messages.php?read=1");
        exit;

    } else {

        // إرسال رسالة جديدة
        $phoneId = filter_var(
            $_POST["phone_id"] ?? null,
            FILTER_VALIDATE_INT
        );

        $message = trim($_POST["message"] ?? "");

        if (!$phoneId || $message === "") {
            $error = "يرجى اختيار الهاتف وكتابة الرسالة.";

        } elseif (strlen($message) > 3000) {
            $error = "الرسالة طويلة جداً. الحد الأقصى 3000 حرف.";

        } else {

            // معرفة صاحب الهاتف
            $stmt = $conn->prepare("
                SELECT id, user_id
                FROM phones
                WHERE id = ?
            ");

            $stmt->execute([$phoneId]);
            $phone = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$phone) {
                $error = "الهاتف غير موجود.";

            } elseif ((int)$phone["user_id"] === $userId) {
                $error = "لا يمكنك مراسلة نفسك.";

            } else {

                // حفظ الرسالة
                $stmt = $conn->prepare("
                    INSERT INTO messages
                    (sender_id, receiver_id, phone_id, message, is_read, created_at)
                    VALUES (?, ?, ?, ?, 0, NOW())
                ");

                $stmt->execute([
                    $userId,
                    (int)$phone["user_id"],
                    $phoneId,
                    $message
                ]);

                header("Location: messages.php?sent=1");
                exit;
            }
        }
    }
}

// رسائل النجاح
if (isset($_GET["sent"])) {
    $success = "تم إرسال الرسالة بنجاح.";
}

if (isset($_GET["read"])) {
    $success = "تم تحديد الرسائل الواردة كمقروءة.";
}

// جلب الهواتف الخاصة بالمستخدمين الآخرين
$stmt = $conn->prepare("
    SELECT p.id, p.brand, p.model, u.full_name
    FROM phones p
    JOIN users u ON p.user_id = u.id
    WHERE p.user_id != ?
    ORDER BY p.id DESC
");

$stmt->execute([$userId]);
$phones = $stmt->fetchAll(PDO::FETCH_ASSOC);

// عدد الرسائل الواردة غير المقروءة
$stmt = $conn->prepare("
    SELECT COUNT(*)
    FROM messages
    WHERE receiver_id = ? AND is_read = 0
");

$stmt->execute([$userId]);
$unreadCount = (int)$stmt->fetchColumn();

// جلب الرسائل الواردة والمرسلة
$stmt = $conn->prepare("
    SELECT
        m.*,
        s.full_name AS sender_name,
        r.full_name AS receiver_name,
        p.brand,
        p.model
    FROM messages m
    JOIN users s ON m.sender_id = s.id
    JOIN users r ON m.receiver_id = r.id
    LEFT JOIN phones p ON m.phone_id = p.id
    WHERE m.sender_id = ? OR m.receiver_id = ?
    ORDER BY m.created_at DESC
");

$stmt->execute([$userId, $userId]);
$messages = $stmt->fetchAll(PDO::FETCH_ASSOC);

// دالة حماية النصوص
function safe($value) {
    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        "UTF-8"
    );
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>الرسائل - متجر الهواتف</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.rtl.min.css" rel="stylesheet">

<style>

* {
    box-sizing: border-box;
}

body {
    margin: 0;
    font-family: Tahoma, Arial, sans-serif;
    background: #f2f5f9;
    color: #263238;
}

/* الشريط العلوي */

header {
    background: #173b57;
    color: white;
    text-align: center;
    padding: 18px;
}

header h1 {
    font-size: 23px;
    margin: 0;
}

header p {
    margin: 8px 0 0;
}

/* شريط التنقل */

nav {
    background: #245574;
    padding: 13px;
    text-align: center;
}

nav a {
    color: white;
    text-decoration: none;
    margin: 8px 10px;
    display: inline-block;
}

nav a:hover {
    color: #d5e8f5;
}

/* المحتوى */

.container {
    max-width: 900px;
    margin: 30px auto;
    padding: 15px;
}

/* البطاقات */

.card {
    background: white;
    padding: 25px;
    margin-bottom: 25px;
    border: none;
    border-radius: 12px;
    box-shadow: 0 3px 12px rgba(0,0,0,0.06);
}

h2 {
    color: #173b57;
    text-align: center;
    font-size: 23px;
    margin-bottom: 25px;
}

/* الحقول */

label {
    display: block;
    margin: 15px 0 8px;
    font-weight: bold;
}

select,
textarea {
    width: 100%;
    padding: 12px;
    border: 1px solid #ccd5df;
    border-radius: 7px;
    font-family: inherit;
    font-size: 15px;
}

textarea {
    resize: vertical;
}

/* الأزرار */

.btn-send {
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

.btn-send:hover {
    background: #116b49;
}

.btn-read {
    background: #173b57;
    color: white;
    border: none;
    border-radius: 7px;
    padding: 10px 18px;
    cursor: pointer;
}

.btn-read:hover {
    background: #245574;
}

/* عداد الرسائل */

.unread-box {
    background: #e8f1f7;
    color: #173b57;
    padding: 15px;
    border-radius: 8px;
    margin-bottom: 20px;
    text-align: center;
    font-weight: bold;
}

/* الرسائل */

.message {
    background: #f2f5f9;
    padding: 18px;
    margin: 15px 0;
    border-radius: 9px;
    border-right: 4px solid #245574;
    line-height: 1.9;
}

.message.unread {
    background: #e8f1f7;
    border-right-color: #16845b;
}

.message-header {
    color: #173b57;
    font-weight: bold;
    margin-bottom: 10px;
}

.message-text {
    background: white;
    padding: 12px;
    border-radius: 7px;
    margin: 12px 0;
    overflow-wrap: anywhere;
}

.message-date {
    color: #777;
    font-size: 13px;
}

.status {
    font-size: 13px;
    font-weight: bold;
}

.status-read {
    color: #16845b;
}

.status-unread {
    color: #c07812;
}

/* الرسائل الفارغة */

.empty {
    text-align: center;
    padding: 25px;
    color: #777;
    background: #f2f5f9;
    border-radius: 8px;
}

/* التنبيهات */

footer {
    background: #173b57;
    color: white;
    text-align: center;
    padding: 18px;
    margin-top: 35px;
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
    <a href="messages.php">الرسائل</a>
</nav>


<div class="container">

    <!-- التنبيهات -->

    <?php if ($success !== ""): ?>
        <div class="alert alert-success">
            <?= safe($success) ?>
        </div>
    <?php endif; ?>

    <?php if ($error !== ""): ?>
        <div class="alert alert-danger">
            <?= safe($error) ?>
        </div>
    <?php endif; ?>


    <!-- إرسال رسالة جديدة -->

    <div class="card">

        <h2>إرسال رسالة جديدة</h2>

        <?php if (count($phones) > 0): ?>

            <form method="POST" action="messages.php">

                <input type="hidden" name="csrf_token"
                       value="<?= safe($csrfToken) ?>">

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

                <button type="submit" class="btn-send">
                    إرسال الرسالة
                </button>

            </form>

        <?php else: ?>

            <div class="empty">
                لا توجد هواتف لمستخدمين آخرين حالياً.
            </div>

        <?php endif; ?>

    </div>


    <!-- صندوق الرسائل -->

    <div class="card">

        <h2>صندوق الرسائل</h2>

        <!-- الرسائل غير المقروءة -->

        <div class="unread-box">

            عدد الرسائل الجديدة:
            <?= $unreadCount ?>

        </div>

        <?php if ($unreadCount > 0): ?>

            <form method="POST" action="messages.php" class="mb-4">

                <input type="hidden" name="csrf_token"
                       value="<?= safe($csrfToken) ?>">

                <input type="hidden" name="action"
                       value="mark_read">

                <button type="submit" class="btn-read">
                    تحديد جميع الرسائل الواردة كمقروءة
                </button>

            </form>

        <?php endif; ?>


        <!-- عرض الرسائل -->

        <?php if (count($messages) > 0): ?>

            <?php foreach ($messages as $msg): ?>

                <?php
                $isSent = ((int)$msg["sender_id"] === $userId);
                $isRead = ((int)$msg["is_read"] === 1);
                ?>

                <div class="message <?= (!$isSent && !$isRead) ? 'unread' : '' ?>">

                    <div class="message-header">

                        <?php if ($isSent): ?>

                            <span>
                                رسالة مرسلة إلى:
                                <?= safe($msg["receiver_name"]) ?>
                            </span>

                        <?php else: ?>

                            <span>
                                رسالة واردة من:
                                <?= safe($msg["sender_name"]) ?>
                            </span>

                        <?php endif; ?>

                    </div>


                    <p>
                        <strong>الهاتف:</strong>

                        <?= safe($msg["brand"] ?? "غير محدد") ?>

                        <?= safe($msg["model"] ?? "") ?>
                    </p>


                    <div class="message-text">

                        <?= nl2br(safe($msg["message"])) ?>

                    </div>


                    <div class="d-flex justify-content-between flex-wrap gap-2">

                        <small class="message-date">
                            <?= safe($msg["created_at"]) ?>
                        </small>

                        <?php if ($isSent): ?>

                            <?php if ($isRead): ?>

                                <span class="status status-read">
                                    قرأها المستلم
                                </span>

                            <?php else: ?>

                                <span class="status status-unread">
                                    لم يقرأها المستلم بعد
                                </span>

                            <?php endif; ?>

                        <?php else: ?>

                            <?php if ($isRead): ?>

                                <span class="status status-read">
                                    مقروءة
                                </span>

                            <?php else: ?>

                                <span class="status status-unread">
                                    جديدة - غير مقروءة
                                </span>

                            <?php endif; ?>

                        <?php endif; ?>

                    </div>

                </div>

            <?php endforeach; ?>

        <?php else: ?>

            <div class="empty">
                لا توجد رسائل حتى الآن.
            </div>

        <?php endif; ?>

    </div>

</div>


<footer>
    جميع الحقوق محفوظة © 2026 - منصة بيع وتبادل الهواتف الذكية المستعملة
</footer>

</body>
</html>

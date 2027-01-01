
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

// إرسال طلب تبادل جديد
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $offeredPhoneId = filter_input(
        INPUT_POST,
        "offered_phone_id",
        FILTER_VALIDATE_INT
    );

    $requestedPhoneId = filter_input(
        INPUT_POST,
        "requested_phone_id",
        FILTER_VALIDATE_INT
    );

    $message = trim($_POST["message"] ?? "");

    if (!$offeredPhoneId || !$requestedPhoneId) {
        $error = "يرجى اختيار الهاتفين بشكل صحيح.";

    } elseif ($offeredPhoneId === $requestedPhoneId) {
        $error = "لا يمكنك طلب تبادل الهاتف مع نفسه.";

    } elseif (strlen($message) > 2000) {
        $error = "الرسالة طويلة جدًا.";

    } else {

        try {
            // التأكد أن الهاتف المعروض من ملكية المستخدم الحالي
            $stmt = $conn->prepare(
                "SELECT id FROM phones
                 WHERE id = ? AND user_id = ?"
            );

            $stmt->execute([$offeredPhoneId, $userId]);
            $myPhone = $stmt->fetch(PDO::FETCH_ASSOC);

            // التأكد أن الهاتف المطلوب يعود لمستخدم آخر
            $stmt = $conn->prepare(
                "SELECT id, user_id FROM phones
                 WHERE id = ?"
            );

            $stmt->execute([$requestedPhoneId]);
            $otherPhone = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$myPhone) {
                $error = "الهاتف الذي اخترته للتبادل ليس ضمن هواتفك.";

            } elseif (!$otherPhone || (int)$otherPhone["user_id"] === $userId) {
                $error = "يرجى اختيار هاتف يعود لمستخدم آخر.";

            } else {

                // منع تكرار الطلب نفسه
                $stmt = $conn->prepare(
                    "SELECT id FROM exchange_requests
                     WHERE requester_id = ?
                       AND offered_phone_id = ?
                       AND requested_phone_id = ?
                       AND status = 'pending'"
                );

                $stmt->execute([
                    $userId,
                    $offeredPhoneId,
                    $requestedPhoneId
                ]);

                if ($stmt->fetch()) {
                    $error = "لقد أرسلت طلب تبادل لهذا الهاتف مسبقًا.";

                } else {

                    $stmt = $conn->prepare(
                        "INSERT INTO exchange_requests
                         (requester_id, offered_phone_id,
                          requested_phone_id, message)
                         VALUES (?, ?, ?, ?)"
                    );

                    $stmt->execute([
                        $userId,
                        $offeredPhoneId,
                        $requestedPhoneId,
                        $message
                    ]);

                    header("Location: exchange.php?sent=1");
                    exit;
                }
            }

        } catch (PDOException $e) {
            $error = "تعذر إرسال الطلب حاليًا. سنراجع السبب عند اختبار المشروع.";
        }
    }
}

if (isset($_GET["sent"])) {
    $success = "تم إرسال طلب التبادل بنجاح.";
}

// جلب هواتف المستخدم الحالي مع الصور
$stmt = $conn->prepare(
    "SELECT id, brand, model, phone_condition, price, image
     FROM phones
     WHERE user_id = ?
     ORDER BY id DESC"
);

$stmt->execute([$userId]);
$myPhones = $stmt->fetchAll(PDO::FETCH_ASSOC);

// جلب هواتف المستخدمين الآخرين مع الصور
$stmt = $conn->prepare(
    "SELECT p.id, p.brand, p.model, p.phone_condition,
            p.price, p.image, u.full_name
     FROM phones p
     JOIN users u ON u.id = p.user_id
     WHERE p.user_id <> ?
     ORDER BY p.id DESC"
);

$stmt->execute([$userId]);
$otherPhones = $stmt->fetchAll(PDO::FETCH_ASSOC);

// جلب طلبات التبادل التي أرسلها المستخدم
$stmt = $conn->prepare(
    "SELECT er.id, er.message, er.status, er.created_at,
            p.brand, p.model
     FROM exchange_requests er
     JOIN phones p ON p.id = er.requested_phone_id
     WHERE er.requester_id = ?
     ORDER BY er.id DESC"
);

$stmt->execute([$userId]);
$sentRequests = $stmt->fetchAll(PDO::FETCH_ASSOC);

// جلب طلبات التبادل الواردة
$stmt = $conn->prepare(
    "SELECT er.id, er.message, er.status, er.created_at,
            u.full_name,
            offered.brand AS offered_brand,
            offered.model AS offered_model,
            requested.brand AS requested_brand,
            requested.model AS requested_model
     FROM exchange_requests er
     JOIN phones offered ON offered.id = er.offered_phone_id
     JOIN phones requested ON requested.id = er.requested_phone_id
     JOIN users u ON u.id = er.requester_id
     WHERE requested.user_id = ?
     ORDER BY er.id DESC"
);

$stmt->execute([$userId]);
$receivedRequests = $stmt->fetchAll(PDO::FETCH_ASSOC);

// حماية النصوص المعروضة
function e($value) {
    return htmlspecialchars(
        (string)($value ?? ""),
        ENT_QUOTES,
        "UTF-8"
    );
}

// تحويل حالة الطلب إلى نص عربي
function statusText($status) {
    $statuses = [
        "pending" => "قيد الانتظار",
        "accepted" => "مقبول",
        "rejected" => "مرفوض",
        "cancelled" => "ملغي"
    ];

    return $statuses[$status] ?? "غير معروف";
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>تبادل الهواتف</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f1f5f9;
            margin: 0;
            color: #1e293b;
        }

        header {
            background: #1e293b;
            color: white;
            padding: 20px;
            text-align: center;
        }

        nav {
            background: #334155;
            padding: 12px;
            text-align: center;
        }

        nav a {
            color: white;
            text-decoration: none;
            margin: 8px;
        }

        .container {
            max-width: 1100px;
            margin: 25px auto;
            padding: 15px;
        }

        .card {
            background: white;
            padding: 20px;
            margin-bottom: 20px;
            border-radius: 10px;
            box-shadow: 0 3px 8px rgba(0,0,0,0.06);
        }

        .phones-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 18px;
        }

        .phone-card {
            background: white;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            overflow: hidden;
        }

        .phone-card img {
            width: 100%;
            height: 180px;
            object-fit: contain;
            background: #f8fafc;
            padding: 10px;
            box-sizing: border-box;
        }

        .no-image {
            height: 180px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #f1f5f9;
            color: #64748b;
        }

        .phone-info {
            padding: 15px;
        }

        .phone-info h3 {
            color: #2563eb;
            margin-top: 0;
        }

        .price {
            color: green;
            font-weight: bold;
        }

        label {
            display: block;
            margin-top: 12px;
            font-weight: bold;
        }

        input, select, textarea {
            width: 100%;
            padding: 10px;
            margin-top: 6px;
            box-sizing: border-box;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
        }

        button {
            background: #2563eb;
            color: white;
            border: none;
            padding: 12px 20px;
            margin-top: 15px;
            border-radius: 6px;
            cursor: pointer;
        }

        .success {
            background: #dcfce7;
            color: #166534;
            padding: 12px;
            border-radius: 6px;
        }

        .error {
            background: #fee2e2;
            color: #991b1b;
            padding: 12px;
            border-radius: 6px;
        }

        .request {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            padding: 15px;
            margin-top: 12px;
            border-radius: 8px;
        }

        .empty {
            color: #64748b;
        }
    </style>
</head>

<body>

<header>
    <h1>🔄 تبادل الهواتف</h1>
    <p>اعرض هاتفك واختر هاتفًا آخر لطلب التبادل</p>
</header>

<nav>
    <a href="index.php">الرئيسية</a>
    <a href="phones.php">تصفح الهواتف</a>
    <a href="profile.php">الملف الشخصي</a>
    <a href="my_phones.php">هواتفي</a>
</nav>

<div class="container">

    <?php if ($success): ?>
        <p class="success"><?= e($success) ?></p>
    <?php endif; ?>

    <?php if ($error): ?>
        <p class="error"><?= e($error) ?></p>
    <?php endif; ?>


    <!-- هواتف المستخدم الحالي -->
    <section class="card">

        <h2>هواتفي</h2>

        <?php if (empty($myPhones)): ?>

            <p class="empty">
                لا توجد هواتف مضافة إلى حسابك.
                أضف هاتفًا أولًا حتى تتمكن من طلب التبادل.
            </p>

            <a href="add_phone.php">إضافة هاتف</a>

        <?php else: ?>

            <div class="phones-grid">

                <?php foreach ($myPhones as $phone): ?>

                    <div class="phone-card">

                        <?php if (!empty($phone["image"])): ?>

                            <img
                                src="<?= e($phone["image"]) ?>"
                                alt="صورة الهاتف"
                            >

                        <?php else: ?>

                            <div class="no-image">
                                لا توجد صورة لهذا الهاتف
                            </div>

                        <?php endif; ?>

                        <div class="phone-info">

                            <h3>
                                <?= e($phone["brand"] . " " . $phone["model"]) ?>
                            </h3>

                            <p>
                                الحالة:
                                <?= e($phone["phone_condition"]) ?>
                            </p>

                            <p class="price">
                                السعر: <?= e($phone["price"]) ?> $
                            </p>

                        </div>

                    </div>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>

    </section>


    <!-- هواتف المستخدمين الآخرين -->
    <section class="card">

        <h2>هواتف المستخدمين الآخرين</h2>

        <?php if (empty($otherPhones)): ?>

            <p class="empty">
                لا توجد حاليًا هواتف لمستخدمين آخرين.
            </p>

        <?php else: ?>

            <div class="phones-grid">

                <?php foreach ($otherPhones as $phone): ?>

                    <div class="phone-card">

                        <?php if (!empty($phone["image"])): ?>

                            <img
                                src="<?= e($phone["image"]) ?>"
                                alt="صورة الهاتف"
                            >

                        <?php else: ?>

                            <div class="no-image">
                                لا توجد صورة لهذا الهاتف
                            </div>

                        <?php endif; ?>

                        <div class="phone-info">

                            <h3>
                                <?= e($phone["brand"] . " " . $phone["model"]) ?>
                            </h3>

                            <p>
                                الحالة:
                                <?= e($phone["phone_condition"]) ?>
                            </p>

                            <p class="price">
                                السعر: <?= e($phone["price"]) ?> $
                            </p>

                            <p>
                                صاحب الإعلان:
                                <?= e($phone["full_name"]) ?>
                            </p>

                        </div>

                    </div>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>

    </section>


    <!-- إرسال طلب تبادل -->
    <section class="card">

        <h2>إرسال طلب تبادل</h2>

        <?php if (count($myPhones) === 0): ?>

            <p class="empty">
                لا توجد هواتف مضافة إلى حسابك.
                أضف هاتفًا أولًا حتى تتمكن من طلب التبادل.
            </p>

            <a href="add_phone.php">إضافة هاتف</a>

        <?php elseif (count($otherPhones) === 0): ?>

            <p class="empty">
                لا توجد حاليًا هواتف لمستخدمين آخرين لطلب التبادل معها.
            </p>

        <?php else: ?>

            <form method="POST" action="exchange.php">

                <label for="offered_phone_id">
                    اختر هاتفك الذي تريد عرضه:
                </label>

                <select name="offered_phone_id" id="offered_phone_id" required>

                    <option value="">-- اختر هاتفك --</option>

                    <?php foreach ($myPhones as $phone): ?>

                        <option value="<?= (int)$phone["id"] ?>">
                            <?= e($phone["brand"] . " " . $phone["model"]) ?>
                        </option>

                    <?php endforeach; ?>

                </select>


                <label for="requested_phone_id">
                    اختر الهاتف الذي تريده:
                </label>

                <select name="requested_phone_id" id="requested_phone_id" required>

                    <option value="">-- اختر الهاتف المطلوب --</option>

                    <?php foreach ($otherPhones as $phone): ?>

                        <option value="<?= (int)$phone["id"] ?>">
                            <?= e($phone["brand"] . " " . $phone["model"]) ?>
                            — المالك: <?= e($phone["full_name"]) ?>
                            — السعر: <?= e($phone["price"]) ?>
                        </option>

                    <?php endforeach; ?>

                </select>


                <label for="message">
                    رسالة لصاحب الهاتف (اختياري):
                </label>

                <textarea
                    name="message"
                    id="message"
                    rows="4"
                    maxlength="2000"
                    placeholder="اكتب تفاصيل عرض التبادل..."
                ></textarea>

                <button type="submit">
                    إرسال طلب التبادل
                </button>

            </form>

        <?php endif; ?>

    </section>


    <!-- طلبات التبادل المرسلة -->
    <section class="card">

        <h2>طلبات التبادل التي أرسلتها</h2>

        <?php if (!$sentRequests): ?>

            <p class="empty">
                لم ترسل أي طلبات تبادل حتى الآن.
            </p>

        <?php else: ?>

            <?php foreach ($sentRequests as $request): ?>

                <div class="request">

                    <strong>الهاتف المطلوب:</strong>

                    <?= e($request["brand"] . " " . $request["model"]) ?>

                    <br>

                    <strong>الحالة:</strong>

                    <?= e(statusText($request["status"])) ?>

                    <br>

                    <strong>التاريخ:</strong>

                    <?= e($request["created_at"]) ?>

                    <?php if ($request["message"] !== ""): ?>

                        <br>

                        <strong>رسالتك:</strong>

                        <?= nl2br(e($request["message"])) ?>

                    <?php endif; ?>

                </div>

            <?php endforeach; ?>

        <?php endif; ?>

    </section>


    <!-- طلبات التبادل الواردة -->
    <section class="card">

        <h2>طلبات التبادل الواردة</h2>

        <?php if (!$receivedRequests): ?>

            <p class="empty">
                لا توجد طلبات تبادل واردة حاليًا.
            </p>

        <?php else: ?>

            <?php foreach ($receivedRequests as $request): ?>

                <div class="request">

                    <strong>مقدم الطلب:</strong>

                    <?= e($request["full_name"]) ?>

                    <br>

                    <strong>الهاتف المعروض:</strong>

                    <?= e($request["offered_brand"] . " " . $request["offered_model"]) ?>

                    <br>

                    <strong>الهاتف المطلوب منك:</strong>

                    <?= e($request["requested_brand"] . " " . $request["requested_model"]) ?>

                    <br>

                    <strong>الحالة:</strong>

                    <?= e(statusText($request["status"])) ?>

                    <br>

                    <strong>الرسالة:</strong>

                    <?= nl2br(e($request["message"])) ?>

                </div>

            <?php endforeach; ?>

        <?php endif; ?>

    </section>

</div>

</body>
</html>

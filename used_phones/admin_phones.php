
<?php
session_start();
require_once "db.php";

// حماية الصفحة والتحقق من صلاحيات الأدمن
if (empty($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$stmt = $conn->prepare("SELECT role FROM users WHERE id = ?");
$stmt->execute([$_SESSION["user_id"]]);

if ($stmt->fetchColumn() !== "admin") {
    header("Location: index.php");
    exit;
}

// حماية عمليات التعديل والحذف
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

$message = $_SESSION["admin_message"] ?? "";
unset($_SESSION["admin_message"]);

$statuses = [
    "available" => "متاح",
    "sold" => "مباع",
    "exchanged" => "تم التبادل"
];

$types = [
    "sale" => "بيع",
    "exchange" => "تبادل",
    "both" => "بيع وتبادل"
];

// تنفيذ التعديل أو الحذف
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (!hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"] ?? "")) {
        http_response_code(403);
        exit("طلب غير صالح.");
    }

    $id = (int)($_POST["id"] ?? 0);
    $action = $_POST["action"] ?? "";

    try {

        if ($action === "delete" && $id > 0) {

            $stmt = $conn->prepare(
                "DELETE FROM phones WHERE id = ?"
            );

            $stmt->execute([$id]);

            $_SESSION["admin_message"] = "تم حذف الإعلان بنجاح.";

        } elseif ($action === "update" && $id > 0) {

            $brand = trim($_POST["brand"] ?? "");
            $model = trim($_POST["model"] ?? "");
            $condition = trim($_POST["phone_condition"] ?? "");
            $price = $_POST["price"] ?? "";
            $description = trim($_POST["description"] ?? "");
            $status = $_POST["status"] ?? "";
            $type = $_POST["listing_type"] ?? "";

            if (
                $brand === "" ||
                $model === "" ||
                $condition === "" ||
                !is_numeric($price) ||
                $price < 0 ||
                $price > 99999999.99 ||
                !isset($statuses[$status]) ||
                !isset($types[$type])
            ) {
                $_SESSION["admin_message"] = "يرجى إدخال بيانات صحيحة.";
            } else {

                $stmt = $conn->prepare(
                    "UPDATE phones SET
                        name = ?,
                        brand = ?,
                        model = ?,
                        phone_condition = ?,
                        price = ?,
                        description = ?,
                        status = ?,
                        listing_type = ?
                     WHERE id = ?"
                );

                $stmt->execute([
                    $brand . " " . $model,
                    $brand,
                    $model,
                    $condition,
                    $price,
                    $description,
                    $status,
                    $type,
                    $id
                ]);

                $_SESSION["admin_message"] = "تم تعديل الإعلان بنجاح.";
            }
        }

    } catch (PDOException $ex) {

        $_SESSION["admin_message"] =
            "تعذر تنفيذ العملية. قد يكون الإعلان مرتبطاً بطلبات أو رسائل أخرى.";

    }

    header("Location: admin_phones.php");
    exit;
}

// جلب الهاتف المطلوب تعديله
$edit_phone = null;

if (isset($_GET["edit"])) {

    $stmt = $conn->prepare(
        "SELECT * FROM phones WHERE id = ?"
    );

    $stmt->execute([(int)$_GET["edit"]]);
    $edit_phone = $stmt->fetch();
}

// جلب جميع الهواتف وأصحاب الإعلانات
$phones = $conn->query(
    "SELECT phones.*,
        COALESCE(NULLIF(users.full_name, ''), users.name) AS owner_name
     FROM phones
     LEFT JOIN users ON phones.user_id = users.id
     ORDER BY phones.id DESC"
)->fetchAll();
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>إدارة الهواتف والإعلانات</title>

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

        header {
            background: #173b57;
            color: white;
            text-align: center;
            padding: 25px;
        }

        nav {
            background: #244c69;
            padding: 15px;
            text-align: center;
        }

        nav a {
            color: white;
            text-decoration: none;
            display: inline-block;
            margin: 8px 15px;
        }

        .container {
            max-width: 1250px;
            margin: 30px auto;
            padding: 15px;
        }

        .panel {
            background: white;
            padding: 20px;
            border-radius: 12px;
            margin-bottom: 25px;
            box-shadow: 0 3px 12px #00000012;
        }

        .table-wrapper {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            padding: 13px;
            text-align: center;
            border-bottom: 1px solid #ddd;
        }

        th {
            background: #173b57;
            color: white;
        }

        tr:hover {
            background: #f5f8fa;
        }

        .btn {
            display: inline-block;
            border: none;
            border-radius: 6px;
            padding: 10px 15px;
            color: white;
            background: #16845b;
            text-decoration: none;
            cursor: pointer;
            font-family: inherit;
            margin: 3px;
        }

        .delete {
            background: #b83232;
        }

        .edit {
            background: #246da3;
        }

        .cancel {
            background: #777;
        }

        .message {
            background: #e8f2fa;
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 8px;
        }

        label {
            display: block;
            margin: 12px 0 6px;
            font-weight: bold;
        }

        input, select, textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #ccd5df;
            border-radius: 6px;
            font-family: inherit;
        }

        .inline-form {
            display: inline-block;
        }

        .status {
            color: #16845b;
            font-weight: bold;
        }
    </style>
</head>

<body>

<header>
    <h1>إدارة الهواتف والإعلانات</h1>
    <p>لوحة تحكم الأدمن</p>
</header>

<nav>
    <a href="admin.php">لوحة التحكم</a>
    <a href="admin_phones.php">إدارة الإعلانات</a>
    <a href="admin_reports.php">التقارير</a>
    <a href="index.php">عرض المنصة</a>
    <a href="logout.php">تسجيل الخروج</a>
</nav>

<div class="container">

    <?php if ($message !== ""): ?>
        <div class="message">
            <?= e($message) ?>
        </div>
    <?php endif; ?>

    <?php if ($edit_phone): ?>

        <div class="panel">

            <h2>تعديل بيانات الإعلان</h2>

            <form method="post" action="admin_phones.php">

                <input type="hidden" name="csrf_token"
                       value="<?= e($_SESSION["csrf_token"]) ?>">

                <input type="hidden" name="action" value="update">

                <input type="hidden" name="id"
                       value="<?= e($edit_phone["id"]) ?>">

                <label>الشركة</label>
                <input type="text" name="brand" maxlength="100"
                       value="<?= e($edit_phone["brand"]) ?>" required>

                <label>الموديل</label>
                <input type="text" name="model" maxlength="100"
                       value="<?= e($edit_phone["model"]) ?>" required>

                <label>حالة الهاتف</label>
                <input type="text" name="phone_condition" maxlength="50"
                       value="<?= e($edit_phone["phone_condition"]) ?>" required>

                <label>السعر</label>
                <input type="number" name="price" min="0"
                       max="99999999.99" step="0.01"
                       value="<?= e($edit_phone["price"]) ?>" required>

                <label>الوصف</label>
                <textarea name="description" rows="4"><?= e($edit_phone["description"]) ?></textarea>

                <label>نوع الإعلان</label>

                <select name="listing_type">

                    <?php foreach ($types as $key => $label): ?>

                        <option value="<?= e($key) ?>"
                            <?= $edit_phone["listing_type"] === $key ? "selected" : "" ?>>
                            <?= e($label) ?>
                        </option>

                    <?php endforeach; ?>

                </select>

                <label>حالة الإعلان</label>

                <select name="status">

                    <?php foreach ($statuses as $key => $label): ?>

                        <option value="<?= e($key) ?>"
                            <?= $edit_phone["status"] === $key ? "selected" : "" ?>>
                            <?= e($label) ?>
                        </option>

                    <?php endforeach; ?>

                </select>

                <br><br>

                <button class="btn" type="submit">
                    حفظ التعديلات
                </button>

                <a class="btn cancel" href="admin_phones.php">
                    إلغاء
                </a>

            </form>

        </div>

    <?php endif; ?>

    <div class="panel">

        <h2>جميع الإعلانات (<?= count($phones) ?>)</h2>

        <div class="table-wrapper">

            <table>

                <thead>
                    <tr>
                        <th>الرقم</th>
                        <th>الشركة</th>
                        <th>الموديل</th>
                        <th>صاحب الإعلان</th>
                        <th>السعر</th>
                        <th>نوع الإعلان</th>
                        <th>الحالة</th>
                        <th>الإجراءات</th>
                    </tr>
                </thead>

                <tbody>

                <?php foreach ($phones as $phone): ?>

                    <tr>

                        <td><?= e($phone["id"]) ?></td>

                        <td><?= e($phone["brand"]) ?></td>

                        <td><?= e($phone["model"]) ?></td>

                        <td><?= e($phone["owner_name"] ?? "غير معروف") ?></td>

                        <td><?= e($phone["price"]) ?></td>

                        <td>
                            <?= e($types[$phone["listing_type"]] ?? $phone["listing_type"]) ?>
                        </td>

                        <td class="status">
                            <?= e($statuses[$phone["status"]] ?? $phone["status"]) ?>
                        </td>

                        <td>

                            <a class="btn edit"
                               href="admin_phones.php?edit=<?= e($phone["id"]) ?>">
                                تعديل
                            </a>

                            <form method="post"
                                  action="admin_phones.php"
                                  class="inline-form"
                                  onsubmit="return confirm('هل أنت متأكد من حذف الإعلان؟');">

                                <input type="hidden" name="csrf_token"
                                       value="<?= e($_SESSION["csrf_token"]) ?>">

                                <input type="hidden" name="action" value="delete">

                                <input type="hidden" name="id"
                                       value="<?= e($phone["id"]) ?>">

                                <button type="submit" class="btn delete">
                                    حذف
                                </button>

                            </form>

                        </td>

                    </tr>

                <?php endforeach; ?>

                <?php if (empty($phones)): ?>
                    <tr>
                        <td colspan="8">لا توجد إعلانات حالياً.</td>
                    </tr>
                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

</div>

</body>
</html>

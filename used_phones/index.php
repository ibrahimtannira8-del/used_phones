<?php
session_start();

$isLoggedIn = isset($_SESSION["user_id"]);
$fullName = $_SESSION["full_name"] ?? "";
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>منصة بيع وتبادل الهواتف الذكية المستعملة</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: #f1f5f9;
            margin: 0;
            color: #1e293b;
        }

        header {
            background: #1e293b;
            color: white;
            padding: 25px 15px;
            text-align: center;
        }

        header h1 {
            margin: 0 0 10px;
        }

        nav {
            background: #334155;
            padding: 12px;
            display: flex;
            justify-content: center;
            flex-wrap: wrap;
            gap: 10px;
        }

        nav a {
            color: white;
            text-decoration: none;
            padding: 9px 14px;
            border-radius: 6px;
        }

        nav a:hover {
            background: #475569;
        }

        .hero {
            max-width: 950px;
            margin: 40px auto;
            padding: 45px 20px;
            text-align: center;
            background: white;
            border-radius: 14px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
        }

        .hero h2 {
            font-size: 30px;
            color: #1d4ed8;
        }

        .hero p {
            font-size: 18px;
            line-height: 1.9;
        }

        .button {
            display: inline-block;
            background: #2563eb;
            color: white;
            text-decoration: none;
            padding: 12px 22px;
            margin: 8px;
            border-radius: 7px;
        }

        .button:hover {
            background: #1d4ed8;
        }

        .features {
            max-width: 1000px;
            margin: 30px auto;
            padding: 15px;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 18px;
        }

        .card {
            background: white;
            padding: 22px;
            border-radius: 10px;
            text-align: center;
            box-shadow: 0 3px 8px rgba(0, 0, 0, 0.06);
        }

        .card h3 {
            color: #1d4ed8;
        }

        footer {
            background: #1e293b;
            color: white;
            text-align: center;
            padding: 18px;
            margin-top: 40px;
        }
    </style>
</head>

<body>

<header>
    <h1>📱 منصة بيع وتبادل الهواتف الذكية المستعملة</h1>
    <p>بيع هاتفك أو ابحث عن هاتف يناسبك أو اعرض هاتفك للتبادل</p>
</header>

<nav>
    <a href="index.php">الرئيسية</a>
    <a href="phones.php">تصفح الهواتف</a>

    <?php if ($isLoggedIn): ?>

        <a href="profile.php">الملف الشخصي</a>
        <a href="add_phone.php">إضافة هاتف</a>
        <a href="my_phones.php">هواتفي</a>
        <a href="exchange.php">التبادل</a>
        <a href="messages.php">الرسائل</a>
        <a href="reviews.php">التقييمات</a>
        <a href="logout.php">تسجيل الخروج</a>

    <?php else: ?>

        <a href="login.php">تسجيل الدخول</a>
        <a href="register.php">إنشاء حساب</a>

    <?php endif; ?>
</nav>

<section class="hero">

    <?php if ($isLoggedIn): ?>

        <h2>
            أهلًا وسهلًا، <?= htmlspecialchars($fullName, ENT_QUOTES, "UTF-8") ?>!
        </h2>

        <p>
            يمكنك إدارة هواتفك ومتابعة عروض البيع والتبادل من خلال حسابك.
        </p>

        <a class="button" href="add_phone.php">إضافة هاتف جديد</a>
        <a class="button" href="my_phones.php">عرض هواتفي</a>

    <?php else: ?>

        <h2>أهلًا بك في منصتنا!</h2>

        <p>
            أنشئ حسابًا وابدأ بعرض هاتفك للبيع أو التبادل،
            أو تصفح الهواتف المعروضة واكتشف الخيارات المتاحة.
        </p>

        <a class="button" href="register.php">إنشاء حساب جديد</a>
        <a class="button" href="phones.php">تصفح الهواتف</a>

    <?php endif; ?>

</section>

<section class="features">

    <div class="card">
        <h3>📱 بيع الهواتف</h3>
        <p>اعرض هاتفك مع تحديد نوعه وحالته وسعره ووصفه.</p>
        <a href="add_phone.php">إضافة هاتف</a>
    </div>

    <div class="card">
        <h3>🔍 تصفح الهواتف</h3>
        <p>شاهد الهواتف المعروضة للبيع أو التبادل.</p>
        <a href="phones.php">عرض الهواتف</a>
    </div>

    <div class="card">
        <h3>🔄 تبادل الهواتف</h3>
        <p>استكشف فكرة تبادل هاتفك مع هاتف آخر.</p>
        <a href="exchange.php">صفحة التبادل</a>
    </div>

    <div class="card">
        <h3>⭐ التقييمات</h3>
        <p>صفحة مخصصة لتقييمات المستخدمين.</p>
        <a href="reviews.php">عرض التقييمات</a>
    </div>

</section>

<footer>
    <p>جميع الحقوق محفوظة &copy; 2026 - منصة بيع وتبادل الهواتف الذكية المستعملة</p>
</footer>

</body>
</html>
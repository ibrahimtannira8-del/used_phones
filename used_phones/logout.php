<?php
session_start();

// حذف بيانات الجلسة
$_SESSION = [];

// حذف ملف تعريف الجلسة من المتصفح إن وُجد
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();

    setcookie(
        session_name(),
        "",
        time() - 42000,
        $params["path"],
        $params["domain"],
        $params["secure"],
        $params["httponly"]
    );
}

// إنهاء الجلسة
session_destroy();

// العودة إلى الصفحة الرئيسية
header("Location: index.php");
exit;
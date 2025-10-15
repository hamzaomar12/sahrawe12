<?php
/**
 * ملف إعدادات تطبيق صحراوي
 * Configuration file for Sahrawi Transportation App
 * 
 * متطلب PDF رقم 18: تجنب حقن SQL في كود PHP
 */

// إعدادات قاعدة البيانات
define('DB_HOST', 'localhost');
define('DB_NAME', 'sahrawi_db');
define('DB_USER', 'root');
define("DB_PASS", "root"); // كلمة المرور الافتراضية لـ MAMP هي 'root'
define("DB_PORT", "3306"); // منفذ MySQL الافتراضي لـ MAMP هو 3306
define('DB_CHARSET', 'utf8mb4');

// إعدادات الجلسة
// متطلب PDF رقم 16: استخدام مصفوفة الجلسة
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_secure', 0); // تعيين إلى 1 في HTTPS
session_start();

// إعدادات الأمان
// متطلب PDF رقم 18: تجنب حقن HTML و SQL
define('CSRF_TOKEN_NAME', 'csrf_token');

// إعدادات التطبيق
define('APP_NAME', 'صحراوي');
define('APP_VERSION', '1.0.0');
define('BASE_URL', 'http://localhost:8888'); // عنوان MAMP الافتراضي

// إعدادات الترقيم
// متطلب PDF رقم 8: الترقيم للرحلات التي تزيد عن 5
define('TRIPS_PER_PAGE', 5);

// دالة الاتصال بقاعدة البيانات
function getDBConnection() {
    try {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
        $pdo = new PDO($dsn, DB_USER, DB_PASS);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        return $pdo;
    } catch (PDOException $e) {
        die("خطأ في الاتصال بقاعدة البيانات: " . $e->getMessage());
    }
}

// دالة إنشاء رمز CSRF
// متطلب PDF رقم 17: استخدام نمط PRG لتجنب الإرسال غير المقصود
function generateCSRFToken() {
    if (!isset($_SESSION[CSRF_TOKEN_NAME])) {
        $_SESSION[CSRF_TOKEN_NAME] = bin2hex(random_bytes(32));
    }
    return $_SESSION[CSRF_TOKEN_NAME];
}

// دالة التحقق من رمز CSRF
function verifyCSRFToken($token) {
    return isset($_SESSION[CSRF_TOKEN_NAME]) && hash_equals($_SESSION[CSRF_TOKEN_NAME], $token);
}

// دالة تنظيف البيانات
// متطلب PDF رقم 18: تجنب حقن HTML
function sanitizeInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

// دالة التحقق من تسجيل الدخول
// متطلب PDF رقم 10: علامة تسجيل الدخول تظهر في أعلى الصفحة
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

// دالة الحصول على بيانات المستخدم الحالي
function getCurrentUser() {
    if (!isLoggedIn()) {
        return null;
    }
    
    $pdo = getDBConnection();
    $stmt = $pdo->prepare("SELECT * FROM users WHERE user_id = ? AND is_active = 1");
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch();
}

// دالة التحقق من نوع المستخدم
function hasRole($role) {
    $user = getCurrentUser();
    return $user && $user['user_type'] === $role;
}

// دالة تسجيل الخروج
function logout() {
    session_destroy();
    header('Location: index.php');
    exit;
}

// دالة إعادة التوجيه
// متطلب PDF رقم 17: استخدام نمط PRG
function redirect($url) {
    header("Location: $url");
    exit;
}

// دالة عرض الرسائل
function setMessage($message, $type = 'info') {
    $_SESSION['message'] = $message;
    $_SESSION['message_type'] = $type;
}

function getMessage() {
    if (isset($_SESSION['message'])) {
        $message = $_SESSION['message'];
        $type = $_SESSION['message_type'] ?? 'info';
        unset($_SESSION['message'], $_SESSION['message_type']);
        return ['message' => $message, 'type' => $type];
    }
    return null;
}

// إعدادات المنطقة الزمنية
date_default_timezone_set('Asia/Amman');
?>


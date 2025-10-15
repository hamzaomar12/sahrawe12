<?php
/**
 * صفحة إدارة CRUD للمسؤول لتطبيق صحراوي
 * Admin CRUD management page for Sahrawi Transportation App
 * 
 * متطلب PDF رقم 5: صفحة المسؤول - عمليات CRUD على قاعدة البيانات/الجداول/الصفوف.
 * متطلب PDF رقم 18: تجنب حقن SQL و HTML.
 */

require_once 'config.php';

// التحقق من تسجيل الدخول ونوع المستخدم
if (!isLoggedIn()) {
    setMessage('يجب تسجيل الدخول أولاً', 'error');
    redirect('login.php');
}

$current_user = getCurrentUser();
if ($current_user['user_type'] !== 'admin') {
    setMessage('هذه الصفحة مخصصة للمسؤولين فقط', 'error');
    redirect('index.php');
}

$table = sanitizeInput($_GET['table'] ?? '');
$action = sanitizeInput($_GET['action'] ?? 'list'); // list, add, edit, delete
$id = intval($_GET['id'] ?? 0);

$page_title = 'إدارة ' . ucfirst($table) . ' - صحراوي';

// قائمة الجداول المسموح بها
$allowed_tables = ['users', 'trips', 'bookings', 'cars', 'governorates', 'user_sessions'];

if (!in_array($table, $allowed_tables)) {
    setMessage('الجدول غير صالح', 'error');
    redirect('admin.php');
}

$error_message = '';
$success_message = '';

try {
    $pdo = getDBConnection();

    switch ($table) {
        case 'users':
            // منطق CRUD للمستخدمين
            include 'admin_crud_users.php';
            break;
        case 'trips':
            // منطق CRUD للرحلات
            include 'admin_crud_trips.php';
            break;
        case 'bookings':
            // منطق CRUD للحجوزات
            include 'admin_crud_bookings.php';
            break;
        case 'cars':
            // منطق CRUD للسيارات
            include 'admin_crud_cars.php';
            break;
        case 'governorates':
            // منطق CRUD للمحافظات
            include 'admin_crud_governorates.php';
            break;
        case 'user_sessions':
            // منطق CRUD لجلسات المستخدمين
            include 'admin_crud_user_sessions.php';
            break;
        default:
            setMessage('الجدول غير مدعوم', 'error');
            redirect('admin.php');
            break;
    }

} catch (Exception $e) {
    $error_message = 'حدث خطأ في النظام: ' . $e->getMessage();
    error_log($e->getMessage());
}

require_once 'includes/header.php';
?>

<div class="container">
    <div style="text-align: center; margin-bottom: 30px;">
        <h1 style="color: var(--primary-color); margin-bottom: 10px;">
            <i class="fas fa-database"></i> إدارة <?php echo getTableNameArabic($table); ?>
        </h1>
        <p style="color: var(--text-color); opacity: 0.8;">
            <?php echo getTableDescription($table); ?>
        </p>
    </div>

    <?php displayMessages(); // عرض رسائل النجاح أو الخطأ ?>

    <div class="card">
        <?php
        // سيتم تضمين المحتوى الخاص بكل جدول هنا
        // هذا الجزء سيتم استبداله بالمحتوى من الملفات المضمنة أعلاه
        ?>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>



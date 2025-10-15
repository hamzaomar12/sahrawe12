<?php
/**
 * إدارة السيارات للسائق - تطبيق صحراوي
 * Driver Car Management for Sahrawi Transportation App
 * 
 * يسمح للسائق بإضافة وتعديل وحذف سياراته الخاصة
 */

require_once 'config.php';

// التحقق من تسجيل الدخول ونوع المستخدم
if (!isLoggedIn()) {
    setMessage('يجب تسجيل الدخول أولاً', 'error');
    redirect('login.php');
}

$current_user = getCurrentUser();
if ($current_user['user_type'] !== 'driver') {
    setMessage('هذه الصفحة مخصصة للسائقين فقط', 'error');
    redirect('index.php');
}

$pdo = getDBConnection();

// معالجة الطلبات
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    // التحقق من رمز CSRF
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        setMessage('خطأ في التحقق من الأمان', 'error');
        redirect('driver.php');
    }
    
    try {
        switch ($action) {
            case 'add_car':
                addCar($pdo, $current_user['user_id']);
                break;
            case 'edit_car':
                editCar($pdo, $current_user['user_id']);
                break;
            case 'delete_car':
                deleteCar($pdo, $current_user['user_id']);
                break;
            default:
                setMessage('إجراء غير صحيح', 'error');
        }
    } catch (Exception $e) {
        setMessage('حدث خطأ: ' . $e->getMessage(), 'error');
        error_log($e->getMessage());
    }
    
    redirect('driver.php');
}

/**
 * إضافة سيارة جديدة
 */
function addCar($pdo, $driver_id) {
    // التحقق من صحة البيانات
    $car_model = trim($_POST['car_model'] ?? '');
    $car_year = intval($_POST['car_year'] ?? 0);
    $license_plate = trim($_POST['license_plate'] ?? '');
    $total_seats = intval($_POST['total_seats'] ?? 4);
    $color = trim($_POST['color'] ?? '');
    
    // التحقق من البيانات المطلوبة
    if (empty($car_model)) {
        throw new Exception('موديل السيارة مطلوب');
    }
    
    if ($car_year < 1990 || $car_year > date('Y') + 1) {
        throw new Exception('سنة الصنع غير صحيحة');
    }
    
    if (empty($license_plate)) {
        throw new Exception('رقم اللوحة مطلوب');
    }
    
    if ($total_seats < 2 || $total_seats > 50) {
        throw new Exception('عدد المقاعد يجب أن يكون بين 2 و 50');
    }
    
    // التحقق من عدم تكرار رقم اللوحة
    $stmt = $pdo->prepare("SELECT car_id FROM cars WHERE license_plate = ? AND is_active = 1");
    $stmt->execute([$license_plate]);
    if ($stmt->fetch()) {
        throw new Exception('رقم اللوحة مستخدم بالفعل');
    }
    
    // إدراج السيارة الجديدة
    $stmt = $pdo->prepare("
        INSERT INTO cars (driver_id, car_model, car_year, license_plate, total_seats, color, is_active, created_at) 
        VALUES (?, ?, ?, ?, ?, ?, 1, NOW())
    ");
    
    $stmt->execute([
        $driver_id,
        $car_model,
        $car_year,
        $license_plate,
        $total_seats,
        $color
    ]);
    
    setMessage('تم إضافة السيارة بنجاح', 'success');
}

/**
 * تعديل سيارة موجودة
 */
function editCar($pdo, $driver_id) {
    $car_id = intval($_POST['car_id'] ?? 0);
    
    // التحقق من ملكية السيارة
    $stmt = $pdo->prepare("SELECT car_id FROM cars WHERE car_id = ? AND driver_id = ? AND is_active = 1");
    $stmt->execute([$car_id, $driver_id]);
    if (!$stmt->fetch()) {
        throw new Exception('السيارة غير موجودة أو غير مملوكة لك');
    }
    
    // التحقق من صحة البيانات
    $car_model = trim($_POST['car_model'] ?? '');
    $car_year = intval($_POST['car_year'] ?? 0);
    $license_plate = trim($_POST['license_plate'] ?? '');
    $total_seats = intval($_POST['total_seats'] ?? 4);
    $color = trim($_POST['color'] ?? '');
    
    // التحقق من البيانات المطلوبة
    if (empty($car_model)) {
        throw new Exception('موديل السيارة مطلوب');
    }
    
    if ($car_year < 1990 || $car_year > date('Y') + 1) {
        throw new Exception('سنة الصنع غير صحيحة');
    }
    
    if (empty($license_plate)) {
        throw new Exception('رقم اللوحة مطلوب');
    }
    
    if ($total_seats < 2 || $total_seats > 50) {
        throw new Exception('عدد المقاعد يجب أن يكون بين 2 و 50');
    }
    
    // التحقق من عدم تكرار رقم اللوحة (باستثناء السيارة الحالية)
    $stmt = $pdo->prepare("SELECT car_id FROM cars WHERE license_plate = ? AND car_id != ? AND is_active = 1");
    $stmt->execute([$license_plate, $car_id]);
    if ($stmt->fetch()) {
        throw new Exception('رقم اللوحة مستخدم بالفعل');
    }
    
    // التحقق من وجود رحلات مستقبلية للسيارة قبل تقليل عدد المقاعد
    $stmt = $pdo->prepare("
        SELECT MAX(available_seats + (SELECT COUNT(*) FROM bookings WHERE trip_id = t.trip_id AND booking_status = 'confirmed')) as max_seats_needed
        FROM trips t 
        WHERE car_id = ? AND departure_date >= CURDATE() AND trip_status = 'scheduled'
    ");
    $stmt->execute([$car_id]);
    $max_seats_needed = $stmt->fetchColumn() ?: 0;
    
    if ($total_seats < $max_seats_needed) {
        throw new Exception("لا يمكن تقليل عدد المقاعد إلى $total_seats لأن لديك رحلات مستقبلية تحتاج إلى $max_seats_needed مقعد على الأقل");
    }
    
    // تحديث بيانات السيارة
    $stmt = $pdo->prepare("
        UPDATE cars 
        SET car_model = ?, car_year = ?, license_plate = ?, total_seats = ?, color = ?, updated_at = NOW()
        WHERE car_id = ? AND driver_id = ?
    ");
    
    $stmt->execute([
        $car_model,
        $car_year,
        $license_plate,
        $total_seats,
        $color,
        $car_id,
        $driver_id
    ]);
    
    setMessage('تم تحديث بيانات السيارة بنجاح', 'success');
}

/**
 * حذف سيارة
 */
function deleteCar($pdo, $driver_id) {
    $car_id = intval($_POST['car_id'] ?? 0);
    
    // التحقق من ملكية السيارة
    $stmt = $pdo->prepare("SELECT car_id FROM cars WHERE car_id = ? AND driver_id = ? AND is_active = 1");
    $stmt->execute([$car_id, $driver_id]);
    if (!$stmt->fetch()) {
        throw new Exception('السيارة غير موجودة أو غير مملوكة لك');
    }
    
    // التحقق من عدم وجود رحلات مستقبلية للسيارة
    $stmt = $pdo->prepare("
        SELECT COUNT(*) FROM trips 
        WHERE car_id = ? AND departure_date >= CURDATE() AND trip_status IN ('scheduled', 'in_progress')
    ");
    $stmt->execute([$car_id]);
    $future_trips = $stmt->fetchColumn();
    
    if ($future_trips > 0) {
        throw new Exception("لا يمكن حذف السيارة لأن لديها $future_trips رحلة مستقبلية. قم بإلغاء أو إكمال الرحلات أولاً");
    }
    
    // حذف السيارة (soft delete)
    $stmt = $pdo->prepare("UPDATE cars SET is_active = 0 WHERE car_id = ? AND driver_id = ?");
    $stmt->execute([$car_id, $driver_id]);
    
    setMessage('تم حذف السيارة بنجاح', 'success');
}

// إذا تم الوصول للملف مباشرة، إعادة توجيه إلى صفحة السائق
redirect('driver.php');
?>


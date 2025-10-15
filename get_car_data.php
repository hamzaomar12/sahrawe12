<?php
/**
 * جلب بيانات السيارة عبر AJAX - تطبيق صحراوي
 * Get Car Data via AJAX for Sahrawi Transportation App
 * 
 * يستخدم لجلب بيانات السيارة لتعبئة نموذج التعديل
 */

require_once 'config.php';

// التحقق من تسجيل الدخول ونوع المستخدم
if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['error' => 'غير مسموح']);
    exit;
}

$current_user = getCurrentUser();
if ($current_user['user_type'] !== 'driver') {
    http_response_code(403);
    echo json_encode(['error' => 'غير مسموح']);
    exit;
}

// التحقق من وجود معرف السيارة
$car_id = intval($_GET['car_id'] ?? 0);
if ($car_id <= 0) {
    http_response_code(400);
    echo json_encode(['error' => 'معرف السيارة مطلوب']);
    exit;
}

try {
    $pdo = getDBConnection();
    
    // جلب بيانات السيارة (التأكد من أنها مملوكة للسائق الحالي)
    $stmt = $pdo->prepare("
        SELECT car_id, car_model, car_year, license_plate, total_seats, color 
        FROM cars 
        WHERE car_id = ? AND driver_id = ? AND is_active = 1
    ");
    $stmt->execute([$car_id, $current_user['user_id']]);
    $car = $stmt->fetch();
    
    if (!$car) {
        http_response_code(404);
        echo json_encode(['error' => 'السيارة غير موجودة']);
        exit;
    }
    
    // إرسال البيانات كـ JSON
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($car);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'حدث خطأ في الخادم']);
    error_log($e->getMessage());
}
?>


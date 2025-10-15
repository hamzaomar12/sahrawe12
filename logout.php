<?php
/**
 * صفحة تسجيل الخروج لتطبيق صحراوي
 * Logout page for Sahrawi Transportation App
 * 
 * متطلب PDF رقم 9: زر تسجيل الدخول/الخروج
 * متطلب PDF رقم 16: إدارة الجلسات
 */

require_once 'config.php';

// حذف جلسة المستخدم من قاعدة البيانات
if (isLoggedIn()) {
    try {
        $pdo = getDBConnection();
        $session_id = session_id();
        
        $stmt = $pdo->prepare("DELETE FROM user_sessions WHERE session_id = ?");
        $stmt->execute([$session_id]);
    } catch (Exception $e) {
        error_log($e->getMessage());
    }
}

// تسجيل الخروج
logout();
?>


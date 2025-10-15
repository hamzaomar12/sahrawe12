<?php
/**
 * صفحة المسؤول لتطبيق صحراوي
 * Admin page for Sahrawi Transportation App
 * 
 * متطلب PDF رقم 5: صفحة المسؤول - عمليات CRUD على قاعدة البيانات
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

$action = sanitizeInput($_GET['action'] ?? 'dashboard');
$table = sanitizeInput($_GET['table'] ?? '');

try {
    $pdo = getDBConnection();
    
    // إحصائيات عامة
    $stats = [];
    
    $stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE is_active = 1");
    $stats['total_users'] = $stmt->fetchColumn();
    
    $stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE user_type = 'driver' AND is_active = 1");
    $stats['total_drivers'] = $stmt->fetchColumn();
    
    $stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE user_type = 'customer' AND is_active = 1");
    $stats['total_customers'] = $stmt->fetchColumn();
    
    $stmt = $pdo->query("SELECT COUNT(*) FROM trips");
    $stats['total_trips'] = $stmt->fetchColumn();
    
    $stmt = $pdo->query("SELECT COUNT(*) FROM trips WHERE trip_status = 'scheduled' AND departure_date >= CURDATE()");
    $stats['active_trips'] = $stmt->fetchColumn();
    
    $stmt = $pdo->query("SELECT COUNT(*) FROM bookings WHERE booking_status = 'confirmed'");
    $stats['total_bookings'] = $stmt->fetchColumn();
    
    $stmt = $pdo->query("SELECT COUNT(*) FROM cars WHERE is_active = 1");
    $stats['total_cars'] = $stmt->fetchColumn();
    
} catch (Exception $e) {
    $stats = array_fill_keys(['total_users', 'total_drivers', 'total_customers', 'total_trips', 'active_trips', 'total_bookings', 'total_cars'], 0);
    error_log($e->getMessage());
}

$page_title = 'لوحة تحكم المسؤول - صحراوي';
require_once 'includes/header.php';
?>

<div class="container">
    <!-- ترحيب -->
    <div style="text-align: center; margin-bottom: 30px;">
        <h1 style="color: var(--primary-color); margin-bottom: 10px;">
            <i class="fas fa-tools"></i> لوحة تحكم المسؤول
        </h1>
        <p style="color: var(--text-color); opacity: 0.8;">
            مرحباً <?php echo htmlspecialchars($current_user['full_name']); ?>، إدارة شاملة لنظام صحراوي
        </p>
    </div>
    
    <!-- إحصائيات النظام -->
    <div style="margin-bottom: 30px;">
        <h2 style="color: var(--primary-color); margin-bottom: 20px;">
            <i class="fas fa-chart-bar"></i> إحصائيات النظام
        </h2>
        
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px;">
            <div class="card" style="text-align: center; padding: 30px 20px;">
                <div style="font-size: 2.5rem; color: var(--primary-color); margin-bottom: 10px;">
                    <i class="fas fa-users"></i>
                </div>
                <h3 style="font-size: 2rem; margin-bottom: 5px; color: var(--secondary-color);">
                    <?php echo number_format($stats['total_users']); ?>
                </h3>
                <p style="color: var(--text-color); font-weight: 500;">إجمالي المستخدمين</p>
            </div>
            
            <div class="card" style="text-align: center; padding: 30px 20px;">
                <div style="font-size: 2.5rem; color: var(--primary-color); margin-bottom: 10px;">
                    <i class="fas fa-car"></i>
                </div>
                <h3 style="font-size: 2rem; margin-bottom: 5px; color: var(--secondary-color);">
                    <?php echo number_format($stats['total_drivers']); ?>
                </h3>
                <p style="color: var(--text-color); font-weight: 500;">السائقين</p>
            </div>
            
            <div class="card" style="text-align: center; padding: 30px 20px;">
                <div style="font-size: 2.5rem; color: var(--primary-color); margin-bottom: 10px;">
                    <i class="fas fa-user"></i>
                </div>
                <h3 style="font-size: 2rem; margin-bottom: 5px; color: var(--secondary-color);">
                    <?php echo number_format($stats['total_customers']); ?>
                </h3>
                <p style="color: var(--text-color); font-weight: 500;">العملاء</p>
            </div>
            
            <div class="card" style="text-align: center; padding: 30px 20px;">
                <div style="font-size: 2.5rem; color: var(--primary-color); margin-bottom: 10px;">
                    <i class="fas fa-route"></i>
                </div>
                <h3 style="font-size: 2rem; margin-bottom: 5px; color: var(--secondary-color);">
                    <?php echo number_format($stats['total_trips']); ?>
                </h3>
                <p style="color: var(--text-color); font-weight: 500;">إجمالي الرحلات</p>
            </div>
            
            <div class="card" style="text-align: center; padding: 30px 20px;">
                <div style="font-size: 2.5rem; color: var(--primary-color); margin-bottom: 10px;">
                    <i class="fas fa-calendar-check"></i>
                </div>
                <h3 style="font-size: 2rem; margin-bottom: 5px; color: var(--secondary-color);">
                    <?php echo number_format($stats['active_trips']); ?>
                </h3>
                <p style="color: var(--text-color); font-weight: 500;">رحلات نشطة</p>
            </div>
            
            <div class="card" style="text-align: center; padding: 30px 20px;">
                <div style="font-size: 2.5rem; color: var(--primary-color); margin-bottom: 10px;">
                    <i class="fas fa-ticket-alt"></i>
                </div>
                <h3 style="font-size: 2rem; margin-bottom: 5px; color: var(--secondary-color);">
                    <?php echo number_format($stats['total_bookings']); ?>
                </h3>
                <p style="color: var(--text-color); font-weight: 500;">إجمالي الحجوزات</p>
            </div>
            
            <div class="card" style="text-align: center; padding: 30px 20px;">
                <div style="font-size: 2.5rem; color: var(--primary-color); margin-bottom: 10px;">
                    <i class="fas fa-car-side"></i>
                </div>
                <h3 style="font-size: 2rem; margin-bottom: 5px; color: var(--secondary-color);">
                    <?php echo number_format($stats['total_cars']); ?>
                </h3>
                <p style="color: var(--text-color); font-weight: 500;">السيارات المسجلة</p>
            </div>
        </div>
    </div>
    
    <!-- متطلب PDF رقم 5: عمليات CRUD -->
    <div class="card" style="margin-bottom: 30px;">
        <h2 style="color: var(--primary-color); margin-bottom: 20px;">
            <i class="fas fa-database"></i> إدارة قاعدة البيانات (CRUD)
        </h2>
        
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px;">
            <!-- إدارة المستخدمين -->
            <div class="card" style="text-align: center; padding: 20px;">
                <div style="font-size: 3rem; color: var(--primary-color); margin-bottom: 15px;">
                    <i class="fas fa-users"></i>
                </div>
                <h4 style="margin-bottom: 15px;">إدارة المستخدمين</h4>
                <p style="margin-bottom: 20px; font-size: 0.9rem; line-height: 1.5;">
                    عرض، إضافة، تعديل وحذف المستخدمين والسائقين والعملاء
                </p>
                <a href="admin_crud.php?table=users" class="btn btn-primary" style="width: 100%;">
                    <i class="fas fa-edit"></i> إدارة المستخدمين
                </a>
            </div>
            
            <!-- إدارة الرحلات -->
            <div class="card" style="text-align: center; padding: 20px;">
                <div style="font-size: 3rem; color: var(--primary-color); margin-bottom: 15px;">
                    <i class="fas fa-route"></i>
                </div>
                <h4 style="margin-bottom: 15px;">إدارة الرحلات</h4>
                <p style="margin-bottom: 20px; font-size: 0.9rem; line-height: 1.5;">
                    عرض، إضافة، تعديل وحذف الرحلات ومتابعة حالتها
                </p>
                <a href="admin_crud.php?table=trips&action=add" class="btn btn-primary" style="width: 100%;">
                    <i class="fas fa-plus"></i> إضافة رحلة جديدة
                </a>
                <a href="admin_crud.php?table=trips" class="btn btn-outline" style="width: 100%; margin-top: 10px;">
                    <i class="fas fa-edit"></i> إدارة الرحلات
                </a>
            </div>
            
            <!-- إدارة الحجوزات -->
            <div class="card" style="text-align: center; padding: 20px;">
                <div style="font-size: 3rem; color: var(--primary-color); margin-bottom: 15px;">
                    <i class="fas fa-ticket-alt"></i>
                </div>
                <h4 style="margin-bottom: 15px;">إدارة الحجوزات</h4>
                <p style="margin-bottom: 20px; font-size: 0.9rem; line-height: 1.5;">
                    عرض، تعديل وحذف الحجوزات ومتابعة حالة الدفع
                </p>
                <a href="admin_crud.php?table=bookings" class="btn btn-primary" style="width: 100%;">
                    <i class="fas fa-edit"></i> إدارة الحجوزات
                </a>
            </div>
            
            <!-- إدارة السيارات -->
            <div class="card" style="text-align: center; padding: 20px;">
                <div style="font-size: 3rem; color: var(--primary-color); margin-bottom: 15px;">
                    <i class="fas fa-car"></i>
                </div>
                <h4 style="margin-bottom: 15px;">إدارة السيارات</h4>
                <p style="margin-bottom: 20px; font-size: 0.9rem; line-height: 1.5;">
                    عرض، إضافة، تعديل وحذف السيارات المسجلة في النظام
                </p>
                <a href="admin_crud.php?table=cars&action=add" class="btn btn-primary" style="width: 100%;">
                    <i class="fas fa-plus"></i> إضافة سيارة جديدة
                </a>
                <a href="admin_crud.php?table=cars" class="btn btn-outline" style="width: 100%; margin-top: 10px;">
                    <i class="fas fa-edit"></i> إدارة السيارات
                </a>
            </div>
            
            <!-- إدارة المحافظات -->
            <div class="card" style="text-align: center; padding: 20px;">
                <div style="font-size: 3rem; color: var(--primary-color); margin-bottom: 15px;">
                    <i class="fas fa-map-marker-alt"></i>
                </div>
                <h4 style="margin-bottom: 15px;">إدارة المحافظات</h4>
                <p style="margin-bottom: 20px; font-size: 0.9rem; line-height: 1.5;">
                    عرض، إضافة، تعديل وحذف المحافظات الأردنية
                </p>
                <a href="admin_crud.php?table=governorates" class="btn btn-primary" style="width: 100%;">
                    <i class="fas fa-edit"></i> إدارة المحافظات
                </a>
            </div>
            
            <!-- إدارة الجلسات -->
            <div class="card" style="text-align: center; padding: 20px;">
                <div style="font-size: 3rem; color: var(--primary-color); margin-bottom: 15px;">
                    <i class="fas fa-key"></i>
                </div>
                <h4 style="margin-bottom: 15px;">إدارة الجلسات</h4>
                <p style="margin-bottom: 20px; font-size: 0.9rem; line-height: 1.5;">
                    عرض وحذف جلسات المستخدمين النشطة والمنتهية الصلاحية
                </p>
                <a href="admin_crud.php?table=user_sessions" class="btn btn-primary" style="width: 100%;">
                    <i class="fas fa-edit"></i> إدارة الجلسات
                </a>
            </div>
        </div>
    </div>
    
    <!-- أدوات إضافية -->
    <div class="card" style="margin-bottom: 30px;">
        <h2 style="color: var(--primary-color); margin-bottom: 20px;">
            <i class="fas fa-tools"></i> أدوات إضافية
        </h2>
        
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px;">
            <!-- تقارير النظام -->
            <div class="card" style="text-align: center; padding: 20px;">
                <div style="font-size: 3rem; color: var(--secondary-color); margin-bottom: 15px;">
                    <i class="fas fa-chart-line"></i>
                </div>
                <h4 style="margin-bottom: 15px;">تقارير النظام</h4>
                <p style="margin-bottom: 20px; font-size: 0.9rem; line-height: 1.5;">
                    تقارير مفصلة عن الاستخدام والإحصائيات والأداء
                </p>
                <a href="admin_reports.php" class="btn btn-secondary" style="width: 100%;">
                    <i class="fas fa-file-alt"></i> عرض التقارير
                </a>
            </div>
            
            <!-- نسخ احتياطي -->
            <div class="card" style="text-align: center; padding: 20px;">
                <div style="font-size: 3rem; color: var(--secondary-color); margin-bottom: 15px;">
                    <i class="fas fa-download"></i>
                </div>
                <h4 style="margin-bottom: 15px;">نسخ احتياطي</h4>
                <p style="margin-bottom: 20px; font-size: 0.9rem; line-height: 1.5;">
                    إنشاء واستعادة النسخ الاحتياطية لقاعدة البيانات
                </p>
                <a href="admin_backup.php" class="btn btn-secondary" style="width: 100%;">
                    <i class="fas fa-database"></i> إدارة النسخ
                </a>
            </div>
            
            <!-- إعدادات النظام -->
            <div class="card" style="text-align: center; padding: 20px;">
                <div style="font-size: 3rem; color: var(--secondary-color); margin-bottom: 15px;">
                    <i class="fas fa-cog"></i>
                </div>
                <h4 style="margin-bottom: 15px;">إعدادات النظام</h4>
                <p style="margin-bottom: 20px; font-size: 0.9rem; line-height: 1.5;">
                    تكوين إعدادات التطبيق والأمان والإشعارات
                </p>
                <a href="admin_settings.php" class="btn btn-secondary" style="width: 100%;">
                    <i class="fas fa-wrench"></i> الإعدادات
                </a>
            </div>
            
            <!-- سجل الأنشطة -->
            <div class="card" style="text-align: center; padding: 20px;">
                <div style="font-size: 3rem; color: var(--secondary-color); margin-bottom: 15px;">
                    <i class="fas fa-history"></i>
                </div>
                <h4 style="margin-bottom: 15px;">سجل الأنشطة</h4>
                <p style="margin-bottom: 20px; font-size: 0.9rem; line-height: 1.5;">
                    متابعة أنشطة المستخدمين والعمليات في النظام
                </p>
                <a href="admin_logs.php" class="btn btn-secondary" style="width: 100%;">
                    <i class="fas fa-list"></i> عرض السجل
                </a>
            </div>
        </div>
    </div>
    
    <!-- آخر الأنشطة -->
    <div class="card">
        <h2 style="color: var(--primary-color); margin-bottom: 20px;">
            <i class="fas fa-clock"></i> آخر الأنشطة
        </h2>
        
        <?php
        try {
            // جلب آخر الحجوزات
            $stmt = $pdo->query("
                SELECT b.booking_date, u.full_name as customer_name, 
                       g1.name_ar as from_name, g2.name_ar as to_name,
                       b.total_price
                FROM bookings b
                JOIN users u ON b.customer_id = u.user_id
                JOIN trips t ON b.trip_id = t.trip_id
                JOIN governorates g1 ON t.from_governorate_id = g1.governorate_id
                JOIN governorates g2 ON t.to_governorate_id = g2.governorate_id
                ORDER BY b.booking_date DESC
                LIMIT 10
            ");
            $recent_bookings = $stmt->fetchAll();
            
            // جلب آخر المستخدمين المسجلين
            $stmt = $pdo->query("
                SELECT created_at, full_name, user_type
                FROM users
                ORDER BY created_at DESC
                LIMIT 5
            ");
            $recent_users = $stmt->fetchAll();
            
        } catch (Exception $e) {
            $recent_bookings = [];
            $recent_users = [];
            error_log($e->getMessage());
        }
        ?>
        
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(400px, 1fr)); gap: 30px;">
            <!-- آخر الحجوزات -->
            <div>
                <h4 style="color: var(--secondary-color); margin-bottom: 15px;">
                    <i class="fas fa-ticket-alt"></i> آخر الحجوزات
                </h4>
                <?php if (empty($recent_bookings)): ?>
                <p style="color: var(--text-color); opacity: 0.7;">لا توجد حجوزات حديثة</p>
                <?php else: ?>
                <div style="max-height: 300px; overflow-y: auto;">
                    <?php foreach ($recent_bookings as $booking): ?>
                    <div style="padding: 10px; border-bottom: 1px solid var(--light-sand); font-size: 0.9rem;">
                        <div style="font-weight: bold; color: var(--primary-color);">
                            <?php echo htmlspecialchars($booking['customer_name']); ?>
                        </div>
                        <div style="color: var(--text-color); opacity: 0.8;">
                            <?php echo htmlspecialchars($booking['from_name'] . ' → ' . $booking['to_name']); ?>
                            <span style="margin-right: 10px; color: var(--secondary-color);">
                                <?php echo number_format($booking['total_price'], 2); ?> د
                            </span>
                        </div>
                        <div style="font-size: 0.8rem; color: var(--text-color); opacity: 0.6;">
                            <?php echo date('Y/m/d H:i', strtotime($booking['booking_date'])); ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
            
            <!-- آخر المستخدمين -->
            <div>
                <h4 style="color: var(--secondary-color); margin-bottom: 15px;">
                    <i class="fas fa-user-plus"></i> آخر المستخدمين المسجلين
                </h4>
                <?php if (empty($recent_users)): ?>
                <p style="color: var(--text-color); opacity: 0.7;">لا توجد تسجيلات حديثة</p>
                <?php else: ?>
                <div style="max-height: 300px; overflow-y: auto;">
                    <?php foreach ($recent_users as $user): ?>
                    <div style="padding: 10px; border-bottom: 1px solid var(--light-sand); font-size: 0.9rem;">
                        <div style="font-weight: bold; color: var(--primary-color);">
                            <?php echo htmlspecialchars($user['full_name']); ?>
                        </div>
                        <div style="color: var(--text-color); opacity: 0.8;">
                            <?php 
                            $user_types = ['customer' => 'عميل', 'driver' => 'سائق', 'admin' => 'مسؤول'];
                            echo $user_types[$user['user_type']] ?? $user['user_type'];
                            ?>
                        </div>
                        <div style="font-size: 0.8rem; color: var(--text-color); opacity: 0.6;">
                            <?php echo date('Y/m/d H:i', strtotime($user['created_at'])); ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
// تحديث الإحصائيات كل 30 ثانية
setInterval(function() {
    // يمكن إضافة تحديث ديناميكي للإحصائيات هنا
}, 30000);
</script>

<?php require_once 'includes/footer.php'; ?>


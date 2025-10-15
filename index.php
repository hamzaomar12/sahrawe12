<?php
/**
 * الصفحة الرئيسية لتطبيق صحراوي
 * Main page for Sahrawi Transportation App
 * 
 * متطلب PDF رقم 1: الصفحة الرئيسية - اختيار من (عميل، سائق، معلومات، مسؤول)
 */

$page_title = 'صحراوي - الصفحة الرئيسية';
require_once 'includes/header.php';

$current_user = getCurrentUser();
?>

<!-- القسم الرئيسي -->
<div class="hero-section">
    <div class="container">
        <h1 class="hero-title">
            <i class="fas fa-car" style="color: var(--primary-color);"></i>
            مرحباً بك في صحراوي
        </h1>
        <p class="hero-subtitle">
            تطبيق النقل الأول في الأردن لحجز المقاعد في السيارات للتنقل بين المحافظات بسهولة وأمان
        </p>
        
        <?php if (!$current_user): ?>
        <div style="margin-top: 30px;">
            <a href="register.php" class="btn btn-primary" style="margin-left: 15px;">
                <i class="fas fa-user-plus"></i> انضم إلينا الآن
            </a>
            <a href="customer.php" class="btn btn-outline">
                <i class="fas fa-search"></i> تصفح الرحلات
            </a>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- متطلب PDF رقم 1: اختيار نوع المستخدم -->
<div class="container">
    <h2 style="text-align: center; margin-bottom: 30px; color: var(--primary-color);">
        <i class="fas fa-users"></i> اختر نوع الخدمة
    </h2>
    
    <div class="features-grid">
        <!-- عميل (ركوب) -->
        <div class="card feature-card">
            <div class="feature-icon">
                <i class="fas fa-user"></i>
            </div>
            <h3 style="color: var(--primary-color); margin-bottom: 15px;">عميل (ركوب)</h3>
            <p style="margin-bottom: 20px; line-height: 1.6;">
                ابحث عن الرحلات المتاحة واحجز مقعدك بسهولة للتنقل بين محافظات الأردن بأسعار مناسبة.
            </p>
            <ul style="list-style: none; padding: 0; margin-bottom: 20px; text-align: right;">
                <li style="margin-bottom: 8px;">
                    <i class="fas fa-check" style="color: var(--secondary-color); margin-left: 8px;"></i>
                    بحث سهل عن الرحلات
                </li>
                <li style="margin-bottom: 8px;">
                    <i class="fas fa-check" style="color: var(--secondary-color); margin-left: 8px;"></i>
                    حجز فوري للمقاعد
                </li>
                <li style="margin-bottom: 8px;">
                    <i class="fas fa-check" style="color: var(--secondary-color); margin-left: 8px;"></i>
                    أسعار تنافسية
                </li>
                <li style="margin-bottom: 8px;">
                    <i class="fas fa-check" style="color: var(--secondary-color); margin-left: 8px;"></i>
                    رحلات آمنة ومريحة
                </li>
            </ul>
            <a href="customer.php" class="btn btn-primary" style="width: 100%;">
                <i class="fas fa-search"></i> ابحث عن رحلة
            </a>
        </div>
        
        <!-- سائق (قيادة) -->
        <div class="card feature-card">
            <div class="feature-icon">
                <i class="fas fa-car"></i>
            </div>
            <h3 style="color: var(--primary-color); margin-bottom: 15px;">سائق (قيادة)</h3>
            <p style="margin-bottom: 20px; line-height: 1.6;">
                انضم كسائق وابدأ بتقديم خدمات النقل للركاب واكسب دخلاً إضافياً من رحلاتك اليومية.
            </p>
            <ul style="list-style: none; padding: 0; margin-bottom: 20px; text-align: right;">
                <li style="margin-bottom: 8px;">
                    <i class="fas fa-check" style="color: var(--secondary-color); margin-left: 8px;"></i>
                    إدارة الرحلات بسهولة
                </li>
                <li style="margin-bottom: 8px;">
                    <i class="fas fa-check" style="color: var(--secondary-color); margin-left: 8px;"></i>
                    متابعة الحجوزات
                </li>
                <li style="margin-bottom: 8px;">
                    <i class="fas fa-check" style="color: var(--secondary-color); margin-left: 8px;"></i>
                    دخل إضافي مضمون
                </li>
                <li style="margin-bottom: 8px;">
                    <i class="fas fa-check" style="color: var(--secondary-color); margin-left: 8px;"></i>
                    مرونة في المواعيد
                </li>
            </ul>
            <?php if ($current_user && $current_user['user_type'] == 'driver'): ?>
                <a href="driver.php" class="btn btn-secondary" style="width: 100%;">
                    <i class="fas fa-tachometer-alt"></i> لوحة التحكم
                </a>
            <?php else: ?>
                <a href="register.php?type=driver" class="btn btn-secondary" style="width: 100%;">
                    <i class="fas fa-user-plus"></i> انضم كسائق
                </a>
            <?php endif; ?>
        </div>
        
        <!-- معلومات (حول) -->
        <div class="card feature-card">
            <div class="feature-icon">
                <i class="fas fa-info-circle"></i>
            </div>
            <h3 style="color: var(--primary-color); margin-bottom: 15px;">معلومات (حول)</h3>
            <p style="margin-bottom: 20px; line-height: 1.6;">
                تعرف على المزيد حول تطبيق صحراوي وكيفية عمله وفوائده للمسافرين والسائقين في الأردن.
            </p>
            <ul style="list-style: none; padding: 0; margin-bottom: 20px; text-align: right;">
                <li style="margin-bottom: 8px;">
                    <i class="fas fa-check" style="color: var(--secondary-color); margin-left: 8px;"></i>
                    قصة التطبيق
                </li>
                <li style="margin-bottom: 8px;">
                    <i class="fas fa-check" style="color: var(--secondary-color); margin-left: 8px;"></i>
                    كيفية الاستخدام
                </li>
                <li style="margin-bottom: 8px;">
                    <i class="fas fa-check" style="color: var(--secondary-color); margin-left: 8px;"></i>
                    الأسئلة الشائعة
                </li>
                <li style="margin-bottom: 8px;">
                    <i class="fas fa-check" style="color: var(--secondary-color); margin-left: 8px;"></i>
                    تواصل معنا
                </li>
            </ul>
            <a href="about.php" class="btn btn-outline" style="width: 100%;">
                <i class="fas fa-book-open"></i> اقرأ المزيد
            </a>
        </div>
        
        <!-- مسؤول (للمسؤولين فقط) -->
        <?php if ($current_user && $current_user['user_type'] == 'admin'): ?>
        <div class="card feature-card">
            <div class="feature-icon">
                <i class="fas fa-cog"></i>
            </div>
            <h3 style="color: var(--primary-color); margin-bottom: 15px;">مسؤول</h3>
            <p style="margin-bottom: 20px; line-height: 1.6;">
                لوحة تحكم المسؤول لإدارة النظام والمستخدمين والرحلات وجميع عمليات قاعدة البيانات.
            </p>
            <ul style="list-style: none; padding: 0; margin-bottom: 20px; text-align: right;">
                <li style="margin-bottom: 8px;">
                    <i class="fas fa-check" style="color: var(--secondary-color); margin-left: 8px;"></i>
                    إدارة المستخدمين
                </li>
                <li style="margin-bottom: 8px;">
                    <i class="fas fa-check" style="color: var(--secondary-color); margin-left: 8px;"></i>
                    إدارة الرحلات
                </li>
                <li style="margin-bottom: 8px;">
                    <i class="fas fa-check" style="color: var(--secondary-color); margin-left: 8px;"></i>
                    عمليات CRUD
                </li>
                <li style="margin-bottom: 8px;">
                    <i class="fas fa-check" style="color: var(--secondary-color); margin-left: 8px;"></i>
                    تقارير النظام
                </li>
            </ul>
            <a href="admin.php" class="btn btn-primary" style="width: 100%;">
                <i class="fas fa-tools"></i> لوحة التحكم
            </a>
        </div>
        <?php endif; ?>
    </div>
    
    <!-- إحصائيات سريعة -->
    <div style="margin-top: 50px;">
        <h2 style="text-align: center; margin-bottom: 30px; color: var(--primary-color);">
            <i class="fas fa-chart-bar"></i> إحصائيات التطبيق
        </h2>
        
        <?php
        // جلب إحصائيات سريعة
        try {
            $pdo = getDBConnection();
            
            // عدد الرحلات المتاحة
            $stmt = $pdo->query("SELECT COUNT(*) as count FROM trips WHERE trip_status = 'scheduled' AND departure_date >= CURDATE()");
            $available_trips = $stmt->fetch()['count'];
            
            // عدد المستخدمين المسجلين
            $stmt = $pdo->query("SELECT COUNT(*) as count FROM users WHERE is_active = 1");
            $total_users = $stmt->fetch()['count'];
            
            // عدد السائقين النشطين
            $stmt = $pdo->query("SELECT COUNT(*) as count FROM users WHERE user_type = 'driver' AND is_active = 1");
            $active_drivers = $stmt->fetch()['count'];
            
            // عدد الحجوزات المؤكدة
            $stmt = $pdo->query("SELECT COUNT(*) as count FROM bookings WHERE booking_status = 'confirmed'");
            $confirmed_bookings = $stmt->fetch()['count'];
            
        } catch (Exception $e) {
            $available_trips = 0;
            $total_users = 0;
            $active_drivers = 0;
            $confirmed_bookings = 0;
        }
        ?>
        
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px;">
            <div class="card" style="text-align: center; padding: 30px 20px;">
                <div style="font-size: 2.5rem; color: var(--primary-color); margin-bottom: 10px;">
                    <i class="fas fa-route"></i>
                </div>
                <h3 style="font-size: 2rem; margin-bottom: 5px; color: var(--secondary-color);">
                    <?php echo number_format($available_trips); ?>
                </h3>
                <p style="color: var(--text-color); font-weight: 500;">رحلة متاحة</p>
            </div>
            
            <div class="card" style="text-align: center; padding: 30px 20px;">
                <div style="font-size: 2.5rem; color: var(--primary-color); margin-bottom: 10px;">
                    <i class="fas fa-users"></i>
                </div>
                <h3 style="font-size: 2rem; margin-bottom: 5px; color: var(--secondary-color);">
                    <?php echo number_format($total_users); ?>
                </h3>
                <p style="color: var(--text-color); font-weight: 500;">مستخدم مسجل</p>
            </div>
            
            <div class="card" style="text-align: center; padding: 30px 20px;">
                <div style="font-size: 2.5rem; color: var(--primary-color); margin-bottom: 10px;">
                    <i class="fas fa-car"></i>
                </div>
                <h3 style="font-size: 2rem; margin-bottom: 5px; color: var(--secondary-color);">
                    <?php echo number_format($active_drivers); ?>
                </h3>
                <p style="color: var(--text-color); font-weight: 500;">سائق نشط</p>
            </div>
            
            <div class="card" style="text-align: center; padding: 30px 20px;">
                <div style="font-size: 2.5rem; color: var(--primary-color); margin-bottom: 10px;">
                    <i class="fas fa-check-circle"></i>
                </div>
                <h3 style="font-size: 2rem; margin-bottom: 5px; color: var(--secondary-color);">
                    <?php echo number_format($confirmed_bookings); ?>
                </h3>
                <p style="color: var(--text-color); font-weight: 500;">حجز مؤكد</p>
            </div>
        </div>
    </div>
    
    <!-- دعوة للعمل -->
    <?php if (!$current_user): ?>
    <div style="margin-top: 50px; text-align: center; padding: 40px; background: linear-gradient(135deg, var(--accent-color), var(--light-sand)); border-radius: 10px;">
        <h2 style="color: var(--text-color); margin-bottom: 20px;">
            <i class="fas fa-rocket"></i> ابدأ رحلتك معنا اليوم
        </h2>
        <p style="color: var(--text-color); margin-bottom: 30px; font-size: 1.1rem;">
            انضم إلى آلاف المستخدمين الذين يثقون بصحراوي للتنقل الآمن والمريح
        </p>
        <div>
            <a href="register.php" class="btn btn-primary" style="margin-left: 15px;">
                <i class="fas fa-user-plus"></i> إنشاء حساب جديد
            </a>
            <a href="login.php" class="btn btn-outline">
                <i class="fas fa-sign-in-alt"></i> تسجيل الدخول
            </a>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php require_once 'includes/footer.php'; ?>


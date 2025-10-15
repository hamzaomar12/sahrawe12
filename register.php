<?php
/**
 * صفحة التسجيل لتطبيق صحراوي
 * Registration page for Sahrawi Transportation App
 * 
 * متطلب PDF رقم 9: تسجيل المستخدمين والسائقين
 * متطلب PDF رقم 17: استخدام نمط PRG
 * متطلب PDF رقم 18: تجنب حقن SQL و HTML
 */

require_once 'config.php';

// إعادة توجيه المستخدمين المسجلين
if (isLoggedIn()) {
    redirect('index.php');
}

$error_message = '';
$success_message = '';

// معالجة التسجيل
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // متطلب PDF رقم 17: التحقق من رمز CSRF
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error_message = 'رمز الأمان غير صحيح';
    } else {
        // متطلب PDF رقم 18: تنظيف البيانات
        $username = sanitizeInput($_POST['username'] ?? '');
        $email = sanitizeInput($_POST['email'] ?? '');
        $full_name = sanitizeInput($_POST['full_name'] ?? '');
        $phone = sanitizeInput($_POST['phone'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        $user_type = sanitizeInput($_POST['user_type'] ?? 'customer');
        
        // التحقق من صحة البيانات
        if (empty($username) || empty($email) || empty($full_name) || empty($password)) {
            $error_message = 'يرجى ملء جميع الحقول المطلوبة';
        } elseif ($password !== $confirm_password) {
            $error_message = 'كلمة المرور وتأكيد كلمة المرور غير متطابقتين';
        } elseif (strlen($password) < 6) {
            $error_message = 'كلمة المرور يجب أن تكون 6 أحرف على الأقل';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error_message = 'البريد الإلكتروني غير صحيح';
        } elseif (!in_array($user_type, ['customer', 'driver'])) {
            $error_message = 'نوع المستخدم غير صحيح';
        } else {
            try {
                $pdo = getDBConnection();
                
                // التحقق من عدم وجود اسم المستخدم أو البريد الإلكتروني
                $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = ? OR email = ?");
                $stmt->execute([$username, $email]);
                
                if ($stmt->fetchColumn() > 0) {
                    $error_message = 'اسم المستخدم أو البريد الإلكتروني مستخدم بالفعل';
                } else {
                    // إنشاء المستخدم الجديد
                    $password_hash = password_hash($password, PASSWORD_DEFAULT);
                    
                    $stmt = $pdo->prepare("INSERT INTO users (username, email, password_hash, full_name, phone, user_type) VALUES (?, ?, ?, ?, ?, ?)");
                    $stmt->execute([$username, $email, $password_hash, $full_name, $phone, $user_type]);
                    
                    $success_message = 'تم إنشاء الحساب بنجاح! يمكنك الآن تسجيل الدخول.';
                    
                    // متطلب PDF رقم 17: نمط PRG - إعادة التوجيه بعد النجاح
                    setMessage($success_message, 'success');
                    redirect('login.php');
                }
            } catch (Exception $e) {
                $error_message = 'حدث خطأ أثناء إنشاء الحساب';
                error_log($e->getMessage());
            }
        }
    }
}

$page_title = 'إنشاء حساب جديد - صحراوي';
require_once 'includes/header.php';
?>

<div class="container" style="max-width: 600px; margin-top: 30px;">
    <div class="card">
        <div style="text-align: center; margin-bottom: 30px;">
            <h1 style="color: var(--primary-color); margin-bottom: 10px;">
                <i class="fas fa-user-plus"></i> إنشاء حساب جديد
            </h1>
            <p style="color: var(--text-color); opacity: 0.8;">
                انضم إلى صحراوي واستمتع بخدمات النقل المريحة والآمنة
            </p>
        </div>
        
        <?php if ($error_message): ?>
        <div class="alert alert-error">
            <i class="fas fa-exclamation-triangle"></i>
            <?php echo htmlspecialchars($error_message); ?>
        </div>
        <?php endif; ?>
        
        <?php if ($success_message): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i>
            <?php echo htmlspecialchars($success_message); ?>
        </div>
        <?php endif; ?>
        
        <form method="POST" action="register.php">
            <!-- متطلب PDF رقم 17: رمز CSRF -->
            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
            
            <div class="form-group">
                <label for="user_type" class="form-label">
                    <i class="fas fa-users"></i> نوع الحساب
                </label>
                <select id="user_type" name="user_type" class="form-control" required>
                    <option value="customer" <?php echo ($_POST['user_type'] ?? '') === 'customer' ? 'selected' : ''; ?>>
                        عميل (ركوب)
                    </option>
                    <option value="driver" <?php echo ($_POST['user_type'] ?? '') === 'driver' ? 'selected' : ''; ?>>
                        سائق (قيادة)
                    </option>
                </select>
            </div>
            
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                <div class="form-group">
                    <label for="username" class="form-label">
                        <i class="fas fa-user"></i> اسم المستخدم *
                    </label>
                    <input 
                        type="text" 
                        id="username" 
                        name="username" 
                        class="form-control" 
                        required 
                        value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>"
                        placeholder="اختر اسم مستخدم فريد"
                    >
                </div>
                
                <div class="form-group">
                    <label for="email" class="form-label">
                        <i class="fas fa-envelope"></i> البريد الإلكتروني *
                    </label>
                    <input 
                        type="email" 
                        id="email" 
                        name="email" 
                        class="form-control" 
                        required 
                        value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>"
                        placeholder="example@email.com"
                    >
                </div>
            </div>
            
            <div class="form-group">
                <label for="full_name" class="form-label">
                    <i class="fas fa-id-card"></i> الاسم الكامل *
                </label>
                <input 
                    type="text" 
                    id="full_name" 
                    name="full_name" 
                    class="form-control" 
                    required 
                    value="<?php echo htmlspecialchars($_POST['full_name'] ?? ''); ?>"
                    placeholder="أدخل اسمك الكامل"
                >
            </div>
            
            <div class="form-group">
                <label for="phone" class="form-label">
                    <i class="fas fa-phone"></i> رقم الهاتف
                </label>
                <input 
                    type="tel" 
                    id="phone" 
                    name="phone" 
                    class="form-control" 
                    value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>"
                    placeholder="07xxxxxxxx"
                >
            </div>
            
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                <div class="form-group">
                    <label for="password" class="form-label">
                        <i class="fas fa-lock"></i> كلمة المرور *
                    </label>
                    <input 
                        type="password" 
                        id="password" 
                        name="password" 
                        class="form-control" 
                        required 
                        placeholder="6 أحرف على الأقل"
                        minlength="6"
                    >
                </div>
                
                <div class="form-group">
                    <label for="confirm_password" class="form-label">
                        <i class="fas fa-lock"></i> تأكيد كلمة المرور *
                    </label>
                    <input 
                        type="password" 
                        id="confirm_password" 
                        name="confirm_password" 
                        class="form-control" 
                        required 
                        placeholder="أعد إدخال كلمة المرور"
                    >
                </div>
            </div>
            
            <div class="form-group">
                <button type="submit" class="btn btn-primary" style="width: 100%;">
                    <i class="fas fa-user-plus"></i> إنشاء الحساب
                </button>
            </div>
        </form>
        
        <div style="text-align: center; margin-top: 20px; padding-top: 20px; border-top: 1px solid var(--light-sand);">
            <p style="margin-bottom: 15px;">لديك حساب بالفعل؟</p>
            <a href="login.php" class="btn btn-outline">
                <i class="fas fa-sign-in-alt"></i> تسجيل الدخول
            </a>
        </div>
    </div>
</div>

<script>
// التحقق من تطابق كلمة المرور
document.getElementById('confirm_password').addEventListener('input', function() {
    const password = document.getElementById('password').value;
    const confirmPassword = this.value;
    
    if (password !== confirmPassword) {
        this.setCustomValidity('كلمة المرور غير متطابقة');
    } else {
        this.setCustomValidity('');
    }
});

// تحديث وصف نوع الحساب
document.getElementById('user_type').addEventListener('change', function() {
    const descriptions = {
        'customer': 'احجز مقاعد في الرحلات المتاحة للتنقل بين المحافظات',
        'driver': 'قدم خدمات النقل للركاب واكسب دخلاً إضافياً'
    };
    
    // يمكن إضافة عرض الوصف هنا
});
</script>

<?php require_once 'includes/footer.php'; ?>


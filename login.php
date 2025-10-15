<?php
/**
 * صفحة تسجيل الدخول لتطبيق صحراوي
 * Login page for Sahrawi Transportation App
 * 
 * متطلب PDF رقم 9: زر تسجيل الدخول/الخروج
 * متطلب PDF رقم 17: استخدام نمط PRG
 * متطلب PDF رقم 18: تجنب حقن SQL و HTML
 */

require_once 'config.php';

// إعادة توجيه المستخدمين المسجلين
if (isLoggedIn()) {
    redirect('index.php');
}

$error_message = '';

// معالجة تسجيل الدخول
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // متطلب PDF رقم 17: التحقق من رمز CSRF
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error_message = 'رمز الأمان غير صحيح';
    } else {
        // متطلب PDF رقم 18: تنظيف البيانات
        $username = sanitizeInput($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        
        if (empty($username) || empty($password)) {
            $error_message = 'يرجى إدخال اسم المستخدم وكلمة المرور';
        } else {
            try {
                $pdo = getDBConnection();
                
                // متطلب PDF رقم 18: استخدام Prepared Statements لتجنب حقن SQL
                $stmt = $pdo->prepare("SELECT * FROM users WHERE (username = ? OR email = ?) AND is_active = 1");
                $stmt->execute([$username, $username]);
                $user = $stmt->fetch();
                
                if ($user && password_verify($password, $user['password_hash'])) {
                    // تسجيل دخول ناجح
                    $_SESSION['user_id'] = $user['user_id'];
                    $_SESSION['username'] = $user['username'];
                    $_SESSION['user_type'] = $user['user_type'];
                    
                    // متطلب PDF رقم 16: إدارة الجلسات
                    $session_id = session_id();
                    $expires_at = date('Y-m-d H:i:s', time() + (24 * 60 * 60)); // 24 ساعة
                    
                    $stmt = $pdo->prepare("INSERT INTO user_sessions (session_id, user_id, expires_at, ip_address, user_agent) VALUES (?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE expires_at = ?, ip_address = ?, user_agent = ?");
                    $stmt->execute([
                        $session_id, 
                        $user['user_id'], 
                        $expires_at, 
                        $_SERVER['REMOTE_ADDR'] ?? '', 
                        $_SERVER['HTTP_USER_AGENT'] ?? '',
                        $expires_at,
                        $_SERVER['REMOTE_ADDR'] ?? '',
                        $_SERVER['HTTP_USER_AGENT'] ?? ''
                    ]);
                    
                    setMessage('مرحباً بك، ' . $user['full_name'], 'success');
                    
                    // متطلب PDF رقم 17: نمط PRG - إعادة التوجيه بعد POST
                    $redirect_url = 'index.php';
                    if ($user['user_type'] === 'driver') {
                        $redirect_url = 'driver.php';
                    } elseif ($user['user_type'] === 'admin') {
                        $redirect_url = 'admin.php';
                    }
                    
                    redirect($redirect_url);
                } else {
                    $error_message = 'اسم المستخدم أو كلمة المرور غير صحيحة';
                }
            } catch (Exception $e) {
                $error_message = 'حدث خطأ أثناء تسجيل الدخول';
                error_log($e->getMessage());
            }
        }
    }
}

$page_title = 'تسجيل الدخول - صحراوي';
require_once 'includes/header.php';
?>

<div class="container" style="max-width: 500px; margin-top: 50px;">
    <div class="card">
        <div style="text-align: center; margin-bottom: 30px;">
            <h1 style="color: var(--primary-color); margin-bottom: 10px;">
                <i class="fas fa-sign-in-alt"></i> تسجيل الدخول
            </h1>
            <p style="color: var(--text-color); opacity: 0.8;">
                ادخل إلى حسابك للوصول إلى جميع الخدمات
            </p>
        </div>
        
        <?php if ($error_message): ?>
        <div class="alert alert-error">
            <i class="fas fa-exclamation-triangle"></i>
            <?php echo htmlspecialchars($error_message); ?>
        </div>
        <?php endif; ?>
        
        <form method="POST" action="login.php">
            <!-- متطلب PDF رقم 17: رمز CSRF -->
            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
            
            <div class="form-group">
                <label for="username" class="form-label">
                    <i class="fas fa-user"></i> اسم المستخدم أو البريد الإلكتروني
                </label>
                <input 
                    type="text" 
                    id="username" 
                    name="username" 
                    class="form-control" 
                    required 
                    value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>"
                    placeholder="أدخل اسم المستخدم أو البريد الإلكتروني"
                >
            </div>
            
            <div class="form-group">
                <label for="password" class="form-label">
                    <i class="fas fa-lock"></i> كلمة المرور
                </label>
                <input 
                    type="password" 
                    id="password" 
                    name="password" 
                    class="form-control" 
                    required 
                    placeholder="أدخل كلمة المرور"
                >
            </div>
            
            <div class="form-group">
                <button type="submit" class="btn btn-primary" style="width: 100%;">
                    <i class="fas fa-sign-in-alt"></i> تسجيل الدخول
                </button>
            </div>
        </form>
        
        <div style="text-align: center; margin-top: 20px; padding-top: 20px; border-top: 1px solid var(--light-sand);">
            <p style="margin-bottom: 15px;">ليس لديك حساب؟</p>
            <a href="register.php" class="btn btn-outline">
                <i class="fas fa-user-plus"></i> إنشاء حساب جديد
            </a>
        </div>
        
        <!-- حسابات تجريبية للاختبار -->
        <div style="margin-top: 30px; padding: 20px; background-color: var(--light-sand); border-radius: 5px;">
            <h4 style="color: var(--primary-color); margin-bottom: 15px;">
                <i class="fas fa-info-circle"></i> حسابات تجريبية للاختبار
            </h4>
            <div style="font-size: 0.9rem; line-height: 1.6;">
                <p><strong>مسؤول:</strong> admin / password</p>
                <p><strong>سائق:</strong> driver1 / password</p>
                <p><strong>عميل:</strong> customer1 / password</p>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>


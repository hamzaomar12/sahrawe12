<?php
/**
 * صفحة إضافة رحلة جديدة للسائق - تطبيق صحراوي
 * Add New Trip page for Driver - Sahrawi Transportation App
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

// جلب سيارات السائق النشطة
$stmt = $pdo->prepare("SELECT car_id, car_model, car_year, license_plate, total_seats FROM cars WHERE driver_id = ? AND is_active = 1");
$stmt->execute([$current_user['user_id']]);
$driver_cars = $stmt->fetchAll();

// جلب المحافظات
$stmt = $pdo->query("SELECT governorate_id, name_ar FROM governorates ORDER BY name_ar");
$governorates = $stmt->fetchAll();

// معالجة إرسال النموذج
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // التحقق من رمز CSRF
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        setMessage('خطأ في التحقق من الأمان', 'error');
        redirect('add_trip.php');
    }

    // تنظيف واستلام البيانات
    $car_id = intval($_POST['car_id'] ?? 0);
    $from_governorate_id = intval($_POST['from_governorate_id'] ?? 0);
    $to_governorate_id = intval($_POST['to_governorate_id'] ?? 0);
    $departure_date = trim($_POST['departure_date'] ?? '');
    $departure_time = trim($_POST['departure_time'] ?? '');
    $price_per_seat = floatval($_POST['price_per_seat'] ?? 0);
    $notes = sanitizeInput($_POST['notes'] ?? '');

    try {
        // التحقق من صحة البيانات
        if (empty($car_id) || empty($from_governorate_id) || empty($to_governorate_id) || empty($departure_date) || empty($departure_time) || $price_per_seat <= 0) {
            throw new Exception('يرجى ملء جميع الحقول المطلوبة بشكل صحيح');
        }

        if ($from_governorate_id === $to_governorate_id) {
            throw new Exception('محافظة الانطلاق والوصول يجب أن تكونا مختلفتين');
        }

        // التحقق من أن السيارة مملوكة للسائق
        $stmt = $pdo->prepare("SELECT total_seats FROM cars WHERE car_id = ? AND driver_id = ? AND is_active = 1");
        $stmt->execute([$car_id, $current_user['user_id']]);
        $car = $stmt->fetch();
        if (!$car) {
            throw new Exception('السيارة المحددة غير صالحة أو غير مملوكة لك');
        }

        // التحقق من تاريخ ووقت الرحلة
        $departure_datetime = new DateTime($departure_date . ' ' . $departure_time, new DateTimeZone('Asia/Amman'));
        $now = new DateTime('now', new DateTimeZone('Asia/Amman'));
        if ($departure_datetime <= $now) {
            throw new Exception('تاريخ ووقت الرحلة يجب أن يكون في المستقبل');
        }

        // التحقق من عدم وجود تداخل في الرحلات لنفس السيارة
        $stmt = $pdo->prepare("SELECT trip_id FROM trips WHERE car_id = ? AND departure_date = ? AND departure_time = ? AND trip_status != 'cancelled'");
        $stmt->execute([$car_id, $departure_date, $departure_time]);
        if ($stmt->fetch()) {
            throw new Exception('لديك رحلة أخرى مجدولة لهذه السيارة في نفس الوقت والتاريخ');
        }

        // إدراج الرحلة الجديدة
        $stmt = $pdo->prepare("
            INSERT INTO trips (car_id, driver_id, from_governorate_id, to_governorate_id, departure_date, departure_time, price_per_seat, available_seats, notes, trip_status, created_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'scheduled', NOW())
        ");
        
        $stmt->execute([
            $car_id,
            $current_user['user_id'],
            $from_governorate_id,
            $to_governorate_id,
            $departure_date,
            $departure_time,
            $price_per_seat,
            $car['total_seats'], // المقاعد المتاحة هي إجمالي مقاعد السيارة عند الإنشاء
            $notes
        ]);

        setMessage('تم إضافة الرحلة بنجاح!', 'success');
        redirect('driver.php');

    } catch (Exception $e) {
        setMessage($e->getMessage(), 'error');
    }
}

$page_title = 'إضافة رحلة جديدة - صحراوي';
require_once 'includes/header.php';
?>

<div class="container">
    <div class="card" style="max-width: 700px; margin: 2rem auto;">
        <h1 style="color: var(--primary-color); text-align: center; margin-bottom: 20px;">
            <i class="fas fa-route"></i> إضافة رحلة جديدة
        </h1>

        <?php
        $message = getMessage();
        if ($message) {
            echo '<div class="alert alert-' . htmlspecialchars($message['type']) . '" style="margin-bottom: 20px;">' . htmlspecialchars($message['message']) . '</div>';
        }
        ?>

        <?php if (empty($driver_cars)): ?>
            <div class="alert alert-warning" style="text-align: center;">
                <p>يجب عليك إضافة سيارة واحدة على الأقل قبل أن تتمكن من إنشاء رحلة.</p>
                <a href="driver.php" class="btn btn-primary" style="margin-top: 10px;">العودة إلى لوحة التحكم وإضافة سيارة</a>
            </div>
        <?php else: ?>
            <form method="POST" action="add_trip.php">
                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">

                <div class="form-group">
                    <label for="car_id">اختر السيارة *</label>
                    <select id="car_id" name="car_id" required>
                        <option value="">-- اختر سيارة --</option>
                        <?php foreach ($driver_cars as $car): ?>
                            <option value="<?php echo $car['car_id']; ?>">
                                <?php echo htmlspecialchars($car['car_model'] . ' ' . $car['car_year'] . ' (اللوحة: ' . $car['license_plate'] . ')'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                    <div class="form-group">
                        <label for="from_governorate_id">من محافظة *</label>
                        <select id="from_governorate_id" name="from_governorate_id" required>
                            <option value="">-- اختر محافظة الانطلاق --</option>
                            <?php foreach ($governorates as $gov): ?>
                                <option value="<?php echo $gov['governorate_id']; ?>"><?php echo htmlspecialchars($gov['name_ar']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="to_governorate_id">إلى محافظة *</label>
                        <select id="to_governorate_id" name="to_governorate_id" required>
                            <option value="">-- اختر محافظة الوصول --</option>
                            <?php foreach ($governorates as $gov): ?>
                                <option value="<?php echo $gov['governorate_id']; ?>"><?php echo htmlspecialchars($gov['name_ar']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                    <div class="form-group">
                        <label for="departure_date">تاريخ الانطلاق *</label>
                        <input type="date" id="departure_date" name="departure_date" required min="<?php echo date('Y-m-d'); ?>">
                    </div>
                    <div class="form-group">
                        <label for="departure_time">وقت الانطلاق *</label>
                        <input type="time" id="departure_time" name="departure_time" required>
                    </div>
                </div>

                <div class="form-group">
                    <label for="price_per_seat">سعر المقعد (بالدينار) *</label>
                    <input type="number" id="price_per_seat" name="price_per_seat" required min="0.5" step="0.25" placeholder="مثال: 5.00">
                </div>

                <div class="form-group">
                    <label for="notes">ملاحظات إضافية (اختياري)</label>
                    <textarea id="notes" name="notes" rows="3" placeholder="مثال: التوقف في منتصف الطريق للاستراحة..."></textarea>
                </div>

                <div class="form-actions" style="justify-content: center;">
                    <button type="submit" class="btn btn-primary" style="width: 50%;">
                        <i class="fas fa-plus"></i> إضافة الرحلة
                    </button>
                    <a href="driver.php" class="btn btn-outline" style="width: 50%;">
                        <i class="fas fa-times"></i> إلغاء
                    </a>
                </div>
            </form>
        <?php endif; ?>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>



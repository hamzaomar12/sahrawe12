<?php
/**
 * صفحة حجز الرحلة لتطبيق صحراوي
 * Trip booking page for Sahrawi Transportation App
 * 
 * متطلب PDF رقم 3: اختيار السيارة والمقعد (المقاعد)
 * متطلب PDF رقم 17: استخدام نمط PRG
 * متطلب PDF رقم 18: تجنب حقن SQL و HTML
 */

require_once 'config.php';

// التحقق من تسجيل الدخول
if (!isLoggedIn()) {
    setMessage('يجب تسجيل الدخول أولاً للحجز', 'error');
    redirect('login.php');
}

$current_user = getCurrentUser();
if ($current_user['user_type'] !== 'customer') {
    setMessage('هذه الصفحة مخصصة للعملاء فقط', 'error');
    redirect('index.php');
}

$trip_id = intval($_GET['trip_id'] ?? 0);
if (!$trip_id) {
    setMessage('رقم الرحلة غير صحيح', 'error');
    redirect('customer.php');
}

$error_message = '';
$success_message = '';

try {
    $pdo = getDBConnection();
    
    // جلب تفاصيل الرحلة
    $stmt = $pdo->prepare("
        SELECT t.*, g1.name_ar as from_name, g2.name_ar as to_name, 
               u.full_name as driver_name, u.phone as driver_phone,
               c.car_model, c.car_year, c.color, c.license_plate, c.total_seats
        FROM trips t 
        JOIN governorates g1 ON t.from_governorate_id = g1.governorate_id 
        JOIN governorates g2 ON t.to_governorate_id = g2.governorate_id 
        JOIN users u ON t.driver_id = u.user_id 
        JOIN cars c ON t.car_id = c.car_id
        WHERE t.trip_id = ? AND t.trip_status = 'scheduled' AND t.departure_date >= CURDATE()
    ");
    $stmt->execute([$trip_id]);
    $trip = $stmt->fetch();
    
    if (!$trip) {
        setMessage('الرحلة غير متاحة أو غير موجودة', 'error');
        redirect('customer.php');
    }
    
    // جلب المقاعد المحجوزة
    $stmt = $pdo->prepare("SELECT seat_number FROM bookings WHERE trip_id = ? AND booking_status = 'confirmed'");
    $stmt->execute([$trip_id]);
    $booked_seats = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    // معالجة الحجز
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // متطلب PDF رقم 17: التحقق من رمز CSRF
        if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
            $error_message = 'رمز الأمان غير صحيح';
        } else {
            $selected_seats = $_POST['selected_seats'] ?? '';
            $pickup_location = sanitizeInput($_POST['pickup_location'] ?? '');
            $dropoff_location = sanitizeInput($_POST['dropoff_location'] ?? '');
            $notes = sanitizeInput($_POST['notes'] ?? '');
            
            if (empty($selected_seats)) {
                $error_message = 'يجب اختيار مقعد واحد على الأقل';
            } else {
                $seats_array = explode(',', $selected_seats);
                $seats_array = array_filter(array_map('intval', $seats_array));
                
                if (empty($seats_array)) {
                    $error_message = 'المقاعد المختارة غير صحيحة';
                } else {
                    // التحقق من توفر المقاعد
                    $seats_check = implode(',', $seats_array);
                    $stmt = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE trip_id = ? AND seat_number IN ($seats_check) AND booking_status = 'confirmed'");
                    $stmt->execute([$trip_id]);
                    
                    if ($stmt->fetchColumn() > 0) {
                        $error_message = 'بعض المقاعد المختارة محجوزة بالفعل';
                    } else {
                        try {
                            $pdo->beginTransaction();
                            
                            $total_price = count($seats_array) * $trip['price_per_seat'];
                            
                            // إنشاء الحجوزات
                            foreach ($seats_array as $seat_number) {
                                $stmt = $pdo->prepare("
                                    INSERT INTO bookings (trip_id, customer_id, seat_number, pickup_location, dropoff_location, total_price, notes) 
                                    VALUES (?, ?, ?, ?, ?, ?, ?)
                                ");
                                $stmt->execute([
                                    $trip_id,
                                    $current_user['user_id'],
                                    $seat_number,
                                    $pickup_location,
                                    $dropoff_location,
                                    $trip['price_per_seat'],
                                    $notes
                                ]);
                            }
                            
                            // تحديث المقاعد المتاحة
                            $new_available_seats = $trip['available_seats'] - count($seats_array);
                            $stmt = $pdo->prepare("UPDATE trips SET available_seats = ? WHERE trip_id = ?");
                            $stmt->execute([$new_available_seats, $trip_id]);
                            
                            $pdo->commit();
                            
                            setMessage('تم حجز الرحلة بنجاح! سيتم التواصل معك قريباً.', 'success');
                            redirect('my_bookings.php');
                            
                        } catch (Exception $e) {
                            $pdo->rollBack();
                            $error_message = 'حدث خطأ أثناء الحجز. يرجى المحاولة مرة أخرى.';
                            error_log($e->getMessage());
                        }
                    }
                }
            }
        }
    }
    
} catch (Exception $e) {
    $error_message = 'حدث خطأ في النظام';
    error_log($e->getMessage());
}

$page_title = 'حجز الرحلة - صحراوي';
require_once 'includes/header.php';
?>

<div class="container" style="max-width: 800px;">
    <!-- تفاصيل الرحلة -->
    <div class="card" style="margin-bottom: 30px;">
        <h2 style="color: var(--primary-color); margin-bottom: 20px;">
            <i class="fas fa-ticket-alt"></i> حجز الرحلة
        </h2>
        
        <div class="trip-card" style="border: none; box-shadow: none; padding: 0;">
            <div class="trip-header">
                <div class="trip-route">
                    <i class="fas fa-route"></i>
                    <?php echo htmlspecialchars($trip['from_name']); ?> 
                    <i class="fas fa-arrow-left" style="margin: 0 10px; color: var(--secondary-color);"></i>
                    <?php echo htmlspecialchars($trip['to_name']); ?>
                </div>
                <div class="trip-price">
                    <?php echo number_format($trip['price_per_seat'], 2); ?> دينار / مقعد
                </div>
            </div>
            
            <div class="trip-details">
                <div class="trip-detail">
                    <i class="fas fa-calendar"></i>
                    <?php echo date('Y/m/d', strtotime($trip['departure_date'])); ?>
                </div>
                <div class="trip-detail">
                    <i class="fas fa-clock"></i>
                    <?php echo date('H:i', strtotime($trip['departure_time'])); ?>
                </div>
                <div class="trip-detail">
                    <i class="fas fa-user"></i>
                    <?php echo htmlspecialchars($trip['driver_name']); ?>
                </div>
                <div class="trip-detail">
                    <i class="fas fa-car"></i>
                    <?php echo htmlspecialchars($trip['car_model'] . ' ' . $trip['car_year'] . ' - ' . $trip['color']); ?>
                </div>
                <div class="trip-detail">
                    <i class="fas fa-id-card"></i>
                    <?php echo htmlspecialchars($trip['license_plate']); ?>
                </div>
            </div>
        </div>
    </div>
    
    <!-- نموذج الحجز -->
    <div class="card">
        <h3 style="color: var(--primary-color); margin-bottom: 20px;">
            <i class="fas fa-chair"></i> اختيار المقاعد
        </h3>
        
        <?php if ($error_message): ?>
        <div class="alert alert-error">
            <i class="fas fa-exclamation-triangle"></i>
            <?php echo htmlspecialchars($error_message); ?>
        </div>
        <?php endif; ?>
        
        <form method="POST" action="book_trip.php?trip_id=<?php echo $trip_id; ?>" id="bookingForm">
            <!-- متطلب PDF رقم 17: رمز CSRF -->
            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
            <input type="hidden" name="selected_seats" id="selectedSeats" value="">
            <input type="hidden" name="price_per_seat" id="pricePerSeat" value="<?php echo $trip['price_per_seat']; ?>">
            
            <!-- متطلب PDF رقم 3: اختيار المقاعد -->
            <div style="margin-bottom: 30px;">
                <h4 style="margin-bottom: 15px;">اختر المقاعد المطلوبة:</h4>
                <div class="seat-selection" style="max-width: 300px; margin: 0 auto;">
                    <?php for ($i = 1; $i <= $trip['total_seats']; $i++): ?>
                    <div class="seat <?php echo in_array($i, $booked_seats) ? 'occupied' : 'available'; ?>" 
                         data-seat="<?php echo $i; ?>"
                         <?php echo in_array($i, $booked_seats) ? 'title="مقعد محجوز"' : 'title="مقعد متاح"'; ?>>
                        <?php echo $i; ?>
                    </div>
                    <?php endfor; ?>
                </div>
                
                <div style="text-align: center; margin-top: 15px; font-size: 0.9rem;">
                    <span style="margin-left: 20px;">
                        <span class="seat available" style="display: inline-block; width: 20px; height: 20px; margin-left: 5px;"></span>
                        متاح
                    </span>
                    <span style="margin-left: 20px;">
                        <span class="seat selected" style="display: inline-block; width: 20px; height: 20px; margin-left: 5px;"></span>
                        مختار
                    </span>
                    <span>
                        <span class="seat occupied" style="display: inline-block; width: 20px; height: 20px; margin-left: 5px;"></span>
                        محجوز
                    </span>
                </div>
            </div>
            
            <!-- معلومات الحجز -->
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 20px;">
                <div class="form-group">
                    <label for="pickup_location" class="form-label">
                        <i class="fas fa-map-marker-alt"></i> نقطة الانطلاق
                    </label>
                    <input 
                        type="text" 
                        id="pickup_location" 
                        name="pickup_location" 
                        class="form-control" 
                        placeholder="أدخل نقطة الانطلاق المفضلة"
                        value="<?php echo htmlspecialchars($_POST['pickup_location'] ?? ''); ?>"
                    >
                </div>
                
                <div class="form-group">
                    <label for="dropoff_location" class="form-label">
                        <i class="fas fa-map-marker-alt"></i> نقطة الوصول
                    </label>
                    <input 
                        type="text" 
                        id="dropoff_location" 
                        name="dropoff_location" 
                        class="form-control" 
                        placeholder="أدخل نقطة الوصول المفضلة"
                        value="<?php echo htmlspecialchars($_POST['dropoff_location'] ?? ''); ?>"
                    >
                </div>
            </div>
            
            <div class="form-group">
                <label for="notes" class="form-label">
                    <i class="fas fa-comment"></i> ملاحظات إضافية
                </label>
                <textarea 
                    id="notes" 
                    name="notes" 
                    class="form-control" 
                    rows="3" 
                    placeholder="أي ملاحظات أو طلبات خاصة..."
                ><?php echo htmlspecialchars($_POST['notes'] ?? ''); ?></textarea>
            </div>
            
            <!-- ملخص الحجز -->
            <div style="background-color: var(--light-sand); padding: 20px; border-radius: 8px; margin-bottom: 20px;">
                <h4 style="color: var(--primary-color); margin-bottom: 15px;">
                    <i class="fas fa-receipt"></i> ملخص الحجز
                </h4>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                    <div>عدد المقاعد: <span id="seatsCount">0</span></div>
                    <div>سعر المقعد: <?php echo number_format($trip['price_per_seat'], 2); ?> دينار</div>
                    <div><strong>المجموع: <span id="totalPrice">0.00</span> دينار</strong></div>
                </div>
            </div>
            
            <div style="text-align: center;">
                <button type="submit" id="bookBtn" class="btn btn-primary">
                    <i class="fas fa-ticket-alt"></i> تأكيد الحجز
                </button>
                <a href="customer.php" class="btn btn-outline">
                    <i class="fas fa-arrow-right"></i> العودة للبحث
                </a>
            </div>
        </form>
    </div>
</div>

<script>
// تهيئة اختيار المقاعد
document.addEventListener('DOMContentLoaded', function() {
    initializeSeatSelection();
});
</script>

<?php require_once 'includes/footer.php'; ?>


<?php
/**
 * ملف تفاصيل الرحلة لتطبيق صحراوي
 * Trip details file for Sahrawi Transportation App
 * 
 * متطلب PDF رقم 13: التحميل الديناميكي
 */

require_once 'config.php';

$trip_id = intval($_GET['trip_id'] ?? 0);

if (!$trip_id) {
    echo '<p style="color: red;">رقم الرحلة غير صحيح</p>';
    exit;
}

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
        WHERE t.trip_id = ?
    ");
    $stmt->execute([$trip_id]);
    $trip = $stmt->fetch();
    
    if (!$trip) {
        echo '<p style="color: red;">الرحلة غير موجودة</p>';
        exit;
    }
    
    // جلب المقاعد المحجوزة
    $stmt = $pdo->prepare("
        SELECT b.seat_number, u.full_name as customer_name
        FROM bookings b
        JOIN users u ON b.customer_id = u.user_id
        WHERE b.trip_id = ? AND b.booking_status = 'confirmed'
        ORDER BY b.seat_number
    ");
    $stmt->execute([$trip_id]);
    $booked_seats = $stmt->fetchAll();
    
} catch (Exception $e) {
    echo '<p style="color: red;">حدث خطأ في تحميل التفاصيل</p>';
    error_log($e->getMessage());
    exit;
}
?>

<div style="line-height: 1.6;">
    <!-- معلومات الرحلة -->
    <div style="margin-bottom: 20px;">
        <h4 style="color: var(--primary-color); margin-bottom: 15px;">
            <i class="fas fa-route"></i> معلومات الرحلة
        </h4>
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; font-size: 0.9rem;">
            <div><strong>من:</strong> <?php echo htmlspecialchars($trip['from_name']); ?></div>
            <div><strong>إلى:</strong> <?php echo htmlspecialchars($trip['to_name']); ?></div>
            <div><strong>تاريخ السفر:</strong> <?php echo date('Y/m/d', strtotime($trip['departure_date'])); ?></div>
            <div><strong>وقت الانطلاق:</strong> <?php echo date('H:i', strtotime($trip['departure_time'])); ?></div>
            <?php if ($trip['arrival_time']): ?>
            <div><strong>وقت الوصول:</strong> <?php echo date('H:i', strtotime($trip['arrival_time'])); ?></div>
            <?php endif; ?>
            <div><strong>سعر المقعد:</strong> <?php echo number_format($trip['price_per_seat'], 2); ?> دينار</div>
            <div><strong>المقاعد المتاحة:</strong> <?php echo $trip['available_seats']; ?></div>
            <div><strong>الحالة:</strong> 
                <?php
                $status_names = [
                    'scheduled' => 'مجدولة',
                    'in_progress' => 'جارية',
                    'completed' => 'مكتملة',
                    'cancelled' => 'ملغية'
                ];
                echo $status_names[$trip['trip_status']] ?? $trip['trip_status'];
                ?>
            </div>
        </div>
    </div>
    
    <!-- معلومات السائق -->
    <div style="margin-bottom: 20px;">
        <h4 style="color: var(--primary-color); margin-bottom: 15px;">
            <i class="fas fa-user"></i> معلومات السائق
        </h4>
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; font-size: 0.9rem;">
            <div><strong>الاسم:</strong> <?php echo htmlspecialchars($trip['driver_name']); ?></div>
            <div><strong>الهاتف:</strong> 
                <a href="tel:<?php echo htmlspecialchars($trip['driver_phone']); ?>" style="color: var(--primary-color);">
                    <?php echo htmlspecialchars($trip['driver_phone']); ?>
                </a>
            </div>
        </div>
    </div>
    
    <!-- معلومات السيارة -->
    <div style="margin-bottom: 20px;">
        <h4 style="color: var(--primary-color); margin-bottom: 15px;">
            <i class="fas fa-car"></i> معلومات السيارة
        </h4>
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; font-size: 0.9rem;">
            <div><strong>الموديل:</strong> <?php echo htmlspecialchars($trip['car_model']); ?></div>
            <div><strong>السنة:</strong> <?php echo htmlspecialchars($trip['car_year']); ?></div>
            <div><strong>اللون:</strong> <?php echo htmlspecialchars($trip['color']); ?></div>
            <div><strong>رقم اللوحة:</strong> <?php echo htmlspecialchars($trip['license_plate']); ?></div>
            <div><strong>إجمالي المقاعد:</strong> <?php echo $trip['total_seats']; ?></div>
        </div>
    </div>
    
    <!-- خريطة المقاعد -->
    <div style="margin-bottom: 20px;">
        <h4 style="color: var(--primary-color); margin-bottom: 15px;">
            <i class="fas fa-chair"></i> خريطة المقاعد
        </h4>
        <div class="seat-selection" style="max-width: 200px; margin: 0 auto;">
            <?php for ($i = 1; $i <= $trip['total_seats']; $i++): ?>
                <?php
                $is_booked = false;
                $customer_name = '';
                foreach ($booked_seats as $booked) {
                    if ($booked['seat_number'] == $i) {
                        $is_booked = true;
                        $customer_name = $booked['customer_name'];
                        break;
                    }
                }
                ?>
                <div class="seat <?php echo $is_booked ? 'occupied' : 'available'; ?>" 
                     <?php echo $is_booked ? 'title="محجوز - ' . htmlspecialchars($customer_name) . '"' : 'title="متاح"'; ?>>
                    <?php echo $i; ?>
                </div>
            <?php endfor; ?>
        </div>
        
        <div style="text-align: center; margin-top: 15px; font-size: 0.8rem;">
            <span style="margin-left: 15px;">
                <span class="seat available" style="display: inline-block; width: 15px; height: 15px; margin-left: 5px;"></span>
                متاح
            </span>
            <span>
                <span class="seat occupied" style="display: inline-block; width: 15px; height: 15px; margin-left: 5px;"></span>
                محجوز
            </span>
        </div>
    </div>
    
    <?php if ($trip['notes']): ?>
    <!-- ملاحظات -->
    <div style="margin-bottom: 20px;">
        <h4 style="color: var(--primary-color); margin-bottom: 15px;">
            <i class="fas fa-comment"></i> ملاحظات
        </h4>
        <div style="background-color: var(--light-sand); padding: 15px; border-radius: 5px; font-size: 0.9rem;">
            <?php echo htmlspecialchars($trip['notes']); ?>
        </div>
    </div>
    <?php endif; ?>
    
    <!-- أزرار الإجراءات -->
    <div style="text-align: center; margin-top: 20px;">
        <?php if (isLoggedIn() && $trip['trip_status'] === 'scheduled' && $trip['departure_date'] >= date('Y-m-d')): ?>
            <?php if ($trip['available_seats'] > 0): ?>
            <a href="book_trip.php?trip_id=<?php echo $trip['trip_id']; ?>" class="btn btn-primary">
                <i class="fas fa-ticket-alt"></i> احجز الآن
            </a>
            <?php else: ?>
            <span class="btn" style="background-color: #ccc; cursor: not-allowed;">
                <i class="fas fa-times"></i> مكتمل
            </span>
            <?php endif; ?>
        <?php elseif (!isLoggedIn()): ?>
        <a href="login.php" class="btn btn-primary">
            <i class="fas fa-sign-in-alt"></i> سجل دخولك للحجز
        </a>
        <?php endif; ?>
    </div>
</div>


<?php
/**
 * صفحة السائق لتطبيق صحراوي
 * Driver page for Sahrawi Transportation App
 * 
 * متطلب PDF رقم 4: صفحة السائق - عرض العملاء المحجوزين ومواقعهم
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

try {
    $pdo = getDBConnection();
    
    // جلب رحلات السائق
    $stmt = $pdo->prepare("
        SELECT t.*, g1.name_ar as from_name, g2.name_ar as to_name, 
               c.car_model, c.car_year, c.color, c.license_plate,
               (SELECT COUNT(*) FROM bookings WHERE trip_id = t.trip_id AND booking_status = 'confirmed') as booked_seats
        FROM trips t 
        JOIN governorates g1 ON t.from_governorate_id = g1.governorate_id 
        JOIN governorates g2 ON t.to_governorate_id = g2.governorate_id 
        JOIN cars c ON t.car_id = c.car_id
        WHERE t.driver_id = ? 
        ORDER BY t.departure_date DESC, t.departure_time DESC
    ");
    $stmt->execute([$current_user['user_id']]);
    $driver_trips = $stmt->fetchAll();
    
    // جلب الحجوزات للرحلات القادمة
    $stmt = $pdo->prepare("
        SELECT b.*, t.departure_date, t.departure_time, 
               g1.name_ar as from_name, g2.name_ar as to_name,
               u.full_name as customer_name, u.phone as customer_phone
        FROM bookings b
        JOIN trips t ON b.trip_id = t.trip_id
        JOIN governorates g1 ON t.from_governorate_id = g1.governorate_id 
        JOIN governorates g2 ON t.to_governorate_id = g2.governorate_id
        JOIN users u ON b.customer_id = u.user_id
        WHERE t.driver_id = ? AND t.departure_date >= CURDATE() AND b.booking_status = 'confirmed'
        ORDER BY t.departure_date, t.departure_time, b.seat_number
    ");
    $stmt->execute([$current_user['user_id']]);
    $upcoming_bookings = $stmt->fetchAll();
    
    // جلب سيارات السائق
    $stmt = $pdo->prepare("SELECT * FROM cars WHERE driver_id = ? AND is_active = 1");
    $stmt->execute([$current_user['user_id']]);
    $driver_cars = $stmt->fetchAll();
    
    // إحصائيات سريعة
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM trips WHERE driver_id = ?");
    $stmt->execute([$current_user['user_id']]);
    $total_trips = $stmt->fetchColumn();
    
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM bookings b JOIN trips t ON b.trip_id = t.trip_id WHERE t.driver_id = ? AND b.booking_status = 'confirmed'");
    $stmt->execute([$current_user['user_id']]);
    $total_bookings = $stmt->fetchColumn();
    
} catch (Exception $e) {
    $driver_trips = [];
    $upcoming_bookings = [];
    $driver_cars = [];
    $total_trips = 0;
    $total_bookings = 0;
    error_log($e->getMessage());
}

$page_title = 'لوحة تحكم السائق - صحراوي';
require_once 'includes/header.php';
?>

<div class="container">
    <!-- ترحيب -->
    <div style="text-align: center; margin-bottom: 30px;">
        <h1 style="color: var(--primary-color); margin-bottom: 10px;">
            <i class="fas fa-tachometer-alt"></i> لوحة تحكم السائق
        </h1>
        <p style="color: var(--text-color); opacity: 0.8;">
            مرحباً <?php echo htmlspecialchars($current_user['full_name']); ?>، إدارة رحلاتك وحجوزاتك
        </p>
    </div>
    
    <!-- إحصائيات سريعة -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px;">
        <div class="card" style="text-align: center; padding: 30px 20px;">
            <div style="font-size: 2.5rem; color: var(--primary-color); margin-bottom: 10px;">
                <i class="fas fa-route"></i>
            </div>
            <h3 style="font-size: 2rem; margin-bottom: 5px; color: var(--secondary-color);">
                <?php echo number_format($total_trips); ?>
            </h3>
            <p style="color: var(--text-color); font-weight: 500;">إجمالي الرحلات</p>
        </div>
        
        <div class="card" style="text-align: center; padding: 30px 20px;">
            <div style="font-size: 2.5rem; color: var(--primary-color); margin-bottom: 10px;">
                <i class="fas fa-users"></i>
            </div>
            <h3 style="font-size: 2rem; margin-bottom: 5px; color: var(--secondary-color);">
                <?php echo number_format($total_bookings); ?>
            </h3>
            <p style="color: var(--text-color); font-weight: 500;">إجمالي الحجوزات</p>
        </div>
        
        <div class="card" style="text-align: center; padding: 30px 20px;">
            <div style="font-size: 2.5rem; color: var(--primary-color); margin-bottom: 10px;">
                <i class="fas fa-car"></i>
            </div>
            <h3 style="font-size: 2rem; margin-bottom: 5px; color: var(--secondary-color);">
                <?php echo count($driver_cars); ?>
            </h3>
            <p style="color: var(--text-color); font-weight: 500;">السيارات المسجلة</p>
        </div>
        
        <div class="card" style="text-align: center; padding: 30px 20px;">
            <div style="font-size: 2.5rem; color: var(--primary-color); margin-bottom: 10px;">
                <i class="fas fa-calendar-check"></i>
            </div>
            <h3 style="font-size: 2rem; margin-bottom: 5px; color: var(--secondary-color);">
                <?php echo count($upcoming_bookings); ?>
            </h3>
            <p style="color: var(--text-color); font-weight: 500;">حجوزات قادمة</p>
        </div>
    </div>
    
    <!-- متطلب PDF رقم 4: عرض العملاء المحجوزين ومواقعهم -->
    <div class="card" style="margin-bottom: 30px;">
        <h2 style="color: var(--primary-color); margin-bottom: 20px;">
            <i class="fas fa-users"></i> الحجوزات القادمة
        </h2>
        
        <?php if (empty($upcoming_bookings)): ?>
        <div style="text-align: center; padding: 40px; color: var(--text-color); opacity: 0.7;">
            <i class="fas fa-calendar-times" style="font-size: 3rem; margin-bottom: 20px;"></i>
            <h3>لا توجد حجوزات قادمة</h3>
            <p>قم بإنشاء رحلات جديدة لاستقبال الحجوزات</p>
        </div>
        <?php else: ?>
        
        <div id="driver-bookings">
            <?php
            $current_trip = null;
            foreach ($upcoming_bookings as $booking):
                $trip_key = $booking['trip_id'] . '_' . $booking['departure_date'] . '_' . $booking['departure_time'];
                if ($current_trip !== $trip_key):
                    if ($current_trip !== null) echo '</div></div>';
                    $current_trip = $trip_key;
            ?>
            
            <div style="margin-bottom: 25px; border: 2px solid var(--border-color); border-radius: 10px; overflow: hidden;">
                <div style="background-color: var(--primary-color); color: white; padding: 15px;">
                    <div style="display: flex; justify-content: space-between; align-items: center;">
                        <div>
                            <h4 style="margin: 0; margin-bottom: 5px;">
                                <i class="fas fa-route"></i>
                                <?php echo htmlspecialchars($booking['from_name'] . ' → ' . $booking['to_name']); ?>
                            </h4>
                            <div style="font-size: 0.9rem; opacity: 0.9;">
                                <i class="fas fa-calendar"></i> <?php echo date('Y/m/d', strtotime($booking['departure_date'])); ?>
                                <span style="margin: 0 10px;">|</span>
                                <i class="fas fa-clock"></i> <?php echo date('H:i', strtotime($booking['departure_time'])); ?>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div style="padding: 15px;">
            
            <?php endif; ?>
            
            <!-- تفاصيل الحجز -->
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 15px; padding: 15px; background-color: var(--light-sand); border-radius: 8px; margin-bottom: 10px;">
                <div>
                    <strong><i class="fas fa-user"></i> العميل:</strong><br>
                    <?php echo htmlspecialchars($booking['customer_name']); ?>
                </div>
                <div>
                    <strong><i class="fas fa-phone"></i> الهاتف:</strong><br>
                    <a href="tel:<?php echo htmlspecialchars($booking['customer_phone']); ?>" style="color: var(--primary-color);">
                        <?php echo htmlspecialchars($booking['customer_phone']); ?>
                    </a>
                </div>
                <div>
                    <strong><i class="fas fa-chair"></i> المقعد:</strong><br>
                    رقم <?php echo $booking['seat_number']; ?>
                </div>
                <div>
                    <strong><i class="fas fa-money-bill"></i> السعر:</strong><br>
                    <?php echo number_format($booking['total_price'], 2); ?> دينار
                </div>
                
                <?php if ($booking['pickup_location']): ?>
                <div>
                    <strong><i class="fas fa-map-marker-alt"></i> نقطة الانطلاق:</strong><br>
                    <?php echo htmlspecialchars($booking['pickup_location']); ?>
                </div>
                <?php endif; ?>
                
                <?php if ($booking['dropoff_location']): ?>
                <div>
                    <strong><i class="fas fa-map-marker-alt"></i> نقطة الوصول:</strong><br>
                    <?php echo htmlspecialchars($booking['dropoff_location']); ?>
                </div>
                <?php endif; ?>
                
                <?php if ($booking['notes']): ?>
                <div style="grid-column: 1 / -1;">
                    <strong><i class="fas fa-comment"></i> ملاحظات:</strong><br>
                    <?php echo htmlspecialchars($booking['notes']); ?>
                </div>
                <?php endif; ?>
            </div>
            
            <?php endforeach; ?>
            <?php if ($current_trip !== null) echo '</div></div>'; ?>
        </div>
        
        <?php endif; ?>
    </div>
    
    <!-- رحلات السائق -->
    <div class="card" style="margin-bottom: 30px;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
            <h2 style="color: var(--primary-color); margin: 0;">
                <i class="fas fa-list"></i> رحلاتي
            </h2>
            <a href="add_trip.php" class="btn btn-primary">
                <i class="fas fa-plus"></i> إضافة رحلة جديدة
            </a>
        </div>
        
        <?php if (empty($driver_trips)): ?>
        <div style="text-align: center; padding: 40px; color: var(--text-color); opacity: 0.7;">
            <i class="fas fa-route" style="font-size: 3rem; margin-bottom: 20px;"></i>
            <h3>لا توجد رحلات</h3>
            <p>ابدأ بإضافة رحلة جديدة لاستقبال الحجوزات</p>
            <a href="add_trip.php" class="btn btn-primary" style="margin-top: 15px;">
                <i class="fas fa-plus"></i> إضافة رحلة جديدة
            </a>
        </div>
        <?php else: ?>
        
        <div class="table" style="overflow-x: auto;">
            <table style="width: 100%;">
                <thead>
                    <tr>
                        <th>المسار</th>
                        <th>التاريخ</th>
                        <th>الوقت</th>
                        <th>السيارة</th>
                        <th>السعر</th>
                        <th>المقاعد المحجوزة</th>
                        <th>الحالة</th>
                        <th>الإجراءات</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($driver_trips as $trip): ?>
                    <tr>
                        <td>
                            <?php echo htmlspecialchars($trip['from_name'] . ' → ' . $trip['to_name']); ?>
                        </td>
                        <td><?php echo date('Y/m/d', strtotime($trip['departure_date'])); ?></td>
                        <td><?php echo date('H:i', strtotime($trip['departure_time'])); ?></td>
                        <td><?php echo htmlspecialchars($trip['car_model'] . ' ' . $trip['car_year']); ?></td>
                        <td><?php echo number_format($trip['price_per_seat'], 2); ?> د</td>
                        <td>
                            <span style="color: var(--primary-color); font-weight: bold;">
                                <?php echo $trip['booked_seats']; ?>
                            </span>
                            / <?php echo $trip['available_seats'] + $trip['booked_seats']; ?>
                        </td>
                        <td>
                            <?php
                            $status_colors = [
                                'scheduled' => 'var(--secondary-color)',
                                'in_progress' => 'blue',
                                'completed' => 'green',
                                'cancelled' => 'red'
                            ];
                            $status_names = [
                                'scheduled' => 'مجدولة',
                                'in_progress' => 'جارية',
                                'completed' => 'مكتملة',
                                'cancelled' => 'ملغية'
                            ];
                            ?>
                            <span style="color: <?php echo $status_colors[$trip['trip_status']]; ?>; font-weight: bold;">
                                <?php echo $status_names[$trip['trip_status']]; ?>
                            </span>
                        </td>
                        <td>
                            <a href="trip_details.php?trip_id=<?php echo $trip['trip_id']; ?>" class="btn btn-outline" style="font-size: 0.8rem; padding: 5px 10px;">
                                <i class="fas fa-eye"></i> عرض
                            </a>
                            <?php if ($trip['trip_status'] === 'scheduled' && $trip['departure_date'] >= date('Y-m-d')): ?>
                            <a href="edit_trip.php?trip_id=<?php echo $trip['trip_id']; ?>" class="btn btn-secondary" style="font-size: 0.8rem; padding: 5px 10px;">
                                <i class="fas fa-edit"></i> تعديل
                            </a>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <?php endif; ?>
    </div>
    
    <!-- سيارات السائق -->
    <div class="card">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
            <h2 style="color: var(--primary-color); margin: 0;">
                <i class="fas fa-car"></i> سياراتي
            </h2>
            <button onclick="openAddCarModal()" class="btn btn-secondary">
                <i class="fas fa-plus"></i> إضافة سيارة
            </button>
        </div>
        
        <?php if (empty($driver_cars)): ?>
        <div style="text-align: center; padding: 40px; color: var(--text-color); opacity: 0.7;">
            <i class="fas fa-car" style="font-size: 3rem; margin-bottom: 20px;"></i>
            <h3>لا توجد سيارات مسجلة</h3>
            <p>قم بإضافة سيارة لتتمكن من إنشاء الرحلات</p>
            <button onclick="openAddCarModal()" class="btn btn-secondary" style="margin-top: 15px;">
                <i class="fas fa-plus"></i> إضافة سيارة
            </button>
        </div>
        <?php else: ?>
        
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 20px;">
            <?php foreach ($driver_cars as $car): ?>
            <div style="border: 2px solid var(--border-color); border-radius: 10px; padding: 20px;">
                <h4 style="color: var(--primary-color); margin-bottom: 15px;">
                    <i class="fas fa-car"></i>
                    <?php echo htmlspecialchars($car['car_model'] . ' ' . $car['car_year']); ?>
                </h4>
                <div style="line-height: 1.8;">
                    <div><strong>اللوحة:</strong> <?php echo htmlspecialchars($car['license_plate']); ?></div>
                    <div><strong>اللون:</strong> <?php echo htmlspecialchars($car['color']); ?></div>
                    <div><strong>عدد المقاعد:</strong> <?php echo $car['total_seats']; ?></div>
                    <div><strong>الحالة:</strong> 
                        <span style="color: <?php echo $car['is_active'] ? 'green' : 'red'; ?>;">
                            <?php echo $car['is_active'] ? 'نشطة' : 'غير نشطة'; ?>
                        </span>
                    </div>
                </div>
                <div style="margin-top: 15px; display: flex; gap: 10px;">
                    <button onclick="openEditCarModal(<?php echo $car['car_id']; ?>)" class="btn btn-outline" style="font-size: 0.9rem;">
                        <i class="fas fa-edit"></i> تعديل
                    </button>
                    <button onclick="confirmDeleteCar(<?php echo $car['car_id']; ?>, '<?php echo htmlspecialchars($car['car_model'] . ' ' . $car['car_year'], ENT_QUOTES); ?>')" class="btn" style="font-size: 0.9rem; background-color: #dc3545; color: white;">
                        <i class="fas fa-trash"></i> حذف
                    </button>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        
        <?php endif; ?>
    </div>
    
    <!-- نموذج إضافة/تعديل السيارة -->
    <div id="carModal" class="modal" style="display: none;">
        <div class="modal-content">
            <div class="modal-header">
                <h3 id="carModalTitle">إضافة سيارة جديدة</h3>
                <span class="close" onclick="closeCarModal()">&times;</span>
            </div>
            <form id="carForm" method="POST" action="driver_car_management.php">
                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                <input type="hidden" name="action" id="carAction" value="add_car">
                <input type="hidden" name="car_id" id="carId" value="">
                
                <div class="form-group">
                    <label for="car_model">موديل السيارة *</label>
                    <input type="text" id="car_model" name="car_model" required maxlength="50" 
                           placeholder="مثال: تويوتا كامري">
                </div>
                
                <div class="form-group">
                    <label for="car_year">سنة الصنع *</label>
                    <input type="number" id="car_year" name="car_year" required 
                           min="1990" max="<?php echo date('Y') + 1; ?>" 
                           value="<?php echo date('Y'); ?>">
                </div>
                
                <div class="form-group">
                    <label for="license_plate">رقم اللوحة *</label>
                    <input type="text" id="license_plate" name="license_plate" required maxlength="20" 
                           placeholder="مثال: أ ب ج 123">
                </div>
                
                <div class="form-group">
                    <label for="total_seats">عدد المقاعد *</label>
                    <input type="number" id="total_seats" name="total_seats" required 
                           min="2" max="50" value="4">
                </div>
                
                <div class="form-group">
                    <label for="color">لون السيارة</label>
                    <input type="text" id="color" name="color" maxlength="30" 
                           placeholder="مثال: أبيض">
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> حفظ
                    </button>
                    <button type="button" onclick="closeCarModal()" class="btn btn-outline">
                        <i class="fas fa-times"></i> إلغاء
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- نموذج تأكيد الحذف -->
    <div id="deleteCarModal" class="modal" style="display: none;">
        <div class="modal-content" style="max-width: 400px;">
            <div class="modal-header">
                <h3>تأكيد الحذف</h3>
                <span class="close" onclick="closeDeleteCarModal()">&times;</span>
            </div>
            <div style="padding: 20px; text-align: center;">
                <i class="fas fa-exclamation-triangle" style="font-size: 3rem; color: #dc3545; margin-bottom: 20px;"></i>
                <p>هل أنت متأكد من حذف السيارة:</p>
                <p id="deleteCarName" style="font-weight: bold; color: var(--primary-color);"></p>
                <p style="color: #dc3545; font-size: 0.9rem;">لا يمكن التراجع عن هذا الإجراء</p>
            </div>
            <div class="form-actions">
                <form method="POST" action="driver_car_management.php" style="display: inline;">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    <input type="hidden" name="action" value="delete_car">
                    <input type="hidden" name="car_id" id="deleteCarId" value="">
                    <button type="submit" class="btn" style="background-color: #dc3545; color: white;">
                        <i class="fas fa-trash"></i> نعم، احذف
                    </button>
                </form>
                <button type="button" onclick="closeDeleteCarModal()" class="btn btn-outline">
                    <i class="fas fa-times"></i> إلغاء
                </button>
            </div>
        </div>
    </div>
</div>

<script>
// تحديث الحجوزات كل دقيقة
setInterval(function() {
    loadDriverBookings();
}, 60000);

// إدارة السيارات - النوافذ المنبثقة
function openAddCarModal() {
    document.getElementById('carModalTitle').textContent = 'إضافة سيارة جديدة';
    document.getElementById('carAction').value = 'add_car';
    document.getElementById('carId').value = '';
    
    // إعادة تعيين النموذج
    document.getElementById('carForm').reset();
    document.getElementById('car_year').value = new Date().getFullYear();
    document.getElementById('total_seats').value = 4;
    
    document.getElementById('carModal').style.display = 'block';
}

function openEditCarModal(carId) {
    document.getElementById('carModalTitle').textContent = 'تعديل بيانات السيارة';
    document.getElementById('carAction').value = 'edit_car';
    document.getElementById('carId').value = carId;
    
    // جلب بيانات السيارة
    fetch('get_car_data.php?car_id=' + carId)
        .then(response => response.json())
        .then(data => {
            if (data.error) {
                alert('خطأ: ' + data.error);
                return;
            }
            
            document.getElementById('car_model').value = data.car_model;
            document.getElementById('car_year').value = data.car_year;
            document.getElementById('license_plate').value = data.license_plate;
            document.getElementById('total_seats').value = data.total_seats;
            document.getElementById('color').value = data.color || '';
            
            document.getElementById('carModal').style.display = 'block';
        })
        .catch(error => {
            console.error('Error:', error);
            alert('حدث خطأ في جلب بيانات السيارة');
        });
}

function closeCarModal() {
    document.getElementById('carModal').style.display = 'none';
}

function confirmDeleteCar(carId, carName) {
    document.getElementById('deleteCarId').value = carId;
    document.getElementById('deleteCarName').textContent = carName;
    document.getElementById('deleteCarModal').style.display = 'block';
}

function closeDeleteCarModal() {
    document.getElementById('deleteCarModal').style.display = 'none';
}

// إغلاق النوافذ المنبثقة عند النقر خارجها
window.onclick = function(event) {
    const carModal = document.getElementById('carModal');
    const deleteCarModal = document.getElementById('deleteCarModal');
    
    if (event.target === carModal) {
        closeCarModal();
    }
    if (event.target === deleteCarModal) {
        closeDeleteCarModal();
    }
}
</script>

<?php require_once 'includes/footer.php'; ?>


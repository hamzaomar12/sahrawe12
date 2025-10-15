<?php
/**
 * صفحة العميل لتطبيق صحراوي
 * Customer page for Sahrawi Transportation App
 * 
 * متطلب PDF رقم 3: صفحة العميل - اختيار السيارة والمقعد (المقاعد)
 * متطلب PDF رقم 7: شريط البحث للبحث عن أي رحلة
 * متطلب PDF رقم 8: الترقيم للرحلات التي تزيد عن 5 مع التحميل الديناميكي
 */

require_once 'config.php';

$page_title = 'البحث عن الرحلات - صحراوي';

// معالجة البحث والترقيم
$search_query = sanitizeInput($_GET['search'] ?? '');
$from_governorate = sanitizeInput($_GET['from'] ?? '');
$to_governorate = sanitizeInput($_GET['to'] ?? '');
$departure_date = sanitizeInput($_GET['date'] ?? '');
$page = max(1, intval($_GET['page'] ?? 1));

$trips_per_page = TRIPS_PER_PAGE;
$offset = ($page - 1) * $trips_per_page;

try {
    $pdo = getDBConnection();
    
    // جلب المحافظات للقائمة المنسدلة
    $stmt = $pdo->query("SELECT * FROM governorates ORDER BY name_ar");
    $governorates = $stmt->fetchAll();
    
    // بناء استعلام البحث
    $where_conditions = ["t.trip_status = 'scheduled'", "t.departure_date >= CURDATE()"];
    $params = [];
    
    if (!empty($search_query)) {
        $where_conditions[] = "(g1.name_ar LIKE ? OR g2.name_ar LIKE ? OR u.full_name LIKE ?)";
        $search_param = "%$search_query%";
        $params = array_merge($params, [$search_param, $search_param, $search_param]);
    }
    
    if (!empty($from_governorate)) {
        $where_conditions[] = "t.from_governorate_id = ?";
        $params[] = $from_governorate;
    }
    
    if (!empty($to_governorate)) {
        $where_conditions[] = "t.to_governorate_id = ?";
        $params[] = $to_governorate;
    }
    
    if (!empty($departure_date)) {
        $where_conditions[] = "t.departure_date = ?";
        $params[] = $departure_date;
    }
    
    $where_clause = implode(' AND ', $where_conditions);
    
    // عدد الرحلات الإجمالي
    $count_sql = "SELECT COUNT(*) FROM trips t 
                  JOIN governorates g1 ON t.from_governorate_id = g1.governorate_id 
                  JOIN governorates g2 ON t.to_governorate_id = g2.governorate_id 
                  JOIN users u ON t.driver_id = u.user_id 
                  WHERE $where_clause";
    
    $stmt = $pdo->prepare($count_sql);
    $stmt->execute($params);
    $total_trips = $stmt->fetchColumn();
    
    // جلب الرحلات مع الترقيم
    $sql = "SELECT t.*, g1.name_ar as from_name, g2.name_ar as to_name, 
                   u.full_name as driver_name, u.phone as driver_phone,
                   c.car_model, c.car_year, c.color, c.license_plate
            FROM trips t 
            JOIN governorates g1 ON t.from_governorate_id = g1.governorate_id 
            JOIN governorates g2 ON t.to_governorate_id = g2.governorate_id 
            JOIN users u ON t.driver_id = u.user_id 
            JOIN cars c ON t.car_id = c.car_id
            WHERE $where_clause 
            ORDER BY t.departure_date, t.departure_time 
            LIMIT $trips_per_page OFFSET $offset";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $trips = $stmt->fetchAll();
    
    // حساب الترقيم
    $total_pages = ceil($total_trips / $trips_per_page);
    
} catch (Exception $e) {
    $trips = [];
    $total_trips = 0;
    $total_pages = 0;
    error_log($e->getMessage());
}

require_once 'includes/header.php';
?>

<div class="container">
    <!-- عنوان الصفحة -->
    <div style="text-align: center; margin-bottom: 30px;">
        <h1 style="color: var(--primary-color); margin-bottom: 10px;">
            <i class="fas fa-search"></i> البحث عن الرحلات
        </h1>
        <p style="color: var(--text-color); opacity: 0.8;">
            ابحث عن الرحلة المناسبة لك واحجز مقعدك بسهولة
        </p>
    </div>
    
    <!-- متطلب PDF رقم 7: شريط البحث -->
    <div class="card" style="margin-bottom: 30px;">
        <h3 style="color: var(--primary-color); margin-bottom: 20px;">
            <i class="fas fa-filter"></i> البحث والتصفية
        </h3>
        
        <form method="GET" action="customer.php" id="searchForm">
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin-bottom: 20px;">
                <div class="form-group">
                    <label for="search" class="form-label">
                        <i class="fas fa-search"></i> بحث عام
                    </label>
                    <input 
                        type="text" 
                        id="search" 
                        name="search" 
                        class="form-control" 
                        placeholder="ابحث بالمحافظة أو اسم السائق..."
                        value="<?php echo htmlspecialchars($search_query); ?>"
                    >
                </div>
                
                <div class="form-group">
                    <label for="from" class="form-label">
                        <i class="fas fa-map-marker-alt"></i> من
                    </label>
                    <select id="from" name="from" class="form-control">
                        <option value="">جميع المحافظات</option>
                        <?php foreach ($governorates as $gov): ?>
                        <option value="<?php echo $gov['governorate_id']; ?>" 
                                <?php echo $from_governorate == $gov['governorate_id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($gov['name_ar']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="to" class="form-label">
                        <i class="fas fa-map-marker-alt"></i> إلى
                    </label>
                    <select id="to" name="to" class="form-control">
                        <option value="">جميع المحافظات</option>
                        <?php foreach ($governorates as $gov): ?>
                        <option value="<?php echo $gov['governorate_id']; ?>" 
                                <?php echo $to_governorate == $gov['governorate_id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($gov['name_ar']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="date" class="form-label">
                        <i class="fas fa-calendar"></i> تاريخ السفر
                    </label>
                    <input 
                        type="date" 
                        id="date" 
                        name="date" 
                        class="form-control" 
                        value="<?php echo htmlspecialchars($departure_date); ?>"
                        min="<?php echo date('Y-m-d'); ?>"
                    >
                </div>
            </div>
            
            <div style="text-align: center;">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-search"></i> بحث
                </button>
                <a href="customer.php" class="btn btn-outline">
                    <i class="fas fa-times"></i> مسح الفلاتر
                </a>
            </div>
        </form>
    </div>
    
    <!-- نتائج البحث -->
    <div class="card">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
            <h3 style="color: var(--primary-color); margin: 0;">
                <i class="fas fa-list"></i> الرحلات المتاحة
            </h3>
            <span style="color: var(--text-color); opacity: 0.7;">
                <?php echo number_format($total_trips); ?> رحلة متاحة
            </span>
        </div>
        
        <?php if (empty($trips)): ?>
        <div style="text-align: center; padding: 40px; color: var(--text-color); opacity: 0.7;">
            <i class="fas fa-search" style="font-size: 3rem; margin-bottom: 20px;"></i>
            <h3>لا توجد رحلات متاحة</h3>
            <p>جرب تغيير معايير البحث أو تصفح الرحلات في تواريخ أخرى</p>
        </div>
        <?php else: ?>
        
        <!-- قائمة الرحلات -->
        <div id="trips-container">
            <?php foreach ($trips as $trip): ?>
            <div class="trip-card card" style="margin-bottom: 20px;">
                <div class="trip-header">
                    <div class="trip-route">
                        <i class="fas fa-route"></i>
                        <?php echo htmlspecialchars($trip['from_name']); ?> 
                        <i class="fas fa-arrow-left" style="margin: 0 10px; color: var(--secondary-color);"></i>
                        <?php echo htmlspecialchars($trip['to_name']); ?>
                    </div>
                    <div class="trip-price">
                        <?php echo number_format($trip['price_per_seat'], 2); ?> دينار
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
                        <?php echo htmlspecialchars($trip['car_model'] . ' ' . $trip['car_year']); ?>
                    </div>
                    <div class="trip-detail">
                        <i class="fas fa-chair"></i>
                        <?php echo $trip['available_seats']; ?> مقعد متاح
                    </div>
                </div>
                
                <?php if ($trip['notes']): ?>
                <div style="margin-top: 10px; padding: 10px; background-color: var(--light-sand); border-radius: 5px;">
                    <i class="fas fa-info-circle"></i>
                    <?php echo htmlspecialchars($trip['notes']); ?>
                </div>
                <?php endif; ?>
                
                <div style="margin-top: 15px; text-align: left;">
                    <?php if (isLoggedIn()): ?>
                        <?php if ($trip['available_seats'] > 0): ?>
                        <a href="book_trip.php?trip_id=<?php echo $trip['trip_id']; ?>" class="btn btn-primary">
                            <i class="fas fa-ticket-alt"></i> احجز الآن
                        </a>
                        <?php else: ?>
                        <span class="btn" style="background-color: #ccc; cursor: not-allowed;">
                            <i class="fas fa-times"></i> مكتمل
                        </span>
                        <?php endif; ?>
                    <?php else: ?>
                    <a href="login.php" class="btn btn-primary">
                        <i class="fas fa-sign-in-alt"></i> سجل دخولك للحجز
                    </a>
                    <?php endif; ?>
                    
                    <button class="btn btn-outline" onclick="showTripDetails(<?php echo $trip['trip_id']; ?>)">
                        <i class="fas fa-info"></i> التفاصيل
                    </button>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        
        <!-- متطلب PDF رقم 8: الترقيم -->
        <?php if ($total_pages > 1): ?>
        <div class="pagination">
            <?php if ($page > 1): ?>
            <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>" data-page="<?php echo $page - 1; ?>">
                <i class="fas fa-chevron-right"></i> السابق
            </a>
            <?php endif; ?>
            
            <?php
            $start_page = max(1, $page - 2);
            $end_page = min($total_pages, $page + 2);
            
            for ($i = $start_page; $i <= $end_page; $i++):
            ?>
            <?php if ($i == $page): ?>
            <span class="current"><?php echo $i; ?></span>
            <?php else: ?>
            <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>" data-page="<?php echo $i; ?>">
                <?php echo $i; ?>
            </a>
            <?php endif; ?>
            <?php endfor; ?>
            
            <?php if ($page < $total_pages): ?>
            <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>" data-page="<?php echo $page + 1; ?>">
                التالي <i class="fas fa-chevron-left"></i>
            </a>
            <?php endif; ?>
        </div>
        <?php endif; ?>
        
        <?php endif; ?>
    </div>
</div>

<!-- نافذة تفاصيل الرحلة -->
<div id="tripModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.5); z-index: 1000;">
    <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); background: white; padding: 30px; border-radius: 10px; max-width: 500px; width: 90%;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
            <h3 style="color: var(--primary-color); margin: 0;">تفاصيل الرحلة</h3>
            <button onclick="closeTripModal()" style="background: none; border: none; font-size: 1.5rem; cursor: pointer;">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div id="tripModalContent">
            <!-- سيتم ملء المحتوى ديناميكياً -->
        </div>
    </div>
</div>

<script>
// متطلب PDF رقم 13: التحميل الديناميكي
function showTripDetails(tripId) {
    fetch(`trip_details.php?trip_id=${tripId}`)
        .then(response => response.text())
        .then(html => {
            document.getElementById('tripModalContent').innerHTML = html;
            document.getElementById('tripModal').style.display = 'block';
        })
        .catch(error => {
            console.error('خطأ في تحميل التفاصيل:', error);
            alert('حدث خطأ أثناء تحميل التفاصيل');
        });
}

function closeTripModal() {
    document.getElementById('tripModal').style.display = 'none';
}

// إغلاق النافذة عند النقر خارجها
document.getElementById('tripModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeTripModal();
    }
});

// البحث التلقائي عند تغيير الفلاتر
document.getElementById('searchForm').addEventListener('change', function() {
    // يمكن إضافة البحث التلقائي هنا
});
</script>

<?php require_once 'includes/footer.php'; ?>


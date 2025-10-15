<?php
/**
 * ملف البحث AJAX لتطبيق صحراوي
 * AJAX Search file for Sahrawi Transportation App
 * 
 * متطلب PDF رقم 7: شريط البحث للبحث عن أي رحلة
 * متطلب PDF رقم 18: تجنب حقن SQL و HTML
 */

require_once 'config.php';

// التحقق من طلب AJAX
if (!isset($_SERVER['HTTP_X_REQUESTED_WITH']) || strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) !== 'xmlhttprequest') {
    http_response_code(400);
    exit('طلب غير صحيح');
}

// التحقق من الطريقة
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('طريقة غير مسموحة');
}

// التحقق من رمز CSRF
if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'رمز الأمان غير صحيح']);
    exit;
}

$query = sanitizeInput($_POST['query'] ?? '');
$page = max(1, intval($_POST['page'] ?? 1));

if (empty($query)) {
    echo json_encode(['success' => false, 'message' => 'يرجى إدخال كلمة البحث']);
    exit;
}

try {
    $pdo = getDBConnection();
    
    $trips_per_page = TRIPS_PER_PAGE;
    $offset = ($page - 1) * $trips_per_page;
    
    // بناء استعلام البحث
    $search_param = "%$query%";
    $where_clause = "t.trip_status = 'scheduled' AND t.departure_date >= CURDATE() AND (g1.name_ar LIKE ? OR g2.name_ar LIKE ? OR u.full_name LIKE ?)";
    $params = [$search_param, $search_param, $search_param];
    
    // عدد النتائج الإجمالي
    $count_sql = "SELECT COUNT(*) FROM trips t 
                  JOIN governorates g1 ON t.from_governorate_id = g1.governorate_id 
                  JOIN governorates g2 ON t.to_governorate_id = g2.governorate_id 
                  JOIN users u ON t.driver_id = u.user_id 
                  WHERE $where_clause";
    
    $stmt = $pdo->prepare($count_sql);
    $stmt->execute($params);
    $total_trips = $stmt->fetchColumn();
    
    // جلب النتائج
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
    
    // إنشاء HTML للنتائج
    $trips_html = '';
    foreach ($trips as $trip) {
        $trips_html .= '<div class="trip-card card" style="margin-bottom: 20px;">';
        $trips_html .= '<div class="trip-header">';
        $trips_html .= '<div class="trip-route">';
        $trips_html .= '<i class="fas fa-route"></i> ';
        $trips_html .= htmlspecialchars($trip['from_name']) . ' ';
        $trips_html .= '<i class="fas fa-arrow-left" style="margin: 0 10px; color: var(--secondary-color);"></i> ';
        $trips_html .= htmlspecialchars($trip['to_name']);
        $trips_html .= '</div>';
        $trips_html .= '<div class="trip-price">';
        $trips_html .= number_format($trip['price_per_seat'], 2) . ' دينار';
        $trips_html .= '</div>';
        $trips_html .= '</div>';
        
        $trips_html .= '<div class="trip-details">';
        $trips_html .= '<div class="trip-detail"><i class="fas fa-calendar"></i> ' . date('Y/m/d', strtotime($trip['departure_date'])) . '</div>';
        $trips_html .= '<div class="trip-detail"><i class="fas fa-clock"></i> ' . date('H:i', strtotime($trip['departure_time'])) . '</div>';
        $trips_html .= '<div class="trip-detail"><i class="fas fa-user"></i> ' . htmlspecialchars($trip['driver_name']) . '</div>';
        $trips_html .= '<div class="trip-detail"><i class="fas fa-car"></i> ' . htmlspecialchars($trip['car_model'] . ' ' . $trip['car_year']) . '</div>';
        $trips_html .= '<div class="trip-detail"><i class="fas fa-chair"></i> ' . $trip['available_seats'] . ' مقعد متاح</div>';
        $trips_html .= '</div>';
        
        if ($trip['notes']) {
            $trips_html .= '<div style="margin-top: 10px; padding: 10px; background-color: var(--light-sand); border-radius: 5px;">';
            $trips_html .= '<i class="fas fa-info-circle"></i> ' . htmlspecialchars($trip['notes']);
            $trips_html .= '</div>';
        }
        
        $trips_html .= '<div style="margin-top: 15px; text-align: left;">';
        if (isLoggedIn()) {
            if ($trip['available_seats'] > 0) {
                $trips_html .= '<a href="book_trip.php?trip_id=' . $trip['trip_id'] . '" class="btn btn-primary">';
                $trips_html .= '<i class="fas fa-ticket-alt"></i> احجز الآن</a>';
            } else {
                $trips_html .= '<span class="btn" style="background-color: #ccc; cursor: not-allowed;">';
                $trips_html .= '<i class="fas fa-times"></i> مكتمل</span>';
            }
        } else {
            $trips_html .= '<a href="login.php" class="btn btn-primary">';
            $trips_html .= '<i class="fas fa-sign-in-alt"></i> سجل دخولك للحجز</a>';
        }
        $trips_html .= '<button class="btn btn-outline" onclick="showTripDetails(' . $trip['trip_id'] . ')">';
        $trips_html .= '<i class="fas fa-info"></i> التفاصيل</button>';
        $trips_html .= '</div>';
        $trips_html .= '</div>';
    }
    
    // إنشاء HTML للترقيم
    $total_pages = ceil($total_trips / $trips_per_page);
    $pagination_html = '';
    
    if ($total_pages > 1) {
        $pagination_html .= '<div class="pagination">';
        
        if ($page > 1) {
            $pagination_html .= '<a href="#" data-page="' . ($page - 1) . '">';
            $pagination_html .= '<i class="fas fa-chevron-right"></i> السابق</a>';
        }
        
        $start_page = max(1, $page - 2);
        $end_page = min($total_pages, $page + 2);
        
        for ($i = $start_page; $i <= $end_page; $i++) {
            if ($i == $page) {
                $pagination_html .= '<span class="current">' . $i . '</span>';
            } else {
                $pagination_html .= '<a href="#" data-page="' . $i . '">' . $i . '</a>';
            }
        }
        
        if ($page < $total_pages) {
            $pagination_html .= '<a href="#" data-page="' . ($page + 1) . '">';
            $pagination_html .= 'التالي <i class="fas fa-chevron-left"></i></a>';
        }
        
        $pagination_html .= '</div>';
    }
    
    echo json_encode([
        'success' => true,
        'trips' => $trips_html,
        'pagination' => $pagination_html,
        'total' => $total_trips,
        'message' => 'تم العثور على ' . number_format($total_trips) . ' نتيجة'
    ]);
    
} catch (Exception $e) {
    error_log($e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'حدث خطأ أثناء البحث'
    ]);
}
?>


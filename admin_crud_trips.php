<?php
// admin_crud_trips.php
// هذا الملف يتم تضمينه داخل admin_crud.php

if (!isset($pdo)) {
    die("خطأ: اتصال قاعدة البيانات غير متاح.");
}

// وظائف مساعدة لـ CRUD
function getTripById($pdo, $id) {
    $stmt = $pdo->prepare("SELECT * FROM trips WHERE trip_id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch();
}

function getAllTrips($pdo) {
    $stmt = $pdo->query("
        SELECT t.*, u.full_name as driver_name, c.car_model, c.license_plate,
               g1.name_ar as from_governorate_name, g2.name_ar as to_governorate_name
        FROM trips t
        JOIN users u ON t.driver_id = u.user_id
        JOIN cars c ON t.car_id = c.car_id
        JOIN governorates g1 ON t.from_governorate_id = g1.governorate_id
        JOIN governorates g2 ON t.to_governorate_id = g2.governorate_id
        ORDER BY t.departure_date DESC, t.departure_time DESC
    ");
    return $stmt->fetchAll();
}

function addTrip($pdo, $data) {
    $stmt = $pdo->prepare("INSERT INTO trips (driver_id, car_id, from_governorate_id, to_governorate_id, departure_date, departure_time, arrival_time, price_per_seat, total_seats, available_seats, trip_status, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    return $stmt->execute([
        $data["driver_id"],
        $data["car_id"],
        $data["from_governorate_id"],
        $data["to_governorate_id"],
        $data["departure_date"],
        $data["departure_time"],
        $data["arrival_time"],
        $data["price_per_seat"],
        $data["total_seats"],
        $data["total_seats"], // Available seats initially equals total seats
        $data["trip_status"],
        $data["notes"]
    ]);
}

function updateTrip($pdo, $id, $data) {
    $stmt = $pdo->prepare("UPDATE trips SET driver_id = ?, car_id = ?, from_governorate_id = ?, to_governorate_id = ?, departure_date = ?, departure_time = ?, arrival_time = ?, price_per_seat = ?, total_seats = ?, trip_status = ?, notes = ? WHERE trip_id = ?");
    return $stmt->execute([
        $data["driver_id"],
        $data["car_id"],
        $data["from_governorate_id"],
        $data["to_governorate_id"],
        $data["departure_date"],
        $data["departure_time"],
        $data["arrival_time"],
        $data["price_per_seat"],
        $data["total_seats"],
        $data["trip_status"],
        $data["notes"],
        $id
    ]);
}

function deleteTrip($pdo, $id) {
    $stmt = $pdo->prepare("DELETE FROM trips WHERE trip_id = ?");
    return $stmt->execute([$id]);
}

// جلب البيانات المساعدة (السائقين، السيارات، المحافظات)
$drivers = $pdo->query("SELECT user_id, full_name FROM users WHERE user_type = 'driver' AND is_active = 1")->fetchAll();
$cars = $pdo->query("SELECT car_id, car_model, license_plate, driver_id FROM cars WHERE is_active = 1")->fetchAll();
$governorates = $pdo->query("SELECT governorate_id, name_ar FROM governorates ORDER BY name_ar")->fetchAll();

// معالجة الطلبات
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!verifyCSRFToken($_POST["csrf_token"] ?? "")) {
        setMessage("رمز الأمان غير صحيح", "error");
        redirect("admin_crud.php?table=trips");
    }

    $data = [
        "driver_id" => intval($_POST["driver_id"] ?? 0),
        "car_id" => intval($_POST["car_id"] ?? 0),
        "from_governorate_id" => intval($_POST["from_governorate_id"] ?? 0),
        "to_governorate_id" => intval($_POST["to_governorate_id"] ?? 0),
        "departure_date" => sanitizeInput($_POST["departure_date"] ?? ""),
        "departure_time" => sanitizeInput($_POST["departure_time"] ?? ""),
        "arrival_time" => sanitizeInput($_POST["arrival_time"] ?? ""),
        "price_per_seat" => floatval($_POST["price_per_seat"] ?? 0),
        "total_seats" => intval($_POST["total_seats"] ?? 0),
        "trip_status" => sanitizeInput($_POST["trip_status"] ?? "scheduled"),
        "notes" => sanitizeInput($_POST["notes"] ?? ""),
    ];

    if ($action === "add") {
        if (addTrip($pdo, $data)) {
            setMessage("تم إضافة الرحلة بنجاح", "success");
        } else {
            setMessage("فشل إضافة الرحلة", "error");
        }
    } elseif ($action === "edit" && $id > 0) {
        if (updateTrip($pdo, $id, $data)) {
            setMessage("تم تحديث الرحلة بنجاح", "success");
        } else {
            setMessage("فشل تحديث الرحلة", "error");
        }
    } elseif ($action === "delete" && $id > 0) {
        if (deleteTrip($pdo, $id)) {
            setMessage("تم حذف الرحلة بنجاح", "success");
        } else {
            setMessage("فشل حذف الرحلة", "error");
        }
    }
    redirect("admin_crud.php?table=trips");
}

// عرض الواجهة
if ($action === "list") {
    $trips = getAllTrips($pdo);
    ?>
    <div style="margin-bottom: 20px; text-align: right;">
        <a href="admin_crud.php?table=trips&action=add" class="btn btn-primary">
            <i class="fas fa-plus"></i> إضافة رحلة جديدة
        </a>
    </div>
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>السائق</th>
                    <th>السيارة</th>
                    <th>من</th>
                    <th>إلى</th>
                    <th>تاريخ المغادرة</th>
                    <th>وقت المغادرة</th>
                    <th>السعر</th>
                    <th>المقاعد المتاحة</th>
                    <th>الحالة</th>
                    <th>الإجراءات</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($trips)): ?>
                    <tr>
                        <td colspan="10" style="text-align: center;">لا توجد رحلات</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($trips as $trip): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($trip["driver_name"]); ?></td>
                            <td><?php echo htmlspecialchars($trip["car_model"] . " (" . $trip["license_plate"] . ")"); ?></td>
                            <td><?php echo htmlspecialchars($trip["from_governorate_name"]); ?></td>
                            <td><?php echo htmlspecialchars($trip["to_governorate_name"]); ?></td>
                            <td><?php echo htmlspecialchars($trip["departure_date"]); ?></td>
                            <td><?php echo htmlspecialchars($trip["departure_time"]); ?></td>
                            <td><?php echo number_format($trip["price_per_seat"], 2); ?></td>
                            <td><?php echo $trip["available_seats"]; ?> / <?php echo $trip["total_seats"]; ?></td>
                            <td><?php echo htmlspecialchars($trip["trip_status"]); ?></td>
                            <td>
                                <a href="admin_crud.php?table=trips&action=edit&id=<?php echo $trip["trip_id"]; ?>" class="btn btn-secondary btn-sm">
                                    <i class="fas fa-edit"></i> تعديل
                                </a>
                                <a href="admin_crud.php?table=trips&action=delete&id=<?php echo $trip["trip_id"]; ?>" class="btn btn-danger btn-sm" onclick="return confirm("هل أنت متأكد من حذف هذه الرحلة؟");">
                                    <i class="fas fa-trash"></i> حذف
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php
} elseif ($action === "add" || ($action === "edit" && $id > 0)) {
    $trip = null;
    if ($action === "edit") {
        $trip = getTripById($pdo, $id);
        if (!$trip) {
            setMessage("الرحلة غير موجودة", "error");
            redirect("admin_crud.php?table=trips");
        }
    }
    ?>
    <form method="POST" action="admin_crud.php?table=trips&action=<?php echo $action; ?><?php echo $id > 0 ? "&id=" . $id : ""; ?>">
        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
        <div class="form-group">
            <label for="driver_id">السائق:</label>
            <select id="driver_id" name="driver_id" class="form-control" required>
                <option value="">اختر سائق</option>
                <?php foreach ($drivers as $driver): ?>
                    <option value="<?php echo $driver["user_id"]; ?>" <?php echo (($trip["driver_id"] ?? "") == $driver["user_id"]) ? "selected" : ""; ?>><?php echo htmlspecialchars($driver["full_name"]); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label for="car_id">السيارة:</label>
            <select id="car_id" name="car_id" class="form-control" required>
                <option value="">اختر سيارة</option>
                <?php foreach ($cars as $car): ?>
                    <option value="<?php echo $car["car_id"]; ?>" <?php echo (($trip["car_id"] ?? "") == $car["car_id"]) ? "selected" : ""; ?>><?php echo htmlspecialchars($car["car_model"] . " (" . $car["license_plate"] . ")"); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label for="from_governorate_id">من محافظة:</label>
            <select id="from_governorate_id" name="from_governorate_id" class="form-control" required>
                <option value="">اختر محافظة</option>
                <?php foreach ($governorates as $gov): ?>
                    <option value="<?php echo $gov["governorate_id"]; ?>" <?php echo (($trip["from_governorate_id"] ?? "") == $gov["governorate_id"]) ? "selected" : ""; ?>><?php echo htmlspecialchars($gov["name_ar"]); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label for="to_governorate_id">إلى محافظة:</label>
            <select id="to_governorate_id" name="to_governorate_id" class="form-control" required>
                <option value="">اختر محافظة</option>
                <?php foreach ($governorates as $gov): ?>
                    <option value="<?php echo $gov["governorate_id"]; ?>" <?php echo (($trip["to_governorate_id"] ?? "") == $gov["governorate_id"]) ? "selected" : ""; ?>><?php echo htmlspecialchars($gov["name_ar"]); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label for="departure_date">تاريخ المغادرة:</label>
            <input type="date" id="departure_date" name="departure_date" class="form-control" value="<?php echo htmlspecialchars($trip["departure_date"] ?? ""); ?>" required>
        </div>
        <div class="form-group">
            <label for="departure_time">وقت المغادرة:</label>
            <input type="time" id="departure_time" name="departure_time" class="form-control" value="<?php echo htmlspecialchars($trip["departure_time"] ?? ""); ?>" required>
        </div>
        <div class="form-group">
            <label for="arrival_time">وقت الوصول (اختياري):</label>
            <input type="time" id="arrival_time" name="arrival_time" class="form-control" value="<?php echo htmlspecialchars($trip["arrival_time"] ?? ""); ?>">
        </div>
        <div class="form-group">
            <label for="price_per_seat">سعر المقعد:</label>
            <input type="number" step="0.01" id="price_per_seat" name="price_per_seat" class="form-control" value="<?php echo htmlspecialchars($trip["price_per_seat"] ?? ""); ?>" required>
        </div>
        <div class="form-group">
            <label for="total_seats">إجمالي المقاعد:</label>
            <input type="number" id="total_seats" name="total_seats" class="form-control" value="<?php echo htmlspecialchars($trip["total_seats"] ?? ""); ?>" required>
        </div>
        <div class="form-group">
            <label for="trip_status">حالة الرحلة:</label>
            <select id="trip_status" name="trip_status" class="form-control" required>
                <option value="scheduled" <?php echo (($trip["trip_status"] ?? "") === "scheduled") ? "selected" : ""; ?>>مجدولة</option>
                <option value="in_progress" <?php echo (($trip["trip_status"] ?? "") === "in_progress") ? "selected" : ""; ?>>جارية</option>
                <option value="completed" <?php echo (($trip["trip_status"] ?? "") === "completed") ? "selected" : ""; ?>>مكتملة</option>
                <option value="cancelled" <?php echo (($trip["trip_status"] ?? "") === "cancelled") ? "selected" : ""; ?>>ملغية</option>
            </select>
        </div>
        <div class="form-group">
            <label for="notes">ملاحظات:</label>
            <textarea id="notes" name="notes" class="form-control" rows="3"><?php echo htmlspecialchars($trip["notes"] ?? ""); ?></textarea>
        </div>
        <button type="submit" class="btn btn-primary">
            <i class="fas fa-save"></i> <?php echo ($action === "add") ? "إضافة" : "تحديث"; ?>
        </button>
        <a href="admin_crud.php?table=trips" class="btn btn-outline">
            <i class="fas fa-times"></i> إلغاء
        </a>
    </form>
    <?php
} else {
    setMessage("إجراء غير صالح", "error");
    redirect("admin_crud.php?table=trips");
}
?>


<?php
// admin_crud_bookings.php
// هذا الملف يتم تضمينه داخل admin_crud.php

if (!isset($pdo)) {
    die("خطأ: اتصال قاعدة البيانات غير متاح.");
}

// وظائف مساعدة لـ CRUD
function getBookingById($pdo, $id) {
    $stmt = $pdo->prepare("SELECT * FROM bookings WHERE booking_id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch();
}

function getAllBookings($pdo) {
    $stmt = $pdo->query("
        SELECT b.*, u_cust.full_name as customer_name, u_driver.full_name as driver_name,
               t.departure_date, t.departure_time, t.price_per_seat,
               g1.name_ar as from_governorate_name, g2.name_ar as to_governorate_name
        FROM bookings b
        JOIN users u_cust ON b.customer_id = u_cust.user_id
        JOIN trips t ON b.trip_id = t.trip_id
        JOIN users u_driver ON t.driver_id = u_driver.user_id
        JOIN governorates g1 ON t.from_governorate_id = g1.governorate_id
        JOIN governorates g2 ON t.to_governorate_id = g2.governorate_id
        ORDER BY b.booking_date DESC
    ");
    return $stmt->fetchAll();
}

function updateBooking($pdo, $id, $data) {
    $stmt = $pdo->prepare("UPDATE bookings SET booking_status = ?, payment_status = ?, notes = ? WHERE booking_id = ?");
    return $stmt->execute([
        $data["booking_status"],
        $data["payment_status"],
        $data["notes"],
        $id
    ]);
}

function deleteBooking($pdo, $id) {
    $stmt = $pdo->prepare("DELETE FROM bookings WHERE booking_id = ?");
    return $stmt->execute([$id]);
}

// معالجة الطلبات
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!verifyCSRFToken($_POST["csrf_token"] ?? "")) {
        setMessage("رمز الأمان غير صحيح", "error");
        redirect("admin_crud.php?table=bookings");
    }

    $data = [
        "booking_status" => sanitizeInput($_POST["booking_status"] ?? "pending"),
        "payment_status" => sanitizeInput($_POST["payment_status"] ?? "pending"),
        "notes" => sanitizeInput($_POST["notes"] ?? ""),
    ];

    if ($action === "edit" && $id > 0) {
        if (updateBooking($pdo, $id, $data)) {
            setMessage("تم تحديث الحجز بنجاح", "success");
        } else {
            setMessage("فشل تحديث الحجز", "error");
        }
    } elseif ($action === "delete" && $id > 0) {
        if (deleteBooking($pdo, $id)) {
            setMessage("تم حذف الحجز بنجاح", "success");
        } else {
            setMessage("فشل حذف الحجز", "error");
        }
    }
    redirect("admin_crud.php?table=bookings");
}

// عرض الواجهة
if ($action === "list") {
    $bookings = getAllBookings($pdo);
    ?>
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>رقم الحجز</th>
                    <th>العميل</th>
                    <th>الرحلة</th>
                    <th>المقعد</th>
                    <th>تاريخ الحجز</th>
                    <th>الحالة</th>
                    <th>حالة الدفع</th>
                    <th>الإجراءات</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($bookings)): ?>
                    <tr>
                        <td colspan="8" style="text-align: center;">لا توجد حجوزات</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($bookings as $booking): ?>
                        <tr>
                            <td><?php echo $booking["booking_id"]; ?></td>
                            <td><?php echo htmlspecialchars($booking["customer_name"]); ?></td>
                            <td><?php echo htmlspecialchars($booking["from_governorate_name"] . " → " . $booking["to_governorate_name"] . " (" . $booking["departure_date"] . ")"); ?></td>
                            <td><?php echo $booking["seat_number"]; ?></td>
                            <td><?php echo date("Y/m/d H:i", strtotime($booking["booking_date"])); ?></td>
                            <td><?php echo htmlspecialchars($booking["booking_status"]); ?></td>
                            <td><?php echo htmlspecialchars($booking["payment_status"]); ?></td>
                            <td>
                                <a href="admin_crud.php?table=bookings&action=edit&id=<?php echo $booking["booking_id"]; ?>" class="btn btn-secondary btn-sm">
                                    <i class="fas fa-edit"></i> تعديل
                                </a>
                                <a href="admin_crud.php?table=bookings&action=delete&id=<?php echo $booking["booking_id"]; ?>" class="btn btn-danger btn-sm" onclick="return confirm("هل أنت متأكد من حذف هذا الحجز؟");">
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
} elseif ($action === "edit" && $id > 0) {
    $booking = getBookingById($pdo, $id);
    if (!$booking) {
        setMessage("الحجز غير موجود", "error");
        redirect("admin_crud.php?table=bookings");
    }
    ?>
    <form method="POST" action="admin_crud.php?table=bookings&action=edit&id=<?php echo $id; ?>">
        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
        <div class="form-group">
            <label for="booking_status">حالة الحجز:</label>
            <select id="booking_status" name="booking_status" class="form-control" required>
                <option value="pending" <?php echo (($booking["booking_status"] ?? "") === "pending") ? "selected" : ""; ?>>معلق</option>
                <option value="confirmed" <?php echo (($booking["booking_status"] ?? "") === "confirmed") ? "selected" : ""; ?>>مؤكد</option>
                <option value="cancelled" <?php echo (($booking["booking_status"] ?? "") === "cancelled") ? "selected" : ""; ?>>ملغي</option>
            </select>
        </div>
        <div class="form-group">
            <label for="payment_status">حالة الدفع:</label>
            <select id="payment_status" name="payment_status" class="form-control" required>
                <option value="pending" <?php echo (($booking["payment_status"] ?? "") === "pending") ? "selected" : ""; ?>>معلق</option>
                <option value="paid" <?php echo (($booking["payment_status"] ?? "") === "paid") ? "selected" : ""; ?>>مدفوع</option>
                <option value="refunded" <?php echo (($booking["payment_status"] ?? "") === "refunded") ? "selected" : ""; ?>>مسترد</option>
            </select>
        </div>
        <div class="form-group">
            <label for="notes">ملاحظات:</label>
            <textarea id="notes" name="notes" class="form-control" rows="3"><?php echo htmlspecialchars($booking["notes"] ?? ""); ?></textarea>
        </div>
        <button type="submit" class="btn btn-primary">
            <i class="fas fa-save"></i> تحديث
        </button>
        <a href="admin_crud.php?table=bookings" class="btn btn-outline">
            <i class="fas fa-times"></i> إلغاء
        </a>
    </form>
    <?php
} else {
    setMessage("إجراء غير صالح", "error");
    redirect("admin_crud.php?table=bookings");
}
?>


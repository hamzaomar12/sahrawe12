<?php
// admin_crud_cars.php
// هذا الملف يتم تضمينه داخل admin_crud.php

if (!isset($pdo)) {
    die("خطأ: اتصال قاعدة البيانات غير متاح.");
}

// وظائف مساعدة لـ CRUD
function getCarById($pdo, $id) {
    $stmt = $pdo->prepare("SELECT * FROM cars WHERE car_id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch();
}

function getAllCars($pdo) {
    $stmt = $pdo->query("
        SELECT c.*, u.full_name as driver_name
        FROM cars c
        JOIN users u ON c.driver_id = u.user_id
        ORDER BY c.car_model
    ");
    return $stmt->fetchAll();
}

function addCar($pdo, $data) {
    $stmt = $pdo->prepare("INSERT INTO cars (driver_id, car_model, car_year, color, license_plate, total_seats, is_active) VALUES (?, ?, ?, ?, ?, ?, ?)");
    return $stmt->execute([
        $data["driver_id"],
        $data["car_model"],
        $data["car_year"],
        $data["color"],
        $data["license_plate"],
        $data["total_seats"],
        $data["is_active"]
    ]);
}

function updateCar($pdo, $id, $data) {
    $stmt = $pdo->prepare("UPDATE cars SET driver_id = ?, car_model = ?, car_year = ?, color = ?, license_plate = ?, total_seats = ?, is_active = ? WHERE car_id = ?");
    return $stmt->execute([
        $data["driver_id"],
        $data["car_model"],
        $data["car_year"],
        $data["color"],
        $data["license_plate"],
        $data["total_seats"],
        $data["is_active"],
        $id
    ]);
}

function deleteCar($pdo, $id) {
    $stmt = $pdo->prepare("DELETE FROM cars WHERE car_id = ?");
    return $stmt->execute([$id]);
}

// جلب السائقين
$drivers = $pdo->query("SELECT user_id, full_name FROM users WHERE user_type = 'driver' AND is_active = 1")->fetchAll();

// معالجة الطلبات
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!verifyCSRFToken($_POST["csrf_token"] ?? "")) {
        setMessage("رمز الأمان غير صحيح", "error");
        redirect("admin_crud.php?table=cars");
    }

    $data = [
        "driver_id" => intval($_POST["driver_id"] ?? 0),
        "car_model" => sanitizeInput($_POST["car_model"] ?? ""),
        "car_year" => intval($_POST["car_year"] ?? 0),
        "color" => sanitizeInput($_POST["color"] ?? ""),
        "license_plate" => sanitizeInput($_POST["license_plate"] ?? ""),
        "total_seats" => intval($_POST["total_seats"] ?? 0),
        "is_active" => isset($_POST["is_active"]) ? 1 : 0,
    ];

    if ($action === "add") {
        if (addCar($pdo, $data)) {
            setMessage("تم إضافة السيارة بنجاح", "success");
        } else {
            setMessage("فشل إضافة السيارة", "error");
        }
    } elseif ($action === "edit" && $id > 0) {
        if (updateCar($pdo, $id, $data)) {
            setMessage("تم تحديث السيارة بنجاح", "success");
        } else {
            setMessage("فشل تحديث السيارة", "error");
        }
    } elseif ($action === "delete" && $id > 0) {
        if (deleteCar($pdo, $id)) {
            setMessage("تم حذف السيارة بنجاح", "success");
        } else {
            setMessage("فشل حذف السيارة", "error");
        }
    }
    redirect("admin_crud.php?table=cars");
}

// عرض الواجهة
if ($action === "list") {
    $cars = getAllCars($pdo);
    ?>
    <div style="margin-bottom: 20px; text-align: right;">
        <a href="admin_crud.php?table=cars&action=add" class="btn btn-primary">
            <i class="fas fa-plus"></i> إضافة سيارة جديدة
        </a>
    </div>
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>السائق</th>
                    <th>الموديل</th>
                    <th>السنة</th>
                    <th>اللون</th>
                    <th>رقم اللوحة</th>
                    <th>المقاعد</th>
                    <th>الحالة</th>
                    <th>الإجراءات</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($cars)): ?>
                    <tr>
                        <td colspan="8" style="text-align: center;">لا توجد سيارات</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($cars as $car): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($car["driver_name"]); ?></td>
                            <td><?php echo htmlspecialchars($car["car_model"]); ?></td>
                            <td><?php echo htmlspecialchars($car["car_year"]); ?></td>
                            <td><?php echo htmlspecialchars($car["color"]); ?></td>
                            <td><?php echo htmlspecialchars($car["license_plate"]); ?></td>
                            <td><?php echo $car["total_seats"]; ?></td>
                            <td><?php echo $car["is_active"] ? "نشطة" : "غير نشطة"; ?></td>
                            <td>
                                <a href="admin_crud.php?table=cars&action=edit&id=<?php echo $car["car_id"]; ?>" class="btn btn-secondary btn-sm">
                                    <i class="fas fa-edit"></i> تعديل
                                </a>
                                <a href="admin_crud.php?table=cars&action=delete&id=<?php echo $car["car_id"]; ?>" class="btn btn-danger btn-sm" onclick="return confirm("هل أنت متأكد من حذف هذه السيارة؟");">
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
    $car = null;
    if ($action === "edit") {
        $car = getCarById($pdo, $id);
        if (!$car) {
            setMessage("السيارة غير موجودة", "error");
            redirect("admin_crud.php?table=cars");
        }
    }
    ?>
    <form method="POST" action="admin_crud.php?table=cars&action=<?php echo $action; ?><?php echo $id > 0 ? "&id=" . $id : ""; ?>">
        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
        <div class="form-group">
            <label for="driver_id">السائق:</label>
            <select id="driver_id" name="driver_id" class="form-control" required>
                <option value="">اختر سائق</option>
                <?php foreach ($drivers as $driver): ?>
                    <option value="<?php echo $driver["user_id"]; ?>" <?php echo (($car["driver_id"] ?? "") == $driver["user_id"]) ? "selected" : ""; ?>><?php echo htmlspecialchars($driver["full_name"]); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label for="car_model">موديل السيارة:</label>
            <input type="text" id="car_model" name="car_model" class="form-control" value="<?php echo htmlspecialchars($car["car_model"] ?? ""); ?>" required>
        </div>
        <div class="form-group">
            <label for="car_year">سنة الصنع:</label>
            <input type="number" id="car_year" name="car_year" class="form-control" value="<?php echo htmlspecialchars($car["car_year"] ?? ""); ?>" required>
        </div>
        <div class="form-group">
            <label for="color">اللون:</label>
            <input type="text" id="color" name="color" class="form-control" value="<?php echo htmlspecialchars($car["color"] ?? ""); ?>" required>
        </div>
        <div class="form-group">
            <label for="license_plate">رقم اللوحة:</label>
            <input type="text" id="license_plate" name="license_plate" class="form-control" value="<?php echo htmlspecialchars($car["license_plate"] ?? ""); ?>" required>
        </div>
        <div class="form-group">
            <label for="total_seats">إجمالي المقاعد:</label>
            <input type="number" id="total_seats" name="total_seats" class="form-control" value="<?php echo htmlspecialchars($car["total_seats"] ?? ""); ?>" required>
        </div>
        <div class="form-group form-check">
            <input type="checkbox" id="is_active" name="is_active" class="form-check-input" value="1" <?php echo (($car["is_active"] ?? 1) == 1) ? "checked" : ""; ?>>
            <label class="form-check-label" for="is_active">نشطة</label>
        </div>
        <button type="submit" class="btn btn-primary">
            <i class="fas fa-save"></i> <?php echo ($action === "add") ? "إضافة" : "تحديث"; ?>
        </button>
        <a href="admin_crud.php?table=cars" class="btn btn-outline">
            <i class="fas fa-times"></i> إلغاء
        </a>
    </form>
    <?php
} else {
    setMessage("إجراء غير صالح", "error");
    redirect("admin_crud.php?table=cars");
}
?>


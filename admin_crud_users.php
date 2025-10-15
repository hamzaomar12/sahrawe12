<?php
// admin_crud_users.php
// هذا الملف يتم تضمينه داخل admin_crud.php

// تأكد من أن $pdo متاح من admin_crud.php
if (!isset($pdo)) {
    die("خطأ: اتصال قاعدة البيانات غير متاح.");
}

// وظائف مساعدة لـ CRUD
function getUserById($pdo, $id) {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE user_id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch();
}

function getAllUsers($pdo) {
    $stmt = $pdo->query("SELECT * FROM users ORDER BY created_at DESC");
    return $stmt->fetchAll();
}

function addUser($pdo, $data) {
    $hashed_password = password_hash($data["password"], PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("INSERT INTO users (full_name, email, password, phone, user_type, is_active) VALUES (?, ?, ?, ?, ?, ?)");
    return $stmt->execute([
        $data["full_name"],
        $data["email"],
        $hashed_password,
        $data["phone"],
        $data["user_type"],
        $data["is_active"]
    ]);
}

function updateUser($pdo, $id, $data) {
    $sql = "UPDATE users SET full_name = ?, email = ?, phone = ?, user_type = ?, is_active = ?";
    $params = [
        $data["full_name"],
        $data["email"],
        $data["phone"],
        $data["user_type"],
        $data["is_active"]
    ];
    if (!empty($data["password"])) {
        $hashed_password = password_hash($data["password"], PASSWORD_DEFAULT);
        $sql .= ", password = ?";
        $params[] = $hashed_password;
    }
    $sql .= " WHERE user_id = ?";
    $params[] = $id;
    $stmt = $pdo->prepare($sql);
    return $stmt->execute($params);
}

function deleteUser($pdo, $id) {
    $stmt = $pdo->prepare("DELETE FROM users WHERE user_id = ?");
    return $stmt->execute([$id]);
}

// معالجة الطلبات
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!verifyCSRFToken($_POST["csrf_token"] ?? "")) {
        setMessage("رمز الأمان غير صحيح", "error");
        redirect("admin_crud.php?table=users");
    }

    $data = [
        "full_name" => sanitizeInput($_POST["full_name"] ?? ""),
        "email" => sanitizeInput($_POST["email"] ?? ""),
        "phone" => sanitizeInput($_POST["phone"] ?? ""),
        "user_type" => sanitizeInput($_POST["user_type"] ?? "customer"),
        "is_active" => isset($_POST["is_active"]) ? 1 : 0,
        "password" => sanitizeInput($_POST["password"] ?? ""),
    ];

    if ($action === "add") {
        if (addUser($pdo, $data)) {
            setMessage("تم إضافة المستخدم بنجاح", "success");
        } else {
            setMessage("فشل إضافة المستخدم", "error");
        }
    } elseif ($action === "edit" && $id > 0) {
        if (updateUser($pdo, $id, $data)) {
            setMessage("تم تحديث المستخدم بنجاح", "success");
        } else {
            setMessage("فشل تحديث المستخدم", "error");
        }
    } elseif ($action === "delete" && $id > 0) {
        if (deleteUser($pdo, $id)) {
            setMessage("تم حذف المستخدم بنجاح", "success");
        } else {
            setMessage("فشل حذف المستخدم", "error");
        }
    }
    redirect("admin_crud.php?table=users");
}

// عرض الواجهة
if ($action === "list") {
    $users = getAllUsers($pdo);
    ?>
    <div style="margin-bottom: 20px; text-align: right;">
        <a href="admin_crud.php?table=users&action=add" class="btn btn-primary">
            <i class="fas fa-plus"></i> إضافة مستخدم جديد
        </a>
    </div>
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>الاسم الكامل</th>
                    <th>البريد الإلكتروني</th>
                    <th>الهاتف</th>
                    <th>النوع</th>
                    <th>الحالة</th>
                    <th>الإجراءات</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($users)): ?>
                    <tr>
                        <td colspan="6" style="text-align: center;">لا يوجد مستخدمون</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($users as $user): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($user["full_name"]); ?></td>
                            <td><?php echo htmlspecialchars($user["email"]); ?></td>
                            <td><?php echo htmlspecialchars($user["phone"]); ?></td>
                            <td><?php echo htmlspecialchars($user["user_type"]); ?></td>
                            <td><?php echo $user["is_active"] ? "نشط" : "غير نشط"; ?></td>
                            <td>
                                <a href="admin_crud.php?table=users&action=edit&id=<?php echo $user["user_id"]; ?>" class="btn btn-secondary btn-sm">
                                    <i class="fas fa-edit"></i> تعديل
                                </a>
                                <a href="admin_crud.php?table=users&action=delete&id=<?php echo $user["user_id"]; ?>" class="btn btn-danger btn-sm" onclick="return confirm("هل أنت متأكد من حذف هذا المستخدم؟");">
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
    $user = null;
    if ($action === "edit") {
        $user = getUserById($pdo, $id);
        if (!$user) {
            setMessage("المستخدم غير موجود", "error");
            redirect("admin_crud.php?table=users");
        }
    }
    ?>
    <form method="POST" action="admin_crud.php?table=users&action=<?php echo $action; ?><?php echo $id > 0 ? "&id=" . $id : ""; ?>">
        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
        <div class="form-group">
            <label for="full_name">الاسم الكامل:</label>
            <input type="text" id="full_name" name="full_name" class="form-control" value="<?php echo htmlspecialchars($user["full_name"] ?? ""); ?>" required>
        </div>
        <div class="form-group">
            <label for="email">البريد الإلكتروني:</label>
            <input type="email" id="email" name="email" class="form-control" value="<?php echo htmlspecialchars($user["email"] ?? ""); ?>" required>
        </div>
        <div class="form-group">
            <label for="password">كلمة المرور: <?php echo ($action === "edit") ? "(اتركها فارغة لعدم التغيير)" : ""; ?></label>
            <input type="password" id="password" name="password" class="form-control">
        </div>
        <div class="form-group">
            <label for="phone">الهاتف:</label>
            <input type="text" id="phone" name="phone" class="form-control" value="<?php echo htmlspecialchars($user["phone"] ?? ""); ?>">
        </div>
        <div class="form-group">
            <label for="user_type">نوع المستخدم:</label>
            <select id="user_type" name="user_type" class="form-control" required>
                <option value="customer" <?php echo (($user["user_type"] ?? "") === "customer") ? "selected" : ""; ?>>عميل</option>
                <option value="driver" <?php echo (($user["user_type"] ?? "") === "driver") ? "selected" : ""; ?>>سائق</option>
                <option value="admin" <?php echo (($user["user_type"] ?? "") === "admin") ? "selected" : ""; ?>>مسؤول</option>
            </select>
        </div>
        <div class="form-group form-check">
            <input type="checkbox" id="is_active" name="is_active" class="form-check-input" value="1" <?php echo (($user["is_active"] ?? 1) == 1) ? "checked" : ""; ?>>
            <label class="form-check-label" for="is_active">نشط</label>
        </div>
        <button type="submit" class="btn btn-primary">
            <i class="fas fa-save"></i> <?php echo ($action === "add") ? "إضافة" : "تحديث"; ?>
        </button>
        <a href="admin_crud.php?table=users" class="btn btn-outline">
            <i class="fas fa-times"></i> إلغاء
        </a>
    </form>
    <?php
} else {
    setMessage("إجراء غير صالح", "error");
    redirect("admin_crud.php?table=users");
}
?>


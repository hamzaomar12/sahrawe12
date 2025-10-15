<?php
// admin_crud_governorates.php
// هذا الملف يتم تضمينه داخل admin_crud.php

if (!isset($pdo)) {
    die("خطأ: اتصال قاعدة البيانات غير متاح.");
}

// وظائف مساعدة لـ CRUD
function getGovernorateById($pdo, $id) {
    $stmt = $pdo->prepare("SELECT * FROM governorates WHERE governorate_id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch();
}

function getAllGovernorates($pdo) {
    $stmt = $pdo->query("SELECT * FROM governorates ORDER BY name_ar");
    return $stmt->fetchAll();
}

function addGovernorate($pdo, $data) {
    $stmt = $pdo->prepare("INSERT INTO governorates (name_ar, name_en) VALUES (?, ?)");
    return $stmt->execute([
        $data["name_ar"],
        $data["name_en"]
    ]);
}

function updateGovernorate($pdo, $id, $data) {
    $stmt = $pdo->prepare("UPDATE governorates SET name_ar = ?, name_en = ? WHERE governorate_id = ?");
    return $stmt->execute([
        $data["name_ar"],
        $data["name_en"],
        $id
    ]);
}

function deleteGovernorate($pdo, $id) {
    $stmt = $pdo->prepare("DELETE FROM governorates WHERE governorate_id = ?");
    return $stmt->execute([$id]);
}

// معالجة الطلبات
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!verifyCSRFToken($_POST["csrf_token"] ?? "")) {
        setMessage("رمز الأمان غير صحيح", "error");
        redirect("admin_crud.php?table=governorates");
    }

    $data = [
        "name_ar" => sanitizeInput($_POST["name_ar"] ?? ""),
        "name_en" => sanitizeInput($_POST["name_en"] ?? ""),
    ];

    if ($action === "add") {
        if (addGovernorate($pdo, $data)) {
            setMessage("تم إضافة المحافظة بنجاح", "success");
        } else {
            setMessage("فشل إضافة المحافظة", "error");
        }
    } elseif ($action === "edit" && $id > 0) {
        if (updateGovernorate($pdo, $id, $data)) {
            setMessage("تم تحديث المحافظة بنجاح", "success");
        } else {
            setMessage("فشل تحديث المحافظة", "error");
        }
    } elseif ($action === "delete" && $id > 0) {
        if (deleteGovernorate($pdo, $id)) {
            setMessage("تم حذف المحافظة بنجاح", "success");
        } else {
            setMessage("فشل حذف المحافظة", "error");
        }
    }
    redirect("admin_crud.php?table=governorates");
}

// عرض الواجهة
if ($action === "list") {
    $governorates = getAllGovernorates($pdo);
    ?>
    <div style="margin-bottom: 20px; text-align: right;">
        <a href="admin_crud.php?table=governorates&action=add" class="btn btn-primary">
            <i class="fas fa-plus"></i> إضافة محافظة جديدة
        </a>
    </div>
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>الاسم العربي</th>
                    <th>الاسم الإنجليزي</th>
                    <th>الإجراءات</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($governorates)): ?>
                    <tr>
                        <td colspan="3" style="text-align: center;">لا توجد محافظات</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($governorates as $gov): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($gov["name_ar"]); ?></td>
                            <td><?php echo htmlspecialchars($gov["name_en"]); ?></td>
                            <td>
                                <a href="admin_crud.php?table=governorates&action=edit&id=<?php echo $gov["governorate_id"]; ?>" class="btn btn-secondary btn-sm">
                                    <i class="fas fa-edit"></i> تعديل
                                </a>
                                <a href="admin_crud.php?table=governorates&action=delete&id=<?php echo $gov["governorate_id"]; ?>" class="btn btn-danger btn-sm" onclick="return confirm("هل أنت متأكد من حذف هذه المحافظة؟");">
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
    $governorate = null;
    if ($action === "edit") {
        $governorate = getGovernorateById($pdo, $id);
        if (!$governorate) {
            setMessage("المحافظة غير موجودة", "error");
            redirect("admin_crud.php?table=governorates");
        }
    }
    ?>
    <form method="POST" action="admin_crud.php?table=governorates&action=<?php echo $action; ?><?php echo $id > 0 ? "&id=" . $id : ""; ?>">
        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
        <div class="form-group">
            <label for="name_ar">الاسم العربي:</label>
            <input type="text" id="name_ar" name="name_ar" class="form-control" value="<?php echo htmlspecialchars($governorate["name_ar"] ?? ""); ?>" required>
        </div>
        <div class="form-group">
            <label for="name_en">الاسم الإنجليزي:</label>
            <input type="text" id="name_en" name="name_en" class="form-control" value="<?php echo htmlspecialchars($governorate["name_en"] ?? ""); ?>">
        </div>
        <button type="submit" class="btn btn-primary">
            <i class="fas fa-save"></i> <?php echo ($action === "add") ? "إضافة" : "تحديث"; ?>
        </button>
        <a href="admin_crud.php?table=governorates" class="btn btn-outline">
            <i class="fas fa-times"></i> إلغاء
        </a>
    </form>
    <?php
} else {
    setMessage("إجراء غير صالح", "error");
    redirect("admin_crud.php?table=governorates");
}
?>


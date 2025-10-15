<?php
// admin_crud_user_sessions.php
// هذا الملف يتم تضمينه داخل admin_crud.php

if (!isset($pdo)) {
    die("خطأ: اتصال قاعدة البيانات غير متاح.");
}

// وظائف مساعدة لـ CRUD
function getSessionById($pdo, $id) {
    $stmt = $pdo->prepare("SELECT * FROM user_sessions WHERE session_id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch();
}

function getAllSessions($pdo) {
    $stmt = $pdo->query("
        SELECT us.*, u.full_name as user_name, u.email as user_email
        FROM user_sessions us
        JOIN users u ON us.user_id = u.user_id
        ORDER BY us.last_activity DESC
    ");
    return $stmt->fetchAll();
}

function deleteSession($pdo, $id) {
    $stmt = $pdo->prepare("DELETE FROM user_sessions WHERE session_id = ?");
    return $stmt->execute([$id]);
}

// معالجة الطلبات
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!verifyCSRFToken($_POST["csrf_token"] ?? "")) {
        setMessage("رمز الأمان غير صحيح", "error");
        redirect("admin_crud.php?table=user_sessions");
    }

    if ($action === "delete" && $id > 0) {
        if (deleteSession($pdo, $id)) {
            setMessage("تم حذف الجلسة بنجاح", "success");
        } else {
            setMessage("فشل حذف الجلسة", "error");
        }
    }
    redirect("admin_crud.php?table=user_sessions");
}

// عرض الواجهة
if ($action === "list") {
    $sessions = getAllSessions($pdo);
    ?>
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>معرف الجلسة</th>
                    <th>المستخدم</th>
                    <th>البريد الإلكتروني</th>
                    <th>آخر نشاط</th>
                    <th>تاريخ الإنشاء</th>
                    <th>الإجراءات</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($sessions)): ?>
                    <tr>
                        <td colspan="6" style="text-align: center;">لا توجد جلسات مستخدمين</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($sessions as $session): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($session["session_id"]); ?></td>
                            <td><?php echo htmlspecialchars($session["user_name"]); ?></td>
                            <td><?php echo htmlspecialchars($session["user_email"]); ?></td>
                            <td><?php echo date("Y/m/d H:i:s", strtotime($session["last_activity"])); ?></td>
                            <td><?php echo date("Y/m/d H:i:s", strtotime($session["created_at"])); ?></td>
                            <td>
                                <a href="admin_crud.php?table=user_sessions&action=delete&id=<?php echo $session["session_id"]; ?>" class="btn btn-danger btn-sm" onclick="return confirm("هل أنت متأكد من حذف هذه الجلسة؟");">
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
} else {
    setMessage("إجراء غير صالح", "error");
    redirect("admin_crud.php?table=user_sessions");
}
?>


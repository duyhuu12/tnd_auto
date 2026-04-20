<?php
require_once '../admin/admin_bootstrap.php';
$conn->set_charset("utf8mb4");

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $name = trim($_POST['name']);
        $description = trim($_POST['description']);
        
        if (!empty($name)) {
            $stmt = $conn->prepare("INSERT INTO categories (name, description) VALUES (?, ?)");
            $stmt->bind_param("ss", $name, $description);
            if ($stmt->execute()) {
                log_activity("Thêm phân khúc mới: $name");
                header("Location: ../admin/categories.php?msg=add_success");
                exit();
            } else {
                header("Location: ../admin/categories.php?msg=error");
                exit();
            }
        }
    } 
    elseif ($action === 'edit') {
        $id = intval($_POST['id']);
        $name = trim($_POST['name']);
        $description = trim($_POST['description']);
        
        if (!empty($name) && $id > 0) {
            $stmt = $conn->prepare("UPDATE categories SET name=?, description=? WHERE id=?");
            $stmt->bind_param("ssi", $name, $description, $id);
            if ($stmt->execute()) {
                log_activity("Cập nhật phân khúc: $name (ID: $id)");
                header("Location: ../admin/categories.php?msg=edit_success");
                exit();
            } else {
                header("Location: ../admin/categories.php?msg=error");
                exit();
            }
        }
    }
}

if ($_SERVER["REQUEST_METHOD"] == "GET" && isset($_GET['action'])) {
    if ($_GET['action'] === 'delete' && isset($_GET['id'])) {
        $id = intval($_GET['id']);
        
        // Cảnh báo: Việc xóa phân khúc sẽ đặt category_id của các xe thuộc phân khúc này thành NULL
        $res = $conn->query("SELECT name FROM categories WHERE id=$id");
        if ($row = $res->fetch_assoc()) {
            $name = $row['name'];
            $conn->query("DELETE FROM categories WHERE id=$id");
            log_activity("Xóa phân khúc: $name (ID: $id)");
            header("Location: ../admin/categories.php?msg=del_success");
            exit();
        }
    }
}

header("Location: ../admin/categories.php");
exit();
?>

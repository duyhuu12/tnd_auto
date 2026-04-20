<?php
require_once '../config/db_config.php';
require_once '../auth/auth.php';

// Bảo mật: Chỉ admin mới có quyền
if (!is_logged_in() || !is_admin()) {
    header("Location: ../auth/login.php");
    exit();
}

$action = $_REQUEST['action'] ?? '';

if ($action === 'add') {
    $title = $_POST['title'] ?? '';
    $description = $_POST['description'] ?? '';
    $display_order = (int)($_POST['display_order'] ?? 0);
    $link_url = $_POST['link_url'] ?? '';
    $button_text = $_POST['button_text'] ?? '';
    
    $image_path = '';
    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $target_dir = "../assets/images/banners/";
        if (!is_dir($target_dir)) mkdir($target_dir, 0777, true);
        
        $filename = time() . '_' . basename($_FILES["image"]["name"]);
        $target_file = $target_dir . $filename;
        if (move_uploaded_file($_FILES["image"]["tmp_name"], $target_file)) {
            $image_path = "assets/images/banners/" . $filename;
        }
    }

    $stmt = $conn->prepare("INSERT INTO banners (title, description, image_path, display_order, link_url, button_text) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssisss", $title, $description, $image_path, $display_order, $link_url, $button_text);
    $stmt->execute();
    header("Location: ../admin/banners.php?msg=success");
}

elseif ($action === 'edit') {
    $id = (int)$_POST['id'];
    $title = $_POST['title'] ?? '';
    $description = $_POST['description'] ?? '';
    $display_order = (int)($_POST['display_order'] ?? 0);
    $link_url = $_POST['link_url'] ?? '';
    $button_text = $_POST['button_text'] ?? '';
    $is_active = isset($_POST['is_active']) ? 1 : 0;

    $query = "UPDATE banners SET title=?, description=?, display_order=?, link_url=?, button_text=?, is_active=? WHERE id=?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("ssisssi", $title, $description, $display_order, $link_url, $button_text, $is_active, $id);
    $stmt->execute();

    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $target_dir = "../assets/images/banners/";
        if (!is_dir($target_dir)) mkdir($target_dir, 0777, true);
        
        $filename = time() . '_' . basename($_FILES["image"]["name"]);
        $target_file = $target_dir . $filename;
        if (move_uploaded_file($_FILES["image"]["tmp_name"], $target_file)) {
            $new_path = "assets/images/banners/" . $filename;
            $conn->query("UPDATE banners SET image_path='$new_path' WHERE id=$id");
        }
    }

    header("Location: ../admin/banners.php?msg=success");
}

elseif ($action === 'delete') {
    $id = (int)$_GET['id'];
    $conn->query("DELETE FROM banners WHERE id=$id");
    header("Location: ../admin/banners.php?msg=success");
}

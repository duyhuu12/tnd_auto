<?php
require_once '../admin/admin_bootstrap.php';

if (isset($_GET['id']) && isset($_GET['status'])) {
    $req_id = intval($_GET['id']);
    $status = $_GET['status'];

    // Lấy thông tin cơ bản để gửi thông báo sau này
    $stmt_get = $conn->prepare("SELECT user_id, request_type, car_model FROM utility_requests WHERE id = ?");
    $stmt_get->bind_param("i", $req_id);
    $stmt_get->execute();
    $request = $stmt_get->get_result()->fetch_assoc();

    $user_id = $request['user_id'] ?? null;
    $type_text = (isset($request['request_type']) && $request['request_type'] == 'test-drive') ? 'Lái thử xe' : 'Báo giá xe';
    $car_name = $request['car_model'] ?? 'xe';

    // Ánh xạ trạng thái phù hợp với ENUM của Database
    // confirmed -> completed, rejected -> cancelled
    $db_status = ($status == 'confirmed') ? 'completed' : 'cancelled';

    // Thực hiện cập nhật
    $stmt_upd = $conn->prepare("UPDATE utility_requests SET status = ? WHERE id = ?");
    $stmt_upd->bind_param("si", $db_status, $req_id);
    
    if ($stmt_upd->execute()) {
        $affected = $stmt_upd->affected_rows;
        // die("DEBUG: Da cap nhat ID $req_id, so dong thay doi: $affected"); // Tam thoi mo dong nay de kiem tra
        
        // Gửi thông báo cho user nếu có
        if ($user_id) {
            $title = ($status == 'confirmed') ? "Yêu cầu $type_text đã được duyệt" : "Yêu cầu $type_text đã bị từ chối";
            $msg = ($status == 'confirmed') 
                ? "Chúc mừng! Yêu cầu $type_text mẫu $car_name của bạn đã được quản trị viên duyệt."
                : "Rất tiếc, yêu cầu $type_text mẫu $car_name của bạn hiện không thể thực hiện.";

            $stmt_notif = $conn->prepare("INSERT INTO user_notifications (user_id, title, message) VALUES (?, ?, ?)");
            $stmt_notif->bind_param("iss", $user_id, $title, $msg);
            $stmt_notif->execute();
        }
        header("Location: ../admin/requests.php?msg=success");
    } else {
        header("Location: ../admin/requests.php?error=" . urlencode($conn->error));
    }
    exit();
} else {
    header("Location: ../admin/requests.php");
    exit();
}
?>

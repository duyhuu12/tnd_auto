<?php
require_once 'admin_bootstrap.php';
$conn->set_charset("utf8mb4");

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // 1. Lấy dữ liệu từ form (khớp với các name trong input)
    $customer_name = $_POST['customer_name'];
    $phone         = $_POST['customer_phone'];
    $id_card       = $_POST['customer_id_card'];
    $address       = $_POST['customer_address']; // SẲ½ lưu vào shipping_address
    $car_id        = $_POST['car_id'];
    $discount      = $_POST['discount'] ?? 0;
    $total_amount  = $_POST['total_amount'];
    $payment_method = $_POST['payment_method'];
    $notes         = $_POST['notes'];

    // 2. Xử lý ảnh khách hàng (nếu có)
    $image_name = "";
    if (isset($_FILES['customer_image']) && $_FILES['customer_image']['error'] == 0) {
        $target_dir = "../assets/images/uploads/customers/";
        if (!file_exists($target_dir)) mkdir($target_dir, 0777, true);
        $image_name = time() . "_" . basename($_FILES["customer_image"]["name"]);
        move_uploaded_file($_FILES["customer_image"]["tmp_name"], $target_dir . $image_name);
    }

    // 3. Tạo/Kiểm tra User (để có user_id cho bảng orders)
    $check_user = $conn->query("SELECT id FROM users WHERE phone = '$phone'");
    if ($check_user->num_rows > 0) {
        $user_id = $check_user->fetch_assoc()['id'];
    } else {
        $conn->query("INSERT INTO users (username, full_name, phone, role) VALUES ('$phone', '$customer_name', '$phone', 'user')");
        $user_id = $conn->insert_id;
    }

    // 4. Lưu vào bảng orders (Đảm bảo đẲ§y đủ các cột bạn vừa thêm)
    $sql_order = "INSERT INTO orders (
        user_id, customer_name, customer_phone, customer_id_card, customer_image, 
        total_amount, status, order_date, shipping_address, payment_method, notes
    ) VALUES (
        '$user_id', '$customer_name', '$phone', '$id_card', '$image_name', 
        '$total_amount', 'pending', NOW(), '$address', '$payment_method', '$notes'
    )";

    if ($conn->query($sql_order)) {
        $order_id = $conn->insert_id;
        // Lưu chi tiết xe
        $conn->query("INSERT INTO order_items (order_id, car_id, quantity, price) VALUES ($order_id, $car_id, 1, $total_amount)");
        // Giảm số lượng xe trong kho
        $conn->query("UPDATE cars SET stock_quantity = stock_quantity - 1 WHERE id = $car_id");
        
        echo "<script>alert('Lập phiếu bán thành công!'); window.location='sale-list.php';</script>";
    } else {
        echo "Lỗi SQL: " . $conn->error;
    }
}
?>

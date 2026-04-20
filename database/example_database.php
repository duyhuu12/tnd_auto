<?php
require_once 'db_config.php';

$sql = "SELECT * FROM cars LIMIT 10";
$result = $conn->query($sql);

if ($result->num_rows > 0) {
    echo "<h2>Danh sách xe</h2>";
    while ($row = $result->fetch_assoc()) {
        echo "ID: " . $row["id"] . " | " . $row["brand"] . " " . $row["model"] . " - Giá: " . $row["price"] . "<br>";
    }
} else {
    echo "Không có xe nào trong cơ sở dữ liệu";
}

echo "<hr>";

$brand = "Toyota";
$sql = "SELECT * FROM cars WHERE brand = '$brand'";
$result = $conn->query($sql);

if ($result->num_rows > 0) {
    echo "<h2>Xe $brand</h2>";
    echo $result->num_rows . " kết quả tìm thấy<br>";
} else {
    echo "Không tìm thấy xe nào";
}

echo "<hr>";
$conn->close();
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Ví dụ cơ sở dữ liệu</title>
</head>
<body>
    <h1>Ví dụ sử dụng cơ sở dữ liệu</h1>
    <p>Xem mã nguồn của file này để hiểu cách sử dụng cơ sở dữ liệu.</p>

    <h3>Các thao tác cơ bản:</h3>
    <ul>
        <li><strong>SELECT</strong> - Lấy dữ liệu</li>
        <li><strong>INSERT</strong> - Thêm dữ liệu mới</li>
        <li><strong>UPDATE</strong> - Cập nhật dữ liệu hiện có</li>
        <li><strong>DELETE</strong> - Xóa dữ liệu</li>
    </ul>
</body>
</html>

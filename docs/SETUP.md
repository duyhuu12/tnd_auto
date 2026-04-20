# Hướng Dẫn Kết Nối Cơ Sở Dữ Liệu - Website Bán Ô Tô

## 📋 Bước 1: Khởi Động XAMPP

1. Mở **XAMPP Control Panel**
2. Nhấn **Start** cho **Apache** và **MySQL**
3. Chờ cho đến khi cả hai thành phần hiển thị trạng thái **Running** (màu xanh)

## 📊 Bước 2: Tạo Cơ Sở Dữ Liệu

### Cách 1: Sử dụng phpMyAdmin (Dễ nhất)

1. Mở trình duyệt web
2. Truy cập: `http://localhost/phpmyadmin`
3. Đăng nhập với:
   - **Username**: `root`
   - **Password**: (để trống)

4. Trong phpMyAdmin:
   - Nhấn vào tab **"SQL"** hoặc **"Nhập"**
   - Mở file `database.sql` từ thư mục dự án
   - Copy toàn bộ nội dung và dán vào
   - Nhấn **"Thực thi"** (Execute)

### Cách 2: Sử dụng MySQL Command Line

1. Mở **Command Prompt** (cmd)
2. Thay đổi thư mục tới folder dự án hoặc ghi đường dẫn đầy đủ
3. Chạy lệnh:
   ```bash
   mysql -u root -p < database.sql
   ```
   (Nếu được hỏi password, hãy bỏ qua bằng cách nhấn Enter)

## 🔧 Bước 3: Cấu Hình Kết Nối

File `db_config.php` đã được tạo với thông tin mặc định:
```php
- Server: localhost
- Username: root
- Password: (trống)
- Database: tnd_auto
```

**Nếu bạn có mật khẩu MySQL khác**, hãy chỉnh sửa file `db_config.php`:

```php
define('DB_USER', 'root');           // Thay tên người dùng nếu cần
define('DB_PASS', '');               // Thêm mật khẩu nếu có
define('DB_NAME', 'tnd_auto');       // Thay tên database nếu cần
```

## ✅ Bước 4: Kiểm Tra Kết Nối

1. Mở trình duyệt
2. Truy cập: `http://localhost/phpmyadmin` hoặc `http://localhost/xampp/htdocs/Website\ bán\ ô\ tô\ -\ Copy/connect.php`
3. Nếu thấy **"✓ Kết nối thành công!"** = Thành công ✅

## 📁 Cách Sử Dụng Trong Các File PHP

Ở đầu mỗi file PHP cần kết nối database, thêm dòng:

```php
<?php
require_once 'db_config.php';

// Giờ đây bạn có thể sử dụng biến $conn
// Ví dụ:
$result = $conn->query("SELECT * FROM cars");
?>
```

## 🗂️ Các Bảng Dữ Liệu Đã Tạo

- **users** - Thông tin người dùng
- **categories** - Danh mục xe ô tô
- **cars** - Danh sách ô tô
- **orders** - Đơn hàng
- **order_items** - Chi tiết đơn hàng
- **news** - Bài viết tin tức
- **quotes** - Yêu cầu báo giá
- **contacts** - Liên hệ từ khách hàng

## 🚀 Tiếp Theo

Bạn có thể bắt đầu:
1. Thêm dữ liệu vào bảng `categories` và `cars`
2. Tạo trang admin để quản lý sản phẩm
3. Liên kết các file HTML/PHP với cơ sở dữ liệu
4. Xây dựng các chức năng như tìm kiếm, lọc, đặt hàng, v.v.

---
**Ghi chú**: Nếu gặp lỗi, hãy kiểm tra:
- ✓ MySQL đã khởi động?
- ✓ Database `tnd_auto` đã được tạo?
- ✓ Thông tin đăng nhập đúng trong `db_config.php`?

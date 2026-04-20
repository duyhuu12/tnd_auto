# 🚗 Hướng Dẫn Kết Nối Web với Database

## ✅ Các File PHP Đã Tạo

Các file HTML static đã được chuyển thành PHP với kết nối database:

| File | Chức năng | Database Tables |
|------|----------|-----------------|
| **index.php** | Trang chủ - hiển thị xe nổi bật | `cars` |
| **cars.php** | Danh sách xe với lọc/tìm kiếm | `cars`, `categories` |
| **car-detail.php** | Chi tiết xe + xe liên quan | `cars`, `categories` |
| **news.php** | Tin tức & khuyến mãi | `news`, `users` |
| **contact.php** | Form liên hệ → lưu vào DB | `contacts` |
| **quote-request.php** | Form yêu cầu báo giá → DB | `quotes` |
| **orders.php** | Danh sách đơn hàng | `orders`, `order_items`, `users` |
| **db_config.php** | File cấu hình kết nối | - |

---

## 🎯 Các Tính Năng Đã Tích Hợp

### 📋 Trang Chủ (index.php)
- ✅ Lấy **xe nổi bật** từ database
- ✅ Hiển thị động số lượng xe
- ✅ Liên kết các nút sang các trang khác dùng PHP

### 🚗 Danh Sách Xe (cars.php)
- ✅ Lọc theo **hãng xe**
- ✅ Lọc theo **loại xe (danh mục)**
- ✅ Lọc theo **giá**
- ✅ Tìm kiếm theo **tên/hãng/mô tả**
- ✅ Hiển thị số lượng xe còn lại
- ✅ Hiển thị xe nổi bật với badge

### 🔍 Chi Tiết Xe (car-detail.php)
- ✅ Hiển thị thông tin chi tiết từ database
- ✅ Xe liên quan cùng hãng
- ✅ Nút mua ngay, báo giá, so sánh

### 📰 Tin Tức (news.php)
- ✅ Lấy bài viết từ database
- ✅ Hiển thị tác giả & ngày viết
- ✅ Chỉ hiển thị các bài "published"

### 📧 Liên Hệ (contact.php)
- ✅ Form gửi liên hệ
- ✅ **Lưu trực tiếp vào table `contacts`**
- ✅ Validations (email, bắt buộc)
- ✅ Thông báo thành công/lỗi

### 💰 Báo Giá (quote-request.php)
- ✅ Chọn xe để yêu cầu báo giá
- ✅ **Lưu vào table `quotes`**
- ✅ Liên kết với cả car_id
- ✅ Form validation

### 📦 Đơn Hàng (orders.php)
- ✅ Hiển thị tất cả đơn hàng
- ✅ Thống kê theo trạng thái
- ✅ Bảng danh sách có styling

---

## 🚀 Cách Sử Dụng

### 1️⃣ Chạy Website

```bash
1. Mở XAMPP Control Panel → Start Apache + MySQL
2. Truy cập: http://localhost/phpmyadmin
3. Import file database.sql nếu chưa làm
4. Vào: http://localhost/xampp/htdocs/Website\ bán\ ô\ tô\ -\ Copy/index.php
```

### 2️⃣ Thêm Dữ Liệu Test (Tùy Chọn)

Để web hoạt động đầy đủ, bạn cần thêm dữ liệu vào database:

#### Thêm Danh Mục (categories):
```sql
INSERT INTO categories (name, description) VALUES 
('Sedan', 'Xe 4 chỗ đô thị'),
('SUV', 'Xe đa dụng'),
('Hatchback', 'Xe gọn nhẹ');
```

#### Thêm Xe (cars):
```sql
INSERT INTO cars (brand, model, year, price, description, image, stock_quantity, category_id, featured) 
VALUES 
('Toyota', 'Camry', 2024, 1050000000, 'Sedan hạng C đáng tin cậy', 'https://...jpg', 5, 1, 1),
('Honda', 'CR-V', 2024, 1200000000, 'SUV đa dụng, tiết kiệm xăng', 'https://...jpg', 3, 2, 1),
('Mazda', '3', 2024, 599000000, 'Hatchback thể thao', 'https://...jpg', 7, 3, 0);
```

#### Thêm Tin Tức (news):
```sql
INSERT INTO news (title, content, image, author_id, status) 
VALUES 
('Khuyến mãi tháng 3', 'Giảm giá lên tới 220 triệu...', 'https://...jpg', 1, 'published');
```

### 3️⃣ Kiểm Tra Tính Năng

| Trang | URL | Kiểm tra kỳ vọng |
|------|-----|------------------|
| Trang chủ | `index.php` | Hiển thị xe nổi bật |
| Danh sách | `cars.php` | Lọc, tìm kiếm hoạt động |
| Chi tiết | `cars.php` → chọn xe | Xem info chi tiết xe |
| Tin tức | `news.php` | Hiển thị danh sách news |
| Liên hệ | `contact.php` | Gửi form → lưu DB |
| Báo giá | `quote-request.php` | Gửi yêu cầu → lưu DB |
| Đơn hàng | `orders.php` | Hiển thị danh sách order |

---

## ⚙️ Cấu Hình Nâng Cao

### Đặt Lại Thông Tin Database
Nếu có thay đổi thông tin MySQL, chỉnh sửa file `db_config.php`:

```php
define('DB_SERVER', 'localhost');    // Host
define('DB_USER', 'root');           // Username
define('DB_PASS', '');               // Password
define('DB_NAME', 'tnd_auto');       // Database name
```

### Bảo Mật (Security Tips)
- ✅ Sử dụng `prepared statements` (đã dùng)
- ✅ Validate/sanitize input (input validation sơ bộ)
- ✅ Mã hóa password (cần thêm)
- ✅ HTTPS (cần cấu hình trong production)

---

## 📝 Tiếp Theo Cần Làm

### 🔐 Authentication
- [ ] Tạo `register.php` - đăng ký tài khoản (lưu → `users` table)
- [ ] Tạo `login.php` - đăng nhập với session
- [ ] Thêm logout & user profile

### 🛒 Shopping Cart
- [ ] Tạo `cart.php` - giỏ hàng
- [ ] `checkout.php` - thanh toán → tạo order

### 📊 Admin Panel
- [ ] Admin dashboard để quản lý:
  - Sản phẩm (CRUD)
  - Đơn hàng (xem, cập nhật trạng thái)
  - Tin tức (thêm/sửa/xóa)
  - Liên hệ từ khách (xem, trả lời)
  - Báo giá (xem, gửi đáp ứng)

### 🔒 Advanced Security
- [ ] Password hashing (bcrypt)
- [ ] CSRF tokens
- [ ] Rate limiting
- [ ] SQL injection prevention (review code)

---

## 🆘 Troubleshooting

### ❌ Lỗi "Kết nối thất bại"
- Kiểm tra MySQL có chạy không (XAMPP)
- Kiểm tra thông tin trong `db_config.php`
- Kiểm tra database `tnd_auto` đã tạo chưa

### ❌ Không hiển thị dữ liệu
- Kiểm tra bảng có dữ liệu không (vào phpMyAdmin)
- Kiểm tra SQL query trong code
- Xem error log của XAMPP

### ❌ Form không save dữ liệu
- Kiểm tra table đã tạo chưa
- Kiểm tra cột dữ liệu phù hợp
- Test lại SQL insert query trong phpMyAdmin

---

## 📞 Liên Hệ Hỗ Trợ

Nếu cần tư vấn setup thêm, hãy liên hệ!

---
**Chúc mừng! 🎉 Website của bạn đã kết nối với database!**

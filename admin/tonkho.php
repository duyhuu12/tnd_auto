<?php
require_once 'admin_bootstrap.php';
$conn->set_charset("utf8mb4");

// Lấy điều kiện lọc từ URL (nếu có)
$filter_status = isset($_GET['status']) ? $_GET['status'] : 'all';
$filter_brand = isset($_GET['brand']) ? $_GET['brand'] : 'all';

// Xây dựng câu lệnh SQL lọc
$where_clauses = [];
if ($filter_status == 'out') $where_clauses[] = "stock_quantity = 0";
if ($filter_status == 'low') $where_clauses[] = "stock_quantity BETWEEN 1 AND 3";
if ($filter_brand != 'all') $where_clauses[] = "brand = '" . $conn->real_escape_string($filter_brand) . "'";

$where_sql = count($where_clauses) > 0 ? "WHERE " . implode(" AND ", $where_clauses) : "";

// 1. LẤY DỮ LIỆU THỐNG KÊ (KPIs)
$stats = $conn->query("SELECT 
    SUM(stock_quantity) as total_qty, 
    SUM(stock_quantity * price) as total_value,
    COUNT(CASE WHEN stock_quantity = 0 THEN 1 END) as out_of_stock
FROM cars")->fetch_assoc();

// 2. LẤY DANH SÁCH HÃNG XE (Để đổ vào bộ lọc)
$brands = $conn->query("SELECT DISTINCT brand FROM cars");

// 3. TRUY VẤN DANH SÁCH XE THEO BỘ LỌC
$sql = "SELECT id, brand, model, price, stock_quantity FROM cars $where_sql ORDER BY stock_quantity ASC";
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Báo cáo Tồn kho | TND Auto</title>
    <link rel="stylesheet" href="../assets/css/admin.css">
    <style>
        .stats-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; margin-bottom: 25px; }
        .stat-card { background: white; padding: 25px; border-radius: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.05); border-left: 6px solid #3b82f6; }
        .stat-card h3 { color: #64748b; font-size: 14px; margin-bottom: 10px; text-transform: uppercase; font-weight: 700; }
        .stat-card .value { font-size: 28px; font-weight: 800; color: #1e293b; }
        .stat-card.warning { border-left-color: #ef4444; }
        
        /* Fix alignment for form-card */
        .form-card { max-width: none !important; margin-left: 0 !important; width: 100% !important; padding: 30px !important; }
        
        .filter-bar { background: #f1f5f9; padding: 20px; border-radius: 12px; margin-bottom: 25px; display: flex; flex-wrap: wrap; gap: 15px; align-items: flex-end; }
        .filter-group { display: flex; flex-direction: column; gap: 8px; }
        .filter-group label { font-size: 12px; font-weight: 700; color: #475569; }
        .filter-group select { padding: 10px; border-radius: 8px; border: 1px solid #d1d5db; min-width: 150px; }
        
        .btn-filter { background: #2563eb; color: white; border: none; padding: 10px 25px; border-radius: 8px; cursor: pointer; font-weight: 600; }
        .btn-print { background: #10b981; color: white; border: none; padding: 10px 25px; border-radius: 8px; cursor: pointer; font-weight: 600; text-decoration: none; display: flex; align-items: center; gap: 8px; }
        
        .badge { padding: 5px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; }
        .badge.red { background: #fee2e2; color: #b91c1c; }
        .badge.orange { background: #fef3c7; color: #b45309; }
        .badge.green { background: #dcfce7; color: #15803d; }

        @media print {
            .sidebar, .topbar, .filter-bar, .no-print { display: none !important; }
            .main { padding: 0 !important; margin: 0 !important; }
            .form-card { box-shadow: none !important; border: 1px solid #eee !important; }
            .layout { padding-left: 0 !important; }
        }
    </style>
</head>
<body>
<div class="layout">
    <?php include 'sidebar.php'; ?>

    <main class="main">
        <?php include 'topbar.php'; ?>

        <section class="content" style="padding: 30px;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px;">
                <h2 style="margin: 0;">📊 Báo cáo tài sản kho hàng</h2>
                <div class="no-print">
                    <button onclick="window.print()" class="btn-print">🖨️ In báo cáo tồn kho</button>
                </div>
            </div>

            <div class="stats-grid">
                <div class="stat-card">
                    <h3>Tổng số lượng xe</h3>
                    <div class="value"><?= number_format($stats['total_qty'] ?? 0) ?> <small>chiếc</small></div>
                </div>
                <div class="stat-card">
                    <h3>Tổng vốn tồn kho</h3>
                    <div class="value"><?= number_format($stats['total_value'] ?? 0, 0) ?> VNĐ</div>
                </div>
                <div class="stat-card warning">
                    <h3>Mẫu xe hết hàng</h3>
                    <div class="value" style="color: #ef4444;"><?= $stats['out_of_stock'] ?> <small>mẫu</small></div>
                </div>
            </div>

            <div class="form-card">
                <form class="filter-bar no-print" method="GET">
                    <div class="filter-group">
                        <label>Hãng xe</label>
                        <select name="brand">
                            <option value="all">Tất cả hãng</option>
                            <?php while($b = $brands->fetch_assoc()): ?>
                                <option value="<?= htmlspecialchars($b['brand']) ?>" <?= $filter_brand == $b['brand'] ? 'selected' : '' ?>><?= htmlspecialchars($b['brand']) ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label>Tình trạng tồn kho</label>
                        <select name="status">
                            <option value="all">Tất cả</option>
                            <option value="low" <?= $filter_status == 'low' ? 'selected' : '' ?>>Sắp hết hàng (1-3)</option>
                            <option value="out" <?= $filter_status == 'out' ? 'selected' : '' ?>>Đã hết hàng (0)</option>
                        </select>
                    </div>
                    <button type="submit" class="btn-filter">Lọc dữ liệu</button>
                    <a href="tonkho.php" style="font-size: 13px; color: #64748b; margin-left: 10px; text-decoration: none;">✕ Xóa lọc</a>
                </form>

                <table class="stock-table" style="width: 100%; border-collapse: collapse;">
                    <thead>
                        <tr style="text-align: left; border-bottom: 2px solid #f1f5f9;">
                            <th style="padding: 12px;">Mẫu xe</th>
                            <th>Hãng</th>
                            <th>Giá niêm yết</th>
                            <th>Tồn kho</th>
                            <th style="text-align: right;">Giá trị vốn</th>
                            <th style="text-align: center;">Trạng thái</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($result->num_rows > 0): ?>
                            <?php 
                            $current_page_total = 0;
                            while($row = $result->fetch_assoc()): 
                                $price = (float)$row['price'];
                                $stock = (int)$row['stock_quantity'];
                                $total_item_value = $price * $stock;
                                $current_page_total += $total_item_value;
                            ?>
                            <tr style="border-bottom: 1px solid #f8fafc;">
                                <td style="padding: 15px 12px;"><strong><?= htmlspecialchars($row['model']) ?></strong></td>
                                <td><?= htmlspecialchars($row['brand']) ?></td>
                                <td><?= number_format($price) ?> VNĐ</td>
                                <td><?= $stock ?> chiếc</td>
                                <td style="text-align: right;"><strong><?= number_format($total_item_value) ?> VNĐ</strong></td>
                                <td style="text-align: center;">
                                    <?php 
                                        if ($stock <= 0) echo '<span class="badge red">Hết hàng</span>';
                                        elseif ($stock <= 3) echo '<span class="badge orange">Sắp hết</span>';
                                        else echo '<span class="badge green">Còn hàng</span>';
                                    ?>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                            <tr style="background: #f8fafc; font-weight: 800; border-top: 2px solid #eee;">
                                <td colspan="4" style="padding: 15px; text-align: right;">TỔNG CỘNG (THEO DANH SÁCH):</td>
                                <td style="text-align: right; color: #2563eb; font-size: 16px;"><?= number_format($current_page_total) ?> VNĐ</td>
                                <td></td>
                            </tr>
                        <?php else: ?>
                            <tr><td colspan="6" style="text-align:center; padding: 40px; color: #94a3b8;">Không có dữ liệu xe trong kho.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>
</div>
</body>
</html>

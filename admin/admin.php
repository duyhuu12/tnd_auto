<?php
// ================== KẾT NỐI DB ==================
require_once 'admin_bootstrap.php';

function admin_column_exists(mysqli $conn, string $table, string $column): bool
{
    static $cache = [];
    $key = $table . '.' . $column;

    if (isset($cache[$key])) {
        return $cache[$key];
    }

    $result = $conn->query("SHOW COLUMNS FROM `$table` LIKE '$column'");
    $cache[$key] = $result instanceof mysqli_result && $result->num_rows > 0;

    if ($result instanceof mysqli_result) {
        $result->free();
    }

    return $cache[$key];
}

// Thiết lập mốc thời gian: Lấy dữ liệu của tháng hiện tại (tự động)
$month = date('m');
$year = date('Y');
$firstDay = "$year-$month-01 00:00:00";
$lastDay  = date('Y-m-t 23:59:59'); // t là số ngày trong tháng

// 1. TỔNG DOANH THU (Chỉ tính các đơn đã bàn giao hoặc hoàn tất)
$stmt = $conn->prepare("SELECT SUM(total_amount) as total FROM orders WHERE (status = 'delivered' OR status = 'completed') AND order_date BETWEEN ? AND ?");
$stmt->bind_param("ss", $firstDay, $lastDay);
$stmt->execute();
$res = $stmt->get_result();
$totalRevenue = $res->fetch_assoc()['total'] ?? 0;
$stmt->close();

// 2. SỐ LƯỢNG XE BÁN (Chỉ tính các đơn đã bàn giao hoặc hoàn tất)
$stmt = $conn->prepare("SELECT SUM(oi.quantity) as total FROM order_items oi JOIN orders o ON oi.order_id = o.id WHERE (o.status = 'delivered' OR o.status = 'completed') AND o.order_date BETWEEN ? AND ?");
$stmt->bind_param("ss", $firstDay, $lastDay);
$stmt->execute();
$resCars = $stmt->get_result();
$totalCars = $resCars->fetch_assoc()['total'] ?? 0;
$stmt->close();

// 3. GIÁ TRUNG BÌNH
$avgPrice = ($totalCars > 0) ? ($totalRevenue / $totalCars) : 0;

// 4. TỔNG KHÁCH HÀNG (Kết hợp khách online và khách vãng lai)
$sqlUsers = "SELECT COUNT(*) as total FROM (
    SELECT customer_phone FROM orders WHERE order_date BETWEEN ? AND ? AND customer_phone IS NOT NULL AND customer_phone != ''
    UNION
    SELECT CAST(user_id AS CHAR) FROM orders WHERE order_date BETWEEN ? AND ? AND user_id IS NOT NULL
) as temp";

$stmt = $conn->prepare($sqlUsers);
$stmt->bind_param("ssss", $firstDay, $lastDay, $firstDay, $lastDay);
$stmt->execute();
$resUsers = $stmt->get_result();
$totalUsers = $resUsers->fetch_assoc()['total'] ?? 0;
$stmt->close();

// ================== DANH SÁCH ĐƠN HÀNG MỚI NHẤT ==================
$orderList = [];
// Lấy cả 2 trường để phục vụ cả khách online và ofline
$customerSelect = "o.customer_name, u.full_name";

$sqlList = "SELECT o.id, $customerSelect, c.model, o.order_date, o.total_amount, o.status
            FROM orders o
            LEFT JOIN users u ON o.user_id = u.id
            LEFT JOIN order_items oi ON o.id = oi.order_id
            LEFT JOIN cars c ON oi.car_id = c.id
            ORDER BY o.order_date DESC
            LIMIT 6";
$resList = $conn->query($sqlList);
if ($resList) {
    while($row = $resList->fetch_assoc()){
        $orderList[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Thống kê hiệu suất - TND Administrator</title>
    <link rel="stylesheet" href="../assets/css/admin.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        .cards { display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; margin-bottom: 30px; }
        .card { background: white; padding: 25px; border-radius: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.05); transition: 0.3s; cursor: pointer; border: 2px solid transparent; }
        .card.active { border-color: #2563eb; transform: translateY(-5px); }
        .card-icon-wrap { width: 50px; height: 50px; border-radius: 12px; display: flex; align-items: center; justify-content: center; margin-bottom: 15px; }
        .card h2 { font-size: 24px; margin: 0; color: #1e293b; }
        .card span { font-size: 13px; color: #64748b; font-weight: 600; text-transform: uppercase; }
        .green { background: #dcfce7; } .yellow { background: #fef3c7; } .pink { background: #fce7f3; } .blue { background: #e0f2fe; }
    </style>
</head>
<body>
<div class="layout">
    <?php include 'sidebar.php'; ?>

    <main class="main">
        <?php include 'topbar.php'; ?>

        <section class="content" style="padding: 30px;">
            <h1 style="margin-bottom: 30px; color: #1e293b;">🚀 Tổng quan hiệu suất tháng <?= (int)$month ?></h1>

            <div class="cards">
                <div class="card revenue active">
                    <div class="card-icon-wrap green">💰</div>
                    <span>Doanh thu</span> <h2><?= number_format($totalRevenue) ?> VNĐ</h2>
                </div>
                <div class="card car">
                    <div class="card-icon-wrap yellow">🚗</div>
                    <span>Xe bán được</span> <h2><?= $totalCars ?></h2>
                </div>
                <div class="card price">
                    <div class="card-icon-wrap pink">📈</div>
                    <span>Giá trung bình</span> <h2><?= number_format($avgPrice) ?> VNĐ</h2>
                </div>
                <div class="card user">
                    <div class="card-icon-wrap blue">👥</div>
                    <span>Khách hàng</span> <h2><?= $totalUsers ?></h2>
                </div>
            </div>

            <div class="chart-box" style="background: white; padding: 30px; border-radius: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.05); margin-bottom: 30px;">
                <div class="chart-header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px;">
                    <h3>Biểu đồ tăng trưởng</h3>
                    <div class="filter" style="display: flex; gap: 8px;">
                        <button data-range="7" class="btn-filter">7 Ngày</button>
                        <button class="active btn-filter" data-range="30">30 Ngày</button>
                        <button data-range="90" class="btn-filter">90 Ngày</button>
                    </div>
                </div>
                <canvas id="revenueChart" height="100"></canvas>
            </div>

            <div style="background: white; border-radius: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.05); overflow: hidden;">
                <div style="padding: 20px; border-bottom: 1px solid #f1f5f9;">
                    <h3 style="margin: 0; color: #1e293b;">📋 Các giao dịch gần đây</h3>
                </div>
                <table class="table" style="width: 100%; border-collapse: collapse;">
                    <thead>
                        <tr style="text-align: left; background: #f8fafc;">
                            <th style="padding: 15px;">Mã đơn</th>
                            <th>Khách hàng</th>
                            <th>Mẫu xe</th>
                            <th>Ngày giao dịch</th>
                            <th>Tổng tiền</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($orderList as $row): ?>
                        <tr style="border-bottom: 1px solid #f8fafc;">
                            <td style="padding: 15px; color: #64748b;">#ORD-<?= $row['id'] ?></td>
                            <td><strong><?= htmlspecialchars($row['customer_name'] ?: ($row['full_name'] ?: 'Khách vãng lai')) ?></strong></td>
                            <td><?= htmlspecialchars($row['model']) ?></td>
                            <td><?= date("d/m/Y", strtotime($row['order_date'])) ?></td>
                            <td><strong style="color: #2563eb;"><?= number_format($row['total_amount']) ?> VNĐ</strong></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>
</div>

<script>
let currentType = "revenue"; 
let currentRange = "30";    
const ctx = document.getElementById("revenueChart");

let revenueChart = new Chart(ctx, {
    type: "line",
    data: {
        labels: [],
        datasets: [{
            label: "Doanh thu (VNĐ)",
            data: [],
            borderColor: "#2563eb",
            backgroundColor: "rgba(37, 99, 235, 0.1)",
            borderWidth: 3,
            tension: 0.4,
            fill: true,
            pointBackgroundColor: "#fff",
            pointBorderColor: "#2563eb",
            pointBorderWidth: 2,
            pointRadius: 4
        }]
    },
    options: {
        responsive: true,
        plugins: { legend: { display: false } },
        scales: {
            y: {
                beginAtZero: true,
                grid: { color: "#f1f5f9" },
                ticks: {
                    callback: function(value) {
                        return (currentType === 'revenue' || currentType === 'price') ? value.toLocaleString() + ' VNĐ' : value;
                    }
                }
            },
            x: { grid: { display: false } }
        }
    }
});

function loadChart(type = currentType, range = currentRange) {
    currentType = type;
    currentRange = range;

    fetch(`chart_data.php?type=${type}&range=${range}`)
        .then(res => res.json())
        .then(data => {
            revenueChart.data.labels = data.labels;
            revenueChart.data.datasets[0].data = data.data;
            
            const colors = {
                'revenue': '#10b981', 
                'car': '#f59e0b',     
                'price': '#ef4444',   
                'user': '#3b82f6'     
            };
            revenueChart.data.datasets[0].borderColor = colors[type];
            revenueChart.data.datasets[0].backgroundColor = colors[type] + "1A";
            revenueChart.data.datasets[0].pointBorderColor = colors[type];
            
            revenueChart.update();
        })
        .catch(err => console.error("Lỗi:", err));
}

document.querySelectorAll(".card").forEach(card => {
    card.addEventListener("click", () => {
        const type = card.classList[1]; 
        document.querySelectorAll(".card").forEach(c => c.classList.remove("active"));
        card.classList.add("active");
        loadChart(type, currentRange);
    });
});

document.querySelectorAll(".btn-filter").forEach(btn => {
    btn.addEventListener("click", () => {
        document.querySelectorAll(".btn-filter").forEach(b => b.classList.remove("active"));
        btn.classList.add("active");
        currentRange = btn.dataset.range;
        loadChart(currentType, currentRange);
    });
});

document.addEventListener("DOMContentLoaded", () => { loadChart(currentType, currentRange); });
</script>
</body>
</html>

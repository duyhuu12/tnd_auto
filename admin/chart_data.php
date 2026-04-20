<?php
require_once '../config/db_config.php';
require_once '../auth/auth.php';

header('Content-Type: application/json; charset=utf-8');
require_admin('login.php', true);

$type  = $_GET['type'] ?? 'revenue';
$allowed_types = ['revenue', 'user', 'price', 'car'];
if (!in_array($type, $allowed_types)) { $type = 'revenue'; }

$range = $_GET['range'] ?? '30';
$allowed_ranges = ['7', '30', '90', '365'];
if (!in_array($range, $allowed_ranges)) { $range = '30'; }

$today = date('Y-m-d'); 
$labels = [];
$data_values = [];

// ================== 1. CHẾ ĐỘ 7 NGÀY (Theo từng ngày) ==================
if ($range == '7') {
    $temp_data = [];
    for ($i = 6; $i >= 0; $i--) {
        $db_date = date('Y-m-d', strtotime("$today -$i days"));
        $labels[] = date('d/m', strtotime($db_date));
        $temp_data[$db_date] = 0; 
    }
    
    if ($type == 'user') {
        $sql = "SELECT DATE(order_date) as d, COUNT(id) as val FROM orders 
                WHERE order_date >= DATE_SUB('$today', INTERVAL 7 DAY) GROUP BY DATE(order_date)";
    } elseif ($type == 'price') {
        $sql = "SELECT DATE(order_date) as d, (SUM(total_amount) / COUNT(id)) as val FROM orders 
                WHERE order_date >= DATE_SUB('$today', INTERVAL 7 DAY) GROUP BY DATE(order_date)";
    } elseif ($type == 'car') {
        $sql = "SELECT DATE(o.order_date) as d, SUM(oi.quantity) as val FROM orders o 
                JOIN order_items oi ON o.id = oi.order_id 
                WHERE o.order_date >= DATE_SUB('$today', INTERVAL 7 DAY) GROUP BY DATE(o.order_date)";
    } else {
        $sql = "SELECT DATE(order_date) as d, SUM(total_amount) as val FROM orders 
                WHERE order_date >= DATE_SUB('$today', INTERVAL 7 DAY) GROUP BY DATE(order_date)";
    }

    $res = $conn->query($sql);
    while($row = $res->fetch_assoc()){
        if(isset($temp_data[$row['d']])) $temp_data[$row['d']] = (float)$row['val'];
    }
    $data_values = array_values($temp_data);

// ================== 2. CHẾ ĐỘ 30 NGÀY (Chia thành 4 tuần) ==================
} elseif ($range == '30') {
    $labels = ['Tuần 1', 'Tuần 2', 'Tuần 3', 'Tuần 4'];
    $sums = [0, 0, 0, 0];
    $counts = [0, 0, 0, 0];

    $sql = "SELECT o.order_date as dt, o.total_amount, (SELECT SUM(quantity) FROM order_items WHERE order_id = o.id) as qty 
            FROM orders o WHERE o.order_date >= DATE_SUB('$today', INTERVAL 30 DAY)";

    $res = $conn->query($sql);
    while($row = $res->fetch_assoc()) {
        $diff = (strtotime($today) - strtotime($row['dt'])) / (60 * 60 * 24);
        if ($diff <= 7) $idx = 3;
        elseif ($diff <= 15) $idx = 2;
        elseif ($diff <= 22) $idx = 1;
        else $idx = 0;

        if ($type == 'user') { $sums[$idx] += 1; } 
        elseif ($type == 'car') { $sums[$idx] += (int)$row['qty']; } 
        elseif ($type == 'price') { 
            $sums[$idx] += (float)$row['total_amount']; 
            $counts[$idx] += 1; 
        } else { $sums[$idx] += (float)$row['total_amount']; }
    }

    for ($i = 0; $i < 4; $i++) {
        $data_values[$i] = ($type == 'price' && $counts[$i] > 0) ? round($sums[$i] / $counts[$i], 2) : round($sums[$i], 2);
    }

// ================== 3. CHẾ ĐỘ 1 QUÝ (Chia thành 3 tháng) ==================
} elseif ($range == '90') {
    $month_map = [];
    for ($i = 2; $i >= 0; $i--) {
        $m_num = date('m', strtotime("$today -$i months"));
        $labels[] = "Tháng " . (int)$m_num;
        $month_map[$m_num] = 0;
    }

    $sql = "SELECT DATE_FORMAT(o.order_date, '%m') as m, SUM(o.total_amount) as rev, 
            COUNT(o.id) as cnt, SUM(oi.quantity) as car_qty
            FROM orders o
            LEFT JOIN order_items oi ON o.id = oi.order_id
            WHERE o.order_date >= DATE_SUB('$today', INTERVAL 90 DAY)
            GROUP BY m";

    $res = $conn->query($sql);
    while($row = $res->fetch_assoc()) {
        $m = $row['m'];
        if(isset($month_map[$m])) {
            if ($type == 'user') $month_map[$m] = (float)$row['cnt'];
            elseif ($type == 'car') $month_map[$m] = (float)$row['car_qty'];
            elseif ($type == 'price') $month_map[$m] = ($row['cnt'] > 0) ? ($row['rev'] / $row['cnt']) : 0;
            else $month_map[$m] = (float)$row['rev'];
        }
    }
    $data_values = array_values($month_map);
}

echo json_encode(["labels" => $labels, "data" => $data_values]);

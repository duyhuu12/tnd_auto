<?php
require_once '../config/db_config.php';
require_once '../auth/auth.php';
require_once '../includes/helpers.php';

$cars = [];
$result = $conn->query("SELECT id, brand, model, year, price, transmission, engine_size, fuel_type, seating_capacity, drive_type, dimensions, fuel_consumption FROM cars ORDER BY brand, model LIMIT 100");
while ($result && $row = $result->fetch_assoc()) {
    $cars[] = $row;
}
?>
<!doctype html>
<html lang="vi">
  <head>
    <title>So sánh xe - <?= htmlspecialchars(get_setting('site_name', 'TND Auto')) ?></title>
    <?php include '../includes/head.php'; ?>
    <style>
      .compare-page { padding: 40px 0 60px; }
      .compare-panel { display: grid; gap: 22px; }
      .compare-selects { display: grid; grid-template-columns: 1fr 90px 1fr; gap: 16px; align-items: end; }
      .select-block label { display: block; margin-bottom: 8px; font-weight: 700; }
      .select-block select { width: 100%; padding: 12px; border-radius: 10px; border: 1px solid var(--border); }
      .vs { text-align: center; font-weight: 800; color: var(--primary); }
      .compare-table-wrap { background: #fff; border: 1px solid var(--border); border-radius: 16px; overflow: hidden; box-shadow: var(--shadow-md); }
      .compare-table { width: 100%; border-collapse: collapse; }
      .compare-table th, .compare-table td { padding: 14px 16px; border-bottom: 1px solid var(--border); text-align: left; }
      .compare-table th { background: #f8fafc; }
      .compare-actions { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-top: 24px; }
      @media (max-width: 768px) { .compare-selects { grid-template-columns: 1fr; } .vs { display: none; } .compare-actions { grid-template-columns: 1fr; } }
    </style>
  </head>
  <body>
    <?php include '../includes/header.php'; ?>

    <main class="container compare-page">
      <section class="page-head">
        <h1>So sánh xe</h1>
        <p class="lead">Chọn 2 mẫu xe để so sánh nhanh các thông số chính.</p>
      </section>

      <section class="compare-panel">
        <div class="compare-selects">
          <div class="select-block">
            <label for="compare-1">Xe A</label>
            <select id="compare-1">
              <option value="">Chọn xe</option>
              <?php foreach ($cars as $car): ?>
              <option value="<?php echo $car['id']; ?>" 
                      data-brand="<?php echo htmlspecialchars($car['brand']); ?>" 
                      data-model="<?php echo htmlspecialchars($car['model']); ?>" 
                      data-year="<?php echo htmlspecialchars($car['year']); ?>" 
                      data-price="<?php echo htmlspecialchars($car['price']); ?>"
                      data-transmission="<?php echo htmlspecialchars($car['transmission'] ?? '---'); ?>"
                      data-engine="<?php echo htmlspecialchars($car['engine_size'] ?? '---'); ?>"
                      data-fuel="<?php echo htmlspecialchars($car['fuel_type'] ?? '---'); ?>"
                      data-seats="<?php echo htmlspecialchars($car['seating_capacity'] ?? '---'); ?>"
                      data-drive="<?php echo htmlspecialchars($car['drive_type'] ?? '---'); ?>"
                      data-dimensions="<?php echo htmlspecialchars($car['dimensions'] ?? '---'); ?>"
                      data-consumption="<?php echo htmlspecialchars($car['fuel_consumption'] ?? '---'); ?>">
                <?php echo htmlspecialchars($car['brand'] . ' ' . $car['model']); ?>
              </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="vs">VS</div>
          <div class="select-block">
            <label for="compare-2">Xe B</label>
            <select id="compare-2">
              <option value="">Chọn xe</option>
              <?php foreach ($cars as $car): ?>
              <option value="<?php echo $car['id']; ?>" 
                      data-brand="<?php echo htmlspecialchars($car['brand']); ?>" 
                      data-model="<?php echo htmlspecialchars($car['model']); ?>" 
                      data-year="<?php echo htmlspecialchars($car['year']); ?>" 
                      data-price="<?php echo htmlspecialchars($car['price']); ?>"
                      data-transmission="<?php echo htmlspecialchars($car['transmission'] ?? '---'); ?>"
                      data-engine="<?php echo htmlspecialchars($car['engine_size'] ?? '---'); ?>"
                      data-fuel="<?php echo htmlspecialchars($car['fuel_type'] ?? '---'); ?>"
                      data-seats="<?php echo htmlspecialchars($car['seating_capacity'] ?? '---'); ?>"
                      data-drive="<?php echo htmlspecialchars($car['drive_type'] ?? '---'); ?>"
                      data-dimensions="<?php echo htmlspecialchars($car['dimensions'] ?? '---'); ?>"
                      data-consumption="<?php echo htmlspecialchars($car['fuel_consumption'] ?? '---'); ?>">
                <?php echo htmlspecialchars($car['brand'] . ' ' . $car['model']); ?>
              </option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div class="compare-table-wrap">
          <table class="compare-table">
            <thead>
              <tr>
                <th>Thông số</th>
                <th id="col-a">Xe A</th>
                <th id="col-b">Xe B</th>
              </tr>
            </thead>
            <tbody id="compare-body">
              <tr><td>Hãng</td><td>-</td><td>-</td></tr>
              <tr><td>Mẫu xe</td><td>-</td><td>-</td></tr>
              <tr><td>Năm sản xuất</td><td>-</td><td>-</td></tr>
              <tr><td>Giá bán</td><td>-</td><td>-</td></tr>
              <tr><td>Hộp số</td><td>-</td><td>-</td></tr>
              <tr><td>Động cơ</td><td>-</td><td>-</td></tr>
              <tr><td>Nhiên liệu</td><td>-</td><td>-</td></tr>
              <tr><td>Số chỗ ngồi</td><td>-</td><td>-</td></tr>
              <tr><td>Hệ dẫn động</td><td>-</td><td>-</td></tr>
              <tr><td>Kích thước</td><td>-</td><td>-</td></tr>
              <tr><td>Tiêu hao NL</td><td>-</td><td>-</td></tr>
            </tbody>
          </table>
        </div>

        <div class="compare-actions">
          <a class="btn btn-detail" href="cars.php">  Tìm thêm xe</a>
          <a class="btn btn-primary" id="go-to-quote" href="quote-request.php" style="width: 100%;">Yêu cầu báo giá</a>
        </div>
      </section>
    </main>

    <script>
      document.addEventListener('DOMContentLoaded', function () {
        var selects = [document.getElementById('compare-1'), document.getElementById('compare-2')];
        var body = document.getElementById('compare-body');
        var colA = document.getElementById('col-a');
        var colB = document.getElementById('col-b');
        var quoteBtn = document.getElementById('go-to-quote');

        function readData(select) {
          var option = select.options[select.selectedIndex];
          if (!option || !option.value) {
            return null;
          }
          return {
            id: option.value,
            brand: option.getAttribute('data-brand'),
            model: option.getAttribute('data-model'),
            year: option.getAttribute('data-year'),
            price: option.getAttribute('data-price')
          };
        }

        function formatPrice(price) {
          if (!price || price == 0) return 'Liên hệ';
          return Number(price).toLocaleString('vi-VN') + ' đ';
        }

        function render() {
          var carA = readData(selects[0]);
          var carB = readData(selects[1]);

          // Update data source for additional attributes
          if (carA) {
              var optA = selects[0].options[selects[0].selectedIndex];
              carA.transmission = optA.getAttribute('data-transmission');
              carA.engine = optA.getAttribute('data-engine');
              carA.fuel = optA.getAttribute('data-fuel');
              carA.seats = optA.getAttribute('data-seats');
              carA.drive = optA.getAttribute('data-drive');
              carA.dimensions = optA.getAttribute('data-dimensions');
              carA.consumption = optA.getAttribute('data-consumption');
          }
          if (carB) {
              var optB = selects[1].options[selects[1].selectedIndex];
              carB.transmission = optB.getAttribute('data-transmission');
              carB.engine = optB.getAttribute('data-engine');
              carB.fuel = optB.getAttribute('data-fuel');
              carB.seats = optB.getAttribute('data-seats');
              carB.drive = optB.getAttribute('data-drive');
              carB.dimensions = optB.getAttribute('data-dimensions');
              carB.consumption = optB.getAttribute('data-consumption');
          }

          colA.textContent = carA ? carA.brand + ' ' + carA.model : 'Xe A';
          colB.textContent = carB ? carB.brand + ' ' + carB.model : 'Xe B';

          body.innerHTML = ''
            + '<tr><td>Hãng</td><td>' + (carA ? carA.brand : '-') + '</td><td>' + (carB ? carB.brand : '-') + '</td></tr>'
            + '<tr><td>Mẫu xe</td><td>' + (carA ? carA.model : '-') + '</td><td>' + (carB ? carB.model : '-') + '</td></tr>'
            + '<tr><td>Năm sản xuất</td><td>' + (carA ? carA.year : '-') + '</td><td>' + (carB ? carB.year : '-') + '</td></tr>'
            + '<tr><td>Giá bán</td><td style="color:var(--primary); font-weight:700;">' + formatPrice(carA ? carA.price : '') + '</td><td style="color:var(--primary); font-weight:700;">' + formatPrice(carB ? carB.price : '') + '</td></tr>'
            + '<tr><td>Hộp số</td><td>' + (carA ? carA.transmission : '-') + '</td><td>' + (carB ? carB.transmission : '-') + '</td></tr>'
            + '<tr><td>Động cơ</td><td>' + (carA ? carA.engine : '-') + '</td><td>' + (carB ? carB.engine : '-') + '</td></tr>'
            + '<tr><td>Nhiên liệu</td><td>' + (carA ? carA.fuel : '-') + '</td><td>' + (carB ? carB.fuel : '-') + '</td></tr>'
            + '<tr><td>Số chỗ ngồi</td><td>' + (carA ? (carA.seats + ' chỗ') : '-') + '</td><td>' + (carB ? (carB.seats + ' chỗ') : '-') + '</td></tr>'
            + '<tr><td>Hệ dẫn động</td><td>' + (carA ? carA.drive : '-') + '</td><td>' + (carB ? carB.drive : '-') + '</td></tr>'
            + '<tr><td>Kích thước</td><td>' + (carA ? carA.dimensions : '-') + '</td><td>' + (carB ? carB.dimensions : '-') + '</td></tr>'
            + '<tr><td>Tiêu hao NL</td><td>' + (carA ? carA.consumption : '-') + '</td><td>' + (carB ? carB.consumption : '-') + '</td></tr>';
          
          quoteBtn.href = carA ? ('quote-request.php?car_id=' + carA.id) : 'quote-request.php';
        }

        selects.forEach(function (select) {
          select.addEventListener('change', render);
        });

        render();
      });
    </script>
    <?php include '../includes/footer.php'; ?>
  </body>
</html>

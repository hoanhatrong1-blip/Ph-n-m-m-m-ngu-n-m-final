<?php

require_once __DIR__ . '/../app/db.php';
require_once __DIR__ . '/../app/layout.php';

$originId = (int) ($_GET['origin_id'] ?? 0);
$destinationId = (int) ($_GET['destination_id'] ?? 0);
$date = trim($_GET['date'] ?? '');

$params = [];
$where = ["f.status = 'scheduled'", 'f.departure_time >= NOW()'];

if ($originId > 0) {
    $where[] = 'f.origin_id = ?';
    $params[] = $originId;
}
if ($destinationId > 0) {
    $where[] = 'f.destination_id = ?';
    $params[] = $destinationId;
}
if ($date !== '') {
    $where[] = 'DATE(f.departure_time) = ?';
    $params[] = $date;
}

$sql = "SELECT f.*, o.code AS origin_code, o.city AS origin_city, d.code AS destination_code, d.city AS destination_city
        FROM flights f
        JOIN airports o ON o.id = f.origin_id
        JOIN airports d ON d.id = f.destination_id
        WHERE " . implode(' AND ', $where) . "
        ORDER BY f.price ASC, f.departure_time ASC";

$stmt = db()->prepare($sql);
$stmt->execute($params);
$flights = $stmt->fetchAll();

render_header('Kết quả tìm kiếm');
?>

<section class="section-title">
    <h1>Kết quả tìm kiếm</h1>
    <p>Tìm thấy <?= count($flights) ?> chuyến bay phù hợp.</p>
</section>

<?php if (!$flights): ?>
    <div class="alert">Không có chuyến bay phù hợp. Hãy thử ngày khác hoặc tuyến bay khác.</div>
<?php endif; ?>

<div class="cards">
    <?php foreach ($flights as $flight): ?>
        <article class="card flight-card">
            <div class="flight-head">
                <strong><?= e($flight['airline']) ?></strong>
                <span><?= e($flight['flight_no']) ?></span>
            </div>
            <div class="route">
                <div>
                    <b><?= e($flight['origin_code']) ?></b>
                    <small><?= e($flight['origin_city']) ?></small>
                </div>
                <span>→</span>
                <div>
                    <b><?= e($flight['destination_code']) ?></b>
                    <small><?= e($flight['destination_city']) ?></small>
                </div>
            </div>
            <p><b>Khởi hành:</b> <?= e(date('d/m/Y H:i', strtotime($flight['departure_time']))) ?></p>
            <p><b>Hạ cánh:</b> <?= e(date('d/m/Y H:i', strtotime($flight['arrival_time']))) ?></p>
            <p><b>Ghế còn:</b> <?= e($flight['seats_available']) ?></p>
            <div class="price-row">
                <strong><?= e(format_money($flight['price'])) ?></strong>
                <a class="btn primary" href="<?= e(url('/book.php?flight_id=' . $flight['id'])) ?>">Đặt vé</a>
            </div>
        </article>
    <?php endforeach; ?>
</div>

<?php render_footer(); ?>

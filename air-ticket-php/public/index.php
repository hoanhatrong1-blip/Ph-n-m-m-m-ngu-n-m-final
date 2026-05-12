<?php

require_once __DIR__ . '/../app/db.php';
require_once __DIR__ . '/../app/layout.php';

$airports = db()->query('SELECT id, code, city, name FROM airports ORDER BY city')->fetchAll();
$upcomingFlights = db()->query(
    "SELECT f.*, o.code AS origin_code, o.city AS origin_city, d.code AS destination_code, d.city AS destination_city
     FROM flights f
     JOIN airports o ON o.id = f.origin_id
     JOIN airports d ON d.id = f.destination_id
     WHERE f.departure_time >= NOW() AND f.status = 'scheduled'
     ORDER BY f.departure_time ASC
     LIMIT 6"
)->fetchAll();

render_header('Trang chủ');
flash_message();
?>

<section class="hero">
    <div>
        <p class="eyebrow">Đặt vé nhanh - quản lý gọn</p>
        <h1>Website bán vé máy bay bằng PHP </h1>
        <p class="lead">Tìm chuyến bay, đặt vé, lưu thông tin hành khách và quản trị đơn đặt vé trên MySQL</p>
    </div>
</section>

<section class="card search-card">
    <h2>Tìm chuyến bay</h2>
    <form class="grid-form" action="<?= e(url('/search.php')) ?>" method="get">
        <label>
            Điểm đi
            <select name="origin_id" required>
                <option value="">-- Chọn điểm đi --</option>
                <?php foreach ($airports as $airport): ?>
                    <option value="<?= e($airport['id']) ?>"><?= e($airport['city'] . ' (' . $airport['code'] . ')') ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>
            Điểm đến
            <select name="destination_id" required>
                <option value="">-- Chọn điểm đến --</option>
                <?php foreach ($airports as $airport): ?>
                    <option value="<?= e($airport['id']) ?>"><?= e($airport['city'] . ' (' . $airport['code'] . ')') ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>
            Ngày bay
            <input type="date" name="date" min="<?= e(date('Y-m-d')) ?>">
        </label>
        <button class="btn primary" type="submit">Tìm vé</button>
    </form>
</section>

<section class="section-title">
    <h2>Chuyến bay sắp khởi hành</h2>
    <p>Các chuyến mẫu được thêm sẵn trong database để kiểm thử nhanh.</p>
</section>

<div class="cards">
    <?php foreach ($upcomingFlights as $flight): ?>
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
            <p><b>Ghế còn:</b> <?= e($flight['seats_available']) ?></p>
            <div class="price-row">
                <strong><?= e(format_money($flight['price'])) ?></strong>
                <a class="btn" href="<?= e(url('/book.php?flight_id=' . $flight['id'])) ?>">Đặt vé</a>
            </div>
        </article>
    <?php endforeach; ?>
</div>

<?php render_footer(); ?>

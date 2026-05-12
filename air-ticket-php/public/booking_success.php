<?php

require_once __DIR__ . '/../app/db.php';
require_once __DIR__ . '/../app/layout.php';

$code = trim($_GET['code'] ?? '');

$stmt = db()->prepare(
    "SELECT b.*, f.flight_no, f.airline, f.departure_time, f.arrival_time,
            o.code AS origin_code, o.city AS origin_city, d.code AS destination_code, d.city AS destination_city
     FROM bookings b
     JOIN flights f ON f.id = b.flight_id
     JOIN airports o ON o.id = f.origin_id
     JOIN airports d ON d.id = f.destination_id
     WHERE b.booking_code = ? LIMIT 1"
);
$stmt->execute([$code]);
$booking = $stmt->fetch();

render_header('Đặt vé thành công');

if (!$booking): ?>
    <div class="alert danger">Không tìm thấy mã đặt vé.</div>
<?php else:
    $passengerStmt = db()->prepare('SELECT * FROM booking_passengers WHERE booking_id = ? ORDER BY id');
    $passengerStmt->execute([$booking['id']]);
    $passengers = $passengerStmt->fetchAll();
    ?>
    <section class="card success-box">
        <p class="badge">Đặt vé thành công</p>
        <h1>Mã đặt vé: <?= e($booking['booking_code']) ?></h1>
        <p>Lưu mã này để tra cứu vé. Trạng thái hiện tại: <b><?= e($booking['status']) ?></b></p>
    </section>

    <section class="card">
        <h2>Thông tin chuyến bay</h2>
        <div class="route big">
            <div><b><?= e($booking['origin_code']) ?></b><small><?= e($booking['origin_city']) ?></small></div>
            <span>→</span>
            <div><b><?= e($booking['destination_code']) ?></b><small><?= e($booking['destination_city']) ?></small></div>
        </div>
        <p><b>Chuyến:</b> <?= e($booking['flight_no']) ?> - <?= e($booking['airline']) ?></p>
        <p><b>Khởi hành:</b> <?= e(date('d/m/Y H:i', strtotime($booking['departure_time']))) ?></p>
        <p><b>Tổng tiền:</b> <?= e(format_money($booking['total_amount'])) ?></p>
    </section>

    <section class="card">
        <h2>Hành khách</h2>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Họ tên</th><th>Giới tính</th><th>Ngày sinh</th><th>CCCD/Hộ chiếu</th></tr></thead>
                <tbody>
                <?php foreach ($passengers as $passenger): ?>
                    <tr>
                        <td><?= e($passenger['full_name']) ?></td>
                        <td><?= e($passenger['gender']) ?></td>
                        <td><?= e($passenger['dob'] ?: '-') ?></td>
                        <td><?= e($passenger['id_number'] ?: '-') ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
<?php endif; ?>

<?php render_footer(); ?>

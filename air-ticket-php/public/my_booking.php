<?php

require_once __DIR__ . '/../app/db.php';
require_once __DIR__ . '/../app/layout.php';

$code = trim($_GET['code'] ?? '');
$email = trim($_GET['email'] ?? '');
$booking = null;
$passengers = [];

if ($code !== '') {
    $sql = "SELECT b.*, f.flight_no, f.airline, f.departure_time, f.arrival_time,
                   o.code AS origin_code, o.city AS origin_city, d.code AS destination_code, d.city AS destination_city
            FROM bookings b
            JOIN flights f ON f.id = b.flight_id
            JOIN airports o ON o.id = f.origin_id
            JOIN airports d ON d.id = f.destination_id
            WHERE b.booking_code = ?";
    $params = [$code];
    if ($email !== '') {
        $sql .= ' AND b.email = ?';
        $params[] = $email;
    }
    $sql .= ' LIMIT 1';

    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    $booking = $stmt->fetch();

    if ($booking) {
        $passengerStmt = db()->prepare('SELECT * FROM booking_passengers WHERE booking_id = ? ORDER BY id');
        $passengerStmt->execute([$booking['id']]);
        $passengers = $passengerStmt->fetchAll();
    }
}

render_header('Tra cứu vé');
?>

<section class="card">
    <h1>Tra cứu mã đặt vé</h1>
    <form class="grid-form three" method="get">
        <label>Mã đặt vé
            <input name="code" value="<?= e($code) ?>" placeholder="Ví dụ: BK260504AB12CD34" required>
        </label>
        <label>Email người đặt <small>(không bắt buộc)</small>
            <input type="email" name="email" value="<?= e($email) ?>" placeholder="email@example.com">
        </label>
        <button class="btn primary" type="submit">Tra cứu</button>
    </form>
</section>

<?php if ($code !== '' && !$booking): ?>
    <div class="alert danger">Không tìm thấy vé phù hợp.</div>
<?php endif; ?>

<?php if ($booking): ?>
    <section class="card">
        <p class="badge">Mã: <?= e($booking['booking_code']) ?></p>
        <h2><?= e($booking['origin_city']) ?> → <?= e($booking['destination_city']) ?></h2>
        <p><b>Chuyến bay:</b> <?= e($booking['flight_no']) ?> - <?= e($booking['airline']) ?></p>
        <p><b>Khởi hành:</b> <?= e(date('d/m/Y H:i', strtotime($booking['departure_time']))) ?></p>
        <p><b>Số khách:</b> <?= e($booking['passenger_count']) ?> | <b>Tổng tiền:</b> <?= e(format_money($booking['total_amount'])) ?></p>
        <p><b>Trạng thái:</b> <?= e($booking['status']) ?></p>
    </section>

    <section class="card">
        <h2>Danh sách hành khách</h2>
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

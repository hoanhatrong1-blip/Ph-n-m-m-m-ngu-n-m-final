<?php

require_once __DIR__ . '/../../app/auth.php';
require_once __DIR__ . '/../../app/layout.php';

require_admin();

$pdo = db();
$flightCount = (int) $pdo->query('SELECT COUNT(*) FROM flights')->fetchColumn();
$bookingCount = (int) $pdo->query('SELECT COUNT(*) FROM bookings')->fetchColumn();
$pendingCount = (int) $pdo->query("SELECT COUNT(*) FROM bookings WHERE status = 'pending'")->fetchColumn();
$revenue = (float) $pdo->query("SELECT COALESCE(SUM(total_amount), 0) FROM bookings WHERE status = 'paid'")->fetchColumn();

$recentStmt = $pdo->query(
    "SELECT b.*, f.flight_no, o.city AS origin_city, d.city AS destination_city
     FROM bookings b
     JOIN flights f ON f.id = b.flight_id
     JOIN airports o ON o.id = f.origin_id
     JOIN airports d ON d.id = f.destination_id
     ORDER BY b.created_at DESC
     LIMIT 8"
);
$recentBookings = $recentStmt->fetchAll();

render_header('Bảng điều khiển');
?>

<section class="section-title admin-title">
    <h1>Bảng điều khiển</h1>
    <div class="admin-actions">
        <a class="btn" href="<?= e(url('/admin/flights.php')) ?>">Quản lý chuyến bay</a>
        <a class="btn" href="<?= e(url('/admin/bookings.php')) ?>">Quản lý đặt vé</a>
    </div>
</section>

<div class="stats">
    <div class="card stat"><span>Chuyến bay</span><b><?= e($flightCount) ?></b></div>
    <div class="card stat"><span>Đơn đặt vé</span><b><?= e($bookingCount) ?></b></div>
    <div class="card stat"><span>Đơn chờ xử lý</span><b><?= e($pendingCount) ?></b></div>
    <div class="card stat"><span>Doanh thu đã thanh toán</span><b><?= e(format_money($revenue)) ?></b></div>
</div>

<section class="card">
    <h2>Đơn đặt vé gần đây</h2>
    <div class="table-wrap">
        <table>
            <thead>
            <tr><th>Mã</th><th>Tuyến</th><th>Khách</th><th>Số vé</th><th>Tổng tiền</th><th>Trạng thái</th><th>Ngày tạo</th></tr>
            </thead>
            <tbody>
            <?php foreach ($recentBookings as $booking): ?>
                <tr>
                    <td><?= e($booking['booking_code']) ?></td>
                    <td><?= e($booking['origin_city'] . ' → ' . $booking['destination_city']) ?></td>
                    <td><?= e($booking['customer_name']) ?></td>
                    <td><?= e($booking['passenger_count']) ?></td>
                    <td><?= e(format_money($booking['total_amount'])) ?></td>
                    <td><span class="status <?= e($booking['status']) ?>"><?= e($booking['status']) ?></span></td>
                    <td><?= e(date('d/m/Y H:i', strtotime($booking['created_at']))) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<?php render_footer(); ?>

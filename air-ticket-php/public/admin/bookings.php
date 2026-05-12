<?php

require_once __DIR__ . '/../../app/auth.php';
require_once __DIR__ . '/../../app/layout.php';

require_admin();
$pdo = db();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $bookingId = (int) ($_POST['booking_id'] ?? 0);
    $newStatus = $_POST['status'] ?? '';

    if ($bookingId > 0 && in_array($newStatus, ['pending', 'paid', 'cancelled'], true)) {
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare('SELECT * FROM bookings WHERE id = ? FOR UPDATE');
            $stmt->execute([$bookingId]);
            $booking = $stmt->fetch();

            if (!$booking) {
                throw new RuntimeException('Không tìm thấy đơn đặt vé.');
            }

            $oldStatus = $booking['status'];
            if ($oldStatus !== $newStatus) {
                $flightStmt = $pdo->prepare('SELECT * FROM flights WHERE id = ? FOR UPDATE');
                $flightStmt->execute([$booking['flight_id']]);
                $flight = $flightStmt->fetch();

                if (!$flight) {
                    throw new RuntimeException('Không tìm thấy chuyến bay của đơn này.');
                }

                if ($oldStatus !== 'cancelled' && $newStatus === 'cancelled') {
                    $seatStmt = $pdo->prepare('UPDATE flights SET seats_available = LEAST(seats_total, seats_available + ?) WHERE id = ?');
                    $seatStmt->execute([$booking['passenger_count'], $booking['flight_id']]);
                }

                if ($oldStatus === 'cancelled' && $newStatus !== 'cancelled') {
                    if ((int) $flight['seats_available'] < (int) $booking['passenger_count']) {
                        throw new RuntimeException('Không đủ ghế để khôi phục đơn này.');
                    }
                    $seatStmt = $pdo->prepare('UPDATE flights SET seats_available = seats_available - ? WHERE id = ?');
                    $seatStmt->execute([$booking['passenger_count'], $booking['flight_id']]);
                }

                $updateStmt = $pdo->prepare('UPDATE bookings SET status = ? WHERE id = ?');
                $updateStmt->execute([$newStatus, $bookingId]);
            }

            $pdo->commit();
            $_SESSION['flash'] = 'Đã cập nhật trạng thái đơn đặt vé.';
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $_SESSION['flash'] = 'Lỗi: ' . $exception->getMessage();
        }
    }

    redirect(url('/admin/bookings.php'));
}

$statusFilter = $_GET['status'] ?? '';
$where = [];
$params = [];
if (in_array($statusFilter, ['pending', 'paid', 'cancelled'], true)) {
    $where[] = 'b.status = ?';
    $params[] = $statusFilter;
}

$sql = "SELECT b.*, f.flight_no, f.airline, f.departure_time, o.code AS origin_code, d.code AS destination_code
        FROM bookings b
        JOIN flights f ON f.id = b.flight_id
        JOIN airports o ON o.id = f.origin_id
        JOIN airports d ON d.id = f.destination_id";
if ($where) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY b.created_at DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$bookings = $stmt->fetchAll();

render_header('Quản lý đặt vé');
flash_message();
?>

<section class="section-title admin-title">
    <h1>Quản lý đặt vé</h1>
    <div class="admin-actions">
        <a class="btn" href="<?= e(url('/admin/dashboard.php')) ?>">Bảng điều khiển</a>
        <a class="btn" href="<?= e(url('/admin/bookings.php')) ?>">Tất cả</a>
        <a class="btn" href="<?= e(url('/admin/bookings.php?status=pending')) ?>">Pending</a>
        <a class="btn" href="<?= e(url('/admin/bookings.php?status=paid')) ?>">Paid</a>
        <a class="btn" href="<?= e(url('/admin/bookings.php?status=cancelled')) ?>">Cancelled</a>
    </div>
</section>

<section class="card">
    <div class="table-wrap">
        <table>
            <thead>
            <tr><th>Mã vé</th><th>Chuyến</th><th>Người đặt</th><th>Liên hệ</th><th>Số vé</th><th>Tổng tiền</th><th>Trạng thái</th><th>Ngày tạo</th></tr>
            </thead>
            <tbody>
            <?php foreach ($bookings as $booking): ?>
                <tr>
                    <td><?= e($booking['booking_code']) ?></td>
                    <td><?= e($booking['flight_no'] . ' ' . $booking['origin_code'] . '→' . $booking['destination_code']) ?><br><small><?= e(date('d/m/Y H:i', strtotime($booking['departure_time']))) ?></small></td>
                    <td><?= e($booking['customer_name']) ?></td>
                    <td><?= e($booking['email']) ?><br><small><?= e($booking['phone']) ?></small></td>
                    <td><?= e($booking['passenger_count']) ?></td>
                    <td><?= e(format_money($booking['total_amount'])) ?></td>
                    <td>
                        <form method="post" class="inline-form">
                            <?= csrf_field() ?>
                            <input type="hidden" name="booking_id" value="<?= e($booking['id']) ?>">
                            <select name="status">
                                <option value="pending" <?= selected($booking['status'], 'pending') ?>>pending</option>
                                <option value="paid" <?= selected($booking['status'], 'paid') ?>>paid</option>
                                <option value="cancelled" <?= selected($booking['status'], 'cancelled') ?>>cancelled</option>
                            </select>
                            <button class="btn small" type="submit">Lưu</button>
                        </form>
                    </td>
                    <td><?= e(date('d/m/Y H:i', strtotime($booking['created_at']))) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<?php render_footer(); ?>

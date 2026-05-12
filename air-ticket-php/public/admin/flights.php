<?php

require_once __DIR__ . '/../../app/auth.php';
require_once __DIR__ . '/../../app/layout.php';

require_admin();
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $flightId = (int) ($_POST['flight_id'] ?? 0);
    $action = $_POST['action'] ?? '';

    if ($flightId > 0 && in_array($action, ['scheduled', 'delayed', 'cancelled'], true)) {
        $stmt = $pdo->prepare('UPDATE flights SET status = ? WHERE id = ?');
        $stmt->execute([$action, $flightId]);
        $_SESSION['flash'] = 'Đã cập nhật trạng thái chuyến bay.';
    }
    redirect(url('/admin/flights.php'));
}

$flights = $pdo->query(
    "SELECT f.*, o.code AS origin_code, o.city AS origin_city, d.code AS destination_code, d.city AS destination_city
     FROM flights f
     JOIN airports o ON o.id = f.origin_id
     JOIN airports d ON d.id = f.destination_id
     ORDER BY f.departure_time DESC"
)->fetchAll();

render_header('Quản lý chuyến bay');
flash_message();
?>

<section class="section-title admin-title">
    <h1>Quản lý chuyến bay</h1>
    <div class="admin-actions">
        <a class="btn" href="<?= e(url('/admin/dashboard.php')) ?>">Bảng điều khiển</a>
        <a class="btn primary" href="<?= e(url('/admin/flight_form.php')) ?>">Thêm chuyến bay</a>
    </div>
</section>

<section class="card">
    <div class="table-wrap">
        <table>
            <thead>
            <tr><th>Mã chuyến</th><th>Hãng</th><th>Tuyến</th><th>Khởi hành</th><th>Giá</th><th>Ghế</th><th>Trạng thái</th><th>Thao tác</th></tr>
            </thead>
            <tbody>
            <?php foreach ($flights as $flight): ?>
                <tr>
                    <td><?= e($flight['flight_no']) ?></td>
                    <td><?= e($flight['airline']) ?></td>
                    <td><?= e($flight['origin_code'] . ' → ' . $flight['destination_code']) ?></td>
                    <td><?= e(date('d/m/Y H:i', strtotime($flight['departure_time']))) ?></td>
                    <td><?= e(format_money($flight['price'])) ?></td>
                    <td><?= e($flight['seats_available'] . '/' . $flight['seats_total']) ?></td>
                    <td><span class="status <?= e($flight['status']) ?>"><?= e($flight['status']) ?></span></td>
                    <td class="actions">
                        <a class="btn small" href="<?= e(url('/admin/flight_form.php?id=' . $flight['id'])) ?>">Sửa</a>
                        <form method="post" class="inline-form">
                            <?= csrf_field() ?>
                            <input type="hidden" name="flight_id" value="<?= e($flight['id']) ?>">
                            <select name="action">
                                <option value="scheduled" <?= selected($flight['status'], 'scheduled') ?>>scheduled</option>
                                <option value="delayed" <?= selected($flight['status'], 'delayed') ?>>delayed</option>
                                <option value="cancelled" <?= selected($flight['status'], 'cancelled') ?>>cancelled</option>
                            </select>
                            <button class="btn small" type="submit">Lưu</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<?php render_footer(); ?>

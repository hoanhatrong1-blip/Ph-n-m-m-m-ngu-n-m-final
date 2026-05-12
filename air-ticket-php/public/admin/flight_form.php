<?php

require_once __DIR__ . '/../../app/auth.php';
require_once __DIR__ . '/../../app/layout.php';

require_admin();
$pdo = db();
$flightId = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$errors = [];
$airports = $pdo->query('SELECT id, code, city FROM airports ORDER BY city')->fetchAll();

$flight = [
    'flight_no' => '',
    'airline' => '',
    'origin_id' => '',
    'destination_id' => '',
    'departure_time' => '',
    'arrival_time' => '',
    'price' => '',
    'seats_total' => 120,
    'seats_available' => 120,
    'status' => 'scheduled',
];

if ($flightId > 0) {
    $stmt = $pdo->prepare('SELECT * FROM flights WHERE id = ? LIMIT 1');
    $stmt->execute([$flightId]);
    $found = $stmt->fetch();
    if (!$found) {
        http_response_code(404);
        render_header('Không tìm thấy');
        echo '<div class="alert danger">Không tìm thấy chuyến bay.</div>';
        render_footer();
        exit;
    }
    $flight = $found;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $flight = [
        'flight_no' => strtoupper(trim($_POST['flight_no'] ?? '')),
        'airline' => trim($_POST['airline'] ?? ''),
        'origin_id' => (int) ($_POST['origin_id'] ?? 0),
        'destination_id' => (int) ($_POST['destination_id'] ?? 0),
        'departure_time' => trim($_POST['departure_time'] ?? ''),
        'arrival_time' => trim($_POST['arrival_time'] ?? ''),
        'price' => (float) ($_POST['price'] ?? 0),
        'seats_total' => (int) ($_POST['seats_total'] ?? 0),
        'seats_available' => (int) ($_POST['seats_available'] ?? 0),
        'status' => $_POST['status'] ?? 'scheduled',
    ];

    if ($flight['flight_no'] === '') {
        $errors[] = 'Vui lòng nhập mã chuyến bay.';
    }
    if ($flight['airline'] === '') {
        $errors[] = 'Vui lòng nhập hãng bay.';
    }
    if ($flight['origin_id'] <= 0 || $flight['destination_id'] <= 0 || $flight['origin_id'] === $flight['destination_id']) {
        $errors[] = 'Điểm đi và điểm đến phải khác nhau.';
    }
    if ($flight['departure_time'] === '' || $flight['arrival_time'] === '') {
        $errors[] = 'Vui lòng nhập giờ khởi hành và giờ hạ cánh.';
    }
    if ($flight['price'] <= 0) {
        $errors[] = 'Giá vé phải lớn hơn 0.';
    }
    if ($flight['seats_total'] < 1 || $flight['seats_available'] < 0 || $flight['seats_available'] > $flight['seats_total']) {
        $errors[] = 'Số ghế không hợp lệ.';
    }
    if (!in_array($flight['status'], ['scheduled', 'delayed', 'cancelled'], true)) {
        $flight['status'] = 'scheduled';
    }

    $departureDb = str_replace('T', ' ', $flight['departure_time']);
    $arrivalDb = str_replace('T', ' ', $flight['arrival_time']);
    if (strlen($departureDb) === 16) {
        $departureDb .= ':00';
    }
    if (strlen($arrivalDb) === 16) {
        $arrivalDb .= ':00';
    }
    if ($departureDb >= $arrivalDb) {
        $errors[] = 'Giờ hạ cánh phải sau giờ khởi hành.';
    }

    if (!$errors) {
        if ($flightId > 0) {
            $stmt = $pdo->prepare(
                'UPDATE flights
                 SET flight_no = ?, airline = ?, origin_id = ?, destination_id = ?, departure_time = ?, arrival_time = ?, price = ?, seats_total = ?, seats_available = ?, status = ?
                 WHERE id = ?'
            );
            $stmt->execute([
                $flight['flight_no'], $flight['airline'], $flight['origin_id'], $flight['destination_id'],
                $departureDb, $arrivalDb, $flight['price'], $flight['seats_total'], $flight['seats_available'], $flight['status'], $flightId,
            ]);
            $_SESSION['flash'] = 'Đã cập nhật chuyến bay.';
        } else {
            $stmt = $pdo->prepare(
                'INSERT INTO flights (flight_no, airline, origin_id, destination_id, departure_time, arrival_time, price, seats_total, seats_available, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $flight['flight_no'], $flight['airline'], $flight['origin_id'], $flight['destination_id'],
                $departureDb, $arrivalDb, $flight['price'], $flight['seats_total'], $flight['seats_total'], $flight['status'],
            ]);
            $_SESSION['flash'] = 'Đã thêm chuyến bay mới.';
        }
        redirect(url('/admin/flights.php'));
    }
}

function datetime_local_value(?string $value): string
{
    if (!$value) {
        return '';
    }
    return date('Y-m-d\TH:i', strtotime($value));
}

render_header($flightId > 0 ? 'Sửa chuyến bay' : 'Thêm chuyến bay');
?>

<section class="section-title admin-title">
    <h1><?= $flightId > 0 ? 'Sửa chuyến bay' : 'Thêm chuyến bay' ?></h1>
    <a class="btn" href="<?= e(url('/admin/flights.php')) ?>">Quay lại</a>
</section>

<?php if ($errors): ?>
    <div class="alert danger">
        <?php foreach ($errors as $error): ?><div><?= e($error) ?></div><?php endforeach; ?>
    </div>
<?php endif; ?>

<section class="card">
    <form method="post" class="stack-form">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= e($flightId) ?>">

        <div class="grid-form three">
            <label>Mã chuyến
                <input name="flight_no" value="<?= e($flight['flight_no']) ?>" placeholder="VN123" required>
            </label>
            <label>Hãng bay
                <input name="airline" value="<?= e($flight['airline']) ?>" placeholder="Vietnam Airlines" required>
            </label>
            <label>Trạng thái
                <select name="status">
                    <option value="scheduled" <?= selected($flight['status'], 'scheduled') ?>>scheduled</option>
                    <option value="delayed" <?= selected($flight['status'], 'delayed') ?>>delayed</option>
                    <option value="cancelled" <?= selected($flight['status'], 'cancelled') ?>>cancelled</option>
                </select>
            </label>
        </div>

        <div class="grid-form two">
            <label>Điểm đi
                <select name="origin_id" required>
                    <option value="">-- Chọn --</option>
                    <?php foreach ($airports as $airport): ?>
                        <option value="<?= e($airport['id']) ?>" <?= selected($flight['origin_id'], $airport['id']) ?>><?= e($airport['city'] . ' (' . $airport['code'] . ')') ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Điểm đến
                <select name="destination_id" required>
                    <option value="">-- Chọn --</option>
                    <?php foreach ($airports as $airport): ?>
                        <option value="<?= e($airport['id']) ?>" <?= selected($flight['destination_id'], $airport['id']) ?>><?= e($airport['city'] . ' (' . $airport['code'] . ')') ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
        </div>

        <div class="grid-form two">
            <label>Giờ khởi hành
                <input type="datetime-local" name="departure_time" value="<?= e(datetime_local_value($flight['departure_time'])) ?>" required>
            </label>
            <label>Giờ hạ cánh
                <input type="datetime-local" name="arrival_time" value="<?= e(datetime_local_value($flight['arrival_time'])) ?>" required>
            </label>
        </div>

        <div class="grid-form three">
            <label>Giá vé
                <input type="number" min="1000" step="1000" name="price" value="<?= e($flight['price']) ?>" required>
            </label>
            <label>Tổng số ghế
                <input type="number" min="1" name="seats_total" value="<?= e($flight['seats_total']) ?>" required>
            </label>
            <label>Ghế còn
                <input type="number" min="0" name="seats_available" value="<?= e($flight['seats_available']) ?>" required>
            </label>
        </div>

        <button class="btn primary" type="submit">Lưu chuyến bay</button>
    </form>
</section>

<?php render_footer(); ?>

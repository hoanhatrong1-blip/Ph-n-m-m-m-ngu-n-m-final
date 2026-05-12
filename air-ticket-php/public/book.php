<?php

require_once __DIR__ . '/../app/db.php';
require_once __DIR__ . '/../app/layout.php';

$flightId = (int) ($_GET['flight_id'] ?? $_POST['flight_id'] ?? 0);
$errors = [];

function find_flight(int $flightId): ?array
{
    $stmt = db()->prepare(
        "SELECT f.*, o.code AS origin_code, o.city AS origin_city, d.code AS destination_code, d.city AS destination_city
         FROM flights f
         JOIN airports o ON o.id = f.origin_id
         JOIN airports d ON d.id = f.destination_id
         WHERE f.id = ? LIMIT 1"
    );
    $stmt->execute([$flightId]);
    $flight = $stmt->fetch();
    return $flight ?: null;
}

$flight = find_flight($flightId);

if (!$flight) {
    http_response_code(404);
    render_header('Không tìm thấy chuyến bay');
    echo '<div class="alert danger">Không tìm thấy chuyến bay.</div>';
    render_footer();
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $customerName = trim($_POST['customer_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $passengerCount = (int) ($_POST['passenger_count'] ?? 1);

    if ($customerName === '') {
        $errors[] = 'Vui lòng nhập họ tên người đặt.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Email không hợp lệ.';
    }
    if ($phone === '') {
        $errors[] = 'Vui lòng nhập số điện thoại.';
    }
    if ($passengerCount < 1 || $passengerCount > 5) {
        $errors[] = 'Số hành khách phải từ 1 đến 5.';
    }

    $passengers = [];
    for ($i = 0; $i < $passengerCount; $i++) {
        $name = trim($_POST['passenger_name'][$i] ?? '');
        $gender = $_POST['gender'][$i] ?? 'other';
        $dob = $_POST['dob'][$i] ?? null;
        $idNumber = trim($_POST['id_number'][$i] ?? '');

        if ($name === '') {
            $errors[] = 'Vui lòng nhập tên hành khách số ' . ($i + 1) . '.';
        }
        if (!in_array($gender, ['male', 'female', 'other'], true)) {
            $gender = 'other';
        }
        $passengers[] = compact('name', 'gender', 'dob', 'idNumber');
    }

    if (!$errors) {
        $pdo = db();
        try {
            $pdo->beginTransaction();

            $lockStmt = $pdo->prepare("SELECT * FROM flights WHERE id = ? AND status = 'scheduled' FOR UPDATE");
            $lockStmt->execute([$flightId]);
            $lockedFlight = $lockStmt->fetch();

            if (!$lockedFlight) {
                throw new RuntimeException('Chuyến bay không còn mở bán.');
            }
            if ((int) $lockedFlight['seats_available'] < $passengerCount) {
                throw new RuntimeException('Không đủ ghế trống cho số hành khách đã chọn.');
            }

            $code = booking_code();
            $totalAmount = (float) $lockedFlight['price'] * $passengerCount;

            $bookingStmt = $pdo->prepare(
                'INSERT INTO bookings (booking_code, flight_id, customer_name, email, phone, passenger_count, total_amount, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $bookingStmt->execute([$code, $flightId, $customerName, $email, $phone, $passengerCount, $totalAmount, 'pending']);
            $bookingId = (int) $pdo->lastInsertId();

            $passengerStmt = $pdo->prepare(
                'INSERT INTO booking_passengers (booking_id, full_name, gender, dob, id_number) VALUES (?, ?, ?, ?, ?)'
            );
            foreach ($passengers as $passenger) {
                $passengerStmt->execute([
                    $bookingId,
                    $passenger['name'],
                    $passenger['gender'],
                    $passenger['dob'] ?: null,
                    $passenger['idNumber'],
                ]);
            }

            $updateStmt = $pdo->prepare('UPDATE flights SET seats_available = seats_available - ? WHERE id = ?');
            $updateStmt->execute([$passengerCount, $flightId]);

            $pdo->commit();
            redirect(url('/booking_success.php?code=' . urlencode($code)));
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = $exception->getMessage();
        }
    }
}

render_header('Đặt vé');
?>

<section class="card booking-summary">
    <h1>Đặt vé chuyến <?= e($flight['flight_no']) ?></h1>
    <div class="route big">
        <div><b><?= e($flight['origin_code']) ?></b><small><?= e($flight['origin_city']) ?></small></div>
        <span>→</span>
        <div><b><?= e($flight['destination_code']) ?></b><small><?= e($flight['destination_city']) ?></small></div>
    </div>
    <p><b>Hãng:</b> <?= e($flight['airline']) ?> | <b>Khởi hành:</b> <?= e(date('d/m/Y H:i', strtotime($flight['departure_time']))) ?></p>
    <p><b>Giá/vé:</b> <?= e(format_money($flight['price'])) ?> | <b>Ghế còn:</b> <?= e($flight['seats_available']) ?></p>
</section>

<?php if ($errors): ?>
    <div class="alert danger">
        <?php foreach ($errors as $error): ?>
            <div><?= e($error) ?></div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<section class="card">
    <h2>Thông tin người đặt và hành khách</h2>
    <form method="post" class="stack-form">
        <?= csrf_field() ?>
        <input type="hidden" name="flight_id" value="<?= e($flight['id']) ?>">

        <div class="grid-form three">
            <label>Họ tên người đặt
                <input name="customer_name" value="<?= e($_POST['customer_name'] ?? '') ?>" required>
            </label>
            <label>Email
                <input type="email" name="email" value="<?= e($_POST['email'] ?? '') ?>" required>
            </label>
            <label>Số điện thoại
                <input name="phone" value="<?= e($_POST['phone'] ?? '') ?>" required>
            </label>
        </div>

        <label class="small-field">Số hành khách
            <select name="passenger_count">
                <?php for ($i = 1; $i <= 5; $i++): ?>
                    <option value="<?= $i ?>" <?= selected($_POST['passenger_count'] ?? 1, $i) ?>><?= $i ?></option>
                <?php endfor; ?>
            </select>
            <small>Nhập thông tin từ hành khách số 1 đến đúng số lượng đã chọn.</small>
        </label>

        <?php for ($i = 0; $i < 5; $i++): ?>
            <fieldset>
                <legend>Hành khách <?= $i + 1 ?></legend>
                <div class="grid-form four">
                    <label>Họ tên
                        <input name="passenger_name[]" value="<?= e($_POST['passenger_name'][$i] ?? '') ?>">
                    </label>
                    <label>Giới tính
                        <select name="gender[]">
                            <option value="male" <?= selected($_POST['gender'][$i] ?? '', 'male') ?>>Nam</option>
                            <option value="female" <?= selected($_POST['gender'][$i] ?? '', 'female') ?>>Nữ</option>
                            <option value="other" <?= selected($_POST['gender'][$i] ?? 'other', 'other') ?>>Khác</option>
                        </select>
                    </label>
                    <label>Ngày sinh
                        <input type="date" name="dob[]" value="<?= e($_POST['dob'][$i] ?? '') ?>">
                    </label>
                    <label>CCCD/Hộ chiếu
                        <input name="id_number[]" value="<?= e($_POST['id_number'][$i] ?? '') ?>">
                    </label>
                </div>
            </fieldset>
        <?php endfor; ?>

        <button class="btn primary" type="submit">Xác nhận đặt vé</button>
    </form>
</section>

<?php render_footer(); ?>

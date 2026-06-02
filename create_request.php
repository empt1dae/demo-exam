<?php
session_start();
require __DIR__ . '/config/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

if ((string)($_SESSION['role'] ?? 'user') !== 'user') {
    header('Location: admin.php');
    exit;
}

function parse_ru_date_to_mysql($ru)
{
    $ru = trim((string)$ru);
    if (!preg_match('/^(\d{2})\.(\d{2})\.(\d{4})$/', $ru, $m)) {
        return null;
    }
    $d = (int)$m[1];
    $mo = (int)$m[2];
    $y = (int)$m[3];
    if (!checkdate($mo, $d, $y)) {
        return null;
    }
    return sprintf('%04d-%02d-%02d', $y, $mo, $d);
}

$errors = [];
$values = [
    'room' => 'аудитория',
    'event_date' => '',
    'start_time' => '',
    'payment_method' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $room = trim((string)($_POST['room'] ?? ''));
    $event_date_ru = trim((string)($_POST['event_date'] ?? ''));
    $start_time = trim((string)($_POST['start_time'] ?? ''));
    $payment_method = trim((string)($_POST['payment_method'] ?? ''));

    $values['room'] = $room;
    $values['event_date'] = $event_date_ru;
    $values['start_time'] = $start_time;
    $values['payment_method'] = $payment_method;

    $allowed_rooms = ['аудитория', 'коворкинг', 'кинозал'];
    if (!in_array($room, $allowed_rooms, true)) {
        $errors[] = 'Выберите корректное помещение.';
    }

    $event_date = parse_ru_date_to_mysql($event_date_ru);
    if ($event_date === null) {
        $errors[] = 'Дата должна быть в формате ДД.ММ.ГГГГ и быть корректной.';
    }

    if (!preg_match('/^\d{2}:\d{2}$/', $start_time)) {
        $errors[] = 'Время начала должно быть в формате ЧЧ:ММ.';
    } else {
        [$hh, $mm] = array_map('intval', explode(':', $start_time, 2));
        if ($hh < 0 || $hh > 23 || $mm < 0 || $mm > 59) {
            $errors[] = 'Укажите корректное время начала.';
        }
    }

    if ($payment_method === '') {
        $errors[] = 'Укажите способ оплаты.';
    } elseif (mb_strlen($payment_method) > 60) {
        $errors[] = 'Слишком длинное название способа оплаты (макс. 60 символов).';
    }

    if (!$errors) {
        $user_id = (int)$_SESSION['user_id'];
        $status = 'Новая';

        $stmt = $pdo->prepare('INSERT INTO requests (user_id, room, event_date, start_time, payment_method, status) VALUES (:uid, :room, :dt, :tm, :pm, :st)');
        $stmt->execute([
            'uid' => $user_id,
            'room' => $room,
            'dt' => $event_date,
            'tm' => $start_time . ':00',
            'pm' => $payment_method,
            'st' => $status,
        ]);

        header('Location: index.php?created=1');
        exit;
    }
}
?>
<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Новая заявка — Конференции.РФ</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark brand-gradient">
    <div class="container">
        <a class="navbar-brand fw-bold" href="index.php">Конференции.РФ</a>
        <div class="ms-auto d-flex gap-2">
            <a class="btn btn-light btn-sm" href="index.php">Кабинет</a>
            <a class="btn btn-outline-light btn-sm" href="logout.php">Выйти</a>
        </div>
    </div>
</nav>

<main class="container py-4">
    <div class="row justify-content-center">
        <div class="col-12 col-lg-7">
            <div class="card">
                <div class="card-body p-4">
                    <h1 class="h4 mb-3">Создание заявки</h1>

                    <?php if ($errors): ?>
                        <div class="alert alert-danger">
                            <ul class="mb-0">
                                <?php foreach ($errors as $e): ?>
                                    <li><?= h($e) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <form method="post" novalidate>
                        <div class="mb-3">
                            <label class="form-label">Помещение</label>
                            <select name="room" class="form-select" required>
                                <?php
                                $rooms = ['аудитория' => 'Аудитория', 'коворкинг' => 'Коворкинг', 'кинозал' => 'Кинозал'];
                                foreach ($rooms as $val => $label):
                                    $sel = ($values['room'] === $val) ? 'selected' : '';
                                    ?>
                                    <option value="<?= h($val) ?>" <?= $sel ?>><?= h($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Дата (ДД.ММ.ГГГГ)</label>
                            <input type="text" name="event_date" class="form-control" placeholder="например 15.06.2026"
                                   value="<?= h($values['event_date']) ?>" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Время начала (ЧЧ:ММ)</label>
                            <input type="text" name="start_time" class="form-control" placeholder="например 10:30"
                                   value="<?= h($values['start_time']) ?>" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Способ оплаты</label>
                            <input type="text" name="payment_method" class="form-control" placeholder="Карта / Наличные / Счёт"
                                   value="<?= h($values['payment_method']) ?>" required>
                        </div>

                        <button class="btn btn-primary" type="submit">Сохранить заявку</button>
                        <a class="btn btn-outline-secondary" href="index.php">Отмена</a>
                    </form>
                </div>
            </div>
        </div>
    </div>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>


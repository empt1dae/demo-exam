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

$user_id = (int)$_SESSION['user_id'];
$flash = [
    'created' => isset($_GET['created']) && $_GET['created'] == '1',
    'reviewed' => isset($_GET['reviewed']) && $_GET['reviewed'] == '1',
];

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_review') {
    $request_id = (int)($_POST['request_id'] ?? 0);
    $rating = (int)($_POST['rating'] ?? 0);
    $comment = trim((string)($_POST['comment'] ?? ''));

    if ($request_id <= 0) {
        $errors[] = 'Некорректная заявка.';
    }
    if ($rating < 1 || $rating > 5) {
        $errors[] = 'Оценка должна быть от 1 до 5.';
    }
    if ($comment === '') {
        $errors[] = 'Введите текст отзыва.';
    } elseif (mb_strlen($comment) > 800) {
        $errors[] = 'Отзыв слишком длинный (макс. 800 символов).';
    }

    if (!$errors) {
        $stmt = $pdo->prepare('SELECT id, status FROM requests WHERE id = :id AND user_id = :uid LIMIT 1');
        $stmt->execute(['id' => $request_id, 'uid' => $user_id]);
        $req = $stmt->fetch();

        if (!$req) {
            $errors[] = 'Заявка не найдена.';
        } elseif ($req['status'] !== 'Мероприятие завершено') {
            $errors[] = 'Оставить отзыв можно только после завершения мероприятия.';
        } else {
            $stmt = $pdo->prepare('SELECT id FROM reviews WHERE request_id = :rid LIMIT 1');
            $stmt->execute(['rid' => $request_id]);
            $exists = $stmt->fetch();

            if ($exists) {
                $errors[] = 'Отзыв по этой заявке уже оставлен.';
            } else {
                $stmt = $pdo->prepare('INSERT INTO reviews (request_id, user_id, rating, comment) VALUES (:rid, :uid, :rating, :comment)');
                $stmt->execute([
                    'rid' => $request_id,
                    'uid' => $user_id,
                    'rating' => $rating,
                    'comment' => $comment,
                ]);

                header('Location: index.php?reviewed=1');
                exit;
            }
        }
    }
}

// Заявки пользователя
$stmt = $pdo->prepare('SELECT id, room, event_date, start_time, payment_method, status, created_at FROM requests WHERE user_id = :uid ORDER BY id DESC');
$stmt->execute(['uid' => $user_id]);
$requests = $stmt->fetchAll();

// Отзывы пользователя (для быстрого отображения)
$stmt = $pdo->prepare('SELECT request_id, rating, comment, created_at FROM reviews WHERE user_id = :uid');
$stmt->execute(['uid' => $user_id]);
$reviews_raw = $stmt->fetchAll();

$reviews = [];
foreach ($reviews_raw as $r) {
    $reviews[(int)$r['request_id']] = $r;
}

function badge_class_for_status($status)
{
    if ($status === 'Новая') return 'bg-secondary';
    if ($status === 'Мероприятие назначено') return 'bg-primary';
    if ($status === 'Мероприятие завершено') return 'bg-success';
    return 'bg-dark';
}

function fmt_date_ru($ymd)
{
    if (!$ymd) return '';
    $ts = strtotime($ymd);
    if (!$ts) return $ymd;
    return date('d.m.Y', $ts);
}
?>
<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Кабинет — Конференции.РФ</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark brand-gradient">
    <div class="container">
        <a class="navbar-brand fw-bold" href="index.php">Конференции.РФ</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#nav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="nav">
            <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-2">
                <li class="nav-item"><span class="nav-link">Здравствуйте, <?= h($_SESSION['user_fullname'] ?? $_SESSION['user_login']) ?></span></li>
                <li class="nav-item"><a class="btn btn-light btn-sm" href="create_request.php">+ Новая заявка</a></li>
                <li class="nav-item"><a class="btn btn-outline-light btn-sm" href="logout.php">Выйти</a></li>
            </ul>
        </div>
    </div>
</nav>

<main class="container py-4">
    <?php if ($flash['created']): ?>
        <div class="alert alert-success">Заявка успешно создана.</div>
    <?php endif; ?>
    <?php if ($flash['reviewed']): ?>
        <div class="alert alert-success">Спасибо! Отзыв сохранён.</div>
    <?php endif; ?>
    <?php if ($errors): ?>
        <div class="alert alert-danger">
            <div class="fw-semibold mb-1">Ошибка:</div>
            <ul class="mb-0">
                <?php foreach ($errors as $e): ?>
                    <li><?= h($e) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <div id="homeCarousel" class="carousel slide mb-4" data-bs-ride="carousel" data-bs-interval="3000">
        <div class="carousel-indicators">
            <button type="button" data-bs-target="#homeCarousel" data-bs-slide-to="0" class="active" aria-current="true"></button>
            <button type="button" data-bs-target="#homeCarousel" data-bs-slide-to="1"></button>
            <button type="button" data-bs-target="#homeCarousel" data-bs-slide-to="2"></button>
            <button type="button" data-bs-target="#homeCarousel" data-bs-slide-to="3"></button>
        </div>
        <div class="carousel-inner rounded-4 overflow-hidden">
            <div class="carousel-item active">
                <img src="img/image01.webp" class="d-block w-100" alt="Слайд 1">
            </div>
            <div class="carousel-item">
                <img src="img/image03.png" class="d-block w-100" alt="Слайд 2">
            </div>
            <div class="carousel-item">
                <img src="img/image02.jpg" class="d-block w-100" alt="Слайд 3">
            </div>
            <div class="carousel-item">
                <img src="img/image01.webp" class="d-block w-100" alt="Слайд 4">
            </div>
        </div>
        <button class="carousel-control-prev" type="button" data-bs-target="#homeCarousel" data-bs-slide="prev">
            <span class="carousel-control-prev-icon" aria-hidden="true"></span>
            <span class="visually-hidden">Назад</span>
        </button>
        <button class="carousel-control-next" type="button" data-bs-target="#homeCarousel" data-bs-slide="next">
            <span class="carousel-control-next-icon" aria-hidden="true"></span>
            <span class="visually-hidden">Вперёд</span>
        </button>
    </div>

    <div class="card">
        <div class="card-body p-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <h2 class="h5 mb-0">Мои заявки</h2>
                <a class="btn btn-primary btn-sm" href="create_request.php">Создать заявку</a>
            </div>

            <?php if (!$requests): ?>
                <div class="text-muted">Пока заявок нет. Нажмите «Создать заявку».</div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead>
                        <tr>
                            <th>#</th>
                            <th>Помещение</th>
                            <th>Дата</th>
                            <th>Время</th>
                            <th>Оплата</th>
                            <th>Статус</th>
                            <th style="width: 360px;">Отзыв</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($requests as $r): ?>
                            <?php
                            $rid = (int)$r['id'];
                            $status = (string)$r['status'];
                            $hasReview = isset($reviews[$rid]);
                            ?>
                            <tr>
                                <td class="fw-semibold"><?= $rid ?></td>
                                <td><?= h($r['room']) ?></td>
                                <td><?= h(fmt_date_ru($r['event_date'])) ?></td>
                                <td><?= h(substr((string)$r['start_time'], 0, 5)) ?></td>
                                <td><?= h($r['payment_method']) ?></td>
                                <td>
                                    <span class="badge badge-status <?= h(badge_class_for_status($status)) ?>">
                                        <?= h($status) ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($status !== 'Мероприятие завершено'): ?>
                                        <span class="text-muted">Доступно после статуса «Мероприятие завершено».</span>
                                    <?php elseif ($hasReview): ?>
                                        <div class="small">
                                            <div class="fw-semibold">Оценка: <?= (int)$reviews[$rid]['rating'] ?>/5</div>
                                            <div class="text-muted"><?= h($reviews[$rid]['comment']) ?></div>
                                        </div>
                                    <?php else: ?>
                                        <form method="post" class="row g-2">
                                            <input type="hidden" name="action" value="add_review">
                                            <input type="hidden" name="request_id" value="<?= $rid ?>">
                                            <div class="col-12 col-md-3">
                                                <select name="rating" class="form-select form-select-sm" required>
                                                    <option value="">Оценка</option>
                                                    <?php for ($i = 5; $i >= 1; $i--): ?>
                                                        <option value="<?= $i ?>"><?= $i ?></option>
                                                    <?php endfor; ?>
                                                </select>
                                            </div>
                                            <div class="col-12 col-md-6">
                                                <input type="text" name="comment" class="form-control form-control-sm" placeholder="Ваш отзыв" required>
                                            </div>
                                            <div class="col-12 col-md-3 d-grid">
                                                <button class="btn btn-success btn-sm" type="submit">Отправить</button>
                                            </div>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>


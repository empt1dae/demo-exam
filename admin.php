<?php
session_start();
require __DIR__ . '/config/db.php';

$errors = [];
$is_admin = isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
if (!$is_admin) {
    header('Location: login.php');
    exit;
}

// Обновление статуса
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_status') {
    $request_id = (int)($_POST['request_id'] ?? 0);
    $status = trim((string)($_POST['status'] ?? ''));

    $allowed = ['Новая', 'Мероприятие назначено', 'Мероприятие завершено'];
    if ($request_id <= 0) {
        $errors[] = 'Некорректная заявка.';
    } elseif (!in_array($status, $allowed, true)) {
        $errors[] = 'Некорректный статус.';
    } else {
        $stmt = $pdo->prepare('UPDATE requests SET status = :st WHERE id = :id');
        $stmt->execute(['st' => $status, 'id' => $request_id]);

        header('Location: admin.php?updated=1');
        exit;
    }
}

$updated = $is_admin && isset($_GET['updated']) && $_GET['updated'] == '1';

// Фильтры/сортировка/пагинация (минимум, но удобно)
$q = trim((string)($_GET['q'] ?? ''));
$statusFilter = trim((string)($_GET['status'] ?? ''));
$sort = (string)($_GET['sort'] ?? 'id');
$dir = strtolower((string)($_GET['dir'] ?? 'desc')) === 'asc' ? 'asc' : 'desc';
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 10;
$offset = ($page - 1) * $perPage;

$allowedSort = [
    'id' => 'r.id',
    'date' => 'r.event_date',
    'status' => 'r.status',
    'user' => 'u.login',
];
$orderBy = $allowedSort[$sort] ?? 'r.id';

$where = [];
$params = [];
if ($q !== '') {
    $where[] = '(u.login LIKE :q OR u.fullname LIKE :q OR u.email LIKE :q)';
    $params['q'] = '%' . $q . '%';
}
if ($statusFilter !== '' && in_array($statusFilter, ['Новая','Мероприятие назначено','Мероприятие завершено'], true)) {
    $where[] = 'r.status = :st';
    $params['st'] = $statusFilter;
}
$whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

$countStmt = $pdo->prepare("SELECT COUNT(*) AS c FROM requests r JOIN users u ON u.id = r.user_id {$whereSql}");
$countStmt->execute($params);
$total = (int)($countStmt->fetch()['c'] ?? 0);
$pages = max(1, (int)ceil($total / $perPage));
if ($page > $pages) { $page = $pages; $offset = ($page - 1) * $perPage; }

$sql = "
    SELECT
        r.id,
        r.room,
        r.event_date,
        r.start_time,
        r.payment_method,
        r.status,
        r.created_at,
        u.login AS user_login,
        u.fullname AS user_fullname,
        u.phone AS user_phone,
        u.email AS user_email
    FROM requests r
    JOIN users u ON u.id = r.user_id
    {$whereSql}
    ORDER BY {$orderBy} {$dir}
    LIMIT {$perPage} OFFSET {$offset}
";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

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
    <title>Админ — Конференции.РФ</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark brand-gradient">
    <div class="container">
        <a class="navbar-brand fw-bold" href="admin.php">Конференции.РФ</a>
        <div class="ms-auto d-flex gap-2">
            <a class="btn btn-outline-light btn-sm" href="logout.php">Выйти</a>
        </div>
    </div>
</nav>

<main class="container py-4">
    <?php if ($errors): ?>
        <div class="alert alert-danger">
            <ul class="mb-0">
                <?php foreach ($errors as $e): ?>
                    <li><?= h($e) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

        <?php if ($updated): ?>
            <div class="alert alert-success">Статус обновлён.</div>
        <?php endif; ?>

        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <h1 class="h4 mb-0">Все заявки</h1>
            <div class="small text-muted">Админ: <?= h($_SESSION['user_login'] ?? 'Admin') ?></div>
        </div>

        <div class="card mb-3">
            <div class="card-body p-3">
                <form method="get" class="row g-2 align-items-end">
                    <div class="col-12 col-md-5">
                        <label class="form-label mb-1">Поиск (логин/ФИО/email)</label>
                        <input type="text" name="q" class="form-control" value="<?= h($q) ?>" placeholder="например ivan06">
                    </div>
                    <div class="col-12 col-md-4">
                        <label class="form-label mb-1">Фильтр по статусу</label>
                        <select name="status" class="form-select">
                            <option value="">Все</option>
                            <?php foreach (['Новая','Мероприятие назначено','Мероприятие завершено'] as $st): ?>
                                <option value="<?= h($st) ?>" <?= $statusFilter === $st ? 'selected' : '' ?>><?= h($st) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12 col-md-3 d-grid">
                        <button class="btn btn-primary" type="submit">Применить</button>
                    </div>
                    <input type="hidden" name="sort" value="<?= h($sort) ?>">
                    <input type="hidden" name="dir" value="<?= h($dir) ?>">
                </form>
                <div class="small text-muted mt-2">Найдено: <?= (int)$total ?> • Стр.: <?= (int)$page ?>/<?= (int)$pages ?></div>
            </div>
        </div>

        <div class="card">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                        <tr>
                            <th class="ps-3">#</th>
                            <th>Пользователь</th>
                            <th>Помещение</th>
                            <th>Дата</th>
                            <th>Время</th>
                            <th>Оплата</th>
                            <th>Статус</th>
                            <th class="text-end pe-3">Действие</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php if (!$rows): ?>
                            <tr>
                                <td colspan="7" class="p-4 text-muted">Заявок пока нет.</td>
                            </tr>
                        <?php else: ?>
                            <?php
                            $statuses = ['Новая', 'Мероприятие назначено', 'Мероприятие завершено'];
                            foreach ($rows as $r):
                                $rid = (int)$r['id'];
                                ?>
                                <tr>
                                    <td class="ps-3 fw-semibold"><?= $rid ?></td>
                                    <td>
                                        <div class="fw-semibold"><?= h($r['user_fullname']) ?> <span class="text-muted">(@<?= h($r['user_login']) ?>)</span></div>
                                        <div class="small text-muted"><?= h($r['user_phone']) ?> • <?= h($r['user_email']) ?></div>
                                    </td>
                                    <td><?= h($r['room']) ?></td>
                                    <td><?= h(fmt_date_ru($r['event_date'])) ?></td>
                                    <td><?= h(substr((string)$r['start_time'], 0, 5)) ?></td>
                                    <td><?= h($r['payment_method']) ?></td>
                                    <td>
                                        <span class="badge bg-dark"><?= h($r['status']) ?></span>
                                    </td>
                                    <td class="text-end pe-3">
                                        <form method="post" class="d-inline-flex gap-2 align-items-center">
                                            <input type="hidden" name="action" value="update_status">
                                            <input type="hidden" name="request_id" value="<?= $rid ?>">
                                            <select name="status" class="form-select form-select-sm" style="width: 230px" required>
                                                <?php foreach ($statuses as $st): ?>
                                                    <option value="<?= h($st) ?>" <?= ($r['status'] === $st) ? 'selected' : '' ?>>
                                                        <?= h($st) ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                            <button class="btn btn-primary btn-sm" type="submit">Сохранить</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <?php
        // Пагинация (простая)
        $base = [
            'q' => $q,
            'status' => $statusFilter,
            'sort' => $sort,
            'dir' => $dir,
        ];
        $qs = function(array $extra) use ($base) {
            return http_build_query(array_merge($base, $extra));
        };
        ?>
        <nav class="mt-3">
            <ul class="pagination justify-content-center flex-wrap">
                <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                    <a class="page-link" href="admin.php?<?= h($qs(['page' => max(1, $page - 1)])) ?>">Назад</a>
                </li>
                <?php
                $start = max(1, $page - 2);
                $end = min($pages, $page + 2);
                for ($p = $start; $p <= $end; $p++):
                    ?>
                    <li class="page-item <?= $p === $page ? 'active' : '' ?>">
                        <a class="page-link" href="admin.php?<?= h($qs(['page' => $p])) ?>"><?= (int)$p ?></a>
                    </li>
                <?php endfor; ?>
                <li class="page-item <?= $page >= $pages ? 'disabled' : '' ?>">
                    <a class="page-link" href="admin.php?<?= h($qs(['page' => min($pages, $page + 1)])) ?>">Вперёд</a>
                </li>
            </ul>
        </nav>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>


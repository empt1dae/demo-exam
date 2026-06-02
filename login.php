<?php
session_start();
require __DIR__ . '/config/db.php';

if (isset($_SESSION['user_id'])) {
    // Редирект по роли
    $role = (string)($_SESSION['role'] ?? 'user');
    header('Location: ' . ($role === 'admin' ? 'admin.php' : 'index.php'));
    exit;
}

$errors = [];
$fieldErrors = [];
$login = '';
$registered = isset($_GET['registered']) && $_GET['registered'] == '1';
// Админ-учётка по заданию
$ADMIN_LOGIN = 'Admin26';
$ADMIN_PASS = 'Demo20';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = trim((string)($_POST['login'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    if ($login === '' || $password === '') {
        if ($login === '') $fieldErrors['login'] = 'Введите логин.';
        if ($password === '') $fieldErrors['password'] = 'Введите пароль.';
    }

    if ($fieldErrors === []) {
        // 1) Вход администратора (жёстко заданные данные)
        if ($login === $ADMIN_LOGIN && $password === $ADMIN_PASS) {
            $_SESSION['user_id'] = 0;
            $_SESSION['user_login'] = $ADMIN_LOGIN;
            $_SESSION['user_fullname'] = 'Администратор';
            $_SESSION['role'] = 'admin';
            header('Location: admin.php');
            exit;
        }

        // 2) Вход обычного пользователя из БД
        $stmt = $pdo->prepare('SELECT id, login, password_hash, fullname, role FROM users WHERE login = :login LIMIT 1');
        $stmt->execute(['login' => $login]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, (string)$user['password_hash'])) {
            $errors[] = 'Неверный логин или пароль.';
        } else {
            $_SESSION['user_id'] = (int)$user['id'];
            $_SESSION['user_login'] = (string)$user['login'];
            $_SESSION['user_fullname'] = (string)$user['fullname'];
            $_SESSION['role'] = (string)($user['role'] ?? 'user');
            header('Location: ' . (($_SESSION['role'] === 'admin') ? 'admin.php' : 'index.php'));
            exit;
        }
    }
}
?>
<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Вход — Конференции.РФ</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark brand-gradient">
    <div class="container">
        <a class="navbar-brand fw-bold" href="login.php">Конференции.РФ</a>
        <div class="ms-auto d-flex gap-2">
            <a class="btn btn-light btn-sm" href="register.php">Регистрация</a>
        </div>
    </div>
</nav>

<main class="container py-4">
    <div class="row justify-content-center">
        <div class="col-12 col-md-7 col-lg-5">
            <div class="card">
                <div class="card-body p-4">
                    <h1 class="h4 mb-3">Вход</h1>

                    <?php if ($registered): ?>
                        <div class="alert alert-success">Регистрация прошла успешно. Теперь войдите.</div>
                    <?php endif; ?>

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
                            <label class="form-label">Логин</label>
                            <input type="text" name="login" class="form-control<?= isset($fieldErrors['login']) ? ' is-invalid' : '' ?>" value="<?= h($login) ?>" required>
                            <?php if (isset($fieldErrors['login'])): ?>
                                <div class="invalid-feedback d-block"><?= h($fieldErrors['login']) ?></div>
                            <?php endif; ?>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Пароль</label>
                            <input type="password" name="password" class="form-control<?= isset($fieldErrors['password']) ? ' is-invalid' : '' ?>" required>
                            <?php if (isset($fieldErrors['password'])): ?>
                                <div class="invalid-feedback d-block"><?= h($fieldErrors['password']) ?></div>
                            <?php endif; ?>
                        </div>
                        <button class="btn btn-primary w-100" type="submit">Войти</button>
                    </form>

                    <div class="text-center mt-3">
                        Нет аккаунта? <a href="register.php">Зарегистрироваться</a>
                    </div>
                </div>
            </div>
            <div class="text-center small text-muted mt-3">
                Подсказка: админ вход — <span class="fw-semibold">Admin26</span> / <span class="fw-semibold">Demo20</span>
            </div>
        </div>
    </div>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>


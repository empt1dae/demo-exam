<?php
session_start();
require __DIR__ . '/config/db.php';

if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$errors = [];
$fieldErrors = [];
$values = [
    'login' => '',
    'fullname' => '',
    'phone' => '',
    'email' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = trim((string)($_POST['login'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $fullname = trim((string)($_POST['fullname'] ?? ''));
    $phone = trim((string)($_POST['phone'] ?? ''));
    $email = trim((string)($_POST['email'] ?? ''));

    $values['login'] = $login;
    $values['fullname'] = $fullname;
    $values['phone'] = $phone;
    $values['email'] = $email;

    if (!preg_match('/^[A-Za-z0-9]{6,}$/', $login)) {
        $fieldErrors['login'] = 'Минимум 6 символов, только латиница и цифры.';
    }
    if (mb_strlen($password) < 8) {
        $fieldErrors['password'] = 'Минимум 8 символов.';
    }
    if ($fullname === '') {
        $fieldErrors['fullname'] = 'Введите ФИО.';
    }
    if ($phone === '') {
        $fieldErrors['phone'] = 'Введите телефон.';
    }
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $fieldErrors['email'] = 'Введите корректный email.';
    }

    if ($fieldErrors === []) {
        $stmt = $pdo->prepare('SELECT id FROM users WHERE login = :login LIMIT 1');
        $stmt->execute(['login' => $login]);
        $exists = $stmt->fetch();
        if ($exists) {
            $fieldErrors['login'] = 'Такой логин уже занят.';
        }
    }

    if ($fieldErrors === []) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare('INSERT INTO users (login, password_hash, fullname, phone, email, role) VALUES (:login, :ph, :fn, :phone, :email, :role)');
        $stmt->execute([
            'login' => $login,
            'ph' => $hash,
            'fn' => $fullname,
            'phone' => $phone,
            'email' => $email,
            'role' => 'user',
        ]);

        header('Location: login.php?registered=1');
        exit;
    }
}
?>
<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Регистрация — Конференции.РФ</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark brand-gradient">
    <div class="container">
        <a class="navbar-brand fw-bold" href="login.php">Конференции.РФ</a>
        <div class="ms-auto">
            <a class="btn btn-outline-light btn-sm" href="login.php">Войти</a>
        </div>
    </div>
</nav>

<main class="container py-4">
    <div class="row justify-content-center">
        <div class="col-12 col-md-8 col-lg-6">
            <div class="card">
                <div class="card-body p-4">
                    <h1 class="h4 mb-3">Регистрация</h1>

                    <?php if ($fieldErrors): ?>
                        <div class="alert alert-danger">
                            <div class="fw-semibold mb-1">Исправьте ошибки:</div>
                            <ul class="mb-0">
                                <?php foreach ($fieldErrors as $e): ?>
                                    <li><?= h($e) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <form method="post" novalidate>
                        <div class="mb-3">
                            <label class="form-label">Логин</label>
                            <input type="text" name="login" class="form-control<?= isset($fieldErrors['login']) ? ' is-invalid' : '' ?>" value="<?= h($values['login']) ?>" required>
                            <div class="form-hint mt-1">Минимум 6 символов, латиница и цифры.</div>
                            <?php if (isset($fieldErrors['login'])): ?>
                                <div class="invalid-feedback d-block"><?= h($fieldErrors['login']) ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Пароль</label>
                            <input type="password" name="password" class="form-control<?= isset($fieldErrors['password']) ? ' is-invalid' : '' ?>" required>
                            <div class="form-hint mt-1">Минимум 8 символов.</div>
                            <?php if (isset($fieldErrors['password'])): ?>
                                <div class="invalid-feedback d-block"><?= h($fieldErrors['password']) ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">ФИО</label>
                            <input type="text" name="fullname" class="form-control<?= isset($fieldErrors['fullname']) ? ' is-invalid' : '' ?>" value="<?= h($values['fullname']) ?>" required>
                            <?php if (isset($fieldErrors['fullname'])): ?>
                                <div class="invalid-feedback d-block"><?= h($fieldErrors['fullname']) ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Телефон</label>
                            <input type="text" name="phone" class="form-control<?= isset($fieldErrors['phone']) ? ' is-invalid' : '' ?>" value="<?= h($values['phone']) ?>" required>
                            <?php if (isset($fieldErrors['phone'])): ?>
                                <div class="invalid-feedback d-block"><?= h($fieldErrors['phone']) ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" class="form-control<?= isset($fieldErrors['email']) ? ' is-invalid' : '' ?>" value="<?= h($values['email']) ?>" required>
                            <?php if (isset($fieldErrors['email'])): ?>
                                <div class="invalid-feedback d-block"><?= h($fieldErrors['email']) ?></div>
                            <?php endif; ?>
                        </div>

                        <button class="btn btn-primary w-100" type="submit">Создать аккаунт</button>
                    </form>

                    <div class="text-center mt-3">
                        Уже есть аккаунт? <a href="login.php">Войти</a>
                    </div>
                </div>
            </div>
            <div class="text-center small text-muted mt-3">
                Учебный проект для XAMPP • mysqli • сессии
            </div>
        </div>
    </div>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>


<?php

require_once __DIR__ . '/includes/bootstrap.php';

require_once __DIR__ . '/config/database.php';

if (isset($_SESSION['user_id'])) {
    header('Location: profile.php');
    exit;
}

$pageTitle = 'Log In | Atlas';
$email = '';
$error = '';

if (empty($_SESSION['login_csrf_token'])) {
    $_SESSION['login_csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim(atlas_input($_POST, 'email'));
    $password = atlas_input($_POST, 'password');
    $submittedToken = atlas_input($_POST, 'csrf_token');

    if (!hash_equals($_SESSION['login_csrf_token'], $submittedToken)) {
        $error = 'Please refresh the page and try again.';
    } elseif ($email === '' || $password === '') {
        $error = 'Enter your email address and password.';
    } else {
        $statement = $pdo->prepare(
            'SELECT id, username, password_hash
             FROM users
             WHERE email = :email
             LIMIT 1'
        );
        $statement->execute(['email' => $email]);
        $user = $statement->fetch(PDO::FETCH_ASSOC);

        if (!$user || !password_verify($password, $user['password_hash'])) {
            $error = 'Incorrect email address or password.';
        } else {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int) $user['id'];
            $_SESSION['username'] = $user['username'];
            unset($_SESSION['login_csrf_token']);

            header('Location: profile.php');
            exit;
        }
    }
}

require_once __DIR__ . '/includes/header.php';

?>

<main
    id="main-content"
    class="auth-page"
>
    <section class="auth-card">
        <div class="auth-heading">
            <p class="eyebrow">Welcome back</p>
            <h1>Log in to Atlas</h1>

            <p>
                Continue sharing and discovering memorable places.
            </p>
        </div>

        <?php if (($_GET['registered'] ?? '') === '1' && $_SERVER['REQUEST_METHOD'] !== 'POST'): ?>
            <p
                class="success-message"
                role="status"
            >
                Your account was created successfully. You can log in now.
            </p>
        <?php endif; ?>

        <?php if ($error !== ''): ?>
            <p
                class="error-message"
                role="alert"
            >
                <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
            </p>
        <?php endif; ?>

        <form
            class="auth-form"
            action="login.php"
            method="POST"
        >
            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars($_SESSION['login_csrf_token'], ENT_QUOTES, 'UTF-8') ?>"
            >

            <div class="form-group">
                <label for="email">Email address</label>

                <input
                    type="email"
                    id="email"
                    name="email"
                    value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>"
                    autocomplete="email"
                    required
                >
            </div>

            <div class="form-group">
                <label for="password">Password</label>

                <input
                    type="password"
                    id="password"
                    name="password"
                    autocomplete="current-password"
                    required
                >
            </div>

            <button
                class="form-button"
                type="submit"
            >
                Log In
            </button>
        </form>

        <p class="auth-switch">
            Don’t have an account?
            <a href="register.php">Create one</a>
        </p>
    </section>
</main>

<?php

require_once __DIR__ . '/includes/footer.php';

?>
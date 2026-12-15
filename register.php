<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/config/database.php';

$pageTitle = 'Create an Account | Atlas';
$errors = [];
$username = '';
$email = '';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim(is_string($_POST['username'] ?? null) ? $_POST['username'] : '');
    $email = trim(is_string($_POST['email'] ?? null) ? $_POST['email'] : '');
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $confirmation = is_string($_POST['confirm_password'] ?? null)
        ? $_POST['confirm_password']
        : '';
    $token = $_POST['csrf_token'] ?? '';

    if (!is_string($token) || !hash_equals($_SESSION['csrf_token'], $token)) {
        $errors[] = 'The form expired. Refresh the page and try again.';
    }

    if (!preg_match('/\A[a-zA-Z0-9_]{3,30}\z/', $username)) {
        $errors[] = 'Use a username of 3–30 letters, numbers, or underscores.';
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) {
        $errors[] = 'Enter a valid email address.';
    }

    if (!preg_match('/\A.{8,}\z/us', $password) || strlen($password) > 72) {
        $errors[] = 'Use at least 8 characters, with a maximum of 72 bytes.';
    } elseif (
        !preg_match('/[A-Z]/', $password) ||
        !preg_match('/[a-z]/', $password) ||
        !preg_match('/[0-9]/', $password) ||
        !preg_match('/[[:punct:]]/', $password)
    ) {
        $errors[] = 'Password must include an uppercase letter, a lowercase letter, a number, and a special character.';
    }

    if ($password !== $confirmation) {
        $errors[] = 'The passwords do not match.';
    }

    if (!$errors) {
        try {
            $statement = $pdo->prepare(
                'INSERT INTO users (username, email, password_hash)
                 VALUES (:username, :email, :password_hash)'
            );

            $statement->execute([
                'username' => $username,
                'email' => $email,
                'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            ]);

            unset($_SESSION['csrf_token']);
            header('Location: login.php?registered=1');
            exit;
        } catch (PDOException $error) {
            if ($error->getCode() === '23000') {
                $errors[] = 'That username or email is already in use.';
            } else {
                error_log($error->getMessage());
                $errors[] = 'Could not create the account. Please try again.';
            }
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
            <p class="eyebrow">Join the community</p>
            <h1>Create your Atlas account</h1>

            <p>
                Share travel photographs, document your journeys,
                and discover new destinations.
            </p>
        </div>

        <?php if ($errors): ?>
            <div
                role="alert"
                style="color: #ffaaa5; margin-bottom: 20px;"
            >
                <?php foreach ($errors as $error): ?>
                    <p><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form
            class="auth-form"
            action=""
            method="POST"
        >
            <input
                type="hidden"
                name="csrf_token"
                value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>"
            >

            <div class="form-group">
                <label for="username">Username</label>

                <input
                    type="text"
                    id="username"
                    name="username"
                    value="<?php echo htmlspecialchars($username, ENT_QUOTES, 'UTF-8'); ?>"
                    autocomplete="username"
                    minlength="3"
                    maxlength="30"
                    required
                >
            </div>

            <div class="form-group">
                <label for="email">Email address</label>

                <input
                    type="email"
                    id="email"
                    name="email"
                    value="<?php echo htmlspecialchars($email, ENT_QUOTES, 'UTF-8'); ?>"
                    autocomplete="email"
                    maxlength="100"
                    required
                >
            </div>

            <div class="form-group">
                <label for="password">Password</label>

                <input
                    type="password"
                    id="password"
                    name="password"
                    autocomplete="new-password"
                    minlength="8"
                    required
                >

                <small>
                    Use at least 8 characters, including an uppercase letter,
                    a lowercase letter, a number, and a special character.
                </small>
            </div>

            <div class="form-group">
                <label for="confirm-password">Confirm password</label>

                <input
                    type="password"
                    id="confirm-password"
                    name="confirm_password"
                    autocomplete="new-password"
                    minlength="8"
                    required
                >
            </div>

            <button
                class="form-button"
                type="submit"
            >
                Create Account
            </button>
        </form>

        <p class="auth-switch">
            Already have an account?
            <a href="login.php">Log in</a>
        </p>
    </section>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
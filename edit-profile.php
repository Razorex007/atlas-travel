<?php

require_once __DIR__ . '/includes/bootstrap.php';
atlas_require_login();
require_once __DIR__ . '/config/database.php';

$statement = $pdo->prepare('SELECT username, bio FROM users WHERE id = :id');
$statement->execute(['id' => $_SESSION['user_id']]);
$profile = $statement->fetch();

if (!$profile) {
    unset($_SESSION['user_id'], $_SESSION['username']);
    header('Location: login.php');
    exit;
}

$username = $profile['username'];
$bio = $profile['bio'] ?? '';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim(atlas_input($_POST, 'username'));
    $bio = trim(atlas_input($_POST, 'bio'));

    if (!atlas_valid_token('edit_profile')) {
        $errors[] = 'Please refresh the page and try again.';
    }

    if (preg_match('/\A[a-zA-Z0-9_]{3,30}\z/', $username) !== 1) {
        $errors[] = 'Use a username of 3–30 letters, numbers, or underscores.';
    }

    if (preg_match('/\A.{0,255}\z/us', $bio) !== 1) {
        $errors[] = 'Keep your bio to 255 characters or fewer.';
    }

    if ($errors === []) {
        try {
            $statement = $pdo->prepare(
                'UPDATE users SET username = :username, bio = :bio WHERE id = :id'
            );
            $statement->execute([
                'username' => $username,
                'bio' => $bio !== '' ? $bio : null,
                'id' => $_SESSION['user_id'],
            ]);
            $_SESSION['username'] = $username;
            atlas_flash('Your profile was updated.');
            header('Location: profile.php');
            exit;
        } catch (PDOException $error) {
            if ($error->getCode() === '23000') {
                $errors[] = 'That username is already in use.';
            } else {
                error_log($error->getMessage());
                $errors[] = 'Could not update your profile. Please try again.';
            }
        }
    }
}

$pageTitle = 'Edit Profile | Atlas';
require_once __DIR__ . '/includes/header.php';

?>

<main
    id="main-content"
    class="auth-page"
>
    <section class="auth-card">
        <div class="auth-heading">
            <p class="eyebrow">Your corner of Atlas</p>
            <h1>Edit your profile</h1>
            <p>Tell other travelers a little about yourself.</p>
        </div>

        <?php foreach ($errors as $error): ?>
            <p
                class="error-message"
                role="alert"
            >
                <?= atlas_escape($error) ?>
            </p>
        <?php endforeach; ?>

        <form
            class="auth-form"
            action="edit-profile.php"
            method="POST"
        >
            <input
                type="hidden"
                name="csrf_token"
                value="<?= atlas_token('edit_profile') ?>"
            >

            <div class="form-group">
                <label for="username">Username</label>
                <input
                    id="username"
                    name="username"
                    type="text"
                    autocomplete="username"
                    minlength="3"
                    maxlength="30"
                    required
                    value="<?= atlas_escape($username) ?>"
                >
                <small>3–30 letters, numbers, or underscores.</small>
            </div>

            <div class="form-group">
                <label for="bio">Bio</label>
                <textarea
                    id="bio"
                    name="bio"
                    maxlength="255"
                    rows="4"
                    placeholder="Where do you like to explore?"
                >
                    <?= atlas_escape($bio) ?>
                </textarea>
                <small><span id="bio-count">0</span>/255 characters</small>
            </div>

            <button
                class="form-button"
                type="submit"
            >
                Save Profile
            </button>
            <a
                class="cancel-link"
                href="profile.php"
            >
                Cancel
            </a>
        </form>
    </section>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

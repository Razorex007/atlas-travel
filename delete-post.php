<?php

require_once __DIR__ . '/includes/bootstrap.php';
atlas_require_login();
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/post-functions.php';

$postId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1],
]);
$post = false;
$error = '';

if ($postId) {
    $statement = $pdo->prepare('SELECT * FROM posts WHERE id = :id AND user_id = :user_id');
    $statement->execute(['id' => $postId, 'user_id' => $_SESSION['user_id']]);
    $post = $statement->fetch();
}

if (!$post) {
    http_response_code(404);
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!atlas_valid_token('delete_post')) {
        http_response_code(403);
        $error = 'Please refresh the page and try again.';
    } else {
        try {
            $statement = $pdo->prepare('DELETE FROM posts WHERE id = :id AND user_id = :user_id');
            $statement->execute(['id' => $postId, 'user_id' => $_SESSION['user_id']]);

            if ($statement->rowCount() > 0) {
                // Do not remove a file that another post still references.
                $statement = $pdo->prepare('SELECT COUNT(*) FROM posts WHERE image_path = :path');
                $statement->execute(['path' => $post['image_path']]);

                if ((int) $statement->fetchColumn() === 0) {
                    atlas_remove_photo($post['image_path']);
                }
            }

            atlas_flash('Your journey was deleted.');
            header('Location: profile.php');
            exit;
        } catch (PDOException $exception) {
            error_log($exception->getMessage());
            $error = 'Could not delete the journey. Please try again.';
        }
    }
}

$pageTitle = 'Delete Journey | Atlas';
require_once __DIR__ . '/includes/header.php';

?>

<main
    id="main-content"
    class="auth-page"
>
    <section class="auth-card">
        <?php if (!$post): ?>
            <h1>Journey unavailable</h1>
            <p>You can only delete your own journeys.</p>
            <a
                class="secondary-button"
                href="profile.php"
            >
                Your profile
            </a>
        <?php else: ?>
            <div class="auth-heading">
                <p class="eyebrow">Delete journey</p>
                <h1>Delete this journey?</h1>
                <p>This removes the post and its photograph. This cannot be undone.</p>
            </div>
            <img
                class="delete-preview"
                src="<?= atlas_escape($post['image_path']) ?>"
                alt="<?= atlas_escape($post['location']) ?>"
            >
            <p><?= atlas_escape($post['location']) ?></p>

            <?php if ($error !== ''): ?>
                <p
                    class="error-message"
                    role="alert"
                >
                    <?= atlas_escape($error) ?>
                </p>
            <?php endif; ?>

            <form
                class="auth-form"
                action="delete-post.php?id=<?= (int) $postId ?>"
                method="POST"
            >
                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= atlas_token('delete_post') ?>"
                >
                <button
                    class="danger-button"
                    type="submit"
                >
                    Delete Journey
                </button>
                <a
                    class="cancel-link"
                    href="post.php?id=<?= (int) $postId ?>"
                >
                    Keep Journey
                </a>
            </form>
        <?php endif; ?>
    </section>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

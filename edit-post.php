<?php

require_once __DIR__ . '/includes/bootstrap.php';
atlas_require_login();
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/post-functions.php';

$postId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1],
]);
$post = false;

if ($postId) {
    // Ownership is checked on the server, even if someone edits the URL.
    $statement = $pdo->prepare('SELECT * FROM posts WHERE id = :id AND user_id = :user_id');
    $statement->execute(['id' => $postId, 'user_id' => $_SESSION['user_id']]);
    $post = $statement->fetch();
}

$errors = [];
$values = $post ? atlas_post_values($post) : atlas_post_values([]);

if (!$post) {
    http_response_code(404);
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $values = atlas_post_values($_POST);
    $errors = atlas_validate_post($values);

    if (!atlas_valid_token('edit_post')) {
        $errors[] = 'Please refresh the page and try again.';
    }

    if ($errors === []) {
        try {
            $statement = $pdo->prepare(
                'UPDATE posts SET caption = :caption, location = :location,
                    category = :category, travel_date = :travel_date, travel_tip = :travel_tip
                 WHERE id = :id AND user_id = :user_id'
            );
            $statement->execute(array_merge(atlas_post_parameters($values), [
                'id' => $postId,
                'user_id' => $_SESSION['user_id'],
            ]));
            atlas_flash('Your journey was updated.');
            header('Location: post.php?id=' . $postId);
            exit;
        } catch (PDOException $error) {
            error_log($error->getMessage());
            $errors[] = 'Could not save the changes. Please try again.';
        }
    }
}

$pageTitle = 'Edit Journey | Atlas';
require_once __DIR__ . '/includes/header.php';

?>

<main
    id="main-content"
    class="create-page"
>
    <?php if (!$post): ?>
        <h1>Journey unavailable</h1>
        <p>You can only edit your own journeys.</p>
        <a
            class="secondary-button"
            href="profile.php"
        >
            Your profile
        </a>
    <?php else: ?>
        <section class="create-heading">
            <p class="eyebrow">Your journey</p>
            <h1>Edit travel details</h1>
            <p>Update the caption, destination, category, date, or travel tip for this photo.</p>
        </section>

        <?php foreach ($errors as $error): ?>
            <p
                class="error-message"
                role="alert"
            >
                <?= atlas_escape($error) ?>
            </p>
        <?php endforeach; ?>

        <form
            class="post-form"
            action="edit-post.php?id=<?= (int) $postId ?>"
            method="POST"
        >
            <input
                type="hidden"
                name="csrf_token"
                value="<?= atlas_token('edit_post') ?>"
            >
            <div class="post-form-grid">
                <img
                    class="edit-post-photo"
                    src="<?= atlas_escape($post['image_path']) ?>"
                    alt="Photograph for this journey"
                >
                <div class="post-fields">
                    <?php require __DIR__ . '/includes/journey-fields.php'; ?>
                    <button
                        class="form-button"
                        type="submit"
                    >
                        Save Changes
                    </button>
                    <a
                        class="cancel-link"
                        href="post.php?id=<?= (int) $postId ?>"
                    >
                        Cancel
                    </a>
                </div>
            </div>
        </form>
    <?php endif; ?>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

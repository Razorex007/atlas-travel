<?php

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/config/database.php';

$postId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1],
]);
$post = false;

if ($postId) {
    $statement = $pdo->prepare(
        'SELECT posts.*, users.username FROM posts
         JOIN users ON posts.user_id = users.id WHERE posts.id = :id'
    );
    $statement->execute(['id' => $postId]);
    $post = $statement->fetch();
}

if (!$post) {
    http_response_code(404);
}

$isOwner = $post && (int) ($_SESSION['user_id'] ?? 0) === (int) $post['user_id'];
$message = $isOwner ? atlas_take_flash() : '';
$pageTitle = $post ? $post['location'] . ' | Atlas' : 'Journey Not Found | Atlas';
require_once __DIR__ . '/includes/header.php';

?>

<main
    id="main-content"
    class="journey-detail"
>
    <?php if (!$post): ?>
        <h1>Journey not found</h1>
        <p>This journey may have been removed.</p>
        <a
            class="secondary-button"
            href="explore.php"
        >
            Explore journeys
        </a>
    <?php else: ?>
        <?php if ($message !== ''): ?>
            <p
                class="success-message"
                role="status"
            >
                <?= atlas_escape($message) ?>
            </p>
        <?php endif; ?>

        <article>
            <header class="journey-detail-heading">
                <p class="eyebrow"><?= atlas_escape($post['category']) ?></p>
                <h1><?= atlas_escape($post['location']) ?></h1>
                <p class="journey-byline">
                    Shared by
                    <a
                        class="author-link"
                        href="profile.php?id=<?= (int) $post['user_id'] ?>"
                    >
                        @<?= atlas_escape($post['username']) ?>
                    </a>
                </p>

                <?php if ($isOwner): ?>
                    <div class="page-actions">
                        <a
                            class="secondary-button"
                            href="edit-post.php?id=<?= (int) $post['id'] ?>"
                        >
                            Edit Journey
                        </a>
                        <a
                            class="danger-link"
                            href="delete-post.php?id=<?= (int) $post['id'] ?>"
                        >
                            Delete Journey
                        </a>
                    </div>
                <?php endif; ?>
            </header>

            <img
                class="journey-detail-photo"
                src="<?= atlas_escape($post['image_path']) ?>"
                alt="<?= atlas_escape($post['location']) ?>"
            >

            <div class="journey-detail-text">
                <h2>The story</h2>
                <p><?= nl2br(atlas_escape($post['caption'])) ?></p>

                <?php if (!empty($post['travel_date'])): ?>
                    <p><strong>Travel date:</strong> <?= atlas_escape($post['travel_date']) ?></p>
                <?php endif; ?>

                <?php if (!empty($post['travel_tip'])): ?>
                    <h2>Travel tip</h2>
                    <p><?= nl2br(atlas_escape($post['travel_tip'])) ?></p>
                <?php endif; ?>
            </div>
        </article>
    <?php endif; ?>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

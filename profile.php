<?php

require_once __DIR__ . '/includes/bootstrap.php';

if (!isset($_GET['id'])) {
    atlas_require_login();
    $profileId = (int) $_SESSION['user_id'];
} else {
    $profileId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1],
    ]);
}

require_once __DIR__ . '/config/database.php';

$profile = false;
$posts = [];

if ($profileId) {
    // Public profiles expose only a username, bio, and public journeys.
    $statement = $pdo->prepare('SELECT id, username, bio FROM users WHERE id = :id');
    $statement->execute(['id' => $profileId]);
    $profile = $statement->fetch();
}

if ($profile) {
    $statement = $pdo->prepare(
        'SELECT id, image_path, location FROM posts WHERE user_id = :id ORDER BY id DESC'
    );
    $statement->execute(['id' => $profile['id']]);
    $posts = $statement->fetchAll();
} else {
    http_response_code(404);
}

$isOwner = $profile && (int) ($_SESSION['user_id'] ?? 0) === (int) $profile['id'];
$message = $isOwner ? atlas_take_flash() : '';
$pageTitle = $profile ? $profile['username'] . ' | Atlas' : 'Profile Not Found | Atlas';
require_once __DIR__ . '/includes/header.php';

?>

<main
    id="main-content"
    class="profile-page"
>
    <div class="profile-container">
        <?php if (!$profile): ?>
            <h1>Profile not found</h1>
            <p>This traveler could not be found.</p>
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

            <div class="profile-heading">
                <p class="eyebrow"><?= $isOwner ? 'Your profile' : 'Meet the traveler' ?></p>
                <h1>@<?= atlas_escape($profile['username']) ?></h1>
                <?php if (!empty($profile['bio'])): ?>
                    <p class="profile-bio"><?= nl2br(atlas_escape($profile['bio'])) ?></p>
                <?php else: ?>
                    <p>Photographs and journeys on Atlas.</p>
                <?php endif; ?>
                <p class="profile-count">
                    <?= count($posts) ?> <?= count($posts) === 1 ? 'journey' : 'journeys' ?> shared
                </p>

                <?php if ($isOwner): ?>
                    <div class="page-actions">
                        <a
                            class="primary-button"
                            href="create-post.php"
                        >
                            Share a Journey
                        </a>
                        <a
                            class="secondary-button"
                            href="edit-profile.php"
                        >
                            Edit Profile
                        </a>
                    </div>
                <?php endif; ?>
            </div>

            <h2><?= $isOwner ? 'Your journeys' : 'Journeys' ?></h2>

            <?php if ($posts === []): ?>
                <p class="empty-feed">No journeys shared yet.</p>
            <?php else: ?>
                <div class="profile-post-grid">
                    <?php foreach ($posts as $post): ?>
                        <article class="profile-post-card">
                            <a
                                class="profile-photo-link"
                                href="post.php?id=<?= (int) $post['id'] ?>"
                            >
                                <img
                                    src="<?= atlas_escape($post['image_path']) ?>"
                                    alt="View journey: <?= atlas_escape($post['location']) ?>"
                                    loading="lazy"
                                >
                                <span
                                    class="profile-photo-location"
                                    aria-hidden="true"
                                >
                                    <?= atlas_escape($post['location']) ?>
                                    <span>↗</span>
                                </span>
                            </a>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

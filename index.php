<?php

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/config/database.php';

$pageTitle = 'Atlas | The World, Through Your Eyes';
$bodyClass = 'home-page';
$galleryPosts = $pdo->query(
    'SELECT posts.id, posts.user_id, posts.image_path, posts.location,
            posts.category, users.username
     FROM posts
     JOIN users ON posts.user_id = users.id
     ORDER BY posts.id DESC
     LIMIT 24'
)->fetchAll();

$recentPosts = array_slice($galleryPosts, 0, 6);
$featuredPost = null;
$travelSlides = [];

// The travel viewer uses only available photos that are wider than they are tall.
foreach ($galleryPosts as $post) {
    $relativePath = $post['image_path'];
    $imagePath = __DIR__ . '/' . $relativePath;

    if (
        preg_match('~\Auploads/posts/[a-f0-9]{32}\.(jpg|png|webp)\z~', $relativePath) !== 1 ||
        !is_file($imagePath)
    ) {
        continue;
    }

    $dimensions = @getimagesize($imagePath);

    if ($dimensions === false || $dimensions[0] < 1 || $dimensions[1] < 1) {
        continue;
    }

    [$width, $height, $imageType] = $dimensions;

    // Phone JPEGs may store a rotation separately from the image dimensions.
    if ($imageType === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
        $metadata = @exif_read_data($imagePath, 'IFD0');
        $orientation = (int) ($metadata['Orientation'] ?? 1);

        if (in_array($orientation, [5, 6, 7, 8], true)) {
            [$width, $height] = [$height, $width];
        }
    }

    if ($width <= $height) {
        continue;
    }

    $featuredPost ??= $post;
    $travelSlides[] = [
        'image' => $relativePath,
        'location' => $post['location'],
        'username' => $post['username'],
        'postUrl' => 'post.php?id=' . (int) $post['id'],
        'profileUrl' => 'profile.php?id=' . (int) $post['user_id'],
    ];
}

$heroImage = $featuredPost
    ? $featuredPost['image_path']
    : 'assets/images/sample-posts/jpn4.jpg';
$storyPost = $recentPosts[0] ?? null;
$storyImage = $storyPost
    ? $storyPost['image_path']
    : 'assets/images/sample-posts/jpn1.jpeg';
$isLoggedIn = isset($_SESSION['user_id']);
$joinUrl = $isLoggedIn ? 'create-post.php' : 'register.php';
$joinLabel = $isLoggedIn ? 'Share your journey' : 'Join the community';

require_once __DIR__ . '/includes/header.php';

?>

<main id="main-content">
    <section
        class="home-hero"
        aria-labelledby="hero-title"
    >
        <div
            class="hero-image-wrap"
            aria-hidden="true"
        >
            <img
                class="hero-image travel-layer is-active"
                id="travel-image-front"
                src="<?= atlas_escape($heroImage) ?>"
                alt=""
                fetchpriority="high"
                decoding="async"
            >
            <img
                class="hero-image travel-layer"
                id="travel-image-back"
                alt=""
                decoding="async"
                hidden
            >
        </div>

        <div
            class="hero-shade"
            aria-hidden="true"
        ></div>

        <div class="hero-copy">
            <p class="eyebrow hero-eyebrow">Discover. Capture. Share.</p>
            <h1 id="hero-title">The world,<br><em>through your eyes.</em></h1>
            <p class="hero-description">
                For the faraway places. The unexpected turns.<br class="desktop-break">
                And the moments you bring home.
            </p>

            <div class="hero-buttons">
                <a
                    class="primary-button"
                    href="explore.php"
                >
                    Explore journeys <span aria-hidden="true">↗</span>
                </a>
                <a
                    class="hero-text-link"
                    href="<?= atlas_escape($joinUrl) ?>"
                >
                    <?= atlas_escape($joinLabel) ?>
                    <span aria-hidden="true">→</span>
                </a>
            </div>
        </div>

        <div class="hero-bottom">
            <a
                class="scroll-cue"
                href="#recent-journeys"
            >
                <span
                    class="scroll-line"
                    aria-hidden="true"
                ></span>
                A little further down
                <span aria-hidden="true">↓</span>
            </a>

            <?php if (count($travelSlides) > 1): ?>
                <div
                    class="travel-controls"
                    id="travel-controls"
                    hidden
                >
                    <div class="travel-buttons">
                        <button
                            class="travel-hold"
                            id="travel-hold"
                            type="button"
                            aria-describedby="travel-help"
                            aria-pressed="false"
                        >
                            <span
                                class="travel-ring"
                                aria-hidden="true"
                            >
                                ↗
                            </span>
                            <span id="travel-hold-label">Hold to travel</span>
                        </button>
                        <button
                            class="travel-next"
                            id="travel-next"
                            type="button"
                            aria-label="Show next travel photograph"
                        >Next <span aria-hidden="true">→</span></button>
                    </div>
                    <p
                        class="travel-help"
                        id="travel-help"
                    >
                        Hold to explore. Release to stay.
                    </p>
                    <span
                        class="travel-count"
                        id="travel-count"
                        aria-hidden="true"
                    ></span>
                    <p
                        class="visually-hidden"
                        id="travel-status"
                        role="status"
                        aria-live="polite"
                        aria-atomic="true"
                    ></p>
                </div>
            <?php endif; ?>

            <?php if ($featuredPost): ?>
                <div class="featured-credit">
                    <span class="micro-label">A moment from the community</span>
                    <a
                        id="travel-location"
                        href="post.php?id=<?= (int) $featuredPost['id'] ?>"
                    >
                        <span id="travel-location-name"><?= atlas_escape($featuredPost['location']) ?></span>
                        <span aria-hidden="true">↗</span>
                    </a>
                    <a
                        class="featured-author"
                        id="travel-author"
                        href="profile.php?id=<?= (int) $featuredPost['user_id'] ?>"
                    >
                        By <span id="travel-author-name">@<?= atlas_escape($featuredPost['username']) ?></span>
                    </a>
                    <a
                        class="travel-view"
                        id="travel-view"
                        href="post.php?id=<?= (int) $featuredPost['id'] ?>"
                    >View journey <span aria-hidden="true">↗</span></a>
                </div>
            <?php else: ?>
                <div class="featured-credit">
                    <span class="micro-label">A new perspective awaits</span>
                    <a href="explore.php">Find your next somewhere <span aria-hidden="true">↗</span></a>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <section
        class="journeys-section"
        id="recent-journeys"
        aria-labelledby="recent-title"
    >
        <div
            class="section-heading section-heading-split"
            data-reveal
        >
            <div>
                <p class="eyebrow">01 / From the community</p>
                <h2 id="recent-title">Different places.<br><em>Shared perspectives.</em></h2>
            </div>
            <div class="section-intro">
                <p>
                    Little windows into someone else’s world.
                    Find your next inspiration in journeys shared by real travelers.
                </p>
                <a
                    class="text-link"
                    href="explore.php"
                >
                    All journeys <span aria-hidden="true">↗</span>
                </a>
            </div>
        </div>

        <?php if ($recentPosts === []): ?>
            <div class="empty-feed">
                <p class="eyebrow">Every journey starts somewhere</p>
                <h3>Make the first memory.</h3>
                <p>Share a photograph and help bring this community to life.</p>
                <a
                    class="primary-button"
                    href="create-post.php"
                >
                    Share a journey
                </a>
            </div>
        <?php else: ?>
            <div class="photo-grid home-photo-grid">
                <?php foreach ($recentPosts as $post): ?>
                    <article
                        class="photo-card"
                        data-reveal
                    >
                        <a
                            class="photo-link"
                            href="post.php?id=<?= (int) $post['id'] ?>"
                        >
                            <div class="photo-frame">
                                <img
                                    src="<?= atlas_escape($post['image_path']) ?>"
                                    alt="Travel photograph from <?= atlas_escape($post['location']) ?>"
                                    loading="lazy"
                                    decoding="async"
                                >
                                <span
                                    class="photo-open"
                                    aria-hidden="true"
                                >
                                    ↗
                                </span>
                            </div>
                            <div class="photo-details">
                                <p class="photo-category"><?= atlas_escape($post['category']) ?></p>
                                <h3><?= atlas_escape($post['location']) ?></h3>
                            </div>
                        </a>
                        <p class="photo-author">
                            A journey by
                            <a
                                class="author-link"
                                href="profile.php?id=<?= (int) $post['user_id'] ?>"
                            >
                                @<?= atlas_escape($post['username']) ?>
                            </a>
                        </p>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <section
        class="about-section"
        id="about"
        aria-labelledby="about-title"
    >
        <div class="about-layout">
            <figure
                class="about-photo"
                data-reveal
            >
                <img
                    src="<?= atlas_escape($storyImage) ?>"
                    alt="<?= $storyPost ? atlas_escape($storyPost['location']) : 'Mount Fuji beneath cherry blossoms' ?>"
                    loading="lazy"
                    decoding="async"
                >
                <?php if ($storyPost): ?>
                    <figcaption>
                        <span><?= atlas_escape($storyPost['location']) ?></span>
                        <a href="post.php?id=<?= (int) $storyPost['id'] ?>">
                            View journey <span aria-hidden="true">↗</span>
                        </a>
                    </figcaption>
                <?php endif; ?>
            </figure>

            <div
                class="about-copy"
                data-reveal
            >
                <p class="eyebrow">02 / A place for your places</p>
                <h2 id="about-title">More than a photo.<br><em>A story to keep.</em></h2>
                <p class="about-lead">
                    Atlas is a home for the places that stay with you.
                    From a trail close to home to a journey across the world.
                </p>
                <div class="about-principles">
                    <div>
                        <span aria-hidden="true">01</span>
                        <p><strong>Follow your curiosity.</strong> Discover places through another traveler’s eyes.</p>
                    </div>
                    <div>
                        <span aria-hidden="true">02</span>
                        <p><strong>Keep the feeling.</strong> Give your photos a home, with the stories behind them.</p>
                    </div>
                    <div>
                        <span aria-hidden="true">03</span>
                        <p><strong>Pass it on.</strong> Share the little tips that make a journey worth taking.</p>
                    </div>
                </div>
                <a
                    class="text-link"
                    href="<?= atlas_escape($joinUrl) ?>"
                >
                    <?= atlas_escape($joinLabel) ?> <span aria-hidden="true">↗</span>
                </a>
            </div>
        </div>
    </section>

    <section
        class="home-invitation"
        aria-labelledby="invitation-title"
        data-reveal
    >
        <p class="eyebrow">There’s always another story</p>
        <h2 id="invitation-title">Where will you<br><em>take us next?</em></h2>
        <p>Your photographs. Your memories. A world of inspiration.</p>
        <a
            class="primary-button"
            href="<?= atlas_escape($joinUrl) ?>"
        >
            <?= atlas_escape($joinLabel) ?> <span aria-hidden="true">↗</span>
        </a>
    </section>
</main>

<script
    id="travel-data"
    type="application/json"
>
    <?= json_encode(
    $travelSlides,
    JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE
) ?>
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

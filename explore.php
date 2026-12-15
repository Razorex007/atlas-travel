<?php

require_once __DIR__ . '/config/database.php';

$pageTitle = 'Explore | Atlas';
$search = isset($_GET['search']) && is_string($_GET['search'])
    ? trim($_GET['search'])
    : '';
$category = isset($_GET['category']) && is_string($_GET['category'])
    ? $_GET['category']
    : 'all';

$categories = [
    'hiking' => 'Hiking',
    'national-park' => 'National Park',
    'beach' => 'Beach',
    'city' => 'City',
    'road-trip' => 'Road Trip',
    'vacation' => 'Vacation',
];

if (!isset($categories[$category])) {
    $category = 'all';
}

$escape = static function ($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};

// Bind visitor input separately from the SQL query.
$sql = 'SELECT posts.id, posts.user_id, posts.image_path, posts.location,
               posts.category, users.username
        FROM posts
        JOIN users ON posts.user_id = users.id';
$conditions = [];
$parameters = [];

if ($search !== '') {
    $conditions[] = "posts.location LIKE :search ESCAPE '!'";
    $parameters['search'] = '%' . strtr($search, [
        '!' => '!!',
        '%' => '!%',
        '_' => '!_',
    ]) . '%';
}

if ($category !== 'all') {
    $conditions[] = 'posts.category = :category';
    $parameters['category'] = $categories[$category];
}

if ($conditions !== []) {
    $sql .= ' WHERE ' . implode(' AND ', $conditions);
}

$sql .= ' ORDER BY posts.id DESC';

$statement = $pdo->prepare($sql);
$statement->execute($parameters);
$posts = $statement->fetchAll(PDO::FETCH_ASSOC);
$hasFilters = $search !== '' || $category !== 'all';

require_once __DIR__ . '/includes/header.php';

?>

<main
    id="main-content"
    class="explore-page"
>
    <section class="explore-heading">
        <p class="eyebrow">Discover the world</p>
        <h1>Explore journeys</h1>

        <p>
            Find photographs, stories, and helpful tips shared
            by travelers around the world.
        </p>
    </section>

    <form
        class="explore-controls"
        action="explore.php"
        method="GET"
        role="search"
        aria-label="Search journeys"
    >
        <div class="search-field">
            <label for="explore-search">Search destinations</label>

            <input
                type="search"
                id="explore-search"
                name="search"
                placeholder="Search by location..."
                value="<?= $escape($search) ?>"
            >
        </div>

        <div class="filter-field">
            <label for="explore-category">Category</label>

            <select
                id="explore-category"
                name="category"
            >
                <option value="all">All journeys</option>

                <?php foreach ($categories as $value => $label): ?>
                    <option
                        value="<?= $escape($value) ?>"
                        <?= $category === $value ? 'selected' : '' ?>
                    >
                        <?= $escape($label) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="explore-actions">
            <button
                class="form-button"
                type="submit"
            >
                Search
            </button>

            <?php if ($hasFilters): ?>
                <a href="explore.php">Clear filters</a>
            <?php endif; ?>
        </div>
    </form>

    <?php if ($posts === []): ?>
        <div
            class="empty-feed"
            role="status"
        >
            <?php if ($hasFilters): ?>
                <h2>No matching journeys</h2>
                <p>Try another location or category.</p>
            <?php else: ?>
                <h2>No journeys yet</h2>
                <p>Be the first to share a travel photograph.</p>
                <a
                    class="primary-button"
                    href="create-post.php"
                >
                    Share a Journey
                </a>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <section
            class="photo-grid"
            aria-label="Travel posts"
        >
            <?php foreach ($posts as $post): ?>
                <article class="photo-card">
                    <a
                        class="photo-link"
                        href="post.php?id=<?= (int) $post['id'] ?>"
                    >
                        <div class="photo-frame">
                            <img
                                src="<?= $escape($post['image_path']) ?>"
                                alt="Travel photograph from <?= $escape($post['location']) ?>"
                                loading="lazy"
                            >
                        </div>

                        <div class="photo-details">
                            <div>
                                <p class="photo-category">
                                    <?= $escape($post['category']) ?>
                                </p>
                                <h2><?= $escape($post['location']) ?></h2>
                            </div>

                        </div>
                    </a>
                    <p class="photo-author">
                        Shared by
                        <a
                            class="author-link"
                            href="profile.php?id=<?= (int) $post['user_id'] ?>"
                        >
                            @<?= $escape($post['username']) ?>
                        </a>
                    </p>
                </article>
            <?php endforeach; ?>
        </section>
    <?php endif; ?>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

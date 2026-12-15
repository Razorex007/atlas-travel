<?php

require_once __DIR__ . '/bootstrap.php';

if (!isset($pageTitle)) {
    $pageTitle = 'Atlas';
}

$bodyClass = $bodyClass ?? '';
$isHomePage = $bodyClass === 'home-page';
$currentPage = basename($_SERVER['SCRIPT_NAME'] ?? '');

if (isset($_SESSION['user_id']) && empty($_SESSION['logout_csrf_token'])) {
    $_SESSION['logout_csrf_token'] = bin2hex(random_bytes(32));
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >
    <meta
        name="theme-color"
        content="#171d19"
    >
    <meta
        name="description"
        content="Discover travel photographs, share your journeys, and see the world through the Atlas community."
    >
    <title><?= atlas_escape($pageTitle) ?></title>
    <link
        rel="icon"
        type="image/png"
        href="assets/images/favicon.png"
    >
    <link
        rel="stylesheet"
        href="assets/css/style.css?v=<?= filemtime(__DIR__ . '/../assets/css/style.css') ?>"
    >
</head>

<body class="<?= atlas_escape($bodyClass) ?>">
    <a
        class="skip-link"
        href="#main-content"
    >
        Skip to content
    </a>

    <header class="site-header<?= $isHomePage ? ' site-header-overlay' : '' ?>">
        <nav
            class="navbar"
            aria-label="Main navigation"
        >
            <a
                class="logo"
                href="index.php"
                aria-label="Atlas home"
            >
                <img
                    src="assets/images/atlas-logo.png"
                    alt=""
                    width="42"
                    height="42"
                >
                <span>Atlas<span class="logo-period">.</span></span>
            </a>

            <button
                class="menu-toggle"
                type="button"
                aria-controls="site-menu"
                aria-expanded="false"
                hidden
            >Menu <span aria-hidden="true">+</span></button>

            <ul
                class="nav-links"
                id="site-menu"
            >
                <li>
                    <a
                        href="explore.php"
                        <?= $currentPage === 'explore.php' ? 'aria-current="page"' : '' ?>
                    >
                        Explore
                    </a>
                </li>
                <li><a href="index.php#about">About Atlas</a></li>

                <?php if (isset($_SESSION['user_id'])): ?>
                    <li><a href="create-post.php">Share a journey</a></li>
                    <li>
                        <a
                            href="profile.php"
                            <?= $currentPage === 'profile.php' ? 'aria-current="page"' : '' ?>
                        >
                            Your profile
                        </a>
                    </li>
                    <li>
                        <form
                            class="logout-form"
                            action="logout.php"
                            method="POST"
                        >
                            <input
                                type="hidden"
                                name="csrf_token"
                                value="<?= atlas_escape($_SESSION['logout_csrf_token']) ?>"
                            >
                            <button
                                class="logout-button"
                                type="submit"
                            >Log out <span aria-hidden="true">↗</span></button>
                        </form>
                    </li>
                <?php else: ?>
                    <li><a href="login.php">Log in</a></li>
                    <li>
                        <a
                            class="signup-button"
                            href="register.php"
                        >
                            Join Atlas <span aria-hidden="true">↗</span>
                        </a>
                    </li>
                <?php endif; ?>
            </ul>
        </nav>
    </header>

<footer class="site-footer">
        <div class="footer-main">
            <div class="footer-brand">
                <a
                    class="footer-logo"
                    href="index.php"
                >Atlas<span>.</span></a>
                <p>A home for the places<br>that stay with you.</p>
            </div>
            <nav
                class="footer-links"
                aria-label="Footer navigation"
            >
                <a href="explore.php">Explore journeys <span aria-hidden="true">↗</span></a>
                <a href="index.php#about">About Atlas <span aria-hidden="true">↗</span></a>
                <a href="create-post.php">Share your story <span aria-hidden="true">↗</span></a>
            </nav>
        </div>
        <div class="footer-bottom">
            <p>&copy; <?= date('Y') ?> Atlas</p>
            <p>Discover. Capture. Share.</p>
        </div>
    </footer>

    <script src="assets/js/script.js?v=<?= filemtime(__DIR__ . '/../assets/js/script.js') ?>"></script>
    <?php if ($isHomePage): ?>
        <script src="assets/js/travel.js?v=<?= filemtime(__DIR__ . '/../assets/js/travel.js') ?>"></script>
    <?php endif; ?>
</body>
</html>

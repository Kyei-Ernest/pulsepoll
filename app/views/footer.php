</main>
<footer class="site-footer">
    <?php $footerNotice = site_setting('notice', ''); ?>
    <?php if ($footerNotice !== ''): ?>
        <div class="container"><div class="site-notice"><?= e($footerNotice) ?></div></div>
    <?php endif; ?>
    <div class="container footer-grid">
        <div>
            <a class="brand brand-footer" href="index.php">
                <span class="brand-mark" aria-hidden="true">
                    <svg viewBox="0 0 32 32"><path d="M5 12h22v15H5z" fill="none" stroke="currentColor" stroke-width="2.2"/><path d="M10.5 12V7h11v5" fill="none" stroke="currentColor" stroke-width="2.2"/><path d="m11 19 3.5 3.5L23 14" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="square"/></svg>
                </span>
                <span class="brand-text">
                    <strong><?= e(site_setting('site_name', 'PulsePoll')) ?></strong>
                    <small><?= e(site_setting('tagline', 'Campus polls, counted.')) ?></small>
                </span>
            </a>
            <p class="muted footer-copy"><?= e(site_setting('footer_text', 'Polls for campuses, teams, and group chats.')) ?></p>
        </div>
        <div class="footer-links">
            <h3>Polls</h3>
            <a href="index.php">Home</a>
            <a href="search.php?q=">All polls</a>
            <a href="create.php">Make a poll</a>
        </div>
        <div class="footer-links">
            <h3>Site</h3>
            <a href="about.php">About</a>
            <a href="privacy.php">Privacy</a>
            <a href="contact.php">Contact</a>
        </div>
    </div>
    <div class="container footer-bottom">
        <span>© <?= date('Y') ?> <?= e(site_setting('site_name', 'PulsePoll')) ?></span>
    </div>
</footer>
<script src="assets/app.js"></script>
</body>
</html>

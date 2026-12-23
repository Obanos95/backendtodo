<?php
declare(strict_types=1);
/** @var string[] $extraScripts */
$extraScripts = $extraScripts ?? [];
?>
    </main>

    <footer class="site-footer">
        <div class="container footer-inner">
            <p>todo &mdash; PHP &amp; MySQL</p>
            <p class="footer-meta">Minimalist task workspace</p>
        </div>
    </footer>

    <?php foreach ($extraScripts as $scriptSrc): ?>
        <script src="<?= e($scriptSrc) ?>"></script>
    <?php endforeach; ?>
</body>
</html>

<?php

declare(strict_types=1);

?>
    <footer class="site-footer container">
        <a class="footer-brand" href="<?= htmlspecialchars($translator->url('/'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">WorldGraph<span class="brand-dot">.</span></a>
        <a class="back-to-top" href="#top"><?= htmlspecialchars($translator->t('common.footer.top'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?> <span aria-hidden="true">↑</span></a>
    </footer>

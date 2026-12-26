<?php

declare(strict_types=1);

?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($translator->locale(), ENT_QUOTES, 'UTF-8') ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#faf5ee" media="(prefers-color-scheme: light)">
    <meta name="theme-color" content="#141210" media="(prefers-color-scheme: dark)">
    <meta name="description" content="<?= htmlspecialchars($data['description'] ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
    <title><?= htmlspecialchars($data['title'] ?? 'WorldGraph', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></title>
    <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 40 40'%3E%3Crect width='40' height='40' rx='12' fill='%23141210'/%3E%3Cpath d='M11 27 20 11l9 16H11' fill='none' stroke='%23d47a3e' stroke-width='2'/%3E%3Cg fill='%23d47a3e'%3E%3Ccircle cx='20' cy='11' r='4'/%3E%3Ccircle cx='11' cy='27' r='4'/%3E%3Ccircle cx='29' cy='27' r='4'/%3E%3C/g%3E%3C/svg%3E">
    <script src="/assets/js/theme.js"></script>
    <link rel="stylesheet" href="/assets/css/tokens.css">
    <link rel="stylesheet" href="/assets/css/components.css">
    <link rel="stylesheet" href="/assets/css/navigation.css">
    <link rel="stylesheet" href="/assets/css/style.css">
<?php if ($data['isPreview'] ?? false): ?>
    <link rel="stylesheet" href="/assets/css/preview.css">
<?php elseif ($data['isAuth'] ?? false): ?>
    <link rel="stylesheet" href="/assets/css/auth.css">
<?php endif; ?>
    <script src="/assets/js/navigation.js" defer></script>
</head>
<body id="top">
    <a class="skip-link" href="#main"><?= htmlspecialchars($translator->t('common.skip'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></a>

<?php require dirname(__DIR__) . '/partials/header.php'; ?>

    <main id="main">
<?php if ($data['isPreview'] ?? false): ?>
        <div class="container preview-notice">
            <?= $components->render('alert', [
                'title' => $translator->t('common.preview.title'),
                'message' => $translator->t('common.preview.message'),
            ]) ?>
        </div>
<?php endif; ?>
<?= $content ?>    </main>

<?php require dirname(__DIR__) . '/partials/footer.php'; ?>
</body>
</html>

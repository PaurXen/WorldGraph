<?php

declare(strict_types=1);

$escape = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

?>
<!doctype html>
<html lang="<?= $escape($translator->locale()) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $escape($subject) ?></title>
</head>
<body style="margin:0;padding:24px 12px;background:#faf5ee;color:#3a302a;font:16px/1.6 Arial,sans-serif">
    <div style="max-width:480px;margin:auto;padding:24px;background:#fffaf3;border:1px solid #d8d0c8;border-radius:12px">
        <p style="margin:0;color:#a55221;font-weight:bold">WorldGraph</p>
        <h1 style="margin:16px 0;font:normal 32px/1.15 Georgia,serif"><?= $escape($subject) ?></h1>
        <p style="margin:0 0 24px"><?= $escape($intro) ?></p>
<?php if ($url !== null): ?>
        <p style="margin:0 0 24px">
            <a href="<?= $escape($url) ?>" style="display:inline-block;padding:12px 20px;border-radius:8px;background:#a55221;color:#fffaf3;font-weight:bold;text-decoration:none"><?= $escape($translator->t('auth.reset.title')) ?></a>
        </p>
<?php endif; ?>
        <p style="margin:0;padding-top:16px;border-top:1px solid #d8d0c8;color:#605850;font-size:14px"><?= $escape($safety) ?></p>
    </div>
</body>
</html>

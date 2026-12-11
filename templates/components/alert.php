<?php

declare(strict_types=1);

$role = in_array($props['variant'], ['warning', 'error'], true) ? 'alert' : 'status';

?>
<div class="alert alert--<?= $escape($props['variant']) ?>"<?php if ($props['announce']): ?> role="<?= $role ?>"<?php endif; ?>>
<?php if ($props['title'] !== ''): ?>
    <p class="alert__title"><?= $escape($props['title']) ?></p>
<?php endif; ?>
    <p class="alert__message"><?= $escape($props['message']) ?></p>
</div>

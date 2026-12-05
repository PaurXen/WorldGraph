<?php

declare(strict_types=1);

$isLink = $props['href'] !== null;
$tag = $isLink ? 'a' : 'button';

?>
<<?= $tag ?> class="button button--<?= $escape($props['variant']) ?>"<?php if ($isLink): ?><?php if ($props['disabled']): ?> role="link" aria-disabled="true" tabindex="-1"<?php else: ?> href="<?= $escape($props['href']) ?>"<?php endif; ?><?php else: ?> type="<?= $escape($props['type']) ?>"<?php if ($props['disabled']): ?> disabled<?php endif; ?><?php endif; ?>><?= $escape($props['label']) ?><?php if ($props['icon'] !== null): ?> <span class="button__icon" aria-hidden="true"><?= $escape($props['icon']) ?></span><?php endif; ?></<?= $tag ?>>

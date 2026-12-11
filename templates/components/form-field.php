<?php

declare(strict_types=1);

$descriptions = [];
if ($props['help'] !== '') {
    $descriptions[] = $props['id'] . '-help';
}
if ($props['error'] !== '') {
    $descriptions[] = $props['id'] . '-error';
}
$checkbox = $props['type'] === 'checkbox';
$attributes = static function () use ($props, $escape, $descriptions): void {
    if ($props['required']) {
        echo ' required';
    }
    if ($props['disabled']) {
        echo ' disabled';
    }
    if ($props['error'] !== '') {
        echo ' aria-invalid="true"';
    }
    if ($descriptions !== []) {
        echo ' aria-describedby="', $escape(implode(' ', $descriptions)), '"';
    }
    if ($props['autocomplete'] !== null) {
        echo ' autocomplete="', $escape($props['autocomplete']), '"';
    }
};
$label = static function () use ($props, $escape): void {
    ?><label class="form-field__label" for="<?= $escape($props['id']) ?>"><?= $escape($props['label']) ?><?php if ($props['required']): ?> <span class="form-field__required" aria-hidden="true">*</span><?php endif; ?></label><?php
};

?>
<div class="form-field<?= $checkbox ? ' form-field--checkbox' : '' ?>">
<?php if ($checkbox): ?>
    <div class="form-field__control">
        <input class="form-field__checkbox" type="checkbox" id="<?= $escape($props['id']) ?>" name="<?= $escape($props['name']) ?>" value="<?= $escape($props['value']) ?>"<?php if ($props['checked']): ?> checked<?php endif; ?><?php $attributes(); ?>>
        <?php $label(); ?>
    </div>
<?php else: ?>
    <?php $label(); ?>
<?php if ($props['type'] === 'textarea'): ?>
    <textarea class="form-field__input" id="<?= $escape($props['id']) ?>" name="<?= $escape($props['name']) ?>" rows="<?= $props['rows'] ?>"<?php if ($props['placeholder'] !== ''): ?> placeholder="<?= $escape($props['placeholder']) ?>"<?php endif; ?><?php $attributes(); ?>><?= "\n" . $escape($props['value']) ?></textarea>
<?php elseif ($props['type'] === 'select'): ?>
    <select class="form-field__input" id="<?= $escape($props['id']) ?>" name="<?= $escape($props['name']) ?>"<?php $attributes(); ?>>
<?php foreach ($props['options'] as $option): ?>
        <option value="<?= $escape($option['value']) ?>"<?php if ($option['value'] === $props['value']): ?> selected<?php endif; ?>><?= $escape($option['label']) ?></option>
<?php endforeach; ?>
    </select>
<?php else: ?>
    <input class="form-field__input" type="<?= $escape($props['type']) ?>" id="<?= $escape($props['id']) ?>" name="<?= $escape($props['name']) ?>"<?php if ($props['type'] !== 'password'): ?> value="<?= $escape($props['value']) ?>"<?php endif; ?><?php if ($props['placeholder'] !== ''): ?> placeholder="<?= $escape($props['placeholder']) ?>"<?php endif; ?><?php $attributes(); ?>>
<?php endif; ?>
<?php endif; ?>
<?php if ($props['help'] !== ''): ?>
    <p class="form-field__help" id="<?= $escape($props['id']) ?>-help"><?= $escape($props['help']) ?></p>
<?php endif; ?>
<?php if ($props['error'] !== ''): ?>
    <p class="form-field__error" id="<?= $escape($props['id']) ?>-error"><?= $escape($props['error']) ?></p>
<?php endif; ?>
</div>

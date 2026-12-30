<?php

declare(strict_types=1);

?>
    <form class="auth-panel" action="<?= $escape($translator->url('/' . $formId)) ?>" method="post" novalidate>
        <input type="hidden" name="csrf_token" value="<?= $escape($data['token']) ?>">
<?php if ($formId === 'reset-password'): ?>
        <input type="hidden" name="reset" value="<?= $escape($data['handle']) ?>">
<?php endif; ?>
<?php if ($data['passwordReset'] ?? false): ?>
        <?= $components->render('alert', ['variant' => 'success', 'message' => $translator->t('auth.reset.success')]) ?>
<?php elseif ($data['submitted'] ?? false): ?>
        <?= $components->render('alert', ['message' => $translator->t('auth.register.submitted')]) ?>
<?php elseif ($data['verified'] ?? false): ?>
        <?= $components->render('alert', ['variant' => 'success', 'message' => $translator->t('auth.verify.success')]) ?>
<?php endif; ?>
<?php if ($data['message'] !== null): ?>
        <div tabindex="-1" autofocus>
            <?= $components->render('alert', ['variant' => 'error', 'message' => $data['message']]) ?>
        </div>
<?php endif; ?>
<?php foreach ($fields as $name => $field): ?>
        <?= $components->render('form-field', [
            ...$field,
            'id' => $formId . '-' . $name,
            'name' => $name,
            'label' => $translator->t($field['label']),
            'required' => true,
            'error' => $data['errors'][$name] ?? '',
        ]) ?>
<?php endforeach; ?>
        <?= $components->render('button', ['label' => $submitLabel, 'type' => 'submit']) ?>
    </form>

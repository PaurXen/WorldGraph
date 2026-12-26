<?php

declare(strict_types=1);

?>
    <form class="auth-panel" action="<?= $escape($translator->url('/' . $formId)) ?>" method="post" novalidate>
        <input type="hidden" name="csrf_token" value="<?= $escape($data['token']) ?>">
<?php if ($data['submitted'] ?? false): ?>
        <?= $components->render('alert', ['message' => $translator->t('auth.register.submitted')]) ?>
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

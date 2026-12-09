<?php

declare(strict_types=1);

namespace WorldGraph\Controller;

use InvalidArgumentException;

final class ErrorController extends BaseController
{
    private const array STATUSES = [400, 404, 405, 500];

    public function show(int $status, string $languagePath = '/'): void
    {
        if (!in_array($status, self::STATUSES, true)) {
            throw new InvalidArgumentException('Unsupported error status.');
        }

        $heading = $this->translator->t('errors.' . $status . '.title');
        $message = $this->translator->t('errors.' . $status . '.message');
        http_response_code($status);
        $this->render('errors/http', [
            'status' => $status,
            'languagePath' => $languagePath,
            'title' => $status . ' — ' . $heading . ' | WorldGraph',
            'description' => $message,
            'heading' => $heading,
            'message' => $message,
        ], 'layouts/main');
    }
}

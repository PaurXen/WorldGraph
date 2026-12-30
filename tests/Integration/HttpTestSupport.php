<?php

declare(strict_types=1);

/** @return array{status: int, headers: array<string, list<string>>, body: string} */
function requestHttp(
    string $baseUrl,
    string $method,
    #[SensitiveParameter] string $target,
    #[SensitiveParameter] ?string $body = null,
    #[SensitiveParameter] array $extraHeaders = [],
): array {
    $headers = [
        'Connection: close',
        'Accept-Encoding: identity',
    ];
    $options = [
        'method' => $method,
        'protocol_version' => 1.1,
        'ignore_errors' => true,
        'follow_location' => 0,
        'max_redirects' => 0,
        'timeout' => 5.0,
    ];
    if ($body !== null) {
        $headers[] = 'Content-Type: application/x-www-form-urlencoded';
        $headers[] = 'Content-Length: ' . strlen($body);
        $options['content'] = $body;
    }
    $options['header'] = implode("\r\n", [...$headers, ...$extraHeaders]);

    $stream = @fopen($baseUrl . $target, 'rb', false, stream_context_create(['http' => $options]));
    if ($stream === false) {
        throw new RuntimeException('Could not open HTTP response; check the server and allow_url_fopen.');
    }

    try {
        $responseBody = @stream_get_contents($stream);
        $metadata = stream_get_meta_data($stream);
    } finally {
        fclose($stream);
    }
    if ($responseBody === false || ($metadata['timed_out'] ?? false)) {
        throw new RuntimeException('Could not read the complete HTTP response within the timeout.');
    }

    $status = null;
    $responseHeaders = [];
    foreach ($metadata['wrapper_data'] ?? [] as $line) {
        if (preg_match('~^HTTP/\d+(?:\.\d+)? ([0-9]{3})(?:\s|$)~', $line, $matches) === 1) {
            $status = (int) $matches[1];
            $responseHeaders = [];
            continue;
        }

        $parts = explode(':', $line, 2);
        if (count($parts) === 2) {
            $responseHeaders[strtolower(trim($parts[0]))][] = trim($parts[1]);
        }
    }
    if ($status === null) {
        throw new RuntimeException('HTTP response has no valid status line.');
    }

    return ['status' => $status, 'headers' => $responseHeaders, 'body' => $responseBody];
}

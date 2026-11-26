<?php

declare(strict_types=1);

function check(bool $condition, string $label, array &$checks): void
{
    if (!$condition) {
        throw new RuntimeException($label);
    }

    $checks[] = ['check' => $label, 'passed' => true];
}

function browser(): CurlHandle
{
    $client = curl_init();
    if ($client === false) {
        throw new RuntimeException('Impossible de créer le client HTTP.');
    }

    curl_setopt_array($client, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HEADER => true,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_CONNECTTIMEOUT => 3,
        CURLOPT_TIMEOUT => 10,
        CURLOPT_COOKIEFILE => '',
        CURLOPT_PROXY => '',
    ]);

    return $client;
}

function request(
    CurlHandle $client,
    string $baseUrl,
    string $method,
    string $path,
    array $fields = []
): array {
    curl_setopt($client, CURLOPT_POSTFIELDS, null);
    curl_setopt($client, CURLOPT_HTTPGET, true);
    curl_setopt($client, CURLOPT_CUSTOMREQUEST, $method);
    curl_setopt($client, CURLOPT_URL, $baseUrl . $path);

    if ($method === 'POST') {
        curl_setopt($client, CURLOPT_POST, true);
        curl_setopt($client, CURLOPT_POSTFIELDS, http_build_query($fields));
    }

    $response = curl_exec($client);
    if ($response === false) {
        throw new RuntimeException('Requête HTTP impossible : ' . curl_error($client));
    }

    $headers = substr($response, 0, (int) curl_getinfo($client, CURLINFO_HEADER_SIZE));
    preg_match('/^Location:\s*(.+)$/mi', $headers, $location);

    return [
        'status' => (int) curl_getinfo($client, CURLINFO_RESPONSE_CODE),
        'headers' => $headers,
        'location' => isset($location[1]) ? trim($location[1]) : null,
        'body' => substr($response, strlen($headers)),
    ];
}

function csrf(array $response): string
{
    if (!preg_match('/name="csrf_token"\s+value="([^"]+)"/', $response['body'], $match)) {
        throw new RuntimeException('Jeton CSRF absent du formulaire.');
    }

    return html_entity_decode($match[1], ENT_QUOTES, 'UTF-8');
}

function sessionId(CurlHandle $client): ?string
{
    foreach (curl_getinfo($client, CURLINFO_COOKIELIST) as $cookie) {
        $parts = explode("\t", $cookie);
        if (($parts[5] ?? '') === 'PHPSESSID') {
            return $parts[6] ?? null;
        }
    }

    return null;
}

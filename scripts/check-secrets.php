<?php

declare(strict_types=1);

/**
 * Lightweight secret scanner for tracked files.
 *
 * Usage:
 *   php scripts/check-secrets.php
 *   php scripts/check-secrets.php path/to/file.php [...]
 *
 * With no arguments it scans files reported by `git ls-files`.
 * Findings are redacted: file, line, rule, key name, and value length only.
 */
$root = getcwd() ?: '.';
$args = array_slice($argv, 1);

if ($args === []) {
    $output = [];
    $exitCode = 0;
    exec('git ls-files -z', $output, $exitCode);

    if ($exitCode !== 0) {
        fwrite(STDERR, "Unable to list tracked files with git ls-files.\n");
        exit(2);
    }

    $files = array_values(array_filter(explode("\0", implode("\n", $output))));
} else {
    $files = $args;
}

$skipPaths = [
    'composer.lock',
    'package-lock.json',
    'scripts/check-secrets.php',
];

$skipPrefixes = [
    'public/build/',
    'vendor/',
    'node_modules/',
];

$placeholderPattern = '/^(?:|null|none|true|false|example|changeme|change-me|placeholder|password|secret|test|testing|local|root|laravel|item_manager|item-manager|database|username|user|your[-_ ].*|replace[-_ ].*|<[^>]+>|\$\{[^}]+\}|\{\{[^}]+\}\}|\*+|x+)$/i';

$tokenPatterns = [
    'private-key' => '/-----BEGIN (?:RSA |EC |OPENSSH |PGP )?PRIVATE KEY-----/',
    'github-token' => '/\b(?:ghp|gho|ghu|ghs|ghr)_[A-Za-z0-9_]{20,}\b|\bgithub_pat_[A-Za-z0-9_]{20,}\b/',
    'aws-access-key' => '/\b(?:AKIA|ASIA)[A-Z0-9]{16}\b/',
    'slack-token' => '/\bxox[baprs]-[A-Za-z0-9-]{10,}\b/',
    'openai-style-key' => '/\bsk-[A-Za-z0-9_-]{20,}\b/',
    'jwt' => '/\beyJ[A-Za-z0-9_-]{10,}\.[A-Za-z0-9_-]{10,}\.[A-Za-z0-9_-]{10,}\b/',
    'laravel-app-key' => '/\bbase64:[A-Za-z0-9+\/=]{32,}\b/',
    'url-embedded-credentials' => '#://[^\s/:@]+:[^\s/@]+@#',
    'bearer-token' => '/\bBearer\s+[A-Za-z0-9._~+\/=-]{20,}/i',
];

$sensitiveAssignmentPattern = '/\b(?P<key>APP_KEY|DB_PASSWORD|MAIL_PASSWORD|REDIS_PASSWORD|AWS_SECRET_ACCESS_KEY|AWS_ACCESS_KEY_ID|PUSHER_APP_SECRET|API_KEY|API_SECRET|ACCESS_TOKEN|REFRESH_TOKEN|AUTH_TOKEN|CLIENT_SECRET|PRIVATE_KEY)\b\s*(?:=>|=|:)\s*(?P<quote>[\'"]?)(?P<value>[^\'"\s,;}\]]+)(?P=quote)/i';

$genericAssignmentPattern = '/\b(?P<key>password|passwd|secret|token|api[_-]?key|client[_-]?secret)\b\s*(?:=>|=|:)\s*(?P<quote>[\'"])(?P<value>[^\'"]+)(?P=quote)/i';

$findings = [];

foreach ($files as $file) {
    $normalized = str_replace('\\', '/', $file);

    if (in_array($normalized, $skipPaths, true)) {
        continue;
    }

    foreach ($skipPrefixes as $prefix) {
        if (str_starts_with($normalized, $prefix)) {
            continue 2;
        }
    }

    $baseName = basename($normalized);

    if (preg_match('/^\.env(?:\..+)?$/', $baseName) === 1 && $baseName !== '.env.example') {
        $findings[] = [$normalized, 1, 'tracked-env-file', $baseName, 0];

        continue;
    }

    if (preg_match('/\.(?:pem|key|p12|pfx)$/i', $normalized) === 1) {
        $findings[] = [$normalized, 1, 'tracked-key-file', $baseName, 0];

        continue;
    }

    $path = str_starts_with($file, '/') ? $file : $root.'/'.$file;

    if (! is_file($path)) {
        continue;
    }

    $contents = file_get_contents($path);

    if ($contents === false || str_contains($contents, "\0")) {
        continue;
    }

    $lines = preg_split('/\R/', $contents) ?: [];

    foreach ($lines as $index => $line) {
        $lineNumber = $index + 1;

        foreach ($tokenPatterns as $rule => $pattern) {
            if (preg_match($pattern, $line) === 1) {
                $findings[] = [$normalized, $lineNumber, $rule, '-', 0];
            }
        }

        if (preg_match_all($sensitiveAssignmentPattern, $line, $matches, PREG_SET_ORDER) > 0) {
            foreach ($matches as $match) {
                $value = trim($match['value'], "\"'");

                if (preg_match($placeholderPattern, $value) !== 1) {
                    $findings[] = [
                        $normalized,
                        $lineNumber,
                        'sensitive-assignment',
                        strtoupper($match['key']),
                        strlen($value),
                    ];
                }
            }
        }

        if (preg_match_all($genericAssignmentPattern, $line, $matches, PREG_SET_ORDER) > 0) {
            foreach ($matches as $match) {
                $value = trim($match['value']);

                if (strlen($value) >= 16 && preg_match($placeholderPattern, $value) !== 1) {
                    $findings[] = [
                        $normalized,
                        $lineNumber,
                        'generic-secret-assignment',
                        strtolower($match['key']),
                        strlen($value),
                    ];
                }
            }
        }
    }
}

$uniqueFindings = [];
foreach ($findings as $finding) {
    $uniqueFindings[implode('|', $finding)] = $finding;
}
$findings = array_values($uniqueFindings);

if ($findings !== []) {
    fwrite(STDERR, "Secret scan failed. Redacted findings:\n");

    foreach ($findings as [$file, $line, $rule, $key, $length]) {
        fwrite(STDERR, sprintf("- %s:%d rule=%s key=%s value_length=%d\n", $file, $line, $rule, $key, $length));
    }

    fwrite(STDERR, "Remove the value, replace it with a placeholder, and rotate it if it was ever live.\n");
    exit(1);
}

echo "Secret scan passed: no obvious committed secrets found in scanned files.\n";

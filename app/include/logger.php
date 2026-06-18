<?php

declare(strict_types=1);

/**
 * Emit a structured application event as one JSON line to APP_LOG_FILE
 * (default /var/log/app/events.log). Promtail tails this file and ships it
 * to Loki so the Grafana dashboard can show auth/reservation/error events.
 *
 * The line is written with @ + LOCK_EX so a missing/unwritable log directory
 * (e.g. when running outside Docker) never breaks the application.
 *
 * @param array<string, mixed> $context
 */
function app_log(string $event, string $level = 'info', array $context = []): void
{
    $logFile = getenv('APP_LOG_FILE');
    if ($logFile === false || $logFile === '') {
        $logFile = '/var/log/app/events.log';
    }

    $record = array_merge(
        [
            'ts'      => date('c'),
            'event'   => $event,
            'level'   => $level,
            'ip'      => $_SERVER['REMOTE_ADDR'] ?? '-',
            'user_id' => $_SESSION['IdClient'] ?? null,
        ],
        $context
    );

    $line = json_encode($record, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($line === false) {
        return;
    }

    @file_put_contents($logFile, $line . "\n", FILE_APPEND | LOCK_EX);
}

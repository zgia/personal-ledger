#!/usr/bin/env php
<?php

declare(strict_types=1);

putenv('DEPLOY_SECRET');
$state     = getenv('STATE_DIRECTORY');
$tag       = $argv[1] ?? '';
$timestamp = $argv[2] ?? '';
if (! $state || ! preg_match('/^v[0-9]+\.[0-9]+\.[0-9]+$/D', $tag)
             || ! preg_match('/^[1-9][0-9]{9}$/D', $timestamp) || abs(time() - (int) $timestamp) > 300) {
    exit(1);
}

// Keep the lock until deploy.sh exits and consume the timestamp even on failure.
$lock = fopen("$state/last-request", 'c+');
if (! $lock || ! flock($lock, LOCK_EX | LOCK_NB) || (int) $timestamp <= (int) fgets($lock)) {
    exit(1);
}
if (! rewind($lock) || fwrite($lock, $timestamp) !== strlen($timestamp) || ! fflush($lock)) {
    exit(1);
}

$process = proc_open(['./scripts/deploy.sh', $tag], [
    1 => ['file', "$state/last-deploy.log", 'w'],
    2 => ['redirect', 1],
], $pipes);
if (! $process || proc_close($process) !== 0) {
    exit(1);
}

echo "Deployed $tag\n";

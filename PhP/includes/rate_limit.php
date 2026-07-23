<?php
/**
 * Portal RPG Society — rate limiter (login attempts, sign-up submissions, ...).
 *
 * Unlike a long-running Python process, PHP starts fresh on every request —
 * there is no in-memory state to keep counts in. So this has to live on
 * disk. A JSON file guarded by flock() keeps the read-modify-write atomic
 * across concurrent requests, which a hand-rolled read+write without
 * locking would not.
 *
 * $scope namespaces the counter (e.g. 'login' vs 'signup') so unrelated
 * actions from the same IP don't share — or exhaust — each other's budget.
 */

define('RATE_LIMIT_FILE', __DIR__ . '/../data/rate_limit.json');

const RL_MAX_ATTEMPTS = 3;
const RL_WINDOW_SECONDS = 60;

function rl_prune($timestamps, $now) {
    return array_values(array_filter($timestamps, fn($t) => $now - $t < RL_WINDOW_SECONDS));
}

function rl_key($scope, $ip) {
    return $scope . ':' . $ip;
}

function rl_ensure_file() {
    $dir = dirname(RATE_LIMIT_FILE);
    if (!is_dir($dir)) {
        mkdir($dir, 0770, true);
    }
    if (!file_exists(RATE_LIMIT_FILE)) {
        file_put_contents(RATE_LIMIT_FILE, '{}');
    }
}

function is_rate_limited($ip, $scope = 'login') {
    rl_ensure_file();
    $fh = fopen(RATE_LIMIT_FILE, 'r');
    flock($fh, LOCK_SH);
    $data = json_decode(stream_get_contents($fh), true) ?: [];
    flock($fh, LOCK_UN);
    fclose($fh);
    $timestamps = rl_prune($data[rl_key($scope, $ip)] ?? [], time());
    return count($timestamps) >= RL_MAX_ATTEMPTS;
}

function record_failed_attempt($ip, $scope = 'login') {
    rl_ensure_file();
    $fh = fopen(RATE_LIMIT_FILE, 'c+');
    flock($fh, LOCK_EX);
    $data = json_decode(stream_get_contents($fh), true) ?: [];
    $now = time();
    $key = rl_key($scope, $ip);
    $timestamps = rl_prune($data[$key] ?? [], $now);
    $timestamps[] = $now;
    $data[$key] = $timestamps;
    ftruncate($fh, 0);
    rewind($fh);
    fwrite($fh, json_encode($data));
    flock($fh, LOCK_UN);
    fclose($fh);
}

function reset_attempts($ip, $scope = 'login') {
    rl_ensure_file();
    $fh = fopen(RATE_LIMIT_FILE, 'c+');
    flock($fh, LOCK_EX);
    $data = json_decode(stream_get_contents($fh), true) ?: [];
    unset($data[rl_key($scope, $ip)]);
    ftruncate($fh, 0);
    rewind($fh);
    fwrite($fh, json_encode($data));
    flock($fh, LOCK_UN);
    fclose($fh);
}

function seconds_until_retry($ip, $scope = 'login') {
    rl_ensure_file();
    $fh = fopen(RATE_LIMIT_FILE, 'r');
    flock($fh, LOCK_SH);
    $data = json_decode(stream_get_contents($fh), true) ?: [];
    flock($fh, LOCK_UN);
    fclose($fh);
    $now = time();
    $timestamps = rl_prune($data[rl_key($scope, $ip)] ?? [], $now);
    if (empty($timestamps)) {
        return 0;
    }
    return max(0, RL_WINDOW_SECONDS - ($now - min($timestamps)) + 1);
}

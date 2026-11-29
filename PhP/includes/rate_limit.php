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

/** Per-scope [max attempts, window in seconds]; scopes not listed use the defaults above. */
const RL_LIMITS = [
    'signup' => [3, 3600], // 3 sign-ups per hour per IP
];

function rl_limits($scope) {
    return RL_LIMITS[$scope] ?? [RL_MAX_ATTEMPTS, RL_WINDOW_SECONDS];
}

function rl_prune($timestamps, $now, $window = RL_WINDOW_SECONDS) {
    return array_values(array_filter($timestamps, fn($t) => $now - $t < $window));
}

function rl_key($scope, $ip) {
    return $scope . ':' . $ip;
}

/**
 * Drops every timestamp older than its scope's window, and every key left empty.
 * Run on each write, so an IP is gone from the file as soon as its window has passed
 * (at most an hour) — the file stays small and IP addresses are not kept for longer than needed.
 */
function rl_cleanup($data, $now) {
    $clean = [];
    foreach ($data as $key => $timestamps) {
        $scope = strstr($key, ':', true);
        $kept = is_array($timestamps) ? rl_prune($timestamps, $now, rl_limits($scope === false ? '' : $scope)[1]) : [];
        if ($kept) {
            $clean[$key] = $kept;
        }
    }
    return $clean;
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
    [$max, $window] = rl_limits($scope);
    $timestamps = rl_prune($data[rl_key($scope, $ip)] ?? [], time(), $window);
    return count($timestamps) >= $max;
}

function record_failed_attempt($ip, $scope = 'login') {
    rl_ensure_file();
    $fh = fopen(RATE_LIMIT_FILE, 'c+');
    flock($fh, LOCK_EX);
    $data = json_decode(stream_get_contents($fh), true) ?: [];
    $now = time();
    $key = rl_key($scope, $ip);
    $data = rl_cleanup($data, $now);
    $data[$key] = array_merge($data[$key] ?? [], [$now]);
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
    $data = rl_cleanup(json_decode(stream_get_contents($fh), true) ?: [], time());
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
    $window = rl_limits($scope)[1];
    $timestamps = rl_prune($data[rl_key($scope, $ip)] ?? [], $now, $window);
    if (empty($timestamps)) {
        return 0;
    }
    return max(0, $window - ($now - min($timestamps)) + 1);
}

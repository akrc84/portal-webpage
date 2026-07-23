"""
Portal RPG Society — simple in-memory login rate limiter.

Tracks failed login attempts per IP address in a sliding window. Not shared
across multiple worker processes — fine for this app's scale (single dev
server / small deployment).
"""

import threading
import time

MAX_ATTEMPTS = 3
WINDOW_SECONDS = 60

_lock = threading.Lock()
_failed_attempts = {}  # ip -> [timestamp, ...]


def _prune(ip, now):
    timestamps = [t for t in _failed_attempts.get(ip, []) if now - t < WINDOW_SECONDS]
    _failed_attempts[ip] = timestamps
    return timestamps


def is_rate_limited(ip):
    now = time.time()
    with _lock:
        return len(_prune(ip, now)) >= MAX_ATTEMPTS


def record_failed_attempt(ip):
    now = time.time()
    with _lock:
        timestamps = _prune(ip, now)
        timestamps.append(now)
        _failed_attempts[ip] = timestamps


def reset_attempts(ip):
    with _lock:
        _failed_attempts.pop(ip, None)


def seconds_until_retry(ip):
    now = time.time()
    with _lock:
        timestamps = _prune(ip, now)
        if not timestamps:
            return 0
        return max(0, int(WINDOW_SECONDS - (now - min(timestamps))) + 1)

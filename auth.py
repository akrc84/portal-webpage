"""
Portal RPG Society — user store, password hashing, and role permissions.

Users are persisted as JSON on disk (data/users.json). Passwords are never
stored in plain text — only a salted hash (Werkzeug's PBKDF2 implementation).
"""

import json
import os
import secrets

from werkzeug.security import check_password_hash, generate_password_hash

DATA_DIR = os.path.join(os.path.dirname(os.path.abspath(__file__)), "data")
USERS_FILE = os.path.join(DATA_DIR, "users.json")
SECRET_KEY_FILE = os.path.join(DATA_DIR, "secret_key.txt")

ROLES = ("Player", "GM", "Admin")
DEFAULT_ADMIN_USERNAME = "admin"


def _ensure_data_dir():
    os.makedirs(DATA_DIR, exist_ok=True)


def get_secret_key():
    """Flask session signing key — generated once, then reused across restarts."""
    _ensure_data_dir()
    if os.path.exists(SECRET_KEY_FILE):
        with open(SECRET_KEY_FILE, "r", encoding="utf-8") as f:
            key = f.read().strip()
            if key:
                return key
    key = secrets.token_hex(32)
    with open(SECRET_KEY_FILE, "w", encoding="utf-8") as f:
        f.write(key)
    return key


def load_users():
    _ensure_data_dir()
    if not os.path.exists(USERS_FILE):
        temp_password = secrets.token_urlsafe(9)
        users = {
            DEFAULT_ADMIN_USERNAME: {
                "password_hash": generate_password_hash(temp_password),
                "role": "Admin",
            }
        }
        save_users(users)
        print("=" * 64)
        print("No users.json found — created a default Admin account:")
        print(f"  username: {DEFAULT_ADMIN_USERNAME}")
        print(f"  password: {temp_password}")
        print("Log in and change this password as soon as possible.")
        print("=" * 64)
        return users
    with open(USERS_FILE, "r", encoding="utf-8") as f:
        return json.load(f)


def save_users(users):
    _ensure_data_dir()
    with open(USERS_FILE, "w", encoding="utf-8") as f:
        json.dump(users, f, indent=2, ensure_ascii=False)


def verify_login(username, password):
    """Returns the user's role on success, None on bad username/password."""
    if not username or not password:
        return None
    users = load_users()
    user = users.get(username)
    if not user or not check_password_hash(user["password_hash"], password):
        return None
    return user["role"]


def list_users():
    users = load_users()
    return [{"username": u, "role": info["role"]} for u, info in sorted(users.items())]


def set_user_role(username, role):
    if role not in ROLES:
        raise ValueError("Invalid role")
    users = load_users()
    if username not in users:
        raise ValueError("Unknown user")
    users[username]["role"] = role
    save_users(users)


def create_user(username, password, role):
    username = (username or "").strip()
    if not username or not password:
        raise ValueError("Username and password are required")
    if role not in ROLES:
        raise ValueError("Invalid role")
    users = load_users()
    if username in users:
        raise ValueError("A user with that username already exists")
    users[username] = {
        "password_hash": generate_password_hash(password),
        "role": role,
    }
    save_users(users)


def change_password(username, new_password):
    if not new_password:
        raise ValueError("Password cannot be empty")
    users = load_users()
    if username not in users:
        raise ValueError("Unknown user")
    users[username]["password_hash"] = generate_password_hash(new_password)
    save_users(users)


def can_create_events(role):
    return role in ("GM", "Admin")


def can_manage_users(role):
    return role == "Admin"

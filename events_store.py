"""
Portal RPG Society — persisted store for GM/Admin-created events.

Kept separate from translations.py: translations.py holds the site's static,
bilingual copy, while this file holds mutable data created at runtime through
the Manage area.
"""

import json
import os

DATA_DIR = os.path.join(os.path.dirname(os.path.abspath(__file__)), "data")
EVENTS_FILE = os.path.join(DATA_DIR, "events.json")


def load_dynamic_events():
    if not os.path.exists(EVENTS_FILE):
        return []
    with open(EVENTS_FILE, "r", encoding="utf-8") as f:
        return json.load(f)


def add_dynamic_event(day, month, name, detail):
    events = load_dynamic_events()
    events.append({"day": day, "month": month, "name": name, "detail": detail})
    os.makedirs(DATA_DIR, exist_ok=True)
    with open(EVENTS_FILE, "w", encoding="utf-8") as f:
        json.dump(events, f, indent=2, ensure_ascii=False)
    return events

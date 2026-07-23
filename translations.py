"""
Portal RPG Society — translated text and content (EN / SL)
"""

DEFAULT_LANG = "en"

# ── Translated static text ───────────────────────────────────────────────────
TXT = {
    "en": {
        "meta_description":
            "Portal RPG Society — Gather your party and enter the realm. "
            "Tabletop RPG club for adventurers of all experience levels.",
        "tagline": "Est. in the Age of Legends",
        "nav": [
            ("Home", "/"), ("About", "/#about"), ("Events", "/#events"),
            ("Campaigns", "/#campaigns"), ("Gallery", "/#gallery"),
            ("Join Us", "/#join"), ("Contact", "/#contact"),
        ],
        "hero_title": ["Enter the Realm.", "Shape Your Legend."],
        "hero_text":
            "We are Portal — a society of storytellers, tacticians, and "
            "world-builders. Whether you carry a ten-sided die or have never "
            "rolled in your life, there is a seat at our table.",
        "btn_join_fellowship": "Join the Fellowship",
        "btn_see_events": "See Events",
        "about_title": "Who We Are",
        "lore_quote":
            "“Beyond the portal lies everything that ever was impossible — "
            "until the dice hit the table.”",
        "lore_attr": "— The Charter of Portal, Founding Session",
        "events_title": "Forthcoming Quests",
        "btn_full_calendar": "Full Events Calendar",
        "campaigns_title": "Active Campaigns",
        "campaign_meta": "System: {system} | GM: {gm}",
        "btn_apply_seat": "Apply for a seat ›",
        "gallery_title": "Hall of Chronicles",
        "gallery_subtitle":
            "Legends captured in parchment and pixel — portraits, "
            "maps, and memorable moments from the table.",
        "btn_enter_gallery": "Enter the Gallery",
        "join_title": "Answer the Call",
        "join_subtitle":
            "Membership is open to all. Fill out the scroll below and "
            "a member of the Council will contact you before the next session.",
        "label_first": "Given Name",
        "label_last": "Surname",
        "label_email": "Raven-Post Address",
        "label_exp": "Experience Level",
        "label_msg": "Your Tale (optional)",
        "placeholder_first": "Aldric",
        "placeholder_last": "Ironmantle",
        "placeholder_email": "hero@example.com",
        "placeholder_msg": "Tell us what draws you to the table...",
        "exp_placeholder": "— Choose your path —",
        "exp_options": [
            {"label": "Complete Novice (never rolled a die)", "value": "novice"},
            {"label": "Apprentice (a few sessions)", "value": "apprentice"},
            {"label": "Seasoned Adventurer", "value": "seasoned"},
            {"label": "Veteran (5+ years)", "value": "veteran"},
            {"label": "Dungeon Master seeking players", "value": "dm"},
        ],
        "btn_send_scroll": "Send the Scroll",
        "default_name": "Adventurer",
        "confirmation":
            "The scroll has been received, {name}. "
            "The Council shall summon you before the next session. "
            "Prepare your dice.",
        "footer_links": [
            ("Home", "/"), ("About", "/#about"), ("Events", "/#events"),
            ("Campaigns", "/#campaigns"), ("Gallery", "/#gallery"),
            ("Join Us", "/#join"), ("Contact", "/#contact"),
            ("Code of Conduct", "/"), ("Privacy", "/"),
        ],
        "footer_address": "📍 Student Union, Room 4B · Every Wednesday, 6:00 PM · ",
        "footer_copy": "© {year} Portal RPG Society. All rights reserved. Roll for initiative.",
        "lang_options": [{"label": "EN", "value": "en"}, {"label": "SVN", "value": "sl"}],
        "lang_aria": "Language selector",
        "nav_login": "Login",
        "nav_manage": "Manage",
        "nav_logout": "Logout",
        "login_title": "Enter the Council Chamber",
        "login_subtitle": "Members of the Council may sign in below.",
        "login_username_label": "Username",
        "login_password_label": "Password",
        "login_button": "Sign In",
        "login_error": "Invalid username or password.",
        "login_rate_limited": "Too many failed attempts.",
        "welcome_back": "Welcome back, {username} — role: {role_label}.",
        "manage_title": "Council Chamber",
        "readonly_notice": "Your account has read-only access. There is nothing to manage here yet.",
        "create_event_title": "Announce a New Quest",
        "event_day_label": "Day",
        "event_month_label": "Month",
        "event_name_label": "Event Name",
        "event_detail_label": "Location / Time",
        "event_add_button": "Post Event",
        "event_missing_fields": "Please fill in all fields before posting.",
        "event_added": "Event posted to the calendar.",
        "dynamic_events_title": "Events You've Posted",
        "no_dynamic_events": "No events posted yet.",
        "users_title": "Manage Members",
        "username_col": "Username",
        "role_col": "Role",
        "role_saved": "Saved.",
        "role_save_button": "Save",
        "add_user_title": "Recruit a New Member",
        "add_user_username_label": "Username",
        "add_user_password_label": "Temporary Password",
        "add_user_role_label": "Role",
        "add_user_button": "Add Member",
        "add_user_success": "Member added.",
        "add_user_error_exists": "That username is already taken.",
        "add_user_error_missing": "Username and password are required.",
    },
    "sl": {
        "meta_description":
            "Društvo Portal — Zberi svojo druščino in vstopi v kraljestvo. "
            "Klub namiznih iger vlog za pustolovce vseh stopenj izkušenj.",
        "tagline": "Ustanovljeno v dobi legend",
        "nav": [
            ("Domov", "/"), ("O nas", "/#about"), ("Dogodki", "/#events"),
            ("Kampanje", "/#campaigns"), ("Galerija", "/#gallery"),
            ("Pridruži se", "/#join"), ("Kontakt", "/#contact"),
        ],
        "hero_title": ["Vstopi v kraljestvo.", "Oblikuj svojo legendo."],
        "hero_text":
            "Smo Portal — društvo pripovedovalcev zgodb, taktikov in "
            "graditeljev svetov. Ne glede na to, ali s seboj nosiš "
            "deseterokotno kocko ali še nikoli nisi vrgel kocke, je za "
            "našo mizo prostor tudi zate.",
        "btn_join_fellowship": "Pridruži se druščini",
        "btn_see_events": "Poglej dogodke",
        "about_title": "Kdo smo",
        "lore_quote":
            "„Onkraj portala leži vse, kar je bilo kdaj nemogoče — "
            "dokler kocke ne padejo na mizo.“",
        "lore_attr": "— Listina Portala, Ustanovna seja",
        "events_title": "Prihajajoči pohodi",
        "btn_full_calendar": "Celoten koledar dogodkov",
        "campaigns_title": "Aktivne kampanje",
        "campaign_meta": "Sistem: {system} | VI: {gm}",
        "btn_apply_seat": "Prijavi se za mesto ›",
        "gallery_title": "Dvorana kronik",
        "gallery_subtitle":
            "Legende, ujete v pergament in piksle — portreti, "
            "zemljevidi in nepozabni trenutki izza mize.",
        "btn_enter_gallery": "Vstopi v galerijo",
        "join_title": "Odzovi se na klic",
        "join_subtitle":
            "Članstvo je odprto za vse. Izpolni spodnji zvitek in "
            "član Sveta te bo kontaktiral pred naslednjo sejo.",
        "label_first": "Ime",
        "label_last": "Priimek",
        "label_email": "Naslov vranje pošte",
        "label_exp": "Stopnja izkušenj",
        "label_msg": "Tvoja zgodba (neobvezno)",
        "placeholder_first": "Aldric",
        "placeholder_last": "Ironmantle",
        "placeholder_email": "junak@example.com",
        "placeholder_msg": "Povej nam, kaj te vleče k mizi ...",
        "exp_placeholder": "— Izberi svojo pot —",
        "exp_options": [
            {"label": "Popolni novinec (še nikoli nisem vrgel kocke)", "value": "novice"},
            {"label": "Vajenec (nekaj sej)", "value": "apprentice"},
            {"label": "Izkušen pustolovec", "value": "seasoned"},
            {"label": "Veteran (5+ let)", "value": "veteran"},
            {"label": "Vodja iger, ki išče igralce", "value": "dm"},
        ],
        "btn_send_scroll": "Pošlji zvitek",
        "default_name": "Pustolovec",
        "confirmation":
            "Zvitek je bil prejet, {name}. "
            "Svet te bo poklical pred naslednjo sejo. "
            "Pripravi svoje kocke.",
        "footer_links": [
            ("Domov", "/"), ("O nas", "/#about"), ("Dogodki", "/#events"),
            ("Kampanje", "/#campaigns"), ("Galerija", "/#gallery"),
            ("Pridruži se", "/#join"), ("Kontakt", "/#contact"),
            ("Kodeks ravnanja", "/"), ("Zasebnost", "/"),
        ],
        "footer_address": "📍 Študentski dom, Soba 4B · Vsako sredo ob 18.00 · ",
        "footer_copy": "© {year} Društvo Portal. Vse pravice pridržane. Vrzi kocko za iniciativo.",
        "lang_options": [{"label": "EN", "value": "en"}, {"label": "SVN", "value": "sl"}],
        "lang_aria": "Izbira jezika",
        "nav_login": "Prijava",
        "nav_manage": "Upravljanje",
        "nav_logout": "Odjava",
        "login_title": "Vstopi v Svet",
        "login_subtitle": "Člani Sveta se lahko prijavijo spodaj.",
        "login_username_label": "Uporabniško ime",
        "login_password_label": "Geslo",
        "login_button": "Prijava",
        "login_error": "Napačno uporabniško ime ali geslo.",
        "login_rate_limited": "Preveč neuspešnih poskusov.",
        "welcome_back": "Dobrodošel nazaj, {username} — vloga: {role_label}.",
        "manage_title": "Svet Portala",
        "readonly_notice": "Tvoj račun ima samo bralni dostop. Tukaj trenutno ni ničesar za upravljati.",
        "create_event_title": "Razglasi nov pohod",
        "event_day_label": "Dan",
        "event_month_label": "Mesec",
        "event_name_label": "Ime dogodka",
        "event_detail_label": "Lokacija / Čas",
        "event_add_button": "Objavi dogodek",
        "event_missing_fields": "Prosimo, izpolni vsa polja pred objavo.",
        "event_added": "Dogodek je bil objavljen na koledarju.",
        "dynamic_events_title": "Dogodki, ki si jih objavil",
        "no_dynamic_events": "Še ni objavljenih dogodkov.",
        "users_title": "Upravljanje članov",
        "username_col": "Uporabniško ime",
        "role_col": "Vloga",
        "role_saved": "Shranjeno.",
        "role_save_button": "Shrani",
        "add_user_title": "Novači novega člana",
        "add_user_username_label": "Uporabniško ime",
        "add_user_password_label": "Začasno geslo",
        "add_user_role_label": "Vloga",
        "add_user_button": "Dodaj člana",
        "add_user_success": "Član dodan.",
        "add_user_error_exists": "To uporabniško ime je že zasedeno.",
        "add_user_error_missing": "Uporabniško ime in geslo sta obvezna.",
    },
}

# ── Role display labels (stored role values stay "Player" / "GM" / "Admin") ──
ROLE_LABELS = {
    "en": {"Player": "Player", "GM": "GM", "Admin": "Admin"},
    "sl": {"Player": "Igralec", "GM": "VI", "Admin": "Skrbnik"},
}

# ── Translated content data ───────────────────────────────────────────────────
EVENTS = {
    "en": [
        {"day": "20", "month": "Jun", "name": "One-Shot: Tomb of the Serpent Kings",
         "detail": "Room 4B, Student Union — 6:00 PM"},
        {"day": "27", "month": "Jun", "name": "Campaign Night — The Shattered Coast",
         "detail": "Room 4B, Student Union — 6:00 PM"},
        {"day": "04", "month": "Jul", "name": "New Members Welcome Session",
         "detail": "Main Hall, Building C — 5:30 PM"},
        {"day": "11", "month": "Jul", "name": "GM Workshop: Crafting Dark Dungeons",
         "detail": "Room 4B, Student Union — 7:00 PM"},
    ],
    "sl": [
        {"day": "20", "month": "jun", "name": "Enkratna igra: Grobnica kačjih kraljev",
         "detail": "Soba 4B, Študentski dom — 18.00"},
        {"day": "27", "month": "jun", "name": "Kampanjski večer — Razbita obala",
         "detail": "Soba 4B, Študentski dom — 18.00"},
        {"day": "04", "month": "jul", "name": "Sprejemna seja za nove člane",
         "detail": "Velika dvorana, Stavba C — 17.30"},
        {"day": "11", "month": "jul", "name": "Delavnica za VI: Oblikovanje temačnih ječ",
         "detail": "Soba 4B, Študentski dom — 19.00"},
    ],
}

FEATURE_CARDS = {
    "en": [
        {
            "icon": "🛡️", "title": "All Systems Welcome",
            "text": "From D&D 5e and Old-School Essentials to Call of Cthulhu, Mothership, "
                    "and beyond — our GMs run it all. If it has dice and drama, we play it.",
            "link": "#", "link_label": "Browse our systems ›",
        },
        {
            "icon": "📜", "title": "Epic Campaigns",
            "text": "Embark on long-form adventures spanning months of sessions. Our ongoing "
                    "campaigns weave player choices into living, breathing worlds of peril and glory.",
            "link": "#campaigns", "link_label": "View campaigns ›",
        },
        {
            "icon": "⚔️", "title": "One-Shot Nights",
            "text": "No long commitment? No problem. Drop into a self-contained adventure "
                    "on any Wednesday night and walk out a hero — or a cautionary tale.",
            "link": "#events", "link_label": "Next one-shot ›",
        },
        {
            "icon": "🧙", "title": "GM Forge",
            "text": "Aspiring Dungeon Masters receive mentorship, resources, and a sandbox "
                    "table to trial new worlds before unleashing them on an unsuspecting party.",
            "link": "#", "link_label": "Forge your world ›",
        },
        {
            "icon": "🐉", "title": "Annual Convention",
            "text": "PortalCon — our end-of-year mega-event — packs three days of back-to-back "
                    "RPGs, mini-painting contests, cosplay, and legendary banquets.",
            "link": "#", "link_label": "Learn about PortalCon ›",
        },
        {
            "icon": "📚", "title": "Vault of Tomes",
            "text": "Members gain access to our ever-growing library of rulebooks, adventure "
                    "modules, and sourcebooks. No need to buy what you can borrow.",
            "link": "#", "link_label": "Browse the vault ›",
        },
    ],
    "sl": [
        {
            "icon": "🛡️", "title": "Vsi sistemi dobrodošli",
            "text": "Od D&D 5e in Old-School Essentials do Call of Cthulhu, Mothership "
                    "in še dlje — naši vodje iger vodijo prav vse. Če ima kocke in dramo, to igramo.",
            "link": "#", "link_label": "Prebrskaj naše sisteme ›",
        },
        {
            "icon": "📜", "title": "Epske kampanje",
            "text": "Podaj se na dolge pustolovščine, ki se raztezajo čez mesece sej. "
                    "Naše tekoče kampanje vpletajo odločitve igralcev v žive, dihajoče svetove nevarnosti in slave.",
            "link": "#campaigns", "link_label": "Poglej kampanje ›",
        },
        {
            "icon": "⚔️", "title": "Enkratni večeri",
            "text": "Brez dolgoročnih zavez? Ni problema. Pridruži se samostojni pustolovščini "
                    "kateri koli sredin večer in odidi kot junak — ali kot svarilen zgled.",
            "link": "#events", "link_label": "Naslednji enkratni dogodek ›",
        },
        {
            "icon": "🧙", "title": "Kovačnica vodij iger",
            "text": "Bodoči vodje iger prejmejo mentorstvo, vire in peskovniško mizo za "
                    "preizkušanje novih svetov, preden jih spustijo na nič hudega sluteče igralce.",
            "link": "#", "link_label": "Skuj svoj svet ›",
        },
        {
            "icon": "🐉", "title": "Letna konvencija",
            "text": "PortalCon — naš mega dogodek ob koncu leta — ponuja tri dni igranja vlog "
                    "v nizu, tekmovanja v slikanju miniatur, kostumografijo in legendarne gostije.",
            "link": "#", "link_label": "Izvedi več o PortalConu ›",
        },
        {
            "icon": "📚", "title": "Trezor knjig",
            "text": "Člani dobijo dostop do naše vedno rastoče knjižnice pravilnikov, "
                    "pustolovskih modulov in virov. Ni ti treba kupiti tega, kar si lahko izposodiš.",
            "link": "#", "link_label": "Prebrskaj trezor ›",
        },
    ],
}

CAMPAIGNS = {
    "en": [
        {
            "icon": "🌑", "title": "The Shattered Coast",
            "system": "D&D 5e", "gm": "Siobhán R.",
            "text": "A fractured empire, warring sea-princes, and a drowned god stirring "
                    "beneath black waves. Six sessions in — seats full.",
            "open": False,
        },
        {
            "icon": "☠️", "title": "Iron Crypts of Vornak",
            "system": "Old-School Essentials", "gm": "Declan M.",
            "text": "Lethal old-school dungeon-crawl. Bring torches, ten-foot poles, "
                    "and a spare character sheet. Currently seeking two brave souls.",
            "open": True,
        },
        {
            "icon": "🔮", "title": "Stars Without Number: Rift Station",
            "system": "Stars Without Number", "gm": "Aoife T.",
            "text": "Sci-fi sandbox on the edge of explored space. Corporate espionage "
                    "meets alien archaeology. One seat open.",
            "open": True,
        },
    ],
    "sl": [
        {
            "icon": "🌑", "title": "Razbita obala",
            "system": "D&D 5e", "gm": "Siobhán R.",
            "text": "Razdrobljeno cesarstvo, sprti morski princi in utopljeni bog, "
                    "ki se prebuja pod črnimi valovi. Šest sej v igro — mesta zasedena.",
            "open": False,
        },
        {
            "icon": "☠️", "title": "Železne grobnice Vornaka",
            "system": "Old-School Essentials", "gm": "Declan M.",
            "text": "Smrtonosen staromoden pohod po ječah. Prinesi baklo, deseterometrsko "
                    "palico in rezervni list lika. Trenutno iščemo dve pogumni duši.",
            "open": True,
        },
        {
            "icon": "🔮", "title": "Stars Without Number: Postaja Razpoke",
            "system": "Stars Without Number", "gm": "Aoife T.",
            "text": "Znanstvenofantastični peskovnik na robu raziskanega vesolja. "
                    "Korporacijsko vohunjenje se sreča z vesoljsko arheologijo. Eno mesto prosto.",
            "open": True,
        },
    ],
}

GALLERY = {
    "en": [
        {"icon": "🗺️", "label": "The Shattered Coast Map"},
        {"icon": "⚔️", "label": "Battle of the Iron Gate"},
        {"icon": "🐉", "label": "Encounter: Vornak's Lair"},
        {"icon": "🏰", "label": "Siege of Dusk Hold"},
        {"icon": "📜", "label": "Scroll of the Fallen Kings"},
        {"icon": "🔥", "label": "PortalCon 2025 Highlights"},
    ],
    "sl": [
        {"icon": "🗺️", "label": "Zemljevid Razbite obale"},
        {"icon": "⚔️", "label": "Bitka pri Železnih vratih"},
        {"icon": "🐉", "label": "Srečanje: Vornakov brlog"},
        {"icon": "🏰", "label": "Obleganje Mračne trdnjave"},
        {"icon": "📜", "label": "Zvitek padlih kraljev"},
        {"icon": "🔥", "label": "Vrhunci PortalCona 2025"},
    ],
}

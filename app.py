"""
Portal RPG Society — Dash Application
80s DnD / Conan the Barbarian theme
"""

from datetime import datetime

import dash
from dash import html, dcc, Input, Output, State, callback, MATCH
from dash.exceptions import PreventUpdate
from flask import session, request

import auth
import events_store
import rate_limit
from translations import (
    DEFAULT_LANG, TXT, ROLE_LABELS,
    EVENTS, FEATURE_CARDS, CAMPAIGNS, GALLERY,
)

CURRENT_YEAR = datetime.now().year

# ── App init ────────────────────────────────────────────────────────────────
app = dash.Dash(
    __name__,
    title="Portal RPG Society",
    update_title=None,
    meta_tags=[
        {"name": "viewport", "content": "width=device-width, initial-scale=1.0"},
        {"name": "description", "content": TXT["en"]["meta_description"]},
    ],
)
server = app.server  # expose Flask server for production deployment
server.secret_key = auth.get_secret_key()
# Login/Manage components aren't in the layout until their page is rendered.
app.config.suppress_callback_exceptions = True


# ── Component builders ───────────────────────────────────────────────────────
def hr_rune():
    return html.Div(className="hr-rune", **{"aria-hidden": "true"})


def section_rule():
    return html.Div(className="section-rule")


def feature_card(card):
    children = [
        html.Span(card["icon"], className="card-icon",
                  role="img", **{"aria-label": card["title"]}),
        html.H3(card["title"], className="card-title"),
        html.P(card["text"], className="card-text"),
    ]
    if card.get("link_label"):
        children.append(
            html.A(card["link_label"], href=card["link"], className="card-link")
        )
    return html.Article(children, className="feature-card")


def event_item(ev):
    return html.Li(
        [
            html.Div(
                [
                    html.Span(ev["day"],   className="event-day"),
                    html.Span(ev["month"], className="event-month"),
                ],
                className="event-date",
            ),
            html.Div(
                [
                    html.P(ev["name"],           className="event-name"),
                    html.P(f"📍 {ev['detail']}", className="event-detail"),
                ],
                className="event-info",
            ),
        ],
        className="event-item",
    )


def campaign_card(c, t):
    children = [
        html.Span(c["icon"], className="card-icon"),
        html.H3(c["title"], className="card-title"),
        html.P(
            [html.Em(t["campaign_meta"].format(system=c["system"], gm=c["gm"])),
             html.Br(), c["text"]],
            className="card-text",
        ),
    ]
    if c["open"]:
        children.append(html.A(t["btn_apply_seat"], href="#join", className="card-link"))
    return html.Article(children, className="feature-card")


def gallery_thumb(item):
    return html.Div(
        [
            html.Span(item["icon"], className="card-icon-lg"),
            html.P(item["label"], className="gallery-label"),
        ],
        className="feature-card gallery-thumb",
    )


def form_field(label_text, field_id, field):
    return html.Div(
        [html.Label(label_text, htmlFor=field_id, className="rune-label"), field]
    )


def footer_nav_list(items):
    lis = [html.Li(html.A(label, href=href)) for label, href in items]
    return html.Ul(lis, className="footer-links")


def main_nav(t, username):
    lis = []
    for i, (label, href) in enumerate(t["nav"]):
        attrs = {"aria-current": "page"} if i == 0 else {}
        cls = "active" if i == 0 else None
        lis.append(html.Li(html.A(label, href=href, className=cls, **attrs)))
    if username:
        lis.append(html.Li(dcc.Link(t["nav_manage"], href="/manage")))
        lis.append(
            html.Li(html.Button(t["nav_logout"], id="logout-btn", n_clicks=0,
                                 className="nav-logout-btn"))
        )
    else:
        lis.append(html.Li(dcc.Link(t["nav_login"], href="/login")))
    return html.Ul(lis)


# ── Page shell (header / nav / footer, shared by every route) ───────────────
def build_shell(lang, username, main_children):
    t = TXT[lang]
    return [
        html.Header(
            [
                html.P(t["tagline"], className="site-tagline"),
                hr_rune(),
                html.Img(
                    src="/assets/img/drustvo-portal-logo-majca2.webp",
                    alt="Portal RPG Society",
                    className="site-logo-img",
                ),
                hr_rune(),
            ],
            id="site-header",
            role="banner",
        ),
        html.Nav(
            main_nav(t, username),
            id="main-nav",
            role="navigation",
            **{"aria-label": "Main navigation"},
        ),
        *main_children,
        html.Footer(
            [
                html.Img(
                    src="/assets/img/drustvo-portal-logo-majca2.webp",
                    alt="Portal RPG Society",
                    className="footer-logo-img",
                ),
                html.Nav(
                    footer_nav_list(t["footer_links"]),
                    **{"aria-label": "Footer navigation"},
                ),
                html.P(
                    [
                        t["footer_address"],
                        html.A("portal@example.com",
                               href="mailto:portal@example.com",
                               style={"color": "var(--gold)",
                                      "textDecoration": "none"}),
                    ],
                    style={"color": "var(--steel)", "fontSize": ".8rem",
                           "margin": ".5rem 0", "opacity": ".7",
                           "fontStyle": "italic"},
                ),
                hr_rune(),
                html.P(
                    t["footer_copy"].format(year=CURRENT_YEAR),
                    className="footer-copy",
                ),
            ],
            id="contact",
            role="contentinfo",
            style={"marginTop": "auto", "background": "rgba(5,0,10,.95)",
                   "borderTop": "2px solid var(--gold)",
                   "padding": "2.5rem 1.5rem 1.5rem",
                   "textAlign": "center"},
        ),
    ]


# ── Home page content ────────────────────────────────────────────────────────
def build_home_content(lang):
    t = TXT[lang]
    all_events = EVENTS[lang] + events_store.load_dynamic_events()

    return [
        html.Section(
            html.Div(
                [
                    html.Span("⚔️", className="hero-seal",
                              role="img", **{"aria-label": "Portal seal"}),
                    html.H1(
                        [t["hero_title"][0], html.Br(), html.Em(t["hero_title"][1])],
                        className="hero-title",
                        id="hero-heading",
                    ),
                    html.P(t["hero_text"], className="hero-text"),
                    html.A(t["btn_join_fellowship"], href="#join",   className="btn-primary"),
                    html.A(t["btn_see_events"],      href="#events", className="btn-secondary"),
                ],
                className="hero-inner",
            ),
            id="hero",
            **{"aria-labelledby": "hero-heading"},
        ),

        html.Section(
            html.Div(
                [
                    html.H2(t["about_title"], className="section-title", id="about-heading"),
                    section_rule(),
                    html.Div(
                        [feature_card(c) for c in FEATURE_CARDS[lang]],
                        className="card-grid",
                    ),
                ],
                className="container",
            ),
            id="about",
            className="section-dark",
            **{"aria-labelledby": "about-heading"},
        ),

        html.Section(
            html.Div(
                [
                    html.P(t["lore_quote"], className="lore-quote"),
                    html.P(t["lore_attr"], className="lore-attr"),
                ],
                className="lore-block",
            ),
            className="section-clear",
            **{"aria-label": "Society motto"},
        ),

        html.Section(
            html.Div(
                [
                    html.H2(t["events_title"], className="section-title",
                            id="events-heading"),
                    section_rule(),
                    html.Ul(
                        [event_item(e) for e in all_events],
                        className="event-list",
                        role="list",
                    ),
                    html.P(
                        html.A(t["btn_full_calendar"], href="#",
                               className="btn-secondary"),
                        style={"textAlign": "center", "marginTop": "2rem"},
                    ),
                ],
                className="container",
            ),
            id="events",
            className="section-dark",
            **{"aria-labelledby": "events-heading"},
        ),

        html.Section(
            html.Div(
                [
                    html.H2(t["campaigns_title"], className="section-title",
                            id="campaigns-heading"),
                    section_rule(),
                    html.Div(
                        [campaign_card(c, t) for c in CAMPAIGNS[lang]],
                        className="card-grid",
                    ),
                ],
                className="container",
            ),
            id="campaigns",
            className="section-clear",
            **{"aria-labelledby": "campaigns-heading"},
        ),

        html.Section(
            html.Div(
                [
                    html.H2(t["gallery_title"], className="section-title",
                            id="gallery-heading"),
                    section_rule(),
                    html.P(
                        t["gallery_subtitle"],
                        style={"textAlign": "center", "fontStyle": "italic",
                               "opacity": ".7", "marginBottom": "2rem"},
                    ),
                    html.Div(
                        [gallery_thumb(g) for g in GALLERY[lang]],
                        style={"display": "grid",
                               "gridTemplateColumns": "repeat(auto-fit,minmax(160px,1fr))",
                               "gap": "1rem"},
                    ),
                    html.P(
                        html.A(t["btn_enter_gallery"], href="#", className="btn-secondary"),
                        style={"textAlign": "center", "marginTop": "2rem"},
                    ),
                ],
                className="container",
            ),
            id="gallery",
            className="section-dark",
            **{"aria-labelledby": "gallery-heading"},
        ),

        html.Section(
            html.Div(
                [
                    html.H2(t["join_title"], className="section-title",
                            id="join-heading"),
                    section_rule(),
                    html.P(
                        t["join_subtitle"],
                        style={"textAlign": "center", "marginBottom": "2rem",
                               "opacity": ".85", "fontStyle": "italic"},
                    ),
                    html.Div(
                        [
                            html.Div(
                                [
                                    form_field(
                                        t["label_first"], "f-name",
                                        dcc.Input(id="f-name", type="text",
                                                  placeholder=t["placeholder_first"],
                                                  className="rune-input"),
                                    ),
                                    form_field(
                                        t["label_last"], "f-surname",
                                        dcc.Input(id="f-surname", type="text",
                                                  placeholder=t["placeholder_last"],
                                                  className="rune-input"),
                                    ),
                                ],
                                style={"display": "grid",
                                       "gridTemplateColumns": "1fr 1fr",
                                       "gap": "1.1rem"},
                            ),
                            form_field(
                                t["label_email"], "f-email",
                                dcc.Input(id="f-email", type="email",
                                          placeholder=t["placeholder_email"],
                                          className="rune-input"),
                            ),
                            form_field(
                                t["label_exp"], "f-exp",
                                dcc.Dropdown(
                                    id="f-exp",
                                    options=t["exp_options"],
                                    placeholder=t["exp_placeholder"],
                                    className="rune-select",
                                    style={"background": "rgba(10,0,20,.9)",
                                           "border": "1px solid rgba(201,162,39,.4)",
                                           "color": "var(--bone)"},
                                ),
                            ),
                            form_field(
                                t["label_msg"], "f-msg",
                                dcc.Textarea(
                                    id="f-msg",
                                    placeholder=t["placeholder_msg"],
                                    className="rune-textarea",
                                    style={"minHeight": "100px"},
                                ),
                            ),
                            html.Div(
                                html.Button(
                                    t["btn_send_scroll"],
                                    id="join-submit",
                                    n_clicks=0,
                                    className="btn-primary",
                                ),
                                style={"textAlign": "center"},
                            ),
                            html.Div(id="join-confirmation"),
                        ],
                        style={"display": "grid", "gap": "1.1rem"},
                    ),
                ],
                className="container",
                style={"maxWidth": "680px"},
            ),
            id="join",
            className="section-clear",
            **{"aria-labelledby": "join-heading"},
        ),
    ]


# ── Login page content ───────────────────────────────────────────────────────
def build_login_content(lang):
    t = TXT[lang]
    return [
        html.Section(
            html.Div(
                [
                    html.H2(t["login_title"], className="section-title", id="login-heading"),
                    section_rule(),
                    html.P(
                        t["login_subtitle"],
                        style={"textAlign": "center", "marginBottom": "2rem",
                               "opacity": ".85", "fontStyle": "italic"},
                    ),
                    html.Div(
                        [
                            form_field(
                                t["login_username_label"], "login-username",
                                dcc.Input(id="login-username", type="text",
                                          className="rune-input"),
                            ),
                            form_field(
                                t["login_password_label"], "login-password",
                                dcc.Input(id="login-password", type="password",
                                          className="rune-input"),
                            ),
                            html.Div(
                                html.Button(t["login_button"], id="login-submit",
                                            n_clicks=0, className="btn-primary"),
                                style={"textAlign": "center"},
                            ),
                            html.Div(id="login-error", className="form-error"),
                        ],
                        style={"display": "grid", "gap": "1.1rem"},
                    ),
                ],
                className="container",
                style={"maxWidth": "420px"},
            ),
            id="login",
            className="section-clear",
            **{"aria-labelledby": "login-heading"},
        ),
    ]


# ── Manage (Council Chamber) page content ────────────────────────────────────
def render_dynamic_events_list(events, t):
    if not events:
        return html.P(t["no_dynamic_events"], style={"opacity": ".7", "fontStyle": "italic"})
    return html.Ul([event_item(e) for e in events], className="event-list", role="list")


def build_event_form(t):
    return html.Div(
        [
            html.H3(t["create_event_title"], className="card-title", style={"marginTop": "2.5rem"}),
            html.Div(
                [
                    html.Div(
                        [
                            form_field(t["event_day_label"], "event-day",
                                       dcc.Input(id="event-day", type="text", className="rune-input")),
                            form_field(t["event_month_label"], "event-month",
                                       dcc.Input(id="event-month", type="text", className="rune-input")),
                        ],
                        style={"display": "grid", "gridTemplateColumns": "1fr 1fr", "gap": "1.1rem"},
                    ),
                    form_field(t["event_name_label"], "event-name",
                               dcc.Input(id="event-name", type="text", className="rune-input")),
                    form_field(t["event_detail_label"], "event-detail",
                               dcc.Input(id="event-detail", type="text", className="rune-input")),
                    html.Div(
                        html.Button(t["event_add_button"], id="event-add-btn",
                                    n_clicks=0, className="btn-primary"),
                        style={"textAlign": "center"},
                    ),
                    html.Div(id="event-add-status"),
                ],
                style={"display": "grid", "gap": "1.1rem", "marginTop": "1rem"},
            ),
            html.H3(t["dynamic_events_title"], className="card-title", style={"marginTop": "2.5rem"}),
            html.Div(
                render_dynamic_events_list(events_store.load_dynamic_events(), t),
                id="dynamic-events-list",
            ),
        ],
        id="event-form-section",
    )


def render_user_rows(lang, t, current_username):
    role_labels = ROLE_LABELS[lang]
    rows = []
    for u in auth.list_users():
        name = u["username"] + ("  (you)" if u["username"] == current_username else "")
        rows.append(
            html.Div(
                [
                    html.Span(name, className="user-row-name"),
                    dcc.Dropdown(
                        id={"type": "role-select", "username": u["username"]},
                        options=[{"label": role_labels[r], "value": r} for r in auth.ROLES],
                        value=u["role"],
                        clearable=False,
                        searchable=False,
                        className="rune-select user-role-select",
                        style={"background": "rgba(10,0,20,.9)",
                               "border": "1px solid rgba(201,162,39,.4)",
                               "color": "var(--bone)"},
                    ),
                    html.Button(
                        t["role_save_button"],
                        id={"type": "role-save", "username": u["username"]},
                        n_clicks=0,
                        className="btn-secondary role-save-btn",
                    ),
                    html.Span(id={"type": "role-status", "username": u["username"]},
                              className="role-status"),
                ],
                className="user-row",
            )
        )
    return rows


def build_user_management(lang, t, current_username):
    return html.Div(
        [
            html.H3(t["users_title"], className="card-title", style={"marginTop": "2.5rem"}),
            html.Div(render_user_rows(lang, t, current_username), id="user-list-container"),
            html.H3(t["add_user_title"], className="card-title", style={"marginTop": "2rem"}),
            html.Div(
                [
                    form_field(t["add_user_username_label"], "adduser-username",
                               dcc.Input(id="adduser-username", type="text", className="rune-input")),
                    form_field(t["add_user_password_label"], "adduser-password",
                               dcc.Input(id="adduser-password", type="text", className="rune-input")),
                    form_field(
                        t["add_user_role_label"], "adduser-role",
                        dcc.Dropdown(
                            id="adduser-role",
                            options=[{"label": ROLE_LABELS[lang][r], "value": r} for r in auth.ROLES],
                            value="Player",
                            clearable=False,
                            searchable=False,
                            className="rune-select",
                            style={"background": "rgba(10,0,20,.9)",
                                   "border": "1px solid rgba(201,162,39,.4)",
                                   "color": "var(--bone)"},
                        ),
                    ),
                    html.Div(
                        html.Button(t["add_user_button"], id="adduser-btn",
                                    n_clicks=0, className="btn-primary"),
                        style={"textAlign": "center"},
                    ),
                    html.Div(id="adduser-status"),
                ],
                style={"display": "grid", "gap": "1.1rem", "marginTop": "1rem"},
            ),
        ]
    )


def build_manage_content(lang, username, role):
    t = TXT[lang]
    role_label = ROLE_LABELS[lang].get(role, role)
    children = [
        html.H2(t["manage_title"], className="section-title", id="manage-heading"),
        section_rule(),
        html.P(
            t["welcome_back"].format(username=username, role_label=role_label),
            style={"textAlign": "center", "marginBottom": "2rem", "opacity": ".85", "fontStyle": "italic"},
        ),
    ]

    if role == "Player":
        children.append(
            html.P(t["readonly_notice"],
                   style={"textAlign": "center", "opacity": ".8", "fontStyle": "italic"})
        )

    if auth.can_create_events(role):
        children.append(build_event_form(t))

    if auth.can_manage_users(role):
        children.append(build_user_management(lang, t, username))

    return [
        html.Section(
            html.Div(children, className="container", style={"maxWidth": "760px"}),
            id="manage",
            className="section-clear",
            **{"aria-labelledby": "manage-heading"},
        ),
    ]


# ── Layout ───────────────────────────────────────────────────────────────────
app.layout = html.Div(
    [
        html.Div(
            [
                html.Img(
                    src="/assets/img/background.svg",
                    alt="",
                    role="presentation",
                    style={"width": "100%", "height": "100%", "objectFit": "cover"},
                ),
                html.Div(id="embers", className="embers", **{"aria-hidden": "true"}),
            ],
            id="bg-scene",
            **{"aria-hidden": "true"},
        ),

        dcc.Location(id="url", refresh=False),

        html.Div(
            dcc.Dropdown(
                id="lang-dropdown",
                options=TXT[DEFAULT_LANG]["lang_options"],
                value=DEFAULT_LANG,
                clearable=False,
                searchable=False,
                className="lang-select",
                style={"background": "rgba(10,0,20,.9)",
                       "border": "1px solid rgba(201,162,39,.4)",
                       "color": "black"},
            ),
            id="lang-switcher",
            **{"aria-label": "Language selector"},
        ),

        html.Div(
            build_shell(DEFAULT_LANG, None, build_home_content(DEFAULT_LANG)),
            id="page",
        ),
    ]
)


# ── Flask routes so /login and /manage survive a direct load or refresh ─────
@server.route("/login")
@server.route("/manage")
def _spa_route(*_args, **_kwargs):
    return app.index()


# ── Callback: routing + language switch ──────────────────────────────────────
@callback(
    Output("page", "children"),
    Input("url", "pathname"),
    Input("lang-dropdown", "value"),
)
def render_page(pathname, lang):
    lang = lang if lang in TXT else DEFAULT_LANG
    username = session.get("username")
    role = session.get("role")

    if pathname == "/login":
        main = build_manage_content(lang, username, role) if username else build_login_content(lang)
    elif pathname == "/manage":
        main = build_manage_content(lang, username, role) if username else build_login_content(lang)
    else:
        main = build_home_content(lang)

    return build_shell(lang, username, main)


# ── Callback: login ──────────────────────────────────────────────────────────
@callback(
    Output("url", "pathname", allow_duplicate=True),
    Output("login-error", "children"),
    Input("login-submit", "n_clicks"),
    State("login-username", "value"),
    State("login-password", "value"),
    State("lang-dropdown", "value"),
    prevent_initial_call=True,
)
def do_login(n_clicks, username, password, lang):
    if not n_clicks:
        raise PreventUpdate
    t = TXT[lang if lang in TXT else DEFAULT_LANG]
    ip = request.remote_addr or "unknown"

    if rate_limit.is_rate_limited(ip):
        wait = rate_limit.seconds_until_retry(ip)
        return dash.no_update, t["login_rate_limited"]

    role = auth.verify_login(username, password)
    if not role:
        rate_limit.record_failed_attempt(ip)
        return dash.no_update, t["login_error"]

    rate_limit.reset_attempts(ip)
    session["username"] = username
    session["role"] = role
    return "/manage", ""


# ── Callback: logout ─────────────────────────────────────────────────────────
@callback(
    Output("url", "pathname", allow_duplicate=True),
    Input("logout-btn", "n_clicks"),
    prevent_initial_call=True,
)
def do_logout(n_clicks):
    if not n_clicks:
        raise PreventUpdate
    session.clear()
    return "/"


# ── Callback: GM/Admin — create event (server-side role check) ─────────────
@callback(
    Output("event-add-status", "children"),
    Output("dynamic-events-list", "children"),
    Input("event-add-btn", "n_clicks"),
    State("event-day", "value"),
    State("event-month", "value"),
    State("event-name", "value"),
    State("event-detail", "value"),
    State("lang-dropdown", "value"),
    prevent_initial_call=True,
)
def add_event(n_clicks, day, month, name, detail, lang):
    if not n_clicks:
        raise PreventUpdate
    t = TXT[lang if lang in TXT else DEFAULT_LANG]
    if not auth.can_create_events(session.get("role")):
        raise PreventUpdate
    if not (day and month and name and detail):
        return t["event_missing_fields"], dash.no_update
    events = events_store.add_dynamic_event(day, month, name, detail)
    return t["event_added"], render_dynamic_events_list(events, t)


# ── Callback: Admin — change a user's role (pattern-matching, one per row) ──
@callback(
    Output({"type": "role-status", "username": MATCH}, "children"),
    Input({"type": "role-save", "username": MATCH}, "n_clicks"),
    State({"type": "role-select", "username": MATCH}, "value"),
    State({"type": "role-save", "username": MATCH}, "id"),
    State("lang-dropdown", "value"),
    prevent_initial_call=True,
)
def update_role(n_clicks, new_role, id_dict, lang):
    if not n_clicks:
        raise PreventUpdate
    if not auth.can_manage_users(session.get("role")):
        raise PreventUpdate
    auth.set_user_role(id_dict["username"], new_role)
    return TXT[lang if lang in TXT else DEFAULT_LANG]["role_saved"]


# ── Callback: Admin — add a new member ───────────────────────────────────────
@callback(
    Output("adduser-status", "children"),
    Output("user-list-container", "children"),
    Input("adduser-btn", "n_clicks"),
    State("adduser-username", "value"),
    State("adduser-password", "value"),
    State("adduser-role", "value"),
    State("lang-dropdown", "value"),
    prevent_initial_call=True,
)
def add_user(n_clicks, username, password, role, lang):
    if not n_clicks:
        raise PreventUpdate
    lang = lang if lang in TXT else DEFAULT_LANG
    t = TXT[lang]
    if not auth.can_manage_users(session.get("role")):
        raise PreventUpdate
    if not (username and password):
        return t["add_user_error_missing"], dash.no_update
    try:
        auth.create_user(username, password, role or "Player")
    except ValueError:
        return t["add_user_error_exists"], dash.no_update
    return t["add_user_success"], render_user_rows(lang, t, session.get("username"))


# ── Callback: form submission ────────────────────────────────────────────────
@callback(
    Output("join-confirmation", "children"),
    Input("join-submit", "n_clicks"),
    State("f-name",    "value"),
    State("f-surname", "value"),
    State("f-email",   "value"),
    State("f-exp",     "value"),
    State("f-msg",     "value"),
    State("lang-dropdown", "value"),
    prevent_initial_call=True,
)
def handle_join(n_clicks, first, last, email, exp, msg, lang):
    if not n_clicks:
        return ""
    t = TXT[lang if lang in TXT else DEFAULT_LANG]
    name = f"{first or ''} {last or ''}".strip() or t["default_name"]
    return html.Div(
        [
            html.Span("⚔️ "),
            t["confirmation"].format(name=name),
            html.Span(" ⚔️"),
        ],
        className="form-confirmation visible",
    )


# ── Entry point ──────────────────────────────────────────────────────────────
if __name__ == "__main__":
    app.run(debug=True, port=8050)

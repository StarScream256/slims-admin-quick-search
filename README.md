# Admin Quick Search (`Ctrl+K`) — SLiMS 9.8 Plugin

A lightweight Command Palette for the **SLiMS 9.8 Admin Dashboard** that lets librarians search and jump to any Admin module, submenu, setting, or individual record in seconds—without hunting through menus.

---

## Features

- **Instant Keyboard Shortcut:** Press `Ctrl+K` (Windows/Linux) or `Cmd+K` (macOS) anywhere in the Admin dashboard.
- **Dynamic Menu Indexing:** Automatically indexes every active module, submenu, and enabled plugin menu that the logged-in user has permission to access, with keyword aliases and recent jumps.
- **Prefix-Based Live Record Search:** Jump straight into a record's **Edit** form (even across modules) using clickable prefix chips or by typing:
  - `bib:` — Bibliography (Title, ISBN/ISSN, Call Number)
  - `item:` — Item Copies (Barcode / Item Code, Call Number, Book Title)
  - `member:` — Members (Member ID, Name, Email)
  - `content:` — Content & News (Title, Path)
  - `user:` — Librarians & System Users (Name, Username, Email)
  *(Typing just a prefix like `bib:` immediately lists the latest 8 records.)*
- **Permission-Aware & Stock-Schema Safe:** Enforces SLiMS's per-module `utility::havePrivilege()` checks and uses standard `LIKE` queries (no custom DB tables or `FULLTEXT` indexes required).
- **Works Across All Admin Themes:** Compatible with `default`, `nightmode`, `akasia`, and `akasia-dz`, with automatic navbar and sidebar (`curModuleLink`) syncing.
- **Self-Contained 14-Language Support:** Bundled translation dictionaries in `lang/` for all SLiMS locales with zero core `.po`/`.mo` edits.

---

## Installation

1. Copy the `admin_quick_search/` folder into your SLiMS `plugins/` directory:
   ```text
   <slims-root>/plugins/admin_quick_search/
   ```
2. Log in to **SLiMS Admin** → **System** → **Plugins**.
3. Enable **Admin Quick Search (Ctrl+K)**.
4. Refresh the Admin dashboard and press **`Ctrl+K`** / **`Cmd+K`**.

---

## File Structure

```text
admin_quick_search/
├── admin_quick_search.plugin.php   # Plugin entry point, hooks & cross-module routing
├── indexer.php                     # Dynamic Admin menu & permission indexer
├── search.php                      # Authenticated AJAX prefix record search endpoint
├── palette.php                     # Command Palette UI, prefix chips & keyboard nav
├── lang.php                        # Locale detection & aqst() translation helper
├── lang/                           # 13 non-English SLiMS locale dictionaries
└── README.md
```

---

## Requirements

- **SLiMS 9.8** (PHP 8.1+ recommended)

# Admin Quick Search (`Ctrl+K`) — SLiMS 9.8 Plugin

A lightweight Command Palette for the **SLiMS 9.8 Admin Dashboard** that lets librarians search and jump to any Admin module, submenu, or setting in seconds—without hunting through menus.

---

## Features

- **Instant Keyboard Shortcut:** Press `Ctrl+K` (Windows/Linux) or `Cmd+K` (macOS) anywhere in the Admin dashboard.
- **Dynamic Menu Indexing:** Automatically indexes every active module, submenu, and enabled plugin menu that the logged-in user has permission to access.
- **Keyword Aliases & Recent Jumps:** Search by menu title, module name, or common aliases (e.g., *theme*, *holiday*, *backup*, *plugins*) and see recent jumps stored in `localStorage`.
- **Full Navbar & Sidebar Sync:** Jumping across modules automatically selects the target module in the top navbar and highlights the matching submenu item in the sidebar.
- **Zero Core Edits:** Uses SLiMS's native `Plugins::ADMIN_AFTER_CONTENT_LOADED` hook with zero external dependencies.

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
├── admin_quick_search.plugin.php   # Plugin entry point & hook registration
├── indexer.php                     # Dynamic Admin menu & permission indexer
├── palette.php                     # Command Palette UI, keyboard nav & module sync
└── README.md
```

---

## Requirements

- **SLiMS 9.8** (PHP 8.1+ recommended)

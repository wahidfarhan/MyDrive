# 🌩️ MyDrive — Personal Cloud Storage

MyDrive is a secure, feature-rich, and self-hosted personal cloud storage platform built using a lightweight **PHP 8.x + SQLite 3** backend and a responsive, high-performance **Vanilla JavaScript + CSS** frontend.

---

## ✨ Features

### 📁 File & Folder Management
* **Hierarchical Nesting**: Organize your files using folders that can be nested infinitely.
* **Directory Upload**: Drag-and-drop or select entire folder structures. Subdirectories are created dynamically on the server preserving your folders' tree hierarchy ([upload.php](file:///c:/xampp/htdocs/Mydrive/api/upload.php)).
* **Color Labeling & Tags**: Color-code folders and apply tags to both files and folders for custom classification and fast searching.
* **Smart Navigation**: Interactive breadcrumb trail for effortless folder navigation ([index.php](file:///c:/xampp/htdocs/Mydrive/index.php)).
* **Inline Actions**: Rename and move files/folders dynamically without full page reloads.
* **Duplicate Detection**: Smart upload deduplication using file MD5 hashing. Prompt users to **Skip** or **Replace** files to prevent duplicates ([upload.php](file:///c:/xampp/htdocs/Mydrive/api/upload.php)).

### 📤 Bulk Actions
* **Multi-Select Checkboxes**: Select multiple files/folders at once to perform actions in bulk.
* **Bulk Download**: Dynamically packages selected files/folders into a ZIP archive recursively. Fallback to an individual links download page if the PHP `ZipArchive` extension is unavailable ([bulk_download.php](file:///c:/xampp/htdocs/Mydrive/api/bulk_download.php)).
* **Bulk Delete**: Soft-deletes multiple files/folders to the trash bin at once ([bulk_actions.php](file:///c:/xampp/htdocs/Mydrive/api/bulk_actions.php)).
* **Bulk Share**: Creates a single public sharing token for multiple selected files, storing the relationship in the database ([share.php](file:///c:/xampp/htdocs/Mydrive/api/share.php)).

### 🔗 Advanced Sharing & Custom Slugs
* **Public Share Links**: Generate unique sharing URLs for files, folders, or bulk collections.
* **Password Protection**: Secure public shares with a hashed password; visitors must authenticate to view/download ([share.php](file:///c:/xampp/htdocs/Mydrive/api/share.php)).
* **Custom Slugs**: Set readable short URLs (e.g. `/f/my-trip`) instead of generic hashes.
* **Expiry Timers**: Automate link expiration after 1 hour, 24 hours, 7 days, or 30 days.
* **Usage Caps**:
  * **One-Time Download**: Links that automatically self-destruct after the first download.
  * **Self-Destruct Limits**: Limit public access to a specified maximum number of downloads or views. Once exceeded, public access is revoked.
* **QR Codes**: On-the-fly QR code generation for any share link.

### 🗑️ Trash System & Danger Zone
* **Soft Deletes**: Deleting files or folders moves them to the Trash Bin, preventing accidental loss ([trash.php](file:///c:/xampp/htdocs/Mydrive/api/trash.php)).
* **Restore/Empty**: Restore files/folders to their original paths individually, or empty the Trash permanently ([empty_trash.php](file:///c:/xampp/htdocs/Mydrive/api/empty_trash.php)).
* **Danger Zone (Account Deletion)**: Securely wipes the user's database records and recursively deletes all files from disk under `storage/{user_id}/` ([delete_account.php](file:///c:/xampp/htdocs/Mydrive/api/delete_account.php)).

### 🔍 Search, Views & Previews
* **Real-time Filter & Sorting**: Instantly filter items by filename, minimum file size, or specific file categories (Images, Videos, Documents, Archives). Sort by name, date modified, or size.
* **Favorites (Starred)**: Mark essential files/folders as favorites for immediate sidebar access.
* **In-Browser Previews**: Native browser previews for images, videos, audio, and PDF files.
* **Syntax Highlighting**: Previews source code/text files with Syntax Highlighting powered by Highlight.js.
* **Dynamic Thumbnails**: Automatically scales down high-resolution images to 200x200 thumbnails using the PHP GD extension to optimize rendering speed and bandwidth ([download.php](file:///c:/xampp/htdocs/Mydrive/api/download.php)).

### 👤 Profile & System Settings
* **Secure Profile Updates**: Change password and email settings. Rate limits restrict password updates to a maximum of 2 changes per 24 hours ([update_profile.php](file:///c:/xampp/htdocs/Mydrive/api/update_profile.php)).
* **Activity Logs**: Tracks user logins, failed attempts, uploads, shares, and deletions, visible directly on the user dashboard settings area ([activity.php](file:///c:/xampp/htdocs/Mydrive/api/activity.php)).

---

## 🛠️ Tech Stack & Requirements

| Layer | Component | Notes |
|---|---|---|
| **Backend** | PHP 8.x+ | Core application logic (session-managed, modular API) |
| **Database** | SQLite 3 | Embedded DB via PHP Data Objects (PDO) |
| **Frontend** | HTML5, Vanilla JavaScript, CSS3 | Dynamic SPA feel, AJAX/Fetch-driven API requests |
| **Styling** | HSL CSS custom properties | Modern variables system with glassmorphism and animations |
| **Icons** | Font Awesome 6 | Visual markers and UI icons |
| **Mailer** | PHPMailer | Handles OTP recovery codes & login notifications |
| **Code Preview** | Highlight.js | Code highlighter (GitHub Dark styling) |
| **Server** | Apache (XAMPP/LAMP) | Requires `mod_rewrite` enabled for `.htaccess` rules |

---

## 📂 Project Directory Structure

Below is an annotated map of the repository files:

```
Mydrive/
├── admin.php                    # Admin page for user storage management
├── check_storage.php            # Utility: Groups files by trash status and prints total size
├── check_users.php              # Utility: Lists all users and admin statuses
├── cleanup_orphans.php          # Utility: Deletes DB records/files with orphaned folder IDs
├── database.db                  # SQLite database file (created automatically)
├── debug.php                    # Utility: Prints all files and users currently in database
├── fix_admin.php                # Utility: Promotes username 'farhan11' to admin status
├── index.php                    # User Dashboard (requires authentication)
├── login.php                    # Registration, Login, and Password Recovery page
├── migrate_admin.php            # Utility: Adds is_admin column to user database
├── reset_counts.php             # Utility: Resets all view/download statistics (self-deletes)
├── settings.php                 # Profile management and activity logs UI
├── share.php                    # Public viewing page for files/folders share tokens
├── .htaccess                    # Root rewriting (routing short slugs /s/ and /f/)
│
├── api/                         # Backend APIs (protected from direct browser access)
│   ├── .htaccess                # Blocks direct access to DB, log, and config files
│   ├── activity.php             # GET: Returns user activity logs
│   ├── admin_delete_user.php    # POST: Deletes target user and recursively clears their files
│   ├── admin_users.php          # GET: Lists all registered users and space consumed
│   ├── auth_check.php           # Session management & CSRF token validators
│   ├── bulk_actions.php         # POST: Deletes or restores multiple items at once
│   ├── bulk_download.php        # GET: Zips multiple files/folders or displays download links
│   ├── config.php               # Global configs (SMTP host, max storage quota, production mode)
│   ├── dashboard_stats.php      # GET: Space usage breakdown by media category
│   ├── db.php                   # PDO SQLite connection, schema installer, recursive helpers
│   ├── delete.php               # POST: Soft-deletes a single file or folder
│   ├── delete_account.php       # POST: Deletes user's account and files, clears session
│   ├── download.php             # GET: Manages file downloads, limits verification, GD thumbnails
│   ├── empty_trash.php          # POST: Permanently deletes all items in trash from disk/DB
│   ├── files.php                # GET: List items, runs self-destruct check, handles breadcrumbs
│   ├── folders.php              # POST: Creates folders or recursively deletes them from DB
│   ├── index.html               # Prevent directory listing fallback
│   ├── login_action.php         # POST: User authentication, brute-force locks, login alerts
│   ├── logout.php               # POST/GET: Destroys user sessions
│   ├── mailer.php               # Wraps PHPMailer for recovery codes & alerts
│   ├── maintenance.php          # CLI/Cron: Removes expired OTPs/shares, vacuums DB
│   ├── move.php                 # POST: Re-parents files/folders to move them
│   ├── recover_action.php       # POST: Resets password using valid OTPs
│   ├── register_action.php      # POST: Account registration handler
│   ├── rename.php               # POST: Modifies folder or file names
│   ├── search.php               # GET: Global item query searches name and tags
│   ├── send_otp.php             # POST: Generates OTP and emails it via mailer.php
│   ├── share.php                # POST: Sets, updates, or revokes public share settings
│   ├── thumbnail.php            # GET: Secondary image preview helper
│   ├── toggle_favorite.php      # POST: Toggles is_favorite starred status
│   ├── trash.php                # POST: Toggles is_trash status on files/folders
│   ├── update_profile.php       # POST: Changes user email or password (rate-limited)
│   ├── upload.php               # POST: Folder upload path creation, storage limit, duplicate check
│   ├── verify_otp.php           # POST: Validates OTP correctness and expiry
│   └── PHPMailer/               # Contains PHPMailer library files
│
├── assets/                      # Frontend Styling and Scripts
│   ├── favicon.png              # PNG favicon
│   ├── favicon.svg              # SVG favicon
│   ├── script.js                # Core JS logic: state management, dialog handlers, API fetch
│   └── style.css                # Style sheet defining colors, grids, responsive parameters
│
└── storage/                     # Root folder containing user storage directories (gitignored)
```

---

## 🗄️ Database Schema & Architecture

MyDrive utilizes a single-file SQLite database initialized on demand in [api/db.php](file:///c:/xampp/htdocs/Mydrive/api/db.php). Foreign keys constraints (`ON DELETE CASCADE`) are activated to maintain integrity.

### Tables

#### `users`
Stores user profile information and security tracking parameters.
```sql
CREATE TABLE IF NOT EXISTS users (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    username TEXT UNIQUE NOT NULL,
    password_hash TEXT NOT NULL,
    email TEXT UNIQUE,
    recovery_code TEXT DEFAULT NULL,
    otp_code TEXT DEFAULT NULL,
    otp_expiry DATETIME DEFAULT NULL,
    failed_logins INTEGER DEFAULT 0,
    last_failed_login DATETIME DEFAULT NULL,
    is_admin INTEGER DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);
```

#### `folders`
Tracks folders created by users. Nesting is achieved recursively via `parent_id` linking back to `folders.id`.
```sql
CREATE TABLE IF NOT EXISTS folders (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL,
    parent_id INTEGER DEFAULT NULL,
    name TEXT NOT NULL,
    color TEXT DEFAULT NULL,
    tags TEXT DEFAULT NULL,
    is_favorite INTEGER DEFAULT 0,
    is_trash INTEGER DEFAULT 0,
    share_token TEXT UNIQUE DEFAULT NULL,
    share_password TEXT DEFAULT NULL,
    share_expiry DATETIME DEFAULT NULL,
    share_one_time INTEGER DEFAULT 0,
    share_custom_slug TEXT UNIQUE DEFAULT NULL,
    view_count INTEGER DEFAULT 0,
    download_count INTEGER DEFAULT 0,
    delete_after_views INTEGER DEFAULT NULL,
    delete_after_downloads INTEGER DEFAULT NULL,
    delete_at DATETIME DEFAULT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY(parent_id) REFERENCES folders(id) ON DELETE CASCADE
);
```

#### `files`
Tracks file paths, metadata, sizes, and specific public sharing capabilities.
```sql
CREATE TABLE IF NOT EXISTS files (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL,
    folder_id INTEGER DEFAULT NULL,
    name TEXT NOT NULL,
    size INTEGER NOT NULL,
    mime_type TEXT NOT NULL,
    file_path TEXT NOT NULL,
    color TEXT DEFAULT NULL,
    tags TEXT DEFAULT NULL,
    share_token TEXT UNIQUE,
    share_password TEXT DEFAULT NULL,
    share_expiry DATETIME DEFAULT NULL,
    share_one_time INTEGER DEFAULT 0,
    share_custom_slug TEXT UNIQUE DEFAULT NULL,
    download_count INTEGER DEFAULT 0,
    view_count INTEGER DEFAULT 0,
    delete_after_views INTEGER DEFAULT NULL,
    delete_after_downloads INTEGER DEFAULT NULL,
    delete_at DATETIME DEFAULT NULL,
    file_hash TEXT DEFAULT NULL,
    is_favorite INTEGER DEFAULT 0,
    is_trash INTEGER DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY(folder_id) REFERENCES folders(id) ON DELETE CASCADE
);
```

#### `shares`
Acts as the parent configuration row for a bulk share transaction (linking multiple files to one share link).
```sql
CREATE TABLE IF NOT EXISTS shares (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL,
    token TEXT UNIQUE NOT NULL,
    password TEXT DEFAULT NULL,
    expiry DATETIME DEFAULT NULL,
    one_time INTEGER DEFAULT 0,
    custom_slug TEXT UNIQUE DEFAULT NULL,
    view_count INTEGER DEFAULT 0,
    download_count INTEGER DEFAULT 0,
    delete_after_views INTEGER DEFAULT NULL,
    delete_after_downloads INTEGER DEFAULT NULL,
    delete_at DATETIME DEFAULT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
);
```

#### `share_items`
Joins bulk shares to their corresponding files.
```sql
CREATE TABLE IF NOT EXISTS share_items (
    share_id INTEGER NOT NULL,
    file_id INTEGER NOT NULL,
    FOREIGN KEY(share_id) REFERENCES shares(id) ON DELETE CASCADE,
    FOREIGN KEY(file_id) REFERENCES files(id) ON DELETE CASCADE
);
```

#### `activity_log`
Chronological activity logger.
```sql
CREATE TABLE IF NOT EXISTS activity_log (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER,
    action TEXT,
    details TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
```

---

## 🔒 Security Hardening

1. **Brute-Force Lockout**: On 5 failed login attempts, the user's account locks out for **15 minutes**. Subsequent attempts throw HTTP 429 Too Many Requests ([login_action.php](file:///c:/xampp/htdocs/Mydrive/api/login_action.php)).
2. **CSRF Protection**: All mutating API actions require an `X-CSRF-Token` header. Tokens are generated during session setup and stored in `$_SESSION['csrf_token']` ([auth_check.php](file:///c:/xampp/htdocs/Mydrive/api/auth_check.php)).
3. **HTTP Session Hardening**: Cookies are initialized with `httponly = true`, strict SameSite (`Lax`), and secure transmission on HTTPS connections.
4. **File Upload Restrictions**: Dangerous file types (`.php`, `.exe`, `.msi`, `.bat`, `.sh`, `.js`, `.py`) are immediately blocked to prevent remote code execution (RCE) ([upload.php](file:///c:/xampp/htdocs/Mydrive/api/upload.php)).
5. **Apache Access Shields**:
   * Root [`.htaccess`](file:///c:/xampp/htdocs/Mydrive/.htaccess) prevents database downloads (`.db`) and injects headers (`X-Content-Type-Options`, `X-Frame-Options`, `X-XSS-Protection`).
   * API [`.htaccess`](file:///c:/xampp/htdocs/Mydrive/api/.htaccess) denies direct browser execution of all backend scripts and blocks reading `.ini`, `.json`, and `.log` files.

---

## 🔌 API Reference

State-changing endpoints require an HTTP `X-CSRF-Token` matching the current session.

| Endpoint | Method | Params | Description |
|---|---|---|---|
| `/api/files.php` | `GET` | `folder_id`, `view` | Lists files/folders under current workspace, applies limits |
| `/api/upload.php` | `POST` | `file` (multipart), `folder_id`, `path`, `force` | Uploads file. Supports subdirectory construction & deduplication |
| `/api/folders.php` | `POST` | `{action: "create"\|"delete", name, parent_id, id}` | Handles folder lifecycle recursively |
| `/api/download.php` | `GET` | `id`, `token`, `preview` | Downloads file or renders GD thumbnail preview |
| `/api/share.php` | `POST` | `{action, id, ids, folder_id, password, expiry, one_time, custom_slug, delete_after_views, delete_after_downloads, delete_after_hours}` | Configures shared properties for files, folders, or bulk items |
| `/api/bulk_download.php` | `GET` | `token`, `items` (JSON array) | Returns recursive ZIP package of items |
| `/api/bulk_actions.php` | `POST` | `{action: "delete"\|"restore"\|"delete_forever", items: [...]}` | Modifies trash/deletion status in batch |
| `/api/dashboard_stats.php` | `GET` | — | Computes and groups storage by MIME types |
| `/api/activity.php` | `GET` | — | Retrieves logged activity rows |
| `/api/update_profile.php`| `POST` | `{action, email}` or `{action, current_password, new_password}` | Profile credentials updates (rate-limited) |

---

## ⚙️ Helper & Diagnostic Scripts

Several CLI/web diagnostic scripts are located in the root to help manage the database:

* **[check_storage.php](file:///c:/xampp/htdocs/Mydrive/check_storage.php)**: Summarizes database files by `is_trash` category and prints total disk space consumed.
* **[check_users.php](file:///c:/xampp/htdocs/Mydrive/check_users.php)**: Connects to database and displays a plain-text list of users along with their IDs and admin privilege flags.
* **[cleanup_orphans.php](file:///c:/xampp/htdocs/Mydrive/cleanup_orphans.php)**: Deletes records (and unlinks storage files) for files that are associated with a `folder_id` that no longer exists in the folders table.
* **[debug.php](file:///c:/xampp/htdocs/Mydrive/debug.php)**: Prints raw arrays of all `files` and `users` tables currently stored in the SQLite database file.
* **[fix_admin.php](file:///c:/xampp/htdocs/Mydrive/fix_admin.php)**: Fast SQL utility to set the `is_admin = 1` flag for the user named `farhan11`.
* **[migrate_admin.php](file:///c:/xampp/htdocs/Mydrive/migrate_admin.php)**: Runs schema migration to append the `is_admin` column to the `users` table and elevates the user with ID 1 to admin.
* **[reset_counts.php](file:///c:/xampp/htdocs/Mydrive/reset_counts.php)**: Resets all view/download counts across files, folders, and shared entries, then deletes itself.
* **[maintenance.php](file:///c:/xampp/htdocs/Mydrive/api/maintenance.php)**: Cron/CLI daemon script. Removes expired login OTPs, revokes expired shares, purges logs older than 30 days, and runs SQL `VACUUM`.

---

## 🚀 Installation & Local Setup

### Prerequisites
* **XAMPP** (or any Apache environment running **PHP 8.0+**)
* Enabled PHP Extensions:
  * `pdo_sqlite` (for database)
  * `gd` (for image thumbnail rendering)
  * `zip` (for bulk downloads)
  * `fileinfo` (for MIME-type mapping)
  * `mbstring` (for character manipulation)

### Steps

1. Clone or download this project folder into your XAMPP `htdocs` directory:
   ```bash
   C:\xampp\htdocs\Mydrive
   ```
2. Enable Apache in your XAMPP Control Panel.
3. Open your browser and navigate to:
   ```
   http://localhost/Mydrive/
   ```
4. The SQLite database file ([database.db](file:///c:/xampp/htdocs/Mydrive/database.db)) and all associated schemas are **created automatically** on your first page visit. No SQL import is required.
5. Create your initial account on the registration page.
6. To grant your account admin permissions, run [fix_admin.php](file:///c:/xampp/htdocs/Mydrive/fix_admin.php) or [migrate_admin.php](file:///c:/xampp/htdocs/Mydrive/migrate_admin.php) in your browser.

> [!IMPORTANT]
> The `storage/` directory must be writeable by the webserver. If deploying on Linux/macOS environments, ensure you grant the required folder permissions via `chmod -R 775 storage/`.

### Mail/SMTP Setup
Email notifications and password recoveries require SMTP configurations in **[api/config.php](file:///c:/xampp/htdocs/Mydrive/api/config.php)**:
```php
define('SMTP_HOST', 'your-smtp-host.com');
define('SMTP_USER', 'your-email@domain.com');
define('SMTP_PASS', 'your-app-password');
define('SMTP_PORT', 587);
```

---

## 👨‍💻 Creator

Developed by **[CodingVerse](https://www.facebook.com/share/18WnJDkZdP/)**

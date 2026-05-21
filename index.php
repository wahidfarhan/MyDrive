<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start([
        'cookie_httponly' => true,
        'cookie_secure' => isset($_SERVER['HTTPS']),
        'cookie_samesite' => 'Lax'
    ]);
}
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}
require_once __DIR__ . '/api/db.php';
$stmt = $pdo->prepare("SELECT username FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();
$username = $user ? htmlspecialchars($user['username']) : 'User';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MyDrive</title>
    <link rel="icon" href="assets/favicon.svg" type="image/svg+xml">
    <link rel="shortcut icon" href="assets/favicon.svg" type="image/svg+xml">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/style.css?v=<?= filemtime('assets/style.css') ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Highlight.js -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/highlight.js/11.8.0/styles/github-dark.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/highlight.js/11.8.0/highlight.min.js"></script>
    <meta name="csrf-token" content="<?= $_SESSION['csrf_token'] ?? '' ?>">
    <script>
        const SERVER_IP = "<?= gethostbyname(gethostname()) ?>";
    </script>
</head>
<body>
    <div id="app-preloader" style="position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: #0f172a; z-index: 9999; display: flex; flex-direction: column; align-items: center; justify-content: center; transition: opacity 0.5s ease;">
        <div style="width: 50px; height: 50px; border: 3px solid rgba(59, 130, 246, 0.2); border-top-color: #3b82f6; border-radius: 50%; animation: preloader-spin 1s linear infinite;"></div>
        <p style="margin-top: 1.5rem; color: #94a3b8; font-weight: 500; letter-spacing: 0.1em; text-transform: uppercase; font-size: 0.75rem;">Initializing MyDrive</p>
    </div>
    <style>@keyframes preloader-spin { to { transform: rotate(360deg); } }</style>

    <div class="app-container">
        <!-- Sidebar / Navigation -->
        <aside class="sidebar">
            <div class="brand">
                <div class="logo">
                    <i class="fa-solid fa-cloud"></i>
                </div>
                <h2>My Drive</h2>
                <button class="mobile-close-sidebar" id="mobile-close-sidebar"><i class="fa-solid fa-xmark"></i></button>
            </div>

            <nav class="sidebar-nav">
                <a href="#" class="nav-item active" onclick="loadAllFiles(event)">
                    <i class="fa-solid fa-house"></i> All Files
                </a>
                <a href="#" class="nav-item" onclick="openDashboard(event)">
                    <i class="fa-solid fa-chart-pie"></i> Dashboard
                </a>
                <a href="#" class="nav-item" onclick="loadFavorites(event)">
                    <i class="fa-solid fa-star"></i> Favorites
                </a>
                <a href="#" class="nav-item" onclick="loadTrash(event)">
                    <i class="fa-solid fa-trash-can"></i> Trash
                </a>
                <a href="settings.php" class="nav-item">
                    <i class="fa-solid fa-user-gear"></i> Settings
                </a>
                <a href="#" class="nav-item" onclick="openActivityModal(event)">
                    <i class="fa-solid fa-clock-rotate-left"></i> Activity
                </a>
                <a href="#" class="nav-item text-danger" onclick="window.logout(); return false;">
                    <i class="fa-solid fa-right-from-bracket"></i> Logout
                </a>
            </nav>
            
            <div class="storage-widget">
                <div class="storage-info">
                    <span id="storage-text">0 MB</span>
                    <span class="storage-limit">of 500 MB</span>
                </div>
                <div class="progress-bar">
                    <div class="progress-fill" id="storage-progress"></div>
                </div>
                <div class="storage-status" id="storage-status">Checking storage...</div>
            </div>

            <div class="sidebar-footer" style="margin-top: 2rem; padding-top: 1rem; border-top: 1px solid var(--border-color); text-align: center;">
                <p style="font-size: 0.75rem; color: var(--text-secondary);">Developed by <a href="https://www.facebook.com/share/18WnJDkZdP/" target="_blank" style="color: var(--accent-color); text-decoration: none; font-weight: 600;">CodingVerse</a></p>
            </div>
        </aside>

        <div class="sidebar-overlay" id="sidebar-overlay"></div>

        <!-- Main Content -->
        <main class="main-content">
            <header class="topbar">
                <div class="topbar-left">
                    <button class="menu-toggle" id="menu-toggle">
                        <i class="fa-solid fa-bars"></i>
                    </button>
                    <h1 class="page-title" id="page-title">My Drive</h1>
                    
                    <div class="search-container">
                        <i class="fa-solid fa-magnifying-glass"></i>
                        <input type="text" id="file-search" placeholder="Search files, folders...">
                        <button class="search-filter-btn" id="filter-toggle" title="Filters">
                            <i class="fa-solid fa-filter"></i>
                        </button>
                    </div>
                </div>
                    <div class="search-filters" id="search-filters">
                        <div class="filter-group">
                            <label>File Type</label>
                            <select id="type-filter">
                                <option value="all">All Types</option>
                                <option value="image">Images</option>
                                <option value="video">Videos</option>
                                <option value="pdf">PDFs</option>
                                <option value="archive">Archives</option>
                            </select>
                        </div>
                        <div class="filter-group">
                            <label>Min Size</label>
                            <select id="size-filter">
                                <option value="0">Any Size</option>
                                <option value="1"> > 1 MB</option>
                                <option value="10"> > 10 MB</option>
                                <option value="100"> > 100 MB</option>
                            </select>
                        </div>
                        <div class="filter-group">
                            <label>Sort By</label>
                            <div style="display: flex; gap: 0.5rem;">
                                <select id="sort-filter" style="flex: 1;">
                                    <option value="name">Name</option>
                                    <option value="created_at" selected>Date Modified</option>
                                    <option value="size">Size</option>
                                </select>
                                <button class="btn btn-icon" id="sort-dir-btn" title="Toggle Direction" style="padding: 0 10px;">
                                    <i class="fa-solid fa-sort-down"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                <div class="topbar-right">
                    <div class="topbar-actions-mobile">
                        <button class="btn-icon" onclick="openActivityModal(event)" title="Activity">
                            <i class="fa-solid fa-clock-rotate-left"></i>
                        </button>
                        <button class="btn-icon" id="help-btn-mobile" title="Help">
                            <i class="fa-solid fa-circle-info"></i>
                        </button>
                    </div>
                    <div class="user-profile" style="display: flex; align-items: center; gap: 1rem;">
                        <span id="user-greeting" style="color: var(--text-secondary); font-weight: 500;">Hi, <?= $username ?></span>
                        <div class="avatar" title="Logout" onclick="window.logout()"><i class="fa-solid fa-right-from-bracket"></i></div>
                    </div>
                </div>
            </header>

            <!-- Breadcrumbs & Actions -->
            <div class="action-bar">
                <div class="breadcrumbs-container">
                    <div class="breadcrumbs" id="breadcrumbs">
                        <span class="breadcrumb-item active">My Drive</span>
                    </div>
                </div>
                <div class="action-buttons">
                    <div class="view-toggle">
                        <button class="btn btn-icon active" id="list-view-btn" title="List View">
                            <i class="fa-solid fa-list"></i>
                        </button>
                        <button class="btn btn-icon" id="grid-view-btn" title="Grid View">
                            <i class="fa-solid fa-grip"></i>
                        </button>
                    </div>
                    <button class="btn btn-danger" id="empty-trash-btn" style="display: none;">
                        <i class="fa-solid fa-trash-sweep"></i> Empty Trash
                    </button>
                    <button class="btn btn-secondary" id="new-folder-btn-desktop">
                        <i class="fa-solid fa-folder-plus"></i> New Folder
                    </button>
                    <label class="btn btn-secondary" id="folder-upload-label" for="folder-input">
                        <i class="fa-solid fa-folder-arrow-up"></i> Folder
                    </label>
                    <label class="btn btn-primary" id="file-upload-label" for="file-input">
                        <i class="fa-solid fa-upload"></i> Upload
                    </label>
                </div>
            </div>

            <!-- Mobile FAB -->
            <div class="mobile-fab" id="mobile-fab">
                <button class="fab-btn" id="fab-main-btn">
                    <i class="fa-solid fa-plus"></i>
                </button>
                <div class="fab-options" id="fab-options">
                    <button class="fab-opt" onclick="document.getElementById('file-input').click()">
                        <i class="fa-solid fa-file-arrow-up"></i>
                        <span>Upload File</span>
                    </button>
                    <button class="fab-opt" onclick="document.getElementById('folder-input').click()">
                        <i class="fa-solid fa-folder-arrow-up"></i>
                        <span>Upload Folder</span>
                    </button>
                    <button class="fab-opt" onclick="openFolderModal()">
                        <i class="fa-solid fa-folder-plus"></i>
                        <span>New Folder</span>
                    </button>
                </div>
            </div>

            <!-- Mobile Bottom Nav -->
            <nav class="bottom-nav">
                <a href="#" class="nav-link active" onclick="loadAllFiles(event)">
                    <i class="fa-solid fa-house"></i>
                    <span>Home</span>
                </a>
                <a href="#" class="nav-link" onclick="loadFavorites(event)">
                    <i class="fa-solid fa-star"></i>
                    <span>Starred</span>
                </a>
                <div class="nav-placeholder"></div> <!-- Space for FAB -->
                <a href="#" class="nav-link" onclick="openDashboard(event)">
                    <i class="fa-solid fa-chart-pie"></i>
                    <span>Usage</span>
                </a>
                <a href="#" class="nav-link" onclick="loadTrash(event)">
                    <i class="fa-solid fa-trash-can"></i>
                    <span>Trash</span>
                </a>
            </nav>
            <input type="file" id="file-input" hidden multiple>
            <input type="file" id="folder-input" hidden webkitdirectory directory multiple>

            <!-- Upload Area -->
            <section class="upload-section">
                <div class="drop-zone" id="drop-zone">
                    <i class="fa-solid fa-cloud-arrow-up upload-icon"></i>
                    <h3>Click or Drag & Drop files here</h3>
                    <p>to upload to the current folder</p>
                </div>
                
                <div class="upload-card" id="upload-queue">
                    <div class="upload-card-header">
                        <span id="upload-status-text">Uploading Files...</span>
                        <button class="close-btn" id="cancel-upload-btn">&times;</button>
                    </div>
                    <div class="upload-card-body">
                        <div id="upload-main-ui">
                            <div class="upload-info">
                                <div class="file-icon"><i class="fa-solid fa-file-arrow-up"></i></div>
                                <div class="file-details">
                                    <span class="upload-filename" id="upload-filename">Initializing...</span>
                                    <span class="upload-count" id="upload-count">0 of 0 files</span>
                                </div>
                                <span class="upload-percent" id="upload-percent">0%</span>
                            </div>
                            <div class="upload-progress-container">
                                <div class="upload-progress-fill" id="upload-progress-fill"></div>
                            </div>
                        </div>
                        
                        <!-- Inline Conflict Resolution -->
                        <div id="upload-conflict-ui" style="display: none; margin-top: 5px;">
                            <p id="card-conflict-message" style="font-size: 0.85rem; color: #f8fafc; margin-bottom: 12px; line-height: 1.4;"></p>
                            <div style="display: flex; gap: 8px;">
                                <button class="btn btn-secondary btn-sm" id="card-conflict-skip" style="flex: 1; padding: 8px;">Skip</button>
                                <button class="btn btn-primary btn-sm" id="card-conflict-replace" style="flex: 1; padding: 8px;">Replace</button>
                            </div>
                            <div style="margin-top: 10px; display: flex; align-items: center; gap: 8px;">
                                <input type="checkbox" id="card-apply-all" style="width: 14px; height: 14px; cursor: pointer;">
                                <label for="card-apply-all" style="font-size: 0.75rem; color: #94a3b8; cursor: pointer;">Apply to all remaining</label>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Bulk Actions Bar -->
            <div class="bulk-actions-bar" id="bulk-actions-bar">
                <div class="selection-info">
                    <span id="selection-count">0</span> items selected
                </div>
                <div class="bulk-buttons">
                    <button class="btn btn-primary" id="bulk-download-btn">
                        <i class="fa-solid fa-file-zipper"></i> Download ZIP
                    </button>
                    <button class="btn btn-primary" id="bulk-share-btn">
                        <i class="fa-solid fa-share-nodes"></i> Share Selected
                    </button>
                    <button class="btn btn-danger" id="bulk-delete-btn">
                        <i class="fa-solid fa-trash-can"></i> Delete Selected
                    </button>
                    <button class="btn btn-secondary" id="bulk-cancel-btn">Cancel</button>
                </div>
            </div>

            <!-- Files List -->
            <section class="files-section">
                <div class="table-container">
                    <table class="files-table">
                        <thead>
                            <tr>
                                <th style="width: 40px;">
                                    <input type="checkbox" id="select-all">
                                </th>
                                <th class="sortable" data-sort="name">Name</th>
                                <th class="sortable desc" data-sort="created_at">Date Modified</th>
                                <th class="sortable" data-sort="size">Size</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="files-list">
                            <!-- Files will be injected here via JS -->
                            <tr>
                                <td colspan="5" class="empty-state">Loading files...</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </main>

        <!-- Details Side Panel -->
        <aside class="details-panel" id="details-panel">
            <div class="panel-header">
                <h2>Details</h2>
                <button class="close-btn" id="close-details"><i class="fa-solid fa-xmark"></i></button>
            </div>
            <div class="panel-body" id="details-content">
                <!-- Content injected via JS -->
            </div>
        </aside>
    </div>

    <!-- Share Modal -->
    <div class="modal" id="share-modal">
        <div class="modal-content" style="max-width: 500px;">
            <div class="modal-header">
                <h2>Share Settings</h2>
                <button class="close-btn" id="close-modal"><i class="fa-solid fa-xmark"></i></button>
            </div>
            <div class="modal-body">
                <div class="share-link-section mb-4">
                    <label class="detail-label">Public Link</label>
                    <div class="input-group">
                        <input type="text" id="share-link" readonly placeholder="Generating link...">
                        <button class="btn btn-primary" id="copy-link"><i class="fa-regular fa-copy"></i> Copy</button>
                    </div>
                </div>

                <div class="share-advanced-toggle mb-3" style="display: flex; align-items: center; justify-content: space-between; cursor: pointer; padding: 10px; background: rgba(255,255,255,0.05); border-radius: 8px;" onclick="document.getElementById('share-advanced-opts').classList.toggle('active')">
                    <span style="font-weight: 500;"><i class="fa-solid fa-gear mr-2"></i> Security & Access</span>
                    <i class="fa-solid fa-chevron-down"></i>
                </div>

                <div class="share-advanced-opts" id="share-advanced-opts">
                    <div class="form-group mb-3">
                        <label class="detail-label">Password Protection</label>
                        <input type="password" id="share-pass" class="form-input" placeholder="Set a password (leave blank for none)">
                    </div>

                    <div class="form-row mb-3">
                        <div class="form-group" style="flex: 1;">
                            <label class="detail-label">Expiry (Hours)</label>
                            <select id="share-expiry" class="form-input">
                                <option value="">No Expiry</option>
                                <option value="1">1 Hour</option>
                                <option value="24">24 Hours</option>
                                <option value="168">7 Days</option>
                                <option value="720">30 Days</option>
                            </select>
                        </div>
                        <div class="form-group" style="flex: 1;">
                            <label class="detail-label">Custom Slug</label>
                            <input type="text" id="share-slug" class="form-input" placeholder="my-notes">
                        </div>
                    </div>

                    <div class="form-group mb-3">
                        <div class="checkbox-group">
                            <input type="checkbox" id="share-one-time">
                            <label for="share-one-time">One-time download only</label>
                        </div>
                    </div>

                    <hr style="border-color: rgba(255,255,255,0.05); margin: 15px 0;">

                    <label class="detail-label"><i class="fa-solid fa-bomb mr-2"></i> Self-Destruct</label>
                    <div class="form-row mb-3">
                        <div class="form-group" style="flex: 1;">
                            <label class="detail-label">Additional Views</label>
                            <input type="number" id="sd-views" class="form-input" min="1" placeholder="+1 view">
                        </div>
                        <div class="form-group" style="flex: 1;">
                            <label class="detail-label">Additional Downloads</label>
                            <input type="number" id="sd-downloads" class="form-input" min="1" placeholder="+5 downloads">
                        </div>
                    </div>
                </div>

                <div class="qr-preview center mt-4 mb-4" id="qr-section" style="display: none;">
                    <p class="detail-label mb-2">QR Code</p>
                    <img id="share-qr" src="" alt="QR Code" style="background: white; padding: 10px; border-radius: 8px;">
                </div>

                <div class="modal-actions mt-4">
                    <button class="btn btn-primary btn-block mb-2" id="save-share-settings">Save & Update Link</button>
                    <button class="btn btn-danger btn-block" id="revoke-link">Revoke All Access</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Preview Modal -->
    <div class="modal" id="preview-modal">
        <div class="modal-content modal-large">
            <div class="modal-header">
                <h2 id="preview-title">File Preview</h2>
                <button class="close-btn" id="close-preview"><i class="fa-solid fa-xmark"></i></button>
            </div>
            <div class="modal-body preview-body" id="preview-content">
                <!-- Preview content injected via JS -->
            </div>
            <div class="modal-footer">
                <a href="#" id="preview-download" class="btn btn-primary"><i class="fa-solid fa-download"></i> Download</a>
            </div>
        </div>
    </div>

    <!-- Dashboard Modal -->
    <div class="modal" id="dashboard-modal">
        <div class="modal-content" style="max-width: 600px;">
            <div class="modal-header">
                <h2>Storage Dashboard</h2>
                <button class="close-btn" id="close-dashboard"><i class="fa-solid fa-xmark"></i></button>
            </div>
            <div class="modal-body">
                <div class="dashboard-stats">
                    <div class="stat-main">
                        <h3 id="dash-total-used">0 MB used</h3>
                        <p>of 500 MB quota</p>
                    </div>
                    <div class="storage-bar-multi" id="storage-bar-multi">
                        <!-- Segments injected via JS -->
                    </div>
                    <div class="category-stats" id="category-stats">
                        <!-- Categories injected via JS -->
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- Create Folder Modal -->
    <div class="modal" id="folder-modal">
        <div class="modal-content" style="max-width: 400px;">
            <div class="modal-header">
                <h2>Create New Folder</h2>
                <button class="close-btn" id="close-folder-modal"><i class="fa-solid fa-xmark"></i></button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label class="detail-label">Folder Name</label>
                    <input type="text" id="new-folder-name" class="form-input" placeholder="e.g. Work Documents" autofocus>
                </div>
                <div class="mt-4" style="display: flex; gap: 0.75rem; justify-content: flex-end;">
                    <button class="btn btn-secondary" id="cancel-folder-btn">Cancel</button>
                    <button class="btn btn-primary" id="confirm-folder-btn">Create Folder</button>
                </div>
            </div>
        </div>
    </div>

    <div class="modal" id="rename-modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Rename Item</h2>
                <button class="close-btn" id="close-rename"><i class="fa-solid fa-xmark"></i></button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label class="detail-label">Name</label>
                    <input type="text" id="rename-input" class="form-input" placeholder="Enter name">
                </div>
                <div class="form-group" style="margin-top: 1rem;">
                    <label class="detail-label">Color</label>
                    <div class="color-picker" id="color-picker">
                        <div class="color-opt" data-color="#3b82f6" style="background: #3b82f6"></div>
                        <div class="color-opt" data-color="#ef4444" style="background: #ef4444"></div>
                        <div class="color-opt" data-color="#10b981" style="background: #10b981"></div>
                        <div class="color-opt" data-color="#f59e0b" style="background: #f59e0b"></div>
                        <div class="color-opt" data-color="#8b5cf6" style="background: #8b5cf6"></div>
                        <div class="color-opt" data-color="#ec4899" style="background: #ec4899"></div>
                        <div class="color-opt" data-color="" style="background: #ccc" title="Clear"></div>
                    </div>
                </div>
                <div class="form-group" style="margin-top: 1rem;">
                    <label class="detail-label">Tags (comma separated)</label>
                    <input type="text" id="tags-input" class="form-input" placeholder="e.g. Work, Important">
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" id="cancel-rename">Cancel</button>
                <button class="btn btn-primary" id="confirm-rename">Rename</button>
            </div>
        </div>
    </div>

    <!-- Activity Modal -->
    <div class="modal" id="activity-modal">
        <div class="modal-content" style="max-width: 600px;">
            <div class="modal-header">
                <h2><i class="fa-solid fa-clock-rotate-left"></i> Recent Activity</h2>
                <button class="close-btn" id="close-activity">&times;</button>
            </div>
            <div class="modal-body" style="max-height: 400px; overflow-y: auto;">
                <ul class="activity-list" id="activity-list">
                    <li class="center" style="padding: 20px;">Loading activities...</li>
                </ul>
            </div>
        </div>
    </div>

    <!-- Help Modal -->
    <div class="modal" id="help-modal">
        <div class="modal-content" style="max-width: 700px;">
            <div class="modal-header">
                <h2><i class="fa-solid fa-circle-info"></i> MyDrive Guide & Features</h2>
                <button class="close-btn" id="close-help">&times;</button>
            </div>
            <div class="modal-body help-body" style="max-height: 500px; overflow-y: auto; padding: 1.5rem;">
                <section class="help-section">
                    <h3><i class="fa-solid fa-folder-plus"></i> File & Folder Management</h3>
                    <p>Upload files or entire folders using the <strong>top action buttons</strong>. For faster workflow, simply <strong>Drag & Drop</strong> items from your computer anywhere on the screen.</p>
                    <div class="pro-tip"><strong>Pro Tip:</strong> You can create folders inside folders to maintain a professional hierarchy. Use the breadcrumbs at the top to navigate back.</div>
                </section>
                
                <section class="help-section">
                    <h3><i class="fa-solid fa-check-double"></i> Multi-Selection & Bulk Actions</h3>
                    <p>Select multiple items using the checkboxes. A blue <strong>Bulk Action Bar</strong> will appear:</p>
                    <ul>
                        <li><strong>Bulk Download:</strong> Packages all selected items into a single ZIP file.</li>
                        <li><strong>Bulk Delete:</strong> Moves multiple items to trash or deletes them permanently.</li>
                        <li><strong>Bulk Share:</strong> Create a single public link for multiple files at once (perfect for photo galleries).</li>
                    </ul>
                </section>

                <section class="help-section">
                    <h3><i class="fa-solid fa-share-nodes"></i> Advanced Security & Sharing</h3>
                    <p>Our sharing system is designed for maximum privacy:</p>
                    <ul>
                        <li><strong>Password Protection:</strong> Recipients must enter a password to view the content.</li>
                        <li><strong>Custom Slug:</strong> Create short, readable links (e.g., <code>/s/my-vacation</code>).</li>
                        <li><strong>Expiration:</strong> Set the link to expire after hours or days.</li>
                        <li><strong>Link Expiration:</strong> Set a "Delete after X views/downloads" limit. <strong>Note:</strong> Once the limit is reached, the share link will be automatically revoked, but your original file remains safe in your drive.</li>
                    </ul>
                </section>

                <section class="help-section">
                    <h3><i class="fa-solid fa-chart-pie"></i> Storage & Dashboard</h3>
                    <p>Monitor your <strong>500MB Quota</strong> via the sidebar widget. Visit the <strong>Dashboard</strong> for a visual breakdown of your storage by category (Images, Videos, Documents, etc.).</p>
                </section>

                <section class="help-section">
                    <h3><i class="fa-solid fa-magnifying-glass"></i> Smart Search & Filters</h3>
                    <p>Use the search bar to find files instantly. Click the <strong>Filter icon</strong> to narrow down results by file type (e.g., only Images) or file size.</p>
                </section>

                <section class="help-section">
                    <h3><i class="fa-solid fa-star"></i> Favorites & Quick Access</h3>
                    <p>Click the <strong>Star icon</strong> on any file to add it to your Favorites. You can access all your starred items quickly from the "Favorites" tab in the sidebar.</p>
                </section>

                <div class="help-footer" style="margin-top: 2rem; text-align: center; border-top: 1px solid var(--border-color); padding-top: 1rem;">
                    <p>MyDrive v2.0 - Developed with ❤️ by <a href="https://www.facebook.com/share/18WnJDkZdP/" target="_blank">CodingVerse</a></p>
                </div>
            </div>
        </div>
    </div>

    <!-- Conflict Resolution Modal -->
    <div class="modal" id="conflict-modal">
        <div class="modal-content" style="max-width: 400px;">
            <div class="modal-header">
                <h2><i class="fa-solid fa-triangle-exclamation" style="color: var(--danger-color)"></i> File Exists</h2>
            </div>
            <div class="modal-body">
                <p id="conflict-message" style="margin-bottom: 1.5rem; color: var(--text-secondary); line-height: 1.5;"></p>
                <div class="checkbox-group mb-4">
                    <input type="checkbox" id="apply-to-all">
                    <label for="apply-to-all">Apply to all remaining conflicts</label>
                </div>
                <div class="modal-actions" style="display: flex; gap: 0.75rem;">
                    <button class="btn btn-secondary" id="conflict-skip" style="flex: 1;">Skip</button>
                    <button class="btn btn-primary" id="conflict-replace" style="flex: 1;">Replace</button>
                </div>
            </div>
        </div>
    </div>

    <!-- General Confirmation Modal -->
    <div class="modal" id="confirm-modal">
        <div class="modal-content" style="max-width: 400px;">
            <div class="modal-header">
                <h2 id="confirm-title">Confirm Action</h2>
            </div>
            <div class="modal-body">
                <p id="confirm-message" style="margin-bottom: 1.5rem; color: var(--text-secondary); line-height: 1.5;"></p>
                <div class="modal-actions" style="display: flex; gap: 0.75rem;">
                    <button class="btn btn-secondary" id="confirm-cancel" style="flex: 1;">Cancel</button>
                    <button class="btn btn-primary" id="confirm-ok" style="flex: 1;">Confirm</button>
                </div>
            </div>
        </div>
    </div>

    <script src="assets/script.js?v=<?php echo time(); ?>"></script>
    <script>
        // Session Inactivity Timeout (30 Minutes)
        let inactivityTimer;
        const resetTimer = () => {
            clearTimeout(inactivityTimer);
            inactivityTimer = setTimeout(() => {
                window.logout();
            }, 30 * 60 * 1000); // 30 mins
        };

        ['mousedown', 'mousemove', 'keypress', 'scroll', 'touchstart'].forEach(evt => 
            document.addEventListener(evt, resetTimer, true)
        );
        resetTimer();
    </script>
    <div id="toast-container" class="toast-container"></div>
</body>
</html>

function escapeHTML(str) {
    const div = document.createElement('div');
    div.textContent = str;
    return div.innerHTML;
}

document.addEventListener('DOMContentLoaded', () => {
    // Only run on dashboard
    if (!document.getElementById('files-list')) return;

    const API_BASE = 'api';
    
    // Elements
    const filesList = document.getElementById('files-list');
    const storageText = document.getElementById('storage-text');
    const storageProgress = document.getElementById('storage-progress');
    const storageStatus = document.getElementById('storage-status');
    const dropZone = document.getElementById('drop-zone');
    const fileInput = document.getElementById('file-input');
    const uploadQueue = document.getElementById('upload-queue');
    const uploadFilename = document.getElementById('upload-filename');
    
    // Modal Elements
    const shareModal = document.getElementById('share-modal');
    const closeModalBtn = document.getElementById('close-modal');
    const shareLinkInput = document.getElementById('share-link');
    const copyLinkBtn = document.getElementById('copy-link');
    const revokeLinkBtn = document.getElementById('revoke-link');
    
    // Mobile Elements
    const menuToggle = document.getElementById('menu-toggle');
    const sidebar = document.querySelector('.sidebar');
    const sidebarOverlay = document.getElementById('sidebar-overlay');

    const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

    let currentShareId = null;
    let allFiles = [];
    let currentFolderId = null;
    let currentSort = { column: 'created_at', direction: 'desc' };
    let selectedItems = new Set();
    let viewMode = 'all'; // 'all', 'favorites', 'trash'
    let displayMode = localStorage.getItem('displayMode') || 'list'; // 'list' or 'grid'
    let currentDisplayCount = 50;
    let filteredItems = [];
    let applyToAllConflict = null; // 'skip' or 'replace'
    let currentUploadXHR = null;
    let isUploadCancelled = false;

    // Elements
    const breadcrumbs = document.getElementById('breadcrumbs');
    const newFolderBtn = document.getElementById('new-folder-btn-desktop');
    const actionBar = document.querySelector('.action-bar');
    const pageTitle = document.querySelector('.page-title');
    const selectAllCheckbox = document.getElementById('select-all');
    const bulkActionsBar = document.getElementById('bulk-actions-bar');
    const selectionCountEl = document.getElementById('selection-count');
    const bulkDeleteBtn = document.getElementById('bulk-delete-btn');
    const bulkShareBtn = document.getElementById('bulk-share-btn');
    const bulkDownloadBtn = document.getElementById('bulk-download-btn');
    const bulkCancelBtn = document.getElementById('bulk-cancel-btn');

    const listViewBtn = document.getElementById('list-view-btn');
    const gridViewBtn = document.getElementById('grid-view-btn');
    const emptyTrashBtn = document.getElementById('empty-trash-btn');
    const tableContainer = document.querySelector('.table-container');

    const renameModal = document.getElementById('rename-modal');
    const renameInput = document.getElementById('rename-input');
    const tagsInput = document.getElementById('tags-input');
    const colorPicker = document.getElementById('color-picker');
    const confirmRenameBtn = document.getElementById('confirm-rename');
    const closeRenameBtn = document.getElementById('close-rename');
    let itemToRename = null;
    let selectedColor = null;

    // ... Preview elements ...
    const previewModal = document.getElementById('preview-modal');
    const filterToggle = document.getElementById('filter-toggle');
    const searchFilters = document.getElementById('search-filters');
    const typeFilter = document.getElementById('type-filter');
    const sizeFilter = document.getElementById('size-filter');

    const dashboardModal = document.getElementById('dashboard-modal');
    const closeDashboardBtn = document.getElementById('close-dashboard');
    const dashTotalUsed = document.getElementById('dash-total-used');
    const storageBarMulti = document.getElementById('storage-bar-multi');
    const categoryStats = document.getElementById('category-stats');

    // ... rest of elements
    const previewTitle = document.getElementById('preview-title');
    const previewContent = document.getElementById('preview-content');
    const previewDownload = document.getElementById('preview-download');
    const closePreviewBtn = document.getElementById('close-preview');
    const searchInput = document.getElementById('file-search');
    const detailsPanel = document.getElementById('details-panel');
    const detailsContent = document.getElementById('details-content');
    const closeDetailsBtn = document.getElementById('close-details');
    const sortFilter = document.getElementById('sort-filter');
    const sortDirBtn = document.getElementById('sort-dir-btn');

    const helpBtn = document.getElementById('help-btn');
    const filesSection = document.querySelector('.files-section');
    const helpModal = document.getElementById('help-modal');
    const closeHelpBtn = document.getElementById('close-help');

    if (helpBtn) {
        helpBtn.addEventListener('click', (e) => {
            e.preventDefault();
            helpModal.classList.add('active');
        });
    }

    const helpBtnMobile = document.getElementById('help-btn-mobile');
    if (helpBtnMobile) {
        helpBtnMobile.addEventListener('click', (e) => {
            e.preventDefault();
            helpModal.classList.add('active');
        });
    }

    if (closeHelpBtn) {
        closeHelpBtn.addEventListener('click', () => {
            helpModal.classList.remove('active');
        });
    }

    // Utility: Format Bytes
    function formatBytes(bytes, precision = 2) {
        if (bytes === 0) return '0 B';
        const k = 1024;
        const dm = precision < 0 ? 0 : precision;
        const sizes = ['B', 'KB', 'MB', 'GB', 'TB'];
        const i = Math.floor(Math.log(bytes) / Math.log(k));
        return parseFloat((bytes / Math.pow(k, i)).toFixed(dm)) + ' ' + sizes[i];
    }

    // Utility: Format Date
    function formatDate(dateString) {
        const date = new Date(dateString);
        return date.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
    }

    // Render Breadcrumbs
    function renderBreadcrumbs(crumbs) {
        let html = `<span class="breadcrumb-item ${!currentFolderId ? 'active' : ''}" onclick="navigateToFolder(null)">My Drive</span>`;
        crumbs.forEach((crumb, index) => {
            const isActive = index === crumbs.length - 1;
            html += `<span class="breadcrumb-item ${isActive ? 'active' : ''}" onclick="navigateToFolder(${crumb.id})">${crumb.name}</span>`;
        });
        breadcrumbs.innerHTML = html;
    }

    // Navigate to Folder
    window.navigateToFolder = (id) => {
        currentFolderId = id;
        loadFiles();
    };

    // Render Files/Folders
    function renderFiles(items, clear = true) {
        filteredItems = items;
        filesList.innerHTML = '';
        
        const start = (currentPage - 1) * itemsPerPage;
        const end = start + itemsPerPage;
        const visibleItems = items.slice(start, end);
        
        if (visibleItems.length === 0) {
            filesList.innerHTML = `<tr><td colspan="5" class="empty-state">No items found.</td></tr>`;
            return;
        }

        const html = visibleItems.map(item => {
            const isFolder = item.type === 'folder';
            const itemId = `${item.type}-${item.id}`;
            const isChecked = selectedItems.has(itemId);
            const icon = isFolder ? 'fa-folder' : `fa-file${(item.mime_type || '').includes('image') ? '-image' : (item.mime_type || '').includes('video') ? '-video' : (item.mime_type || '').includes('pdf') ? '-pdf' : ''}`;
            const clickAction = isFolder ? `navigateToFolder(${item.id})` : `openPreview(${item.id})`;

            return `
                <tr class="${isChecked ? 'selected' : ''}" 
                    onclick="showDetails(${item.id}, '${item.type}')"
                    draggable="true"
                    ondragstart="handleDragStart(event, '${item.type}', ${item.id})"
                    ${isFolder ? `ondragover="handleDragOver(event)" ondragleave="handleDragLeave(event)" ondrop="handleDrop(event, ${item.id})"` : ''}
                >
                    <td>
                        <input type="checkbox" class="item-checkbox" data-id="${itemId}" ${isChecked ? 'checked' : ''} onclick="toggleItemSelection(event, '${itemId}')">
                    </td>
                    <td onclick="event.stopPropagation(); ${clickAction}">
                        <div class="file-name-cell" style="cursor: pointer">
                            <button class="btn-star ${item.is_favorite ? 'active' : ''}" onclick="toggleFavorite(event, '${item.type}', ${item.id})">
                                <i class="fa-${item.is_favorite ? 'solid' : 'regular'} fa-star"></i>
                            </button>
                            <div class="file-thumb-container">
                                <i class="fa-solid ${icon}" style="${item.color ? `color: ${item.color}` : ''}"></i>
                            </div>
                            <div style="display: flex; flex-direction: column;">
                                <span title="${escapeHTML(item.name)}">${escapeHTML(item.name)}</span>
                                <div class="tags-list">
                                    ${item.tags ? item.tags.split(',').map(tag => `<span class="tag">${tag.trim()}</span>`).join('') : ''}
                                </div>
                            </div>
                        </div>
                    </td>
                    <td>${formatDate(item.created_at)}</td>
                    <td>${isFolder ? '--' : formatBytes(item.size)}</td>
                    <td>
                        <div class="actions-cell">
                            ${viewMode === 'trash' ? `
                                <button class="btn btn-icon" onclick="event.stopPropagation(); restoreItem(${item.id}, '${item.type}')" title="Restore">
                                    <i class="fa-solid fa-rotate-left"></i>
                                </button>
                                <button class="btn btn-icon" onclick="event.stopPropagation(); ${isFolder ? 'deleteFolder' : 'deleteFile'}(${item.id}, true)" title="Delete Permanently">
                                    <i class="fa-solid fa-trash-can"></i>
                                </button>
                            ` : `
                                ${!isFolder ? `
                                    <a href="${API_BASE}/download.php?id=${item.id}" class="btn btn-icon" title="Download" onclick="event.stopPropagation()">
                                        <i class="fa-solid fa-download"></i>
                                    </a>
                                ` : ''}
                                <button class="btn btn-icon" onclick="openRenameModal(event, '${item.type}', ${item.id}, '${item.name}')" title="Rename">
                                    <i class="fa-solid fa-pen-to-square"></i>
                                </button>
                                <button class="btn btn-icon ${item.share_token ? 'active' : ''}" onclick="event.stopPropagation(); openShareModal(${item.id}, '${item.share_token || ''}', ${isFolder})" title="Share">
                                    <i class="fa-solid fa-share-nodes"></i>
                                </button>
                                <button class="btn btn-icon" onclick="event.stopPropagation(); ${isFolder ? 'deleteFolder' : 'deleteFile'}(${item.id})" title="Move to Trash">
                                    <i class="fa-solid fa-trash"></i>
                                </button>
                                <button class="btn btn-icon btn-danger-hover" onclick="event.stopPropagation(); ${isFolder ? 'deleteFolder' : 'deleteFile'}(${item.id}, true)" title="Delete Permanently">
                                    <i class="fa-solid fa-trash-can"></i>
                                </button>
                            `}
                        </div>
                    </td>
                </tr>
            `;
        }).join('');

        filesList.innerHTML = html;
        renderPagination(items.length);
    }

    // Fetch Files
    // Toast System
    function showToast(message, type = 'success') {
        const container = document.getElementById('toast-container');
        const toast = document.createElement('div');
        toast.className = `toast toast-${type}`;
        
        let icon = 'fa-check-circle';
        if (type === 'error') icon = 'fa-exclamation-circle';
        if (type === 'info') icon = 'fa-info-circle';
        
        toast.innerHTML = `
            <i class="fa-solid ${icon}"></i>
            <span>${message}</span>
        `;
        
        container.appendChild(toast);
        
        // Animate in
        setTimeout(() => toast.classList.add('active'), 10);
        
        // Remove after 3 seconds
        setTimeout(() => {
            toast.classList.remove('active');
            setTimeout(() => toast.remove(), 300);
        }, 3000);
    }

    async function loadFiles() {
        currentDisplayCount = 50; // Reset pagination
        try {
            let url = `${API_BASE}/files.php?`;
            if (currentFolderId) url += `folder_id=${currentFolderId}&`;
            if (viewMode === 'trash') url += `view=trash&`;
            if (viewMode === 'favorites') url += `view=favorites&`;
            
            const res = await fetch(url);
            const data = await res.json();
            
            if (data.error) throw new Error(data.error);

            allFiles = data.items;
 
            if (viewMode === 'favorites') {
                pageTitle.innerText = 'Favorites';
                newFolderBtn.style.display = 'none';
                dropZone.style.display = 'none';
                emptyTrashBtn.style.display = 'none';
            } else if (viewMode === 'trash') {
                pageTitle.innerText = 'Trash';
                newFolderBtn.style.display = 'none';
                dropZone.style.display = 'none';
                emptyTrashBtn.style.display = 'block';
            } else {
                pageTitle.innerText = currentFolderId ? (data.breadcrumbs[data.breadcrumbs.length-1]?.name || 'Folder') : 'All Files';
                newFolderBtn.style.display = 'block';
                dropZone.style.display = 'flex';
                emptyTrashBtn.style.display = 'none';
            }
            actionBar.style.display = 'flex';

            renderBreadcrumbs(data.breadcrumbs || []);

            // Update Storage Info
            if (data.storage) {
                storageText.innerText = formatBytes(data.storage.used || 0);
                storageProgress.style.width = `${data.storage.percentage || 0}%`;
                storageStatus.innerText = `${formatBytes((data.storage.max || 0) - (data.storage.used || 0))} free`;
            }

            applySortAndSearch();

        } catch (err) {
            console.error(err);
            filesList.innerHTML = `<tr><td colspan="5" class="empty-state" style="color: var(--danger-color)">Failed to load files. Check console.</td></tr>`;
        } finally {
            // Hide preloader ALWAYS
            const preloader = document.getElementById('app-preloader');
            if (preloader) {
                preloader.style.opacity = '0';
                setTimeout(() => preloader.remove(), 500);
            }
        }
    }

    // Search & Filter Logic
    filterToggle.addEventListener('click', (e) => {
        e.stopPropagation();
        searchFilters.classList.toggle('active');
    });

    document.addEventListener('click', (e) => {
        if (!searchFilters.contains(e.target) && e.target !== filterToggle) {
            searchFilters.classList.remove('active');
        }
    });

    typeFilter.addEventListener('change', applySortAndSearch);
    sizeFilter.addEventListener('change', applySortAndSearch);

    let searchTimeout = null;
    searchInput.addEventListener('input', () => {
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(() => {
            const query = searchInput.value.trim();
            if (query.length >= 2) {
                performGlobalSearch(query);
            } else {
                if (viewMode === 'search') {
                    viewMode = 'all'; 
                    loadFiles();
                } else {
                    applySortAndSearch();
                }
            }
        }, 500);
    });

    async function performGlobalSearch(query) {
        try {
            const res = await fetch(`${API_BASE}/search.php?q=${encodeURIComponent(query)}`);
            const data = await res.json();
            
            if (data.items) {
                viewMode = 'search';
                pageTitle.innerText = `Search results for "${query}"`;
                allFiles = data.items;
                renderFiles(allFiles);
                
                // Hide breadcrumbs and upload during search
                breadcrumbs.innerHTML = '<span class="breadcrumb-item active">Search Results</span>';
                newFolderBtn.style.display = 'none';
                dropZone.style.display = 'none';
            }
        } catch (err) {
            console.error('Search failed', err);
        }
    }

    function applySortAndSearch() {
        let items = [...allFiles];
        const query = searchInput.value.toLowerCase().trim();
        const type = typeFilter.value;
        const minSize = parseInt(sizeFilter.value) * 1024 * 1024;

        // If we are in search mode, we don't filter locally anymore, just sort
        if (viewMode !== 'search') {
            if (query) {
                items = items.filter(item => item.name.toLowerCase().includes(query));
            }
        }

        if (type !== 'all') {
            items = items.filter(item => {
                if (item.type === 'folder') return false;
                if (type === 'image') return item.mime_type.includes('image');
                if (type === 'video') return item.mime_type.includes('video');
                if (type === 'pdf') return item.mime_type.includes('pdf');
                if (type === 'archive') return item.mime_type.includes('zip') || item.mime_type.includes('rar');
                return true;
            });
        }

        if (minSize > 0) {
            items = items.filter(item => item.type === 'file' && item.size >= minSize);
        }
        
        // Sort
        items.sort((a, b) => {
            let valA = a[currentSort.column];
            let valB = b[currentSort.column];
            
            if (currentSort.column === 'name') {
                valA = valA.toLowerCase();
                valB = valB.toLowerCase();
            }

            if (valA < valB) return currentSort.direction === 'asc' ? -1 : 1;
            if (valA > valB) return currentSort.direction === 'asc' ? 1 : -1;
            return 0;
        });

        renderFiles(items);
    }

    // Preview Logic
    window.openPreview = async (id) => {
        const file = allFiles.find(f => f.id === id);
        if (!file) return;

        previewTitle.innerText = file.name;
        previewDownload.href = `${API_BASE}/download.php?id=${file.id}`;
        previewContent.innerHTML = '<div class="loading">Loading preview...</div>';
        previewModal.classList.add('active');

        const fileUrl = `${API_BASE}/download.php?id=${file.id}&preview=1`;

        if (file.mime_type.includes('image')) {
            previewContent.innerHTML = `<img src="${fileUrl}" alt="${file.name}">`;
        } else if (file.mime_type.includes('video')) {
            previewContent.innerHTML = `<video src="${fileUrl}" controls autoplay></video>`;
        } else if (file.mime_type.includes('audio')) {
            previewContent.innerHTML = `<audio src="${fileUrl}" controls autoplay style="width: 100%; margin-top: 20px;"></audio>`;
        } else if (file.mime_type.includes('pdf')) {
            previewContent.innerHTML = `<iframe src="${fileUrl}" class="pdf-viewer"></iframe>`;
        } else if (file.mime_type.includes('text') || file.mime_type.includes('javascript') || file.mime_type.includes('json') || file.name.endsWith('.php')) {
            try {
                const res = await fetch(fileUrl);
                const text = await res.text();
                const ext = file.name.split('.').pop();
                previewContent.innerHTML = `<pre><code class="language-${ext}">${text.replace(/</g, '&lt;').replace(/>/g, '&gt;')}</code></pre>`;
                hljs.highlightAll();
            } catch (err) {
                previewContent.innerHTML = `<div class="error-state"><h3>Failed to load code preview</h3></div>`;
            }
        } else {
            previewContent.innerHTML = `
                <div class="error-state">
                    <i class="fa-solid fa-file-circle-question"></i>
                    <h3>Preview not available</h3>
                    <p>This file type cannot be previewed. Please download it to view.</p>
                </div>
            `;
        }
    };

    function closePreview() {
        previewModal.classList.remove('active');
        previewContent.innerHTML = '';
    }

    closePreviewBtn.addEventListener('click', closePreview);
    previewModal.addEventListener('click', (e) => {
        if (e.target === previewModal) closePreview();
    });

    // Search Listener
    searchInput.addEventListener('input', applySortAndSearch);

    // Sort Listeners
    document.querySelectorAll('th.sortable').forEach(th => {
        th.addEventListener('click', () => {
            const col = th.dataset.sort;
            if (currentSort.column === col) {
                currentSort.direction = currentSort.direction === 'asc' ? 'desc' : 'asc';
            } else {
                currentSort.column = col;
                currentSort.direction = 'asc';
            }
            syncSortUI();
            applySortAndSearch();
        });
    });

    if (sortFilter) {
        sortFilter.addEventListener('change', () => {
            currentSort.column = sortFilter.value;
            syncSortUI();
            applySortAndSearch();
        });
    }

    if (sortDirBtn) {
        sortDirBtn.addEventListener('click', () => {
            currentSort.direction = currentSort.direction === 'asc' ? 'desc' : 'asc';
            syncSortUI();
            applySortAndSearch();
        });
    }

    function syncSortUI() {
        // Update table headers
        document.querySelectorAll('th.sortable').forEach(th => {
            th.classList.remove('asc', 'desc');
            if (th.dataset.sort === currentSort.column) {
                th.classList.add(currentSort.direction);
            }
        });

        // Update mobile filter inputs
        if (sortFilter) sortFilter.value = currentSort.column;
        if (sortDirBtn) {
            const icon = sortDirBtn.querySelector('i');
            if (icon) {
                icon.className = currentSort.direction === 'asc' ? 'fa-solid fa-sort-up' : 'fa-solid fa-sort-down';
            }
        }
    }

    // Details Panel Logic
    window.showDetails = (id, type) => {
        const item = allFiles.find(i => i.id === id && i.type === type);
        if (!item) return;

        const isFolder = type === 'folder';
        const mime = item.mime_type || '';
        const icon = isFolder ? 'fa-folder' : `fa-file${mime.includes('image') ? '-image' : mime.includes('video') ? '-video' : mime.includes('audio') ? '-audio' : mime.includes('pdf') ? '-pdf' : ''}`;
        
        let thumbContent = `<i class="fa-solid ${icon}"></i>`;
        if (!isFolder && mime.includes('image')) {
            thumbContent = `<div class="details-thumb-container">
                <i class="fa-solid fa-file-image details-thumb-placeholder"></i>
                <img src="${API_BASE}/download.php?id=${item.id}&preview=1" alt="${item.name}" onerror="this.style.display='none'">
            </div>`;
        }
    
        detailsContent.innerHTML = `
            <div class="preview-thumb">
                ${thumbContent}
            </div>
            <div class="detail-item">
                <span class="detail-label">Name</span>
                <span class="detail-value">${escapeHTML(item.name)}</span>
            </div>
            <div class="detail-item">
                <span class="detail-label">Type</span>
                <span class="detail-value">${isFolder ? 'Folder' : item.mime_type}</span>
            </div>
            <div class="detail-item">
                <span class="detail-label">Size</span>
                <span class="detail-value">${isFolder ? '--' : formatBytes(item.size)}</span>
            </div>
            <div class="detail-item">
                <span class="detail-label">Created</span>
                <span class="detail-value">${formatDate(item.created_at)}</span>
            </div>
            <div class="detail-item">
                <span class="detail-label">Analytics</span>
                <span class="detail-value">
                    <i class="fa-solid fa-eye"></i> ${item.view_count || 0} views<br>
                    <i class="fa-solid fa-download"></i> ${item.download_count || 0} downloads
                </span>
            </div>
            ${item.share_token ? `
                <div class="detail-item">
                    <span class="detail-label">Sharing</span>
                    <span class="detail-value" style="color: var(--accent-color)">
                        Public Link Active<br>
                        ${item.share_custom_slug ? `<small>/f/${item.share_custom_slug}</small>` : ''}
                    </span>
                </div>
            ` : ''}
        `;

        detailsPanel.style.display = 'flex';
    };

    closeDetailsBtn.addEventListener('click', () => {
        detailsPanel.style.display = 'none';
    });

    // Display Mode Toggle
    function updateDisplayMode() {
        if (displayMode === 'grid') {
            tableContainer.classList.add('grid-view');
            gridViewBtn.classList.add('active');
            listViewBtn.classList.remove('active');
        } else {
            tableContainer.classList.remove('grid-view');
            listViewBtn.classList.add('active');
            gridViewBtn.classList.remove('active');
        }
        localStorage.setItem('displayMode', displayMode);
    }

    listViewBtn.addEventListener('click', () => {
        displayMode = 'list';
        updateDisplayMode();
    });

    gridViewBtn.addEventListener('click', () => {
        displayMode = 'grid';
        updateDisplayMode();
    });

    updateDisplayMode();

    // Rename Logic
    window.openRenameModal = (e, type, id, oldName) => {
        e.stopPropagation();
        const item = allFiles.find(i => i.id === id && i.type === type);
        itemToRename = { type, id };
        renameInput.value = oldName;
        tagsInput.value = item?.tags || '';
        selectedColor = item?.color || '';
        
        document.querySelectorAll('.color-opt').forEach(opt => {
            opt.classList.toggle('active', opt.dataset.color === selectedColor);
        });

        renameModal.classList.add('active');
        renameInput.focus();

        // Select only the filename part, not the extension
        const lastDot = oldName.lastIndexOf('.');
        if (type === 'file' && lastDot > 0) {
            renameInput.setSelectionRange(0, lastDot);
        } else {
            renameInput.select();
        }
    };

    colorPicker.addEventListener('click', (e) => {
        const opt = e.target.closest('.color-opt');
        if (opt) {
            selectedColor = opt.dataset.color;
            document.querySelectorAll('.color-opt').forEach(o => o.classList.remove('active'));
            opt.classList.add('active');
        }
    });

    closeRenameBtn.addEventListener('click', () => renameModal.classList.remove('active'));

    confirmRenameBtn.addEventListener('click', async () => {
        const newName = renameInput.value.trim();
        const tags = tagsInput.value.trim();
        if (!itemToRename) return;

        try {
            const res = await fetch(`${API_BASE}/rename.php`, {
                method: 'POST',
                headers: { 
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': CSRF_TOKEN 
                },
                body: JSON.stringify({ ...itemToRename, name: newName, color: selectedColor, tags })
            });
            const data = await res.json();
            if (data.success) {
                renameModal.classList.remove('active');
                loadFiles();
            } else {
                showToast(data.error || 'Failed to update', 'error');
            }
        } catch (err) {
            showToast('Error updating item', 'error');
        }
    });

    // Trash Logic
    window.loadTrash = (e) => {
        if (e) e.preventDefault();
        viewMode = 'trash';
        currentFolderId = null;
        updateNavActive();
        loadFiles();
    };

    // Update deleteFile to use trash or direct delete
    window.deleteFile = async (id, force = false) => {
        if (viewMode === 'trash' || force) {
            if (!(await showConfirmModal('Permanent Delete', 'Permanently delete this file? This cannot be undone.', 'Delete Permanently', 'danger'))) return;
            await trashAction('delete', 'file', id);
        } else {
            if (!(await showConfirmModal('Move to Trash', 'Move this file to Trash?', 'Move to Trash', 'danger'))) return;
            await trashAction('trash', 'file', id);
        }
    };

    window.deleteFolder = async (id, force = false) => {
        if (viewMode === 'trash' || force) {
            if (!(await showConfirmModal('Permanent Delete', 'Permanently delete this folder and all contents?', 'Delete All', 'danger'))) return;
            await trashAction('delete', 'folder', id);
        } else {
            if (!(await showConfirmModal('Move to Trash', 'Move this folder to Trash?', 'Move to Trash', 'danger'))) return;
            await trashAction('trash', 'folder', id);
        }
    };

    window.restoreItem = async (id, type) => {
        await trashAction('restore', type, id);
    };

    async function trashAction(action, type, id) {
        try {
            const res = await fetch(`${API_BASE}/trash.php`, {
                method: 'POST',
                headers: { 
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': CSRF_TOKEN 
                },
                body: JSON.stringify({ action, type, id })
            });
            const data = await res.json();
            if (data.success) {
                loadFiles();
            } else {
                showToast(data.error || 'Operation failed', 'error');
            }
        } catch (err) {
            showToast('Error performing trash operation', 'error');
        }
    }

    // Dashboard Logic
    window.openDashboard = async (e) => {
        if (e) e.preventDefault();
        try {
            const res = await fetch(`${API_BASE}/dashboard_stats.php`);
            const data = await res.json();
            if (data.success) {
                renderDashboard(data);
                dashboardModal.classList.add('active');
            }
        } catch (err) {
            console.error('Failed to load dashboard', err);
        }
    };

    function renderDashboard(data) {
        dashTotalUsed.innerText = formatBytes(data.total_used);
        
        const colors = {
            'Images': '#3b82f6',
            'Videos': '#ef4444',
            'Audio': '#10b981',
            'Documents': '#f59e0b',
            'Archives': '#8b5cf6',
            'Others': '#64748b'
        };

        const icons = {
            'Images': 'fa-image',
            'Videos': 'fa-video',
            'Audio': 'fa-music',
            'Documents': 'fa-file-pdf',
            'Archives': 'fa-file-zipper',
            'Others': 'fa-file'
        };

        storageBarMulti.innerHTML = '';
        categoryStats.innerHTML = '';

        data.stats.forEach(stat => {
            const percent = (stat.total_size / data.quota) * 100;
            const color = colors[stat.category] || colors['Others'];
            
            // Add segment to bar
            const segment = document.createElement('div');
            segment.className = 'storage-segment';
            segment.style.width = `${percent}%`;
            segment.style.background = color;
            segment.title = `${stat.category}: ${formatBytes(stat.total_size)}`;
            storageBarMulti.appendChild(segment);

            // Add to list
            categoryStats.innerHTML += `
                <div class="category-item">
                    <div class="category-icon" style="background: ${color}22; color: ${color}">
                        <i class="fa-solid ${icons[stat.category]}"></i>
                    </div>
                    <div class="category-info">
                        <h4>${stat.category}</h4>
                        <p>${stat.count} files • ${formatBytes(stat.total_size)}</p>
                    </div>
                </div>
            `;
        });
    }

    closeDashboardBtn.addEventListener('click', () => dashboardModal.classList.remove('active'));

    // Navigation Logic
    window.loadAllFiles = (e) => {
        if (e) e.preventDefault();
        viewMode = 'all';
        currentFolderId = null;
        updateNavActive();
        loadFiles();
    };

    window.loadFavorites = (e) => {
        if (e) e.preventDefault();
        viewMode = 'favorites';
        currentFolderId = null; // Maybe show favorites from all folders? For now, keep it simple.
        updateNavActive();
        loadFiles();
    };

    function updateNavActive() {
        document.querySelectorAll('.nav-item').forEach(item => {
            item.classList.remove('active');
            if (viewMode === 'all' && item.innerText.includes('All Files')) item.classList.add('active');
            if (viewMode === 'favorites' && item.innerText.includes('Favorites')) item.classList.add('active');
            if (viewMode === 'trash' && item.innerText.includes('Trash')) item.classList.add('active');
        });
    }

    // Toggle Favorite
    window.toggleFavorite = async (e, type, id) => {
        e.stopPropagation();
        try {
            const res = await fetch(`${API_BASE}/toggle_favorite.php`, {
                method: 'POST',
                headers: { 
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': CSRF_TOKEN 
                },
                body: JSON.stringify({ type, id })
            });
            const data = await res.json();
            if (data.success) {
                // Update local data to avoid full refresh
                const item = allFiles.find(i => i.id === id && i.type === type);
                if (item) {
                    item.is_favorite = data.is_favorite;
                    if (viewMode === 'favorites' && !data.is_favorite) {
                        allFiles = allFiles.filter(i => !(i.id === id && i.type === type));
                    }
                }
                applySortAndSearch();
            }
        } catch (err) {
            console.error('Failed to toggle favorite', err);
        }
    };

    // Bulk Actions Logic
    window.toggleItemSelection = (e, id) => {
        e.stopPropagation();
        if (selectedItems.has(id)) {
            selectedItems.delete(id);
        } else {
            selectedItems.add(id);
        }
        updateBulkUI();
        // Re-render only classes to avoid full redraw
        const row = e.target.closest('tr');
        row.classList.toggle('selected', selectedItems.has(id));
    };

    function updateBulkUI() {
        const count = selectedItems.size;
        selectionCountEl.innerText = count;
        if (count > 0) {
            bulkActionsBar.classList.add('active');
        } else {
            bulkActionsBar.classList.remove('active');
        }
        selectAllCheckbox.checked = count > 0 && count === allFiles.length;
    }

    selectAllCheckbox.addEventListener('change', () => {
        const isChecked = selectAllCheckbox.checked;
        if (isChecked) {
            allFiles.forEach(item => selectedItems.add(`${item.type}-${item.id}`));
        } else {
            selectedItems.clear();
        }
        
        // Optimize: Update DOM directly instead of full re-render
        document.querySelectorAll('.item-checkbox').forEach(cb => {
            cb.checked = isChecked;
            cb.closest('tr').classList.toggle('selected', isChecked);
        });
        
        updateBulkUI();
    });

    bulkCancelBtn.addEventListener('click', () => {
        selectedItems.clear();
        selectAllCheckbox.checked = false;
        document.querySelectorAll('.item-checkbox').forEach(cb => {
            cb.checked = false;
            cb.closest('tr').classList.remove('selected');
        });
        updateBulkUI();
    });

    bulkDownloadBtn.addEventListener('click', () => {
        const items = Array.from(selectedItems).map(id => {
            const parts = id.split('-');
            return { type: parts[0], id: parts[1] };
        });
        const itemsJson = encodeURIComponent(JSON.stringify(items));
        window.location.href = `${API_BASE}/bulk_download.php?items=${itemsJson}`;
    });

    bulkDeleteBtn.addEventListener('click', async () => {
        const action = (viewMode === 'trash') ? 'delete' : 'trash';
        const msg = (viewMode === 'trash') ? `Permanently delete ${selectedItems.size} items?` : `Move ${selectedItems.size} items to Trash?`;
        
        if (!(await showConfirmModal('Bulk Action', msg, (viewMode === 'trash' ? 'Delete' : 'Move to Trash'), 'danger'))) return;

        const items = Array.from(selectedItems).map(id => {
            const parts = id.split('-');
            return { type: parts[0], id: parts[1] };
        });

        try {
            const res = await fetch(`${API_BASE}/bulk_actions.php`, {
                method: 'POST',
                headers: { 
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': CSRF_TOKEN 
                },
                body: JSON.stringify({ action, items })
            });
            const data = await res.json();
            if (data.success) {
                selectedItems.clear();
                updateBulkUI();
                loadFiles();
            } else {
                showToast(data.error || 'Bulk operation failed', 'error');
            }
        } catch (err) {
            showToast('Error during bulk operation', 'error');
        }
    });

    bulkShareBtn.addEventListener('click', () => {
        const itemIds = Array.from(selectedItems)
            .filter(id => id.startsWith('file-'))
            .map(id => parseInt(id.replace('file-', '')));
        
        if (itemIds.length === 0) {
            showToast('Only files can be shared in bulk currently.', 'info');
            return;
        }
        
        openShareModal(itemIds);
    });

    // Drag & Drop Move
    window.handleDragStart = (e, type, id) => {
        e.dataTransfer.setData('application/json', JSON.stringify({ type, id }));
        e.dataTransfer.effectAllowed = 'move';
    };

    window.handleDragOver = (e) => {
        e.preventDefault();
        e.dataTransfer.dropEffect = 'move';
        const tr = e.target.closest('tr');
        if (tr) tr.classList.add('drag-target');
    };

    window.handleDragLeave = (e) => {
        const tr = e.target.closest('tr');
        if (tr) tr.classList.remove('drag-target');
    };

    window.handleDrop = async (e, targetFolderId) => {
        e.preventDefault();
        const tr = e.target.closest('tr');
        if (tr) tr.classList.remove('drag-target');

        const data = JSON.parse(e.dataTransfer.getData('application/json'));
        if (data.type === 'folder' && data.id === targetFolderId) return;

        try {
            const res = await fetch(`${API_BASE}/move.php`, {
                method: 'POST',
                headers: { 
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': CSRF_TOKEN 
                },
                body: JSON.stringify({ ...data, target_folder_id: targetFolderId })
            });
            const result = await res.json();
            if (result.success) {
                loadFiles();
            } else {
                showToast(result.error || 'Failed to move item', 'error');
            }
        } catch (err) {
            showToast('Error moving item', 'error');
        }
    };

    // Create Folder Logic
    const folderModal = document.getElementById('folder-modal');
    const newFolderNameInput = document.getElementById('new-folder-name');
    const confirmFolderBtn = document.getElementById('confirm-folder-btn');
    const cancelFolderBtn = document.getElementById('cancel-folder-btn');
    const closeFolderModalBtn = document.getElementById('close-folder-modal');

    window.openFolderModal = function() {
        newFolderNameInput.value = '';
        folderModal.classList.add('active');
        setTimeout(() => newFolderNameInput.focus(), 100);
    }

    window.closeFolderModal = function() {
        folderModal.classList.remove('active');
    }

    async function handleCreateFolder() {
        const name = newFolderNameInput.value.trim();
        if (!name) {
            showToast('Please enter a folder name', 'info');
            return;
        }

        try {
            const res = await fetch(`${API_BASE}/folders.php`, {
                method: 'POST',
                headers: { 
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': CSRF_TOKEN 
                },
                body: JSON.stringify({ action: 'create', name, parent_id: currentFolderId })
            });
            const data = await res.json();
            if (data.success) {
                closeFolderModal();
                loadFiles();
            } else {
                showToast(data.error || 'Failed to create folder', 'error');
            }
        } catch (err) {
            showToast('Error creating folder', 'error');
        }
    }

    if (newFolderBtn) newFolderBtn.addEventListener('click', window.openFolderModal);
    confirmFolderBtn.addEventListener('click', handleCreateFolder);
    if (cancelFolderBtn) cancelFolderBtn.addEventListener('click', window.closeFolderModal);
    if (closeFolderModalBtn) closeFolderModalBtn.addEventListener('click', window.closeFolderModal);

    newFolderNameInput.addEventListener('keydown', (e) => {
        if (e.key === 'Enter') handleCreateFolder();
        if (e.key === 'Escape') window.closeFolderModal();
    });

    // Delete Folder

    // Upload File
    // Upload File with cumulative progress support
    async function uploadFile(file, path = '', force = false, currentIdx = 1, totalCount = 1, batchState = null) {
        if (!file || isUploadCancelled) return;

        const uploadCard = document.getElementById('upload-queue');
        const filenameEl = document.getElementById('upload-filename');
        const countEl = document.getElementById('upload-count');
        const progressFill = document.getElementById('upload-progress-fill');
        const percentEl = document.getElementById('upload-percent');
        const statusText = document.getElementById('upload-status-text');

        uploadCard.classList.add('active');
        // Show full path if available
        const displayPath = path ? path + file.name : file.name;
        filenameEl.innerText = displayPath;
        filenameEl.title = displayPath; // Add tooltip for long names
        countEl.innerText = `File ${currentIdx} of ${totalCount}`;
        statusText.innerText = totalCount > 1 ? 'Uploading Batch...' : 'Uploading File...';
        
        if (!batchState) {
            progressFill.style.width = '0%';
            percentEl.innerText = '0%';
        }

        const formData = new FormData();
        formData.append('file', file);
        formData.append('folder_id', currentFolderId || '');
        if (path) formData.append('path', path);
        if (force) formData.append('force', 'true');

        return new Promise((resolve, reject) => {
            const xhr = new XMLHttpRequest();
            currentUploadXHR = xhr;
            let lastLoaded = 0;
            
            xhr.upload.addEventListener('progress', (e) => {
                if (isUploadCancelled) {
                    xhr.abort();
                    return;
                }
                if (e.lengthComputable) {
                    if (batchState) {
                        const delta = e.loaded - lastLoaded;
                        lastLoaded = e.loaded;
                        batchState.loaded += delta;
                        const overallPercent = Math.round((batchState.loaded / batchState.total) * 100);
                        progressFill.style.width = `${overallPercent}%`;
                        percentEl.innerText = `${overallPercent}%`;
                    } else {
                        const percent = Math.round((e.loaded / e.total) * 100);
                        progressFill.style.width = `${percent}%`;
                        percentEl.innerText = `${percent}%`;
                    }
                }
            });

            xhr.addEventListener('load', () => {
                currentUploadXHR = null;
                if (isUploadCancelled) {
                    reject('Cancelled');
                    return;
                }
                // Ensure we mark this file as fully loaded for batch state even if progress didn't fire 100%
                if (batchState) {
                    const remaining = file.size - lastLoaded;
                    batchState.loaded += remaining;
                }
                
                try {
                    const data = JSON.parse(xhr.responseText);
                    if (data.warning === 'duplicate') {
                        if (applyToAllConflict) {
                            if (applyToAllConflict === 'replace') {
                                resolve(uploadFile(file, path, true, currentIdx, totalCount, batchState));
                            } else {
                                resolve(null);
                            }
                        } else {
                            // Inline Conflict Resolution in the Card
                            const mainUI = document.getElementById('upload-main-ui');
                            const conflictUI = document.getElementById('upload-conflict-ui');
                            const msgEl = document.getElementById('card-conflict-message');
                            const skipBtn = document.getElementById('card-conflict-skip');
                            const replaceBtn = document.getElementById('card-conflict-replace');
                            const applyAllCheck = document.getElementById('card-apply-all');

                            mainUI.style.display = 'none';
                            conflictUI.style.display = 'block';
                            msgEl.innerText = `"${file.name}" already exists. Replace it?`;
                            statusText.innerText = 'Action Required';

                            const cleanup = () => {
                                skipBtn.onclick = null;
                                replaceBtn.onclick = null;
                                mainUI.style.display = 'block';
                                conflictUI.style.display = 'none';
                                statusText.innerText = totalCount > 1 ? 'Uploading Batch...' : 'Uploading File...';
                            };

                            skipBtn.onclick = () => {
                                if (applyAllCheck.checked) applyToAllConflict = 'skip';
                                cleanup();
                                resolve(null);
                            };

                            replaceBtn.onclick = () => {
                                if (applyAllCheck.checked) applyToAllConflict = 'replace';
                                cleanup();
                                resolve(uploadFile(file, path, true, currentIdx, totalCount, batchState));
                            };
                        }
                    } else if (xhr.status >= 200 && xhr.status < 300 && !data.error) {
                        if (!batchState || currentIdx === totalCount) loadFiles();
                        resolve(data);
                    } else {
                        showToast(data.error || 'Upload failed', 'error');
                        reject(data.error);
                    }
                } catch (err) {
                    reject(err);
                }
            });

            xhr.addEventListener('error', () => {
                currentUploadXHR = null;
                if (!isUploadCancelled) showToast('Network error during upload.', 'error');
                reject();
            });

            xhr.addEventListener('abort', () => {
                currentUploadXHR = null;
                reject('Cancelled');
            });

            xhr.open('POST', `${API_BASE}/upload.php`);
            xhr.setRequestHeader('X-CSRF-Token', CSRF_TOKEN);
            xhr.send(formData);
        });
    }

    const cancelUploadBtn = document.getElementById('cancel-upload-btn');
    if (cancelUploadBtn) {
        cancelUploadBtn.addEventListener('click', async () => {
            if (!(await showConfirmModal('Cancel Upload', 'Are you sure you want to cancel the current upload?', 'Yes, Cancel', 'danger'))) return;
            
            isUploadCancelled = true;
            if (currentUploadXHR) {
                currentUploadXHR.abort();
            }
            document.getElementById('upload-queue').classList.remove('active');
            showToast('Upload cancelled', 'info');
        });
    }


    // Share File Logic
    window.openShareModal = async (id, token, isFolder = false) => {
        // Determine if this is a folder or bulk share
        const isBulk = Array.isArray(id);
        const file = !isBulk ? allFiles.find(f => f.id === id && f.type === (isFolder ? 'folder' : 'file')) : null;

        // Reset and show modal
        document.getElementById('share-advanced-opts').classList.remove('active');
        document.getElementById('share-pass').value = '';
        document.getElementById('share-expiry').value = '';
        document.getElementById('share-slug').value = file?.share_custom_slug || '';
        document.getElementById('share-one-time').checked = file?.share_one_time == 1;
        document.getElementById('sd-views').value = (file?.delete_after_views && file.delete_after_views > file.view_count) ? (file.delete_after_views - file.view_count) : '';
        document.getElementById('sd-downloads').value = (file?.delete_after_downloads && file.delete_after_downloads > file.download_count) ? (file.delete_after_downloads - file.download_count) : '';
        document.getElementById('qr-section').style.display = 'none';
        
        shareModal.classList.add('active');
        currentShareId = id;

        if (token) {
            updateShareLinkUI(token, file?.share_custom_slug);
            revokeLinkBtn.style.display = 'block';
        } else {
            generateShareLink(id, isFolder);
        }
    };

    function updateShareLinkUI(token, slug) {
        let basePath = window.location.href.split('?')[0].replace(/index\.php\/?$/, '');
        if (!basePath.endsWith('/')) basePath += '/';
        const link = slug ? `${basePath}f/${slug}` : `${basePath}s/${token}`;
        shareLinkInput.value = link;
        
        // QR Code - Replace localhost with local IP for mobile access
        let qrLink = link;
        if (qrLink.includes('localhost') && typeof SERVER_IP !== 'undefined' && SERVER_IP !== '127.0.0.1') {
            qrLink = qrLink.replace('localhost', SERVER_IP);
        }
        
        const qrImg = document.getElementById('share-qr');
        qrImg.src = `https://api.qrserver.com/v1/create-qr-code/?size=150x150&data=${encodeURIComponent(qrLink)}`;
        document.getElementById('qr-section').style.display = 'block';
    }

    async function generateShareLink(id, isFolder = false) {
        shareLinkInput.value = 'Generating link...';
        revokeLinkBtn.style.display = 'none';

        const isBulk = Array.isArray(id);

        try {
            const res = await fetch(`${API_BASE}/share.php`, {
                method: 'POST',
                headers: { 
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': CSRF_TOKEN 
                },
                body: JSON.stringify({ 
                    id: (isBulk || isFolder) ? null : id, 
                    folder_id: isFolder ? id : null,
                    ids: isBulk ? id : null,
                    action: 'generate' 
                })
            });
            const data = await res.json();
            
            if (data.success && data.shared) {
                updateShareLinkUI(data.token, data.slug);
                revokeLinkBtn.style.display = 'block';
                loadFiles(); // Refresh UI to show share icon
            }
        } catch (err) {
            shareLinkInput.value = 'Error generating link';
        }
    }

    document.getElementById('save-share-settings').addEventListener('click', async () => {
        const isBulk = Array.isArray(currentShareId);
        const folder = !isBulk ? allFiles.find(f => f.id === currentShareId && f.type === 'folder') : null;
        const isFolder = !!folder;

        const settings = {
            id: (isBulk || isFolder) ? null : currentShareId,
            folder_id: isFolder ? currentShareId : null,
            ids: isBulk ? currentShareId : null,
            action: 'update',
            password: document.getElementById('share-pass').value,
            expiry: document.getElementById('share-expiry').value,
            custom_slug: document.getElementById('share-slug').value,
            one_time: document.getElementById('share-one-time').checked ? 1 : 0,
            delete_after_views: document.getElementById('sd-views').value,
            delete_after_downloads: document.getElementById('sd-downloads').value
        };

        try {
            const res = await fetch(`${API_BASE}/share.php`, {
                method: 'POST',
                headers: { 
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': CSRF_TOKEN 
                },
                body: JSON.stringify(settings)
            });
            
            const data = await res.json();
            if (res.ok && data.success) {
                updateShareLinkUI(data.token, data.slug);
                showToast('Share settings updated successfully!', 'success');
                loadFiles();
            } else {
                showToast(data.error || 'Failed to update settings', 'error');
            }
        } catch (err) {
            console.error('Share Save Error:', err);
            showToast('Error saving share settings. Check console for details.', 'error');
        }
    });

    revokeLinkBtn.addEventListener('click', async () => {
        if (!currentShareId) return;
        if (!confirm('Are you sure you want to revoke this share link? It will stop working immediately.')) return;
        
        const isBulk = Array.isArray(currentShareId);
        try {
            const res = await fetch(`${API_BASE}/share.php`, {
                method: 'POST',
                headers: { 
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': CSRF_TOKEN 
                },
                body: JSON.stringify({ 
                    id: (isBulk || allFiles.find(f => f.id === currentShareId && f.type === 'folder')) ? null : currentShareId, 
                    folder_id: allFiles.find(f => f.id === currentShareId && f.type === 'folder') ? currentShareId : null,
                    ids: isBulk ? currentShareId : null,
                    action: 'revoke' 
                })
            });
            const data = await res.json();
            
            if (data.success && !data.shared) {
                closeModal();
                loadFiles(); // Refresh UI
            }
        } catch (err) {
            showToast('Failed to revoke access', 'error');
        }
    });

    copyLinkBtn.addEventListener('click', () => {
        shareLinkInput.select();
        document.execCommand('copy');
        copyLinkBtn.innerHTML = '<i class="fa-solid fa-check"></i> Copied';
        setTimeout(() => {
            copyLinkBtn.innerHTML = '<i class="fa-regular fa-copy"></i> Copy';
        }, 2000);
    });

    function closeModal() {
        shareModal.classList.remove('active');
        currentShareId = null;
    }

    closeModalBtn.addEventListener('click', closeModal);
    const activityModal = document.getElementById('activity-modal');
    const closeActivityBtn = document.getElementById('close-activity');
    const activityList = document.getElementById('activity-list');

    window.openActivityModal = async (e) => {
        if (e) e.preventDefault();
        activityModal.classList.add('active');
        activityList.innerHTML = '<li class="center" style="padding: 20px;">Loading activities...</li>';

        try {
            const res = await fetch(`${API_BASE}/activity.php`);
            const data = await res.json();
            
            if (data.logs && data.logs.length > 0) {
                activityList.innerHTML = data.logs.map(log => {
                    let icon = 'fa-circle-info';
                    if (log.action === 'upload') icon = 'fa-cloud-arrow-up';
                    if (log.action === 'trash') icon = 'fa-trash-can';
                    if (log.action === 'delete') icon = 'fa-circle-xmark';
                    if (log.action === 'share') icon = 'fa-share-nodes';

                    return `
                        <li class="activity-item">
                            <div class="activity-icon ${log.action}">
                                <i class="fa-solid ${icon}"></i>
                            </div>
                            <div class="activity-info">
                                <span class="activity-action">${log.action.toUpperCase()}</span>
                                <span class="activity-details">${escapeHTML(log.details)}</span>
                            </div>
                            <div class="activity-time">${formatDate(log.created_at)}</div>
                        </li>
                    `;
                }).join('');
            } else {
                activityList.innerHTML = '<li class="center" style="padding: 20px;">No recent activity found.</li>';
            }
        } catch (err) {
            activityList.innerHTML = '<li class="center" style="padding: 20px; color: var(--danger-color)">Error loading activities.</li>';
        }
    };

    if (closeActivityBtn) {
        closeActivityBtn.addEventListener('click', () => {
            activityModal.classList.remove('active');
        });
    }

    // Close modals on click outside
    window.addEventListener('click', (e) => {
        if (e.target.classList.contains('modal')) {
            e.target.classList.remove('active');
            // If it's the share modal, we might need special cleanup
            if (e.target.id === 'share-modal') closeModal();
        }
    });

    // Drag and Drop Events
    dropZone.addEventListener('click', () => {
        fileInput.click();
    });

    dropZone.addEventListener('dragover', (e) => {
        e.preventDefault();
        dropZone.classList.add('dragover');
    });

    dropZone.addEventListener('dragleave', () => {
        dropZone.classList.remove('dragover');
    });

    dropZone.addEventListener('drop', async (e) => {
        e.preventDefault();
        dropZone.classList.remove('dragover');
        
        const items = Array.from(e.dataTransfer.items).filter(item => item.kind === 'file');
        if (items.length === 0) return;

        // Reset conflict pref and cancel flag
        applyToAllConflict = null;
        isUploadCancelled = false;

        // 1. First, show card and start counting files
        document.getElementById('upload-queue').classList.add('active');
        document.getElementById('upload-status-text').innerText = 'Preparing...';
        document.getElementById('upload-filename').innerText = 'Calculating batch size...';
        document.getElementById('upload-progress-fill').style.width = '0%';
        document.getElementById('upload-percent').innerText = '0%';
        
        let allEntries = [];
        let totalBatchSize = 0;

        async function collectEntries(entry) {
            // Update UI during scan to show we are finding files
            document.getElementById('upload-filename').innerText = 'Scanning: ' + entry.name;
            
            if (entry.isFile) {
                const file = await new Promise(resolve => entry.file(resolve));
                allEntries.push({ entry, size: file.size });
                totalBatchSize += file.size;
            } else if (entry.isDirectory) {
                const reader = entry.createReader();
                const readAll = async () => {
                    let results = await new Promise(resolve => reader.readEntries(resolve));
                    for (const res of results) {
                        await collectEntries(res);
                    }
                };
                await readAll();
            }
        }

        for (const item of items) {
            const entry = item.webkitGetAsEntry();
            if (entry) await collectEntries(entry);
        }

        const total = allEntries.length;
        if (total === 0) {
            document.getElementById('upload-queue').classList.remove('active');
            return;
        }

        const batchState = { total: totalBatchSize, loaded: 0 };

        // 2. Upload them sequentially
        try {
            for (let i = 0; i < total; i++) {
                if (isUploadCancelled) break;
                const item = allEntries[i];
                const entry = item.entry;
                await new Promise((resolve, reject) => {
                    entry.file(async (file) => {
                        let relativePath = entry.fullPath || '';
                        if (relativePath.startsWith('/')) relativePath = relativePath.substring(1);
                        const pathParts = relativePath.split('/');
                        pathParts.pop();
                        const folderPath = pathParts.length > 0 ? pathParts.join('/') + '/' : '';
                        
                        try {
                            await uploadFile(file, folderPath, false, i + 1, total, batchState);
                            resolve();
                        } catch (err) {
                            reject(err);
                        }
                    });
                });
            }
        } catch (error) {
            isUploadCancelled = true;
            if (error !== 'Cancelled' && error !== 'cancelled') {
                console.error("Upload aborted:", error);
            }
        }
        
        loadFiles(); // Final refresh
        setTimeout(() => {
            document.getElementById('upload-queue').classList.remove('active');
        }, 1000);
    });

    const folderInput = document.getElementById('folder-input');

    fileInput.addEventListener('change', async (e) => {
        const files = Array.from(e.target.files);
        const total = files.length;
        if (total === 0) return;

        applyToAllConflict = null;
        isUploadCancelled = false;
        
        // Show card immediately
        document.getElementById('upload-queue').classList.add('active');
        document.getElementById('upload-status-text').innerText = 'Preparing...';
        document.getElementById('upload-filename').innerText = 'Calculating size...';
        document.getElementById('upload-progress-fill').style.width = '0%';
        document.getElementById('upload-percent').innerText = '0%';

        let totalBatchSize = files.reduce((sum, f) => sum + f.size, 0);
        const batchState = { total: totalBatchSize, loaded: 0 };

        try {
            for (let i = 0; i < total; i++) {
                if (isUploadCancelled) break;
                await uploadFile(files[i], '', false, i + 1, total, batchState);
            }
        } catch (error) {
            isUploadCancelled = true;
            if (error !== 'Cancelled' && error !== 'cancelled') {
                console.error("Upload aborted:", error);
            }
        }
        
        loadFiles();
        setTimeout(() => {
            document.getElementById('upload-queue').classList.remove('active');
        }, 1000);
    });

    if (folderInput) {
        folderInput.addEventListener('change', async (e) => {
            const files = Array.from(e.target.files);
            const total = files.length;
            if (total === 0) return;

            applyToAllConflict = null;
            isUploadCancelled = false;

            // Show card immediately
            document.getElementById('upload-queue').classList.add('active');
            document.getElementById('upload-status-text').innerText = 'Preparing...';
            document.getElementById('upload-filename').innerText = 'Scanning folder...';
            document.getElementById('upload-progress-fill').style.width = '0%';
            document.getElementById('upload-percent').innerText = '0%';

            let totalBatchSize = files.reduce((sum, f) => sum + f.size, 0);
            const batchState = { total: totalBatchSize, loaded: 0 };

            try {
                for (let i = 0; i < total; i++) {
                    if (isUploadCancelled) break;
                    let relPath = files[i].webkitRelativePath || '';
                    const parts = relPath.split('/');
                    parts.pop();
                    const folderPath = parts.length > 0 ? parts.join('/') + '/' : '';
                    await uploadFile(files[i], folderPath, false, i + 1, total, batchState);
                }
            } catch (error) {
                isUploadCancelled = true;
                if (error !== 'Cancelled' && error !== 'cancelled') {
                    console.error("Upload aborted:", error);
                }
            }
            
            loadFiles();
            setTimeout(() => {
                document.getElementById('upload-queue').classList.remove('active');
            }, 1000);
        });
    }

    // Mobile Sidebar Toggle
    if (menuToggle) {
        menuToggle.addEventListener('click', () => {
            sidebar.classList.add('active');
            sidebarOverlay.classList.add('active');
        });
    }

    if (sidebarOverlay) {
        sidebarOverlay.addEventListener('click', closeSidebar);
    }

    const mobileCloseSidebar = document.getElementById('mobile-close-sidebar');
    if (mobileCloseSidebar) {
        mobileCloseSidebar.addEventListener('click', closeSidebar);
    }

    function closeSidebar() {
        sidebar.classList.remove('active');
        sidebarOverlay.classList.remove('active');
    }

    // Conflict Resolution Logic
    window.showConfirmModal = function(title, message, confirmText = 'Confirm', type = 'primary') {
        return new Promise((resolve) => {
            const modal = document.getElementById('confirm-modal');
            if (!modal) {
                resolve(confirm(message));
                return;
            }
            const titleEl = document.getElementById('confirm-title');
            const msgEl = document.getElementById('confirm-message');
            const oldOkBtn = document.getElementById('confirm-ok');
            const oldCancelBtn = document.getElementById('confirm-cancel');

            // Clone buttons to clear all existing listeners
            const okBtn = oldOkBtn.cloneNode(true);
            const cancelBtn = oldCancelBtn.cloneNode(true);
            oldOkBtn.parentNode.replaceChild(okBtn, oldOkBtn);
            oldCancelBtn.parentNode.replaceChild(cancelBtn, oldCancelBtn);

            titleEl.innerText = title;
            msgEl.innerText = message;
            okBtn.innerText = confirmText;
            okBtn.className = `btn btn-${type}`;
            
            modal.classList.add('active');

            okBtn.addEventListener('click', () => {
                modal.classList.remove('active');
                resolve(true);
            });

                cancelBtn.addEventListener('click', () => {
                modal.classList.remove('active');
                resolve(false);
            });
        });
    }

    function showConflictModal(message) {
        return new Promise((resolve) => {
            const modal = document.getElementById('conflict-modal');
            const msgEl = document.getElementById('conflict-message');
            const applyAll = document.getElementById('apply-to-all');
            const oldReplaceBtn = document.getElementById('conflict-replace');
            const oldSkipBtn = document.getElementById('conflict-skip');

            // Clone buttons to clear all existing listeners
            const replaceBtn = oldReplaceBtn.cloneNode(true);
            const skipBtn = oldSkipBtn.cloneNode(true);
            oldReplaceBtn.parentNode.replaceChild(replaceBtn, oldReplaceBtn);
            oldSkipBtn.parentNode.replaceChild(skipBtn, oldSkipBtn);

            msgEl.innerText = message;
            applyAll.checked = false;
            modal.classList.add('active');

            replaceBtn.addEventListener('click', () => {
                if (applyAll.checked) applyToAllConflict = 'replace';
                modal.classList.remove('active');
                resolve('replace');
            });

            skipBtn.addEventListener('click', () => {
                if (applyAll.checked) applyToAllConflict = 'skip';
                modal.classList.remove('active');
                resolve('skip');
            });
        });
    }

    // Reset conflict preference on new input selection
    fileInput.addEventListener('click', () => applyToAllConflict = null);
    if (folderInput) folderInput.addEventListener('click', () => applyToAllConflict = null);
    dropZone.addEventListener('dragenter', () => applyToAllConflict = null);

    // Pagination Logic
    let currentPage = 1;
    const itemsPerPage = 30;

    function renderPagination(totalItems) {
        const totalPages = Math.ceil(totalItems / itemsPerPage);
        let html = `
            <div class="pagination-container">
                <button class="btn btn-secondary" ${currentPage === 1 ? 'disabled' : ''} onclick="changePage(${currentPage - 1})">
                    <i class="fa-solid fa-chevron-left"></i> Previous
                </button>
                <span class="page-info">Page ${currentPage} of ${totalPages}</span>
                <button class="btn btn-secondary" ${currentPage === totalPages ? 'disabled' : ''} onclick="changePage(${currentPage + 1})">
                    Next <i class="fa-solid fa-chevron-right"></i>
                </button>
            </div>
        `;
        
        let pagEl = document.getElementById('pagination');
        if (!pagEl) {
            pagEl = document.createElement('div');
            pagEl.id = 'pagination';
            filesSection.after(pagEl);
        }
        pagEl.innerHTML = html;
        pagEl.style.display = totalPages > 1 ? 'flex' : 'none';
    }

    window.changePage = (page) => {
        currentPage = page;
        applySortAndSearch();
        filesSection.scrollTop = 0;
    };


    // Initial Load
    loadFiles();
    
    if (emptyTrashBtn) {
        emptyTrashBtn.addEventListener('click', async () => {
            if (!(await showConfirmModal('Empty Trash', 'Are you sure you want to permanently delete everything in the Trash? This cannot be undone.', 'Empty Now', 'danger'))) return;
            
            try {
                const res = await fetch(`${API_BASE}/empty_trash.php`, {
                    method: 'POST',
                    headers: { 'X-CSRF-Token': CSRF_TOKEN }
                });
                const data = await res.json();
                if (data.success) {
                    loadFiles();
                } else {
                    showToast(data.error || 'Failed to empty trash', 'error');
                }
            } catch (err) {
                showToast('An error occurred while emptying trash', 'error');
            }
        });
    }

    // Mobile FAB Logic
    const fabBtn = document.getElementById('fab-main-btn');
    const fabOptions = document.getElementById('fab-options');
    
    if (fabBtn) {
        fabBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            fabBtn.classList.toggle('active');
            fabOptions.classList.toggle('active');
        });
    }

    document.addEventListener('click', (e) => {
        if (fabOptions && fabOptions.classList.contains('active') && !fabOptions.contains(e.target) && e.target !== fabBtn) {
            fabBtn.classList.remove('active');
            fabOptions.classList.remove('active');
        }
    });

    // Update Bottom Nav active state
    function updateBottomNavActive() {
        document.querySelectorAll('.bottom-nav .nav-link').forEach(link => {
            link.classList.remove('active');
            const text = link.querySelector('span').innerText.toLowerCase();
            if (viewMode === 'all' && text === 'home') link.classList.add('active');
            if (viewMode === 'favorites' && text === 'starred') link.classList.add('active');
            if (viewMode === 'trash' && text === 'trash') link.classList.add('active');
        });
    }

    // Wrap the existing updateNavActive to also update bottom nav
    const originalUpdateNavActive = updateNavActive;
    updateNavActive = function() {
        originalUpdateNavActive();
        updateBottomNavActive();
    };

});

// Global Logout Function
window.logout = async () => {
    // Try to find the confirmation modal from the DOM
    const showConfirm = typeof window.showConfirmModal === 'function' ? window.showConfirmModal : (t, m) => Promise.resolve(confirm(m));
    
    if (!(await showConfirm('Logout', 'Are you sure you want to log out?', 'Logout', 'primary'))) return;
    
    try {
        const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        const res = await fetch('api/logout.php', { 
            method: 'POST',
            headers: { 'X-CSRF-Token': csrf }
        });
        const data = await res.json();
        if (data.success) {
            window.location.href = 'login.php';
        } else {
            showToast(data.error || 'Logout failed', 'error');
        }
    } catch (err) {
        showToast('Logout failed: Connection error', 'error');
    }
};

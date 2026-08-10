<?php
require_once __DIR__ . '/../../../app/config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: " . BASE_URL . "/");
    exit();
}

$voter_id = $_SESSION['user_id'];
$full_name = trim(($_SESSION['first_name'] ?? 'ADMIN') . ' ' . ($_SESSION['last_name'] ?? ''));

$sort = $_GET['sort'] ?? 'hot'; 
$category_id = intval($_GET['category'] ?? 0);

$stmt = $pdo->query("SELECT * FROM forum_categories ORDER BY display_order");
$categories = $stmt->fetchAll();

// We will fetch topics via JS now.
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forum Moderation - Masonry Voting</title>
    <script src="https://unpkg.com/@phosphor-icons/web"></script>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
    <style>
        .reddit-layout { display: flex; gap: 24px; max-width: 1000px; margin: 0 auto; padding-top: 16px; }
        .feed-column { flex: 1; min-width: 0; }
        .sidebar-column { width: 300px; flex-shrink: 0; display: none; }
        @media (min-width: 900px) { .sidebar-column { display: block; } }
        
        /* Filter Bar */
        .r-filter-bar { background: var(--bg-card); border: 1px solid var(--border-color); border-radius: 4px; padding: 12px 16px; margin-bottom: 16px; display: flex; gap: 16px; align-items: center; }
        .r-filter-btn { background: transparent; border: none; color: var(--text-muted); padding: 8px 12px; border-radius: 20px; font-weight: 600; font-size: 14px; cursor: pointer; display: flex; align-items: center; gap: 8px; text-decoration: none; transition: background 0.2s; }
        .r-filter-btn:hover { background: rgba(255,255,255,0.08); color: var(--text-primary); }
        .r-filter-btn.active { background: rgba(255,255,255,0.1); color: var(--text-primary); }

        /* Post Card */
        .r-card { background: var(--bg-card); border: 1px solid var(--border-color); border-radius: 4px; margin-bottom: 16px; display: flex; transition: border-color 0.2s; cursor: pointer; overflow: hidden; }
        .r-card:hover { border-color: #818384; }
        
        .r-vote-col { width: 40px; background: rgba(255,255,255,0.02); display: flex; flex-direction: column; align-items: center; padding: 8px 4px; border-right: 1px solid transparent; }
        .r-vote-btn { cursor: pointer; color: var(--text-muted); font-size: 24px; padding: 2px; border-radius: 4px; }
        .r-vote-btn:hover { background: rgba(255,255,255,0.1); }
        .r-vote-btn.up:hover, .r-vote-btn.upvoted { color: #ff4500; }
        .r-vote-btn.down:hover, .r-vote-btn.downvoted { color: #7193ff; }
        .r-vote-score { font-size: 12px; font-weight: bold; margin: 4px 0; color: var(--text-primary); }

        .r-post-content { padding: 8px 16px 8px 8px; flex: 1; min-width: 0; position:relative; }
        .r-post-meta { font-size: 12px; color: var(--text-muted); display: flex; align-items: center; gap: 6px; margin-bottom: 8px; }
        .r-cat-tag { font-size: 11px; padding: 2px 8px; border-radius: 12px; background: rgba(255,255,255,0.1); color: var(--text-primary); text-transform: capitalize; }
        .r-post-author { color: var(--text-secondary); text-decoration: none; }
        .r-post-author:hover { text-decoration: underline; }
        
        .r-post-title { font-size: 18px; font-weight: 500; color: var(--text-primary); margin-bottom: 8px; line-height: 1.3; display:flex; align-items:center; gap:8px;}
        .r-post-snippet { font-size: 14px; color: var(--text-secondary); line-height: 1.5; margin-bottom: 12px; overflow-wrap: break-word; }
        .r-post-image { width: 100%; max-height: 500px; object-fit: contain; background: #000; border-radius: 4px; margin-bottom: 12px; border: 1px solid var(--border-color); }
        
        .r-post-actions { display: flex; gap: 4px; align-items:center; }
        .r-action-btn { background: transparent; border: none; color: var(--text-muted); font-size: 12px; font-weight: 600; padding: 8px; border-radius: 4px; display: flex; align-items: center; gap: 6px; cursor: pointer; transition: background 0.2s; }
        .r-action-btn:hover { background: rgba(255,255,255,0.1); }
        
        .r-mod-btn { font-size: 11px; border: 1px solid var(--border-color); background:transparent; color:var(--text-secondary); padding:4px 8px; border-radius:4px; margin-left:8px; cursor:pointer;}
        .r-mod-btn:hover { background: rgba(255,255,255,0.1); color: var(--text-primary);}
        .r-mod-btn.del:hover { background: rgba(239,68,68,0.1); color: #ef4444; border-color:#ef4444;}

        /* Right Sidebar Widgets */
        .r-widget { background: var(--bg-card); border: 1px solid var(--border-color); border-radius: 4px; margin-bottom: 16px; overflow: hidden; }
        .r-widget-header { background: rgba(255,255,255,0.03); padding: 12px 16px; border-bottom: 1px solid var(--border-color); font-weight: 600; font-size: 14px; color: var(--text-primary); }
        .r-widget-body { padding: 16px; font-size: 14px; color: var(--text-secondary); line-height: 1.5; }
        .r-create-btn { display: block; width: 100%; text-align: center; background: var(--accent-cyan); color: #000; font-weight: 600; padding: 10px; border-radius: 20px; text-decoration: none; border: none; cursor: pointer; transition: filter 0.2s; margin-top: 12px;}
        .r-create-btn:hover { filter: brightness(1.1); }
        
        .r-cat-list { list-style: none; padding: 0; margin: 0; }
        .r-cat-item { display: flex; align-items: center; justify-content: space-between; padding: 12px 16px; border-bottom: 1px solid var(--border-color); text-decoration: none; color: var(--text-primary); transition: background 0.2s; }
        .r-cat-item:hover { background: rgba(255,255,255,0.05); }
        .r-cat-item:last-child { border-bottom: none; }
        .r-cat-icon { width: 24px; height: 24px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 14px; color: #fff; margin-right: 12px; }
        
        /* Feed specific */
        .sort-btn { background:transparent; border:none; color:var(--text-muted); font-size:14px; font-weight:600; padding:8px 16px; border-radius:20px; cursor:pointer; display:flex; align-items:center; gap:6px; transition:0.2s; font-family:var(--font-sans); }
        .sort-btn:hover { background:rgba(255,255,255,0.1); }
        .sort-btn.active { background:rgba(255,255,255,0.1); color:var(--text-primary); }
    </style>
</head>
<body class="dashboard-layout">
    <aside class="sidebar">
        <div class="sidebar-header"><div class="s-logo"></div><h2>Masonry</h2></div>
        <ul class="nav-links">
            <li><a href="<?= BASE_URL ?>/admin/dashboard"><i class="ph ph-squares-four"></i> OVERVIEW</a></li>
            <li><a href="<?= BASE_URL ?>/admin/elections"><i class="ph ph-check-square-offset"></i> ELECTIONS</a></li>
            <li><a href="<?= BASE_URL ?>/admin/members"><i class="ph ph-users"></i> MEMBERS</a></li>
            <li><a href="<?= BASE_URL ?>/admin/chapters"><i class="ph ph-bank"></i> CHAPTERS</a></li>
            <li><a href="<?= BASE_URL ?>/admin/forum" class="active"><i class="ph ph-chats"></i> FORUM</a></li>
            <li><a href="<?= BASE_URL ?>/admin/settings"><i class="ph ph-gear"></i> SETTINGS</a></li>
        </ul>
        <div class="sidebar-footer"><i class="ph ph-shield-check"></i> SECURE NODE ACTIVE</div>
    </aside>

    <main class="main-content">
        <header class="topbar">
            <div class="connection-status"><i class="ph ph-shield-check" style="font-size:16px;"></i> ADMIN ACCESS</div>
            <div class="topbar-right">
                <div class="user-profile">
                    <div class="avatar"><i class="ph ph-user"></i></div>
                    <div class="user-info">
                        <span class="user-name"><?= htmlspecialchars(strtoupper($full_name)); ?></span>
                        <a href="<?= BASE_URL ?>/logout" class="logout-link">LOGOUT</a>
                    </div>
                </div>
            </div>
        </header>

        <div class="dashboard-body" style="background:#030303; min-height: calc(100vh - 70px); padding: 0;">
            <div class="reddit-layout">
                
                <!-- Main Feed -->
                <div class="main-feed">
                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px;">
                        <!-- Sort Controls -->
                        <div style="display:flex; gap:8px;">
                            <button class="sort-btn active" onclick="setSort('new', this)"><i class="ph ph-sparkle"></i> New</button>
                            <button class="sort-btn" onclick="setSort('hot', this)"><i class="ph ph-fire"></i> Hot</button>
                            <button class="sort-btn" onclick="setSort('top', this)"><i class="ph ph-chart-line-up"></i> Top</button>
                        </div>
                        
                        <!-- Search Bar -->
                        <div style="position:relative; width:250px;">
                            <i class="ph ph-magnifying-glass" style="position:absolute; left:12px; top:50%; transform:translateY(-50%); color:var(--text-muted);"></i>
                            <input type="text" id="search-input" placeholder="Search topics..." style="width:100%; background:var(--bg-card); border:1px solid var(--border-color); color:var(--text-primary); padding:8px 12px 8px 36px; border-radius:20px; outline:none; font-family:var(--font-sans);" onkeypress="if(event.key==='Enter') doSearch()">
                        </div>
                    </div>
                    
                    <div id="feed-container">
                        <!-- Topics will be loaded here via JS -->
                    </div>
                    
                    <div id="loading-spinner" style="text-align:center; padding:24px; color:var(--text-muted); display:none;">
                        <i class="ph ph-spinner ph-spin" style="font-size:24px;"></i> Loading more topics...
                    </div>
                </div>

                <!-- Right Sidebar -->
                <div class="sidebar-column">
                    <div class="r-widget">
                        <div class="r-widget-header">Moderation Hub</div>
                        <div class="r-widget-body">
                            <p>You are viewing the forum as an administrator. You can pin important topics, lock threads, or delete posts.</p>
                            <button class="r-create-btn" onclick="openModal('create-topic-modal')">Create Announcement</button>
                        </div>
                    </div>

                    <div class="r-widget">
                        <div class="r-widget-header">Categories</div>
                        <ul class="r-cat-list">
                            <li onclick="setCategory(0, this)" class="r-cat-item" style="cursor:pointer; <?= !isset($_GET['category']) ? 'background:rgba(255,255,255,0.05);' : '' ?>">
                                <div style="display:flex; align-items:center;">
                                    <div class="r-cat-icon" style="background:#4b5563;"><i class="ph ph-circles-four"></i></div>
                                    <span>All Categories</span>
                                </div>
                            </li>
                            <?php foreach($categories as $c): ?>
                                <li onclick="setCategory(<?= $c['id'] ?>, this)" class="r-cat-item" style="cursor:pointer;">
                                    <div style="display:flex; align-items:center;">
                                        <div class="r-cat-icon" style="background:<?= htmlspecialchars($c['color']) ?>;"><i class="ph ph-hash"></i></div>
                                        <span><?= htmlspecialchars($c['name']) ?></span>
                                    </div>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- CREATE TOPIC MODAL -->
    <div id="create-topic-modal" class="modal-overlay" onclick="closeModal(event, 'create-topic-modal')">
        <div class="modal-content" onclick="event.stopPropagation()" style="max-width: 600px; border-radius: 4px;">
            <div class="modal-header" style="border-bottom: 1px solid var(--border-color); padding-bottom: 16px;">
                <h2 style="font-size: 18px; font-weight: 500;">Create an announcement</h2>
                <button class="modal-close" onclick="closeModal(null, 'create-topic-modal')"><i class="ph ph-x"></i></button>
            </div>
            <form id="create-topic-form" style="margin-top: 16px;">
                <div class="form-group">
                    <select id="topic-cat" style="width:250px; background:var(--bg-dark); border:1px solid var(--border-color); border-radius:4px; color:var(--text-primary); padding:10px; font-family:var(--font-sans);">
                        <?php foreach($categories as $c): ?>
                            <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group" style="margin-bottom: 0;">
                    <input type="text" id="topic-title" placeholder="Title" required style="width:100%; background:var(--bg-dark); border:1px solid var(--border-color); border-radius:4px 4px 0 0; color:var(--text-primary); padding:12px 16px; font-family:var(--font-sans); font-size:16px;">
                </div>
                <div class="form-group" style="margin-bottom: 0;">
                    <div style="background:var(--bg-card); border: 1px solid var(--border-color); border-top: none; padding:8px 12px; display:flex; gap:8px;">
                         <button type="button" onclick="document.getElementById('topic-image-upload').click()" style="background:transparent; border:none; color:var(--text-muted); cursor:pointer; font-family:var(--font-mono); font-size:18px; padding:4px; border-radius:4px; transition:0.2s;" onmouseover="this.style.background='rgba(255,255,255,0.1)'" onmouseout="this.style.background='transparent'"><i class="ph ph-image"></i></button>
                         <input type="file" id="topic-image-upload" accept="image/*" style="display:none;" onchange="previewImage(this, 'topic-image-preview-container', 'topic-image-preview')">
                    </div>
                    <textarea id="topic-content" rows="8" style="width:100%; background:var(--bg-dark); border:1px solid var(--border-color); border-top:none; border-radius:0 0 4px 4px; color:var(--text-primary); padding:16px; font-family:var(--font-sans); resize:vertical;" placeholder="Text (optional)" required></textarea>
                    
                    <div id="topic-image-preview-container" style="display:none; position:relative; padding:16px; background:var(--bg-dark); border:1px solid var(--border-color); border-top:none; border-radius:0 0 4px 4px;">
                        <img id="topic-image-preview" src="" style="max-height:200px; max-width:100%; border-radius:4px; border:1px solid var(--border-color);">
                        <button type="button" onclick="removeImagePreview('topic-image-upload', 'topic-image-preview-container')" style="position:absolute; top:24px; left:24px; background:rgba(0,0,0,0.7); color:#fff; border:none; border-radius:50%; width:24px; height:24px; display:flex; align-items:center; justify-content:center; cursor:pointer;"><i class="ph ph-x"></i></button>
                    </div>
                </div>
                <div style="display:flex; justify-content:flex-end; gap:12px; margin-top:16px;">
                    <button type="button" onclick="closeModal(null, 'create-topic-modal')" style="background:transparent; border:1px solid var(--text-primary); color:var(--text-primary); padding:8px 24px; border-radius:20px; font-weight:600; cursor:pointer;">Cancel</button>
                    <button type="submit" id="topic-submit-btn" style="background:var(--text-primary); border:none; color:#000; padding:8px 24px; border-radius:20px; font-weight:600; cursor:pointer;">Post</button>
                </div>
            </form>
        </div>
    </div>

    <!-- TOAST -->
    <div id="toast" class="toast" style="border-radius:4px;"><i id="toast-icon" class="ph ph-check-circle"></i><span id="toast-msg"></span></div>

    <script>
        function openModal(id) { document.getElementById(id).classList.add('active'); }
        function closeModal(e, id) {
            if (e && e.target !== document.getElementById(id)) return;
            document.getElementById(id).classList.remove('active');
        }
        function showToast(msg, isError=false) {
            const t = document.getElementById('toast');
            document.getElementById('toast-msg').textContent = msg;
            t.style.borderLeftColor = isError ? '#ef4444' : 'var(--accent-cyan)';
            document.getElementById('toast-icon').className = isError ? 'ph ph-warning-circle' : 'ph ph-check-circle';
            document.getElementById('toast-icon').style.color = isError ? '#ef4444' : 'var(--accent-cyan)';
            t.classList.add('show');
            setTimeout(() => t.classList.remove('show'), 3000);
        }

        function previewImage(input, previewContainerId, previewImgId) {
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    document.getElementById(previewImgId).src = e.target.result;
                    document.getElementById(previewContainerId).style.display = 'block';
                }
                reader.readAsDataURL(input.files[0]);
            }
        }

        function removeImagePreview(inputId, previewContainerId) {
            document.getElementById(inputId).value = '';
            document.getElementById(previewContainerId).style.display = 'none';
        }

        let currentPage = 1;
        let currentSort = 'new';
        let currentSearch = '';
        let currentCategory = 0;
        let isLoading = false;
        let hasMore = true;

        async function fetchTopics(append = false) {
            if (isLoading || (!hasMore && append)) return;
            isLoading = true;
            document.getElementById('loading-spinner').style.display = 'block';

            if (!append) {
                document.getElementById('feed-container').innerHTML = '';
                currentPage = 1;
                hasMore = true;
            }

            try {
                const res = await fetch(`<?= BASE_URL ?>/api/forum/get_topics?page=${currentPage}&sort=${currentSort}&search=${encodeURIComponent(currentSearch)}&category_id=${currentCategory}`);
                const data = await res.json();
                
                if (data.success) {
                    if (data.topics.length === 0) {
                        hasMore = false;
                        if (!append) {
                            document.getElementById('feed-container').innerHTML = '<div style="padding:32px; text-align:center; color:var(--text-muted);">No topics found.</div>';
                        }
                    } else {
                        data.topics.forEach(topic => {
                            const card = document.createElement('div');
                            card.className = 'r-card';
                            card.style.cursor = 'pointer';
                            card.onclick = () => window.location.href = `<?= BASE_URL ?>/admin/forum/topic?id=${topic.id}`;
                            
                            let catTag = topic.category_name ? `<span class="r-cat-tag" style="background:${topic.category_color}22; color:${topic.category_color}; border:1px solid ${topic.category_color}55;">${topic.category_name}</span>` : '';
                            let pins = '';
                            if (topic.is_pinned == 1) pins += '<i class="ph ph-push-pin" style="color:#22c55e;"></i> ';
                            if (topic.is_locked == 1) pins += '<i class="ph ph-lock-key" style="color:#ef4444;"></i> ';
                            
                            let imgHtml = topic.thumbnail ? `<img src="${topic.thumbnail}" class="r-post-image" alt="Post Image">` : '';
                            
                            card.innerHTML = `
                                <div class="r-vote-col" onclick="event.stopPropagation()">
                                    <i class="ph ph-caret-up r-vote-btn up ${topic.user_vote == 1 ? 'upvoted' : ''}" onclick="vote('topic', ${topic.id}, ${topic.user_vote == 1 ? 0 : 1}, this)"></i>
                                    <span class="r-vote-score" id="score-topic-${topic.id}">${topic.score}</span>
                                    <i class="ph ph-caret-down r-vote-btn down ${topic.user_vote == -1 ? 'downvoted' : ''}" onclick="vote('topic', ${topic.id}, ${topic.user_vote == -1 ? 0 : -1}, this)"></i>
                                </div>
                                <div class="r-post-content">
                                    <div class="r-post-meta">
                                        ${catTag}
                                        <span class="r-post-author">Posted by u/${topic.author_name}</span>
                                        <span>${topic.time_ago}</span>
                                    </div>
                                    <h3 class="r-post-title">${pins}${topic.title}</h3>
                                    ${imgHtml}
                                    <div class="r-post-snippet">${topic.excerpt}</div>
                                    <div class="r-post-actions" onclick="event.stopPropagation()">
                                        <button class="r-action-btn" onclick="window.location.href='<?= BASE_URL ?>/admin/forum/topic?id=${topic.id}'">
                                            <i class="ph ph-chat-teardrop" style="font-size:18px;"></i> ${topic.reply_count} Comments
                                        </button>
                                        <button class="r-action-btn" onclick="navigator.clipboard.writeText('<?= BASE_URL ?>/admin/forum/topic?id=${topic.id}'); showToast('Link copied!');">
                                            <i class="ph ph-share-network" style="font-size:18px;"></i> Share
                                        </button>
                                        <div style="flex:1;"></div>
                                        <button class="r-mod-btn" onclick="moderateTopic(${topic.id}, 'pin')"><i class="ph ph-push-pin"></i></button>
                                        <button class="r-mod-btn" onclick="moderateTopic(${topic.id}, 'lock')"><i class="ph ph-lock-key"></i></button>
                                        <button class="r-mod-btn del" onclick="moderateTopic(${topic.id}, 'delete')"><i class="ph ph-trash"></i></button>
                                    </div>
                                </div>
                            `;
                            document.getElementById('feed-container').appendChild(card);
                        });
                        currentPage++;
                    }
                }
            } catch (err) { console.error("Failed to load topics"); }
            
            isLoading = false;
            document.getElementById('loading-spinner').style.display = 'none';
        }

        function setSort(sortType, btnEl) {
            document.querySelectorAll('.sort-btn').forEach(btn => btn.classList.remove('active'));
            if(btnEl) btnEl.classList.add('active');
            currentSort = sortType;
            fetchTopics(false);
        }

        function doSearch() {
            currentSearch = document.getElementById('search-input').value;
            fetchTopics(false);
        }
        
        function setCategory(catId, el) {
            document.querySelectorAll('.r-cat-item').forEach(li => li.style.background = 'transparent');
            if(el) el.style.background = 'rgba(255,255,255,0.05)';
            currentCategory = catId;
            fetchTopics(false);
        }
        
        // Infinite Scroll
        window.addEventListener('scroll', () => {
            if (window.innerHeight + window.scrollY >= document.body.offsetHeight - 100) {
                fetchTopics(true);
            }
        });
        
        // Initial load
        document.addEventListener('DOMContentLoaded', () => fetchTopics(false));

        async function vote(type, id, val, el) {
            const body = new FormData();
            body.append('target_type', type);
            body.append('target_id', id);
            body.append('vote', val);

            try {
                const res = await fetch('<?= BASE_URL ?>/api/forum/vote', { method: 'POST', body });
                const data = await res.json();
                if (data.success) {
                    document.getElementById(`score-${type}-${id}`).textContent = data.new_score;
                    const col = el.parentElement;
                    col.querySelector('.ph-caret-up').classList.remove('upvoted');
                    col.querySelector('.ph-caret-down').classList.remove('downvoted');
                    
                    col.querySelector('.ph-caret-up').setAttribute('onclick', `vote('${type}', ${id}, ${val === 1 ? 0 : 1}, this)`);
                    col.querySelector('.ph-caret-down').setAttribute('onclick', `vote('${type}', ${id}, ${val === -1 ? 0 : -1}, this)`);

                    if (val === 1) col.querySelector('.ph-caret-up').classList.add('upvoted');
                    if (val === -1) col.querySelector('.ph-caret-down').classList.add('downvoted');
                } else { showToast(data.message, true); }
            } catch(e) { showToast("Network error", true); }
        }
        
        async function moderateTopic(id, action) {
            if (action === 'delete' && !confirm('Are you sure you want to permanently delete this topic?')) return;
            const body = new FormData();
            body.append('target_type', 'topic');
            body.append('target_id', id);
            body.append('action', action);
            try {
                const res = await fetch('<?= BASE_URL ?>/api/forum/moderate', { method: 'POST', body });
                const data = await res.json();
                if (data.success) location.reload();
                else showToast(data.message, true);
            } catch (err) { showToast('Network error.', true); }
        }

        document.getElementById('create-topic-form').addEventListener('submit', async function(e) {
            e.preventDefault();
            const btn = document.getElementById('topic-submit-btn');
            btn.disabled = true; btn.textContent = 'Posting...';

            const body = new FormData();
            body.append('category_id', document.getElementById('topic-cat').value);
            body.append('title', document.getElementById('topic-title').value);
            body.append('content', document.getElementById('topic-content').value);
            
            const fileInput = document.getElementById('topic-image-upload');
            if (fileInput.files.length > 0) {
                body.append('image', fileInput.files[0]);
            }

            try {
                const res = await fetch('<?= BASE_URL ?>/api/forum/create_topic', { method: 'POST', body });
                const data = await res.json();
                if (data.success) {
                    showToast(data.message);
                    setTimeout(() => window.location.href = '<?= BASE_URL ?>/admin/forum/topic?id=' + data.topic_id, 1000);
                } else {
                    showToast(data.message, true);
                    btn.disabled = false; btn.textContent = 'Post';
                }
            } catch (err) {
                showToast('Network error.', true);
                btn.disabled = false; btn.textContent = 'Post';
            }
        });
    </script>
</body>
</html>

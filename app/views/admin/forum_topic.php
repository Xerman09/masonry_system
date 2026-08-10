<?php
require_once __DIR__ . '/../../../app/config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: " . BASE_URL . "/");
    exit();
}

$voter_id = $_SESSION['user_id'];
$full_name = trim(($_SESSION['first_name'] ?? 'ADMIN') . ' ' . ($_SESSION['last_name'] ?? ''));
$topic_id = intval($_GET['id'] ?? 0);

if (!$topic_id) { header("Location: " . BASE_URL . "/admin/forum"); exit(); }

$pdo->prepare("UPDATE forum_topics SET views = views + 1 WHERE id = ?")->execute([$topic_id]);

// Fetch Topic
$stmt = $pdo->prepare("
    SELECT t.*, u.first_name, u.last_name, c.name as category_name, c.color as category_color,
        (SELECT COALESCE(SUM(vote), 0) FROM forum_votes WHERE target_type = 'topic' AND target_id = t.id) as score,
        (SELECT vote FROM forum_votes WHERE target_type = 'topic' AND target_id = t.id AND user_id = ?) as user_vote
    FROM forum_topics t 
    JOIN users u ON t.user_id = u.id 
    LEFT JOIN forum_categories c ON t.category_id = c.id
    WHERE t.id = ?
");
$stmt->execute([$voter_id, $topic_id]);
$topic = $stmt->fetch();
if (!$topic) { echo "Topic not found."; exit(); }

// Fetch Replies
$stmt = $pdo->prepare("
    SELECT r.*, u.first_name, u.last_name,
        (SELECT COALESCE(SUM(vote), 0) FROM forum_votes WHERE target_type = 'reply' AND target_id = r.id) as score,
        (SELECT vote FROM forum_votes WHERE target_type = 'reply' AND target_id = r.id AND user_id = ?) as user_vote
    FROM forum_replies r 
    JOIN users u ON r.user_id = u.id 
    WHERE r.topic_id = ? 
    ORDER BY r.created_at ASC
");
$stmt->execute([$voter_id, $topic_id]);
$replies = $stmt->fetchAll();

function buildReplyTree(array $elements, $parentId = null) {
    $branch = array();
    foreach ($elements as $element) {
        if ($element['parent_id'] == $parentId) {
            $children = buildReplyTree($elements, $element['id']);
            $element['children'] = $children ?: [];
            $branch[] = $element;
        }
    }
    return $branch;
}
$replyTree = buildReplyTree($replies);

$author = trim(($topic['first_name'] ?? '') . ' ' . ($topic['last_name'] ?? ''));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Moderate: <?= htmlspecialchars($topic['title']) ?></title>
    <script src="https://unpkg.com/@phosphor-icons/web"></script>
    <script src="https://cdn.jsdelivr.net/npm/marked/marked.min.js"></script>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
    <style>
        .reddit-layout { max-width: 800px; margin: 0 auto; padding-top: 16px; }
        
        /* Post Card */
        .r-card { background: var(--bg-card); border: 1px solid var(--border-color); border-radius: 4px; margin-bottom: 24px; display: flex; position:relative;}
        
        .r-vote-col { width: 40px; background: rgba(255,255,255,0.02); display: flex; flex-direction: column; align-items: center; padding: 8px 4px; border-right: 1px solid transparent; }
        .r-vote-btn { cursor: pointer; color: var(--text-muted); font-size: 24px; padding: 2px; border-radius: 4px; }
        .r-vote-btn:hover { background: rgba(255,255,255,0.1); }
        .r-vote-btn.up:hover, .r-vote-btn.upvoted { color: #ff4500; }
        .r-vote-btn.down:hover, .r-vote-btn.downvoted { color: #7193ff; }
        .r-vote-score { font-size: 12px; font-weight: bold; margin: 4px 0; color: var(--text-primary); }

        .r-post-content { padding: 8px 16px 8px 8px; flex: 1; min-width: 0; }
        .r-post-meta { font-size: 12px; color: var(--text-muted); display: flex; align-items: center; gap: 6px; margin-bottom: 8px; }
        .r-cat-tag { font-size: 11px; padding: 2px 8px; border-radius: 12px; background: rgba(255,255,255,0.1); color: var(--text-primary); text-transform: capitalize; }
        .r-post-author { color: var(--text-secondary); text-decoration: none; }
        .r-post-author:hover { text-decoration: underline; }
        
        .r-post-title { font-size: 20px; font-weight: 600; color: var(--text-primary); margin-bottom: 12px; line-height: 1.3; display:flex; align-items:center; gap:8px;}
        
        .markdown-body { font-size: 14px; color: var(--text-primary); line-height: 1.6; margin-bottom: 16px; overflow-wrap: break-word; }
        .markdown-body img { max-width: 100%; border-radius: 4px; margin: 12px 0; border: 1px solid var(--border-color); }
        .markdown-body pre { background: var(--bg-dark); padding: 12px; border-radius: 4px; overflow-x: auto; font-family: var(--font-mono); font-size: 12px; border: 1px solid var(--border-color); }
        .markdown-body code { font-family: var(--font-mono); font-size: 12px; background: rgba(255,255,255,0.1); padding: 2px 4px; border-radius: 4px; }
        .markdown-body blockquote { border-left: 3px solid var(--accent-cyan); padding-left: 12px; margin-left: 0; color: var(--text-secondary); }

        .r-post-actions { display: flex; gap: 4px; border-top: 1px solid var(--border-color); margin-top: 16px; padding-top: 8px; align-items:center;}
        .r-action-btn { background: transparent; border: none; color: var(--text-muted); font-size: 12px; font-weight: 600; padding: 8px; border-radius: 4px; display: flex; align-items: center; gap: 6px; cursor: pointer; transition: background 0.2s; }
        .r-action-btn:hover { background: rgba(255,255,255,0.1); }
        
        .r-mod-btn { font-size: 11px; border: 1px solid var(--border-color); background:transparent; color:var(--text-secondary); padding:4px 8px; border-radius:4px; margin-left:8px; cursor:pointer;}
        .r-mod-btn:hover { background: rgba(255,255,255,0.1); color: var(--text-primary);}
        .r-mod-btn.del:hover { background: rgba(239,68,68,0.1); color: #ef4444; border-color:#ef4444;}

        /* Reply Input */
        .reply-box { margin-bottom: 32px; margin-top: 16px; }
        .reply-box-inner { border: 1px solid var(--border-color); border-radius: 4px; background: var(--bg-dark); overflow: hidden; }
        
        /* Comment Thread */
        .comment-thread { margin-top: 24px; padding-bottom: 60px; }
        .comment { display: flex; gap: 8px; margin-bottom: 16px; position: relative; }
        .comment:hover > .reply-mod-btn { opacity: 1; }
        
        .comment-vote-col { display: flex; flex-direction: column; align-items: center; padding-top: 4px; }
        .comment-thread-line { width: 2px; height: calc(100% - 32px); background: rgba(255,255,255,0.1); margin-top: 4px; border-radius: 2px; }
        .comment-thread-line:hover { background: var(--accent-cyan); cursor: pointer; }
        
        .comment-vote-btn { cursor: pointer; color: var(--text-muted); font-size: 18px; padding: 2px; }
        .comment-vote-btn:hover { background: rgba(255,255,255,0.1); border-radius: 4px; }
        .comment-vote-btn.up:hover, .comment-vote-btn.upvoted { color: #ff4500; }
        .comment-vote-btn.down:hover, .comment-vote-btn.downvoted { color: #7193ff; }
        .comment-content { flex: 1; min-width: 0; }
        
        .comment-meta { display: flex; align-items: center; gap: 8px; margin-bottom: 4px; font-size: 12px; }
        .comment-author { font-weight: 600; color: var(--text-primary); display: flex; align-items: center; gap: 6px; }
        .comment-time { color: var(--text-muted); }
        .comment-body { font-size: 14px; line-height: 1.5; color: var(--text-primary); margin-bottom: 4px; }
        
        .comment-actions { display: flex; gap: 8px; margin-top: 4px; }
        .comment-action-btn { background: transparent; border: none; color: var(--text-muted); font-size: 12px; font-weight: 600; padding: 4px 6px; border-radius: 4px; display: flex; align-items: center; gap: 4px; cursor: pointer; transition: 0.2s; }
        .comment-action-btn:hover { background: rgba(255,255,255,0.1); color: var(--text-primary); }
        
        .reply-mod-btn { position: absolute; top: 0; right: 0; background: rgba(239,68,68,0.1); color: #ef4444; border: 1px solid rgba(239,68,68,0.2); padding: 2px 8px; border-radius: 4px; font-size: 11px; cursor: pointer; opacity: 0; transition: opacity 0.2s; z-index: 10;}
        .reply-mod-btn:hover { background: rgba(239,68,68,0.2); }
        
        .inline-reply-box { margin-top: 12px; display: none; }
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
            <div class="connection-status"><a href="<?= BASE_URL ?>/admin/forum" style="color:var(--text-primary); text-decoration:none; display:flex; align-items:center; gap:8px;"><i class="ph ph-arrow-left"></i> Back to Forum</a></div>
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
                
                <!-- OP POST -->
                <div class="r-card">
                    <div class="r-vote-col">
                        <i class="ph ph-caret-up r-vote-btn up <?= $topic['user_vote'] == 1 ? 'upvoted' : '' ?>" onclick="vote('topic', <?= $topic['id'] ?>, <?= $topic['user_vote'] == 1 ? 0 : 1 ?>, this)"></i>
                        <span class="r-vote-score" id="score-topic-<?= $topic['id'] ?>"><?= $topic['score'] ?></span>
                        <i class="ph ph-caret-down r-vote-btn down <?= $topic['user_vote'] == -1 ? 'downvoted' : '' ?>" onclick="vote('topic', <?= $topic['id'] ?>, <?= $topic['user_vote'] == -1 ? 0 : -1 ?>, this)"></i>
                    </div>
                    <div class="r-post-content">
                        <div class="r-post-meta">
                            <?php if($topic['category_name']): ?>
                                <span class="r-cat-tag" style="background:<?= htmlspecialchars($topic['category_color']) ?>22; color:<?= htmlspecialchars($topic['category_color']) ?>; border:1px solid <?= htmlspecialchars($topic['category_color']) ?>55;"><?= htmlspecialchars($topic['category_name']) ?></span>
                            <?php endif; ?>
                            <span class="r-post-author">Posted by u/<?= htmlspecialchars(strtolower(str_replace(' ', '', $author))) ?></span>
                            <span><script>document.write(timeAgo("<?= $topic['created_at'] ?>"))</script></span>
                        </div>
                        
                        <h1 class="r-post-title">
                            <?php if ($topic['is_pinned']): ?><i class="ph ph-push-pin" style="color:#22c55e;"></i><?php endif; ?>
                            <?php if ($topic['is_locked']): ?><i class="ph ph-lock-key" style="color:#ef4444;"></i><?php endif; ?>
                            <?= htmlspecialchars($topic['title']) ?>
                        </h1>
                        
                        <div class="markdown-body" id="topic-content-<?= $topic['id'] ?>"></div>
                        <script>document.getElementById('topic-content-<?= $topic['id'] ?>').innerHTML = marked.parse(<?= json_encode($topic['content']) ?>);</script>
                        
                        <div class="r-post-actions">
                            <button class="r-action-btn"><i class="ph ph-chat-teardrop" style="font-size:18px;"></i> <?= count($replies) ?> Comments</button>
                            <button class="r-action-btn" onclick="navigator.clipboard.writeText(window.location.href); showToast('Link copied!');"><i class="ph ph-share-network" style="font-size:18px;"></i> Share</button>
                            
                            <!-- Mod Controls -->
                            <div style="flex:1;"></div>
                            <button class="r-mod-btn" onclick="moderateTopic(<?= $topic['id'] ?>, 'pin')"><i class="ph ph-push-pin"></i> <?= $topic['is_pinned'] ? 'UNPIN' : 'PIN' ?></button>
                            <button class="r-mod-btn" onclick="moderateTopic(<?= $topic['id'] ?>, 'lock')"><i class="ph ph-lock-key"></i> <?= $topic['is_locked'] ? 'UNLOCK' : 'LOCK' ?></button>
                            <button class="r-mod-btn del" onclick="if(confirm('Delete entire topic?')) { moderateTopic(<?= $topic['id'] ?>, 'delete'); }"><i class="ph ph-trash"></i> DEL</button>
                        </div>
                    </div>
                </div>

                <!-- REPLY BOX -->
                <div class="reply-box">
                    <?php if ($topic['is_locked']): ?>
                    <div style="padding:16px; background:rgba(239,68,68,0.05); border:1px solid rgba(239,68,68,0.2); border-radius:4px; color:#fca5a5; display:flex; align-items:center; gap:12px;">
                        <i class="ph ph-lock-key" style="font-size:24px;"></i>
                        <p style="margin:0;">This thread is locked. (Admins can unlock it above).</p>
                    </div>
                    <?php else: ?>
                    <div style="font-size:12px; margin-bottom:8px; color:var(--text-primary);">Comment as u/<?= htmlspecialchars(strtolower(str_replace(' ', '', $full_name))) ?></div>
                    <form id="reply-form">
                        <div class="reply-box-inner">
                            <textarea id="reply-content" rows="4" style="width:100%; background:transparent; border:none; color:var(--text-primary); padding:12px; font-family:var(--font-sans); resize:vertical; outline:none;" placeholder="What are your thoughts?" required></textarea>
                            <div id="reply-image-preview-container" style="display:none; position:relative; padding:12px; border-top:1px solid var(--border-color);">
                                <img id="reply-image-preview" src="" style="max-height:150px; max-width:100%; border-radius:4px; border:1px solid var(--border-color);">
                                <button type="button" onclick="removeImagePreview('reply-image-upload', 'reply-image-preview-container')" style="position:absolute; top:20px; left:20px; background:rgba(0,0,0,0.7); color:#fff; border:none; border-radius:50%; width:20px; height:20px; display:flex; align-items:center; justify-content:center; cursor:pointer;"><i class="ph ph-x"></i></button>
                            </div>
                            <div style="background:rgba(255,255,255,0.02); border-top:1px solid var(--border-color); padding:8px; display:flex; justify-content:space-between; align-items:center;">
                                <button type="button" onclick="document.getElementById('reply-image-upload').click()" style="background:transparent; border:none; color:var(--text-muted); cursor:pointer; padding:6px; border-radius:4px; transition:0.2s;" onmouseover="this.style.background='rgba(255,255,255,0.1)'" onmouseout="this.style.background='transparent'"><i class="ph ph-image" style="font-size:20px;"></i></button>
                                <input type="file" id="reply-image-upload" accept="image/*" style="display:none;" onchange="previewImage(this, 'reply-image-preview-container', 'reply-image-preview')">
                                
                                <button type="submit" id="reply-btn" style="background:var(--text-primary); color:#000; border:none; padding:6px 16px; border-radius:20px; font-weight:600; cursor:pointer;">Comment</button>
                            </div>
                        </div>
                    </form>
                    <?php endif; ?>
                </div>

                <!-- REPLIES -->
                <div class="comment-thread">
                    <?php 
                    function renderReplies($replies, $level = 0) {
                        global $full_name, $topic;
                        foreach ($replies as $reply): 
                            $r_author = trim(($reply['first_name'] ?? '') . ' ' . ($reply['last_name'] ?? ''));
                            $marginLeft = $level > 0 ? 'margin-left: 12px;' : '';
                    ?>
                    <div class="comment" style="<?= $marginLeft ?>">
                        <button class="reply-mod-btn" onclick="moderateReply(<?= $reply['id'] ?>)"><i class="ph ph-trash"></i> DELETE</button>
                        <div class="comment-vote-col">
                            <img src="https://ui-avatars.com/api/?name=<?= urlencode($r_author) ?>&background=random&color=fff&size=32" style="width:28px; height:28px; border-radius:50%; margin-bottom:8px;">
                            <?php if (!empty($reply['children'])): ?>
                            <div class="comment-thread-line"></div>
                            <?php endif; ?>
                        </div>
                        <div class="comment-content">
                            <div class="comment-meta">
                                <span class="comment-author">u/<?= htmlspecialchars(strtolower(str_replace(' ', '', $r_author))) ?></span>
                                <span class="comment-time"><script>document.write(timeAgo("<?= $reply['created_at'] ?>"))</script></span>
                            </div>
                            <div class="markdown-body comment-body" id="reply-content-<?= $reply['id'] ?>"></div>
                            <script>document.getElementById('reply-content-<?= $reply['id'] ?>').innerHTML = marked.parse(<?= json_encode($reply['content']) ?>);</script>
                            
                            <div class="comment-actions">
                                <i class="ph ph-caret-up comment-vote-btn up <?= $reply['user_vote'] == 1 ? 'upvoted' : '' ?>" onclick="vote('reply', <?= $reply['id'] ?>, <?= $reply['user_vote'] == 1 ? 0 : 1 ?>, this)"></i>
                                <span style="font-size:12px; font-weight:bold; color:var(--text-primary); display:flex; align-items:center;" id="score-reply-<?= $reply['id'] ?>"><?= $reply['score'] ?></span>
                                <i class="ph ph-caret-down comment-vote-btn down <?= $reply['user_vote'] == -1 ? 'downvoted' : '' ?>" onclick="vote('reply', <?= $reply['id'] ?>, <?= $reply['user_vote'] == -1 ? 0 : -1 ?>, this)"></i>
                                <?php if (!$topic['is_locked']): ?>
                                <button class="comment-action-btn" onclick="toggleInlineReply(<?= $reply['id'] ?>)"><i class="ph ph-chat-teardrop"></i> Reply</button>
                                <?php endif; ?>
                                <button class="comment-action-btn" onclick="navigator.clipboard.writeText(window.location.href); showToast('Link copied!');"><i class="ph ph-share-network"></i> Share</button>
                            </div>
                            
                            <!-- Inline Reply Box -->
                            <div class="inline-reply-box" id="inline-reply-<?= $reply['id'] ?>">
                                <form onsubmit="submitInlineReply(event, <?= $reply['id'] ?>)">
                                    <div class="reply-box-inner">
                                        <textarea id="inline-reply-content-<?= $reply['id'] ?>" rows="3" style="width:100%; background:transparent; border:none; color:var(--text-primary); padding:12px; font-family:var(--font-sans); resize:vertical; outline:none;" placeholder="Reply to u/<?= htmlspecialchars(strtolower(str_replace(' ', '', $r_author))) ?>" required></textarea>
                                        <div style="background:rgba(255,255,255,0.02); border-top:1px solid var(--border-color); padding:8px; display:flex; justify-content:flex-end; gap:8px; align-items:center;">
                                            <button type="button" onclick="toggleInlineReply(<?= $reply['id'] ?>)" style="background:transparent; color:var(--text-primary); border:1px solid var(--border-color); padding:4px 12px; border-radius:20px; font-weight:600; cursor:pointer;">Cancel</button>
                                            <button type="submit" id="inline-reply-btn-<?= $reply['id'] ?>" style="background:var(--text-primary); color:#000; border:none; padding:4px 12px; border-radius:20px; font-weight:600; cursor:pointer;">Reply</button>
                                        </div>
                                    </div>
                                </form>
                            </div>

                            <!-- Nested Replies -->
                            <div style="margin-top: 12px;">
                                <?php 
                                if (!empty($reply['children'])) {
                                    renderReplies($reply['children'], $level + 1);
                                }
                                ?>
                            </div>
                        </div>
                    </div>
                    <?php 
                        endforeach; 
                    } 
                    renderReplies($replyTree);
                    ?>
                </div>

            </div>
        </div>
    </main>

    <!-- TOAST -->
    <div id="toast" class="toast" style="border-radius:4px;"><i id="toast-icon" class="ph ph-check-circle"></i><span id="toast-msg"></span></div>

    <script>
        function timeAgo(dateString) {
            const date = new Date(dateString.replace(' ', 'T'));
            const seconds = Math.floor((new Date() - date) / 1000);
            let interval = seconds / 31536000;
            if (interval > 1) return Math.floor(interval) + " yr. ago";
            interval = seconds / 2592000;
            if (interval > 1) return Math.floor(interval) + " mo. ago";
            interval = seconds / 86400;
            if (interval > 1) return Math.floor(interval) + " day(s) ago";
            interval = seconds / 3600;
            if (interval > 1) return Math.floor(interval) + " hr. ago";
            interval = seconds / 60;
            if (interval > 1) return Math.floor(interval) + " min. ago";
            return "just now";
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
                    
                    const upBtn = col.querySelector('.up');
                    const downBtn = col.querySelector('.down');
                    upBtn.classList.remove('upvoted');
                    downBtn.classList.remove('downvoted');
                    
                    upBtn.setAttribute('onclick', `vote('${type}', ${id}, ${val === 1 ? 0 : 1}, this)`);
                    downBtn.setAttribute('onclick', `vote('${type}', ${id}, ${val === -1 ? 0 : -1}, this)`);

                    if (val === 1) upBtn.classList.add('upvoted');
                    if (val === -1) downBtn.classList.add('downvoted');
                } else { showToast(data.message, true); }
            } catch(e) { showToast("Network error", true); }
        }

        async function moderateTopic(id, action) {
            const body = new FormData();
            body.append('target_type', 'topic');
            body.append('target_id', id);
            body.append('action', action);
            try {
                const res = await fetch('<?= BASE_URL ?>/api/forum/moderate', { method: 'POST', body });
                const data = await res.json();
                if (data.success) {
                    if (action === 'delete') window.location.href = '<?= BASE_URL ?>/admin/forum';
                    else location.reload();
                } else { showToast(data.message, true); }
            } catch (err) { showToast('Network error.', true); }
        }

        async function moderateReply(id) {
            if (!confirm('Delete this reply permanently?')) return;
            const body = new FormData();
            body.append('target_type', 'reply');
            body.append('target_id', id);
            body.append('action', 'delete');
            try {
                const res = await fetch('<?= BASE_URL ?>/api/forum/moderate', { method: 'POST', body });
                const data = await res.json();
                if (data.success) location.reload();
                else showToast(data.message, true);
            } catch (err) { showToast('Network error.', true); }
        }

        const replyForm = document.getElementById('reply-form');
        if(replyForm) {
            replyForm.addEventListener('submit', async function(e) {
                e.preventDefault();
                const btn = document.getElementById('reply-btn');
                btn.disabled = true; btn.textContent = 'Posting...';

                const body = new FormData();
                body.append('topic_id', <?= $topic['id'] ?>);
                body.append('content', document.getElementById('reply-content').value);
                
                const fileInput = document.getElementById('reply-image-upload');
                if (fileInput.files.length > 0) {
                    body.append('image', fileInput.files[0]);
                }

                try {
                    const res = await fetch('<?= BASE_URL ?>/api/forum/add_reply', { method: 'POST', body });
                    const data = await res.json();
                    if (data.success) location.reload();
                    else { showToast(data.message, true); btn.disabled = false; btn.textContent = 'Comment'; }
                } catch (err) { showToast('Network error.', true); btn.disabled = false; btn.textContent = 'Comment'; }
            });
        }
        function toggleInlineReply(replyId) {
            const box = document.getElementById(`inline-reply-${replyId}`);
            box.style.display = box.style.display === 'block' ? 'none' : 'block';
        }

        async function submitInlineReply(e, parentId) {
            e.preventDefault();
            const btn = document.getElementById(`inline-reply-btn-${parentId}`);
            const content = document.getElementById(`inline-reply-content-${parentId}`).value;
            btn.disabled = true; btn.textContent = '...';
            
            const body = new FormData();
            body.append('topic_id', <?= $topic['id'] ?>);
            body.append('parent_id', parentId);
            body.append('content', content);

            try {
                const res = await fetch('<?= BASE_URL ?>/api/forum/add_reply', { method: 'POST', body });
                const data = await res.json();
                if (data.success) location.reload();
                else { showToast(data.message, true); btn.disabled = false; btn.textContent = 'Reply'; }
            } catch (err) { showToast('Network error.', true); btn.disabled = false; btn.textContent = 'Reply'; }
        }
    </script>
</body>
</html>

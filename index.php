<?php
// ============ SETTINGS (change these) ============
const ADMIN_EMAIL    = 'adnankhan7777577@gmail.com';
const ADMIN_PASSWORD = 'Apple';   // please change to a long, unique password
const DATA_FILE      = __DIR__ . '/../data.json';
// =================================================

session_set_cookie_params(['httponly' => true, 'samesite' => 'Strict', 'secure' => !empty($_SERVER['HTTPS'])]);
session_start();
if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));

function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function load_data() {
    $d = is_file(DATA_FILE) ? json_decode(file_get_contents(DATA_FILE), true) : null;
    if (!is_array($d)) $d = [];
    $d['videos'] = isset($d['videos']) && is_array($d['videos']) ? $d['videos'] : [];
    $d['posts']  = isset($d['posts'])  && is_array($d['posts'])  ? $d['posts']  : [];
    return $d;
}
function save_data($d) {
    return file_put_contents(DATA_FILE, json_encode($d, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX) !== false;
}
function yt_id($u) { return preg_match('~(?:v=|youtu\.be/|shorts/|embed/)([\w-]{11})~', $u, $m) ? $m[1] : null; }
function flash($m, $ok = true) { $_SESSION['flash'] = [$m, $ok]; header('Location: ./'); exit; }

$logged = !empty($_SESSION['in']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) { http_response_code(400); exit('Invalid request. Go back and try again.'); }
    $act = $_POST['action'] ?? '';

    if ($act === 'login') {
        $okU = hash_equals(strtolower(ADMIN_EMAIL), strtolower(trim($_POST['email'] ?? '')));
        $okP = hash_equals(ADMIN_PASSWORD, (string)($_POST['password'] ?? ''));
        if ($okU && $okP) { session_regenerate_id(true); $_SESSION['in'] = true; header('Location: ./'); exit; }
        usleep(800000);
        flash('Wrong email or password.', false);
    }
    if (!$logged) { http_response_code(403); exit('Please log in.'); }

    $d = load_data();
    if ($act === 'logout') { session_destroy(); header('Location: ./'); exit; }
    if ($act === 'add_video') {
        $id = yt_id($_POST['url'] ?? ''); $t = trim($_POST['title'] ?? '');
        if (!$id || $t === '') flash('Paste a valid YouTube link and a title.', false);
        array_unshift($d['videos'], ['id' => $id, 'title' => mb_substr($t, 0, 150), 'short' => strpos($_POST['url'], '/shorts/') !== false]);
        save_data($d) ? flash('Video added.') : flash('Could not save. Make sure data.json is writable.', false);
    }
    if ($act === 'add_post') {
        $t = trim($_POST['title'] ?? ''); $b = trim($_POST['body'] ?? '');
        if ($t === '' || $b === '') flash('Add a title and some text.', false);
        array_unshift($d['posts'], ['id' => 'p' . time(), 'title' => mb_substr($t, 0, 150), 'body' => mb_substr($b, 0, 20000), 'date' => date('Y-m-d')]);
        save_data($d) ? flash('Post published.') : flash('Could not save. Make sure data.json is writable.', false);
    }
    if ($act === 'del_video') { array_splice($d['videos'], (int)($_POST['i'] ?? -1), 1); save_data($d); flash('Video removed.'); }
    if ($act === 'del_post')  { array_splice($d['posts'],  (int)($_POST['i'] ?? -1), 1); save_data($d); flash('Post deleted.'); }
    flash('Unknown action.', false);
}

$flash = $_SESSION['flash'] ?? null; unset($_SESSION['flash']);
$d = $logged ? load_data() : null;
$csrf = $_SESSION['csrf'];
?><!doctype html>
<html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title>Admin | Bella Contacessa</title>
<style>
:root{--bg:#fbf6f3;--card:#fff;--ink:#22161b;--mute:#7b6a70;--rose:#d6477a;--line:#ecdcdc;color-scheme:light}
@media(prefers-color-scheme:dark){:root{--bg:#171014;--card:#261a20;--ink:#f8ebee;--mute:#bda2aa;--rose:#ff7aa5;--line:#3a2832;color-scheme:dark}}
*{box-sizing:border-box}body{margin:0;background:var(--bg);color:var(--ink);font:16px/1.6 system-ui,Segoe UI,sans-serif}
.w{max-width:760px;margin:0 auto;padding:28px 20px 60px}
h1{font-family:Georgia,serif;margin:0 0 4px}h3{margin:0 0 12px}
.top{display:flex;justify-content:space-between;align-items:center;gap:12px;margin-bottom:20px}
.panel{background:var(--card);border:1px solid var(--line);border-radius:20px;padding:22px;margin-bottom:20px}
input,textarea{width:100%;padding:12px 14px;margin:6px 0;border-radius:12px;border:1.5px solid var(--line);background:var(--bg);color:var(--ink);font:inherit}
input:focus,textarea:focus{outline:2px solid var(--rose);border-color:transparent}
button{background:linear-gradient(135deg,#d6477a,#f08a6c);color:#fff;border:0;border-radius:99px;padding:11px 24px;font:700 .95rem system-ui;cursor:pointer}
button.l{background:none;color:var(--rose);padding:6px 10px}
.li{display:flex;justify-content:space-between;align-items:center;gap:12px;padding:10px 0;border-top:1px solid var(--line)}
.li form{margin:0}.m{padding:12px 16px;border-radius:12px;margin-bottom:16px;background:#e6f6ec;color:#1b5e3a}.m.e{background:#fde8ec;color:#a3203f}
a{color:var(--rose)}.login{max-width:420px;margin-top:8vh}
</style></head><body><div class="w">
<?php if ($flash): ?><div class="m<?= $flash[1] ? '' : ' e' ?>"><?= h($flash[0]) ?></div><?php endif; ?>

<?php if (!$logged): ?>
  <div class="panel login">
    <h1>Admin login</h1><p style="color:var(--mute);margin-top:0">Bella Contacessa website</p>
    <form method="post"><input type="hidden" name="csrf" value="<?= h($csrf) ?>"><input type="hidden" name="action" value="login">
      <input type="email" name="email" placeholder="Email" required autocomplete="username">
      <input type="password" name="password" placeholder="Password" required autocomplete="current-password">
      <button>Log in</button></form>
  </div>
<?php else: ?>
  <div class="top"><div><h1>Admin</h1><a href="../" target="_blank">View website ↗</a></div>
    <form method="post"><input type="hidden" name="csrf" value="<?= h($csrf) ?>"><input type="hidden" name="action" value="logout"><button class="l">Log out</button></form></div>

  <div class="panel"><h3>Add a YouTube video</h3>
    <form method="post"><input type="hidden" name="csrf" value="<?= h($csrf) ?>"><input type="hidden" name="action" value="add_video">
      <input name="url" placeholder="Paste YouTube link" required><input name="title" placeholder="Video title" maxlength="150" required><button>Add video</button></form>
    <?php foreach ($d['videos'] as $i => $v): ?><div class="li"><span><?= h($v['title'] ?? '') ?></span>
      <form method="post" onsubmit="return confirm('Remove this video?')"><input type="hidden" name="csrf" value="<?= h($csrf) ?>"><input type="hidden" name="action" value="del_video"><input type="hidden" name="i" value="<?= $i ?>"><button class="l">Remove</button></form></div><?php endforeach; ?>
  </div>

  <div class="panel"><h3>Write a blog post</h3>
    <form method="post"><input type="hidden" name="csrf" value="<?= h($csrf) ?>"><input type="hidden" name="action" value="add_post">
      <input name="title" placeholder="Post title" maxlength="150" required><textarea name="body" rows="7" placeholder="Write your post…" required></textarea><button>Publish post</button></form>
    <?php foreach ($d['posts'] as $i => $p): ?><div class="li"><span><?= h($p['title'] ?? '') ?></span>
      <form method="post" onsubmit="return confirm('Delete this post?')"><input type="hidden" name="csrf" value="<?= h($csrf) ?>"><input type="hidden" name="action" value="del_post"><input type="hidden" name="i" value="<?= $i ?>"><button class="l">Delete</button></form></div><?php endforeach; ?>
  </div>
<?php endif; ?>
</div></body></html>

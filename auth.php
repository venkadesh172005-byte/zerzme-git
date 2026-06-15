<?php
require_once __DIR__ . '/db.php';

const ROLE_ORDER = ['Viewer' => 1, 'Developer' => 2, 'Manager' => 3, 'Admin' => 4];

function current_user(): ?array
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }
    static $user = null;
    if ($user === null) {
        $user = one('SELECT * FROM users WHERE id = ? AND status = "active"', [$_SESSION['user_id']]);
    }
    return $user;
}

function require_login(): array
{
    $user = current_user();
    if (!$user) {
        header('Location: login.php');
        exit;
    }
    return $user;
}

function require_admin(): array
{
    $user = require_login();
    if ($user['role'] !== 'Admin') {
        http_response_code(403);
        exit('Forbidden');
    }
    return $user;
}

function login_user(string $email, string $password): bool
{
    $user = one('SELECT * FROM users WHERE email = ? AND status = "active"', [$email]);
    if ($user && password_verify($password, $user['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int)$user['id'];
        query('UPDATE users SET last_login_at = NOW() WHERE id = ?', [$user['id']]);
        return true;
    }
    return false;
}

function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], (bool)$params['secure'], (bool)$params['httponly']);
    }
    session_destroy();
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf(): void
{
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $token = $_POST['csrf_token'] ?? '';
        if (!hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
            http_response_code(419);
            exit('Invalid CSRF token');
        }
    }
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function consume_flash(): array
{
    $items = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $items;
}

function user_global_level(array $user): int
{
    return ROLE_ORDER[$user['role']] ?? 0;
}

function repo_role(int $repoId, int $userId): ?string
{
    $row = one('SELECT role FROM repository_members WHERE repository_id = ? AND user_id = ?', [$repoId, $userId]);
    return $row['role'] ?? null;
}

function can_repo(int $repoId, string $required = 'Viewer'): bool
{
    $user = current_user();
    if (!$user) {
        return false;
    }
    if ($user['role'] === 'Admin') {
        return true;
    }
    $role = repo_role($repoId, (int)$user['id']) ?: $user['role'];
    return (ROLE_ORDER[$role] ?? 0) >= (ROLE_ORDER[$required] ?? 0);
}

function require_repo_access(int $repoId, string $required = 'Viewer'): void
{
    if (!can_repo($repoId, $required)) {
        http_response_code(403);
        exit('Repository permission denied');
    }
}

function add_activity(?int $repoId, int $userId, string $type, string $description): void
{
    query('INSERT INTO activities (repository_id, user_id, type, description) VALUES (?, ?, ?, ?)', [$repoId, $userId, $type, $description]);
}

function notify_user(int $userId, string $title, string $body, ?string $link = null): void
{
    query('INSERT INTO notifications (user_id, title, body, link) VALUES (?, ?, ?, ?)', [$userId, $title, $body, $link]);
}

function ensure_main_branch(int $repoId): int
{
    $branch = one('SELECT id FROM branches WHERE repository_id = ? AND name = "main"', [$repoId]);
    if ($branch) {
        return (int)$branch['id'];
    }
    query('INSERT INTO branches (repository_id, name, created_by) VALUES (?, "main", ?)', [$repoId, $_SESSION['user_id'] ?? null]);
    return (int)db()->lastInsertId();
}

function create_commit(int $repoId, int $branchId, int $authorId, string $message, array $changedFiles): int
{
    query('INSERT INTO commits (repository_id, branch_id, author_id, message) VALUES (?, ?, ?, ?)', [$repoId, $branchId, $authorId, $message]);
    $commitId = (int)db()->lastInsertId();
    foreach ($changedFiles as $file) {
        query('INSERT INTO commit_files (commit_id, file_id, file_path, change_type) VALUES (?, ?, ?, ?)', [
            $commitId,
            $file['file_id'] ?? null,
            $file['file_path'],
            $file['change_type'] ?? 'modified',
        ]);
    }
    add_activity($repoId, $authorId, 'commit', 'Committed: ' . $message);
    return $commitId;
}

function safe_repo_path(int $repoId, int $branchId, string $relativePath = ''): string
{
    $base = realpath(UPLOAD_DIR) ?: UPLOAD_DIR;
    $target = $base . DIRECTORY_SEPARATOR . 'repo_' . $repoId . DIRECTORY_SEPARATOR . 'branch_' . $branchId;
    if (!is_dir($target)) {
        mkdir($target, 0755, true);
    }
    $clean = trim(str_replace(['..', '\\'], ['', '/'], $relativePath), '/');
    return $clean === '' ? $target : $target . DIRECTORY_SEPARATOR . $clean;
}

function is_text_file(string $name): bool
{
    $allowed = ['txt','md','php','html','css','js','json','xml','sql','csv','log','ini','env','yml','yaml'];
    return in_array(strtolower(pathinfo($name, PATHINFO_EXTENSION)), $allowed, true);
}

function layout_header(string $title, ?array $user = null): void
{
    $user = $user ?: current_user();
    $unread = $user ? scalar('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0', [$user['id']]) : 0;
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">';
    echo '<title>' . e($title) . ' - ' . APP_NAME . '</title><link rel="stylesheet" href="assets/css/style.css"></head><body>';
    echo '<header class="topbar"><a class="brand" href="dashboard.php"><img src="assets/img/logo.svg" alt="Zera-git logo"><span>Zera-git</span></a>';
    if ($user) {
        echo '<form class="search" action="dashboard.php" method="get"><input name="q" placeholder="Search repos, files, issues, users" value="' . e($_GET['q'] ?? '') . '"></form>';
        echo '<nav><a href="repositories.php">Repositories</a><a href="issues.php">Issues</a><a href="notifications.php">Notifications ' . ($unread ? '<span class="badge">' . $unread . '</span>' : '') . '</a>';
        if ($user['role'] === 'Admin') echo '<a href="admin-dashboard.php">Admin</a>';
        echo '<a href="profile.php">' . e($user['name']) . '</a><a href="logout.php">Logout</a></nav>';
    }
    echo '</header><main class="container">';
    foreach (consume_flash() as $item) {
        echo '<div class="flash ' . e($item['type']) . '">' . e($item['message']) . '</div>';
    }
}

function layout_footer(): void
{
    echo '</main><script src="assets/js/app.js"></script></body></html>';
}

function repo_nav(int $repoId, string $active = ''): void
{
    $items = [
        'repository.php?id=' . $repoId => 'Code',
        'commits.php?repo_id=' . $repoId => 'Commits',
        'branches.php?repo_id=' . $repoId => 'Branches',
        'merge-requests.php?repo_id=' . $repoId => 'Merge Requests',
        'issues.php?repo_id=' . $repoId => 'Issues',
        'project-board.php?repo_id=' . $repoId => 'Board',
        'team.php?repo_id=' . $repoId => 'Team',
    ];
    echo '<div class="tabs">';
    foreach ($items as $href => $label) {
        $class = $active === $label ? ' class="active"' : '';
        echo '<a' . $class . ' href="' . e($href) . '">' . e($label) . '</a>';
    }
    echo '</div>';
}

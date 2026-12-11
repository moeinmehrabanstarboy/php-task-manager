<?php
declare(strict_types=1);
session_start();
if (!isset($_SESSION['tasks'])) $_SESSION['tasks'] = [];
function e(string $value): string { return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = (string)($_POST['csrf'] ?? '');
    if (!hash_equals($_SESSION['csrf'] ?? '', $token)) { http_response_code(403); exit('درخواست نامعتبر است.'); }
    $action = (string)($_POST['action'] ?? '');
    if ($action === 'add') {
        $title = trim((string)($_POST['title'] ?? ''));
        if ($title !== '' && mb_strlen($title) <= 120) $_SESSION['tasks'][] = ['id' => bin2hex(random_bytes(8)), 'title' => $title, 'done' => false];
    } elseif (in_array($action, ['toggle', 'delete'], true)) {
        $id = (string)($_POST['id'] ?? '');
        foreach ($_SESSION['tasks'] as $index => $task) {
            if (hash_equals($task['id'], $id)) {
                if ($action === 'toggle') $_SESSION['tasks'][$index]['done'] = !$_SESSION['tasks'][$index]['done'];
                else array_splice($_SESSION['tasks'], $index, 1);
                break;
            }
        }
    }
    header('Location: index.php'); exit;
}
if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
$tasks = $_SESSION['tasks'];
$completed = count(array_filter($tasks, fn($task) => $task['done']));
?>
<!doctype html><html lang="fa" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>کارهای امروز — مدیریت وظایف</title><link rel="stylesheet" href="style.css"></head><body><main class="app"><header><div><p class="eyebrow">کمی تمرکز بیشتر</p><h1>کارهای امروز<span>.</span></h1><p class="muted">برای کارهای مهم امروز وقت باز کنید.</p></div><div class="count"><strong><?= count($tasks) ?></strong><span>کار</span></div></header><form class="add" method="post"><input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>"><input type="hidden" name="action" value="add"><label class="sr-only" for="title">وظیفه جدید</label><input id="title" name="title" maxlength="120" placeholder="چه کاری باید انجام شود؟" required><button type="submit">افزودن وظیفه +</button></form><div class="progress"><div><span>میزان پیشرفت</span><strong><?= $completed ?> / <?= count($tasks) ?></strong></div><div class="track"><i style="width:<?= count($tasks) ? (int)round($completed / count($tasks) * 100) : 0 ?>%"></i></div></div><section class="list" aria-label="فهرست وظایف"><?php if (!$tasks): ?><div class="empty"><div>✦</div><h2>شروعی تازه.</h2><p>اولین وظیفه‌تان را در بالا اضافه کنید.</p></div><?php else: foreach ($tasks as $task): ?><article class="task <?= $task['done'] ? 'done' : '' ?>"><form method="post"><input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>"><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= e($task['id']) ?>"><button class="check" aria-label="تغییر وضعیت انجام وظیفه" type="submit"><?= $task['done'] ? '✓' : '' ?></button></form><span><?= e($task['title']) ?></span><form method="post"><input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= e($task['id']) ?>"><button class="delete" aria-label="حذف وظیفه" type="submit">×</button></form></article><?php endforeach; endif; ?></section><footer>وظایف در نشست فعلی PHP ذخیره می‌شوند.</footer></main></body></html>

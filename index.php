<?php
declare(strict_types=1);

$isHttps = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
ini_set('session.use_strict_mode', '1');
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => $isHttps,
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

if (!isset($_SESSION['tasks']) || !is_array($_SESSION['tasks'])) {
    $_SESSION['tasks'] = [];
}
if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function valid_filter(string $filter): string
{
    return in_array($filter, ['all', 'open', 'completed'], true) ? $filter : 'all';
}

function redirect_to(string $filter): never
{
    header('Location: index.php?filter=' . rawurlencode(valid_filter($filter)), true, 303);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = (string) ($_POST['csrf'] ?? '');
    if (!hash_equals((string) $_SESSION['csrf'], $token)) {
        http_response_code(403);
        exit('درخواست نامعتبر است. صفحه را تازه‌سازی کنید و دوباره تلاش کنید.');
    }

    $filter = valid_filter((string) ($_POST['filter'] ?? 'all'));
    $action = (string) ($_POST['action'] ?? '');
    $flash = '';

    if ($action === 'add') {
        $title = trim((string) ($_POST['title'] ?? ''));
        if ($title === '') {
            $flash = 'عنوان وظیفه نمی‌تواند خالی باشد.';
        } elseif (mb_strlen($title, 'UTF-8') > 120) {
            $flash = 'عنوان وظیفه نباید بیشتر از ۱۲۰ نویسه باشد.';
        } elseif (count($_SESSION['tasks']) >= 100) {
            $flash = 'برای حفظ سرعت برنامه، حداکثر ۱۰۰ وظیفه مجاز است.';
        } else {
            $_SESSION['tasks'][] = [
                'id' => bin2hex(random_bytes(16)),
                'title' => $title,
                'done' => false,
                'created_at' => time(),
            ];
            $flash = 'وظیفه با موفقیت اضافه شد.';
        }
    } elseif ($action === 'toggle' || $action === 'delete') {
        $id = (string) ($_POST['id'] ?? '');
        $found = false;
        foreach ($_SESSION['tasks'] as $index => $task) {
            if (isset($task['id']) && hash_equals((string) $task['id'], $id)) {
                $found = true;
                if ($action === 'toggle') {
                    $_SESSION['tasks'][$index]['done'] = !((bool) ($task['done'] ?? false));
                    $flash = 'وضعیت وظیفه به‌روزرسانی شد.';
                } else {
                    array_splice($_SESSION['tasks'], $index, 1);
                    $flash = 'وظیفه حذف شد.';
                }
                break;
            }
        }
        if (!$found) {
            $flash = 'این وظیفه پیدا نشد؛ فهرست را دوباره بررسی کنید.';
        }
    } elseif ($action === 'clear_completed') {
        $before = count($_SESSION['tasks']);
        $_SESSION['tasks'] = array_values(array_filter(
            $_SESSION['tasks'],
            static fn (array $task): bool => !((bool) ($task['done'] ?? false))
        ));
        $removed = $before - count($_SESSION['tasks']);
        $flash = $removed > 0 ? $removed . ' وظیفه تکمیل‌شده پاک شد.' : 'وظیفه تکمیل‌شده‌ای برای پاک‌کردن وجود ندارد.';
    } else {
        http_response_code(400);
        exit('عملیات درخواستی پشتیبانی نمی‌شود.');
    }

    $_SESSION['tasks'] = array_values($_SESSION['tasks']);
    $_SESSION['flash'] = $flash;
    redirect_to($filter);
}

$filter = valid_filter((string) ($_GET['filter'] ?? 'all'));
$flash = (string) ($_SESSION['flash'] ?? '');
unset($_SESSION['flash']);

$tasks = $_SESSION['tasks'];
$total = count($tasks);
$completed = count(array_filter($tasks, static fn (array $task): bool => (bool) ($task['done'] ?? false)));
$pending = $total - $completed;
$progress = $total > 0 ? (int) round(($completed / $total) * 100) : 0;

$visibleTasks = array_filter($tasks, static function (array $task) use ($filter): bool {
    if ($filter === 'open') {
        return !((bool) ($task['done'] ?? false));
    }
    if ($filter === 'completed') {
        return (bool) ($task['done'] ?? false);
    }
    return true;
});
?>
<!doctype html>
<html lang="fa" dir="rtl">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#f2f4fb">
  <meta name="description" content="FOCUS — مدیریت ساده‌ی کارهای روزانه با PHP و محافظت از فرم‌ها.">
  <meta property="og:title" content="FOCUS — Make room for meaningful work">
  <meta property="og:description" content="A secure-by-default PHP task manager.">
  <title>FOCUS — کارهای امروز</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
<main class="app">
  <header class="app-header">
    <div>
      <p class="eyebrow">LESS NOISE · MORE FOCUS</p>
      <h1>کارهای امروز<span>.</span></h1>
      <p class="muted">هر قدم کوچک، بخشی از پیشرفت است.</p>
    </div>
    <div class="count-card"><strong><?= $total ?></strong><span>وظیفه</span></div>
  </header>

  <?php if ($flash !== ''): ?>
    <p class="notice" role="status" aria-live="polite"><?= e($flash) ?></p>
  <?php endif; ?>

  <form class="add-form" method="post" action="index.php">
    <input type="hidden" name="csrf" value="<?= e((string) $_SESSION['csrf']) ?>">
    <input type="hidden" name="action" value="add">
    <input type="hidden" name="filter" value="<?= e($filter) ?>">
    <label class="sr-only" for="task-title">عنوان وظیفه جدید</label>
    <input id="task-title" name="title" maxlength="120" placeholder="یک قدم مهم را اینجا بنویسید..." autocomplete="off" required>
    <button type="submit">افزودن <span aria-hidden="true">＋</span></button>
  </form>

  <section class="progress-card" aria-label="پیشرفت وظایف">
    <div class="progress-heading"><div><span class="eyebrow">YOUR MOMENTUM</span><strong>پیشرفت امروز</strong></div><b><?= $progress ?>٪</b></div>
    <div class="progress-track" role="progressbar" aria-valuenow="<?= $progress ?>" aria-valuemin="0" aria-valuemax="100" aria-label="درصد وظایف تکمیل‌شده"><span style="width: <?= $progress ?>%"></span></div>
    <div class="stats"><span><i class="dot dot-open"></i><?= $pending ?> در انتظار</span><span><i class="dot dot-done"></i><?= $completed ?> انجام‌شده</span></div>
  </section>

  <section class="task-section" aria-label="فهرست وظایف">
    <div class="list-heading"><div><p class="eyebrow">YOUR TASK SPACE</p><h2>فهرست شما</h2></div>
      <?php if ($completed > 0): ?>
      <form method="post">
        <input type="hidden" name="csrf" value="<?= e((string) $_SESSION['csrf']) ?>">
        <input type="hidden" name="action" value="clear_completed">
        <input type="hidden" name="filter" value="<?= e($filter) ?>">
        <button class="clear-done" type="submit">پاک‌کردن انجام‌شده‌ها</button>
      </form>
      <?php endif; ?>
    </div>

    <nav class="filters" aria-label="فیلتر وظایف">
      <a class="<?= $filter === 'all' ? 'active' : '' ?>" href="?filter=all" <?= $filter === 'all' ? 'aria-current="page"' : '' ?>>همه <span><?= $total ?></span></a>
      <a class="<?= $filter === 'open' ? 'active' : '' ?>" href="?filter=open" <?= $filter === 'open' ? 'aria-current="page"' : '' ?>>در انتظار <span><?= $pending ?></span></a>
      <a class="<?= $filter === 'completed' ? 'active' : '' ?>" href="?filter=completed" <?= $filter === 'completed' ? 'aria-current="page"' : '' ?>>انجام‌شده <span><?= $completed ?></span></a>
    </nav>

    <div class="task-list">
      <?php if (count($visibleTasks) === 0): ?>
        <div class="empty-state"><span class="empty-icon">✳</span><h3><?= $total === 0 ? 'شروعی تازه.' : 'اینجا فعلاً خالی است.' ?></h3><p><?= $total === 0 ? 'اولین وظیفه‌تان را اضافه کنید و مسیر را آغاز کنید.' : 'با تغییر فیلتر یا افزودن یک وظیفه، فهرستتان را کامل کنید.' ?></p></div>
      <?php else: ?>
        <?php foreach ($visibleTasks as $task): ?>
          <article class="task-row <?= !empty($task['done']) ? 'is-done' : '' ?>">
            <form method="post" class="toggle-form">
              <input type="hidden" name="csrf" value="<?= e((string) $_SESSION['csrf']) ?>">
              <input type="hidden" name="action" value="toggle">
              <input type="hidden" name="id" value="<?= e((string) $task['id']) ?>">
              <input type="hidden" name="filter" value="<?= e($filter) ?>">
              <button class="check-button" type="submit" aria-label="<?= !empty($task['done']) ? 'بازگرداندن وظیفه به حالت در انتظار' : 'علامت‌زدن وظیفه به‌عنوان انجام‌شده' ?>" aria-pressed="<?= !empty($task['done']) ? 'true' : 'false' ?>"><span></span></button>
            </form>
            <div class="task-copy"><strong><?= e((string) $task['title']) ?></strong><small><?= !empty($task['done']) ? 'با موفقیت انجام شد' : 'در فهرست کارهای پیش رو' ?></small></div>
            <form method="post" class="delete-form">
              <input type="hidden" name="csrf" value="<?= e((string) $_SESSION['csrf']) ?>">
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="id" value="<?= e((string) $task['id']) ?>">
              <input type="hidden" name="filter" value="<?= e($filter) ?>">
              <button class="delete-button" type="submit" aria-label="حذف وظیفه">×</button>
            </form>
          </article>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </section>
  <footer class="app-footer"><span>FOCUS / PERSONAL WORKSPACE</span><span>اطلاعات در نشست فعلی مرورگر نگهداری می‌شوند.</span></footer>
</main>
</body>
</html>

<p align="center"><img src="assets/cover.svg" alt="FOCUS — Make room for meaningful work" width="100%"></p>
<h1 align="center">FOCUS — PHP Task Manager</h1>
<p align="center"><strong>A secure-by-default, session-based task manager with a calm interface.</strong></p>
<p align="center"><img src="https://img.shields.io/badge/PHP-8.1%2B-777bb4?logo=php&logoColor=white" alt="PHP 8.1+"> <img src="https://img.shields.io/badge/Storage-PHP%20Session-475569" alt="PHP session storage"> <img src="https://img.shields.io/badge/Security-CSRF%20%2B%20Output%20Escaping-16a34a" alt="CSRF and escaping"> <img src="https://img.shields.io/badge/Dependencies-0-16a34a" alt="Zero dependencies"></p>

**FOCUS** یک task manager کوچک با PHP خالص است. وظایف در نشست کاربر نگهداری می‌شوند؛ برای اجرای محلی به دیتابیس یا نصب پکیج نیاز نیست. تمرکز پروژه روی چرخه‌ی کامل CRUD، محافظت از فرم‌ها و رابطی آرام برای کار روزانه است.

## ✦ Features
- افزودن، تکمیل و حذف وظایف.
- فیلتر وظایف: همه، در انتظار و انجام‌شده.
- نمایش پیشرفت و شمارنده‌ی وضعیت.
- پاک‌کردن وظایف تکمیل‌شده.
- محدودیت طول عنوان و تعداد وظایف.
- محافظت CSRF برای تمام عملیات تغییردهنده.
- Escape خروجی برای جلوگیری از تزریق HTML.
- شناسه‌های تصادفی برای ارجاع به وظیفه‌ها.
- ذخیره‌سازی در session؛ بدون پایگاه داده.

## ▶ Run locally
Requirements: PHP 8.1+ and the <code>mbstring</code> extension.
<pre><code>git clone https://github.com/moeinmehrabanstarboy/php-task-manager.git
cd php-task-manager
php -S 127.0.0.1:8000</code></pre>
Open <a href="http://127.0.0.1:8000">http://127.0.0.1:8000</a>.

## Security model
| Control | Why it matters |
|---|---|
| CSRF token | Rejects forged state-changing requests |
| htmlspecialchars | Treats task titles as text, not markup |
| Random task IDs | Avoids predictable sequential identifiers |
| Strict action allow-list | Limits accepted state transitions |
| Session cookie flags | Reduces browser-side session exposure |
| POST/Redirect/GET | Prevents accidental form resubmission |

> This is a learning project, not a production multi-user task service. Session data is temporary and normally disappears when the session expires.

## Project structure
<pre><code>php-task-manager/
├── index.php
├── style.css
├── assets/cover.svg
└── README.md</code></pre>

## Verification
<pre><code>php -l index.php</code></pre>
The GitHub Actions workflow runs the PHP syntax check on pushes and pull requests.

## Roadmap
- [ ] Persistent storage adapter (SQLite)
- [ ] Due dates and priority labels
- [ ] Automated request-level security tests
- [ ] Export tasks as JSON

## فارسی
این نمونه برای یادگیری PHP و اصول پایه امنیت فرم طراحی شده است. داده‌ها فقط در session ذخیره می‌شوند؛ برای استفاده‌ی چندکاربره یا بلندمدت باید ذخیره‌سازی پایدار، احراز هویت و سیاست نگهداری داده اضافه شود.

<p align="center"><sub>FOCUS · Make room for meaningful work</sub></p>
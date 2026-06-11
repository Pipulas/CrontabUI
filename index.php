<?php
$parent_dir = dirname($_SERVER['SCRIPT_NAME']);
if ($parent_dir === DIRECTORY_SEPARATOR || $parent_dir === '/') {
    $target_path = '/';
} else {
    $target_path = rtrim($parent_dir, '/\\') . '/';
}

// Проверка установки: если конфига нет → редирект на инсталлятор
if (!file_exists(__DIR__ . '/config.php')) {
    header('Location: install.php');
    exit;
}

$config = require __DIR__ . '/config.php';

session_set_cookie_params([
    'lifetime' => $config['session_lifetime'],
    'path' => '/',
    'domain' => $_SERVER['HTTP_HOST'],
    //'secure' => true,     // Отправлять только по HTTPS
    //'httponly' => true,   // Защита от XSS
    'samesite' => 'Lax'
]);

session_start();

// Обработка языка
$allowedLangs = ['ru', 'en']; // Добавьте сюда коды всех ваших файлов
$currentLang = 'ru';

if (isset($_GET['lang']) && in_array($_GET['lang'], $allowedLangs, true)) {
    $currentLang = $_GET['lang'];
    $_SESSION['lang'] = $currentLang; // Сохраняем выбор
} elseif (isset($_SESSION['lang']) && in_array($_SESSION['lang'], $allowedLangs, true)) {
    $currentLang = $_SESSION['lang']; // Восстанавливаем из сессии
}

// Подгрузка файла переводов
$langFile = __DIR__ . "/lang/{$currentLang}.php";
if (!file_exists($langFile)) {
    $currentLang = 'ru';
    $langFile = __DIR__ . "/lang/ru.php";
}
$LANG = require $langFile;


// Функция перевода (должна быть определена ДО использования в HTML)
function t($key, $params = []) {
    global $LANG;
    $text = $LANG[$key] ?? $key;
    if (!empty($params)) {
        $text = vsprintf($text, $params);
    }
    //return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
	return $text;
}

// Проверка: авторизован ли пользователь
$isLoggedIn = !empty($_SESSION['logged_in']);

// Обработка выхода: index.php?logout
if (isset($_GET['logout']) && $isLoggedIn)
{
    // Удаляем куку сессии
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires' => time() - 42000,
            'path' => $params['path'],
            'domain' => $params['domain'],
            'secure' => $params['secure'],
            'httponly' => $params['httponly'],
            'samesite' => $params['samesite'] ?? 'Lax'
        ]);
    }
    
    // Очищаем и уничтожаем сессию
    $_SESSION = [];
    session_destroy();
    
    // Редирект на чистый URL
    header('Location: ' . $target_path);
    exit;
}

// Генерация CSRF токена (если нет)
if (empty($_SESSION['csrf_token']))
{
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
	$_SESSION['IP'] = $_SERVER['REMOTE_ADDR'];
}

// Обработка формы входа (только если НЕ авторизован)
$loginError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$isLoggedIn && isset($_POST['action']) && $_POST['action'] === 'login')
{
    // Проверка CSRF
    if (isset($_POST['csrf_token']) && hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        
        $user = trim($_POST['username'] ?? '');
        $pass = $_POST['password'] ?? '';
        
        // Проверка пароля: поддержка и хеша, и открытого текста
        $passValid = false;
        if (isset($config['password_hash'])) {
            $passValid = password_verify($pass, $config['password_hash']);
        } elseif (isset($config['password'])) {
            $passValid = ($pass === $config['password']);
        }
        
        if ($user === $config['username'] && $passValid) {
            // Успешный вход
            session_regenerate_id(true);
            $_SESSION['logged_in'] = true;
            $_SESSION['last_activity'] = time();
            
            // PRG-паттерн: редирект после POST, чтобы сбросить форму
            header('Location: ' . $target_path);
            exit;
        }
        $loginError = 'Неверный логин или пароль';
    } else {
        $loginError = 'Ошибка безопасности (CSRF)';
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
   <head>
      <meta charset="UTF-8">
      <meta name="viewport" content="width=device-width, initial-scale=1.0">
      <title><?= t('app_title') ?></title>
      <!-- Tailwind CSS -->
      <script src="https://cdn.tailwindcss.com"></script>
      <!-- Font Awesome -->
      <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
      <link rel="stylesheet" href="css/style.css?2">
      <link rel="preconnect" href="https://fonts.googleapis.com">
      <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
      <!-- Flag Icons CSS -->
      <link rel="stylesheet" href="https://cdn.jsdelivr.net/gh/lipis/flag-icons@7.0.0/css/flag-icons.min.css">
      <link href="https://fonts.googleapis.com/css2?family=Roboto:ital,wght@0,100..900;1,100..900&family=Ubuntu:wght@400;700&display=swap" rel="stylesheet">
      <!-- Глобальные константы для JS -->
      <script>
         const API_URL = <?= json_encode($config['api_url'] ?? '/inc/cron_api.php') ?>;
         const CSRF_TOKEN = <?= json_encode($_SESSION['csrf_token'] ?? '') ?>;
         const DIR_URL = <?= json_encode(rtrim($config['list_dir'] ?? '/var/www/html', '/')) ?>;
         const SEARCH_CONFIG = {
            enabled: <?= json_encode($config['search_job'] ?? true) ?>,
            threshold: <?= json_encode($config['search_job_count'] ?? 0) ?>
         };
      </script>
      <script>
         window.LANG = <?= json_encode($LANG, JSON_UNESCAPED_UNICODE) ?>;
         window.__t = function(key, params = []) {
         	let text = window.LANG[key] || window.LANG['ru']?.[key] || key;
         	if (params.length) {
         		text = text.replace(/%s|%d/g, () => params.shift());
         	}
         	return text;
         };
      </script>
      <script src="js/tailwind.js" defer></script>
      <?php if ($isLoggedIn): ?>
      <script src="js/app.js" defer></script>
      <?php endif; ?>
   </head>
   <?php if (!$isLoggedIn): ?>
   <script>
      // Инициализация темы при загрузке
      document.addEventListener('DOMContentLoaded', () => {
       const savedTheme = localStorage.getItem('theme') || 'light';
       if (savedTheme === 'dark') {
           document.documentElement.classList.add('dark');
       }
      });
      
      // Переключение темы
      function toggleTheme() {
       const isDark = document.documentElement.classList.toggle('dark');
       localStorage.setItem('theme', isDark ? 'dark' : 'light');
      }
   </script>
   <body class="bg-slate-100 dark:bg-slate-900 min-h-screen flex items-center justify-center p-4" style="min-height: 80vh;">
      <!-- 🌐 + 🌙 Группа управления (справа вверху) -->
      <div class="fixed top-4 right-4 flex items-center gap-3">
         <!-- Селект языка -->
         <select onchange="if(this.value) { const base = window.location.href.split('?')[0]; window.location.href = base + '?lang=' + this.value; }" 
            class="h-10 bg-white/90 dark:bg-slate-800/90 border border-slate-200 dark:border-slate-700 text-slate-800 dark:text-slate-200 rounded-xl px-3 pr-4 text-sm font-normal cursor-pointer shadow-lg focus:ring-2 focus:ring-brand-500 outline-none transition-all appearance-none">
            <option value="ru" <?= $currentLang === 'ru' ? 'selected' : '' ?>>🇷🇺 Русский</option>
            <option value="en" <?= $currentLang === 'en' ? 'selected' : '' ?>>🇺🇸 English</option>
         </select>
         <!-- Кнопка темы -->
         <button onclick="toggleTheme()" id="theme-toggle-btn" class="h-10 w-10 flex items-center justify-center bg-white/90 dark:bg-slate-800/90 border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 rounded-xl hover:bg-slate-50 dark:hover:bg-slate-700 transition-all shadow-lg backdrop-blur-sm" title="<?= t('theme_toggle') ?? 'Переключить тему' ?>">
         <i class="fa-solid fa-moon theme-icon-moon text-lg"></i>
         <i class="fa-solid fa-sun theme-icon-sun text-lg"></i>
         </button>
      </div>
      <div class="bg-white dark:bg-slate-800 rounded-xl shadow-lg p-8 w-full max-w-md border border-slate-200 dark:border-slate-700">
         <div class="text-center mb-6">
            <div class="bg-brand-100 dark:bg-brand-900/30 w-14 h-14 rounded-full flex items-center justify-center mx-auto mb-3">
               <svg class="w-7 h-7 text-brand-600 dark:text-brand-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path>
               </svg>
            </div>
            <h1 class="text-2xl font-bold text-slate-800 dark:text-slate-100"><?= t('app_title') ?></h1>
         </div>
         <?php if (!empty($loginError)): ?>
         <div class="bg-red-50 dark:bg-red-900/20 border-l-4 border-red-500 text-red-700 dark:text-red-300 p-3 mb-4 text-sm rounded"><?= htmlspecialchars($loginError) ?></div>
         <?php endif; ?>
         <form method="POST" class="space-y-4">
            <input type="hidden" name="action" value="login">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
            <div>
               <label class="block text-sm font-medium text-slate-700 dark:text-slate-200 mb-1"><?= t('login') ?></label>
               <input type="text" name="username" required value="" class="w-full rounded-lg border-slate-300 dark:border-slate-600 border px-3 py-2 bg-white dark:bg-slate-700 text-slate-900 dark:text-slate-100 focus:ring-2 focus:ring-brand-500 outline-none">
            </div>
            <div>
               <label class="block text-sm font-medium text-slate-700 dark:text-slate-200 mb-1"><?= t('password') ?></label>
               <input type="password" name="password" required class="w-full rounded-lg border-slate-300 dark:border-slate-600 border px-3 py-2 bg-white dark:bg-slate-700 text-slate-900 dark:text-slate-100 focus:ring-2 focus:ring-brand-500 outline-none">
            </div>
            <button type="submit" class="w-full bg-brand-600 hover:bg-brand-700 text-white font-medium py-2.5 rounded-lg transition"><?= t('btn_login') ?></button>
         </form>
      </div>
   </body>
   <?php else: ?>
   <body class="bg-slate-50 dark:bg-slate-900 text-slate-800 dark:text-slate-100 font-sans antialiased min-h-screen transition-colors">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
         <!-- Заголовок -->
         <div class="flex flex-col sm:flex-row justify-between items-center mb-6 gap-4">
            <!-- Левая часть: Заголовок -->
            <div class="flex items-center gap-3 w-full sm:w-auto justify-center sm:justify-start">
               <div class="bg-brand-100 dark:bg-brand-900/30 p-2 rounded-lg">
                  <i class="fa-solid fa-clock text-brand-600 dark:text-brand-400 text-xl"></i>
               </div>
               <h1 class="text-2xl font-bold text-slate-900 dark:text-slate-100"><?= t('app_title') ?></h1>
            </div>
            <!-- Правая часть: Группа кнопок -->
            <div class="flex flex-wrap items-center justify-end gap-2">
               <!-- Добавить -->
               <button id="btn-open-add" class="h-10 bg-brand-600 hover:bg-brand-700 text-white px-3 rounded-lg shadow-sm transition flex items-center justify-center gap-2 text-sm flex-shrink-0">
               <i class="fa-solid fa-plus"></i>
               <span class="hidden sm:inline"><?= t('btn_add_job') ?></span>
               </button>
               <!-- Экспорт -->
               <button onclick="exportJobs()" class="h-10 bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-600 text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700 px-3 rounded-lg shadow-sm transition flex items-center justify-center gap-2 text-sm flex-shrink-0">
               <i class="fa-solid fa-download"></i>
               <span class="hidden sm:inline"><?= t('btn_export') ?></span>
               </button>
               <!-- Импорт -->
               <label class="h-10 bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-600 text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700 px-3 rounded-lg shadow-sm transition flex items-center justify-center gap-2 text-sm cursor-pointer flex-shrink-0">
               <i class="fa-solid fa-upload"></i>
               <span class="hidden sm:inline"><?= t('btn_import') ?></span>
               <input type="file" id="import-file" accept=".json" class="hidden" onchange="openImportModal(this.files[0])">
               </label>
               <!-- Очистить -->
               <button onclick="openClearAllModal()" class="h-10 bg-white dark:bg-slate-800 border border-red-300 dark:border-red-700 text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-900/20 px-3 rounded-lg shadow-sm transition flex items-center justify-center gap-2 text-sm flex-shrink-0">
               <i class="fa-solid fa-trash-can"></i>
               <span class="hidden sm:inline"><?= t('btn_clear_all') ?></span>
               </button>
               <!-- Язык -->
               <select onchange="if(this.value) { const base = window.location.href.split('?')[0]; window.location.href = base + '?lang=' + this.value; }" 
                  class="h-10 bg-white/90 dark:bg-slate-800/90 border border-slate-200 dark:border-slate-700 text-slate-800 dark:text-slate-200 rounded-lg px-3 text-sm cursor-pointer shadow-sm focus:ring-2 focus:ring-brand-500 outline-none transition-all appearance-none flex-shrink-0">
                  <option value="ru" <?= $currentLang === 'ru' ? 'selected' : '' ?>>🇷🇺 <span class="hidden sm:inline">Русский</span></option>
                  <option value="en" <?= $currentLang === 'en' ? 'selected' : '' ?>>🇬🇧 <span class="hidden sm:inline">English</span></option>
               </select>
               <!-- Выйти -->
               <a href="?logout" class="h-10 bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-600 text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700 px-3 rounded-lg shadow-sm transition flex items-center justify-center gap-2 text-sm flex-shrink-0">
               <i class="fa-solid fa-right-from-bracket"></i>
               <span class="hidden sm:inline"><?= t('btn_logout') ?></span>
               </a>
               <!-- Тема -->
               <button onclick="toggleTheme()" id="theme-toggle-btn" class="h-10 w-10 flex items-center justify-center bg-white/90 dark:bg-slate-800/90 border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 rounded-lg hover:bg-slate-50 dark:hover:bg-slate-700 transition shadow-sm flex-shrink-0" title="<?= t('theme_toggle') ?? 'Переключить тему' ?>">
               <i class="fa-solid fa-moon theme-icon-moon text-lg"></i>
               <i class="fa-solid fa-sun theme-icon-sun text-lg"></i>
               </button>
            </div>
         </div>
         <!-- Блок поиска -->
         <div id="search-wrapper" class="mb-5 hidden">
            <div class="bg-white dark:bg-slate-800 p-3 rounded-xl shadow-sm border border-slate-200 dark:border-slate-700">
               <div class="relative">
                  <div class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none">
                     <i class="fa-solid fa-magnifying-glass text-slate-400 dark:text-slate-500"></i>
                  </div>
                  <input type="text" id="search-jobs" 
                     class="block w-full pl-10 pr-4 py-2.5 border-0 bg-slate-50 dark:bg-slate-700 text-slate-900 dark:text-slate-100 rounded-lg focus:ring-2 focus:ring-brand-500 focus:bg-white dark:focus:bg-slate-600 placeholder-slate-400 dark:placeholder-slate-500 transition-all text-sm" 
                     placeholder="<?= t('search_placeholder') ?>">
               </div>
            </div>
         </div>
         <!-- Таблица заданий -->
         <div class="bg-white dark:bg-slate-800 rounded-xl shadow-sm border border-slate-200 dark:border-slate-700 overflow-hidden">
            <div id="table-loading" class="p-8 text-center hidden">
               <div class="inline-block loader border-brand-200 border-t-brand-600"></div>
               <p class="mt-2 text-slate-500 dark:text-slate-400"><?= t('loading_jobs') ?></p>
            </div>
            <div class="table-scroll overflow-x-auto">
               <table class="w-full text-left border-collapse">
                  <thead class="bg-slate-50 dark:bg-slate-700 text-slate-600 dark:text-slate-300 text-xs uppercase tracking-wider border-b border-slate-200 dark:border-slate-600">
                     <tr>
                        <th class="px-4 py-3 text-left w-10">
                           <input type="checkbox" id="select-all" class="w-4 h-4 rounded border-slate-300 dark:border-slate-600 text-brand-600 focus:ring-brand-500 cursor-pointer bg-white dark:bg-slate-700">
                        </th>
                        <th class="px-4 py-3 font-semibold w-16"><?= t('col_status') ?></th>
                        <th class="px-4 py-3 font-semibold"><?= t('col_description') ?></th>
                        <th class="px-4 py-3 font-semibold"><?= t('col_command') ?></th>
                        <th class="px-4 py-3 font-semibold"><?= t('col_schedule') ?></th>
                        <th class="px-4 py-3 font-semibold"><?= t('col_next_run') ?></th>
                        <th class="px-4 py-3 font-semibold text-center w-32"><?= t('col_actions') ?></th>
                     </tr>
                  </thead>
                  <tbody id="jobs-tbody" class="divide-y divide-slate-100 dark:divide-slate-700 text-sm">
                     <!-- JS вставит строки -->
                  </tbody>
               </table>
            </div>
            <div id="empty-state" class="hidden p-10 text-center text-slate-500 dark:text-slate-400">
               <i class="fa-regular fa-folder-open text-4xl mb-3 text-slate-300 dark:text-slate-600"></i>
               <p class="text-base"><?= t('no_jobs') ?></p>
            </div>
         </div>
      </div>
      <!-- Модальное окно: Добавление/Редактирование -->
      <div id="task-modal" class="fixed inset-0 z-50 hidden" aria-modal="true">
         <div class="fixed inset-0 bg-slate-900/50 dark:bg-black/60 backdrop-blur-sm transition-opacity" onclick="closeTaskModal()"></div>
         <div class="fixed inset-0 z-10 overflow-y-auto">
            <div class="flex min-h-full items-end justify-center p-4 text-center sm:items-center sm:p-0">
               <div class="relative transform overflow-hidden rounded-xl bg-white dark:bg-slate-800 text-left shadow-xl transition-all sm:my-8 sm:w-full sm:max-w-lg border border-slate-200 dark:border-slate-700">
                  <div class="bg-slate-50 dark:bg-slate-700 px-4 py-3 sm:px-6 flex justify-between items-center border-b border-slate-200 dark:border-slate-600">
                     <h3 class="text-lg font-semibold text-slate-900 dark:text-slate-100" id="modal-title"><?= t('modal_new_job') ?></h3>
                     <button onclick="closeTaskModal()" class="text-slate-400 dark:text-slate-500 hover:text-slate-600 dark:hover:text-slate-300 transition"><i class="fa-solid fa-xmark text-xl"></i></button>
                  </div>
                  <form id="task-form" class="p-4 sm:p-6 space-y-2" style="padding: 0.5rem 1.5rem 1.5rem;">
                     <input type="hidden" id="job-id">
                     <div>
                        <label class="block text-sm font-normal text-slate-700 dark:text-slate-200 mb-1"><?= t('label_description') ?></label>
                        <input type="text" id="form-comment" class="w-full rounded-lg border-slate-300 dark:border-slate-600 border px-3 py-2 text-sm bg-white dark:bg-slate-700 text-slate-900 dark:text-slate-100 focus:ring-2 focus:ring-brand-500 focus:border-brand-500 outline-none" placeholder="<?= t('description_placeholder') ?? 'Например: Бэкап БД' ?>">
                     </div>
                     <div>
                        <label class="block text-sm font-normal text-slate-700 dark:text-slate-200 mb-1"><?= t('label_interpreter') ?></label>
                        <select id="cron-interpreter" class="w-full rounded-lg border-slate-300 dark:border-slate-600 border px-3 py-2 text-sm bg-white dark:bg-slate-700 text-slate-900 dark:text-slate-100 focus:ring-2 focus:ring-brand-500 outline-none">
                           <option value=""><?= t('interpreter_auto') ?></option>
                           <option value="php"><?= t('interpreter_php') ?></option>
                           <option value="python"><?= t('interpreter_python') ?></option>
                           <option value="perl"><?= t('interpreter_perl') ?></option>
                           <option value="node"><?= t('interpreter_node') ?></option>
                           <option value="bash"><?= t('interpreter_bash') ?></option>
                           <option value="custom"><?= t('interpreter_custom') ?></option>
                        </select>
                     </div>
                     <div class="bg-slate-50 dark:bg-slate-700 p-4 rounded-lg border border-slate-200 dark:border-slate-600 space-y-3">
                        <div>
                           <label class="block text-sm font-normal text-slate-700 dark:text-slate-200 mb-1"><?= t('label_command') ?></label>
                           <div class="flex gap-2">
                              <textarea id="form-command" rows="2" class="flex-1 w-full rounded-lg border-slate-300 dark:border-slate-600 border px-3 py-2 text-sm font-mono bg-white dark:bg-slate-700 text-slate-900 dark:text-slate-100 focus:ring-2 focus:ring-brand-500 outline-none resize-y min-h-[40px] max-h-[150px]" placeholder="<?= t('command_placeholder') ?? 'Выберите файл или введите команду' ?>"></textarea>
                           </div>
                           <button type="button" onclick="openFileBrowser(selectFile)" class="mt-4 text-sm text-brand-600 dark:text-brand-400 hover:text-brand-700 dark:hover:text-brand-300 font-normal flex items-center gap-1">
                           <i class="fa-regular fa-folder-open"></i> <?= t('btn_browse_files') ?>
                           </button>
                        </div>
                     </div>
                     <!-- Настройки логирования -->
                     <div class="bg-slate-50 dark:bg-slate-700 p-4 rounded-lg border border-slate-200 dark:border-slate-600 space-y-3">
                        <div class="flex items-center justify-between">
                           <label class="flex items-center gap-2 cursor-pointer select-none">
                           <input type="checkbox" id="enable-log" class="w-4 h-4 text-brand-600 rounded border-slate-300 dark:border-slate-600 focus:ring-brand-500 transition bg-white dark:bg-slate-700">
                           <span class="text-sm font-normal text-slate-700 dark:text-slate-200"><?= t('log_enable') ?></span>
                           </label>
                           <span class="text-xs text-slate-400 dark:text-slate-500 bg-slate-200 dark:bg-slate-600 px-2 py-0.5 rounded">filename.log <code>2>&1</code></span>
                        </div>
                        <div id="log-settings" class="hidden space-y-2 pt-2 border-t border-slate-200 dark:border-slate-600">
                           <div>
                              <label class="block text-xs font-normal text-slate-600 dark:text-slate-300 mb-1"><?= t('log_filename') ?></label>
                              <input type="text" id="log-filename" value="cron.log" class="w-full rounded-lg border-slate-300 dark:border-slate-600 border px-3 py-1.5 text-sm bg-white dark:bg-slate-700 text-slate-900 dark:text-slate-100 focus:ring-2 focus:ring-brand-500 outline-none" placeholder="">
                           </div>
                           <div>
                              <label class="block text-xs font-normal text-slate-600 dark:text-slate-300 mb-1"><?= t('log_fullpath') ?></label>
                              <input type="text" id="log-fullpath" readonly class="w-full rounded-lg bg-slate-100 dark:bg-slate-600 border-slate-200 dark:border-slate-600 border px-3 py-1.5 text-sm text-slate-500 dark:text-slate-400 cursor-not-allowed font-mono">
                           </div>
                        </div>
                        <div id="log-mode-group" class="hidden">
                           <div class="mt-3 p-3 bg-slate-50 dark:bg-slate-600 rounded-lg border border-slate-200 dark:border-slate-500">
                              <label class="block text-sm font-medium text-slate-700 dark:text-slate-200 mb-2"><?= t('log_mode') ?></label>
                              <div class="flex gap-4">
                                 <label class="flex items-center gap-2 cursor-pointer">
                                 <input type="radio" name="log_mode" value="append" checked class="w-4 h-4 text-brand-600 border-slate-300 dark:border-slate-600 focus:ring-brand-500 bg-white dark:bg-slate-700">
                                 <span class="text-sm text-slate-700 dark:text-slate-200"><?= t('log_append') ?></span>
                                 </label>
                                 <label class="flex items-center gap-2 cursor-pointer">
                                 <input type="radio" name="log_mode" value="overwrite" class="w-4 h-4 text-brand-600 border-slate-300 dark:border-slate-600 focus:ring-brand-500 bg-white dark:bg-slate-700">
                                 <span class="text-sm text-slate-700 dark:text-slate-200"><?= t('log_overwrite') ?></span>
                                 </label>
                              </div>
                           </div>
                           <p class="text-xs text-slate-400 dark:text-slate-500 mt-4"><?= t('log_hint') ?></p>
                        </div>
                     </div>
                     <div>
                        <label class="block text-sm font-normal text-slate-700 dark:text-slate-200 mb-1"><?= t('label_preset') ?></label>
                        <select id="cron-presets" class="w-full rounded-lg border-slate-300 dark:border-slate-600 border px-3 py-2 text-sm bg-white dark:bg-slate-700 text-slate-900 dark:text-slate-100 focus:ring-2 focus:ring-brand-500 outline-none cursor-pointer">
                           <option value=""><?= t('preset_custom') ?></option>
                           <option value="* * * * *"><?= t('preset_every_minute') ?></option>
                           <option value="*/5 * * * *"><?= t('preset_every_5min') ?></option>
                           <option value="*/10 * * * *"><?= t('preset_every_10min') ?></option>
                           <option value="*/15 * * * *"><?= t('preset_every_15min') ?></option>
                           <option value="*/30 * * * *"><?= t('preset_every_30min') ?></option>
                           <option value="0 * * * *"><?= t('preset_hourly_00') ?></option>
                           <option value="15 * * * *"><?= t('preset_hourly_15') ?></option>
                           <option value="0 */3 * * *"><?= t('preset_every_3h') ?></option>
                           <option value="0 23 * * *"><?= t('preset_daily_23') ?></option>
                           <option value="0 0 * * *"><?= t('preset_daily_00') ?></option>
                           <option value="0 4 * * *"><?= t('preset_daily_04') ?></option>
                           <option value="0 0 * * 0"><?= t('preset_weekly') ?></option>
                           <option value="0 0 1 * *"><?= t('preset_monthly') ?></option>
                        </select>
                     </div>
                     <div>
                        <label class="block text-sm font-normal text-slate-700 dark:text-slate-200 mb-1"><?= t('label_manual_schedule') ?></label>
                        <div class="grid grid-cols-5 gap-2">
                           <input type="text" id="sch-min" value="*" class="rounded-lg border-slate-300 dark:border-slate-600 border px-2 py-1.5 text-center text-sm bg-white dark:bg-slate-700 text-slate-900 dark:text-slate-100 focus:ring-2 focus:ring-brand-500 outline-none" placeholder="<?= t('schedule_min') ?>">
                           <input type="text" id="sch-hour" value="*" class="rounded-lg border-slate-300 dark:border-slate-600 border px-2 py-1.5 text-center text-sm bg-white dark:bg-slate-700 text-slate-900 dark:text-slate-100 focus:ring-2 focus:ring-brand-500 outline-none" placeholder="<?= t('schedule_hour') ?>">
                           <input type="text" id="sch-dom" value="*" class="rounded-lg border-slate-300 dark:border-slate-600 border px-2 py-1.5 text-center text-sm bg-white dark:bg-slate-700 text-slate-900 dark:text-slate-100 focus:ring-2 focus:ring-brand-500 outline-none" placeholder="<?= t('schedule_dom') ?>">
                           <input type="text" id="sch-mon" value="*" class="rounded-lg border-slate-300 dark:border-slate-600 border px-2 py-1.5 text-center text-sm bg-white dark:bg-slate-700 text-slate-900 dark:text-slate-100 focus:ring-2 focus:ring-brand-500 outline-none" placeholder="<?= t('schedule_mon') ?>">
                           <input type="text" id="sch-dow" value="*" class="rounded-lg border-slate-300 dark:border-slate-600 border px-2 py-1.5 text-center text-sm bg-white dark:bg-slate-700 text-slate-900 dark:text-slate-100 focus:ring-2 focus:ring-brand-500 outline-none" placeholder="<?= t('schedule_dow') ?>">
                        </div>
                        <p class="text-xs text-slate-400 dark:text-slate-500 mt-1"><?= t('schedule_examples') ?></p>
                     </div>
                     <div>
                        <label class="block text-sm font-normal text-slate-700 dark:text-slate-200 mb-1"><?= t('label_preview') ?></label>
                        <div id="preview-runs" class="bg-slate-50 dark:bg-slate-700 rounded-lg p-3 text-sm text-slate-600 dark:text-slate-300 min-h-[80px] border border-slate-200 dark:border-slate-600 space-y-1">
                           <div class="flex items-center justify-center py-2 text-slate-400 dark:text-slate-500 text-xs"><?= t('preview_placeholder') ?></div>
                        </div>
                     </div>
                  </form>
                  <div class="bg-slate-50 dark:bg-slate-700 px-4 py-3 sm:flex sm:flex-row-reverse sm:px-6 gap-2 border-t border-slate-200 dark:border-slate-600">
                     <button type="button" id="btn-save-task" class="w-full inline-flex justify-center items-center gap-2 rounded-lg bg-brand-600 px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-brand-700 sm:ml-3 sm:w-auto transition disabled:opacity-60">
                     <span id="btn-save-text"><?= t('btn_save') ?></span>
                     <span id="btn-save-loader" class="loader hidden"></span>
                     </button>
                     <button type="button" onclick="closeTaskModal()" class="mt-3 sm:mt-0 w-full inline-flex justify-center rounded-lg bg-white dark:bg-slate-700 px-3 py-2 text-sm font-semibold text-slate-700 dark:text-slate-200 shadow-sm ring-1 ring-inset ring-slate-300 dark:ring-slate-600 hover:bg-slate-50 dark:hover:bg-slate-600 sm:w-auto transition"><?= t('btn_cancel') ?></button>
                  </div>
               </div>
            </div>
         </div>
      </div>
      <!-- Модальное окно: Подтверждение удаления -->
      <div id="delete-modal" class="fixed inset-0 z-50 hidden">
         <div class="fixed inset-0 bg-slate-900/50 dark:bg-black/60 backdrop-blur-sm"></div>
         <div class="fixed inset-0 z-10 overflow-y-auto">
            <div class="flex min-h-full items-center justify-center p-4">
               <div class="relative bg-white dark:bg-slate-800 rounded-xl shadow-xl max-w-sm w-full p-6 text-center border border-slate-200 dark:border-slate-700">
                  <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-red-100 dark:bg-red-900/30 mb-4">
                     <i class="fa-solid fa-triangle-exclamation text-red-600 dark:text-red-400 text-xl"></i>
                  </div>
                  <h3 class="text-lg font-semibold text-slate-900 dark:text-slate-100 mb-2"><?= t('delete_confirm_single') ?></h3>
                  <p class="text-sm text-slate-500 dark:text-slate-400 mb-6"><?= t('delete_warning') ?></p>
                  <div class="flex gap-3 justify-center">
                     <button id="btn-confirm-delete" class="bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg transition flex items-center gap-2">
                     <span id="btn-del-text"><?= t('action_delete') ?></span>
                     <span id="btn-del-loader" class="loader hidden"></span>
                     </button>
                     <button onclick="closeDeleteModal()" class="bg-slate-100 dark:bg-slate-700 hover:bg-slate-200 dark:hover:bg-slate-600 text-slate-700 dark:text-slate-200 px-4 py-2 rounded-lg transition"><?= t('btn_cancel') ?></button>
                  </div>
               </div>
            </div>
         </div>
      </div>
      <!-- Контейнер для уведомлений -->
      <div id="toast-container" class="fixed top-4 right-4 z-50 space-y-2 pointer-events-none"></div>
      <!-- Модальное окно выбора файла -->
      <div id="file-browser-modal" class="fixed inset-0 z-50 hidden">
         <div class="fixed inset-0 bg-slate-900/50 dark:bg-black/60 backdrop-blur-sm" onclick="closeFileBrowser()"></div>
         <div class="fixed inset-0 z-10 overflow-y-auto">
            <div class="flex min-h-full items-center justify-center p-4">
               <div class="relative bg-white dark:bg-slate-800 rounded-xl shadow-xl max-w-2xl w-full border border-slate-200 dark:border-slate-700">
                  <div class="flex items-center justify-between px-6 py-4 border-b border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-700">
                     <h3 class="text-lg font-semibold text-slate-900 dark:text-slate-100">
                        <i class="fa-regular fa-folder-open text-brand-600 dark:text-brand-400 mr-2"></i>
                        <?= t('file_browser_title') ?>
                     </h3>
                     <button onclick="closeFileBrowser()" class="text-slate-400 dark:text-slate-500 hover:text-slate-600 dark:hover:text-slate-300">
                     <i class="fa-solid fa-xmark text-xl"></i>
                     </button>
                  </div>
                  <div class="px-6 py-3 bg-slate-50 dark:bg-slate-700 border-b border-slate-200 dark:border-slate-600">
                     <div class="flex items-center gap-2 text-sm">
                        <button onclick="navigateTo('')" class="text-brand-600 dark:text-brand-400 hover:text-brand-700 dark:hover:text-brand-300 font-medium flex items-center gap-1">
                        <i class="fa-solid fa-house"></i> <span id="browser-root"><?= t('file_browser_root') ?></span>
                        </button>
                        <span id="breadcrumb" class="text-slate-500 dark:text-slate-400"></span>
                     </div>
                  </div>
                  <div id="file-list" class="max-h-96 overflow-y-auto p-2">
                     <div class="flex justify-center py-8">
                        <span class="loader border-brand-200 border-t-brand-600"></span>
                     </div>
                  </div>
                  <div class="px-6 py-3 bg-slate-50 dark:bg-slate-700 border-t border-slate-200 dark:border-slate-600 text-xs text-slate-500 dark:text-slate-400 flex justify-between items-center">
                     <span><?= t('file_browser_footer') ?></span>
                     <span id="file-count">0 <?= t('items_count') ?></span>
                  </div>
               </div>
            </div>
         </div>
      </div>
      <!-- Модалка: Очистка всех заданий -->
      <div id="clear-all-modal" class="fixed inset-0 bg-slate-900/50 dark:bg-black/60 backdrop-blur-sm z-50 hidden flex items-center justify-center p-4">
         <div class="bg-white dark:bg-slate-800 rounded-xl shadow-xl w-full max-w-md p-6 transform transition-all scale-100 border border-slate-200 dark:border-slate-700">
            <div class="flex items-center gap-3 mb-4">
               <div class="bg-red-100 dark:bg-red-900/30 p-2.5 rounded-lg"><i class="fa-solid fa-triangle-exclamation text-red-600 dark:text-red-400 text-xl"></i></div>
               <h3 class="text-xl font-bold text-slate-900 dark:text-slate-100"><?= t('clear_title') ?></h3>
            </div>
            <p class="text-slate-600 dark:text-slate-300 mb-6"><?= t('clear_confirm') ?></p>
            <div class="flex gap-3 justify-end">
               <button onclick="closeModal('clear-all-modal')" class="px-4 py-2 rounded-lg border border-slate-300 dark:border-slate-600 text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700 transition font-medium"><?= t('btn_cancel') ?></button>
               <button id="btn-confirm-clear" class="px-4 py-2 rounded-lg bg-red-600 text-white hover:bg-red-700 transition flex items-center gap-2 font-medium">
               <i class="fa-solid fa-trash-can"></i> <?= t('clear_btn') ?>
               </button>
            </div>
         </div>
      </div>
      <!-- Модалка: Импорт заданий -->
      <div id="import-modal" class="fixed inset-0 bg-slate-900/50 dark:bg-black/60 backdrop-blur-sm z-50 hidden flex items-center justify-center p-4">
         <div class="bg-white dark:bg-slate-800 rounded-xl shadow-xl w-full max-w-md p-6 border border-slate-200 dark:border-slate-700">
            <div class="flex items-center gap-3 mb-4">
               <div class="bg-brand-100 dark:bg-brand-900/30 p-2.5 rounded-lg"><i class="fa-solid fa-file-import text-brand-600 dark:text-brand-400 text-xl"></i></div>
               <h3 class="text-xl font-bold text-slate-900 dark:text-slate-100"><?= t('import_title') ?></h3>
            </div>
            <p class="text-slate-600 dark:text-slate-300 mb-4"><?= t('import_confirm') ?></p>
            <div class="flex items-start gap-3 mb-6 bg-slate-50 dark:bg-slate-700 p-3 rounded-lg border border-slate-200 dark:border-slate-600">
               <input type="checkbox" id="import-replace" class="mt-1 w-4 h-4 text-brand-600 rounded border-slate-300 dark:border-slate-600 focus:ring-brand-500 bg-white dark:bg-slate-700">
               <label for="import-replace" class="text-sm text-slate-700 dark:text-slate-200 cursor-pointer leading-snug">
               <span class="font-medium"><?= t('import_replace_label') ?></span><br>
               <span class="text-slate-500 dark:text-slate-400"><?= t('import_replace_hint') ?></span>
               </label>
            </div>
            <div class="flex gap-3 justify-end">
               <button onclick="closeModal('import-modal')" class="px-4 py-2 rounded-lg border border-slate-300 dark:border-slate-600 text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700 transition font-medium"><?= t('btn_cancel') ?></button>
               <button id="btn-confirm-import" class="px-4 py-2 rounded-lg bg-brand-600 text-white hover:bg-brand-700 transition flex items-center gap-2 font-medium">
               <i class="fa-solid fa-check"></i> <?= t('import_btn') ?>
               </button>
            </div>
         </div>
      </div>
      <!-- Адаптивная панель массовых действий -->
      <div id="bulk-actions-bar" class="fixed bottom-3 left-2 right-2 sm:left-1/2 sm:right-auto sm:-translate-x-1/2 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl shadow-xl px-3 py-2.5 flex flex-col sm:flex-row items-center justify-center gap-2 sm:gap-3 hidden z-50 transition-all max-w-[96vw] sm:max-w-2xl">
         <div class="w-full sm:w-auto text-center mb-1 sm:mb-0 sm:mr-2">
            <span class="text-sm text-slate-600 dark:text-slate-300 font-medium"><?= t('selected_count') ?> <span id="selected-count" class="text-brand-600 dark:text-brand-400 font-bold">0</span></span>
            <div class="h-px bg-slate-200 dark:bg-slate-700 w-full mt-1 sm:hidden"></div>
         </div>
         <div class="flex flex-wrap items-center justify-center gap-2 w-full sm:w-auto">
            <button onclick="bulkAction('enable')" class="text-green-600 dark:text-green-400 hover:bg-green-50 dark:hover:bg-green-900/20 px-2.5 py-1.5 rounded-lg text-sm font-medium transition flex items-center justify-center gap-1.5" title="<?= t('bulk_enable') ?>">
            <i class="fa-solid fa-check"></i> <span class="hidden sm:inline"><?= t('bulk_enable') ?></span>
            </button>
            <button onclick="bulkAction('disable')" class="text-orange-600 dark:text-orange-400 hover:bg-orange-50 dark:hover:bg-orange-900/20 px-2.5 py-1.5 rounded-lg text-sm font-medium transition flex items-center justify-center gap-1.5" title="<?= t('bulk_disable') ?>">
            <i class="fa-solid fa-ban"></i> <span class="hidden sm:inline"><?= t('bulk_disable') ?></span>
            </button>
            <button onclick="bulkAction('delete')" class="text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-900/20 px-2.5 py-1.5 rounded-lg text-sm font-medium transition flex items-center justify-center gap-1.5" title="<?= t('bulk_delete') ?>">
            <i class="fa-solid fa-trash"></i> <span class="hidden sm:inline"><?= t('bulk_delete') ?></span>
            </button>
            <button onclick="bulkExport()" class="text-blue-600 dark:text-blue-400 hover:bg-blue-50 dark:hover:bg-blue-900/20 px-2.5 py-1.5 rounded-lg text-sm font-medium transition flex items-center justify-center gap-1.5" title="<?= t('bulk_export') ?>">
            <i class="fa-solid fa-file-export"></i> <span class="hidden sm:inline"><?= t('bulk_export') ?></span>
            </button>
            <button onclick="clearSelection()" class="text-slate-400 dark:text-slate-500 hover:text-slate-600 dark:hover:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-700 px-2.5 py-1.5 rounded-lg transition flex items-center justify-center gap-1.5" title="<?= t('bulk_clear_selection') ?>">
            <i class="fa-solid fa-xmark"></i>
            </button>
         </div>
      </div>
   </body>
   <?php endif; ?>
</html>
<?php
// Получаем путь к текущей директории без имени файла
$parent_dir = dirname($_SERVER['SCRIPT_NAME']);

if ($parent_dir === DIRECTORY_SEPARATOR || $parent_dir === '/') {
    $target_path = '/';
} else {
    $target_path = rtrim($parent_dir, '/\\') . '/';
}

// Блокировка повторного запуска
if (file_exists(__DIR__ . '/config.php')) {
    header('Location: ' . $target_path);
    exit;
}

session_start();

// Загрузка языков
$allowedLangs = ['ru', 'en'];
$currentLang = 'ru';

if (isset($_GET['lang']) && in_array($_GET['lang'], $allowedLangs, true)) {
    $currentLang = $_GET['lang'];
    $_SESSION['lang'] = $currentLang;
} elseif (isset($_SESSION['lang']) && in_array($_SESSION['lang'], $allowedLangs, true)) {
    $currentLang = $_SESSION['lang'];
}

$langFile = __DIR__ . "/lang/{$currentLang}.php";
if (!file_exists($langFile)) {
    $currentLang = 'ru';
    $langFile = __DIR__ . "/lang/ru.php";
}
$LANG = require $langFile;

// Функция перевода
function t($key, $params = []) {
    global $LANG;
    $text = $LANG[$key] ?? $key;
    if (!empty($params)) {
        $text = vsprintf($text, $params);
    }
    //return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
	return $text;
}

// === Тест подключения к crontab ===
function testCrontabAccess() {
    $status = ['success' => false, 'message' => '', 'details' => ''];
    
    exec('command -v crontab 2>/dev/null', $out, $ret);
    if ($ret !== 0) {
        return ['success' => false, 'message' => t('install_cron_not_found'), 'details' => t('install_cron_install_hint')];
    }
    
    $output = [];
    exec('crontab -l 2>&1', $output, $ret);
    $result = implode("\n", $output);
    
    if ($ret !== 0) {
        if (stripos($result, 'permission') !== false || stripos($result, 'not allowed') !== false) {
            return ['success' => false, 'message' => t('install_cron_permission'), 'details' => t('install_cron_permission_hint')];
        }
        return ['success' => false, 'message' => t('install_cron_error'), 'details' => htmlspecialchars($result)];
    }
    
    $status['success'] = true;
    $status['message'] = stripos($result, 'no crontab') !== false 
        ? t('install_cron_empty') 
        : t('install_cron_found', [count(array_filter($output, fn($l) => trim($l) !== '' && $l[0] !== '#'))]);
    return $status;
}

$cronTest = testCrontabAccess();

// === Обработка формы ===
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$cronTest['success']) {
        $error = t('install_error_crontab', [$cronTest['message']]);
    } else {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        $hashPass = isset($_POST['hash_password']);
        $searchEnabled = isset($_POST['search_job']);
        $searchThreshold = max(0, (int)($_POST['search_job_count'] ?? 0));

        if ($username === '' || $password === '') {
            $error = t('install_error_fields');
        } else {
            $config = [
                'username'         => $username,
                'session_lifetime' => 7200,
                'list_dir'         => '/var/www/',
                'api_url'          => 'inc/cron_api.php',
                'search_job'       => $searchEnabled,
                'search_job_count' => $searchThreshold,
            ];
            $config[$hashPass ? 'password_hash' : 'password'] = $hashPass 
                ? password_hash($password, PASSWORD_DEFAULT) 
                : $password;

            $configContent = "<?php\nreturn " . var_export($config, true) . ";\n";
            if (@file_put_contents(__DIR__ . '/config.php', $configContent, LOCK_EX)) {
                rename(__DIR__ . '/install.php', __DIR__ . '/install.lock');
                header('Location: ' . $target_path);
                exit;
            } else {
                $error = t('install_error_config');
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="<?= $currentLang ?>">
   <head>
      <meta charset="UTF-8">
      <meta name="viewport" content="width=device-width, initial-scale=1.0">
      <title><?= t('install_title') ?></title>
      <script src="https://cdn.tailwindcss.com"></script>
	  <script src="js/tailwind.js" defer></script>
      <script>
         document.addEventListener('DOMContentLoaded', () => {
             const saved = localStorage.getItem('theme') || 'light';
             if (saved === 'dark') document.documentElement.classList.add('dark');
         });
         function toggleTheme() {
             const isDark = document.documentElement.classList.toggle('dark');
             localStorage.setItem('theme', isDark ? 'dark' : 'light');
         }
      </script>
      <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
      <!-- СТИЛИ ДЛЯ ПЕРЕКЛЮЧЕНИЯ ИКОНОК ТЕМЫ -->
      <style>
         .theme-icon-moon { display: block; }
         .theme-icon-sun { display: none; }
         .dark .theme-icon-moon { display: none !important; }
         .dark .theme-icon-sun { display: block !important; }
         /* Плавные переходы */
         html { transition: background-color 0.2s ease, color 0.2s ease; }
         * { transition: background-color 0.2s ease, border-color 0.2s ease, color 0.2s ease; }
      </style>
   </head>
   <body class="bg-slate-50 dark:bg-slate-900 min-h-screen flex items-center justify-center p-4 transition-colors">
      <!-- Группа управления -->
      <div class="fixed top-4 right-4 flex items-center gap-3 z-50">
         <select onchange="if(this.value){const b=window.location.href.split('?')[0];window.location.href=b+'?lang='+this.value;}" 
            class="h-10 bg-white/90 dark:bg-slate-800/90 border border-slate-200 dark:border-slate-700 text-slate-800 dark:text-slate-200 rounded-xl px-3 pr-4 text-sm cursor-pointer shadow-lg focus:ring-2 focus:ring-brand-500 outline-none appearance-none">
            <option value="ru" <?= $currentLang==='ru'?'selected':'' ?>>🇷🇺 Русский</option>
            <option value="en" <?= $currentLang==='en'?'selected':'' ?>>🇺🇸 English</option>
         </select>
         <button onclick="toggleTheme()" class="h-10 w-10 flex items-center justify-center bg-white/90 dark:bg-slate-800/90 border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 rounded-xl hover:bg-slate-50 dark:hover:bg-slate-700 transition shadow-lg backdrop-blur-sm" title="<?= t('theme_toggle') ?>">
         <i class="fa-solid fa-moon theme-icon-moon text-lg"></i>
         <i class="fa-solid fa-sun theme-icon-sun text-lg"></i>
         </button>
      </div>
      <div class="bg-white dark:bg-slate-800 rounded-xl shadow-lg p-8 w-full max-w-md border border-slate-200 dark:border-slate-700">
         <div class="text-center mb-6">
            <div class="bg-brand-100 dark:bg-brand-900/30 w-14 h-14 rounded-full flex items-center justify-center mx-auto mb-3">
               <i class="fa-solid fa-wrench text-brand-600 dark:text-brand-400 text-2xl"></i>
            </div>
            <h1 class="text-2xl font-bold text-slate-900 dark:text-slate-100"><?= t('install_title') ?></h1>
            <p class="text-slate-500 dark:text-slate-400 text-sm mt-1"><?= t('install_subtitle') ?></p>
         </div>
         <!-- Статус Crontab -->
         <div class="mb-5 p-3 rounded-lg border <?= $cronTest['success'] ? 'bg-green-50 dark:bg-green-900/20 border-green-200 dark:border-green-800' : 'bg-red-50 dark:bg-red-900/20 border-red-200 dark:border-red-800' ?>">
            <div class="flex items-start gap-3">
               <div class="mt-0.5">
                  <?= $cronTest['success'] 
                     ? '<i class="fa-solid fa-circle-check text-green-600 dark:text-green-400 text-lg"></i>' 
                     : '<i class="fa-solid fa-circle-xmark text-red-600 dark:text-red-400 text-lg"></i>' ?>
               </div>
               <div>
                  <p class="font-medium text-sm <?= $cronTest['success'] ? 'text-green-800 dark:text-green-300' : 'text-red-800 dark:text-red-300' ?>">
                     <?= t('install_cron_check') ?>: <?= $cronTest['success'] ? t('install_success') : t('install_error') ?>
                  </p>
                  <p class="text-xs mt-1 <?= $cronTest['success'] ? 'text-green-700 dark:text-green-400' : 'text-red-700 dark:text-red-400' ?>">
                     <?= $cronTest['message'] ?>
                  </p>
                  <?php if ($cronTest['details']): ?>
                  <div class="mt-2 text-xs text-slate-600 dark:text-slate-300 bg-white/60 dark:bg-slate-700/60 p-2 rounded border border-slate-200 dark:border-slate-600">
                     <?= $cronTest['details'] ?>
                  </div>
                  <?php endif; ?>
               </div>
            </div>
         </div>
         <?php if ($error): ?>
         <div class="bg-red-50 dark:bg-red-900/20 border-l-4 border-red-500 text-red-700 dark:text-red-300 p-3 mb-4 text-sm rounded"><?= $error ?></div>
         <?php endif; ?>
         <form method="POST" class="space-y-4" <?= !$cronTest['success'] ? 'onsubmit="return false;" style="pointer-events:none;opacity:0.6"' : '' ?>>
            <div>
               <label class="block text-sm font-medium text-slate-700 dark:text-slate-200 mb-1"><?= t('install_label_login') ?></label>
               <input type="text" name="username" required value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" 
                  class="w-full rounded-lg border-slate-300 dark:border-slate-600 border px-3 py-2 bg-white dark:bg-slate-700 text-slate-900 dark:text-slate-100 focus:ring-2 focus:ring-brand-500 outline-none">
            </div>
            <div>
               <label class="block text-sm font-medium text-slate-700 dark:text-slate-200 mb-1"><?= t('install_label_password') ?></label>
               <input type="password" name="password" required 
                  class="w-full rounded-lg border-slate-300 dark:border-slate-600 border px-3 py-2 bg-white dark:bg-slate-700 text-slate-900 dark:text-slate-100 focus:ring-2 focus:ring-brand-500 outline-none">
            </div>
            <div class="flex items-center gap-2">
               <input type="checkbox" name="hash_password" id="hash_pass" checked 
                  class="w-4 h-4 text-brand-600 rounded border-slate-300 dark:border-slate-600 focus:ring-brand-500 bg-white dark:bg-slate-700">
               <label for="hash_pass" class="text-sm text-slate-700 dark:text-slate-200 cursor-pointer"><?= t('install_label_hash') ?></label>
            </div>
            <hr class="border-slate-200 dark:border-slate-700 my-4">
            <p class="text-sm font-medium text-slate-700 dark:text-slate-200"><?= t('install_search_settings') ?></p>
            <div class="flex items-center gap-2 mb-2">
               <input type="checkbox" name="search_job" id="search_job" checked 
                  class="w-4 h-4 text-brand-600 rounded border-slate-300 dark:border-slate-600 focus:ring-brand-500 bg-white dark:bg-slate-700">
               <label for="search_job" class="text-sm text-slate-700 dark:text-slate-200 cursor-pointer"><?= t('install_label_search_enable') ?></label>
            </div>
            <div>
               <label class="block text-xs text-slate-500 dark:text-slate-400 mb-1"><?= t('install_label_search_threshold') ?></label>
               <input type="number" name="search_job_count" min="0" value="0" 
                  class="w-full rounded-lg border-slate-300 dark:border-slate-600 border px-3 py-2 bg-white dark:bg-slate-700 text-slate-900 dark:text-slate-100 focus:ring-2 focus:ring-brand-500 outline-none text-sm">
            </div>
            <button type="submit" class="w-full bg-brand-600 hover:bg-brand-700 text-white font-medium py-2.5 rounded-lg transition mt-4 flex items-center justify-center gap-2">
            <i class="fa-solid fa-check"></i> <?= t('install_btn_finish') ?>
            </button>
         </form>
         <div class="mt-4 text-center text-xs text-slate-400 dark:text-slate-500 bg-slate-50 dark:bg-slate-700/50 p-2 rounded border border-slate-200 dark:border-slate-600">
            <i class="fa-solid fa-shield-halved mr-1"></i> <?= t('install_hint_lock') ?><br>
            <span class="text-red-500 dark:text-red-400 font-medium"><?= t('install_hint_delete') ?></span>
         </div>
      </div>
   </body>
</html>
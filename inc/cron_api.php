<?php
$config = require dirname(__DIR__) . '/config.php';

session_start(['read_and_close' => true]);

// Разрешаем JSON и CORS (настройте под свой домен в продакшене)
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Быстрая проверка авторизации для API
if (empty($_SESSION['logged_in'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Требуется авторизация']);
    exit;
}

require_once __DIR__ . '/CrontabManager.php';

// Читаем сырой JSON
$rawInput = file_get_contents('php://input');
$input = json_decode($rawInput, true);

if (!$input || !isset($input['action'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Неверный запрос. Ожидается JSON с полем "action".']);
    exit;
}

/**
 * Парсит cron-строку "* * * * *" в массив для CrontabManager
 */
function parseCronStringToArray(string $cron): array {
    $parts = preg_split('/\s+/', trim($cron), 5);
    if (count($parts) !== 5) {
        throw new InvalidArgumentException("Некорректное расписание: {$cron}");
    }
    return [
        'minutes'     => $parts[0],
        'hours'       => $parts[1],
        'dayOfMonth'  => $parts[2],
        'months'      => $parts[3],
        'dayOfWeek'   => $parts[4]
    ];
}

$cron = new CrontabManager();
$action = $input['action'];

try {
	switch ($action) 
	{
		case 'read':
			$data = $cron->readJobs();
			echo json_encode(['success' => true, 'data' => $data]);
		break;

		case 'add':
			if (!isset($input['schedule'], $input['command'])) {
				throw new InvalidArgumentException('Отсутствуют обязательные поля: schedule, command');
			}
			$id = $cron->addJob($input['schedule'], $input['command'], $input['comment'] ?? '', $input['id'] ?? null);
			echo json_encode(['success' => true, 'reload' => true, 'data' => ['id' => $id], 'message' => 'Задание добавлено']);
		break;
			
		case 'get':
			if (!isset($input['id'])) throw new InvalidArgumentException('Отсутствует ID задания');
			$job = $cron->getJobById($input['id']);
			if ($job === null) throw new InvalidArgumentException("Задание с ID {$input['id']} не найдено");
			echo json_encode(['success' => true, 'data' => $job]);
		break;

		case 'edit':
			if (!isset($input['id'])) throw new InvalidArgumentException('Отсутствует ID задания');
			$editData = [];
			if (isset($input['schedule'])) $editData['schedule'] = $input['schedule'];
			if (isset($input['command']))  $editData['command'] = $input['command'];
			if (isset($input['comment']))  $editData['comment'] = $input['comment'];
			$cron->editJob($input['id'], $editData);
			echo json_encode(['success' => true, 'reload' => true, 'message' => 'Задание обновлено']);
		break;

		case 'delete':
			if (!isset($input['id'])) throw new InvalidArgumentException('Отсутствует ID задания');
			$cron->deleteJob($input['id']);
			echo json_encode(['success' => true, 'reload' => true, 'message' => 'Задание удалено']);
		break;

		case 'enable': case 'disable':
			if (!isset($input['id'])) throw new InvalidArgumentException('Отсутствует ID задания');
			$action === 'enable' ? $cron->enableJob($input['id']) : $cron->disableJob($input['id']);
			echo json_encode(['success' => true, 'reload' => true, 'message' => $action === 'enable' ? 'Задание включено' : 'Задание отключено']);
		break;

		case 'run':
			if (!isset($input['id'])) throw new InvalidArgumentException('Отсутствует ID задания');
			$cron->runJobById($input['id'], $input['log_file'] ?? '/dev/null');
			echo json_encode(['success' => true, 'message' => 'Задание запущено в фоне']);
		break;

		case 'preview':
			if (!isset($input['schedule'])) throw new InvalidArgumentException('Отсутствует расписание');
			$runs = $cron->previewNextRuns($input['schedule'], $input['count'] ?? 5);
			echo json_encode(['success' => true, 'data' => $runs]);
		break;

		case 'next_runs':
			if (!isset($input['id'])) throw new InvalidArgumentException('Отсутствует ID задания');
			$runs = $cron->getNextRunsForJob($input['id'], $input['count'] ?? 5);
			echo json_encode(['success' => true, 'data' => $runs]);
		break;

		case 'clear':
			$cron->clearCrontab();
			echo json_encode(['success' => true, 'reload' => true, 'message' => 'Crontab полностью очищен']);
		break;

		case 'scan_files':
			$config = require dirname(__DIR__) . '/config.php';
			$baseDir = rtrim($config['list_dir'] ?? '/var/www', '/');
			
			// Получаем относительный путь из запроса
			$relDir = trim($input['dir'] ?? '', '/');
			// Защита от перехода на уровень выше
			$relDir = preg_replace('/\.\.+/', '', $relDir);
			
			$targetDir = $relDir ? rtrim($baseDir . '/' . $relDir, '/') : $baseDir;

			// Проверки
			if (!is_dir($targetDir)) throw new InvalidArgumentException("Папка не найдена");
			if (strpos(realpath($targetDir), realpath($baseDir)) !== 0) throw new InvalidArgumentException('Доступ запрещён');

			$files = [];
			$items = @scandir($targetDir);

			// Сортировка: папки сверху, файлы снизу
			usort($items, function($a, $b) use ($targetDir) {
				$aIsDir = is_dir("$targetDir/$a");
				$bIsDir = is_dir("$targetDir/$b");
				if ($aIsDir === $bIsDir) return strcasecmp($a, $b);
				return $aIsDir ? -1 : 1;
			});

			foreach ($items as $item) {
				if ($item === '.' || $item === '..') continue;
				$path = "$targetDir/$item";
				$isDir = is_dir($path);
				
				// Формируем чистый относительный путь
				$relative = ltrim(substr($path, strlen($baseDir)), '/');
				
				if (!$isDir) {
					$ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
					if (!in_array($ext, ['php','py','pl','sh','js','rb','log'])) continue;
					if (preg_match('/(config|\.env|\.htaccess|password|secret)/i', $item)) continue;
				}

				$files[] = [
					'name' => $item,
					'path' => $path,          // Абсолютный (для выбора файла)
					'relative' => $relative,  // Относительный (для навигации)
					'is_dir' => $isDir,
					'ext' => $isDir ? '' : $ext,
					'size' => $isDir ? 0 : filesize($path),
					'modified' => $isDir ? '' : date('Y-m-d H:i', filemtime($path))
				];
			}

			// Правильный расчёт родительской папки
			$parentDir = null;
			if ($relDir !== '') {
				$parts = explode('/', $relDir);
				array_pop($parts);
				$parentDir = implode('/', $parts);
			}

			echo json_encode([
				'success' => true,
				'data' => [
					'current_dir' => $targetDir,
					'relative_dir' => $relDir,
					'parent_dir' => $parentDir,
					'files' => $files,
					'root_dir' => $baseDir
				]
			]);
		break;
		
		case 'export':
			$jobs = $cron->readJobs();
			
			$exportData = [];
			foreach ($jobs as $job) {
				$cmd = $job['command'] ?? '';
				
				// Парсим лог и определяем режим
				$hasLog = preg_match('/^(.+?)\s*(>>?)\s*(\S+)\s*2>&1$/', $cmd, $logMatch);
				
				$cleanCmd = $hasLog ? trim($logMatch[1]) : $cmd;
				$logFile = $hasLog ? basename($logMatch[3]) : '';
				
				// 🔹 Определяем режим: > = overwrite, >> = append
				$logMode = 'append';
				if ($hasLog && isset($logMatch[2])) {
					$logMode = ($logMatch[2] === '>') ? 'overwrite' : 'append';
				}
				
				$exportData[] = [
					'id'          => $job['id'] ?? null,
					'enabled'     => (bool)($job['enabled'] ?? true),
					'schedule'    => $job['schedule'] ?? '* * * * *',
					'command'     => $cleanCmd,
					'log_enabled' => $hasLog,
					'log_file'    => $logFile,
					'log_mode'    => $logMode,  // 🔹 НОВОЕ ПОЛЕ
					'comment'     => $job['comment'] ?? ''
				];
			}
			
			header('Content-Type: application/json');
			header('Content-Disposition: attachment; filename="cron_backup_' . date('Y-m-d_H-i-s') . '.json"');
			echo json_encode(['success' => true, 'data' => $exportData, 'version' => '1.1'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
		exit;
		
		case 'import':
			$data = $input['data'] ?? [];
			$replace = $input['replace_all'] ?? false;
			
			if (!is_array($data)) throw new InvalidArgumentException('Некорректный формат файла');
			
			if ($replace) {
				$cron->clearCrontab();
			}
			
			$imported = 0;
			$errors = [];
			
			foreach ($data as $index => $job) {
				try {
					if (empty($job['schedule']) || empty($job['command'])) {
						$errors[] = "Задание #{$index}: пропущено (нет расписания или команды)";
						continue;
					}
					
					$schedule = trim($job['schedule']);
					$command = trim($job['command']);
					$comment = $job['comment'] ?? '';
					$enabled = $job['enabled'] ?? true;
					
					// Конвертируем строку расписания в массив
					$scheduleArray = parseCronStringToArray($schedule);
					
					// 🔹 Восстанавливаем лог с учётом режима
					if (!empty($job['log_enabled']) && !empty($job['log_file'])) {
						// Определяем директорию скрипта
						preg_match('/(\S+\.[a-zA-Z0-9]+)\s*$/', $command, $scriptMatch);
						$dir = $scriptMatch ? dirname($scriptMatch[1]) : '/tmp';
						$logPath = rtrim($dir, '/') . '/' . basename($job['log_file']);
						
						// 🔹 Выбираем оператор из сохранённого log_mode
						$redirectOp = ($job['log_mode'] ?? 'append') === 'overwrite' ? '>' : '>>';
						
						// Удаляем старый редирект если есть
						$command = preg_replace('/\s*[>]+\s*\S+\s*2>&1\s*$/', '', $command);
						
						// Добавляем новый с правильным оператором
						$command .= " {$redirectOp} {$logPath} 2>&1";
					}
					
					// Всегда создаём новое задание (игнорируем старый ID)
					$newId = $cron->addJob($scheduleArray, $command, $comment, null);
					
					// Восстанавливаем статус вкл/выкл
					if (!$enabled && $newId) {
						$cron->disableJob($newId);
					}
					
					$imported++;
				} catch (Exception $e) {
					$errors[] = "Задание #{$index}: " . $e->getMessage();
				}
			}
			
			echo json_encode([
				'success' => true,
				'message' => "Импортировано: {$imported} заданий",
				'errors'  => $errors
			]);
		break;
		
		case 'bulk_enable': case 'bulk_disable': case 'bulk_delete':
			$ids = $input['ids'] ?? [];
			if (!is_array($ids) || empty($ids)) {
				throw new InvalidArgumentException('Не выбраны задания');
			}

			$actionType = str_replace('bulk_', '', $action); // enable, disable, delete
			$successCount = 0;
			$errors = [];

			foreach ($ids as $id) {
				try {
					if ($actionType === 'enable') $cron->enableJob($id);
					elseif ($actionType === 'disable') $cron->disableJob($id);
					elseif ($actionType === 'delete') $cron->deleteJob($id);
					$successCount++;
				} catch (Exception $e) {
					$errors[] = "ID {$id}: " . $e->getMessage();
				}
			}

			$msg = "Успешно: {$successCount}";
			if ($errors) $msg .= ". Ошибки: " . implode('; ', array_slice($errors, 0, 3));
			
			echo json_encode(['success' => true, 'message' => $msg, 'errors' => $errors]);
		break;

		default:
		http_response_code(400);
		echo json_encode(['success' => false, 'message' => 'Неизвестное действие']);
    }
} catch (Throwable $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
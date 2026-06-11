<?php

declare(strict_types=1);

class CrontabManager
{
    private const ID_PREFIX = '#CRON_ID=';
    private const MAX_ITERATIONS = 525600; // 1 год в минутах (защита от бесконечного цикла)

    public function readJobs(): array
    {
        $parsed = $this->parseCrontab($this->getCrontabContent());
        $jobs = [];

        foreach ($parsed['jobs'] as $job) {
            $nextRun = $this->calculateNextRuns($job['schedule'], 1)[0] ?? null;
            $jobs[] = [
                'id'       => $job['id'],
				'enabled'  => $job['enabled'],
                'schedule' => $job['schedule'],
                'command'  => $job['command'],
                'comment'  => $job['comment'],
                'next_run' => $nextRun?->format('d.m.Y H:i:s'),
            ];
        }

        return $jobs;
    }
	
	 /**
     * Возвращает данные конкретного задания по ID.
     * Если задание не найдено — возвращает null.
     */
    public function getJobById(string $id): ?array
    {
        $parsed = $this->parseCrontab($this->getCrontabContent());
        
        foreach ($parsed['jobs'] as $job) {
            if ($job['id'] === $id) {
                $nextRun = $this->calculateNextRuns($job['schedule'], 1)[0] ?? null;
                return [
                    'id'       => $job['id'],
					'enabled'  => $job['enabled'],
                    'schedule' => $job['schedule'],
                    'command'  => $job['command'],
                    'comment'  => $job['comment'],
                    'next_run' => $nextRun?->format('Y-m-d H:i:s'),
                ];
            }
        }
        
        return null;
    }

    public function addJob(array $schedule, string $command, string $comment = '', ?string $id = null): string
    {
        $id = $id ?: bin2hex(random_bytes(3));
        $expression = $this->buildExpression($schedule);
        $this->validateExpression($expression);

        $parsed = $this->parseCrontab($this->getCrontabContent());
        $parsed['jobs'][] = [
            'id' => $id,
            'schedule' => $expression,
            'command' => trim($command),
            'comment' => trim($comment),
            'enabled' => true
        ];

        $this->saveCrontab($this->serializeCrontab($parsed));
        return $id;
    }

    public function editJob(string $id, array $data): bool
    {
        $parsed = $this->parseCrontab($this->getCrontabContent());
        $found = false;

        foreach ($parsed['jobs'] as &$job) {
            if ($job['id'] === $id) {
                if (isset($data['schedule'])) {
                    $job['schedule'] = $this->buildExpression($data['schedule']);
                    $this->validateExpression($job['schedule']);
                }
                if (isset($data['command'])) $job['command'] = trim($data['command']);
                if (isset($data['comment'])) $job['comment'] = trim($data['comment']);
                $found = true;
                break;
            }
        }
        unset($job);

        if (!$found) throw new InvalidArgumentException("Задание с ID {$id} не найдено.");
        $this->saveCrontab($this->serializeCrontab($parsed));
        return true;
    }

    public function deleteJob(string $id): bool
    {
        $parsed = $this->parseCrontab($this->getCrontabContent());
        $initialCount = count($parsed['jobs']);

        $parsed['jobs'] = array_values(array_filter($parsed['jobs'], fn($j) => $j['id'] !== $id));

        if (count($parsed['jobs']) === $initialCount) {
            throw new InvalidArgumentException("Задание с ID {$id} не найдено.");
        }

        $this->saveCrontab($this->serializeCrontab($parsed));
        return true;
    }

    public function enableJob(string $id): bool
    {
        return $this->toggleJobState($id, true);
    }

    public function disableJob(string $id): bool
    {
        return $this->toggleJobState($id, false);
    }

    public function previewNextRuns(array $schedule, int $count = 5): array
    {
        $expression = $this->buildExpression($schedule);
        $this->validateExpression($expression);
        return $this->formatDates($this->calculateNextRuns($expression, $count));
    }

    public function getNextRunsForJob(string $id, int $count = 5): array
    {
        $parsed = $this->parseCrontab($this->getCrontabContent());
        $job = null;

        foreach ($parsed['jobs'] as $j) {
            if ($j['id'] === $id) {
                $job = $j;
                break;
            }
        }

        if (!$job) throw new InvalidArgumentException("Задание с ID {$id} не найдено.");
        return $this->formatDates($this->calculateNextRuns($job['schedule'], $count));
    }
	
	/**
     * Полностью очищает crontab текущего пользователя.
     * ВНИМАНИЕ: Удаляет ВСЕ строки, включая сторонние задания и переменные окружения (PATH, SHELL и т.д.).
     */
    public function clearCrontab(): bool
    {
        $tmpFile = tempnam(sys_get_temp_dir(), 'cron_clear_');
        if ($tmpFile === false) {
            throw new RuntimeException('Не удалось создать временный файл.');
        }
        
        file_put_contents($tmpFile, '');
        exec('crontab ' . escapeshellarg($tmpFile) . ' 2>/dev/null', $output, $code);
        unlink($tmpFile);

        if ($code !== 0) {
            throw new RuntimeException('Ошибка при очистке crontab. Проверьте права пользователя.');
        }
        return true;
    }
	
	/**
     * Запускает задание по ID в фоне (асинхронно).
     * Не блокирует PHP-процесс и браузер. Работает через nohup + bash.
     * 
     * @param string $id         Уникальный ID задания
     * @param string $logFile    Куда перенаправить вывод (по умолчанию /dev/null)
     * @return bool              true если процесс успешно запущен в фоне
     */
    public function runJobById(string $id, string $logFile = '/dev/null'): bool
    {
        $parsed = $this->parseCrontab($this->getCrontabContent());
        $job = null;
        foreach ($parsed['jobs'] as $j) {
            if ($j['id'] === $id) { $job = $j; break; }
        }
        if (!$job) throw new InvalidArgumentException("Задание с ID {$id} не найдено.");
        
        $command = trim($job['command']);
        if ($command === '') throw new InvalidArgumentException("Команда задания пуста.");

        // Безопасный и гарантированно неблокирующий запуск:
        // nohup   → предотвращает остановку при закрытии соединения PHP
        // bash -c → корректно парсит пайпы, редиректы и спецсимволы из cron
        // </dev/null → закрывает stdin, чтобы PHP не ждал ввода
        // > ... 2>&1 & → фоновый режим + перенаправление вывода
        $execCmd = sprintf(
            'nohup /bin/bash -c %s > %s 2>&1 </dev/null &',
            escapeshellarg($command),
            escapeshellarg($logFile)
        );

        exec($execCmd, $output, $exitCode);
        // $exitCode === 0 означает успешный запуск bash-процесса в фоне
        return $exitCode === 0;
    }

    // ==========================================
    // Внутренние методы
    // ==========================================

    private function getCrontabContent(): string
    {
        exec('crontab -l 2>/dev/null', $output, $code);
        if ($code === 1) return '';
        if ($code !== 0) throw new RuntimeException('Ошибка чтения crontab. Проверьте права пользователя.');
        return implode("\n", $output);
    }

    private function saveCrontab(string $content): bool
    {
        $tmpFile = tempnam(sys_get_temp_dir(), 'cron_');
        if ($tmpFile === false) throw new RuntimeException('Не удалось создать временный файл.');

        file_put_contents($tmpFile, $content);
        exec('crontab ' . escapeshellarg($tmpFile) . ' 2>/dev/null', $output, $code);
        unlink($tmpFile);

        if ($code !== 0) throw new RuntimeException('Ошибка записи в crontab.');
        return true;
    }

    private function parseCrontab(string $content): array
    {
        $lines = explode("\n", $content);
        $jobs = [];
        $otherLines = [];

        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || strpos($trimmed, self::ID_PREFIX) === false) {
                $otherLines[] = $line;
                continue;
            }

            $pos = strpos($trimmed, self::ID_PREFIX);
            $prefix = trim(substr($trimmed, 0, $pos));
            $metaPart = trim(substr($trimmed, $pos + strlen(self::ID_PREFIX)));

            $enabled = true;
            if (str_starts_with($prefix, '#')) {
                $enabled = false;
                $prefix = trim(substr($prefix, 1));
            }

            $parts = preg_split('/\s+/', $prefix, 6);
            if (count($parts) < 6) {
                $otherLines[] = $line;
                continue;
            }

            $schedule = implode(' ', array_slice($parts, 0, 5));
            $command = trim($parts[5]);

            $metaParts = preg_split('/\s+/', $metaPart, 2);
            $id = $metaParts[0] ?? '';
            $comment = $metaParts[1] ?? '';

            $jobs[] = [
                'id' => $id,
                'schedule' => $schedule,
                'command' => $command,
                'comment' => $comment,
                'enabled' => $enabled
            ];
        }

        return ['jobs' => $jobs, 'otherLines' => $otherLines];
    }

    private function serializeCrontab(array $data): string
    {
        $lines = $data['otherLines'];
        
        // Убираем пустые строки в конце блока otherLines
        while (!empty($lines) && trim(end($lines)) === '') {
            array_pop($lines);
        }

        foreach ($data['jobs'] as $job) {
            $line = $job['schedule'] . ' ' . trim($job['command']);
            if (!$job['enabled']) {
                $line = '#' . $line;
            }
            $line .= ' ' . self::ID_PREFIX . $job['id'];
            if ($job['comment'] !== '') {
                $line .= ' ' . trim($job['comment']);
            }
            $lines[] = $line;
        }

        return implode("\n", $lines) . "\n";
    }

    private function buildExpression(array $schedule): string
    {
        $defaults = ['minutes' => '*', 'hours' => '*', 'dayOfMonth' => '*', 'months' => '*', 'dayOfWeek' => '*'];
        $merged = array_merge($defaults, $schedule);
        return trim(implode(' ', [
            $merged['minutes'],
            $merged['hours'],
            $merged['dayOfMonth'],
            $merged['months'],
            $merged['dayOfWeek']
        ]));
    }

    private function validateExpression(string $expr): void
    {
        $parts = array_map('trim', explode(' ', $expr));
        if (count($parts) !== 5) throw new InvalidArgumentException('Неверный формат расписания. Ожидается 5 полей.');
        
        $ranges = [[0,59], [0,23], [1,31], [1,12], [0,6]];
        foreach ($ranges as $i => [$min, $max]) {
            $vals = $this->expandField($parts[$i], $min, $max);
            if (empty($vals)) throw new InvalidArgumentException("Недопустимое значение в поле #".($i+1).": {$parts[$i]}");
        }
    }

    private function expandField(string $field, int $min, int $max): array
    {
        $field = trim($field);
        if ($field === '*') return range($min, $max);

        $result = [];
        foreach (explode(',', $field) as $part) {
            $step = 1;
            if (str_contains($part, '/')) {
                [$part, $step] = explode('/', $part, 2);
                $step = max(1, (int)$step);
            }
            $start = $min; $end = $max;
            if (str_contains($part, '-')) {
                [$start, $end] = explode('-', $part, 2);
            } elseif ($part !== '*') {
                $start = $end = (int)$part;
            }
            $start = (int)$start; $end = (int)$end;
            if ($start > $end || $start < $min || $end > $max) continue;

            for ($i = $start; $i <= $end; $i += $step) {
                if ($max === 6 && $i === 7) $i = 0;
                $result[] = $i;
            }
        }
        return array_values(array_unique($result));
    }

    private function calculateNextRuns(string $expression, int $count, ?DateTimeImmutable $from = null): array
    {
        $parts = array_map('trim', explode(' ', $expression));
        $ranges = [[0,59], [0,23], [1,31], [1,12], [0,6]];
        $valid = [];
        for ($i = 0; $i < 5; $i++) $valid[$i] = $this->expandField($parts[$i], $ranges[$i][0], $ranges[$i][1]);

        $runs = [];
        $current = $from ? clone $from : new DateTimeImmutable();
        $current = $current->setTime((int)$current->format('H'), (int)$current->format('i'), 0)->modify('+1 minute');

        $iterations = 0;
        while (count($runs) < $count && $iterations < self::MAX_ITERATIONS) {
            $m = (int)$current->format('i');
            $h = (int)$current->format('H');
            $dom = (int)$current->format('j');
            $mon = (int)$current->format('n');
            $dow = (int)$current->format('w');

            if (in_array($m, $valid[0]) && in_array($h, $valid[1]) &&
                in_array($dom, $valid[2]) && in_array($mon, $valid[3]) &&
                in_array($dow, $valid[4])) {
                $runs[] = clone $current;
            }
            $current = $current->modify('+1 minute');
            $iterations++;
        }
        return $runs;
    }

    private function formatDates(array $dates): array
    {
        return array_map(fn($d) => $d->format('d.m.Y H:i:s'), $dates);
    }

    private function toggleJobState(string $id, bool $enabled): bool
    {
        $parsed = $this->parseCrontab($this->getCrontabContent());
        $found = false;
        foreach ($parsed['jobs'] as &$job) {
            if ($job['id'] === $id) {
                if ($job['enabled'] === $enabled) return true;
                $job['enabled'] = $enabled;
                $found = true;
                break;
            }
        }
        unset($job);
        if (!$found) throw new InvalidArgumentException("Задание с ID {$id} не найдено.");
        $this->saveCrontab($this->serializeCrontab($parsed));
        return true;
    }
}
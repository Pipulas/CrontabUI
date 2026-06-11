<?php
// 🇷🇺 Русский язык
return [
    // === Глобальные ===
    'app_title' => 'Crontab UI',
    
    // === Авторизация ===
    'login' => 'Логин',
    'password' => 'Пароль',
    'btn_login' => 'Войти',
    'login_error' => 'Неверный логин или пароль',
    
    // === Шапка ===
    'btn_add_job' => 'Добавить задание',
    'btn_export' => 'Экспорт',
    'btn_import' => 'Импорт',
    'btn_clear_all' => 'Очистить',
    'btn_logout' => 'Выйти',
    'theme_dark' => 'Тёмная тема',
    'theme_light' => 'Светлая тема',
    
    // === Поиск ===
    'search_placeholder' => 'Поиск по описанию, команде или расписанию...',
    'search_not_found' => 'Ничего не найдено по запросу "%s"',
    
    // === Таблица ===
    'col_status' => 'Статус',
    'col_description' => 'Описание',
    'col_command' => 'Команда',
    'col_schedule' => 'Расписание',
    'col_next_run' => 'Следующий запуск',
    'col_actions' => 'Действия',
    'action_run' => 'Запустить',
    'action_edit' => 'Редактировать',
    'action_delete' => 'Удалить',
    'action_view_log' => 'Открыть лог',
    
    // === Пустое состояние ===
    'no_jobs' => 'Заданий пока нет. Нажмите "Добавить задание", чтобы создать первое.',
    'loading_jobs' => 'Загрузка заданий...',
    
    // === Модалка: Добавление/Редактирование ===
    'modal_new_job' => 'Новое задание',
    'modal_edit_job' => 'Редактирование задания',
    'label_description' => 'Описание',
    'label_interpreter' => 'Интерпретатор',
    'interpreter_auto' => 'Авто (по расширению файла)',
    'interpreter_php' => 'PHP (/usr/bin/php)',
    'interpreter_python' => 'Python (/usr/bin/python3)',
    'interpreter_perl' => 'Perl (/usr/bin/perl)',
    'interpreter_node' => 'Node.js (/usr/bin/node)',
    'interpreter_bash' => 'Bash (/bin/bash)',
    'interpreter_custom' => 'Свой путь...',
    'label_command' => 'Команда / Путь к файлу',
    'btn_browse_files' => 'Выбрать файл на сервере',
	'description_placeholder' => 'Например: Бэкап БД',
	'command_placeholder' => 'Выберите файл или введите команду',
    
    // === Настройки логирования ===
    'log_enable' => 'Записывать вывод в лог',
    'log_filename' => 'Имя файла лога',
    'log_fullpath' => 'Полный путь (авто)',
    'log_mode' => 'Режим записи',
    'log_append' => 'Добавлять',
    'log_overwrite' => 'Перезаписывать',
    'log_hint' => 'Лог будет сохранён в той же директории, что и скрипт.',
    
    // === Расписание ===
    'label_preset' => 'Быстрый выбор расписания:',
    'preset_custom' => 'Пользовательское (вручную)',
    'preset_every_minute' => 'Каждую минуту',
    'preset_every_5min' => 'Каждые 5 минут',
    'preset_every_10min' => 'Каждые 10 минут',
    'preset_every_15min' => 'Каждые 15 минут',
    'preset_every_30min' => 'Каждые 30 минут',
    'preset_hourly_00' => 'Раз в час (в 00 мин)',
    'preset_hourly_15' => 'Раз в час (в 15 мин)',
    'preset_every_3h' => 'Каждые 3 часа',
    'preset_daily_23' => 'Раз в день (в 23:00)',
    'preset_daily_00' => 'Раз в день (в 00:00)',
    'preset_daily_04' => 'Каждый день в 4:00',
    'preset_weekly' => 'Раз в неделю (Вск 00:00)',
    'preset_monthly' => 'Раз в месяц (1-е число 00:00)',
    
    'label_manual_schedule' => 'Ручная настройка (Cron Expression):',
    'schedule_min' => 'Мин',
    'schedule_hour' => 'Час',
    'schedule_dom' => 'День',
    'schedule_mon' => 'Мес',
    'schedule_dow' => 'Нед',
    'schedule_examples' => 'Примеры: *, */5, 1-5, 0,10,20',
    
    'label_preview' => 'Ближайшие 5 запусков:',
    'preview_placeholder' => 'Введите расписание для расчёта...',
    'preview_invalid' => 'Некорректное расписание',
    'preview_error' => 'Ошибка связи',
    
    // === Кнопки модалки ===
    'btn_save' => 'Сохранить',
    'btn_cancel' => 'Отмена',
    
    // === Удаление ===
    'delete_confirm_single' => 'Удалить задание?',
    'delete_confirm_multi' => 'Удалить выбранные задания? %d шт.',
    'delete_warning' => 'Это действие нельзя отменить. Задание будет полностью удалено из crontab.',
    
    // === Массовые действия ===
    'bulk_enable' => 'Включить',
    'bulk_disable' => 'Отключить',
    'bulk_delete' => 'Удалить',
    'bulk_export' => 'Экспорт',
    'bulk_clear_selection' => 'Снять выделение',
    'selected_count' => 'Выбрано:',
    
    // === Файловый браузер ===
    'file_browser_title' => 'Выбор файла',
    'file_browser_root' => 'Загрузка...',
    'file_browser_empty' => 'Папка пуста',
    'file_browser_up' => '.. (наверх)',
    'file_browser_footer' => 'Показаны только скрипты: PHP, Python, Shell, Perl, JS, Ruby',
    'file_selected' => 'Выбран файл: %s (%s)',
    
    // === Очистка всех заданий ===
    'clear_title' => 'Очистка всех заданий',
    'clear_confirm' => 'Вы действительно хотите удалить все задания из crontab? <br>Это действие нельзя отменить.',
    'clear_btn' => 'Удалить всё',
    
    // === Импорт ===
    'import_title' => 'Импорт заданий',
    'import_confirm' => 'Импорт добавит задания к существующим. Продолжить?',
    'import_replace_label' => 'Заменить все существующие задания',
    'import_replace_hint' => 'Текущий crontab будет полностью очищен перед импортом',
    'import_btn' => 'Импортировать',
    
    // === Уведомления (Toast) ===
    'toast_success' => 'Успешно',
    'toast_error' => 'Ошибка',
    'msg_job_saved' => 'Успешно сохранено',
    'msg_job_deleted' => 'Удалено',
    'msg_job_enabled' => 'Задание включено',
    'msg_job_disabled' => 'Задание отключено',
    'msg_job_run' => 'Задание запущено в фоне',
    'msg_export_success' => 'Бэкап успешно создан',
    'msg_export_error' => 'Ошибка экспорта: %s',
    'msg_import_error' => 'Ошибка импорта: %s',
    'msg_clear_success' => 'Все задания удалены',
    'msg_operation_success' => 'Операция выполнена',
    
    // === Ошибки валидации ===
    'error_command_required' => 'Поле "Команда" обязательно',
    'error_path_undefined' => 'Не удалось определить путь',
    'error_script_path' => 'Укажите путь к скрипту',
    'error_log_path' => 'Не удалось сформировать путь к логу',
    'error_load_job' => 'Ошибка загрузки задания: %s',
    'error_file_not_found' => 'Файл не найден',
    'error_connection' => 'Ошибка связи',
    
    // === Прочее ===
    'items_count' => '%d элемент(ов)',
    'file_size_b' => '%d B',
    'file_size_kb' => '%.1f KB',
    'file_size_mb' => '%.1f MB',
	
	// === Установка (install.php) ===
	'install_title' => 'Установка',
	'install_subtitle' => 'Первоначальная настройка системы',
	'install_cron_check' => 'Проверка Crontab',
	'install_success' => 'Успешно',
	'install_error' => 'Ошибка',
	'install_cron_not_found' => 'Команда crontab не найдена',
	'install_cron_install_hint' => 'Установите пакет cron: sudo apt install cron (Debian/Ubuntu) или sudo yum install cronie (CentOS/RHEL)',
	'install_cron_permission' => 'Нет прав на чтение crontab',
	'install_cron_permission_hint' => 'Добавьте веб-пользователя в группу crontab:<br><code>sudo usermod -aG crontab www-data</code><br>Или настройте sudoers для NOPASSWD доступа к /usr/bin/crontab',
	'install_cron_error' => 'Ошибка crontab',
	'install_cron_empty' => 'Crontab пуст (это нормально)',
	'install_cron_found' => 'Crontab доступен, найдено заданий: %d',
	'install_error_crontab' => '❌ Установка невозможна: %s. Исправьте права и попробуйте снова.',
	'install_error_fields' => 'Логин и пароль обязательны для заполнения.',
	'install_error_config' => 'Не удалось создать config.php. Проверьте права на запись в папку.',
	'install_label_login' => 'Логин администратора',
	'install_label_password' => 'Пароль',
	'install_label_hash' => 'Хешировать пароль (рекомендуется)',
	'install_search_settings' => 'Настройки поиска',
	'install_label_search_enable' => 'Включить строку поиска',
	'install_label_search_threshold' => 'Показывать поиск если заданий >= (0 = всегда)',
	'install_btn_finish' => 'Сохранить и завершить',
	'install_hint_lock' => 'После установки файл будет переименован в <code>install.lock</code>',
	'install_hint_delete' => 'После настройки удалите этот файл!',
	'theme_toggle' => 'Переключить тему',
];
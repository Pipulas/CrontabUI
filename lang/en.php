<?php
// 🇬🇧 English
return [
    // === Global ===
    'app_title' => 'Crontab UI',
    
    // === Auth ===
    'login' => 'Login',
    'password' => 'Password',
    'btn_login' => 'Sign In',
    'login_error' => 'Invalid login or password',
    
    // === Header ===
    'btn_add_job' => 'Add Job',
    'btn_export' => 'Export',
    'btn_import' => 'Import',
    'btn_clear_all' => 'Clear All',
    'btn_logout' => 'Logout',
    'theme_dark' => 'Dark Theme',
    'theme_light' => 'Light Theme',
    
    // === Search ===
    'search_placeholder' => 'Search by description, command or schedule...',
    'search_not_found' => 'Nothing found for "%s"',
    
    // === Table ===
    'col_status' => 'Status',
    'col_description' => 'Description',
    'col_command' => 'Command',
    'col_schedule' => 'Schedule',
    'col_next_run' => 'Next Run',
    'col_actions' => 'Actions',
    'action_run' => 'Run',
    'action_edit' => 'Edit',
    'action_delete' => 'Delete',
    'action_view_log' => 'View Log',
    
    // === Empty State ===
    'no_jobs' => 'No jobs yet. Click "Add Job" to create your first one.',
    'loading_jobs' => 'Loading jobs...',
    
    // === Modal: Add/Edit ===
    'modal_new_job' => 'New Job',
    'modal_edit_job' => 'Edit Job',
    'label_description' => 'Description',
    'label_interpreter' => 'Interpreter',
    'interpreter_auto' => 'Auto (by file extension)',
    'interpreter_php' => 'PHP (/usr/bin/php)',
    'interpreter_python' => 'Python (/usr/bin/python3)',
    'interpreter_perl' => 'Perl (/usr/bin/perl)',
    'interpreter_node' => 'Node.js (/usr/bin/node)',
    'interpreter_bash' => 'Bash (/bin/bash)',
    'interpreter_custom' => 'Custom path...',
    'label_command' => 'Command / File Path',
    'btn_browse_files' => 'Browse server files',
	'description_placeholder' => 'Example: Database backup',
	'command_placeholder' => 'Select the file or enter the command',
    
    // === Logging Settings ===
    'log_enable' => 'Write output to log',
    'log_filename' => 'Log filename',
    'log_fullpath' => 'Full path (auto)',
    'log_mode' => 'Write mode',
    'log_append' => 'Append',
    'log_overwrite' => 'Overwrite',
    'log_hint' => 'Log will be saved in the same directory as the script.',
    
    // === Schedule ===
    'label_preset' => 'Quick schedule preset:',
    'preset_custom' => 'Custom (manual)',
    'preset_every_minute' => 'Every minute',
    'preset_every_5min' => 'Every 5 minutes',
    'preset_every_10min' => 'Every 10 minutes',
    'preset_every_15min' => 'Every 15 minutes',
    'preset_every_30min' => 'Every 30 minutes',
    'preset_hourly_00' => 'Hourly (at :00)',
    'preset_hourly_15' => 'Hourly (at :15)',
    'preset_every_3h' => 'Every 3 hours',
    'preset_daily_23' => 'Daily at 23:00',
    'preset_daily_00' => 'Daily at 00:00',
    'preset_daily_04' => 'Daily at 04:00',
    'preset_weekly' => 'Weekly (Sun 00:00)',
    'preset_monthly' => 'Monthly (1st at 00:00)',
    
    'label_manual_schedule' => 'Manual schedule (Cron Expression):',
    'schedule_min' => 'Min',
    'schedule_hour' => 'Hour',
    'schedule_dom' => 'Day',
    'schedule_mon' => 'Month',
    'schedule_dow' => 'DOW',
    'schedule_examples' => 'Examples: *, */5, 1-5, 0,10,20',
    
    'label_preview' => 'Next 5 runs:',
    'preview_placeholder' => 'Enter schedule to calculate...',
    'preview_invalid' => 'Invalid schedule',
    'preview_error' => 'Connection error',
    
    // === Modal Buttons ===
    'btn_save' => 'Save',
    'btn_cancel' => 'Cancel',
    
    // === Delete ===
    'delete_confirm_single' => 'Delete job?',
    'delete_confirm_multi' => 'Delete selected jobs? %d items.',
    'delete_warning' => 'This action cannot be undone. The job will be permanently removed from crontab.',
    
    // === Bulk Actions ===
    'bulk_enable' => 'Enable',
    'bulk_disable' => 'Disable',
    'bulk_delete' => 'Delete',
    'bulk_export' => 'Export',
    'bulk_clear_selection' => 'Clear',
    'selected_count' => 'Selected:',
    
    // === File Browser ===
    'file_browser_title' => 'Select File',
    'file_browser_root' => 'Loading...',
    'file_browser_empty' => 'Folder is empty',
    'file_browser_up' => '.. (up)',
    'file_browser_footer' => 'Showing only scripts: PHP, Python, Shell, Perl, JS, Ruby',
    'file_selected' => 'Selected: %s (%s)',
    
    // === Clear All ===
    'clear_title' => 'Clear All Jobs',
    'clear_confirm' => 'Are you sure you want to delete all jobs from crontab? <br>This action cannot be undone.',
    'clear_btn' => 'Delete All',
    
    // === Import ===
    'import_title' => 'Import Jobs',
    'import_confirm' => 'Import will add jobs to existing ones. Continue?',
    'import_replace_label' => 'Replace all existing jobs',
    'import_replace_hint' => 'Current crontab will be completely cleared before import',
    'import_btn' => 'Import',
    
    // === Toast Notifications ===
    'toast_success' => 'Success',
    'toast_error' => 'Error',
    'msg_job_saved' => 'Successfully saved',
    'msg_job_deleted' => 'Deleted',
    'msg_job_enabled' => 'Job enabled',
    'msg_job_disabled' => 'Job disabled',
    'msg_job_run' => 'Job started in background',
    'msg_export_success' => 'Backup created successfully',
    'msg_export_error' => 'Export error: %s',
    'msg_import_error' => 'Import error: %s',
    'msg_clear_success' => 'All jobs deleted',
    'msg_operation_success' => 'Operation completed',
    
    // === Validation Errors ===
    'error_command_required' => 'Command field is required',
    'error_path_undefined' => 'Could not determine path',
    'error_script_path' => 'Specify script path',
    'error_log_path' => 'Could not form log path',
    'error_load_job' => 'Error loading job: %s',
    'error_file_not_found' => 'File not found',
    'error_connection' => 'Connection error',
    
    // === Misc ===
    'items_count' => '%d item(s)',
    'file_size_b' => '%d B',
    'file_size_kb' => '%.1f KB',
    'file_size_mb' => '%.1f MB',
	
	// === Installation (install.php) ===
	'install_title' => 'Installation',
	'install_subtitle' => 'Initial system setup',
	'install_cron_check' => 'Crontab Check',
	'install_success' => 'Success',
	'install_error' => 'Error',
	'install_cron_not_found' => 'Crontab command not found',
	'install_cron_install_hint' => 'Install the cron package: sudo apt install cron (Debian/Ubuntu) or sudo yum install cronie (CentOS/RHEL)',
	'install_cron_permission' => 'No permission to read crontab',
	'install_cron_permission_hint' => 'Add the web user to the crontab group:<br><code>sudo usermod -aG crontab www-data</code><br>Or configure sudoers for NOPASSWD access to /usr/bin/crontab',
	'install_cron_error' => 'Crontab error',
	'install_cron_empty' => 'Crontab is empty (this is normal)',
	'install_cron_found' => 'Crontab available, jobs found: %d',
	'install_error_crontab' => '❌ Installation impossible: %s. Fix permissions and try again.',
	'install_error_fields' => 'Login and password are required.',
	'install_error_config' => 'Failed to create config.php. Check write permissions for the folder.',
	'install_label_login' => 'Administrator Login',
	'install_label_password' => 'Password',
	'install_label_hash' => 'Hash password (recommended)',
	'install_search_settings' => 'Search Settings',
	'install_label_search_enable' => 'Enable search bar',
	'install_label_search_threshold' => 'Show search if jobs >= (0 = always)',
	'install_btn_finish' => 'Save and Finish',
	'install_hint_lock' => 'After installation the file will be renamed to <code>install.lock</code>',
	'install_hint_delete' => 'Delete this file after setup!',
	'theme_toggle' => 'Toggle Theme',
];
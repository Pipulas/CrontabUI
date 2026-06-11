// ==========================================
// 📦 Crontab Manager UI - Main Application Script
// ==========================================
// ⚠️ ВАЖНО: Перед подключением этого файла в index.php должны быть объявлены:
// const API_URL = '...';
// const CSRF_TOKEN = '...';
// const DIR_URL = '...';
// const SEARCH_CONFIG = { enabled: true, threshold: 20 };

// 🌙 Инициализация темы при загрузке
document.addEventListener('DOMContentLoaded', () => {
    const savedTheme = localStorage.getItem('theme') || 'light';
    if (savedTheme === 'dark') {
        document.documentElement.classList.add('dark');
    }
});

// 🌙 Переключение темы
function toggleTheme() {
    const isDark = document.documentElement.classList.toggle('dark');
    localStorage.setItem('theme', isDark ? 'dark' : 'light');
}

// 📌 Глобальные переменные состояния
let deleteTargetId = null;
let pendingSingleDeleteId = null;
let pendingBulkDeleteIds = [];
let previewTimer = null;
let currentRelativeDir = '';
let fileBrowserCallback = null;

// ==========================================
// 🚀 ИНИЦИАЛИЗАЦИЯ
// ==========================================
document.addEventListener('DOMContentLoaded', () => {
    loadJobs();
    setupListeners();
});

/**
 * 📍 Привязка основных событий при загрузке страницы
 */
function setupListeners() {
    document.getElementById('btn-open-add').addEventListener('click', () => openTaskModal('add'));

    document.getElementById('cron-presets').addEventListener('change', function () {
        const val = this.value;
        if (val) {
            const parts = val.split(' ');
            document.getElementById('sch-min').value = parts[0] || '';
            document.getElementById('sch-hour').value = parts[1] || '';
            document.getElementById('sch-dom').value = parts[2] || '';
            document.getElementById('sch-mon').value = parts[3] || '';
            document.getElementById('sch-dow').value = parts[4] || '*';
        }
        clearTimeout(previewTimer);
        previewTimer = setTimeout(updatePreview, 300);
    });

    ['sch-min', 'sch-hour', 'sch-dom', 'sch-mon', 'sch-dow'].forEach(id => {
        document.getElementById(id).addEventListener('input', () => {
            document.getElementById('cron-presets').value = "";
            clearTimeout(previewTimer);
            previewTimer = setTimeout(updatePreview, 500);
        });
    });

    document.getElementById('btn-save-task').addEventListener('click', submitTaskForm);
}

// ==========================================
// 📋 ТАБЛИЦА И CRUD ОПЕРАЦИИ
// ==========================================
async function loadJobs() {
    const tbody = document.getElementById('jobs-tbody');
    const loading = document.getElementById('table-loading');
    const empty = document.getElementById('empty-state');
    
    tbody.innerHTML = '';
    loading.classList.remove('hidden');
    empty.classList.add('hidden');

    try {
        const res = await fetch(API_URL, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': CSRF_TOKEN },
            body: JSON.stringify({ action: 'read' })
        });
        const json = await res.json();
        if (!json.success) throw new Error(json.message);

        if (json.data.length === 0) {
            empty.classList.remove('hidden');
        } else {
            renderJobs(json.data);
        }
        updateSearchVisibility(json.data.length);
    } catch (e) {
        showToast(e.message, 'error');
    } finally {
        loading.classList.add('hidden');
    }
}

function renderJobs(jobs) {
    document.getElementById('jobs-tbody').innerHTML = jobs.map(job => {
        const logMatch = (job.command || '').match(/(?:>>|>)\s*(\S+)\s*2>&1/);
        let logButton = '';

        if (logMatch) {
            logButton = `<button onclick="openLog('${escapeHtml(logMatch[1])}')" class="px-2 py-1 text-xs font-normal text-slate-700 bg-white hover:bg-slate-50 hover:text-purple-600 transition" title="${__t('action_view_log')}"><i class="fa-solid fa-file-lines"></i></button>`;
        }

        return `
        <tr id="row-${job.id}" class="hover:bg-slate-50 transition-all duration-100 ${job.enabled ? '' : 'opacity-60 bg-slate-50'}">
            <td class="px-4 py-3 align-middle">
                <input type="checkbox" class="job-checkbox w-4 h-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500 cursor-pointer" value="${job.id}">
            </td>
            <td class="px-4 py-3 align-middle">
                <button onclick="toggleJob('${job.id}', ${!job.enabled})" class="w-10 h-5 rounded-full relative transition-colors ${job.enabled ? 'bg-brand-600' : 'bg-slate-300'}">
                    <span class="absolute top-0.5 left-0.5 w-4 h-4 bg-white rounded-full shadow transition-transform ${job.enabled ? 'translate-x-5' : 'translate-x-0'}"></span>
                </button>
            </td>
            <td class="px-4 py-3 text-slate-700">${escapeHtml(job.comment || '-')}</td>
            <td class="px-4 py-3 text-slate-600 max-w-xs truncate font-mono text-xs" title="${escapeHtml(job.command)}">${escapeHtml(job.command)}</td>
            <td class="px-4 py-3"><code class="bg-slate-100 px-2 py-1 rounded text-xs text-brand-700">${escapeHtml(job.schedule)}</code></td>
            <td class="px-4 py-3 text-slate-500 text-xs">${job.next_run || '-'}</td>
            <td class="px-4 py-3 text-center">
                <div class="inline-flex rounded-md shadow-sm border border-slate-200 divide-x divide-slate-200" role="group">
                    <button onclick="runJob('${job.id}')" class="px-2 py-1 text-xs font-normal text-slate-700 bg-white hover:bg-slate-50 hover:text-brand-600" title="${__t('action_run')}"><i class="fa-solid fa-play"></i></button>
                    <button onclick="openTaskModal('edit', '${job.id}')" class="px-2 py-1 text-xs font-normal text-slate-700 bg-white hover:bg-slate-50 hover:text-brand-600" title="${__t('action_edit')}"><i class="fa-solid fa-pen"></i></button>
                    ${logButton}
                    <button onclick="openDeleteModal('${job.id}')" class="px-2 py-1 text-xs font-normal text-slate-700 bg-white hover:bg-slate-50 hover:text-red-600" title="${__t('action_delete')}"><i class="fa-solid fa-trash"></i></button>
                </div>
            </td>
        </tr>`;
    }).join('');
    setupBulkListeners();
}

window.toggleJob = async function(id) {
    const row = document.getElementById(`row-${id}`);
    if (!row) return;
    
    const btn = row.querySelector('button[onclick^="toggleJob"]');
    if (!btn) return;
    
    // 🔥 ГЛАВНОЕ: читаем ТЕКУЩЕЕ состояние из классов, НЕ из параметра!
    const isEnabled = btn.classList.contains('bg-brand-600');
    const newState = !isEnabled; // Инвертируем
    
    const knob = btn.querySelector('span');
    
    // Мгновенное обновление UI
    btn.classList.remove('bg-brand-600', 'bg-slate-300');
    btn.classList.add(newState ? 'bg-brand-600' : 'bg-slate-300');
    
    if (knob) {
        knob.classList.remove('translate-x-5', 'translate-x-0');
        knob.classList.add(newState ? 'translate-x-5' : 'translate-x-0');
    }
    
    row.classList.toggle('opacity-60', !newState);
    row.classList.toggle('bg-slate-50', !newState);
    btn.disabled = true;
    btn.style.opacity = '0.7';

    try {
        const res = await fetch(API_URL, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': CSRF_TOKEN },
            body: JSON.stringify({ action: newState ? 'enable' : 'disable', id })
        });
        const json = await res.json();
        if (!json.success) throw new Error(json.message || 'Server error');
        showToast(__t(newState ? 'msg_job_enabled' : 'msg_job_disabled'));
    } catch (e) {
        showToast(e.message, 'error');
        // Откат UI
        btn.classList.remove('bg-brand-600', 'bg-slate-300');
        btn.classList.add(isEnabled ? 'bg-brand-600' : 'bg-slate-300');
        if (knob) {
            knob.classList.remove('translate-x-5', 'translate-x-0');
            knob.classList.add(isEnabled ? 'translate-x-5' : 'translate-x-0');
        }
        row.classList.toggle('opacity-60', !isEnabled);
        row.classList.toggle('bg-slate-50', !isEnabled);
    } finally {
        btn.disabled = false;
        btn.style.opacity = '1';
    }
};

async function runJob(id) {
    try {
        const res = await fetch(API_URL, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': CSRF_TOKEN },
            body: JSON.stringify({ action: 'run', id })
        });
        const json = await res.json();
        if (!json.success) throw new Error(json.message);
        showToast(__t('msg_job_run'));
    } catch (e) {
        showToast(e.message, 'error');
    }
}

// ==========================================
// 📝 ЛОГИРОВАНИЕ И ПУТИ
// ==========================================
const logCheckbox = document.getElementById('enable-log');
const logSettings = document.getElementById('log-settings');
const logFilenameInput = document.getElementById('log-filename');
const logFullpathInput = document.getElementById('log-fullpath');
const logModeGroup = document.getElementById('log-mode-group');

logCheckbox.addEventListener('change', function() {
    logSettings.classList.toggle('hidden', !this.checked);
    if (logModeGroup) logModeGroup.classList.toggle('hidden', !this.checked);
    updateLogPath();
});

function openLog(absPath) {
    if (!absPath) return;
    let relPath = absPath;
    if (window.DIR_URL && absPath.startsWith(window.DIR_URL)) {
        relPath = absPath.substring(window.DIR_URL.length).replace(/^\/+/, '');
    }
    if (!relPath) {
        showToast(__t('error_log_path'), 'error');
        return;
    }
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = 'view_log.php';
    form.target = '_blank';
    form.style.display = 'none';
    const input = document.createElement('input');
    input.type = 'hidden';
    input.name = 'file';
    input.value = relPath;
    form.appendChild(input);
    if (typeof CSRF_TOKEN !== 'undefined') {
        const csrf = document.createElement('input');
        csrf.type = 'hidden';
        csrf.name = 'csrf_token';
        csrf.value = CSRF_TOKEN;
        form.appendChild(csrf);
    }
    document.body.appendChild(form);
    form.submit();
    document.body.removeChild(form);
}

function updateLogPath() {
    const cmd = document.getElementById('form-command').value.trim();
    const userFilename = logFilenameInput.value.trim() || 'cron';
    const finalFilename = userFilename.toLowerCase().endsWith('.log') ? userFilename : userFilename + '.log';

    if (!cmd) {
        logFullpathInput.value = __t('error_script_path');
        return;
    }

    const parts = cmd.split(' ');
    let scriptPath = '';
    for (let p of parts) {
        if (p.includes('/') && !p.startsWith('/usr/') && !p.startsWith('/bin/')) {
            scriptPath = p;
            break;
        }
    }

    if (!scriptPath) {
        logFullpathInput.value = __t('error_path_undefined');
        return;
    }

    const dir = scriptPath.substring(0, scriptPath.lastIndexOf('/'));
    const logMode = document.querySelector('input[name="log_mode"]:checked')?.value || 'append';
    const redirectOp = logMode === 'overwrite' ? '>' : '>>';
    
    logFullpathInput.value = `${dir}/${finalFilename} (${redirectOp})`;
}

document.getElementById('form-command').addEventListener('input', updateLogPath);
logFilenameInput.addEventListener('input', updateLogPath);
if (logModeGroup) {
    document.querySelectorAll('input[name="log_mode"]').forEach(radio => {
        radio.addEventListener('change', updateLogPath);
    });
}

// ==========================================
// 🔍 ПОИСК И ФИЛЬТРАЦИЯ
// ==========================================
function updateSearchVisibility(jobCount) {
    const wrapper = document.getElementById('search-wrapper');
    if (!wrapper) return;
    if (!SEARCH_CONFIG.enabled) {
        wrapper.classList.add('hidden');
        return;
    }
    const threshold = SEARCH_CONFIG.threshold;
    if (threshold === 0 || jobCount >= threshold) {
        wrapper.classList.remove('hidden');
    } else {
        wrapper.classList.add('hidden');
    }
}

document.addEventListener('DOMContentLoaded', () => {
    const searchInput = document.getElementById('search-jobs');
    if (!searchInput) return;

    searchInput.addEventListener('input', function() {
        const term = this.value.toLowerCase().trim();
        const rows = document.querySelectorAll('#jobs-tbody tr');
        let visibleCount = 0;

        rows.forEach(row => {
            const text = row.textContent.toLowerCase();
            if (term === '' || text.includes(term)) {
                row.style.display = '';
                visibleCount++;
            } else {
                row.style.display = 'none';
            }
        });

        const emptyState = document.getElementById('empty-state');
        if (visibleCount === 0 && term !== '') {
            emptyState.classList.remove('hidden');
            emptyState.innerHTML = `<p class="text-slate-500"><i class="fa-solid fa-magnifying-glass mr-1"></i> ${__t('search_not_found', [escapeHtml(this.value)])}</p>`;
        } else if (term === '') {
            emptyState.classList.add('hidden');
            emptyState.innerHTML = emptyState.dataset.original || '';
        }
    });

    const es = document.getElementById('empty-state');
    if (es) es.dataset.original = es.innerHTML;
});

// ==========================================
// 📦 МАССОВЫЕ ДЕЙСТВИЯ
// ==========================================
function getSelectedIds() {
    return [...document.querySelectorAll('.job-checkbox:checked')].map(cb => cb.value);
}

/* function updateBulkBar() {
    const ids = getSelectedIds();
    const bar = document.getElementById('bulk-actions-bar');
    document.getElementById('selected-count').textContent = __t('selected_count', [ids.length]);
    bar.classList.toggle('hidden', ids.length === 0);
} */

function updateBulkBar() {
    const ids = getSelectedIds();
    const bar = document.getElementById('bulk-actions-bar');
    const countElement = document.getElementById('selected-count');
    
    if (countElement) {
        // Просто устанавливаем число, без лишнего текста
        countElement.textContent = ids.length;
    }
    
    bar.classList.toggle('hidden', ids.length === 0);
}

function clearSelection() {
    document.querySelectorAll('.job-checkbox, #select-all').forEach(cb => cb.checked = false);
    updateBulkBar();
}

function setupBulkListeners() {
    const tbody = document.getElementById('jobs-tbody');
    const selectAll = document.getElementById('select-all');
    
    selectAll.onchange = function() {
        document.querySelectorAll('.job-checkbox').forEach(cb => cb.checked = this.checked);
        updateBulkBar();
    };

    tbody.onclick = function(e) {
        if (e.target.classList.contains('job-checkbox')) {
            const allBoxes = document.querySelectorAll('.job-checkbox');
            selectAll.checked = [...allBoxes].every(cb => cb.checked);
            updateBulkBar();
        }
    };
}

async function bulkAction(action) {
    const ids = getSelectedIds();
    if (ids.length === 0) return;

    if (action === 'delete') {
        pendingSingleDeleteId = null;
        pendingBulkDeleteIds = ids;
        document.querySelector('#delete-modal h3').textContent = __t('delete_confirm_multi', [ids.length]);
        document.getElementById('delete-modal').classList.remove('hidden');
    } else {
        await executeBulkRequest(action, ids);
    }
}

async function executeBulkRequest(action, ids) {
    try {
        const res = await fetch(API_URL, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': CSRF_TOKEN },
            body: JSON.stringify({ action: `bulk_${action}`, ids })
        });
        const json = await res.json();
        if (!json.success) throw new Error(json.message);
        showToast(__t('msg_operation_success'));
        clearSelection();
        loadJobs();
    } catch (e) {
        showToast('❌ ' + e.message, 'error');
    }
}

async function bulkExport() {
    const ids = getSelectedIds();
    if (ids.length === 0) return;

    try {
        const res = await fetch(API_URL, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': CSRF_TOKEN },
            body: JSON.stringify({ action: 'read' })
        });
        const json = await res.json();
        if (!json.success) throw new Error(json.message);

        const selected = json.data.filter(job => ids.includes(job.id));
        if (selected.length === 0) throw new Error(__t('error_jobs_not_found'));

        const exportData = selected.map(job => {
            const cmd = job.command || '';
            const logMatch = cmd.match(/^(.+?)\s*(>>?)\s*(\S+)\s*2>&1$/);
            return {
                id: job.id,
                enabled: job.enabled,
                schedule: job.schedule,
                command: logMatch ? logMatch[1].trim() : cmd,
                log_enabled: !!logMatch,
                log_file: logMatch ? logMatch[3].trim().split('/').pop() : '',
                log_mode: (logMatch && logMatch[2] === '>') ? 'overwrite' : 'append',
                comment: job.comment || ''
            };
        });

        const blob = new Blob([JSON.stringify({ success: true, data: exportData, version: '1.1' }, null, 2)], { type: 'application/json' });
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = `cron_selected_${new Date().toISOString().slice(0,10)}.json`;
        document.body.appendChild(a);
        a.click();
        a.remove();
        URL.revokeObjectURL(url);

        showToast(__t('msg_exported', [selected.length]));
        clearSelection();
    } catch (e) {
        showToast('❌ ' + e.message, 'error');
    }
}

// ==========================================
// 🗑 УДАЛЕНИЕ И МОДАЛЬНЫЕ ОКНА
// ==========================================
window.openModal = function(id) {
    const modal = document.getElementById(id);
    if (modal) modal.classList.remove('hidden');
};
window.closeModal = function(id) {
    const modal = document.getElementById(id);
    if (modal) modal.classList.add('hidden');
};

document.addEventListener('click', function(e) {
    if (e.target.classList.contains('backdrop-blur-sm')) {
        e.target.classList.add('hidden');
    }
});

window.openDeleteModal = function(id) {
    clearSelection();
    deleteTargetId = id;
    pendingSingleDeleteId = id;
    pendingBulkDeleteIds = [];
    document.querySelector('#delete-modal h3').textContent = __t('delete_confirm_single');
    document.getElementById('delete-modal').classList.remove('hidden');
};

window.closeDeleteModal = function() {
    document.getElementById('delete-modal').classList.add('hidden');
    document.querySelector('#delete-modal h3').textContent = __t('delete_confirm_single');
    deleteTargetId = null;
    pendingSingleDeleteId = null;
    pendingBulkDeleteIds = [];
};

document.addEventListener('DOMContentLoaded', () => {
    const confirmBtn = document.getElementById('btn-confirm-delete');
    if (!confirmBtn) return;

    confirmBtn.addEventListener('click', async function() {
        const btnText = document.getElementById('btn-del-text');
        const loader = document.getElementById('btn-del-loader');
        
        this.disabled = true;
        btnText.classList.add('hidden');
        loader.classList.remove('hidden');

        try {
            let payload;
            if (pendingBulkDeleteIds.length > 0) {
                payload = { action: 'bulk_delete', ids: pendingBulkDeleteIds };
            } else if (pendingSingleDeleteId || deleteTargetId) {
                payload = { action: 'delete', id: pendingSingleDeleteId || deleteTargetId };
            } else {
                throw new Error(__t('error_no_job_selected'));
            }

            const res = await fetch(API_URL, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': CSRF_TOKEN },
                body: JSON.stringify(payload)
            });
            const json = await res.json();
            if (!json.success) throw new Error(json.message);

            showToast(__t('msg_job_deleted'));
            window.closeDeleteModal();
            document.getElementById('bulk-actions-bar').classList.add('hidden');
            loadJobs();
        } catch (e) {
            showToast('❌ ' + e.message, 'error');
        } finally {
            this.disabled = false;
            btnText.classList.remove('hidden');
            loader.classList.add('hidden');
        }
    });
});

window.openTaskModal = function(mode, id = null) {
    const modal = document.getElementById('task-modal');
    const title = document.getElementById('modal-title');

    document.getElementById('task-form').reset();
    document.getElementById('job-id').value = '';
    clearSelection();

    const cmdArea = document.getElementById('form-command');
    if (cmdArea) cmdArea.style.height = '';

    ['sch-min', 'sch-hour', 'sch-dom', 'sch-mon', 'sch-dow'].forEach(i => document.getElementById(i).value = '*');

    logCheckbox.checked = false;
    logSettings.classList.add('hidden');
    logModeGroup.classList.add('hidden');
    document.getElementById('log-filename').value = '';
    document.getElementById('log-fullpath').value = '';

    document.getElementById('preview-runs').innerHTML = `
        <div class="flex flex-col items-center justify-center py-4 text-slate-400">
            <i class="fa-regular fa-clock text-2xl mb-2"></i>
            <span class="text-xs">${__t('preview_placeholder')}</span>
        </div>`;

    const interpreterSelect = document.getElementById('cron-interpreter');
    if (interpreterSelect) interpreterSelect.value = '';

    if (mode === 'edit' && id) {
        title.textContent = __t('modal_edit_job');
        document.getElementById('job-id').value = id;
        fetchJobData(id);
    } else {
        title.textContent = __t('modal_new_job');
    }
    modal.classList.remove('hidden');
};

async function fetchJobData(id) {
    try {
        const res = await fetch(API_URL, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': CSRF_TOKEN },
            body: JSON.stringify({ action: 'get', id })
        });
        const json = await res.json();
        if (!json.success) throw new Error(json.message);

        const job = json.data;
        let baseCmd = job.command;
        let logEnabled = false;
        let logFilename = 'cron.log';
        let logMode = 'append';

        const logMatch = baseCmd.match(/^(.+?)\s*(>>?)\s*(.+?)\s*2>&1$/);
        if (logMatch) {
            baseCmd = logMatch[1].trim();
            logEnabled = true;
            const fullLogPath = logMatch[3].trim();
            logFilename = fullLogPath.split('/').pop().replace(/\.log$/i, '');
            if (logMatch[2] === '>') logMode = 'overwrite';
        }

        document.getElementById('form-comment').value = job.comment || '';
        document.getElementById('form-command').value = baseCmd;

        logCheckbox.checked = logEnabled;
        logFilenameInput.value = logFilename;
        logSettings.classList.toggle('hidden', !logEnabled);
        logModeGroup.classList.toggle('hidden', !logEnabled);

        if (logEnabled) {
            const radio = document.querySelector(`input[name="log_mode"][value="${logMode}"]`);
            if (radio) radio.checked = true;
        }

        const scheduleParts = (job.schedule || '* * * * *').split(' ');
        document.getElementById('sch-min').value = scheduleParts[0] || '*';
        document.getElementById('sch-hour').value = scheduleParts[1] || '*';
        document.getElementById('sch-dom').value = scheduleParts[2] || '*';
        document.getElementById('sch-mon').value = scheduleParts[3] || '*';
        document.getElementById('sch-dow').value = scheduleParts[4] || '*';

        const presetSelect = document.getElementById('cron-presets');
        const fullSchedule = job.schedule || '';
        let matched = false;
        for (let opt of presetSelect.options) {
            if (opt.value === fullSchedule) { presetSelect.value = opt.value; matched = true; break; }
        }
        if (!matched) presetSelect.value = "";

        updateLogPath();
        updatePreview();
    } catch (e) {
        showToast(__t('error_load_job', [e.message]), 'error');
    }
}

async function submitTaskForm() {
    const btn = document.getElementById('btn-save-task');
    const btnText = document.getElementById('btn-save-text');
    const loader = document.getElementById('btn-save-loader');
    const jobId = document.getElementById('job-id').value;
    const command = document.getElementById('form-command').value.trim();

    if (!command) return showToast(__t('error_command_required'), 'error');

    let finalCommand = command;
    if (logCheckbox.checked) {
        let logPath = logFullpathInput.value.trim();
        logPath = logPath.replace(/\s*\([^)]+\)\s*$/, '');
        
        if (logPath && !logPath.includes('не удалось') && !logPath.includes('укажите')) {
            const logMode = document.querySelector('input[name="log_mode"]:checked')?.value || 'append';
            const redirectOp = logMode === 'overwrite' ? '>' : '>>';
            finalCommand = finalCommand.replace(/\s*[>]+\s*\S+\s*2>&1\s*$/, '');
            finalCommand += ` ${redirectOp} ${logPath} 2>&1`;
        }
    }

    const payload = {
        action: jobId ? 'edit' : 'add',
        id: jobId,
        comment: document.getElementById('form-comment').value.trim(),
        command: finalCommand,
        schedule: {
            minutes: document.getElementById('sch-min').value || '*',
            hours: document.getElementById('sch-hour').value || '*',
            dayOfMonth: document.getElementById('sch-dom').value || '*',
            months: document.getElementById('sch-mon').value || '*',
            dayOfWeek: document.getElementById('sch-dow').value || '*'
        },
        log_enabled: logCheckbox.checked,
        log_file: document.getElementById('log-filename').value,
        log_mode: document.querySelector('input[name="log_mode"]:checked')?.value || 'append'
    };

    btn.disabled = true;
    btnText.classList.add('hidden');
    loader.classList.remove('hidden');

    try {
        const res = await fetch(API_URL, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': CSRF_TOKEN },
            body: JSON.stringify(payload)
        });
        const json = await res.json();
        if (!json.success) throw new Error(json.message);
        
        showToast(__t('msg_job_saved'));
        window.closeTaskModal();
        window.location.reload();
    } catch (e) {
        showToast(e.message, 'error');
        btn.disabled = false;
        btnText.classList.remove('hidden');
        loader.classList.add('hidden');
    }
}

window.closeTaskModal = function() {
    document.getElementById('task-modal').classList.add('hidden');
};

async function updatePreview() {
    const container = document.getElementById('preview-runs');
    container.innerHTML = '<div class="flex justify-center py-2"><span class="loader border-brand-200 border-t-brand-600"></span></div>';
    const schedule = {
        minutes: document.getElementById('sch-min').value || '',
        hours: document.getElementById('sch-hour').value || '',
        dayOfMonth: document.getElementById('sch-dom').value || '',
        months: document.getElementById('sch-mon').value || '',
        dayOfWeek: document.getElementById('sch-dow').value || '*'
    };

    try {
        const res = await fetch(API_URL, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': CSRF_TOKEN },
            body: JSON.stringify({ action: 'preview', schedule })
        });
        const json = await res.json();
        if (json.success && json.data && json.data.length > 0) {
            container.innerHTML = json.data.map(t => `
                <div class="flex items-center gap-2 py-1.5 border-b border-slate-100 last:border-0">
                    <i class="fa-regular fa-clock text-brand-500 w-4 text-center"></i>
                    <span class="text-slate-700 font-mono text-xs">${t}</span>
                </div>
            `).join('');
        } else {
            container.innerHTML = `<div class="flex items-center justify-center py-2 text-red-500 text-xs"><i class="fa-solid fa-circle-exclamation mr-1"></i> ${__t('preview_invalid')}</div>`;
        }
    } catch {
        container.innerHTML = `<div class="flex items-center justify-center py-2 text-red-500 text-xs"><i class="fa-solid fa-wifi mr-1"></i> ${__t('error_connection')}</div>`;
    }
}

// ==========================================
// 📁 ФАЙЛОВЫЙ БРАУЗЕР
// ==========================================
window.openFileBrowser = function(callback) {
    fileBrowserCallback = callback;
    currentRelativeDir = '';
    document.getElementById('file-browser-modal').classList.remove('hidden');
    loadFiles('');
};

window.closeFileBrowser = function() {
    document.getElementById('file-browser-modal').classList.add('hidden');
    fileBrowserCallback = null;
};

async function loadFiles(relDir) {
    currentRelativeDir = relDir;
    const fileList = document.getElementById('file-list');
    const breadcrumb = document.getElementById('breadcrumb');
    const rootLabel = document.getElementById('browser-root');
    
    fileList.innerHTML = '<div class="flex justify-center py-8"><span class="loader border-brand-200 border-t-brand-600"></span></div>';
    
    try {
        const res = await fetch(API_URL, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': CSRF_TOKEN },
            body: JSON.stringify({ action: 'scan_files', dir: relDir })
        });
        const json = await res.json();
        if (!json.success) throw new Error(json.message);

        const { relative_dir, parent_dir, files, root_dir } = json.data;
        breadcrumb.textContent = relative_dir ? ` / ${relative_dir}` : '';
        if (rootLabel) rootLabel.textContent = root_dir;

        if (files.length === 0) {
            fileList.innerHTML = `<div class="text-center py-8 text-slate-400"><i class="fa-regular fa-folder-open text-3xl mb-2"></i><p>${__t('file_browser_empty')}</p></div>`;
        } else {
            fileList.innerHTML = files.map(f => renderFileItem(f)).join('');
            document.getElementById('file-count').textContent = __t('items_count', [files.length]);
        }

        document.querySelectorAll('.file-item').forEach(el => {
            el.addEventListener('click', function() {
                if (this.dataset.isDir === '1') {
                    loadFiles(this.dataset.relative);
                } else {
                    if (fileBrowserCallback) fileBrowserCallback(this.dataset.path);
                    closeFileBrowser();
                }
            });
        });

        if (parent_dir !== null) {
            const backBtn = document.createElement('div');
            backBtn.className = 'flex items-center gap-2 px-3 py-2 hover:bg-slate-100 rounded-lg cursor-pointer text-slate-600 mb-1';
            backBtn.innerHTML = `<i class="fa-solid fa-arrow-up"></i> <span class="font-medium">${__t('file_browser_up')}</span>`;
            backBtn.onclick = () => loadFiles(parent_dir);
            fileList.insertBefore(backBtn, fileList.firstChild);
        }
    } catch (e) {
        fileList.innerHTML = `<div class="text-center py-8 text-red-500"><i class="fa-solid fa-circle-exclamation text-2xl mb-2"></i><p>${e.message}</p></div>`;
    }
}

window.navigateTo = function(dir) {
    loadFiles(dir === '/' ? '' : dir);
};

window.selectFile = function(filePath) {
    const ext = filePath.split('.').pop().toLowerCase();
    const extMap = { php: '/usr/bin/php', py: '/usr/bin/python3', py3: '/usr/bin/python3', pl: '/usr/bin/perl', js: '/usr/bin/node', sh: '/bin/bash', rb: '/usr/bin/ruby' };
    let binary = extMap[ext] || '/usr/bin/php';
    
    const dropdown = document.getElementById('cron-interpreter');
    if (dropdown && dropdown.value && dropdown.value !== 'auto') {
        const dropMap = { php: '/usr/bin/php', python: '/usr/bin/python3', perl: '/usr/bin/perl', node: '/usr/bin/node', bash: '/bin/bash' };
        binary = dropMap[dropdown.value] || binary;
    }
    document.getElementById('form-command').value = `${binary} ${filePath}`;
    showToast(__t('file_selected', [filePath.split('/').pop(), ext.toUpperCase()]));
};

document.getElementById('cron-interpreter')?.addEventListener('change', function () {
    const cmdInput = document.getElementById('form-command');
    const currentVal = cmdInput.value.trim();
    if (!currentVal) return;
    const dropMap = { php: '/usr/bin/php', python: '/usr/bin/python3', perl: '/usr/bin/perl', node: '/usr/bin/node', bash: '/bin/bash' };
    const newBinary = dropMap[this.value];
    if (!newBinary) return;

    const parts = currentVal.split(' ');
    const oldBinary = parts[0];
    if (oldBinary.includes('/') || Object.values(dropMap).includes(oldBinary)) {
        parts[0] = newBinary;
        cmdInput.value = parts.join(' ');
    } else {
        cmdInput.value = `${newBinary} ${currentVal}`;
    }
});

function formatFileSize(bytes) {
    if (bytes < 1024) return __t('file_size_b', [bytes]);
    if (bytes < 1048576) return __t('file_size_kb', [(bytes / 1024).toFixed(1)]);
    return __t('file_size_mb', [(bytes / 1048576).toFixed(1)]);
}

document.getElementById('file-search')?.addEventListener('input', function () {
    const query = this.value.toLowerCase();
    document.querySelectorAll('.file-item').forEach(el => {
        const name = el.querySelector('.font-normal').textContent.toLowerCase();
        el.style.display = name.includes(query) ? '' : 'none';
    });
});

function renderFileItem(file) {
    const icons = { php: '🐘', py: '🐍', sh: '💻', pl: '📜', js: '', rb: '💎', log: '📝' };
    const icon = file.is_dir ? '<i class="fa-solid fa-folder text-brand-500 text-lg"></i>' : `<span class="text-xl">${icons[file.ext] || '📄'}</span>`;
    
    return `<div class="file-item flex items-center gap-3 px-3 py-2.5 rounded-lg cursor-pointer hover:bg-slate-50 transition group" data-path="${escapeHtml(file.path)}" data-relative="${escapeHtml(file.relative)}" data-is-dir="${file.is_dir ? 1 : 0}">
        <div class="w-8 flex justify-center">${icon}</div>
        <div class="flex-1 min-w-0">
            <div class="font-normal text-slate-700 truncate group-hover:text-brand-700">${escapeHtml(file.name)}</div>
            ${!file.is_dir ? `<div class="text-xs text-slate-400">${file.size > 0 ? formatFileSize(file.size) + ' • ' : ''}${file.modified}</div>` : ''}
        </div>
        ${!file.is_dir ? `<span class="text-xs text-slate-400 uppercase">${file.ext}</span>` : ''}
    </div>`;
}

// ==========================================
// 📤 ЭКСПОРТ / ИМПОРТ / ОЧИСТКА
// ==========================================
window.openClearAllModal = function() {
    clearSelection();
    window.openModal('clear-all-modal');
};

window.performClearAll = async function() {
    window.closeModal('clear-all-modal');
    try {
        const res = await fetch(API_URL, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': CSRF_TOKEN },
            body: JSON.stringify({ action: 'clear' })
        });
        const result = await res.json();
        if (!result.success) throw new Error(result.message || __t('error_clear'));
        showToast(result.message || __t('msg_clear_success'));
        loadJobs();
    } catch (e) {
        showToast('❌ ' + e.message, 'error');
    }
};

document.addEventListener('DOMContentLoaded', () => {
    const btnClear = document.getElementById('btn-confirm-clear');
    if (btnClear) btnClear.onclick = window.performClearAll;
});

window.pendingImportFile = null;
window.openImportModal = function(file) {
    clearSelection();
    if (!file) return;
    window.pendingImportFile = file;
    window.openModal('import-modal');
};

window.performImport = async function(file, replaceAll) {
    try {
        const text = await file.text();
        const json = JSON.parse(text);
        if (!json.success || !Array.isArray(json.data)) throw new Error(__t('error_import_format'));

        const res = await fetch(API_URL, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': CSRF_TOKEN },
            body: JSON.stringify({ action: 'import', data: json.data, replace_all: replaceAll })
        });
        const result = await res.json();
        if (!result.success) throw new Error(result.message || __t('error_import'));
        
        showToast(result.message);
        if (result.errors?.length) console.warn(__t('import_errors'), result.errors);
        loadJobs();
    } catch (e) {
        showToast('❌ ' + e.message, 'error');
    }
};

document.addEventListener('DOMContentLoaded', () => {
    const btnImport = document.getElementById('btn-confirm-import');
    const chkReplace = document.getElementById('import-replace');
    if (btnImport) {
        btnImport.onclick = function() {
            window.closeModal('import-modal');
            if (window.pendingImportFile) {
                window.performImport(window.pendingImportFile, chkReplace?.checked || false);
                window.pendingImportFile = null;
                if (chkReplace) chkReplace.checked = false;
                const fileInput = document.getElementById('import-file');
                if (fileInput) fileInput.value = '';
            }
        };
    }
});

window.exportJobs = async function() {
    clearSelection();
    try {
        const res = await fetch(API_URL, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': CSRF_TOKEN },
            body: JSON.stringify({ action: 'export' })
        });
        if (!res.ok) throw new Error('HTTP error ' + res.status);
        
        const blob = await res.blob();
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = `cron_backup_${new Date().toISOString().slice(0,10)}.json`;
        document.body.appendChild(a);
        a.click();
        a.remove();
        URL.revokeObjectURL(url);
        showToast(__t('msg_export_success'));
    } catch (e) {
        showToast(__t('msg_export_error', [e.message]), 'error');
    }
};

// ==========================================
// 🛠 УТИЛИТЫ
// ==========================================
function showToast(msg, type = 'success') {
    const container = document.getElementById('toast-container');
    const toast = document.createElement('div');
    toast.className = `bg-white border-l-4 ${type === 'success' ? 'border-green-500' : 'border-red-500'} shadow-lg rounded p-3 flex items-center gap-2 min-w-[250px] animate-slide-in`;
    toast.innerHTML = `<i class="fa-solid ${type === 'success' ? 'fa-check-circle text-green-500' : 'fa-circle-xmark text-red-500'}"></i><span class="text-sm text-slate-700">${escapeHtml(msg)}</span>`;
    container.appendChild(toast);
    setTimeout(() => {
        toast.style.opacity = '0';
        setTimeout(() => toast.remove(), 300);
    }, 3000);
}

function escapeHtml(str) {
    if (!str) return '';
    const div = document.createElement('div');
    div.textContent = str;
    return div.innerHTML;
}
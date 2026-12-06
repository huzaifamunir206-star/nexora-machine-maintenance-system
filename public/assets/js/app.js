(function () {
    'use strict';

    const $ = (selector, scope = document) => scope.querySelector(selector);
    const $$ = (selector, scope = document) => Array.from(scope.querySelectorAll(selector));

    function escapeText(value) {
        return value == null ? '' : String(value);
    }

    function timeAgo(value) {
        if (!value) return '';
        const date = new Date(String(value).replace(' ', 'T'));
        if (Number.isNaN(date.getTime())) return '';
        const seconds = Math.max(0, Math.floor((Date.now() - date.getTime()) / 1000));
        if (seconds < 60) return 'just now';
        if (seconds < 3600) return Math.floor(seconds / 60) + 'm ago';
        if (seconds < 86400) return Math.floor(seconds / 3600) + 'h ago';
        if (seconds < 604800) return Math.floor(seconds / 86400) + 'd ago';
        return date.toLocaleDateString(undefined, { day: '2-digit', month: 'short', year: 'numeric' });
    }

    // Bootstrap tooltips
    if (window.bootstrap && window.bootstrap.Tooltip) {
        $$('[data-bs-toggle="tooltip"]').forEach((el) => new window.bootstrap.Tooltip(el));
    }

    // Auto-dismiss flash messages after a while
    $$('.flash-stack .alert').forEach((alertEl) => {
        window.setTimeout(() => {
            if (window.bootstrap && window.bootstrap.Alert) {
                window.bootstrap.Alert.getOrCreateInstance(alertEl).close();
            }
        }, 7000);
    });

    // Password reveal
    $$('[data-action="toggle-password"]').forEach((button) => {
        button.addEventListener('click', () => {
            const target = document.querySelector(button.dataset.target || '');
            if (!target) return;
            const isPassword = target.getAttribute('type') === 'password';
            target.setAttribute('type', isPassword ? 'text' : 'password');
            const icon = button.querySelector('i');
            if (icon) {
                icon.className = isPassword ? 'bi bi-eye-slash' : 'bi bi-eye';
            }
            button.setAttribute('aria-label', isPassword ? 'Hide password' : 'Show password');
        });
    });

    // Confirmation prompts
    $$('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            const message = form.dataset.confirm || 'Are you sure?';
            if (!window.confirm(message)) {
                event.preventDefault();
            }
        });
    });

    // Print views
    $$('[data-action="print"]').forEach((button) => {
        button.addEventListener('click', () => window.print());
    });

    // Dependent schedule selector on the manual alert form
    const alertForm = $('#alertForm');
    if (alertForm) {
        let schedules = [];
        try {
            schedules = JSON.parse(alertForm.dataset.schedules || '[]');
        } catch (error) {
            schedules = [];
        }

        const machineSelect = alertForm.querySelector('select[name="machine_id"]');
        const scheduleSelect = alertForm.querySelector('select[name="schedule_id"]');
        const renderSchedules = () => {
            if (!machineSelect || !scheduleSelect) return;
            const machineId = String(machineSelect.value || '');
            const current = String(scheduleSelect.value || alertForm.dataset.selectedSchedule || '');
            scheduleSelect.innerHTML = '';
            const empty = document.createElement('option');
            empty.value = '';
            empty.textContent = 'No linked schedule';
            scheduleSelect.appendChild(empty);

            schedules
                .filter((schedule) => String(schedule.machine_id) === machineId)
                .forEach((schedule) => {
                    const option = document.createElement('option');
                    option.value = String(schedule.schedule_id);
                    option.textContent = schedule.schedule_name + ' · due ' + (schedule.next_due_date || '');
                    if (String(schedule.schedule_id) === current) option.selected = true;
                    scheduleSelect.appendChild(option);
                });
        };

        if (machineSelect) {
            machineSelect.addEventListener('change', renderSchedules);
            renderSchedules();
        }
    }

    // Notification polling
    const notificationTrigger = $('.notification-trigger');
    if (notificationTrigger) {
        const countEl = $('[data-notification-count]');
        const dotEl = $('[data-notification-dot]');
        const listEl = $('[data-notification-list]');
        let timer = null;

        const updateBadge = (count) => {
            if (countEl) {
                countEl.textContent = String(count);
                countEl.classList.toggle('is-hidden', count <= 0);
            }
            if (dotEl) {
                dotEl.classList.toggle('is-hidden', count <= 0);
            }
        };

        const renderRecent = (items) => {
            if (!listEl) return;
            listEl.innerHTML = '';
            if (!items || items.length === 0) {
                const empty = document.createElement('div');
                empty.className = 'notification-empty';
                const icon = document.createElement('i');
                icon.className = 'bi bi-bell-slash';
                const text = document.createElement('span');
                text.textContent = 'No notifications yet.';
                empty.append(icon, text);
                listEl.appendChild(empty);
                return;
            }

            items.forEach((item) => {
                let target = '/notifications';
                if (item.alert_id) target = '/alerts/' + item.alert_id;
                else if (item.work_order_id) target = '/work-orders/' + item.work_order_id;

                const link = document.createElement('a');
                link.className = 'notification-item' + (item.is_read ? '' : ' is-unread');
                link.href = target;

                const iconWrap = document.createElement('span');
                iconWrap.className = 'notification-item-icon';
                const icon = document.createElement('i');
                icon.className = 'bi bi-activity';
                iconWrap.appendChild(icon);

                const body = document.createElement('span');
                body.className = 'notification-item-body';
                const title = document.createElement('strong');
                title.textContent = escapeText(item.title);
                const message = document.createElement('span');
                message.textContent = escapeText(item.message);
                const time = document.createElement('small');
                time.textContent = timeAgo(item.created_at);
                body.append(title, message, time);

                link.append(iconWrap, body);
                listEl.appendChild(link);
            });
        };

        const refreshNotifications = async () => {
            try {
                const response = await fetch('/api/notifications', {
                    headers: { 'Accept': 'application/json' },
                    credentials: 'same-origin'
                });
                if (response.status === 401) {
                    window.location.href = '/login';
                    return;
                }
                if (!response.ok) return;
                const data = await response.json();
                if (!data.ok) return;
                updateBadge(Number(data.unread || 0));
                renderRecent(data.recent || []);
            } catch (error) {
                // Silent; next poll will retry.
            }
        };

        const startPolling = () => {
            if (timer) window.clearInterval(timer);
            timer = window.setInterval(() => {
                if (!document.hidden) refreshNotifications();
            }, 30000);
        };

        refreshNotifications();
        startPolling();
        document.addEventListener('visibilitychange', () => {
            if (!document.hidden) refreshNotifications();
        });
    }

    // Small count-up treatment for dashboard values (decorative only)
    const countUps = $$('[data-count-up]');
    countUps.forEach((el) => {
        const raw = Number(el.dataset.countUp);
        if (!Number.isFinite(raw) || raw <= 0) return;
        const suffix = el.dataset.suffix || '';
        const duration = 520;
        const started = performance.now();
        const step = (now) => {
            const progress = Math.min(1, (now - started) / duration);
            const eased = 1 - Math.pow(1 - progress, 3);
            el.textContent = Math.round(raw * eased).toLocaleString() + suffix;
            if (progress < 1) window.requestAnimationFrame(step);
        };
        window.requestAnimationFrame(step);
    });
})();

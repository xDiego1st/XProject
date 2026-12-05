/**
 * Global Persistent Scheduler Task Dock (Scheduler Task V.1.0)
 *
 * Persists across wire:navigate transitions, page reloads, and logins.
 * Polls lightweight JSON ONLY while active (running/retrying) tasks exist.
 */
export function schedulerTaskDock(wire, initialTasks = null, initialActiveToken = null, startCollapsed = null) {
    return {
        tasks: Array.isArray(initialTasks) ? initialTasks : [],
        activeToken: initialActiveToken || null,
        minimized: startCollapsed !== false,
        pollTimer: null,
        polling: false,
        autoDownloaded: {},
        knownRunning: {},
        busyToken: null,
        busyAction: null,
        confirmingCancelToken: null,
        confirmTimer: null,

        init() {
            window.__appGlobalSchedulerDockActive = true;

            if (!Array.isArray(initialTasks) && this.$el && this.$el.dataset) {
                try {
                    const parsed = JSON.parse(this.$el.dataset.initialTasks || '[]');
                    this.tasks = Array.isArray(parsed) ? parsed : [];
                } catch (e) {
                    this.tasks = [];
                }
                this.activeToken = this.$el.dataset.initialActiveToken || null;
                this.minimized = this.$el.dataset.startCollapsed !== '0';
            }

            this.syncKnownRunning();
            this.ensureActiveToken();

            if (this.$wire && typeof this.$wire.watch === 'function') {
                this.$wire.watch('tasks', (nextTasks) => {
                    if (Array.isArray(nextTasks)) {
                        this.tasks = nextTasks;
                        this.ensureActiveToken();
                        this.syncKnownRunning();
                        if (this.hasRunning()) {
                            this.startPolling();
                        } else {
                            this.stopPolling();
                        }
                    }
                });
            }

            if (this.hasRunning()) {
                this.startPolling();
            }
        },

        destroy() {
            this.stopPolling();
            if (this.confirmTimer) {
                clearTimeout(this.confirmTimer);
                this.confirmTimer = null;
            }
        },

        // ------------------------------------------------------------------
        // CSP-Safe Computed & Presentation Helpers for Blade Bindings
        // ------------------------------------------------------------------
        hasTasks() {
            return Array.isArray(this.tasks) && this.tasks.length > 0;
        },

        hasActiveTask() {
            return Boolean(this.activeTask());
        },

        isExpanded() {
            return !this.minimized;
        },

        isMinimized() {
            return Boolean(this.minimized);
        },

        dockSizeClass() {
            return this.minimized ? 'widget-minimized' : 'widget-expanded';
        },

        hasMultipleTasks() {
            return Array.isArray(this.tasks) && this.tasks.length > 1;
        },

        taskCountBadgeText() {
            const len = Array.isArray(this.tasks) ? this.tasks.length : 0;
            return len + ' Tugas';
        },

        activeIndicatorClass() {
            const t = this.activeTask();
            if (!t) return '';
            if (t.status === 'done') return 'is-done';
            if (t.status === 'failed') return 'is-failed';
            if (t.status === 'retrying') return 'is-retrying';
            if (t.status === 'cancelled') return 'is-cancelled';
            if (t.status === 'running' && t.is_stalled) return 'is-stalled';
            return '';
        },

        activeTitle() {
            const t = this.activeTask();
            return t ? (t.title || 'Scheduler Task V.1.0') : '';
        },

        activeSubtitle() {
            const t = this.activeTask();
            return t ? (t.display_message || t.message || '') : '';
        },

        hasAttemptBadge() {
            const t = this.activeTask();
            if (!t) return false;
            return (Number(t.attempt) || 1) > 1 || t.status === 'retrying';
        },

        activeAttemptBadgeText() {
            const t = this.activeTask();
            if (!t) return '';
            const attempt = Number(t.attempt) || 1;
            const maxRetries = Number(t.max_retries) || 0;
            return 'Percobaan ' + attempt + (maxRetries > 0 ? '/' + (maxRetries + 1) : '');
        },

        isActiveStalled() {
            const t = this.activeTask();
            return Boolean(t && t.status === 'running' && t.is_stalled);
        },

        activeStallReason() {
            const t = this.activeTask();
            return (t && t.stall_reason)
                ? t.stall_reason
                : 'Belum ada respons worker. Anda dapat membatalkan atau mencoba ulang tugas ini.';
        },

        isActiveRetrying() {
            const t = this.activeTask();
            return Boolean(t && t.status === 'retrying');
        },

        activeRetryReason() {
            const t = this.activeTask();
            return (t && t.last_error)
                ? t.last_error
                : 'Mencoba ulang eksekusi tugas setelah batas waktu sebelumnya terlampaui.';
        },

        activePercentText() {
            const t = this.activeTask();
            return (t ? (Number(t.percent) || 0) : 0) + '%';
        },

        activeProgressFillClass() {
            return this.activeIndicatorClass();
        },

        activeProgressWidthStyle() {
            const t = this.activeTask();
            const pct = t ? (Number(t.percent) || 0) : 0;
            return 'width: ' + pct + '%';
        },

        isActiveRunningOrRetrying() {
            const t = this.activeTask();
            return Boolean(t && this.isActiveStatus(t.status));
        },

        isNotActiveStatus() {
            return !this.isActiveRunningOrRetrying();
        },

        activeDoneFormatted() {
            const t = this.activeTask();
            return this.formattedNumber(t ? t.done : 0);
        },

        activeTotalFormatted() {
            const t = this.activeTask();
            return this.formattedNumber(t ? t.total : 0);
        },

        isConfirmingCancel() {
            const t = this.activeTask();
            return Boolean(t && this.confirmingCancelToken === t.token);
        },

        isNotConfirmingCancel() {
            return !this.isConfirmingCancel();
        },

        isBusyOnActive() {
            const t = this.activeTask();
            return Boolean(t && this.busyToken === t.token);
        },

        canShowStalledRetry() {
            const t = this.activeTask();
            return Boolean(t && t.is_stalled && t.can_retry);
        },

        isBusyRetrying() {
            const t = this.activeTask();
            return Boolean(t && this.busyToken === t.token && this.busyAction === 'retry');
        },

        isNotBusyRetrying() {
            return !this.isBusyRetrying();
        },

        isBusyCancelling() {
            const t = this.activeTask();
            return Boolean(t && this.busyToken === t.token && this.busyAction === 'cancel');
        },

        isNotBusyCancelling() {
            return !this.isBusyCancelling();
        },

        canShowDownload() {
            const t = this.activeTask();
            return Boolean(t && t.status === 'done' && t.has_download && t.download_url);
        },

        activeDownloadUrl() {
            const t = this.activeTask();
            return t && t.download_url ? t.download_url : '#';
        },

        canShowManualRetry() {
            const t = this.activeTask();
            return Boolean(t && (t.status === 'failed' || t.status === 'cancelled') && t.can_retry);
        },

        canShowNavigateSource() {
            return this.canNavigateToSource(this.activeTask());
        },

        activeSourceUrl() {
            const t = this.activeTask();
            return t && t.source_url ? t.source_url : '#';
        },

        activeDismissLabel() {
            const t = this.activeTask();
            if (!t) return 'SELESAI / TUTUP';
            if (t.status === 'failed') return 'TUTUP LOG GAGAL';
            if (t.status === 'cancelled') return 'TUTUP LOG BATAL';
            return 'SELESAI / TUTUP';
        },

        activeDismissBtnClass() {
            const t = this.activeTask();
            if (!t) return '';
            if (t.status === 'failed') return 'bg-danger';
            if (t.status === 'cancelled') return 'is-cancelled-btn';
            return '';
        },

        hasMultipleFinished() {
            return this.finishedCount() > 1;
        },

        capsuleCircleActiveClass() {
            return this.activeIndicatorClass();
        },

        capsuleStrokeDasharray() {
            const t = this.activeTask();
            return (t ? (Number(t.percent) || 0) : 0) + ', 100';
        },

        capsuleStatusBadgeClass() {
            const t = this.activeTask();
            if (!t) return 'is-running';
            if (t.status === 'retrying' || (t.status === 'running' && t.is_stalled)) return 'is-retrying';
            if (t.status === 'done') return 'is-done';
            if (t.status === 'failed') return 'is-failed';
            if (t.status === 'cancelled') return 'is-cancelled';
            return 'is-running';
        },

        capsuleStatusText() {
            return this.capsuleStatusLabel(this.activeTask());
        },

        hasExtraTasks() {
            return Array.isArray(this.tasks) && this.tasks.length > 1;
        },

        extraTasksBadgeText() {
            const len = Array.isArray(this.tasks) ? this.tasks.length : 0;
            return len > 1 ? '+' + (len - 1) : '';
        },

        canDismissFromCapsule() {
            const t = this.activeTask();
            return Boolean(t && !this.isActiveStatus(t.status) && !this.hasRunning());
        },

        pillItemClass(taskItem) {
            const active = this.activeTask();
            return active && taskItem && taskItem.token === active.token ? 'is-active' : '';
        },

        pillDotClass(taskItem) {
            if (!taskItem) return 'is-running';
            if (taskItem.status === 'retrying') return 'is-retrying';
            if (taskItem.status === 'done') return 'is-done';
            if (taskItem.status === 'failed') return 'is-failed';
            if (taskItem.status === 'cancelled') return 'is-cancelled';
            return 'is-running';
        },

        selectTaskItem(taskItem) {
            if (taskItem && taskItem.token) {
                this.selectTask(taskItem.token);
            }
        },

        retryActiveTask() {
            const t = this.activeTask();
            if (t && t.token) {
                this.retry(t.token);
            }
        },

        requestCancelActiveTask() {
            const t = this.activeTask();
            if (t && t.token) {
                this.requestCancel(t.token);
            }
        },

        confirmCancelActiveTask() {
            const t = this.activeTask();
            if (t && t.token) {
                this.confirmCancel(t.token);
            }
        },

        dismissActiveTask() {
            const t = this.activeTask();
            if (t && t.token) {
                this.dismiss(t.token);
            }
        },

        dismissTaskFromCapsule() {
            const t = this.activeTask();
            if (t && t.token) {
                this.dismiss(t.token);
            }
        },

        handleExternalSync() {
            this.tick(null);
        },

        isActiveStatus(status) {
            return status === 'running' || status === 'retrying';
        },

        capsuleStatusLabel(task) {
            if (!task) return '';
            if (task.status === 'retrying') return 'COBA ULANG';
            if (task.status === 'running') return task.is_stalled ? 'MACET' : 'BERJALAN';
            if (task.status === 'failed') return 'GAGAL';
            if (task.status === 'cancelled') return 'DIBATALKAN';
            if (task.has_download) return 'UNDUH FILE';
            return 'SELESAI';
        },

        startPolling() {
            if (this.pollTimer) {
                return;
            }
            this.pollTimer = setInterval(() => this.tick(), 2000);
        },

        stopPolling() {
            if (this.pollTimer) {
                clearInterval(this.pollTimer);
                this.pollTimer = null;
            }
        },

        syncKnownRunning() {
            const nextKnown = {};
            for (const task of this.tasks) {
                if (task && task.token && this.isActiveStatus(task.status)) {
                    nextKnown[task.token] = true;
                }
            }
            this.knownRunning = nextKnown;
        },

        ensureActiveToken() {
            if (!Array.isArray(this.tasks) || this.tasks.length === 0) {
                this.activeToken = null;
                return;
            }

            if (this.activeToken && this.tasks.some((t) => t.token === this.activeToken)) {
                return;
            }

            const firstActive = this.tasks.find((t) => this.isActiveStatus(t.status));
            this.activeToken = firstActive ? firstActive.token : this.tasks[0].token;
        },

        activeTask() {
            if (!Array.isArray(this.tasks) || this.tasks.length === 0) {
                return null;
            }
            return this.tasks.find((t) => t.token === this.activeToken) || this.tasks[0];
        },

        hasRunning() {
            return Array.isArray(this.tasks) && this.tasks.some((t) => this.isActiveStatus(t.status));
        },

        runningCount() {
            if (!Array.isArray(this.tasks)) return 0;
            return this.tasks.filter((t) => this.isActiveStatus(t.status)).length;
        },

        finishedCount() {
            if (!Array.isArray(this.tasks)) return 0;
            return this.tasks.filter((t) => !this.isActiveStatus(t.status)).length;
        },

        selectTask(token) {
            this.activeToken = token;
            this.abortCancelConfirm();
        },

        toggleMinimize() {
            this.minimized = !this.minimized;
            if (this.minimized) {
                this.abortCancelConfirm();
            }
        },

        formattedNumber(value) {
            return new Intl.NumberFormat('id-ID').format(Number(value) || 0);
        },

        handleExternalStart(eventOrDetail) {
            const detail = eventOrDetail && eventOrDetail.detail ? eventOrDetail.detail : eventOrDetail;
            const startedToken = detail && detail.token ? detail.token : null;
            if (startedToken) {
                this.activeToken = startedToken;
                this.knownRunning[startedToken] = true;
            }
            this.minimized = false;
            this.tick(startedToken);
            this.startPolling();
        },

        handlePageNavigated() {
            this.minimized = true;
            this.abortCancelConfirm();
            if (this.tasks.length > 0 || this.hasRunning()) {
                this.tick(null);
            }
        },

        requestCancel(token) {
            if (!token || this.busyToken === token) return;
            this.confirmingCancelToken = token;
            if (this.confirmTimer) {
                clearTimeout(this.confirmTimer);
            }
            this.confirmTimer = setTimeout(() => {
                if (this.confirmingCancelToken === token) {
                    this.confirmingCancelToken = null;
                }
            }, 6000);
        },

        abortCancelConfirm() {
            this.confirmingCancelToken = null;
            if (this.confirmTimer) {
                clearTimeout(this.confirmTimer);
                this.confirmTimer = null;
            }
        },

        async confirmCancel(token) {
            if (!token || !wire || typeof wire.cancelTask !== 'function') {
                return;
            }
            this.abortCancelConfirm();
            this.busyToken = token;
            this.busyAction = 'cancel';

            try {
                const res = await wire.cancelTask(token);
                if (res && res.task) {
                    this.upsertTask(res.task);
                } else {
                    await this.tick(token);
                }
                this.syncKnownRunning();
                if (!this.hasRunning()) {
                    this.stopPolling();
                }
            } catch {
                await this.tick(token);
            } finally {
                this.busyToken = null;
                this.busyAction = null;
            }
        },

        async retry(token) {
            if (!token || !wire || typeof wire.retryTask !== 'function') {
                return;
            }
            this.abortCancelConfirm();
            this.busyToken = token;
            this.busyAction = 'retry';

            try {
                const res = await wire.retryTask(token);
                if (res && res.task) {
                    this.upsertTask(res.task);
                }
                this.activeToken = token;
                this.minimized = false;
                this.syncKnownRunning();
                this.startPolling();
                await this.tick(token);
            } catch {
                await this.tick(token);
            } finally {
                this.busyToken = null;
                this.busyAction = null;
            }
        },

        upsertTask(updatedTask) {
            if (!updatedTask || !updatedTask.token) return;
            const idx = this.tasks.findIndex((t) => t.token === updatedTask.token);
            if (idx >= 0) {
                this.tasks.splice(idx, 1, updatedTask);
            } else {
                this.tasks.unshift(updatedTask);
            }
        },

        triggerBrowserDownload(url) {
            if (!url) return;
            try {
                const link = document.createElement('a');
                link.href = url;
                link.setAttribute('download', '');
                link.style.display = 'none';
                document.body.appendChild(link);
                link.click();
                setTimeout(() => link.remove(), 1500);
            } catch {
                // Fallback via download button
            }
        },

        async tick(forceSelectToken = null) {
            if (this.polling || !wire || typeof wire.fetchTasksJson !== 'function') {
                return;
            }

            this.polling = true;
            try {
                const res = await wire.fetchTasksJson();
                if (!res || !Array.isArray(res.tasks)) {
                    return;
                }

                const prevRunning = { ...this.knownRunning };
                this.tasks = res.tasks;

                if (forceSelectToken && this.tasks.some((t) => t.token === forceSelectToken)) {
                    this.activeToken = forceSelectToken;
                } else {
                    this.ensureActiveToken();
                }

                const newlyFinished = [];
                for (const task of this.tasks) {
                    if (!task || !task.token) continue;
                    if (prevRunning[task.token] && !this.isActiveStatus(task.status)) {
                        newlyFinished.push(task.token);

                        if (
                            task.status === 'done'
                            && task.has_download
                            && task.download_url
                            && !this.autoDownloaded[task.token]
                        ) {
                            this.autoDownloaded[task.token] = true;
                            this.triggerBrowserDownload(task.download_url);
                        }
                    }
                }

                this.syncKnownRunning();

                if (this.hasRunning()) {
                    this.startPolling();
                } else {
                    this.stopPolling();
                }

                if (newlyFinished.length > 0 && typeof wire.syncCompletedTasks === 'function') {
                    await wire.syncCompletedTasks(newlyFinished);
                }
            } catch {
                // Ignore transient network errors
            } finally {
                this.polling = false;
            }
        },

        async dismiss(token) {
            if (!token || !wire || typeof wire.dismissTask !== 'function') {
                return;
            }
            const target = this.tasks.find((t) => t.token === token);
            if (target && this.isActiveStatus(target.status)) {
                return;
            }

            this.tasks = this.tasks.filter((t) => t.token !== token);
            this.ensureActiveToken();

            try {
                await wire.dismissTask(token);
            } catch {
                this.tick(null);
            }
        },

        async dismissAllFinished() {
            if (!wire || typeof wire.dismissAllFinished !== 'function') {
                return;
            }
            this.tasks = this.tasks.filter((t) => this.isActiveStatus(t.status));
            this.ensureActiveToken();

            try {
                await wire.dismissAllFinished();
            } catch {
                this.tick(null);
            }
        },

        canNavigateToSource(task) {
            if (!task || !task.source_url) return false;
            try {
                const targetUrl = new URL(task.source_url, window.location.origin);
                const currentUrl = new URL(window.location.href);
                return (targetUrl.pathname + targetUrl.search) !== (currentUrl.pathname + currentUrl.search);
            } catch {
                return false;
            }
        },
    };
}

document.addEventListener('DOMContentLoaded', () => {
    const logContainer = document.getElementById('log-container');
    const logOutput = document.getElementById('log-output');

    if (!logContainer || !logOutput) {
        return;
    }

    const logUrl = logContainer.getAttribute('data-log-url');
    const refreshRateMs = 1000;
    let timerId = null;

    async function refreshLogs() {
        if (!logUrl) {
            return;
        }
        try {
            const response = await fetch(logUrl, { cache: 'no-store' });
            if (!response.ok) {
                throw new Error(`HTTP ${response.status}`);
            }

            const payload = await response.json();
            if (Array.isArray(payload.logs)) {
                logOutput.textContent = payload.logs.join('\n') || 'No logs yet...';
                logOutput.scrollTop = logOutput.scrollHeight;
            }
        } catch (error) {
            logOutput.textContent = `Log fetch failed: ${error.message}`;
        }
    }

    refreshLogs();
    timerId = setInterval(refreshLogs, refreshRateMs);

    window.addEventListener('beforeunload', () => {
        if (timerId) {
            clearInterval(timerId);
        }
    });
});

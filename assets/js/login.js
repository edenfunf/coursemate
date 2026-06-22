/* =================================================================
   login.js — 真實登入流程
   送出學號/密碼 → 後端 OCR 自動處理驗證碼、登入 ULearn 並同步課程
   → 期間顯示同步動畫，成功導向 dashboard，失敗顯示錯誤。
   ================================================================= */
(function () {
    'use strict';

    const form = document.getElementById('loginForm');
    const overlay = document.getElementById('syncOverlay');
    if (!form || !overlay) return;

    const steps = overlay.querySelectorAll('.sync-step');
    const errBox = document.getElementById('loginError');
    const btn = document.getElementById('loginBtn');

    function showError(msg) {
        if (!errBox) return;
        errBox.hidden = false;
        errBox.querySelector('span').textContent = msg;
    }
    function clearError() {
        if (errBox) errBox.hidden = true;
    }

    // 同步動畫：依序點亮三個步驟，並在等待後端時持續循環最後一步
    let stepTimers = [];
    function startSyncAnimation() {
        const timings = [0, 1400, 2800];
        steps.forEach((step, i) => {
            stepTimers.push(setTimeout(() => {
                steps.forEach((s, j) => {
                    if (j < i) {
                        s.classList.add('done');
                        s.classList.remove('active');
                        const ico = s.querySelector('.s-ico i');
                        if (ico) ico.className = 'bi bi-check-lg';
                    }
                });
                step.classList.add('active');
            }, timings[i]));
        });
    }
    function finishSyncAnimation() {
        stepTimers.forEach(clearTimeout);
        steps.forEach((s) => {
            s.classList.add('done');
            s.classList.remove('active');
            const ico = s.querySelector('.s-ico i');
            if (ico) ico.className = 'bi bi-check-lg';
        });
    }
    function resetOverlay() {
        stepTimers.forEach(clearTimeout);
        stepTimers = [];
        overlay.classList.remove('show');
        steps.forEach((s) => s.classList.remove('done', 'active'));
    }

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        clearError();

        const sid = document.getElementById('studentId');
        const pwd = document.getElementById('password');
        if (!sid.value.trim() || !pwd.value.trim()) {
            (sid.value.trim() ? pwd : sid).focus();
            showError('請輸入學號與密碼');
            return;
        }

        overlay.classList.add('show');
        startSyncAnimation();
        if (btn) btn.disabled = true;

        try {
            const body = new URLSearchParams({
                action: 'login',
                studentId: sid.value.trim(),
                password: pwd.value,
            });
            const resp = await fetch('login.php', {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                body,
            });
            const data = await resp.json();

            if (data.ok) {
                finishSyncAnimation();
                setTimeout(() => { window.location.href = 'dashboard.php'; }, 600);
            } else {
                resetOverlay();
                if (btn) btn.disabled = false;
                showError(data.error || '登入失敗，請稍後再試');
            }
        } catch (err) {
            resetOverlay();
            if (btn) btn.disabled = false;
            showError('連線發生問題，請稍後再試');
        }
    });
})();

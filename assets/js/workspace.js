/* =================================================================
   workspace.js — AI 學習工作台互動（真實 OpenAI）
   - 模式切換（問答 / 白話教學 / 考前衝刺 / 出題練習）
   - 送出問題 → 後端呼叫 OpenAI → 即時回覆
   - 考前救命包 Modal、加入複習清單 Toast
   ================================================================= */
(function () {
    'use strict';

    const CTX = window.WS_CTX || { courseName: '這門課', chapter: '', userName: '你', userAvatar: '你' };

    const chatInner = document.getElementById('chatInner');
    const wsChat = document.getElementById('wsChat');
    const input = document.getElementById('wsInput');
    const sendBtn = document.getElementById('wsSend');
    const modeSwitch = document.getElementById('modeSwitch');
    const modeTitle = document.getElementById('modeTitle');
    const modeSub = document.getElementById('modeSub');
    const modeIcon = document.getElementById('modeIcon');

    /* ---------- 模式設定（開場文字依真實課程，不再寫死 Stack/Queue）---------- */
    const MODES = {
        qa: {
            title: '問答模式', icon: 'bi-chat-dots',
            sub: `針對「${CTX.courseName}」的內容自由提問`,
            intro: `你現在處於<b>問答模式</b>。直接問我這門課的任何問題，我會依「${CTX.courseName}」的章節主題回答你。`
        },
        explain: {
            title: '白話教學模式', icon: 'bi-lightbulb',
            sub: `正在根據「${CTX.courseName}」的課程內容進行教學`,
            intro: `切換到<b>白話教學模式</b>。告訴我你想懂的主題或章節，我會用生活化的比喻一步步拆解給你聽。`
        },
        sprint: {
            title: '考前衝刺模式', icon: 'bi-lightning-charge',
            sub: `濃縮「${CTX.courseName}」高機率考點，幫你快速複習`,
            intro: `進入<b>考前衝刺模式</b>。跟我說你要衝刺哪個章節，我幫你把最可能考的重點濃縮成精華。`
        },
        practice: {
            title: '出題練習模式', icon: 'bi-pencil-square',
            sub: '根據章節主題即時出題，邊做邊檢查理解程度',
            intro: `切換到<b>出題練習模式</b>。跟我說「出一題（某章節）」，我就依這門課的內容出題給你練習並附解析。`
        }
    };

    let currentMode = 'explain';
    let history = [];   // [{role:'user'|'assistant', content:'...'}]
    let busy = false;

    /* ---------- 極簡 Markdown → HTML ---------- */
    function escapeHtml(s) {
        return s.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
    }
    function renderInline(text) {
        const lines = escapeHtml(text).split('\n');
        let html = '';
        let inList = false;
        for (const raw of lines) {
            // 標題 #, ##, ### → 粗體小標
            const h = raw.match(/^\s*#{1,6}\s+(.*)$/);
            if (h) {
                if (inList) { html += '</ul>'; inList = false; }
                html += '<div class="md-h">' + h[1].replace(/\*\*(.+?)\*\*/g, '$1') + '</div>';
                continue;
            }
            let line = raw.replace(/\*\*(.+?)\*\*/g, '<b>$1</b>')
                          .replace(/`([^`]+?)`/g, '<code>$1</code>');
            const m = line.match(/^\s*(?:[-*]|\d+\.)\s+(.*)$/);
            if (m) {
                if (!inList) { html += '<ul>'; inList = true; }
                html += '<li>' + m[1] + '</li>';
            } else {
                if (inList) { html += '</ul>'; inList = false; }
                if (line.trim() !== '') html += '<p>' + line + '</p>';
            }
        }
        if (inList) html += '</ul>';
        return html;
    }
    function renderMarkdown(text) {
        // 先切出 ``` 程式碼區塊（奇數段為程式碼）
        const parts = String(text).split('```');
        let html = '';
        parts.forEach((part, i) => {
            if (i % 2 === 1) {
                const code = part.replace(/^[a-zA-Z0-9_-]*\n/, '').replace(/\n$/, '');
                html += '<pre><code>' + escapeHtml(code) + '</code></pre>';
            } else if (part.trim() !== '') {
                html += renderInline(part);
            }
        });
        return html || '<p></p>';
    }

    /* ---------- DOM builders ---------- */
    function buildAiMessage(html) {
        const wrap = document.createElement('div');
        wrap.className = 'chat-msg ai';
        wrap.innerHTML = `
            <div class="c-avatar"><i class="bi bi-stars"></i></div>
            <div class="c-body">
                <div class="c-name">CourseMate AI <span class="role">· ${MODES[currentMode].title.replace('模式', '')}</span></div>
                <div class="chat-bubble">${html}</div>
            </div>`;
        return wrap;
    }

    function buildUserMessage(text) {
        const wrap = document.createElement('div');
        wrap.className = 'chat-msg user';
        wrap.innerHTML = `
            <div class="c-avatar"></div>
            <div class="c-body">
                <div class="c-name"></div>
                <div class="chat-bubble"></div>
            </div>`;
        wrap.querySelector('.c-avatar').textContent = CTX.userAvatar;
        wrap.querySelector('.c-name').textContent = CTX.userName;
        wrap.querySelector('.chat-bubble').textContent = text;
        return wrap;
    }

    function buildTyping() {
        const wrap = document.createElement('div');
        wrap.className = 'chat-msg ai';
        wrap.innerHTML = `
            <div class="c-avatar"><i class="bi bi-stars"></i></div>
            <div class="c-body">
                <div class="c-name">CourseMate AI</div>
                <div class="chat-bubble"><div class="typing"><span></span><span></span><span></span></div></div>
            </div>`;
        return wrap;
    }

    function scrollBottom() {
        wsChat.scrollTo({ top: wsChat.scrollHeight, behavior: 'smooth' });
    }

    /* ---------- 模式切換 ---------- */
    if (modeSwitch) {
        modeSwitch.addEventListener('click', (e) => {
            const btn = e.target.closest('.mode-btn');
            if (!btn || busy) return;
            const mode = btn.getAttribute('data-mode');
            if (mode === currentMode) return;
            currentMode = mode;
            history = [];   // 換模式 → 重新開始一段對話

            modeSwitch.querySelectorAll('.mode-btn').forEach((b) => b.classList.remove('active'));
            btn.classList.add('active');

            const cfg = MODES[mode];
            modeTitle.textContent = cfg.title;
            modeSub.textContent = cfg.sub;
            modeIcon.className = 'bi ' + cfg.icon;

            chatInner.innerHTML = '';
            chatInner.appendChild(buildAiMessage(cfg.intro));
            scrollBottom();
        });
    }

    /* ---------- 送出問題 → 真實 OpenAI 回覆 ---------- */
    async function sendMessage() {
        if (busy) return;
        const text = input.value.trim();
        if (!text) return;

        chatInner.appendChild(buildUserMessage(text));
        input.value = '';
        input.style.height = 'auto';
        scrollBottom();

        const typing = buildTyping();
        chatInner.appendChild(typing);
        scrollBottom();
        busy = true;
        if (sendBtn) sendBtn.disabled = true;

        try {
            const body = new URLSearchParams({
                action: 'ask',
                mode: currentMode,
                message: text,
                chapter: CTX.chapter || '',
                history: JSON.stringify(history.slice(-6)),
            });
            const resp = await fetch('workspace.php?course_id=' + encodeURIComponent(CTX.courseId), {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                body,
            });
            const data = await resp.json();
            typing.remove();

            if (data.ok) {
                chatInner.appendChild(buildAiMessage(renderMarkdown(data.reply)));
                history.push({ role: 'user', content: text });
                history.push({ role: 'assistant', content: data.reply });
            } else {
                chatInner.appendChild(buildAiMessage(
                    '<p style="color:#B91C1C">⚠️ ' + (data.error || '回覆失敗，請稍後再試') + '</p>'));
            }
        } catch (err) {
            typing.remove();
            chatInner.appendChild(buildAiMessage('<p style="color:#B91C1C">⚠️ 連線發生問題，請稍後再試</p>'));
        } finally {
            busy = false;
            if (sendBtn) sendBtn.disabled = false;
            scrollBottom();
        }
    }

    if (sendBtn) sendBtn.addEventListener('click', sendMessage);
    if (input) {
        input.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                sendMessage();
            }
        });
        input.addEventListener('input', () => {
            input.style.height = 'auto';
            input.style.height = Math.min(input.scrollHeight, 120) + 'px';
        });
    }

    /* ---------- 考前救命包 Modal（AI 即時生成）---------- */
    const rescueBtn = document.getElementById('rescueBtn');
    const rescueModal = document.getElementById('rescueModal');
    let rescueLoaded = false;
    function openModal() { rescueModal.classList.add('show'); document.body.style.overflow = 'hidden'; loadRescue(); }
    function closeModal() { rescueModal.classList.remove('show'); document.body.style.overflow = ''; }

    async function loadRescue() {
        if (rescueLoaded) return;
        rescueLoaded = true;
        const loading = document.getElementById('rescueLoading');
        const must = document.getElementById('rescueMust');
        const exam = document.getElementById('rescueExam');
        const pit = document.getElementById('rescuePitfalls');
        if (loading) loading.style.display = 'flex';

        try {
            const body = new URLSearchParams({ action: 'rescue', chapter: CTX.chapter || '' });
            const resp = await fetch('workspace.php?course_id=' + encodeURIComponent(CTX.courseId), {
                method: 'POST', headers: { 'X-Requested-With': 'XMLHttpRequest' }, body,
            });
            const data = await resp.json();
            if (loading) loading.style.display = 'none';
            if (!data.ok) { rescueLoaded = false; if (must) must.innerHTML = '<div class="rescue-item">⚠️ ' + (data.error || '產生失敗') + '</div>'; return; }

            const d = data.data || {};
            if (must) must.innerHTML = (d.must || []).map((t, i) =>
                `<div class="rescue-item"><span class="num">${i + 1}</span> ${escapeHtml(t)}</div>`).join('');
            if (exam) exam.innerHTML = (d.exam || []).map((t) =>
                `<div class="rescue-item"><i class="bi bi-check-circle-fill ck"></i> ${escapeHtml(t)}</div>`).join('');
            if (pit) pit.innerHTML = (d.pitfalls || []).map((t) =>
                `<div class="rescue-item"><i class="bi bi-x-circle-fill" style="color:#EF4444;flex-shrink:0;margin-top:2px"></i> ${escapeHtml(t)}</div>`).join('');
        } catch (e) {
            rescueLoaded = false;
            if (loading) loading.style.display = 'none';
            if (must) must.innerHTML = '<div class="rescue-item">⚠️ 連線發生問題，請稍後再試</div>';
        }
    }

    if (rescueBtn) rescueBtn.addEventListener('click', openModal);
    if (rescueModal) {
        rescueModal.addEventListener('click', (e) => {
            if (e.target === rescueModal || e.target.closest('[data-close]')) closeModal();
        });
        document.addEventListener('keydown', (e) => { if (e.key === 'Escape') closeModal(); });
    }

    /* ---------- 加入複習清單 Toast ---------- */
    const addBtn = document.getElementById('addReviewBtn');
    const toast = document.getElementById('toast');
    function showToast(msg) {
        document.getElementById('toastMsg').textContent = msg;
        toast.style.opacity = '1';
        toast.style.transform = 'translateX(-50%) translateY(0)';
        setTimeout(() => {
            toast.style.opacity = '0';
            toast.style.transform = 'translateX(-50%) translateY(20px)';
        }, 2200);
    }
    if (addBtn) addBtn.addEventListener('click', () => {
        addBtn.innerHTML = '<i class="bi bi-check2"></i> 已加入複習清單';
        showToast('已加入複習清單');
        setTimeout(() => { addBtn.innerHTML = '<i class="bi bi-bookmark-plus"></i> 加入複習清單'; }, 2400);
    });
})();

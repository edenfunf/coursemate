/* =================================================================
   quiz.js — 一題一題互動測驗
   題庫由 quiz.php 透過 window.QUIZ_DATA 注入
   ================================================================= */
(function () {
    'use strict';

    const QUIZ = window.QUIZ_DATA || [];
    const COURSE_ID = window.COURSE_ID || 1;
    const COURSE_NAME = window.COURSE_NAME || '這門課';
    const total = QUIZ.length;
    const KEYS = ['A', 'B', 'C', 'D'];

    const stage = document.getElementById('quizStage');
    const card = document.getElementById('quizCard');
    const bar = document.getElementById('qBar');
    const curEl = document.getElementById('qCur');
    const scoreLive = document.getElementById('qScoreLive');
    const nextBtn = document.getElementById('nextBtn');
    const resultBox = document.getElementById('quizResult');

    let idx = 0;
    let answered = false;
    let correctCount = 0;
    const wrongList = [];

    /* ---------- 渲染單一題目 ---------- */
    function renderQuestion() {
        const q = QUIZ[idx];
        answered = false;
        nextBtn.disabled = true;
        nextBtn.innerHTML = (idx === total - 1)
            ? '看結果 <i class="bi bi-flag"></i>'
            : '下一題 <i class="bi bi-arrow-right"></i>';

        curEl.textContent = idx + 1;
        bar.style.width = ((idx + 1) / total * 100) + '%';

        const optsHtml = q.options.map((opt, i) => `
            <button class="quiz-opt" data-i="${i}">
                <span class="opt-key">${KEYS[i]}</span>
                <span class="opt-text">${opt}</span>
                <i class="bi opt-mark"></i>
            </button>`).join('');

        card.classList.remove('swap');
        void card.offsetWidth; // 重觸發動畫
        card.classList.add('swap');
        card.innerHTML = `
            <div class="quiz-qnum"><i class="bi bi-patch-question-fill"></i> 問題 ${idx + 1}</div>
            <div class="quiz-q">${q.q}</div>
            <div class="quiz-options">${optsHtml}</div>
            <div class="quiz-explain" id="explain">
                <div class="qe-head"><i class="bi bi-info-circle-fill"></i> <span id="qeTitle">解析</span></div>
                <p id="qeText"></p>
            </div>`;

        card.querySelectorAll('.quiz-opt').forEach((btn) => {
            btn.addEventListener('click', () => selectAnswer(btn));
        });
    }

    /* ---------- 選擇答案 ---------- */
    function selectAnswer(btn) {
        if (answered) return;
        answered = true;
        const chosen = parseInt(btn.getAttribute('data-i'), 10);
        const q = QUIZ[idx];
        const correct = q.answer;
        const opts = card.querySelectorAll('.quiz-opt');

        opts.forEach((o, i) => {
            o.disabled = true;
            const mark = o.querySelector('.opt-mark');
            if (i === correct) {
                o.classList.add('correct');
                mark.classList.add('bi-check-circle-fill');
            }
            if (i === chosen && chosen !== correct) {
                o.classList.add('wrong');
                mark.classList.add('bi-x-circle-fill');
            }
        });

        const explain = document.getElementById('explain');
        const qeTitle = document.getElementById('qeTitle');
        const qeText = document.getElementById('qeText');

        if (chosen === correct) {
            correctCount++;
            explain.classList.remove('is-wrong');
            qeTitle.textContent = '答對了！';
            qeText.innerHTML = q.explain;
        } else {
            wrongList.push({ q: q.q, correct: KEYS[correct] + '. ' + q.options[correct], explain: q.explain });
            explain.classList.add('is-wrong');
            qeTitle.textContent = '答錯了，正確答案是 ' + KEYS[correct];
            qeText.innerHTML = '<span class="ans-line">正確答案：' + KEYS[correct] + '. ' + q.options[correct] + '</span>' + q.explain;
        }
        explain.classList.add('show');
        scoreLive.textContent = '已答對 ' + correctCount + ' 題';
        nextBtn.disabled = false;
    }

    /* ---------- 下一題 / 結果 ---------- */
    nextBtn.addEventListener('click', () => {
        if (!answered) return;
        if (idx < total - 1) {
            idx++;
            renderQuestion();
            window.scrollTo({ top: 0, behavior: 'smooth' });
        } else {
            showResult();
        }
    });

    /* ---------- 結果卡 ---------- */
    function showResult() {
        const pct = Math.round(correctCount / total * 100);
        const wrong = total - correctCount;

        // 依分數給回饋
        let title, sub;
        if (pct >= 80) { title = '表現優異！'; sub = '你已經相當掌握「' + COURSE_NAME + '」這次測驗涵蓋的重點。'; }
        else if (pct >= 60) { title = '不錯，再補強一點'; sub = '基本觀念沒問題，針對答錯的題目再加強即可。'; }
        else { title = '需要再複習一下'; sub = '建議回到 AI 工作區開啟白話教學，把觀念重新理解一遍。'; }

        const circ = 2 * Math.PI * 65; // r=65
        const offset = circ * (1 - pct / 100);

        const wrongHtml = wrongList.length
            ? `<div class="res-wrong">
                 <h4><i class="bi bi-exclamation-triangle-fill"></i> 答錯題目（${wrongList.length}）</h4>
                 ${wrongList.map((w) => `<div class="res-wrong-item"><i class="bi bi-x-circle-fill"></i><div>${w.q}<br><span style="color:#10B981;font-weight:600">正解：${w.correct}</span></div></div>`).join('')}
               </div>`
            : `<div class="res-wrong"><h4><i class="bi bi-trophy-fill" style="color:#10B981"></i> 全部答對，太厲害了！</h4></div>`;

        stage.style.display = 'none';
        resultBox.style.display = 'block';
        resultBox.innerHTML = `
            <div class="quiz-result">
                <div class="result-ring">
                    <svg width="150" height="150" viewBox="0 0 150 150">
                        <circle class="ring-bg" cx="75" cy="75" r="65"></circle>
                        <circle class="ring-fg" cx="75" cy="75" r="65"
                            stroke="${pct >= 60 ? '#2563EB' : '#F59E0B'}"
                            stroke-dasharray="${circ}" stroke-dashoffset="${circ}" id="ringFg"></circle>
                    </svg>
                    <div class="ring-text"><div class="sc">${pct}<span style="font-size:18px">%</span></div><div class="lb">正確率</div></div>
                </div>
                <h2>${title}</h2>
                <p class="res-sub">${sub}</p>

                <div class="res-stats">
                    <div class="res-stat"><div class="n">${total}</div><div class="l">總題數</div></div>
                    <div class="res-stat ok"><div class="n">${correctCount}</div><div class="l">答對</div></div>
                    <div class="res-stat no"><div class="n">${wrong}</div><div class="l">答錯</div></div>
                </div>

                ${wrongHtml}

                <div class="res-suggest">
                    <i class="bi bi-stars rs-ico"></i>
                    <div class="rs-body">
                        <strong>AI 建議</strong>
                        <p>${wrong > 0 ? '針對上面答錯的題目所屬主題再複習一次' : '表現很好，可以挑戰更進階的章節'}。可回到 AI 工作區開啟白話教學，再回來重新測驗驗收成效。</p>
                    </div>
                </div>

                <div class="res-actions">
                    <a href="course.php?id=${COURSE_ID}" class="btn btn-secondary btn-lg"><i class="bi bi-arrow-left"></i> 回到課程頁</a>
                    <a href="analytics.php" class="btn btn-secondary btn-lg"><i class="bi bi-graph-up"></i> 查看弱點分析</a>
                    <button class="btn btn-primary btn-lg" onclick="location.reload()"><i class="bi bi-arrow-repeat"></i> 再測一次</button>
                </div>
            </div>`;

        window.scrollTo({ top: 0, behavior: 'smooth' });
        // 環形動畫
        requestAnimationFrame(() => {
            setTimeout(() => {
                const ring = document.getElementById('ringFg');
                if (ring) ring.style.strokeDashoffset = offset;
            }, 200);
        });
    }

    /* ---------- 啟動 ---------- */
    if (total > 0) renderQuestion();
})();

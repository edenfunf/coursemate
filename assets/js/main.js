/* =================================================================
   main.js — 全站共用互動
   - 進場 reveal 動畫
   - 數字滾動
   - 進度條填滿
   - 行動版選單
   ================================================================= */
(function () {
    'use strict';

    /* ---------- 進場 reveal（IntersectionObserver） ---------- */
    const reveals = document.querySelectorAll('.reveal');
    if ('IntersectionObserver' in window && reveals.length) {
        const io = new IntersectionObserver((entries) => {
            entries.forEach((e) => {
                if (e.isIntersecting) {
                    e.target.classList.add('in');
                    io.unobserve(e.target);
                }
            });
        }, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });
        reveals.forEach((el) => io.observe(el));
    } else {
        reveals.forEach((el) => el.classList.add('in'));
    }

    /* ---------- 數字滾動動畫 ---------- */
    function animateCount(el) {
        const target = parseFloat(el.getAttribute('data-count'));
        const suffix = el.getAttribute('data-suffix') || '';
        const isFloat = !Number.isInteger(target);
        const dur = 1000;
        const start = performance.now();
        function tick(now) {
            const p = Math.min((now - start) / dur, 1);
            const eased = 1 - Math.pow(1 - p, 3);
            const val = target * eased;
            el.textContent = (isFloat ? val.toFixed(1) : Math.round(val)) + suffix;
            if (p < 1) requestAnimationFrame(tick);
        }
        requestAnimationFrame(tick);
    }
    const counters = document.querySelectorAll('[data-count]');
    if (counters.length) {
        const co = new IntersectionObserver((entries) => {
            entries.forEach((e) => {
                if (e.isIntersecting) { animateCount(e.target); co.unobserve(e.target); }
            });
        }, { threshold: 0.4 });
        counters.forEach((el) => co.observe(el));
    }

    /* ---------- 進度條填滿 ---------- */
    const bars = document.querySelectorAll('.progress-bar .fill[data-w]');
    if (bars.length) {
        const bo = new IntersectionObserver((entries) => {
            entries.forEach((e) => {
                if (e.isIntersecting) {
                    const w = e.target.getAttribute('data-w');
                    setTimeout(() => { e.target.style.width = w + '%'; }, 120);
                    bo.unobserve(e.target);
                }
            });
        }, { threshold: 0.3 });
        bars.forEach((el) => bo.observe(el));
    }

    /* ---------- 行動版選單 ---------- */
    const toggle = document.getElementById('navToggle');
    const links = document.getElementById('navLinks');
    if (toggle && links) {
        toggle.addEventListener('click', () => links.classList.toggle('open'));
        links.querySelectorAll('a').forEach((a) =>
            a.addEventListener('click', () => links.classList.remove('open'))
        );
    }

    /* ---------- 平滑錨點（補強，含 sticky nav 偏移） ---------- */
    document.querySelectorAll('a[href^="#"]').forEach((a) => {
        a.addEventListener('click', (ev) => {
            const id = a.getAttribute('href');
            if (id.length < 2) return;
            const target = document.querySelector(id);
            if (target) {
                ev.preventDefault();
                const y = target.getBoundingClientRect().top + window.scrollY - 80;
                window.scrollTo({ top: y, behavior: 'smooth' });
            }
        });
    });
})();

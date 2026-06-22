<?php
/**
 * footer.php
 * 共用頁尾與全站 JS。$hide_footer = true 時只輸出 JS（如 workspace 全螢幕頁面）。
 */
$hide_footer = $hide_footer ?? false;
?>
<?php if (!$hide_footer): ?>
<footer class="site-footer">
    <div class="footer-inner">
        <div class="footer-brand">
            <a href="index.php" class="brand">
                <span class="brand-mark"><i class="bi bi-stack"></i></span>
                <span class="brand-name">CourseMate <span class="brand-ai">AI</span></span>
            </a>
            <p>根據每門課的教師教材，建立真正貼近課堂與考試的個人化 AI 助教。</p>
        </div>
        <div class="footer-cols">
            <div class="footer-col">
                <h4>產品</h4>
                <a href="index.php#features">產品特色</a>
                <a href="index.php#flow">學習流程</a>
                <a href="index.php#preview">介面預覽</a>
            </div>
            <div class="footer-col">
                <h4>使用</h4>
                <a href="login.php">登入</a>
                <a href="dashboard.php">學習總覽</a>
                <a href="analytics.php">弱點分析</a>
            </div>
            <div class="footer-col">
                <h4>關於</h4>
                <a href="#">隱私權政策</a>
                <a href="#">服務條款</a>
                <a href="#">聯絡我們</a>
            </div>
        </div>
    </div>
    <div class="footer-bottom">
        <span>© 2025 CourseMate AI</span>
        <span class="footer-note">讓每一門課，都有專屬的 AI 助教</span>
    </div>
</footer>
<?php endif; ?>

<script src="assets/js/main.js"></script>
</body>
</html>

<?php
/**
 * navbar.php
 * 兩種模式：
 *   - 行銷版（首頁）：$nav_mode = 'marketing'（預設）
 *   - 應用版（登入後）：$nav_mode = 'app'，會顯示課程/分析等連結與使用者頭像
 */
$nav_mode = $nav_mode ?? 'marketing';
$active   = $active ?? '';
?>
<header class="site-nav" data-mode="<?= htmlspecialchars($nav_mode) ?>">
    <div class="nav-inner">
        <a href="<?= $nav_mode === 'app' ? 'dashboard.php' : 'index.php' ?>" class="brand">
            <span class="brand-mark"><i class="bi bi-stack"></i></span>
            <span class="brand-name">CourseMate <span class="brand-ai">AI</span></span>
        </a>

        <?php if ($nav_mode === 'marketing'): ?>
            <nav class="nav-links" id="navLinks">
                <a href="index.php#features">產品特色</a>
                <a href="index.php#flow">學習流程</a>
                <a href="index.php#preview">Demo</a>
                <a href="login.php" class="nav-cta">登入</a>
            </nav>
            <button class="nav-toggle" id="navToggle" aria-label="選單"><i class="bi bi-list"></i></button>
        <?php else: ?>
            <nav class="nav-links app-links">
                <a href="dashboard.php" class="<?= $active === 'dashboard' ? 'is-active' : '' ?>">學習總覽</a>
                <a href="course.php" class="<?= $active === 'course' ? 'is-active' : '' ?>">課程</a>
                <a href="analytics.php" class="<?= $active === 'analytics' ? 'is-active' : '' ?>">弱點分析</a>
            </nav>
            <?php $cu = function_exists('cm_user') ? cm_user() : ['name' => '同學', 'avatar' => '你']; ?>
            <div class="nav-user">
                <button class="icon-btn" aria-label="通知"><i class="bi bi-bell"></i><span class="dot"></span></button>
                <div class="user-chip">
                    <span class="avatar"><?= htmlspecialchars($cu['avatar']) ?></span>
                    <span class="user-name"><?= htmlspecialchars($cu['name']) ?></span>
                </div>
                <a href="login.php?action=logout" class="icon-btn" aria-label="登出" title="登出"><i class="bi bi-box-arrow-right"></i></a>
            </div>
        <?php endif; ?>
    </div>
</header>

<?php
require_once __DIR__ . '/includes/data.php';

if (!cm_is_authed()) { header('Location: login.php'); exit; }

$courses = cm_courses();
$id = isset($_GET['id']) ? (int) $_GET['id'] : array_key_first($courses);
$course = $courses[$id] ?? reset($courses);
$id = $course['id'];

$page_title = $course['name'];
$nav_mode = 'app';
$active = 'course';
include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/navbar.php';

// 真實章節（模組）與學習活動
$modules    = cm_course_modules($id);
$activities = cm_course_activities($id);

// 依章節組合教材列表（material 型別）
$modName = [];
foreach ($modules as $m) { $modName[$m['id']] = $m['name']; }

$materials = [];
foreach ($activities as $a) {
    if (($a['type'] ?? '') !== 'material') continue;
    $upload = $a['uploads'][0] ?? null;
    $materials[] = [
        'week'   => $modName[$a['module_id']] ?? '課程教材',
        'name'   => $a['title'] ?? '未命名教材',
        'file'   => $upload['name'] ?? '',
        'status' => ($a['published'] ?? true) ? '可閱讀' : '未發布',
        'type'   => ($a['published'] ?? true) ? 'success' : 'warning',
    ];
}

require_once __DIR__ . '/includes/ai.php';
$overview    = cm_ai_course_overview($id);   // 真實 AI：依章節生成（session 快取）
$keyPoints   = $overview['key_points'];
$predictions = $overview['predictions'];
?>

<main class="app-main page-fade">

    <div class="breadcrumb reveal">
        <a href="dashboard.php">學習總覽</a> <i class="bi bi-chevron-right"></i>
        <span><?= htmlspecialchars($course['name']) ?></span>
    </div>

    <!-- 課程標頭 -->
    <div class="course-hero reveal">
        <div class="ch-badge" style="background:<?= $course['color'] ?>"><i class="bi <?= cm_course_icon($course['name']) ?>"></i></div>
        <div class="ch-body">
            <h1><?= htmlspecialchars($course['name']) ?></h1>
            <div class="ch-meta">
                <span class="m"><i class="bi bi-person"></i> 老師：<?= htmlspecialchars($course['teacher']) ?></span>
                <span class="m"><i class="bi bi-file-earmark-text"></i> 共 <?= count($materials) ?> 份教材、<?= count($modules) ?> 個章節</span>
                <?php if (!empty($course['klass'])): ?>
                <span class="m"><i class="bi bi-people"></i> <?= htmlspecialchars($course['klass']) ?></span>
                <?php endif; ?>
            </div>
        </div>
        <div class="ch-action">
            <a href="workspace.php?course_id=<?= $id ?>" class="btn btn-primary btn-lg"><i class="bi bi-grid-1x2"></i> 進入 AI 學習工作區</a>
        </div>
    </div>

    <!-- 課程總覽：進度條 -->
    <div class="panel reveal" data-delay="1" style="margin-bottom:24px">
        <div class="panel-head">
            <h3><i class="bi bi-bar-chart-line" style="color:#2563EB"></i> 課程總覽</h3>
            <span class="hint">最近學習 <?= $course['last'] ?></span>
        </div>
        <div class="stat-row" style="grid-template-columns:repeat(4,1fr)">
            <div class="stat-card" style="box-shadow:none;border-color:var(--border-2)">
                <div class="st-n" style="color:#2563EB"><?= $course['progress'] ?>%</div>
                <div class="st-l">學習進度</div>
            </div>
            <div class="stat-card" style="box-shadow:none;border-color:var(--border-2)">
                <div class="st-n"><?= count($materials) ?></div>
                <div class="st-l">教材份數</div>
            </div>
            <div class="stat-card" style="box-shadow:none;border-color:var(--border-2)">
                <div class="st-n"><?= count($modules) ?></div>
                <div class="st-l">課程章節</div>
            </div>
            <div class="stat-card" style="box-shadow:none;border-color:var(--border-2)">
                <div class="st-n" style="color:#F59E0B"><?= $course['homeworks'] ?? 0 ?></div>
                <div class="st-l">作業數</div>
            </div>
        </div>
    </div>

    <div class="course-cols">
        <!-- 左欄：教材列表 -->
        <div>
            <div class="panel reveal">
                <div class="panel-head">
                    <h3><i class="bi bi-folder2-open" style="color:#DB2777"></i> 教材列表</h3>
                    <span class="hint"><?= count($materials) ?> 份</span>
                </div>
                <?php foreach ($materials as $m): ?>
                <div class="material-item">
                    <div class="mat-ico"><i class="bi bi-file-earmark-pdf"></i></div>
                    <div class="mat-body">
                        <div class="mat-week"><?= htmlspecialchars($m['week']) ?></div>
                        <div class="mat-name"><?= htmlspecialchars($m['name']) ?></div>
                        <div class="mat-sub">
                            <?php if (!empty($m['file'])): ?><span><?= htmlspecialchars($m['file']) ?></span><?php endif; ?>
                            <span class="mat-tag <?= $m['type'] ?>"><?= $m['status'] ?></span>
                        </div>
                    </div>
                    <div class="mat-actions">
                        <button class="btn btn-secondary btn-sm" onclick="location.href='workspace.php?course_id=<?= $id ?>'"><i class="bi bi-card-text"></i> 摘要</button>
                        <button class="btn btn-secondary btn-sm" onclick="location.href='quiz.php?course_id=<?= $id ?>'"><i class="bi bi-pencil"></i> 出題</button>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- 右欄：AI 重點整理 + 考點預測 -->
        <div>
            <div class="panel reveal" data-delay="1" style="margin-bottom:24px">
                <div class="panel-head">
                    <h3><i class="bi bi-stars" style="color:#2563EB"></i> AI 重點整理</h3>
                </div>
                <div class="kp-list">
                    <?php foreach ($keyPoints as $kp): ?>
                    <div class="kp-item">
                        <i class="bi bi-check-circle-fill kp-ico"></i>
                        <p><?= htmlspecialchars($kp) ?></p>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="panel reveal" data-delay="2">
                <div class="panel-head">
                    <h3><i class="bi bi-bullseye" style="color:#F59E0B"></i> 考點預測</h3>
                    <span class="hint">AI 預測</span>
                </div>
                <div class="exam-grid">
                    <?php foreach ($predictions as $i => $p): ?>
                    <div class="exam-card">
                        <div class="ex-num"><?= $i + 1 ?></div>
                        <div class="ex-body">
                            <div class="ex-title"><?= htmlspecialchars($p['title']) ?></div>
                            <div class="ex-note"><?= htmlspecialchars($p['note']) ?></div>
                        </div>
                        <span class="ex-level <?= $p['level'] === '高' ? 'high' : 'mid' ?>">機率<?= $p['level'] ?></span>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- 底部 CTA -->
    <div class="course-cta-bar reveal">
        <div class="cb-body">
            <h3><i class="bi bi-robot" style="color:#2563EB"></i> 準備好開始學習了嗎？</h3>
            <p>進入 AI 學習工作區，用白話教學、問答與練習題深入掌握每個章節。</p>
        </div>
        <a href="workspace.php?course_id=<?= $id ?>" class="btn btn-primary btn-lg"><i class="bi bi-arrow-right-circle"></i> 進入 AI 學習工作區</a>
    </div>

</main>

<?php include __DIR__ . '/includes/footer.php'; ?>

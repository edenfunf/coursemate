<?php
require_once __DIR__ . '/includes/data.php';

if (!cm_is_authed()) { header('Location: login.php'); exit; }

$page_title = '學習總覽';
$nav_mode = 'app';
$active = 'dashboard';
include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/navbar.php';

$user      = cm_user();
$courses   = cm_courses();
$summary   = cm_today_summary();
$weak      = cm_weak_ranking();
$recent    = cm_recent_materials();
$tasks     = cm_ai_tasks();

$totalMaterials = array_sum(array_column($courses, 'materials'));
?>

<main class="app-main page-fade">

    <!-- 頂部問候 + 今日摘要 -->
    <div class="dash-top">
        <div>
            <div class="page-head reveal">
                <div class="greet">早安，<?= htmlspecialchars($user['name']) ?></div>
                <div class="sub">這學期共有 <?= count($courses) ?> 門課，AI 已為你整理 <?= $totalMaterials ?> 份教材。</div>
            </div>

            <!-- 數據卡 -->
            <div class="stat-row">
                <div class="stat-card reveal" data-delay="1">
                    <div class="st-top">
                        <div class="st-ico"><i class="bi bi-journal-bookmark"></i></div>
                        <span class="st-trend"><i class="bi bi-arrow-up"></i> 本學期</span>
                    </div>
                    <div class="st-n" data-count="<?= count($courses) ?>">0</div>
                    <div class="st-l">同步課程</div>
                </div>
                <div class="stat-card reveal" data-delay="2">
                    <div class="st-top">
                        <div class="st-ico"><i class="bi bi-file-earmark-text"></i></div>
                        <span class="st-trend"><i class="bi bi-stars"></i> 已分析</span>
                    </div>
                    <div class="st-n" data-count="<?= $totalMaterials ?>">0</div>
                    <div class="st-l">教師教材</div>
                </div>
                <div class="stat-card reveal" data-delay="3">
                    <div class="st-top">
                        <div class="st-ico"><i class="bi bi-clock-history"></i></div>
                        <span class="st-trend" style="color:#6B7280">本週</span>
                    </div>
                    <div class="st-n"><span data-count="45" data-suffix=""></span><span style="font-size:18px">⁄10</span></div>
                    <div class="st-l">學習 4.5 小時</div>
                </div>
                <div class="stat-card reveal" data-delay="4">
                    <div class="st-top">
                        <div class="st-ico"><i class="bi bi-bullseye"></i></div>
                        <span class="st-trend" style="color:#EF4444"><i class="bi bi-exclamation-triangle"></i> 需加強</span>
                    </div>
                    <div class="st-n" data-count="2">0</div>
                    <div class="st-l">弱點章節</div>
                </div>
            </div>
        </div>

        <!-- 今日學習摘要 -->
        <aside class="summary-card reveal" data-delay="2">
            <h3><i class="bi bi-sun"></i> 今日學習摘要</h3>
            <div class="cap"><?= date('Y 年 n 月 j 日') ?> · <?= htmlspecialchars($user['semester']) ?></div>
            <div class="summary-list">
                <?php foreach ($summary as $s): ?>
                <div class="summary-item <?= $s['type'] ?>">
                    <div class="si-ico"><i class="bi <?= $s['icon'] ?>"></i></div>
                    <div>
                        <div class="si-label"><?= $s['label'] ?></div>
                        <div class="si-value"><?= $s['value'] ?></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </aside>
    </div>

    <!-- 課程卡片 -->
    <section class="block">
        <div class="block-head reveal">
            <h2>我的課程</h2>
            <a href="#" class="more">查看全部 <i class="bi bi-arrow-right"></i></a>
        </div>
        <div class="course-grid">
            <?php foreach ($courses as $c): ?>
            <a href="course.php?id=<?= $c['id'] ?>" class="course-card reveal" data-delay="<?= ($c['id'] % 3) + 1 ?>">
                <div class="cc-top">
                    <div class="cc-badge" style="background:<?= $c['color'] ?>"><i class="bi <?= cm_course_icon($c['name']) ?>"></i></div>
                    <span class="cc-status <?= $c['status_type'] ?>"><span class="dot-ani"></span><?= $c['status'] ?></span>
                </div>
                <h3><?= htmlspecialchars($c['name']) ?></h3>
                <div class="cc-teacher"><i class="bi bi-person"></i> <?= htmlspecialchars($c['teacher']) ?></div>
                <div class="cc-meta">
                    <span class="m"><i class="bi bi-file-earmark-text"></i> <?= $c['materials'] ?> 份教材</span>
                    <span class="m"><i class="bi bi-clock"></i> <?= $c['last'] ?></span>
                </div>
                <div class="cc-progress">
                    <div class="pr-top"><span class="text-muted">學習進度</span><span class="pct"><?= $c['progress'] ?>%</span></div>
                    <div class="progress-bar"><div class="fill" data-w="<?= $c['progress'] ?>"></div></div>
                </div>
                <div class="cc-suggest">
                    <span class="lab"><i class="bi bi-lightbulb"></i> 建議</span>
                    <?= htmlspecialchars($c['suggest']) ?>
                </div>
            </a>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- 下方：學習圖 + 弱點排行 -->
    <div class="dash-bottom">
        <div class="panel reveal">
            <div class="panel-head">
                <h3>本週學習進度</h3>
                <span class="hint">單位：小時</span>
            </div>
            <div class="chart-box"><canvas id="weekChart"></canvas></div>
        </div>
        <div class="panel reveal" data-delay="1">
            <div class="panel-head">
                <h3>弱點章節排行</h3>
                <a href="analytics.php" class="more" style="font-size:13px">分析</a>
            </div>
            <div class="rank-list">
                <?php foreach ($weak as $i => $w): ?>
                <div class="rank-item">
                    <div class="rk"><?= $i + 1 ?></div>
                    <div class="rk-body">
                        <div class="rk-name"><?= htmlspecialchars($w['name']) ?> <span class="sc"><?= $w['score'] ?>%</span></div>
                        <div class="rank-bar"><div class="f" style="width:<?= $w['score'] ?>%"></div></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- 下方：最近教材 + AI 推薦任務 -->
    <div class="dash-bottom">
        <div class="panel reveal">
            <div class="panel-head">
                <h3><i class="bi bi-clock-history" style="color:#6B7280"></i> 最近開啟教材</h3>
            </div>
            <div class="mini-list">
                <?php foreach ($recent as $r): ?>
                <div class="mini-item">
                    <div class="mi-ico file"><i class="bi bi-file-earmark-pdf"></i></div>
                    <div class="mi-body">
                        <div class="mi-title"><?= htmlspecialchars($r['name']) ?></div>
                        <div class="mi-meta"><?= htmlspecialchars($r['course']) ?> · <?= $r['time'] ?></div>
                    </div>
                    <i class="bi bi-chevron-right mi-go"></i>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="panel reveal" data-delay="1">
            <div class="panel-head">
                <h3><i class="bi bi-stars" style="color:#2563EB"></i> AI 推薦複習任務</h3>
            </div>
            <div class="mini-list">
                <?php foreach ($tasks as $t): ?>
                <div class="mini-item" onclick="location.href='workspace.php?course_id=1'">
                    <div class="mi-ico"><i class="bi <?= $t['icon'] ?>"></i></div>
                    <div class="mi-body">
                        <div class="mi-title"><?= htmlspecialchars($t['title']) ?></div>
                        <div class="mi-meta"><?= htmlspecialchars($t['meta']) ?></div>
                    </div>
                    <i class="bi bi-chevron-right mi-go"></i>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

</main>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script src="assets/js/charts.js"></script>
<?php include __DIR__ . '/includes/footer.php'; ?>

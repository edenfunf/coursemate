<?php
require_once __DIR__ . '/includes/data.php';

if (!cm_is_authed()) { header('Location: login.php'); exit; }

$page_title = '弱點分析';
$nav_mode = 'app';
$active = 'analytics';
include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/navbar.php';

$mastery = cm_mastery();
$order = [
    ['title' => '第 5 週：Graph 搜尋', 'note' => '掌握度 35% · 先看白話教學再做 10 題小測驗'],
    ['title' => '第 4 週：Tree 基礎',  'note' => '掌握度 42% · 熟悉三種 Traversal 順序'],
    ['title' => '第 3 週：Queue 應用', 'note' => '掌握度 58% · 釐清 BFS 與排隊系統情境'],
];
?>

<main class="app-main page-fade">

    <div class="breadcrumb reveal">
        <a href="dashboard.php">學習總覽</a> <i class="bi bi-chevron-right"></i>
        <span>弱點分析</span>
    </div>

    <div class="page-head reveal">
        <div class="greet">弱點分析</div>
        <div class="sub">根據你的學習紀錄與測驗結果，AI 為你找出最需要加強的章節。</div>
    </div>

    <!-- 頂部統計 -->
    <div class="analytics-grid">
        <div class="stat-card reveal" data-delay="1">
            <div class="st-top"><div class="st-ico"><i class="bi bi-clock-history"></i></div></div>
            <div class="st-n"><span data-count="186" data-suffix=""></span> <span style="font-size:16px;color:#6B7280">分</span></div>
            <div class="st-l">總學習時間</div>
        </div>
        <div class="stat-card reveal" data-delay="2">
            <div class="st-top"><div class="st-ico"><i class="bi bi-file-earmark-check"></i></div></div>
            <div class="st-n" data-count="5">0</div>
            <div class="st-l">已完成教材數</div>
        </div>
        <div class="stat-card reveal" data-delay="3">
            <div class="st-top"><div class="st-ico"><i class="bi bi-clipboard-data"></i></div></div>
            <div class="st-n"><span data-count="78">0</span><span style="font-size:18px">分</span></div>
            <div class="st-l">測驗平均分數</div>
        </div>
        <div class="stat-card reveal" data-delay="4">
            <div class="st-top"><div class="st-ico"><i class="bi bi-exclamation-triangle"></i></div></div>
            <div class="st-n" style="font-size:22px;color:#EF4444">Graph</div>
            <div class="st-l">最弱章節（35%）</div>
        </div>
    </div>

    <!-- 圖表 -->
    <div class="charts-grid">
        <div class="panel span-2 reveal">
            <div class="panel-head">
                <h3><i class="bi bi-bar-chart-line" style="color:#2563EB"></i> 各章節掌握度</h3>
                <span class="hint">分數越低越需加強</span>
            </div>
            <div class="chart-box" style="height:280px"><canvas id="masteryChart"></canvas></div>
        </div>
        <div class="panel reveal" data-delay="1">
            <div class="panel-head">
                <h3><i class="bi bi-graph-up" style="color:#10B981"></i> 本週學習時間</h3>
                <span class="hint">小時</span>
            </div>
            <div class="chart-box"><canvas id="timeChart"></canvas></div>
        </div>
        <div class="panel reveal" data-delay="2">
            <div class="panel-head">
                <h3><i class="bi bi-pie-chart" style="color:#F59E0B"></i> 題型錯誤比例</h3>
            </div>
            <div class="chart-box"><canvas id="errorChart"></canvas></div>
        </div>
    </div>

    <!-- AI 建議 -->
    <div class="ai-advice reveal">
        <div class="aa-ico"><i class="bi bi-stars"></i></div>
        <div class="aa-body">
            <h3>AI 學習建議</h3>
            <p>你目前最需要加強的是 <b>Tree</b> 與 <b>Graph</b>。建議先回到第 4 週 Tree 基礎講義，完成 AI 白話教學後，再進行 10 題小測驗，接著挑戰 Graph 搜尋章節。穩固這兩章後，你的整體掌握度可望提升約 20%。</p>
            <div class="aa-tags">
                <span class="aa-tag"># Tree Traversal</span>
                <span class="aa-tag"># BFS / DFS</span>
                <span class="aa-tag"># 時間複雜度</span>
            </div>
        </div>
    </div>

    <!-- 建議複習順序 -->
    <div class="block">
        <div class="block-head reveal">
            <h2>AI 建議複習順序</h2>
            <a href="workspace.php?course_id=1" class="more">開始複習 <i class="bi bi-arrow-right"></i></a>
        </div>
        <div class="panel reveal">
            <div class="order-list">
                <?php foreach ($order as $i => $o): ?>
                <div class="order-item">
                    <div class="or-num"><?= $i + 1 ?></div>
                    <div class="or-body">
                        <div class="or-title"><?= htmlspecialchars($o['title']) ?></div>
                        <div class="or-note"><?= htmlspecialchars($o['note']) ?></div>
                    </div>
                    <i class="bi bi-chevron-right or-chev"></i>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

</main>

<!-- 圖表資料 -->
<script>
    window.CHART_DATA = {
        mastery: <?= json_encode($mastery, JSON_UNESCAPED_UNICODE) ?>,
        weekTime: <?= json_encode(cm_weekly_time(), JSON_UNESCAPED_UNICODE) ?>,
        errorRatio: <?= json_encode(cm_error_ratio(), JSON_UNESCAPED_UNICODE) ?>
    };
</script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script src="assets/js/charts.js"></script>
<?php include __DIR__ . '/includes/footer.php'; ?>

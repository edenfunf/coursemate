<?php
require_once __DIR__ . '/includes/data.php';
$page_title = '首頁';
$nav_mode = 'marketing';
include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/navbar.php';

$features = [
    ['icon' => 'bi-arrow-repeat',      'title' => '自動同步課程',     'desc' => '登入學校教學平台後，本學期所有課程與教材自動同步，不必手動上傳。'],
    ['icon' => 'bi-mortarboard',       'title' => '根據教師教材回答', 'desc' => 'AI 只依據老師上傳的講義作答，貼近你的課堂內容，而非空泛網路資料。'],
    ['icon' => 'bi-card-text',         'title' => '講義重點整理',     'desc' => '自動萃取每份講義的核心觀念，用白話整理成你看得懂的重點卡。'],
    ['icon' => 'bi-bullseye',          'title' => '考前重點預測',     'desc' => '比對歷年考點與教材分布，預測高機率出現的題型與章節。'],
    ['icon' => 'bi-pencil-square',     'title' => 'AI 自動出題',      'desc' => '依講義內容生成練習題與解析，邊學邊測，立即檢驗理解程度。'],
    ['icon' => 'bi-graph-up-arrow',    'title' => '錯題弱點分析',     'desc' => '記錄每次作答，找出最弱章節並排出最有效率的複習順序。'],
];

$flow = [
    ['title' => '登入校園平台', 'desc' => '使用 ULearn 學號登入，安全同步本學期課程。'],
    ['title' => 'AI 解析教材',  'desc' => '系統讀取老師的講義，建立每門課的知識結構。'],
    ['title' => '個人化學習',   'desc' => '問答、白話教學、出題練習，依你的進度調整。'],
    ['title' => '弱點追蹤',     'desc' => '掌握度視覺化，針對弱章節安排複習。'],
];
?>

<!-- ============ Hero ============ -->
<section class="hero">
    <div class="hero-grid">
        <div class="hero-copy reveal">
            <span class="hero-badge"><span class="pill">New</span> 根據你的老師教材打造的 AI 助教</span>
            <h1>讓 AI 讀懂<br>你的<span class="accent">老師在教什麼</span></h1>
            <p class="hero-sub">
                同步課程、解析講義、整理重點、生成練習題。CourseMate AI 會根據每門課的教師教材，
                建立真正貼近課堂與考試內容的個人化 AI 助教。
            </p>
            <div class="hero-actions">
                <a href="login.php" class="btn btn-primary btn-lg"><i class="bi bi-rocket-takeoff"></i> 開始使用</a>
                <a href="#preview" class="btn btn-secondary btn-lg"><i class="bi bi-play-circle"></i> 查看 Demo</a>
            </div>
            <div class="hero-trust">
                <span class="item"><i class="bi bi-check-circle-fill"></i> 同步本學期 6 門課</span>
                <span class="item"><i class="bi bi-check-circle-fill"></i> 解析 38 份教材</span>
                <span class="item"><i class="bi bi-check-circle-fill"></i> 無需設定即可開始</span>
            </div>
        </div>

        <!-- 產品介面 mockup（不放機器人） -->
        <div class="hero-visual reveal" data-delay="2">
            <div class="float-chip fc-1"><i class="bi bi-check-circle-fill"></i> 講義分析完成</div>
            <div class="float-chip fc-2"><i class="bi bi-stars"></i> <div>已生成 12 題練習<div class="small">Stack / Queue</div></div></div>

            <div class="mockup-card">
                <div class="mockup-head">
                    <div class="left">
                        <div class="mockup-ico"><i class="bi bi-diagram-3"></i></div>
                        <div>
                            <h3>資料結構</h3>
                            <div class="week">第 3 週：Stack / Queue</div>
                        </div>
                    </div>
                    <span class="mockup-badge"><i class="bi bi-dot"></i> 已分析</span>
                </div>
                <div class="mockup-analyzed"><i class="bi bi-file-earmark-text"></i> AI 已分析 24 頁講義</div>
                <div class="mockup-stats">
                    <div class="mstat prim"><div class="n">5 個</div><div class="l">高頻考點</div></div>
                    <div class="mstat"><div class="n">12 題</div><div class="l">建議練習題</div></div>
                </div>
                <div class="mockup-weak">
                    <span class="lab"><i class="bi bi-exclamation-triangle-fill"></i> 弱點章節</span>
                    <span class="val">Queue 應用</span>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ============ 數據信任帶 ============ -->
<div class="logos container">
    <div class="lab">為高效學習而打造</div>
    <div class="logos-row">
        <span class="logo"><i class="bi bi-lightning-charge"></i> 講義秒級分析</span>
        <span class="logo"><i class="bi bi-bullseye"></i> 自動標記考點</span>
        <span class="logo"><i class="bi bi-card-checklist"></i> 一鍵生成練習</span>
        <span class="logo"><i class="bi bi-graph-up-arrow"></i> 追蹤弱點章節</span>
        <span class="logo"><i class="bi bi-shield-lock"></i> 資料安全私密</span>
    </div>
</div>

<!-- ============ 特色 ============ -->
<section class="section" id="features">
    <div class="container">
        <div class="section-head reveal">
            <span class="eyebrow"><i class="bi bi-grid-1x2"></i> 產品特色</span>
            <h2>一個真正懂你課程的 AI 助教</h2>
            <p>從同步到複習，CourseMate AI 把每門課的教材變成你的私人學習系統。</p>
        </div>
        <div class="features-grid">
            <?php foreach ($features as $i => $f): ?>
            <div class="feature-card reveal" data-delay="<?= ($i % 3) + 1 ?>">
                <div class="feature-ico"><i class="bi <?= $f['icon'] ?>"></i></div>
                <h3><?= $f['title'] ?></h3>
                <p><?= $f['desc'] ?></p>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ============ 操作流程 ============ -->
<section class="section flow" id="flow">
    <div class="container">
        <div class="section-head reveal">
            <span class="eyebrow"><i class="bi bi-signpost-2"></i> 學習流程</span>
            <h2>四步驟，開始個人化學習</h2>
            <p>不需要複雜設定，登入後 AI 就為你準備好整學期的學習空間。</p>
        </div>
        <div class="flow-grid">
            <?php foreach ($flow as $i => $s): ?>
            <div class="flow-step reveal" data-delay="<?= $i + 1 ?>">
                <div class="num"><?= $i + 1 ?></div>
                <h3><?= $s['title'] ?></h3>
                <p><?= $s['desc'] ?></p>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ============ 介面預覽 ============ -->
<section class="section" id="preview">
    <div class="container">
        <div class="section-head reveal">
            <span class="eyebrow"><i class="bi bi-display"></i> 介面預覽</span>
            <h2>乾淨、專業、為學習而生的介面</h2>
            <p>三欄式 AI 學習工作台，左側教材章節、中間教學對話、右側引用來源一目了然。</p>
        </div>
        <div class="preview-frame reveal" data-delay="1">
            <div class="browser-bar">
                <div class="dots"><span></span><span></span><span></span></div>
                <div class="url">coursemate.ai/workspace?course=資料結構</div>
            </div>
            <div class="preview-body">
                <div class="preview-side">
                    <div class="ps-title">教材章節</div>
                    <div class="ps-item"><i class="bi bi-file-earmark"></i> 第 1 週 陣列與指標</div>
                    <div class="ps-item"><i class="bi bi-file-earmark"></i> 第 2 週 Linked List</div>
                    <div class="ps-item active"><i class="bi bi-file-earmark-text"></i> 第 3 週 Stack / Queue</div>
                    <div class="ps-item"><i class="bi bi-file-earmark"></i> 第 4 週 Tree</div>
                    <div class="ps-item"><i class="bi bi-file-earmark"></i> 第 5 週 Graph</div>
                </div>
                <div class="preview-main">
                    <div class="pm-row">
                        <div class="pm-stat"><div class="n">24</div><div class="l">講義頁數</div></div>
                        <div class="pm-stat"><div class="n">5</div><div class="l">高頻考點</div></div>
                        <div class="pm-stat"><div class="n">12</div><div class="l">練習題</div></div>
                    </div>
                    <div class="pm-chat">
                        <div class="pm-bubble me">這頁的 Stack 跟 Queue 可以用簡單方式教我嗎？</div>
                        <div class="pm-bubble">可以。Stack 像一疊盤子，最後放的最先拿走（LIFO）；Queue 像排隊買飲料，先到先服務（FIFO）⋯</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ============ CTA ============ -->
<section class="cta reveal">
    <div class="cta-inner">
        <h2>準備好讓 AI 陪你讀懂每一堂課了嗎？</h2>
        <p>登入學校帳號，立即同步本學期課程，開始你的個人化學習。</p>
        <div class="hero-actions" style="justify-content:center">
            <a href="login.php" class="btn btn-primary btn-lg"><i class="bi bi-box-arrow-in-right"></i> 立即開始使用</a>
            <a href="#features" class="btn btn-secondary btn-lg">了解更多</a>
        </div>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>

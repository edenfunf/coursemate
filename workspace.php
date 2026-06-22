<?php
require_once __DIR__ . '/includes/data.php';

if (!cm_is_authed()) { header('Location: login.php'); exit; }

$courses = cm_courses();
$id = isset($_GET['course_id']) ? (int) $_GET['course_id'] : array_key_first($courses);
$course = $courses[$id] ?? reset($courses);
$id = $course['id'];

/* -------------------------------------------------
 * AI 對話端點（AJAX POST，回 JSON）— 真實 OpenAI
 * ------------------------------------------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'ask') {
    header('Content-Type: application/json; charset=utf-8');
    require_once __DIR__ . '/includes/ai.php';

    $mode    = $_POST['mode'] ?? 'qa';
    $message = trim($_POST['message'] ?? '');
    $chapter = trim($_POST['chapter'] ?? '');
    $history = json_decode($_POST['history'] ?? '[]', true);
    if (!is_array($history)) $history = [];
    if ($message === '') { echo json_encode(['ok' => false, 'error' => '請輸入問題']); exit; }

    $modules = cm_course_modules($id);
    $chapterNames = array_slice(array_map(fn($m) => $m['name'], $modules), 0, 30);

    $modeRule = [
        'qa'       => '用問答方式直接、準確地回答學生的問題。',
        'explain'  => '用白話、生活化的比喻一步步講解觀念，假設學生是初學者。',
        'sprint'   => '考前衝刺：把這個主題最高機率的考點與必背重點，濃縮成精簡條列。',
        'practice' => '出題練習：依主題出 1～2 題練習題，並附上解析與答案。',
    ][$mode] ?? '直接回答學生的問題。';

    $system = "你是「CourseMate AI」，一個貼近大學課程的 AI 助教。"
        . "學生正在學「{$course['name']}」這門課（授課老師：{$course['teacher']}）。"
        . ($chapter !== '' ? "目前章節：「{$chapter}」。" : '')
        . ($chapterNames ? "這門課的章節有：" . implode('、', $chapterNames) . "。" : '')
        . "請用繁體中文回答，內容貼近這門課與章節主題。{$modeRule}"
        . "回答精簡、重點清楚，適當使用條列；可用 **粗體** 標關鍵字。"
        . "不要杜撰老師沒提供的具體頁碼或檔名。";

    $messages = [['role' => 'system', 'content' => $system]];
    foreach (array_slice($history, -6) as $h) {
        if (!isset($h['role'], $h['content'])) continue;
        if (!in_array($h['role'], ['user', 'assistant'], true)) continue;
        $messages[] = ['role' => $h['role'], 'content' => (string) $h['content']];
    }
    $messages[] = ['role' => 'user', 'content' => $message];

    try {
        $reply = (new AIClient())->chat($messages, ['max_tokens' => 700]);
        echo json_encode(['ok' => true, 'reply' => $reply], JSON_UNESCAPED_UNICODE);
    } catch (Throwable $e) {
        echo json_encode(['ok' => false, 'error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
    }
    exit;
}

/* -------------------------------------------------
 * 考前救命包（AJAX POST，回 JSON）— 真實 OpenAI
 * ------------------------------------------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'rescue') {
    header('Content-Type: application/json; charset=utf-8');
    require_once __DIR__ . '/includes/ai.php';
    $chapter = trim($_POST['chapter'] ?? '');
    try {
        echo json_encode(['ok' => true, 'data' => cm_ai_rescue($id, $chapter)], JSON_UNESCAPED_UNICODE);
    } catch (Throwable $e) {
        echo json_encode(['ok' => false, 'error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
    }
    exit;
}

$page_title = 'AI 學習工作區';
$nav_mode = 'app';
$active = 'course';
$hide_footer = true;
include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/navbar.php';

$modes = cm_modes();

// 真實章節（取自 ULearn 模組）
$modules = cm_course_modules($id);
$chapters = [];
foreach ($modules as $i => $m) {
    $chapters[] = ['week' => '', 'title' => $m['name'], 'active' => $i === 0];
}
if (!$chapters) $chapters = cm_chapters();
$activeChapter = $chapters[0]['title'] ?? '';

// 真實引用來源（取自課程教材檔案）
$activities = cm_course_activities($id);
$sources = [];
foreach ($activities as $a) {
    if (($a['type'] ?? '') !== 'material') continue;
    $up = $a['uploads'][0] ?? null;
    $sources[] = ['name' => $up['name'] ?? ($a['title'] ?? '教材'), 'page' => $a['title'] ?? ''];
    if (count($sources) >= 6) break;
}
if (!$sources) $sources = cm_sources();

// 右側「課程章節」速覽（取真實前幾章）
$cards = array_slice(array_map(fn($m) => $m['name'], $modules), 0, 6);
if (!$cards) $cards = cm_chapter_cards();

$me = cm_user();
?>

<div class="ws-shell">

    <!-- ============ 左側 Sidebar ============ -->
    <aside class="ws-sidebar">
        <div class="ws-course-name">
            <div class="ic" style="background:<?= $course['color'] ?>"><i class="bi <?= cm_course_icon($course['name']) ?>"></i></div>
            <div>
                <div class="nm"><?= htmlspecialchars($course['name']) ?></div>
                <div class="tc">老師：<?= htmlspecialchars($course['teacher']) ?></div>
            </div>
        </div>

        <div class="ws-sec-label">教材章節</div>
        <div class="ch-tree">
            <?php foreach ($chapters as $ch): ?>
            <div class="ch-node <?= $ch['active'] ? 'active' : '' ?>">
                <span class="ch-dot"></span>
                <div class="ch-info">
                    <?php if (!empty($ch['week'])): ?><div class="wk"><?= htmlspecialchars($ch['week']) ?></div><?php endif; ?>
                    <div class="ti"><?= htmlspecialchars($ch['title']) ?></div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <div class="ws-sec-label">學習模式</div>
        <div class="mode-switch" id="modeSwitch">
            <?php foreach ($modes as $i => $m): ?>
            <button class="mode-btn <?= $m['key'] === 'explain' ? 'active' : '' ?>" data-mode="<?= $m['key'] ?>">
                <i class="bi <?= $m['icon'] ?>"></i> <?= $m['label'] ?>
            </button>
            <?php endforeach; ?>
        </div>
    </aside>

    <!-- ============ 中間主區域 ============ -->
    <section class="ws-main">
        <div class="ws-main-head">
            <div class="ws-mode-title">
                <div class="mt-ico"><i class="bi bi-lightbulb" id="modeIcon"></i></div>
                <div>
                    <h2 id="modeTitle">白話教學模式</h2>
                    <div class="mt-sub" id="modeSub">正在根據「<?= htmlspecialchars($course['name']) ?>」的課程內容進行教學</div>
                </div>
            </div>
            <div class="ws-head-actions">
                <button class="btn btn-secondary btn-sm"><i class="bi bi-arrow-clockwise"></i> 重新整理</button>
                <a href="course.php?id=<?= $id ?>" class="btn btn-secondary btn-sm"><i class="bi bi-box-arrow-up-right"></i> 課程頁</a>
            </div>
        </div>

        <div class="ws-chat" id="wsChat">
            <div class="ws-chat-inner" id="chatInner">
                <!-- 開場由 AI 助教歡迎（依真實課程／章節） -->
                <div class="chat-msg ai">
                    <div class="c-avatar"><i class="bi bi-stars"></i></div>
                    <div class="c-body">
                        <div class="c-name">CourseMate AI <span class="role">· 白話教學</span></div>
                        <div class="chat-bubble">
                            嗨 <?= htmlspecialchars($me['name']) ?>，我是你「<?= htmlspecialchars($course['name']) ?>」這門課的 AI 助教。
                            我已載入這門課的章節<?php if ($activeChapter !== ''): ?>（目前在「<?= htmlspecialchars($activeChapter) ?>」）<?php endif; ?>。
                            切換左側<b>學習模式</b>，或直接在下面問我問題，例如「<?= htmlspecialchars($activeChapter ?: $course['name']) ?> 在講什麼？」「老師可能怎麼考？」
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="ws-input">
            <div class="ws-input-inner">
                <div class="ws-input-box">
                    <textarea id="wsInput" rows="1" placeholder="輸入你想問的問題，例如：這頁在講什麼？老師可能怎麼考？"></textarea>
                    <button class="ws-send" id="wsSend" aria-label="送出"><i class="bi bi-arrow-up"></i></button>
                </div>
                <div class="ws-input-hint">由 OpenAI 即時生成 · 依這門課的章節主題回答，僅供學習參考</div>
            </div>
        </div>
    </section>

    <!-- ============ 右側 Panel ============ -->
    <aside class="ws-panel">
        <div class="ws-panel-sec">
            <h3><i class="bi bi-link-45deg"></i> 引用教材來源</h3>
            <?php foreach ($sources as $s): ?>
            <div class="source-item">
                <div class="src-ico"><i class="bi bi-file-earmark-pdf"></i></div>
                <div class="src-body">
                    <div class="src-name"><?= htmlspecialchars($s['name']) ?></div>
                    <div class="src-page"><?= htmlspecialchars($s['page']) ?></div>
                </div>
                <i class="bi bi-box-arrow-up-right src-link"></i>
            </div>
            <?php endforeach; ?>
        </div>

        <div class="ws-panel-sec">
            <h3><i class="bi bi-list-ul"></i> 課程章節</h3>
            <div class="keycard-list">
                <?php foreach ($cards as $c): ?>
                <div class="keycard"><i class="bi bi-check2-circle"></i> <?= htmlspecialchars($c) ?></div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="ws-panel-actions">
            <a href="quiz.php?course_id=<?= $id ?>" class="btn btn-primary btn-block"><i class="bi bi-pencil-square"></i> 生成 5 題練習</a>
            <button class="btn btn-secondary btn-block" id="rescueBtn"><i class="bi bi-bag-heart"></i> 產生考前救命包</button>
            <button class="btn btn-ghost btn-block" id="addReviewBtn"><i class="bi bi-bookmark-plus"></i> 加入複習清單</button>
        </div>
    </aside>

</div>

<!-- 考前救命包 Modal -->
<div class="modal-overlay" id="rescueModal">
    <div class="modal">
        <div class="modal-head">
            <div class="mh-left">
                <div class="mh-ico"><i class="bi bi-bag-heart-fill"></i></div>
                <div>
                    <h3>考前救命包</h3>
                    <div class="mh-sub"><?= htmlspecialchars($course['name']) ?> · AI 濃縮重點，考前 10 分鐘看完</div>
                </div>
            </div>
            <button class="modal-close" data-close><i class="bi bi-x-lg"></i></button>
        </div>
        <div class="modal-body" id="rescueBody">
            <div class="rescue-loading" id="rescueLoading" style="display:none">
                <div class="typing"><span></span><span></span><span></span></div> AI 正在為你濃縮重點⋯
            </div>
            <div class="rescue-sec">
                <h4><i class="bi bi-key"></i> 一定要記住的重點</h4>
                <div class="rescue-list" id="rescueMust"></div>
            </div>
            <div class="rescue-sec">
                <h4><i class="bi bi-bullseye"></i> 高機率考點</h4>
                <div class="rescue-list" id="rescueExam"></div>
            </div>
            <div class="rescue-sec">
                <h4><i class="bi bi-exclamation-triangle"></i> 最容易丟分的地方</h4>
                <div class="rescue-list" id="rescuePitfalls"></div>
            </div>
        </div>
        <div class="modal-foot">
            <button class="btn btn-secondary" data-close>關閉</button>
            <a href="quiz.php?course_id=<?= $id ?>" class="btn btn-primary"><i class="bi bi-pencil-square"></i> 立即測驗驗收</a>
        </div>
    </div>
</div>

<!-- 加入複習清單 Toast -->
<div id="toast" style="position:fixed;bottom:28px;left:50%;transform:translateX(-50%) translateY(20px);background:#111827;color:#fff;padding:13px 22px;border-radius:12px;font-size:14px;font-weight:500;box-shadow:0 12px 30px rgba(0,0,0,.2);opacity:0;pointer-events:none;transition:all .3s var(--ease);z-index:300;display:flex;align-items:center;gap:9px">
    <i class="bi bi-check-circle-fill" style="color:#10B981"></i> <span id="toastMsg">已加入複習清單</span>
</div>

<script>
window.WS_CTX = {
    courseId:   <?= (int) $id ?>,
    courseName: <?= json_encode($course['name'], JSON_UNESCAPED_UNICODE) ?>,
    chapter:    <?= json_encode($activeChapter, JSON_UNESCAPED_UNICODE) ?>,
    userName:   <?= json_encode($me['name'], JSON_UNESCAPED_UNICODE) ?>,
    userAvatar: <?= json_encode($me['avatar'], JSON_UNESCAPED_UNICODE) ?>
};
</script>
<script src="assets/js/workspace.js"></script>
<?php include __DIR__ . '/includes/footer.php'; ?>

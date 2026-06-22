<?php
require_once __DIR__ . '/includes/data.php';

if (!cm_is_authed()) { header('Location: login.php'); exit; }

$courses = cm_courses();
$id = isset($_GET['course_id']) ? (int) $_GET['course_id'] : array_key_first($courses);
$course = $courses[$id] ?? reset($courses);
$id = $course['id'];

$page_title = '測驗';
$nav_mode = 'app';
$active = 'course';
include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/navbar.php';

require_once __DIR__ . '/includes/ai.php';
$quiz = cm_ai_quiz($id);   // 真實 AI：依課程章節出題（session 快取）
?>

<main class="page-fade">
<div class="quiz-wrap">

    <div class="breadcrumb reveal">
        <a href="dashboard.php">學習總覽</a> <i class="bi bi-chevron-right"></i>
        <a href="course.php?id=<?= $id ?>"><?= htmlspecialchars($course['name']) ?></a> <i class="bi bi-chevron-right"></i>
        <span>測驗</span>
    </div>

    <div class="quiz-head reveal">
        <span class="eyebrow"><i class="bi bi-pencil-square"></i> AI 自動生成測驗</span>
        <h1><?= htmlspecialchars($course['name']) ?> 隨堂測驗</h1>
        <p>AI 依這門課的章節主題即時生成題目，幫你檢查是否真的理解。</p>
    </div>

    <!-- 測驗進行區 -->
    <div id="quizStage" class="reveal" data-delay="1">
        <div class="quiz-progress">
            <div class="qp-top">
                <span class="cur">第 <b id="qCur">1</b> / <?= count($quiz) ?> 題</span>
                <span class="text-muted" id="qScoreLive">已答對 0 題</span>
            </div>
            <div class="bar"><div class="fill" id="qBar" style="width:<?= 100 / count($quiz) ?>%"></div></div>
        </div>

        <div class="quiz-card" id="quizCard">
            <!-- JS 動態渲染 -->
        </div>

        <div class="quiz-foot">
            <span class="qf-hint"><i class="bi bi-info-circle"></i> 選擇答案後會立即顯示解析</span>
            <button class="btn btn-primary" id="nextBtn" disabled>下一題 <i class="bi bi-arrow-right"></i></button>
        </div>
    </div>

    <!-- 結果區（預設隱藏） -->
    <div id="quizResult" style="display:none"></div>

</div>
</main>

<!-- 把題庫傳給 JS -->
<script>
    window.QUIZ_DATA = <?= json_encode($quiz, JSON_UNESCAPED_UNICODE) ?>;
    window.COURSE_ID = <?= $id ?>;
    window.COURSE_NAME = <?= json_encode($course['name'], JSON_UNESCAPED_UNICODE) ?>;
</script>
<script src="assets/js/quiz.js"></script>
<?php include __DIR__ . '/includes/footer.php'; ?>

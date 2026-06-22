<?php
require_once __DIR__ . '/includes/data.php';

/* ---- 登出 ---- */
if (($_GET['action'] ?? '') === 'logout') {
    cm_logout();
    header('Location: index.php');
    exit;
}

/* ---- 登入（AJAX POST，回 JSON）---- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'login') {
    header('Content-Type: application/json; charset=utf-8');
    $sid = trim($_POST['studentId'] ?? '');
    $pwd = (string) ($_POST['password'] ?? '');
    if ($sid === '' || $pwd === '') {
        echo json_encode(['ok' => false, 'error' => '請輸入學號與密碼']);
        exit;
    }
    @set_time_limit(120);
    try {
        $client = cm_client();
        $client->login($sid, $pwd, 20);   // 驗證碼由後端 OCR 自動處理
        cm_sync_all($client);              // 同步本學期課程與教材
        echo json_encode(['ok' => true]);
    } catch (UlearnException $e) {
        cm_logout();
        echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
    } catch (Throwable $e) {
        cm_logout();
        echo json_encode(['ok' => false, 'error' => '系統錯誤，請稍後再試']);
    }
    exit;
}

/* ---- 已登入則直接進總覽 ---- */
if (cm_is_authed()) {
    header('Location: dashboard.php');
    exit;
}

$page_title = '登入';
include __DIR__ . '/includes/header.php';
?>

<div class="auth-wrap">
    <!-- 左側說明 -->
    <div class="auth-left">
        <a href="index.php" class="brand">
            <span class="brand-mark"><i class="bi bi-stack"></i></span>
            <span class="brand-name">CourseMate <span class="brand-ai">AI</span></span>
        </a>
        <div class="auth-hero">
            <h1>登入後，<br>整學期課程立即就緒</h1>
            <p>使用學校教學平台帳號登入，CourseMate AI 會自動同步你本學期的課程與教師教材，為你建立專屬學習空間。</p>
            <div class="auth-points">
                <div class="auth-point"><span class="ico"><i class="bi bi-shield-check"></i></span> 安全連線，僅讀取課程與教材</div>
                <div class="auth-point"><span class="ico"><i class="bi bi-lightning-charge"></i></span> 數秒完成同步，無需手動上傳</div>
                <div class="auth-point"><span class="ico"><i class="bi bi-mortarboard"></i></span> AI 只依老師教材作答，貼近課堂</div>
            </div>
        </div>
        <div class="auth-foot">透過校園 SSO 安全登入，僅讀取你的課程與教材資料，不會儲存你的密碼。</div>
    </div>

    <!-- 右側登入卡片 -->
    <div class="auth-right">
        <div class="login-card page-fade">
            <div class="lc-head">
                <h2>登入學習平台</h2>
                <p class="sub">輸入你的校園帳號，開始個人化學習</p>
            </div>

            <form id="loginForm" novalidate>
                <div class="field">
                    <label for="platform">學校平台</label>
                    <div class="input-wrap select-wrap">
                        <i class="bi bi-building"></i>
                        <select id="platform" name="platform">
                            <option value="ulearn" selected>虎尾科大 ULearn 數位學習平台</option>
                        </select>
                    </div>
                </div>

                <div class="field">
                    <label for="studentId">學號</label>
                    <div class="input-wrap">
                        <i class="bi bi-person"></i>
                        <input type="text" id="studentId" name="studentId" placeholder="請輸入學號" autocomplete="username" autofocus>
                    </div>
                </div>

                <div class="field">
                    <label for="password">密碼</label>
                    <div class="input-wrap">
                        <i class="bi bi-lock"></i>
                        <input type="password" id="password" name="password" placeholder="校園入口網站密碼" autocomplete="current-password">
                    </div>
                </div>

                <div class="login-error" id="loginError" hidden>
                    <i class="bi bi-exclamation-circle"></i> <span></span>
                </div>

                <button type="submit" class="btn btn-primary btn-block btn-lg" id="loginBtn">
                    <i class="bi bi-box-arrow-in-right"></i> 登入並同步課程
                </button>
            </form>

            <div class="login-hint">
                <i class="bi bi-shield-lock"></i> 直接使用虎尾科大校園帳號登入，圖形驗證碼由系統自動辨識
            </div>
        </div>
    </div>
</div>

<!-- 同步課程 loading 遮罩 -->
<div class="sync-overlay" id="syncOverlay">
    <div class="sync-box">
        <div class="sync-spinner"></div>
        <h3>正在為你準備學習空間</h3>
        <div class="sync-steps">
            <div class="sync-step" data-step="0">
                <span class="s-ico"><i class="bi bi-arrow-repeat"></i></span> 正在同步本學期課程⋯
            </div>
            <div class="sync-step" data-step="1">
                <span class="s-ico"><i class="bi bi-file-earmark-text"></i></span> 正在讀取教師上傳教材⋯
            </div>
            <div class="sync-step" data-step="2">
                <span class="s-ico"><i class="bi bi-grid-1x2"></i></span> 正在建立你的學習空間⋯
            </div>
        </div>
    </div>
</div>

<script src="assets/js/login.js"></script>
</body>
</html>

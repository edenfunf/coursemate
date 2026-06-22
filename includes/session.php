<?php
/**
 * session.php — 登入工作階段與「真實資料同步」層
 *
 * 負責：
 *   - 啟動 PHP session、提供每個 session 專屬的 cookie 檔
 *   - cm_client()      取得繫結到本 session 的 UlearnClient
 *   - cm_is_authed()   是否已登入
 *   - cm_sync_all()    登入後一次抓齊 profile + 課程 + 各課老師/教材/進度，快取進 $_SESSION
 *   - cm_logout()      登出並清除
 *
 * 各頁面之後都從 $_SESSION 讀取（秒開），不必每次重打 API。
 */

require_once __DIR__ . '/ulearn.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function cm_cookie_file(): string
{
    return sys_get_temp_dir() . '/cm_ulearn_' . session_id() . '.txt';
}

function cm_client(): UlearnClient
{
    return new UlearnClient(cm_cookie_file());
}

function cm_is_authed(): bool
{
    return !empty($_SESSION['cm_authed']);
}

function cm_logout(): void
{
    @unlink(cm_cookie_file());
    $_SESSION = [];
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }
}

/**
 * 登入後同步全部資料到 $_SESSION。
 * 使用 apiMulti 並行抓取，把等待時間壓到數秒。
 */
function cm_sync_all(UlearnClient $u): void
{
    $palette = ['#2563EB', '#7C3AED', '#0891B2', '#DB2777', '#EA580C', '#059669'];

    $profile = $u->getUser();
    $courses = array_values($u->getCourses());

    // 為每門課並行抓取：詳情(老師) + 學習活動(教材數) + 完成度(進度)
    $paths = [];
    foreach ($courses as $c) {
        $id = $c['id'];
        $paths[] = "/api/courses/$id?fields=instructors(name),academic_year(name),semester(name)";
        $paths[] = "/api/courses/$id/activities?sub_course_id=0";
        $paths[] = "/api/course/$id/my-completeness";
    }
    $res = $u->apiMulti($paths);

    $enriched = [];
    $semesterLabel = '本學期';
    foreach ($courses as $i => $c) {
        $id = $c['id'];
        $detail = $res["/api/courses/$id?fields=instructors(name),academic_year(name),semester(name)"] ?? null;
        $actsRes = $res["/api/courses/$id/activities?sub_course_id=0"] ?? null;
        $compRes = $res["/api/course/$id/my-completeness"] ?? null;

        $teacher = $detail['instructors'][0]['name'] ?? '—';
        if (!empty($detail['academic_year']['name']) && !empty($detail['semester']['name'])) {
            $ay   = $detail['academic_year']['name'];          // 例：114
            $term = substr((string) $detail['semester']['name'], -1); // 1142 → 2
            $semesterLabel = "{$ay} 學年度第 {$term} 學期";
        }

        $acts = $actsRes['activities'] ?? [];
        $matCount = 0;
        $hwCount = 0;
        foreach ($acts as $a) {
            if (($a['type'] ?? '') === 'material') $matCount++;
            if (($a['type'] ?? '') === 'homework') $hwCount++;
        }

        $total = $compRes['completed_result']['total_activities'] ?? 0;
        $done  = $compRes['completed_result']['total_completed'] ?? 0;
        $progress = $total > 0 ? (int) round($done / $total * 100) : 0;

        $enriched[$id] = [
            'id'          => $id,
            'name'        => $c['name'],
            'course_code' => $c['course_code'] ?? '',
            'teacher'     => $teacher,
            'dept'        => $c['department']['name'] ?? '',
            'klass'       => $c['klass']['name'] ?? '',
            'grade'       => $c['grade']['name'] ?? '',
            'materials'   => $matCount,
            'homeworks'   => $hwCount,
            'activities'  => count($acts),
            'progress'    => $progress,
            'color'       => $palette[$i % count($palette)],
            'tag'         => mb_substr($c['name'], 0, 2, 'UTF-8'),
            'status'      => '已同步',
            'status_type' => 'success',
            'last'        => '本學期',
            'suggest'     => $progress >= 100 ? '已完成所有學習活動' : '完成尚未讀取的學習活動',
        ];

        // 快取活動，課程頁直接用
        $_SESSION['cm_acts'][$id] = $acts;
    }

    $_SESSION['cm_authed']  = true;
    $_SESSION['cm_user']    = [
        'name'     => $profile['name'] ?? '同學',
        'school'   => 'ULearn',
        'semester' => $semesterLabel,
        'avatar'   => mb_substr($profile['name'] ?? '你', 0, 1, 'UTF-8'),
    ];
    $_SESSION['cm_courses'] = $enriched;
}

/**
 * 取得某課章節（模組），需要時才抓並快取。
 */
function cm_course_modules(int $courseId): array
{
    if (isset($_SESSION['cm_mods'][$courseId])) {
        return $_SESSION['cm_mods'][$courseId];
    }
    try {
        $mods = cm_client()->getCourseModules($courseId);
    } catch (UlearnException $e) {
        $mods = [];
    }
    $_SESSION['cm_mods'][$courseId] = $mods;
    return $mods;
}

/**
 * 取得某課已快取的學習活動。
 */
function cm_course_activities(int $courseId): array
{
    if (isset($_SESSION['cm_acts'][$courseId])) {
        return $_SESSION['cm_acts'][$courseId];
    }
    try {
        $acts = cm_client()->getCourseActivities($courseId);
    } catch (UlearnException $e) {
        $acts = [];
    }
    $_SESSION['cm_acts'][$courseId] = $acts;
    return $acts;
}

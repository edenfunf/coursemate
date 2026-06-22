<?php
/**
 * data.php
 * 資料層：登入後回傳 ULearn 資料（來自 $_SESSION 快取），
 * 未登入或 API 無法連線時回傳後備內容（首頁與 fallback 用）。
 *
 * 真實資料的抓取與快取在 includes/session.php 的 cm_sync_all()。
 */

require_once __DIR__ . '/session.php';

/* -------------------------------------------------
 * 使用者
 * ------------------------------------------------- */
function cm_user(): array
{
    if (cm_is_authed() && !empty($_SESSION['cm_user'])) {
        return $_SESSION['cm_user'];
    }
    return [
        'name'     => '許元豪',
        'school'   => 'ULearn',
        'semester' => '2025 春季學期',
        'avatar'   => '許',
    ];
}

/* -------------------------------------------------
 * 課程列表
 * ------------------------------------------------- */
function cm_courses(): array
{
    if (cm_is_authed() && !empty($_SESSION['cm_courses'])) {
        return $_SESSION['cm_courses'];
    }
    return [
        1 => [
            'id'        => 1,
            'name'      => '資料結構',
            'teacher'   => '王志明',
            'materials' => 8,
            'pages'     => 126,
            'progress'  => 72,
            'status'    => '分析完成',
            'status_type' => 'success',
            'last'      => '2 小時前',
            'suggest'   => '複習 Stack / Queue',
            'color'     => '#2563EB',
            'tag'       => 'CS',
        ],
        2 => [
            'id'        => 2,
            'name'      => '微積分',
            'teacher'   => '林雅婷',
            'materials' => 6,
            'pages'     => 98,
            'progress'  => 48,
            'status'    => '分析完成',
            'status_type' => 'success',
            'last'      => '昨天',
            'suggest'   => '完成極限小測驗',
            'color'     => '#7C3AED',
            'tag'       => 'MATH',
        ],
        3 => [
            'id'        => 3,
            'name'      => '計算機概論',
            'teacher'   => '陳柏宇',
            'materials' => 7,
            'pages'     => 110,
            'progress'  => 65,
            'status'    => '分析完成',
            'status_type' => 'success',
            'last'      => '3 天前',
            'suggest'   => '整理 CPU 與記憶體架構',
            'color'     => '#0891B2',
            'tag'       => 'CS',
        ],
        4 => [
            'id'        => 4,
            'name'      => '英文閱讀',
            'teacher'   => 'Sarah Chen',
            'materials' => 5,
            'pages'     => 72,
            'progress'  => 58,
            'status'    => '分析完成',
            'status_type' => 'success',
            'last'      => '4 天前',
            'suggest'   => '複習 Unit 3 單字',
            'color'     => '#DB2777',
            'tag'       => 'ENG',
        ],
        5 => [
            'id'        => 5,
            'name'      => '電子學',
            'teacher'   => '黃建宏',
            'materials' => 9,
            'pages'     => 154,
            'progress'  => 34,
            'status'    => '分析中',
            'status_type' => 'warning',
            'last'      => '5 天前',
            'suggest'   => '複習二極體特性',
            'color'     => '#EA580C',
            'tag'       => 'EE',
        ],
        6 => [
            'id'        => 6,
            'name'      => '離散數學',
            'teacher'   => '張家豪',
            'materials' => 3,
            'pages'     => 56,
            'progress'  => 41,
            'status'    => '分析完成',
            'status_type' => 'success',
            'last'      => '1 週前',
            'suggest'   => '練習邏輯命題',
            'color'     => '#059669',
            'tag'       => 'MATH',
        ],
    ];
}

function cm_course(int $id): ?array
{
    $all = cm_courses();
    return $all[$id] ?? null;
}

/**
 * 依課程名稱挑選一個合適的 Bootstrap 圖示（課程卡頭像用）。
 * 找不到關鍵字時回傳通用書本圖示。
 */
function cm_course_icon(string $name): string
{
    $map = [
        '資料庫'   => 'bi-database',
        '資料結構' => 'bi-diagram-3',
        '演算'     => 'bi-diagram-3',
        'php'      => 'bi-filetype-php',
        '程式'     => 'bi-code-slash',
        '系統'     => 'bi-diagram-2',
        '微處理機' => 'bi-cpu',
        '電子'     => 'bi-cpu',
        '電路'     => 'bi-cpu',
        '計算機'   => 'bi-pc-display',
        '網路'     => 'bi-hdd-network',
        '英文'     => 'bi-translate',
        '外語'     => 'bi-translate',
        '日文'     => 'bi-translate',
        '微積分'   => 'bi-calculator',
        '數學'     => 'bi-calculator',
        '統計'     => 'bi-bar-chart',
        '離散'     => 'bi-calculator',
        '管理'     => 'bi-briefcase',
        '會計'     => 'bi-cash-coin',
        '經濟'     => 'bi-graph-up-arrow',
        '物理'     => 'bi-rocket-takeoff',
        '化學'     => 'bi-droplet',
        '設計'     => 'bi-palette',
    ];
    foreach ($map as $kw => $icon) {
        if (mb_stripos($name, $kw) !== false) return $icon;
    }
    return 'bi-journal-text';
}

/* -------------------------------------------------
 * 今日學習摘要（Dashboard 右側）
 * ------------------------------------------------- */
function cm_today_summary(): array
{
    return [
        ['icon' => 'bi-arrow-repeat',   'label' => '今日建議複習', 'value' => '資料結構 Stack',      'type' => 'primary'],
        ['icon' => 'bi-clipboard-check','label' => '尚未完成測驗', 'value' => '微積分 極限單元',     'type' => 'warning'],
        ['icon' => 'bi-clock-history',  'label' => '本週學習時間', 'value' => '4.5 小時',           'type' => 'success'],
    ];
}

/* -------------------------------------------------
 * 課程教材（以資料結構為主）
 * ------------------------------------------------- */
function cm_materials(int $courseId = 1): array
{
    return [
        ['week' => '第 1 週', 'name' => '陣列與指標.pdf',     'pages' => 18, 'status' => '已分析', 'type' => 'success'],
        ['week' => '第 2 週', 'name' => 'Linked List.pdf',    'pages' => 22, 'status' => '已分析', 'type' => 'success'],
        ['week' => '第 3 週', 'name' => 'Stack 與 Queue.pdf', 'pages' => 24, 'status' => '已分析', 'type' => 'success'],
        ['week' => '第 4 週', 'name' => 'Tree 基礎.pdf',      'pages' => 20, 'status' => '已分析', 'type' => 'success'],
        ['week' => '第 5 週', 'name' => 'Graph 搜尋.pdf',     'pages' => 26, 'status' => '分析中', 'type' => 'warning'],
        ['week' => '複習',    'name' => '期中複習講義.pdf',   'pages' => 16, 'status' => '已分析', 'type' => 'success'],
    ];
}

/* -------------------------------------------------
 * AI 重點整理（課程頁）
 * ------------------------------------------------- */
function cm_key_points(): array
{
    return [
        'Stack 是 LIFO 結構，常用於遞迴、括號匹配與 DFS',
        'Queue 是 FIFO 結構，常用於 BFS 與排隊系統',
        'Linked List 常考插入、刪除與指標變化',
        'Tree Traversal 需熟悉 Preorder、Inorder、Postorder',
    ];
}

/* -------------------------------------------------
 * 考點預測（課程頁）
 * ------------------------------------------------- */
function cm_exam_predictions(): array
{
    return [
        ['title' => 'Stack 與 Queue 差異',     'level' => '高', 'note' => '近三年皆出現，建議熟記特性與應用'],
        ['title' => 'Linked List 插入刪除流程', 'level' => '高', 'note' => '常以畫圖或排序步驟方式考'],
        ['title' => 'Tree Traversal 順序',      'level' => '中', 'note' => 'Preorder / Inorder / Postorder'],
        ['title' => 'BFS 與 DFS 比較',          'level' => '中', 'note' => '搭配資料結構選擇一起考'],
        ['title' => '時間複雜度分析',           'level' => '中', 'note' => 'Big-O 與各操作成本'],
    ];
}

/* -------------------------------------------------
 * 教材章節樹（workspace 左側）
 * ------------------------------------------------- */
function cm_chapters(): array
{
    return [
        ['week' => '第 1 週', 'title' => '陣列與指標',  'active' => false],
        ['week' => '第 2 週', 'title' => 'Linked List', 'active' => false],
        ['week' => '第 3 週', 'title' => 'Stack / Queue','active' => true],
        ['week' => '第 4 週', 'title' => 'Tree',        'active' => false],
        ['week' => '第 5 週', 'title' => 'Graph',       'active' => false],
    ];
}

/* -------------------------------------------------
 * workspace 模式
 * ------------------------------------------------- */
function cm_modes(): array
{
    return [
        ['key' => 'qa',       'icon' => 'bi-chat-dots',       'label' => '問答模式'],
        ['key' => 'explain',  'icon' => 'bi-lightbulb',       'label' => '白話教學'],
        ['key' => 'sprint',   'icon' => 'bi-lightning-charge','label' => '考前衝刺'],
        ['key' => 'practice', 'icon' => 'bi-pencil-square',   'label' => '出題練習'],
    ];
}

/* -------------------------------------------------
 * workspace 右側引用來源與重點卡
 * ------------------------------------------------- */
function cm_sources(): array
{
    return [
        ['name' => 'Stack 與 Queue.pdf', 'page' => '第 4 頁'],
        ['name' => 'Stack 與 Queue.pdf', 'page' => '第 7 頁'],
        ['name' => '期中複習講義.pdf',   'page' => '第 12 頁'],
    ];
}

function cm_chapter_cards(): array
{
    return [
        'Stack：LIFO',
        'Queue：FIFO',
        'Stack 常用於 DFS',
        'Queue 常用於 BFS',
    ];
}

/* -------------------------------------------------
 * 測驗題目
 * ------------------------------------------------- */
function cm_quiz(): array
{
    return [
        [
            'q'       => 'Stack 的主要特性是什麼？',
            'options' => ['FIFO', 'LIFO', 'Random Access', 'Hashing'],
            'answer'  => 1,
            'explain' => 'Stack 是 Last In First Out，最後放入的資料會最先被取出。',
        ],
        [
            'q'       => 'Queue 的主要特性是什麼？',
            'options' => ['LIFO', 'FIFO', 'Sorted Order', 'Binary Search'],
            'answer'  => 1,
            'explain' => 'Queue 是 First In First Out，先進入的資料會先被取出，像排隊一樣。',
        ],
        [
            'q'       => '下列何者最適合使用 Stack 來實作？',
            'options' => ['CPU 排程', '函式遞迴呼叫', '印表機列印佇列', '網路封包緩衝'],
            'answer'  => 1,
            'explain' => '函式遞迴呼叫使用呼叫堆疊（call stack），符合 LIFO 特性。',
        ],
        [
            'q'       => '下列何者最適合使用 Queue 來實作？',
            'options' => ['括號配對檢查', '運算式求值', '排隊買飲料系統', 'DFS 深度優先搜尋'],
            'answer'  => 2,
            'explain' => '排隊系統先到先服務，符合 Queue 的 FIFO 特性。',
        ],
        [
            'q'       => 'BFS（廣度優先搜尋）通常使用哪一種資料結構？',
            'options' => ['Stack', 'Queue', 'Hash Table', 'Binary Heap'],
            'answer'  => 1,
            'explain' => 'BFS 一層一層擴展，需要 Queue 來維持先進先出的探訪順序；DFS 則常用 Stack。',
        ],
    ];
}

/* -------------------------------------------------
 * 弱點分析 / 圖表資料
 * ------------------------------------------------- */
function cm_mastery(): array
{
    return [
        'labels' => ['Array', 'Linked List', 'Stack', 'Queue', 'Tree', 'Graph'],
        'values' => [82, 64, 76, 58, 42, 35],
    ];
}

function cm_weekly_time(): array
{
    return [
        'labels' => ['週一', '週二', '週三', '週四', '週五', '週六', '週日'],
        'values' => [0.5, 1.2, 0.8, 1.0, 0.6, 0.9, 1.5],
    ];
}

function cm_error_ratio(): array
{
    return [
        'labels' => ['概念理解', '程式操作', '時間複雜度', '應用情境'],
        'values' => [35, 25, 22, 18],
    ];
}

function cm_weak_ranking(): array
{
    return [
        ['name' => 'Graph 搜尋',  'score' => 35],
        ['name' => 'Tree 基礎',   'score' => 42],
        ['name' => 'Queue 應用',  'score' => 58],
        ['name' => 'Linked List', 'score' => 64],
    ];
}

function cm_recent_materials(): array
{
    return [
        ['name' => 'Stack 與 Queue.pdf', 'course' => '資料結構', 'time' => '2 小時前'],
        ['name' => '極限與連續.pdf',     'course' => '微積分',   'time' => '昨天'],
        ['name' => 'CPU 架構.pdf',       'course' => '計算機概論', 'time' => '3 天前'],
    ];
}

function cm_ai_tasks(): array
{
    return [
        ['title' => '完成 Stack / Queue 測驗',   'meta' => '資料結構 · 約 8 分鐘', 'icon' => 'bi-clipboard-check'],
        ['title' => '複習 Tree 白話教學',         'meta' => '資料結構 · 約 12 分鐘','icon' => 'bi-lightbulb'],
        ['title' => '練習極限 10 題',             'meta' => '微積分 · 約 15 分鐘',  'icon' => 'bi-pencil-square'],
    ];
}

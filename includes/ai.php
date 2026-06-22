<?php
/**
 * ai.php — OpenAI（mini）用戶端
 *
 * 讀取專案根目錄 .env 的 openai_api_key（可選 openai_model、openai_base_url），
 * 以 cURL 呼叫 Chat Completions，回傳純文字回覆。
 *
 * 預設模型 gpt-4o-mini：便宜、快、適合教材整理與問答這類 demo 任務。
 */

class AIException extends Exception {}

/**
 * 讀取 .env 設定（首次呼叫時解析整個檔案並快取）。
 */
function cm_env(string $key, ?string $default = null): ?string
{
    static $env = null;
    if ($env === null) {
        $env = [];
        $path = __DIR__ . '/../.env';
        if (is_file($path)) {
            foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
                $line = trim($line);
                if ($line === '' || $line[0] === '#') continue;
                $pos = strpos($line, '=');
                if ($pos === false) continue;
                $k = trim(substr($line, 0, $pos));
                $v = trim(substr($line, $pos + 1));
                $v = trim($v, "\"'");           // 去掉外層引號
                $env[$k] = $v;
            }
        }
    }
    return $env[$key] ?? $default;
}

class AIClient
{
    private string $endpoint;
    private string $key;
    private string $model;

    public function __construct()
    {
        $base = rtrim((string) cm_env('openai_base_url', 'https://api.openai.com/v1'), '/');
        $this->endpoint = $base . '/chat/completions';
        $this->key   = (string) cm_env('openai_api_key', '');
        $this->model = (string) cm_env('openai_model', 'gpt-4o-mini');
        if ($this->key === '') {
            throw new AIException('尚未設定 OpenAI 金鑰，請在 .env 加入 openai_api_key');
        }
    }

    /**
     * @param array $messages  [['role'=>'system|user|assistant','content'=>'...'], ...]
     * @return string 模型回覆純文字
     */
    public function chat(array $messages, array $opts = []): string
    {
        $payload = [
            'model'       => $opts['model'] ?? $this->model,
            'messages'    => $messages,
            'temperature' => $opts['temperature'] ?? 0.4,
            'max_tokens'  => $opts['max_tokens'] ?? 700,
        ];
        if (!empty($opts['json'])) {
            $payload['response_format'] = ['type' => 'json_object'];
        }

        $ch = curl_init($this->endpoint);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_TIMEOUT        => 60,
            CURLOPT_CONNECTTIMEOUT => 15,
            CURLOPT_HTTPHEADER     => [
                'Content-Type: application/json',
                'Authorization: Bearer ' . $this->key,
            ],
            CURLOPT_POSTFIELDS     => json_encode($payload, JSON_UNESCAPED_UNICODE),
        ]);
        $resp = curl_exec($ch);
        if ($resp === false) {
            throw new AIException('連線 OpenAI 失敗：' . curl_error($ch));
        }
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $json = json_decode($resp, true);

        if ($code !== 200) {
            $msg = $json['error']['message'] ?? ('HTTP ' . $code);
            throw new AIException('OpenAI 錯誤：' . $msg);
        }
        $content = $json['choices'][0]['message']['content'] ?? '';
        if ($content === '') {
            throw new AIException('OpenAI 未回傳內容');
        }
        return trim($content);
    }
}

/* =================================================================
 * AI 領域 helper — 依真實課程／章節生成內容，結果快取在 $_SESSION。
 * 任何失敗都會 fallback 回 data.php 的示範資料，頁面永不開天窗。
 * ================================================================= */

/** 呼叫 OpenAI 並要求回 JSON，回傳解碼後陣列 */
function cm_ai_json(string $system, string $user, int $maxTokens = 900): array
{
    $reply = (new AIClient())->chat(
        [['role' => 'system', 'content' => $system], ['role' => 'user', 'content' => $user]],
        ['json' => true, 'max_tokens' => $maxTokens, 'temperature' => 0.5]
    );
    $data = json_decode($reply, true);
    if (!is_array($data)) throw new AIException('AI 回傳非 JSON');
    return $data;
}

/** 取某課的章節名稱清單（給 prompt 當上下文） */
function cm_ai_chapter_names(int $courseId): array
{
    $modules = cm_course_modules($courseId);
    return array_slice(array_map(fn($m) => $m['name'], $modules), 0, 30);
}

/** 課程頁：AI 重點整理 + 考點預測 */
function cm_ai_course_overview(int $courseId): array
{
    if (isset($_SESSION['cm_ai']['overview'][$courseId])) {
        return $_SESSION['cm_ai']['overview'][$courseId];
    }
    $course   = cm_course($courseId);
    $chapters = cm_ai_chapter_names($courseId);

    $sys = "你是大學課程 AI 助教。根據課程與章節，整理這門課的學習重點與考點預測。"
        . "只輸出 JSON，格式："
        . '{"key_points":["重點1",...](4~6 條),'
        . '"predictions":[{"title":"考點標題","level":"高或中","note":"一句說明"},...](4~5 個)}。'
        . "用繁體中文，內容貼近課程主題、精簡好讀。";
    $usr = "課程：{$course['name']}（老師：{$course['teacher']}）。章節：" . implode('、', $chapters);

    try {
        $data = cm_ai_json($sys, $usr, 900);
        $out = ['key_points' => [], 'predictions' => []];
        foreach (($data['key_points'] ?? []) as $k) {
            $k = trim((string) $k);
            if ($k !== '') $out['key_points'][] = $k;
        }
        foreach (($data['predictions'] ?? []) as $p) {
            if (empty($p['title'])) continue;
            $lvl = (($p['level'] ?? '中') === '高') ? '高' : '中';
            $out['predictions'][] = [
                'title' => (string) $p['title'],
                'level' => $lvl,
                'note'  => (string) ($p['note'] ?? ''),
            ];
        }
        if (!$out['key_points'] || !$out['predictions']) throw new AIException('空結果');
    } catch (Throwable $e) {
        $out = ['key_points' => cm_key_points(), 'predictions' => cm_exam_predictions()];
    }
    $_SESSION['cm_ai']['overview'][$courseId] = $out;
    return $out;
}

/** 測驗：AI 依課程生成單選題 [{q,options,answer,explain}] */
function cm_ai_quiz(int $courseId, int $n = 5): array
{
    if (isset($_SESSION['cm_ai']['quiz'][$courseId])) {
        return $_SESSION['cm_ai']['quiz'][$courseId];
    }
    $course   = cm_course($courseId);
    $chapters = cm_ai_chapter_names($courseId);

    $sys = "你是大學課程出題老師。為這門課出 {$n} 題單選題（每題 4 個選項）。"
        . "只輸出 JSON："
        . '{"questions":[{"q":"題目","options":["A","B","C","D"],"answer":0,"explain":"解析"},...]}。'
        . "answer 是正確選項的索引（0 起算）。用繁體中文，題目貼近課程主題、難度適中，解析精簡清楚。";
    $usr = "課程：{$course['name']}。章節：" . implode('、', $chapters);

    try {
        $data = cm_ai_json($sys, $usr, 1500);
        $qs = [];
        foreach (($data['questions'] ?? []) as $q) {
            if (empty($q['q']) || empty($q['options']) || !is_array($q['options']) || count($q['options']) < 2) continue;
            $ans = (int) ($q['answer'] ?? 0);
            if ($ans < 0 || $ans >= count($q['options'])) $ans = 0;
            $qs[] = [
                'q'       => (string) $q['q'],
                'options' => array_map('strval', array_slice($q['options'], 0, 4)),
                'answer'  => min($ans, 3),
                'explain' => (string) ($q['explain'] ?? ''),
            ];
        }
        if (!$qs) throw new AIException('空結果');
    } catch (Throwable $e) {
        $qs = cm_quiz();
    }
    $_SESSION['cm_ai']['quiz'][$courseId] = $qs;
    return $qs;
}

/** 考前救命包：{must:[], exam:[], pitfalls:[]} */
function cm_ai_rescue(int $courseId, string $chapter = ''): array
{
    $key = $courseId . '|' . $chapter;
    if (isset($_SESSION['cm_ai']['rescue'][$key])) {
        return $_SESSION['cm_ai']['rescue'][$key];
    }
    $course   = cm_course($courseId);
    $chapters = cm_ai_chapter_names($courseId);

    $sys = "你是大學課程 AI 助教，產生『考前救命包』。只輸出 JSON："
        . '{"must":["必記重點",...](3~5 條),"exam":["高機率考點",...](3~4 條),"pitfalls":["最容易丟分的地方",...](2~3 條)}。'
        . "用繁體中文，精簡、好記。";
    $usr = "課程：{$course['name']}。" . ($chapter !== '' ? "聚焦章節：{$chapter}。" : '')
        . "章節：" . implode('、', $chapters);

    try {
        $data = cm_ai_json($sys, $usr, 700);
        $clean = fn($arr) => array_values(array_filter(array_map(fn($x) => trim((string) $x), is_array($arr) ? $arr : [])));
        $out = [
            'must'     => $clean($data['must'] ?? []),
            'exam'     => $clean($data['exam'] ?? []),
            'pitfalls' => $clean($data['pitfalls'] ?? []),
        ];
        if (!$out['must'] && !$out['exam']) throw new AIException('空結果');
    } catch (Throwable $e) {
        $out = [
            'must'     => ['（AI 暫時無法產生，請稍後再試）'],
            'exam'     => [],
            'pitfalls' => [],
        ];
    }
    $_SESSION['cm_ai']['rescue'][$key] = $out;
    return $out;
}

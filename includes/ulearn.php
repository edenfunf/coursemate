<?php
/**
 * ulearn.php — 國立虎尾科技大學 ULearn（TronClass）真實後端用戶端
 *
 * 流程：
 *   1. 取得 Keycloak CAS 登入頁，解析表單的 session_code / execution / tab_id
 *   2. 取得圖形驗證碼（/captcha/code 回 {image,key}）→ tesseract OCR 出 code
 *   3. POST username/password/captchaCode/captchaKey 至 login-actions/authenticate
 *   4. 成功 → 302 帶 CAS ticket 轉回 ULearn → ULearn 建立 session（寫進 cookie jar）
 *   5. 之後以同一份 cookie 打 /api/* JSON API 取得課程、章節、教材等真實資料
 *
 * 驗證碼以 OCR 自動辨識，辨識錯誤就換一張重試（驗證碼每次刷新）。
 */

class UlearnException extends Exception {}

class UlearnClient
{
    const BASE = 'https://ulearn.nfu.edu.tw';
    const IDP  = 'https://identity.nfu.edu.tw';
    const UA   = 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0 Safari/537.36';

    private string $cookieFile;
    private bool $debug;

    public function __construct(string $cookieFile, bool $debug = false)
    {
        $this->cookieFile = $cookieFile;
        $this->debug = $debug;
    }

    private function log(string $msg): void
    {
        if ($this->debug) {
            fwrite(STDERR, '[ulearn] ' . $msg . "\n");
        }
    }

    /* ---------------------------------------------------------------
     * 低階 HTTP（共用 cookie jar）
     * ------------------------------------------------------------- */
    private function curl(string $url, array $opt = []): array
    {
        $ch = curl_init($url);
        $headers = [];
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => $opt['follow'] ?? true,
            CURLOPT_MAXREDIRS      => 12,
            CURLOPT_COOKIEFILE     => $this->cookieFile,
            CURLOPT_COOKIEJAR      => $this->cookieFile,
            CURLOPT_USERAGENT      => self::UA,
            CURLOPT_TIMEOUT        => 30,
            CURLOPT_CONNECTTIMEOUT => 15,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_ENCODING       => '',
            CURLOPT_HTTPHEADER     => $opt['headers'] ?? [
                'Accept-Language: zh-TW,zh;q=0.9,en;q=0.8',
            ],
            CURLOPT_HEADERFUNCTION => function ($c, $line) use (&$headers) {
                $headers[] = $line;
                return strlen($line);
            },
        ]);
        if (isset($opt['post'])) {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $opt['post']); // string = urlencoded
        }
        $body = curl_exec($ch);
        if ($body === false) {
            $err = curl_error($ch);
            throw new UlearnException("連線失敗：$err");
        }
        $info = curl_getinfo($ch);
        return ['body' => $body, 'info' => $info, 'headers' => $headers];
    }

    /* ---------------------------------------------------------------
     * 1) 取得登入頁，解析 Keycloak 表單參數
     * ------------------------------------------------------------- */
    private function fetchLoginForm(): string
    {
        $res = $this->curl(self::BASE . '/login?next=/user/index');
        $html = $res['body'];

        if (!preg_match('#action="(https://identity\.nfu\.edu\.tw/auth/realms/nfu/login-actions/authenticate\?[^"]+)"#', $html, $m)) {
            if (strpos($res['info']['url'], '/user/index') !== false) {
                throw new UlearnException('已是登入狀態');
            }
            throw new UlearnException('找不到登入表單，ULearn 頁面結構可能已改變');
        }
        $action = html_entity_decode($m[1]);
        $this->log('login action = ' . $action);
        return $action;
    }

    /* ---------------------------------------------------------------
     * 2) 取得驗證碼 {image(base64), key} 並 OCR
     * ------------------------------------------------------------- */
    private function fetchCaptcha(): array
    {
        $res = $this->curl(self::IDP . '/auth/realms/nfu/captcha/code', [
            'headers' => ['Accept: application/json', 'X-Requested-With: XMLHttpRequest'],
        ]);
        $json = json_decode($res['body'], true);
        if (!isset($json['image'], $json['key'])) {
            throw new UlearnException('取得驗證碼失敗');
        }
        $b64 = preg_replace('#^data:image/\w+;base64,#', '', $json['image']);
        $png = base64_decode($b64);
        $code = $this->ocr($png);
        return ['key' => $json['key'], 'code' => $code];
    }

    /* ---------------------------------------------------------------
     * 圖形驗證碼 OCR（GD 預處理 + tesseract）
     * 驗證碼為 4 碼英數（含大小寫），彩色字 + 細干擾線、白底。
     * ------------------------------------------------------------- */
    private function ocr(string $png): string
    {
        $src = imagecreatefromstring($png);
        if (!$src) return '';
        $w = imagesx($src);
        $h = imagesy($src);

        // 1) 二值化：非近白即視為文字（black=1）
        $g = [];
        for ($y = 0; $y < $h; $y++) {
            for ($x = 0; $x < $w; $x++) {
                $rgb = imagecolorat($src, $x, $y);
                $r = ($rgb >> 16) & 0xFF;
                $gg = ($rgb >> 8) & 0xFF;
                $b = $rgb & 0xFF;
                $lum = 0.299 * $r + 0.587 * $gg + 0.114 * $b;
                $g[$y][$x] = ($lum < 180) ? 1 : 0;
            }
        }

        // 2) 形態學開運算（先侵蝕後膨脹）：消掉細干擾線與漂浮小圈圈，保留粗字
        $g = $this->morph($g, $w, $h, true);   // erode
        $g = $this->morph($g, $w, $h, false);  // dilate

        // 3) 放大 5 倍輸出
        $scale = 5;
        $out = imagecreatetruecolor($w * $scale, $h * $scale);
        $white = imagecolorallocate($out, 255, 255, 255);
        $black = imagecolorallocate($out, 0, 0, 0);
        imagefilledrectangle($out, 0, 0, $w * $scale, $h * $scale, $white);
        for ($y = 0; $y < $h; $y++) {
            for ($x = 0; $x < $w; $x++) {
                if ($g[$y][$x]) {
                    imagefilledrectangle($out, $x * $scale, $y * $scale, $x * $scale + $scale - 1, $y * $scale + $scale - 1, $black);
                }
            }
        }
        $tmp = tempnam(sys_get_temp_dir(), 'cap') . '.png';
        imagepng($out, $tmp);

        $whitelist = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789';
        $devnull = (stripos(PHP_OS, 'WIN') === 0) ? '2>NUL' : '2>/dev/null';
        $cmd = sprintf(
            'tesseract %s stdout --psm 7 -c tessedit_char_whitelist=%s %s',
            escapeshellarg($tmp),
            escapeshellarg($whitelist),
            $devnull
        );
        $raw = shell_exec($cmd);
        @unlink($tmp);

        $code = preg_replace('/[^A-Za-z0-9]/', '', (string) $raw);
        $this->log("ocr raw=" . trim((string)$raw) . " -> $code");
        return $code;
    }

    /** 3x3 形態學：$erode=true 侵蝕，false 膨脹 */
    private function morph(array $g, int $w, int $h, bool $erode): array
    {
        $o = [];
        for ($y = 0; $y < $h; $y++) {
            for ($x = 0; $x < $w; $x++) {
                $acc = $erode ? 1 : 0;
                for ($dy = -1; $dy <= 1; $dy++) {
                    for ($dx = -1; $dx <= 1; $dx++) {
                        $ny = $y + $dy; $nx = $x + $dx;
                        $v = ($ny < 0 || $nx < 0 || $ny >= $h || $nx >= $w) ? 0 : $g[$ny][$nx];
                        $acc = $erode ? min($acc, $v) : max($acc, $v);
                    }
                }
                $o[$y][$x] = $acc;
            }
        }
        return $o;
    }

    /* ---------------------------------------------------------------
     * 3-4) 完整登入（OCR 失敗自動換驗證碼重試）
     * ------------------------------------------------------------- */
    public function login(string $username, string $password, int $maxTries = 20): bool
    {
        $okCaptcha = 0;
        for ($i = 1; $i <= $maxTries; $i++) {
            // 每次嘗試都用全新的工作階段：清 cookie → 重抓登入頁 → 重抓驗證碼。
            // 這樣每一次嘗試都等同「乾淨單發」，避免失敗後 session_code 失效連帶卡死。
            @unlink($this->cookieFile);
            try {
                $action = $this->fetchLoginForm();
            } catch (UlearnException $e) {
                if ($e->getMessage() === '已是登入狀態') return true;
                throw $e;
            }

            $cap = $this->fetchCaptcha();
            if (strlen($cap['code']) !== 4) {
                $this->log("try #$i: OCR 非 4 碼（{$cap['code']}），換一張");
                continue;
            }
            $okCaptcha++;

            $post = http_build_query([
                'username'    => $username,
                'password'    => $password,
                'captchaCode' => $cap['code'],
                'captchaKey'  => $cap['key'],
                'login'       => 'Login',
            ]);
            $res = $this->curl($action, [
                'post'    => $post,
                'headers' => ['Content-Type: application/x-www-form-urlencoded', 'Accept-Language: zh-TW,zh;q=0.9'],
            ]);

            $finalUrl = $res['info']['url'];
            $this->log("try #$i: code={$cap['code']} -> $finalUrl");

            // 成功：被導回 ulearn（拿到 CAS ticket、建立 session）
            if (strpos($finalUrl, 'ulearn.nfu.edu.tw') !== false
                && strpos($finalUrl, 'identity.nfu.edu.tw') === false
                && $this->isLoggedIn()) {
                $this->log("登入成功（第 $i 次嘗試）");
                return true;
            }

            // 帳密錯誤（非驗證碼錯）→ 直接報錯，不再重試。
            // Keycloak 密碼錯誤頁含 "kc-feedback" / 帳號或密碼字樣。
            if (preg_match('/(帳號或密碼|Invalid username or password|使用者名稱或密碼)/iu', $res['body'])) {
                throw new UlearnException('帳號或密碼錯誤');
            }
        }
        throw new UlearnException("登入失敗：驗證碼共試 {$okCaptcha} 次仍未通過，請稍後再試");
    }

    /* ---------------------------------------------------------------
     * 是否已登入（打一支需要登入的 API 驗證）
     * ------------------------------------------------------------- */
    public function isLoggedIn(): bool
    {
        try {
            $res = $this->curl(self::BASE . '/api/profile', [
                'headers' => ['Accept: application/json', 'X-Requested-With: XMLHttpRequest'],
                'follow'  => false,
            ]);
            return $res['info']['http_code'] === 200
                && strpos($res['info']['content_type'] ?? '', 'json') !== false;
        } catch (UlearnException $e) {
            return false;
        }
    }

    /* ---------------------------------------------------------------
     * API GET（回傳已解碼的陣列）
     * ------------------------------------------------------------- */
    public function api(string $path): array
    {
        $url = (strpos($path, 'http') === 0) ? $path : self::BASE . $path;
        $res = $this->curl($url, [
            'headers' => ['Accept: application/json', 'X-Requested-With: XMLHttpRequest'],
            'follow'  => false,
        ]);
        if ($res['info']['http_code'] !== 200) {
            throw new UlearnException("API $path 回應 {$res['info']['http_code']}（可能未登入或工作階段過期）");
        }
        $json = json_decode($res['body'], true);
        if ($json === null) {
            throw new UlearnException("API $path 回應非 JSON");
        }
        return $json;
    }

    /**
     * 並行 GET 多個 API（curl_multi），回傳 path => 已解碼陣列（失敗則 null）。
     * 用於登入後一次同步多門課，大幅縮短等待時間。
     */
    public function apiMulti(array $paths): array
    {
        $mh = curl_multi_init();
        $handles = [];
        foreach ($paths as $path) {
            $url = (strpos($path, 'http') === 0) ? $path : self::BASE . $path;
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_COOKIEFILE     => $this->cookieFile, // 只讀，避免並行寫入競爭
                CURLOPT_USERAGENT      => self::UA,
                CURLOPT_TIMEOUT        => 30,
                CURLOPT_ENCODING       => '',
                CURLOPT_HTTPHEADER     => ['Accept: application/json', 'X-Requested-With: XMLHttpRequest'],
            ]);
            curl_multi_add_handle($mh, $ch);
            $handles[$path] = $ch;
        }
        do {
            $status = curl_multi_exec($mh, $running);
            if ($running) curl_multi_select($mh, 1.0);
        } while ($running && $status === CURLM_OK);

        $out = [];
        foreach ($handles as $path => $ch) {
            $body = curl_multi_getcontent($ch);
            $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $out[$path] = ($code === 200) ? json_decode($body, true) : null;
            curl_multi_remove_handle($mh, $ch);
        }
        curl_multi_close($mh);
        return $out;
    }

    /* ---------------------------------------------------------------
     * 領域方法
     * ------------------------------------------------------------- */
    public function getUser(): array
    {
        return $this->api('/api/profile');
    }

    public function getCourses(): array
    {
        $data = $this->api('/api/user/recently-visited-courses');
        return $data['visited_courses'] ?? [];
    }

    public function getCourseModules(int $courseId): array
    {
        $data = $this->api("/api/courses/$courseId/modules");
        return $data['modules'] ?? [];
    }

    public function getCourseActivities(int $courseId): array
    {
        $data = $this->api("/api/courses/$courseId/activities?sub_course_id=0");
        return $data['activities'] ?? [];
    }

    public function getTodos(): array
    {
        return $this->api('/api/todos?no-intercept=true');
    }
}

# CourseMate AI

> 一個與校園學習平台整合的 AI 學習助教。學生以校園帳號登入後，系統自動同步本學期課程與教材，並由 AI 依各課章節提供問答、白話講解、考前重點與測驗。

CourseMate AI 是一套 PHP 多頁式 Web 應用，已實際串接 **國立虎尾科技大學 ULearn（TronClass）** 與 **OpenAI**。

---

## 主要功能

- **校園單一登入（SSO）** — 透過 Keycloak（CAS 協定）以校園帳號登入；圖形驗證碼由後端 tesseract OCR 自動辨識，辨識失敗會自動換圖重試。密碼僅用於當次登入、不儲存，每個工作階段使用獨立 cookie 並於登出時清除。
- **課程與教材自動同步** — 登入後以 cURL 呼叫 TronClass JSON API，取得使用者本學期的課程、授課教師、章節、教材檔案、作業與學習進度。
- **AI 學習工作區** — 四種模式即時對話：問答、白話教學、考前衝刺、出題練習，回應依當前課程與章節主題生成。
- **AI 重點整理與考點預測** — 課程頁依章節生成重點摘要與可能考點。
- **AI 自動出題測驗** — 依課程章節即時產生單選題，作答後立即顯示對錯與解析。
- **考前救命包** — 將指定章節濃縮成必記重點、考點與易錯提醒。
- **學習分析儀表板** — 掌握度、學習時數、錯題比例等視覺化圖表。

---

## 技術架構

| 層面 | 使用技術 |
| --- | --- |
| 後端 | PHP 8.x（多頁式，無框架） |
| 校園整合 | cURL + Keycloak SSO + TronClass REST API |
| 驗證碼辨識 | GD 影像前處理 + tesseract OCR |
| AI | OpenAI Chat Completions（預設 `gpt-4o-mini`） |
| 前端 | 原生 JavaScript、Chart.js、Bootstrap Icons |
| 樣式 | 自訂 CSS（設計變數、RWD 響應式） |

核心整合程式集中於：

- `includes/ulearn.php` — ULearn 用戶端（SSO 登入、OCR、API 呼叫）
- `includes/session.php` — 登入工作階段與資料同步
- `includes/ai.php` — OpenAI 用戶端

---

## 檔案結構

```
coursemate-ai/
├── index.php           # 首頁
├── login.php           # 校園 SSO 登入與課程同步
├── dashboard.php       # 學習總覽（課程、摘要、圖表）
├── course.php          # 課程頁（教材、AI 重點整理、考點預測）
├── workspace.php       # AI 學習工作區（章節樹 / 對話 / 引用來源）
├── quiz.php            # AI 自動出題測驗
├── analytics.php       # 學習分析儀表板
│
├── includes/
│   ├── header.php      # 共用 <head> 與資源載入
│   ├── navbar.php      # 導覽列
│   ├── footer.php      # 共用頁尾
│   ├── ulearn.php      # ULearn 用戶端（SSO + OCR + API）
│   ├── session.php     # 登入工作階段與資料同步
│   ├── ai.php          # OpenAI 用戶端
│   └── data.php        # 靜態內容與 API 無法連線時的後備資料
│
├── assets/
│   ├── css/style.css   # 全站樣式
│   └── js/             # main / login / workspace / quiz / charts
│
├── .env.example        # 環境變數範本
└── README.md
```

---

## 安裝與執行

### 系統需求

- PHP 8.x，並啟用 `curl`、`gd`、`mbstring` 擴充
- [tesseract OCR](https://github.com/tesseract-ocr/tesseract)（自動辨識登入驗證碼，需在 PATH 中）

```bash
# macOS
brew install tesseract tesseract-lang

# Ubuntu / Debian
sudo apt install tesseract-ocr
```

### 設定環境變數

複製 `.env.example` 為 `.env`，填入你的 OpenAI 金鑰：

```bash
cp .env.example .env
```

```ini
openai_api_key=sk-your-key-here
openai_model=gpt-4o-mini          # 選填
openai_base_url=https://api.openai.com/v1   # 選填
```

> `.env` 已列入 `.gitignore`，金鑰不會被提交。

### 啟動

使用 PHP 內建伺服器：

```bash
cd coursemate-ai
php -S localhost:8000
# 瀏覽 http://localhost:8000/
```

或將整個資料夾放入 XAMPP 的 `htdocs/` 後啟動 Apache，瀏覽 `http://localhost/coursemate-ai/`。

> 登入需能連線至 `ulearn.nfu.edu.tw` 與 `identity.nfu.edu.tw`。

---

## 使用流程

1. 首頁點「開始使用」進入登入頁。
2. 以校園帳號登入，系統自動同步本學期課程與教材。
3. 在學習總覽選擇課程，進入課程頁查看教材、AI 重點整理與考點預測。
4. 進入 AI 學習工作區，切換模式與 AI 對話。
5. 生成測驗作答，於學習分析頁檢視掌握度與錯題分布。

---

## 授權

© 2025 CourseMate AI

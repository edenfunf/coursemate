# CourseMate AI — AI 教學與問答平台（原型）

> 給學生使用的 AI 學習平台。學生登入學校教學平台帳號後，系統自動同步本學期課程；學生選擇一門課，AI 會根據該課教師上傳的講義與教材，幫忙整理重點、白話教學、問答、出題與分析弱點。

本專案為 **PHP 多頁式網站**，並已**實際串接虎尾科大 ULearn（TronClass）平台**：

- **真實登入**：透過校園 Keycloak SSO（CAS 協定）登入。圖形驗證碼由後端以 **tesseract OCR 自動辨識**（辨識失敗自動換一張重試），登入流程平均 1～3 秒完成。
- **真實資料**：登入後以 PHP cURL 呼叫 TronClass JSON API，抓取使用者本學期的**課程、教師、章節、教材檔案、作業、學習進度**，顯示於前端。
- **不儲存帳密**：密碼僅用於當次登入；每個工作階段使用獨立 cookie 檔，登出即清除。
- **AI 功能已串接真實 OpenAI**（預設 `gpt-4o-mini`），金鑰放在 `.env` 的 `openai_api_key`（已 gitignore，不寫死、不提交）。包含：
  - 工作區對話：問答 / 白話教學 / 考前衝刺 / 出題練習（依課程與章節即時回答）
  - 課程頁「AI 重點整理」與「考點預測」（依章節生成）
  - 測驗題目（依課程章節即時出單選題）
  - 工作區「考前救命包」（依章節濃縮必記重點 / 考點 / 易錯）
  - 生成結果以 `$_SESSION` 快取，AI 失敗時自動 fallback 回示範資料，頁面不開天窗。
- 受教材 PDF `allow_download: false` 限制，AI 目前依「課程／章節標題」作答，尚未讀取講義全文。
- 弱點分析圖表、學習總覽的學習時數 / 弱點排行仍為示範資料（ULearn 未提供真實作答與時數紀錄，屬學習數據而非 AI 生成）。

> ⚠️ 真實登入相關程式集中在 `includes/ulearn.php`（SSO + OCR + API 用戶端）與 `includes/session.php`（登入工作階段與資料同步）。

---

## ✨ 特色

- 成熟、乾淨、高級的教育科技產品視覺（參考 Notion / Linear / Apple / Perplexity / Khan Academy）
- 淺色系、留白充足、精緻排版、克制動畫，**非廉價 AI 模板感**
- 標準 PHP 多頁式架構（**非 SPA、無 React / Vue / Next.js**）
- 假資料集中於 `includes/data.php`，頁面 `include` 後即可使用
- Chart.js 視覺化、vanilla JavaScript 互動、Bootstrap Icons 圖示
- RWD 響應式，桌機 / 手機皆可瀏覽

---

## 🗂 檔案結構

```
coursemate-ai/
│
├── index.php           # 首頁（產品官網：Hero、特色、流程、介面預覽、CTA）
├── login.php           # 登入頁（模擬登入 ULearn + 同步課程 loading 動畫）
├── dashboard.php       # 學習總覽（問候、今日摘要、課程卡、學習圖表）
├── course.php          # 課程頁（總覽、教材列表、AI 重點整理、考點預測）
├── workspace.php       # AI 學習工作區（三欄式：章節樹 / 教學對話 / 引用來源）
├── quiz.php            # 測驗頁（一題一題互動測驗 + 結果卡）
├── analytics.php       # 弱點分析頁（掌握度 / 學習時間 / 錯誤比例圖表）
│
├── includes/
│   ├── header.php      # 共用 <head> 與字體 / 圖示 / 樣式載入
│   ├── navbar.php      # 導覽列（行銷版 / 應用版兩種模式）
│   ├── footer.php      # 共用頁尾與全站 JS 載入
│   └── data.php        # ★ 所有假資料集中於此（課程 / 教材 / 對話 / 題目 / 圖表）
│
├── assets/
│   ├── css/
│   │   └── style.css   # 全站樣式（設計變數、元件、響應式、動畫）
│   ├── js/
│   │   ├── main.js     # 進場動畫、數字滾動、進度條、行動選單
│   │   ├── login.js    # 登入同步課程 loading 流程
│   │   ├── workspace.js# 模式切換、假 AI 回覆、Modal、Toast
│   │   ├── quiz.js     # 互動測驗邏輯與結果計算
│   │   └── charts.js   # Chart.js 圖表設定
│   └── images/         # 預留圖片資源（目前以 icon / CSS 繪製，暫無圖片）
│
└── README.md
```

---

## 🚀 在 XAMPP 上執行

1. 安裝並啟動 [XAMPP](https://www.apachefriends.org/)。
2. 將整個 `coursemate-ai` 資料夾複製到 XAMPP 的 `htdocs` 目錄下：
   - Windows：`C:\xampp\htdocs\coursemate-ai`
   - macOS：`/Applications/XAMPP/htdocs/coursemate-ai`
3. 開啟 XAMPP 控制台，啟動 **Apache**。
4. 瀏覽器開啟：

   ```
   http://localhost/coursemate-ai/
   ```

   即可看到首頁。

> 不需要資料庫、不需要啟動 MySQL。本專案使用 PHP（建議 8.x）。

### 真實登入的系統需求

由於要自動辨識 ULearn 登入驗證碼，伺服器需安裝 **tesseract OCR**，且 PHP 需啟用 **curl、gd、mbstring** 擴充：

```bash
# macOS
brew install tesseract tesseract-lang

# Ubuntu / Debian
sudo apt install tesseract-ocr
```

PHP 程式會以 `shell_exec('tesseract …')` 呼叫，請確認 `tesseract` 在 PATH 中。
若所在環境無法連到 `ulearn.nfu.edu.tw` / `identity.nfu.edu.tw`（例如純離線），則無法登入，但行銷首頁仍可瀏覽。

### 其他執行方式

**內建 PHP 開發伺服器（免裝 XAMPP）：**

```bash
cd coursemate-ai
php -S localhost:8000
# 開啟 http://localhost:8000/
```

---

## 🧭 操作流程（Demo 動線）

1. **首頁** `index.php` → 點「開始使用」
2. **登入頁** `login.php` → 已預填示範帳號，直接按「登入並同步課程」
   → 顯示同步 loading（同步課程 → 讀取教材 → 建立學習空間）→ 進入 Dashboard
3. **學習總覽** `dashboard.php` → 點任一課程卡片（例如「資料結構」）
4. **課程頁** `course.php?id=1` → 看教材列表 / 重點整理 / 考點預測 → 點「進入 AI 學習工作區」
5. **工作區** `workspace.php?course_id=1`
   - 左側切換學習模式（問答 / 白話教學 / 考前衝刺 / 出題練習），中間內容隨之改變
   - 下方輸入問題送出，AI 會以假回覆即時回應
   - 右側「生成 5 題練習」→ 測驗頁；「產生考前救命包」→ 彈出 Modal
6. **測驗頁** `quiz.php?course_id=1` → 一題一題作答，即時對錯與解析 → 完成顯示結果卡
7. **弱點分析** `analytics.php` → 掌握度長條圖、學習時間折線圖、錯誤比例圓餅圖 + AI 建議

---

## 🎨 設計規格

| 項目 | 值 |
| --- | --- |
| 背景 | `#F7F8FA`、`#FFFFFF` |
| 主要文字 | `#111827` |
| 次要文字 | `#6B7280` |
| 主色 | `#2563EB`（輔以 `#4F46E5`） |
| 輔助底色 | `#EEF2FF` |
| 邊框 | `#E5E7EB` |
| 成功 / 警示 | `#10B981` / `#F59E0B` |
| 圓角 | 卡片 16–24px |
| 字體 | Inter + Noto Sans TC（中文） |

動畫：頁面淡入、卡片 hover 微浮起、按鈕 hover 微放大、數據載入計數、Quiz 切換、Modal 開啟、登入同步 loading——皆細緻克制。

---

## 🔌 未來擴充方向

本原型刻意把資料與畫面分離，方便日後接上真實後端：

- **接真實資料**：將 `includes/data.php` 內各 `cm_*()` 函式改為呼叫 API / 查詢資料庫即可，頁面端幾乎不需改動。
- **串接 ULearn / Moodle**：在 `login.php` 後端加上 OAuth / SSO 驗證與課程同步。
- **接真實 AI**：把 `workspace.js` 與 `quiz.php` 的假回覆改為呼叫後端的 LLM 服務（建議搭配教材向量檢索 RAG，確保「只依老師教材作答」）。
- **使用者狀態**：導入 session / 登入驗證、學習進度寫入資料庫。

---

## 📝 備註

- 本網站所有資料（學生姓名、課程、教師、教材、題目、圖表數值）皆為 **示意假資料**，僅供原型展示。
- 登入流程為前端演示，**不會傳送任何真實帳號密碼**。

© 2025 CourseMate AI · 原型展示

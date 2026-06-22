<?php
/**
 * header.php
 * 共用 <head> 與開頭 <body>。
 * 使用方式：在頁面最上方設定 $page_title 與（可選）$body_class，再 include 本檔。
 */
$page_title = $page_title ?? 'CourseMate AI';
$body_class = $body_class ?? '';
?>
<!DOCTYPE html>
<html lang="zh-Hant">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_title) ?> · CourseMate AI</title>
    <meta name="description" content="CourseMate AI － 根據老師教材打造的個人化 AI 助教。同步課程、解析講義、整理重點、生成練習題。">

    <!-- 字體：Inter + 思源黑體 fallback -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Noto+Sans+TC:wght@400;500;700&display=swap" rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <!-- 全站樣式 -->
    <link rel="stylesheet" href="assets/css/style.css">

    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><rect width='100' height='100' rx='24' fill='%232563EB'/><text x='50' y='68' font-size='56' text-anchor='middle' fill='white' font-family='Arial' font-weight='bold'>C</text></svg>">
</head>
<body class="<?= htmlspecialchars($body_class) ?>">

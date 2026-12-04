<?php
/** The page everybody sees while the site is in maintenance mode. It stands alone: no database, no components. */

declare(strict_types=1);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Back soon — Emoji add-on</title>
    <link rel="icon" href="/favicon.ico" sizes="32x32">
    <link rel="icon" href="/images/icon.svg" type="image/svg+xml">
    <style>
        html { color-scheme: light dark; }
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; font: 1rem/1.6 system-ui, -apple-system, "Segoe UI", sans-serif; background: #fff6de; color: #33230a; text-align: center; padding: 1.5rem; box-sizing: border-box; }
        img { width: 96px; height: 96px; }
        h1 { font-size: clamp(1.8rem, 6vw, 2.6rem); margin: 1rem 0 .4rem; }
        p { margin: 0; color: #6f5a3a; max-width: 28rem; }
        @media (prefers-color-scheme: dark) { body { background: #17100a; color: #fdf1d8; } p { color: #c9b591; } }
    </style>
</head>
<body>
<main>
    <img src="/images/icon.svg" alt="">
    <h1>Back soon</h1>
    <p>The Emoji add-on website is under maintenance. It will be back in a little while.</p>
</main>
</body>
</html>

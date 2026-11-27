<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Site Not Published — MorphWeb</title>
    <style>
        body {
            margin: 0;
            min-height: 100vh;
            display: grid;
            place-items: center;
            background: #FAF3F0;
            color: #1C2340;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            padding: 24px;
        }
        .card {
            max-width: 480px;
            background: #FFFDFB;
            border: 1px solid rgba(28, 35, 64, 0.16);
            border-radius: 6px;
            padding: 36px;
        }
        .code {
            font-family: ui-monospace, monospace;
            font-size: 12px;
            color: #E45A45;
            letter-spacing: 0.08em;
            text-transform: uppercase;
        }
        h1 { font-family: Georgia, serif; margin: 10px 0 8px; font-size: 24px; }
        p { color: #464E70; font-size: 14px; line-height: 1.6; }
        a {
            display: inline-block;
            margin-top: 16px;
            background: #E45A45;
            color: #fff;
            text-decoration: none;
            padding: 10px 18px;
            border-radius: 4px;
            font-size: 13px;
            font-weight: 600;
        }
    </style>
</head>
<body>
    <div class="card">
        <div class="code">404 / Site Unavailable</div>
        <h1>"{{ $slug }}" is not published yet</h1>
        <p>This MorphWeb page either does not exist or has not been published by its business owner.</p>
        <a href="/">Return to MorphWeb Studio</a>
    </div>
</body>
</html>

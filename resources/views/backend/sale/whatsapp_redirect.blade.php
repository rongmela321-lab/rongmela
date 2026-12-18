<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Opening WhatsApp...</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background: #f5f7fb;
            color: #1f2937;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            margin: 0;
            padding: 16px;
        }
        .card {
            background: #ffffff;
            border-radius: 12px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.08);
            max-width: 440px;
            width: 100%;
            padding: 28px 24px;
            text-align: center;
        }
        h2 {
            margin: 0 0 10px;
            font-size: 20px;
        }
        p {
            margin: 0 0 20px;
            font-size: 14px;
            color: #4b5563;
            line-height: 1.5;
        }
        .actions {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        .btn {
            display: inline-block;
            padding: 11px 16px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            font-size: 14px;
        }
        .btn-primary {
            background: #25d366;
            color: #ffffff;
        }
        .btn-secondary {
            background: #128c7e;
            color: #ffffff;
        }
        .btn-muted {
            background: #e5e7eb;
            color: #374151;
        }
    </style>
</head>
<body>
    <div class="card">
        <h2>Opening WhatsApp...</h2>
        <p id="status-text">
            Trying to open the WhatsApp Desktop app first. If it is not installed, you will be redirected to WhatsApp Web automatically.
        </p>
        <div class="actions">
            <a id="open-app-btn" href="{{ $appUrl }}" class="btn btn-primary">Open WhatsApp Desktop App</a>
            <a id="open-web-btn" href="{{ $webUrl }}" class="btn btn-secondary">Open WhatsApp Web</a>
            <a href="javascript:window.close();" class="btn btn-muted" onclick="if (window.history.length > 1) { window.history.back(); }">Back</a>
        </div>
    </div>

    <script>
        (function () {
            var appUrl = @json($appUrl);
            var webUrl = @json($webUrl);
            var appOpened = false;
            var fallbackTimer = null;

            function markAppOpened() {
                appOpened = true;
                if (fallbackTimer) {
                    clearTimeout(fallbackTimer);
                    fallbackTimer = null;
                }
                var status = document.getElementById('status-text');
                if (status) {
                    status.textContent = 'WhatsApp Desktop launched. If it did not open, click "Open WhatsApp Web" below.';
                }
            }

            window.addEventListener('blur', markAppOpened);
            window.addEventListener('pagehide', markAppOpened);
            document.addEventListener('visibilitychange', function () {
                if (document.hidden) {
                    markAppOpened();
                }
            });

            // Try Windows WhatsApp Desktop app first via whatsapp:// protocol
            window.location.href = appUrl;

            // If desktop app does not take focus within 1.8s, fall back to WhatsApp Web
            fallbackTimer = setTimeout(function () {
                if (!appOpened && !document.hidden && document.hasFocus()) {
                    window.location.replace(webUrl);
                }
            }, 1800);
        })();
    </script>
</body>
</html>

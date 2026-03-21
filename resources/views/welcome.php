<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($appName ?? 'PHPFramework') ?> – Welcome</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: #f8fafc;
            color: #334155;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .card {
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 4px 24px rgba(0,0,0,.08);
            padding: 48px 56px;
            max-width: 560px;
            text-align: center;
        }
        .logo { font-size: 3rem; margin-bottom: 16px; }
        h1 { font-size: 2rem; font-weight: 700; color: #1e293b; margin-bottom: 8px; }
        p  { color: #64748b; margin-bottom: 24px; line-height: 1.6; }
        .badge {
            display: inline-block;
            background: #eff6ff;
            color: #2563eb;
            border: 1px solid #bfdbfe;
            border-radius: 999px;
            padding: 4px 14px;
            font-size: .85rem;
            font-weight: 500;
            margin: 4px;
        }
        .links { margin-top: 28px; }
        .links a {
            display: inline-block;
            margin: 6px;
            padding: 10px 22px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            font-size: .9rem;
            transition: background .2s;
        }
        .btn-primary { background: #2563eb; color: #fff; }
        .btn-primary:hover { background: #1d4ed8; }
        .btn-secondary { background: #e2e8f0; color: #334155; }
        .btn-secondary:hover { background: #cbd5e1; }
    </style>
</head>
<body>
<div class="card">
    <div class="logo">🚀</div>
    <h1><?= htmlspecialchars($appName ?? 'PHPFramework') ?></h1>
    <p>A lightweight PHP MVC framework with auto CRUD, JWT auth,<br>multi-tenancy, and schema-driven API generation.</p>

    <div>
        <span class="badge">MVC Architecture</span>
        <span class="badge">JWT Auth</span>
        <span class="badge">Auto CRUD</span>
        <span class="badge">Multi-Tenant</span>
        <span class="badge">JSON Schema</span>
        <span class="badge">Soft Delete</span>
    </div>

    <div class="links">
        <a href="/api/auth/login" class="btn-primary">API Login</a>
        <a href="/api/users" class="btn-secondary">Users API</a>
    </div>
</div>
</body>
</html>

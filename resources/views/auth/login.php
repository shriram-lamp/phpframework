<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login – <?= htmlspecialchars(config('app.name', 'PHPFramework')) ?></title>
    <style>
        body { font-family: sans-serif; background:#f1f5f9; display:flex; align-items:center; justify-content:center; min-height:100vh; }
        .card { background:#fff; border-radius:10px; box-shadow:0 2px 16px rgba(0,0,0,.1); padding:40px; width:360px; }
        h1 { margin-bottom:24px; font-size:1.5rem; color:#1e293b; }
        label { display:block; margin-bottom:4px; font-size:.9rem; color:#475569; }
        input { width:100%; padding:10px 12px; border:1px solid #cbd5e1; border-radius:6px; margin-bottom:16px; font-size:1rem; }
        button { width:100%; padding:12px; background:#2563eb; color:#fff; border:none; border-radius:6px; font-size:1rem; font-weight:600; cursor:pointer; }
        button:hover { background:#1d4ed8; }
        .error { color:#dc2626; font-size:.85rem; margin-bottom:12px; }
        .link { text-align:center; margin-top:16px; font-size:.9rem; }
        .link a { color:#2563eb; }
    </style>
</head>
<body>
<div class="card">
    <h1>Sign in</h1>

    <?php if (!empty($error)): ?>
        <div class="error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <!-- This form posts to the API; JavaScript handles the token -->
    <form id="loginForm">
        <label for="email">Email address</label>
        <input type="email" id="email" name="email" placeholder="you@example.com" required>

        <label for="password">Password</label>
        <input type="password" id="password" name="password" placeholder="••••••••" required>

        <button type="submit">Sign in</button>
    </form>

    <div class="link">
        Don't have an account? <a href="/register">Register</a>
    </div>
</div>

<script>
document.getElementById('loginForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    const res = await fetch('/api/auth/login', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
        body: JSON.stringify({
            email:    document.getElementById('email').value,
            password: document.getElementById('password').value,
        })
    });
    const json = await res.json();
    if (json.success) {
        localStorage.setItem('access_token',  json.data.access_token);
        localStorage.setItem('refresh_token', json.data.refresh_token);
        window.location.href = '/';
    } else {
        alert(json.message || 'Login failed');
    }
});
</script>
</body>
</html>

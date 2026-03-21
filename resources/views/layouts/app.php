<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($title ?? config('app.name', 'PHPFramework')) ?></title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: -apple-system, sans-serif; background: #f8fafc; color: #334155; }
        header {
            background: #1e293b;
            color: #fff;
            padding: 14px 32px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        header .brand { font-size: 1.2rem; font-weight: 700; }
        nav a { color: #94a3b8; text-decoration: none; margin-left: 20px; font-size: .9rem; }
        nav a:hover { color: #fff; }
        main { max-width: 1100px; margin: 40px auto; padding: 0 24px; }
        footer { text-align: center; padding: 32px; color: #94a3b8; font-size: .85rem; }
    </style>
    <?= $head ?? '' ?>
</head>
<body>
<header>
    <span class="brand"><?= htmlspecialchars(config('app.name', 'PHPFramework')) ?></span>
    <nav>
        <a href="/">Home</a>
        <a href="/api/users">Users</a>
        <a href="/login" id="authLink">Login</a>
    </nav>
</header>

<main>
    <?= $slot ?? '' ?>
</main>

<footer>
    &copy; <?= date('Y') ?> <?= htmlspecialchars(config('app.name', 'PHPFramework')) ?>. Built with PHPFramework.
</footer>

<script>
// Update nav link based on whether the user is logged in
if (localStorage.getItem('access_token')) {
    document.getElementById('authLink').textContent = 'Logout';
    document.getElementById('authLink').href = '#';
    document.getElementById('authLink').addEventListener('click', () => {
        localStorage.removeItem('access_token');
        localStorage.removeItem('refresh_token');
        window.location.href = '/login';
    });
}
</script>
<?= $scripts ?? '' ?>
</body>
</html>

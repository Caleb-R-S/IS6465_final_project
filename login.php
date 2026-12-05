<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/runtime.php';
require_once __DIR__ . '/includes/layout.php';

if (currentUser() !== null) {
    redirect('index.php');
}

$error = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    $statement = db()->prepare(
        'SELECT id, password_hash FROM users WHERE username = :username COLLATE NOCASE'
    );
    $statement->execute(['username' => $username]);
    $account = $statement->fetch();

    if ($account !== false && password_verify($password, $account['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $account['id'];
        redirect('index.php');
    }

    $error = 'The username or password was not recognized.';
}

renderHeader('Sign in');
?>
<section class="auth-layout">
    <div class="auth-art">
        <p class="eyebrow">Welcome back</p>
        <h1>Your donor journey, all in one place.</h1>
        <p>Sign in to review your profile or manage an upcoming visit.</p>
    </div>
    <div class="form-card auth-card">
        <h2>Sign in</h2>
        <?php if ($error !== ''): ?><div class="notice notice-error" role="alert"><?= e($error) ?></div><?php endif; ?>
        <form method="post" action="login.php">
            <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
            <label>Username<input name="username" type="text" autocomplete="username" required value="<?= e($username) ?>"></label>
            <label>Password<input name="password" type="password" autocomplete="current-password" required></label>
            <button class="button button-full" type="submit">Sign in</button>
        </form>
        <p class="form-footnote">New to Biomat Donor Services? <a href="register.php">Create an account</a>.</p>
    </div>
</section>
<?php renderFooter(); ?>

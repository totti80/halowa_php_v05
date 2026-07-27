<?php
require_once __DIR__ . '/auth.php';

if (currentUserId() !== null) {
    redirect('index.php');
}

if (empty($_SESSION['register_csrf_token'])) {
    $_SESSION['register_csrf_token'] = bin2hex(random_bytes(32));
}

$errors = $_SESSION['register_errors'] ?? [];
$old = $_SESSION['register_old'] ?? [];
unset($_SESSION['register_errors'], $_SESSION['register_old']);

if (!is_array($errors)) {
    $errors = [];
}
if (!is_array($old)) {
    $old = [];
}
?>
<!DOCTYPE html>
<html lang="ja">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>新規登録 | ハロワマッチャー PHP版 V0.5</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <header class="app-header">
    <div class="container">
      <p class="eyebrow">REGISTER</p>
      <h1>新規登録 <span>PHP版 V0.5</span></h1>
      <p>ハロワマッチャーを利用する担当者アカウントを作成します。</p>
    </div>
  </header>

  <main class="container">
    <section class="card auth-card">
      <h2>アカウント情報</h2>

      <?php if ($errors): ?>
        <div class="message error" role="alert">
          <ul class="error-list">
            <?php foreach ($errors as $error): ?>
              <li><?= h($error) ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>

      <form action="register_process.php" method="post">
        <input type="hidden" name="csrf_token" value="<?= h($_SESSION['register_csrf_token']) ?>">
        <div class="form-grid">
          <label class="full-width">
            表示名
            <input type="text" name="name" value="<?= h($old['name'] ?? '') ?>" autocomplete="name" required>
          </label>

          <label class="full-width">
            メールアドレス
            <input type="email" name="email" value="<?= h($old['email'] ?? '') ?>" autocomplete="username" required>
          </label>

          <label class="full-width">
            パスワード
            <input type="password" name="password" minlength="12" autocomplete="new-password" required>
            <small>12文字以上で入力してください。</small>
          </label>

          <label class="full-width">
            パスワード確認
            <input type="password" name="password_confirmation" minlength="12" autocomplete="new-password" required>
          </label>
        </div>

        <p class="action-row auth-actions">
          <button type="submit" class="button primary">登録する</button>
        </p>
      </form>

      <p class="auth-link"><a href="login.php">ログイン画面へ戻る</a></p>
    </section>
  </main>

  <footer>
    <div class="container">ハロワマッチャー PHP版 V0.5 — 学習用マッチング支援アプリ</div>
  </footer>
</body>
</html>

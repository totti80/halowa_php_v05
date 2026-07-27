<?php
require_once __DIR__ . '/auth.php';

if (currentUserId() !== null) {
    redirect('index.php');
}

$hasLoginError = isset($_GET['error']);
$registrationCompleted = isset($_GET['registered']);
?>
<!DOCTYPE html>
<html lang="ja">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>ログイン | ハロワマッチャー PHP版</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <header class="app-header">
    <div class="container">
      <p class="eyebrow">LOGIN</p>
      <h1>ログイン <span>PHP版</span></h1>
      <p>ハロワマッチャーを利用するにはログインしてください。</p>
    </div>
  </header>

  <main class="container">
    <section class="card">
      <h2>アカウント情報</h2>

      <?php if ($hasLoginError): ?>
        <p class="message error">メールアドレスまたはパスワードが正しくありません。</p>
      <?php endif; ?>

      <?php if ($registrationCompleted): ?>
        <p class="message" role="status">登録が完了しました。ログインしてください。</p>
      <?php endif; ?>

      <form action="login_process.php" method="post">
        <div class="form-grid">
          <label class="full-width">
            メールアドレス
            <input type="email" name="email" autocomplete="username" required>
          </label>

          <label class="full-width">
            パスワード
            <input type="password" name="password" autocomplete="current-password" required>
          </label>
        </div>

        <p class="action-row" style="margin-top: 24px;">
          <button type="submit" class="button primary">ログイン</button>
        </p>
      </form>

      <p class="auth-link">アカウントをお持ちでない方：<a href="register.php">新規登録</a></p>
    </section>
  </main>

  <footer>
    <div class="container">ハロワマッチャー PHP版 — 学習用マッチング支援アプリ</div>
  </footer>
</body>
</html>

<!DOCTYPE html>
<html>
<head>
    <title>Sign in</title>
</head>
<body>
    <h1>Sign in</h1>

    <?php if (($errors['email'] ?? []) !== []): ?>
        <ul>
            <?php foreach ($errors['email'] as $error): ?>
                <li><?= e($error) ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <form method="post" action="<?= e(url('login.attempt')) ?>">
        <input type="hidden" name="_token" value="<?= e($csrfToken) ?>">

        <label for="email">Email</label>
        <input type="email" id="email" name="email" value="<?= e(old('email')) ?>" required>

        <label for="password">Password</label>
        <input type="password" id="password" name="password" required>

        <button type="submit">Sign in</button>
    </form>
</body>
</html>

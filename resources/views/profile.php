<!DOCTYPE html>
<html>
<head>
    <title>Profile</title>
</head>
<body>
    <h1>Hello, <?= e($user['email'] ?? 'Guest') ?></h1>
</body>
</html>

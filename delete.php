<?php
require __DIR__ . '/connect.php';

$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);
if ($id === false || $id < 1) {
    header('Location: index.php');
    exit;
}

$stmt = $pdo->prepare('SELECT ResourceID, Title, MainImage FROM Resource WHERE ResourceID = :id');
$stmt->execute(['id' => $id]);
$record = $stmt->fetch();
if (!$record) {
    exit('Record not found.');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $del = $pdo->prepare('DELETE FROM Resource WHERE ResourceID = :id');
        $del->execute(['id' => $id]);

        if (!empty($record['MainImage'])) {
            $path = __DIR__ . '/uploads/'
                . basename($record['MainImage']);
            if (is_file($path)) {
                unlink($path);
            }
        }

        header('Location: index.php');
        exit;
    } catch (PDOException $e) {
        error_log($e->getMessage());
        $error = 'This record could not be deleted.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" type="text/css" href="index.css">
    <title>Delete Resource</title>
</head>
<body>
    <header>
        <h1>5AM StudyHub Group</h1>
    </header>

    <nav class="nav">
        <div class="nav-bar">
            <a href="index.php">Home</a>
            <a href="add.php">Add Resource</a>
        </div>
    </nav>

    <main>
        <h2>Delete Resource</h2>

        <?php if ($error): ?>
            <p class="error"><?= htmlspecialchars($error) ?></p>
        <?php endif; ?>

        <p>Are you sure you want to delete
           <strong><?= htmlspecialchars($record['Title']) ?></strong>?</p>
        <form method="post">
            <button type="submit">Yes, delete</button>
            <a href="index.php">Cancel</a>
        </form>
    </main>

    <footer>
        5AM STUDY GROUP
    </footer>
</body>
</html>
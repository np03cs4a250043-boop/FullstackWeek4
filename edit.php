<?php
require __DIR__ . '/connect.php';

$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);
if ($id === false || $id < 1) {
    header('Location: index.php');
    exit;
}

$stmt = $pdo->prepare(
    'SELECT ResourceID, CourseID, Title, ResourceType, URL, MainImage
     FROM Resource WHERE ResourceID = :id'
);
$stmt->execute(['id' => $id]);
$record = $stmt->fetch();
if (!$record) {
    exit('Record not found.');
}

$errors = [];
$courseId = (string) $record['CourseID'];
$title = $record['Title'];
$type = $record['ResourceType'] ?? '';
$url = $record['URL'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $courseId = trim($_POST['course_id'] ?? '');
    $title = trim($_POST['title'] ?? '');
    $type = trim($_POST['resource_type'] ?? '');
    $url = trim($_POST['url'] ?? '');

    $courseIdInt = filter_var($courseId, FILTER_VALIDATE_INT);
    if ($courseIdInt === false || $courseIdInt < 1) {
        $errors[] = 'Course ID must be a whole number.';
    } else {
        $chk = $pdo->prepare('SELECT CourseID FROM Course WHERE CourseID = :id');
        $chk->execute(['id' => $courseIdInt]);
        if (!$chk->fetch()) {
            $errors[] = 'That course does not exist.';
        }
    }

    if ($title === '' || mb_strlen($title) > 100) {
        $errors[] = 'Title is required (max 100 characters).';
    }
    if (mb_strlen($type) > 30) {
        $errors[] = 'Resource type must be 30 characters or fewer.';
    }
    if ($url !== '' && (mb_strlen($url) > 255 || !filter_var($url, FILTER_VALIDATE_URL))) {
        $errors[] = 'URL must be valid (max 255 characters).';
    }

    $maxSize = 2 * 1024 * 1024; // 2 MB
    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];
    $imageFile = null;
    $imagePath = null;
    $mime = null;

    $file = $_FILES['file'] ?? null;
    if ($file !== null && $file['error'] !== UPLOAD_ERR_NO_FILE) {
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'The upload failed. Please try again.';
        } elseif ($file['size'] > $maxSize) {
            $errors[] = 'File is too large (maximum 2 MB).';
        } else {
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($file['tmp_name']);
            if (!isset($allowed[$mime])) {
                $errors[] = 'Only JPG, PNG or WEBP images are allowed.';
                $mime = null;
            }
        }
    }

    if (!$errors && $mime !== null) {
        $imageFile = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
        $imagePath = __DIR__ . '/uploads/' . $imageFile;
        if (!move_uploaded_file($file['tmp_name'], $imagePath)) {
            $errors[] = 'The image could not be saved.';
            $imageFile = null;
            $imagePath = null;
        }
    }

    if (!$errors) {
        try {
            $stmt = $pdo->prepare(
                'UPDATE Resource
                 SET CourseID = :course, Title = :title, ResourceType = :type,
                     URL = :url, MainImage = COALESCE(:image, MainImage)
                 WHERE ResourceID = :id'
            );
            $stmt->execute([
                'course' => $courseIdInt,
                'title'  => $title,
                'type'   => $type === '' ? null : $type,
                'url'    => $url === '' ? null : $url,
                'image'  => $imageFile, // NULL keeps the current image
                'id'     => $id,
            ]);

            if ($imageFile !== null && !empty($record['MainImage'])) {
                $oldPath = __DIR__ . '/uploads/'
                    . basename($record['MainImage']);
                if (is_file($oldPath)) {
                    unlink($oldPath);
                }
            }

            header('Location: index.php');
            exit;
        } catch (PDOException $e) {
            if ($imagePath !== null && is_file($imagePath)) {
                unlink($imagePath);
            }
            error_log($e->getMessage());
            $errors[] = 'The record could not be saved. Please try again.';
        }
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
    <title>Edit Resource</title>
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
        <h2>Edit Resource</h2>

        <?php if ($errors): ?>
            <ul class="errors">
            <?php foreach ($errors as $error): ?>
                <li><?= htmlspecialchars($error) ?></li>
            <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <form method="post" enctype="multipart/form-data">
            <label for="course_id">Course ID</label>
            <input type="text" id="course_id" name="course_id"
                   value="<?= htmlspecialchars($courseId) ?>">

            <label for="title">Title</label>
            <input type="text" id="title" name="title"
                   value="<?= htmlspecialchars($title) ?>">

            <label for="resource_type">Resource Type</label>
            <input type="text" id="resource_type" name="resource_type"
                   value="<?= htmlspecialchars($type) ?>">

            <label for="url">URL</label>
            <input type="text" id="url" name="url"
                   value="<?= htmlspecialchars($url) ?>">

            <label for="file">Image (JPG, PNG or WEBP, maximum 2 MB)</label>
            <input type="file" id="file" name="file"
                   accept="image/jpeg,image/png,image/webp">

            <button type="submit">Save changes</button>
            <a href="index.php">Cancel</a>
        </form>
    </main>

    <footer>
        5AM STUDY GROUP
    </footer>
</body>
</html>
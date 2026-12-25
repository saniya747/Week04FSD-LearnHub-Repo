<?php
require_once 'connect.php';

$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);
if ($id === false || $id < 1) {
    header('Location: index.php');
    exit;
}

$stmt = $pdo->prepare('SELECT * FROM LH_Courses WHERE CourseID = :id');
$stmt->execute(['id' => $id]);
$record = $stmt->fetch();
if (!$record) {
    exit('Record not found.');
}

$errors = [];
$title = $record['CourseName'];
$description = $record['CourseDescription'] ?? '';
$level = $record['Level'];
$weeks = (string) $record['Weeks'];
$levels = ['Beginner', 'Intermediate', 'Advanced'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $level = $_POST['level'] ?? '';
    $weeks = trim($_POST['weeks'] ?? '');

    if ($title === '' || mb_strlen($title) > 100) {
        $errors[] = 'Course name is required (maximum 100 characters).';
    }
    if (!in_array($level, $levels, true)) {
        $errors[] = 'Choose a valid level.';
    }
    if (filter_var($weeks, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 52]]) === false) {
        $errors[] = 'Weeks must be a whole number from 1 to 52.';
    }

    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $file = $_FILES['file'] ?? null;
    $mime = null;
    $imageFile = null;

    if ($file && $file['error'] !== UPLOAD_ERR_NO_FILE) {
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'The upload failed. The file may be too large.';
        } elseif ($file['size'] > 2 * 1024 * 1024) {
            $errors[] = 'File is too large (maximum 2 MB).';
        } else {
            $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
            if (!isset($allowed[$mime])) {
                $errors[] = 'Only JPG, PNG or WEBP images are allowed.';
            }
        }
    }

    if (!$errors && $mime !== null) {
        $imageFile = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
        if (!move_uploaded_file($file['tmp_name'], __DIR__ . '/uploads/' . $imageFile)) {
            $errors[] = 'The image could not be saved.';
        }
    }

    if (!$errors) {
        try {
            $stmt = $pdo->prepare(
                'UPDATE LH_Courses
                 SET CourseName = :title, CourseDescription = :description,
                     Level = :level, Weeks = :weeks,
                     CourseImage = COALESCE(:image, CourseImage)
                 WHERE CourseID = :id'
            );
            $stmt->execute([
                'title' => $title,
                'description' => $description,
                'level' => $level,
                'weeks' => (int) $weeks,
                'image' => $imageFile,
                'id' => $id,
            ]);

            if ($imageFile !== null && !empty($record['CourseImage'])) {
                $oldPath = __DIR__ . '/uploads/' . basename($record['CourseImage']);
                if (is_file($oldPath)) {
                    unlink($oldPath);
                }
            }
            header('Location: index.php');
            exit;
        } catch (PDOException $e) {
            if ($imageFile !== null) {
                unlink(__DIR__ . '/uploads/' . $imageFile);
            }
            error_log($e->getMessage());
            $errors[] = 'The course could not be saved.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Course - LearnHub</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <header>
        <h1>LearnHub</h1>
        <nav><a href="index.php">Home</a></nav>
    </header>

    <main>
        <h2>Edit Course</h2>

        <?php foreach ($errors as $error): ?>
            <p><?= htmlspecialchars($error) ?></p>
        <?php endforeach; ?>

        <form method="post" enctype="multipart/form-data">
            <p><label>Course name<br>
                <input type="text" name="title" value="<?= htmlspecialchars($title) ?>"></label></p>

            <p><label>Description<br>
                <textarea name="description" rows="4"><?= htmlspecialchars($description) ?></textarea></label></p>

            <p><label>Level<br>
                <select name="level">
                    <?php foreach ($levels as $option): ?>
                        <option <?= $level === $option ? 'selected' : '' ?>><?= $option ?></option>
                    <?php endforeach; ?>
                </select></label></p>

            <p><label>Weeks<br>
                <input type="number" name="weeks" value="<?= htmlspecialchars($weeks) ?>"></label></p>

            <p><label>New image (leave empty to keep the current one)<br>
                <input type="file" name="file" accept="image/jpeg,image/png,image/webp"></label></p>

            <button type="submit">Save changes</button>
        </form>
    </main>
</body>
</html>
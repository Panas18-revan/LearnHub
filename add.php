<?php
require __DIR__ . '/connect.php';

// Maximum lengths: change these to match your VARCHAR sizes in phpMyAdmin
const MAX_TITLE       = 150;
const MAX_DESCRIPTION = 255;
const MAX_URL         = 255;
const MAX_ALT         = 255;

// Levels for the dropdown (also used to check the chosen level exists)
$stmt = $pdo->prepare('SELECT LevelID, LevelName FROM Level ORDER BY LevelID');
$stmt->execute();
$levels = $stmt->fetchAll();
$validLevelIds = array_map('intval', array_column($levels, 'LevelID'));

$errors      = [];
$title       = '';
$description = '';
$imageAlt    = '';
$link        = '';
$weeks       = '';
$levelId     = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title       = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $imageAlt    = trim($_POST['image_alt'] ?? '');
    $link        = trim($_POST['link'] ?? '');
    $weeks       = trim($_POST['weeks'] ?? '');
    $levelId     = trim($_POST['level_id'] ?? '');

    // Title: required, must fit the column
    if ($title === '' || mb_strlen($title) > MAX_TITLE) {
        $errors[] = 'Title is required and must be ' . MAX_TITLE . ' characters or fewer.';
    }

    // Description: required, must fit the column
    if ($description === '' || mb_strlen($description) > MAX_DESCRIPTION) {
        $errors[] = 'Description is required and must be ' . MAX_DESCRIPTION . ' characters or fewer.';
    }

    // Image alt text: optional, must fit the column
    if (mb_strlen($imageAlt) > MAX_ALT) {
        $errors[] = 'Image description must be ' . MAX_ALT . ' characters or fewer.';
    }

    // Link: optional, but must be a valid http(s) URL if given
    if ($link !== '') {
        if (!filter_var($link, FILTER_VALIDATE_URL)
            || !preg_match('#^https?://#i', $link)
            || mb_strlen($link) > MAX_URL) {
            $errors[] = 'Link must be a valid http or https URL.';
        }
    }

    // Duration: whole number of weeks between 1 and 104
    $weeksInt = filter_var($weeks, FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1, 'max_range' => 104],
    ]);
    if ($weeksInt === false) {
        $errors[] = 'Duration must be a whole number of weeks between 1 and 104.';
    }

    // Level: must be a real record in the Level table
    $levelInt = filter_var($levelId, FILTER_VALIDATE_INT);
    if ($levelInt === false || !in_array($levelInt, $validLevelIds, true)) {
        $errors[] = 'Please choose a valid level.';
    }

    // ---- Secure image upload ----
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

    // No errors: insert and go back to the list
    if (!$errors) {
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO Course
                    (Title, Description, ImageURL, ImageAlt, Link, DurationWeeks, LevelID)
                 VALUES
                    (:title, :description, :image_url, :image_alt, :link, :weeks, :level_id)'
            );
            $stmt->execute([
                'title'       => $title,
                'description' => $description,
                'image_url'   => $imageFile ?? '', // empty when no file was chosen
                'image_alt'   => $imageAlt,
                'link'        => $link,
                'weeks'       => $weeksInt,
                'level_id'    => $levelInt,
            ]);
            header('Location: index.php');
            exit;
        } catch (PDOException $e) {
            if ($imagePath !== null && is_file($imagePath)) {
                unlink($imagePath);
            }
            error_log($e->getMessage());
            $errors[] = 'The course could not be saved. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Course - LearnHub</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>

    <header class="header">
        <div class="logo">Learn<span>Hub</span></div>

        <nav>
            <ul class="nav-links">
                <li><a href="index.php">Home</a></li>
                <li><a href="index.php#courses">Courses</a></li>
                <li><a href="add.php">Add Course</a></li>
            </ul>
        </nav>
    </header>

    <main>
        <section class="section">
            <h2>Add Course</h2>

            <?php if ($errors): ?>
                <ul class="errors">
                    <?php foreach ($errors as $error): ?>
                        <li><?= htmlspecialchars($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>

            <form method="post" enctype="multipart/form-data">
                <p>
                    <label for="title">Title</label><br>
                    <input type="text" id="title" name="title"
                           value="<?= htmlspecialchars($title) ?>">
                </p>

                <p>
                    <label for="description">Description</label><br>
                    <textarea id="description" name="description" rows="4"><?= htmlspecialchars($description) ?></textarea>
                </p>

                <p>
                    <label for="file">Image (JPG, PNG or WEBP, maximum 2 MB)</label><br>
                    <input type="file" id="file" name="file"
                           accept="image/jpeg,image/png,image/webp">
                </p>

                <p>
                    <label for="image_alt">Image description (optional)</label><br>
                    <input type="text" id="image_alt" name="image_alt"
                           value="<?= htmlspecialchars($imageAlt) ?>">
                </p>

                <p>
                    <label for="link">Link (optional)</label><br>
                    <input type="text" id="link" name="link"
                           value="<?= htmlspecialchars($link) ?>">
                </p>

                <p>
                    <label for="weeks">Duration (weeks)</label><br>
                    <input type="number" id="weeks" name="weeks" min="1" max="104"
                           value="<?= htmlspecialchars($weeks) ?>">
                </p>

                <p>
                    <label for="level_id">Level</label><br>
                    <select id="level_id" name="level_id">
                        <option value="">-- Choose a level --</option>
                        <?php foreach ($levels as $level): ?>
                            <option value="<?= (int) $level['LevelID'] ?>"
                                <?= ((string) $level['LevelID'] === $levelId) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($level['LevelName']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </p>

                <button type="submit">Add</button>
                <a href="index.php">Cancel</a>
            </form>
        </section>
    </main>

    <footer class="footer">
        <p class="copyright">
            &copy; 2026 LearnHub. All Rights Reserved.
        </p>
    </footer>

</body>
</html>
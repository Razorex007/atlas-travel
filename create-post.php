<?php

require_once __DIR__ . '/includes/bootstrap.php';
atlas_require_login();
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/post-functions.php';

$pageTitle = 'Share a Journey | Atlas';
$values = atlas_post_values([]);
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $values = atlas_post_values($_POST);
    $errors = atlas_validate_post($values);

    if (!atlas_valid_token('create_post')) {
        $errors[] = 'Please refresh the page and try again. If the photo was large, try a smaller file.';
    }

    if ($errors === []) {
        $imagePath = '';

        try {
            $imagePath = atlas_save_photo($_FILES['photo'] ?? null);
            $statement = $pdo->prepare(
                'INSERT INTO posts
                    (user_id, image_path, caption, location, category, travel_date, travel_tip)
                 VALUES
                    (:user_id, :image_path, :caption, :location, :category, :travel_date, :travel_tip)'
            );
            $statement->execute(array_merge(atlas_post_parameters($values), [
                'user_id' => $_SESSION['user_id'],
                'image_path' => $imagePath,
            ]));

            $postId = (int) $pdo->lastInsertId();
            atlas_flash('Your journey was shared successfully!');
            header('Location: post.php?id=' . $postId);
            exit;
        } catch (PDOException $error) {
            atlas_remove_photo($imagePath);
            error_log($error->getMessage());
            $errors[] = 'Could not save the journey. Please try again.';
        } catch (RuntimeException $error) {
            $errors[] = $error->getMessage();
        }
    }
}

require_once __DIR__ . '/includes/header.php';

?>

<main
    id="main-content"
    class="create-page"
>
    <section class="create-heading">
        <p class="eyebrow">Share your experience</p>
        <h1>Create a travel post</h1>
        <p>Upload a photograph and tell the Atlas community about the place you visited.</p>
    </section>

    <?php foreach ($errors as $error): ?>
        <p
            class="error-message"
            role="alert"
        >
            <?= atlas_escape($error) ?>
        </p>
    <?php endforeach; ?>

    <?php if ($errors !== []): ?>
        <p class="upload-help">Your text is kept below. Please choose your photograph again.</p>
    <?php endif; ?>

    <form
        class="post-form"
        id="post-form"
        action="create-post.php"
        method="POST"
        enctype="multipart/form-data"
    >
        <input
            type="hidden"
            name="csrf_token"
            value="<?= atlas_token('create_post') ?>"
        >

        <div class="post-form-grid">
            <section
                class="upload-section"
                aria-label="Photograph"
            >
                <div class="photo-preview-box">
                    <img
                        id="photo-preview"
                        alt="Selected photograph preview"
                        hidden
                    >
                    <div id="preview-placeholder">
                        <span
                            class="upload-symbol"
                            aria-hidden="true"
                        >
                            +
                        </span>
                        <p>Your photograph will appear here</p>
                    </div>
                </div>

                <label
                    class="file-button"
                    for="photo"
                >
                    Choose Photograph
                </label>
                <input
                    class="visually-hidden"
                    type="file"
                    id="photo"
                    name="photo"
                    accept="image/jpeg,image/png,image/webp"
                    required
                >
                <p class="upload-help">JPEG, PNG, or WebP. Maximum 5 MB, subject to your server limit.</p>
            </section>

            <div class="post-fields">
                <?php require __DIR__ . '/includes/journey-fields.php'; ?>
                <button
                    class="form-button"
                    type="submit"
                >
                    Share Journey
                </button>
            </div>
        </div>
    </form>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

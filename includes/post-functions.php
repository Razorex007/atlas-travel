<?php

function atlas_categories(): array
{
    return ['Hiking', 'National Park', 'Beach', 'City', 'Road Trip', 'Vacation'];
}

function atlas_post_values(array $source): array
{
    $values = [];

    foreach (['caption', 'location', 'category', 'travel_date', 'travel_tip'] as $key) {
        $values[$key] = trim(atlas_input($source, $key));
    }

    return $values;
}

function atlas_validate_post(array $values): array
{
    $errors = [];

    if (preg_match('/\A.{1,500}\z/us', $values['caption']) !== 1) {
        $errors[] = 'Write a caption of up to 500 characters.';
    }

    if (preg_match('/\A.{1,150}\z/us', $values['location']) !== 1) {
        $errors[] = 'Enter a location of up to 150 characters.';
    }

    if (!in_array($values['category'], atlas_categories(), true)) {
        $errors[] = 'Choose a valid category.';
    }

    if (preg_match('/\A.{0,500}\z/us', $values['travel_tip']) !== 1) {
        $errors[] = 'Keep the travel tip to 500 characters or fewer.';
    }

    if ($values['travel_date'] !== '') {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $values['travel_date']);

        if (
            $date === false ||
            $date->format('Y-m-d') !== $values['travel_date'] ||
            $values['travel_date'] > date('Y-m-d')
        ) {
            $errors[] = 'Choose a valid travel date that is not in the future.';
        }
    }

    return $errors;
}

function atlas_post_parameters(array $values): array
{
    $values['travel_date'] = $values['travel_date'] !== '' ? $values['travel_date'] : null;
    $values['travel_tip'] = $values['travel_tip'] !== '' ? $values['travel_tip'] : null;

    return $values;
}

function atlas_save_photo($photo): string
{
    if (!is_array($photo) || !isset($photo['error']) || !is_int($photo['error'])) {
        throw new RuntimeException('Choose a JPEG, PNG, or WebP photograph.');
    }

    if (in_array($photo['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
        throw new RuntimeException('The photo exceeds the server upload limit. Try a smaller photo.');
    }

    if ($photo['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('The photograph did not finish uploading. Please choose it again.');
    }

    $temporaryPath = $photo['tmp_name'] ?? null;

    if (!is_string($temporaryPath) || !is_uploaded_file($temporaryPath)) {
        throw new RuntimeException('Choose a valid photograph.');
    }

    $size = filesize($temporaryPath);

    if ($size === false || $size === 0 || $size > 10 * 1024 * 1024) {
        throw new RuntimeException('Choose a photograph no larger than 10 MB.');
    }

    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $type = (new finfo(FILEINFO_MIME_TYPE))->file($temporaryPath);
    $image = @getimagesize($temporaryPath);

    if (!$image || !isset($allowed[$type]) || ($image['mime'] ?? '') !== $type) {
        throw new RuntimeException('Choose a valid JPEG, PNG, or WebP image.');
    }

    $directory = dirname(__DIR__) . '/uploads/posts';

    if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
        throw new RuntimeException('Could not create the photograph folder.');
    }

    $relativePath = 'uploads/posts/' . bin2hex(random_bytes(16)) . '.' . $allowed[$type];

    if (!move_uploaded_file($temporaryPath, dirname(__DIR__) . '/' . $relativePath)) {
        throw new RuntimeException('Could not save the photograph. Please try again.');
    }

    return $relativePath;
}

function atlas_remove_photo(string $relativePath): void
{
    // Only remove generated filenames inside this application's post directory.
    if (preg_match('~\Auploads/posts/[a-f0-9]{32}\.(jpg|png|webp)\z~', $relativePath) !== 1) {
        return;
    }

    $fullPath = dirname(__DIR__) . '/' . $relativePath;

    if (is_file($fullPath) && !@unlink($fullPath)) {
        error_log('Atlas could not remove an unused post photograph.');
    }
}

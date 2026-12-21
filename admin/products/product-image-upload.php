<?php

declare(strict_types=1);

/**
 * JejakSarawak - Product Image Upload
 * Owner: Member 5
 */

const ADMIN_PRODUCT_IMAGE_MAX_BYTES = 2 * 1024 * 1024;

const ADMIN_PRODUCT_IMAGE_DIRECTORY =
    'assets/images/products/uploads';

/**
 * Inspect the actual image file.
 * Returns the approved file extension.
 */
function inspectAdminProductImage(string $filePath): string
{
    if (!is_file($filePath) || !is_readable($filePath)) {
        throw new RuntimeException(
            'The image file could not be read.'
        );
    }

    // Validate actual file size.

    $size = filesize($filePath);

    if ($size === false || $size === 0) {
        throw new RuntimeException(
            'The image file is empty or invalid.'
        );
    }

    if ($size > ADMIN_PRODUCT_IMAGE_MAX_BYTES) {
        throw new RuntimeException(
            'Product image must not exceed 2 MB.'
        );
    }

    // Detect the actual MIME type.

    $allowedTypes = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp'
    ];

    $finfo = new finfo(FILEINFO_MIME_TYPE);

    $mimeType = $finfo->file($filePath);

    if (
        $mimeType === false
        || !isset($allowedTypes[$mimeType])
    ) {
        throw new RuntimeException(
            'Only JPG, PNG and WebP images are allowed.'
        );
    }

    // Cross-check the detected image format.

    $imageInfo = @getimagesize($filePath);

    if (
        $imageInfo === false
        || ($imageInfo['mime'] ?? '') !== $mimeType
    ) {
        throw new RuntimeException(
            'The uploaded file is not a recognised image.'
        );
    }

    return $allowedTypes[$mimeType];
}

/**
 * Validate and store a genuine HTTP-uploaded image.
 *
 * Returns a relative database image path.
 * Returns null when an optional replacement is not supplied.
 */
function storeAdminProductImage(
    array $file,
    bool $required = true
): ?string {

    // Validate the upload structure.

    if (
        !isset($file['error'])
        || !is_int($file['error'])
    ) {
        throw new RuntimeException(
            'Invalid image upload request.'
        );
    }

    // No replacement supplied during product editing.

    if ($file['error'] === UPLOAD_ERR_NO_FILE) {

        if ($required) {
            throw new RuntimeException(
                'Please select a product image.'
            );
        }

        return null;
    }

    // Handle PHP upload size errors.

    if (in_array(
        $file['error'],
        [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE],
        true
    )) {
        throw new RuntimeException(
            'The uploaded image exceeds the permitted size.'
        );
    }

    // Reject incomplete or failed uploads.

    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException(
            'Image upload failed. Please try again.'
        );
    }

    if (
        !isset($file['tmp_name'], $file['name'])
        || !is_string($file['tmp_name'])
        || !is_string($file['name'])
        || !is_uploaded_file($file['tmp_name'])
    ) {
        throw new RuntimeException(
            'Invalid uploaded file.'
        );
    }

    // Validate actual image contents.

    $extension = inspectAdminProductImage(
        $file['tmp_name']
    );

    // Confirm that the original extension agrees with
    // the detected image format.

    $originalExtension = strtolower(
        pathinfo(
            $file['name'],
            PATHINFO_EXTENSION
        )
    );

    if ($originalExtension === 'jpeg') {
        $originalExtension = 'jpg';
    }

    if ($originalExtension !== $extension) {
        throw new RuntimeException(
            'The file extension does not match the image format.'
        );
    }

    // Resolve the project upload directory.

    $projectRoot = dirname(__DIR__, 2);

    $uploadDirectory =
        $projectRoot . '/'
        . ADMIN_PRODUCT_IMAGE_DIRECTORY;

    if (
        !is_dir($uploadDirectory)
        || !is_writable($uploadDirectory)
    ) {
        throw new RuntimeException(
            'The image storage directory is unavailable.'
        );
    }

    // Generate a unique server-side filename.

    do {
        $filename = bin2hex(random_bytes(16))
            . '.' . $extension;

        $destination =
            $uploadDirectory . '/' . $filename;

    } while (file_exists($destination));

    // Store the genuine uploaded image.

    if (!move_uploaded_file(
        $file['tmp_name'],
        $destination
    )) {
        throw new RuntimeException(
            'Unable to save the uploaded image.'
        );
    }

    // Return a portable relative path.

    return ADMIN_PRODUCT_IMAGE_DIRECTORY
        . '/' . $filename;
}

/**
 * Remove a server-generated product upload.
 *
 * Seed images and unrelated files must not be deleted.
 */

function removeAdminUploadedProductImage(
    string $relativePath
): bool {

    // Only allow generated filenames inside the upload directory.

    if (!preg_match(
        '~\Aassets/images/products/uploads/'
        . '[a-f0-9]{32}\.(?:jpg|png|webp)\z~',
        $relativePath
    )) {
        return false;
    }

    $fullPath = dirname(__DIR__, 2)
        . '/' . $relativePath;

    // File already absent.

    if (!file_exists($fullPath)) {
        return true;
    }

    if (!is_file($fullPath) || is_link($fullPath)) {
        return false;
    }

    return @unlink($fullPath);
}
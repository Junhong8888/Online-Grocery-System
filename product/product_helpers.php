
<?php

// Upload product image
function save_product_image($field = 'product_image')
{
    if (!isset($_FILES[$field])) {
        return null;
    }

    $file = $_FILES[$field];

    // No new image selected
    if ($file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Image upload failed.');
    }

    // Maximum image size: 2 MB
    if ($file['size'] > 2 * 1024 * 1024) {
        throw new RuntimeException('Image must not exceed 2 MB.');
    }

    if (!is_uploaded_file($file['tmp_name'])) {
        throw new RuntimeException('Invalid uploaded file.');
    }

    // Detect actual MIME type
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);

    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp'
    ];

    if (!isset($allowed[$mime])) {
        throw new RuntimeException(
            'Only JPG, PNG and WEBP images are allowed.'
        );
    }

    // Verify actual image content
    if (getimagesize($file['tmp_name']) === false) {
        throw new RuntimeException('Invalid image file.');
    }

    // Generate unique filename
    $filename = bin2hex(random_bytes(16))
                . '.' . $allowed[$mime];

    // Project's existing products folder
    $uploadDir = dirname(__DIR__) . '/products';

    if (!is_dir($uploadDir)) {
        if (!mkdir($uploadDir, 0755, true)) {
            throw new RuntimeException(
                'Cannot create products folder.'
            );
        }
    }

    $destination = $uploadDir . '/' . $filename;

    if (!move_uploaded_file(
        $file['tmp_name'],
        $destination
    )) {
        throw new RuntimeException(
            'Unable to save product image.'
        );
    }

    return $filename;
}


// Delete an image if no product uses it
function delete_unused_product_image(
    $filename,
    $excludeProductId = 0
) {
    global $pdo;

    if (empty($filename)) {
        return;
    }

    $sql = 'SELECT COUNT(*)
            FROM products
            WHERE product_image = ?';

    $params = [$filename];

    if ($excludeProductId > 0) {
        $sql .= ' AND product_id != ?';
        $params[] = $excludeProductId;
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    if ((int) $stmt->fetchColumn() === 0) {

        $path = dirname(__DIR__)
                . '/products/'
                . basename($filename);

        if (is_file($path)) {
            unlink($path);
        }
    }
}

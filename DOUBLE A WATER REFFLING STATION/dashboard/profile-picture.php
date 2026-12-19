<?php
require_once __DIR__ . '/../TRIPLE_A_IOT/auth.php';

header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

function profilePictureResponse(int $status, array $body): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($body);
    exit;
}

if (!isCustomerAuthenticated()) {
    profilePictureResponse(401, ['success' => false, 'error' => 'Please sign in again to edit your profile picture.']);
}

$customerId = (int)$_SESSION['customer_id'];
$uploadDirectory = __DIR__ . '/profile-pictures';
$extensions = [
    'image/jpeg' => ['extension' => 'jpg', 'type' => IMAGETYPE_JPEG],
    'image/png' => ['extension' => 'png', 'type' => IMAGETYPE_PNG],
    'image/webp' => ['extension' => 'webp', 'type' => IMAGETYPE_WEBP],
];

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $latestImagePath = null;
    $latestImageTime = -1;
    foreach ($extensions as $mime => $imageType) {
        $imagePath = $uploadDirectory . '/customer_' . $customerId . '.' . $imageType['extension'];
        if (is_file($imagePath) && is_readable($imagePath)) {
            $modifiedAt = filemtime($imagePath);
            if ($modifiedAt !== false && $modifiedAt >= $latestImageTime) {
                $latestImagePath = $imagePath;
                $latestImageTime = $modifiedAt;
            }
        }
    }

    if ($latestImagePath === null) {
        profilePictureResponse(404, ['success' => false, 'error' => 'No profile picture has been uploaded.']);
    }

    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($latestImagePath);
    if (!is_string($mime) || !isset($extensions[$mime])) {
        error_log('Stored customer profile picture has an unsupported MIME type.');
        profilePictureResponse(500, ['success' => false, 'error' => 'The saved profile picture could not be read.']);
    }

    header('Content-Type: ' . $mime);
    header('Content-Length: ' . (string)filesize($latestImagePath));
    readfile($latestImagePath);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: GET, POST');
    profilePictureResponse(405, ['success' => false, 'error' => 'Use GET or POST for profile pictures.']);
}

$csrfToken = $_POST['csrf_token'] ?? '';
$sessionToken = $_SESSION['profile_picture_csrf'] ?? '';
if (!is_string($csrfToken) || !is_string($sessionToken) || $sessionToken === '' || !hash_equals($sessionToken, $csrfToken)) {
    profilePictureResponse(403, ['success' => false, 'error' => 'Your session expired. Refresh the page and try again.']);
}

$upload = $_FILES['profile_picture'] ?? null;
if (
    !is_array($upload) ||
    !isset($upload['error'], $upload['tmp_name']) ||
    !is_int($upload['error']) ||
    !is_string($upload['tmp_name'])
) {
    profilePictureResponse(422, ['success' => false, 'error' => 'Choose an image to upload.']);
}
if ($upload['error'] !== UPLOAD_ERR_OK) {
    $message = $upload['error'] === UPLOAD_ERR_INI_SIZE || $upload['error'] === UPLOAD_ERR_FORM_SIZE
        ? 'The image is too large. Choose an image under 5 MB.'
        : 'The image upload failed. Please try again.';
    profilePictureResponse(422, ['success' => false, 'error' => $message]);
}
if (!is_uploaded_file($upload['tmp_name'])) {
    profilePictureResponse(422, ['success' => false, 'error' => 'The uploaded file could not be verified.']);
}

$fileSize = filesize($upload['tmp_name']);
if ($fileSize === false || $fileSize < 1 || $fileSize > 5 * 1024 * 1024) {
    profilePictureResponse(422, ['success' => false, 'error' => 'Choose an image smaller than 5 MB.']);
}

$imageInfo = @getimagesize($upload['tmp_name']);
$mime = (new finfo(FILEINFO_MIME_TYPE))->file($upload['tmp_name']);
if (
    $imageInfo === false ||
    !is_string($mime) ||
    !isset($extensions[$mime]) ||
    ($imageInfo['mime'] ?? '') !== $mime ||
    $imageInfo[2] !== $extensions[$mime]['type']
) {
    profilePictureResponse(422, ['success' => false, 'error' => 'Use a valid JPEG, PNG, or WebP image.']);
}

$width = (int)$imageInfo[0];
$height = (int)$imageInfo[1];
if ($width < 1 || $height < 1 || $width > 6000 || $height > 6000 || $width * $height > 12000000) {
    profilePictureResponse(422, ['success' => false, 'error' => 'The image dimensions are too large. Choose a smaller picture.']);
}

if (!is_dir($uploadDirectory) || !is_writable($uploadDirectory)) {
    error_log('Customer profile picture directory is unavailable.');
    profilePictureResponse(500, ['success' => false, 'error' => 'Profile picture storage is unavailable.']);
}

$extension = $extensions[$mime]['extension'];
$destination = $uploadDirectory . '/customer_' . $customerId . '.' . $extension;
if (!move_uploaded_file($upload['tmp_name'], $destination)) {
    error_log('Could not save customer profile picture.');
    profilePictureResponse(500, ['success' => false, 'error' => 'Could not save the profile picture. Please try again.']);
}

foreach ($extensions as $otherMime => $imageType) {
    if ($imageType['extension'] === $extension) {
        continue;
    }
    $oldImage = $uploadDirectory . '/customer_' . $customerId . '.' . $imageType['extension'];
    if (is_file($oldImage) && !unlink($oldImage)) {
        error_log('Could not remove an outdated customer profile picture.');
    }
}

$savedAt = filemtime($destination);
profilePictureResponse(200, [
    'success' => true,
    'image_url' => 'profile-picture.php?v=' . ($savedAt === false ? time() : $savedAt),
]);

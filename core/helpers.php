<?php
// core/helpers.php — image uploads and Paystack calls, shared by several actions.

// Reads an uploaded image from $_FILES[$field] and checks it.
// Returns ['data' => bytes, 'mime' => 'image/png'], or null when no file was chosen.
// Returns ['error' => 'message'] when the file is not acceptable.
function read_uploaded_image($field) {
    $allowed = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];

    if (!isset($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    $file = $_FILES[$field];
    if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE || $file['size'] > MAX_UPLOAD_BYTES) {
        return ['error' => 'The image is too large (max ' . (MAX_UPLOAD_BYTES / 1024 / 1024) . ' MB).'];
    }
    if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
        return ['error' => 'The image upload failed. Try again.'];
    }
    // getimagesize() reads the file itself, so a renamed .exe cannot pretend to be a picture
    $info = @getimagesize($file['tmp_name']);
    if ($info === false || !in_array($info['mime'], $allowed, true)) {
        return ['error' => 'The image must be a JPG, PNG, GIF or WEBP picture.'];
    }
    return ['data' => file_get_contents($file['tmp_name']), 'mime' => $info['mime']];
}

// Sends one request to the Paystack API with the SECRET key (server side only).
// Returns the decoded JSON array, or null if Paystack could not be reached.
function paystack_request($method, $path, $body = null) {
    if (PAYSTACK_SECRET_KEY === '') {
        error_log('PAYSTACK_SECRET_KEY is not set.');
        return null;
    }
    // PAYSTACK_API_URL is only for testing with a fake Paystack; normally it is not set.
    $ch = curl_init(rtrim(env_value('PAYSTACK_API_URL', 'https://api.paystack.co'), '/') . $path);
    $headers = ['Authorization: Bearer ' . PAYSTACK_SECRET_KEY, 'Content-Type: application/json', 'Cache-Control: no-cache'];
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST  => $method,
        CURLOPT_HTTPHEADER     => $headers,
        CURLOPT_TIMEOUT        => 30,
    ]);
    if ($body !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
    }
    $response = curl_exec($ch);
    if ($response === false) {
        error_log('Paystack request failed: ' . curl_error($ch));
        curl_close($ch);
        return null;
    }
    curl_close($ch);
    $decoded = json_decode($response, true);
    return is_array($decoded) ? $decoded : null;
}

// Total the customer pays for an order: medicines + delivery fee (if any)
function order_total($order) {
    return round((float)$order['subtotal'] + (float)$order['delivery_fee'], 2);
}

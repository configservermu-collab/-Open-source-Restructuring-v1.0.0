<?php

// Serve validated guide images from a private storage directory.
$notFound = static function() {
	http_response_code(404);
	header('Cache-Control: no-store');
	header('X-Content-Type-Options: nosniff');
	exit;
};

$requestMethod = isset($_SERVER['REQUEST_METHOD']) && is_string($_SERVER['REQUEST_METHOD']) ? strtoupper($_SERVER['REQUEST_METHOD']) : 'GET';
if($requestMethod !== 'GET' && $requestMethod !== 'HEAD') {
	http_response_code(405);
	header('Allow: GET, HEAD');
	header('Cache-Control: no-store');
	exit;
}

$filename = isset($_GET['file']) && is_string($_GET['file']) ? $_GET['file'] : '';
if(preg_match('/^[A-Za-z0-9_-]{1,128}[.](?:jpg|jpeg|png|gif|webp)$/iD', $filename) !== 1) $notFound();

$uploadDirectory = realpath(dirname(__DIR__) . '/includes/uploads/guides');
if($uploadDirectory === false || !is_dir($uploadDirectory)) $notFound();

$imagePath = realpath($uploadDirectory . DIRECTORY_SEPARATOR . $filename);
if($imagePath === false || !is_file($imagePath)) $notFound();
$resolvedParent = realpath(dirname($imagePath));
if($resolvedParent === false || (DIRECTORY_SEPARATOR === '\\' ? strcasecmp($resolvedParent, $uploadDirectory) !== 0 : $resolvedParent !== $uploadDirectory)) $notFound();

$imageSize = @filesize($imagePath);
if(!is_int($imageSize) || $imageSize <= 0 || $imageSize > 8 * 1024 * 1024) $notFound();
$imageInfo = @getimagesize($imagePath);
if(!is_array($imageInfo) || !isset($imageInfo['mime']) || !is_string($imageInfo['mime'])) $notFound();

$allowedExtensions = array(
	'image/jpeg' => array('jpg', 'jpeg'),
	'image/png' => array('png'),
	'image/gif' => array('gif'),
	'image/webp' => array('webp'),
);
$extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
if(!isset($allowedExtensions[$imageInfo['mime']]) || !in_array($extension, $allowedExtensions[$imageInfo['mime']], true)) $notFound();

$imageHandle = @fopen($imagePath, 'rb');
if(!$imageHandle) $notFound();

header('Content-Type: ' . $imageInfo['mime']);
header('Content-Length: ' . $imageSize);
header('Content-Disposition: inline; filename="' . $filename . '"');
header('Cache-Control: public, max-age=86400');
header('X-Content-Type-Options: nosniff');
header("Content-Security-Policy: default-src 'none'; sandbox");
header('Cross-Origin-Resource-Policy: same-site');
if($requestMethod === 'GET') fpassthru($imageHandle);
fclose($imageHandle);

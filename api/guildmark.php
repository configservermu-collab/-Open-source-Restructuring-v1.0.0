<?php
/**
 * WebEngine CMS
 * https://webenginecms.org/
 *
 * @version 1.2.6
 * @author Lautaro Angelico <http://lautaroangelico.com/>
 * @copyright (c) 2013-2026 Lautaro Angelico, All Rights Reserved
 * @modified-by ConfigServerMU <https://configservermu.net/>
 * @copyright (c) 2026 ConfigServerMU, All Rights Reserved
 *
 * Licensed under the MIT license
 * http://opensource.org/licenses/MIT
 */

$defaultSize = 40;
$minimumSize = 8;
$maximumSize = 512;
$sizeInput = isset($_GET['size']) && is_string($_GET['size']) ? $_GET['size'] : (string)$defaultSize;
$size = ctype_digit($sizeInput) ? (int)$sizeInput : $defaultSize;
if($size < $minimumSize || $size > $maximumSize) $size = $defaultSize;

$dataInput = isset($_GET['data']) && is_string($_GET['data']) ? $_GET['data'] : '';
if(strlen($dataInput) === 64 && ctype_xdigit($dataInput)) {
	$hex = strtoupper($dataInput);
} else {
	// Legacy callers pass the original 8-byte mark; preserve the first 32 bytes as before.
	$hex = strtoupper(bin2hex(substr($dataInput, 0, 32)));
}
$hex = str_pad(substr($hex, 0, 64), 64, '0');

$colors = array(
	'0' => array(17, 17, 17),
	'1' => array(0, 0, 0),
	'2' => array(128, 128, 128),
	'3' => array(255, 255, 255),
	'4' => array(254, 0, 0),
	'5' => array(255, 127, 0),
	'6' => array(255, 255, 0),
	'7' => array(128, 255, 0),
	'8' => array(0, 255, 1),
	'9' => array(0, 254, 129),
	'A' => array(0, 255, 255),
	'B' => array(0, 128, 255),
	'C' => array(0, 0, 254),
	'D' => array(127, 0, 255),
	'E' => array(255, 0, 254),
	'F' => array(255, 0, 128),
);

$source = imagecreate(8, 8);
if($source === false) {
	http_response_code(500);
	exit;
}
$allocated = array();
for($index = 0; $index < 64; $index++) {
	$code = $hex[$index];
	if(!isset($allocated[$code])) {
		$rgb = $colors[$code];
		$allocated[$code] = imagecolorallocate($source, $rgb[0], $rgb[1], $rgb[2]);
	}
	imagesetpixel($source, $index % 8, (int)($index / 8), $allocated[$code]);
}

$image = imagecreate($size, $size);
if($image === false) {
	imagedestroy($source);
	http_response_code(500);
	exit;
}
$background = imagecolorallocate($image, 17, 17, 17);
imagefill($image, 0, 0, $background);
imagecopyresized($image, $source, 0, 0, 0, 0, $size, $size, 8, 8);
imagedestroy($source);
imagerectangle($image, 0, 0, $size - 1, $size - 1, imagecolorallocate($image, 0, 0, 0));
imagecolortransparent($image, imagecolorexact($image, 17, 17, 17));
header('Content-Type: image/gif');
imagegif($image);
imagedestroy($image);

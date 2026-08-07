<?php
/**
 * ImageTools Pro - Image Processing Engine
 * Professional PHP GD-based Image Processor
 */

require_once 'includes/config.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Invalid request method']);
    exit;
}

$tool = isset($_POST['tool']) ? $_POST['tool'] : '';
if (!$tool || !get_tool($tool)) {
    echo json_encode(['success' => false, 'error' => 'Invalid tool specified']);
    exit;
}

if (!isset($_FILES['image']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(['success' => false, 'error' => 'No image uploaded or upload error']);
    exit;
}

$image_file = $_FILES['image']['tmp_name'];
if (!validate_image($_FILES['image'])) {
    echo json_encode(['success' => false, 'error' => 'Invalid image file type']);
    exit;
}

// Load image based on type
$image_info = getimagesize($image_file);
if (!$image_info) {
    echo json_encode(['success' => false, 'error' => 'Could not read image']);
    exit;
}

$source = null;
switch ($image_info[2]) {
    case IMAGETYPE_JPEG:
        $source = imagecreatefromjpeg($image_file);
        break;
    case IMAGETYPE_PNG:
        $source = imagecreatefrompng($image_file);
        imagealphablending($source, true);
        imagesavealpha($source, true);
        break;
    case IMAGETYPE_GIF:
        $source = imagecreatefromgif($image_file);
        break;
    case IMAGETYPE_WEBP:
        $source = imagecreatefromwebp($image_file);
        break;
    case IMAGETYPE_BMP:
        $source = imagecreatefrombmp($image_file);
        break;
    default:
        echo json_encode(['success' => false, 'error' => 'Unsupported image format']);
        exit;
}

if (!$source) {
    echo json_encode(['success' => false, 'error' => 'Failed to load image']);
    exit;
}

$width = imagesx($source);
$height = imagesy($source);

try {
    // Process based on tool type
    switch ($tool) {
        case 'resize':
            $new_width = isset($_POST['width']) ? (int)$_POST['width'] : 800;
            $new_height = isset($_POST['height']) ? (int)$_POST['height'] : 600;
            $maintain = isset($_POST['maintain_aspect']) && $_POST['maintain_aspect'] === '1';
            
            if ($maintain) {
                $ratio = min($new_width / $width, $new_height / $height);
                $new_width = (int)($width * $ratio);
                $new_height = (int)($height * $ratio);
            }
            
            $result = imagecreatetruecolor($new_width, $new_height);
            if ($image_info[2] === IMAGETYPE_PNG || $image_info[2] === IMAGETYPE_GIF) {
                imagealphablending($result, false);
                imagesavealpha($result, true);
                $transparent = imagecolorallocatealpha($result, 255, 255, 255, 127);
                imagefill($result, 0, 0, $transparent);
            }
            imagecopyresampled($result, $source, 0, 0, 0, 0, $new_width, $new_height, $width, $height);
            imagedestroy($source);
            $source = $result;
            break;
            
        case 'rotate':
            $angle = isset($_POST['angle']) ? (float)$_POST['angle'] : 90;
            $bg_color = isset($_POST['bgcolor']) ? $_POST['bgcolor'] : '#ffffff';
            $bg = hex_to_rgb($bg_color);
            $bg_index = imagecolorallocate($source, $bg[0], $bg[1], $bg[2]);
            $result = imagerotate($source, -$angle, $bg_index);
            imagedestroy($source);
            $source = $result;
            break;
            
        case 'flip':
            $direction = isset($_POST['direction']) ? $_POST['direction'] : 'horizontal';
            $result = imagecreatetruecolor($width, $height);
            if ($direction === 'horizontal') {
                for ($x = 0; $x < $width; $x++) {
                    imagecopy($result, $source, $x, 0, $width - $x - 1, 0, 1, $height);
                }
            } else {
                for ($y = 0; $y < $height; $y++) {
                    imagecopy($result, $source, 0, $y, 0, $height - $y - 1, $width, 1);
                }
            }
            imagedestroy($source);
            $source = $result;
            break;
            
        case 'scale':
            $percent = isset($_POST['percent']) ? (int)$_POST['percent'] : 50;
            $new_width = (int)($width * $percent / 100);
            $new_height = (int)($height * $percent / 100);
            $result = imagecreatetruecolor($new_width, $new_height);
            imagecopyresampled($result, $source, 0, 0, 0, 0, $new_width, $new_height, $width, $height);
            imagedestroy($source);
            $source = $result;
            break;
            
        case 'brightness':
            $value = isset($_POST['value']) ? (int)$_POST['value'] : 0;
            imagefilter($source, IMG_FILTER_BRIGHTNESS, $value);
            break;
            
        case 'contrast':
            $value = isset($_POST['value']) ? (int)$_POST['value'] : 0;
            imagefilter($source, IMG_FILTER_CONTRAST, -$value);
            break;
            
        case 'grayscale':
            imagefilter($source, IMG_FILTER_GRAYSCALE);
            break;
            
        case 'sepia':
            imagefilter($source, IMG_FILTER_GRAYSCALE);
            imagefilter($source, IMG_FILTER_COLORIZE, 100, 50, 0);
            break;
            
        case 'blur':
            $amount = isset($_POST['amount']) ? (int)$_POST['amount'] : 5;
            for ($i = 0; $i < $amount; $i++) {
                imagefilter($source, IMG_FILTER_GAUSSIAN_BLUR);
            }
            break;
            
        case 'sharpen':
            $amount = isset($_POST['amount']) ? (int)$_POST['amount'] : 20;
            $matrix = [
                [-1, -1, -1],
                [-1, 8 + ($amount/10), -1],
                [-1, -1, -1]
            ];
            imageconvolution($source, $matrix, 1, 0);
            break;
            
        case 'pixelate':
            $size = isset($_POST['size']) ? (int)$_POST['size'] : 10;
            imagefilter($source, IMG_FILTER_PIXELATE, $size, true);
            break;
            
        case 'border':
            $border_width = isset($_POST['width']) ? (int)$_POST['width'] : 20;
            $border_color = isset($_POST['color']) ? $_POST['color'] : '#000000';
            $bc = hex_to_rgb($border_color);
            $new_width = $width + ($border_width * 2);
            $new_height = $height + ($border_width * 2);
            $result = imagecreatetruecolor($new_width, $new_height);
            $border_index = imagecolorallocate($result, $bc[0], $bc[1], $bc[2]);
            imagefill($result, 0, 0, $border_index);
            imagecopy($result, $source, $border_width, $border_width, 0, 0, $width, $height);
            imagedestroy($source);
            $source = $result;
            break;
            
        case 'compress':
            // Compression handled on save
            break;
            
        case 'thumbnail':
            $thumb_w = isset($_POST['width']) ? (int)$_POST['width'] : 150;
            $thumb_h = isset($_POST['height']) ? (int)$_POST['height'] : 150;
            $result = imagecreatetruecolor($thumb_w, $thumb_h);
            $src_ratio = $width / $height;
            $dst_ratio = $thumb_w / $thumb_h;
            
            if ($src_ratio > $dst_ratio) {
                $src_x = 0;
                $src_y = (int)(($height - ($width / $dst_ratio)) / 2);
                $src_w = $width;
                $src_h = (int)($width / $dst_ratio);
            } else {
                $src_x = (int)(($width - ($height * $dst_ratio)) / 2);
                $src_y = 0;
                $src_w = (int)($height * $dst_ratio);
                $src_h = $height;
            }
            imagecopyresampled($result, $source, 0, 0, $src_x, $src_y, $thumb_w, $thumb_h, $src_w, $src_h);
            imagedestroy($source);
            $source = $result;
            break;
            
        default:
            // For tools without specific implementation, return original
            break;
    }
    
    // Save processed image
    $output_filename = generate_filename('jpg');
    $output_path = OUTPUT_PATH . $output_filename;
    
    $quality = isset($_POST['quality']) ? (int)$_POST['quality'] : 90;
    imagejpeg($source, $output_path, $quality);
    imagedestroy($source);
    
    echo json_encode([
        'success' => true,
        'output_url' => BASE_URL . '/output/' . $output_filename,
        'filename' => $output_filename
    ]);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => 'Processing error: ' . $e->getMessage()]);
}

function hex_to_rgb($hex) {
    $hex = str_replace('#', '', $hex);
    if (strlen($hex) === 3) {
        $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
    }
    return [
        (int)hexdec(substr($hex, 0, 2)),
        (int)hexdec(substr($hex, 2, 2)),
        (int)hexdec(substr($hex, 4, 2))
    ];
}

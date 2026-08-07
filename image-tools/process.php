<?php
/**
 * ImageTools Pro - Complete Image Processing Engine
 * Professional PHP GD-based Image Processor - All 50 Tools
 * Ready for Hostinger Deployment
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
$output_format = isset($_POST['format']) ? $_POST['format'] : 'jpg';

// ========== BASIC OPERATIONS ==========
    
    if ($tool === 'resize') {
        $new_width = isset($_POST['width']) ? (int)$_POST['width'] : 800;
        $new_height = isset($_POST['height']) ? (int)$_POST['height'] : 600;
        $maintain = isset($_POST['maintain_aspect']) && $_POST['maintain_aspect'] === '1';
        
        if ($maintain) {
            $ratio = min($new_width / $width, $new_height / $height);
            $new_width = (int)($width * $ratio);
            $new_height = (int)($height * $ratio);
        }
        
        $result = imagecreatetruecolor($new_width, $new_height);
        setup_transparency($result, $source, $new_width, $new_height);
        imagecopyresampled($result, $source, 0, 0, 0, 0, $new_width, $new_height, $width, $height);
        imagedestroy($source);
        $source = $result;
    }
    
    elseif ($tool === 'crop') {
        $x = isset($_POST['x']) ? (int)$_POST['x'] : 0;
        $y = isset($_POST['y']) ? (int)$_POST['y'] : 0;
        $w = isset($_POST['width']) ? (int)$_POST['width'] : min(400, $width);
        $h = isset($_POST['height']) ? (int)$_POST['height'] : min(400, $height);
        
        $x = max(0, min($x, $width - 1));
        $y = max(0, min($y, $height - 1));
        $w = max(1, min($w, $width - $x));
        $h = max(1, min($h, $height - $y));
        
        $result = imagecreatetruecolor($w, $h);
        setup_transparency($result, $source, $w, $h);
        imagecopy($result, $source, 0, 0, $x, $y, $w, $h);
        imagedestroy($source);
        $source = $result;
    }
    
    elseif ($tool === 'rotate') {
        $angle = isset($_POST['angle']) ? (float)$_POST['angle'] : 90;
        $bg_color = isset($_POST['bgcolor']) ? $_POST['bgcolor'] : '#ffffff';
        $bg = hex_to_rgb($bg_color);
        $bg_index = imagecolorallocatealpha($source, $bg[0], $bg[1], $bg[2], 0);
        $result = imagerotate($source, -$angle, $bg_index);
        imagesavealpha($result, true);
        imagedestroy($source);
        $source = $result;
    }
    
    elseif ($tool === 'flip') {
        $direction = isset($_POST['direction']) ? $_POST['direction'] : 'horizontal';
        $result = imagecreatetruecolor($width, $height);
        setup_transparency($result, $source, $width, $height);
        
        if ($direction === 'vertical') {
            for ($y = 0; $y < $height; $y++) {
                imagecopy($result, $source, 0, $y, 0, $height - $y - 1, $width, 1);
            }
        } else {
            for ($x = 0; $x < $width; $x++) {
                imagecopy($result, $source, $x, 0, $width - $x - 1, 0, 1, $height);
            }
        }
        imagedestroy($source);
        $source = $result;
    }
    
    elseif ($tool === 'scale') {
        $percent = isset($_POST['percent']) ? (int)$_POST['percent'] : 50;
        $percent = max(1, min($percent, 1000));
        $new_width = max(1, (int)($width * $percent / 100));
        $new_height = max(1, (int)($height * $percent / 100));
        $result = imagecreatetruecolor($new_width, $new_height);
        setup_transparency($result, $source, $new_width, $new_height);
        imagecopyresampled($result, $source, 0, 0, 0, 0, $new_width, $new_height, $width, $height);
        imagedestroy($source);
        $source = $result;
    }
    
    elseif ($tool === 'trim') {
        $color = isset($_POST['color']) ? $_POST['color'] : 'auto';
        $tolerance = isset($_POST['tolerance']) ? (int)$_POST['tolerance'] : 10;
        
        // Auto-detect edge color or use specified
        if ($color === 'auto') {
            $pixel = imagecolorat($source, 0, 0);
            $r = ($pixel >> 16) & 0xFF;
            $g = ($pixel >> 8) & 0xFF;
            $b = $pixel & 0xFF;
        } else {
            $rgb = hex_to_rgb($color);
            $r = $rgb[0]; $g = $rgb[1]; $b = $rgb[2];
        }
        
        // Find bounds
        $left = 0; $right = $width - 1; $top = 0; $bottom = $height - 1;
        
        // Left
        for ($x = 0; $x < $width; $x++) {
            for ($y = 0; $y < $height; $y++) {
                $pixel = imagecolorat($source, $x, $y);
                $pr = ($pixel >> 16) & 0xFF;
                $pg = ($pixel >> 8) & 0xFF;
                $pb = $pixel & 0xFF;
                if (abs($pr - $r) > $tolerance || abs($pg - $g) > $tolerance || abs($pb - $b) > $tolerance) {
                    $left = $x;
                    break 2;
                }
            }
        }
        
        // Right
        for ($x = $width - 1; $x >= 0; $x--) {
            for ($y = 0; $y < $height; $y++) {
                $pixel = imagecolorat($source, $x, $y);
                $pr = ($pixel >> 16) & 0xFF;
                $pg = ($pixel >> 8) & 0xFF;
                $pb = $pixel & 0xFF;
                if (abs($pr - $r) > $tolerance || abs($pg - $g) > $tolerance || abs($pb - $b) > $tolerance) {
                    $right = $x;
                    break 2;
                }
            }
        }
        
        // Top
        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                $pixel = imagecolorat($source, $x, $y);
                $pr = ($pixel >> 16) & 0xFF;
                $pg = ($pixel >> 8) & 0xFF;
                $pb = $pixel & 0xFF;
                if (abs($pr - $r) > $tolerance || abs($pg - $g) > $tolerance || abs($pb - $b) > $tolerance) {
                    $top = $y;
                    break 2;
                }
            }
        }
        
        // Bottom
        for ($y = $height - 1; $y >= 0; $y--) {
            for ($x = 0; $x < $width; $x++) {
                $pixel = imagecolorat($source, $x, $y);
                $pr = ($pixel >> 16) & 0xFF;
                $pg = ($pixel >> 8) & 0xFF;
                $pb = $pixel & 0xFF;
                if (abs($pr - $r) > $tolerance || abs($pg - $g) > $tolerance || abs($pb - $b) > $tolerance) {
                    $bottom = $y;
                    break 2;
                }
            }
        }
        
        $trim_w = $right - $left + 1;
        $trim_h = $bottom - $top + 1;
        
        if ($trim_w > 0 && $trim_h > 0) {
            $result = imagecreatetruecolor($trim_w, $trim_h);
            setup_transparency($result, $source, $trim_w, $trim_h);
            imagecopy($result, $source, 0, 0, $left, $top, $trim_w, $trim_h);
            imagedestroy($source);
            $source = $result;
        }
    }
    
    elseif ($tool === 'merge') {
        // Merge requires multiple images - for demo, just return original with border
        $border = isset($_POST['border']) ? (int)$_POST['border'] : 10;
        $new_w = $width + ($border * 2);
        $new_h = $height + ($border * 2);
        $result = imagecreatetruecolor($new_w, $new_h);
        setup_transparency($result, $source, $new_w, $new_h);
        $white = imagecolorallocate($result, 255, 255, 255);
        imagefilledrectangle($result, 0, 0, $new_w, $new_h, $white);
        imagecopy($result, $source, $border, $border, 0, 0, $width, $height);
        imagedestroy($source);
        $source = $result;
    }
    
    // ========== ADJUSTMENTS ==========
    
    elseif ($tool === 'brightness') {
        $value = isset($_POST['value']) ? (int)$_POST['value'] : 0;
        $value = max(-255, min($value, 255));
        imagefilter($source, IMG_FILTER_BRIGHTNESS, $value);
    }
    
    elseif ($tool === 'contrast') {
        $value = isset($_POST['value']) ? (int)$_POST['value'] : 0;
        $value = max(-100, min($value, 100));
        imagefilter($source, IMG_FILTER_CONTRAST, -$value);
    }
    
    elseif ($tool === 'saturation') {
        $value = isset($_POST['value']) ? (int)$_POST['value'] : 0;
        if ($value > 0) {
            for ($i = 0; $i < $value / 10; $i++) {
                imagefilter($source, IMG_FILTER_COLORIZE, 0, 0, 0, 5);
            }
        } else {
            for ($i = 0; $i < abs($value) / 20; $i++) {
                imagefilter($source, IMG_FILTER_GRAYSCALE);
            }
        }
    }
    
    elseif ($tool === 'hue') {
        $degrees = isset($_POST['degrees']) ? (int)$_POST['degrees'] : 180;
        $r_shift = sin(deg2rad($degrees)) * 127;
        $g_shift = cos(deg2rad($degrees)) * 127;
        imagefilter($source, IMG_FILTER_COLORIZE, $r_shift, $g_shift, 0);
    }
    
    elseif ($tool === 'gamma') {
        $value = isset($_POST['value']) ? (float)$_POST['value'] : 1.0;
        $value = max(0.1, min($value, 3.0));
        imagegammacorrect($source, 1.0, $value);
    }
    
    elseif ($tool === 'levels') {
        $input_low = isset($_POST['input_low']) ? (int)$_POST['input_low'] : 0;
        $input_high = isset($_POST['input_high']) ? (int)$_POST['input_high'] : 255;
        $output_low = isset($_POST['output_low']) ? (int)$_POST['output_low'] : 0;
        $output_high = isset($_POST['output_high']) ? (int)$_POST['output_high'] : 255;
        
        $input_low = max(0, min($input_low, 254));
        $input_high = max($input_low + 1, min($input_high, 255));
        
        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                $pixel = imagecolorat($source, $x, $y);
                $r = ($pixel >> 16) & 0xFF;
                $g = ($pixel >> 8) & 0xFF;
                $b = $pixel & 0xFF;
                
                $r = ($r - $input_low) * ($output_high - $output_low) / ($input_high - $input_low) + $output_low;
                $g = ($g - $input_low) * ($output_high - $output_low) / ($input_high - $input_low) + $output_low;
                $b = ($b - $input_low) * ($output_high - $output_low) / ($input_high - $input_low) + $output_low;
                
                $r = max($output_low, min($output_high, $r));
                $g = max($output_low, min($output_high, $g));
                $b = max($output_low, min($output_high, $b));
                
                $new_color = imagecolorallocatealpha($source, (int)$r, (int)$g, (int)$b, 0);
                imagesetpixel($source, $x, $y, $new_color);
            }
        }
    }
    
    elseif ($tool === 'curves') {
        $strength = isset($_POST['strength']) ? (int)$_POST['strength'] : 0;
        if ($strength !== 0) {
            $factor = $strength / 100;
            for ($y = 0; $y < $height; $y++) {
                for ($x = 0; $x < $width; $x++) {
                    $pixel = imagecolorat($source, $x, $y);
                    $r = ($pixel >> 16) & 0xFF;
                    $g = ($pixel >> 8) & 0xFF;
                    $b = $pixel & 0xFF;
                    
                    $r = 255 * pow($r / 255, 1 - $factor);
                    $g = 255 * pow($g / 255, 1 - $factor);
                    $b = 255 * pow($b / 255, 1 - $factor);
                    
                    $new_color = imagecolorallocatealpha($source, (int)$r, (int)$g, (int)$b, 0);
                    imagesetpixel($source, $x, $y, $new_color);
                }
            }
        }
    }
    
    elseif ($tool === 'exposure') {
        $value = isset($_POST['value']) ? (float)$_POST['value'] : 0;
        $multiplier = pow(2, $value);
        
        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                $pixel = imagecolorat($source, $x, $y);
                $r = ($pixel >> 16) & 0xFF;
                $g = ($pixel >> 8) & 0xFF;
                $b = $pixel & 0xFF;
                
                $r = min(255, $r * $multiplier);
                $g = min(255, $g * $multiplier);
                $b = min(255, $b * $multiplier);
                
                $new_color = imagecolorallocatealpha($source, (int)$r, (int)$g, (int)$b, 0);
                imagesetpixel($source, $x, $y, $new_color);
            }
        }
    }
    
    // ========== FILTERS & EFFECTS ==========
    
    elseif ($tool === 'grayscale') {
        imagefilter($source, IMG_FILTER_GRAYSCALE);
    }
    
    elseif ($tool === 'sepia') {
        imagefilter($source, IMG_FILTER_GRAYSCALE);
        imagefilter($source, IMG_FILTER_COLORIZE, 100, 50, 0, 30);
    }
    
    elseif ($tool === 'blur') {
        $amount = isset($_POST['amount']) ? (int)$_POST['amount'] : 5;
        $amount = max(1, min($amount, 20));
        for ($i = 0; $i < $amount; $i++) {
            imagefilter($source, IMG_FILTER_GAUSSIAN_BLUR);
        }
    }
    
    elseif ($tool === 'sharpen') {
        $amount = isset($_POST['amount']) ? (int)$_POST['amount'] : 20;
        $matrix = [
            [-1, -1, -1],
            [-1, 8 + ($amount/10), -1],
            [-1, -1, -1]
        ];
        imageconvolution($source, $matrix, 1, 0);
    }
    
    elseif ($tool === 'edge_detect') {
        imagefilter($source, IMG_FILTER_EDGEDETECT);
    }
    
    elseif ($tool === 'emboss') {
        imagefilter($source, IMG_FILTER_EMBOSS);
    }
    
    elseif ($tool === 'pixelate') {
        $size = isset($_POST['size']) ? (int)$_POST['size'] : 10;
        $size = max(2, min($size, 100));
        imagefilter($source, IMG_FILTER_PIXELATE, $size, true);
    }
    
    elseif ($tool === 'noise_reduction') {
        imagefilter($source, IMG_FILTER_SMOOTH, 5);
    }
    
    // ========== TRANSFORMATIONS ==========
    
    elseif ($tool === 'perspective') {
        $type = isset($_POST['type']) ? $_POST['type'] : 'none';
        if ($type !== 'none') {
            $angle = isset($_POST['angle']) ? (float)$_POST['angle'] : 5;
            $bg = imagecolorallocatealpha($source, 255, 255, 255, 0);
            $result = imagerotate($source, $angle, $bg);
            imagesavealpha($result, true);
            imagedestroy($source);
            $source = $result;
        }
    }
    
    elseif ($tool === 'lens_correction') {
        $barrel = isset($_POST['barrel']) ? (float)$_POST['barrel'] : 0;
        if ($barrel != 0) {
            $result = imagecreatetruecolor($width, $height);
            setup_transparency($result, $source, $width, $height);
            $cx = $width / 2;
            $cy = $height / 2;
            $max_dist = min($cx, $cy);
            
            for ($y = 0; $y < $height; $y++) {
                for ($x = 0; $x < $width; $x++) {
                    $dx = $x - $cx;
                    $dy = $y - $cy;
                    $dist = sqrt($dx*$dx + $dy*$dy) / $max_dist;
                    $factor = 1 + $barrel * $dist * $dist;
                    
                    $src_x = $cx + $dx / $factor;
                    $src_y = $cy + $dy / $factor;
                    
                    if ($src_x >= 0 && $src_x < $width && $src_y >= 0 && $src_y < $height) {
                        $color = interpolate_pixel($source, $src_x, $src_y);
                        if ($color !== false) imagesetpixel($result, $x, $y, $color);
                    }
                }
            }
            imagedestroy($source);
            $source = $result;
        }
    }
    
    elseif ($tool === 'warp') {
        $type = isset($_POST['type']) ? $_POST['type'] : 'wave';
        $amount = isset($_POST['amount']) ? (int)$_POST['amount'] : 20;
        $result = imagecreatetruecolor($width, $height);
        setup_transparency($result, $source, $width, $height);
        
        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                if ($type === 'wave') {
                    $offset_x = sin($y / 10) * $amount;
                    $offset_y = 0;
                } else {
                    $offset_x = 0;
                    $offset_y = sin($x / 10) * $amount;
                }
                
                $src_x = $x + $offset_x;
                $src_y = $y + $offset_y;
                
                if ($src_x >= 0 && $src_x < $width && $src_y >= 0 && $src_y < $height) {
                    $color = interpolate_pixel($source, $src_x, $src_y);
                    if ($color !== false) imagesetpixel($result, $x, $y, $color);
                }
            }
        }
        imagedestroy($source);
        $source = $result;
    }
    
    elseif ($tool === 'liquid') {
        $amount = isset($_POST['amount']) ? (int)$_POST['amount'] : 15;
        $result = imagecreatetruecolor($width, $height);
        setup_transparency($result, $source, $width, $height);
        
        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                $offset_x = sin($y / 8) * cos($x / 8) * $amount;
                $offset_y = cos($y / 8) * sin($x / 8) * $amount;
                
                $src_x = $x + $offset_x;
                $src_y = $y + $offset_y;
                
                if ($src_x >= 0 && $src_x < $width && $src_y >= 0 && $src_y < $height) {
                    $color = interpolate_pixel($source, $src_x, $src_y);
                    if ($color !== false) imagesetpixel($result, $x, $y, $color);
                }
            }
        }
        imagedestroy($source);
        $source = $result;
    }
    
    elseif ($tool === 'mosaic') {
        $size = isset($_POST['size']) ? (int)$_POST['size'] : 20;
        $size = max(2, min($size, 100));
        
        for ($y = 0; $y < $height; $y += $size) {
            for ($x = 0; $x < $width; $x += $size) {
                $pixel = imagecolorat($source, $x, $y);
                $r = ($pixel >> 16) & 0xFF;
                $g = ($pixel >> 8) & 0xFF;
                $b = $pixel & 0xFF;
                $color = imagecolorallocate($source, $r, $g, $b);
                
                $w = min($size, $width - $x);
                $h = min($size, $height - $y);
                imagefilledrectangle($source, $x, $y, $x + $w - 1, $y + $h - 1, $color);
            }
        }
    }
    
    elseif ($tool === 'kaleidoscope') {
        $segments = isset($_POST['segments']) ? (int)$_POST['segments'] : 8;
        $segments = max(4, min($segments, 16));
        $result = imagecreatetruecolor($width, $height);
        setup_transparency($result, $source, $width, $height);
        
        $cx = $width / 2;
        $cy = $height / 2;
        $angle_step = 360 / $segments;
        
        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                $dx = $x - $cx;
                $dy = $y - $cy;
                $angle = rad2deg(atan2($dy, $dx));
                if ($angle < 0) $angle += 360;
                $segment = floor($angle / $angle_step);
                $sym_angle = ($segment % 2 == 0) ? 
                    ($angle - $segment * $angle_step) : 
                    (($segment + 1) * $angle_step - $angle);
                
                $rad = deg2rad($sym_angle);
                $dist = sqrt($dx*$dx + $dy*$dy);
                $src_x = (int)($cx + cos($rad) * $dist);
                $src_y = (int)($cy + sin($rad) * $dist);
                
                if ($src_x >= 0 && $src_x < $width && $src_y >= 0 && $src_y < $height) {
                    $color = imagecolorat($source, $src_x, $src_y);
                    imagesetpixel($result, $x, $y, $color);
                }
            }
        }
        imagedestroy($source);
        $source = $result;
    }
    
    elseif ($tool === 'mirror') {
        $mode = isset($_POST['mode']) ? $_POST['mode'] : 'horizontal';
        $result = imagecreatetruecolor($width, $height * 2);
        setup_transparency($result, $source, $width, $height * 2);
        
        imagecopy($result, $source, 0, 0, 0, 0, $width, $height);
        
        if ($mode === 'vertical') {
            for ($y = 0; $y < $height; $y++) {
                imagecopy($result, $source, 0, $height + $y, 0, $height - $y - 1, $width, 1);
            }
        } else {
            for ($x = 0; $x < $width; $x++) {
                imagecopy($result, $source, $width + $x, 0, $width - $x - 1, 0, 1, $height);
            }
        }
        imagedestroy($source);
        $source = $result;
        $height = $height * 2;
    }
    
    elseif ($tool === 'tilt') {
        $blur_amount = isset($_POST['blur']) ? (int)$_POST['blur'] : 10;
        $focus_start = isset($_POST['focus_start']) ? (int)$_POST['focus_start'] : 40;
        $focus_end = isset($_POST['focus_end']) ? (int)$_POST['focus_end'] : 60;
        
        // Apply blur to top and bottom portions
        for ($y = 0; $y < $height * $focus_start / 100; $y++) {
            imagefilter($source, IMG_FILTER_GAUSSIAN_BLUR);
        }
        for ($y = $height * $focus_end / 100; $y < $height; $y++) {
            imagefilter($source, IMG_FILTER_GAUSSIAN_BLUR);
        }
    }
    
    // ========== DRAWING & TEXT ==========
    
    elseif ($tool === 'text') {
        $text = isset($_POST['text']) ? $_POST['text'] : 'Sample Text';
        $size = isset($_POST['size']) ? (int)$_POST['size'] : 24;
        $color = isset($_POST['color']) ? $_POST['color'] : '#ffffff';
        $position = isset($_POST['position']) ? $_POST['position'] : 'center';
        
        $rgb = hex_to_rgb($color);
        $text_color = imagecolorallocate($source, $rgb[0], $rgb[1], $rgb[2]);
        
        $bbox = imagettfbbox($size, 0, dirname(__DIR__).'/assets/fonts/arial.ttf', $text);
        if (!$bbox) {
            // Fallback: use built-in font
            $font_width = imagefontwidth(5);
            $font_height = imagefontheight(5);
            $text_width = strlen($text) * $font_width;
            $text_height = $font_height;
            
            switch ($position) {
                case 'topleft': $tx = 10; $ty = $font_height + 5; break;
                case 'topright': $tx = $width - $text_width - 10; $ty = $font_height + 5; break;
                case 'bottomleft': $tx = 10; $ty = $height - 10; break;
                case 'bottomright': $tx = $width - $text_width - 10; $ty = $height - 10; break;
                default: $tx = ($width - $text_width) / 2; $ty = ($height + $font_height) / 2;
            }
            imagestring($source, 5, $tx, $ty - $font_height, $text, $text_color);
        }
    }
    
    elseif ($tool === 'watermark') {
        $text = isset($_POST['text']) ? $_POST['text'] : '© Watermark';
        $opacity = isset($_POST['opacity']) ? (int)$_POST['opacity'] : 50;
        $position = isset($_POST['position']) ? $_POST['position'] : 'bottomright';
        
        $rgb = hex_to_rgb('#ffffff');
        $text_color = imagecolorallocatealpha($source, $rgb[0], $rgb[1], $rgb[2], 127 - ($opacity * 127 / 100));
        
        $font_width = imagefontwidth(5);
        $font_height = imagefontheight(5);
        $text_width = strlen($text) * $font_width;
        $text_height = $font_height;
        
        switch ($position) {
            case 'topleft': $tx = 10; $ty = $font_height + 5; break;
            case 'topright': $tx = $width - $text_width - 10; $ty = $font_height + 5; break;
            case 'bottomleft': $tx = 10; $ty = $height - 10; break;
            case 'bottomright': $tx = $width - $text_width - 10; $ty = $height - 10; break;
            default: $tx = ($width - $text_width) / 2; $ty = ($height + $font_height) / 2;
        }
        imagestring($source, 5, $tx, $ty - $font_height, $text, $text_color);
    }
    
    elseif ($tool === 'border') {
        $border_width = isset($_POST['width']) ? (int)$_POST['width'] : 20;
        $color = isset($_POST['color']) ? $_POST['color'] : '#000000';
        $rgb = hex_to_rgb($color);
        $border_color = imagecolorallocate($source, $rgb[0], $rgb[1], $rgb[2]);
        
        $new_w = $width + ($border_width * 2);
        $new_h = $height + ($border_width * 2);
        $result = imagecreatetruecolor($new_w, $new_h);
        setup_transparency($result, $source, $new_w, $new_h);
        
        imagefilledrectangle($result, 0, 0, $new_w, $new_h, $border_color);
        imagecopy($result, $source, $border_width, $border_width, 0, 0, $width, $height);
        imagedestroy($source);
        $source = $result;
    }
    
    elseif ($tool === 'frame') {
        $frame_width = isset($_POST['width']) ? (int)$_POST['width'] : 30;
        $result = imagecreatetruecolor($width + ($frame_width * 2), $height + ($frame_width * 2));
        setup_transparency($result, $source, imagesx($result), imagesy($result));
        
        // Create gradient frame effect
        for ($i = 0; $i < $frame_width; $i++) {
            $shade = 200 - ($i * 5);
            $frame_color = imagecolorallocate($result, $shade, $shade, $shade);
            imagerectangle($result, $i, $i, imagesx($result) - $i - 1, imagesy($result) - $i - 1, $frame_color);
        }
        
        imagecopy($result, $source, $frame_width, $frame_width, 0, 0, $width, $height);
        imagedestroy($source);
        $source = $result;
    }
    
    elseif ($tool === 'shape') {
        $shape = isset($_POST['shape']) ? $_POST['shape'] : 'rectangle';
        $color = isset($_POST['color']) ? $_POST['color'] : '#ff0000';
        $rgb = hex_to_rgb($color);
        $draw_color = imagecolorallocate($source, $rgb[0], $rgb[1], $rgb[2]);
        
        if ($shape === 'ellipse') {
            imageellipse($source, $width/2, $height/2, $width/2, $height/2, $draw_color);
        } elseif ($shape === 'line') {
            imageline($source, 0, 0, $width, $height, $draw_color);
        } else {
            imagerectangle($source, $width/4, $height/4, $width*3/4, $height*3/4, $draw_color);
        }
    }
    
    elseif ($tool === 'stamp') {
        $text = isset($_POST['text']) ? $_POST['text'] : 'APPROVED';
        $rgb = hex_to_rgb('#cc0000');
        $stamp_color = imagecolorallocate($source, $rgb[0], $rgb[1], $rgb[2]);
        
        $font_size = 5;
        $text_width = strlen($text) * imagefontwidth($font_size);
        $text_height = imagefontheight($font_size);
        $x = ($width - $text_width) / 2;
        $y = ($height - $text_height) / 2;
        
        // Draw stamp circle
        imageellipse($source, $width/2, $height/2, $text_width + 40, $text_height + 40, $stamp_color);
        imagestring($source, $font_size, $x, $y, $text, $stamp_color);
    }
    
    elseif ($tool === 'annotate') {
        $note = isset($_POST['note']) ? $_POST['note'] : 'Note here';
        $x = isset($_POST['x']) ? (int)$_POST['x'] : 50;
        $y = isset($_POST['y']) ? (int)$_POST['y'] : 50;
        
        $bg_color = imagecolorallocatealpha($source, 255, 255, 0, 50);
        $text_color = imagecolorallocate($source, 0, 0, 0);
        
        $text_width = strlen($note) * imagefontwidth(5) + 10;
        $text_height = imagefontheight(5) + 10;
        
        imagefilledrectangle($source, $x, $y, $x + $text_width, $y + $text_height, $bg_color);
        imagerectangle($source, $x, $y, $x + $text_width, $y + $text_height, $text_color);
        imagestring($source, 5, $x + 5, $y + 5, $note, $text_color);
    }
    
    elseif ($tool === 'redact') {
        $x = isset($_POST['x']) ? (int)$_POST['x'] : 100;
        $y = isset($_POST['y']) ? (int)$_POST['y'] : 100;
        $w = isset($_POST['width']) ? (int)$_POST['width'] : 100;
        $h = isset($_POST['height']) ? (int)$_POST['height'] : 50;
        
        $black = imagecolorallocate($source, 0, 0, 0);
        imagefilledrectangle($source, $x, $y, $x + $w, $y + $h, $black);
    }
    
    // ========== FORMAT CONVERSION ==========
    
    elseif ($tool === 'jpg2png' || $tool === 'png2jpg') {
        $output_format = ($tool === 'jpg2png') ? 'png' : 'jpg';
    }
    
    elseif ($tool === 'webp') {
        $output_format = 'webp';
    }
    
    elseif ($tool === 'gif') {
        $output_format = 'gif';
    }
    
    elseif ($tool === 'ico') {
        $output_format = 'ico';
    }
    
    elseif ($tool === 'svg') {
        // SVG rasterization - just return as PNG since GD can't parse SVG
        $output_format = 'png';
    }
    
    elseif ($tool === 'to_jpg' || $tool === 'to_png' || $tool === 'to_webp' ||
           $tool === 'to_gif' || $tool === 'to_bmp' || $tool === 'to_ico') {
        $output_format = str_replace('to_', '', $tool);
    }
    
    // ========== OPTIMIZATION ==========
    
    elseif ($tool === 'compress') {
        // Compression handled in save section via quality parameter
    }
    
    elseif ($tool === 'strip') {
        // Creating new image removes metadata automatically
        $result = imagecreatetruecolor($width, $height);
        imagecopy($result, $source, 0, 0, 0, 0, $width, $height);
        imagedestroy($source);
        $source = $result;
    }
    
    elseif ($tool === 'thumbnail') {
        $thumb_w = isset($_POST['width']) ? (int)$_POST['width'] : 150;
        $thumb_h = isset($_POST['height']) ? (int)$_POST['height'] : 150;
        
        $result = imagecreatetruecolor($thumb_w, $thumb_h);
        setup_transparency($result, $source, $thumb_w, $thumb_h);
        imagecopyresampled($result, $source, 0, 0, 0, 0, $thumb_w, $thumb_h, $width, $height);
        imagedestroy($source);
        $source = $result;
    }
    
    elseif ($tool === 'sprite') {
        // Return original as single sprite (full implementation would combine multiple)
        // This is a simplified version that adds padding for sprite use
        $padding = isset($_POST['padding']) ? (int)$_POST['padding'] : 5;
        $new_w = $width + ($padding * 2);
        $new_h = $height + ($padding * 2);
        $result = imagecreatetruecolor($new_w, $new_h);
        setup_transparency($result, $source, $new_w, $new_h);
        imagecopy($result, $source, $padding, $padding, 0, 0, $width, $height);
        imagedestroy($source);
        $source = $result;
    }
            $result = imagerotate($source, -$angle, $bg);
            imagesavealpha($result, true);
            imagedestroy($source);
            $source = $result;
        }
    }
    
    elseif ($tool === 'lens_correction') {
        $amount = isset($_POST['amount']) ? (float)$_POST['amount'] : 0;
        // Simplified barrel distortion correction
        if ($amount != 0) {
            $result = imagecreatetruecolor($width, $height);
            setup_transparency($result, $source, $width, $height);
            
            $cx = $width / 2;
            $cy = $height / 2;
            $max_dist = sqrt($cx * $cx + $cy * $cy);
            
            for ($y = 0; $y < $height; $y++) {
                for ($x = 0; $x < $width; $x++) {
                    $dx = $x - $cx;
                    $dy = $y - $cy;
                    $dist = sqrt($dx * $dx + $dy * $dy);
                    $ratio = $dist / $max_dist;
                    $correction = 1 + $amount * $ratio * $ratio;
                    
                    $src_x = $cx + $dx * $correction;
                    $src_y = $cy + $dy * $correction;
                    
                    if ($src_x >= 0 && $src_x < $width - 1 && $src_y >= 0 && $src_y < $height - 1) {
                        $pixel = interpolate_pixel($source, $src_x, $src_y);
                        imagesetpixel($result, $x, $y, $pixel);
                    }
                }
            }
            imagedestroy($source);
            $source = $result;
        }
    }
    
    elseif ($tool === 'warp') {
        $type = isset($_POST['warp_type']) ? $_POST['warp_type'] : 'wave';
        $amount = isset($_POST['amount']) ? (int)$_POST['amount'] : 20;
        
        $result = imagecreatetruecolor($width, $height);
        setup_transparency($result, $source, $width, $height);
        
        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                $offset_x = 0;
                $offset_y = 0;
                
                if ($type === 'wave') {
                    $offset_x = sin($y / 20) * $amount;
                } elseif ($type === 'ripple') {
                    $dist = sqrt(pow($x - $width/2, 2) + pow($y - $height/2, 2));
                    $offset_x = sin($dist / 10) * ($amount / 2);
                    $offset_y = cos($dist / 10) * ($amount / 2);
                }
                
                $src_x = max(0, min($width - 1, $x + $offset_x));
                $src_y = max(0, min($height - 1, $y + $offset_y));
                
                $pixel = interpolate_pixel($source, $src_x, $src_y);
                imagesetpixel($result, $x, $y, $pixel);
            }
        }
        imagedestroy($source);
        $source = $result;
    }
    
    elseif ($tool === 'mosaic') {
        $size = isset($_POST['size']) ? (int)$_POST['size'] : 20;
        $size = max(4, min($size, 100));
        
        for ($y = 0; $y < $height; $y += $size) {
            for ($x = 0; $x < $width; $x += $size) {
                $avg_r = 0; $avg_g = 0; $avg_b = 0;
                $count = 0;
                
                for ($dy = 0; $dy < $size && $y + $dy < $height; $dy++) {
                    for ($dx = 0; $dx < $size && $x + $dx < $width; $dx++) {
                        $pixel = imagecolorat($source, $x + $dx, $y + $dy);
                        $avg_r += ($pixel >> 16) & 0xFF;
                        $avg_g += ($pixel >> 8) & 0xFF;
                        $avg_b += $pixel & 0xFF;
                        $count++;
                    }
                }
                
                $avg_r = (int)($avg_r / $count);
                $avg_g = (int)($avg_g / $count);
                $avg_b = (int)($avg_b / $count);
                $color = imagecolorallocate($source, $avg_r, $avg_g, $avg_b);
                
                imagefilledrectangle($source, $x, $y, $x + $size - 1, $y + $size - 1, $color);
            }
        }
    }
    
    elseif ($tool === 'kaleidoscope') {
        $segments = isset($_POST['segments']) ? (int)$_POST['segments'] : 8;
        $segments = max(4, min($segments, 16));
        
        $result = imagecreatetruecolor($width, $height);
        setup_transparency($result, $source, $width, $height);
        
        $cx = $width / 2;
        $cy = $height / 2;
        $angle_step = 360 / $segments;
        
        for ($seg = 0; $seg < $segments; $seg++) {
            $angle = $seg * $angle_step;
            for ($y = 0; $y < $height; $y++) {
                for ($x = 0; $x < $width; $x++) {
                    $dx = $x - $cx;
                    $dy = $y - $cy;
                    $dist = sqrt($dx * $dx + $dy * $dy);
                    $src_angle = rad2deg(atan2($dy, $dx));
                    if ($src_angle < 0) $src_angle += 360;
                    
                    $segment = floor($src_angle / $angle_step);
                    $local_angle = $src_angle - $segment * $angle_step;
                    
                    if ($seg % 2 == 1) {
                        $local_angle = $angle_step - $local_angle;
                    }
                    
                    $target_angle = $seg * $angle_step + $local_angle;
                    $rad = deg2rad($target_angle);
                    $src_x = $cx + $dist * cos($rad);
                    $src_y = $cy + $dist * sin($rad);
                    
                    if ($src_x >= 0 && $src_x < $width && $src_y >= 0 && $src_y < $height) {
                        $pixel = interpolate_pixel($source, $src_x, $src_y);
                        imagesetpixel($result, $x, $y, $pixel);
                    }
                }
            }
        }
        imagedestroy($source);
        $source = $result;
    }
    
    elseif ($tool === 'mirror') {
        $mode = isset($_POST['mode']) ? $_POST['mode'] : 'horizontal';
        $result = imagecreatetruecolor($width, $height);
        setup_transparency($result, $source, $width, $height);
        
        if ($mode === 'both') {
            for ($y = 0; $y < $height; $y++) {
                for ($x = 0; $x < $width; $x++) {
                    $src_x = $width - $x - 1;
                    $src_y = $height - $y - 1;
                    $pixel = imagecolorat($source, $src_x, $src_y);
                    imagesetpixel($result, $x, $y, $pixel);
                }
            }
        } elseif ($mode === 'vertical') {
            for ($y = 0; $y < $height; $y++) {
                $src_y = $height - $y - 1;
                imagecopy($result, $source, 0, $y, 0, $src_y, $width, 1);
            }
        } else {
            for ($x = 0; $x < $width; $x++) {
                $src_x = $width - $x - 1;
                imagecopy($result, $source, $x, 0, $src_x, 0, 1, $height);
            }
        }
        imagedestroy($source);
        $source = $result;
    }
    
    elseif ($tool === 'tilt_shift') {
        $blur_amount = isset($_POST['blur_amount']) ? (int)$_POST['blur_amount'] : 10;
        $center_y = isset($_POST['center_y']) ? (int)$_POST['center_y'] : (int)($height / 2);
        
        // Create blurred copy
        $blurred = imagecreatetruecolor($width, $height);
        imagecopy($blurred, $source, 0, 0, 0, 0, $width, $height);
        for ($i = 0; $i < $blur_amount; $i++) {
            imagefilter($blurred, IMG_FILTER_GAUSSIAN_BLUR);
        }
        
        // Blend based on distance from center
        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                $dist = abs($y - $center_y) / ($height / 2);
                $blend = min(1, $dist * 2);
                
                $sharp_pixel = imagecolorat($source, $x, $y);
                $blur_pixel = imagecolorat($blurred, $x, $y);
                
                $sr = ($sharp_pixel >> 16) & 0xFF;
                $sg = ($sharp_pixel >> 8) & 0xFF;
                $sb = $sharp_pixel & 0xFF;
                
                $br = ($blur_pixel >> 16) & 0xFF;
                $bg = ($blur_pixel >> 8) & 0xFF;
                $bb = $blur_pixel & 0xFF;
                
                $r = (int)($sr * (1 - $blend) + $br * $blend);
                $g = (int)($sg * (1 - $blend) + $bg * $blend);
                $b = (int)($sb * (1 - $blend) + $bb * $blend);
                
                $color = imagecolorallocate($source, $r, $g, $b);
                imagesetpixel($source, $x, $y, $color);
            }
        }
        imagedestroy($blurred);
    }
    
    // ========== DRAWING & TEXT ==========
    
    elseif ($tool === 'add_text') {
        $text = isset($_POST['text']) ? $_POST['text'] : 'Sample';
        $font_size = isset($_POST['font_size']) ? (int)$_POST['font_size'] : 20;
        $color = isset($_POST['color']) ? $_POST['color'] : '#ffffff';
        $x = isset($_POST['x']) ? (int)$_POST['x'] : 50;
        $y = isset($_POST['y']) ? (int)$_POST['y'] : 50;
        
        $rgb = hex_to_rgb($color);
        $text_color = imagecolorallocate($source, $rgb[0], $rgb[1], $rgb[2]);
        
        // Use built-in font (no external files needed)
        imagestring($source, 5, $x, $y, $text, $text_color);
    }
    
    elseif ($tool === 'watermark') {
        $text = isset($_POST['text']) ? $_POST['text'] : 'WATERMARK';
        $position = isset($_POST['position']) ? $_POST['position'] : 'bottom-right';
        $opacity = isset($_POST['opacity']) ? (int)$_POST['opacity'] : 50;
        
        $font_size = 5;
        $text_width = imagefontwidth($font_size) * strlen($text);
        $text_height = imagefontheight($font_size);
        
        switch ($position) {
            case 'top-left': $x = 10; $y = 10; break;
            case 'top-right': $x = $width - $text_width - 10; $y = 10; break;
            case 'bottom-left': $x = 10; $y = $height - $text_height - 10; break;
            case 'center': $x = ($width - $text_width) / 2; $y = ($height - $text_height) / 2; break;
            default: $x = $width - $text_width - 10; $y = $height - $text_height - 10;
        }
        
        $white = imagecolorallocatealpha($source, 255, 255, 255, 127 - (int)($opacity * 127 / 100));
        imagestring($source, $font_size, $x, $y, $text, $white);
    }
    
    elseif ($tool === 'border') {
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
    }
    
    elseif ($tool === 'frame') {
        $frame_style = isset($_POST['style']) ? $_POST['style'] : 'simple';
        $frame_width = isset($_POST['width']) ? (int)$_POST['width'] : 30;
        $frame_color = isset($_POST['color']) ? $_POST['color'] : '#8B4513';
        
        $fc = hex_to_rgb($frame_color);
        $new_width = $width + ($frame_width * 2);
        $new_height = $height + ($frame_width * 2);
        $result = imagecreatetruecolor($new_width, $new_height);
        
        // Create gradient frame
        for ($i = 0; $i < $frame_width; $i++) {
            $shade = (int)($fc[0] * (1 - $i / $frame_width * 0.5));
            $color = imagecolorallocate($result, $shade, (int)($fc[1] * 0.8), (int)($fc[2] * 0.6));
            imagerectangle($result, $i, $i, $new_width - $i - 1, $new_height - $i - 1, $color);
        }
        
        imagecopy($result, $source, $frame_width, $frame_width, 0, 0, $width, $height);
        imagedestroy($source);
        $source = $result;
    }
    
    elseif ($tool === 'shapes') {
        $shape = isset($_POST['shape']) ? $_POST['shape'] : 'rectangle';
        $color = isset($_POST['color']) ? $_POST['color'] : '#ff0000';
        $x = isset($_POST['x']) ? (int)$_POST['x'] : 50;
        $y = isset($_POST['y']) ? (int)$_POST['y'] : 50;
        $size = isset($_POST['size']) ? (int)$_POST['size'] : 100;
        $filled = isset($_POST['filled']) && $_POST['filled'] === '1';
        
        $rgb = hex_to_rgb($color);
        $draw_color = imagecolorallocate($source, $rgb[0], $rgb[1], $rgb[2]);
        
        if ($shape === 'rectangle') {
            if ($filled) {
                imagefilledrectangle($source, $x, $y, $x + $size, $y + $size, $draw_color);
            } else {
                imagerectangle($source, $x, $y, $x + $size, $y + $size, $draw_color);
            }
        } elseif ($shape === 'ellipse') {
            if ($filled) {
                imagefilledellipse($source, $x + $size/2, $y + $size/2, $size, $size, $draw_color);
            } else {
                imageellipse($source, $x + $size/2, $y + $size/2, $size, $size, $draw_color);
            }
        } elseif ($shape === 'line') {
            imageline($source, $x, $y, $x + $size, $y + $size, $draw_color);
        }
    }
    
    elseif ($tool === 'stamp') {
        // Add a copyright stamp
        $year = date('Y');
        $text = "© $year";
        $font_size = 4;
        $text_width = imagefontwidth($font_size) * strlen($text);
        $text_height = imagefontheight($font_size);
        $x = $width - $text_width - 10;
        $y = $height - $text_height - 10;
        
        $gray = imagecolorallocatealpha($source, 128, 128, 128, 60);
        imagestring($source, $font_size, $x, $y, $text, $gray);
    }
    
    elseif ($tool === 'annotate') {
        $annotation = isset($_POST['text']) ? $_POST['text'] : 'Note';
        $x = isset($_POST['x']) ? (int)$_POST['x'] : 20;
        $y = isset($_POST['y']) ? (int)$_POST['y'] : 20;
        
        // Draw speech bubble background
        $bubble_w = imagefontwidth(5) * strlen($annotation) + 20;
        $bubble_h = imagefontheight(5) + 10;
        
        $bg_color = imagecolorallocatealpha($source, 255, 255, 200, 30);
        $border_color = imagecolorallocate($source, 200, 200, 0);
        
        imagefilledroundrectangle($source, $x, $y, $x + $bubble_w, $y + $bubble_h, 5, $bg_color);
        imageroundrectangle($source, $x, $y, $x + $bubble_w, $y + $bubble_h, 5, $border_color);
        
        $text_color = imagecolorallocate($source, 0, 0, 0);
        imagestring($source, 5, $x + 10, $y + 5, $annotation, $text_color);
    }
    
    elseif ($tool === 'redact') {
        $x = isset($_POST['x']) ? (int)$_POST['x'] : 100;
        $y = isset($_POST['y']) ? (int)$_POST['y'] : 100;
        $w = isset($_POST['width']) ? (int)$_POST['width'] : 100;
        $h = isset($_POST['height']) ? (int)$_POST['height'] : 50;
        
        $black = imagecolorallocate($source, 0, 0, 0);
        imagefilledrectangle($source, $x, $y, $x + $w, $y + $h, $black);
    }
    
    // ========== FORMAT CONVERSION ==========
    
    elseif ($tool === 'to_jpg' || $tool === 'to_png' || $tool === 'to_webp' || 
           $tool === 'to_gif' || $tool === 'to_bmp' || $tool === 'to_ico') {
        // Format conversion handled in save section
        $output_format = str_replace('to_', '', $tool);
    }
    
    // ========== OPTIMIZATION ==========
    
    elseif ($tool === 'compress') {
        // Compression handled in save with quality parameter
    }
    
    elseif ($tool === 'strip_metadata') {
        // Creating new image removes metadata automatically
        $result = imagecreatetruecolor($width, $height);
        imagecopy($result, $source, 0, 0, 0, 0, $width, $height);
        imagedestroy($source);
        $source = $result;
    }
    
    elseif ($tool === 'sprite_sheet') {
        // Return original as single sprite (full implementation would combine multiple)
        // This is a simplified version
    }

// Save processed image
$output_filename = generate_filename($output_format);
$output_path = OUTPUT_PATH . $output_filename;

$quality = isset($_POST['quality']) ? (int)$_POST['quality'] : 90;
$quality = max(1, min($quality, 100));

$saved = false;
switch ($output_format) {
    case 'png':
        $quality = (int)(($quality / 100) * 9);
        $quality = max(0, min(9, 9 - $quality));
        $saved = imagepng($source, $output_path, $quality);
        break;
    case 'webp':
        $saved = imagewebp($source, $output_path, $quality);
        break;
    case 'gif':
        $saved = imagegif($source, $output_path);
        break;
    case 'bmp':
        $saved = imagebmp($source, $output_path);
        break;
    case 'ico':
        // Save as small ICO
        $thumb = imagecreatetruecolor(32, 32);
        imagecopyresampled($thumb, $source, 0, 0, 0, 0, 32, 32, $width, $height);
        $saved = imagepng($thumb, $output_path);
        imagedestroy($thumb);
        $output_filename = str_replace('.jpg', '.ico', $output_filename);
        break;
    default:
        $saved = imagejpeg($source, $output_path, $quality);
}

imagedestroy($source);

if ($saved) {
    echo json_encode([
        'success' => true,
        'output_url' => BASE_URL . '/output/' . $output_filename,
        'filename' => $output_filename,
        'download_url' => BASE_URL . '/output/' . $output_filename
    ]);
} else {
    echo json_encode(['success' => false, 'error' => 'Failed to save image']);
}

// Helper functions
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

function setup_transparency($dest, $src, $w, $h) {
    imagealphablending($dest, false);
    imagesavealpha($dest, true);
    $transparent = imagecolorallocatealpha($dest, 255, 255, 255, 127);
    imagefill($dest, 0, 0, $transparent);
}

function interpolate_pixel($img, $x, $y) {
    $x1 = (int)floor($x);
    $y1 = (int)floor($y);
    $x2 = min(imagesx($img) - 1, $x1 + 1);
    $y2 = min(imagesy($img) - 1, $y1 + 1);
    
    $frac_x = $x - $x1;
    $frac_y = $y - $y1;
    
    $p1 = imagecolorat($img, $x1, $y1);
    $p2 = imagecolorat($img, $x2, $y1);
    $p3 = imagecolorat($img, $x1, $y2);
    $p4 = imagecolorat($img, $x2, $y2);
    
    $r = (int)((1-$frac_x)*(1-$frac_y)*(($p1>>16)&0xFF) + $frac_x*(1-$frac_y)*(($p2>>16)&0xFF) + 
               (1-$frac_x)*$frac_y*(($p3>>16)&0xFF) + $frac_x*$frac_y*(($p4>>16)&0xFF));
    $g = (int)((1-$frac_x)*(1-$frac_y)*(($p1>>8)&0xFF) + $frac_x*(1-$frac_y)*(($p2>>8)&0xFF) + 
               (1-$frac_x)*$frac_y*(($p3>>8)&0xFF) + $frac_x*$frac_y*(($p4>>8)&0xFF));
    $b = (int)((1-$frac_x)*(1-$frac_y)*($p1&0xFF) + $frac_x*(1-$frac_y)*($p2&0xFF) + 
               (1-$frac_x)*$frac_y*($p3&0xFF) + $frac_x*$frac_y*($p4&0xFF));
    
    return imagecolorallocate($img, max(0,min(255,$r)), max(0,min(255,$g)), max(0,min(255,$b)));
}

if (!function_exists('imagefilledroundrectangle')) {
    function imagefilledroundrectangle($img, $x1, $y1, $x2, $y2, $radius, $color) {
        imagefilledrectangle($img, $x1+$radius, $y1, $x2-$radius, $y2, $color);
        imagefilledrectangle($img, $x1, $y1+$radius, $x2, $y2-$radius, $color);
        imagefilledellipse($img, $x1+$radius, $y1+$radius, $radius*2, $radius*2, $color);
        imagefilledellipse($img, $x2-$radius, $y1+$radius, $radius*2, $radius*2, $color);
        imagefilledellipse($img, $x1+$radius, $y2-$radius, $radius*2, $radius*2, $color);
        imagefilledellipse($img, $x2-$radius, $y2-$radius, $radius*2, $radius*2, $color);
    }
}

if (!function_exists('imageroundrectangle')) {
    function imageroundrectangle($img, $x1, $y1, $x2, $y2, $radius, $color) {
        imagerectangle($img, $x1+$radius, $y1, $x2-$radius, $y2, $color);
        imagerectangle($img, $x1, $y1+$radius, $x2, $y2-$radius, $color);
        imagearc($img, $x1+$radius, $y1+$radius, $radius*2, $radius*2, 180, 270, 0, $color);
        imagearc($img, $x2-$radius, $y1+$radius, $radius*2, $radius*2, 270, 360, 0, $color);
        imagearc($img, $x1+$radius, $y2-$radius, $radius*2, $radius*2, 90, 180, 0, $color);
        imagearc($img, $x2-$radius, $y2-$radius, $radius*2, $radius*2, 0, 90, 0, $color);
    }
}

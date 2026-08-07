<?php
/**
 * ImageTools Pro - Configuration File
 * Professional Image Processing Suite (2010 Era Design)
 */

// Site Configuration
define('SITE_NAME', 'ImageTools Pro');
define('SITE_VERSION', '1.0.0');
define('SITE_YEAR', '2010');

// Path Configuration
define('BASE_PATH', dirname(__DIR__));
define('TOOLS_PATH', BASE_PATH . '/tools/');
define('UPLOAD_PATH', BASE_PATH . '/uploads/');
define('OUTPUT_PATH', BASE_PATH . '/output/');

// URL Configuration
$base_url = (!empty($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'];
$base_url .= str_replace(basename($_SERVER['SCRIPT_NAME']), '', $_SERVER['SCRIPT_NAME']);
define('BASE_URL', rtrim($base_url, '/'));

// Create necessary directories
if (!file_exists(UPLOAD_PATH)) {
    mkdir(UPLOAD_PATH, 0755, true);
}
if (!file_exists(OUTPUT_PATH)) {
    mkdir(OUTPUT_PATH, 0755, true);
}

// Tool Categories
$categories = [
    'basic' => 'Basic Operations',
    'adjust' => 'Adjustments',
    'filter' => 'Filters & Effects',
    'transform' => 'Transformations',
    'draw' => 'Drawing & Text',
    'format' => 'Format Conversion',
    'optimize' => 'Optimization',
    'special' => 'Special Effects'
];

// All 50 Image Tools
$tools = [
    // Basic Operations (1-8)
    ['id' => 'resize', 'name' => 'Image Resizer', 'category' => 'basic', 'icon' => 'resize.svg', 'desc' => 'Resize images to exact dimensions'],
    ['id' => 'crop', 'name' => 'Image Cropper', 'category' => 'basic', 'icon' => 'crop.svg', 'desc' => 'Crop images to custom areas'],
    ['id' => 'rotate', 'name' => 'Image Rotator', 'category' => 'basic', 'icon' => 'rotate.svg', 'desc' => 'Rotate images by any angle'],
    ['id' => 'flip', 'name' => 'Image Flipper', 'category' => 'basic', 'icon' => 'flip.svg', 'desc' => 'Flip images horizontally or vertically'],
    ['id' => 'scale', 'name' => 'Image Scaler', 'category' => 'basic', 'icon' => 'scale.svg', 'desc' => 'Scale images by percentage'],
    ['id' => 'trim', 'name' => 'Image Trimmer', 'category' => 'basic', 'icon' => 'trim.svg', 'desc' => 'Remove empty borders from images'],
    ['id' => 'split', 'name' => 'Image Splitter', 'category' => 'basic', 'icon' => 'split.svg', 'desc' => 'Split image into multiple parts'],
    ['id' => 'merge', 'name' => 'Image Merger', 'category' => 'basic', 'icon' => 'merge.svg', 'desc' => 'Merge multiple images together'],
    
    // Adjustments (9-16)
    ['id' => 'brightness', 'name' => 'Brightness Adjust', 'category' => 'adjust', 'icon' => 'brightness.svg', 'desc' => 'Adjust image brightness levels'],
    ['id' => 'contrast', 'name' => 'Contrast Adjust', 'category' => 'adjust', 'icon' => 'contrast.svg', 'desc' => 'Modify image contrast'],
    ['id' => 'saturation', 'name' => 'Saturation Tool', 'category' => 'adjust', 'icon' => 'saturation.svg', 'desc' => 'Change color saturation'],
    ['id' => 'hue', 'name' => 'Hue Rotator', 'category' => 'adjust', 'icon' => 'hue.svg', 'desc' => 'Rotate hue values'],
    ['id' => 'gamma', 'name' => 'Gamma Correction', 'category' => 'adjust', 'icon' => 'gamma.svg', 'desc' => 'Apply gamma correction'],
    ['id' => 'levels', 'name' => 'Levels Adjust', 'category' => 'adjust', 'icon' => 'levels.svg', 'desc' => 'Fine-tune image levels'],
    ['id' => 'curves', 'name' => 'Curves Adjust', 'category' => 'adjust', 'icon' => 'curves.svg', 'desc' => 'Adjust tonal curves'],
    ['id' => 'exposure', 'name' => 'Exposure Fix', 'category' => 'adjust', 'icon' => 'exposure.svg', 'desc' => 'Correct exposure issues'],
    
    // Filters & Effects (17-24)
    ['id' => 'grayscale', 'name' => 'Grayscale', 'category' => 'filter', 'icon' => 'grayscale.svg', 'desc' => 'Convert to black and white'],
    ['id' => 'sepia', 'name' => 'Sepia Tone', 'category' => 'filter', 'icon' => 'sepia.svg', 'desc' => 'Apply vintage sepia effect'],
    ['id' => 'blur', 'name' => 'Gaussian Blur', 'category' => 'filter', 'icon' => 'blur.svg', 'desc' => 'Apply blur effect'],
    ['id' => 'sharpen', 'name' => 'Sharpen', 'category' => 'filter', 'icon' => 'sharpen.svg', 'desc' => 'Enhance image sharpness'],
    ['id' => 'edge', 'name' => 'Edge Detect', 'category' => 'filter', 'icon' => 'edge.svg', 'desc' => 'Detect edges in image'],
    ['id' => 'emboss', 'name' => 'Emboss Effect', 'category' => 'filter', 'icon' => 'emboss.svg', 'desc' => 'Create embossed look'],
    ['id' => 'pixelate', 'name' => 'Pixelate', 'category' => 'filter', 'icon' => 'pixelate.svg', 'desc' => 'Create pixelated effect'],
    ['id' => 'noise', 'name' => 'Noise Reduction', 'category' => 'filter', 'icon' => 'noise.svg', 'desc' => 'Reduce image noise'],
    
    // Transformations (25-32)
    ['id' => 'perspective', 'name' => 'Perspective Fix', 'category' => 'transform', 'icon' => 'perspective.svg', 'desc' => 'Correct perspective distortion'],
    ['id' => 'lens', 'name' => 'Lens Correction', 'category' => 'transform', 'icon' => 'lens.svg', 'desc' => 'Fix lens distortion'],
    ['id' => 'warp', 'name' => 'Warp Transform', 'category' => 'transform', 'icon' => 'warp.svg', 'desc' => 'Apply warp transformations'],
    ['id' => 'liquid', 'name' => 'Liquify', 'category' => 'transform', 'icon' => 'liquid.svg', 'desc' => 'Create liquid distortions'],
    ['id' => 'mosaic', 'name' => 'Mosaic', 'category' => 'transform', 'icon' => 'mosaic.svg', 'desc' => 'Create mosaic pattern'],
    ['id' => 'kaleidoscope', 'name' => 'Kaleidoscope', 'category' => 'transform', 'icon' => 'kaleidoscope.svg', 'desc' => 'Apply kaleidoscope effect'],
    ['id' => 'mirror', 'name' => 'Mirror Effect', 'category' => 'transform', 'icon' => 'mirror.svg', 'desc' => 'Create mirror reflections'],
    ['id' => 'tilt', 'name' => 'Tilt Shift', 'category' => 'transform', 'icon' => 'tilt.svg', 'desc' => 'Apply tilt-shift effect'],
    
    // Drawing & Text (33-40)
    ['id' => 'text', 'name' => 'Add Text', 'category' => 'draw', 'icon' => 'text.svg', 'desc' => 'Overlay text on images'],
    ['id' => 'watermark', 'name' => 'Watermark', 'category' => 'draw', 'icon' => 'watermark.svg', 'desc' => 'Add watermarks to protect'],
    ['id' => 'border', 'name' => 'Add Border', 'category' => 'draw', 'icon' => 'border.svg', 'desc' => 'Add custom borders'],
    ['id' => 'frame', 'name' => 'Photo Frame', 'category' => 'draw', 'icon' => 'frame.svg', 'desc' => 'Apply decorative frames'],
    ['id' => 'shape', 'name' => 'Draw Shapes', 'category' => 'draw', 'icon' => 'shape.svg', 'desc' => 'Draw geometric shapes'],
    ['id' => 'stamp', 'name' => 'Rubber Stamp', 'category' => 'draw', 'icon' => 'stamp.svg', 'desc' => 'Apply stamp overlays'],
    ['id' => 'annotate', 'name' => 'Annotate', 'category' => 'draw', 'icon' => 'annotate.svg', 'desc' => 'Add annotations'],
    ['id' => 'redact', 'name' => 'Redact', 'category' => 'draw', 'icon' => 'redact.svg', 'desc' => 'Blur sensitive areas'],
    
    // Format Conversion (41-46)
    ['id' => 'jpg2png', 'name' => 'JPG to PNG', 'category' => 'format', 'icon' => 'convert.svg', 'desc' => 'Convert JPG to PNG'],
    ['id' => 'png2jpg', 'name' => 'PNG to JPG', 'category' => 'format', 'icon' => 'convert.svg', 'desc' => 'Convert PNG to JPG'],
    ['id' => 'webp', 'name' => 'Convert to WebP', 'category' => 'format', 'icon' => 'convert.svg', 'desc' => 'Convert to WebP format'],
    ['id' => 'gif', 'name' => 'Convert to GIF', 'category' => 'format', 'icon' => 'convert.svg', 'desc' => 'Convert to animated GIF'],
    ['id' => 'ico', 'name' => 'ICO Generator', 'category' => 'format', 'icon' => 'convert.svg', 'desc' => 'Create favicon icons'],
    ['id' => 'svg', 'name' => 'Rasterize SVG', 'category' => 'format', 'icon' => 'convert.svg', 'desc' => 'Convert SVG to raster'],
    
    // Optimization (47-50)
    ['id' => 'compress', 'name' => 'Compress', 'category' => 'optimize', 'icon' => 'compress.svg', 'desc' => 'Reduce file size'],
    ['id' => 'strip', 'name' => 'Strip Metadata', 'category' => 'optimize', 'icon' => 'strip.svg', 'desc' => 'Remove EXIF data'],
    ['id' => 'thumbnail', 'name' => 'Thumbnail Maker', 'category' => 'optimize', 'icon' => 'thumb.svg', 'desc' => 'Generate thumbnails'],
    ['id' => 'sprite', 'name' => 'Sprite Sheet', 'category' => 'optimize', 'icon' => 'sprite.svg', 'desc' => 'Create sprite sheets']
];

/**
 * Get tool by ID
 */
function get_tool($id) {
    global $tools;
    foreach ($tools as $tool) {
        if ($tool['id'] === $id) {
            return $tool;
        }
    }
    return null;
}

/**
 * Get tools by category
 */
function get_tools_by_category($category) {
    global $tools;
    return array_filter($tools, function($tool) use ($category) {
        return $tool['category'] === $category;
    });
}

/**
 * Generate unique filename
 */
function generate_filename($extension = 'jpg') {
    return uniqid('img_', true) . '.' . strtolower($extension);
}

/**
 * Validate image file
 */
function validate_image($file) {
    $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp', 'image/bmp'];
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    
    return in_array($mime, $allowed_types);
}

/**
 * Clean temporary files older than 1 hour
 */
function cleanup_temp_files() {
    $paths = [UPLOAD_PATH, OUTPUT_PATH];
    $max_age = 3600; // 1 hour
    
    foreach ($paths as $path) {
        if (is_dir($path)) {
            $files = glob($path . '/*');
            foreach ($files as $file) {
                if (is_file($file) && (time() - filemtime($file) > $max_age)) {
                    unlink($file);
                }
            }
        }
    }
}

// Run cleanup on initialization
cleanup_temp_files();

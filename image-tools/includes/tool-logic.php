<?php
/**
 * Tool Logic Handler
 * Maps tool IDs to their configurations and handles initial load logic
 */

if (!defined('APP_ROOT')) {
    die('Direct access not permitted');
}

// Get tool ID from URL
$tool_id = isset($_GET['id']) ? trim($_GET['id']) : '';
$tool_config = null;
$tool_found = false;

// Find tool in configuration
foreach ($tools_config as $config) {
    if ($config['id'] === $tool_id) {
        $tool_config = $config;
        $tool_found = true;
        break;
    }
}

if (!$tool_found) {
    header("HTTP/1.0 404 Not Found");
    include 'includes/header.php';
    echo '<div class="container" style="padding: 50px 0;">';
    echo '<h2>Tool Not Found</h2>';
    echo '<p>The requested image tool does not exist or has been removed.</p>';
    echo '<a href="index.php" class="btn-primary">Back to Home</a>';
    echo '</div>';
    include 'includes/footer.php';
    exit;
}

// Handle initial form submission (Non-AJAX fallback for robustness)
$initial_error = '';
$initial_result = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_GET['ajax'])) {
    // This is a fallback direct POST handler if JS fails
    // In normal operation, JS handles this, but this ensures reliability
    include 'process.php'; 
    // process.php will handle the output and exit
    exit;
}

// Prepare page variables
$page_title = $tool_config['name'] . ' - ImageTools Pro';
$page_description = $tool_config['description'];

include 'includes/header.php';
?>

<div class="container tool-container">
    <div class="breadcrumb">
        <a href="index.php">Home</a> &raquo; 
        <a href="tools.php">Tools</a> &raquo; 
        <span><?php echo htmlspecialchars($tool_config['name']); ?></span>
    </div>

    <div class="tool-header">
        <h1><?php echo htmlspecialchars($tool_config['name']); ?></h1>
        <p class="tool-desc"><?php echo htmlspecialchars($tool_config['description']); ?></p>
    </div>

    <div class="tool-workspace">
        <!-- Upload Section -->
        <div class="upload-section" id="drop-zone">
            <div class="upload-icon">
                <svg width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="#3498db" stroke-width="2">
                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                    <polyline points="17 8 12 3 7 8"></polyline>
                    <line x1="12" y1="3" x2="12" y2="15"></line>
                </svg>
            </div>
            <h3>Upload Image</h3>
            <p>Drag & drop or click to browse</p>
            <input type="file" id="image-input" accept="image/*" style="display:none;">
            <button class="btn-primary" onclick="document.getElementById('image-input').click()">Select Image</button>
            <p class="upload-hint">Supports: JPG, PNG, GIF, WebP, BMP (Max 10MB)</p>
        </div>

        <!-- Editor Section (Hidden initially) -->
        <div class="editor-section" id="editor-section" style="display:none;">
            <div class="preview-area">
                <div class="image-wrapper">
                    <img id="source-image" src="" alt="Source Image">
                </div>
            </div>

            <div class="controls-area">
                <form id="tool-form" enctype="multipart/form-data">
                    <input type="hidden" name="tool_id" value="<?php echo $tool_config['id']; ?>">
                    <input type="hidden" name="action" value="process">
                    
                    <!-- Dynamic Controls based on tool type -->
                    <div id="dynamic-controls">
                        <!-- Controls injected via JS based on tool requirements -->
                    </div>

                    <div class="form-actions">
                        <button type="button" class="btn-secondary" id="reset-btn">Reset</button>
                        <button type="submit" class="btn-primary" id="process-btn">
                            <span class="btn-text">Process Image</span>
                            <span class="btn-loader" style="display:none;">Processing...</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Result Section (Hidden initially) -->
        <div class="result-section" id="result-section" style="display:none;">
            <div class="result-header">
                <h3>Processing Complete!</h3>
                <button class="btn-secondary" id="new-task-btn">Start New Task</button>
            </div>
            
            <div class="result-comparison">
                <div class="result-item">
                    <h4>Original</h4>
                    <img id="result-original" src="" alt="Original">
                </div>
                <div class="result-item">
                    <h4>Processed</h4>
                    <img id="result-processed" src="" alt="Processed">
                    <a id="download-link" href="#" class="btn-primary download-btn" download>Download Image</a>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Pass config to JS
window.toolConfig = {
    id: '<?php echo $tool_config['id']; ?>',
    name: '<?php echo $tool_config['name']; ?>',
    category: '<?php echo $tool_config['category']; ?>'
};
</script>
<script src="assets/js/main.js"></script>

<?php include 'includes/footer.php'; ?>

<?php
/**
 * ImageTools Pro - Main Tool Interface
 * Professional 2010 Era Design
 */

require_once 'includes/config.php';

// Get tool ID
$tool_id = isset($_GET['id']) ? $_GET['id'] : '';
$tool = get_tool($tool_id);

if (!$tool) {
    header('Location: index.php');
    exit;
}

$page_title = $tool['name'];
$current_category = $tool['category'];
require_once 'includes/header.php';
?>

<div class="content-header">
    <h2>
        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
            <rect x="3" y="3" width="18" height="18" rx="2" stroke="#3498db" stroke-width="2"/>
            <circle cx="8.5" cy="8.5" r="1.5" fill="#3498db"/>
            <path d="M21 15L16 10L5 21" stroke="#27ae60" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
        <?php echo htmlspecialchars($tool['name']); ?>
    </h2>
</div>

<div class="content-body">
    <div style="margin-bottom: 20px;">
        <a href="<?php echo BASE_URL; ?>/tools.php?cat=<?php echo $tool['category']; ?>" class="btn btn-secondary" style="font-size: 12px; padding: 6px 12px;">&larr; Back to <?php echo $categories[$tool['category']]; ?></a>
    </div>

    <div class="upload-area" id="uploadArea" onclick="document.getElementById('fileInput').click()">
        <svg class="upload-icon" viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg">
            <rect x="8" y="16" width="48" height="32" rx="4" stroke="#3498db" stroke-width="2" stroke-dasharray="4 4"/>
            <path d="M32 28V40" stroke="#3498db" stroke-width="2" stroke-linecap="round"/>
            <path d="M26 34L32 28L38 34" stroke="#3498db" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
        <p><strong>Click to upload</strong> or drag and drop an image here</p>
        <p style="font-size: 12px; margin-top: 8px;">Supported formats: JPG, PNG, GIF, WebP, BMP</p>
    </div>

    <input type="file" id="fileInput" accept="image/*" style="display: none;" onchange="handleFileSelect(this)" />

    <div id="toolInterface" class="tool-interface" style="display: none;">
        <div class="preview-container">
            <div class="preview-box">
                <h4>Original Image</h4>
                <img id="originalPreview" src="" alt="Original" />
                <div id="originalInfo" style="margin-top: 10px; font-size: 12px; color: #7f8c8d;"></div>
            </div>
            <div class="preview-box">
                <h4>Processed Image</h4>
                <img id="processedPreview" src="" alt="Processed" style="display: none;" />
                <div id="processedInfo" style="margin-top: 10px; font-size: 12px; color: #7f8c8d;"></div>
            </div>
        </div>

        <form id="toolForm" enctype="multipart/form-data" style="margin-top: 20px;">
            <input type="hidden" name="tool" value="<?php echo $tool_id; ?>" />
            <input type="hidden" name="action" value="process" />
            
            <div id="toolOptions" class="tool-options">
                <!-- Tool-specific options will be injected here -->
            </div>

            <div class="btn-group">
                <button type="submit" class="btn btn-success">
                    <svg width="16" height="16" viewBox="0 0 16 16" fill="none" style="vertical-align: middle; margin-right: 5px;" xmlns="http://www.w3.org/2000/svg">
                        <path d="M14 4L6 12L2 8" stroke="white" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                    Process Image
                </button>
                <button type="button" class="btn btn-secondary" onclick="resetTool()">Reset</button>
            </div>
        </form>

        <div id="resultArea" style="display: none; margin-top: 20px;">
            <div class="status-message status-success">
                <strong>Success!</strong> Image processed successfully.
            </div>
            <div class="btn-group">
                <a id="downloadBtn" href="#" class="btn btn-success">Download Result</a>
                <button type="button" class="btn" onclick="processAnother()">Process Another Image</button>
            </div>
        </div>
    </div>

    <div id="loadingIndicator" style="display: none; text-align: center; padding: 40px;">
        <div class="loading" style="width: 40px; height: 40px; border-width: 4px; margin: 0 auto 15px;"></div>
        <p style="color: #555; font-size: 14px;">Processing image... Please wait.</p>
    </div>
</div>

<script type="text/javascript">
var currentTool = '<?php echo $tool_id; ?>';
var baseURL = '<?php echo BASE_URL; ?>';

// Tool-specific options configuration
var toolOptions = {
    'resize': [
        {type: 'number', name: 'width', label: 'Width (px)', default: 800},
        {type: 'number', name: 'height', label: 'Height (px)', default: 600},
        {type: 'checkbox', name: 'maintain_aspect', label: 'Maintain Aspect Ratio', checked: true}
    ],
    'crop': [
        {type: 'select', name: 'aspect', label: 'Aspect Ratio', options: [['free', 'Free Form'], ['1:1', 'Square (1:1)'], ['4:3', 'Standard (4:3)'], ['16:9', 'Widescreen (16:9)']]},
        {type: 'number', name: 'x', label: 'X Position', default: 0},
        {type: 'number', name: 'y', label: 'Y Position', default: 0},
        {type: 'number', name: 'w', label: 'Width', default: 200},
        {type: 'number', name: 'h', label: 'Height', default: 200}
    ],
    'rotate': [
        {type: 'range', name: 'angle', label: 'Rotation Angle', min: -180, max: 180, default: 90},
        {type: 'color', name: 'bgcolor', label: 'Background Color', default: '#ffffff'}
    ],
    'flip': [
        {type: 'radio', name: 'direction', label: 'Flip Direction', options: [['horizontal', 'Horizontal'], ['vertical', 'Vertical']]}
    ],
    'scale': [
        {type: 'range', name: 'percent', label: 'Scale Percentage', min: 10, max: 500, default: 50}
    ],
    'brightness': [
        {type: 'range', name: 'value', label: 'Brightness Level', min: -100, max: 100, default: 0}
    ],
    'contrast': [
        {type: 'range', name: 'value', label: 'Contrast Level', min: -100, max: 100, default: 0}
    ],
    'saturation': [
        {type: 'range', name: 'value', label: 'Saturation Level', min: -100, max: 100, default: 0}
    ],
    'hue': [
        {type: 'range', name: 'degrees', label: 'Hue Rotation', min: 0, max: 360, default: 180}
    ],
    'gamma': [
        {type: 'range', name: 'value', label: 'Gamma Value', min: 0.1, max: 5, step: 0.1, default: 1}
    ],
    'blur': [
        {type: 'range', name: 'amount', label: 'Blur Amount', min: 1, max: 50, default: 5}
    ],
    'sharpen': [
        {type: 'range', name: 'amount', label: 'Sharpen Amount', min: 1, max: 100, default: 20}
    ],
    'pixelate': [
        {type: 'range', name: 'size', label: 'Pixel Size', min: 2, max: 50, default: 10}
    ],
    'border': [
        {type: 'number', name: 'width', label: 'Border Width (px)', default: 20},
        {type: 'color', name: 'color', label: 'Border Color', default: '#000000'}
    ],
    'text': [
        {type: 'text', name: 'text', label: 'Text Content', default: 'Your Text Here'},
        {type: 'number', name: 'size', label: 'Font Size', default: 36},
        {type: 'color', name: 'color', label: 'Text Color', default: '#ffffff'},
        {type: 'select', name: 'position', label: 'Position', options: [['topleft', 'Top Left'], ['topright', 'Top Right'], ['bottomleft', 'Bottom Left'], ['bottomright', 'Bottom Right'], ['center', 'Center']]}
    ],
    'watermark': [
        {type: 'text', name: 'text', label: 'Watermark Text', default: '© Your Name'},
        {type: 'range', name: 'opacity', label: 'Opacity', min: 10, max: 100, default: 50},
        {type: 'select', name: 'position', label: 'Position', options: [['topleft', 'Top Left'], ['topright', 'Top Right'], ['bottomleft', 'Bottom Left'], ['bottomright', 'Bottom Right'], ['center', 'Center']]}
    ],
    'compress': [
        {type: 'range', name: 'quality', label: 'Quality', min: 10, max: 100, default: 80}
    ],
    'thumbnail': [
        {type: 'number', name: 'width', label: 'Thumbnail Width', default: 150},
        {type: 'number', name: 'height', label: 'Thumbnail Height', default: 150}
    ]
};

function handleFileSelect(input) {
    var file = input.files[0];
    if (!file) return;
    
    var reader = new FileReader();
    reader.onload = function(e) {
        document.getElementById('originalPreview').src = e.target.result;
        document.getElementById('toolInterface').style.display = 'block';
        document.getElementById('uploadArea').style.display = 'none';
        
        // Generate options for this tool
        generateToolOptions(currentTool);
        
        // Show image info
        var img = new Image();
        img.onload = function() {
            document.getElementById('originalInfo').innerHTML = 
                img.width + ' × ' + img.height + ' px • ' + Math.round(file.size / 1024) + ' KB';
        };
        img.src = e.target.result;
    };
    reader.readAsDataURL(file);
}

function generateToolOptions(toolId) {
    var options = toolOptions[toolId];
    var container = document.getElementById('toolOptions');
    
    if (!options || options.length === 0) {
        container.innerHTML = '<p style="color: #7f8c8d; font-size: 13px; grid-column: span 2;">No additional options for this tool. Click Process to apply default settings.</p>';
        return;
    }
    
    var html = '';
    options.forEach(function(opt) {
        html += '<div class="option-group"><label>' + opt.label + '</label>';
        
        if (opt.type === 'number' || opt.type === 'text') {
            html += '<input type="' + opt.type + '" name="' + opt.name + '" value="' + (opt.default || '') + '" ';
            if (opt.min !== undefined) html += 'min="' + opt.min + '" ';
            if (opt.max !== undefined) html += 'max="' + opt.max + '" ';
            html += '/>';
        } else if (opt.type === 'range') {
            html += '<input type="range" name="' + opt.name + '" value="' + (opt.default || 50) + '" ';
            html += 'min="' + (opt.min || 0) + '" max="' + (opt.max || 100) + '" ';
            if (opt.step) html += 'step="' + opt.step + '" ';
            html += 'oninput="this.nextElementSibling.value = this.value" />';
            html += '<output style="display: block; margin-top: 5px; font-size: 12px; color: #3498db;">' + (opt.default || 50) + '</output>';
        } else if (opt.type === 'color') {
            html += '<input type="color" name="' + opt.name + '" value="' + (opt.default || '#000000') + '" />';
        } else if (opt.type === 'select') {
            html += '<select name="' + opt.name + '">';
            opt.options.forEach(function(item) {
                html += '<option value="' + item[0] + '">' + item[1] + '</option>';
            });
            html += '</select>';
        } else if (opt.type === 'radio') {
            html += '<div class="radio-group">';
            opt.options.forEach(function(item) {
                html += '<label><input type="radio" name="' + opt.name + '" value="' + item[0] + '" /> ' + item[1] + '</label>';
            });
            html += '</div>';
        } else if (opt.type === 'checkbox') {
            html += '<label style="display: flex; align-items: center; gap: 8px;"><input type="checkbox" name="' + opt.name + '" ' + (opt.checked ? 'checked' : '') + ' /> ' + opt.label + '</label>';
        }
        
        html += '</div>';
    });
    
    container.innerHTML = html;
}

document.getElementById('toolForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    var formData = new FormData();
    formData.append('tool', currentTool);
    formData.append('image', document.getElementById('fileInput').files[0]);
    
    var inputs = this.querySelectorAll('input, select');
    inputs.forEach(function(input) {
        if (input.type === 'checkbox') {
            formData.append(input.name, input.checked ? '1' : '0');
        } else if (input.type === 'radio') {
            if (input.checked) formData.append(input.name, input.value);
        } else {
            formData.append(input.name, input.value);
        }
    });
    
    document.getElementById('toolInterface').style.display = 'none';
    document.getElementById('loadingIndicator').style.display = 'block';
    
    fetch(baseURL + '/process.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        document.getElementById('loadingIndicator').style.display = 'none';
        
        if (data.success) {
            document.getElementById('processedPreview').src = data.output_url + '?t=' + Date.now();
            document.getElementById('processedPreview').style.display = 'block';
            document.getElementById('downloadBtn').href = data.output_url;
            document.getElementById('resultArea').style.display = 'block';
        } else {
            alert('Error: ' + (data.error || 'Unknown error occurred'));
            resetTool();
        }
    })
    .catch(err => {
        document.getElementById('loadingIndicator').style.display = 'none';
        alert('Error processing image: ' + err.message);
        resetTool();
    });
});

function resetTool() {
    document.getElementById('toolForm').reset();
    document.getElementById('resultArea').style.display = 'none';
    document.getElementById('processedPreview').style.display = 'none';
    document.getElementById('toolInterface').style.display = 'block';
    document.getElementById('uploadArea').style.display = 'block';
    document.getElementById('fileInput').value = '';
}

function processAnother() {
    resetTool();
}
</script>

<?php require_once 'includes/footer.php'; ?>

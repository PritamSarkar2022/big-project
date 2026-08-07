<?php
$page_title = 'About';
require_once 'includes/header.php';
?>
<div class="content-header">
    <h2>About ImageTools Pro</h2>
</div>
<div class="content-body">
    <div style="background: #f8f9fa; border: 1px solid #d0d0d0; border-radius: 5px; padding: 20px;">
        <p style="font-size: 14px; color: #555; line-height: 1.6; margin-bottom: 15px;">
            ImageTools Pro is a professional-grade image processing suite built with PHP and the GD library. 
            Designed in the classic web development tradition of 2010, this tool prioritizes functionality, 
            reliability, and clean design over flashy aesthetics.
        </p>
        <p style="font-size: 14px; color: #555; line-height: 1.6; margin-bottom: 15px;">
            All image processing happens server-side using pure PHP, ensuring maximum compatibility 
            across all browsers and devices. No JavaScript frameworks, no external dependencies - just 
            solid, reliable code that gets the job done.
        </p>
        <h3 style="font-size: 16px; font-weight: bold; color: #2c3e50; margin: 20px 0 10px;">Features</h3>
        <ul style="font-size: 13px; color: #555; line-height: 1.8; margin-left: 20px;">
            <li>50+ professional image processing tools</li>
            <li>Server-side processing with PHP GD library</li>
            <li>Support for JPG, PNG, GIF, WebP, and BMP formats</li>
            <li>Automatic file cleanup for privacy</li>
            <li>No client-side dependencies</li>
            <li>Clean, professional 2010-era design</li>
        </ul>
        <h3 style="font-size: 16px; font-weight: bold; color: #2c3e50; margin: 20px 0 10px;">Technical Details</h3>
        <ul style="font-size: 13px; color: #555; line-height: 1.8; margin-left: 20px;">
            <li>Built with PHP <?php echo phpversion(); ?></li>
            <li>Uses GD Library for image manipulation</li>
            <li>XHTML 1.0 Transitional compliant</li>
            <li>CSS3 with progressive enhancement</li>
            <li>Vanilla JavaScript (no frameworks)</li>
        </ul>
    </div>
</div>
<?php require_once 'includes/footer.php'; ?>

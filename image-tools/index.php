<?php
/**
 * ImageTools Pro - Main Index Page
 * Professional 2010 Era Design
 */

$page_title = 'Home';
require_once 'includes/header.php';
?>

<div class="content-header">
    <h2>
        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
            <path d="M3 9L12 2L21 9V20C21 20.5304 20.7893 21.0391 20.4142 21.4142C20.0391 21.7893 19.5304 22 19 22H5C4.46957 22 3.96086 21.7893 3.58579 21.4142C3.21071 21.0391 3 20.5304 3 20V9Z" stroke="#3498db" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
            <path d="M9 22V12H15V22" stroke="#3498db" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
        Welcome to ImageTools Pro
    </h2>
</div>

<div class="content-body">
    <div style="background: #f8f9fa; border: 1px solid #d0d0d0; border-radius: 5px; padding: 20px; margin-bottom: 20px;">
        <p style="font-size: 14px; color: #555; line-height: 1.6;">
            ImageTools Pro is a professional suite of image processing tools designed for developers and designers. 
            All processing is done on the server using PHP with GD library for maximum compatibility and security.
        </p>
    </div>

    <h3 style="font-size: 16px; font-weight: bold; color: #2c3e50; margin-bottom: 15px; padding-bottom: 10px; border-bottom: 2px solid #3498db;">Featured Tools</h3>
    
    <div class="tools-grid">
        <?php
        $featured = ['resize', 'crop', 'compress', 'grayscale', 'watermark', 'rotate'];
        foreach ($tools as $tool):
            if (in_array($tool['id'], $featured)):
        ?>
        <a href="<?php echo BASE_URL; ?>/tool.php?id=<?php echo $tool['id']; ?>" class="tool-card">
            <div class="tool-icon">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <rect x="3" y="3" width="18" height="18" rx="2" stroke="#7f8c8d" stroke-width="2"/>
                    <circle cx="8.5" cy="8.5" r="1.5" fill="#7f8c8d"/>
                    <path d="M21 15L16 10L5 21" stroke="#3498db" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </div>
            <h3><?php echo htmlspecialchars($tool['name']); ?></h3>
            <p><?php echo htmlspecialchars($tool['desc']); ?></p>
        </a>
        <?php endif; endforeach; ?>
    </div>

    <h3 style="font-size: 16px; font-weight: bold; color: #2c3e50; margin: 25px 0 15px; padding-bottom: 10px; border-bottom: 2px solid #3498db;">All Categories</h3>
    
    <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 15px;">
        <?php foreach ($categories as $key => $name): 
            $count = count(get_tools_by_category($key));
        ?>
        <a href="<?php echo BASE_URL; ?>/category.php?cat=<?php echo $key; ?>" style="display: block; background: #fff; border: 1px solid #d0d0d0; border-radius: 5px; padding: 15px; text-decoration: none; color: #333; transition: all 0.2s;">
            <div style="display: flex; align-items: center; gap: 12px;">
                <div style="width: 40px; height: 40px; background: linear-gradient(135deg, #3498db, #2980b9); border-radius: 6px; display: flex; align-items: center; justify-content: center;">
                    <svg width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <rect x="3" y="3" width="14" height="14" rx="2" stroke="white" stroke-width="2"/>
                    </svg>
                </div>
                <div>
                    <div style="font-size: 14px; font-weight: bold; color: #2c3e50;"><?php echo $name; ?></div>
                    <div style="font-size: 12px; color: #7f8c8d;"><?php echo $count; ?> tools available</div>
                </div>
            </div>
        </a>
        <?php endforeach; ?>
    </div>

    <div style="margin-top: 25px; padding: 15px; background: #d1ecf1; border: 1px solid #bee5eb; border-radius: 4px;">
        <p style="font-size: 13px; color: #0c5460; margin: 0;">
            <strong>Note:</strong> All uploaded files are automatically deleted after 1 hour for your privacy and security.
        </p>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>

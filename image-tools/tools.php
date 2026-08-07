<?php
/**
 * ImageTools Pro - Tools Listing Page
 */

$page_title = 'All Tools';
require_once 'includes/header.php';

// Get category filter
$category_filter = isset($_GET['cat']) ? $_GET['cat'] : '';
if ($category_filter && !array_key_exists($category_filter, $categories)) {
    $category_filter = '';
}

$filtered_tools = $category_filter ? get_tools_by_category($category_filter) : $tools;
?>

<div class="content-header">
    <h2>
        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
            <rect x="3" y="3" width="7" height="7" rx="1" stroke="#3498db" stroke-width="2"/>
            <rect x="14" y="3" width="7" height="7" rx="1" stroke="#3498db" stroke-width="2"/>
            <rect x="3" y="14" width="7" height="7" rx="1" stroke="#3498db" stroke-width="2"/>
            <rect x="14" y="14" width="7" height="7" rx="1" stroke="#3498db" stroke-width="2"/>
        </svg>
        <?php echo $category_filter ? $categories[$category_filter] : 'All Tools'; ?>
    </h2>
</div>

<div class="content-body">
    <?php if ($category_filter): ?>
    <div style="margin-bottom: 15px;">
        <a href="<?php echo BASE_URL; ?>/tools.php" class="btn btn-secondary" style="font-size: 12px; padding: 6px 12px;">&larr; Back to All Tools</a>
    </div>
    <?php endif; ?>

    <div class="tools-grid">
        <?php foreach ($filtered_tools as $tool): ?>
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
        <?php endforeach; ?>
    </div>

    <div style="margin-top: 25px; padding: 15px; background: #f8f9fa; border: 1px solid #d0d0d0; border-radius: 4px;">
        <p style="font-size: 13px; color: #555; margin: 0;">
            Showing <?php echo count($filtered_tools); ?> of <?php echo count($tools); ?> total tools
            <?php if ($category_filter): ?> in <strong><?php echo $categories[$category_filter]; ?></strong><?php endif; ?>
        </p>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>

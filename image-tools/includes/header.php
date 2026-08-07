<?php
/**
 * ImageTools Pro - Header Template
 * Professional 2010 Era Design
 */

require_once __DIR__ . '/config.php';
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="en" lang="en">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title><?php echo isset($page_title) ? $page_title . ' - ' : ''; ?><?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" type="text/css" href="<?php echo BASE_URL; ?>/assets/css/style.css" />
    <script type="text/javascript" src="<?php echo BASE_URL; ?>/assets/js/main.js"></script>
</head>
<body>
    <div class="header">
        <div class="header-content">
            <div class="logo">
                <div class="logo-icon">
                    <svg width="32" height="32" viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <rect x="4" y="6" width="24" height="20" rx="2" fill="white" fill-opacity="0.3"/>
                        <circle cx="12" cy="14" r="3" fill="white" fill-opacity="0.8"/>
                        <path d="M20 18L24 22L28 16" stroke="white" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </div>
                <h1>Image<span>Tools</span> Pro</h1>
            </div>
            <div class="nav">
                <a href="<?php echo BASE_URL; ?>/index.php">Home</a>
                <a href="<?php echo BASE_URL; ?>/tools.php">All Tools</a>
                <a href="<?php echo BASE_URL; ?>/about.php">About</a>
            </div>
        </div>
    </div>
    
    <div class="container">
        <div class="sidebar">
            <div class="sidebar-header">Tool Categories</div>
            <ul class="sidebar-menu">
                <?php foreach ($categories as $key => $name): ?>
                <li>
                    <a href="<?php echo BASE_URL; ?>/category.php?cat=<?php echo $key; ?>" class="<?php echo (isset($current_category) && $current_category === $key) ? 'active' : ''; ?>">
                        <svg class="menu-icon" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <rect x="2" y="2" width="12" height="12" rx="2" stroke="currentColor" stroke-width="1.5"/>
                        </svg>
                        <?php echo $name; ?>
                    </a>
                </li>
                <?php endforeach; ?>
            </ul>
        </div>
        
        <div class="main-content">

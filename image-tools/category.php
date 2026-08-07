<?php
/**
 * ImageTools Pro - Category Page (redirect to tools.php with filter)
 */
if (isset($_GET['cat'])) {
    header('Location: tools.php?cat=' . urlencode($_GET['cat']));
} else {
    header('Location: tools.php');
}
exit;

<?php
$page_title = 'Contact';
require_once 'includes/header.php';
?>
<div class="content-header">
    <h2>Contact Us</h2>
</div>
<div class="content-body">
    <div style="background: #f8f9fa; border: 1px solid #d0d0d0; border-radius: 5px; padding: 20px;">
        <p style="font-size: 14px; color: #555; line-height: 1.6; margin-bottom: 15px;">
            Have questions or suggestions? We'd love to hear from you.
        </p>
        <form style="max-width: 500px;">
            <div class="option-group" style="margin-bottom: 15px;">
                <label>Name</label>
                <input type="text" name="name" style="width: 100%; padding: 8px 10px; border: 1px solid #ccc; border-radius: 3px;" />
            </div>
            <div class="option-group" style="margin-bottom: 15px;">
                <label>Email</label>
                <input type="text" name="email" style="width: 100%; padding: 8px 10px; border: 1px solid #ccc; border-radius: 3px;" />
            </div>
            <div class="option-group" style="margin-bottom: 15px;">
                <label>Message</label>
                <textarea name="message" style="width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 3px; min-height: 150px;"></textarea>
            </div>
            <button type="button" class="btn">Send Message</button>
        </form>
    </div>
</div>
<?php require_once 'includes/footer.php'; ?>

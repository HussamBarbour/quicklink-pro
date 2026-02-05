<?php
/**
 * Plugin Name: QuickLink Pro
 * Plugin URI:  https://github.com/hossambarbour/quicklink-pro
 * Description: A lightweight, professional tool to copy plain shortlinks for posts, pages, and products with one click.
 * Version:     1.3.0
 * Author:      Hussam Barbour
 * Text Domain: quicklink-pro
 * License:     GPL2
 */

if (!defined('ABSPATH')) exit;

function show_plain_shortlink_in_editor($post)
{
	if ($post->post_type !== 'post' && $post->post_type !== 'product') return;

	$shortlink = home_url('?p=' . $post->ID);
?>
<div
    style="margin: 15px 0;padding: 10px;background: #f9f9f9;border-left: 4px solid #0073aa;display: flex;align-items: center;gap: 10px;">
    <strong>الرابط المختصر:</strong>
    <input type="text" id="plain-shortlink" value="<?php echo esc_attr($shortlink); ?>" readonly
        style="width: 60%; max-width: 400px;" />
    <button type="button" class="button" onclick="copyShortlink()">نسخ</button>
    <span id="copy-confirmation" style="color: green; display: none;">تم النسخ!</span>
</div>
<script>
function copyShortlink() {
    var copyText = document.getElementById("plain-shortlink");
    copyText.select();
    copyText.setSelectionRange(0, 99999); // For mobile
    document.execCommand("copy");

    var confirmMsg = document.getElementById("copy-confirmation");
    confirmMsg.style.display = 'inline';
    setTimeout(() => confirmMsg.style.display = 'none', 2000);
}
</script>
<?php
}
add_action('edit_form_after_title', 'show_plain_shortlink_in_editor');
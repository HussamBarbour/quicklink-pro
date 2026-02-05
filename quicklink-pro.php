<?php
/**
 * Plugin Name: QuickLink Pro
 * Plugin URI:  https://github.com/HussamBarbour/quicklink-pro
 * Description: An advanced tool to display, copy shortlinks, and generate QR codes for posts, pages, and products.
 * Version:     1.0.0
 * Author:      Hussam Barbour
 * Text Domain: quicklink-pro
 * License:     GPL2
 */

if (!defined('ABSPATH')) exit;

class QuickLink_Pro {

    public function __construct() {
        add_action('admin_init', [$this, 'init']);
        // دعم محرر بلوك (Gutenberg) عبر Sidebar مخصص
        add_action('enqueue_block_editor_assets', [$this, 'enqueue_gutenberg_assets']);
    }

    public function init() {
        // العمل مع المقالات، الصفحات، ومنتجات ووكومرس وأي CPT آخر
        add_action('edit_form_after_title', [$this, 'render_classic_editor_field']);
        add_action('admin_enqueue_scripts', [$this, 'enqueue_admin_assets']);
    }

    /**
     * جلب الأنواع المدعومة (يمكن تعديلها عبر Filter)
     */
    private function get_supported_post_types() {
        return apply_filters('quicklink_pro_post_types', ['post', 'page', 'product']);
    }

    /**
     * واجهة المحرر الكلاسيكي
     */
    public function render_classic_editor_field($post) {
        if (!in_array($post->post_type, $this->get_supported_post_types())) return;

        $shortlink = wp_get_shortlink($post->ID) ?: home_url('?p=' . $post->ID);
        $qr_url = "https://api.qrserver.com/v1/create-qr-code/?size=150x150&data=" . urlencode($shortlink);

        ?>
<div class="ql-pro-admin-card">
    <div class="ql-pro-content">
        <label><strong><?php _e('Quick Share Link', 'quicklink-pro'); ?></strong></label>
        <div class="ql-pro-flex">
            <input type="text" id="ql-pro-input" value="<?php echo esc_url($shortlink); ?>" readonly />
            <button type="button" class="button button-primary button-large" id="ql-pro-copy-btn">
                <?php _e('Copy Link', 'quicklink-pro'); ?>
            </button>
        </div>
        <p id="ql-pro-msg" style="display:none; color: #008a20; margin-top:5px; font-weight:bold;">
            <?php _e('Copied successfully!', 'quicklink-pro'); ?>
        </p>
    </div>
    <div class="ql-pro-qr">
        <img src="<?php echo esc_url($qr_url); ?>" alt="QR Code" title="Scan to open shortlink" />
        <span>QR Code</span>
    </div>
</div>
<?php
    }

    public function enqueue_admin_assets($hook) {
        if (!in_array($hook, ['post.php', 'post-new.php'])) return;

        wp_add_inline_style('wp-admin', '
            .ql-pro-admin-card { display: flex; gap: 20px; background: #fff; border: 1px solid #ccd0d4; padding: 20px; margin: 20px 0; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.05); align-items: center; border-left: 4px solid #2271b1; }
            .ql-pro-content { flex-grow: 1; }
            .ql-pro-flex { display: flex; gap: 10px; margin-top: 10px; }
            #ql-pro-input { flex-grow: 1; background: #f6f7f7; font-family: monospace; }
            .ql-pro-qr { text-align: center; border-left: 1px solid #eee; padding-left: 20px; }
            .ql-pro-qr img { width: 80px; height: 80px; display: block; margin-bottom: 5px; }
            .ql-pro-qr span { font-size: 11px; color: #646970; text-transform: uppercase; }
        ');

        wp_add_inline_script('wp-admin', "
            document.addEventListener('DOMContentLoaded', function() {
                const btn = document.getElementById('ql-pro-copy-btn');
                const input = document.getElementById('ql-pro-input');
                const msg = document.getElementById('ql-pro-msg');
                if(!btn) return;
                btn.addEventListener('click', function() {
                    input.select();
                    navigator.clipboard.writeText(input.value).then(() => {
                        msg.style.display = 'block';
                        setTimeout(() => msg.style.display = 'none', 2000);
                    });
                });
            });
        ");
    }

    /**
     * دعم محرر Gutenberg (JavaScript بسيط للتكامل)
     */
    public function enqueue_gutenberg_assets() {
        $post_id = get_the_ID();
        if (!$post_id) return;
        $shortlink = wp_get_shortlink($post_id) ?: home_url('?p=' . $post_id);

        wp_add_inline_script('wp-edit-post', "
            (function(wp) {
                const { registerPlugin } = wp.plugins;
                const { PluginSidebar } = wp.editPost;
                const { PanelBody, TextControl, Button } = wp.components;
                const { createElement } = wp.element;

                registerPlugin('quicklink-pro-sidebar', {
                    render: function() {
                        return createElement(PluginSidebar, {
                            name: 'quicklink-pro-sidebar',
                            title: 'QuickLink Pro',
                            icon: 'admin-links',
                        }, createElement(PanelBody, { title: 'Sharing Info' }, 
                            createElement(TextControl, {
                                label: 'Shortlink',
                                value: '$shortlink',
                                readOnly: true,
                            }),
                            createElement(Button, {
                                isPrimary: true,
                                onClick: () => { 
                                    navigator.clipboard.writeText('$shortlink');
                                    alert('Copied!');
                                }
                            }, 'Copy Link')
                        ));
                    }
                });
            })(window.wp);
        ");
    }
}

new QuickLink_Pro();
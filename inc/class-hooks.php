<?php
/**
 * DTPro 钩子类
 * 
 * @package DTPro
 */

if (!defined('ABSPATH')) {
    exit;
}

class DTPro_Hooks {
    
    private static $instance = null;
    
    public static function instance() {
        if (is_null(self::$instance)) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        add_action('init', array($this, 'handle_affiliate_ref'));
        add_action('template_redirect', array($this, 'set_affiliate_cookie'));
        add_action('dtpro_payment_completed', array($this, 'process_affiliate_on_payment'), 10, 2);
        add_action('dtpro_order_created', array($this, 'send_order_notification'), 10, 3);
        add_action('dtpro_membership_upgraded', array($this, 'send_membership_notification'), 10, 2);
        add_filter('the_content', array($this, 'add_product_content_hooks'));
        add_filter('manage_edit-product_columns', array($this, 'add_product_columns'));
        add_filter('manage_product_posts_custom_column', array($this, 'render_product_columns'), 10, 2);
        add_action('add_meta_boxes', array($this, 'add_product_meta_boxes'));
        add_action('save_post_product', array($this, 'save_product_meta_boxes'));
    }
    
    public function handle_affiliate_ref() {
        if (isset($_GET['ref']) && !is_user_logged_in()) {
            $ref_code = sanitize_text_field($_GET['ref']);
            setcookie('dtpro_affiliate_ref', $ref_code, time() + 86400 * 30, '/');
        }
    }
    
    public function set_affiliate_cookie() {
        if (isset($_GET['ref']) && is_user_logged_in()) {
            $user_id = get_current_user_id();
            $affiliate_code = DTPro_Affiliate()->get_user_affiliate_code($user_id);
            
            if ($_GET['ref'] !== $affiliate_code) {
                setcookie('dtpro_affiliate_ref', sanitize_text_field($_GET['ref']), time() + 86400 * 30, '/');
            }
        }
    }
    
    public function process_affiliate_on_payment($order_id, $user_id) {
        $order = DTPro_Order()->get_order($order_id);
        
        if ($order && $order['total'] > 0) {
            DTPro_Affiliate()->process_commission($user_id, $order['total']);
        }
    }
    
    public function send_order_notification($order_id, $user_id, $items) {
        $user = get_userdata($user_id);
        
        $subject = sprintf(__('【%s】订单确认 - %s', 'dtpro'), get_bloginfo('name'), $order_id);
        
        $message = sprintf(
            __('尊敬的用户 %s，您的订单已确认。\n\n订单号：%s\n金额：%s\n\n感谢您的购买！', 'dtpro'),
            $user->display_name,
            $order_id,
            dtpro_format_price($order['total'] ?? 0)
        );
        
        wp_mail($user->user_email, $subject, $message);
    }
    
    public function send_membership_notification($user_id, $level) {
        $user = get_userdata($user_id);
        
        $level_names = array(
            'normal' => __('普通会员', 'dtpro'),
            'vip' => __('VIP会员', 'dtpro'),
            'permanent' => __('永久会员', 'dtpro'),
        );
        
        $subject = sprintf(__('【%s】会员升级成功', 'dtpro'), get_bloginfo('name'));
        $message = sprintf(
            __('尊敬的用户 %s，您已成功升级为 %s！\n\n感谢您的支持！', 'dtpro'),
            $user->display_name,
            $level_names[$level] ?? $level
        );
        
        wp_mail($user->user_email, $subject, $message);
    }
    
    public function add_product_content_hooks($content) {
        if (!is_singular('product')) {
            return $content;
        }
        
        $product_id = get_the_ID();
        $custom_content = get_post_meta($product_id, 'product_custom_content', true);
        
        if (!empty($custom_content)) {
            $content .= $custom_content;
        }
        
        return $content;
    }
    
    public function add_product_columns($columns) {
        $new_columns = array();
        $new_columns['cb'] = $columns['cb'];
        $new_columns['title'] = __('商品名称', 'dtpro');
        $new_columns['price'] = __('价格', 'dtpro');
        $new_columns['stock'] = __('库存', 'dtpro');
        $new_columns['sales'] = __('销量', 'dtpro');
        $new_columns['featured'] = __('精选', 'dtpro');
        $new_columns['date'] = __('日期', 'dtpro');
        
        return $new_columns;
    }
    
    public function render_product_columns($column, $post_id) {
        switch ($column) {
            case 'price':
                echo dtpro_format_price(get_post_meta($post_id, 'product_price', true));
                break;
            case 'stock':
                $stock = get_post_meta($post_id, 'product_stock', true);
                echo $stock !== '' ? esc_html($stock) : '∞';
                break;
            case 'sales':
                echo esc_html(get_post_meta($post_id, 'product_sales', true) ?: 0);
                break;
            case 'featured':
                $featured = get_post_meta($post_id, 'product_featured', true);
                echo $featured === '1' ? '<span class="dashicons dashicons-yes-alt" style="color: green;"></span>' : '-';
                break;
        }
    }
    
    public function add_product_meta_boxes() {
        add_meta_box(
            'dtpro_product_info',
            __('商品信息', 'dtpro'),
            array($this, 'render_product_info_metabox'),
            'product',
            'normal',
            'high'
        );
        
        add_meta_box(
            'dtpro_product_delivery',
            __('交付设置', 'dtpro'),
            array($this, 'render_product_delivery_metabox'),
            'product',
            'side',
            'default'
        );
    }
    
    public function render_product_info_metabox($post) {
        wp_nonce_field('dtpro_product_meta', 'dtpro_product_nonce');
        ?>
        <div class="dtpro-metabox">
            <p>
                <label for="product_price"><?php _e('商品价格', 'dtpro'); ?></label>
                <input type="number" step="0.01" id="product_price" name="product_price" 
                       value="<?php echo esc_attr(get_post_meta($post->ID, 'product_price', true)); ?>" class="widefat">
            </p>
            
            <p>
                <label for="product_stock"><?php _e('库存数量', 'dtpro'); ?></label>
                <input type="number" id="product_stock" name="product_stock" 
                       value="<?php echo esc_attr(get_post_meta($post->ID, 'product_stock', true)); ?>" class="widefat">
                <small><?php _e('留空表示不限库存', 'dtpro'); ?></small>
            </p>
            
            <p>
                <label for="product_vip_discount"><?php _e('VIP会员折扣 (%)', 'dtpro'); ?></label>
                <input type="number" step="0.01" id="product_vip_discount" name="product_vip_discount" 
                       value="<?php echo esc_attr(get_post_meta($post->ID, 'product_vip_discount', true) ?: 15); ?>" class="widefat">
            </p>
            
            <p>
                <label for="product_permanent_discount"><?php _e('永久会员折扣 (%)', 'dtpro'); ?></label>
                <input type="number" step="0.01" id="product_permanent_discount" name="product_permanent_discount" 
                       value="<?php echo esc_attr(get_post_meta($post->ID, 'product_permanent_discount', true) ?: 30); ?>" class="widefat">
            </p>
            
            <p>
                <label>
                    <input type="checkbox" name="product_featured" value="1" 
                           <?php checked(get_post_meta($post->ID, 'product_featured', true), '1'); ?>>
                    <?php _e('设为精选商品', 'dtpro'); ?>
                </label>
            </p>
        </div>
        
        <style>
            .dtpro-metabox p { margin-bottom: 15px; }
            .dtpro-metabox label { display: block; font-weight: bold; margin-bottom: 5px; }
            .dtpro-metabox input[type="number"] { padding: 8px; }
            .dtpro-metabox small { color: #666; }
        </style>
        <?php
    }
    
    public function render_product_delivery_metabox($post) {
        $delivery_type = get_post_meta($post->ID, 'product_delivery_type', true) ?: 'instant';
        $download_url = get_post_meta($post->ID, 'product_download_url', true);
        ?>
        <div class="dtpro-delivery-metabox">
            <p>
                <label for="product_delivery_type"><?php _e('交付方式', 'dtpro'); ?></label>
                <select id="product_delivery_type" name="product_delivery_type" class="widefat">
                    <option value="instant" <?php selected($delivery_type, 'instant'); ?>><?php _e('自动发货（下载链接）', 'dtpro'); ?></option>
                    <option value="card" <?php selected($delivery_type, 'card'); ?>><?php _e('卡密兑换', 'dtpro'); ?></option>
                    <option value="manual" <?php selected($delivery_type, 'manual'); ?>><?php _e('人工处理', 'dtpro'); ?></option>
                </select>
            </p>
            
            <p>
                <label for="product_download_url"><?php _e('下载链接', 'dtpro'); ?></label>
                <input type="url" id="product_download_url" name="product_download_url" 
                       value="<?php echo esc_attr($download_url); ?>" class="widefat">
                <small><?php _e('自动发货时使用，支持多链接（每行一个）', 'dtpro'); ?></small>
            </p>
            
            <p>
                <label for="product_description"><?php _e('商品简介', 'dtpro'); ?></label>
                <textarea id="product_description" name="product_description" rows="4" class="widefat"><?php 
                    echo esc_textarea(get_post_meta($post->ID, 'product_description', true)); 
                ?></textarea>
            </p>
        </div>
        
        <style>
            .dtpro-delivery-metabox p { margin-bottom: 15px; }
            .dtpro-delivery-metabox label { display: block; font-weight: bold; margin-bottom: 5px; }
            .dtpro-delivery-metabox small { color: #666; display: block; margin-top: 3px; }
        </style>
        <?php
    }
    
    public function save_product_meta_boxes($post_id) {
        if (!isset($_POST['dtpro_product_nonce']) || 
            !wp_verify_nonce($_POST['dtpro_product_nonce'], 'dtpro_product_meta')) {
            return;
        }
        
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }
        
        if (!current_user_can('edit_post', $post_id)) {
            return;
        }
        
        $fields = array(
            'product_price',
            'product_stock',
            'product_vip_discount',
            'product_permanent_discount',
            'product_featured',
            'product_delivery_type',
            'product_download_url',
            'product_description',
        );
        
        foreach ($fields as $field) {
            if (isset($_POST[$field])) {
                if ($field === 'product_featured') {
                    update_post_meta($post_id, $field, '1');
                } elseif ($field === 'product_price' || $field === 'product_stock') {
                    update_post_meta($post_id, $field, floatval($_POST[$field]));
                } else {
                    update_post_meta($post_id, $field, sanitize_text_field($_POST[$field]));
                }
            } else {
                if ($field === 'product_featured') {
                    delete_post_meta($post_id, $field);
                }
            }
        }
    }
}

function DTPro_Hooks() {
    return DTPro_Hooks::instance();
}
DTPro_Hooks();

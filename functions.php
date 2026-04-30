<?php
/**
 * DTPro 主题功能文件
 * 
 * @package DTPro
 */

if (!defined('ABSPATH')) {
    exit;
}

// 主题版本
define('DTPRO_VERSION', '1.0.0');

// 主题路径
define('DTPRO_THEME_DIR', get_template_directory());
define('DTPRO_THEME_URI', get_template_directory_uri());

// 包含核心类文件
require_once DTPRO_THEME_DIR . '/inc/class-init.php';
require_once DTPRO_THEME_DIR . '/inc/class-ajax.php';
require_once DTPRO_THEME_DIR . '/inc/class-hooks.php';
require_once DTPRO_THEME_DIR . '/inc/class-shortcodes.php';
require_once DTPRO_THEME_DIR . '/inc/class-widgets.php';
require_once DTPRO_THEME_DIR . '/inc/class-payment.php';
require_once DTPRO_THEME_DIR . '/inc/class-membership.php';
require_once DTPRO_THEME_DIR . '/inc/class-affiliate.php';
require_once DTPRO_THEME_DIR . '/inc/class-currency.php';
require_once DTPRO_THEME_DIR . '/inc/class-order.php';
require_once DTPRO_THEME_DIR . '/inc/class-modules.php';

/**
 * 主题初始化
 */
class DTPro {
    
    protected static $instance = null;
    
    public static function instance() {
        if (is_null(self::$instance)) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        $this->init_hooks();
        $this->setup_theme();
    }
    
    private function init_hooks() {
        add_action('after_setup_theme', array($this, 'setup_theme'));
        add_action('wp_enqueue_scripts', array($this, 'enqueue_scripts'));
        add_action('init', array($this, 'register_post_types'));
        add_action('init', array($this, 'register_taxonomies'));
        add_action('init', array($this, 'register_widget_areas'));
        add_action('init', array($this, 'check_membership_expiry'));
        
        add_filter('query_vars', array($this, 'add_query_vars'));
        add_filter('rewrite_rules_array', array($this, 'add_rewrite_rules'));
    }
    
    public function setup_theme() {
        load_theme_textdomain('dtpro', DTPRO_THEME_DIR . '/languages');
        
        add_theme_support('title-tag');
        add_theme_support('post-thumbnails');
        add_theme_support('custom-logo');
        add_theme_support('html5', array(
            'search-form',
            'comment-form',
            'comment-list',
            'gallery',
            'caption',
        ));
        add_theme_support('custom-background');
        add_theme_support('custom-header');
        add_theme_support('responsive-embeds');
        add_theme_support('editor-styles');
        add_theme_support('wp-block-styles');
        
        register_nav_menus(array(
            'primary' => __('主菜单', 'dtpro'),
            'footer' => __('底部菜单', 'dtpro'),
            'user' => __('用户菜单', 'dtpro'),
        ));
        
        add_image_size('product-thumb', 400, 300, true);
        add_image_size('product-large', 800, 600, false);
    }
    
    public function enqueue_scripts() {
        wp_enqueue_style('dtpro-style', DTPRO_THEME_URI . '/style.css', array(), DTPRO_VERSION);
        wp_enqueue_style('dtpro-icons', 'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css', array(), '6.4.0');
        
        wp_enqueue_script('dtpro-main', DTPRO_THEME_URI . '/assets/js/main.js', array('jquery'), DTPRO_VERSION, true);
        
        wp_localize_script('dtpro-main', 'dtpro_ajax', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('dtpro_nonce'),
            'currency_symbol' => dtpro_get_currency_symbol(),
            'currency_code' => dtpro_get_currency_code(),
        ));
        
        if (is_singular() && comments_open() && get_option('thread_comments')) {
            wp_enqueue_script('comment-reply');
        }
    }
    
    public function register_post_types() {
        register_post_type('product', array(
            'labels' => array(
                'name' => __('商品', 'dtpro'),
                'singular_name' => __('商品', 'dtpro'),
                'add_new' => __('添加商品', 'dtpro'),
                'add_new_item' => __('添加新商品', 'dtpro'),
                'edit_item' => __('编辑商品', 'dtpro'),
                'new_item' => __('新商品', 'dtpro'),
                'view_item' => __('查看商品', 'dtpro'),
                'search_items' => __('搜索商品', 'dtpro'),
                'not_found' => __('未找到商品', 'dtpro'),
            ),
            'public' => true,
            'has_archive' => true,
            'show_in_rest' => true,
            'supports' => array('title', 'editor', 'thumbnail', 'excerpt', 'custom-fields'),
            'menu_icon' => 'dashicons-cart',
            'rewrite' => array('slug' => 'products'),
        ));
        
        register_post_type('order', array(
            'labels' => array(
                'name' => __('订单', 'dtpro'),
                'singular_name' => __('订单', 'dtpro'),
            ),
            'public' => false,
            'show_ui' => true,
            'supports' => array('title', 'custom-fields'),
            'menu_icon' => 'dashicons-list-view',
        ));
        
        register_post_type('dtpro_coupon', array(
            'labels' => array(
                'name' => __('优惠券', 'dtpro'),
                'singular_name' => __('优惠券', 'dtpro'),
                'add_new' => __('添加优惠券', 'dtpro'),
                'add_new_item' => __('添加新优惠券', 'dtpro'),
                'edit_item' => __('编辑优惠券', 'dtpro'),
            ),
            'public' => false,
            'show_ui' => true,
            'supports' => array('title', 'custom-fields'),
            'menu_icon' => 'dashicons-tickets-alt',
        ));
        
        register_post_type('dtpro_card', array(
            'labels' => array(
                'name' => __('卡密', 'dtpro'),
                'singular_name' => __('卡密', 'dtpro'),
                'add_new' => __('添加卡密', 'dtpro'),
            ),
            'public' => false,
            'show_ui' => true,
            'supports' => array('title', 'custom-fields'),
            'menu_icon' => 'dashicons-id-alt',
        ));
    }
    
    public function register_taxonomies() {
        register_taxonomy('product_cat', 'product', array(
            'labels' => array(
                'name' => __('商品分类', 'dtpro'),
                'singular_name' => __('商品分类', 'dtpro'),
                'search_items' => __('搜索分类', 'dtpro'),
                'all_items' => __('所有分类', 'dtpro'),
                'edit_item' => __('编辑分类', 'dtpro'),
                'update_item' => __('更新分类', 'dtpro'),
                'add_new_item' => __('添加新分类', 'dtpro'),
            ),
            'hierarchical' => true,
            'show_in_rest' => true,
            'rewrite' => array('slug' => 'product-category'),
        ));
        
        register_taxonomy('product_tag', 'product', array(
            'labels' => array(
                'name' => __('商品标签', 'dtpro'),
                'singular_name' => __('商品标签', 'dtpro'),
            ),
            'hierarchical' => false,
            'show_in_rest' => true,
            'rewrite' => array('slug' => 'product-tag'),
        ));
    }
    
    public function register_widget_areas() {
        register_sidebar(array(
            'name' => __('侧边栏', 'dtpro'),
            'id' => 'sidebar-1',
            'description' => __('主侧边栏', 'dtpro'),
            'before_widget' => '<div id="%1$s" class="widget %2$s">',
            'after_widget' => '</div>',
            'before_title' => '<h3 class="widget-title">',
            'after_title' => '</h3>',
        ));
        
        register_sidebar(array(
            'name' => __('首页模块区域', 'dtpro'),
            'id' => 'home-modules',
            'description' => __('首页模块化区域', 'dtpro'),
            'before_widget' => '<div id="%1$s" class="home-module %2$s">',
            'after_widget' => '</div>',
            'before_title' => '<div class="module-header"><h2 class="module-title">',
            'after_title' => '</h2></div>',
        ));
        
        register_sidebar(array(
            'name' => __('底部小工具', 'dtpro'),
            'id' => 'footer-widgets',
            'description' => __('底部区域', 'dtpro'),
            'before_widget' => '<div id="%1$s" class="footer-widget %2$s">',
            'after_widget' => '</div>',
            'before_title' => '<h3 class="footer-widget-title">',
            'after_title' => '</h3>',
        ));
    }
    
    public function add_query_vars($vars) {
        $vars[] = 'product_id';
        $vars[] = 'order_id';
        $vars[] = 'payment_method';
        $vars[] = 'affiliate_code';
        return $vars;
    }
    
    public function add_rewrite_rules($rules) {
        $new_rules = array(
            'product/([^/]+)/?$' => 'index.php?post_type=product&name=$matches[1]',
            'cart/?$' => 'index.php?pagename=cart',
            'checkout/?$' => 'index.php?pagename=checkout',
            'user-center/?$' => 'index.php?pagename=user-center',
            'affiliate/?$' => 'index.php?pagename=affiliate',
            'recharge/?$' => 'index.php?pagename=recharge',
        );
        return $new_rules + $rules;
    }
    
    public function check_membership_expiry() {
        if (!wp_next_scheduled('dtpro_check_membership_expiry')) {
            wp_schedule_event(time(), 'daily', 'dtpro_check_membership_expiry');
        }
    }
}

function dtpro_init() {
    return DTPro::instance();
}
dtpro_init();

// 辅助函数：获取货币符号
function dtpro_get_currency_symbol() {
    $currency = get_option('dtpro_currency', 'CNY');
    $symbols = array(
        'CNY' => '¥',
        'USD' => '$',
        'EUR' => '€',
        'GBP' => '£',
    );
    return isset($symbols[$currency]) ? $symbols[$currency] : '¥';
}

// 辅助函数：获取货币代码
function dtpro_get_currency_code() {
    return get_option('dtpro_currency', 'CNY');
}

// 辅助函数：格式化价格
function dtpro_format_price($price) {
    return dtpro_get_currency_symbol() . number_format($price, 2);
}

// 辅助函数：获取当前用户会员等级
function dtpro_get_user_membership_level($user_id = null) {
    if (!$user_id) {
        $user_id = get_current_user_id();
    }
    if (!$user_id) {
        return 'normal';
    }
    return get_user_meta($user_id, 'dtpro_membership_level', true) ?: 'normal';
}

// 辅助函数：获取当前用户余额
function dtpro_get_user_balance($user_id = null) {
    if (!$user_id) {
        $user_id = get_current_user_id();
    }
    if (!$user_id) {
        return 0;
    }
    return floatval(get_user_meta($user_id, 'dtpro_user_balance', true)) ?: 0;
}

// 辅助函数：检查用户是否有权限购买
function dtpro_user_can_purchase($user_id = null, $product_id = null) {
    if (!$user_id) {
        $user_id = get_current_user_id();
    }
    if (!$user_id) {
        return false;
    }
    
    $membership_level = dtpro_get_user_membership_level($user_id);
    $product_price = get_post_meta($product_id, 'product_price', true);
    
    if ($membership_level === 'vip') {
        $vip_discount = get_post_meta($product_id, 'product_vip_discount', true) ?: 0;
        $discounted_price = $product_price * (1 - $vip_discount / 100);
        return dtpro_get_user_balance($user_id) >= $discounted_price;
    }
    
    return dtpro_get_user_balance($user_id) >= $product_price;
}

// 辅助函数：获取会员折扣
function dtpro_get_membership_discount($user_id = null, $product_id = null) {
    if (!$user_id) {
        $user_id = get_current_user_id();
    }
    
    $membership_level = dtpro_get_user_membership_level($user_id);
    $discount = 0;
    
    switch ($membership_level) {
        case 'permanent':
            $discount = get_post_meta($product_id, 'product_permanent_discount', true) ?: 30;
            break;
        case 'vip':
            $discount = get_post_meta($product_id, 'product_vip_discount', true) ?: 15;
            break;
        default:
            $discount = 0;
    }
    
    return floatval($discount);
}

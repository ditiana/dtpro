<?php
/**
 * DTPro 短代码类
 * 
 * @package DTPro
 */

if (!defined('ABSPATH')) {
    exit;
}

class DTPro_Shortcodes {
    
    private static $instance = null;
    
    public static function instance() {
        if (is_null(self::$instance)) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        add_shortcode('dtpro_products', array($this, 'products_shortcode'));
        add_shortcode('dtpro_product', array($this, 'product_shortcode'));
        add_shortcode('dtpro_cart', array($this, 'cart_shortcode'));
        add_shortcode('dtpro_balance', array($this, 'balance_shortcode'));
        add_shortcode('dtpro_recharge', array($this, 'recharge_shortcode'));
        add_shortcode('dtpro_affiliate_link', array($this, 'affiliate_link_shortcode'));
        add_shortcode('dtpro_user_stats', array($this, 'user_stats_shortcode'));
        add_shortcode('dtpro_sign_button', array($this, 'sign_button_shortcode'));
    }
    
    public function products_shortcode($atts) {
        $atts = shortcode_atts(array(
            'count' => 8,
            'category' => '',
            'orderby' => 'date',
            'order' => 'DESC',
            'columns' => 4,
        ), $atts, 'dtpro_products');
        
        $args = array(
            'post_type' => 'product',
            'posts_per_page' => intval($atts['count']),
            'orderby' => $atts['orderby'],
            'order' => $atts['order'],
        );
        
        if (!empty($atts['category'])) {
            $args['tax_query'] = array(
                array(
                    'taxonomy' => 'product_cat',
                    'field' => 'slug',
                    'terms' => $atts['category'],
                ),
            );
        }
        
        $products = new WP_Query($args);
        
        if (!$products->have_posts()) {
            return '<p class="no-products">' . __('暂无商品', 'dtpro') . '</p>';
        }
        
        ob_start();
        ?>
        <div class="products-grid columns-<?php echo esc_attr($atts['columns']); ?>">
            <?php
            while ($products->have_posts()) :
                $products->the_post();
                global $product;
                $product_id = get_the_ID();
                $price = floatval(get_post_meta($product_id, 'product_price', true));
                $discount = dtpro_get_membership_discount(get_current_user_id(), $product_id);
                $final_price = $price * (1 - $discount / 100);
                ?>
                <div class="product-card">
                    <?php if (has_post_thumbnail()) : ?>
                        <a href="<?php the_permalink(); ?>">
                            <?php the_post_thumbnail('product-thumb'); ?>
                        </a>
                    <?php endif; ?>
                    <div class="product-info">
                        <h3 class="product-title">
                            <a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
                        </h3>
                        <div class="product-price">
                            <?php echo dtpro_format_price($final_price); ?>
                            <?php if ($discount > 0) : ?>
                                <span class="original-price">
                                    <del><?php echo dtpro_format_price($price); ?></del>
                                </span>
                                <span class="discount-badge">-<?php echo esc_html($discount); ?>%</span>
                            <?php endif; ?>
                        </div>
                        <div class="product-meta">
                            <span class="sales-count">
                                <?php
                                $sales = get_post_meta($product_id, 'product_sales', true) ?: 0;
                                echo sprintf(__('已售 %d', 'dtpro'), $sales);
                                ?>
                            </span>
                            <button class="btn btn-primary btn-sm add-to-cart" 
                                    data-product-id="<?php echo esc_attr($product_id); ?>">
                                <i class="fas fa-cart-plus"></i>
                                <?php esc_html_e('加入购物车', 'dtpro'); ?>
                            </button>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
        <?php
        wp_reset_postdata();
        
        return ob_get_clean();
    }
    
    public function product_shortcode($atts) {
        $atts = shortcode_atts(array(
            'id' => 0,
        ), $atts, 'dtpro_product');
        
        if (!$atts['id']) {
            return '';
        }
        
        $product = get_post($atts['id']);
        if (!$product || $product->post_type !== 'product') {
            return '<p class="error">' . __('商品不存在', 'dtpro') . '</p>';
        }
        
        $price = floatval(get_post_meta($product->ID, 'product_price', true));
        $discount = dtpro_get_membership_discount(get_current_user_id(), $product->ID);
        $final_price = $price * (1 - $discount / 100);
        
        ob_start();
        ?>
        <div class="single-product-card product-card">
            <?php if (has_post_thumbnail($product->ID)) : ?>
                <?php echo get_the_post_thumbnail($product->ID, 'product-thumb', array('class' => 'product-thumb')); ?>
            <?php endif; ?>
            <div class="product-info">
                <h3 class="product-title"><?php echo esc_html($product->post_title); ?></h3>
                <div class="product-price">
                    <?php echo dtpro_format_price($final_price); ?>
                    <?php if ($discount > 0) : ?>
                        <span class="original-price">
                            <del><?php echo dtpro_format_price($price); ?></del>
                        </span>
                    <?php endif; ?>
                </div>
                <div class="product-excerpt">
                    <?php echo wp_trim_words($product->post_content, 20); ?>
                </div>
                <button class="btn btn-primary add-to-cart" data-product-id="<?php echo esc_attr($product->ID); ?>">
                    <i class="fas fa-cart-plus"></i>
                    <?php esc_html_e('加入购物车', 'dtpro'); ?>
                </button>
                <a href="<?php echo esc_url(get_permalink($product->ID)); ?>" class="btn">
                    <?php esc_html_e('查看详情', 'dtpro'); ?>
                </a>
            </div>
        </div>
        <?php
        
        return ob_get_clean();
    }
    
    public function cart_shortcode($atts) {
        $cart = isset($_COOKIE['dtpro_cart']) ? json_decode(sanitize_text_field(wp_unslash($_COOKIE['dtpro_cart'])), true) : array();
        
        if (empty($cart)) {
            return '<div class="cart-empty"><p>' . __('购物车是空的', 'dtpro') . '</p></div>';
        }
        
        ob_start();
        ?>
        <div class="cart-items">
            <table class="cart-table">
                <thead>
                    <tr>
                        <th><?php esc_html_e('商品', 'dtpro'); ?></th>
                        <th><?php esc_html_e('价格', 'dtpro'); ?></th>
                        <th><?php esc_html_e('操作', 'dtpro'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $total = 0;
                    foreach ($cart as $product_id) :
                        $product = get_post($product_id);
                        if (!$product) {
                            continue;
                        }
                        $price = floatval(get_post_meta($product_id, 'product_price', true));
                        $discount = dtpro_get_membership_discount(get_current_user_id(), $product_id);
                        $final_price = $price * (1 - $discount / 100);
                        $total += $final_price;
                        ?>
                        <tr data-product-id="<?php echo esc_attr($product_id); ?>">
                            <td>
                                <a href="<?php echo esc_url(get_permalink($product_id)); ?>">
                                    <?php echo esc_html($product->post_title); ?>
                                </a>
                            </td>
                            <td class="product-price">
                                <?php echo dtpro_format_price($final_price); ?>
                                <?php if ($discount > 0) : ?>
                                    <br><small class="discount-info">VIP -<?php echo esc_html($discount); ?>%</small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <button class="btn btn-danger btn-sm remove-from-cart" 
                                        data-product-id="<?php echo esc_attr($product_id); ?>">
                                    <?php esc_html_e('移除', 'dtpro'); ?>
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="2" class="text-right">
                            <strong><?php esc_html_e('总计：', 'dtpro'); ?></strong>
                        </td>
                        <td class="cart-total">
                            <strong><?php echo dtpro_format_price($total); ?></strong>
                        </td>
                    </tr>
                </tfoot>
            </table>
            <div class="cart-actions">
                <a href="<?php echo esc_url(get_permalink(get_page_by_path('checkout'))); ?>" class="btn btn-primary btn-lg">
                    <?php esc_html_e('结算', 'dtpro'); ?>
                </a>
            </div>
        </div>
        <?php
        
        return ob_get_clean();
    }
    
    public function balance_shortcode($atts) {
        if (!is_user_logged_in()) {
            return '<p class="login-required">' . __('请先登录查看余额', 'dtpro') . '</p>';
        }
        
        $user_id = get_current_user_id();
        $balance = dtpro_get_user_balance($user_id);
        $membership_level = dtpro_get_user_membership_level($user_id);
        
        ob_start();
        ?>
        <div class="balance-display">
            <div class="balance-amount">
                <span class="label"><?php esc_html_e('当前余额', 'dtpro'); ?></span>
                <span class="amount"><?php echo dtpro_format_price($balance); ?></span>
            </div>
            <div class="membership-info">
                <span class="member-badge <?php echo esc_attr($membership_level); ?>">
                    <?php
                    $level_names = array(
                        'normal' => __('普通会员', 'dtpro'),
                        'vip' => __('VIP会员', 'dtpro'),
                        'permanent' => __('永久会员', 'dtpro'),
                    );
                    echo esc_html($level_names[$membership_level] ?? __('普通会员', 'dtpro'));
                    ?>
                </span>
            </div>
            <a href="<?php echo esc_url(get_permalink(get_page_by_path('recharge'))); ?>" class="btn btn-primary">
                <?php esc_html_e('立即充值', 'dtpro'); ?>
            </a>
        </div>
        <?php
        
        return ob_get_clean();
    }
    
    public function recharge_shortcode($atts) {
        if (!is_user_logged_in()) {
            return '<p class="login-required">' . __('请先登录', 'dtpro') . '</p>';
        }
        
        $packages = get_posts(array(
            'post_type' => 'dtpro_recharge_package',
            'posts_per_page' => -1,
            'orderby' => 'meta_value_num',
            'meta_key' => 'package_amount',
            'order' => 'ASC',
        ));
        
        ob_start();
        ?>
        <div class="recharge-section">
            <h3><?php esc_html_e('选择充值金额', 'dtpro'); ?></h3>
            <div class="recharge-packages">
                <?php foreach ($packages as $package) : ?>
                    <?php
                    $amount = floatval(get_post_meta($package->ID, 'package_amount', true));
                    $bonus_rate = floatval(get_post_meta($package->ID, 'package_bonus_rate', true));
                    $bonus = $amount * ($bonus_rate / 100);
                    ?>
                    <div class="recharge-package" data-package-id="<?php echo esc_attr($package->ID); ?>" 
                         data-amount="<?php echo esc_attr($amount); ?>">
                        <div class="recharge-amount"><?php echo dtpro_format_price($amount); ?></div>
                        <?php if ($bonus > 0) : ?>
                            <div class="recharge-bonus"><?php esc_html_e('赠送', 'dtpro'); ?> <?php echo dtpro_format_price($bonus); ?></div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <div class="custom-amount">
                <label><?php esc_html_e('自定义金额', 'dtpro'); ?></label>
                <input type="number" id="custom-recharge-amount" min="1" step="0.01" 
                       placeholder="<?php esc_attr_e('输入充值金额', 'dtpro'); ?>">
            </div>
            
            <div class="payment-methods">
                <h4><?php esc_html_e('选择支付方式', 'dtpro'); ?></h4>
                <div class="payment-methods-grid">
                    <label class="payment-method">
                        <input type="radio" name="recharge_payment_method" value="alipay" checked>
                        <i class="fab fa-alipay" style="font-size: 48px; color: #1677ff;"></i>
                        <span><?php esc_html_e('支付宝', 'dtpro'); ?></span>
                    </label>
                    <label class="payment-method">
                        <input type="radio" name="recharge_payment_method" value="wechat">
                        <i class="fab fa-weixin" style="font-size: 48px; color: #07c160;"></i>
                        <span><?php esc_html_e('微信支付', 'dtpro'); ?></span>
                    </label>
                    <label class="payment-method">
                        <input type="radio" name="recharge_payment_method" value="paypal">
                        <i class="fab fa-paypal" style="font-size: 48px; color: #003087;"></i>
                        <span><?php esc_html_e('PayPal', 'dtpro'); ?></span>
                    </label>
                    <label class="payment-method">
                        <input type="radio" name="recharge_payment_method" value="usdt">
                        <i class="fab fa-bitcoin" style="font-size: 48px; color: #f7931a;"></i>
                        <span><?php esc_html_e('USDT', 'dtpro'); ?></span>
                    </label>
                </div>
            </div>
            
            <button type="button" class="btn btn-primary btn-lg btn-block" id="recharge-submit">
                <?php esc_html_e('立即充值', 'dtpro'); ?>
            </button>
        </div>
        <?php
        
        return ob_get_clean();
    }
    
    public function affiliate_link_shortcode($atts) {
        if (!is_user_logged_in()) {
            return '<p class="login-required">' . __('请先登录', 'dtpro') . '</p>';
        }
        
        $user_id = get_current_user_id();
        $affiliate_code = get_user_meta($user_id, 'dtpro_affiliate_code', true);
        
        if (!$affiliate_code) {
            $affiliate_code = 'U' . $user_id . substr(md5($user_id . time()), 0, 8);
            update_user_meta($user_id, 'dtpro_affiliate_code', $affiliate_code);
        }
        
        $affiliate_url = home_url('/?ref=' . $affiliate_code);
        
        ob_start();
        ?>
        <div class="affiliate-link-section">
            <h3><?php esc_html_e('您的推广链接', 'dtpro'); ?></h3>
            <div class="affiliate-link-box">
                <input type="text" readonly value="<?php echo esc_url($affiliate_url); ?>" id="affiliate-link">
                <button class="btn btn-primary" onclick="copyAffiliateLink()">
                    <i class="fas fa-copy"></i>
                    <?php esc_html_e('复制链接', 'dtpro'); ?>
                </button>
            </div>
            <p class="affiliate-info">
                <?php
                $commission_rate = floatval(get_option('dtpro_affiliate_rate', 10));
                printf(
                    __('每成功邀请一位用户，您将获得订单金额的 %s 作为佣金奖励', 'dtpro'),
                    $commission_rate . '%'
                );
                ?>
            </p>
        </div>
        <?php
        
        return ob_get_clean();
    }
    
    public function user_stats_shortcode($atts) {
        if (!is_user_logged_in()) {
            return '<p class="login-required">' . __('请先登录', 'dtpro') . '</p>';
        }
        
        $user_id = get_current_user_id();
        
        $orders = get_posts(array(
            'post_type' => 'order',
            'post_status' => 'publish',
            'author' => $user_id,
            'posts_per_page' => -1,
        ));
        
        $total_spent = 0;
        foreach ($orders as $order) {
            $total_spent += floatval(get_post_meta($order->ID, 'order_total', true));
        }
        
        $purchased_products = get_user_meta($user_id, 'dtpro_purchased_product', false);
        
        $affiliate_commission = get_user_meta($user_id, 'dtpro_affiliate_commission', true) ?: 0;
        $affiliate_invites = count(get_users(array(
            'meta_key' => 'dtpro_invited_by',
            'meta_value' => get_user_meta($user_id, 'dtpro_affiliate_code', true),
        )));
        
        ob_start();
        ?>
        <div class="user-stats-grid">
            <div class="stat-card">
                <h3><?php echo count($orders); ?></h3>
                <p><?php esc_html_e('订单总数', 'dtpro'); ?></p>
            </div>
            <div class="stat-card">
                <h3><?php echo dtpro_format_price($total_spent); ?></h3>
                <p><?php esc_html_e('消费总额', 'dtpro'); ?></p>
            </div>
            <div class="stat-card">
                <h3><?php echo count($purchased_products); ?></h3>
                <p><?php esc_html_e('购买商品', 'dtpro'); ?></p>
            </div>
            <div class="stat-card">
                <h3><?php echo esc_html($affiliate_invites); ?></h3>
                <p><?php esc_html_e('邀请用户', 'dtpro'); ?></p>
            </div>
            <div class="stat-card">
                <h3><?php echo dtpro_format_price($affiliate_commission); ?></h3>
                <p><?php esc_html_e('推广佣金', 'dtpro'); ?></p>
            </div>
        </div>
        <?php
        
        return ob_get_clean();
    }
    
    public function sign_button_shortcode($atts) {
        if (!is_user_logged_in()) {
            return '<p class="login-required">' . __('请先登录', 'dtpro') . '</p>';
        }
        
        $user_id = get_current_user_id();
        $last_sign = get_user_meta($user_id, 'dtpro_last_sign', true);
        $today = date('Y-m-d');
        $already_signed = ($last_sign === $today);
        $sign_days = intval(get_user_meta($user_id, 'dtpro_sign_days', true)) ?: 0;
        $sign_reward = floatval(get_option('dtpro_sign_reward', 1));
        
        ob_start();
        ?>
        <div class="daily-sign-section">
            <div class="sign-info">
                <p><?php esc_html_e('已连续签到', 'dtpro'); ?> <strong id="sign-days"><?php echo esc_html($sign_days); ?></strong> <?php esc_html_e('天</p>', 'dtpro'); ?>
                <p><?php esc_html_e('每次签到奖励', 'dtpro'); ?> <strong><?php echo dtpro_format_price($sign_reward); ?></strong></p>
            </div>
            <button type="button" class="btn btn-primary btn-lg" id="daily-sign-btn" 
                    <?php echo $already_signed ? 'disabled' : ''; ?>>
                <?php echo $already_signed ? __('今日已签到', 'dtpro') : __('立即签到', 'dtpro'); ?>
            </button>
        </div>
        <?php
        
        return ob_get_clean();
    }
}

function DTPro_Shortcodes() {
    return DTPro_Shortcodes::instance();
}
DTPro_Shortcodes();

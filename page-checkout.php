<?php
/**
 * DTPro 结算页面模板
 * 
 * @package DTPro
 */

if (!defined('ABSPATH')) {
    exit;
}

get_header();

if (!is_user_logged_in()) {
    wp_redirect(wp_login_url(get_permalink()));
    exit;
}
?>

<main class="site-main checkout-page">
    <div class="container">
        <h1 class="page-title"><?php esc_html_e('确认订单', 'dtpro'); ?></h1>
        
        <?php
        $cart = isset($_COOKIE['dtpro_cart']) ? json_decode(sanitize_text_field(wp_unslash($_COOKIE['dtpro_cart'])), true) : array();
        
        if (empty($cart)) :
        ?>
            <div class="alert alert-info">
                <p><?php esc_html_e('购物车是空的，请先添加商品', 'dtpro'); ?></p>
                <a href="<?php echo esc_url(get_post_type_archive_link('product')); ?>" class="btn btn-primary">
                    <?php esc_html_e('去购物', 'dtpro'); ?>
                </a>
            </div>
        <?php else : ?>
            <div class="checkout-content clearfix">
                <div class="checkout-main">
                    <div class="order-items">
                        <h3><?php esc_html_e('订单商品', 'dtpro'); ?></h3>
                        <?php
                        $total = 0;
                        $total_discount = 0;
                        $user_id = get_current_user_id();
                        
                        foreach ($cart as $product_id) :
                            $product = get_post($product_id);
                            if (!$product) continue;
                            
                            $price = floatval(get_post_meta($product_id, 'product_price', true));
                            $discount = dtpro_get_membership_discount($user_id, $product_id);
                            $final_price = $price * (1 - $discount / 100);
                            $item_discount = $price - $final_price;
                            $total += $final_price;
                            $total_discount += $item_discount;
                        ?>
                            <div class="order-item">
                                <span class="item-name"><?php echo esc_html($product->post_title); ?></span>
                                <?php if ($discount > 0) : ?>
                                    <span class="item-discount">VIP -<?php echo esc_html($discount); ?>%</span>
                                <?php endif; ?>
                                <span class="item-price"><?php echo dtpro_format_price($final_price); ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <div class="coupon-section">
                        <h3><?php esc_html_e('使用优惠券', 'dtpro'); ?></h3>
                        <div class="coupon-form">
                            <input type="text" id="coupon-code" placeholder="<?php esc_attr_e('输入优惠券代码', 'dtpro'); ?>">
                            <button class="btn btn-outline" id="apply-coupon"><?php esc_html_e('应用', 'dtpro'); ?></button>
                        </div>
                        <div id="coupon-message"></div>
                    </div>
                    
                    <div class="payment-methods-section">
                        <h3><?php esc_html_e('选择支付方式', 'dtpro'); ?></h3>
                        <div class="payment-methods">
                            <label class="payment-method <?php echo dtpro_get_user_balance($user_id) >= $total ? 'balance-sufficient' : 'balance-insufficient'; ?>">
                                <input type="radio" name="payment_method" value="balance" 
                                       <?php echo dtpro_get_user_balance($user_id) >= $total ? 'checked' : 'disabled'; ?>>
                                <div class="payment-icon">
                                    <i class="fas fa-wallet"></i>
                                </div>
                                <div class="payment-info">
                                    <span class="payment-name"><?php esc_html_e('余额支付', 'dtpro'); ?></span>
                                    <span class="payment-balance">
                                        <?php echo sprintf(__('可用余额：%s', 'dtpro'), dtpro_format_price(dtpro_get_user_balance($user_id))); ?>
                                    </span>
                                </div>
                            </label>
                            
                            <label class="payment-method">
                                <input type="radio" name="payment_method" value="alipay" checked>
                                <div class="payment-icon">
                                    <i class="fab fa-alipay" style="color: #1677ff;"></i>
                                </div>
                                <span class="payment-name"><?php esc_html_e('支付宝', 'dtpro'); ?></span>
                            </label>
                            
                            <label class="payment-method">
                                <input type="radio" name="payment_method" value="wechat">
                                <div class="payment-icon">
                                    <i class="fab fa-weixin" style="color: #07c160;"></i>
                                </div>
                                <span class="payment-name"><?php esc_html_e('微信支付', 'dtpro'); ?></span>
                            </label>
                            
                            <label class="payment-method">
                                <input type="radio" name="payment_method" value="paypal">
                                <div class="payment-icon">
                                    <i class="fab fa-paypal" style="color: #003087;"></i>
                                </div>
                                <span class="payment-name"><?php esc_html_e('PayPal', 'dtpro'); ?></span>
                            </label>
                            
                            <label class="payment-method">
                                <input type="radio" name="payment_method" value="usdt">
                                <div class="payment-icon">
                                    <i class="fab fa-bitcoin" style="color: #f7931a;"></i>
                                </div>
                                <span class="payment-name"><?php esc_html_e('USDT', 'dtpro'); ?></span>
                            </label>
                        </div>
                    </div>
                </div>
                
                <div class="checkout-sidebar">
                    <div class="order-summary">
                        <h3><?php esc_html_e('订单摘要', 'dtpro'); ?></h3>
                        
                        <div class="summary-rows">
                            <div class="summary-row">
                                <span><?php esc_html_e('商品总价', 'dtpro'); ?></span>
                                <span id="original-total"><?php echo dtpro_format_price($total + $total_discount); ?></span>
                            </div>
                            <div class="summary-row discount" id="discount-row" style="<?php echo $total_discount > 0 ? '' : 'display: none;'; ?>">
                                <span><?php esc_html_e('会员折扣', 'dtpro'); ?></span>
                                <span id="discount-amount">-<?php echo dtpro_format_price($total_discount); ?></span>
                            </div>
                            <div class="summary-row coupon" id="coupon-row" style="display: none;">
                                <span><?php esc_html_e('优惠券折扣', 'dtpro'); ?></span>
                                <span id="coupon-discount">-$0.00</span>
                            </div>
                            <div class="summary-row total">
                                <span><?php esc_html_e('应付总额', 'dtpro'); ?></span>
                                <span id="final-total" class="total-amount"><?php echo dtpro_format_price($total); ?></span>
                            </div>
                        </div>
                        
                        <button type="button" class="btn btn-primary btn-lg btn-block" id="submit-order">
                            <?php esc_html_e('提交订单', 'dtpro'); ?>
                        </button>
                        
                        <p class="agreement-text">
                            <?php esc_html_e('点击提交订单表示您已同意', 'dtpro'); ?>
                            <a href="#"><?php esc_html_e('《用户协议》', 'dtpro'); ?></a>
                        </p>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</main>

<?php
get_footer();

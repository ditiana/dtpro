<?php
/**
 * DTPro 购物车页面模板
 * 
 * @package DTPro
 */

if (!defined('ABSPATH')) {
    exit;
}

get_header();
?>

<main class="site-main cart-page">
    <div class="container">
        <h1 class="page-title"><?php esc_html_e('购物车', 'dtpro'); ?></h1>
        
        <?php
        $cart = isset($_COOKIE['dtpro_cart']) ? json_decode(sanitize_text_field(wp_unslash($_COOKIE['dtpro_cart'])), true) : array();
        
        if (empty($cart)) :
        ?>
            <div class="cart-empty">
                <i class="fas fa-shopping-cart"></i>
                <p><?php esc_html_e('购物车是空的', 'dtpro'); ?></p>
                <a href="<?php echo esc_url(get_post_type_archive_link('product')); ?>" class="btn btn-primary">
                    <?php esc_html_e('去逛逛', 'dtpro'); ?>
                </a>
            </div>
        <?php else : ?>
            <div class="cart-content">
                <table class="cart-table">
                    <thead>
                        <tr>
                            <th><?php esc_html_e('商品信息', 'dtpro'); ?></th>
                            <th><?php esc_html_e('单价', 'dtpro'); ?></th>
                            <th><?php esc_html_e('折扣', 'dtpro'); ?></th>
                            <th><?php esc_html_e('小计', 'dtpro'); ?></th>
                            <th><?php esc_html_e('操作', 'dtpro'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $total = 0;
                        $total_discount = 0;
                        
                        foreach ($cart as $product_id) :
                            $product = get_post($product_id);
                            if (!$product) continue;
                            
                            $price = floatval(get_post_meta($product_id, 'product_price', true));
                            $discount = dtpro_get_membership_discount(get_current_user_id(), $product_id);
                            $final_price = $price * (1 - $discount / 100);
                            $item_discount = $price - $final_price;
                            $total += $final_price;
                            $total_discount += $item_discount;
                        ?>
                            <tr data-product-id="<?php echo esc_attr($product_id); ?>">
                                <td class="product-info">
                                    <?php if (has_post_thumbnail($product_id)) : ?>
                                        <?php echo get_the_post_thumbnail($product_id, array(80, 80), array('class' => 'product-thumb')); ?>
                                    <?php endif; ?>
                                    <div class="product-details">
                                        <a href="<?php echo esc_url(get_permalink($product_id)); ?>" class="product-name">
                                            <?php echo esc_html($product->post_title); ?>
                                        </a>
                                    </div>
                                </td>
                                <td class="product-price">
                                    <?php echo dtpro_format_price($price); ?>
                                </td>
                                <td class="product-discount">
                                    <?php if ($discount > 0) : ?>
                                        <span class="discount-badge">-<?php echo esc_html($discount); ?>%</span>
                                    <?php else : ?>
                                        -
                                    <?php endif; ?>
                                </td>
                                <td class="product-subtotal">
                                    <strong><?php echo dtpro_format_price($final_price); ?></strong>
                                </td>
                                <td class="product-actions">
                                    <button class="btn btn-danger btn-sm remove-from-cart" 
                                            data-product-id="<?php echo esc_attr($product_id); ?>">
                                        <i class="fas fa-trash"></i>
                                        <?php esc_html_e('删除', 'dtpro'); ?>
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                
                <div class="cart-summary">
                    <div class="cart-stats">
                        <div class="stat-item">
                            <span class="stat-label"><?php esc_html_e('商品总价', 'dtpro'); ?></span>
                            <span class="stat-value"><?php echo dtpro_format_price($total + $total_discount); ?></span>
                        </div>
                        <?php if ($total_discount > 0) : ?>
                            <div class="stat-item discount">
                                <span class="stat-label"><?php esc_html_e('会员折扣', 'dtpro'); ?></span>
                                <span class="stat-value">-<?php echo dtpro_format_price($total_discount); ?></span>
                            </div>
                        <?php endif; ?>
                        <div class="stat-item total">
                            <span class="stat-label"><?php esc_html_e('应付总额', 'dtpro'); ?></span>
                            <span class="stat-value"><?php echo dtpro_format_price($total); ?></span>
                        </div>
                    </div>
                    
                    <div class="cart-actions">
                        <a href="<?php echo esc_url(get_post_type_archive_link('product')); ?>" class="btn btn-lg">
                            <?php esc_html_e('继续购物', 'dtpro'); ?>
                        </a>
                        <button class="btn btn-primary btn-lg checkout-btn">
                            <i class="fas fa-credit-card"></i>
                            <?php esc_html_e('去结算', 'dtpro'); ?>
                        </button>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</main>

<?php
get_footer();

<?php
/**
 * 商品内容模板
 * 
 * @package DTPro
 */

if (!defined('ABSPATH')) {
    exit;
}

$product_id = get_the_ID();
$price = floatval(get_post_meta($product_id, 'product_price', true));
$discount = dtpro_get_membership_discount(get_current_user_id(), $product_id);
$final_price = $price * (1 - $discount / 100);
$sales = get_post_meta($product_id, 'product_sales', true) ?: 0;
$stock = get_post_meta($product_id, 'product_stock', true);
?>

<article id="product-<?php the_ID(); ?>" <?php post_class('product-card'); ?>>
    <?php if (has_post_thumbnail()) : ?>
        <a href="<?php the_permalink(); ?>" class="product-thumb-link">
            <?php the_post_thumbnail('product-thumb', array('class' => 'product-thumb')); ?>
            <?php if ($discount > 0) : ?>
                <span class="discount-tag">-<?php echo esc_html($discount); ?>%</span>
            <?php endif; ?>
        </a>
    <?php else : ?>
        <a href="<?php the_permalink(); ?>" class="product-thumb-link">
            <div class="product-placeholder">
                <i class="fas fa-image"></i>
            </div>
        </a>
    <?php endif; ?>
    
    <div class="product-info">
        <h3 class="product-title">
            <a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
        </h3>
        
        <div class="product-price-row">
            <span class="product-price">
                <?php echo dtpro_format_price($final_price); ?>
            </span>
            <?php if ($discount > 0) : ?>
                <del class="original-price">
                    <?php echo dtpro_format_price($price); ?>
                </del>
            <?php endif; ?>
        </div>
        
        <div class="product-meta">
            <span class="sales-count">
                <i class="fas fa-fire"></i>
                <?php echo sprintf(__('已售 %d', 'dtpro'), $sales); ?>
            </span>
            <?php if ($stock !== '') : ?>
                <span class="stock-count <?php echo $stock <= 5 ? 'low-stock' : ''; ?>">
                    <?php echo sprintf(__('库存 %d', 'dtpro'), $stock); ?>
                </span>
            <?php endif; ?>
        </div>
        
        <div class="product-actions">
            <?php if (is_user_logged_in()) : ?>
                <button class="btn btn-primary add-to-cart-btn" data-product-id="<?php echo esc_attr($product_id); ?>">
                    <i class="fas fa-cart-plus"></i>
                    <?php esc_html_e('加入购物车', 'dtpro'); ?>
                </button>
            <?php else : ?>
                <a href="<?php echo esc_url(wp_login_url()); ?>" class="btn btn-primary">
                    <i class="fas fa-lock"></i>
                    <?php esc_html_e('登录购买', 'dtpro'); ?>
                </a>
            <?php endif; ?>
            <a href="<?php the_permalink(); ?>" class="btn btn-outline">
                <?php esc_html_e('查看详情', 'dtpro'); ?>
            </a>
        </div>
    </div>
</article>

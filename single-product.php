<?php
/**
 * DTPro 商品详情页模板
 * 
 * @package DTPro
 */

if (!defined('ABSPATH')) {
    exit;
}

get_header();

while (have_posts()) :
    the_post();
    
    $product_id = get_the_ID();
    $price = floatval(get_post_meta($product_id, 'product_price', true));
    $discount = dtpro_get_membership_discount(get_current_user_id(), $product_id);
    $final_price = $price * (1 - $discount / 100);
    $stock = get_post_meta($product_id, 'product_stock', true);
    $delivery_type = get_post_meta($product_id, 'product_delivery_type', true) ?: 'instant';
    $description = get_post_meta($product_id, 'product_description', true);
    $features = get_post_meta($product_id, 'product_features', true);
    $download_url = get_post_meta($product_id, 'product_download_url', true);
?>

<main class="site-main single-product-page">
    <div class="container">
        <div class="product-detail clearfix">
            <div class="product-images">
                <?php if (has_post_thumbnail()) : ?>
                    <?php the_post_thumbnail('product-large', array('class' => 'product-main-image')); ?>
                <?php else : ?>
                    <div class="product-placeholder">
                        <i class="fas fa-image"></i>
                    </div>
                <?php endif; ?>
                
                <?php
                $gallery_images = get_post_meta($product_id, 'product_gallery', true);
                if (!empty($gallery_images)) :
                ?>
                    <div class="product-gallery">
                        <?php foreach ($gallery_images as $image) : ?>
                            <img src="<?php echo esc_url($image); ?>" alt="" class="gallery-thumb">
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
            
            <div class="product-summary">
                <h1 class="product-title"><?php the_title(); ?></h1>
                
                <div class="product-price-box">
                    <div class="current-price">
                        <span class="price-label"><?php esc_html_e('优惠价', 'dtpro'); ?></span>
                        <span class="price-value"><?php echo dtpro_format_price($final_price); ?></span>
                    </div>
                    <?php if ($discount > 0) : ?>
                        <div class="original-price">
                            <span class="price-label"><?php esc_html_e('原价', 'dtpro'); ?></span>
                            <span class="price-value"><del><?php echo dtpro_format_price($price); ?></del></span>
                        </div>
                        <div class="discount-info">
                            <?php echo sprintf(__('会员专属折扣：节省 %s', 'dtpro'), dtpro_format_price($price - $final_price)); ?>
                        </div>
                    <?php endif; ?>
                </div>
                
                <?php if ($stock !== '') : ?>
                    <div class="product-stock <?php echo $stock <= 5 ? 'low-stock' : ''; ?>">
                        <?php if ($stock > 0) : ?>
                            <i class="fas fa-check-circle"></i>
                            <?php echo sprintf(__('库存：%d 件', 'dtpro'), $stock); ?>
                        <?php else : ?>
                            <i class="fas fa-times-circle"></i>
                            <?php esc_html_e('已售罄', 'dtpro'); ?>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
                
                <div class="product-info-list">
                    <div class="info-item">
                        <span class="info-label"><?php esc_html_e('交付方式', 'dtpro'); ?></span>
                        <span class="info-value">
                            <?php
                            $delivery_names = array(
                                'instant' => __('自动发货', 'dtpro'),
                                'card' => __('卡密兑换', 'dtpro'),
                                'manual' => __('人工处理', 'dtpro'),
                            );
                            echo esc_html($delivery_names[$delivery_type] ?? __('自动发货', 'dtpro'));
                            ?>
                        </span>
                    </div>
                    <div class="info-item">
                        <span class="info-label"><?php esc_html_e('已售', 'dtpro'); ?></span>
                        <span class="info-value">
                            <?php echo esc_html(get_post_meta($product_id, 'product_sales', true) ?: 0); ?>
                        </span>
                    </div>
                </div>
                
                <?php if (is_user_logged_in()) : ?>
                    <?php if ($stock === '' || $stock > 0) : ?>
                        <div class="product-actions">
                            <button class="btn btn-primary btn-lg add-to-cart-full" data-product-id="<?php echo esc_attr($product_id); ?>">
                                <i class="fas fa-cart-plus"></i>
                                <?php esc_html_e('加入购物车', 'dtpro'); ?>
                            </button>
                            <button class="btn btn-success btn-lg buy-now" data-product-id="<?php echo esc_attr($product_id); ?>">
                                <i class="fas fa-bolt"></i>
                                <?php esc_html_e('立即购买', 'dtpro'); ?>
                            </button>
                        </div>
                    <?php else : ?>
                        <div class="alert alert-info">
                            <?php esc_html_e('该商品暂时缺货，请稍后再试', 'dtpro'); ?>
                        </div>
                    <?php endif; ?>
                <?php else : ?>
                    <div class="login-prompt">
                        <p><?php esc_html_e('请先登录后再购买', 'dtpro'); ?></p>
                        <a href="<?php echo esc_url(wp_login_url()); ?>" class="btn btn-primary btn-lg">
                            <?php esc_html_e('登录', 'dtpro'); ?>
                        </a>
                        <a href="<?php echo esc_url(wp_registration_url()); ?>" class="btn btn-lg">
                            <?php esc_html_e('注册', 'dtpro'); ?>
                        </a>
                    </div>
                <?php endif; ?>
                
                <div class="product-share">
                    <span class="share-label"><?php esc_html_e('分享到：', 'dtpro'); ?></span>
                    <div class="share-buttons">
                        <a href="#" class="share-btn" data-type="weixin" title="微信">
                            <i class="fab fa-weixin"></i>
                        </a>
                        <a href="#" class="share-btn" data-type="qq" title="QQ">
                            <i class="fab fa-qq"></i>
                        </a>
                        <a href="#" class="share-btn" data-type="weibo" title="微博">
                            <i class="fab fa-weibo"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="product-tabs">
            <div class="tab-buttons">
                <button class="tab-btn active" data-tab="description"><?php esc_html_e('商品详情', 'dtpro'); ?></button>
                <button class="tab-btn" data-tab="features"><?php esc_html_e('商品特点', 'dtpro'); ?></button>
                <button class="tab-btn" data-tab="reviews"><?php esc_html_e('用户评价', 'dtpro'); ?></button>
            </div>
            
            <div class="tab-content active" id="description">
                <?php if (!empty($description)) : ?>
                    <div class="product-description">
                        <?php echo wpautop($description); ?>
                    </div>
                <?php else : ?>
                    <div class="product-content">
                        <?php the_content(); ?>
                    </div>
                <?php endif; ?>
            </div>
            
            <div class="tab-content" id="features">
                <?php if (!empty($features) && is_array($features)) : ?>
                    <ul class="features-list">
                        <?php foreach ($features as $feature) : ?>
                            <li>
                                <i class="fas fa-check"></i>
                                <?php echo esc_html($feature); ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php else : ?>
                    <p class="no-features"><?php esc_html_e('暂无特点描述', 'dtpro'); ?></p>
                <?php endif; ?>
            </div>
            
            <div class="tab-content" id="reviews">
                <?php
                $reviews = get_comments(array(
                    'post_id' => $product_id,
                    'status' => 'approve',
                    'number' => 10,
                ));
                
                if (!empty($reviews)) :
                ?>
                    <div class="reviews-list">
                        <?php foreach ($reviews as $review) : ?>
                            <div class="review-item">
                                <div class="review-header">
                                    <span class="review-author"><?php echo esc_html($review->comment_author); ?></span>
                                    <span class="review-date"><?php echo date('Y-m-d', strtotime($review->comment_date)); ?></span>
                                </div>
                                <div class="review-content">
                                    <?php comment_text($review); ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else : ?>
                    <p class="no-reviews"><?php esc_html_e('暂无评价', 'dtpro'); ?></p>
                <?php endif; ?>
                
                <?php if (is_user_logged_in()) : ?>
                    <div class="review-form">
                        <h4><?php esc_html_e('发表评价', 'dtpro'); ?></h4>
                        <?php comment_form(array(
                            'title_reply' => '',
                            'comment_field' => '<textarea id="comment" name="comment" rows="4" class="form-control" placeholder="' . esc_attr__('请输入您的评价...', 'dtpro') . '" required></textarea>',
                            'submit_button' => '<input name="%1$s" type="submit" id="%2$s" class="%3$s btn btn-primary" value="' . esc_attr__('提交评价', 'dtpro') . '" />',
                        )); ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>

<?php
endwhile;

get_footer();

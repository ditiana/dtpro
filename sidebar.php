<?php
/**
 * DTPro 主题侧边栏文件
 * 
 * @package DTPro
 */

if (!defined('ABSPATH')) {
    exit;
}
?>

<aside id="secondary" class="widget-area">
    <?php
    if (is_active_sidebar('sidebar-1')) {
        dynamic_sidebar('sidebar-1');
    }
    ?>
    
    <?php if (is_user_logged_in()) : ?>
        <div class="widget user-quick-access">
            <h3 class="widget-title"><?php esc_html_e('快捷操作', 'dtpro'); ?></h3>
            <ul>
                <li>
                    <a href="<?php echo esc_url(get_permalink(get_page_by_path('user-center'))); ?>">
                        <i class="fas fa-user-circle"></i>
                        <?php esc_html_e('用户中心', 'dtpro'); ?>
                    </a>
                </li>
                <li>
                    <a href="<?php echo esc_url(add_query_arg('tab', 'orders', get_permalink(get_page_by_path('user-center')))); ?>">
                        <i class="fas fa-shopping-bag"></i>
                        <?php esc_html_e('我的订单', 'dtpro'); ?>
                    </a>
                </li>
                <li>
                    <a href="<?php echo esc_url(add_query_arg('tab', 'balance', get_permalink(get_page_by_path('user-center')))); ?>">
                        <i class="fas fa-wallet"></i>
                        <?php esc_html_e('余额充值', 'dtpro'); ?>
                    </a>
                </li>
                <li>
                    <a href="<?php echo esc_url(get_permalink(get_page_by_path('affiliate'))); ?>">
                        <i class="fas fa-gift"></i>
                        <?php esc_html_e('推广中心', 'dtpro'); ?>
                    </a>
                </li>
            </ul>
        </div>
        
        <div class="widget membership-status">
            <h3 class="widget-title"><?php esc_html_e('会员状态', 'dtpro'); ?></h3>
            <?php
            $user_id = get_current_user_id();
            $membership_level = dtpro_get_user_membership_level($user_id);
            $membership_expire = get_user_meta($user_id, 'dtpro_membership_expire', true);
            ?>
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
                <?php if ($membership_level === 'vip' && $membership_expire) : ?>
                    <p class="expire-date">
                        <?php esc_html_e('到期时间：', 'dtpro'); ?>
                        <?php echo esc_html(date('Y-m-d', $membership_expire)); ?>
                    </p>
                <?php endif; ?>
            </div>
            <?php if ($membership_level !== 'permanent') : ?>
                <a href="#" class="btn btn-primary btn-block mt-20 upgrade-btn">
                    <?php esc_html_e('升级会员', 'dtpro'); ?>
                </a>
            <?php endif; ?>
        </div>
    <?php endif; ?>
    
    <?php if (is_post_type_archive('product') || is_tax('product_cat')) : ?>
        <div class="widget product-filter">
            <h3 class="widget-title"><?php esc_html_e('商品筛选', 'dtpro'); ?></h3>
            <form method="get" action="<?php echo esc_url(post_type_archive_link('product')); ?>">
                <div class="filter-group">
                    <label for="filter-category"><?php esc_html_e('商品分类', 'dtpro'); ?></label>
                    <?php
                    $categories = get_terms(array(
                        'taxonomy' => 'product_cat',
                        'hide_empty' => true,
                    ));
                    ?>
                    <select name="product_cat" id="filter-category">
                        <option value=""><?php esc_html_e('全部分类', 'dtpro'); ?></option>
                        <?php foreach ($categories as $cat) : ?>
                            <option value="<?php echo esc_attr($cat->slug); ?>" 
                                <?php selected($_GET['product_cat'] ?? '', $cat->slug); ?>>
                                <?php echo esc_html($cat->name); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="filter-group">
                    <label><?php esc_html_e('价格区间', 'dtpro'); ?></label>
                    <div style="display: flex; gap: 10px;">
                        <input type="number" name="min_price" placeholder="<?php esc_attr_e('最低', 'dtpro'); ?>" 
                               value="<?php echo esc_attr($_GET['min_price'] ?? ''); ?>" min="0">
                        <input type="number" name="max_price" placeholder="<?php esc_attr_e('最高', 'dtpro'); ?>" 
                               value="<?php echo esc_attr($_GET['max_price'] ?? ''); ?>" min="0">
                    </div>
                </div>
                
                <button type="submit" class="btn btn-primary btn-block">
                    <?php esc_html_e('应用筛选', 'dtpro'); ?>
                </button>
            </form>
        </div>
    <?php endif; ?>
</aside>

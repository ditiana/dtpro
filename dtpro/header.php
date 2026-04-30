<?php
/**
 * DTPro 主题头部文件
 * 
 * @package DTPro
 */

if (!defined('ABSPATH')) {
    exit;
}
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>

<div id="page" class="site">
    <header id="masthead" class="site-header">
        <div class="container">
            <div class="header-main">
                <div class="site-logo">
                    <?php if (has_custom_logo()) : ?>
                        <?php the_custom_logo(); ?>
                    <?php else : ?>
                        <a href="<?php echo esc_url(home_url('/')); ?>">
                            <?php bloginfo('name'); ?>
                        </a>
                    <?php endif; ?>
                </div>

                <nav id="site-navigation" class="main-nav">
                    <?php
                    wp_nav_menu(array(
                        'theme_location' => 'primary',
                        'menu_id' => 'primary-menu',
                        'container' => false,
                        'fallback_cb' => false,
                    ));
                    ?>
                </nav>

                <div class="user-menu">
                    <?php if (is_user_logged_in()) : ?>
                        <?php
                        $user_id = get_current_user_id();
                        $user_balance = dtpro_get_user_balance($user_id);
                        $membership_level = dtpro_get_user_membership_level($user_id);
                        $user = wp_get_current_user();
                        ?>
                        <span class="user-balance">
                            <?php echo dtpro_format_price($user_balance); ?>
                        </span>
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
                        <div class="user-dropdown">
                            <a href="<?php echo esc_url(get_permalink(get_page_by_path('user-center'))); ?>">
                                <i class="fas fa-user"></i>
                                <?php echo esc_html($user->display_name); ?>
                            </a>
                        </div>
                        <a href="<?php echo esc_url(wp_logout_url(home_url())); ?>" class="btn btn-sm">
                            <?php esc_html_e('退出', 'dtpro'); ?>
                        </a>
                    <?php else : ?>
                        <a href="<?php echo esc_url(wp_login_url()); ?>" class="btn btn-primary">
                            <?php esc_html_e('登录', 'dtpro'); ?>
                        </a>
                        <a href="<?php echo esc_url(wp_registration_url()); ?>" class="btn">
                            <?php esc_html_e('注册', 'dtpro'); ?>
                        </a>
                    <?php endif; ?>
                    
                    <a href="<?php echo esc_url(get_permalink(get_page_by_path('cart'))); ?>" class="cart-link" title="<?php esc_attr_e('购物车', 'dtpro'); ?>">
                        <i class="fas fa-shopping-cart"></i>
                        <span class="cart-count" id="cart-count">
                            <?php echo isset($_COOKIE['dtpro_cart']) ? count(json_decode(sanitize_text_field(wp_unslash($_COOKIE['dtpro_cart'])), true)) : 0; ?>
                        </span>
                    </a>
                </div>
            </div>
        </div>
    </header>

    <main id="main" class="site-main">

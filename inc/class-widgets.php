<?php
/**
 * DTPro 小工具类
 * 
 * @package DTPro
 */

if (!defined('ABSPATH')) {
    exit;
}

class DTPro_Widgets {
    
    private static $instance = null;
    
    public static function instance() {
        if (is_null(self::$instance)) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        add_action('widgets_init', array($this, 'register_widgets'));
    }
    
    public function register_widgets() {
        register_widget('DTPro_Products_Widget');
        register_widget('DTPro_Cart_Widget');
        register_widget('DTPro_User_Info_Widget');
        register_widget('DTPro_Affiliate_Widget');
    }
}

class DTPro_Products_Widget extends WP_Widget {
    
    public function __construct() {
        parent::__construct(
            'dtpro_products',
            __('DTPro 商品展示', 'dtpro'),
            array('description' => __('显示商品列表', 'dtpro'))
        );
    }
    
    public function widget($args, $instance) {
        echo $args['before_widget'];
        
        if (!empty($instance['title'])) {
            echo $args['before_title'] . apply_filters('widget_title', $instance['title']) . $args['after_title'];
        }
        
        $count = !empty($instance['count']) ? intval($instance['count']) : 8;
        $category = !empty($instance['category']) ? $instance['category'] : '';
        $show_price = !empty($instance['show_price']) ? true : false;
        $show_add_cart = !empty($instance['show_add_cart']) ? true : false;
        
        $args_query = array(
            'post_type' => 'product',
            'posts_per_page' => $count,
            'post_status' => 'publish',
        );
        
        if ($category) {
            $args_query['tax_query'] = array(
                array(
                    'taxonomy' => 'product_cat',
                    'field' => 'slug',
                    'terms' => $category,
                ),
            );
        }
        
        $products = new WP_Query($args_query);
        
        if ($products->have_posts()) {
            echo '<ul class="dtpro-products-widget">';
            while ($products->have_posts()) {
                $products->the_post();
                $product_id = get_the_ID();
                $price = floatval(get_post_meta($product_id, 'product_price', true));
                
                echo '<li class="product-item">';
                if (has_post_thumbnail()) {
                    echo '<a href="' . get_permalink() . '">';
                    the_post_thumbnail(array(60, 60));
                    echo '</a>';
                }
                echo '<div class="product-details">';
                echo '<a href="' . get_permalink() . '" class="product-title">' . get_the_title() . '</a>';
                if ($show_price) {
                    echo '<span class="product-price">' . dtpro_format_price($price) . '</span>';
                }
                echo '</div>';
                if ($show_add_cart && is_user_logged_in()) {
                    echo '<button class="btn btn-sm add-to-cart" data-product-id="' . esc_attr($product_id) . '">';
                    echo '<i class="fas fa-cart-plus"></i>';
                    echo '</button>';
                }
                echo '</li>';
            }
            echo '</ul>';
        }
        
        wp_reset_postdata();
        
        echo $args['after_widget'];
    }
    
    public function form($instance) {
        $title = !empty($instance['title']) ? $instance['title'] : __('商品展示', 'dtpro');
        $count = !empty($instance['count']) ? intval($instance['count']) : 8;
        $category = !empty($instance['category']) ? $instance['category'] : '';
        $show_price = !empty($instance['show_price']) ? true : false;
        $show_add_cart = !empty($instance['show_add_cart']) ? true : false;
        
        $categories = get_terms(array(
            'taxonomy' => 'product_cat',
            'hide_empty' => false,
        ));
        ?>
        <p>
            <label for="<?php echo $this->get_field_id('title'); ?>"><?php _e('标题：', 'dtpro'); ?></label>
            <input class="widefat" id="<?php echo $this->get_field_id('title'); ?>" 
                   name="<?php echo $this->get_field_name('title'); ?>" type="text" 
                   value="<?php echo esc_attr($title); ?>">
        </p>
        <p>
            <label for="<?php echo $this->get_field_id('count'); ?>"><?php _e('显示数量：', 'dtpro'); ?></label>
            <input class="widefat" id="<?php echo $this->get_field_id('count'); ?>" 
                   name="<?php echo $this->get_field_name('count'); ?>" type="number" 
                   value="<?php echo esc_attr($count); ?>">
        </p>
        <p>
            <label for="<?php echo $this->get_field_id('category'); ?>"><?php _e('商品分类：', 'dtpro'); ?></label>
            <select class="widefat" id="<?php echo $this->get_field_id('category'); ?>" 
                    name="<?php echo $this->get_field_name('category'); ?>">
                <option value=""><?php _e('全部分类', 'dtpro'); ?></option>
                <?php foreach ($categories as $cat) : ?>
                    <option value="<?php echo esc_attr($cat->slug); ?>" <?php selected($category, $cat->slug); ?>>
                        <?php echo esc_html($cat->name); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </p>
        <p>
            <input class="checkbox" type="checkbox" id="<?php echo $this->get_field_id('show_price'); ?>" 
                   name="<?php echo $this->get_field_name('show_price'); ?>" <?php checked($show_price); ?>>
            <label for="<?php echo $this->get_field_id('show_price'); ?>"><?php _e('显示价格', 'dtpro'); ?></label>
        </p>
        <p>
            <input class="checkbox" type="checkbox" id="<?php echo $this->get_field_id('show_add_cart'); ?>" 
                   name="<?php echo $this->get_field_name('show_add_cart'); ?>" <?php checked($show_add_cart); ?>>
            <label for="<?php echo $this->get_field_id('show_add_cart'); ?>"><?php _e('显示添加购物车按钮', 'dtpro'); ?></label>
        </p>
        <?php
    }
    
    public function update($new_instance, $old_instance) {
        $instance = array();
        $instance['title'] = !empty($new_instance['title']) ? strip_tags($new_instance['title']) : '';
        $instance['count'] = !empty($new_instance['count']) ? intval($new_instance['count']) : 8;
        $instance['category'] = !empty($new_instance['category']) ? strip_tags($new_instance['category']) : '';
        $instance['show_price'] = !empty($new_instance['show_price']) ? 1 : 0;
        $instance['show_add_cart'] = !empty($new_instance['show_add_cart']) ? 1 : 0;
        return $instance;
    }
}

class DTPro_Cart_Widget extends WP_Widget {
    
    public function __construct() {
        parent::__construct(
            'dtpro_cart',
            __('DTPro 购物车', 'dtpro'),
            array('description' => __('显示购物车内容', 'dtpro'))
        );
    }
    
    public function widget($args, $instance) {
        echo $args['before_widget'];
        
        if (!empty($instance['title'])) {
            echo $args['before_title'] . apply_filters('widget_title', $instance['title']) . $args['after_title'];
        }
        
        $cart = isset($_COOKIE['dtpro_cart']) ? json_decode(sanitize_text_field(wp_unslash($_COOKIE['dtpro_cart'])), true) : array();
        
        if (empty($cart)) {
            echo '<p class="cart-empty">' . __('购物车是空的', 'dtpro') . '</p>';
        } else {
            echo '<ul class="cart-items-list">';
            $total = 0;
            foreach ($cart as $product_id) {
                $product = get_post($product_id);
                if (!$product) {
                    continue;
                }
                $price = floatval(get_post_meta($product_id, 'product_price', true));
                $total += $price;
                
                echo '<li class="cart-item">';
                echo '<a href="' . get_permalink($product_id) . '">' . esc_html($product->post_title) . '</a>';
                echo '<span class="item-price">' . dtpro_format_price($price) . '</span>';
                echo '</li>';
            }
            echo '</ul>';
            echo '<div class="cart-footer">';
            echo '<p class="cart-total">' . __('总计：', 'dtpro') . '<strong>' . dtpro_format_price($total) . '</strong></p>';
            echo '<a href="' . esc_url(get_permalink(get_page_by_path('cart'))) . '" class="btn btn-primary btn-block">';
            echo __('查看购物车', 'dtpro');
            echo '</a>';
            echo '</div>';
        }
        
        echo $args['after_widget'];
    }
    
    public function form($instance) {
        $title = !empty($instance['title']) ? $instance['title'] : __('购物车', 'dtpro');
        ?>
        <p>
            <label for="<?php echo $this->get_field_id('title'); ?>"><?php _e('标题：', 'dtpro'); ?></label>
            <input class="widefat" id="<?php echo $this->get_field_id('title'); ?>" 
                   name="<?php echo $this->get_field_name('title'); ?>" type="text" 
                   value="<?php echo esc_attr($title); ?>">
        </p>
        <?php
    }
    
    public function update($new_instance, $old_instance) {
        $instance = array();
        $instance['title'] = !empty($new_instance['title']) ? strip_tags($new_instance['title']) : '';
        return $instance;
    }
}

class DTPro_User_Info_Widget extends WP_Widget {
    
    public function __construct() {
        parent::__construct(
            'dtpro_user_info',
            __('DTPro 用户信息', 'dtpro'),
            array('description' => __('显示当前用户信息', 'dtpro'))
        );
    }
    
    public function widget($args, $instance) {
        if (!is_user_logged_in()) {
            echo '<p class="login-prompt">' . __('请先登录', 'dtpro') . '</p>';
            return;
        }
        
        echo $args['before_widget'];
        
        if (!empty($instance['title'])) {
            echo $args['before_title'] . apply_filters('widget_title', $instance['title']) . $args['after_title'];
        }
        
        $user_id = get_current_user_id();
        $user = wp_get_current_user();
        $balance = dtpro_get_user_balance($user_id);
        $membership_level = dtpro_get_user_membership_level($user_id);
        
        echo '<div class="user-info-widget">';
        echo '<div class="user-avatar">' . get_avatar($user_id, 80) . '</div>';
        echo '<p class="user-name">' . esc_html($user->display_name) . '</p>';
        echo '<span class="member-badge ' . esc_attr($membership_level) . '">';
        
        $level_names = array(
            'normal' => __('普通会员', 'dtpro'),
            'vip' => __('VIP会员', 'dtpro'),
            'permanent' => __('永久会员', 'dtpro'),
        );
        echo esc_html($level_names[$membership_level] ?? __('普通会员', 'dtpro'));
        echo '</span>';
        
        echo '<div class="user-balance">';
        echo '<span class="balance-label">' . __('余额：', 'dtpro') . '</span>';
        echo '<span class="balance-amount">' . dtpro_format_price($balance) . '</span>';
        echo '</div>';
        
        echo '<div class="user-quick-links">';
        echo '<a href="' . esc_url(get_permalink(get_page_by_path('user-center'))) . '">';
        echo __('用户中心', 'dtpro') . '</a>';
        echo '<a href="' . esc_url(get_permalink(get_page_by_path('recharge'))) . '">';
        echo __('充值', 'dtpro') . '</a>';
        echo '</div>';
        echo '</div>';
        
        echo $args['after_widget'];
    }
    
    public function form($instance) {
        $title = !empty($instance['title']) ? $instance['title'] : __('用户信息', 'dtpro');
        ?>
        <p>
            <label for="<?php echo $this->get_field_id('title'); ?>"><?php _e('标题：', 'dtpro'); ?></label>
            <input class="widefat" id="<?php echo $this->get_field_id('title'); ?>" 
                   name="<?php echo $this->get_field_name('title'); ?>" type="text" 
                   value="<?php echo esc_attr($title); ?>">
        </p>
        <?php
    }
    
    public function update($new_instance, $old_instance) {
        $instance = array();
        $instance['title'] = !empty($new_instance['title']) ? strip_tags($new_instance['title']) : '';
        return $instance;
    }
}

class DTPro_Affiliate_Widget extends WP_Widget {
    
    public function __construct() {
        parent::__construct(
            'dtpro_affiliate',
            __('DTPro 推广中心', 'dtpro'),
            array('description' => __('显示推广链接和佣金信息', 'dtpro'))
        );
    }
    
    public function widget($args, $instance) {
        if (!is_user_logged_in()) {
            return;
        }
        
        echo $args['before_widget'];
        
        if (!empty($instance['title'])) {
            echo $args['before_title'] . apply_filters('widget_title', $instance['title']) . $args['after_title'];
        }
        
        $user_id = get_current_user_id();
        $affiliate_code = get_user_meta($user_id, 'dtpro_affiliate_code', true);
        
        if (!$affiliate_code) {
            $affiliate_code = 'U' . $user_id . substr(md5($user_id . time()), 0, 8);
            update_user_meta($user_id, 'dtpro_affiliate_code', $affiliate_code);
        }
        
        $affiliate_url = home_url('/?ref=' . $affiliate_code);
        $commission = get_user_meta($user_id, 'dtpro_affiliate_commission', true) ?: 0;
        
        echo '<div class="affiliate-widget">';
        echo '<p class="commission-amount">';
        echo __('可提现佣金：', 'dtpro');
        echo '<strong>' . dtpro_format_price($commission) . '</strong>';
        echo '</p>';
        
        echo '<input type="text" readonly value="' . esc_url($affiliate_url) . '" class="affiliate-url">';
        echo '<button class="btn btn-sm btn-primary copy-btn" onclick="copyAffiliateLink()">';
        echo __('复制链接', 'dtpro');
        echo '</button>';
        
        echo '<a href="' . esc_url(get_permalink(get_page_by_path('affiliate'))) . '" class="btn btn-sm">';
        echo __('查看详情', 'dtpro');
        echo '</a>';
        echo '</div>';
        
        echo $args['after_widget'];
    }
    
    public function form($instance) {
        $title = !empty($instance['title']) ? $instance['title'] : __('推广中心', 'dtpro');
        ?>
        <p>
            <label for="<?php echo $this->get_field_id('title'); ?>"><?php _e('标题：', 'dtpro'); ?></label>
            <input class="widefat" id="<?php echo $this->get_field_id('title'); ?>" 
                   name="<?php echo $this->get_field_name('title'); ?>" type="text" 
                   value="<?php echo esc_attr($title); ?>">
        </p>
        <?php
    }
    
    public function update($new_instance, $old_instance) {
        $instance = array();
        $instance['title'] = !empty($new_instance['title']) ? strip_tags($new_instance['title']) : '';
        return $instance;
    }
}

function DTPro_Widgets() {
    return DTPro_Widgets::instance();
}
DTPro_Widgets();

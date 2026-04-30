<?php
/**
 * DTPro 订单系统类
 * 
 * @package DTPro
 */

if (!defined('ABSPATH')) {
    exit;
}

class DTPro_Order {
    
    private static $instance = null;
    
    public static function instance() {
        if (is_null(self::$instance)) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        add_action('init', array($this, 'register_order_status'));
        add_filter('wc_order_statuses', array($this, 'add_order_statuses'));
    }
    
    public function register_order_status() {
        register_post_status('wc-pending', array(
            'label' => __('待支付', 'dtpro'),
            'public' => true,
            'exclude_from_search' => false,
            'show_in_admin_all_list' => true,
            'show_in_admin_status_list' => true,
            'label_count' => _n_noop('待支付 <span class="count">(%s)</span>', '待支付 <span class="count">(%s)</span>'),
        ));
        
        register_post_status('wc-processing', array(
            'label' => __('处理中', 'dtpro'),
            'public' => true,
            'exclude_from_search' => false,
            'show_in_admin_all_list' => true,
            'show_in_admin_status_list' => true,
            'label_count' => _n_noop('处理中 <span class="count">(%s)</span>', '处理中 <span class="count">(%s)</span>'),
        ));
        
        register_post_status('wc-completed', array(
            'label' => __('已完成', 'dtpro'),
            'public' => true,
            'exclude_from_search' => false,
            'show_in_admin_all_list' => true,
            'show_in_admin_status_list' => true,
            'label_count' => _n_noop('已完成 <span class="count">(%s)</span>', '已完成 <span class="count">(%s)</span>'),
        ));
        
        register_post_status('wc-cancelled', array(
            'label' => __('已取消', 'dtpro'),
            'public' => true,
            'exclude_from_search' => false,
            'show_in_admin_all_list' => true,
            'show_in_admin_status_list' => true,
            'label_count' => _n_noop('已取消 <span class="count">(%s)</span>', '已取消 <span class="count">(%s)</span>'),
        ));
        
        register_post_status('wc-refunded', array(
            'label' => __('已退款', 'dtpro'),
            'public' => true,
            'exclude_from_search' => false,
            'show_in_admin_all_list' => true,
            'show_in_admin_status_list' => true,
            'label_count' => _n_noop('已退款 <span class="count">(%s)</span>', '已退款 <span class="count">(%s)</span>'),
        ));
    }
    
    public function add_order_statuses($statuses) {
        $new_statuses = array();
        
        foreach ($statuses as $key => $value) {
            $new_statuses[$key] = $value;
            
            if ($key === 'wc-pending') {
                $new_statuses['wc-processing'] = __('处理中', 'dtpro');
            }
        }
        
        return $new_statuses;
    }
    
    public function create_order($user_id, $items, $payment_method = 'balance') {
        $total_amount = 0;
        $order_items = array();
        
        foreach ($items as $item) {
            $product_id = $item['product_id'];
            $quantity = isset($item['quantity']) ? intval($item['quantity']) : 1;
            
            $product = get_post($product_id);
            if (!$product) {
                continue;
            }
            
            $price = floatval(get_post_meta($product_id, 'product_price', true));
            $discount = dtpro_get_membership_discount($user_id, $product_id);
            $final_price = $price * (1 - $discount / 100) * $quantity;
            
            $total_amount += $final_price;
            
            $order_items[] = array(
                'product_id' => $product_id,
                'product_name' => $product->post_title,
                'quantity' => $quantity,
                'price' => $price,
                'discount' => $discount,
                'final_price' => $final_price,
            );
        }
        
        if (empty($order_items)) {
            return false;
        }
        
        $order_number = 'ORD' . date('YmdHis') . $user_id . substr(uniqid(), -4);
        
        $order_data = array(
            'post_type' => 'order',
            'post_title' => $order_number,
            'post_status' => 'wc-pending',
            'post_author' => $user_id,
            'post_content' => '',
        );
        
        $order_id = wp_insert_post($order_data);
        
        if (!$order_id || is_wp_error($order_id)) {
            return false;
        }
        
        update_post_meta($order_id, 'order_items', $order_items);
        update_post_meta($order_id, 'order_total', $total_amount);
        update_post_meta($order_id, 'order_user_id', $user_id);
        update_post_meta($order_id, 'order_status', 'pending');
        update_post_meta($order_id, 'order_payment_method', $payment_method);
        update_post_meta($order_id, 'order_created', time());
        
        do_action('dtpro_order_created', $order_id, $user_id, $order_items);
        
        return $order_id;
    }
    
    public function get_order($order_id) {
        $order = get_post($order_id);
        
        if (!$order || $order->post_type !== 'order') {
            return null;
        }
        
        $order_data = array(
            'id' => $order->ID,
            'order_number' => $order->post_title,
            'status' => get_post_meta($order_id, 'order_status', true),
            'total' => floatval(get_post_meta($order_id, 'order_total', true)),
            'user_id' => get_post_meta($order_id, 'order_user_id', true),
            'items' => get_post_meta($order_id, 'order_items', true),
            'payment_method' => get_post_meta($order_id, 'order_payment_method', true),
            'payment_status' => get_post_meta($order_id, 'payment_status', true),
            'created' => get_post_meta($order_id, 'order_created', true),
            'completed' => get_post_meta($order_id, 'order_completed', true),
        );
        
        return $order_data;
    }
    
    public function get_user_orders($user_id, $args = array()) {
        $defaults = array(
            'posts_per_page' => 10,
            'paged' => 1,
            'status' => '',
            'orderby' => 'date',
            'order' => 'DESC',
        );
        
        $args = wp_parse_args($args, $defaults);
        
        $query_args = array(
            'post_type' => 'order',
            'post_status' => 'publish',
            'author' => $user_id,
            'posts_per_page' => $args['posts_per_page'],
            'paged' => $args['paged'],
            'orderby' => $args['orderby'],
            'order' => $args['order'],
        );
        
        if (!empty($args['status'])) {
            $query_args['meta_query'] = array(
                array(
                    'key' => 'order_status',
                    'value' => $args['status'],
                ),
            );
        }
        
        $orders = new WP_Query($query_args);
        
        $result = array();
        foreach ($orders->posts as $order) {
            $result[] = $this->get_order($order->ID);
        }
        
        return array(
            'orders' => $result,
            'total' => $orders->found_posts,
            'max_pages' => $orders->max_num_pages,
        );
    }
    
    public function update_order_status($order_id, $status) {
        $valid_statuses = array('pending', 'processing', 'completed', 'cancelled', 'refunded');
        
        if (!in_array($status, $valid_statuses)) {
            return false;
        }
        
        $order = get_post($order_id);
        if (!$order) {
            return false;
        }
        
        $post_status = 'wc-' . $status;
        wp_update_post(array(
            'ID' => $order_id,
            'post_status' => $post_status,
        ));
        
        update_post_meta($order_id, 'order_status', $status);
        
        if ($status === 'completed') {
            update_post_meta($order_id, 'order_completed', time());
            $this->process_delivery($order_id);
        }
        
        do_action('dtpro_order_status_changed', $order_id, $status);
        
        return true;
    }
    
    private function process_delivery($order_id) {
        $order = $this->get_order($order_id);
        
        if (!$order) {
            return;
        }
        
        $user_id = $order['user_id'];
        
        foreach ($order['items'] as $item) {
            $product_id = $item['product_id'];
            $delivery_type = get_post_meta($product_id, 'product_delivery_type', true);
            
            add_user_meta($user_id, 'dtpro_purchased_product', $product_id);
            add_user_meta($user_id, 'dtpro_purchase_time_' . $product_id, time());
            add_user_meta($user_id, 'dtpro_purchase_order_' . $product_id, $order_id);
            
            if ($delivery_type === 'instant') {
                $download_url = get_post_meta($product_id, 'product_download_url', true);
                add_user_meta($user_id, 'dtpro_download_url_' . $product_id, $download_url);
                
            } elseif ($delivery_type === 'card') {
                $cards = get_posts(array(
                    'post_type' => 'dtpro_card',
                    'posts_per_page' => $item['quantity'],
                    'meta_query' => array(
                        array('key' => 'card_product_id', 'value' => $product_id),
                        array('key' => 'card_status', 'value' => 'unused'),
                    ),
                ));
                
                foreach ($cards as $card) {
                    update_post_meta($card->ID, 'card_status', 'used');
                    update_post_meta($card->ID, 'card_user_id', $user_id);
                    update_post_meta($card->ID, 'card_order_id', $order_id);
                    update_post_meta($card->ID, 'card_used_time', time());
                    
                    $card_content = get_post_meta($card->ID, 'card_content', true);
                    add_user_meta($user_id, 'dtpro_card_' . $card->ID, $card_content);
                }
            }
            
            $sales = get_post_meta($product_id, 'product_sales', true) ?: 0;
            update_post_meta($product_id, 'product_sales', $sales + $item['quantity']);
        }
        
        do_action('dtpro_order_delivery_completed', $order_id, $user_id);
    }
    
    public function cancel_order($order_id) {
        $order = $this->get_order($order_id);
        
        if (!$order) {
            return false;
        }
        
        if ($order['status'] !== 'pending') {
            return false;
        }
        
        return $this->update_order_status($order_id, 'cancelled');
    }
    
    public function refund_order($order_id) {
        $order = $this->get_order($order_id);
        
        if (!$order) {
            return false;
        }
        
        $user_id = $order['user_id'];
        $amount = $order['total'];
        
        if ($order['payment_method'] === 'balance') {
            DTPro_Currency()->add_balance($user_id, $amount, 'refund', 
                                            sprintf(__('订单 %s 退款', 'dtpro'), $order['order_number']));
        }
        
        foreach ($order['items'] as $item) {
            delete_user_meta($user_id, 'dtpro_purchased_product', $item['product_id']);
            delete_user_meta($user_id, 'dtpro_download_url_' . $item['product_id']);
        }
        
        return $this->update_order_status($order_id, 'refunded');
    }
    
    public function apply_coupon($order_id, $coupon_code) {
        $coupon = get_posts(array(
            'post_type' => 'dtpro_coupon',
            'title' => $coupon_code,
            'posts_per_page' => 1,
        ));
        
        if (empty($coupon)) {
            return array(
                'success' => false,
                'message' => __('优惠券不存在', 'dtpro'),
            );
        }
        
        $coupon = $coupon[0];
        $coupon_id = $coupon->ID;
        
        $status = get_post_meta($coupon_id, 'coupon_status', true);
        if ($status !== 'active') {
            return array(
                'success' => false,
                'message' => __('优惠券已停用', 'dtpro'),
            );
        }
        
        $expire_time = get_post_meta($coupon_id, 'coupon_expire_time', true);
        if ($expire_time && $expire_time < time()) {
            return array(
                'success' => false,
                'message' => __('优惠券已过期', 'dtpro'),
            );
        }
        
        $usage_limit = get_post_meta($coupon_id, 'coupon_usage_limit', true);
        $used_count = get_post_meta($coupon_id, 'coupon_used_count', true) ?: 0;
        
        if ($usage_limit && $used_count >= $usage_limit) {
            return array(
                'success' => false,
                'message' => __('优惠券已被使用完', 'dtpro'),
            );
        }
        
        $order = $this->get_order($order_id);
        $min_amount = get_post_meta($coupon_id, 'coupon_min_amount', true);
        if ($min_amount && $order['total'] < $min_amount) {
            return array(
                'success' => false,
                'message' => sprintf(__('订单金额需达到 %s 才能使用此优惠券', 'dtpro'), dtpro_format_price($min_amount)),
            );
        }
        
        $discount_type = get_post_meta($coupon_id, 'coupon_discount_type', true);
        $discount_value = floatval(get_post_meta($coupon_id, 'coupon_discount_value', true));
        
        if ($discount_type === 'percent') {
            $discount = $order['total'] * ($discount_value / 100);
        } else {
            $discount = $discount_value;
        }
        
        $new_total = max(0, $order['total'] - $discount);
        
        update_post_meta($order_id, 'order_coupon_id', $coupon_id);
        update_post_meta($order_id, 'order_coupon_code', $coupon_code);
        update_post_meta($order_id, 'order_discount', $discount);
        update_post_meta($order_id, 'order_total', $new_total);
        
        update_post_meta($coupon_id, 'coupon_used_count', $used_count + 1);
        
        return array(
            'success' => true,
            'message' => __('优惠券已应用', 'dtpro'),
            'discount' => $discount,
            'new_total' => $new_total,
        );
    }
    
    public function get_order_stats($user_id = 0) {
        $args = array('post_type' => 'order', 'post_status' => 'publish', 'posts_per_page' => -1);
        
        if ($user_id > 0) {
            $args['author'] = $user_id;
        }
        
        $orders = get_posts($args);
        
        $stats = array(
            'total_orders' => count($orders),
            'total_spent' => 0,
            'pending_orders' => 0,
            'completed_orders' => 0,
        );
        
        foreach ($orders as $order) {
            $total = floatval(get_post_meta($order->ID, 'order_total', true));
            $status = get_post_meta($order->ID, 'order_status', true);
            
            $stats['total_spent'] += $total;
            
            if ($status === 'pending') {
                $stats['pending_orders']++;
            } elseif ($status === 'completed') {
                $stats['completed_orders']++;
            }
        }
        
        return $stats;
    }
}

function DTPro_Order() {
    return DTPro_Order::instance();
}
DTPro_Order();

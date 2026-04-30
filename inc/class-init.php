<?php
/**
 * DTPro AJAX 处理类
 * 
 * @package DTPro
 */

if (!defined('ABSPATH')) {
    exit;
}

class DTPro_AJAX {
    
    private static $instance = null;
    
    public static function instance() {
        if (is_null(self::$instance)) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        add_action('wp_ajax_dtpro_add_to_cart', array($this, 'add_to_cart'));
        add_action('wp_ajax_nopriv_dtpro_add_to_cart', array($this, 'add_to_cart'));
        
        add_action('wp_ajax_dtpro_remove_from_cart', array($this, 'remove_from_cart'));
        add_action('wp_ajax_nopriv_dtpro_remove_from_cart', array($this, 'remove_from_cart'));
        
        add_action('wp_ajax_dtpro_update_cart', array($this, 'update_cart'));
        add_action('wp_ajax_nopriv_dtpro_update_cart', array($this, 'update_cart'));
        
        add_action('wp_ajax_dtpro_create_order', array($this, 'create_order'));
        add_action('wp_ajax_nopriv_dtpro_create_order', array($this, 'create_order'));
        
        add_action('wp_ajax_dtpro_process_payment', array($this, 'process_payment'));
        add_action('wp_ajax_nopriv_dtpro_process_payment', array($this, 'process_payment'));
        
        add_action('wp_ajax_dtpro_recharge_balance', array($this, 'recharge_balance'));
        add_action('wp_ajax_nopriv_dtpro_recharge_balance', array($this, 'recharge_balance'));
        
        add_action('wp_ajax_dtpro_withdraw_commission', array($this, 'withdraw_commission'));
        add_action('wp_ajax_nopriv_dtpro_withdraw_commission', array($this, 'withdraw_commission'));
        
        add_action('wp_ajax_dtpro_check_coupon', array($this, 'check_coupon'));
        add_action('wp_ajax_nopriv_dtpro_check_coupon', array($this, 'check_coupon'));
        
        add_action('wp_ajax_dtpro_daily_sign', array($this, 'daily_sign'));
        add_action('wp_ajax_nopriv_dtpro_daily_sign', array($this, 'daily_sign'));
    }
    
    public function add_to_cart() {
        check_ajax_referer('dtpro_nonce', 'nonce');
        
        $product_id = isset($_POST['product_id']) ? intval($_POST['product_id']) : 0;
        
        if (!$product_id) {
            wp_send_json_error(array('message' => __('无效的商品ID', 'dtpro')));
        }
        
        $product = get_post($product_id);
        if (!$product || $product->post_type !== 'product') {
            wp_send_json_error(array('message' => __('商品不存在', 'dtpro')));
        }
        
        $cart = isset($_COOKIE['dtpro_cart']) ? json_decode(sanitize_text_field(wp_unslash($_COOKIE['dtpro_cart'])), true) : array();
        
        if (!in_array($product_id, $cart)) {
            $cart[] = $product_id;
        }
        
        setcookie('dtpro_cart', json_encode($cart), time() + 86400 * 30, '/');
        
        wp_send_json_success(array(
            'message' => __('商品已添加到购物车', 'dtpro'),
            'cart_count' => count($cart),
        ));
    }
    
    public function remove_from_cart() {
        check_ajax_referer('dtpro_nonce', 'nonce');
        
        $product_id = isset($_POST['product_id']) ? intval($_POST['product_id']) : 0;
        
        $cart = isset($_COOKIE['dtpro_cart']) ? json_decode(sanitize_text_field(wp_unslash($_COOKIE['dtpro_cart'])), true) : array();
        
        $cart = array_filter($cart, function($id) use ($product_id) {
            return $id !== $product_id;
        });
        
        $cart = array_values($cart);
        setcookie('dtpro_cart', json_encode($cart), time() + 86400 * 30, '/');
        
        wp_send_json_success(array(
            'message' => __('商品已从购物车移除', 'dtpro'),
            'cart_count' => count($cart),
        ));
    }
    
    public function update_cart() {
        check_ajax_referer('dtpro_nonce', 'nonce');
        
        $product_id = isset($_POST['product_id']) ? intval($_POST['product_id']) : 0;
        $quantity = isset($_POST['quantity']) ? intval($_POST['quantity']) : 1;
        
        $cart = isset($_COOKIE['dtpro_cart']) ? json_decode(sanitize_text_field(wp_unslash($_COOKIE['dtpro_cart'])), true) : array();
        
        if ($quantity <= 0) {
            $cart = array_filter($cart, function($id) use ($product_id) {
                return $id !== $product_id;
            });
        }
        
        $cart = array_values($cart);
        setcookie('dtpro_cart', json_encode($cart), time() + 86400 * 30, '/');
        
        wp_send_json_success(array(
            'message' => __('购物车已更新', 'dtpro'),
            'cart_count' => count($cart),
        ));
    }
    
    public function create_order() {
        check_ajax_referer('dtpro_nonce', 'nonce');
        
        if (!is_user_logged_in()) {
            wp_send_json_error(array('message' => __('请先登录', 'dtpro')));
        }
        
        $user_id = get_current_user_id();
        $cart = isset($_COOKIE['dtpro_cart']) ? json_decode(sanitize_text_field(wp_unslash($_COOKIE['dtpro_cart'])), true) : array();
        
        if (empty($cart)) {
            wp_send_json_error(array('message' => __('购物车为空', 'dtpro')));
        }
        
        $total_amount = 0;
        $order_items = array();
        
        foreach ($cart as $product_id) {
            $product = get_post($product_id);
            if (!$product) {
                continue;
            }
            
            $price = floatval(get_post_meta($product_id, 'product_price', true));
            $discount = dtpro_get_membership_discount($user_id, $product_id);
            $final_price = $price * (1 - $discount / 100);
            
            $total_amount += $final_price;
            $order_items[] = array(
                'product_id' => $product_id,
                'product_name' => $product->post_title,
                'price' => $price,
                'discount' => $discount,
                'final_price' => $final_price,
            );
        }
        
        $order_data = array(
            'post_type' => 'order',
            'post_title' => 'ORD-' . time() . '-' . $user_id,
            'post_status' => 'pending',
            'post_author' => $user_id,
        );
        
        $order_id = wp_insert_post($order_data);
        
        if ($order_id) {
            update_post_meta($order_id, 'order_items', $order_items);
            update_post_meta($order_id, 'order_total', $total_amount);
            update_post_meta($order_id, 'order_user_id', $user_id);
            update_post_meta($order_id, 'order_status', 'pending');
            update_post_meta($order_id, 'order_created', time());
            
            setcookie('dtpro_cart', '', time() - 3600, '/');
            
            wp_send_json_success(array(
                'message' => __('订单创建成功', 'dtpro'),
                'order_id' => $order_id,
                'order_total' => $total_amount,
            ));
        } else {
            wp_send_json_error(array('message' => __('订单创建失败', 'dtpro')));
        }
    }
    
    public function process_payment() {
        check_ajax_referer('dtpro_nonce', 'nonce');
        
        if (!is_user_logged_in()) {
            wp_send_json_error(array('message' => __('请先登录', 'dtpro')));
        }
        
        $order_id = isset($_POST['order_id']) ? intval($_POST['order_id']) : 0;
        $payment_method = isset($_POST['payment_method']) ? sanitize_text_field($_POST['payment_method']) : '';
        
        if (!$order_id || !$payment_method) {
            wp_send_json_error(array('message' => __('参数错误', 'dtpro')));
        }
        
        $order = get_post($order_id);
        if (!$order || $order->post_type !== 'order') {
            wp_send_json_error(array('message' => __('订单不存在', 'dtpro')));
        }
        
        $user_id = get_current_user_id();
        $total_amount = floatval(get_post_meta($order_id, 'order_total', true));
        $balance = dtpro_get_user_balance($user_id);
        
        if ($payment_method === 'balance') {
            if ($balance < $total_amount) {
                wp_send_json_error(array('message' => __('余额不足', 'dtpro')));
            }
            
            $new_balance = $balance - $total_amount;
            update_user_meta($user_id, 'dtpro_user_balance', $new_balance);
            
            $this->complete_order($order_id);
            
            $this->process_affiliate_commission($user_id, $total_amount);
            
            wp_send_json_success(array(
                'message' => __('支付成功', 'dtpro'),
                'new_balance' => $new_balance,
            ));
        } else {
            update_post_meta($order_id, 'payment_method', $payment_method);
            update_post_meta($order_id, 'payment_status', 'pending');
            
            $payment_url = $this->get_payment_url($payment_method, $order_id, $total_amount);
            
            wp_send_json_success(array(
                'message' => __('正在跳转到支付页面', 'dtpro'),
                'payment_url' => $payment_url,
            ));
        }
    }
    
    private function complete_order($order_id) {
        $order = get_post($order_id);
        $order_items = get_post_meta($order_id, 'order_items', true);
        $user_id = get_post_meta($order_id, 'order_user_id', true);
        
        wp_update_post(array(
            'ID' => $order_id,
            'post_status' => 'publish',
        ));
        
        update_post_meta($order_id, 'order_status', 'completed');
        update_post_meta($order_id, 'order_completed', time());
        
        foreach ($order_items as $item) {
            $this->deliver_product($user_id, $item['product_id']);
        }
        
        $affiliate_code = get_user_meta($user_id, 'dtpro_affiliate_code', true);
        if ($affiliate_code) {
            $affiliate_user_id = $this->get_affiliate_user_by_code($affiliate_code);
            if ($affiliate_user_id) {
                $commission = floatval(get_post_meta($order_id, 'order_total', true)) * 0.1;
                $current_commission = get_user_meta($affiliate_user_id, 'dtpro_affiliate_commission', true) ?: 0;
                update_user_meta($affiliate_user_id, 'dtpro_affiliate_commission', $current_commission + $commission);
            }
        }
    }
    
    private function deliver_product($user_id, $product_id) {
        $delivery_type = get_post_meta($product_id, 'product_delivery_type', true);
        
        if ($delivery_type === 'instant') {
            $download_url = get_post_meta($product_id, 'product_download_url', true);
            add_user_meta($user_id, 'dtpro_purchased_product', $product_id);
            add_user_meta($user_id, 'dtpro_purchased_' . $product_id . '_url', $download_url);
        } elseif ($delivery_type === 'card') {
            $cards = get_posts(array(
                'post_type' => 'dtpro_card',
                'posts_per_page' => 1,
                'meta_query' => array(
                    array('key' => 'card_product_id', 'value' => $product_id),
                    array('key' => 'card_status', 'value' => 'unused'),
                ),
            ));
            
            if (!empty($cards)) {
                $card = $cards[0];
                update_post_meta($card->ID, 'card_status', 'used');
                update_post_meta($card->ID, 'card_user_id', $user_id);
                update_post_meta($card->ID, 'card_used_time', time());
                
                add_user_meta($user_id, 'dtpro_purchased_card_' . $card->ID, $card->post_title);
            }
        }
    }
    
    private function process_affiliate_commission($user_id, $amount) {
        $affiliate_code = get_user_meta($user_id, 'dtpro_invited_by', true);
        
        if (!$affiliate_code) {
            return;
        }
        
        $affiliate_user_id = $this->get_affiliate_user_by_code($affiliate_code);
        if (!$affiliate_user_id) {
            return;
        }
        
        $commission_rate = floatval(get_option('dtpro_affiliate_rate', 0.1));
        $commission = $amount * $commission_rate;
        
        $current_commission = get_user_meta($affiliate_user_id, 'dtpro_affiliate_commission', true) ?: 0;
        update_user_meta($affiliate_user_id, 'dtpro_affiliate_commission', $current_commission + $commission);
        
        add_user_meta($affiliate_user_id, 'dtpro_commission_log', array(
            'user_id' => $user_id,
            'amount' => $amount,
            'commission' => $commission,
            'time' => time(),
        ));
    }
    
    private function get_affiliate_user_by_code($code) {
        $users = get_users(array(
            'meta_key' => 'dtpro_affiliate_code',
            'meta_value' => $code,
            'number' => 1,
        ));
        
        return !empty($users) ? $users[0]->ID : 0;
    }
    
    private function get_payment_url($method, $order_id, $amount) {
        $order = get_post($order_id);
        
        switch ($method) {
            case 'alipay':
                return home_url('/alipay/pay?order_id=' . $order_id);
            case 'wechat':
                return home_url('/wechat/pay?order_id=' . $order_id);
            case 'paypal':
                return home_url('/paypal/pay?order_id=' . $order_id);
            case 'usdt':
                return home_url('/usdt/pay?order_id=' . $order_id);
            default:
                return '#';
        }
    }
    
    public function recharge_balance() {
        check_ajax_referer('dtpro_nonce', 'nonce');
        
        if (!is_user_logged_in()) {
            wp_send_json_error(array('message' => __('请先登录', 'dtpro')));
        }
        
        $amount = isset($_POST['amount']) ? floatval($_POST['amount']) : 0;
        $payment_method = isset($_POST['payment_method']) ? sanitize_text_field($_POST['payment_method']) : '';
        $package_id = isset($_POST['package_id']) ? intval($_POST['package_id']) : 0;
        
        if ($amount <= 0) {
            wp_send_json_error(array('message' => __('充值金额必须大于0', 'dtpro')));
        }
        
        $user_id = get_current_user_id();
        $bonus = 0;
        
        if ($package_id) {
            $bonus_rate = get_post_meta($package_id, 'package_bonus_rate', true) ?: 0;
            $bonus = $amount * ($bonus_rate / 100);
        }
        
        $recharge_data = array(
            'user_id' => $user_id,
            'amount' => $amount,
            'bonus' => $bonus,
            'total' => $amount + $bonus,
            'payment_method' => $payment_method,
            'status' => 'pending',
            'created' => time(),
        );
        
        update_user_meta($user_id, 'dtpro_pending_recharge', $recharge_data);
        
        wp_send_json_success(array(
            'message' => __('正在跳转到支付页面', 'dtpro'),
            'payment_url' => $this->get_payment_url($payment_method, 'recharge_' . $user_id . '_' . time(), $amount),
        ));
    }
    
    public function withdraw_commission() {
        check_ajax_referer('dtpro_nonce', 'nonce');
        
        if (!is_user_logged_in()) {
            wp_send_json_error(array('message' => __('请先登录', 'dtpro')));
        }
        
        $amount = isset($_POST['amount']) ? floatval($_POST['amount']) : 0;
        $withdraw_method = isset($_POST['withdraw_method']) ? sanitize_text_field($_POST['withdraw_method']) : '';
        $account = isset($_POST['account']) ? sanitize_text_field($_POST['account']) : '';
        
        if ($amount <= 0) {
            wp_send_json_error(array('message' => __('提现金额必须大于0', 'dtpro')));
        }
        
        $user_id = get_current_user_id();
        $commission = get_user_meta($user_id, 'dtpro_affiliate_commission', true) ?: 0;
        
        if ($commission < $amount) {
            wp_send_json_error(array('message' => __('佣金余额不足', 'dtpro')));
        }
        
        $min_withdraw = floatval(get_option('dtpro_min_withdraw', 10));
        if ($amount < $min_withdraw) {
            wp_send_json_error(array('message' => sprintf(__('最低提现金额为 %s', 'dtpro'), dtpro_format_price($min_withdraw))));
        }
        
        $withdraw_data = array(
            'user_id' => $user_id,
            'amount' => $amount,
            'method' => $withdraw_method,
            'account' => $account,
            'status' => 'pending',
            'created' => time(),
        );
        
        $new_commission = $commission - $amount;
        update_user_meta($user_id, 'dtpro_affiliate_commission', $new_commission);
        update_user_meta($user_id, 'dtpro_withdraw_log', $withdraw_data);
        
        wp_send_json_success(array(
            'message' => __('提现申请已提交', 'dtpro'),
            'remaining_commission' => $new_commission,
        ));
    }
    
    public function check_coupon() {
        check_ajax_referer('dtpro_nonce', 'nonce');
        
        $code = isset($_POST['code']) ? sanitize_text_field($_POST['code']) : '';
        
        if (empty($code)) {
            wp_send_json_error(array('message' => __('请输入优惠券代码', 'dtpro')));
        }
        
        $coupon = get_posts(array(
            'post_type' => 'dtpro_coupon',
            'title' => $code,
            'posts_per_page' => 1,
        ));
        
        if (empty($coupon)) {
            wp_send_json_error(array('message' => __('优惠券不存在', 'dtpro')));
        }
        
        $coupon = $coupon[0];
        $status = get_post_meta($coupon->ID, 'coupon_status', true);
        $expire_time = get_post_meta($coupon->ID, 'coupon_expire_time', true);
        $usage_limit = get_post_meta($coupon->ID, 'coupon_usage_limit', true);
        $used_count = get_post_meta($coupon->ID, 'coupon_used_count', true) ?: 0;
        
        if ($status !== 'active') {
            wp_send_json_error(array('message' => __('优惠券已停用', 'dtpro')));
        }
        
        if ($expire_time && $expire_time < time()) {
            wp_send_json_error(array('message' => __('优惠券已过期', 'dtpro')));
        }
        
        if ($usage_limit && $used_count >= $usage_limit) {
            wp_send_json_error(array('message' => __('优惠券已被使用完', 'dtpro')));
        }
        
        $discount_type = get_post_meta($coupon->ID, 'coupon_discount_type', true);
        $discount_value = get_post_meta($coupon->ID, 'coupon_discount_value', true);
        
        wp_send_json_success(array(
            'message' => __('优惠券有效', 'dtpro'),
            'discount_type' => $discount_type,
            'discount_value' => $discount_value,
        ));
    }
    
    public function daily_sign() {
        check_ajax_referer('dtpro_nonce', 'nonce');
        
        if (!is_user_logged_in()) {
            wp_send_json_error(array('message' => __('请先登录', 'dtpro')));
        }
        
        $user_id = get_current_user_id();
        $last_sign = get_user_meta($user_id, 'dtpro_last_sign', true);
        $today = date('Y-m-d');
        
        if ($last_sign === $today) {
            wp_send_json_error(array('message' => __('今日已签到', 'dtpro')));
        }
        
        $sign_reward = floatval(get_option('dtpro_sign_reward', 1));
        
        $current_balance = dtpro_get_user_balance($user_id);
        $new_balance = $current_balance + $sign_reward;
        update_user_meta($user_id, 'dtpro_user_balance', $new_balance);
        update_user_meta($user_id, 'dtpro_last_sign', $today);
        
        $sign_days = intval(get_user_meta($user_id, 'dtpro_sign_days', true)) ?: 0;
        $sign_days++;
        update_user_meta($user_id, 'dtpro_sign_days', $sign_days);
        
        add_user_meta($user_id, 'dtpro_sign_log', array(
            'date' => $today,
            'reward' => $sign_reward,
            'days' => $sign_days,
        ));
        
        wp_send_json_success(array(
            'message' => sprintf(__('签到成功，获得 %s', 'dtpro'), dtpro_format_price($sign_reward)),
            'reward' => $sign_reward,
            'new_balance' => $new_balance,
            'sign_days' => $sign_days,
        ));
    }
}

function DTPro_AJAX() {
    return DTPro_AJAX::instance();
}
DTPro_AJAX();

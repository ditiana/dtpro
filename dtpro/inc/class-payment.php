<?php
/**
 * DTPro 支付系统类
 * 
 * @package DTPro
 */

if (!defined('ABSPATH')) {
    exit;
}

class DTPro_Payment {
    
    private static $instance = null;
    
    public static function instance() {
        if (is_null(self::$instance)) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        add_action('init', array($this, 'handle_payment_callback'));
        add_action('dtpro_payment_alipay_notify', array($this, 'alipay_notify'));
        add_action('dtpro_payment_wechat_notify', array($this, 'wechat_notify'));
        add_action('dtpro_payment_paypal_notify', array($this, 'paypal_notify'));
        add_action('dtpro_payment_usdt_notify', array($this, 'usdt_notify'));
    }
    
    public function get_payment_methods() {
        return array(
            'alipay' => array(
                'name' => __('支付宝', 'dtpro'),
                'icon' => 'fab fa-alipay',
                'color' => '#1677ff',
                'enabled' => get_option('dtpro_alipay_enabled', false),
            ),
            'wechat' => array(
                'name' => __('微信支付', 'dtpro'),
                'icon' => 'fab fa-weixin',
                'color' => '#07c160',
                'enabled' => get_option('dtpro_wechat_enabled', false),
            ),
            'paypal' => array(
                'name' => __('PayPal', 'dtpro'),
                'icon' => 'fab fa-paypal',
                'color' => '#003087',
                'enabled' => get_option('dtpro_paypal_enabled', false),
            ),
            'usdt' => array(
                'name' => __('USDT (TRC20)', 'dtpro'),
                'icon' => 'fab fa-bitcoin',
                'color' => '#f7931a',
                'enabled' => get_option('dtpro_usdt_enabled', false),
            ),
            'balance' => array(
                'name' => __('余额支付', 'dtpro'),
                'icon' => 'fas fa-wallet',
                'color' => '#722ed1',
                'enabled' => true,
            ),
        );
    }
    
    public function create_payment($order_id, $amount, $payment_method) {
        $order = get_post($order_id);
        if (!$order) {
            return false;
        }
        
        $user_id = get_post_meta($order_id, 'order_user_id', true);
        
        $payment_data = array(
            'order_id' => $order_id,
            'amount' => $amount,
            'payment_method' => $payment_method,
            'status' => 'pending',
            'created' => time(),
            'transaction_id' => $this->generate_transaction_id(),
        );
        
        update_post_meta($order_id, 'payment_data', $payment_data);
        update_post_meta($order_id, 'payment_method', $payment_method);
        
        return $payment_data['transaction_id'];
    }
    
    private function generate_transaction_id() {
        return 'TXN_' . date('YmdHis') . '_' . strtoupper(substr(md5(uniqid()), 0, 12));
    }
    
    public function handle_payment_callback() {
        if (!isset($_GET['payment_callback'])) {
            return;
        }
        
        $method = sanitize_text_field($_GET['payment_callback']);
        $order_id = isset($_GET['order_id']) ? intval($_GET['order_id']) : 0;
        
        do_action('dtpro_payment_' . $method . '_notify', $order_id);
    }
    
    public function alipay_notify($order_id) {
        if (empty($_POST)) {
            return;
        }
        
        $alipay_config = array(
            'partner' => get_option('dtpro_alipay_partner', ''),
            'key' => get_option('dtpro_alipay_key', ''),
            'seller_email' => get_option('dtpro_alipay_email', ''),
        );
        
        $trade_status = isset($_POST['trade_status']) ? $_POST['trade_status'] : '';
        
        if ($trade_status === 'TRADE_SUCCESS' || $trade_status === 'TRADE_FINISHED') {
            $this->complete_payment($order_id);
        }
    }
    
    public function wechat_notify($order_id) {
        $wechat_config = array(
            'mch_id' => get_option('dtpro_wechat_mch_id', ''),
            'api_key' => get_option('dtpro_wechat_api_key', ''),
        );
        
        $xml = file_get_contents('php://input');
        $data = $this->xml_to_array($xml);
        
        if ($data['return_code'] === 'SUCCESS' && $data['result_code'] === 'SUCCESS') {
            $this->complete_payment($order_id);
            
            echo '<xml><return_code><![CDATA[SUCCESS]]></return_code><return_msg><![CDATA[OK]]></return_msg></xml>';
        } else {
            echo '<xml><return_code><![CDATA[FAIL]]></return_code><return_msg><![CDATA[FAIL]]></return_msg></xml>';
        }
        exit;
    }
    
    public function paypal_notify($order_id) {
        $paypal_config = array(
            'business' => get_option('dtpro_paypal_email', ''),
            'return' => home_url('/checkout/?status=success&order_id=' . $order_id),
            'cancel_return' => home_url('/checkout/?status=cancel&order_id=' . $order_id),
        );
        
        if (isset($_POST['payment_status']) && $_POST['payment_status'] === 'Completed') {
            $this->complete_payment($order_id);
        }
    }
    
    public function usdt_notify($order_id) {
        $usdt_address = get_option('dtpro_usdt_address', '');
        
        if (isset($_POST['txid']) && !empty($_POST['txid'])) {
            $this->complete_payment($order_id);
        }
    }
    
    private function complete_payment($order_id) {
        $order = get_post($order_id);
        if (!$order || get_post_meta($order_id, 'order_status', true) === 'completed') {
            return;
        }
        
        $user_id = get_post_meta($order_id, 'order_user_id', true);
        $order_items = get_post_meta($order_id, 'order_items', true);
        
        wp_update_post(array(
            'ID' => $order_id,
            'post_status' => 'publish',
        ));
        
        update_post_meta($order_id, 'order_status', 'completed');
        update_post_meta($order_id, 'order_completed', time());
        update_post_meta($order_id, 'payment_status', 'completed');
        
        foreach ($order_items as $item) {
            $this->deliver_product($user_id, $item['product_id']);
            
            $sales = get_post_meta($item['product_id'], 'product_sales', true) ?: 0;
            update_post_meta($item['product_id'], 'product_sales', $sales + 1);
        }
        
        do_action('dtpro_payment_completed', $order_id, $user_id);
    }
    
    private function deliver_product($user_id, $product_id) {
        $delivery_type = get_post_meta($product_id, 'product_delivery_type', true);
        
        add_user_meta($user_id, 'dtpro_purchased_product', $product_id);
        add_user_meta($user_id, 'dtpro_purchase_time_' . $product_id, time());
        
        if ($delivery_type === 'instant') {
            $download_url = get_post_meta($product_id, 'product_download_url', true);
            add_user_meta($user_id, 'dtpro_download_url_' . $product_id, $download_url);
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
                
                $card_content = get_post_meta($card->ID, 'card_content', true);
                add_user_meta($user_id, 'dtpro_card_' . $card->ID, $card_content);
            }
        }
        
        do_action('dtpro_product_delivered', $user_id, $product_id);
    }
    
    public function refund_order($order_id, $amount = 0) {
        $order = get_post($order_id);
        if (!$order) {
            return false;
        }
        
        $original_amount = floatval(get_post_meta($order_id, 'order_total', true));
        $refund_amount = $amount > 0 ? $amount : $original_amount;
        
        $payment_method = get_post_meta($order_id, 'payment_method', true);
        
        if ($payment_method === 'balance') {
            $user_id = get_post_meta($order_id, 'order_user_id', true);
            $current_balance = dtpro_get_user_balance($user_id);
            $new_balance = $current_balance + $refund_amount;
            update_user_meta($user_id, 'dtpro_user_balance', $new_balance);
        }
        
        update_post_meta($order_id, 'order_status', 'refunded');
        update_post_meta($order_id, 'refund_amount', $refund_amount);
        update_post_meta($order_id, 'refund_time', time());
        
        do_action('dtpro_order_refunded', $order_id, $refund_amount);
        
        return true;
    }
    
    private function xml_to_array($xml) {
        $xml = simplexml_load_string($xml, 'SimpleXMLElement', LIBXML_NOCDATA);
        return json_decode(json_encode($xml), true);
    }
    
    public function get_payment_url($method, $order_id, $amount) {
        $order = get_post($order_id);
        
        switch ($method) {
            case 'alipay':
                return $this->get_alipay_url($order_id, $amount, $order->post_title);
            case 'wechat':
                return $this->get_wechat_url($order_id, $amount);
            case 'paypal':
                return $this->get_paypal_url($order_id, $amount);
            case 'usdt':
                return $this->get_usdt_url($order_id, $amount);
            default:
                return '#';
        }
    }
    
    private function get_alipay_url($order_id, $amount, $subject) {
        $alipay_config = array(
            'partner' => get_option('dtpro_alipay_partner', ''),
            'key' => get_option('dtpro_alipay_key', ''),
            'seller_email' => get_option('dtpro_alipay_email', ''),
            'return_url' => home_url('/checkout/?status=success&order_id=' . $order_id),
            'notify_url' => home_url('/?payment_callback=alipay&order_id=' . $order_id),
        );
        
        return add_query_arg(array(
            'order_id' => $order_id,
            'amount' => $amount,
        ), home_url('/alipay/pay'));
    }
    
    private function get_wechat_url($order_id, $amount) {
        $wechat_config = array(
            'mch_id' => get_option('dtpro_wechat_mch_id', ''),
            'api_key' => get_option('dtpro_wechat_api_key', ''),
            'appid' => get_option('dtpro_wechat_appid', ''),
        );
        
        return add_query_arg(array(
            'order_id' => $order_id,
            'amount' => $amount,
        ), home_url('/wechat/pay'));
    }
    
    private function get_paypal_url($order_id, $amount) {
        $paypal_config = array(
            'business' => get_option('dtpro_paypal_email', ''),
            'return' => home_url('/checkout/?status=success&order_id=' . $order_id),
            'cancel_return' => home_url('/checkout/?status=cancel&order_id=' . $order_id),
            'notify_url' => home_url('/?payment_callback=paypal&order_id=' . $order_id),
        );
        
        $url = 'https://www.paypal.com/cgi-bin/webscr?cmd=_xclick';
        $url .= '&business=' . urlencode($paypal_config['business']);
        $url .= '&item_name=' . urlencode('Order #' . $order_id);
        $url .= '&amount=' . $amount;
        $url .= '&currency_code=' . dtpro_get_currency_code();
        $url .= '&return=' . urlencode($paypal_config['return']);
        $url .= '&cancel_return=' . urlencode($paypal_config['cancel_return']);
        
        return $url;
    }
    
    private function get_usdt_url($order_id, $amount) {
        $usdt_address = get_option('dtpro_usdt_address', '');
        
        return add_query_arg(array(
            'order_id' => $order_id,
            'amount' => $amount,
            'address' => $usdt_address,
        ), home_url('/usdt/pay'));
    }
}

function DTPro_Payment() {
    return DTPro_Payment::instance();
}
DTPro_Payment();

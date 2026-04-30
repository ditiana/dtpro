<?php
/**
 * DTPro 站内币系统类
 * 
 * @package DTPro
 */

if (!defined('ABSPATH')) {
    exit;
}

class DTPro_Currency {
    
    private static $instance = null;
    
    public static function instance() {
        if (is_null(self::$instance)) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        add_action('init', array($this, 'handle_recharge_callback'));
    }
    
    public function get_available_currencies() {
        return array(
            'CNY' => array(
                'code' => 'CNY',
                'name' => __('人民币', 'dtpro'),
                'symbol' => '¥',
                'rate' => 1,
            ),
            'USD' => array(
                'code' => 'USD',
                'name' => __('美元', 'dtpro'),
                'symbol' => '$',
                'rate' => 7.2,
            ),
            'EUR' => array(
                'code' => 'EUR',
                'name' => __('欧元', 'dtpro'),
                'symbol' => '€',
                'rate' => 7.8,
            ),
            'GBP' => array(
                'code' => 'GBP',
                'name' => __('英镑', 'dtpro'),
                'symbol' => '£',
                'rate' => 9.1,
            ),
        );
    }
    
    public function get_current_currency() {
        $currency = get_option('dtpro_currency', 'CNY');
        $currencies = $this->get_available_currencies();
        
        return $currencies[$currency] ?? $currencies['CNY'];
    }
    
    public function format_price($amount, $currency = null) {
        if (!$currency) {
            $currency = $this->get_current_currency();
        }
        
        return $currency['symbol'] . number_format($amount, 2);
    }
    
    public function convert_currency($amount, $from = 'CNY', $to = 'CNY') {
        $currencies = $this->get_available_currencies();
        
        if (!isset($currencies[$from]) || !isset($currencies[$to])) {
            return $amount;
        }
        
        $amount_in_cny = $amount / $currencies[$from]['rate'];
        $amount_in_to = $amount_in_cny * $currencies[$to]['rate'];
        
        return $amount_in_to;
    }
    
    public function add_balance($user_id, $amount, $type = 'recharge', $note = '') {
        $current_balance = dtpro_get_user_balance($user_id);
        $new_balance = $current_balance + $amount;
        
        update_user_meta($user_id, 'dtpro_user_balance', $new_balance);
        
        $this->add_balance_log($user_id, $amount, 'add', $type, $note);
        
        do_action('dtpro_balance_added', $user_id, $amount, $new_balance);
        
        return $new_balance;
    }
    
    public function deduct_balance($user_id, $amount, $type = 'purchase', $note = '') {
        $current_balance = dtpro_get_user_balance($user_id);
        
        if ($current_balance < $amount) {
            return false;
        }
        
        $new_balance = $current_balance - $amount;
        update_user_meta($user_id, 'dtpro_user_balance', $new_balance);
        
        $this->add_balance_log($user_id, $amount, 'deduct', $type, $note);
        
        do_action('dtpro_balance_deducted', $user_id, $amount, $new_balance);
        
        return $new_balance;
    }
    
    public function add_balance_log($user_id, $amount, $action, $type, $note) {
        $log = array(
            'user_id' => $user_id,
            'amount' => $amount,
            'action' => $action,
            'type' => $type,
            'note' => $note,
            'balance_before' => dtpro_get_user_balance($user_id),
            'balance_after' => $action === 'add' ? 
                               dtpro_get_user_balance($user_id) - $amount : 
                               dtpro_get_user_balance($user_id) + $amount,
            'time' => time(),
        );
        
        add_user_meta($user_id, 'dtpro_balance_log', $log);
    }
    
    public function get_balance_logs($user_id, $limit = 20) {
        $logs = get_user_meta($user_id, 'dtpro_balance_log', false);
        
        $logs = array_reverse($logs);
        
        if ($limit > 0) {
            $logs = array_slice($logs, 0, $limit);
        }
        
        return $logs;
    }
    
    public function get_recharge_packages() {
        $packages = get_posts(array(
            'post_type' => 'dtpro_recharge_package',
            'posts_per_page' => -1,
            'orderby' => 'meta_value_num',
            'meta_key' => 'package_amount',
            'order' => 'ASC',
            'post_status' => 'publish',
        ));
        
        $result = array();
        foreach ($packages as $package) {
            $result[] = array(
                'id' => $package->ID,
                'name' => $package->post_title,
                'amount' => floatval(get_post_meta($package->ID, 'package_amount', true)),
                'bonus_rate' => floatval(get_post_meta($package->ID, 'package_bonus_rate', true)),
                'bonus' => floatval(get_post_meta($package->ID, 'package_amount', true)) * 
                          floatval(get_post_meta($package->ID, 'package_bonus_rate', true)) / 100,
            );
        }
        
        if (empty($result)) {
            $default_packages = array(
                array('id' => 0, 'name' => __('10元', 'dtpro'), 'amount' => 10, 'bonus_rate' => 0, 'bonus' => 0),
                array('id' => 0, 'name' => __('50元', 'dtpro'), 'amount' => 50, 'bonus_rate' => 5, 'bonus' => 2.5),
                array('id' => 0, 'name' => __('100元', 'dtpro'), 'amount' => 100, 'bonus_rate' => 10, 'bonus' => 10),
                array('id' => 0, 'name' => __('200元', 'dtpro'), 'amount' => 200, 'bonus_rate' => 12, 'bonus' => 24),
                array('id' => 0, 'name' => __('500元', 'dtpro'), 'amount' => 500, 'bonus_rate' => 15, 'bonus' => 75),
            );
            return $default_packages;
        }
        
        return $result;
    }
    
    public function process_recharge($user_id, $amount, $payment_method) {
        $packages = $this->get_recharge_packages();
        $bonus = 0;
        $package_id = 0;
        
        foreach ($packages as $package) {
            if (abs($package['amount'] - $amount) < 0.01) {
                $bonus = $package['bonus'];
                $package_id = $package['id'];
                break;
            }
        }
        
        if (!isset($_COOKIE['dtpro_recharge_package_' . $amount])) {
            $bonus = $amount * 0.1;
        }
        
        $total_amount = $amount + $bonus;
        
        $recharge_data = array(
            'user_id' => $user_id,
            'amount' => $amount,
            'bonus' => $bonus,
            'total' => $total_amount,
            'package_id' => $package_id,
            'payment_method' => $payment_method,
            'status' => 'pending',
            'created' => time(),
        );
        
        update_user_meta($user_id, 'dtpro_pending_recharge', $recharge_data);
        
        do_action('dtpro_recharge_initiated', $user_id, $amount, $bonus, $payment_method);
        
        return $recharge_data;
    }
    
    public function complete_recharge($user_id, $recharge_id = null) {
        if (!$recharge_id) {
            $recharge_data = get_user_meta($user_id, 'dtpro_pending_recharge', true);
        } else {
            $recharge_data = get_user_meta($user_id, 'dtpro_recharge_' . $recharge_id, true);
        }
        
        if (!$recharge_data || $recharge_data['status'] !== 'pending') {
            return false;
        }
        
        $this->add_balance($user_id, $recharge_data['total'], 'recharge', 
                          sprintf(__('充值 %s，获得赠送 %s', 'dtpro'), 
                                 $recharge_data['amount'], $recharge_data['bonus']));
        
        $recharge_data['status'] = 'completed';
        $recharge_data['completed'] = time();
        
        add_user_meta($user_id, 'dtpro_recharge_log', $recharge_data);
        
        delete_user_meta($user_id, 'dtpro_pending_recharge');
        
        do_action('dtpro_recharge_completed', $user_id, $recharge_data);
        
        return true;
    }
    
    public function handle_recharge_callback() {
        if (!isset($_GET['recharge_callback'])) {
            return;
        }
        
        $method = sanitize_text_field($_GET['recharge_callback']);
        
        switch ($method) {
            case 'alipay':
                $this->handle_alipay_recharge_callback();
                break;
            case 'wechat':
                $this->handle_wechat_recharge_callback();
                break;
            case 'paypal':
                $this->handle_paypal_recharge_callback();
                break;
            case 'usdt':
                $this->handle_usdt_recharge_callback();
                break;
        }
    }
    
    private function handle_alipay_recharge_callback() {
        $trade_status = isset($_POST['trade_status']) ? $_POST['trade_status'] : '';
        
        if ($trade_status === 'TRADE_SUCCESS' || $trade_status === 'TRADE_FINISHED') {
            $user_id = isset($_POST['out_trade_no']) ? intval($_POST['out_trade_no']) : 0;
            if ($user_id > 0) {
                $this->complete_recharge($user_id);
            }
        }
    }
    
    private function handle_wechat_recharge_callback() {
        $xml = file_get_contents('php://input');
        $data = $this->xml_to_array($xml);
        
        if ($data['return_code'] === 'SUCCESS' && $data['result_code'] === 'SUCCESS') {
            $user_id = isset($data['attach']) ? intval($data['attach']) : 0;
            if ($user_id > 0) {
                $this->complete_recharge($user_id);
            }
            
            echo '<xml><return_code><![CDATA[SUCCESS]]></return_code><return_msg><![CDATA[OK]]></return_msg></xml>';
        } else {
            echo '<xml><return_code><![CDATA[FAIL]]></return_code><return_msg><![CDATA[FAIL]]></return_msg></xml>';
        }
        exit;
    }
    
    private function handle_paypal_recharge_callback() {
        if (isset($_POST['payment_status']) && $_POST['payment_status'] === 'Completed') {
            $custom = isset($_POST['custom']) ? intval($_POST['custom']) : 0;
            if ($custom > 0) {
                $this->complete_recharge($custom);
            }
        }
    }
    
    private function handle_usdt_recharge_callback() {
        if (isset($_POST['txid']) && !empty($_POST['txid'])) {
            $user_id = isset($_POST['user_id']) ? intval($_POST['user_id']) : 0;
            if ($user_id > 0) {
                $this->complete_recharge($user_id);
            }
        }
    }
    
    private function xml_to_array($xml) {
        $xml = simplexml_load_string($xml, 'SimpleXMLElement', LIBXML_NOCDATA);
        return json_decode(json_encode($xml), true);
    }
    
    public function get_recharge_history($user_id, $limit = 20) {
        $logs = get_user_meta($user_id, 'dtpro_recharge_log', false);
        
        $logs = array_reverse($logs);
        
        if ($limit > 0) {
            $logs = array_slice($logs, 0, $limit);
        }
        
        return $logs;
    }
    
    public function get_daily_sign_config() {
        return array(
            'enabled' => get_option('dtpro_sign_enabled', true),
            'reward' => floatval(get_option('dtpro_sign_reward', 1)),
            'continuous_bonus' => get_option('dtpro_sign_continuous_bonus', false),
            'continuous_days' => intval(get_option('dtpro_sign_continuous_days', 7)),
            'continuous_reward' => floatval(get_option('dtpro_sign_continuous_reward', 5)),
        );
    }
    
    public function daily_sign($user_id) {
        $config = $this->get_daily_sign_config();
        
        if (!$config['enabled']) {
            return array(
                'success' => false,
                'message' => __('签到功能已关闭', 'dtpro'),
            );
        }
        
        $last_sign = get_user_meta($user_id, 'dtpro_last_sign', true);
        $today = date('Y-m-d');
        
        if ($last_sign === $today) {
            return array(
                'success' => false,
                'message' => __('今日已签到', 'dtpro'),
            );
        }
        
        $sign_days = intval(get_user_meta($user_id, 'dtpro_sign_days', true)) ?: 0;
        $sign_days++;
        
        $reward = $config['reward'];
        
        if ($config['continuous_bonus'] && $sign_days % $config['continuous_days'] === 0) {
            $reward += $config['continuous_reward'];
        }
        
        $this->add_balance($user_id, $reward, 'sign', sprintf(__('每日签到奖励（连续 %d 天）', 'dtpro'), $sign_days));
        
        update_user_meta($user_id, 'dtpro_last_sign', $today);
        update_user_meta($user_id, 'dtpro_sign_days', $sign_days);
        
        add_user_meta($user_id, 'dtpro_sign_log', array(
            'date' => $today,
            'reward' => $reward,
            'days' => $sign_days,
            'time' => time(),
        ));
        
        do_action('dtpro_daily_sign_completed', $user_id, $sign_days, $reward);
        
        return array(
            'success' => true,
            'message' => sprintf(__('签到成功，获得 %s', 'dtpro'), dtpro_format_price($reward)),
            'reward' => $reward,
            'sign_days' => $sign_days,
            'new_balance' => dtpro_get_user_balance($user_id),
        );
    }
}

function DTPro_Currency() {
    return DTPro_Currency::instance();
}
DTPro_Currency();

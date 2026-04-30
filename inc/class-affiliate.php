<?php
/**
 * DTPro 推广分销系统类
 * 
 * @package DTPro
 */

if (!defined('ABSPATH')) {
    exit;
}

class DTPro_Affiliate {
    
    private static $instance = null;
    
    public static function instance() {
        if (is_null(self::$instance)) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        add_action('user_register', array($this, 'bind_affiliate'));
        add_action('wp_ajax_dtpro_process_withdraw', array($this, 'process_withdraw'));
    }
    
    public function get_affiliate_config() {
        return array(
            'enabled' => get_option('dtpro_affiliate_enabled', true),
            'commission_rate' => floatval(get_option('dtpro_affiliate_rate', 10)),
            'min_withdraw' => floatval(get_option('dtpro_min_withdraw', 10)),
            'max_withdraw' => floatval(get_option('dtpro_max_withdraw', 10000)),
            'withdraw_methods' => get_option('dtpro_withdraw_methods', array('alipay', 'wechat', 'bank')),
        );
    }
    
    public function get_user_affiliate_code($user_id) {
        $code = get_user_meta($user_id, 'dtpro_affiliate_code', true);
        
        if (!$code) {
            $code = 'U' . $user_id . substr(md5($user_id . time()), 0, 8);
            update_user_meta($user_id, 'dtpro_affiliate_code', $code);
        }
        
        return $code;
    }
    
    public function get_affiliate_url($user_id) {
        $code = $this->get_user_affiliate_code($user_id);
        return home_url('/?ref=' . $code);
    }
    
    public function bind_affiliate($user_id) {
        if (!isset($_COOKIE['dtpro_affiliate_ref'])) {
            return;
        }
        
        $ref_code = sanitize_text_field($_COOKIE['dtpro_affiliate_ref']);
        
        $affiliate_users = get_users(array(
            'meta_key' => 'dtpro_affiliate_code',
            'meta_value' => $ref_code,
            'number' => 1,
        ));
        
        if (empty($affiliate_users)) {
            return;
        }
        
        $affiliate_user_id = $affiliate_users[0]->ID;
        
        if ($affiliate_user_id === $user_id) {
            return;
        }
        
        update_user_meta($user_id, 'dtpro_invited_by', $ref_code);
        update_user_meta($user_id, 'dtpro_invited_by_user', $affiliate_user_id);
        update_user_meta($user_id, 'dtpro_invited_time', time());
        
        $invite_reward = floatval(get_option('dtpro_invite_reward', 0));
        if ($invite_reward > 0) {
            $affiliate_commission = get_user_meta($affiliate_user_id, 'dtpro_affiliate_commission', true) ?: 0;
            update_user_meta($affiliate_user_id, 'dtpro_affiliate_commission', $affiliate_commission + $invite_reward);
            
            add_user_meta($affiliate_user_id, 'dtpro_invite_reward_log', array(
                'user_id' => $user_id,
                'reward' => $invite_reward,
                'time' => time(),
            ));
        }
        
        $referrals = get_user_meta($affiliate_user_id, 'dtpro_referrals', true) ?: array();
        $referrals[] = $user_id;
        update_user_meta($affiliate_user_id, 'dtpro_referrals', $referrals);
        
        do_action('dtpro_affiliate_binding', $user_id, $affiliate_user_id, $ref_code);
    }
    
    public function process_commission($user_id, $order_amount) {
        $config = $this->get_affiliate_config();
        
        if (!$config['enabled']) {
            return;
        }
        
        $ref_code = get_user_meta($user_id, 'dtpro_invited_by', true);
        if (!$ref_code) {
            return;
        }
        
        $affiliate_users = get_users(array(
            'meta_key' => 'dtpro_affiliate_code',
            'meta_value' => $ref_code,
            'number' => 1,
        ));
        
        if (empty($affiliate_users)) {
            return;
        }
        
        $affiliate_user_id = $affiliate_users[0]->ID;
        $commission_rate = $this->get_commission_rate($affiliate_user_id);
        $commission = $order_amount * ($commission_rate / 100);
        
        $current_commission = get_user_meta($affiliate_user_id, 'dtpro_affiliate_commission', true) ?: 0;
        $new_commission = $current_commission + $commission;
        update_user_meta($affiliate_user_id, 'dtpro_affiliate_commission', $new_commission);
        
        add_user_meta($affiliate_user_id, 'dtpro_commission_log', array(
            'user_id' => $user_id,
            'order_amount' => $order_amount,
            'commission_rate' => $commission_rate,
            'commission' => $commission,
            'time' => time(),
        ));
        
        do_action('dtpro_commission_added', $affiliate_user_id, $user_id, $commission);
    }
    
    private function get_commission_rate($user_id) {
        $custom_rate = get_user_meta($user_id, 'dtpro_custom_commission_rate', true);
        if ($custom_rate !== '') {
            return floatval($custom_rate);
        }
        
        $membership_level = dtpro_get_user_membership_level($user_id);
        $config = $this->get_affiliate_config();
        
        $level_rates = array(
            'normal' => $config['commission_rate'],
            'vip' => $config['commission_rate'] * 1.5,
            'permanent' => $config['commission_rate'] * 2,
        );
        
        return $level_rates[$membership_level] ?? $config['commission_rate'];
    }
    
    public function get_user_commission($user_id) {
        $commission = get_user_meta($user_id, 'dtpro_affiliate_commission', true) ?: 0;
        $withdrawn = get_user_meta($user_id, 'dtpro_withdrawn_commission', true) ?: 0;
        $total_earned = get_user_meta($user_id, 'dtpro_total_earned_commission', true) ?: 0;
        
        return array(
            'available' => floatval($commission),
            'withdrawn' => floatval($withdrawn),
            'total_earned' => floatval($total_earned),
        );
    }
    
    public function get_commission_logs($user_id, $limit = 20) {
        $logs = get_user_meta($user_id, 'dtpro_commission_log', false);
        
        $logs = array_reverse($logs);
        
        if ($limit > 0) {
            $logs = array_slice($logs, 0, $limit);
        }
        
        return $logs;
    }
    
    public function request_withdraw($user_id, $amount, $method, $account_info) {
        $config = $this->get_affiliate_config();
        
        if (!$config['enabled']) {
            return array(
                'success' => false,
                'message' => __('推广功能已关闭', 'dtpro'),
            );
        }
        
        if ($amount < $config['min_withdraw']) {
            return array(
                'success' => false,
                'message' => sprintf(__('最低提现金额为 %s', 'dtpro'), dtpro_format_price($config['min_withdraw'])),
            );
        }
        
        if ($amount > $config['max_withdraw']) {
            return array(
                'success' => false,
                'message' => sprintf(__('最高提现金额为 %s', 'dtpro'), dtpro_format_price($config['max_withdraw'])),
            );
        }
        
        $commission = $this->get_user_commission($user_id);
        
        if ($commission['available'] < $amount) {
            return array(
                'success' => false,
                'message' => __('可提现佣金不足', 'dtpro'),
            );
        }
        
        if (!in_array($method, $config['withdraw_methods'])) {
            return array(
                'success' => false,
                'message' => __('不支持的提现方式', 'dtpro'),
            );
        }
        
        $withdraw_data = array(
            'user_id' => $user_id,
            'amount' => $amount,
            'method' => $method,
            'account_info' => $account_info,
            'status' => 'pending',
            'created' => time(),
            'ip' => $_SERVER['REMOTE_ADDR'] ?? '',
        );
        
        update_user_meta($user_id, 'dtpro_pending_withdraw', $withdraw_data);
        
        $new_commission = $commission['available'] - $amount;
        update_user_meta($user_id, 'dtpro_affiliate_commission', $new_commission);
        
        do_action('dtpro_withdraw_requested', $user_id, $amount, $method);
        
        return array(
            'success' => true,
            'message' => __('提现申请已提交', 'dtpro'),
            'remaining_commission' => $new_commission,
        );
    }
    
    public function process_withdraw() {
        check_ajax_referer('dtpro_nonce', 'nonce');
        
        if (!is_user_logged_in()) {
            wp_send_json_error(array('message' => __('请先登录', 'dtpro')));
        }
        
        $user_id = get_current_user_id();
        $amount = isset($_POST['amount']) ? floatval($_POST['amount']) : 0;
        $method = isset($_POST['method']) ? sanitize_text_field($_POST['method']) : '';
        $account = isset($_POST['account']) ? sanitize_text_field($_POST['account']) : '';
        
        $result = $this->request_withdraw($user_id, $amount, $method, $account);
        
        if ($result['success']) {
            wp_send_json_success($result);
        } else {
            wp_send_json_error($result);
        }
    }
    
    public function get_referrals($user_id) {
        $referrals = get_user_meta($user_id, 'dtpro_referrals', true) ?: array();
        
        $referral_data = array();
        foreach ($referrals as $referral_id) {
            $user = get_userdata($referral_id);
            if ($user) {
                $referral_data[] = array(
                    'id' => $referral_id,
                    'name' => $user->display_name,
                    'email' => $user->user_email,
                    'registered' => get_user_meta($referral_id, 'dtpro_invited_time', true),
                    'membership' => dtpro_get_user_membership_level($referral_id),
                );
            }
        }
        
        return $referral_data;
    }
    
    public function get_affiliate_stats($user_id) {
        $referrals = $this->get_referrals($user_id);
        $commission = $this->get_user_commission($user_id);
        $commission_logs = $this->get_commission_logs($user_id);
        
        $total_referrals = count($referrals);
        $active_referrals = 0;
        $total_sales = 0;
        
        foreach ($referrals as $referral) {
            $user_orders = get_posts(array(
                'post_type' => 'order',
                'post_status' => 'publish',
                'author' => $referral['id'],
                'posts_per_page' => -1,
            ));
            
            if (count($user_orders) > 0) {
                $active_referrals++;
                foreach ($user_orders as $order) {
                    $total_sales += floatval(get_post_meta($order->ID, 'order_total', true));
                }
            }
        }
        
        return array(
            'total_referrals' => $total_referrals,
            'active_referrals' => $active_referrals,
            'total_sales' => $total_sales,
            'available_commission' => $commission['available'],
            'total_earned' => $commission['total_earned'],
            'total_withdrawn' => $commission['withdrawn'],
            'commission_logs' => $commission_logs,
        );
    }
    
    public function calculate_earnings($user_id, $period = 'all') {
        $logs = $this->get_commission_logs($user_id, -1);
        
        if ($period !== 'all') {
            $now = time();
            $period_start = 0;
            
            switch ($period) {
                case 'today':
                    $period_start = strtotime('today');
                    break;
                case 'week':
                    $period_start = strtotime('-1 week');
                    break;
                case 'month':
                    $period_start = strtotime('-1 month');
                    break;
                case 'year':
                    $period_start = strtotime('-1 year');
                    break;
            }
            
            $logs = array_filter($logs, function($log) use ($period_start) {
                return isset($log['time']) && $log['time'] >= $period_start;
            });
        }
        
        $total = 0;
        foreach ($logs as $log) {
            $total += $log['commission'] ?? 0;
        }
        
        return $total;
    }
}

function DTPro_Affiliate() {
    return DTPro_Affiliate::instance();
}
DTPro_Affiliate();

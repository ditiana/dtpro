<?php
/**
 * DTPro 会员系统类
 * 
 * @package DTPro
 */

if (!defined('ABSPATH')) {
    exit;
}

class DTPro_Membership {
    
    private static $instance = null;
    
    public static function instance() {
        if (is_null(self::$instance)) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        add_action('init', array($this, 'check_membership_expiry'));
        add_action('dtpro_membership_expiry_notice', array($this, 'send_expiry_notice'));
        
        add_action('show_user_profile', array($this, 'add_membership_fields'));
        add_action('edit_user_profile', array($this, 'add_membership_fields'));
        add_action('personal_options_update', array($this, 'save_membership_fields'));
        add_action('edit_user_profile_update', array($this, 'save_membership_fields'));
    }
    
    public function get_membership_levels() {
        return array(
            'normal' => array(
                'id' => 'normal',
                'name' => __('普通会员', 'dtpro'),
                'discount' => 0,
                'price' => 0,
                'icon' => 'fas fa-user',
                'color' => '#6c757d',
            ),
            'vip' => array(
                'id' => 'vip',
                'name' => __('VIP会员', 'dtpro'),
                'discount' => floatval(get_option('dtpro_vip_discount', 15)),
                'price' => floatval(get_option('dtpro_vip_price', 99)),
                'duration' => intval(get_option('dtpro_vip_duration', 30)),
                'icon' => 'fas fa-crown',
                'color' => '#ffd700',
            ),
            'permanent' => array(
                'id' => 'permanent',
                'name' => __('永久会员', 'dtpro'),
                'discount' => floatval(get_option('dtpro_permanent_discount', 30)),
                'price' => floatval(get_option('dtpro_permanent_price', 299)),
                'duration' => 0,
                'icon' => 'fas fa-gem',
                'color' => '#e74c3c',
            ),
        );
    }
    
    public function get_user_membership($user_id) {
        $level = get_user_meta($user_id, 'dtpro_membership_level', true) ?: 'normal';
        $expire = get_user_meta($user_id, 'dtpro_membership_expire', true);
        $levels = $this->get_membership_levels();
        
        $membership = array(
            'level' => $level,
            'name' => $levels[$level]['name'] ?? __('普通会员', 'dtpro'),
            'discount' => $levels[$level]['discount'] ?? 0,
            'expire' => $expire,
            'is_expired' => ($level === 'vip' && $expire && $expire < time()),
        );
        
        return $membership;
    }
    
    public function upgrade_membership($user_id, $level, $duration = 0) {
        $levels = $this->get_membership_levels();
        
        if (!isset($levels[$level])) {
            return false;
        }
        
        if ($level === 'vip') {
            $expire = time() + ($duration > 0 ? $duration : $levels['vip']['duration']) * 86400;
            update_user_meta($user_id, 'dtpro_membership_expire', $expire);
        } elseif ($level === 'permanent') {
            delete_user_meta($user_id, 'dtpro_membership_expire');
        }
        
        update_user_meta($user_id, 'dtpro_membership_level', $level);
        update_user_meta($user_id, 'dtpro_membership_upgraded', time());
        
        $this->add_membership_badge($user_id, $level);
        
        do_action('dtpro_membership_upgraded', $user_id, $level);
        
        return true;
    }
    
    public function renew_membership($user_id, $duration) {
        $current_expire = get_user_meta($user_id, 'dtpro_membership_expire', true);
        $new_expire = max($current_expire, time()) + $duration * 86400;
        
        update_user_meta($user_id, 'dtpro_membership_expire', $new_expire);
        update_user_meta($user_id, 'dtpro_membership_renewed', time());
        
        do_action('dtpro_membership_renewed', $user_id, $duration, $new_expire);
        
        return true;
    }
    
    public function check_membership_expiry() {
        $vip_users = get_users(array(
            'meta_key' => 'dtpro_membership_level',
            'meta_value' => 'vip',
        ));
        
        foreach ($vip_users as $user) {
            $expire = get_user_meta($user->ID, 'dtpro_membership_expire', true);
            
            if ($expire && $expire < time()) {
                $this->expire_membership($user->ID);
            } elseif ($expire && $expire - time() <= 3 * 86400) {
                $this->send_expiry_notice($user->ID);
            }
        }
    }
    
    public function expire_membership($user_id) {
        update_user_meta($user_id, 'dtpro_membership_level', 'normal');
        delete_user_meta($user_id, 'dtpro_membership_expire');
        
        do_action('dtpro_membership_expired', $user_id);
    }
    
    public function send_expiry_notice($user_id) {
        $last_notice = get_user_meta($user_id, 'dtpro_expiry_notice_sent', true);
        
        if ($last_notice && (time() - $last_notice) < 86400) {
            return;
        }
        
        $user = get_userdata($user_id);
        $expire = get_user_meta($user_id, 'dtpro_membership_expire', true);
        $days_left = ceil(($expire - time()) / 86400);
        
        $subject = sprintf(__('【%s】您的VIP会员即将到期', 'dtpro'), get_bloginfo('name'));
        $message = sprintf(
            __('尊敬的用户 %s，您的VIP会员将在 %d 天后到期。为了不影响您的特权，请及时续费。', 'dtpro'),
            $user->display_name,
            $days_left
        );
        
        wp_mail($user->user_email, $subject, $message);
        
        update_user_meta($user_id, 'dtpro_expiry_notice_sent', time());
    }
    
    public function add_membership_fields($user) {
        if (!current_user_can('manage_options')) {
            return;
        }
        ?>
        <h3><?php _e('DTPro 会员信息', 'dtpro'); ?></h3>
        <table class="form-table">
            <tr>
                <th><label for="dtpro_membership_level"><?php _e('会员等级', 'dtpro'); ?></label></th>
                <td>
                    <select name="dtpro_membership_level" id="dtpro_membership_level">
                        <option value="normal" <?php selected(get_user_meta($user->ID, 'dtpro_membership_level', true), 'normal'); ?>>
                            <?php _e('普通会员', 'dtpro'); ?>
                        </option>
                        <option value="vip" <?php selected(get_user_meta($user->ID, 'dtpro_membership_level', true), 'vip'); ?>>
                            <?php _e('VIP会员', 'dtpro'); ?>
                        </option>
                        <option value="permanent" <?php selected(get_user_meta($user->ID, 'dtpro_membership_level', true), 'permanent'); ?>>
                            <?php _e('永久会员', 'dtpro'); ?>
                        </option>
                    </select>
                </td>
            </tr>
            <tr>
                <th><label for="dtpro_membership_expire"><?php _e('VIP到期时间', 'dtpro'); ?></label></th>
                <td>
                    <input type="text" name="dtpro_membership_expire" id="dtpro_membership_expire" 
                           value="<?php echo esc_attr(get_user_meta($user->ID, 'dtpro_membership_expire', true)); ?>" 
                           class="regular-text">
                    <p class="description"><?php _e('Unix时间戳格式', 'dtpro'); ?></p>
                </td>
            </tr>
            <tr>
                <th><label for="dtpro_user_balance"><?php _e('用户余额', 'dtpro'); ?></label></th>
                <td>
                    <input type="number" step="0.01" name="dtpro_user_balance" id="dtpro_user_balance" 
                           value="<?php echo esc_attr(get_user_meta($user->ID, 'dtpro_user_balance', true) ?: 0); ?>" 
                           class="regular-text">
                </td>
            </tr>
            <tr>
                <th><label for="dtpro_affiliate_commission"><?php _e('推广佣金', 'dtpro'); ?></label></th>
                <td>
                    <input type="number" step="0.01" name="dtpro_affiliate_commission" id="dtpro_affiliate_commission" 
                           value="<?php echo esc_attr(get_user_meta($user->ID, 'dtpro_affiliate_commission', true) ?: 0); ?>" 
                           class="regular-text">
                </td>
            </tr>
        </table>
        <?php
    }
    
    public function save_membership_fields($user_id) {
        if (!current_user_can('edit_user', $user_id)) {
            return false;
        }
        
        if (isset($_POST['dtpro_membership_level'])) {
            $level = sanitize_text_field($_POST['dtpro_membership_level']);
            update_user_meta($user_id, 'dtpro_membership_level', $level);
        }
        
        if (isset($_POST['dtpro_membership_expire'])) {
            $expire = intval($_POST['dtpro_membership_expire']);
            update_user_meta($user_id, 'dtpro_membership_expire', $expire);
        }
        
        if (isset($_POST['dtpro_user_balance'])) {
            $balance = floatval($_POST['dtpro_user_balance']);
            update_user_meta($user_id, 'dtpro_user_balance', $balance);
        }
        
        if (isset($_POST['dtpro_affiliate_commission'])) {
            $commission = floatval($_POST['dtpro_affiliate_commission']);
            update_user_meta($user_id, 'dtpro_affiliate_commission', $commission);
        }
        
        return true;
    }
    
    public function add_membership_badge($user_id, $level) {
        $badges = get_user_meta($user_id, 'dtpro_badges', true) ?: array();
        
        $badge_id = 'membership_' . $level;
        if (!in_array($badge_id, $badges)) {
            $badges[] = $badge_id;
            update_user_meta($user_id, 'dtpro_badges', $badges);
        }
    }
    
    public function get_user_discount($user_id, $product_id = 0) {
        $membership = $this->get_user_membership($user_id);
        $discount = $membership['discount'];
        
        if ($product_id && $discount > 0) {
            $product_discount = get_post_meta($product_id, 'product_' . $membership['level'] . '_discount', true);
            if ($product_discount !== '') {
                $discount = floatval($product_discount);
            }
        }
        
        return $discount;
    }
    
    public function can_access_content($user_id, $content_id) {
        $required_level = get_post_meta($content_id, 'content_access_level', true);
        
        if (!$required_level || $required_level === 'normal') {
            return true;
        }
        
        $membership = $this->get_user_membership($user_id);
        $levels_order = array('normal', 'vip', 'permanent');
        
        $user_level_index = array_search($membership['level'], $levels_order);
        $required_level_index = array_search($required_level, $levels_order);
        
        return $user_level_index !== false && $required_level_index !== false && $user_level_index >= $required_level_index;
    }
    
    public function get_membership_packages() {
        $packages = array();
        
        $vip_price = floatval(get_option('dtpro_vip_price', 99));
        $vip_duration = intval(get_option('dtpro_vip_duration', 30));
        $packages[] = array(
            'name' => __('月度VIP', 'dtpro'),
            'level' => 'vip',
            'price' => $vip_price,
            'duration' => $vip_duration,
            'description' => sprintf(__('享受 %d 天VIP特权', 'dtpro'), $vip_duration),
        );
        
        $quarterly_price = floatval(get_option('dtpro_vip_quarterly_price', 259));
        if ($quarterly_price > 0) {
            $packages[] = array(
                'name' => __('季度VIP', 'dtpro'),
                'level' => 'vip',
                'price' => $quarterly_price,
                'duration' => 90,
                'description' => __('享受 90 天VIP特权', 'dtpro'),
            );
        }
        
        $yearly_price = floatval(get_option('dtpro_vip_yearly_price', 899));
        if ($yearly_price > 0) {
            $packages[] = array(
                'name' => __('年度VIP', 'dtpro'),
                'level' => 'vip',
                'price' => $yearly_price,
                'duration' => 365,
                'description' => __('享受 365 天VIP特权', 'dtpro'),
            );
        }
        
        $permanent_price = floatval(get_option('dtpro_permanent_price', 299));
        $packages[] = array(
            'name' => __('永久会员', 'dtpro'),
            'level' => 'permanent',
            'price' => $permanent_price,
            'duration' => 0,
            'description' => __('永久享受VIP特权', 'dtpro'),
        );
        
        return $packages;
    }
    
    public function purchase_membership($user_id, $package) {
        $user_balance = dtpro_get_user_balance($user_id);
        
        if ($user_balance < $package['price']) {
            return array(
                'success' => false,
                'message' => __('余额不足，请先充值', 'dtpro'),
            );
        }
        
        $new_balance = $user_balance - $package['price'];
        update_user_meta($user_id, 'dtpro_user_balance', $new_balance);
        
        $this->upgrade_membership($user_id, $package['level'], $package['duration']);
        
        $current_membership = get_user_meta($user_id, 'dtpro_membership_level', true);
        if ($current_membership === $package['level']) {
            if ($package['level'] === 'vip') {
                $this->renew_membership($user_id, $package['duration']);
            }
        }
        
        add_user_meta($user_id, 'dtpro_membership_purchase', array(
            'package' => $package,
            'price' => $package['price'],
            'time' => time(),
        ));
        
        do_action('dtpro_membership_purchased', $user_id, $package);
        
        return array(
            'success' => true,
            'message' => __('会员升级成功', 'dtpro'),
            'new_balance' => $new_balance,
        );
    }
}

function DTPro_Membership() {
    return DTPro_Membership::instance();
}
DTPro_Membership();

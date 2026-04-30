<?php
/**
 * DTPro 推广中心页面模板
 * 
 * @package DTPro
 */

if (!defined('ABSPATH')) {
    exit;
}

get_header();

if (!is_user_logged_in()) {
    wp_redirect(wp_login_url(get_permalink()));
    exit;
}

$user_id = get_current_user_id();
$stats = DTPro_Affiliate()->get_affiliate_stats($user_id);
$config = DTPro_Affiliate()->get_affiliate_config();
$affiliate_url = DTPro_Affiliate()->get_affiliate_url($user_id);
?>

<main class="site-main affiliate-center">
    <div class="container">
        <h1 class="page-title"><?php esc_html_e('推广中心', 'dtpro'); ?></h1>
        
        <div class="affiliate-overview">
            <div class="overview-card balance">
                <i class="fas fa-wallet"></i>
                <div class="overview-info">
                    <h3><?php echo dtpro_format_price($stats['available_commission']); ?></h3>
                    <p><?php esc_html_e('可提现佣金', 'dtpro'); ?></p>
                </div>
            </div>
            
            <div class="overview-card total">
                <i class="fas fa-coins"></i>
                <div class="overview-info">
                    <h3><?php echo dtpro_format_price($stats['total_earned']); ?></h3>
                    <p><?php esc_html_e('累计收益', 'dtpro'); ?></p>
                </div>
            </div>
            
            <div class="overview-card referrals">
                <i class="fas fa-users"></i>
                <div class="overview-info">
                    <h3><?php echo esc_html($stats['total_referrals']); ?></h3>
                    <p><?php esc_html_e('推广用户', 'dtpro'); ?></p>
                </div>
            </div>
            
            <div class="overview-card sales">
                <i class="fas fa-shopping-cart"></i>
                <div class="overview-info">
                    <h3><?php echo dtpro_format_price($stats['total_sales']); ?></h3>
                    <p><?php esc_html_e('推广订单', 'dtpro'); ?></p>
                </div>
            </div>
        </div>
        
        <div class="affiliate-promotion">
            <h2><?php esc_html_e('推广链接', 'dtpro'); ?></h2>
            <div class="promotion-url">
                <input type="text" readonly value="<?php echo esc_url($affiliate_url); ?>" id="affiliate-url">
                <button class="btn btn-primary" onclick="copyToClipboard('affiliate-url')">
                    <i class="fas fa-copy"></i>
                    <?php esc_html_e('复制链接', 'dtpro'); ?>
                </button>
            </div>
            <div class="promotion-qrcode">
                <img src="https://api.qrserver.com/v1/create-qr-code/?size=150x150&data=<?php echo urlencode($affiliate_url); ?>" 
                     alt="<?php esc_attr_e('推广二维码', 'dtpro'); ?>">
            </div>
            <p class="promotion-info">
                <?php printf(
                    esc_html__('分享您的推广链接，好友通过链接注册并消费，您将获得订单金额的 %s%% 作为佣金奖励', 'dtpro'),
                    $config['commission_rate']
                ); ?>
            </p>
        </div>
        
        <div class="affiliate-referrals">
            <h2><?php esc_html_e('推广用户', 'dtpro'); ?></h2>
            <?php
            $referrals = DTPro_Affiliate()->get_referrals($user_id);
            
            if (!empty($referrals)) :
            ?>
                <table class="referrals-table">
                    <thead>
                        <tr>
                            <th><?php esc_html_e('用户', 'dtpro'); ?></th>
                            <th><?php esc_html_e('注册时间', 'dtpro'); ?></th>
                            <th><?php esc_html_e('会员等级', 'dtpro'); ?></th>
                            <th><?php esc_html_e('消费金额', 'dtpro'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($referrals as $referral) : ?>
                            <?php
                            $user_orders = DTPro_Order()->get_user_orders($referral['id'], array('status' => 'completed'));
                            $spent = 0;
                            foreach ($user_orders['orders'] as $order) {
                                $spent += $order['total'];
                            }
                            ?>
                            <tr>
                                <td>
                                    <div class="user-cell">
                                        <span class="user-name"><?php echo esc_html($referral['name']); ?></span>
                                    </div>
                                </td>
                                <td><?php echo date('Y-m-d H:i', $referral['registered']); ?></td>
                                <td>
                                    <span class="member-badge <?php echo esc_attr($referral['membership']); ?>">
                                        <?php
                                        $level_names = array(
                                            'normal' => __('普通', 'dtpro'),
                                            'vip' => __('VIP', 'dtpro'),
                                            'permanent' => __('永久', 'dtpro'),
                                        );
                                        echo esc_html($level_names[$referral['membership']] ?? __('普通', 'dtpro'));
                                        ?>
                                    </span>
                                </td>
                                <td><?php echo dtpro_format_price($spent); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else : ?>
                <p class="no-data"><?php esc_html_e('暂无推广用户', 'dtpro'); ?></p>
            <?php endif; ?>
        </div>
        
        <div class="affiliate-commission">
            <h2><?php esc_html_e('佣金记录', 'dtpro'); ?></h2>
            <?php
            $commission_logs = DTPro_Affiliate()->get_commission_logs($user_id, 50);
            
            if (!empty($commission_logs)) :
            ?>
                <table class="commission-table">
                    <thead>
                        <tr>
                            <th><?php esc_html_e('时间', 'dtpro'); ?></th>
                            <th><?php esc_html_e('用户', 'dtpro'); ?></th>
                            <th><?php esc_html_e('订单金额', 'dtpro'); ?></th>
                            <th><?php esc_html_e('佣金比例', 'dtpro'); ?></th>
                            <th><?php esc_html_e('佣金', 'dtpro'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($commission_logs as $log) : ?>
                            <?php
                            $referred_user = get_userdata($log['user_id']);
                            ?>
                            <tr>
                                <td><?php echo date('Y-m-d H:i', $log['time']); ?></td>
                                <td><?php echo esc_html($referred_user->display_name ?? 'N/A'); ?></td>
                                <td><?php echo dtpro_format_price($log['order_amount']); ?></td>
                                <td><?php echo esc_html($log['commission_rate']); ?>%</td>
                                <td class="commission-amount">+<?php echo dtpro_format_price($log['commission']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else : ?>
                <p class="no-data"><?php esc_html_e('暂无佣金记录', 'dtpro'); ?></p>
            <?php endif; ?>
        </div>
        
        <?php if ($stats['available_commission'] >= $config['min_withdraw']) : ?>
            <div class="affiliate-withdraw">
                <h2><?php esc_html_e('申请提现', 'dtpro'); ?></h2>
                <form method="post" class="withdraw-form" id="withdraw-form">
                    <div class="form-row">
                        <div class="form-group">
                            <label><?php esc_html_e('提现金额', 'dtpro'); ?></label>
                            <input type="number" name="withdraw_amount" step="0.01" 
                                   min="<?php echo esc_attr($config['min_withdraw']); ?>"
                                   max="<?php echo esc_attr($stats['available_commission']); ?>"
                                   value="<?php echo esc_attr($stats['available_commission']); ?>" required>
                            <small><?php echo sprintf(esc_html__('最低提现金额：%s', 'dtpro'), dtpro_format_price($config['min_withdraw'])); ?></small>
                        </div>
                        <div class="form-group">
                            <label><?php esc_html_e('提现方式', 'dtpro'); ?></label>
                            <select name="withdraw_method" required>
                                <?php foreach ($config['withdraw_methods'] as $method) : ?>
                                    <option value="<?php echo esc_attr($method); ?>">
                                        <?php
                                        $method_names = array(
                                            'alipay' => __('支付宝', 'dtpro'),
                                            'wechat' => __('微信支付', 'dtpro'),
                                            'bank' => __('银行卡', 'dtpro'),
                                        );
                                        echo esc_html($method_names[$method] ?? $method);
                                        ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="form-group">
                        <label><?php esc_html_e('收款账户信息', 'dtpro'); ?></label>
                        <textarea name="withdraw_account" rows="3" required 
                                  placeholder="<?php esc_attr_e('请输入您的收款账户信息', 'dtpro'); ?>"></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary btn-lg">
                        <i class="fas fa-paper-plane"></i>
                        <?php esc_html_e('提交提现申请', 'dtpro'); ?>
                    </button>
                </form>
            </div>
        <?php else : ?>
            <div class="withdraw-info">
                <p>
                    <?php printf(
                        esc_html__('可提现金额不足。最低提现金额为 %s，当前可提现 %s', 'dtpro'),
                        dtpro_format_price($config['min_withdraw']),
                        dtpro_format_price($stats['available_commission'])
                    ); ?>
                </p>
            </div>
        <?php endif; ?>
    </div>
</main>

<?php
get_footer();

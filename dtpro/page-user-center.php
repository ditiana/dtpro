<?php
/**
 * DTPro 用户中心页面模板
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
$user = wp_get_current_user();
$tab = isset($_GET['tab']) ? sanitize_text_field($_GET['tab']) : 'dashboard';
?>

<main class="site-main user-center">
    <div class="container">
        <div class="user-center-layout clearfix">
            <aside class="user-sidebar">
                <div class="user-profile">
                    <div class="user-avatar">
                        <?php echo get_avatar($user_id, 100); ?>
                    </div>
                    <h3 class="user-name"><?php echo esc_html($user->display_name); ?></h3>
                    <span class="member-badge <?php echo esc_attr(dtpro_get_user_membership_level($user_id)); ?>">
                        <?php
                        $level_names = array(
                            'normal' => __('普通会员', 'dtpro'),
                            'vip' => __('VIP会员', 'dtpro'),
                            'permanent' => __('永久会员', 'dtpro'),
                        );
                        echo esc_html($level_names[dtpro_get_user_membership_level($user_id)] ?? __('普通会员', 'dtpro'));
                        ?>
                    </span>
                </div>
                
                <nav class="user-nav">
                    <a href="<?php echo esc_url(add_query_arg('tab', 'dashboard')); ?>" 
                       class="<?php echo $tab === 'dashboard' ? 'active' : ''; ?>">
                        <i class="fas fa-home"></i>
                        <?php esc_html_e('仪表盘', 'dtpro'); ?>
                    </a>
                    <a href="<?php echo esc_url(add_query_arg('tab', 'orders')); ?>" 
                       class="<?php echo $tab === 'orders' ? 'active' : ''; ?>">
                        <i class="fas fa-shopping-bag"></i>
                        <?php esc_html_e('我的订单', 'dtpro'); ?>
                    </a>
                    <a href="<?php echo esc_url(add_query_arg('tab', 'balance')); ?>" 
                       class="<?php echo $tab === 'balance' ? 'active' : ''; ?>">
                        <i class="fas fa-wallet"></i>
                        <?php esc_html_e('余额充值', 'dtpro'); ?>
                    </a>
                    <a href="<?php echo esc_url(add_query_arg('tab', 'purchases')); ?>" 
                       class="<?php echo $tab === 'purchases' ? 'active' : ''; ?>">
                        <i class="fas fa-box-open"></i>
                        <?php esc_html_e('已购买', 'dtpro'); ?>
                    </a>
                    <a href="<?php echo esc_url(add_query_arg('tab', 'membership')); ?>" 
                       class="<?php echo $tab === 'membership' ? 'active' : ''; ?>">
                        <i class="fas fa-crown"></i>
                        <?php esc_html_e('会员中心', 'dtpro'); ?>
                    </a>
                    <a href="<?php echo esc_url(add_query_arg('tab', 'affiliate')); ?>" 
                       class="<?php echo $tab === 'affiliate' ? 'active' : ''; ?>">
                        <i class="fas fa-gift"></i>
                        <?php esc_html_e('推广中心', 'dtpro'); ?>
                    </a>
                    <a href="<?php echo esc_url(add_query_arg('tab', 'settings')); ?>" 
                       class="<?php echo $tab === 'settings' ? 'active' : ''; ?>">
                        <i class="fas fa-cog"></i>
                        <?php esc_html_e('账号设置', 'dtpro'); ?>
                    </a>
                </nav>
            </aside>
            
            <div class="user-content">
                <?php if ($tab === 'dashboard') : ?>
                    <div class="dashboard-section">
                        <h2><?php esc_html_e('欢迎回来', 'dtpro'); ?>, <?php echo esc_html($user->display_name); ?>!</h2>
                        
                        <div class="stats-grid">
                            <div class="stat-card">
                                <i class="fas fa-wallet"></i>
                                <div class="stat-info">
                                    <h3><?php echo dtpro_format_price(dtpro_get_user_balance($user_id)); ?></h3>
                                    <p><?php esc_html_e('账户余额', 'dtpro'); ?></p>
                                </div>
                            </div>
                            
                            <?php
                            $orders = DTPro_Order()->get_user_orders($user_id, array('status' => 'completed'));
                            $total_spent = 0;
                            foreach ($orders['orders'] as $order) {
                                $total_spent += $order['total'];
                            }
                            ?>
                            <div class="stat-card">
                                <i class="fas fa-shopping-bag"></i>
                                <div class="stat-info">
                                    <h3><?php echo esc_html($orders['total']); ?></h3>
                                    <p><?php esc_html_e('已完成订单', 'dtpro'); ?></p>
                                </div>
                            </div>
                            
                            <?php
                            $purchases = get_user_meta($user_id, 'dtpro_purchased_product', false);
                            $affiliate = DTPro_Affiliate()->get_user_commission($user_id);
                            ?>
                            <div class="stat-card">
                                <i class="fas fa-box-open"></i>
                                <div class="stat-info">
                                    <h3><?php echo count($purchases); ?></h3>
                                    <p><?php esc_html_e('已购买商品', 'dtpro'); ?></p>
                                </div>
                            </div>
                            
                            <div class="stat-card">
                                <i class="fas fa-gift"></i>
                                <div class="stat-info">
                                    <h3><?php echo dtpro_format_price($affiliate['available']); ?></h3>
                                    <p><?php esc_html_e('可提现佣金', 'dtpro'); ?></p>
                                </div>
                            </div>
                        </div>
                        
                        <?php echo do_shortcode('[dtpro_sign_button]'); ?>
                    </div>
                    
                <?php elseif ($tab === 'orders') : ?>
                    <div class="orders-section">
                        <h2><?php esc_html_e('我的订单', 'dtpro'); ?></h2>
                        
                        <?php
                        $all_orders = DTPro_Order()->get_user_orders($user_id, array('posts_per_page' => 20));
                        
                        if (!empty($all_orders['orders'])) :
                        ?>
                            <table class="order-table">
                                <thead>
                                    <tr>
                                        <th><?php esc_html_e('订单号', 'dtpro'); ?></th>
                                        <th><?php esc_html_e('商品', 'dtpro'); ?></th>
                                        <th><?php esc_html_e('金额', 'dtpro'); ?></th>
                                        <th><?php esc_html_e('状态', 'dtpro'); ?></th>
                                        <th><?php esc_html_e('时间', 'dtpro'); ?></th>
                                        <th><?php esc_html_e('操作', 'dtpro'); ?></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($all_orders['orders'] as $order) : ?>
                                        <tr>
                                            <td><?php echo esc_html($order['order_number']); ?></td>
                                            <td>
                                                <?php foreach ($order['items'] as $item) : ?>
                                                    <div><?php echo esc_html($item['product_name']); ?></div>
                                                <?php endforeach; ?>
                                            </td>
                                            <td><?php echo dtpro_format_price($order['total']); ?></td>
                                            <td>
                                                <span class="order-status <?php echo esc_attr($order['status']); ?>">
                                                    <?php
                                                    $status_names = array(
                                                        'pending' => __('待支付', 'dtpro'),
                                                        'processing' => __('处理中', 'dtpro'),
                                                        'completed' => __('已完成', 'dtpro'),
                                                        'cancelled' => __('已取消', 'dtpro'),
                                                        'refunded' => __('已退款', 'dtpro'),
                                                    );
                                                    echo esc_html($status_names[$order['status']] ?? $order['status']);
                                                    ?>
                                                </span>
                                            </td>
                                            <td><?php echo date('Y-m-d H:i', $order['created']); ?></td>
                                            <td>
                                                <?php if ($order['status'] === 'completed') : ?>
                                                    <button class="btn btn-sm btn-primary view-order" 
                                                            data-order-id="<?php echo esc_attr($order['id']); ?>">
                                                        <?php esc_html_e('查看', 'dtpro'); ?>
                                                    </button>
                                                <?php elseif ($order['status'] === 'pending') : ?>
                                                    <a href="<?php echo esc_url(add_query_arg('order_id', $order['id'], get_permalink(get_page_by_path('checkout')))); ?>" 
                                                       class="btn btn-sm btn-warning">
                                                        <?php esc_html_e('去支付', 'dtpro'); ?>
                                                    </a>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php else : ?>
                            <p class="no-data"><?php esc_html_e('暂无订单', 'dtpro'); ?></p>
                        <?php endif; ?>
                    </div>
                    
                <?php elseif ($tab === 'balance') : ?>
                    <div class="balance-section">
                        <h2><?php esc_html_e('余额充值', 'dtpro'); ?></h2>
                        
                        <div class="current-balance">
                            <p><?php esc_html_e('当前余额', 'dtpro'); ?></p>
                            <h3><?php echo dtpro_format_price(dtpro_get_user_balance($user_id)); ?></h3>
                        </div>
                        
                        <?php echo do_shortcode('[dtpro_recharge]'); ?>
                        
                        <div class="balance-history">
                            <h3><?php esc_html_e('充值记录', 'dtpro'); ?></h3>
                            <?php
                            $recharge_history = DTPro_Currency()->get_recharge_history($user_id, 10);
                            
                            if (!empty($recharge_history)) :
                            ?>
                                <table class="history-table">
                                    <thead>
                                        <tr>
                                            <th><?php esc_html_e('时间', 'dtpro'); ?></th>
                                            <th><?php esc_html_e('充值金额', 'dtpro'); ?></th>
                                            <th><?php esc_html_e('赠送', 'dtpro'); ?></th>
                                            <th><?php esc_html_e('支付方式', 'dtpro'); ?></th>
                                            <th><?php esc_html_e('状态', 'dtpro'); ?></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($recharge_history as $recharge) : ?>
                                            <tr>
                                                <td><?php echo date('Y-m-d H:i', $recharge['created']); ?></td>
                                                <td><?php echo dtpro_format_price($recharge['amount']); ?></td>
                                                <td><?php echo dtpro_format_price($recharge['bonus']); ?></td>
                                                <td><?php echo esc_html($recharge['payment_method']); ?></td>
                                                <td><?php echo esc_html($recharge['status']); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            <?php else : ?>
                                <p class="no-data"><?php esc_html_e('暂无充值记录', 'dtpro'); ?></p>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                <?php elseif ($tab === 'purchases') : ?>
                    <div class="purchases-section">
                        <h2><?php esc_html_e('已购买商品', 'dtpro'); ?></h2>
                        
                        <?php
                        $purchases = get_user_meta($user_id, 'dtpro_purchased_product', false);
                        
                        if (!empty($purchases)) :
                        ?>
                            <div class="purchases-grid">
                                <?php foreach (array_unique($purchases) as $product_id) : ?>
                                    <?php
                                    $product = get_post($product_id);
                                    if (!$product) continue;
                                    
                                    $delivery_type = get_post_meta($product_id, 'product_delivery_type', true);
                                    $download_url = get_user_meta($user_id, 'dtpro_download_url_' . $product_id, true);
                                    ?>
                                    <div class="purchase-item">
                                        <h4><?php echo esc_html($product->post_title); ?></h4>
                                        <p class="purchase-date">
                                            <?php esc_html_e('购买时间：', 'dtpro'); ?>
                                            <?php echo date('Y-m-d H:i', get_user_meta($user_id, 'dtpro_purchase_time_' . $product_id, true)); ?>
                                        </p>
                                        
                                        <?php if ($delivery_type === 'instant' && $download_url) : ?>
                                            <a href="<?php echo esc_url($download_url); ?>" class="btn btn-primary">
                                                <i class="fas fa-download"></i>
                                                <?php esc_html_e('下载', 'dtpro'); ?>
                                            </a>
                                        <?php elseif ($delivery_type === 'card') : ?>
                                            <button class="btn btn-info view-cards" data-product-id="<?php echo esc_attr($product_id); ?>">
                                                <i class="fas fa-key"></i>
                                                <?php esc_html_e('查看卡密', 'dtpro'); ?>
                                            </button>
                                        <?php endif; ?>
                                        
                                        <a href="<?php echo esc_url(get_permalink($product_id)); ?>" class="btn">
                                            <?php esc_html_e('再次购买', 'dtpro'); ?>
                                        </a>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else : ?>
                            <p class="no-data"><?php esc_html_e('暂无已购买商品', 'dtpro'); ?></p>
                        <?php endif; ?>
                    </div>
                    
                <?php elseif ($tab === 'membership') : ?>
                    <div class="membership-section">
                        <h2><?php esc_html_e('会员中心', 'dtpro'); ?></h2>
                        
                        <div class="current-membership">
                            <?php
                            $membership = DTPro_Membership()->get_user_membership($user_id);
                            ?>
                            <div class="membership-card <?php echo esc_attr($membership['level']); ?>">
                                <div class="membership-level">
                                    <i class="fas fa-crown"></i>
                                    <span><?php echo esc_html($membership['name']); ?></span>
                                </div>
                                <div class="membership-benefits">
                                    <p><?php echo sprintf(__('享受 %d%% 会员专属折扣', 'dtpro'), $membership['discount']); ?></p>
                                    <?php if ($membership['level'] === 'vip' && $membership['expire']) : ?>
                                        <p><?php echo sprintf(__('到期时间：%s', 'dtpro'), date('Y-m-d H:i', $membership['expire'])); ?></p>
                                    <?php elseif ($membership['level'] === 'permanent') : ?>
                                        <p><?php esc_html_e('永久有效', 'dtpro'); ?></p>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        
                        <?php if ($membership['level'] !== 'permanent') : ?>
                            <div class="membership-packages">
                                <h3><?php esc_html_e('升级会员', 'dtpro'); ?></h3>
                                <?php
                                $packages = DTPro_Membership()->get_membership_packages();
                                
                                foreach ($packages as $package) :
                                ?>
                                    <div class="package-card <?php echo $package['level'] === 'permanent' ? 'special' : ''; ?>">
                                        <h4><?php echo esc_html($package['name']); ?></h4>
                                        <div class="package-price"><?php echo dtpro_format_price($package['price']); ?></div>
                                        <p class="package-desc"><?php echo esc_html($package['description']); ?></p>
                                        <?php if ($membership['level'] !== $package['level']) : ?>
                                            <button class="btn btn-primary purchase-package" 
                                                    data-package-id="<?php echo esc_attr($package['level']); ?>"
                                                    data-price="<?php echo esc_attr($package['price']); ?>">
                                                <?php esc_html_e('立即购买', 'dtpro'); ?>
                                            </button>
                                        <?php else : ?>
                                            <span class="current-badge"><?php esc_html_e('当前', 'dtpro'); ?></span>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                <?php elseif ($tab === 'affiliate') : ?>
                    <div class="affiliate-section">
                        <h2><?php esc_html_e('推广中心', 'dtpro'); ?></h2>
                        
                        <?php echo do_shortcode('[dtpro_affiliate_link]'); ?>
                        
                        <?php echo do_shortcode('[dtpro_user_stats]'); ?>
                        
                        <div class="affiliate-stats">
                            <h3><?php esc_html_e('佣金记录', 'dtpro'); ?></h3>
                            <?php
                            $commission_logs = DTPro_Affiliate()->get_commission_logs($user_id, 20);
                            
                            if (!empty($commission_logs)) :
                            ?>
                                <table class="commission-table">
                                    <thead>
                                        <tr>
                                            <th><?php esc_html_e('时间', 'dtpro'); ?></th>
                                            <th><?php esc_html_e('订单金额', 'dtpro'); ?></th>
                                            <th><?php esc_html_e('佣金比例', 'dtpro'); ?></th>
                                            <th><?php esc_html_e('获得佣金', 'dtpro'); ?></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($commission_logs as $log) : ?>
                                            <tr>
                                                <td><?php echo date('Y-m-d H:i', $log['time']); ?></td>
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
                        
                        <?php
                        $affiliate_config = DTPro_Affiliate()->get_affiliate_config();
                        $user_commission = DTPro_Affiliate()->get_user_commission($user_id);
                        
                        if ($user_commission['available'] >= $affiliate_config['min_withdraw']) :
                        ?>
                            <div class="withdraw-section">
                                <h3><?php esc_html_e('申请提现', 'dtpro'); ?></h3>
                                <form id="withdraw-form">
                                    <div class="form-group">
                                        <label><?php esc_html_e('提现金额', 'dtpro'); ?></label>
                                        <input type="number" name="withdraw_amount" step="0.01" 
                                               min="<?php echo esc_attr($affiliate_config['min_withdraw']); ?>"
                                               max="<?php echo esc_attr($user_commission['available']); ?>"
                                               value="<?php echo esc_attr($user_commission['available']); ?>" required>
                                        <small><?php echo sprintf(__('最低提现金额：%s', 'dtpro'), dtpro_format_price($affiliate_config['min_withdraw'])); ?></small>
                                    </div>
                                    <div class="form-group">
                                        <label><?php esc_html_e('提现方式', 'dtpro'); ?></label>
                                        <select name="withdraw_method" required>
                                            <?php foreach ($affiliate_config['withdraw_methods'] as $method) : ?>
                                                <option value="<?php echo esc_attr($method); ?>">
                                                    <?php
                                                    $method_names = array(
                                                        'alipay' => __('支付宝', 'dtpro'),
                                                        'wechat' => __('微信', 'dtpro'),
                                                        'bank' => __('银行卡', 'dtpro'),
                                                    );
                                                    echo esc_html($method_names[$method] ?? $method);
                                                    ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="form-group">
                                        <label><?php esc_html_e('收款账户', 'dtpro'); ?></label>
                                        <input type="text" name="withdraw_account" required>
                                    </div>
                                    <button type="submit" class="btn btn-primary">
                                        <?php esc_html_e('提交提现申请', 'dtpro'); ?>
                                    </button>
                                </form>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                <?php elseif ($tab === 'settings') : ?>
                    <div class="settings-section">
                        <h2><?php esc_html_e('账号设置', 'dtpro'); ?></h2>
                        
                        <form method="post" action="" class="profile-form">
                            <div class="form-group">
                                <label><?php esc_html_e('显示名称', 'dtpro'); ?></label>
                                <input type="text" name="display_name" value="<?php echo esc_attr($user->display_name); ?>" required>
                            </div>
                            <div class="form-group">
                                <label><?php esc_html_e('邮箱', 'dtpro'); ?></label>
                                <input type="email" value="<?php echo esc_attr($user->user_email); ?>" disabled>
                            </div>
                            <button type="submit" class="btn btn-primary">
                                <?php esc_html_e('保存修改', 'dtpro'); ?>
                            </button>
                        </form>
                        
                        <hr>
                        
                        <h3><?php esc_html_e('修改密码', 'dtpro'); ?></h3>
                        <form method="post" action="" class="password-form">
                            <div class="form-group">
                                <label><?php esc_html_e('当前密码', 'dtpro'); ?></label>
                                <input type="password" name="current_password" required>
                            </div>
                            <div class="form-group">
                                <label><?php esc_html_e('新密码', 'dtpro'); ?></label>
                                <input type="password" name="new_password" required>
                            </div>
                            <div class="form-group">
                                <label><?php esc_html_e('确认新密码', 'dtpro'); ?></label>
                                <input type="password" name="confirm_password" required>
                            </div>
                            <button type="submit" class="btn btn-primary">
                                <?php esc_html_e('修改密码', 'dtpro'); ?>
                            </button>
                        </form>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>

<?php
get_footer();

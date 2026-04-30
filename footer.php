<?php
/**
 * DTPro 主题底部文件
 * 
 * @package DTPro
 */

if (!defined('ABSPATH')) {
    exit;
}
    ?>
    </main>

    <footer id="colophon" class="site-footer">
        <div class="container">
            <?php if (is_active_sidebar('footer-widgets')) : ?>
                <div class="footer-widgets">
                    <?php dynamic_sidebar('footer-widgets'); ?>
                </div>
            <?php else : ?>
                <div class="footer-widgets">
                    <div class="footer-widget">
                        <h3><?php esc_html_e('关于我们', 'dtpro'); ?></h3>
                        <p><?php bloginfo('description'); ?></p>
                    </div>
                    <div class="footer-widget">
                        <h3><?php esc_html_e('快速链接', 'dtpro'); ?></h3>
                        <ul>
                            <li><a href="<?php echo esc_url(home_url('/')); ?>"><?php esc_html_e('首页', 'dtpro'); ?></a></li>
                            <li><a href="<?php echo esc_url(get_permalink(get_page_by_path('user-center'))); ?>"><?php esc_html_e('用户中心', 'dtpro'); ?></a></li>
                            <li><a href="<?php echo esc_url(get_permalink(get_page_by_path('cart'))); ?>"><?php esc_html_e('购物车', 'dtpro'); ?></a></li>
                        </ul>
                    </div>
                    <div class="footer-widget">
                        <h3><?php esc_html_e('帮助与支持', 'dtpro'); ?></h3>
                        <ul>
                            <li><a href="#"><?php esc_html_e('常见问题', 'dtpro'); ?></a></li>
                            <li><a href="#"><?php esc_html_e('联系我们', 'dtpro'); ?></a></li>
                            <li><a href="#"><?php esc_html_e('使用条款', 'dtpro'); ?></a></li>
                        </ul>
                    </div>
                </div>
            <?php endif; ?>
            
            <div class="footer-bottom">
                <p>&copy; <?php echo date('Y'); ?> <?php bloginfo('name'); ?>. <?php esc_html_e('版权所有', 'dtpro'); ?>.</p>
                <p>
                    <?php esc_html_e('Powered by WordPress', 'dtpro'); ?> | 
                    <?php esc_html_e('DTPro Theme', 'dtpro'); ?>
                </p>
            </div>
        </div>
    </footer>
</div>

<?php wp_footer(); ?>
</body>
</html>

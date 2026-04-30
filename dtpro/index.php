<?php
/**
 * DTPro 主题主索引模板
 * 
 * @package DTPro
 */

if (!defined('ABSPATH')) {
    exit;
}

get_header();
?>

<main class="site-main">
    <div class="container">
        <?php
        if (have_posts()) :
            if (is_home() && !is_front_page()) :
                ?>
                <header class="page-header">
                    <h1 class="page-title"><?php single_post_title(); ?></h1>
                </header>
                <?php
            endif;

            echo '<div class="products-grid">';
            while (have_posts()) :
                the_post();
                get_template_part('template-parts/content', 'product');
            endwhile;
            echo '</div>';

            the_posts_pagination(array(
                'mid_size'  => 2,
                'prev_text' => __('« 上一页', 'dtpro'),
                'next_text' => __('下一页 »', 'dtpro'),
            ));

        else :
            ?>
            <div class="no-results">
                <h1 class="page-title"><?php esc_html_e('没有找到内容', 'dtpro'); ?></h1>
                <p><?php esc_html_e('抱歉，没有找到符合条件的内容。', 'dtpro'); ?></p>
                <?php get_search_form(); ?>
            </div>
            <?php
        endif;
        ?>
    </div>
</main>

<?php
get_footer();

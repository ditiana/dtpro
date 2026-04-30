<?php
/**
 * DTPro 首页模板
 * 
 * @package DTPro
 */

if (!defined('ABSPATH')) {
    exit;
}

get_header();
?>

<main class="site-main front-page">
    <?php DTPro_Modules()->render_home_modules(); ?>
</main>

<?php
get_footer();

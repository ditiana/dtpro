<?php
/**
 * DTPro 首页模块系统类
 * 
 * @package DTPro
 */

if (!defined('ABSPATH')) {
    exit;
}

class DTPro_Modules {
    
    private static $instance = null;
    
    public static function instance() {
        if (is_null(self::$instance)) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        add_action('admin_menu', array($this, 'add_modules_admin_page'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_scripts'));
        add_action('wp_ajax_save_home_modules', array($this, 'save_home_modules'));
    }
    
    public function get_available_modules() {
        return array(
            'hero' => array(
                'name' => __('轮播图/横幅', 'dtpro'),
                'description' => __('展示网站横幅或重要信息', 'dtpro'),
                'icon' => 'dashicons-slides',
                'fields' => array(
                    'images' => array(
                        'type' => 'gallery',
                        'label' => __('轮播图片', 'dtpro'),
                    ),
                    'autoplay' => array(
                        'type' => 'boolean',
                        'label' => __('自动播放', 'dtpro'),
                        'default' => true,
                    ),
                    'interval' => array(
                        'type' => 'number',
                        'label' => __('切换间隔(秒)', 'dtpro'),
                        'default' => 5,
                    ),
                ),
            ),
            'featured_products' => array(
                'name' => __('精选商品', 'dtpro'),
                'description' => __('展示精选商品列表', 'dtpro'),
                'icon' => 'dashicons-star-filled',
                'fields' => array(
                    'title' => array(
                        'type' => 'text',
                        'label' => __('模块标题', 'dtpro'),
                        'default' => __('精选商品', 'dtpro'),
                    ),
                    'product_ids' => array(
                        'type' => 'product_select',
                        'label' => __('选择商品', 'dtpro'),
                    ),
                    'count' => array(
                        'type' => 'number',
                        'label' => __('显示数量', 'dtpro'),
                        'default' => 8,
                    ),
                    'columns' => array(
                        'type' => 'select',
                        'label' => __('列数', 'dtpro'),
                        'options' => array(2, 3, 4, 5, 6),
                        'default' => 4,
                    ),
                ),
            ),
            'new_products' => array(
                'name' => __('最新商品', 'dtpro'),
                'description' => __('展示最新上架的商品', 'dtpro'),
                'icon' => 'dashicons-admin-post',
                'fields' => array(
                    'title' => array(
                        'type' => 'text',
                        'label' => __('模块标题', 'dtpro'),
                        'default' => __('最新上架', 'dtpro'),
                    ),
                    'count' => array(
                        'type' => 'number',
                        'label' => __('显示数量', 'dtpro'),
                        'default' => 8,
                    ),
                    'category' => array(
                        'type' => 'category_select',
                        'label' => __('商品分类', 'dtpro'),
                    ),
                ),
            ),
            'hot_products' => array(
                'name' => __('热门商品', 'dtpro'),
                'description' => __('展示销量最高的商品', 'dtpro'),
                'icon' => 'dashicons-chart-line',
                'fields' => array(
                    'title' => array(
                        'type' => 'text',
                        'label' => __('模块标题', 'dtpro'),
                        'default' => __('热门商品', 'dtpro'),
                    ),
                    'count' => array(
                        'type' => 'number',
                        'label' => __('显示数量', 'dtpro'),
                        'default' => 8,
                    ),
                ),
            ),
            'categories' => array(
                'name' => __('商品分类', 'dtpro'),
                'description' => __('展示商品分类列表', 'dtpro'),
                'icon' => 'dashicons-category',
                'fields' => array(
                    'title' => array(
                        'type' => 'text',
                        'label' => __('模块标题', 'dtpro'),
                        'default' => __('商品分类', 'dtpro'),
                    ),
                    'columns' => array(
                        'type' => 'select',
                        'label' => __('列数', 'dtpro'),
                        'options' => array(2, 3, 4, 5, 6),
                        'default' => 4,
                    ),
                    'show_count' => array(
                        'type' => 'boolean',
                        'label' => __('显示商品数量', 'dtpro'),
                        'default' => true,
                    ),
                ),
            ),
            'text_banner' => array(
                'name' => __('文字横幅', 'dtpro'),
                'description' => __('展示文字公告或促销信息', 'dtpro'),
                'icon' => 'dashicons-megaphone',
                'fields' => array(
                    'content' => array(
                        'type' => 'textarea',
                        'label' => __('内容', 'dtpro'),
                    ),
                    'background_color' => array(
                        'type' => 'color',
                        'label' => __('背景颜色', 'dtpro'),
                        'default' => '#f8f9fa',
                    ),
                    'text_color' => array(
                        'type' => 'color',
                        'label' => __('文字颜色', 'dtpro'),
                        'default' => '#333',
                    ),
                ),
            ),
            'image_banner' => array(
                'name' => __('图片横幅', 'dtpro'),
                'description' => __('展示单张图片横幅', 'dtpro'),
                'icon' => 'dashicons-format-image',
                'fields' => array(
                    'image' => array(
                        'type' => 'image',
                        'label' => __('图片', 'dtpro'),
                    ),
                    'link' => array(
                        'type' => 'url',
                        'label' => __('链接地址', 'dtpro'),
                    ),
                    'alt' => array(
                        'type' => 'text',
                        'label' => __('Alt文本', 'dtpro'),
                    ),
                ),
            ),
            'news' => array(
                'name' => __('文章/公告', 'dtpro'),
                'description' => __('展示最新文章或公告', 'dtpro'),
                'icon' => 'dashicons-welcome-write-blog',
                'fields' => array(
                    'title' => array(
                        'type' => 'text',
                        'label' => __('模块标题', 'dtpro'),
                        'default' => __('最新资讯', 'dtpro'),
                    ),
                    'count' => array(
                        'type' => 'number',
                        'label' => __('显示数量', 'dtpro'),
                        'default' => 5,
                    ),
                    'category' => array(
                        'type' => 'category_select',
                        'label' => __('文章分类', 'dtpro'),
                    ),
                ),
            ),
            'stats' => array(
                'name' => __('数据统计', 'dtpro'),
                'description' => __('展示网站数据统计信息', 'dtpro'),
                'icon' => 'dashicons-chart-bar',
                'fields' => array(
                    'stats' => array(
                        'type' => 'repeater',
                        'label' => __('统计数据项', 'dtpro'),
                        'fields' => array(
                            'icon' => array('type' => 'text', 'label' => __('图标', 'dtpro')),
                            'value' => array('type' => 'text', 'label' => __('数值', 'dtpro')),
                            'label' => array('type' => 'text', 'label' => __('标签', 'dtpro')),
                        ),
                    ),
                ),
            ),
            'testimonials' => array(
                'name' => __('用户评价', 'dtpro'),
                'description' => __('展示用户评价和反馈', 'dtpro'),
                'icon' => 'dashicons-testimonial',
                'fields' => array(
                    'title' => array(
                        'type' => 'text',
                        'label' => __('模块标题', 'dtpro'),
                        'default' => __('用户评价', 'dtpro'),
                    ),
                    'testimonials' => array(
                        'type' => 'repeater',
                        'label' => __('评价内容', 'dtpro'),
                        'fields' => array(
                            'avatar' => array('type' => 'image', 'label' => __('头像', 'dtpro')),
                            'name' => array('type' => 'text', 'label' => __('姓名', 'dtpro')),
                            'content' => array('type' => 'textarea', 'label' => __('评价内容', 'dtpro')),
                            'rating' => array('type' => 'number', 'label' => __('评分(1-5)', 'dtpro')),
                        ),
                    ),
                ),
            ),
            'custom_html' => array(
                'name' => __('自定义HTML', 'dtpro'),
                'description' => __('添加自定义HTML内容', 'dtpro'),
                'icon' => 'dashicons-code-standards',
                'fields' => array(
                    'content' => array(
                        'type' => 'textarea',
                        'label' => __('HTML内容', 'dtpro'),
                    ),
                ),
            ),
        );
    }
    
    public function get_home_modules() {
        $modules = get_option('dtpro_home_modules', array());
        
        if (empty($modules)) {
            $modules = $this->get_default_modules();
        }
        
        return $modules;
    }
    
    public function get_default_modules() {
        return array(
            array(
                'id' => 'hero_' . time(),
                'type' => 'hero',
                'enabled' => true,
                'settings' => array(
                    'images' => array(),
                    'autoplay' => true,
                    'interval' => 5,
                ),
            ),
            array(
                'id' => 'featured_' . (time() + 1),
                'type' => 'featured_products',
                'enabled' => true,
                'settings' => array(
                    'title' => __('精选商品', 'dtpro'),
                    'count' => 8,
                    'columns' => 4,
                ),
            ),
            array(
                'id' => 'new_' . (time() + 2),
                'type' => 'new_products',
                'enabled' => true,
                'settings' => array(
                    'title' => __('最新上架', 'dtpro'),
                    'count' => 8,
                ),
            ),
            array(
                'id' => 'categories_' . (time() + 3),
                'type' => 'categories',
                'enabled' => true,
                'settings' => array(
                    'title' => __('商品分类', 'dtpro'),
                    'columns' => 4,
                    'show_count' => true,
                ),
            ),
        );
    }
    
    public function add_modules_admin_page() {
        add_theme_page(
            __('首页模块设置', 'dtpro'),
            __('首页模块', 'dtpro'),
            'manage_options',
            'dtpro-modules',
            array($this, 'render_admin_page')
        );
    }
    
    public function render_admin_page() {
        if (!current_user_can('manage_options')) {
            return;
        }
        
        $modules = $this->get_home_modules();
        $available_modules = $this->get_available_modules();
        ?>
        <div class="wrap dtpro-modules-admin">
            <h1><?php _e('首页模块设置', 'dtpro'); ?></h1>
            
            <div class="modules-builder">
                <div class="available-modules">
                    <h2><?php _e('可用模块', 'dtpro'); ?></h2>
                    <div class="module-list">
                        <?php foreach ($available_modules as $key => $module) : ?>
                            <div class="module-item" data-module="<?php echo esc_attr($key); ?>">
                                <span class="dashicons <?php echo esc_attr($module['icon']); ?>"></span>
                                <span class="module-name"><?php echo esc_html($module['name']); ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                
                <div class="active-modules">
                    <h2><?php _e('已启用的模块（可拖拽排序）', 'dtpro'); ?></h2>
                    <div class="sortable-modules" id="sortable-modules">
                        <?php foreach ($modules as $index => $module) : ?>
                            <?php
                            $module_info = $available_modules[$module['type']] ?? null;
                            if (!$module_info) continue;
                            ?>
                            <div class="active-module" data-module-id="<?php echo esc_attr($module['id']); ?>" 
                                 data-module-type="<?php echo esc_attr($module['type']); ?>">
                                <div class="module-header">
                                    <span class="dashicons <?php echo esc_attr($module_info['icon']); ?>"></span>
                                    <span class="module-title"><?php echo esc_html($module_info['name']); ?></span>
                                    <span class="module-actions">
                                        <button class="button button-small module-settings">
                                            <span class="dashicons dashicons-admin-generic"></span>
                                        </button>
                                        <button class="button button-small button-link-delete module-remove">
                                            <span class="dashicons dashicons-trash"></span>
                                        </button>
                                    </span>
                                </div>
                                <div class="module-settings-panel" style="display: none;">
                                    <?php $this->render_module_settings($module['type'], $module['settings']); ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            
            <p class="submit">
                <button type="button" class="button button-primary" id="save-modules">
                    <?php _e('保存设置', 'dtpro'); ?>
                </button>
            </p>
            
            <div id="module-settings-modal" class="modal" style="display: none;">
                <div class="modal-content">
                    <span class="modal-close">&times;</span>
                    <div id="modal-content"></div>
                </div>
            </div>
        </div>
        
        <style>
            .dtpro-modules-admin .modules-builder {
                display: flex;
                gap: 20px;
                margin-top: 20px;
            }
            
            .dtpro-modules-admin .available-modules {
                width: 250px;
                background: #fff;
                padding: 20px;
                border-radius: 8px;
                box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            }
            
            .dtpro-modules-admin .active-modules {
                flex: 1;
                background: #fff;
                padding: 20px;
                border-radius: 8px;
                box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            }
            
            .dtpro-modules-admin .module-list {
                display: flex;
                flex-direction: column;
                gap: 10px;
            }
            
            .dtpro-modules-admin .module-item {
                display: flex;
                align-items: center;
                gap: 10px;
                padding: 10px;
                background: var(--dtpro-light);
                border-radius: 4px;
                cursor: grab;
                transition: background 0.3s;
            }
            
            .dtpro-modules-admin .module-item:hover {
                background: #e2e6ea;
            }
            
            .dtpro-modules-admin .sortable-modules {
                display: flex;
                flex-direction: column;
                gap: 15px;
            }
            
            .dtpro-modules-admin .active-module {
                background: var(--dtpro-light);
                border: 1px solid #ddd;
                border-radius: 4px;
                padding: 15px;
            }
            
            .dtpro-modules-admin .module-header {
                display: flex;
                align-items: center;
                gap: 10px;
            }
            
            .dtpro-modules-admin .module-title {
                flex: 1;
                font-weight: bold;
            }
            
            .dtpro-modules-admin .module-actions {
                display: flex;
                gap: 5px;
            }
            
            .dtpro-modules-admin .module-settings-panel {
                margin-top: 15px;
                padding-top: 15px;
                border-top: 1px solid #ddd;
            }
            
            .dtpro-modules-admin .form-field {
                margin-bottom: 15px;
            }
            
            .dtpro-modules-admin .form-field label {
                display: block;
                margin-bottom: 5px;
                font-weight: bold;
            }
            
            .dtpro-modules-admin .form-field input,
            .dtpro-modules-admin .form-field select,
            .dtpro-modules-admin .form-field textarea {
                width: 100%;
                max-width: 400px;
            }
        </style>
        
        <script>
            jQuery(document).ready(function($) {
                $('#sortable-modules').sortable();
                
                $('.module-item').draggable({
                    connectToSortable: '#sortable-modules',
                    helper: 'clone',
                });
                
                $(document).on('click', '.module-settings', function() {
                    $(this).closest('.active-module').find('.module-settings-panel').toggle();
                });
                
                $(document).on('click', '.module-remove', function() {
                    $(this).closest('.active-module').remove();
                });
                
                $('#save-modules').on('click', function() {
                    var modules = [];
                    $('#sortable-modules .active-module').each(function() {
                        var $module = $(this);
                        var settings = {};
                        $module.find('.module-settings-panel input, .module-settings-panel select, .module-settings-panel textarea').each(function() {
                            var $input = $(this);
                            var name = $input.attr('name');
                            if (name) {
                                settings[name] = $input.val();
                            }
                        });
                        
                        modules.push({
                            id: $module.data('module-id'),
                            type: $module.data('module-type'),
                            enabled: true,
                            settings: settings
                        });
                    });
                    
                    $.ajax({
                        url: ajaxurl,
                        type: 'POST',
                        data: {
                            action: 'save_home_modules',
                            nonce: '<?php echo wp_create_nonce('dtpro_modules_nonce'); ?>',
                            modules: modules
                        },
                        success: function(response) {
                            if (response.success) {
                                alert('<?php _e('设置已保存', 'dtpro'); ?>');
                            } else {
                                alert('<?php _e('保存失败', 'dtpro'); ?>');
                            }
                        }
                    });
                });
            });
        </script>
        <?php
    }
    
    private function render_module_settings($type, $settings = array()) {
        $available_modules = $this->get_available_modules();
        $module_info = $available_modules[$type] ?? array();
        $fields = $module_info['fields'] ?? array();
        
        foreach ($fields as $key => $field) {
            $value = $settings[$key] ?? $field['default'] ?? '';
            ?>
            <div class="form-field">
                <label><?php echo esc_html($field['label']); ?></label>
                <?php
                switch ($field['type']) {
                    case 'text':
                        echo '<input type="text" name="' . esc_attr($key) . '" value="' . esc_attr($value) . '">';
                        break;
                    case 'number':
                        echo '<input type="number" name="' . esc_attr($key) . '" value="' . esc_attr($value) . '">';
                        break;
                    case 'textarea':
                        echo '<textarea name="' . esc_attr($key) . '">' . esc_textarea($value) . '</textarea>';
                        break;
                    case 'url':
                        echo '<input type="url" name="' . esc_attr($key) . '" value="' . esc_url($value) . '">';
                        break;
                    case 'color':
                        echo '<input type="color" name="' . esc_attr($key) . '" value="' . esc_attr($value) . '">';
                        break;
                    case 'boolean':
                        echo '<input type="checkbox" name="' . esc_attr($key) . '" ' . checked($value, true, false) . '>';
                        break;
                    case 'select':
                        echo '<select name="' . esc_attr($key) . '">';
                        foreach ($field['options'] as $option) {
                            echo '<option value="' . esc_attr($option) . '" ' . selected($value, $option, false) . '>';
                            echo esc_html($option);
                            echo '</option>';
                        }
                        echo '</select>';
                        break;
                }
                ?>
            </div>
            <?php
        }
    }
    
    public function save_home_modules() {
        check_ajax_referer('dtpro_modules_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error();
            return;
        }
        
        $modules = isset($_POST['modules']) ? json_decode(stripslashes($_POST['modules']), true) : array();
        
        update_option('dtpro_home_modules', $modules);
        
        wp_send_json_success();
    }
    
    public function enqueue_admin_scripts($hook) {
        if ($hook !== 'appearance_page_dtpro-modules') {
            return;
        }
        
        wp_enqueue_style('jquery-ui-sortable', 'https://code.jquery.com/ui/1.12.1/themes/base/jquery-ui.css');
        wp_enqueue_script('jquery-ui-sortable');
    }
    
    public function render_home_modules() {
        $modules = $this->get_home_modules();
        
        foreach ($modules as $module) {
            if (!$module['enabled']) {
                continue;
            }
            
            $this->render_module($module['type'], $module['settings']);
        }
    }
    
    private function render_module($type, $settings = array()) {
        switch ($type) {
            case 'hero':
                $this->render_hero_module($settings);
                break;
            case 'featured_products':
                $this->render_featured_products_module($settings);
                break;
            case 'new_products':
                $this->render_new_products_module($settings);
                break;
            case 'hot_products':
                $this->render_hot_products_module($settings);
                break;
            case 'categories':
                $this->render_categories_module($settings);
                break;
            case 'text_banner':
                $this->render_text_banner_module($settings);
                break;
            case 'news':
                $this->render_news_module($settings);
                break;
            case 'custom_html':
                $this->render_custom_html_module($settings);
                break;
        }
    }
    
    private function render_hero_module($settings) {
        $images = $settings['images'] ?? array();
        $autoplay = $settings['autoplay'] ?? true;
        $interval = $settings['interval'] ?? 5;
        
        if (empty($images)) {
            $images = array(
                array('url' => 'https://via.placeholder.com/1200x400/007bff/ffffff?text=Welcome+to+DTPro', 'link' => '#'),
            );
        }
        ?>
        <div class="hero-slider" data-autoplay="<?php echo $autoplay ? 'true' : 'false'; ?>" data-interval="<?php echo esc_attr($interval * 1000); ?>">
            <div class="hero-slides">
                <?php foreach ($images as $index => $image) : ?>
                    <div class="hero-slide <?php echo $index === 0 ? 'active' : ''; ?>">
                        <?php if (!empty($image['link'])) : ?>
                            <a href="<?php echo esc_url($image['link']); ?>">
                        <?php endif; ?>
                        <img src="<?php echo esc_url($image['url']); ?>" alt="<?php echo esc_attr($image['alt'] ?? ''); ?>">
                        <?php if (!empty($image['link'])) : ?>
                            </a>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
            <?php if (count($images) > 1) : ?>
                <div class="hero-dots">
                    <?php foreach ($images as $index => $image) : ?>
                        <span class="hero-dot <?php echo $index === 0 ? 'active' : ''; ?>" data-index="<?php echo $index; ?>"></span>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
        <?php
    }
    
    private function render_featured_products_module($settings) {
        $title = $settings['title'] ?? __('精选商品', 'dtpro');
        $count = intval($settings['count'] ?? 8);
        $columns = intval($settings['columns'] ?? 4);
        $product_ids = $settings['product_ids'] ?? array();
        
        $args = array(
            'post_type' => 'product',
            'posts_per_page' => $count,
            'post_status' => 'publish',
        );
        
        if (!empty($product_ids)) {
            $args['post__in'] = $product_ids;
        } else {
            $args['meta_query'] = array(
                array(
                    'key' => 'product_featured',
                    'value' => '1',
                ),
            );
        }
        
        $products = new WP_Query($args);
        
        if (!$products->have_posts()) {
            return;
        }
        ?>
        <section class="home-module featured-products">
            <div class="module-header">
                <h2 class="module-title"><?php echo esc_html($title); ?></h2>
                <a href="<?php echo esc_url(get_post_type_archive_link('product')); ?>" class="module-more">
                    <?php _e('查看更多', 'dtpro'); ?> &raquo;
                </a>
            </div>
            <div class="products-grid" style="grid-template-columns: repeat(<?php echo $columns; ?>, 1fr);">
                <?php
                while ($products->have_posts()) :
                    $products->the_post();
                    get_template_part('template-parts/content', 'product');
                endwhile;
                wp_reset_postdata();
                ?>
            </div>
        </section>
        <?php
    }
    
    private function render_new_products_module($settings) {
        $title = $settings['title'] ?? __('最新上架', 'dtpro');
        $count = intval($settings['count'] ?? 8);
        $category = $settings['category'] ?? '';
        
        $args = array(
            'post_type' => 'product',
            'posts_per_page' => $count,
            'post_status' => 'publish',
            'orderby' => 'date',
            'order' => 'DESC',
        );
        
        if ($category) {
            $args['tax_query'] = array(
                array(
                    'taxonomy' => 'product_cat',
                    'field' => 'slug',
                    'terms' => $category,
                ),
            );
        }
        
        $products = new WP_Query($args);
        
        if (!$products->have_posts()) {
            return;
        }
        ?>
        <section class="home-module new-products">
            <div class="module-header">
                <h2 class="module-title"><?php echo esc_html($title); ?></h2>
                <a href="<?php echo esc_url(get_post_type_archive_link('product')); ?>" class="module-more">
                    <?php _e('查看更多', 'dtpro'); ?> &raquo;
                </a>
            </div>
            <div class="products-grid">
                <?php
                while ($products->have_posts()) :
                    $products->the_post();
                    get_template_part('template-parts/content', 'product');
                endwhile;
                wp_reset_postdata();
                ?>
            </div>
        </section>
        <?php
    }
    
    private function render_hot_products_module($settings) {
        $title = $settings['title'] ?? __('热门商品', 'dtpro');
        $count = intval($settings['count'] ?? 8);
        
        $products = get_posts(array(
            'post_type' => 'product',
            'posts_per_page' => $count,
            'post_status' => 'publish',
            'meta_key' => 'product_sales',
            'orderby' => 'meta_value_num',
            'order' => 'DESC',
        ));
        
        if (empty($products)) {
            return;
        }
        ?>
        <section class="home-module hot-products">
            <div class="module-header">
                <h2 class="module-title"><?php echo esc_html($title); ?></h2>
                <a href="<?php echo esc_url(get_post_type_archive_link('product')); ?>" class="module-more">
                    <?php _e('查看更多', 'dtpro'); ?> &raquo;
                </a>
            </div>
            <div class="products-grid">
                <?php
                global $post;
                foreach ($products as $post) :
                    setup_postdata($post);
                    get_template_part('template-parts/content', 'product');
                endforeach;
                wp_reset_postdata();
                ?>
            </div>
        </section>
        <?php
    }
    
    private function render_categories_module($settings) {
        $title = $settings['title'] ?? __('商品分类', 'dtpro');
        $columns = intval($settings['columns'] ?? 4);
        $show_count = $settings['show_count'] ?? true;
        
        $categories = get_terms(array(
            'taxonomy' => 'product_cat',
            'hide_empty' => true,
        ));
        
        if (empty($categories)) {
            return;
        }
        ?>
        <section class="home-module product-categories">
            <div class="module-header">
                <h2 class="module-title"><?php echo esc_html($title); ?></h2>
            </div>
            <div class="categories-grid" style="grid-template-columns: repeat(<?php echo $columns; ?>, 1fr);">
                <?php foreach ($categories as $category) : ?>
                    <a href="<?php echo esc_url(get_term_link($category)); ?>" class="category-item">
                        <div class="category-icon">
                            <i class="fas fa-folder"></i>
                        </div>
                        <div class="category-info">
                            <h3 class="category-name"><?php echo esc_html($category->name); ?></h3>
                            <?php if ($show_count) : ?>
                                <span class="category-count">
                                    <?php echo sprintf(__('%d 个商品', 'dtpro'), $category->count); ?>
                                </span>
                            <?php endif; ?>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>
        <?php
    }
    
    private function render_text_banner_module($settings) {
        $content = $settings['content'] ?? '';
        $bg_color = $settings['background_color'] ?? '#f8f9fa';
        $text_color = $settings['text_color'] ?? '#333';
        
        if (empty($content)) {
            return;
        }
        ?>
        <div class="text-banner-module" style="background-color: <?php echo esc_attr($bg_color); ?>; color: <?php echo esc_attr($text_color); ?>;">
            <div class="container">
                <?php echo wp_kses_post($content); ?>
            </div>
        </div>
        <?php
    }
    
    private function render_news_module($settings) {
        $title = $settings['title'] ?? __('最新资讯', 'dtpro');
        $count = intval($settings['count'] ?? 5);
        $category = $settings['category'] ?? '';
        
        $args = array(
            'post_type' => 'post',
            'posts_per_page' => $count,
            'post_status' => 'publish',
        );
        
        if ($category) {
            $args['cat'] = $category;
        }
        
        $posts = new WP_Query($args);
        
        if (!$posts->have_posts()) {
            return;
        }
        ?>
        <section class="home-module latest-news">
            <div class="module-header">
                <h2 class="module-title"><?php echo esc_html($title); ?></h2>
                <a href="<?php echo esc_url(get_permalink(get_option('page_for_posts'))); ?>" class="module-more">
                    <?php _e('查看更多', 'dtpro'); ?> &raquo;
                </a>
            </div>
            <div class="news-list">
                <?php while ($posts->have_posts()) : $posts->the_post(); ?>
                    <article class="news-item">
                        <h3 class="news-title">
                            <a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
                        </h3>
                        <div class="news-meta">
                            <time><?php echo get_the_date(); ?></time>
                        </div>
                    </article>
                <?php endwhile; wp_reset_postdata(); ?>
            </div>
        </section>
        <?php
    }
    
    private function render_custom_html_module($settings) {
        $content = $settings['content'] ?? '';
        
        if (empty($content)) {
            return;
        }
        ?>
        <div class="custom-html-module">
            <?php echo do_shortcode($content); ?>
        </div>
        <?php
    }
}

function DTPro_Modules() {
    return DTPro_Modules::instance();
}
DTPro_Modules();

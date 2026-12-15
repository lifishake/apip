<?php

/**
 * Plugin Name: All plugins in pewae
 * Plugin URI:  https://github.com/lifishake/apip
 * GitHub Plugin URI: https://github.com/lifishake/apip
 * Description: Plugins used by pewae
 * Author:      lifishake
 * Author URI:  https://pewae.com
 * Version:     1.47.3
 * License:     GNU General Public License 3.0+ http://www.gnu.org/licenses/gpl.html
 */

/*宏定义*/
define('APIP_PLUGIN_URL', plugin_dir_url(__FILE__));
define('APIP_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('APIP_GALLERY_URL', home_url('/', is_ssl() ? 'https' : 'http') . 'wp-content/gallery/');
define('APIP_GALLERY_DIR', ABSPATH . 'wp-content/gallery/');
define('APIP_JUMP_PAGE', '/yawn.html');
define('APIP_RUBBISH_EMAIL', '2b@pewae.com');
register_activation_hook(__FILE__, 'apip_plugin_activation');
register_deactivation_hook(__FILE__, 'apip_plugin_deactivation');
register_uninstall_hook(__FILE__, 'apip_plugin_deactivation');



/**
 * 打log用 
 * @param string $any   要显示在页面里的调试信息
 * */
function apip_log(string $any)
{
    echo '<pre>' . $any . '</pre>';
}

/**
 * 插件激活
 * @public
 * @return void
 * 
 */
function apip_plugin_activation(): void
{
    global $wpdb;
    //4.1
    $thumb_path = APIP_GALLERY_DIR . "gravatar_cache";
    if (file_exists($thumb_path)) {
        if (!is_writeable($thumb_path)) {
            @chmod($thumb_path, '511');
        }
    } else {
        @mkdir($thumb_path, '511', true);
    }

    if (!file_exists($thumb_path . "/default.png")) {
        @copy(APIP_PLUGIN_DIR . "img/default.png", $thumb_path . "/default.png");
    }

    //8.7
    if (!apip_is_table_exists('v_weather_tbd')) {
        $prefix = $wpdb->prefix;
        $sql = "CREATE VIEW `{$prefix}v_weather_tbd` AS
    SELECT `{$prefix}posts`.`ID` AS `ID`,
    `{$prefix}posts`.`post_date` AS `post_date`,
    `{$prefix}posts`.`post_title` AS `post_title`,
    CONCAT(MONTH(`{$prefix}posts`.`post_date`),'-', DAYOFMONTH(`{$prefix}posts`.`post_date`)) AS `tdate` from `{$prefix}posts` WHERE (
        1 AND (`{$prefix}posts`.`post_type` = 'post')
        AND (`{$prefix}posts`.`post_status` = 'publish')
        AND (NOT(`{$prefix}posts`.`ID` IN (
            SELECT `{$prefix}postmeta`.`post_id` FROM `{$prefix}postmeta` WHERE (
                `{$prefix}postmeta`.`meta_key` = 'Apip_Weather')))))
    ORDER BY
        MONTH(`{$prefix}posts`.`post_date`),
        DAYOFMONTH(`{$prefix}posts`.`post_date`),
        `{$prefix}posts`.`post_date` ";
        //$query = $wpdb->prepare($sql);
        $wpdb->query($sql);
    }
    if (!apip_is_table_exists('v_weather_nearby')) {
        $prefix = $wpdb->prefix;
        $sql = "CREATE VIEW `{$prefix}v_weather_nearby` AS
        SELECT `{$prefix}v_weather_tbd`.`ID` AS `ID`,
        `{$prefix}v_weather_tbd`.`post_date` AS `post_date`,
        `{$prefix}v_weather_tbd`.`post_title` AS `post_title`,
        `{$prefix}v_weather_tbd`.`tdate` AS `tdate` FROM `{$prefix}v_weather_tbd`
        WHERE ((`{$prefix}v_weather_tbd`.`tdate` = CONCAT(MONTH(NOW()),'-',DAYOFMONTH(NOW())))
        OR (`{$prefix}v_weather_tbd`.`tdate` = CONCAT(MONTH((NOW() - INTERVAL 3 DAY)),'-',DAYOFMONTH((NOW() - INTERVAL 3 DAY))))
        OR (`{$prefix}v_weather_tbd`.`tdate` = CONCAT(MONTH((NOW() - INTERVAL 2 DAY)),'-',DAYOFMONTH((NOW() - INTERVAL 2 DAY))))
        OR (`{$prefix}v_weather_tbd`.`tdate` = CONCAT(MONTH((NOW() - INTERVAL 1 DAY)),'-',DAYOFMONTH((NOW() - INTERVAL 1 DAY))))
        OR (`{$prefix}v_weather_tbd`.`tdate` = CONCAT(MONTH((NOW() + INTERVAL 1 DAY)),'-',DAYOFMONTH((NOW() + INTERVAL 1 DAY))))
        OR (`{$prefix}v_weather_tbd`.`tdate` = CONCAT(MONTH((NOW() + INTERVAL 2 DAY)),'-',DAYOFMONTH((NOW() + INTERVAL 2 DAY))))
        OR (`{$prefix}v_weather_tbd`.`tdate` = CONCAT(MONTH((NOW() + INTERVAL 3 DAY)),'-',DAYOFMONTH((NOW() + INTERVAL 3 DAY)))))
        ";
        $wpdb->query($sql);
    }
}

/**
 * 插件反激活
 * @return void
 */
function apip_plugin_deactivation(): void {}

/**
 * 配置画面
 */
if (is_admin()) {
    require_once(APIP_PLUGIN_DIR . 'apip-options.php');
}
/**
 * 包含自定义的函数
 */
require(APIP_PLUGIN_DIR . 'apip-func.php');

if (file_exists(APIP_PLUGIN_DIR . 'private.php')) {
    require(APIP_PLUGIN_DIR . 'private.php');
}

/**
 * 检查配置项是否存在
 * @param string $key
 * @param mixed $val
 * @return bool
 */
function apip_option_check(string $key, $val = 1): bool
{
    if (!$key) {
        return false;
    }
    global $apip_options;
    if (empty($apip_options)) {
        $apip_options = get_option('apip_settings');
    }
    //array_key_exists
    if (isset($apip_options[$key]) && 
        intval($apip_options[$key]) == intval($val)) {
        return true;
    }
    return false;
}
/**
 * @brief 获取配置项的值
 * @param string $key
 * @param string $default
 * @since       1.46.3
 * @version     1.46.3  2026-11-19  初版
 * @return  string
 * @date    2026-11-19
 */
function apip_option_get_string(string $key, $default='') {
    if (!$key) {
        return $default;
    }
    global $apip_options;
    if (empty($apip_options)) {
        $apip_options = get_option('apip_settings');
    }
    $ret = $apip_options[$key] ?? $default;
    return $ret;
}

/**
 * Plugin页面追加配置选项
 * @param array $action_links
 * @param string $plugin_file
 * @return array
 */
function apip_settings_link(array $action_links, string $plugin_file)
{
    if ($plugin_file == plugin_basename(__FILE__)) {
        $apip_settings_link = '<a href="options-general.php?page=apip/apip-options.php">Settings</a>';
        array_push($action_links, $apip_settings_link);
    }
    return $action_links;
}
add_filter('plugin_action_links', 'apip_settings_link', 10, 2);
//add_action('current_screen', 'apip_remove_admin_help');
//add_action('in_admin_header', 'apip_remove_admin_help');
/*变量初期化*/
add_action('plugins_loaded', 'apip_init', 99);

/**
 * plugin加载后进行初始化
 * @return void
 */
function apip_init(): void
{
    /** 00 */
    global $wpdb;
    //20250220
    $default_apip_options = array(
        "link_color" => "#1A5F99",
        "font_color" => "#0A161F",
        "border_color" => "#8A8988",
        "bg_color" => "#ECE5DF",
        "tagcloud_link_color" => "#EA3382",
        "tagcloud_bg_color" => "#9ECECF",
        "auto_save_disabled" => "",
        "show_admin_bar" => "",
        "forground_chinese" => "",
        "block_open_sans" => "",
        "show_author_comment" => "",
        "redirect_if_single" => "",
        "protect_comment_php" => "",
        "search_without_page" => "",
        "redirect_external_link" => "",
        "remove_core_updates" => "",
        "better_excerpt" => "",
        "excerpt_length" => "250",
        "excerpt_ellipsis" => "...",
        "header_description" => "",
        "hd_home_text" => "填写网站描述字符串",
        "hd_home_keyword" => "填写网站关键字,用半角,逗号,分隔",
        "available_gravatar_mirrors" => "",
        "replace_emoji" => "",
        "blocked_commenters" => "SEO,网站优化,网赚,大全,",
        "apip_tagcloud_enable" => "",
        "apip_link_enable" => "",
        "apip_archive_enable" => "",
        "apip_codehighlight_enable" => "",
        "available_codehighlight_tags" => "",
        "apip_lazyload_enable" => "",
        "heweather_key" => "",
        "local_gravatar" => "",
        "local_widget_enable" => "0",
        "local_definition_count" => "5",
        "range_jump_enable" => "",
        "notify_comment_reply" => "",
        "social_share_enable" => "",
        "social_share_twitter" => "",
        "social_share_sina" => "",
        "social_share_facebook" => "",
        "apip_commentquiz_enable" => "",
    );
    $option = get_option('apip_settings');
    if (!$option) {
        update_option('apip_settings', $default_apip_options, true);
    }

    //20210106统一整理admin_init
    add_action('admin_init', 'apip_admin_init');

    //0.1 插件自带脚本控制
    add_action('wp_enqueue_scripts', 'apip_scripts');
    add_action('admin_enqueue_scripts', 'apip_admin_scripts');
    //0.2 屏蔽不必要的js
    add_filter('wp_print_scripts', 'apip_remove_scripts', 99);
    add_filter('admin_print_scripts', 'apip_remove_scripts', 99);
    //0.3 屏蔽不必要的css
    add_filter('wp_print_styles', 'apip_remove_styles', 99);
    add_filter('admin_print_styles', 'apip_remove_styles', 99);
    //0.4 在feed中增加关联内容
    add_filter('the_excerpt_rss', 'apip_addi_feed');
    add_filter('the_content_feed', 'apip_addi_feed');
    //0.5 后台追加的快捷按钮  -->WP6.0之后添加方法更新，移至admin_enqueue_scripts
    //0.6 去掉后台的OpenSans  -->移至统一的admin_enqueue_scripts
    //0.7 自带的TagCloud格式调整  -->暂时不用
    //0.8 移除后台的“作者”列
    add_filter('manage_post_posts_columns', 'apip_posts_columns');
    //0.9 升级后替换高危文件
    add_action('upgrader_process_complete', 'apip_remove_default_risk_files', 11, 2);
    //0.10 作者页跳转到404 -->移至统一的template_redirect钩子
    //add_action('template_redirect', 'apip_redirect_author');
    add_action('template_redirect', 'apip_template_redirect');
    //0.11 屏蔽留言class中的作者名
    add_filter('comment_class', 'apip_remove_author_class', 10, 5);
    //0.12 禁用古腾堡
    add_filter('use_block_editor_for_post', '__return_false');
    add_filter( 'gutenberg_use_widgets_block_editor', '__return_false' );
    add_filter( 'use_widgets_block_editor', '__return_false' );
    remove_action('wp_enqueue_scripts', 'wp_common_block_scripts_and_styles');
    remove_action('wp_enqueue_scripts','wp_enqueue_global_styles');
    remove_action('wp_head', 'wp_print_font_faces', 50);
    remove_action( 'init', 'register_block_core_block' );
    add_filter('wp_auth_check_load', '__return_false');

    //0.13 替换human_time_diff函数中的英文单词
    add_filter('human_time_diff', 'apip_replaced_human_time_diff', 10, 1);
    //0.14 改善代码在feed里的表现
    add_filter('the_content_feed', 'apip_code_highlight', 199, 1);
    //0.15 移除后台界面的WP版本升级提示 -->因为会引起downgrade失败,所以改为有配置项的2.11
    //0.16 修改AdminBar
    add_action('add_admin_bar_menus', function() {
        remove_action( 'admin_bar_menu', 'wp_admin_bar_command_palette_menu', 55 );
    }, 10);
    add_action('wp_before_admin_bar_render', 'apip_admin_bar', 199);
    //0.17 针对苹果旧设备的访问，减少404
    add_filter('site_icon_meta_tags', 'apip_add_apple_touch_icon');
    //0.18 汉字标题自动转utf8字符
    //原来的sanitize_title范围太大，改为生成post slug和term slug的两个filter20211201
    add_filter('wp_unique_term_slug', 'apip_unique_term_slug', 10, 3);
    add_filter('wp_unique_post_slug', 'apip_unique_post_slug', 10, 6);

    //0.20 改用户profile不需要邮件确认
    remove_action('personal_options_update', 'send_confirmation_on_profile_email');
    //0.21 设置chrome内核浏览器的tab颜色
    add_action('wp_head', 'apip_set_theme_color', 20);
    //0.22 移除后台的help
    add_action('in_admin_header', 'apip_remove_admin_help');

    //0.24 debug时忽略wordpress.org的update检查.
    if (apip_is_debug_mode()) {
        remove_action('admin_init', '_maybe_update_core');
        remove_action('admin_init', '_maybe_update_plugins');
        remove_action('admin_init', '_maybe_update_themes');
        add_filter('translations_api', '__return_empty_array');
        // add_filter('install_plugins_table_api_args_favorites', '__return_false');
        // add_filter('install_plugins_table_api_args_featured', '__return_false');
        // add_filter('install_plugins_table_api_args_popular', '__return_false');
        // add_filter('install_plugins_table_api_args_recommended', '__return_false');
        // add_filter('install_plugins_table_api_args_upload', '__return_false');
        // add_filter('install_plugins_table_api_args_search', '__return_false');
        // add_filter('install_plugins_table_api_args_beta', '__return_false');
        // add_filter('install_themes_table_api_args_popular', '__return_false');
        // add_filter('install_themes_table_api_args_dashboard', '__return_false');
        // add_filter('install_themes_table_api_args_featured', '__return_false');
        // add_filter('install_themes_table_api_args_new', '__return_false');
        // add_filter('install_themes_table_api_args_search', '__return_false');
        // add_filter('install_themes_table_api_args_updated', '__return_false');
        // add_filter('install_themes_table_api_args_upload', '__return_false');
    }

    //0.25 不记录_wp_old_date
    remove_action('post_updated', 'wp_check_for_changed_dates');
    remove_action('attachment_updated', 'wp_check_for_changed_dates');

    //0.26 屏蔽password reset
    add_filter('allow_password_reset', '__return_false');

    //0.27 去掉feed中的危险链接
    remove_action('do_feed_rss2', 'do_feed_rss2', 10);
    add_action('do_feed_rss2', function ($for_comments) {
        if ($for_comments)
            load_template(ABSPATH . WPINC . '/feed-rss2-comments.php');
        else
            load_template(APIP_PLUGIN_DIR . 'ext/apip-rss2.php');
        //load_template(get_stylesheet_directory() . '/my-rss2.php');
    }, 10);

    //0.28
    add_filter('http_headers_useragent', function () {
        return "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36";
    });

    //0.29
    //7.9
    add_action('edit_link', 'apip_update_commenter_url');
    add_action('add_link', 'apip_update_commenter_url');

    //0.30
    add_filter( 'wp_robots', 'apip_robots_noindex' );

    //0.31 新方法屏蔽所有谷歌字体
    add_filter('gettext_with_context', 'apip_disable_google_fonts', 10, 4);

    //0.32 移除AI接口
    add_action('admin_menu', 'apip_remove_menu');

    /** 01 */
    //颜色目前没有函数

    /** 02 */
    //2.1停止自动版本更新　　=>这个必须在config里面设才行，已删除
    //2.2停止自动保存
    if (apip_option_check('auto_save_disabled')) {
        add_action('wp_print_scripts', 'apip_auto_save_setting');
    }
    //2.3是否显示adminbar
    add_filter('show_admin_bar', 'apip_admin_bar_setting');

    //2.4后台英文前台中文
    if (apip_option_check('forground_chinese')) {
        add_filter('locale', 'apip_locale', 99);
    }

    //2.5屏蔽已经注册的open sans
    if (apip_option_check('block_open_sans')) {
        add_action('wp_default_styles', 'apip_block_open_sans', 100);
    }

    //2.6默认留言widget里屏蔽作者
    if (apip_option_check('show_author_comment')) {
        add_filter('widget_comments_args', 'before_get_comments');
    }

    //2.7 搜索结果只有一条时直接跳入，移至apip_template_redirect
    //2.8禁止直接访问wp_comments.php
    if (apip_option_check('protect_comment_php')) {
        add_action('check_comment_flood', 'check_referrer_comment');
    }

    //2.9搜索结果不包括page页面
    if (apip_option_check('search_without_page')) {
        add_filter('pre_get_posts', 'remove_page_search');
    }

    //2.10外链转内链
    if (apip_option_check('redirect_external_link')) {
        add_filter('the_content', 'convert_to_internal_links', 99); // 文章正文外链转换
        add_filter('comment_text', 'convert_to_internal_links', 99); // 评论内容的链接转换
        add_filter('comment_url', 'apip_comment_url', 10, 2); //链接转换
    }

    //2.11移除后台界面的WP版本升级提示
    if (apip_option_check('remove_core_updates')) {
        add_filter('pre_site_transient_update_core', 'remove_core_updates');
    }

    //2.12使能原生的link manager
    if (apip_option_check('enable_link_manager')) {
        add_filter('pre_option_link_manager_enabled', '__return_true');
        //不强行把下面三个转换成网址格式
        remove_filter('pre_link_url', 'esc_url_raw');
        remove_filter('pre_link_image', 'esc_url_raw');
        remove_filter('pre_link_rss', 'esc_url_raw');
        add_filter('manage_link-manager_columns', 'apip_linkmanager_column_header');
        add_filter('manage_link-manager_sortable_columns', 'apip_linkmanager_column_sortable');
        add_filter( 'get_bookmarks','apip_sort_table_by_updated', 10, 2);
        add_action('manage_link_custom_column', 'apip_link_custom_columns', 10, 2);
        add_action('add_meta_boxes_link', 'apip_remake_edit_link_form');
    }

    //2.13 暂停原生的events
    if (apip_option_check('disable_core_events')) {
        remove_action('init', 'wp_schedule_update_checks');
        remove_action('wp_version_check','wp_version_check');
        wp_clear_scheduled_hook('wp_version_check');
        remove_action( 'wp_update_plugins','wp_update_plugins');
        wp_clear_scheduled_hook('wp_update_plugins');
        remove_action('wp_update_themes', 'wp_update_themes');
        wp_clear_scheduled_hook('wp_update_themes');
        remove_action('wp_delete_temp_updater_backups', 'wp_delete_temp_updater_backups');
        wp_clear_scheduled_hook('wp_delete_temp_updater_backups');
        //自动清trash用
        remove_action('wp_scheduled_delete', 'wp_scheduled_delete');
        wp_clear_scheduled_hook('wp_scheduled_delete');
        //site health
        remove_action('wp_site_health_scheduled_check', array( 'WP_Site_Health', 'wp_cron_scheduled_check' ));
        remove_action( 'site_health_tab_content', array( 'WP_Site_Health', 'show_site_health_tab' ) );
        wp_clear_scheduled_hook('wp_site_health_scheduled_check');
        wp_unschedule_hook('wp_site_health_scheduled_check');
        add_filter('pre_get_scheduled_event', 'apip_fake_site_health_scheduled_event', 10, 4);
        //wp_scheduled_auto_draft_delete
        remove_action('wp_scheduled_auto_draft_delete', 'wp_delete_auto_drafts');
        wp_clear_scheduled_hook('wp_scheduled_auto_draft_delete');
    } else {
        remove_filter('pre_get_scheduled_event', 'apip_fake_site_health_scheduled_event');
    }

    /** 03 */
    if (apip_option_check('better_excerpt')) {
        //更好的中文摘要
        add_filter('the_excerpt', 'apip_excerpt', 100);
    }
    if (apip_option_check('header_description')) {
        //网站描述和关键字
        add_action('wp_head', 'apip_desc_tag');
    }

    /** 04 */
    //4.1 头像替换
    add_filter('get_avatar', 'apip_get_cavatar');
    if (apip_option_check('local_gravatar')) {
        //如果选择保存到本地
        add_action('draft_to_publish', 'apip_delete_local_gravatars', 99, 1);
        add_action('new_to_publish', 'apip_delete_local_gravatars', 99, 1);
        add_filter('cron_schedules', 'apip_add_schdule');
        if (!wp_get_schedule('apip_delete_local_gravatars')) {
            wp_schedule_event(current_time('timestamp'), '10Days', 'apip_delete_local_gravatars');
        }
    } else {
        wp_clear_scheduled_hook('apip_delete_local_gravatars');
    }
    //4.2 禁止wordpress把emoji的unicode转换成图片
    if (apip_option_check('replace_emoji')) {
        remove_action('wp_head', 'print_emoji_detection_script', 7);
        remove_action('admin_print_scripts', 'print_emoji_detection_script');
        remove_action('wp_print_styles', 'print_emoji_styles');
        remove_action('admin_print_styles', 'print_emoji_styles');
        remove_filter('the_content_feed', 'wp_staticize_emoji');
        remove_filter('comment_text_rss', 'wp_staticize_emoji');
        remove_filter('wp_mail', 'wp_staticize_emoji_for_email');
        add_filter('wp_resource_hints', 'apip_disable_emojis_remove_dns_prefetch', 10, 2);
        //似乎emoji的转换分两步，第一步是是否把 :P 之类的转换后成unicode，第二步是把emoji的unicode转换成svg。
        //目前认为第一步可以保留，第二步是脱裤子放屁。升一个小版本验证。验证后再升一个版本。
    }

    /** 05 */
    //5.1 广告关键字替换，抢在akimest前面
    add_filter('preprocess_comment', 'hm_check_user', 1);
    add_action('comment_post', 'apip_remember_advertise_comment_details', 10, 3);
    //5.2 无意义留言提示
    add_filter('comment_form_defaults', 'apip_replace_triditional_comment_placeholder_text');
    add_filter('apip_placeholder_text', 'apip_replace_defined_comment_placeholder_text');

    /** 06*/
    //social没有添加项,需要外部手动调用

    /** 07 自定义页面 */
    //7.1 TAGcloud 注册
    if (apip_option_check('apip_tagcloud_enable')) {
        add_shortcode('mytagcloud', 'apip_tagcloud_page');
    }
    //7.2 友链注册
    if (apip_option_check('apip_link_enable')) {
        add_shortcode('mylink', 'apip_link_page');
    }
    //7.3 归档页注册
    if (apip_option_check('apip_archive_enable')) {
        add_shortcode('myarchive', 'apip_archive_page');
    }

    /** 08 */
    //头部动作，一般用于附加css的加载
    //add_action('wp_head','apip_header_actions') ;
    //8.1 prettyprint脚本激活
    //add_action('get_footer','apip_footer_actions') ;

    //8.2 lazyload
    if (apip_option_check('apip_lazyload_enable')) {
        add_filter('the_content', 'apip_lazyload_filter', 200);
        add_filter('post_thumbnail_html', 'apip_lazyload_filter', 200);
    }

    //8.3 结果集内跳转
    if (apip_option_check('range_jump_enable')) {
        add_action('template_redirect', 'apip_keep_query', 9);
    }

    //8.4 留言邮件回复
    if (apip_option_check('notify_comment_reply')) {
        //邮件回复
        add_filter('pre_comment_approved', 'apip_disallow_direct_replay', 10, 2);
        add_action('wp_insert_comment', 'apip_comment_inserted', 99, 2);
    }

    //8.7 发帖天气
    //当作每篇文章都会存草稿.草稿转成公开的时刻为发表时刻
    //add_action( 'draft_to_publish','apip_save_heweather',99,1);
    //add_action( 'draft_to_private','apip_save_heweather',99,1);
    //add_action( 'auto-draft_to_publish','apip_save_heweather',99,1);
    //add_action( 'auto-draft_to_private','apip_save_heweather',99,1);
    //add_action( 'new_to_publish','apip_save_heweather',99,1);
    //add_action( 'new_to_private','apip_save_heweather',99,1);

    //8.10 特色图主颜色按钮
    //必须在admin_init以前
    add_action('add_meta_boxes', 'apip_optimize_edit_boxes');

    //8.12 我的引文
    add_shortcode('mysup', 'apip_sup_detail');
    add_filter('the_content', 'apip_make_sup_anchors', 101);

    //8.14 sitemap相关
    add_filter('wp_sitemaps_add_provider', 'apip_custom_sitemap_output', 10, 2);
    add_filter('wp_sitemaps_taxonomies', 'apip_remove_sitemap_post_tags');
    add_filter('wp_sitemaps_posts_query_args', 'apip_add_posts_excludes_sitemap', 10, 2);
    add_filter('wp_sitemaps_taxonomies_query_args', 'apip_add_taxonomies_excludes_sitemap', 10, 2);

    // Add to the admin_init action hook
    //add_filter('current_screen', 'my_current_screen' );

    //0X 暂时不用了
    //三插件冲突
    //add_action( 'wp_print_scripts', 'apip_filter_filter',2 );

    /** 99 */
    if (apip_option_check('local_widget_enable')) {
        require APIP_PLUGIN_DIR . 'apip-widgets.php';
    }
}
/**
 * 显示当前的画面情报
 * @param mixed $screen
 * @return mixed
 */
function my_current_screen(mixed $screen): mixed
{
    if (defined('DOING_AJAX') && DOING_AJAX)
        return $screen;
    print_r($screen);
    return $screen;
}

register_activation_hook(__FILE__, 'apip_disable_embeds_remove_rewrite_rules');
register_deactivation_hook(__FILE__, 'apip_disable_embeds_flush_rewrite_rules');
//9.7 初始化计划列表，目前只有9.7
init_apip_schdules();
add_action('init', 'apip_init_actions', 9999);

/**
 * @brief   初始化动作
 * @return  void
 * @since   0.0.1
 * @version 1.43.4 移除GoogleSitemapGeneratorLoader的ping搜索引擎的动作
 * @version 1.43.7 移除privicy personal data相关
 * @date    2026-10-23
 */
function apip_init_actions()
{
    //0.A    移除没用的过滤项
    remove_action('wp_head', 'feed_links_extra', 3);
    remove_action('wp_head', 'rsd_link');
    remove_action('wp_head', 'wlwmanifest_link');
    remove_action('wp_head', 'adjacent_posts_rel_link_wp_head', 10);
    remove_action('wp_head', 'wp_generator');
    remove_action('wp_head', 'rest_output_link_wp_head');
    remove_action('wp_head', 'wp_shortlink_wp_head');
    remove_action('xmlrpc_rsd_apis', 'rest_output_rsd');
    remove_action('template_redirect', 'rest_output_link_header', 11);
    remove_action('wp_head', 'wp_oembed_add_discovery_links');
    remove_action('auth_cookie_malformed', 'rest_cookie_collect_status');
    remove_action('auth_cookie_expired', 'rest_cookie_collect_status');
    remove_action('auth_cookie_bad_username', 'rest_cookie_collect_status');
    remove_action('auth_cookie_bad_hash', 'rest_cookie_collect_status');
    remove_action('auth_cookie_valid', 'rest_cookie_collect_status');
    remove_action('user_request_action_confirmed', '_wp_privacy_account_request_confirmed');
    remove_action('user_request_action_confirmed', '_wp_privacy_send_request_confirmation_notification', 12);
    remove_action('init', 'wp_schedule_delete_old_privacy_export_files');
    remove_action('wp_privacy_delete_old_export_files', 'wp_privacy_delete_old_export_files');
    remove_action('rest_api_init', 'rest_api_default_filters', 10);
    remove_action('rest_api_init', 'register_initial_settings', 10);
    remove_action('rest_api_init', 'create_initial_rest_routes', 99);
    remove_action('init', 'rest_api_init');
    remove_action('parse_request', 'rest_api_loaded');
    remove_action('do_pings', 'do_all_pings', 10);
    add_filter('wp_should_disable_pings_for_environment','__return_true');
    remove_filter('the_content', 'capital_P_dangit', 11);
    remove_filter('the_title', 'capital_P_dangit', 11);
    remove_filter('wp_title', 'capital_P_dangit', 11);
    remove_filter('comment_text', 'capital_P_dangit', 31);
    remove_filter('rest_authentication_errors', 'rest_cookie_check_errors', 100);
    remove_filter('wp_privacy_personal_data_exporters', 'wp_register_comment_personal_data_exporter');
    remove_filter('wp_privacy_personal_data_exporters', 'wp_register_media_personal_data_exporter');
    remove_filter('wp_privacy_personal_data_exporters', 'wp_register_user_personal_data_exporter', 1);
    remove_filter('wp_privacy_personal_data_erasers', 'wp_register_comment_personal_data_eraser');

    remove_action( 'application_password_failed_authentication', 'rest_application_password_collect_status' );
    remove_action( 'application_password_did_authenticate', 'rest_application_password_collect_status');
    remove_filter( 'rest_authentication_errors', 'rest_application_password_check_errors', 90 );
    remove_filter( 'rest_authentication_errors', 'rest_cookie_check_errors', 100 );

    //GoogleSitemapGeneratorLoader 的ping动作不要了
    remove_action('sm_ping', array('GoogleSitemapGeneratorLoader', 'call_send_ping'), 10);
    remove_action('sm_ping_daily', array('GoogleSitemapGeneratorLoader', 'call_send_ping_daily'), 10);
    remove_action('transition_post_status', array('GoogleSitemapGeneratorLoader', 'schedule_ping_on_status_change'), 9999);
    wp_clear_scheduled_hook('sm_ping_daily');
    wp_clear_scheduled_hook('sm_ping');
    wp_clear_scheduled_hook('recovery_mode_clean_expired_keys');
    wp_clear_scheduled_hook('wp_privacy_delete_old_export_files');
    delete_transient('sm_ping_post_id');

    remove_action('init', 'wp_schedule_personal_data_cleanup_requests');
    remove_action('init', 'wp_schedule_delete_old_privacy_export_files');
    remove_action('init', '_register_theme_block_patterns');
    wp_clear_scheduled_hook( 'wp_privacy_delete_old_export_files' );
    wp_clear_scheduled_hook( 'wp_privacy_personal_data_cleanup_requests' );
    remove_action( 'wp_privacy_personal_data_cleanup_requests', 'wp_privacy_personal_data_cleanup_requests' );
    remove_action( 'wp_privacy_delete_old_export_files', 'wp_privacy_delete_old_export_files' );
    // 个人站点不需要定期更新用户计数
    remove_action( 'init', 'wp_schedule_update_user_counts' );
    remove_action( 'admin_init', 'wp_schedule_update_user_counts' );
	wp_clear_scheduled_hook( 'wp_update_user_counts' );
    remove_action('publish_post', '_publish_post_hook', 5);
    //移除系统的publish时，xmlrpc、trackback、pingback动作。

    wp_clear_scheduled_hook('do_pings');

    remove_action( 'rest_api_init', 'wp_oembed_register_route' );
    add_filter('use_default_gallery_style', '__return_false'); //不使用默认gallery
    add_filter('xmlrpc_enabled', '__return_false'); //不使用xmlrpc
    add_filter('feed_links_show_comments_feed', '__return_false'); //不输出comments的rss,4.4以上
    add_filter('rest_enabled', '__return_false'); //禁用REST API,4.4以上
    add_filter('rest_jsonp_enabled', '__return_false'); //禁用REST API,4.4以上
    add_filter( 'embed_oembed_discover', '__return_false' );
    remove_filter( 'oembed_dataparse', 'wp_filter_oembed_result', 10 );
    remove_action( 'wp_head', 'wp_oembed_add_discovery_links' );
    remove_action( 'wp_head', 'wp_oembed_add_host_js' );
    remove_filter( 'pre_oembed_result', 'wp_filter_pre_oembed_result', 10 );

    ////0A.2
    ////禁用4.4以后的embed功能
    ////来源:disable-embeds
    /*
    global $wp;
    if ( is_array($wp->public_query_vars) && !empty($wp->public_query_vars) ) {
        $wp->public_query_vars = array_diff( $wp->public_query_vars, array(
            'embed',
        ) );
    }
    remove_action( 'rest_api_init', 'wp_oembed_register_route' );
    add_filter( 'embed_oembed_discover', '__return_false' );
    remove_filter( 'oembed_dataparse', 'wp_filter_oembed_result', 10 );
    remove_action( 'wp_head', 'wp_oembed_add_discovery_links' );
    remove_action( 'wp_head', 'wp_oembed_add_host_js' );
    add_filter( 'tiny_mce_plugins', 'apip_disable_embeds_tiny_mce_plugin' );
    add_filter( 'rewrite_rules_array', 'apip_disable_embeds_rewrites' );
    remove_filter( 'pre_oembed_result', 'wp_filter_pre_oembed_result', 10 );
    if ( class_exists('WP_Embed')) {
        apip_remove_anonymous_object_hook( 'the_content', 'WP_Embed', 'run_shortcode' );
        apip_remove_anonymous_object_hook( 'the_content', 'WP_Embed', 'autoembed' );
    }
    */

    //8.3 结果集内跳转的先决条件
    /*
    if( !session_id() )
    {
        session_start();
    }
    */
    /*if (session_status()!=PHP_SESSION_ACTIVE) {
        session_start();
    }*/
    if (apip_is_debug_mode()) {
        include(plugin_dir_path(__FILE__) . "apip-local-debug.php");
    }
}

/**
 * 保留接口
 * @return void
 */
function apip_header_actions(): void {}

/**
 * @brief 后台初始化
 * @since 0.1.0
 * @version 1.46.2
 * @return void
 * @date 2026-11-18
 */
function apip_admin_init(): void
{
    /** 05  */
    //5.1 广告关键字替换，抢在akimest前面
    add_filter('comment_row_actions', 'apip_show_advertise_comment_details', 10, 2);

    /** 08  */
    //8.8 留言验证问题
    if (apip_option_check('apip_commentquiz_enable')) {
        add_meta_box('apipcommentquiz', '留言验证问题', 'apip_commentquiz_meta_box', 'post', 'side', 'high');
    }
    //增加ajax回调函数
    add_action('wp_ajax_apip_accept_color', 'apip_accept_color');
    add_action('wp_ajax_apip_new_thumbnail_color', 'apip_new_thumbnail_color');
    //8.7
    add_action('wp_ajax_apip_weather_manual_update', 'apip_weather_manual_update');

    //8.11
    //在后台update区域增加不更新gmt的checkbox
    add_action('post_submitbox_misc_actions', 'modify_no_gmt_field');
    add_filter('wp_insert_post_data', 'apip_adjust_modified_date_update', 10, 2);

    /** 09  */
    //9.1 后台taglist增加private和draft计数列
    add_filter("manage_edit-post_tag_columns", 'apip_edit_post_tag_column_header', 10);
    add_action("manage_post_tag_custom_column", 'apip_edit_post_tag_content', 10, 3);

    //9.2 post tag的slug转成utf-8
    add_filter('post_tag_row_actions', 'apip_convert_post_tag_slug_to_utf', 10, 2);

    //9.3 postlist页增加post_tag的下拉过滤项
    add_action('restrict_manage_posts', 'apip_add_post_tag_filter_ddl');

    //9.4 后台增加显示今天要更新天气的贴。
    //0.33 移除Quick Draft和News
    add_action('wp_user_dashboard_setup', 'apip_sanitize_dashboard_widget');
    add_action('wp_dashboard_setup', 'apip_sanitize_dashboard_widget');

    //9.5 后台维护option表
    add_action('wp_ajax_apip_db_maintain', 'apip_db_maintain');

    //9.6 图片上传
    add_action('wp_ajax_apip_upload_image', 'apip_upload_image');
    add_action('wp_ajax_nopriv_apip_upload_image', 'apip_upload_image');

    //9.7 维护历史链接
    add_action('wp_ajax_apip_admin_check_comments_url', 'apip_admin_check_comments_url');
    add_action('transition_comment_status', 'apip_operate_new_commenter_links', 10,3);
    add_action('comment_post', 'apip_operate_theme_commenter_links', 10, 3);
    /*
    $is_history_link_checked = get_option('apip_history_link_checked', false);
    if (false  === $is_history_link_checked) {
        global $wpdb;
        $exception_emails = ['2b@pewae.com', get_option('admin_email')];
        $exception_email_str = implode(', ', $exception_emails);
        $sql = "SELECT c.comment_author_email, c.comment_author_url, c.comment_date_gmt FROM {$wpdb->comments} c"
            . " INNER JOIN ( SELECT MAX(comment_ID) AS comment_ID "
            . " FROM wp_ddif_comments "
            . " WHERE `comment_date_gmt` < DATE_SUB(UTC_TIMESTAMP(), INTERVAL 1 YEAR)"
            . " AND `{$wpdb->comments}`.`comment_author_email` NOT IN ({$exception_email_str}) "
            . " AND `{$wpdb->comments}`.`comment_author_url` <>'' "
            . " GROUP BY comment_author_email "
            . ") t "
            . " ON c.comment_ID = t.comment_ID;";
        $wpdb->prepare($sql);
        if (!wp_next_scheduled('apip_schedule_replace_old_comment_url') && !wp_installing()) {
            wp_schedule_event(time(), 'hourly', 'apip_schedule_replace_old_comment_url');
        }
        add_action('apip_schedule_replace_old_comment_url', 'apip_do_replace_old_comment_url');
    }
    */
    remove_action('admin_print_styles','wp_print_font_faces', 50);
    remove_action('admin_print_styles','wp_print_font_faces_from_style_variations', 50);
    remove_action('admin_enqueue_scripts', 'wp_enqueue_global_styles');
    remove_action('login_enqueue_scripts','wp_enqueue_global_styles');

    remove_action('wp_ajax_heartbeat', 'wp_ajax_heartbeat');
    remove_action('wp_ajax_nopriv_heartbeat', 'wp_ajax_nopriv_heartbeat');

    //0.24 debug时忽略wordpress.org的update检查.
    if (apip_is_debug_mode()) {
        remove_action('upgrader_process_complete', 'wp_update_plugins');
        remove_action('upgrader_process_complete', 'wp_update_themes');
        remove_action('load-plugins.php', 'wp_plugin_update_rows', 20);
        remove_action('load-themes.php', 'wp_theme_update_rows', 20);
        remove_action('load-plugins.php', 'wp_update_plugins');
        remove_action('load-themes.php', 'wp_update_themes');
        wp_unschedule_hook('wp_version_check');
        wp_unschedule_hook('wp_update_plugins');
        wp_unschedule_hook('wp_update_themes');

        remove_action('wp_version_check', 'wp_version_check');
        remove_action('load-plugins.php', 'wp_update_plugins');
        remove_action('load-update.php', 'wp_update_plugins');
        remove_action('load-update-core.php', 'wp_update_plugins');
        remove_action('wp_update_plugins', 'wp_update_plugins');
        remove_action('load-themes.php', 'wp_update_themes');
        remove_action('load-update.php', 'wp_update_themes');
        remove_action('load-update-core.php', 'wp_update_themes');
        remove_action('wp_update_themes', 'wp_update_themes');
        remove_action('update_option_WPLANG', 'wp_clean_update_cache', 10);
        remove_action('wp_maybe_auto_update', 'wp_maybe_auto_update');
        add_filter('user_has_cap', '_debug_ignore_wp_request', 10, 3);
    }
}

/*
$options
00.                                     无选项，必须选中的内容
    0.1                                 Ctrl+Enter提交                      //20200418移除
    0.2                                 屏蔽不必要的js
    0.3                                 屏蔽不必要的style
    0.4                                 feed结尾的追加内容
    0.5                                 追加的快捷按钮
    0.6                                 屏蔽后台的OpenSans
    0.7                                 调整默认的TagCloud Widget
    0.8                                 移除后台的作者列
    0.9                                 版本升级后自动替换掉危险文件(wp-comments-post.php,xmlrpc.php)
    0.11                                移除无用的钩子
    0.12                                禁用古腾堡（5.0后）
    0.13                                替换human_time_diff函数中的英文单词
    0.14                                改善代码在feed里的表现
    0.15                                已删除
    0.16                                强化AdminBar
    0.17                                针对苹果旧设备的访问，减少404
    0.18                                汉字标题自动转utf8字符
    0.19                                autop与shortcode冲突问题  ×已转移到apip
    0.20                                改用户profile不需要邮件确认
    0.21                                设置chrome的标签颜色
    0.22                                移除后台画面的help
    0.23                                禁止edit_lock
    0.24                                debug时忽略wordpress.org的update检查.
    0.25                                停用记录_wp_old_date功能。
    0.26                                屏蔽reset password链接
    0.27                                移除feed中的不良链接
    0.28                                增加wp_remote_get时的伪装头
    0.29                                编辑link时更新时间的补丁    ×已删除 WordPress 6.6以后自己修改了这个bug
    0.30                                archive页面不允许robots记录
    0.31                                6.2以后屏蔽google font的方法。
    0.32                                7.1以后移除AI接口
    0.33                                移除默认的box
01.     颜色选项
02.     高级编辑选项
    2.1     save_revisions_disable      阻止自动版本                ×已删除
    2.2     auto_save_disabled          阻止自动保存
    2.3     show_admin_bar              显示登录用户的admin bar
    2.4     apip_locale                 后台英文前台中文
    2.5     block_open_sans             屏蔽后台的open sans字体
    2.6     show_author_comment         屏蔽作者留言
    2.7     redirect_if_single          搜索结果只有一条时直接跳入
    2.8     protect_comment_php         禁止直接访问wp_comments.php
    2.9     search_without_page         搜索结果中屏蔽page
    2.10    redirect_external_link      外链转内链
    2.11    remove_core_updates         移除后台界面的WP版本升级提示
    2.12    enable_link_manager         后台打开原生的link manager
    2.13    disable_core_events         暂停后台事件
03.     header_description              头部描述信息
    3.1     hd_home_text                首页描述文字
    3.2     hd_home_keyword             首页标签
    3.3     excerpt_length              摘要长度
    3.4     excerpt_ellipsis            摘要结尾字符
04.     GFW选项
    4.1     local_gravatar              头像本地缓存
    4.1.1   gravatar_mirror             头像镜像地址
    4.1.2   available_gravatar_mirrors  头像镜像可用地址
    4.2     replace_emoji               禁止wordpress将emoji的unicode转成图片
05.    留言者控制
   5.1  blocked_commenters              替换广告留言用户名和网址
   5.2                                  无意义留言提示
06.     social_share_enable             社会化分享使能
07.     自定义的shortcode
    7.1     apip_tagcloud_enable        更好看的标签云
    7.2     apip_link_page              自定义友情链接
    7.3     apip_achive_page            自定义归档页
08.     比较复杂的设定
    8.1     apip_codehighlight_enable   代码高亮
            available_codehighlight_tags 代码高亮的tag
    8.2     apip_lazyload_enable        LazyLoad
    8.3                                 结果集内跳转
    8.4.    notify_comment_reply        有回复时邮件提示
    8.7     heweather_key               和风天气/发帖时天气信息
    8.8     apip_commentquiz_enable     回复前答题
    8.9     apip_title_hex_meta_box     手动将标题转换成unicode值的按钮
    8.10    apip_colorthief_meta_box    取特色图片主色调相关内容
    8.11    apip_adjust_modified_date_update 在后台update区域增加不更新gmt的checkbox
    8.12    mysup                       方便使用的引文
    8.13                                手动将标题转换成英文的按钮，与8.9共用metabox
    8.14    apip_sitemap_exclude_categories  优化原生sitemap
09.     后台维护相关
    9.1                                 后台taglist增加private和draft计数列
    9.2                                 post tag的slug转成utf-8
    9.3                                 后台postlist增加post_tag筛选下拉框
    9.4                                 后台显示今日待追加天气的post
    9.5                                 后台维护option表
    9.6                                 后台上传图片功能
    9.7     comment_url_last_check_time 自动维护超过1年没留言的链接
99.     local_widget_enable             自定义小工具
    99.1    local_definition_count      自定义widget条目数
*/

/******************************************************************************/
/*        00.没有选项必须好用                                                     */
/******************************************************************************/
//0.1+
/**
 * @brief   集中加载插件所需要的js和css
 * @fn
 * @since   1.0.0
 * @note    1.0.0       2015-12-11      original\n
 * @note    1.41.0      2026-02-11      统一修改几个js的版本号，改为用宏。
 * @note    1.42.1      2026-06-10      合并并且精简了weather-icons.min.css。\n
 * @version 1.46.3      2026-11-19      修改多个tag拆分时没有trim导致不识别的bug
 * @date    2026-11-19
 * @see     apip_init()
 */
function apip_scripts()
{
    global $apip_options;
    $color_border = isset($apip_options['border_color']) ? $apip_options['border_color'] : "#8a8988";
    $color_link = isset($apip_options['link_color']) ? $apip_options['link_color'] : "#1a5f99";
    $color_font = isset($apip_options['font_color']) ? $apip_options['font_color'] : "#0a161f";
    $color_bg = isset($apip_options['bg_color']) ? $apip_options['bg_color'] : "#ece5df";

    apip_enqueue_custom_style_resources();

    wp_enqueue_style('apip-style-all', APIP_PLUGIN_URL . 'css/apip-all.css', array(), APIP_FRONTEND_CSS_VER);
    wp_enqueue_script('apip-js-option', APIP_PLUGIN_URL . 'js/apip-option.js', array(), APIP_FRONTEND_JS_VER, true);
    $css = '';

    wp_enqueue_style('apip-weather-style', APIP_PLUGIN_URL . 'css/weather-icons.min.css', array(), APIP_FRONTEND_CSS_VER);

    if (is_singular()) {
        wp_enqueue_script('apip-js-singular', APIP_PLUGIN_URL . 'js/apip-singular.js', array(), APIP_FRONTEND_JS_VER, true);
    }

    //0.1 Ctrl+Enter 提交
    //if (is_singular() && comments_open() ) {
    //wp_enqueue_script('apip-comment-form', APIP_PLUGIN_URL . 'js/apip-comment-form.js', array(), "20200417", true);
    //}
    //07
    if (is_singular() && apip_option_check('social_share_enable')) {
        wp_enqueue_script('apip-js-social', APIP_PLUGIN_URL . 'js/apip-social.js', array(), APIP_FRONTEND_JS_VER, true);
    }
    //7.1
    if (is_page('my-tag-cloud') && apip_option_check('apip_tagcloud_enable')) {
        $link_colors = array();
        $bg_colors = array();
        $link_colors = apip_get_link_colors($color_link);
        $bg_colors = apip_get_bg_colors($color_bg);
        $css .= '   ul.tagcloud li {
                        background-color: ' . $color_bg . 'E6;
                    }
                    a.lk0 {
                        color: ' . $link_colors[0] . ';
                    }
                    a.lk1 {
                        color: ' . $link_colors[1] . ';
                    }
                    a.lk2 {
                        color: ' . $link_colors[2] . ';
                    }
                    a.lk3 {
                        color: ' . $link_colors[3] . ';
                    }
                    a.lk4 {
                        color: ' . $link_colors[4] . ';
                    }
                    a.lk5 {
                        color: ' . $link_colors[5] . ';
                    }
                    a.lk6 {
                        color: ' . $link_colors[6] . ';
                    }
                    a.lk7 {
                        color: ' . $link_colors[7] . ';
                    }';
    }
    //7.2
    if (is_page('my_links') && apip_option_check('apip_link_enable')) {
        $css .= '   .url::after {
                        color: ' . $color_link . ';
                    }';
    }
    //7.3
    if ((is_page('archive') || is_page('archives')) && apip_option_check('apip_archive_enable')) {
        $css .= '
                    .post-' . get_the_ID() . ' .entry-content ul li .achp-child {
                        line-height: 1.25rem;
                        font-size: 1rem;
                    }
                    .post-' . get_the_ID() . ' .entry-content ul,
                    .post-' . get_the_ID() . ' .entry-content ol {
                        border: none !important;
                        font-weight: normal !important;
                        text-shadow: none !important;
                    }
                    .post-' . get_the_ID() . ' .entry-content ul:not(.apip-no-disp),
                    .post-' . get_the_ID() . ' .entry-content ol:not(.apip-no-disp) {
                        display: inherit;
                    }';

        wp_enqueue_script('apip-js-achp', APIP_PLUGIN_URL . 'js/apip-achp.js', array(), APIP_FRONTEND_JS_VER, true);
    }
    //8.1
    $agm = array();
    if (isset($apip_options['available_codehighlight_tags']) && trim($apip_options['available_codehighlight_tags']) !== "") {
        $agm = array_map('trim', explode(",", $apip_options['available_codehighlight_tags']));
    } else {
        $agm[] = "testcode";
    }
    if ((in_category('code_share') || has_tag($agm)) && apip_option_check('apip_codehighlight_enable') == 1) {
        add_filter('the_content', 'apip_code_highlight');
        wp_enqueue_script('apip-js-prettify', APIP_PLUGIN_URL . 'js/apip-prettify.js', array(), "20191101", true);
    }

    //8.2
    if (apip_option_check('apip_lazyload_enable')) {
        wp_enqueue_script('apip-js-lazyload', APIP_PLUGIN_URL . 'js/unveil-ui.min.js', array(), '20200413', true);
        wp_localize_script('apip-js-option', 'apipScriptData', array('lazyload' => true));
    }

    //8.8
    if (is_single() && comments_open() && apip_option_check('apip_commentquiz_enable')) {
        wp_enqueue_script('apip-js-comment-quiz', APIP_PLUGIN_URL . 'js/apip-commentquiz.js', array(), APIP_FRONTEND_JS_VER, true);
    }
    if ($css !== '') {
        wp_add_inline_style('apip-style-all', $css);
    }
}
/**
 * @brief    统一处理后台相关的脚本
 * @since    1.20.0
 * @note     1.43.9      2026-10-24      禁用后台Ctrl+K调出命令行 \n
 * @version: 1.43.9
 * @return   void
 * @date     2026-10-24
 */
function apip_admin_scripts(): void
{
    global $apip_options;
    apip_enqueue_custom_style_resources();
    wp_enqueue_style('wp-color-picker');
    wp_enqueue_style('apip-style-option', APIP_PLUGIN_URL . 'css/apip-option.css', array(), APIP_ADMIN_CSS_VER);
    wp_enqueue_style('apip-style-admin', APIP_PLUGIN_URL . 'css/apip-admin.css', array(), APIP_ADMIN_CSS_VER);
    wp_enqueue_script('apip-color-thief', APIP_PLUGIN_URL . 'js/color-thief.js', array(), APIP_ADMIN_JS_VER, true);
    wp_enqueue_script('apip-js-admin', APIP_PLUGIN_URL . 'js/apip-admin.js', array('wp-color-picker'), APIP_ADMIN_JS_VER, true);
    wp_dequeue_script('wp-commands');
    wp_dequeue_style('wp-commands');

    //wp_localize_script('apip-js-admin','yandexkey',$apip_options['yandex_translate_key']);
    //20200416 原0.6功能,移除OpenSans字体
    wp_deregister_style('open-sans');
    wp_register_style('open-sans', false);

    //0.5 后台追加的快捷按钮
    //20250220增加快捷键的方法在6.0之后发生了变化
    wp_enqueue_script('apip-js-quicktags', APIP_PLUGIN_URL . 'js/apip-quicktags.js', array('jquery', 'quicktags'), APIP_ADMIN_JS_VER, true);

    //0.12 古腾堡块编辑相关余孽
    $scripts_to_stub = array(
        'wp-core-commands',
        'wp-commands',
        'wp-preferences',
        'wp-preferences-persistence',
        'heartbeat',
        'wp-api-fetch',
        'wp-core-data',
    );

    foreach ( $scripts_to_stub as $handle ) {
        wp_dequeue_script( $handle );
        wp_deregister_script( $handle );
        wp_register_script( $handle, false );
    }

}

//0.2
/**
 * @brief 屏蔽已装载插件的不必要的js
 * @author me
 * @vrsion 1.20.0
 * @return void
 */
function apip_remove_scripts(): void
{
    global $wp_scripts;
    if (!is_object($wp_scripts) || empty($wp_scripts) || empty($wp_scripts->registered))
        return;
    foreach ($wp_scripts->registered as $libs) {
        $libs->src = str_replace('//ajax.googleapis.com', '//gapis.geekzu.org/ajax', $libs->src);
        //fonts.gmirror.org
    }
    if (!is_admin()) {
        wp_dequeue_script('photocrati_ajax');
        wp_dequeue_script('lazy_resources');
        wp_dequeue_script('frame_event_publisher');
    }
    if (!is_page('gallery')) {
        wp_dequeue_script('jquery-nivo-slider');
        wp_dequeue_script('jquery-shuffle');
    }
}

//0.3
/**
 * @brief 屏蔽不必要的style
 * @vrsion 1.20.0
 * @return void
 */
function apip_remove_styles(): void
{
    global $wp_styles;
    foreach ($wp_styles->registered as $index => $libs) {
        //替换google字体
        if (!empty($libs->src)) {
            if (strpos($libs->src, '//fonts.googleapis.com')) {
                if (apip_is_debug_mode()) {
                    unset($wp_styles->registered[$index]);
                } else {
                    $libs->src = str_replace('//fonts.googleapis.com', '//fonts.loli.net', $libs->src);
                }
            }
        }
    }
    if (!is_page('gallery')) {
        wp_dequeue_style('jquery-plugins-slider-style');
    }
}

//0.4
/**
 * @brief: 在feed中增加相关内容
 * @vrsion 1.20.0
 * @param string $content 文章内容
 * @return string
 */
function apip_addi_feed(string $content): string
{
    if (!is_feed()) {
        return $content;
    }
    $addi = sprintf(
        '<div style="max-width: 520px; margin:0 auto; padding:5px 30px;margin: 15px; border-top: 1px solid #CCC;"><span style="margin-left: 2px; display:block;">《%1$s》采用<a rel="license" href="//creativecommons.org/licenses/by-nc-nd/3.0/cn/deed.zh">署名-非商业性使用-禁止演绎</a>许可协议进行许可。 『%2$s』期待与您交流。</span><div style="display:table;">%3$s</div></div>',
        sprintf('<a href="%1$s">%2$s</a>', get_permalink(get_the_ID()), get_the_title()),
        sprintf('<a href="%1$s">%2$s</a>', get_bloginfo('url'), get_bloginfo('name')),
        sprintf('<div style="margin: 5px 25px; display:table-cell; max-width:500px; "><h3 style="font-size:16px; font-weight:800;" >相关推荐:</h3>%s</div>', apip_related_post())
    );

    $content .= $addi;
    return $content;
}

//0.8 移除后台的作者列
/**
 * @brief 移除post后台的作者一列。
 * @param array $columns
 * @return array
 * @vrsion 1.20.0
 */
function apip_posts_columns(array $columns): array
{
    unset($columns['author']);
    return $columns;
}

//0.9 升级后替换高危文件
/**
 * @brief 升级后替换xmlrpc.php和wp-comments-post.php
 * @param WP_Upgrader $upgrader_object
 * @param array $options
 * @return void
 */
function apip_remove_default_risk_files(WP_Upgrader $upgrader_object, array $options): void
{
    if ('update' === $options['action'] && 'core' === $options['type']) {
        global $wp_filesystem;
        $wp_dir = trailingslashit($wp_filesystem->abspath());
        @$wp_filesystem->copy(APIP_PLUGIN_DIR . 'ext/wp-go-die.php', $wp_dir . 'wp-comments-post.php', true);
        @$wp_filesystem->copy(APIP_PLUGIN_DIR . 'ext/wp-go-die.php', $wp_dir . 'xmlrpc.php', true);
    }
}

//0.10 author页跳转到404
/**
 * @brief 想进入作者页面时直接跳转
 * @return void
 * @vrsion 1.20.0
 */
function apip_redirect_author(): void
{
    if (is_author()) {
        global $wp_query;
        $wp_query->set404();
        wp_redirect(network_site_url('404.php'));
        exit;
    }
}

//0.11 屏蔽留言中的作者名class
/**
 * 屏蔽class中的能泄露作者身份的信息
 * @param array $classes 当前的class表
 * @param string|array $class 当前的class，未使用
 * @param int $comment_ID 当前的comment编号
 * @param WP_Comment $comment 留言类
 * @param mixed $post_id post ID
 * @return array
 * @vrsion 1.20.0
 */
function apip_remove_author_class($classes, $class, $comment_ID, WP_Comment $comment, $post_id)
{
    $c_rm = array();
    if ($comment->user_id > 0 && $user = get_userdata($comment->user_id)) {
        $c_rm[] = 'comment-author-' . sanitize_html_class($user->user_nicename, $comment->user_id);
    }
    $classes = array_diff($classes, $c_rm);
    return $classes;
}

//0.13
/**
 * 将英语字符串替换成汉字
 * @param string $since
 * @ref https://www.syshut.com/human_time_diff-function-localization-with-en-wp.html
 * @return string
 * @vrsion 1.20.0
 */
function apip_replaced_human_time_diff(string $since)
{
    $search = array('years', 'year', 'months', 'month', 'weeks', 'week', 'days', 'day', 'hours', 'hour', 'minutes', 'minute', 'mins', 'min', 'seconds', 'second',);
    $replace = array('年', '年', '个月', '个月', '周', '周', '天', '天', '小时', '小时', '分钟', '分钟', '分钟', '分钟', '秒', '秒',);
    $since = str_replace($search, $replace, $since);
    return $since;
}
//0.15-->2.11
/**
 * 移除升级情报
 * @return object
 * @vrsion 1.20.0
 * @ref https://thomas.vanhoutte.be/miniblog/wordpress-hide-update/
 */
function remove_core_updates(): object
{
    global $wp_version;
    return (object) array('last_checked' => time(), 'version_checked' => $wp_version,);
}

//0.16 优化AdminBar
/**
 * 优化admin bar
 * @return void
 * @vrsion 1.20.0
 */
function apip_admin_bar(): void
{
    global $wp_admin_bar;
    $wp_admin_bar->remove_menu('wp-logo'); //移除Logo
    $wp_admin_bar->remove_menu('updates');
    if (!is_admin()) {
        $wp_admin_bar->remove_menu('customize');
        $wp_admin_bar->add_menu(
            array(
                'id' => 'custom_plugin',
                'title' => 'Plugins',
                'href' => home_url('/', is_ssl() ? 'https' : 'http') . 'wp-admin/plugins.php',
                'parent' => 'site-name',
            )
        );
    } else {
        //后台增加直接跳到草稿
        $wp_admin_bar->add_menu(
            array(
                'id' => 'custom_drafts',
                'title' => 'Drafts',
                'href' => home_url('/', is_ssl() ? 'https' : 'http') . 'wp-admin/edit.php?post_status=draft&post_type=post',
                'parent' => 'site-name',
            )
        );
    }
}

//0.17 减少苹果旧设备访问的404错误
/**
 * 减少苹果旧设备访问的404错误
 * @param array $meta_tags
 * @return array
 * @vrsion 1.20.0
 */
function apip_add_apple_touch_icon(array $meta_tags)
{
    $icon_180 = get_site_icon_url(180);
    if ($icon_180) {
        $meta_tags[] = sprintf('<link rel="apple-touch-icon" href="%s" />', esc_url($icon_180));
    }
    return $meta_tags;
}

//0.18 处理汉字slug
//20211201 原来函数处理的是title,是unicode汉字字符串。现在处理的对象变成了slug，是转换后的%xx形式，所以以前的字符串转换函数不适用。
/**
 * 处理汉字slug
 * @param string $slug
 * @param mixed $term
 * @param mixed $original_slug
 * @vrsion 1.20.0
 */
function apip_unique_term_slug(string $slug, $term, $original_slug): string
{
    return apip_slug_unicode($slug);
}
/**
 * 将slug转成unicode字符串
 * @param string $slug
 * @param mixed $post_ID
 * @param mixed $post_status
 * @param string $post_type
 * @param mixed $post_parent
 * @param mixed $original_slug
 * @return string
 * @vrsion 1.20.0
 */
function apip_unique_post_slug(string $slug, $post_ID, $post_status, string $post_type, $post_parent, $original_slug): string
{
    $public_pts = get_post_types(array('public' => true));
    if (!in_array($post_type, $public_pts)) {
        return $slug;
    }
    return apip_slug_unicode($slug);
}

/**
 * 将字符串转成unicode字符串
 * @param string $strSlug
 * @return string
 * @vrsion 1.20.0
 */
function apip_slug_unicode(string $strSlug): string
{
    $c_count = 0;
    $strRet = "";
    for ($i = 0; $i < strlen($strSlug); $i++) {
        $ch1 = substr($strSlug, $i, 1);
        $byte1st = ord($ch1);
        if ('%' == $ch1) {
            $chs = substr($strSlug, $i, 9);
            $str_tmp = str_replace("%", "", $chs);
            $strRet .= $str_tmp . "-";
            $i += 8;
        } else {
            $strRet .= $ch1;
        }
    }
    $strRet = rtrim($strRet, "-");
    return $strRet;
}

//0.21 设置chrome内核浏览器的tab颜色
//来源：https://developers.google.com/web/updates/2014/11/Support-for-theme-color-in-Chrome-39-for-Android
function apip_set_theme_color()
{
    global $apip_options;
    $color_bg = isset($apip_options['bg_color']) ? $apip_options['bg_color'] : "#ece5df";
    $color_bg = apply_filters('apip_tab_color', $color_bg);
    echo '<meta name="theme-color" content="' . trim($color_bg) . '">';
    //echo '<meta name="theme-color" content="#db5945">';
}

//0.22 移除后台各个画面上的help
//来源:分析代码
function apip_remove_admin_help()
{
    get_current_screen()->remove_help_tabs();
}

/**
 * @brief 禁止edit_lock
 * @group 0.23
 * @since 0.7.1
 * @version 1.43.7      别人也用heartbeat，不能禁止
 * @date 2026-10-23
 */
//0.23 禁止edit_lock
//来源:https://wordpress.stackexchange.com/questions/120179/how-to-disable-the-post-lock-edit-lock
function apip_remove_post_locked()
{
    $current_post_type = get_current_screen()->post_type;

    // Disable locking for page, post and some custom post type
    $post_types_arr = array(
        'page',
        'post',
        'movie',
        'book',
        'game',
        'album'
    );

    if (in_array($current_post_type, $post_types_arr)) {
        add_filter('show_post_locked_dialog', '__return_false');
        add_filter('wp_check_post_lock_window', '__return_false');
        add_filter( 'wp_check_post_lock', '__return_false' );
        //wp_deregister_script('heartbeat');
    }
}
add_action('load-edit.php', 'apip_remove_post_locked');
add_action('load-post.php', 'apip_remove_post_locked');

//0.24 禁止update相关
//0.24.1 debug时去除update相关权限，因为会有连接服务器超时警告
function _debug_ignore_wp_request(array $allcaps, array $caps, array $args)
{
    $server_caps = array('install_languages', 'update_themes', 'update_plugins', 'update_core', 'install_themes', 'install_plugins');
    foreach ($caps as $cap) {
        if (in_array($cap, $server_caps)) {
            $allcaps[$cap] = false;
        }
    }
    return $allcaps;
}

/**
 * @brief   手动编辑用户链接时更新用户链接
 * @param   int $link_id
 * @return  int
 * @since   1.43.1
 * @note    1.43.1  初版
 * @note    1.45.0  意义发生转变，不再更新时间，而是维护字数。
 * @note    1.45.1  允许将localhost保存成空url
 * @version 1.45.2  输入日期时手动编辑日期
 * @date    2026-11-07
 */
function apip_update_commenter_url($link_id)
{
    $exist = get_bookmark($link_id);
    if (null !== $exist) {
        global $wpdb;
        $domain = str_replace(array("http://", "https://", "//"), "", home_url());
        $url = (false === strpos($exist->link_url, $domain)) ? $exist->link_url : '';
        $wpdb->update($wpdb->comments, 
        ['comment_author' => wp_unslash($exist->link_name), 'comment_author_url' => $url],
        ['comment_author_email' => $exist->link_notes]);
        if(apip_is_ymd_date($_POST['link_updated'])) {
            $update_data = [
                'link_updated' => $_POST['link_updated']." 15:30:00",
            ];
            $wpdb->update($wpdb->links, $update_data, ['link_id' => $link_id]);
        }
    }
    return 0;
}

//0.30 不让robot记录archive页面
/**
 * @brief 不让robot记录archive页面
 * @param array $robots
 * @return array
 * @since 1.46.0
 * @version 1.46.0  初版
 * @date  2026-11-17
 */
function apip_robots_noindex($robots) {
    if (is_archive()) {
        $robots['noindex'] = true;
    }
    return $robots;
}

//0.31 新版屏蔽google字体
/**
 * @brief   在_x函数里通过钩子屏蔽google字体。当返回off时，就不再关联字体链接了
 *          设置在gettext_with_context的filter，gettext_with_context会被_x,_ex,_esc_html_x等调用
 * @param string $translation
 * @param string $text
 * @param string $context
 * @param string $domain
 * @return string
 * @group 0.31
 * @see     apip_init()
 * @since 1.46.3
 * @version 1.46.3      2026-11-19  初版
 * @date 2026-11-19
 */
function apip_disable_google_fonts($translation, $text, $context, $domain) {
    if ($context === 'Google Font Name and Variants') {
        return 'off';
    }
    return $translation;
}

//0.32
/**
 * @brief       移除菜单里的Connector，admin_menu的回调
 * @return      void
 * @group       0.32
 * @see         admin_menu
 * @see         apip_init()
 * @since       1.46.3
 * @version     1.46.3      2021-11-20      初版
 * @date        2026-11-20
 */
function apip_remove_menu() {
    remove_submenu_page( 'options-general.php', 'options-connectors.php' );
}

/*                                          00终了                             */

/******************************************************************************/
/*        01.解决中文摘要问题                                                     */
/******************************************************************************/

/*                                          01终了                             */

/******************************************************************************/
/*        02.高级编辑选项（就是全部为T/F的选项）                                       */
/******************************************************************************/
//2.1
/**
 * 作用: 阻止自动生成版本
 * 来源: Amandeep S. Patti
 * URL:  http://www.aspatti.com
 */
function apip_auto_rev_settings()
{
    define('WP_POST_REVISIONS', false);
}

//2.2
/**
 * 作用: 阻止自动保存
 * 来源: Amandeep S. Patti
 * URL:  http://www.aspatti.com
 */
function apip_auto_save_setting()
{
    wp_deregister_script('autosave');
}

/**
 * 作用: 是否显示admin bar
 * 来源: Amandeep S. Patti
 * URL:  http://www.aspatti.com
 */

//2.3
function apip_admin_bar_setting(bool $showvar)
{
    global $show_admin_bar;
    if (apip_option_check('show_admin_bar')) {
        return $showvar;
    } else {
        $show_admin_bar = false;
        return false;
    }
}

//2.4
/**
 * 作用: 后台显示英文,前台显示中文
 * 来源: 自产
 * URL:
 */
function apip_locale(string $locale)
{
    if (is_admin()) {
        return $locale;
    }
    return 'zh_CN';
}

//2.5
/**
 * 作用: 屏蔽后台中的Open Sans.
 * 来源: lifishake原创
 * URL:  https://pewae.com
 */

function apip_block_open_sans(WP_Styles $styles)
{
    $open_sans = $styles->registered['open-sans'];
    if (is_object($open_sans)) {
        $open_sans->src = null;
    }
    return $styles;
}
//2.6
/**
 * 作用: 在comment widget中屏蔽作者.
 * 原理: 访客的user_id = 0
 * 来源: lifishake原创
 * URL:  https://pewae.com
 */

function before_get_comments(array $args)
{
    $args['user_id'] = 0;
    return $args;
}

//2.7
/**
 * 作用: 搜索结果只有一条记录时直接显示内容
 * 来源: 自产
 * URL:
 */
function redirect_single_post()
{
    if (is_search() || is_archive() || is_category() || is_tag()) {
        global $wp_query;
        if ($wp_query->post_count == 1 && $wp_query->max_num_pages == 1) {
            wp_redirect(get_permalink($wp_query->posts['0']->ID));
            exit;
        }
    }
}

//2.8
/**
 * 作用: 禁止直接访问wp_comments.php
 * 来源: 小赖子
 * URL:  https://justyy.com/archives/2465
 */
function check_referrer_comment()
{
    if (!isset($_SERVER['HTTP_REFERER']) || $_SERVER['HTTP_REFERER'] == '') {
        wp_die('spammer狗带。');
    }
}

//2.9
/**
 * 作用: 在搜索结果中屏蔽page页面
 * 来源: Editorial Staff
 * URL: http://www.wpbeginner.com/wp-tutorials/how-to-exclude-pages-from-wordpress-search-results/
 */
function remove_page_search(WP_Query $query)
{
    if ($query->is_search && !$query->is_admin) {
        $query->set('post_type', 'post');
    }
    return $query;
}

//2.10
/**
 * @brief   将content中的内容中的外链改成假内链，内链不加密
 * @param   string|bool $content
 * @return  string|bool
 * @group   2.10
 * @since   1.20.0
 * @note    1.44.6      修改加密算法
 * @note    1.45.6      增加noindex
 * @note    1.46.1      去掉重复的nofollow
 * @note    1.46.4      2026-11-23      从直接的链接形式改成go.html+参数的形式
 * @version 1.46.9      2026-11-27      feed不应该处理
 * @date    2026-11-27
 * @mention WordPress 6.2+
 */
function convert_to_internal_links($content) {
    if(is_feed()) {
        return $content;
    }
    $home = home_url();
    $domain = str_replace(array("http://", "https://", "//"), "", $home);
    if ( class_exists( 'WP_HTML_Tag_Processor' ) ) {
        $processor = new WP_HTML_Tag_Processor( $content );
        while ( $processor->next_tag( 'A' ) ) {
            $href = $processor->get_attribute( 'href' );
            if ( ! $href ) {
                continue;
            }
            $host = wp_parse_url( $href, PHP_URL_HOST );

            if ( empty( $host ) ) {
                // 相对链接，视为内链
            } elseif ( strtolower( $host ) === strtolower( wp_parse_url( home_url(), PHP_URL_HOST ) ) ) {
                // 站内绝对链接
                $href = str_replace(array("http://", "https://", "//", $domain), "", $href);
                $processor->set_attribute('href', $href);
            } else {
                $converted = base64_encode($href);
                if (function_exists('yh_encrypt')) {
                    $converted = yh_encrypt($href);
                    if (false === $converted || empty($converted)) {
                        $converted = base64_encode($href);
                    }
                }
                $processor->set_attribute( 'target', '_blank' );
                $new = home_url(APIP_JUMP_PAGE).'?state=' . $converted;
                $processor->set_attribute('href', $new);
                // 可选：加上安全属性
                $rel = $processor->get_attribute( 'rel' ) ?: '';
                $rels = preg_split( '/\s+/', trim( $rel ), -1, PREG_SPLIT_NO_EMPTY );

                // 去掉我们要重新添加的值
                $rels = array_diff( $rels, [ 'nofollow', 'noopener', 'noindex' ] );

                // 重新加上
                $rels[] = 'noopener';
                $rels[] = 'nofollow';
                $rels[] = 'noindex';
                $processor->set_attribute( 'rel', implode( ' ', $rels ) );
                //$processor->set_attribute( 'rel', trim( $rel . ' noopener noreferrer' ) );
            }
        }
        return $processor->get_updated_html();
    } else {
        return $content;
    }
}

/**
 * @brief 将链接变成内部链接
 * @param string $url
 * @param string $comment_ID
 * @return string
 * @group   7.2
 * @group   2.10
 * @since   1.20.0
 * @note    1.44.3  2016-11-05  修改加密算法
 * @version 1.44.6  2016-11-23  跳转页改名
 * @date    2026-11-23
 */
function apip_comment_url(string $url, string $comment_ID)
{
    if ("" === $url) {
        return "";
    }
    if (is_admin()) {
        return $url;
    }
    $domain = str_replace(array("http://", "https://", "//"), "", home_url());
    if (strpos($url, $domain) === false) {
        if (function_exists('yh_encrypt')) {
            $new = home_url(APIP_JUMP_PAGE) .'?state='. yh_encrypt($url);
        } else {
            $new = home_url(APIP_JUMP_PAGE) .'?state='. base64_encode($url);
        }
        return $new;
    } else {
        return $url;
    }
}

/**
 * @brief   外部跳转前解密
 * @return  void
 * @group   2.10
 * @since   1.20.0
 * @note    1.44.6      修改解密算法
 * @note    1.46.0      2026-11-17  增加noindex
 * @version 1.46.4      2026-11-23  将处理移动到插件的跳转php中
 * @date    2026-11-23
 */
function apip_e2i_redirect() {
    // 获取当前访问的路径（不含查询参数）
    $request_path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

    // 匹配跳转页
    if (preg_match('#'.APIP_JUMP_PAGE.'?$#i', $request_path)) {
        // 覆盖 WordPress 默认可能产生的 404 状态码
        status_header(200);
        include APIP_PLUGIN_DIR . 'ext/jmp.php';
        exit;
    }
}

/**
 * @brief   给link manager的浏览页增加列
 * @param   array $columns
 * @return  array
 * @group   2.12
 * @version 1.43.3  2026-10-19  初版
 * @date 2026-10-19
 */
function apip_linkmanager_column_header($columns) {
    return array(
        'cb'         => '<input type="checkbox" />',
        'name'       => '友链名',
        'mail'      => '邮箱',
        'url'        => 'URL',
        'short'     => '缩写',
        'categories' => '分类',
        'rel'        => '亲密度',
        'visible'    => '固定',
        'rating'     => '评分',
        'updated'   => '更新时间',
    );
}

/**
 * @brief   给link manager 新增加的列增加排序功能
 * @param   array $columns
 * @return  array
 * @group   2.12
 * @version 1.43.3  2026-10-19  初版
 * @date    2026-10-19
 */
function apip_linkmanager_column_sortable($columns) {
    return array(
        'name'    => 'name',
        'mail'    => 'mail',
        'url'     => 'url',
        'visible' => 'visible',
        'rating'  => 'rating',
        'updated' => 'updated',
    );
}

/**
 * @brief   表格默认用updated排序
 * @param   mixed $bookmarks
 * @param   mixed $args
 * @return  mixed
 * @group   2.12
 * @since   1.45.1
 * @version 1.45.1  2026-11-07  初版
 * @date    2026-11-07
 */
function apip_sort_table_by_updated( $bookmarks, $args ) {
    // 只在后台生效
    if ( ! is_admin() ) {
        return $bookmarks;
    }

    $screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
    if ( ! $screen || $screen->id !== 'link-manager' ) {
        return $bookmarks;
    }

    // 用户已经点击某个列排序时，不要覆盖
    if ( ! empty( $_GET['orderby'] ) ) {
        return $bookmarks;
    }

    // 按 link_updated 降序
    usort( $bookmarks, function( $a, $b ) {
        return strcmp( $b->link_updated, $a->link_updated );
    });

    return $bookmarks;
}

/**
 * @brief   显示增加的列
 * @param   string  $column_header_name
 * @param   mixed   $link_id
 * @return  void
 * @group   2.12
 * @since   1.43.3
 * @version 1.43.3 2026-10-19   初版
 * @date    2026-10-19
 */
function apip_link_custom_columns($column_header_name, $link_id) {
    $column_name = '';
    if ('mail' === $column_header_name) {
        $column_name = 'link_notes';
    } else if ('updated' === $column_header_name) {
        $column_name = 'link_updated';
    } else if ('short' === $column_header_name) {
        $column_name = 'link_description';
    }
    if ('' !== $column_name) {
        echo get_bookmark_field($column_name, $link_id, 'raw');
    }
}

//2.12
/**
 * @brief   重画link 编辑画面的box
 * @param   stdClass    $link
 * @return  void
 * @group   2.12
 * @since   1.43.2
 * @version 1.43.2  2026-10-16  初版
 * @date    2026-10-16
 */
function apip_remake_edit_link_form($link) {
    //下面是原顺序
    //add_meta_box('linksubmitdiv', __('Save'), 'link_submit_meta_box', null, 'side', 'core');
    //add_meta_box('linkcategorydiv', __('Categories'), 'link_categories_meta_box', null, 'normal', 'core');
    //add_meta_box('linktargetdiv', __('Target'), 'link_target_meta_box', null, 'normal', 'core');
    //add_meta_box('linkxfndiv', __('Link Relationship (XFN)'), 'link_xfn_meta_box', null, 'normal', 'core');
    //add_meta_box('linkadvanceddiv', __('Advanced'), 'link_advanced_meta_box', null, 'normal', 'core');
    remove_meta_box('linktargetdiv', null, 'normal');
    remove_meta_box('linkxfndiv', null, 'normal');
    remove_meta_box('linkadvanceddiv', null, 'normal');
    add_meta_box('linkreldiv', '关系', 'apip_link_rels_meta_box', null, 'normal', 'core');
    add_meta_box('linkmorediv', '更多', 'apip_link_more_meta_box', null, 'normal', 'core');
}

//2.13
/**
 * @brief   让site_health_scheduled_event返回空event
 * @param   object|null $pre
 * @param   string      $hook
 * @param   array       $args
 * @param   int         $timestamp
 * @return  mixed
 * @group   2.12
 * @since   1.45.6
 * @version 1.45.6      2026-11-12  初版
 * @date    2026-11-12
 * 
 *  */
function apip_fake_site_health_scheduled_event($pre, $hook, $args, $timestamp) {
    if ('wp_site_health_scheduled_check' === $hook) {
        return (object)[
            'hook'      => 'wp_site_health_scheduled_check',
            'timestamp' => time() + ( 6 * MONTH_IN_SECONDS ), 
            'schedule'  => 'weekly',
            'args'      => [],
        ];
    }
    return $pre;
}

/**
 * @brief   重画link manager上的关系box
 * @param   stdClass $link
 * @return  void
 * @group   2.12
 * @version 1.43.2  2026-10-16  初版
 * @date    2026-10-16
 */
function apip_link_rels_meta_box($link) {
    $valid_selections = ["", "neighbor", "friend", "bystanders"];
?>
    <table class="links-table">
        <tr>
            <th scope="row"><label for="link_rel">关系:</label></th>
            <td><select name="link_rel" id="link_rel" size="1">
                    <?php
                    foreach ($valid_selections as $selection) {
                        if (isset($link->link_rel) && esc_attr($link->link_rel) === $selection) {
                            $selected_str = ' selected="selected"';
                        } else {
                            $selected_str = '';
                        }
                        printf('<option value="%1$s" %2$s >%1$s</>', $selection, $selected_str);
                    }
                    ?>
                </select>&nbsp;
            </td>
            <td>
                <input id="link_target_blank" type="hidden" name="link_target" value="_blank" />
            </td>
        </tr>
    </table>
<?php
}

/**
 * @brief   重画link manager上的更多box
 * @param   stdClass $link
 * @return  void
 * @group   7.9
 * @since   1.43.3
 * @note    1.43.3 2026-10-23   初版
 * @version 1.50.2 2026-11-07   增加update。如果输入日期就更新到（旧）日期，否则不变。
 * @date    2026-11-07
 * 
 */
function apip_link_more_meta_box($link)
{
?>
    <table class="links-table" cellpadding="0">
        <tr>
            <th scope="row"><label for="link_notes">邮箱（原名：Notes）</label></th>
            <td><input name="link_notes" class="code" type="text" id="link_notes" maxlength="255" value="<?php echo (isset($link->link_notes) ? esc_attr($link->link_notes) : ''); ?>" /></td>
        </tr>
        <tr>
            <th scope="row"><label for="link_rating">Rating</label></th>
            <td><input name="link_rating" class="code" type="number" id="link_rating" min="0" step="1" value="<?php echo (isset($link->link_rating) ? esc_attr($link->link_rating) : '0'); ?>" /></td>
        </tr>
        <tr>
            <th scope="row"><label for="link_updated">更新日期</label></th>
            <td><input name="link_updated" class="code" type="text" id="link_updated" maxlength="100" value="" /></td>
        </tr>
        <tr>
            <th scope="row"><label for="link_image">未使用（Image Address）</label></th>
            <td><input type="text" name="link_image" class="code" id="link_image" maxlength="255" value="<?php echo (isset($link->link_image) ? esc_attr($link->link_image) : ''); ?>" /></td>
        </tr>
        <tr>
            <th scope="row"><label for="rss_uri">未使用（RSS Address'）</label></th>
            <td><input name="link_rss" class="code" type="text" id="rss_uri" maxlength="255" value="<?php echo (isset($link->link_rss) ? esc_attr($link->link_rss) : ''); ?>" /></td>
        </tr>
    </table>
    <?php
}


/*                                          02终了                             */

/******************************************************************************/
/*        03.文字处理                                  */
/******************************************************************************/
//3.1
/**
 * 作用: header中追加description和keyword.
 * 来源: lifishake原创
 * URL:  http://pewae.com
 */
function apip_desc_tag()
{
    global $apip_options;
    $description = '';
    $keywords = '';
    $ogtype = 'website';
    $banrobot = false;
    $title = get_bloginfo('name');
    $site_img = APIP_GALLERY_URL . "wptm_utils/site-name.png";
    $url = get_permalink();
    if (is_home()) {
        $description = trim($apip_options['hd_home_text']);
        if ('' == $description) {
            $description = get_bloginfo('description');
        }
        $keywords = trim($apip_options['hd_home_keyword']);
        if ('' == $keywords) {
            $tags = get_tags(array('orderby' => 'count', 'order' => 'DESC', 'number' => '10'));
            foreach ($tags as $tag):
                $keywords .= $tag->name . ',';
            endforeach;
        }
    } else if (is_single()) {
        global $post;
        $description = mb_substr(strip_tags(strip_shortcodes($post->post_content)), 0, 240, 'UTF-8') . "...";
        $keywords = "";
        $tags = wp_get_post_tags($post->ID);
        foreach ($tags as $tag):
            $keywords .= $tag->name . ',';
        endforeach;
        $title = $post->post_title;
        $ogtype = "article";
    } elseif (is_category()) {
        $description = category_description();
        $keywords = single_cat_title('', false);
        $banrobot = true;
    } elseif (is_tag()) {
        $description = tag_description();
        $keywords = single_tag_title('', false);
        $banrobot = true;
    } else {
    ?>
        <meta name=" robots" content="noindex, nofollow" />
    <?php
        return;
    }
    $description = htmlspecialchars($description, ENT_QUOTES, 'UTF-8');
    $keywords = htmlspecialchars($keywords, ENT_QUOTES, 'UTF-8');
    ?>
    <meta name="description" content="<?= $description ?>" />
    <meta name="keywords" content="<?= $keywords ?>" />
    <?php if ($banrobot): ?>
        <meta name="robots" content="noindex, nofollow" />
    <?php else: ?>
        <meta property="og:title" content="<?= $title ?>" />
        <meta property="og:description" content="<?= $description ?>" />
        <meta property="og:type" content="<?= $ogtype ?>" />
        <meta property="og:image" content="<?= $site_img ?>" />
        <meta property="og:url" content="<?= $url ?>" />
    <?php endif;
}
//3.2
/**
 * 作用: 子函数,处理UTF8字符串的最后一个符号.
 * 来源: 中文工具箱
 * Author URI: http://yan.me/dia
 */
function utf8_trim(string $str)
{

    $len = strlen($str);
    $hex = '';
    for ($i = strlen($str) - 1; $i >= 0; $i -= 1) {
        $hex .= ' ' . ord($str[$i]);
        $ch = ord($str[$i]);
        if (($ch & 128) == 0)
            return (substr($str, 0, $i));
        if (($ch & 192) == 192)
            return (substr($str, 0, $i));
    }
    return ($str . $hex);
}
//3.3
/**
 * 作用: 精确处理中文excerpt
 * 来源: 综合WP CN Excerpt和中文工具箱
 * URL:  http://yan.me/dia, http://weibo.com/joychaocc
 */
function apip_excerpt(string $text)
{
    global $apip_options;
    //erase short codes
    if (empty($text)) {
        $text = get_the_content();
    }

    $text = strip_shortcodes($text);
    $text = str_replace(']]>', ']]&gt;', $text);
    $text = strip_tags($text);

    //return and spaces
    $search = array(

        '/<br\s*\/?>/' => "\n",

        '/\\n\\n/' => "\n",

        '/&nbsp;/i' => '',

    );

    $text = preg_replace(array_keys($search), $search, $text);

    if ($apip_options['excerpt_length'] > 0) {
        $len = $apip_options['excerpt_length'];
    } else {
        $len = 180;
    }
    $text = mb_substr($text, 0, $len, 'utf-8');

    $text = utf8_trim($text) . $apip_options['excerpt_ellipsis'];
    $text = wpautop($text, true); //wpautop在前面，此时已经被过滤掉了,不加<p>不好看。
    return $text;
}
/*                                          03终了                             */

/******************************************************************************/
/*        04.GFW有关的内容                                                       */
/******************************************************************************/
//4.1
/**
 * 作用: gravatar本地缓存/v2ex镜像
 * 来源: 邪罗刹
 * URL:  http://www.imevlos.com/
 */
function apip_get_cavatar(string $source)
{

    if (!apip_option_check('local_gravatar') && !apip_is_debug_mode()) {
        global $apip_options;
        $str_mirror = isset($apip_options['gravatar_mirror']) ? $apip_options['gravatar_mirror'] : '//gravatar.loli.net/avatar';
        $source = preg_replace('/\/\/\w+\.gravatar\.com\/avatar/', $str_mirror, $source);
        return $source;
    }
    $pos_sch = strpos($source, 'http');
    $src = substr($source, $pos_sch, strpos($source, '\'', $pos_sch) - $pos_sch);
    $tmp = array();
    preg_match('/avatar\/([a-z0-9]+)\?s=(\d+)/', $source, $tmp);
    $abs = APIP_GALLERY_DIR . 'gravatar_cache/' . $tmp[1];
    $dest = APIP_GALLERY_URL . 'gravatar_cache/' . $tmp[1];
    $default = APIP_GALLERY_URL . 'gravatar_cache/default.png';
    if (apip_is_debug_mode()) {
        return '<img alt="" src="' . $default . '" class="avatar avatar-' . $tmp[2] . '" width="' . $tmp[2] . '" height="' . $tmp[2] . '" />';
    }

    if (!is_file($abs)) {
        //$src = 'http://www.gravatar.com/avatar/'.$tmp[1].'?s=64&d='.$default.'&r=G';
        //$src = $g;
        $domain = parse_url($source, PHP_URL_SCHEME) . '://' . parse_url($source, PHP_URL_HOST);
        $response = @wp_remote_get(
            htmlspecialchars_decode($src),
            array(
                'timeout' => 300,
                'stream' => true,
                'filename' => $abs,
                'headers' => array(
                    'Referer' => $domain,
                ),
            )
        );
        if (is_wp_error($response)) {
            return '<img alt="" src="' . $default . '" class="avatar avatar-' . $tmp[2] . '" width="' . $tmp[2] . '" height="' . $tmp[2] . '" />';
        }
    }
    return '<img alt="" src="' . $dest . '" class="avatar avatar-' . $tmp[2] . '" width="' . $tmp[2] . '" height="' . $tmp[2] . '" />';
}

//4.1 保存到本地时建立计划任务时间
function apip_add_schdule(array $schedules)
{
    $schedules['10Days'] = array(
        'interval' => 864000,   //3600*24*10
        'display' => '10 days'
    );
    $schedules['5min'] = array(
        'interval' => 120,
        'display' => '5mins'
    );
    return $schedules;
}

//4.1 清理超期的gravatar头像
//参照:php遍历路径下的文件 https://blog.csdn.net/u012732259/article/details/41645569
function apip_delete_local_gravatars($post)
{
    //其实跟post没什么关系
    $catch_dir = APIP_GALLERY_DIR . 'gravatar_cache/';
    $dirarr1 = glob($catch_dir . '*');
    $dirarr2 = glob($catch_dir . '*.jpg');
    $files = array_merge($dirarr1, $dirarr2);
    foreach ($files as $f) {
        if (!is_file($f)) {
            unlink($f);
        } else {
            if (time() - filemtime($f) > 3600 * 24 * 91) {
                //删除91天以上的缓存头像
                unlink($f);
            }
        }
    }
}

//4.2
/**
 * 作用: 替换emoji服务器地址,同时会修改'dns-prefetch'
 * 来源: Ryan Hellyer
 * URL： https://geek.hellyer.kiwi/plugins/disable-emojis/
 * 说明: 这个方法比之前的替换emoji_url的方法介入的早，所以使用这个方法。未来可以扩展到其他需要替换的被强的网址。
 */

function apip_disable_emojis_remove_dns_prefetch(array $urls, string $relation_type)
{

    if ('dns-prefetch' == $relation_type) {

        $emoji_svg_url_bit = 'https://s.w.org/images/core/emoji/';
        foreach ($urls as $key => $url) {
            if (strpos($url, $emoji_svg_url_bit) !== false) {
                unset($urls[$key]);
            }
        }
    }

    return $urls;
}


/*                                          05终了                             */

/******************************************************************************/
/*        05.控制留言者                                                        */
/******************************************************************************/
//5.1
/**
 * @brief   替换广告留言
 * @param   array $comment
 * @return  array
 * @since   0.8.0
 * @note    1.46.3      2026-11-19  修改explode的结果没加trim的bug
 * @version 1.47.2      2026-12-11  垃圾邮箱改用宏
 * @date    2026-12-11
 */
function hm_check_user(array $comment)
{
    global $apip_options;
    $str_author = $comment['comment_author'];
    $str_author_url = $comment['comment_author_url'];
    $str_author_email = APIP_RUBBISH_EMAIL;
    $str_include = $apip_options['blocked_commenters'];
    $str_replacement = "癞皮狗";
    $show_random = 'false';
    $forbiddens = apip_explode($str_include);
    //20260407 增加全英文假gmail的spam屏蔽
    $block = false;
    $email = isset($comment['comment_author_email']) ? strtolower(trim($comment['comment_author_email'])) : '';
    $content = isset($comment['comment_content']) ? strtolower(trim($comment['comment_content'])) : '';
    if (false != strstr($email, "gmail.com")) {
        if (substr_count($email, '.') >= 4) {
            if (mb_check_encoding($content, 'ASCII') && false === strpos($content, ' ')) {
                $block = true;
            }
        }
    }
    if ($block) {
        wp_die('Blocked.', 'Ya', array('response' => 418));
    }
    $show_forbidden = "";
    foreach ($forbiddens as $forbidden) {
        if ($forbidden && false != strstr($str_author, $forbidden)) {
            $show_forbidden = $forbidden;
            break;
        }
        $short_url = str_replace(array('http://', 'https://', 'www.'), '', $str_author_url);
        if ($forbidden && $short_url && false != strstr($short_url, $forbidden)) {
            $show_forbidden = $forbidden;
            break;
        }
    }
    if ($show_forbidden !== "") {
        $push_comment = array();
        $comment['comment_o_author'] = $comment['comment_author'];
        $comment['comment_o_email'] = $comment['comment_author_email'];
        $comment['comment_o_url'] = $comment['comment_author_url'];
        $comment['comment_forbidden'] = $show_forbidden;
        $comment['comment_author'] = $str_replacement;
        $comment['comment_author_email'] = $str_author_email;
        if ('true' == $show_random) {
            $rand_posts = get_posts(array('numberposts' => 1, 'orderby' => 'rand'));
            $comment['comment_author_url'] = get_permalink($rand_posts[0]->ID);
        } else {
            $comment['comment_author_url'] = "";
        }
    }
    return $comment;
}

function apip_remember_advertise_comment_details(int $comment_ID, $approved, array $commentdata)
{
    if (!isset($commentdata['comment_o_author']) || !isset($commentdata['comment_forbidden'])) {
        return;
    }
    $comment_meta = array();
    $comment_meta['o_email'] = isset($commentdata['comment_o_email']) ? $commentdata['comment_o_email'] : '';
    $comment_meta['o_url'] = isset($commentdata['comment_o_url']) ? $commentdata['comment_o_url'] : '';
    $comment_meta['forbidden'] = $commentdata['comment_forbidden'];
    $comment_meta['o_author'] = $commentdata['comment_o_author'];
    add_comment_meta($comment_ID, 'apip_hm_original', $comment_meta, true);
}

function apip_show_advertise_comment_details(array $actions, WP_Comment $comment)
{
    $comment_meta = get_comment_meta($comment->comment_ID, 'apip_hm_original', true);
    if ($comment_meta) {
        $format = '<span data-comment-id="%d" data-post-id="%d" class="original_key" >%s</span>';
        $actions['original_key'] = sprintf($format, $comment->comment_ID, $comment->comment_post_ID, $comment_meta['o_author']);
        //echo $comment_meta['o_author']/*.' / '.$comment_meta['o_url'] .' / '.$comment_meta['o_email'].' /<b> '.$comment_meta['forbidden'].'</b>'*/;
    }
    return $actions;
}

//5.2 无意义留言提示
function apip_replace_triditional_comment_placeholder_text(array $default)
{
    $text = '纷纷多言，岂能有益于左右。';
    $default['field'] = sprintf('<p class="comment-form-comment"><label for="comment">Comment</label> <textarea id="comment" name="comment" cols="45" rows="8" maxlength="65525" aria-required="true" required="required" placeholder="%s"></textarea></p>', $text);
    return $default;
}

function apip_replace_defined_comment_placeholder_text($default)
{
    $text = '纷纷多言，岂能有益于左右。';
    return $text;
}

/*                                          05终了                             */

/******************************************************************************/
/*        06.社会化分享                                                         */
/******************************************************************************/

/**
 * 作用: 取得社会化链接（外部接口）
 * 来源: 自产
 * URL:
 */
function apip_get_social()
{
    $ret = '';
    $count = 0;
    $intro = '<span>分享到:</span>';
    if (apip_option_check('social_share_enable')) {
        if (apip_option_check('social_share_twitter')) {
            $ret .= '<a class="sharebar-twitter" rel="nofollow" id="twitter-share" title="Twitter" ></a>';
            $count++;
        }
        if (apip_option_check('social_share_sina')) {
            $ret .= '<a class="sharebar-weibo" rel="nofollow" id="sina-share" title="sina" ></a>';
            $count++;
        }
        if (apip_option_check('social_share_facebook')) {
            $ret .= '<a class="sharebar-facebook" rel="nofollow" id="facebook-share" title="facebook" ></a>';
            $count++;
        }
        if ($count > 0) {
            $ret = '<div id="sharebar">' . $intro . $ret . '</div>';
        }
    }
    return $ret;
}
/*                                          07终了                             */

/******************************************************************************/
/*        07.自定义SHORTCODE                                                   */
/******************************************************************************/
//7.1自定义标签云
/**
 * 作用: 更好看的标签云
 * 来源: 自产
 * URL:
 */
function apip_tagcloud_page($params = array())
{

    extract(shortcode_atts(array(
        'orderby' => 'count',       // sort by name or count
        'order' => 'DESC',      // in ASCending or DESCending order
        'number' => '169',          // limit the number of tags
        'wrapper' => 'li',      // a tag wrapped around tag links, e.g. li
        'sizeclass' => 'tagged',    // the tag class name
    ), $params));
    // initialize
    $ret = '<ul class="tagcloud">';
    $min = 9999999;
    $max = 0;
    // fetch all WordPress tags
    $tags = get_tags(array('orderby' => $orderby, 'order' => $order, 'number' => $number));
    // get minimum and maximum number tag counts
    $index = 0;

    foreach ($tags as $tag) {
        if ($index < 3) {
            $tag->parent = 6;
        } elseif ($index < 13) {
            $tag->parent = 5;
        } elseif ($index < 39) {
            $tag->parent = 4;
        } elseif ($index < 91) {
            $tag->parent = 3;
        } elseif ($index < 143) {
            $tag->parent = 2;
        } else {
            $tag->parent = 1;
        }
        $index++;
    }

    shuffle($tags);
    // generate tag list
    foreach ($tags as $tag) {
        $url = get_tag_link($tag->term_id);
        $title = $tag->count . ' article' . ($tag->count == 1 ? '' : 's');
        $class = $sizeclass . $tag->parent . ' lk' . $tag->term_id % 8;
        $ret .= ($wrapper ? "<$wrapper>" : '');
        $ret .= "<a href='{$url}' rel='external nofollow' class='{$class}' title='{$title}'>";
        $ret .= "{$tag->name}</a>";
        $ret .= ($wrapper ? "</$wrapper>" : '');
    }
    $ret = str_replace(get_bloginfo('url'), '', $ret);
    $ret .= '</ul>';
    return $ret;
}

//7.2自定义友情链接页
/**
 * 作用: 取出一定时间内被博主回复最多的留言者
 * 来源: 自产
 * URL:
 */

/**
 * @brief   自定义友情链接页
 * @return  void
 * @since   0.5.2
 * @version 1.44.6      2026-11-23      尝试对于友链不加密
 * @date    2026-11-23
 */
function apip_link_page() {
    remove_filter('the_content', 'convert_to_internal_links');
    $links = apip_get_links();
    $ret = '<ul class = "apip-links">';
    foreach ($links as $link) {
        $parm = sprintf(
            '<li><a href="%1$s" target="_blank" class="url">%2$s</a></li>',
            $link->comment_author_url,
            $link->comment_author
        );
        $ret .= $parm;
    }
    $ret .= '</ul>';
    echo $ret;
}

//7.3自定义归档页
/**
 * 作用: JQuery效果的归档页
 * 来源: http://skatox.com/blog/
 * URL: http://skatox.com/blog/jquery-archive-list-widget
 */
function apip_build_cat_html(object $cat, int $is_child = 0)
{
    global $cat_relation;
    $child_html = '';
    $exlude = array();
    if (array_key_exists($cat->term_id, $cat_relation)) {
        $child_html .= '<ul class="achp-child apip-no-disp">';
        foreach ($cat_relation[$cat->term_id] as $child) {
            /*递归*/
            $child_html .= apip_build_cat_html($child, 1);
        }
        $child_html .= '</ul>';
        $exlude = $cat_relation[$cat->term_id];
        unset($cat_relation[$cat->term_id]);
    }

    $post_html = '';
    $getpostsargs = array();
    $getpostsargs['posts_per_page'] = -1;
    $getpostsargs['orderby'] = 'date';
    $getpostsargs['order'] = 'ASC';
    $getpostsargs['category__in'] = array($cat->term_id);
    $getpostsargs['post_status'] = 'publish';
    $getpostsargs['post_type'] = 'post';
    $posts = get_posts($getpostsargs);
    if (!empty($posts)) {
        $post_html .= '<ul class="achp-child apip-no-disp">';
        foreach ($posts as $post) {
            $post_html .= "<li class=\"achp-parent apip-no-disp\">";
            $post_html .= sprintf(
                "<a href=\"%s\" title=\"%s\">%s</a>",
                get_permalink($post->ID),
                htmlspecialchars($post->post_title),
                $post->post_title
            );
            $post_html .= '</li>'; //achp-child
        }
        $post_html .= '</ul>';
    }
    $html = sprintf(
        "<li class = \"achp-parent %s \"><a class=\"achp-sig\" href=\"#\" title=\"%s\"><span class=\"achp-symbol suffix \">[+]</span></a><a href=\"%s\" title=\"%s\">%s<span class=\"achp_count\">(%s)</span></a>%s%s</li>",
        $is_child ? 'apip-no-disp' : '',
        $cat->cat_name,
        get_category_link($cat->term_id),
        $cat->cat_name,
        $cat->cat_name,
        $cat->count,
        $child_html,
        $post_html
    );

    return $html;
}

/**
 * @brief  生成自定义的archive页面
 * @return void
 * @since  0.5.0
 * @version 1.46.3  2026-11-19  修改explode带空格的问题
 * @date    2026-11-19
 */
function apip_archive_page()
{
    global $wpdb;

    //
    /* 日期归档 */
    $sql_total_count = "SELECT YEAR(post_date) AS `year`, MONTH(post_date) AS `month`, count(ID) as `count`, GROUP_CONCAT(ID) AS `posts` FROM $wpdb->posts WHERE post_type = 'post' AND post_status = 'publish' GROUP BY YEAR(post_date), MONTH(post_date) ORDER BY post_date DESC LIMIT 99999";

    $ret = '<h2 class="apip-h2">日期归档</h2><ul class="achp-widget">';
    $all_result = $wpdb->get_results($sql_total_count);
    $last_year = "";
    $month_str = "";
    $total_month = "";
    $year_count = 0;
    $i = 0;
    $result_count = count($all_result);
    foreach ($all_result as $result) {

        //-------------
        $monthLink = get_month_link($result->year, $result->month);
        $monthFormat = $result->month < 10 ? '0' . $result->month : $result->month;
        $month_str .= "<li class=\"achp-parent apip-no-disp\" >" .
            "<a class=\"achp-sig\" href=\"#\" title=\"{$monthFormat}\"><span class=\"achp-symbol suffix\">[+]</span></a>" .
            "<a href=\"{$monthLink}\" title=\"{$monthFormat}\">{$monthFormat}({$result->count})</a>";
        $month_str .= "<ul class = \"achp-child apip-no-disp\">";
        $includes = array_map('trim', explode(",", $result->posts));
        $getpostsargs = array();
        $getpostsargs['posts_per_page'] = -1;
        $getpostsargs['orderby'] = 'date';
        $getpostsargs['order'] = 'DESC';
        $getpostsargs['include'] = $includes;
        $posts = get_posts($getpostsargs);
        foreach ($posts as $post) {
            $month_str .= "<li class=\"achp-child apip-no-disp\">";
            $month_str .= sprintf(
                "<a href=\"%s\" title=\"%s\">%s</a>",
                get_permalink($post->ID),
                htmlspecialchars($post->post_title),
                $post->post_title
            );
            $month_str .= '</li>'; //achp-child
        }
        $month_str .= "</ul>";
        $month_str .= "</li>"; //achp_months
        //-------------
        if (((!empty($last_year) && $result->year !== $last_year) || $i == $result_count - 1) && $year_count > 0) {
            $yearLink = get_year_link($last_year);
            $ret .= "<li class=\"achp-parent\">" .
                "<a class=\"achp-sig\" title=\"{$last_year}\" href=\"#\">" .
                "<span class=\"achp-symbol suffix\">[+]</span>" .
                "</a><a href=\"{$last_year}\" title=\"{$last_year}\">" .
                "{$last_year} ({$year_count})" .
                "</a><ul class=\"achp-child apip-no-disp\">";
            $ret .= $total_month;
            $ret .= "</ul></li>";
            $total_month = $month_str;
            $month_str = "";
            $year_count = $result->count;
            if ($i == $result_count - 1 && $result->year != $last_year) {
                $yearLink = get_year_link($result->year);
                $ret .= "<li class=\"achp-parent\">" .
                    "<a class=\"achp-sig\" title=\"{$result->year}\" href=\"#\">" .
                    "<span class=\"achp-symbol suffix\">[+]</span>" .
                    "</a><a href=\"{$result->year}\" title=\"{$result->year}\">" .
                    "{$result->year} ({$result->count})" .
                    "</a><ul class=\"achp-child apip-no-disp\">";
                $ret .= $total_month;
                $ret .= "</ul></li>";
            }
        } else {
            $total_month .= $month_str;
            $year_count += $result->count;
            $month_str = "";
        }
        $last_year = $result->year;
        $i++;
    } //for each year result
    $ret .= "</ul>"; //achp-widget

    /* 类别归档 */
    $all_cats = get_categories(
        array(
            'type' => 'post',
            'orderby' => 'term_id',
            'order' => 'ASC',
            'hide_empty' => 1,
            'hierarchical' => 1,
            'pad_counts' => true,
        )
    );
    global $cat_relation;
    $cat_relation = array();
    foreach ($all_cats as $cat) {
        if ($cat->parent !== 0) {
            $cat_relation[$cat->parent][] = $cat;
        }
    }
    $ret .= '<h2 class="apip-h2">分类归档</h2><ul class="achp-widget">';
    foreach ($all_cats as $cat) {
        if ($cat->parent === 0)
            $ret .= apip_build_cat_html($cat, 0);
    }
    $ret .= '</ul>'; //ul achp-widget
    echo $ret;
}
/*                                          07终了                             */

/******************************************************************************/
/*        08.比较复杂的设置                                                      */
/******************************************************************************/
//8.1 codehighlight相关（0.14）20191101修正，改为js内自行调用函数
/**
 * 作用: 在页脚激活JS
 * 来源: 自产
 * URL:
 */
function apip_footer_actions()
{
    /*
    global $apip_options ;
    //9.1
    if ( (in_category('code_share') || has_tag('testcode')) && apip_option_check('apip_codehighlight_enable') )
    {
?>
        <script type="text/javascript">
            window.onload = function(){prettyPrint();};
        </script>
<?php
    }*/
}

/**
 * 作用: 过滤引号
 * 来源: 自产
 * URL:
 */
function wch_stripslashes(string $code)
{
    $code = str_replace('\\"', '"', $code);
    $code = htmlspecialchars($code, ENT_QUOTES);
    return $code;
}
/**
 * 作用: 追加prettyprint风格
 * 来源: prettyprint
 * URL: https://github.com/mre/prettyprint
 */
function apip_code_highlight(string $content)
{
    $result = preg_replace_callback('/<pre(.*?)>(.*?)<\/pre>/is', function ($matches) {
        return '<pre class=" prettyprint ">' . wch_stripslashes($matches[2]) . '</pre>';
    }, $content);
    return $result;
}

function wch_stripaddr(string $code)
{
    $code = str_replace(array("&#038;", "&amp;"), "&", $code);
    return $code;
}

//8.2 Lazyload相关
/**
 * 作用: lazyload过滤,替换src为data-src
 * 来源: 自产
 * URL:
 */
function apip_lazyload_filter(string $content)
{
    if (is_feed()) {
        return $content;
    }
    if (!preg_match('/<\s*img\s/i', $content)) {
        return $content;
    }
    //$content = esc_html($content);
    if (preg_match('/&[a-zA-Z0-9#]+;/', $content)) {
        $content = wp_specialchars_decode($content, ENT_QUOTES);
    }
    $dom = new DOMDocument('1.0', 'UTF-8');
    @$dom->loadHTML('<?xml encoding="UTF-8"><!DOCTYPE html><head><meta charset="UTF-8"></head><body>' . $content . '</body></html>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
    //@$dom->createElement();
    foreach ($dom->getElementsByTagName('img') as $node) {
        if ($node instanceof DOMElement) {
            $oldsrc = $node->getAttribute('src');
            $node->setAttribute("data-src", $oldsrc);
            $node->setAttribute("data-unveil", "true");
            $newsrc = APIP_PLUGIN_URL . 'img/blank.gif'; //'data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7';
            $node->setAttribute("src", $newsrc);
        }
    }
    $body = $dom->getElementsByTagName('body')->item(0);
    if ($body) {
        $newHtml = '';
        foreach ($body->childNodes as $node) {
            $newHtml .= $dom->saveHTML($node);
        }
    } else {
        $newHtml = $content;
    }
    /*
    $newHtml = preg_replace('/^<!DOCTYPE.+?>/', '', str_replace( array('<html>', '</html>', '<body>', '</body>'), array('', '', '', ''), $dom->saveHTML()));
    $newHtml = esc_html( $newHtml );
    */
    return $newHtml;
}

//8.3 范围内跳转
/**
 * 作用: 范围内查找的动作追加.
 * 来源: 自产
 * URL:
 */
function apip_keep_query()
{
    global $wp_query;

    if (isset($_COOKIE['last_tax'])) {
        $old_tax = $_COOKIE['last_tax'];
    } else {
        $old_tax = '';
    }
    $new_tax = '';
    if (is_search() || is_archive()) {
        if (is_search()) {
            $new_tax = "搜索结果:" . get_search_query(false);
        } else if (is_category()) {
            $new_tax = "分类:" . single_cat_title('', false);
        } else if (is_tag()) {
            $new_tax = "标签:" . single_tag_title('', false);
        } else if (is_year()) {
            $new_tax = "年:" . get_the_date('Y');
        } else if (is_month()) {
            $new_tax = "月:" . get_the_date('F Y');
        } else if (is_day()) {
            $new_tax = "日:" . get_the_date(get_option('date_format'));
        } else {
            setcookie('last_tax', '', 0);
            setcookie('tax_ids', '', 0);
            return;
        }
        if ($new_tax != $old_tax) {
            $vars = $wp_query->query_vars;
            $vars['posts_per_page'] = 9999;
            $vars['order'] = "ASC";
            $myquery = new WP_Query($vars);
            if ($myquery->post_count == 1 && $myquery->max_num_pages == 1) {
                wp_reset_postdata();
                setcookie('last_tax', '', 0);
                setcookie('tax_ids', '', 0);
                return;
            }
            setcookie('last_tax', $new_tax, 0);
            setcookie('tax_ids', implode(',', wp_list_pluck($myquery->posts, 'ID')), 0);
            wp_reset_postdata();
        }
    } else if (!is_single()) {
        setcookie('last_tax', '', 0);
        setcookie('tax_ids', '', 0);
    } else {
        //single
        $ID = get_the_ID();
        if (empty($old_tax) || !isset($_COOKIE['tax_ids']) || empty($_COOKIE['tax_ids'])) {
            return;
        }
        $arr_taxes = array_map('trim', explode(',', $_COOKIE['tax_ids']));
        if (FALSE === array_search($ID, $arr_taxes)) {
            setcookie('last_tax', '', 0);
            setcookie('tax_ids', '', 0);
            return;
        }
    }
}

/**
 * @brief 回复非博主时自动变成待验证
 * @param int|string|WP_Error $approved
 * @param array               $comment_data
 * @return int|string|WP_Error
 * @group   8.4
 * @see     filter: pre_comment_approved
 * @since   1.47.2
 * @version 1.47.2      2026-12-10   初版
 * @date    2026-12-10
 */
function apip_disallow_direct_replay($approved, $comment_data) {
    if (0 !== (int)$comment_data['comment_parent'] &&
     0 === (int)$comment_data['user_id'] &&
     1 === $approved) {
        $comment_parent = get_comment($comment_data['comment_parent']);
        if ($comment_parent && 
                (0 === (int)$comment_parent->user_id ||
                 1 !== (int)$comment_parent->comment_approved)) {
            $approved = 0;
        }
    }
    return $approved;
}

/**
 * @brief 邮件回复主函数
 * @param   mixed       $comment_id
 * @param   WP_Comment  $comment_object
 * @return  void
 * @group   8.4
 * @since   0.6.2
 * @rel     http://kilozwo.de/wordpress-comment-email-reply-plugin
 * @note    1.46.5      2026-11-26  修改了风格和布局，改用tab
 * @note    1.46.6      2026-11-26  紧急修复，取的时间应该是留言时间而不是发帖时间
 * @note    1.46.7      2026-11-26  紧急修复，取的comment link应该传comment id
 * @note    1.47.1      2026-12-04  增加对是否是已通过留言的判断
 * @version 1.47.2      2026-12-11  增加对广告垃圾关键字的跳过
 * @date    2026-12-11
 */
function apip_comment_inserted($comment_id, WP_Comment $comment_object) {
    if (apip_is_debug_mode()) {
        return;
    }
    if ($comment_object->comment_parent <= 0) {
        return;
    }
    if ($comment_object->comment_approved !== '1') {
        return;
    }
    $comment_parent = get_comment($comment_object->comment_parent);
    if (!$comment_parent) {
        return;
    }
    //回复自己不发邮件
    if (
        $comment_parent->comment_author_email === $comment_object->comment_author_email &&
        $comment_parent->comment_author_email !== get_bloginfo('admin_email')
    ) {
        return;
    }
    //广告留言不参与
    if (APIP_RUBBISH_EMAIL === $comment_object->comment_author_email ||
        APIP_RUBBISH_EMAIL === $comment_parent->comment_author_email) {
        return;
    }
    $blog_name = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
    $style_font_family="font-family:Helvetica,'PingFang SC','Hiragino Sans GB','Microsoft YaHei',Arial,sans-serif;";
    $color_border = "#e2e2df";
    $color_background = "#f2f2eb";
    $color_block_bg = "#fbfbf8";
    $color_font = "#100f0f";
    $color_second_font = "#686866";
    $color_button_bg = $color_font;
    $color_button_font = $color_background;
    $style_border_line = "border:1px solid " .$color_border .";";
    $style_radius_outer = "border-radius:12px;";
    $style_radius_inner = "border-radius:8px;";
    $style_font_size_big = "font-size:14px;line-height:1.75;";
    $style_font_size_small = "font-size:12px;line-height:1.6;";
    $style_margin_center = "margin:0 auto;";
    $style_box_shadow = "box-shadow:0 4px 16px #e8e8e5;";
    $style_intro = "margin:0 0 8px 2px;color:{$color_second_font};" .$style_font_size_small;
    $style_word_padding = "padding:0 4px;";
    $style_block_table = "margin:0 0 20px;border-collapse:separate;".$style_box_shadow;
    $style_block_td =   "padding:16px 18px;word-break:break-word;" 
                        .$style_font_size_big
                        .$style_radius_inner
                        .$style_border_line
                        ."background:{$color_block_bg};"
                        ."color:{$color_font};";

    $intro_1 = sprintf(
        '<div style="%1$s">关于本站话题<a href="%2$s" target= "_blank" style= "color:#995030;font-weight:bold;text-decoration:none; %3$s">《%4$s》</a>的留言：</div>',
        $style_intro,
        get_permalink($comment_object->comment_post_ID),
        $style_word_padding,
        get_the_title($comment_object->comment_post_ID));

    $commenter_url = $comment_object->user_id ? get_bloginfo('url') : $comment_object->comment_author_url;
    $commenter_name = $comment_object->user_id ? "博主" : $comment_object->comment_author;
    $commenter_part = $commenter_url ? 
                        sprintf('<a href="%1$s" target= "_blank" style= "color:#995030;font-weight:bold;text-decoration:none; %2$s">%3$s</a>',
                            $commenter_url,
                            $style_word_padding,
                            $commenter_name)
                        : sprintf('<span style="font-weight:bold;%1$s">%2$s</span>',
                            $style_word_padding,
                            $commenter_name);
    $intro_2 = sprintf(
        '<div style="%1$s">于<i style="%2$s">%3$s</i>被%4$s回复了：</div>',
        $style_intro,
        $style_word_padding,
        substr($comment_object->comment_date, 2, -3),
        $commenter_part);

    $table_block_1 = sprintf(
        '<table width= "100%%" cellpadding= "0" cellspacing= "0" border= "0" style= "%1$s"><tr><td style="%2$s">%3$s</td></tr></table>',
        $style_block_table,
        $style_block_td,
        $comment_parent->comment_content);

    $table_block_2 = sprintf(
        '<table width= "100%%" cellpadding= "0" cellspacing= "0" border= "0" style= "%1$s"><tr><td style="%2$s">%3$s</td></tr></table>',
        $style_block_table,
        $style_block_td,
        $comment_object->comment_content);

    $tr_main = sprintf(
        '<tr><td style="padding:20px 20px 6px; color:%1$s; %2$s">%3$s%4$s%5$s%6$s</td></tr>',
        $color_font,
        $style_font_size_big,
        $intro_1,
        $table_block_1,
        $intro_2,
        $table_block_2);

    $tr_button = sprintf(
        '<tr align="center"><td>'
            .'<div style= "padding:0 8px 8px;">'
                .'<a href= "%1$s" target= "_blank" '
                    .'style= "display:inline-block;text-align:center;padding:10px 20px;font-weight:bold;text-decoration:none;width:80px;%2$s %3$s %4$s background:%5$s;color:%6$s;">继续讨论</a>'
            .'</div>'
        .'</td></tr>',
        get_comment_link($comment_id),
        $style_font_size_big,
        $style_radius_inner,
        $style_box_shadow,
        $color_button_bg,
        $color_button_font);

    $tr_tail = sprintf(
        '<tr><td style= "padding:16px 20px 20px;text-align:center;%1$s color:%2$s; border-top:1px solid %3$s;">此邮件由系统自动发出，请勿直接回复。</td></tr>',
        $style_font_size_small,
        $color_second_font,
        $color_border);

    $content = sprintf(
        '<div style="padding:24px 12px;%1$s">'
            .'<table width= "100%%" cellpadding= "0" cellspacing= "0" border= "0" '
                .'style= "width:100%%; border-collapse:separate; max-width:760px; padding-top:24px; background:%2$s; %3$s %4$s %5$s %6$s">%7$s%8$s%9$s'
            .'</table>'
        .'</div>',
        $style_font_family,
        $color_background,
        $style_margin_center,
        $style_radius_outer,
        $style_border_line,
        $style_box_shadow,
        $tr_main,
        $tr_button,
        $tr_tail);

        $headers = 'MIME-Version: 1.0' . "\r\n";

        $headers .= 'Content-type: text/html; charset=UTF-8' . "\r\n";

        $headers .= "From: {$blog_name}站长 <dazhi.pewae@gmail.com>" . "\r\n";

        //$headers .= 'Bcc: lifishake@gmail.com'. "\r\n";
        wp_mail($comment_parent->comment_author_email, '您在『' .$blog_name. '』 的留言有了新回复。', $content, $headers);
}

/**
 * @brief 判断是否是debug中
 * @return  int
 * @since   0.1.0
 * @version 1.47.2      2026-12-11  增加对于laragon环境的判断，也就是出现小写windows
 * @date    2026-12-11
 */
function apip_is_debug_mode() {
    if (isset($_SERVER['SystemRoot']) && 
        (strpos($_SERVER['SystemRoot'], "WINDOWS") > 0 ||
        strpos($_SERVER['SystemRoot'], "Windows") > 0)) {
        return 1;
    }
    if (defined('WP_DEBUG') && WP_DEBUG) {
        return 1;
    }
    return 0;
}

/**
 * 作用: 取得的内容太多，影响数据库效率，只保留有效字段。
 * 来源: 自作
 */
function apip_slim_dou_cache(array $cache, string $type)
{
    $ret = array();
    $keys_movie = array('msg', 'code', 'request', 'id', 'images', 'rating', 'alt', 'title', 'directors', 'casts', 'genres', 'year',);
    $keys_imdb = array('Poster', 'imdbRating', 'Title', 'Director', 'Actors', 'Genre', 'Country', 'Year');
    $keys_book = array('msg', 'code', 'request', 'image', 'id', 'rating', 'alt', 'title', 'author', 'translator', 'pubdate', 'publisher', 'price');
    $keys_book_series = array('msg', 'code', 'request', 'count', 'total', 'books');
    $keys_music = array('msg', 'code', 'request', 'image', 'id', 'rating', 'alt', 'title', 'author', 'attrs');
    $keys_use = array();
    switch ($type) {
        case 'movie':
            $keys_use = $keys_movie;
            break;
        case "imdb":
            $keys_use = $keys_imdb;
            break;
        case "book":
            $keys_use = $keys_book;
            break;
        case "book_series":
            $keys_use = $keys_book_series;
            break;
        case "music":
            $keys_use = $keys_music;
            break;
        default:
            $ret = $cache;
            break;
    }
    if (!empty($keys_use)) {
        for ($i = 0; $i < count($keys_use); $i++) {
            if (array_key_exists($keys_use[$i], $cache)) {
                if ("books" === $keys_use[$i]) {
                    $book_content = array();
                    for ($j = 0; $j < count($cache["books"]); $j++) {
                        $book_content[$j] = apip_slim_dou_cache($cache["books"][$j], "book");
                    }
                    $ret["books"] = $book_content;
                } else {
                    $ret[$keys_use[$i]] = $cache[$keys_use[$i]];
                }
            } else {
                $ret[$keys_use[$i]] = 0;
            }
        }
    }
    return $ret;
}

/**
 * 作用: 把豆瓣返回array的内容变成字符串
 * 参数: data        array   数据源
 *       key         string  查找的array key
 *       key_name    string  如果找到的内容有子项目,要返回的子项目的关键字
 *       unknown_str string  遇到未知项转换的内容
 */
function apip_convert_dou_array_to_string(array $data, string $key, string $name_key = "name", string $unknown_str = "未知")
{
    $ret = '';
    if (array_key_exists($key, $data) && is_array($data[$key])) {
        $subs = $data[$key];
        if (count($subs) > 1) {
            if (is_array($subs[0]) && array_key_exists($name_key, $subs[0])) {
                $items = wp_list_pluck($subs, $name_key);
                $ret .= implode('/ ', $items);
            } else {
                $ret .= implode('/ ', $subs);
            }
        } else if (!empty($subs)) {
            if (is_array($subs[0]) && array_key_exists($name_key, $subs[0])) {
                $ret .= $subs[0][$name_key];
            } else {
                $ret .= $subs[0];
            }
        } else {
            $ret .= $unknown_str;
        }
    } elseif (array_key_exists($key, $data)) {
        $ret .= $data[$key];
    } else {
        $ret .= $unknown_str;
    }
    return $ret;
}


//8.7 发帖时天气信息
/**
 * 作用: post第一次发布或者从draft转成publish的时候，从和风天气heweather.com取得该时点的天气信息，保存到post_meta中。
 * 主题调用相关函数，显示当日天气信息。
 * TBD：widget支持，日后再说。
 * 来源: 自作
 * API格式：https://free-api.heweather.com/s6/weather/now?location=地点信息&key=key
 * 资料：https://www.heweather.com/documents/api/s6/weather-now --和风天气时事天气API文档
 * 资料：https://codex.wordpress.org/Post_Status_Transitions -- WP钩子说明
 */

function apip_save_heweather(WP_Post $post)
{
    $meta_key = 'Apip_Weather';
    global $apip_options;
    if ($post->post_type != 'post') {
        return;
    }
    $token = $apip_options['heweather_key'];
    if (!$token) {
        return;
    }
    if (false != get_post_meta($post->ID, $meta_key, false)) {
        return;
    }
    $weather = array();
    //$addr = "https://free-api.heweather.com/s6/weather/now?key=".$token."&location=CN101070209";
    $addr = "https://devapi.qweather.com/v7/weather/now?key=" . $token . "&location=CN101070209";
    $args = array(
        'sslverify' => false,
        'timeout' => 20,
        'headers' => array(
            'Content-Type' => 'application/json;charset=UTF-8',
            'Accept' => 'application/json',
        ),
    );
    $response = @wp_remote_get($addr, $args);

    if (is_wp_error($response)) {
        return;
    } else {
        $cache = json_decode(wp_remote_retrieve_body($response), true);
    }

    $got = $cache["now"];
    if (
        !array_key_exists('windSpeed', $got) ||
        !array_key_exists('wind360', $got) ||
        !array_key_exists('windDir', $got) ||
        !array_key_exists('windScale', $got) ||
        !array_key_exists('icon', $got) ||
        !array_key_exists('text', $got) ||
        !array_key_exists('temp', $got) ||
        !array_key_exists('obsTime', $got)
    ) {
        return;
    }
    $tmpTime = str_replace(array("T", "+08:00"), array(" ", ""), $got["obsTime"]);
    $weather["Time"] = $tmpTime;
    $weather["Tmp"] = $got['temp'];
    $weather["Txt"] = $got["text"];
    $weather["Ico"] = $got["icon"];
    $weather["WndScl"] = $got["windScale"];
    $weather["WndDir"] = $got["windDir"];
    $weather["WndDeg"] = $got["wind360"];
    $weather["WndSpd"] = $got["windSpeed"];

    add_post_meta($post->ID, $meta_key, $weather, false);
}

//8.11
//在后台update区域增加不更新gmt的checkbox
/**
 * 作用: 在后台显示一个不更新修改时间的checkbox。
 * 来源: 自作
 */
function modify_no_gmt_field()
{
    global $post;

    if (get_post_type($post) != 'post')
        return false;

    ?>
    <div class="misc-pub-section">
        <label><input type="checkbox" <?php echo ' unchecked '; ?> value="1" name="keep_modified_gmt" />不更新修改时间</label>
    </div>
<?php
}
/**
 * 作用: 不更新修改时间的钩子函数
 * 来源: 自作
 * 资料：https://wordpress.stackexchange.com/questions/237878/how-to-prevent-wordpress-from-updating-the-modified-time
 */
function apip_adjust_modified_date_update(array $new, array $old)
{
    if (isset($_POST['keep_modified_gmt'])) {
        if (isset($old['post_modified'])) {
            $new['post_modified'] = $old['post_modified'];
            $new['post_modified_gmt'] = $old['post_modified_gmt'];
        } else {
            $new['post_modified'] = $old['post_date'];
            $new['post_modified_gmt'] = $old['post_date_gmt'];
        }
    }
    return $new;
}

function apip_weather_meta_box(WP_Post $post)
{
    if (get_post_type($post) != 'post')
        return false;

    $value = get_post_meta($post->ID, 'Apip_Weather', true);
    if (empty($value)) {
        $str = 'none';
    } else if (!empty($value[0]['error'])) {
        $str = 'error';
    } else {
        $str = apip_get_heweather('plain');
    }
?>
    <div class="misc-pub-section">
        <label>保存的和天气：<input type="text" name="heweather" value=" <?php echo $str; ?> "></label><button class="button"
            type="button" name="apipweatherbtn" id="<?php echo $post->ID; ?>"
            wpnonce="<?php echo wp_create_nonce('apip-heweather-' . $post->ID); ?>">更新天气</button>
    </div>
<?php
    /*剩下的看js的了*/
}

/**
 * 作用: 按下button后，触发apip-admin.js里的ajax函数，这里是ajax的回调。
 * 来源: 自作
 * API格式：https://free-api.heweather.com/s6/weather/now?location=地点信息&key=key
 * 资料：https://www.heweather.com/documents/api/s6/weather-now --和风天气时事天气API文档
 * 资料：https://codex.wordpress.org/Post_Status_Transitions -- WP钩子说明
 */
function apip_weather_manual_update()
{
    if (!wp_verify_nonce($_GET['nonce'], "apip-heweather-" . $_GET['id']))
        die();
    /*注意，这个时候没有全局的$post！*/
    $post_id = $_GET['id'];
    $post = get_post($post_id);
    delete_post_meta($post_id, 'Apip_Weather');
    apip_save_heweather($post);
    $str = apip_get_heweather('plain', $post_id);
    /*把取得的字符串再传给ajax的success，让它动态更新天气框*/
    $resp = array('title' => 'here is the title', 'content' => $str);
    wp_send_json($resp);
}

//8.8 留言前答题
/*
作用：
1. 在后台编辑画面增加一个meta box，用于追加问题。在保存post的时候把问题存成post_meta。
2. 主题在显示留言框前调用接口，显示问题。如果选择正确，则显示留言框，如果选择错误，无法显示留言框。
来源：https://github.com/nrkbeta/nrkbetaquiz
license：GPLv3
修改内容：css风格，js简化，汉化，插件风格统一。
*/
function apip_commentquiz_meta_box(WP_Post $post)
{
    //插入一个空问题
    $questions = array_pad(get_post_meta($post->ID, 'apipcommentquiz'), 1, array());
    $addmore = '增加一个问题+';
    $correct = '正确答案';
    $answer = '答案';

    foreach ($questions as $index => $question) {
        $title = '问题' . ' ' . ($index + 1);
        $text = esc_attr(empty($question['text']) ? '' : $question['text']);
        $name = 'apipcommentquiz' . '[' . $index . ']';

        echo '<div style="margin-bottom:1em;padding-bottom:1em;border-bottom:1px solid #eee">';
        echo '<label><strong>' . $title . ':</strong><br /><input type="text" name="' . $name . '[text]" value="' . $text . '"></label>';
        for ($i = 0; $i < 3; $i++) {
            $check = checked($i, isset($question['correct']) ? intval($question['correct']) : 0, false);
            $value = isset($question['answer'][$i]) ? esc_attr($question['answer'][$i]) : '';

            echo '<br /><input type="text" name="' . $name . '[answer][' . $i . ']" placeholder="' . $answer . '" value="' . $value . '">';
            echo '<label><input type="radio" name="' . $name . '[correct]" value="' . $i . '"' . $check . '> ' . $correct . '</label>';
        }
        echo '</div>';
    }
    echo '<button class="button" type="button" data-apipcommentquiz>' . $addmore . '</button>';

?>
    <script>
        document.addEventListener('click', function(event) {
            if (event.target.hasAttribute('data-apipcommentquiz')) {
                var button = event.target;
                var index = [].indexOf.call(button.parentNode.children, button);
                var clone = button.previousElementSibling.cloneNode(true);
                var title = clone.querySelector('strong');

                title.textContent = title.textContent.replace(/\d+/, index + 1);
                [].forEach.call(clone.querySelectorAll('input'), function(input) {
                    input.name = input.name.replace(/\d+/, index); //Update index
                    if (input.type === 'text') input.value = ''; //Reset value
                });
                button.parentNode.insertBefore(clone, button); //Insert in DOM
            }
        });
    </script>
<?php wp_nonce_field('apipcommentquiz', 'apipcommentquiz-nonce');
}
add_action('save_post', 'apip_commentquiz_save', 10, 3);
function apip_commentquiz_save(int $post_id, $post, $update)
{
    if (
        isset($_POST['apipcommentquiz'], $_POST['apipcommentquiz-nonce']) &&
        wp_verify_nonce($_POST['apipcommentquiz-nonce'], 'apipcommentquiz')
    ) {
        delete_post_meta($post_id, 'apipcommentquiz');                         //Clean up previous quiz meta
        foreach ($_POST['apipcommentquiz'] as $k => $v) {
            if ($v['text'] && array_filter($v['answer'], 'strlen')) {   //Only save filled in questions

                // Sanitizing data input
                foreach ($v as $key => $value) {
                    $key = wp_kses_post($key);
                    $value = wp_kses_post($value);
                    $v[$key] = $value;
                }
                add_post_meta($post_id, 'apipcommentquiz', $v);
            }
        }
    }
}

/*
8.9 将标题转成16进制的按钮
 */
/*
apip_optimize_edit_boxes 函数在admin_menu的钩子里调用。
这是官方文档上提供的方法，另有人主张在add_meta_box的钩子里调，事实证明只要在admin_menu里调用就可以
*/
/**
 * @brief  在编辑画面上，去掉不使用的boxes，增加自己的boxes
 * @param  string   $post_types
 * @return void
 * @group   8.7
 * @group   8.9
 * @group   8.10
 * @group   8.13
 * @see     add_meta_box
 * @since   0.7.5
 * @version 1.46.3     2026-11-20       从apip_optimize_boxes改名成apip_optimize_edit_boxes，调用时机从admin_menu改成add_meta_box
 * @date    2026-11-30
 */
function apip_optimize_edit_boxes($post_types)
{
    //移除connector接口
    //remove_submenu_page( 'options-general.php', 'options-connectors.php' );
    //第二个参数必须传‘post’，否则不好用。虽然注册的时候都是null。这些东西的注册在edit-form-advanced.php中。
    remove_meta_box('authordiv', $post_types, 'normal'); //移除[author]，顺道。
    remove_meta_box('trackbacksdiv', $post_types, 'normal'); //移除[trackback]，顺道。
    remove_meta_box('postexcerpt', $post_types, 'normal'); //移除[excerpt]，顺道。
    remove_meta_box('postcustom', $post_types, 'normal'); //移除[custom fields]，顺道。
    remove_meta_box('slugdiv', $post_types, 'normal'); //移除原生的[slug]，再扩展一个新的，因为原生的没提供钩子。在edit框后面增加一个按钮。

    if ("post" === $post_types) {
        //8.7
        add_meta_box('apipweatherdiv', 'Weather', 'apip_weather_meta_box', $post_types, 'normal', 'core');
        //8.10
        add_meta_box('apipcolorthiefdiv', 'Color thief', 'apip_colorthief_meta_box', $post_types, 'normal', 'core');
    }
    //8.9, 8.13
    add_meta_box('apipslugdiv', 'Slug to XX', 'apip_title_hex_meta_box', $post_types, 'normal', 'core');
}
function apip_title_hex_meta_box(WP_Post $post)
{
    $editable_slug = apply_filters('editable_slug', $post->post_name, $post); //照抄
?>
    <label class="screen-reader-text" for="post_name">
        <?php _e('Slug') ?>
    </label><input name="post_name" type="text" size="30" id="post_name"
        value="<?php echo esc_attr($editable_slug); ?>" />&nbsp;<button class="button" type="button"
        name="apiphexbtn">uincode</button><button class="button" type="button" name="apipcn2enbtn">译</button>
<?php
    /*剩下的看js的了*/
}

//8.10 根据特色图片获取颜色。
/*
apip_colorthief_meta_box 函数在admin_menu的钩子里调用。
*/
function apip_colorthief_meta_box($post)
{
    $color_main = "#FFFFFF";
    $pic_id = "";
    if (has_post_thumbnail()) {
        $pic_id = get_post_thumbnail_id();
        $color_main = get_post_meta($pic_id, "apip_main_color", true);
    }
?>
    <input type='text' name='apip-color-thief-picker' id='thief-color-picker'
        value="<?php echo esc_attr($color_main); ?>" />
    <button class="button" type="button" name="apipcolorthirfbtn" picid="<?php echo $pic_id; ?>"
        wpnonce="<?php echo wp_create_nonce('apip-color-thief-' . $pic_id); ?>">更新颜色</button>
<?php
    /*剩下的看js的了*/
}

/**
 * 作用: 按下按钮后，更新保存图片主颜色的回调函数。
 *      js在apip-admin.js中。
 * 来源: 自产
 * URL:
 */
function apip_accept_color()
{
    $pic_id = $_POST['picid'];
    if (!wp_verify_nonce($_POST['nonce'], "apip-color-thief-" . $pic_id))
        die();
    $maincolor = $_POST['maincolor'];
    delete_post_meta($pic_id, "apip_main_color", false);
    add_post_meta($pic_id, "apip_main_color", $maincolor, false);
}

/**
 * 作用: 设定特色图片后，更新保存图片主颜色的回调函数。
 *      js在apip-admin.js中。
 * 来源: 自产
 * URL:
 */
function apip_new_thumbnail_color()
{
    $pic_id = $_POST['picid'];
    if (!$pic_id) {
        return;
    }
    $maincolor = get_post_meta($pic_id, "apip_main_color", true);
    if (!$maincolor) {
        $maincolor = $_POST['maincolor'];
        delete_post_meta($pic_id, "apip_main_color", false);
        add_post_meta($pic_id, "apip_main_color", $maincolor, false);
    }
}

//8.12
/**
 * 作用: 分拣出引文标志，并且最终表示出来
 * 来源: 自创
 */
function apip_sup_detail(array $atts, $content = null)
{
    global $g_mysups;
    extract($atts);
    if (!isset($sup_content) || $sup_content === "") {
        return;
    }
    if (!isset($g_mysups) || count($g_mysups) == 0) {
        //第一条
        $g_mysups = array();
    }
    $str_num = strval(count($g_mysups) + 1);
    $g_mysups[$str_num] = $sup_content;
    $output = sprintf('<sup class="content-sup"><a href="#inner_anchor_%s" name="inner_ref_%s">[%s]</a></sup>', $str_num, $str_num, $str_num);
    return $output;
}

/**
 * 作用: 作成引文的角标列表
 * 来源: 自创
 */
function apip_make_sup_anchors(string $content)
{
    global $g_mysups;
    if (!isset($g_mysups) || count($g_mysups) == 0) {
        return $content;
    }
    $output = '<hr class="apip_inner_anchors_begin" />';
    $output .= '<div class="apip_inner_anchors"><ul>';
    foreach ($g_mysups as $index => $anchor) {
        $list = sprintf('<li><a name = "inner_anchor_%s" class="apip_anchor_link" href="#inner_ref_%s">(%s)</a>：%s</li>', $index, $index, $index, $anchor);
        $output .= $list;
    }
    $output .= '</ul></div>';
    $output = wpautop($output, false);
    return $content . $output;
}

//8.14 sitemap相关功能
/**
 * @brief       将包含category `slug1, slug2`的字符串转换成[id1, id2]的数组
 * @param string $exclude_cats 包含slug和逗号的字符串
 * @return int[]
 * @group   8.14
 * @since   1.46.3          2026-11-20      初版
 * @date    2026-11-20
 */
function apip_convert_category_slug_str_to_ids($exclude_cats) {
    $exclude_cat_slugs = apip_explode($exclude_cats);
    $exclude_cat_ids = [];
    foreach ($exclude_cat_slugs as $exclude_slug) {
        $term = get_term_by( 'slug', $exclude_slug, 'category' );
        if ( $term ) {
            $exclude_cat_ids[] = $term->term_id;
        }
    }
    return $exclude_cat_ids;
}

/**
 * @brief 不在sitemap中显示user和categoires、tags
 * @param   WP_Sitemaps_Provider $provider
 * @param   string $name
 * @return  WP_Sitemaps_Provider|false
 * @group   8.14
 * @since   1.46.2
 * @version 1.46.2 2026-11-18 初版
 * @date 2026-11-18
 */
function apip_custom_sitemap_output($provider, $name) {
    if ('users' === $name) {
        //不输出users
        return false;
    }
    return $provider;
}

/**
 * @brief   将tag排除出sitemap，wp_sitemaps_taxonomies 的回调
 * @param   array $taxonomies
 * @return  array
 * @group   8.14
 * @see     apip_init()
 * @see     wp_sitemaps_taxonomies
 * @since   1.46.3
 * @version 1.46.3      2026-11-19  初版
 * @date    2026-11-19
 * 
 */
function apip_remove_sitemap_post_tags($taxonomies) {
    if (is_array($taxonomies)) {
        if(isset($taxonomies['post_tag'])) {
            unset($taxonomies['post_tag']);
        }
        if (isset($taxonomies['post_format'])){
            unset($taxonomies['post_format']);
        }
    }
    return $taxonomies;
}

/**
 * @brief   生成sitemap时排除指定的categories和post ids
 * @param   array $args
 * @param   string $post_type       'post'/'page'
 * @return  array
 * @group   8.14
 * @see     wp_sitemaps_posts_query_args
 * @see     apip_init()
 * @since   1.46.3
 * @version 1.46.3      2026-11-19  初版
 * @date    2026-11-19
 * 
 */
function apip_add_posts_excludes_sitemap($args, $post_type) {
    $exclude_cats = apip_option_get_string('apip_sitemap_exclude_categories');
    $exclude_post_ids = apip_option_get_string('apip_sitemap_exclude_post_ids');
    if ($exclude_post_ids) {
        $exist_exclude_posts = isset($args['post__not_in']) ? (array) $args['post__not_in'] : [];
        $args['post__not_in'] = array_unique(array_merge($exist_exclude_posts, apip_explode($exclude_post_ids)));
    }
    if ("page" === $post_type) {
        //page的时候没必要增加category的判断
        return $args;
    }
    if ($exclude_cats) {
        $exist_exclude_cats = isset($args['category__not_in']) ? (array) $args['category__not_in'] : [];
        $args['category__not_in'] = array_unique(array_merge(apip_convert_category_slug_str_to_ids($exclude_cats), $exist_exclude_cats));
    }
    return $args;
}

/**
 * @brief   生成sitemap时排除指定的categories
 * @param   array $args
 * @param   string $taxonomy       'category'
 * @return  array
 * @group   8.14
 * @see     wp_sitemaps_posts_query_args
 * @see     apip_init()
 * @since   1.46.3
 * @version 1.46.3      2026-11-19  初版
 * @date    2026-11-19
 * 
 */
function apip_add_taxonomies_excludes_sitemap($args, $taxonomy) {
    if ('category' !== $taxonomy) {
        return $args;
    }
    $exclude_cats = apip_option_get_string('apip_sitemap_exclude_categories');
    if ($exclude_cats) {
        $exist_exclude_cats = isset($args['exclude']) ? (array) $args['exclude'] : [];
        $args['exclude'] = array_unique(array_merge(apip_convert_category_slug_str_to_ids($exclude_cats), $exist_exclude_cats));
    }
    return $args;
}


/*                                          08终了                             */

/******************************************************************************/
/*        09.纯后台功能                                                        */
/******************************************************************************/
//9.1 后台taglist增加private和draft计数列
/**
 * 作用: 添加taglist中的列标题
 * 来源: https://gist.github.com/maxfenton/593473788c2259209694
 * URL: https://make.wordpress.org/docs/plugin-developer-handbook/10-plugin-components/custom-list-table-columns/
 * 备注: filter: manage_edit-{$taxonomy}_columns
 */
function apip_edit_post_tag_column_header(array $columns)
{
    $columns['none-public-count'] = 'Non-public Count';
    return $columns;
}
/**
 * 作用: 填充非public状态tag的计数
 * 来源: https://gist.github.com/maxfenton/593473788c2259209694
 * URL: https://make.wordpress.org/docs/plugin-developer-handbook/10-plugin-components/custom-list-table-columns/
 * 备注: filter: manage_{$taxonomy}_custom_column
 */
function apip_edit_post_tag_content($value, $column_name, int $tax_id)
{
    $args = array(
        'numberposts' => -1,
        'post_type' => 'post',
        'post_status' => array('private', 'draft'),
        'tag_id' => $tax_id,
    );
    $myquery = new WP_Query($args);   //查询类型为private和draft，并且包含tag_id与$tax_id的所有post。
    $p_count = 0; //private count
    $d_count = 0; //draft count
    foreach ($myquery->posts as $p) {
        //对两种类型分别计数
        if ($p->post_status == 'private') {
            $p_count++;
        } else {
            $d_count++;
        }
    }
    if (0 === $p_count + $d_count) {
        return "—";
    }
    $term_slug = get_term($tax_id)->slug; //URL需要tag的slug
    $ret = "";
    $p_str = "";
    $d_str = "";
    $url_base = home_url('/', is_ssl() ? 'https' : 'http') . 'wp-admin/edit.php?post_type=post';
    if ($p_count) {
        $p_str = sprintf('<strong>privates:</strong><a href="%s&tag=%s&post_status=private">%d</a>', $url_base, $term_slug, $p_count); //加编辑用的超链
    }
    if ($d_count) {
        $d_str = sprintf('<strong>drafts:</strong><a href="%s&tag=%s&post_status=draft">%d</a>', $url_base, $term_slug, $d_count);
    }
    return sprintf("  %s  %s", $p_str, $d_str);
}

//9.2
/**
 * 增加转unicode功能
 * @param array $actions 动作列表
 * @param object $tag 编辑对象
 * @return array 新动作列表
 */
function apip_convert_post_tag_slug_to_utf(array $actions, object $tag)
{
    $action = '<a href="/">转unicode</a>';
    $new_slug = apip_mb_str2_hex($tag->name);
    $actions['convert_unicode_slug'] = $action;
    return $actions;
}

//9.3 postlist页面增加根据post_tag筛选的下拉框
function apip_add_post_tag_filter_ddl(string $post_type)
{
    if ('post' !== $post_type) { //只在post列表显示。如果想在page列表里同样支持，可以更改判断条件。
        return;
    }
    $key = 'tag'; //要针对post_tag进行过滤。
    $selection = ''; //特别重要，记录当前选中项，设错了没法过滤。
    if (isset($_GET[$key]) && !empty($_GET[$key])) {
        $selection = $_GET[$key];
    }

    $dropdown_arg = array(
        'show_option_none' => 'No Tag',
        'option_none_value' => '',
        'orderby' => 'count',
        'order' => 'DESC',
        'name' => $key, //post_tag特殊，内部检索时一定要用“tag”而不是post_tag
        'value_field' => 'slug',
        'taxonomy' => 'post_tag',
        'selected' => $selection,
    );
    wp_dropdown_categories($dropdown_arg);
}

//9.4 后台显示还有多少的天气需要更新
/**
 * @brief  主面板上的动作，被wp_dashboard_setup、wp_user_dashboard_setup的filter调用
 * @return void
 * @group   9.4
 * @group   0.33
 * @see     wp_dashboard_setup
 * @see     wp_user_dashboard_setup
 * @see     apip_init
 * @since   0.7.0
 * @version 1.46.3      2026-11-20      apip_add_dashboard_widget 改名成 apip_sanitize_dashboard_widget，不仅追加天气，还删除系统默认
 * @date    2026-11-20
 */
function apip_sanitize_dashboard_widget() {
    wp_add_dashboard_widget('dashboard_apip_today_weather', 'APIP Weather today', 'apip_today_weather_widget');
    //0.33 移除默认box
    remove_meta_box('dashboard_primary', 'dashboard', 'side');     // WordPress Events and News
    remove_meta_box('dashboard_primary', 'dashboard', 'normal');     // WordPress Events and News
    remove_meta_box('dashboard_quick_press', 'dashboard', 'side'); // Quick Draft
    remove_meta_box('dashboard_primary', 'dashboard', 'normal');     // WordPress Events and News
    remove_meta_box('dashboard_site_health', 'dashboard', 'side'); // Site Health
    remove_meta_box('dashboard_site_health', 'dashboard', 'normal'); // Site Health
    remove_action('welcome_panel', 'wp_welcome_panel'); // welcome
}

//9.5 维护页面的ajax处理
function apip_db_maintain()
{
    if (!isset($_POST['id'])) {
        return;
    }
    $key = $_POST['id'];
    $nonce = "maintain-do-" . $key;
    if (!wp_verify_nonce($_POST['nonce'], $nonce)) {
        return;
    }
    delete_option($key);
}

//9.6 上传图片的ajax处理
function apip_upload_image()
{
    if (!current_user_can('manage_options')) {
        wp_send_json_error();
    }
    if (!wp_verify_nonce($_POST['nonce'], 'gallery-upload')) {
        wp_send_json_error('invalid nonce.');
        die();
    }
    $dest_path = $_POST['dest_path'];
    foreach ($_FILES as $file) {
        $f_name = $file['name'];
        $f_disk_name = $file['tmp_name'];
        $dest = APIP_GALLERY_DIR . $dest_path . "/" . $f_name;
        move_uploaded_file($f_disk_name, $dest);
        if ('wptm_utils' === $dest_path) {
            $upload_dir = wp_upload_dir();
            $basedir = $upload_dir['basedir'];
            $thumbs_dir = implode(DIRECTORY_SEPARATOR, array($basedir, 'ngg_featured'));
            $target_path = path_join($thumbs_dir, $f_name);
            if (@file_exists($target_path)) {
                wp_send_json_error('got same name.');
                continue;
            }
            $target_dir = dirname($target_path);
            if (!@is_dir($target_dir)) {
                wp_mkdir_p($target_dir);
            }
            @copy($dest, $target_path);
            $filetype = wp_check_filetype(basename($dest), null);
            $guid = implode(DIRECTORY_SEPARATOR, array($upload_dir['base_url'], 'ngg_featured', $f_name));
            $attachment = array(
                'guid' => $guid,
                'post_mime_type' => $filetype['type'],
                'post_title' => preg_replace('/\.[^.]+$/', '', basename($f_name)),
                'post_content' => 'apip upload ' . basename($f_name),
                'post_status' => 'attachment',
                'post_parent' => 0,
            );

            $attach_id = wp_insert_attachment($attachment, $target_path, 0);
            $attach_data = wp_generate_attachment_metadata($attach_id, $target_path);
            wp_update_attachment_metadata($attach_id, $attach_data);
        }
    }
    wp_send_json_success();
    die();
}

//9.7 定期维护长期不留言的链接
/**
 * @brief   清理长期不留言者的url，避免导向非法网址
 * @mention 这是第一部分，ajax回调的入口
 * @return  void
 * @group   功能9.7
 * @since   1.43.5
 * @version 1.43.5      初版
 * @version 1.44.2      增加ajax返回值
 * @data    2026-11-03
 */
function apip_admin_check_comments_url()
{
    if (!current_user_can('manage_options')) {
        wp_send_json_error();
    }
    $date_str = gmdate('Y-m-d');
    $errors = new WP_Error();
    if (!wp_verify_nonce($_POST['nonce'], 'check_comment_url' . $date_str)) {
        $errors->add('bad_nonce', 'bad nonce', $date_str);
        wp_send_json_error($errors);
        die();
    }
    //1.
    global $wpdb;
    $recorded = apip_get_new_commenter_mail_list();
    $exceptions = apip_find_unlinked_commenters($recorded);
    $ret = apip_empty_history_comments_url($exceptions);
    if (!empty($ret)) {
        wp_send_json(['success'=>1, 'updated' =>$ret]);
    }
}

/**
 * 置空一年内没有留言过的邮箱地址的url
 * @param array $exceptions
 * @group 功能9.7
 * @since 1.43.6
 * @version 1.43.6  初版
 * @return string
 */
function apip_empty_history_comments_url($exceptions)
{
    global $wpdb;
    $ret = '';
    $admin_email = get_option('admin_email');
    if (!empty($admin_email)) {
        $exceptions[] = $admin_email;
    }
    $exceptions[] = 'wapuu@wordpress.example';
    $placeholders = implode(',', array_fill(0, count($exceptions), '%s'));
    $prepare_str = "UPDATE $wpdb->comments SET `comment_author_url` = '' ";
    $prepare_str .=   " WHERE `$wpdb->comments`.`comment_date_gmt` < DATE_SUB(UTC_TIMESTAMP(), INTERVAL 1 YEAR) ";
    $prepare_str .=   " AND `comment_author_email` NOT IN ($placeholders) ";
    $prepare_str .=   " AND `comment_author_url` <>'' ";
    $prepare_str .=   " AND `comment_approved` = 1 ";
    $prepare_str .=   " AND `comment_type` = 'comment' ";
    $prepare_str .=   " AND `user_id` = 0 ";
    $sql = $wpdb->prepare($prepare_str, $exceptions);
    $wpdb->query($sql);
    $option = get_option('apip_settings');
    if ($option) {
        $option['comment_url_last_check_time'] = gmdate('Y-m-d');
        update_option('apip_settings', $option, true);
        $ret = $option['comment_url_last_check_time'];
    }
    return $ret;
}

/**
 * @brief   将未登记的邮箱和地址插入links，只在按下按钮的时候执行
 * @param   array $linked_mails
 * @return  array
 * @group   功能9.7
 * @since   1.43.5
 * @version 1.43.5      初版
 * @date    2026-10-21
 */
function apip_find_unlinked_commenters($linked_mails)
{
    global $wpdb;
    $notins = apip_get_new_commenter_mail_list();
    $admin_email = get_option('admin_email');
    if (!empty($admin_email)) {
        $notins[] = $admin_email;
    }
    $notins[] = 'wapuu@wordpress.example';
    $placeholders = implode(',', array_fill(0, count($notins), '%s'));
    $prepare_str = "SELECT c.comment_author, c.comment_author_email, c.comment_author_url, c.comment_date_gmt FROM $wpdb->comments c INNER JOIN (";
    $prepare_str .=   " SELECT MAX(comment_ID) AS comment_ID ";
    $prepare_str .=   " FROM $wpdb->comments ";
    $prepare_str .=   " WHERE `$wpdb->comments`.`comment_date_gmt` > DATE_SUB(UTC_TIMESTAMP(), INTERVAL 1 YEAR) ";
    $prepare_str .=   " AND `$wpdb->comments`.`comment_author_email` NOT IN ($placeholders) ";
    $prepare_str .=   " AND `$wpdb->comments`.`comment_author_url` <>'' ";
    $prepare_str .=   " AND `$wpdb->comments`.`comment_approved` = 1 ";
    $prepare_str .=   " AND `$wpdb->comments`.`comment_type` = 'comment' ";
    $prepare_str .=   " AND `$wpdb->comments`.`user_id` = 0 ";
    $prepare_str .=   " GROUP BY `$wpdb->comments`.comment_author_email ";
    $prepare_str .=   " ) t  ";
    $prepare_str .= " ON c.comment_ID = t.comment_ID";
    $sql = $wpdb->prepare($prepare_str, $notins);
    $results = $wpdb->get_results($sql);
    if (false === $results) {
        return $linked_mails;
    }
    foreach ($results as $comment) {
        if (in_array($comment->comment_author_email, $linked_mails, true)) {
            continue;
        } else {
            $arg = [
                'link_name' => $comment->comment_author,
                'link_url' => $comment->comment_author_url,
                'link_notes' => $comment->comment_author_email,
                'link_updated' => $comment->comment_date_gmt
            ];
            apip_update_or_insert_link_from_comment($arg);
            $linked_mails[] = $comment->comment_author_email;
        }
    }
    return $linked_mails;
}

/**
 * @brief 更新link表，钩子入口
 * @param string $new_status
 * @param string $old_status
 * @param mixed $comment
 * @return void
 * @group 9.7
 * @group 8.4
 * @since 1.44.0
 * @version 1.44.0      2026-11-01  初版
 * @version 1.47.1      2026-12-04  手动approve时追加邮件回复。
 * @date 2026-12-04
 */
function apip_operate_new_commenter_links($new_status, $old_status, $comment) {
    if (absint($comment->user_id) != 0) {
        //admin回复，todo
    } else if ('approved' === $new_status) {
        //首次留言者
        apip_update_commenter_link_status($comment);
        apip_comment_inserted($comment->comment_ID, $comment);
    }
}

/**
 * @brief   更新链接
 * @param int $comment_ID
 * @param int $approved
 * @param array $commentdata
 * @return void
 * @note    1.43.5  初版
 * @version 1.44.2  增加回复字数统计
 * @date    2026-11-03
 */
function apip_operate_theme_commenter_links($comment_ID, $approved, $commentdata) {
    if (isset($commentdata['user_id']) && $commentdata['user_id'] != 0) {
        if ( $commentdata['comment_parent'] ) {
            $parent = get_comment($commentdata['comment_parent']);
	        if ($parent && $parent->comment_author_email) {
                global $wpdb;
                $prepare = "UPDATE $wpdb->links 
                SET link_rating = link_rating + %d
                WHERE link_notes = %s";
                $sql = $wpdb->prepare(
                    $prepare,
                    mb_strlen($commentdata['comment_content'], 'UTF-8'),
                    $parent->comment_author_email);
                $wpdb->query($sql);
            }
        }
    } else {
        if (!$approved || !isset($commentdata['comment_author_url']) || empty($commentdata['comment_author_url'])) {
            return;
        }
        $arg = [
                'link_name' => $commentdata['comment_author'],
                'link_url' => $commentdata['comment_author_url'],
                'link_notes' => $commentdata['comment_author_email'],
                'link_updated' =>$commentdata['comment_date_gmt']
            ];
        apip_update_or_insert_link_from_comment($arg);
    }
    
}

/**
 * @brief 更新link表，如有必要更新旧link
 * @param mixed $comment
 * @return void
 * @group 功能9.7
 * @since 1.44.0
 * @version 1.44.0  初版
 * @date 2026-11-01
 */
function apip_update_commenter_link_status($comment) {
    $arg = [
                'link_name' => $comment->comment_author,
                'link_url' => $comment->comment_author_url,
                'link_notes' => $comment->comment_author_email,
                'link_updated' => $comment->comment_date_gmt
            ];
    apip_update_or_insert_link_from_comment($arg);
}

/**
 * Summary of   插入或更新links表，并且更新旧comments
 * @param array $commentdata
 * @return void
 * @group   功能9.7
 * @since   1.43.5
 * @note    1.43.5      初版
 * @note    1.44.1      如果一个月内有记录，更新link时间
 * @version 1.50.3      gmt时间改成本地时间
 * @date    2026-11-07
 */
function apip_update_or_insert_link_from_comment($commentdata)
{
    if (
        !is_array($commentdata) ||
        !isset($commentdata['link_notes']) || empty($commentdata['link_notes']) ||
        !isset($commentdata['link_url']) || empty($commentdata['link_url'])
    ) {
        return;
    }
    global $wpdb;
    $prepare = " SELECT link_url, link_name, MAX(`link_updated`) AS updated FROM $wpdb->links ";
    $prepare .= " WHERE `link_notes` = %s ";
    $sql = $wpdb->prepare($prepare, $commentdata['link_notes']);
    $has_rec = $wpdb->get_results($sql);
    $update_time_str = isset($commentdata['link_updated']) && !empty($commentdata['link_updated']) ? $commentdata['link_updated'] : date('Y-m-d H:i:s');
    $need_update_history_comments = false;
    if (null === $has_rec || empty($has_rec[0]->link_name)) {
        //没有记录，要插入
        $insert_data = [
            'link_url' => $commentdata['link_url'],
            'link_name' => $commentdata['link_name'],
            'link_image' => '',
            'link_target' => '_blank',
            'link_description' => '',
            'link_visible' => 'N',
            'link_owner' => 1,
            'link_rating' => 0,
            'link_updated' => $update_time_str,
            'link_rel' => 'bystanders',
            'link_notes' => $commentdata['link_notes'],
            'link_rss' => '',
        ];
        if (false !== $wpdb->insert($wpdb->links, $insert_data, ['%s', '%s', '%s', '%s', '%s', '%s', '%d', '%d', '%s', '%s', '%s', '%s'])) {
            $need_update_history_comments = true;
            $link_id = $wpdb->insert_id;
            $link_category = array(get_option('default_link_category'));
            wp_set_link_cats($link_id, $link_category);
        }
    } else {
        if (
            strtotime($update_time_str) - strtotime($has_rec[0]->updated) > MONTH_IN_SECONDS ||
            $has_rec[0]->link_url != $commentdata['link_url'] ||
            $has_rec[0]->link_name != $commentdata['link_name']
        ) {
            //要更新
            $update_data = [
                'link_url' => $commentdata['link_url'],
                'link_name' => $commentdata['link_name'],
                'link_updated' => $update_time_str,
            ];
            if (false !== $wpdb->update($wpdb->links, $update_data, ['link_notes' => $commentdata['link_notes']])) {
                $need_update_history_comments = true;
            }
        } else {
            //留言时间在link维护时间一个月内，不用做
            $update_data = [
                'link_updated' => $update_time_str,
            ];
            if (false !== $wpdb->update($wpdb->links, $update_data, ['link_notes' => $commentdata['link_notes']])) {
                //为了弥补之前的过失，暂时都更新，保留一年。2026-11。
                $need_update_history_comments = true;
            }
        }
    }
    if ($need_update_history_comments) {
        $wpdb->update($wpdb->comments, ['comment_author' => $commentdata['link_name'], 'comment_author_url' => $commentdata['link_url']], ['comment_author_email' => $commentdata['link_notes']]);
    }
}

/**
 * @brief   从wp_lists获取一年内有更新的mail 列表。
 * @return array
 * @group   功能9.7
 * @since   1.43.5
 * @version 1.43.5  初版
 * @date    2026-11-02
 */
function apip_get_new_commenter_mail_list()
{
    global $wpdb;
    $sql = " SELECT `link_notes` FROM $wpdb->links ";
    $sql .= " WHERE `link_updated` >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL 1 YEAR) ";
    $sql .= " AND `link_notes` <> '' ";
    $sql .= " OR `link_rel` = 'neighbor' " ;
    $sql .= " ORDER BY `link_updated` ASC ";
    $ret = $wpdb->get_col($sql);

    return $ret;
}

//add_filter('admin_init', 'init_apip_schdules');

/**
 * @brief   初始化计划表
 * @return void
 * @group   功能9.7
 * @since   1.43.5
 * @version 1.43.5  初版
 * @date    2026-11-02
 */
function init_apip_schdules()
{
    add_action('apip_schedule_replace_old_comment_url', 'apip_do_replace_old_comment_url');
    if (!wp_next_scheduled('apip_schedule_replace_old_comment_url') && !wp_installing()) {
        wp_schedule_event(time(), 'monthly', 'apip_schedule_replace_old_comment_url');
    }
}

/**
 * @brief 定期删链接，并删link
 * @return void
 * @group   功能9.7
 * @since   1.43.5
 * @version 1.43.5  初版
 * @date    2026-11-02
 */
function apip_do_replace_old_comment_url()
{
    $exceptions = apip_get_new_commenter_mail_list();
    apip_empty_history_comments_url($exceptions);
    $exceptions[] = 'wapuu@wordpress.example';
    $placeholders = implode(',', array_fill(0, count($exceptions), '%s'));
    global $wpdb;
    $prepare_str = " DELETE FROM $wpdb->links ";
    $prepare_str .=   " WHERE `$wpdb->links`.`link_notes` NOT IN ($placeholders) ";
    $sql = $wpdb->prepare($prepare_str, $exceptions);
    $wpdb->query($sql);

}

/**
 * @brief   后台显示还有多少的天气需要更新--具体函数
 * @since   0.1.6
 * @version 1.43.9
 * @date    2026-10-24
 */
/*
SELECT `posts`.`ID` AS `ID`,`posts`.`post_date` AS `post_date`,`posts`.`post_title` AS `post_title`,CONCAT(MONTH(`posts`.`post_date`),'-',DAYFMONTH(`posts`.`post_date`)) AS `tdate`
FROM `posts`
WHERE (1 AND (`posts`.`post_type` = 'post')
AND (`posts`.`post_status` = 'publish')
AND (NOT(`posts`.`ID` IN (
    SELECT `postmeta`.`post_id`
    FROM `postmeta`
    WHERE (`postmeta`.`meta_key` = 'apip_heweather')))))
ORDER BY MONTH(`posts`.`post_date`), DAYOFMONTH(`posts`.`post_date`),`posts`.`post_date`
*/
function apip_today_weather_widget()
{
    if (!apip_is_table_exists('v_weather_tbd')) {
        apip_plugin_activation();
    }
    echo '<div id="apip-today-weather-widget">';
    global $wpdb;
    $sql = "SELECT ID FROM " . $wpdb->prefix . "v_weather_tbd ";
    $tmp = $wpdb->get_results($sql, ARRAY_N);
    $totals = count($tmp);
    $script_tz = date_default_timezone_get();
    date_default_timezone_set('Asia/Shanghai');
    $script_tz = date_default_timezone_get();
    $thedays = array();
    $today = date('n-j');
    $thedays[] = $today;
    $thedays[] = date('n-j', strtotime('-3 day'));
    $thedays[] = date('n-j', strtotime('-2 day'));
    $thedays[] = date('n-j', strtotime('-1 day'));
    $thedays[] = date('n-j', strtotime('1 day'));
    $thedays[] = date('n-j', strtotime('2 day'));
    $thedays[] = date('n-j', strtotime('3 day'));
    $count = 0;
    echo '<div id="lost-weathers" class="activity-block">';
    echo '<h3>These need to be update.</h3><ul>';
    foreach ($thedays as $theday) {
        $sql = $wpdb->prepare("SELECT ID FROM `{$wpdb->prefix}v_weather_tbd` WHERE `tdate` = %s COLLATE utf8mb4_unicode_ci ORDER BY ID ASC", $theday);
        $ids = $wpdb->get_results($sql);
        if ($ids) {
            foreach ($ids as $o_id) {
                $id = $o_id->ID;
                $draft_or_post_title = _draft_or_post_title($id);
                $m_time_t = get_post_time('Y-m-d', false, $id, false);
                printf(
                    '<li><span>%1$s</span> <a href="%2$s" aria-label="%3$s">%4$s</a></li>',
                    $m_time_t,
                    get_edit_post_link($id),
                    esc_attr(sprintf(__('Edit &#8220;%s&#8221;'), $draft_or_post_title)),
                    $draft_or_post_title
                );
                $count++;
            }
        }
        if ($count > 0 && $theday == $today) {
            break;
        }
    }
    if ($count === 0) {
        echo '<li>Today is clearly.</li>';
    }
    printf('<li><b>%d</b> need to be updated.</li>', $totals);
    echo '</ul></div></div>';
}


/*                                          09终了                             */

/**
 * 作用: 解决bjlazyload，ngg-gallery之间的冲突问题，暂时废弃
 * 来源: 自产
 * URL:
 */
function apip_filter_filter()
{
    global $wp_filter;
    if (empty($wp_filter['the_content'][100]))
        return;
    foreach ($wp_filter['the_content'][100] as $id => $filter) {
        if (!strpos($id, 'bjlazyload_filter'))
            continue;

        $object = $filter['the_content'][0];

        if (is_object($object) && get_class($object) != 'M_Third_Party_Compat')
            continue;

        remove_filter('the_content', array($object, 'bjlazyload_filter'), 100);
        break;
    }
}

/******************************************************************************/
/*        一些共用功能的整合                                                   */
/******************************************************************************/
/**
 * @brief WP钩子：template_redirect
 * @return void
 * @since   0.7.1
 * @version 1.44.9
 * @group   0.10-作者页跳转到404\n
 * @group   2.7  搜索结果只有一条时直接跳入\n
 * @group   2.10 外链转内链
 * @date    2026-11-06
 */
function apip_template_redirect() {
    //0.10 作者页跳转到404
    apip_redirect_author();

    //2.7搜索结果只有一条时直接跳入
    if (apip_option_check('redirect_if_single')) {
        redirect_single_post();
    }
    //2.10外链转内链
    if (apip_option_check('redirect_external_link')) {
        apip_e2i_redirect();
    }
}

/* */
//准备抄袭的功能
/* */

/******************************************************************************/
/*        已经废除不再调用的代码，但可能有些参考价值                              */
/******************************************************************************/
/**
 * 作用: 将UTF8字符串转成16进制带下划线的字符串
 * @param string $str
 * @return string
 * @vrsion 1.20.0
 */
function apip_mb_str2_hex(string $str): string
{
    $ret = "";
    for ($i = 0; $i < mb_strlen($str, "utf-8"); $i++) {
        $char = mb_substr($str, $i, 1, "utf-8");

        for ($j = 0; $j < strlen($char); $j++) {
            $ret .= "_" . (dechex(ord($char[$j])));
        }
    }
    return $ret;
}

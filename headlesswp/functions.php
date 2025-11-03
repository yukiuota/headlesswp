<?php
/**
 * Headless WordPress Theme Functions
 *
 * @package HeadlessWP
 */

// テーマのセットアップ
function headlesswp_setup() {
    // タイトルタグのサポート
    add_theme_support('title-tag');
    
    // アイキャッチ画像のサポート
    add_theme_support('post-thumbnails');
    
    // HTML5のサポート
    add_theme_support('html5', array(
        'search-form',
        'comment-form',
        'comment-list',
        'gallery',
        'caption',
    ));

    // 自動フィードリンク
    add_theme_support('automatic-feed-links');

    // カスタムロゴのサポート
    add_theme_support('custom-logo', array(
        'height'      => 100,
        'width'       => 400,
        'flex-height' => true,
        'flex-width'  => true,
    ));
}
add_action('after_setup_theme', 'headlesswp_setup');

/**
 * フロントエンドへのアクセスを制限
 * 管理画面、REST API、ログインページ以外へのアクセスをブロック
 */
function headlesswp_restrict_frontend_access() {
    // 管理画面、REST API、ログインページ、AJAX、Cron、WP-CLIは除外
    if (is_admin() || 
        (defined('REST_REQUEST') && REST_REQUEST) ||
        (defined('DOING_AJAX') && DOING_AJAX) ||
        (defined('DOING_CRON') && DOING_CRON) ||
        (defined('WP_CLI') && WP_CLI) ||
        strpos($_SERVER['REQUEST_URI'], '/wp-login.php') !== false ||
        strpos($_SERVER['REQUEST_URI'], '/wp-json/') !== false ||
        strpos($_SERVER['REQUEST_URI'], '/wp-admin/') !== false) {
        return;
    }

    // フロントエンドアクセスを制限するかどうかのフィルター
    // false を返すと制限を無効化できます
    if (!apply_filters('headlesswp_restrict_frontend', true)) {
        return;
    }

    // カスタムリダイレクト先（デフォルトは管理画面）
    $redirect_url = apply_filters('headlesswp_redirect_url', admin_url());
    
    // ステータスコードとメッセージをカスタマイズ可能
    $status_code = apply_filters('headlesswp_redirect_status', 301);
    
    // リダイレクトの代わりにJSONレスポンスを返すオプション
    if (apply_filters('headlesswp_json_response', false)) {
        wp_send_json(array(
            'error' => 'This is a headless WordPress site. Please use the REST API.',
            'rest_url' => rest_url(),
        ), 403);
        exit;
    }

    // リダイレクト実行
    wp_redirect($redirect_url, $status_code);
    exit;
}
add_action('template_redirect', 'headlesswp_restrict_frontend_access', 1);

/**
 * REST APIにCORSヘッダーを追加
 * フロントエンドアプリケーションからのアクセスを許可
 */
function headlesswp_add_cors_headers() {
    // 本番環境では特定のドメインのみ許可することを推奨
    // 開発環境の場合：localhost や 127.0.0.1 を使用
    // 本番環境の場合：'https://yourdomain.com' のように実際のドメインを指定
    $allowed_origins = apply_filters('headlesswp_allowed_origins', array(
        'http://localhost:3000',
        'http://localhost:5500',
        'http://localhost:8000',
        'http://localhost:8080',
        'http://127.0.0.1:3000',
        'http://127.0.0.1:5500',
        'http://127.0.0.1:8000',
        'http://127.0.0.1:8080',
        // 本番環境では以下のように実際のドメインを追加
        // 'https://yourdomain.com',
        // 'https://www.yourdomain.com',
    ));

    $origin = isset($_SERVER['HTTP_ORIGIN']) ? $_SERVER['HTTP_ORIGIN'] : '';
    
    // 許可されたオリジンからのリクエストのみ処理
    if (in_array($origin, $allowed_origins) || apply_filters('headlesswp_allow_all_origins', false)) {
        header('Access-Control-Allow-Origin: ' . $origin);
        header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
        header('Access-Control-Allow-Credentials: true');
        header('Access-Control-Allow-Headers: Authorization, Content-Type, X-WP-Nonce');
        header('Access-Control-Expose-Headers: X-WP-Total, X-WP-TotalPages');
    }

    if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
        status_header(200);
        exit;
    }
}
add_action('rest_api_init', 'headlesswp_add_cors_headers');

/**
 * REST APIへのアクセスを許可されたオリジンのみに制限
 * 許可されていないオリジンからのアクセスは404を返す
 */
function headlesswp_restrict_rest_api_access() {
    // 管理画面からのアクセスは許可
    if (is_admin()) {
        return;
    }

    // REST APIリクエストかチェック
    if (!defined('REST_REQUEST') || !REST_REQUEST) {
        return;
    }

    // 許可されたオリジンのリスト（開発環境用の例）
    // 本番環境では実際のフロントエンドドメインに変更してください
    $allowed_origins = apply_filters('headlesswp_allowed_origins', array(
        'http://localhost:3000',
        'http://localhost:5500',
        'http://localhost:8000',
        'http://localhost:8080',
        'http://127.0.0.1:3000',
        'http://127.0.0.1:5500',
        'http://127.0.0.1:8000',
        'http://127.0.0.1:8080',
        // 本番環境では以下のように実際のドメインを追加
        // 'https://yourdomain.com',
        // 'https://www.yourdomain.com',
    ));

    // すべてのオリジンを許可するフィルター
    if (apply_filters('headlesswp_allow_all_origins', false)) {
        return;
    }

    $origin = isset($_SERVER['HTTP_ORIGIN']) ? $_SERVER['HTTP_ORIGIN'] : '';
    $referer = isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : '';

    // オリジンヘッダーがない場合はリファラーをチェック
    if (empty($origin) && !empty($referer)) {
        $parsed_referer = parse_url($referer);
        $origin = $parsed_referer['scheme'] . '://' . $parsed_referer['host'];
        if (isset($parsed_referer['port'])) {
            $origin .= ':' . $parsed_referer['port'];
        }
    }

    // 直接アクセス（オリジンもリファラーもない）の場合は拒否
    if (empty($origin)) {
        status_header(404);
        wp_die(
            __('ページが見つかりません。', 'headlesswp'),
            __('404 Not Found', 'headlesswp'),
            array('response' => 404)
        );
    }

    // 許可されていないオリジンからのアクセスは拒否
    if (!in_array($origin, $allowed_origins)) {
        status_header(404);
        wp_die(
            __('ページが見つかりません。', 'headlesswp'),
            __('404 Not Found', 'headlesswp'),
            array('response' => 404)
        );
    }
}
add_action('rest_api_init', 'headlesswp_restrict_rest_api_access', 1);

/**
 * init時にもCORSヘッダーを送信（より早いタイミングで）
 */
function headlesswp_send_cors_headers_early() {
    $allowed_origins = apply_filters('headlesswp_allowed_origins', array(
        'http://localhost:3000',
        'http://localhost:5500',
        'http://localhost:8000',
        'http://localhost:8080',
        'http://127.0.0.1:3000',
        'http://127.0.0.1:5500',
        'http://127.0.0.1:8000',
        'http://127.0.0.1:8080',
        // 本番環境では以下のように実際のドメインを追加
        // 'https://yourdomain.com',
        // 'https://www.yourdomain.com',
    ));

    $origin = isset($_SERVER['HTTP_ORIGIN']) ? $_SERVER['HTTP_ORIGIN'] : '';
    
    if (in_array($origin, $allowed_origins) || apply_filters('headlesswp_allow_all_origins', false)) {
        header('Access-Control-Allow-Origin: ' . $origin);
        header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
        header('Access-Control-Allow-Credentials: true');
        header('Access-Control-Allow-Headers: Authorization, Content-Type, X-WP-Nonce');
        header('Access-Control-Expose-Headers: X-WP-Total, X-WP-TotalPages');
    }
}
add_action('init', 'headlesswp_send_cors_headers_early');

/**
 * REST APIレスポンスにカスタムフィールドを追加
 */
function headlesswp_register_custom_fields() {
    // アイキャッチ画像のURLを追加
    register_rest_field(
        array('post', 'page'),
        'featured_image_url',
        array(
            'get_callback' => function($object) {
                if ($object['featured_media']) {
                    $image = wp_get_attachment_image_src($object['featured_media'], 'full');
                    return $image ? $image[0] : null;
                }
                return null;
            },
            'schema' => array(
                'description' => 'アイキャッチ画像のURL',
                'type'        => 'string',
            ),
        )
    );

    // 著者情報を追加
    register_rest_field(
        array('post', 'page'),
        'author_info',
        array(
            'get_callback' => function($object) {
                $author_id = $object['author'];
                return array(
                    'id'           => $author_id,
                    'name'         => get_the_author_meta('display_name', $author_id),
                    'url'          => get_author_posts_url($author_id),
                    'avatar'       => get_avatar_url($author_id),
                    'description'  => get_the_author_meta('description', $author_id),
                );
            },
            'schema' => array(
                'description' => '著者の詳細情報',
                'type'        => 'object',
            ),
        )
    );

    // カテゴリー情報を追加
    register_rest_field(
        'post',
        'category_info',
        array(
            'get_callback' => function($object) {
                $categories = array();
                $terms = get_the_terms($object['id'], 'category');
                if ($terms && !is_wp_error($terms)) {
                    foreach ($terms as $term) {
                        $categories[] = array(
                            'id'   => $term->term_id,
                            'name' => $term->name,
                            'slug' => $term->slug,
                            'link' => get_term_link($term),
                        );
                    }
                }
                return $categories;
            },
            'schema' => array(
                'description' => 'カテゴリーの詳細情報',
                'type'        => 'array',
            ),
        )
    );

    // タグ情報を追加
    register_rest_field(
        'post',
        'tag_info',
        array(
            'get_callback' => function($object) {
                $tags = array();
                $terms = get_the_terms($object['id'], 'post_tag');
                if ($terms && !is_wp_error($terms)) {
                    foreach ($terms as $term) {
                        $tags[] = array(
                            'id'   => $term->term_id,
                            'name' => $term->name,
                            'slug' => $term->slug,
                            'link' => get_term_link($term),
                        );
                    }
                }
                return $tags;
            },
            'schema' => array(
                'description' => 'タグの詳細情報',
                'type'        => 'array',
            ),
        )
    );
}
add_action('rest_api_init', 'headlesswp_register_custom_fields');

/**
 * メニューをREST APIに追加
 */
function headlesswp_register_menus_to_rest() {
    register_nav_menus(array(
        'primary' => __('プライマリーメニュー', 'headlesswp'),
        'footer'  => __('フッターメニュー', 'headlesswp'),
    ));
}
add_action('after_setup_theme', 'headlesswp_register_menus_to_rest');

/**
 * カスタムREST APIエンドポイント: メニュー取得
 */
function headlesswp_register_menu_endpoint() {
    register_rest_route('wp/v2', '/menus', array(
        'methods'  => 'GET',
        'callback' => 'headlesswp_get_menus',
        'permission_callback' => '__return_true', // 公開情報なので誰でもアクセス可能
        'args' => array(),
    ));

    register_rest_route('wp/v2', '/menu/(?P<location>[a-zA-Z0-9_-]+)', array(
        'methods'  => 'GET',
        'callback' => 'headlesswp_get_menu_by_location',
        'permission_callback' => '__return_true', // 公開情報なので誰でもアクセス可能
        'args' => array(
            'location' => array(
                'required' => true,
                'validate_callback' => function($param, $request, $key) {
                    // 有効なメニューロケーションのみ許可
                    $valid_locations = array('primary', 'footer');
                    return in_array($param, $valid_locations);
                },
                'sanitize_callback' => 'sanitize_text_field',
            ),
        ),
    ));
}
add_action('rest_api_init', 'headlesswp_register_menu_endpoint');

function headlesswp_get_menus() {
    $menus = wp_get_nav_menus();
    $data = array();

    foreach ($menus as $menu) {
        $items = wp_get_nav_menu_items($menu->term_id);
        $menu_items = array();

        if ($items) {
            foreach ($items as $item) {
                $menu_items[] = array(
                    'id'          => absint($item->ID),
                    'title'       => wp_kses_post($item->title),
                    'url'         => esc_url($item->url),
                    'target'      => esc_attr($item->target),
                    'parent'      => absint($item->menu_item_parent),
                    'order'       => absint($item->menu_order),
                );
            }
        }

        $data[] = array(
            'id'    => absint($menu->term_id),
            'name'  => sanitize_text_field($menu->name),
            'slug'  => sanitize_title($menu->slug),
            'items' => $menu_items,
        );
    }

    return rest_ensure_response($data);
}

function headlesswp_get_menu_by_location($request) {
    $location = sanitize_text_field($request['location']);
    $locations = get_nav_menu_locations();

    if (!isset($locations[$location])) {
        return new WP_Error(
            'rest_menu_invalid_location',
            __('指定されたメニューロケーションが見つかりません', 'headlesswp'),
            array('status' => 404)
        );
    }

    $menu_id = $locations[$location];
    $items = wp_get_nav_menu_items($menu_id);
    $menu_items = array();

    if ($items) {
        foreach ($items as $item) {
            $menu_items[] = array(
                'id'          => absint($item->ID),
                'title'       => wp_kses_post($item->title),
                'url'         => esc_url($item->url),
                'target'      => esc_attr($item->target),
                'parent'      => absint($item->menu_item_parent),
                'order'       => absint($item->menu_order),
                'classes'     => array_map('sanitize_html_class', $item->classes),
            );
        }
    }

    return rest_ensure_response($menu_items);
}

/**
 * サイト設定情報をREST APIに追加
 */
function headlesswp_register_site_settings_endpoint() {
    register_rest_route('wp/v2', '/settings', array(
        'methods'  => 'GET',
        'callback' => 'headlesswp_get_site_settings',
        'permission_callback' => '__return_true', // 公開情報なので誰でもアクセス可能
    ));
}
add_action('rest_api_init', 'headlesswp_register_site_settings_endpoint');

function headlesswp_get_site_settings() {
    $custom_logo_id = get_theme_mod('custom_logo');
    $logo_url = $custom_logo_id ? wp_get_attachment_image_url($custom_logo_id, 'full') : null;

    return rest_ensure_response(array(
        'name'        => sanitize_text_field(get_bloginfo('name')),
        'description' => sanitize_text_field(get_bloginfo('description')),
        'url'         => esc_url(get_bloginfo('url')),
        'language'    => sanitize_text_field(get_bloginfo('language')),
        'charset'     => sanitize_text_field(get_bloginfo('charset')),
        'logo'        => $logo_url ? esc_url($logo_url) : null,
        'timezone'    => sanitize_text_field(get_option('timezone_string')),
        'date_format' => sanitize_text_field(get_option('date_format')),
        'time_format' => sanitize_text_field(get_option('time_format')),
    ));
}

/**
 * アイキャッチ画像のサイズを追加
 */
function headlesswp_image_sizes() {
    add_image_size('headlesswp-small', 400, 300, true);
    add_image_size('headlesswp-medium', 800, 600, true);
    add_image_size('headlesswp-large', 1200, 900, true);
}
add_action('after_setup_theme', 'headlesswp_image_sizes');

/**
 * 画像サイズをREST APIに追加
 */
function headlesswp_add_image_sizes_to_rest() {
    register_rest_field(
        array('post', 'page'),
        'featured_image_sizes',
        array(
            'get_callback' => function($object) {
                if (!$object['featured_media']) {
                    return null;
                }

                $sizes = array('thumbnail', 'medium', 'large', 'full', 'headlesswp-small', 'headlesswp-medium', 'headlesswp-large');
                $image_sizes = array();

                foreach ($sizes as $size) {
                    $image = wp_get_attachment_image_src($object['featured_media'], $size);
                    if ($image) {
                        $image_sizes[$size] = array(
                            'url'    => $image[0],
                            'width'  => $image[1],
                            'height' => $image[2],
                        );
                    }
                }

                return $image_sizes;
            },
            'schema' => array(
                'description' => 'アイキャッチ画像の各サイズ',
                'type'        => 'object',
            ),
        )
    );
}
add_action('rest_api_init', 'headlesswp_add_image_sizes_to_rest');

/**
 * 抜粋の長さを調整
 */
function headlesswp_excerpt_length($length) {
    return 40;
}
add_filter('excerpt_length', 'headlesswp_excerpt_length');

/**
 * 抜粋の続きを読むテキストを変更
 */
function headlesswp_excerpt_more($more) {
    return '...';
}
add_filter('excerpt_more', 'headlesswp_excerpt_more');

/**
 * RSSフィードへのアクセスを無効化（オプション）
 * フィードが不要な場合はコメントを外してください
 */
/*
function headlesswp_disable_feeds() {
    wp_redirect(home_url('/wp-json/wp/v2/posts'), 301);
    exit;
}
add_action('do_feed', 'headlesswp_disable_feeds', 1);
add_action('do_feed_rdf', 'headlesswp_disable_feeds', 1);
add_action('do_feed_rss', 'headlesswp_disable_feeds', 1);
add_action('do_feed_rss2', 'headlesswp_disable_feeds', 1);
add_action('do_feed_atom', 'headlesswp_disable_feeds', 1);
*/

/**
 * 検索エンジンのインデックス登録をブロック（オプション）
 * 本番環境でも検索エンジンにインデックスされたくない場合はコメントを外してください
 */
/*
function headlesswp_block_search_engines() {
    if (!is_admin()) {
        add_action('wp_head', function() {
            echo '<meta name="robots" content="noindex, nofollow">' . "\n";
        }, 1);
    }
}
add_action('init', 'headlesswp_block_search_engines');
*/

/**
 * サイトマップへのアクセスを制限（オプション）
 * WordPress 5.5以降のXMLサイトマップを無効化
 */
/*
add_filter('wp_sitemaps_enabled', '__return_false');
*/

/**
 * セキュリティヘッダーの追加
 */
function headlesswp_add_security_headers() {
    if (!is_admin()) {
        // X-Content-Type-Options: ブラウザにMIMEタイプスニッフィングをさせない
        header('X-Content-Type-Options: nosniff');
        
        // X-Frame-Options: クリックジャッキング攻撃を防ぐ
        header('X-Frame-Options: SAMEORIGIN');
        
        // Referrer-Policy: リファラー情報の送信を制限
        header('Referrer-Policy: strict-origin-when-cross-origin');
    }
}
add_action('send_headers', 'headlesswp_add_security_headers');

/**
 * REST APIのレート制限（簡易版）
 * 本番環境ではより堅牢なソリューションを推奨
 */
function headlesswp_rest_api_rate_limit($result) {
    // 開発環境ではスキップ
    if (defined('WP_DEBUG') && WP_DEBUG) {
        return $result;
    }

    $ip = $_SERVER['REMOTE_ADDR'];
    $transient_key = 'rest_rate_limit_' . md5($ip);
    $requests = get_transient($transient_key);

    if (false === $requests) {
        $requests = 1;
        set_transient($transient_key, $requests, MINUTE_IN_SECONDS);
    } else {
        $requests++;
        set_transient($transient_key, $requests, MINUTE_IN_SECONDS);

        // 1分間に100リクエストまで許可
        if ($requests > 100) {
            return new WP_Error(
                'rest_rate_limit_exceeded',
                __('リクエスト制限を超えました。しばらく待ってから再試行してください。', 'headlesswp'),
                array('status' => 429)
            );
        }
    }

    return $result;
}
// レート制限を有効にする場合はコメントを外す
// add_filter('rest_pre_dispatch', 'headlesswp_rest_api_rate_limit', 10, 1);

/**
 * 不要なREST APIエンドポイントを無効化（オプション）
 * セキュリティ向上のため、使用しないエンドポイントは無効化を推奨
 */
function headlesswp_disable_unused_rest_endpoints($endpoints) {
    // ユーザー情報の一覧表示を無効化（セキュリティ向上）
    if (isset($endpoints['/wp/v2/users'])) {
        unset($endpoints['/wp/v2/users']);
    }
    if (isset($endpoints['/wp/v2/users/(?P<id>[\d]+)'])) {
        unset($endpoints['/wp/v2/users/(?P<id>[\d]+)']);
    }

    // コメント機能を使わない場合は無効化
    // if (isset($endpoints['/wp/v2/comments'])) {
    //     unset($endpoints['/wp/v2/comments']);
    // }

    return $endpoints;
}
// エンドポイント制限を有効にする場合はコメントを外す
// add_filter('rest_endpoints', 'headlesswp_disable_unused_rest_endpoints');

/**
 * XML-RPC を無効化（セキュリティ向上）
 */
add_filter('xmlrpc_enabled', '__return_false');

/**
 * WordPressバージョン情報を隠す（セキュリティ向上）
 */
remove_action('wp_head', 'wp_generator');
add_filter('the_generator', '__return_empty_string');

/**
 * ログインエラーメッセージを曖昧にする（セキュリティ向上）
 */
function headlesswp_login_errors() {
    return __('ログイン情報が正しくありません。', 'headlesswp');
}
add_filter('login_errors', 'headlesswp_login_errors');

/**
 * 著者アーカイブページへのアクセスを無効化（ユーザー名の列挙を防ぐ）
 */
function headlesswp_disable_author_archives() {
    if (is_author()) {
        global $wp_query;
        $wp_query->set_404();
        status_header(404);
    }
}
add_action('template_redirect', 'headlesswp_disable_author_archives');

/**
 * REST APIレスポンスから不要な情報を削除
 */
function headlesswp_remove_user_info_from_rest($response, $user, $request) {
    // 著者情報からメールアドレスなどの機密情報を削除
    if (isset($response->data['email'])) {
        unset($response->data['email']);
    }
    if (isset($response->data['registered_date'])) {
        unset($response->data['registered_date']);
    }
    return $response;
}
add_filter('rest_prepare_user', 'headlesswp_remove_user_info_from_rest', 10, 3);
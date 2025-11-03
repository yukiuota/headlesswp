<!DOCTYPE html>
<html <?php language_attributes(); ?>>

<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php bloginfo('name'); ?> - Headless WordPress</title>
    <?php wp_head(); ?>
</head>

<body <?php body_class(); ?>>
    <div class="container">
        <h1><?php bloginfo('name'); ?></h1>
        <p><?php bloginfo('description'); ?></p>

        <div class="notice">
            <h2>🚀 Headless WordPress が稼働中です</h2>
            <p>このテーマはheadless CMSとして設計されています。</p>
            <p>フロントエンドアプリケーションから以下のエンドポイントにアクセスしてください：</p>
            <ul>
                <li><strong>REST API:</strong> <code><?php echo esc_url(rest_url()); ?></code></li>
                <li><strong>投稿一覧:</strong> <code><?php echo esc_url(rest_url('wp/v2/posts')); ?></code></li>
                <li><strong>固定ページ一覧:</strong> <code><?php echo esc_url(rest_url('wp/v2/pages')); ?></code></li>
            </ul>
            <?php if (class_exists('WPGraphQL')) : ?>
            <p><strong>GraphQL:</strong> GraphQLエンドポイントは <code><?php echo esc_url(home_url('/graphql')); ?></code> で利用可能です。</p>
            <?php else : ?>
            <p><em>WPGraphQLプラグインをインストールすると、GraphQLエンドポイントも利用できます。</em></p>
            <?php endif; ?>
        </div>

        <div class="notice">
            <h3>📚 推奨プラグイン</h3>
            <ul>
                <li><strong>WPGraphQL</strong> - GraphQL APIを有効化</li>
                <li><strong>ACF to REST API</strong> - Advanced Custom Fieldsの値をREST APIに追加</li>
                <li><strong>JWT Authentication</strong> - 認証機能の追加</li>
                <li><strong>WP REST API Cache</strong> - APIレスポンスのキャッシュ</li>
            </ul>
        </div>
    </div>
    <?php wp_footer(); ?>
</body>

</html>
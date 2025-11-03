# セキュリティとアクセス制限

このドキュメントでは、headless WordPressのセキュリティ設定とフロントエンドアクセス制限について説明します。

## 🔒 実装済みのセキュリティ対策

### ✅ 基本的なセキュリティ機能

1. **フロントエンドアクセス制限**
   - 管理画面とREST API以外へのアクセスをブロック
   - 一般ユーザーからのWordPressフロントエンドへのアクセスを防止

2. **データサニタイゼーション**
   - すべてのREST APIレスポンスでデータをサニタイズ
   - XSS（クロスサイトスクリプティング）攻撃を防止

3. **セキュリティヘッダー**
   - `X-Content-Type-Options: nosniff` - MIMEタイプスニッフィングを防止
   - `X-Frame-Options: SAMEORIGIN` - クリックジャッキング攻撃を防止
   - `Referrer-Policy: strict-origin-when-cross-origin` - リファラー情報の制限

4. **XML-RPC無効化**
   - ブルートフォース攻撃の対象となるXML-RPCを無効化

5. **情報漏洩の防止**
   - WordPressバージョン情報を隠蔽
   - ログインエラーメッセージを曖昧化
   - 著者アーカイブページを無効化（ユーザー名の列挙を防ぐ）
   - REST APIからメールアドレスなどの機密情報を削除

6. **CORS設定**
   - 特定のオリジンからのアクセスのみ許可
   - プリフライトリクエストの適切な処理

## 🔒 フロントエンドアクセス制限

デフォルトで、このテーマは**フロントエンドへの直接アクセスを制限**します。

### 許可されるアクセス

以下へのアクセスは**常に許可**されます：

- ✅ WordPress管理画面 (`/wp-admin/`)
- ✅ REST API (`/wp-json/`)
- ✅ ログインページ (`/wp-login.php`)
- ✅ AJAX リクエスト
- ✅ Cron ジョブ
- ✅ WP-CLI コマンド

### ブロックされるアクセス

以下へのアクセスは**リダイレクト**されます（デフォルト: 管理画面へ301リダイレクト）：

- ❌ トップページ (`/`)
- ❌ 個別投稿ページ (`/sample-post/`)
- ❌ 固定ページ (`/about/`)
- ❌ アーカイブページ (`/category/news/`)
- ❌ その他すべてのフロントエンドページ

## ⚙️ カスタマイズ方法

### 1. フロントエンドアクセス制限を無効化

開発中やテスト時に一時的に無効化したい場合：

```php
// functions.php または wp-config.php に追加
add_filter('headlesswp_restrict_frontend', '__return_false');
```

### 2. リダイレクト先を変更

管理画面以外にリダイレクトしたい場合：

```php
// カスタムページにリダイレクト
add_filter('headlesswp_redirect_url', function() {
    return 'https://your-frontend-app.com';
});
```

### 3. リダイレクトの代わりにJSON応答を返す

```php
add_filter('headlesswp_json_response', '__return_true');
```

この設定により、以下のようなJSON応答が返されます：

```json
{
  "error": "This is a headless WordPress site. Please use the REST API.",
  "rest_url": "https://your-site.com/wp-json/"
}
```

### 4. リダイレクトのステータスコードを変更

```php
// 302 一時的なリダイレクトに変更
add_filter('headlesswp_redirect_status', function() {
    return 302;
});
```

### 5. 特定のページのみアクセスを許可

特定のパスへのアクセスを許可したい場合：

```php
add_action('template_redirect', function() {
    // /api-docs ページへのアクセスを許可
    if (strpos($_SERVER['REQUEST_URI'], '/api-docs') !== false) {
        remove_action('template_redirect', 'headlesswp_restrict_frontend_access', 1);
    }
}, 0); // headlesswp_restrict_frontend_access より前に実行
```

## 🛡️ 追加のセキュリティ対策

### REST APIレート制限の有効化

DDoS攻撃やブルートフォース攻撃を防ぐため、レート制限を有効化できます：

```php
// functions.php で以下のコメントを外す
add_filter('rest_pre_dispatch', 'headlesswp_rest_api_rate_limit', 10, 1);
```

デフォルト設定：
- 1分間に100リクエストまで許可
- 超過すると429エラーを返す
- 開発環境（WP_DEBUG=true）では無効

### 不要なREST APIエンドポイントの無効化

セキュリティ向上のため、使用しないエンドポイントを無効化：

```php
// functions.php で以下のコメントを外す
add_filter('rest_endpoints', 'headlesswp_disable_unused_rest_endpoints');
```

デフォルトで無効化されるエンドポイント：
- `/wp/v2/users` - ユーザー一覧（ユーザー名の列挙を防ぐ）
- `/wp/v2/users/{id}` - 特定ユーザーの詳細

### カスタムエンドポイントのバリデーション

カスタムエンドポイントには以下のセキュリティ対策が実装されています：

```php
// メニューロケーションのバリデーション
'validate_callback' => function($param) {
    $valid_locations = array('primary', 'footer');
    return in_array($param, $valid_locations);
}

// すべてのデータをサニタイズ
'sanitize_callback' => 'sanitize_text_field'
```

## 🔐 認証とアクセス制御

### Application Passwords の使用（推奨）

WordPress 5.6以降の標準機能を使用：

1. **ユーザープロフィールでパスワード生成**
   - WordPress管理画面 → ユーザー → プロフィール
   - 「アプリケーションパスワード」セクション

2. **フロントエンドでBasic認証**

```javascript
const username = 'your-username';
const appPassword = 'xxxx xxxx xxxx xxxx';
const credentials = btoa(`${username}:${appPassword}`);

fetch('http://your-site.com/wp-json/wp/v2/posts', {
    headers: {
        'Authorization': `Basic ${credentials}`
    }
});
```

### JWT認証の設定（高度な認証）

より安全なトークンベース認証：

1. **プラグインのインストール**
```bash
wp plugin install jwt-authentication-for-wp-rest-api --activate
```

2. **wp-config.php に秘密鍵を追加**
```php
define('JWT_AUTH_SECRET_KEY', 'your-top-secret-key');
define('JWT_AUTH_CORS_ENABLE', true);
```

3. **トークン取得と使用**
```javascript
// ログインしてトークン取得
const response = await fetch('http://your-site.com/wp-json/jwt-auth/v1/token', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({
        username: 'your-username',
        password: 'your-password'
    })
});

const { token } = await response.json();

// トークンを使ってリクエスト
fetch('http://your-site.com/wp-json/wp/v2/posts', {
    headers: {
        'Authorization': `Bearer ${token}`
    }
});
```

## 🔧 本番環境での推奨設定

### 1. HTTPS/SSLの強制

```php
// wp-config.php に追加
if (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https') {
    $_SERVER['HTTPS'] = 'on';
}

define('FORCE_SSL_ADMIN', true);
```

### 2. wp-config.php のセキュリティ強化

```php
// デバッグモードを無効化
define('WP_DEBUG', false);
define('WP_DEBUG_DISPLAY', false);
define('WP_DEBUG_LOG', false);

// ファイル編集を無効化
define('DISALLOW_FILE_EDIT', true);
define('DISALLOW_FILE_MODS', true);

// データベース修復を無効化
define('WP_ALLOW_REPAIR', false);

// セキュリティキーの設定（https://api.wordpress.org/secret-key/1.1/salt/ で生成）
define('AUTH_KEY',         'ここに生成されたキーを貼り付け');
define('SECURE_AUTH_KEY',  'ここに生成されたキーを貼り付け');
// ... 残り6つも設定
```

### 3. ファイルパーミッションの設定

```bash
# ディレクトリ
find /path/to/wordpress -type d -exec chmod 755 {} \;

# ファイル
find /path/to/wordpress -type f -exec chmod 644 {} \;

# wp-config.php
chmod 600 wp-config.php
```

### 4. .htaccess でのアクセス制限（Apache）

```apache
# wp-config.php へのアクセスを拒否
<files wp-config.php>
    order allow,deny
    deny from all
</files>

# .htaccess自体へのアクセスを拒否
<files .htaccess>
    order allow,deny
    deny from all
</files>

# ディレクトリ一覧表示を無効化
Options -Indexes

# PHP実行を特定ディレクトリで無効化
<Directory "/path/to/wordpress/wp-content/uploads/">
    <FilesMatch "\.php$">
        Order Deny,Allow
        Deny from all
    </FilesMatch>
</Directory>
```

### 5. CORS設定の本番環境向け調整

```php
// functions.php で本番ドメインのみ許可
add_filter('headlesswp_allowed_origins', function($origins) {
    if (defined('WP_ENVIRONMENT_TYPE') && WP_ENVIRONMENT_TYPE === 'production') {
        // 本番環境では特定のドメインのみ
        return array('https://your-production-domain.com');
    }
    return $origins; // 開発環境はデフォルト
});
```

## 🔍 セキュリティ監査

### 定期的に確認すべき項目

- [ ] WordPressコア、テーマ、プラグインが最新版
- [ ] 使用していないプラグインを削除
- [ ] 管理者パスワードが強固（12文字以上、記号含む）
- [ ] データベースのバックアップが定期的に実行されている
- [ ] SSL証明書が有効
- [ ] ログインURLの変更（プラグイン使用）
- [ ] 二段階認証の設定（推奨）
- [ ] アクティビティログの監視

### 推奨セキュリティプラグイン

1. **Wordfence Security**
   - ファイアウォール
   - マルウェアスキャン
   - ログイン保護

2. **iThemes Security**
   - 総合的なセキュリティ対策
   - 二段階認証
   - ファイル整合性チェック

3. **Sucuri Security**
   - セキュリティ監査
   - マルウェア検出
   - ブラックリスト監視

## 🚨 セキュリティインシデント発生時

### 1. 即座に実施すること

- [ ] サイトをメンテナンスモードに変更
- [ ] すべてのパスワードを変更
- [ ] WordPressコアファイルを再インストール
- [ ] プラグインとテーマを最新版に更新

### 2. 調査と復旧

- [ ] アクセスログを確認
- [ ] データベースをバックアップから復元
- [ ] マルウェアスキャンを実行
- [ ] セキュリティプラグインで完全スキャン

### 3. 予防策の強化

- [ ] ファイアウォールルールの見直し
- [ ] ログイン制限の強化
- [ ] 監視とアラートの設定

## 🛡️ 追加のセキュリティ対策

### RSSフィードの無効化

RSSフィードが不要な場合、`functions.php`内の以下のコメントを外してください：

```php
function headlesswp_disable_feeds() {
    wp_redirect(home_url('/wp-json/wp/v2/posts'), 301);
    exit;
}
add_action('do_feed', 'headlesswp_disable_feeds', 1);
add_action('do_feed_rdf', 'headlesswp_disable_feeds', 1);
add_action('do_feed_rss', 'headlesswp_disable_feeds', 1);
add_action('do_feed_rss2', 'headlesswp_disable_feeds', 1);
add_action('do_feed_atom', 'headlesswp_disable_feeds', 1);
```

### 検索エンジンのインデックス登録をブロック

本番環境でもWordPress側を検索エンジンにインデックスさせたくない場合：

```php
function headlesswp_block_search_engines() {
    if (!is_admin()) {
        add_action('wp_head', function() {
            echo '<meta name="robots" content="noindex, nofollow">' . "\n";
        }, 1);
    }
}
add_action('init', 'headlesswp_block_search_engines');
```

または、WordPress管理画面から：
1. **「設定」→「表示設定」**
2. **「検索エンジンがサイトをインデックスしないようにする」**にチェック

### XMLサイトマップの無効化

WordPress 5.5以降のビルトインサイトマップを無効化：

```php
add_filter('wp_sitemaps_enabled', '__return_false');
```

## 🌐 .htaccess による追加制限（Apache）

より強力な制限を行いたい場合、`.htaccess`ファイルで設定：

```apache
# WordPress ルートディレクトリの .htaccess に追加

# 管理画面とREST APIのみ許可
<IfModule mod_rewrite.c>
RewriteEngine On
RewriteCond %{REQUEST_URI} !^/wp-admin
RewriteCond %{REQUEST_URI} !^/wp-login\.php
RewriteCond %{REQUEST_URI} !^/wp-json/
RewriteCond %{REQUEST_URI} !^/wp-content/
RewriteCond %{REQUEST_URI} !^/wp-includes/
RewriteRule ^(.*)$ /wp-admin/ [R=301,L]
</IfModule>
```

**注意**: Local by Flywheelの場合、nginx を使用している可能性があります。

## 🔐 nginx による追加制限（nginx）

nginx を使用している場合：

```nginx
# フロントエンドへのアクセスをブロック
location / {
    # 管理画面、REST API、静的ファイルを除外
    if ($request_uri !~* "^/(wp-admin|wp-login\.php|wp-json|wp-content|wp-includes)") {
        return 301 /wp-admin/;
    }
    try_files $uri $uri/ /index.php?$args;
}
```

## 🔑 REST API の認証を強化

### 1. JWT認証プラグインのインストール

```bash
# WP-CLIを使用する場合
wp plugin install jwt-authentication-for-wp-rest-api --activate
```

### 2. Application Passwords の使用

WordPress 5.6以降は、Application Passwords機能が標準搭載されています：

1. **「ユーザー」→「プロフィール」**
2. **「アプリケーションパスワード」**セクションでパスワードを生成
3. フロントエンドアプリケーションでBasic認証を使用

```javascript
// JavaScript での使用例
const username = 'your-username';
const appPassword = 'xxxx xxxx xxxx xxxx xxxx xxxx';
const credentials = btoa(`${username}:${appPassword}`);

fetch('https://your-site.com/wp-json/wp/v2/posts', {
  headers: {
    'Authorization': `Basic ${credentials}`
  }
});
```

### 3. 特定のIPアドレスのみREST APIアクセスを許可

```php
add_filter('rest_authentication_errors', function($result) {
    // すでにエラーがある場合はそのまま返す
    if (is_wp_error($result)) {
        return $result;
    }

    // 許可するIPアドレス
    $allowed_ips = array(
        '123.456.789.0',
        '::1', // localhost IPv6
        '127.0.0.1', // localhost IPv4
    );

    $user_ip = $_SERVER['REMOTE_ADDR'];

    if (!in_array($user_ip, $allowed_ips)) {
        return new WP_Error(
            'rest_forbidden',
            'REST APIへのアクセスが許可されていません',
            array('status' => 403)
        );
    }

    return $result;
});
```

## 📊 アクセスログの監視

不正なアクセスを監視するために、以下のプラグインの使用を推奨：

- **Wordfence Security** - ファイアウォールとセキュリティスキャン
- **iThemes Security** - 総合的なセキュリティ対策
- **Limit Login Attempts Reloaded** - ログイン試行回数の制限

## ✅ チェックリスト

headless WordPressを本番環境にデプロイする前の確認事項：

- [ ] フロントエンドアクセス制限が有効になっている
- [ ] CORS設定で許可するオリジンを本番ドメインに限定
- [ ] HTTPS/SSL証明書が設定されている
- [ ] 管理者パスワードが強固である
- [ ] 不要なプラグインを削除している
- [ ] WordPress、テーマ、プラグインが最新版である
- [ ] データベースのバックアップが設定されている
- [ ] REST API認証が適切に設定されている
- [ ] ファイルのパーミッションが正しい（644/755）
- [ ] wp-config.phpに認証キーが設定されている

## 🚨 トラブルシューティング

### 管理画面にアクセスできない

フロントエンド制限が厳しすぎる場合、一時的に無効化：

```php
// wp-config.php に追加
define('HEADLESSWP_DISABLE_RESTRICTION', true);
```

```php
// functions.php を確認
if (defined('HEADLESSWP_DISABLE_RESTRICTION') && HEADLESSWP_DISABLE_RESTRICTION) {
    add_filter('headlesswp_restrict_frontend', '__return_false');
}
```

### REST APIが403エラーを返す

CORS設定を確認し、フロントエンドのオリジンが許可リストに含まれているか確認してください。

## 📚 参考リンク

- [WordPress REST API Handbook](https://developer.wordpress.org/rest-api/)
- [WordPress Application Passwords](https://make.wordpress.org/core/2020/11/05/application-passwords-integration-guide/)
- [JWT Authentication Plugin](https://wordpress.org/plugins/jwt-authentication-for-wp-rest-api/)

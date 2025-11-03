# REST API アクセス制限設定

## 🔒 許可されたオリジンの設定

### デフォルトで許可されているオリジン

以下のオリジンからのREST APIアクセスが許可されています：

```
http://localhost:5500
http://localhost:3000
http://localhost:3001
http://localhost:8000
http://localhost:8080
http://127.0.0.1:5500
http://127.0.0.1:3000
http://127.0.0.1:8000
```

### カスタムオリジンの追加方法

#### 方法1: functions.php に直接追加

`functions.php` の `$allowed_origins` 配列を編集：

```php
```php
function my_custom_allowed_origins($origins) {
    return array(
        'http://localhost:5500',          // 開発環境
        'https://yourdomain.com',         // 本番環境
        'https://www.yourdomain.com',     // 本番環境（www付き）
    );
}
add_filter('headlesswp_allowed_origins', 'my_custom_allowed_origins');
```
```

#### 方法2: フィルターフックで追加（推奨）

テーマの `functions.php` や子テーマ、カスタムプラグインで：

```php
add_filter('headlesswp_allowed_origins', function($origins) {
    // 本番環境のドメインを追加
    $origins[] = 'https://yourdomain.com';
    $origins[] = 'https://www.yourdomain.com';
    
    // ステージング環境を追加
    $origins[] = 'https://staging.yourdomain.com';
    
    return $origins;
});
```

#### 方法3: 環境変数で管理

`wp-config.php` で環境別に設定：

```php
```php
// wp-config.php
if (defined('WP_ENVIRONMENT_TYPE')) {
    if (WP_ENVIRONMENT_TYPE === 'production') {
        define('ALLOWED_FRONTEND_ORIGIN', 'https://yourdomain.com');
    } elseif (WP_ENVIRONMENT_TYPE === 'staging') {
        define('ALLOWED_FRONTEND_ORIGIN', 'https://staging.yourdomain.com');
    } else {
        define('ALLOWED_FRONTEND_ORIGIN', 'http://localhost:5500');
    }
}
```

// functions.php または別ファイルで
add_filter('headlesswp_allowed_origins', function($origins) {
    if (defined('ALLOWED_FRONTEND_ORIGIN')) {
        $origins[] = ALLOWED_FRONTEND_ORIGIN;
    }
    return $origins;
});
```

## 🛡️ アクセス制限の動作

### 許可されたオリジンからのアクセス

✅ REST API にアクセス可能
✅ 正常なレスポンスを取得

```javascript
// http://localhost:5500 から
fetch('http://your-wp-site.com/wp-json/wp/v2/posts')
  .then(res => res.json())
  .then(data => console.log(data)); // ✅ 成功
```

### 許可されていないオリジンからのアクセス

❌ 404 Not Found エラーを返す
❌ データは一切返されない

```javascript
// https://unauthorized-site.com から
fetch('http://your-wp-site.com/wp-json/wp/v2/posts')
  .then(res => res.json())
  .catch(err => console.error(err)); // ❌ 404エラー
```

### ブラウザで直接アクセス

❌ オリジンヘッダーがないため404エラー

```
http://your-wp-site.com/wp-json/wp/v2/posts
→ 404 Not Found
```

## ⚙️ 特殊な設定

### 開発中に一時的にすべてのオリジンを許可

**注意**: 本番環境では絶対に使用しないでください！

```php
// 開発環境のみで有効化
if (defined('WP_DEBUG') && WP_DEBUG) {
    add_filter('headlesswp_allow_all_origins', '__return_true');
}
```

### 管理画面からのアクセスは常に許可

管理画面とWordPress内部からのアクセスは制限されません：

- WordPress管理画面からのプレビュー
- プラグインからの内部API呼び出し
- WP-CLIコマンド

### サブドメインを一括で許可

ワイルドカードは直接サポートされていませんが、カスタムロジックで実装可能：

```php
add_filter('headlesswp_allowed_origins', function($origins) {
    $origin = isset($_SERVER['HTTP_ORIGIN']) ? $_SERVER['HTTP_ORIGIN'] : '';
    
    // *.example.com からのアクセスを許可
    if (preg_match('/^https?:\/\/([a-z0-9-]+\.)?example\.com(:\d+)?$/i', $origin)) {
        $origins[] = $origin;
    }
    
    return $origins;
});
```

## 🔍 トラブルシューティング

### フロントエンドで404エラーが出る

1. **オリジンが許可リストに含まれているか確認**

```javascript
// ブラウザコンソールで確認
console.log('Current Origin:', window.location.origin);
```

2. **functions.php で許可リストを確認**

```php
// 一時的にデバッグ出力を追加
add_action('rest_api_init', function() {
    error_log('Origin: ' . ($_SERVER['HTTP_ORIGIN'] ?? 'none'));
    error_log('Allowed: ' . print_r(apply_filters('headlesswp_allowed_origins', array()), true));
}, 0);
```

3. **ブラウザのキャッシュをクリア**

Ctrl+Shift+Delete でキャッシュを削除

### ローカル環境で動作するが本番環境で404エラー

**原因**: 本番ドメインが許可リストに含まれていない

**解決方法**:

```php
add_filter('headlesswp_allowed_origins', function($origins) {
    $origins[] = 'https://your-production-domain.com';
    return $origins;
});
```

### 一部のエンドポイントだけ404エラー

**原因**: カスタムエンドポイントが登録されていない

**解決方法**: 
- WordPress管理画面でテーマが有効化されているか確認
- パーマリンク設定を保存し直す（設定 → パーマリンク → 変更を保存）

### Postmanやcurlでテストできない

**原因**: オリジンヘッダーがないため拒否される

**解決方法**: 一時的に制限を無効化（開発環境のみ）

```php
if (defined('WP_DEBUG') && WP_DEBUG) {
    add_filter('headlesswp_allow_all_origins', '__return_true');
}
```

または、curlでオリジンヘッダーを追加：

```bash
curl -H "Origin: http://localhost:5500" \
     http://your-wordpress-site.com/wp-json/wp/v2/posts
```

## 📊 アクセス制限の確認方法

### 1. ブラウザの開発者ツール

1. F12キーで開発者ツールを開く
2. Networkタブを選択
3. REST APIリクエストを確認
4. Headersセクションで以下を確認：
   - `Origin:` リクエストのオリジン
   - `Access-Control-Allow-Origin:` 許可されたオリジン

### 2. curlコマンドでテスト

```bash
# 許可されたオリジン（成功）
curl -H "Origin: http://localhost:5500" \
     -i http://your-wordpress-site.com/wp-json/wp/v2/posts

# 許可されていないオリジン（404）
curl -H "Origin: https://unauthorized-site.com" \
     -i http://your-wordpress-site.com/wp-json/wp/v2/posts
```

### 3. WordPressデバッグログ

`wp-config.php` でデバッグを有効化：

```php
define('WP_DEBUG', true);
define('WP_DEBUG_LOG', true);
define('WP_DEBUG_DISPLAY', false);
```

ログファイル: `wp-content/debug.log`

## 🚀 本番環境への適用

### ステップ1: 本番ドメインを追加

```php
add_filter('headlesswp_allowed_origins', function($origins) {
    // 本番環境のみ
    if (defined('WP_ENVIRONMENT_TYPE') && WP_ENVIRONMENT_TYPE === 'production') {
        return array(
            'https://your-production-frontend.com',
            'https://www.your-production-frontend.com',
        );
    }
    return $origins; // 開発環境はデフォルト
});
```

### ステップ2: テスト

1. ステージング環境でテスト
2. 本番環境にデプロイ
3. フロントエンドからアクセス確認
4. 不正なオリジンからのアクセスが拒否されることを確認

### ステップ3: 監視

- アクセスログを監視
- 404エラーの頻度をチェック
- 正当なアクセスが拒否されていないか確認

## 📝 まとめ

✅ **デフォルト**: ローカル開発環境からのアクセスのみ許可
✅ **本番環境**: フィルターフックで本番ドメインを追加
✅ **セキュリティ**: 許可されていないオリジンは404エラー
✅ **柔軟性**: 環境別、用途別に設定可能

より詳細な設定方法は `SECURITY.md` を参照してください。

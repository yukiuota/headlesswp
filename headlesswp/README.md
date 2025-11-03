# Headless WordPress テーマ

このテーマは、WordPressをheadless CMSとして使用します。

## 特徴

- ✅ 最小限のPHPファイル構成
- ✅ REST APIの拡張サポート
- ✅ CORSヘッダーの自動設定
- ✅ カスタムエンドポイント（メニュー、サイト設定）
- ✅ アイキャッチ画像、著者情報、カテゴリー/タグ情報をREST APIに追加
- ✅ 複数の画像サイズをサポート

## インストール

1. WordPressをインストール（バージョン 5.0以上推奨）
2. このテーマを `/wp-content/themes/headlesswp` にアップロード
3. WordPress管理画面から「外観 > テーマ」に移動
4. 「Headless WordPress」テーマを有効化
5. フロントエンドアプリケーションの設定ファイルでWordPress URLを設定

## 必要要件

- WordPress 5.0以上
- PHP 7.4以上推奨
- HTTPS推奨（本番環境では必須）

## クイックスタート

### 1. テーマをインストール

```bash
cd /path/to/wordpress/wp-content/themes

# HTTPS経由でクローン
git clone https://github.com/yukiuota/headlesswp.git headlesswp

# または SSH経由でクローン
# git clone git@github.com:yukiuota/headlesswp.git headlesswp
```

### 2. テーマを有効化

WordPress管理画面 → 外観 → テーマ → Headless WordPress を有効化

### 3. 許可するオリジンを設定

`functions.php` で、フロントエンドアプリケーションのURLを許可オリジンに追加：

```php
add_filter('headlesswp_allowed_origins', function($origins) {
    $origins[] = 'https://your-frontend-domain.com';
    return $origins;
});
```

詳細は [REST-API-ACCESS.md](REST-API-ACCESS.md) を参照してください。

### 4. フロントエンドを設定

`frontend/config.js` でWordPress URLを設定：

```javascript
const CONFIG = {
    WP_BASE_URL: 'https://your-wordpress-site.com',
    // ...
};
```

## REST API エンドポイント

### 標準のWordPress REST API

- **投稿一覧**: `/wp-json/wp/v2/posts`
- **固定ページ一覧**: `/wp-json/wp/v2/pages`
- **カテゴリー一覧**: `/wp-json/wp/v2/categories`
- **タグ一覧**: `/wp-json/wp/v2/tags`
- **メディア一覧**: `/wp-json/wp/v2/media`

### カスタムエンドポイント

- **全メニュー取得**: `/wp-json/wp/v2/menus`
- **特定メニュー取得**: `/wp-json/wp/v2/menu/{location}`
  - 例: `/wp-json/wp/v2/menu/primary`
- **サイト設定取得**: `/wp-json/wp/v2/settings`

### 拡張フィールド

投稿と固定ページに以下のフィールドが追加されます：

- `featured_image_url`: アイキャッチ画像のURL
- `featured_image_sizes`: 各サイズのアイキャッチ画像情報
- `author_info`: 著者の詳細情報
- `category_info`: カテゴリーの詳細情報（投稿のみ）
- `tag_info`: タグの詳細情報（投稿のみ）

## CORS設定

このテーマはフロントエンドアプリケーションからREST APIにアクセスできるよう、CORSヘッダーを自動設定します。

デフォルトで以下の開発環境オリジンを許可しています：

- `http://localhost:3000`
- `http://localhost:5500`
- `http://localhost:8000`
- `http://localhost:8080`

**本番環境では必ず実際のドメインを設定してください。**

### フィルターフックで許可オリジンを追加

```php
add_filter('headlesswp_allowed_origins', function($origins) {
    $origins[] = 'https://yourdomain.com';
    $origins[] = 'https://www.yourdomain.com';
    return $origins;
});
```

詳細な設定方法は [REST-API-ACCESS.md](REST-API-ACCESS.md) を参照してください。

## 推奨プラグイン

### GraphQL対応
- **WPGraphQL**: GraphQL APIを有効化
- **WPGraphQL for Advanced Custom Fields**: ACFフィールドをGraphQLで公開

### REST API拡張
- **ACF to REST API**: Advanced Custom FieldsをREST APIに追加
- **Better REST API Featured Images**: アイキャッチ画像の詳細情報を追加

### 認証・セキュリティ
- **JWT Authentication for WP REST API**: トークンベース認証
- **Application Passwords**: WordPress 5.6+の標準機能

### パフォーマンス
- **WP REST API Cache**: APIレスポンスのキャッシュ
- **Redis Object Cache**: オブジェクトキャッシュの高速化

## フロントエンド例

### Next.js

```javascript
// pages/index.js
export async function getStaticProps() {
  const res = await fetch('https://your-wordpress-site.com/wp-json/wp/v2/posts');
  const posts = await res.json();
  
  return {
    props: { posts },
    revalidate: 60,
  };
}

export default function Home({ posts }) {
  return (
    <div>
      <h1>投稿一覧</h1>
      {posts.map(post => (
        <article key={post.id}>
          <h2>{post.title.rendered}</h2>
          <div dangerouslySetInnerHTML={{ __html: post.excerpt.rendered }} />
          {post.featured_image_url && (
            <img src={post.featured_image_url} alt={post.title.rendered} />
          )}
        </article>
      ))}
    </div>
  );
}
```

### React + Fetch

```javascript
import { useEffect, useState } from 'react';

function App() {
  const [posts, setPosts] = useState([]);

  useEffect(() => {
    fetch('https://your-wordpress-site.com/wp-json/wp/v2/posts')
      .then(res => res.json())
      .then(data => setPosts(data));
  }, []);

  return (
    <div>
      <h1>投稿一覧</h1>
      {posts.map(post => (
        <article key={post.id}>
          <h2>{post.title.rendered}</h2>
          <div dangerouslySetInnerHTML={{ __html: post.content.rendered }} />
          {post.author_info && <p>著者: {post.author_info.name}</p>}
        </article>
      ))}
    </div>
  );
}
```

### Vue.js

```vue
<template>
  <div>
    <h1>投稿一覧</h1>
    <article v-for="post in posts" :key="post.id">
      <h2 v-html="post.title.rendered"></h2>
      <div v-html="post.excerpt.rendered"></div>
      <img v-if="post.featured_image_url" 
           :src="post.featured_image_url" 
           :alt="post.title.rendered">
    </article>
  </div>
</template>

<script>
export default {
  data() {
    return {
      posts: []
    };
  },
  async mounted() {
    const response = await fetch('https://your-wordpress-site.com/wp-json/wp/v2/posts');
    this.posts = await response.json();
  }
};
</script>
```

## カスタマイズ

### カスタムフィールドをREST APIに追加

```php
// functions.phpに追加
add_action('rest_api_init', function() {
    register_rest_field('post', 'custom_field_name', array(
        'get_callback' => function($object) {
            return get_post_meta($object['id'], 'custom_field_name', true);
        },
        'schema' => array(
            'description' => 'カスタムフィールドの説明',
            'type'        => 'string',
        ),
    ));
});
```

### カスタム投稿タイプをREST APIに公開

```php
// カスタム投稿タイプの登録時に 'show_in_rest' => true を設定
register_post_type('custom_post_type', array(
    'public' => true,
    'show_in_rest' => true,
    'rest_base' => 'custom-posts',
    // その他の設定...
));
```

## セキュリティに関する注意

⚠️ **重要**: このテーマには重要なセキュリティ設定が含まれています。

1. **本番環境では必ず特定のオリジンのみ許可**してください
   - デフォルトの `localhost` 設定は削除または上書きしてください
   - `functions.php` で `headlesswp_allowed_origins` フィルターを使用

2. **HTTPS を必ず使用**してください
   - HTTP接続は本番環境では使用しないでください
   - Let's Encrypt などで無料SSL証明書を取得可能

3. **不要なエンドポイントは無効化**することを検討してください
   - `functions.php` の `headlesswp_disable_unused_rest_endpoints()` を有効化

4. **認証が必要な操作には適切な認証方式**を使用してください
   - JWT Authentication
   - Application Passwords (WordPress 5.6+)
   - OAuth 2.0

5. **レート制限を有効化**することを検討してください
   - `functions.php` の `headlesswp_rest_api_rate_limit()` を有効化

詳細は [SECURITY.md](SECURITY.md) および [REST-API-ACCESS.md](REST-API-ACCESS.md) を参照してください。

## 含まれるドキュメント

- [README.md](README.md) - このファイル
- [SECURITY.md](SECURITY.md) - セキュリティガイドライン
- [REST-API-ACCESS.md](REST-API-ACCESS.md) - REST APIアクセス制御の詳細

## トラブルシューティング

### CORSエラーが発生する

1. `functions.php` で許可オリジンを確認
2. ブラウザの開発者ツールでリクエストヘッダーを確認
3. WordPressサイトが正しく起動しているか確認

### REST APIが404を返す

1. パーマリンク設定を保存し直す（設定 → パーマリンク → 変更を保存）
2. `.htaccess` ファイルが正しく生成されているか確認
3. Webサーバーの設定を確認

### 画像が表示されない

1. アイキャッチ画像が設定されているか確認
2. メディアのアップロードが成功しているか確認
3. 画像のURLが正しくエスケープされているか確認

## 貢献

プルリクエストを歓迎します！大きな変更の場合は、まず[Issue](https://github.com/yukiuota/headlesswp/issues)を開いて変更内容を議論してください。

## ライセンス

MIT License - 詳細は [LICENSE](../LICENSE) ファイルを参照してください。

このテーマはWordPressのGPL v2 or laterライセンスに準拠しています。

## サポート

### ドキュメント

- [WordPress REST API Handbook](https://developer.wordpress.org/rest-api/)
- [WordPress Theme Development](https://developer.wordpress.org/themes/)

### コミュニティ

問題が発生した場合は、[GitHub Issues](https://github.com/yukiuota/headlesswp/issues)で報告してください。

# Headless WordPress Theme

🚀 WordPressをheadless CMSとして使用するためWordPressテーマです。

[![GitHub](https://img.shields.io/github/license/yukiuota/headlesswp)](https://github.com/yukiuota/headlesswp/blob/main/LICENSE)
[![GitHub stars](https://img.shields.io/github/stars/yukiuota/headlesswp)](https://github.com/yukiuota/headlesswp/stargazers)
[![GitHub issues](https://img.shields.io/github/issues/yukiuota/headlesswp)](https://github.com/yukiuota/headlesswp/issues)

> **リポジトリ**: https://github.com/yukiuota/headlesswp

## 📋 概要

このプロジェクトは、WordPressをバックエンドCMSとして使用し、フロントエンドを完全に分離したアーキテクチャを実現するためのテーマとフロントエンドアプリケーションのセットです。

### 主な特徴

- ✅ **REST API拡張**: メニュー、サイト設定などのカスタムエンドポイント
- ✅ **セキュアなCORS設定**: オリジンベースのアクセス制御
- ✅ **フロントエンドブロッキング**: WordPress管理画面以外へのアクセスを制限
- ✅ **拡張フィールド**: アイキャッチ画像、著者情報、カテゴリー/タグを自動追加
- ✅ **セキュリティ強化**: データサニタイゼーション、レート制限、セキュリティヘッダー
- ✅ **サンプルフロントエンド**: Vanilla JavaScriptで実装されたデモアプリケーション

## 📁 プロジェクト構造

```
headlesswp/
├── headlesswp/              # WordPressテーマ
│   ├── functions.php        # メイン機能（REST API拡張、CORS、セキュリティ）
│   ├── style.css            # テーマメタデータ
│   ├── index.php            # 最小限のテンプレート
│   ├── README.md            # テーマ詳細ドキュメント
│   ├── SECURITY.md          # セキュリティガイドライン
│   └── REST-API-ACCESS.md   # REST APIアクセス制御ガイド
│
├── frontend/                # フロントエンドアプリケーション
│   ├── index.html           # メインページ
│   ├── app.js               # アプリケーションロジック
│   ├── config.js            # API設定
│   ├── styles.css           # スタイル
│   ├── test.html            # API接続テストツール
│   ├── detect-url.html      # WordPress URL検出ツール
│   └── README.md            # フロントエンド説明
│
├── LICENSE                  # MITライセンス
└── README.md                # このファイル
```

## 🚀 クイックスタート

### 前提条件

- WordPress 5.0以上
- PHP 7.4以上
- モダンブラウザ（Chrome, Firefox, Safari, Edge）

### インストール

#### 1. WordPressテーマをインストール

```bash
cd /path/to/wordpress/wp-content/themes

# HTTPS経由でクローン
git clone https://github.com/yukiuota/headlesswp.git headlesswp

# または SSH経由でクローン
# git clone git@github.com:yukiuota/headlesswp.git headlesswp
```

#### 2. テーマを有効化

WordPress管理画面 → 外観 → テーマ → **Headless WordPress** を有効化

#### 3. CORS設定

テーマの `functions.php` または `wp-config.php` で、フロントエンドのオリジンを許可：

```php
// functions.php に追加
add_filter('headlesswp_allowed_origins', function($origins) {
    $origins[] = 'https://yourdomain.com';
    $origins[] = 'https://www.yourdomain.com';
    return $origins;
});
```

#### 4. フロントエンドを設定

`frontend/config.js` でWordPress URLを設定：

```javascript
const CONFIG = {
    WP_BASE_URL: 'https://your-wordpress-site.com',
    // ...
};
```

#### 5. フロントエンドを起動

```bash
cd frontend
# 開発用サーバーを起動（例: Live Server）
# または
python3 -m http.server 5500
```

ブラウザで `http://localhost:5500` にアクセス

## 📖 ドキュメント

- **[テーマドキュメント](headlesswp/README.md)** - テーマの詳細、カスタマイズ方法
- **[セキュリティガイド](headlesswp/SECURITY.md)** - セキュリティのベストプラクティス
- **[REST APIアクセス制御](headlesswp/REST-API-ACCESS.md)** - オリジンベースのアクセス制御
- **[フロントエンドガイド](frontend/README.md)** - フロントエンドの使い方

## 🔌 REST API エンドポイント

### 標準エンドポイント

- `GET /wp-json/wp/v2/posts` - 投稿一覧
- `GET /wp-json/wp/v2/pages` - 固定ページ一覧
- `GET /wp-json/wp/v2/categories` - カテゴリー一覧
- `GET /wp-json/wp/v2/tags` - タグ一覧

### カスタムエンドポイント

- `GET /wp-json/wp/v2/menus` - すべてのメニュー
- `GET /wp-json/wp/v2/menu/{location}` - 特定位置のメニュー
- `GET /wp-json/wp/v2/settings` - サイト設定

### 拡張フィールド

各投稿/固定ページに以下が自動追加されます：

- `featured_image_url` - アイキャッチ画像URL
- `featured_image_sizes` - 各サイズの画像情報
- `author_info` - 著者の詳細情報
- `category_info` - カテゴリー詳細（投稿のみ）
- `tag_info` - タグ詳細（投稿のみ）

## 🔒 セキュリティ

このテーマには以下のセキュリティ機能が含まれています：

- ✅ オリジンベースのアクセス制御（不正なオリジンは404を返す）
- ✅ CORS設定の厳格化
- ✅ データサニタイゼーション（XSS対策）
- ✅ セキュリティヘッダー（X-Frame-Options, X-Content-Type-Options等）
- ✅ XML-RPC無効化
- ✅ WordPressバージョン情報の非表示
- ✅ ログインエラーメッセージの曖昧化
- ✅ REST APIレート制限（オプション）

⚠️ **重要**: 本番環境では必ず以下を実施してください：

1. HTTPSを使用
2. 実際のドメインのみを許可オリジンに設定
3. 不要なエンドポイントを無効化
4. 定期的なWordPressとプラグインの更新

詳細は [SECURITY.md](headlesswp/SECURITY.md) を参照してください。

## 🛠️ 開発環境

### 推奨ツール

- **WordPress開発**: Local by Flywheel, MAMP, XAMPP
- **フロントエンド開発**: VS Code + Live Server
- **API テスト**: Postman, Insomnia, curl

### デバッグモード

開発中は `wp-config.php` でデバッグモードを有効化：

```php
define('WP_DEBUG', true);
define('WP_DEBUG_LOG', true);
define('WP_DEBUG_DISPLAY', false);
```

`frontend/config.js` でもデバッグを有効化：

```javascript
const CONFIG = {
    DEBUG: true,
    // ...
};
```

## 🌐 フレームワーク統合例

### Next.js

```javascript
export async function getStaticProps() {
  const res = await fetch('https://your-site.com/wp-json/wp/v2/posts');
  const posts = await res.json();
  return { props: { posts }, revalidate: 60 };
}
```

### Nuxt.js

```javascript
export default {
  async asyncData({ $axios }) {
    const posts = await $axios.$get('https://your-site.com/wp-json/wp/v2/posts');
    return { posts };
  }
}
```

### Gatsby

```javascript
// gatsby-config.js
{
  resolve: 'gatsby-source-wordpress',
  options: {
    url: 'https://your-site.com/graphql',
  }
}
```

## 📝 カスタマイズ

### カスタムフィールドを追加

```php
add_action('rest_api_init', function() {
    register_rest_field('post', 'custom_field', array(
        'get_callback' => function($object) {
            return get_post_meta($object['id'], 'custom_field', true);
        },
    ));
});
```

### カスタム投稿タイプを公開

```php
register_post_type('portfolio', array(
    'public' => true,
    'show_in_rest' => true,
    'rest_base' => 'portfolio',
));
```

## 🤝 貢献

プルリクエストを歓迎します！

1. このリポジトリをフォーク
2. フィーチャーブランチを作成 (`git checkout -b feature/amazing-feature`)
3. 変更をコミット (`git commit -m 'Add amazing feature'`)
4. ブランチにプッシュ (`git push origin feature/amazing-feature`)
5. プルリクエストを作成

大きな変更の場合は、まず[Issue](https://github.com/yukiuota/headlesswp/issues)を開いて議論してください。

## 📄 ライセンス

このプロジェクトはMITライセンスの下でライセンスされています - 詳細は [LICENSE](LICENSE) ファイルを参照してください。

WordPressのコアコードはGPL v2 or laterでライセンスされています。

## 🙏 謝辞

- [WordPress REST API](https://developer.wordpress.org/rest-api/)
- コントリビューターの皆様

## 📞 サポート

- **ドキュメント**: このリポジトリの各READMEファイルを参照
- **Issue**: [GitHub Issues](https://github.com/yukiuota/headlesswp/issues)
- **WordPress公式ドキュメント**: https://developer.wordpress.org/

---

Made with ❤️ for the WordPress community

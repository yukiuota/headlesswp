# フロントエンド HTML アプリケーション

WordPressのREST APIを利用したシンプルなフロントエンドアプリケーションです。

## 📁 ファイル構成

```
frontend/
├── index.html      # メインHTMLファイル
├── styles.css      # スタイルシート
├── app.js          # アプリケーションロジック
├── config.js       # API設定ファイル
└── README.md       # このファイル
```

## 🚀 セットアップ

### 1. config.js の設定

`config.js` を開いて、WordPressのURLを設定してください：

```javascript
const CONFIG = {
    WP_BASE_URL: 'http://headlesswp.local',  // ← あなたのWordPress URL
    API_BASE_URL: 'http://headlesswp.local/wp-json',
    POSTS_PER_PAGE: 9,
    DEBUG: true
};
```

### 2. アクセス方法

#### 方法1: ローカルサーバーを起動（推奨）

**Python を使用:**
```bash
cd frontend
python3 -m http.server 8000
```

**Node.js (http-server) を使用:**
```bash
npm install -g http-server
cd frontend
http-server -p 8000
```

**PHP を使用:**
```bash
cd frontend
php -S localhost:8000
```

その後、ブラウザで `http://localhost:8000` にアクセス

#### 方法2: 直接ファイルを開く

`index.html` をブラウザにドラッグ＆ドロップ

**注意**: CORS制限により、直接開く方法では動作しない場合があります。その場合はローカルサーバーを使用してください。

### 3. CORS設定の確認

WordPress側で以下のオリジンを許可する必要があります：

```php
// functions.php に追加
add_filter('headlesswp_allowed_origins', function($origins) {
    $origins[] = 'http://localhost:8000';  // フロントエンドのURL
    return $origins;
});
```

## ✨ 機能

### 実装済み機能

- ✅ 投稿一覧の表示（グリッドレイアウト）
- ✅ アイキャッチ画像の表示
- ✅ カテゴリー・タグの表示
- ✅ 投稿詳細モーダル
- ✅ ページネーション
- ✅ メニュー表示（ヘッダー・フッター）
- ✅ レスポンシブデザイン
- ✅ ローディング表示
- ✅ エラーハンドリング

### 使用しているAPI

- `/wp-json/wp/v2/posts` - 投稿一覧
- `/wp-json/wp/v2/posts/{id}` - 投稿詳細
- `/wp-json/wp/v2/settings` - サイト設定（カスタム）
- `/wp-json/wp/v2/menu/{location}` - メニュー（カスタム）

## 🎨 カスタマイズ

### デザインの変更

`styles.css` の `:root` セクションで色を変更できます：

```css
:root {
    --primary-color: #0073aa;      /* メインカラー */
    --primary-dark: #005177;       /* メインカラー（暗）*/
    --secondary-color: #2c3e50;    /* セカンダリカラー */
    --text-color: #333;            /* テキストカラー */
}
```

### 1ページあたりの投稿数を変更

`config.js` で変更できます：

```javascript
POSTS_PER_PAGE: 9,  // ← 任意の数に変更
```

### デバッグモードの切り替え

`config.js` で設定：

```javascript
DEBUG: false,  // false にするとコンソールログが表示されなくなります
```

## 📱 レスポンシブ対応

以下のブレークポイントでデザインが調整されます：

- デスクトップ: 1200px以上
- タブレット: 768px - 1199px
- スマートフォン: 767px以下

## 🔧 トラブルシューティング

### 投稿が表示されない

1. **config.js のURLが正しいか確認**
   ```javascript
   WP_BASE_URL: 'http://your-wordpress-site.local'
   ```

2. **ブラウザのコンソールでエラーを確認**
   - F12キーを押して開発者ツールを開く
   - Consoleタブでエラーメッセージを確認

3. **CORS エラーの場合**
   - WordPress側で許可オリジンを設定
   - または開発環境でCORS制限を無効化

4. **REST APIが有効か確認**
   - ブラウザで直接アクセス: `http://your-site.local/wp-json/wp/v2/posts`
   - JSONデータが表示されればOK

### メニューが表示されない

1. WordPress管理画面でメニューを作成
2. **外観 > メニュー** で「プライマリーメニュー」と「フッターメニュー」を設定

### 画像が表示されない

1. 投稿にアイキャッチ画像を設定
2. WordPress側のメディア設定を確認
3. 画像のパーミッションを確認

## 🚀 本番環境へのデプロイ

### 1. config.js を本番URL に変更

```javascript
const CONFIG = {
    WP_BASE_URL: 'https://your-production-site.com',
    API_BASE_URL: 'https://your-production-site.com/wp-json',
    POSTS_PER_PAGE: 9,
    DEBUG: false  // 本番環境では false に
};
```

### 2. 静的ホスティングサービスにデプロイ

以下のサービスが利用可能：

- **Netlify**: フォルダをドラッグ＆ドロップ
- **Vercel**: GitHub連携で自動デプロイ
- **GitHub Pages**: リポジトリから直接公開
- **AWS S3**: 静的ウェブサイトホスティング
- **Cloudflare Pages**: 高速配信

### 3. WordPress側でCORS設定

```php
add_filter('headlesswp_allowed_origins', function($origins) {
    $origins[] = 'https://your-frontend-domain.com';
    return $origins;
});
```

## 📚 拡張アイデア

### 検索機能を追加

```javascript
async function searchPosts(keyword) {
    const posts = await fetchAPI(`/wp/v2/posts?search=${keyword}`);
    renderPosts(posts);
}
```

### カテゴリーフィルター

```javascript
async function filterByCategory(categoryId) {
    const posts = await fetchAPI(`/wp/v2/posts?categories=${categoryId}`);
    renderPosts(posts);
}
```

### 固定ページの表示

```javascript
async function loadPages() {
    const pages = await fetchAPI('/wp/v2/pages');
    // ページを表示
}
```

### コメント機能

```javascript
async function loadComments(postId) {
    const comments = await fetchAPI(`/wp/v2/comments?post=${postId}`);
    // コメントを表示
}
```

## 📖 参考リンク

- [WordPress REST API Handbook](https://developer.wordpress.org/rest-api/)
- [Fetch API - MDN](https://developer.mozilla.org/ja/docs/Web/API/Fetch_API)
- [CSS Grid Layout - MDN](https://developer.mozilla.org/ja/docs/Web/CSS/CSS_Grid_Layout)

## 📄 ライセンス

MIT License

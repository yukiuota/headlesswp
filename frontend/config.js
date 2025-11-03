// WordPress REST API の設定
const CONFIG = {
    // WordPressのベースURL（環境に合わせて変更してください）
    // 
    // Local by Flywheelの場合、以下のいずれかを試してください：
    // - 'http://headlesswp.local'
    // - 'http://localhost:10004'  (ポート番号は環境により異なります)
    // - 'http://localhost' (サブディレクトリの場合は '/headlesswp' を追加)
    //
    // 本番環境の場合：
    // - 'https://yourdomain.com'
    //
    // 実際のURLを確認するには：
    // 1. Local by Flywheelでサイトを開く
    // 2. 「Admin」ボタンの横にあるURLをコピー
    // 3. そのURLをここに貼り付け（末尾の /wp-admin/ は削除）
    WP_BASE_URL: 'http://localhost:8000',  // ← ここをあなたのWordPress URLに変更してください
    
    // REST APIのベースURL（通常は変更不要）
    get API_BASE_URL() {
        return `${this.WP_BASE_URL}/wp-json`;
    },
    
    // 1ページあたりの投稿数
    POSTS_PER_PAGE: 9,
    
    // デバッグモード
    DEBUG: true
};

// 設定のログ出力（デバッグ用）
if (CONFIG.DEBUG) {
    console.log('=== WordPress API Configuration ===');
    console.log('WP_BASE_URL:', CONFIG.WP_BASE_URL);
    console.log('API_BASE_URL:', CONFIG.API_BASE_URL);
    console.log('Current Location:', window.location.href);
    console.log('Frontend Origin:', window.location.origin);
    console.log('===================================');
    
    // 接続テスト
    console.log('\n接続テストを実行中...');
    fetch(`${CONFIG.API_BASE_URL}/wp/v2/posts?per_page=1`)
        .then(response => {
            if (response.ok) {
                console.log('✅ WordPress REST API に正常に接続できました！');
                console.log('ステータス:', response.status);
            } else {
                console.error('❌ WordPress REST API への接続に失敗しました');
                console.error('ステータス:', response.status, response.statusText);
            }
        })
        .catch(error => {
            console.error('❌ WordPress REST API への接続エラー:', error.message);
            console.error('\n💡 解決方法:');
            console.error('1. config.js の WP_BASE_URL が正しいか確認してください');
            console.error('2. WordPressサイトが起動しているか確認してください');
            console.error('3. Local by Flywheelでサイトの実際のURLを確認してください');
        });
}

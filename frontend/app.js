// ========================================
// グローバル変数
// ========================================
let currentPage = 1;
let totalPages = 1;

// ========================================
// ユーティリティ関数
// ========================================

/**
 * APIリクエストを実行
 */
async function fetchAPI(endpoint) {
    try {
        const url = `${CONFIG.API_BASE_URL}${endpoint}`;
        if (CONFIG.DEBUG) console.log('Fetching:', url);
        
        const response = await fetch(url);
        
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        
        // Total Pagesヘッダーを取得（ページネーション用）
        const totalPagesHeader = response.headers.get('X-WP-TotalPages');
        if (totalPagesHeader) {
            totalPages = parseInt(totalPagesHeader);
        }
        
        return await response.json();
    } catch (error) {
        console.error('API Error:', error);
        throw error;
    }
}

/**
 * 日付をフォーマット
 */
function formatDate(dateString) {
    const date = new Date(dateString);
    return new Intl.DateTimeFormat('ja-JP', {
        year: 'numeric',
        month: 'long',
        day: 'numeric'
    }).format(date);
}

/**
 * HTMLエンティティをデコード
 */
function decodeHTML(html) {
    const txt = document.createElement('textarea');
    txt.innerHTML = html;
    return txt.value;
}

/**
 * ローディング表示の切り替え
 */
function toggleLoading(show) {
    const loading = document.getElementById('loading');
    if (loading) {
        loading.style.display = show ? 'block' : 'none';
    }
}

/**
 * エラーメッセージの表示
 */
function showError(message) {
    const errorDiv = document.getElementById('error');
    const errorText = document.getElementById('error-text');
    
    if (errorDiv && errorText) {
        errorText.textContent = message;
        errorDiv.style.display = 'block';
    }
    
    toggleLoading(false);
}

// ========================================
// サイト情報の読み込み
// ========================================

/**
 * サイト設定を読み込む
 */
async function loadSiteSettings() {
    try {
        // カスタムエンドポイントを試す
        let settings;
        try {
            settings = await fetchAPI('/wp/v2/settings');
        } catch (error) {
            // カスタムエンドポイントが無い場合は標準APIからサイト情報を取得
            console.warn('カスタムエンドポイントが利用できません。標準APIを使用します。');
            const siteInfo = await fetchAPI('/');
            settings = {
                name: siteInfo.name,
                description: siteInfo.description,
                url: siteInfo.url,
                language: 'ja',
                charset: 'UTF-8',
                timezone: siteInfo.timezone_string || 'Asia/Tokyo',
                date_format: 'Y年n月j日',
                time_format: 'H:i'
            };
        }
        
        // タイトルと説明を設定
        document.title = settings.name;
        document.getElementById('site-title').textContent = settings.name;
        document.getElementById('site-description').textContent = settings.description || '';
        document.getElementById('footer-site-name').textContent = settings.name;
        
        // 現在の年を設定
        document.getElementById('current-year').textContent = new Date().getFullYear();
        
        if (CONFIG.DEBUG) console.log('Site Settings:', settings);
    } catch (error) {
        console.error('Failed to load site settings:', error);
        // エラーでもページは表示できるようにデフォルト値を設定
        document.getElementById('site-title').textContent = 'Headless WordPress';
        document.getElementById('site-description').textContent = '';
        document.getElementById('footer-site-name').textContent = 'Headless WordPress';
        document.getElementById('current-year').textContent = new Date().getFullYear();
    }
}

/**
 * メニューを読み込む
 */
async function loadMenus() {
    try {
        // カスタムエンドポイントでメニューを試す
        try {
            const primaryMenu = await fetchAPI('/wp/v2/menu/primary');
            renderMenu(primaryMenu, 'main-nav');
        } catch (error) {
            console.warn('プライマリーメニューのカスタムエンドポイントが利用できません');
            // メニューエンドポイントがない場合はスキップ
        }
        
        try {
            const footerMenu = await fetchAPI('/wp/v2/menu/footer');
            renderMenu(footerMenu, 'footer-nav');
        } catch (error) {
            console.warn('フッターメニューのカスタムエンドポイントが利用できません');
            // メニューエンドポイントがない場合はスキップ
        }
        
        if (CONFIG.DEBUG) console.log('Menus loaded (or skipped if not available)');
    } catch (error) {
        console.error('Failed to load menus:', error);
    }
}

/**
 * メニューをレンダリング
 */
function renderMenu(menuItems, containerId) {
    const container = document.getElementById(containerId);
    if (!container || !menuItems || menuItems.length === 0) return;
    
    const ul = document.createElement('ul');
    
    menuItems.forEach(item => {
        if (item.parent === '0' || item.parent === 0) {
            const li = document.createElement('li');
            const a = document.createElement('a');
            a.href = item.url;
            a.textContent = item.title;
            
            // 外部リンクの場合は新しいタブで開く
            if (!item.url.startsWith(CONFIG.WP_BASE_URL)) {
                a.target = '_blank';
                a.rel = 'noopener noreferrer';
            }
            
            li.appendChild(a);
            ul.appendChild(li);
        }
    });
    
    container.appendChild(ul);
}

// ========================================
// 投稿の読み込みと表示
// ========================================

/**
 * 投稿一覧を読み込む
 */
async function loadPosts(page = 1) {
    try {
        toggleLoading(true);
        
        const posts = await fetchAPI(`/wp/v2/posts?per_page=${CONFIG.POSTS_PER_PAGE}&page=${page}&_embed`);
        
        if (CONFIG.DEBUG) console.log('Posts loaded:', posts);
        
        renderPosts(posts);
        renderPagination(page);
        
        toggleLoading(false);
        
        // ページトップにスクロール
        if (page > 1) {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }
    } catch (error) {
        showError('投稿の読み込みに失敗しました。もう一度お試しください。');
        console.error('Failed to load posts:', error);
    }
}

/**
 * 投稿をレンダリング
 */
function renderPosts(posts) {
    const container = document.getElementById('posts-container');
    if (!container) return;
    
    container.innerHTML = '';
    
    if (posts.length === 0) {
        container.innerHTML = '<p style="text-align: center; padding: 40px;">投稿が見つかりませんでした。</p>';
        return;
    }
    
    posts.forEach(post => {
        const postCard = createPostCard(post);
        container.appendChild(postCard);
    });
}

/**
 * 投稿カードを作成
 */
function createPostCard(post) {
    const card = document.createElement('article');
    card.className = 'post-card';
    card.onclick = () => openPostModal(post.id);
    
    // アイキャッチ画像
    const thumbnail = document.createElement('div');
    thumbnail.className = 'post-thumbnail';
    
    if (post.featured_image_url || post._embedded?.['wp:featuredmedia']?.[0]?.source_url) {
        const img = document.createElement('img');
        img.src = post.featured_image_url || post._embedded['wp:featuredmedia'][0].source_url;
        img.alt = decodeHTML(post.title.rendered);
        img.loading = 'lazy';
        thumbnail.appendChild(img);
    } else {
        const placeholder = document.createElement('div');
        placeholder.className = 'post-thumbnail-placeholder';
        placeholder.textContent = '📝';
        thumbnail.appendChild(placeholder);
    }
    
    card.appendChild(thumbnail);
    
    // 投稿コンテンツ
    const content = document.createElement('div');
    content.className = 'post-content';
    
    // メタ情報
    const meta = document.createElement('div');
    meta.className = 'post-meta';
    
    const date = document.createElement('span');
    date.className = 'post-date';
    date.textContent = formatDate(post.date);
    meta.appendChild(date);
    
    // 著者情報
    if (post.author_info || post._embedded?.author?.[0]) {
        const author = document.createElement('span');
        author.className = 'post-author';
        const authorName = post.author_info?.name || post._embedded.author[0].name;
        author.textContent = authorName;
        meta.appendChild(author);
    }
    
    content.appendChild(meta);
    
    // タイトル
    const title = document.createElement('h2');
    title.className = 'post-title';
    title.innerHTML = post.title.rendered;
    content.appendChild(title);
    
    // 抜粋
    const excerpt = document.createElement('div');
    excerpt.className = 'post-excerpt';
    excerpt.innerHTML = post.excerpt.rendered;
    content.appendChild(excerpt);
    
    // カテゴリー
    if (post.category_info && post.category_info.length > 0) {
        const categories = document.createElement('div');
        categories.className = 'post-categories';
        
        post.category_info.forEach(cat => {
            const badge = document.createElement('span');
            badge.className = 'category-badge';
            badge.textContent = cat.name;
            categories.appendChild(badge);
        });
        
        content.appendChild(categories);
    }
    
    // タグ
    if (post.tag_info && post.tag_info.length > 0) {
        const tags = document.createElement('div');
        tags.className = 'post-tags';
        
        post.tag_info.slice(0, 3).forEach(tag => {
            const badge = document.createElement('span');
            badge.className = 'tag-badge';
            badge.textContent = tag.name;
            tags.appendChild(badge);
        });
        
        content.appendChild(tags);
    }
    
    // 続きを読むリンク
    const readMore = document.createElement('span');
    readMore.className = 'read-more';
    readMore.textContent = '続きを読む →';
    content.appendChild(readMore);
    
    card.appendChild(content);
    
    return card;
}

/**
 * ページネーションをレンダリング
 */
function renderPagination(page) {
    const container = document.getElementById('pagination');
    if (!container || totalPages <= 1) {
        container.innerHTML = '';
        return;
    }
    
    container.innerHTML = '';
    
    // 前へボタン
    const prevBtn = document.createElement('button');
    prevBtn.textContent = '← 前へ';
    prevBtn.disabled = page === 1;
    prevBtn.onclick = () => {
        currentPage = page - 1;
        loadPosts(currentPage);
    };
    container.appendChild(prevBtn);
    
    // ページ情報
    const pageInfo = document.createElement('span');
    pageInfo.className = 'page-info';
    pageInfo.textContent = `${page} / ${totalPages}`;
    container.appendChild(pageInfo);
    
    // 次へボタン
    const nextBtn = document.createElement('button');
    nextBtn.textContent = '次へ →';
    nextBtn.disabled = page === totalPages;
    nextBtn.onclick = () => {
        currentPage = page + 1;
        loadPosts(currentPage);
    };
    container.appendChild(nextBtn);
}

// ========================================
// モーダル（投稿詳細）
// ========================================

/**
 * 投稿詳細モーダルを開く
 */
async function openPostModal(postId) {
    try {
        const post = await fetchAPI(`/wp/v2/posts/${postId}?_embed`);
        
        if (CONFIG.DEBUG) console.log('Post detail:', post);
        
        renderPostModal(post);
        
        const modal = document.getElementById('post-modal');
        modal.style.display = 'block';
        
        // bodyのスクロールを無効化
        document.body.style.overflow = 'hidden';
    } catch (error) {
        console.error('Failed to load post detail:', error);
        alert('投稿の読み込みに失敗しました。');
    }
}

/**
 * モーダルに投稿内容をレンダリング
 */
function renderPostModal(post) {
    const modalBody = document.getElementById('modal-body');
    modalBody.innerHTML = '';
    
    // ヘッダー
    const header = document.createElement('div');
    header.className = 'modal-post-header';
    
    const title = document.createElement('h1');
    title.className = 'modal-post-title';
    title.innerHTML = post.title.rendered;
    header.appendChild(title);
    
    // メタ情報
    const meta = document.createElement('div');
    meta.className = 'modal-post-meta';
    
    const date = document.createElement('span');
    date.className = 'post-date';
    date.textContent = formatDate(post.date);
    meta.appendChild(date);
    
    if (post.author_info || post._embedded?.author?.[0]) {
        const author = document.createElement('span');
        author.className = 'post-author';
        const authorName = post.author_info?.name || post._embedded.author[0].name;
        author.textContent = authorName;
        meta.appendChild(author);
    }
    
    header.appendChild(meta);
    
    // カテゴリーとタグ
    if (post.category_info && post.category_info.length > 0) {
        const categories = document.createElement('div');
        categories.className = 'post-categories';
        
        post.category_info.forEach(cat => {
            const badge = document.createElement('span');
            badge.className = 'category-badge';
            badge.textContent = cat.name;
            categories.appendChild(badge);
        });
        
        header.appendChild(categories);
    }
    
    if (post.tag_info && post.tag_info.length > 0) {
        const tags = document.createElement('div');
        tags.className = 'post-tags';
        
        post.tag_info.forEach(tag => {
            const badge = document.createElement('span');
            badge.className = 'tag-badge';
            badge.textContent = tag.name;
            tags.appendChild(badge);
        });
        
        header.appendChild(tags);
    }
    
    modalBody.appendChild(header);
    
    // アイキャッチ画像
    if (post.featured_image_url || post._embedded?.['wp:featuredmedia']?.[0]?.source_url) {
        const img = document.createElement('img');
        img.className = 'modal-post-featured-image';
        img.src = post.featured_image_url || post._embedded['wp:featuredmedia'][0].source_url;
        img.alt = decodeHTML(post.title.rendered);
        modalBody.appendChild(img);
    }
    
    // 本文
    const content = document.createElement('div');
    content.className = 'modal-post-content';
    content.innerHTML = post.content.rendered;
    modalBody.appendChild(content);
    
    // 著者情報
    if (post.author_info || post._embedded?.author?.[0]) {
        const authorInfo = document.createElement('div');
        authorInfo.className = 'modal-author-info';
        
        const authorData = post.author_info || {
            name: post._embedded.author[0].name,
            description: post._embedded.author[0].description,
            avatar: post._embedded.author[0].avatar_urls?.['96']
        };
        
        if (authorData.avatar) {
            const avatar = document.createElement('img');
            avatar.className = 'modal-author-avatar';
            avatar.src = authorData.avatar;
            avatar.alt = authorData.name;
            authorInfo.appendChild(avatar);
        }
        
        const authorDetails = document.createElement('div');
        authorDetails.className = 'modal-author-details';
        
        const authorName = document.createElement('h4');
        authorName.textContent = authorData.name;
        authorDetails.appendChild(authorName);
        
        if (authorData.description) {
            const authorDesc = document.createElement('p');
            authorDesc.textContent = authorData.description;
            authorDetails.appendChild(authorDesc);
        }
        
        authorInfo.appendChild(authorDetails);
        modalBody.appendChild(authorInfo);
    }
}

/**
 * モーダルを閉じる
 */
function closeModal() {
    const modal = document.getElementById('post-modal');
    modal.style.display = 'none';
    
    // bodyのスクロールを有効化
    document.body.style.overflow = 'auto';
}

// ========================================
// イベントリスナー
// ========================================

// モーダルを閉じる
document.addEventListener('DOMContentLoaded', () => {
    const modal = document.getElementById('post-modal');
    const closeBtn = document.querySelector('.modal-close');
    
    if (closeBtn) {
        closeBtn.onclick = closeModal;
    }
    
    // モーダルの外側をクリックしたら閉じる
    if (modal) {
        window.onclick = (event) => {
            if (event.target === modal) {
                closeModal();
            }
        };
    }
    
    // ESCキーでモーダルを閉じる
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && modal.style.display === 'block') {
            closeModal();
        }
    });
});

// ========================================
// 初期化
// ========================================

/**
 * アプリケーションの初期化
 */
async function initApp() {
    try {
        // 並行して読み込み
        await Promise.all([
            loadSiteSettings(),
            loadMenus(),
            loadPosts(1)
        ]);
        
        if (CONFIG.DEBUG) console.log('App initialized successfully');
    } catch (error) {
        console.error('App initialization failed:', error);
        showError('アプリケーションの初期化に失敗しました。ページをリロードしてください。');
    }
}

// DOMの読み込み完了後に初期化
document.addEventListener('DOMContentLoaded', initApp);

<?php
/**
 * Guest / Walk-in Reader Dashboard — public catalogue search only.
 *
 * @package SPST_Library
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

$db_books   = new SPST_DB_Books();
$featured   = $db_books->get_all_books( [ 'limit' => 12, 'status' => 'available' ] );
$categories = $db_books->get_categories();

$page_title    = __( 'Guest Reading Portal', 'spst-library' );
$page_icon     = 'dashicons-visibility';
$page_subtitle = __( 'Browse the public catalogue', 'spst-library' );
require SPST_LIB_PATH . 'admin/views/partials/header.php';
?>
<div class="spst-dashboard">

    <!-- Search Bar Hero -->
    <div class="spst-card" style="margin-bottom:2rem;background:linear-gradient(135deg,#1e1b4b,#312e81);color:#fff;border:none;">
        <div class="spst-card-body" style="text-align:center;padding:2.5rem 1rem;">
            <h2 style="color:#fff;font-size:1.6rem;margin-bottom:.5rem;"><?php esc_html_e( 'Search the Library Catalogue', 'spst-library' ); ?></h2>
            <p style="color:rgba(255,255,255,.7);margin-bottom:1.5rem;"><?php esc_html_e( 'Find books, journals, and e-resources instantly', 'spst-library' ); ?></p>
            <div style="max-width:560px;margin:0 auto;display:flex;gap:.75rem;">
                <input type="text" id="guestBookSearch" class="spst-input" style="flex:1;font-size:1rem;padding:.75rem 1rem;"
                    placeholder="<?php esc_attr_e( 'Title, author, ISBN, accession no...', 'spst-library' ); ?>">
                <button class="spst-btn spst-btn-primary" id="guestSearchBtn" style="padding:.75rem 1.5rem;">
                    <span class="dashicons dashicons-search"></span>
                </button>
            </div>
            <div id="guestSearchResults" style="margin-top:1rem;text-align:left;display:none;">
                <div class="spst-card" style="background:#fff;color:#1e293b;border-radius:12px;">
                    <div class="spst-card-body" id="guestSearchBody"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Category Filter -->
    <div style="display:flex;gap:.75rem;flex-wrap:wrap;margin-bottom:1.5rem;">
        <button class="spst-btn spst-btn-primary spst-cat-filter active" data-category="all"><?php esc_html_e( 'All', 'spst-library' ); ?></button>
        <?php foreach ( $categories as $cat ) : ?>
        <button class="spst-btn spst-btn-outline spst-cat-filter" data-category="<?php echo esc_attr( $cat->id ); ?>">
            <?php echo esc_html( $cat->name ); ?>
        </button>
        <?php endforeach; ?>
    </div>

    <!-- Book Grid -->
    <div class="spst-books-browse-grid" id="guestBookGrid">
        <?php foreach ( $featured as $book ) : ?>
        <div class="spst-book-browse-card" data-category="<?php echo esc_attr( $book->category_id ?? '' ); ?>">
            <?php if ( $book->cover_image ) : ?>
            <img src="<?php echo esc_url( wp_get_attachment_url( $book->cover_image ) ); ?>" alt="<?php echo esc_attr( $book->title ); ?>">
            <?php else : ?>
            <div class="book-cover-placeholder"><span class="dashicons dashicons-book" style="font-size:2.5rem;color:#6366f1;"></span></div>
            <?php endif; ?>
            <div class="book-meta">
                <div class="book-title"><?php echo esc_html( $book->title ); ?></div>
                <div class="book-author" style="color:#64748b;font-size:.82rem;margin-bottom:.5rem;"><?php echo esc_html( $book->author_name ?? '—' ); ?></div>
                <?php if ( $book->isbn ) : ?>
                <div style="font-size:.78rem;color:#94a3b8;">ISBN: <?php echo esc_html( $book->isbn ); ?></div>
                <?php endif; ?>
                <span class="spst-badge <?php echo $book->available_copies > 0 ? 'badge-success' : 'badge-secondary'; ?>" style="margin-top:.5rem;">
                    <?php echo $book->available_copies > 0
                        ? esc_html( sprintf( __( '%d Available', 'spst-library' ), $book->available_copies ) )
                        : esc_html__( 'Checked Out', 'spst-library' ); ?>
                </span>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Sign-up CTA -->
    <div class="spst-card" style="margin-top:2rem;text-align:center;padding:2rem;">
        <h3><?php esc_html_e( 'Want to borrow books?', 'spst-library' ); ?></h3>
        <p style="color:#64748b;margin:.5rem 0 1.5rem;"><?php esc_html_e( 'Register as a community member to borrow books, access digital resources, and book reading rooms.', 'spst-library' ); ?></p>
        <a href="<?php echo esc_url( wp_registration_url() ); ?>" class="spst-btn spst-btn-primary" style="padding:.75rem 2rem;font-size:1rem;">
            <?php esc_html_e( 'Register Now', 'spst-library' ); ?>
        </a>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    // Category filter
    document.querySelectorAll('.spst-cat-filter').forEach(function (btn) {
        btn.addEventListener('click', function () {
            document.querySelectorAll('.spst-cat-filter').forEach(b => b.classList.remove('active', 'spst-btn-primary') || b.classList.add('spst-btn-outline'));
            this.classList.add('active', 'spst-btn-primary');
            this.classList.remove('spst-btn-outline');
            const cat = this.dataset.category;
            document.querySelectorAll('.spst-book-browse-card').forEach(function (card) {
                card.style.display = (cat === 'all' || card.dataset.category === cat) ? '' : 'none';
            });
        });
    });

    // Live search
    const searchInput = document.getElementById('guestBookSearch');
    const searchBtn   = document.getElementById('guestSearchBtn');
    const resultsBox  = document.getElementById('guestSearchResults');
    const resultsBody = document.getElementById('guestSearchBody');

    function doSearch() {
        const q = searchInput.value.trim();
        if ( q.length < 2 ) { resultsBox.style.display = 'none'; return; }
        jQuery.post(window.SPST_Library ? SPST_Library.ajax_url : '/wp-admin/admin-ajax.php', {
            action: 'spst_search_books',
            nonce: '<?php echo esc_js( wp_create_nonce( "spst_ajax_nonce" ) ); ?>',
            query: q
        }, function (res) {
            if (res.success && res.data.length) {
                resultsBody.innerHTML = res.data.map(b =>
                    '<div style="padding:.5rem 0;border-bottom:1px solid #e2e8f0;">' +
                    '<strong>' + b.title + '</strong> &mdash; ' + (b.author_name || '') +
                    ' <span style="float:right;color:' + (b.available_copies > 0 ? '#16a34a' : '#dc2626') + ';">' +
                    (b.available_copies > 0 ? b.available_copies + ' available' : 'Unavailable') + '</span></div>'
                ).join('');
                resultsBox.style.display = 'block';
            } else {
                resultsBody.innerHTML = '<p style="color:#64748b;"><?php esc_html_e( "No books found.", "spst-library" ); ?></p>';
                resultsBox.style.display = 'block';
            }
        });
    }
    searchBtn.addEventListener('click', doSearch);
    searchInput.addEventListener('keypress', function (e) { if (e.key === 'Enter') doSearch(); });
});
</script>

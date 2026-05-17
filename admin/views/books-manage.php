<?php
/**
 * Books Management Page — add, edit, search, delete books.
 *
 * @package SPST_Library
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
if ( ! current_user_can( 'spst_manage_books' ) && ! current_user_can( 'manage_options' ) ) {
    wp_die( esc_html__( 'Access denied.', 'spst-library' ) );
}

$db_books   = new SPST_DB_Books();
$books_data = $db_books->get_books( [ 'per_page' => 200 ] );
$books      = $books_data['items'];
$categories = $db_books->get_categories();
$shelves    = $db_books->get_shelves();

$page_title    = __( 'Books Management', 'spst-library' );
$page_icon     = 'dashicons-book';
$page_subtitle = __( 'Add, edit, search and manage the book catalogue', 'spst-library' );
$header_actions = '<button class="spst-btn spst-btn-primary" id="openAddBookModal"><span class="dashicons dashicons-plus-alt2"></span> ' . esc_html__( 'Add Book', 'spst-library' ) . '</button>';
require SPST_LIB_PATH . 'admin/views/partials/header.php';
?>
<div class="spst-dashboard">

    <!-- Search & Filters -->
    <div class="spst-card" style="margin-bottom:1.5rem;">
        <div class="spst-card-body">
            <div style="display:flex;gap:1rem;flex-wrap:wrap;align-items:flex-end;">
                <div class="spst-form-group" style="flex:1;min-width:200px;margin:0;">
                    <label><?php esc_html_e( 'Search', 'spst-library' ); ?></label>
                    <input type="text" id="bookSearchInput" class="spst-input" placeholder="<?php esc_attr_e( 'Title, ISBN, author, accession...', 'spst-library' ); ?>">
                </div>
                <div class="spst-form-group" style="margin:0;">
                    <label><?php esc_html_e( 'Category', 'spst-library' ); ?></label>
                    <select id="bookCategoryFilter" class="spst-input">
                        <option value=""><?php esc_html_e( 'All Categories', 'spst-library' ); ?></option>
                        <?php foreach ( $categories as $cat ) : ?>
                        <option value="<?php echo esc_attr( $cat->id ); ?>"><?php echo esc_html( $cat->name ); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="spst-form-group" style="margin:0;">
                    <label><?php esc_html_e( 'Status', 'spst-library' ); ?></label>
                    <select id="bookStatusFilter" class="spst-input">
                        <option value=""><?php esc_html_e( 'All', 'spst-library' ); ?></option>
                        <option value="available"><?php esc_html_e( 'Available', 'spst-library' ); ?></option>
                        <option value="issued"><?php esc_html_e( 'Issued', 'spst-library' ); ?></option>
                        <option value="reserved"><?php esc_html_e( 'Reserved', 'spst-library' ); ?></option>
                    </select>
                </div>
                <button class="spst-btn spst-btn-outline" id="exportBooksBtn">
                    <span class="dashicons dashicons-download"></span> <?php esc_html_e( 'Export CSV', 'spst-library' ); ?>
                </button>
            </div>
        </div>
    </div>

    <!-- Books Table -->
    <div class="spst-card">
        <div class="spst-card-body">
            <table class="spst-table spst-datatable" id="booksTable">
                <thead><tr>
                    <th><?php esc_html_e( 'Cover', 'spst-library' ); ?></th>
                    <th><?php esc_html_e( 'Title', 'spst-library' ); ?></th>
                    <th><?php esc_html_e( 'Author', 'spst-library' ); ?></th>
                    <th><?php esc_html_e( 'ISBN', 'spst-library' ); ?></th>
                    <th><?php esc_html_e( 'Category', 'spst-library' ); ?></th>
                    <th><?php esc_html_e( 'Total', 'spst-library' ); ?></th>
                    <th><?php esc_html_e( 'Available', 'spst-library' ); ?></th>
                    <th><?php esc_html_e( 'Status', 'spst-library' ); ?></th>
                    <th><?php esc_html_e( 'Actions', 'spst-library' ); ?></th>
                </tr></thead>
                <tbody>
                <?php foreach ( $books as $book ) : ?>
                <tr>
                    <td>
                        <?php if ( $book->cover_image ) : ?>
                        <img src="<?php echo esc_url( wp_get_attachment_url( $book->cover_image ) ); ?>" style="width:40px;height:56px;object-fit:cover;border-radius:4px;" alt="">
                        <?php else : ?>
                        <div style="width:40px;height:56px;background:#e2e8f0;border-radius:4px;display:flex;align-items:center;justify-content:center;"><span class="dashicons dashicons-book" style="color:#94a3b8;"></span></div>
                        <?php endif; ?>
                    </td>
                    <td><strong><?php echo esc_html( $book->title ); ?></strong>
                        <?php if ( $book->edition ) : ?><br><small style="color:#64748b;"><?php echo esc_html( $book->edition ); ?></small><?php endif; ?>
                    </td>
                    <td><?php echo esc_html( $book->author_name ?? '—' ); ?></td>
                    <td><code><?php echo esc_html( $book->isbn ?: '—' ); ?></code></td>
                    <td><?php echo esc_html( $book->category_name ?? '—' ); ?></td>
                    <td><?php echo esc_html( $book->total_copies ); ?></td>
                    <td>
                        <span class="spst-badge <?php echo $book->available_copies > 0 ? 'badge-success' : 'badge-danger'; ?>">
                            <?php echo esc_html( $book->available_copies ); ?>
                        </span>
                    </td>
                    <td><span class="spst-badge badge-<?php echo esc_attr( $book->status === 'active' ? 'info' : 'secondary' ); ?>"><?php echo esc_html( ucfirst( $book->status ) ); ?></span></td>
                    <td style="white-space:nowrap;">
                        <button class="spst-btn spst-btn-sm spst-btn-outline js-edit-book" data-id="<?php echo esc_attr( $book->id ); ?>"><span class="dashicons dashicons-edit"></span></button>
                        <button class="spst-btn spst-btn-sm spst-btn-info js-qr-book" data-id="<?php echo esc_attr( $book->id ); ?>" title="<?php esc_attr_e( 'QR Code', 'spst-library' ); ?>"><span class="dashicons dashicons-editor-code"></span></button>
                        <button class="spst-btn spst-btn-sm spst-btn-danger js-delete-book" data-id="<?php echo esc_attr( $book->id ); ?>"><span class="dashicons dashicons-trash"></span></button>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add / Edit Book Modal -->
<div class="spst-modal" id="bookModal" style="display:none;">
    <div class="spst-modal-overlay"></div>
    <div class="spst-modal-dialog">
        <div class="spst-modal-header">
            <h3 id="bookModalTitle"><?php esc_html_e( 'Add New Book', 'spst-library' ); ?></h3>
            <button class="spst-modal-close">&times;</button>
        </div>
        <div class="spst-modal-body">
            <form id="bookForm" method="post" class="spst-form-grid">
                <?php wp_nonce_field( 'spst_ajax_nonce', 'spst_nonce' ); ?>
                <input type="hidden" name="action" value="spst_save_book">
                <input type="hidden" name="book_id" id="bookId" value="">
                <div class="spst-form-group">
                    <label><?php esc_html_e( 'Title *', 'spst-library' ); ?></label>
                    <input type="text" name="title" id="bookTitle" class="spst-input" required>
                </div>
                <div class="spst-form-group">
                    <label><?php esc_html_e( 'Author', 'spst-library' ); ?></label>
                    <input type="text" name="author_name" id="bookAuthor" class="spst-input">
                </div>
                <div class="spst-form-group">
                    <label><?php esc_html_e( 'ISBN', 'spst-library' ); ?></label>
                    <input type="text" name="isbn" id="bookISBN" class="spst-input">
                </div>
                <div class="spst-form-group">
                    <label><?php esc_html_e( 'Accession No.', 'spst-library' ); ?></label>
                    <input type="text" name="accession_no" id="bookAccession" class="spst-input">
                </div>
                <div class="spst-form-group">
                    <label><?php esc_html_e( 'Category', 'spst-library' ); ?></label>
                    <select name="category_id" id="bookCategory" class="spst-input">
                        <option value=""><?php esc_html_e( 'Select...', 'spst-library' ); ?></option>
                        <?php foreach ( $categories as $cat ) : ?>
                        <option value="<?php echo esc_attr( $cat->id ); ?>"><?php echo esc_html( $cat->name ); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="spst-form-group">
                    <label><?php esc_html_e( 'Shelf Location', 'spst-library' ); ?></label>
                    <select name="shelf_id" id="bookShelf" class="spst-input">
                        <option value=""><?php esc_html_e( 'Select...', 'spst-library' ); ?></option>
                        <?php foreach ( $shelves as $shelf ) : ?>
                        <option value="<?php echo esc_attr( $shelf->id ); ?>"><?php echo esc_html( "Rack {$shelf->rack_no} - Shelf {$shelf->shelf_no}" ); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="spst-form-group">
                    <label><?php esc_html_e( 'Publisher', 'spst-library' ); ?></label>
                    <input type="text" name="publisher" id="bookPublisher" class="spst-input">
                </div>
                <div class="spst-form-group">
                    <label><?php esc_html_e( 'Publication Year', 'spst-library' ); ?></label>
                    <input type="number" name="publication_year" id="bookYear" class="spst-input" min="1900" max="<?php echo esc_attr( date( 'Y' ) ); ?>">
                </div>
                <div class="spst-form-group">
                    <label><?php esc_html_e( 'Edition', 'spst-library' ); ?></label>
                    <input type="text" name="edition" id="bookEdition" class="spst-input">
                </div>
                <div class="spst-form-group">
                    <label><?php esc_html_e( 'Total Copies', 'spst-library' ); ?></label>
                    <input type="number" name="total_copies" id="bookCopies" class="spst-input" min="1" value="1">
                </div>
                <div class="spst-form-group">
                    <label><?php esc_html_e( 'Price (₹)', 'spst-library' ); ?></label>
                    <input type="number" name="price" id="bookPrice" class="spst-input" min="0" step="0.01">
                </div>
                <div class="spst-form-group">
                    <label><?php esc_html_e( 'Language', 'spst-library' ); ?></label>
                    <input type="text" name="language" id="bookLang" class="spst-input" value="English">
                </div>
                <div class="spst-form-group" style="grid-column:1/-1;">
                    <label><?php esc_html_e( 'Description', 'spst-library' ); ?></label>
                    <textarea name="description" id="bookDesc" class="spst-input" rows="3"></textarea>
                </div>
                <div style="grid-column:1/-1;display:flex;gap:1rem;justify-content:flex-end;">
                    <button type="button" class="spst-btn spst-btn-outline spst-modal-close"><?php esc_html_e( 'Cancel', 'spst-library' ); ?></button>
                    <button type="submit" class="spst-btn spst-btn-primary"><?php esc_html_e( 'Save Book', 'spst-library' ); ?></button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    document.getElementById('openAddBookModal').addEventListener('click', function () {
        document.getElementById('bookId').value = '';
        document.getElementById('bookForm').reset();
        document.getElementById('bookModalTitle').textContent = '<?php esc_html_e( "Add New Book", "spst-library" ); ?>';
        document.getElementById('bookModal').style.display = 'flex';
    });
    document.querySelectorAll('.spst-modal-close, .spst-modal-overlay').forEach(function (el) {
        el.addEventListener('click', function () {
            document.getElementById('bookModal').style.display = 'none';
        });
    });
});
</script>

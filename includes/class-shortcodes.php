<?php
/**
 * Frontend Shortcodes for SPST Smart Library.
 *
 * Usage:
 *  [spst_book_search]
 *  [spst_my_books]
 *  [spst_my_fines]
 *  [spst_digital_library]
 *  [spst_book_catalogue limit="12" category=""]
 *  [spst_membership_card]
 *  [spst_room_booking]
 *  [spst_membership_register]
 *
 * @package SPST_Library
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

class SPST_Library_Shortcodes {

    public function __construct() {
        add_shortcode( 'spst_book_search',         [ $this, 'book_search' ] );
        add_shortcode( 'spst_my_books',            [ $this, 'my_books' ] );
        add_shortcode( 'spst_my_fines',            [ $this, 'my_fines' ] );
        add_shortcode( 'spst_digital_library',     [ $this, 'digital_library' ] );
        add_shortcode( 'spst_book_catalogue',      [ $this, 'book_catalogue' ] );
        add_shortcode( 'spst_membership_card',     [ $this, 'membership_card' ] );
        add_shortcode( 'spst_room_booking',        [ $this, 'room_booking' ] );
        add_shortcode( 'spst_membership_register', [ $this, 'membership_register' ] );

        add_action( 'wp_enqueue_scripts', [ $this, 'enqueue_frontend_assets' ] );
    }

    /** Enqueue public CSS + JS only when a shortcode page is loaded. */
    public function enqueue_frontend_assets(): void {
        if ( ! $this->page_has_shortcode() ) {
            return;
        }
        wp_enqueue_style(
            'spst-public',
            SPST_LIB_URL . 'assets/css/spst-public.css',
            [],
            SPST_LIB_VERSION
        );
        wp_enqueue_script(
            'spst-public',
            SPST_LIB_URL . 'assets/js/spst-public.js',
            [ 'jquery' ],
            SPST_LIB_VERSION,
            true
        );
        wp_localize_script( 'spst-public', 'SPST_Public', [
            'ajax_url' => admin_url( 'admin-ajax.php' ),
            'nonce'    => wp_create_nonce( 'spst_ajax_nonce' ),
            'login_url'=> wp_login_url( get_permalink() ),
            'i18n'     => [
                'loading'  => __( 'Loading…', 'spst-library' ),
                'no_books' => __( 'No books found.', 'spst-library' ),
                'error'    => __( 'Something went wrong. Please try again.', 'spst-library' ),
            ],
        ] );
    }

    /** Check if current post contains any of our shortcodes. */
    private function page_has_shortcode(): bool {
        global $post;
        if ( ! $post ) return false;
        $codes = [ 'spst_book_search','spst_my_books','spst_my_fines','spst_digital_library',
                   'spst_book_catalogue','spst_membership_card','spst_room_booking','spst_membership_register' ];
        foreach ( $codes as $code ) {
            if ( has_shortcode( $post->post_content, $code ) ) return true;
        }
        return false;
    }

    // ─── [spst_book_search] ───────────────────────────────────────────────

    public function book_search( $atts ): string {
        $atts = shortcode_atts( [ 'placeholder' => __( 'Search books by title, author, ISBN…', 'spst-library' ) ], $atts );
        ob_start();
        ?>
        <div class="spst-public spst-search-widget">
            <div class="spst-search-bar">
                <input type="text" id="spstPublicSearch" class="spst-public-input"
                    placeholder="<?php echo esc_attr( $atts['placeholder'] ); ?>" autocomplete="off">
                <button class="spst-public-btn" id="spstPublicSearchBtn">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                    <?php esc_html_e( 'Search', 'spst-library' ); ?>
                </button>
            </div>
            <div id="spstPublicSearchResults" class="spst-search-results" style="display:none;"></div>
        </div>
        <?php
        return ob_get_clean();
    }

    // ─── [spst_my_books] ──────────────────────────────────────────────────

    public function my_books( $atts ): string {
        if ( ! is_user_logged_in() ) {
            return $this->login_notice();
        }
        $db_issues = new SPST_DB_Issues();
        $issues    = $db_issues->get_user_issues( get_current_user_id(), [ 'status' => 'issued' ] );
        ob_start();
        ?>
        <div class="spst-public spst-my-books">
            <h3 class="spst-public-title"><?php esc_html_e( 'My Issued Books', 'spst-library' ); ?></h3>
            <?php if ( empty( $issues ) ) : ?>
                <p class="spst-public-empty"><?php esc_html_e( 'You have no books currently issued.', 'spst-library' ); ?></p>
            <?php else : ?>
            <div class="spst-public-table-wrap">
                <table class="spst-public-table">
                    <thead><tr>
                        <th><?php esc_html_e( 'Book Title', 'spst-library' ); ?></th>
                        <th><?php esc_html_e( 'Issue Date', 'spst-library' ); ?></th>
                        <th><?php esc_html_e( 'Due Date', 'spst-library' ); ?></th>
                        <th><?php esc_html_e( 'Status', 'spst-library' ); ?></th>
                    </tr></thead>
                    <tbody>
                    <?php foreach ( $issues as $issue ) :
                        $overdue = strtotime( $issue->due_date ) < time();
                    ?>
                    <tr>
                        <td><strong><?php echo esc_html( $issue->title ?? '—' ); ?></strong></td>
                        <td><?php echo esc_html( SPST_Library_Helpers::format_date( $issue->issue_date ) ); ?></td>
                        <td><?php echo esc_html( SPST_Library_Helpers::format_date( $issue->due_date ) ); ?></td>
                        <td><span class="spst-pub-badge <?php echo $overdue ? 'badge-danger' : 'badge-success'; ?>">
                            <?php echo $overdue ? esc_html__( 'Overdue', 'spst-library' ) : esc_html__( 'On Time', 'spst-library' ); ?>
                        </span></td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>
        <?php
        return ob_get_clean();
    }

    // ─── [spst_my_fines] ──────────────────────────────────────────────────

    public function my_fines( $atts ): string {
        if ( ! is_user_logged_in() ) {
            return $this->login_notice();
        }
        $db_fines = new SPST_DB_Fines();
        $fines    = $db_fines->get_user_fines( get_current_user_id() );
        $total    = max( 0, array_sum( array_column( $fines, 'amount' ) ) - array_sum( array_column( $fines, 'paid_amount' ) ) );
        ob_start();
        ?>
        <div class="spst-public spst-my-fines">
            <h3 class="spst-public-title"><?php esc_html_e( 'My Fines', 'spst-library' ); ?></h3>
            <?php if ( $total > 0 ) : ?>
            <div class="spst-pub-alert spst-pub-alert-warning">
                <?php echo esc_html( sprintf( __( 'Outstanding fine: %s. Please pay at the library counter.', 'spst-library' ), SPST_Library_Helpers::format_currency( $total ) ) ); ?>
            </div>
            <?php endif; ?>
            <?php if ( empty( $fines ) ) : ?>
                <p class="spst-public-empty"><?php esc_html_e( 'No fines on your account. 🎉', 'spst-library' ); ?></p>
            <?php else : ?>
            <div class="spst-public-table-wrap">
                <table class="spst-public-table">
                    <thead><tr>
                        <th><?php esc_html_e( 'Book', 'spst-library' ); ?></th>
                        <th><?php esc_html_e( 'Fine', 'spst-library' ); ?></th>
                        <th><?php esc_html_e( 'Paid', 'spst-library' ); ?></th>
                        <th><?php esc_html_e( 'Balance', 'spst-library' ); ?></th>
                        <th><?php esc_html_e( 'Status', 'spst-library' ); ?></th>
                    </tr></thead>
                    <tbody>
                    <?php foreach ( $fines as $fine ) : ?>
                    <tr>
                        <td><?php echo esc_html( $fine->book_title ?? '—' ); ?></td>
                        <td><?php echo esc_html( SPST_Library_Helpers::format_currency( $fine->amount ) ); ?></td>
                        <td><?php echo esc_html( SPST_Library_Helpers::format_currency( $fine->paid_amount ) ); ?></td>
                        <td><strong><?php echo esc_html( SPST_Library_Helpers::format_currency( $fine->balance ) ); ?></strong></td>
                        <td><span class="spst-pub-badge <?php echo ( $fine->balance <= 0 ) ? 'badge-success' : 'badge-danger'; ?>">
                            <?php echo ( $fine->balance <= 0 ) ? esc_html__( 'Paid', 'spst-library' ) : esc_html__( 'Pending', 'spst-library' ); ?>
                        </span></td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>
        <?php
        return ob_get_clean();
    }

    // ─── [spst_digital_library] ───────────────────────────────────────────

    public function digital_library( $atts ): string {
        $atts      = shortcode_atts( [ 'limit' => 20 ], $atts );
        $db        = new SPST_DB_Digital();
        $resources = $db->get_resources( [ 'status' => 'active', 'limit' => absint( $atts['limit'] ) ] );
        ob_start();
        ?>
        <div class="spst-public spst-digital-lib">
            <h3 class="spst-public-title"><?php esc_html_e( 'Digital Library', 'spst-library' ); ?></h3>
            <div class="spst-pub-resource-list">
            <?php foreach ( $resources as $res ) : ?>
                <div class="spst-pub-resource-item">
                    <div class="spst-pub-res-icon">📄</div>
                    <div class="spst-pub-res-body">
                        <strong><?php echo esc_html( $res->title ); ?></strong>
                        <small><?php echo esc_html( ucfirst( $res->resource_type ) ); ?></small>
                    </div>
                    <a href="<?php echo esc_url( $res->file_url ); ?>" target="_blank" rel="noopener" class="spst-pub-link">
                        <?php esc_html_e( 'Open →', 'spst-library' ); ?>
                    </a>
                </div>
            <?php endforeach; ?>
            <?php if ( empty( $resources ) ) : ?>
                <p class="spst-public-empty"><?php esc_html_e( 'No digital resources available.', 'spst-library' ); ?></p>
            <?php endif; ?>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }

    // ─── [spst_book_catalogue] ────────────────────────────────────────────

    public function book_catalogue( $atts ): string {
        $atts = shortcode_atts( [ 'limit' => 12, 'category' => '' ], $atts );
        $db   = new SPST_DB_Books();
        $args = [ 'limit' => absint( $atts['limit'] ), 'status' => 'active' ];
        if ( $atts['category'] ) $args['category_id'] = absint( $atts['category'] );
        $books      = $db->get_all_books( $args );
        $categories = $db->get_categories();
        ob_start();
        ?>
        <div class="spst-public spst-catalogue">
            <div class="spst-pub-filter-bar">
                <input type="text" id="spstCatalogueSearch" class="spst-public-input" placeholder="<?php esc_attr_e( 'Search catalogue…', 'spst-library' ); ?>" style="max-width:300px;">
                <select id="spstCatFilter" class="spst-public-input" style="max-width:200px;">
                    <option value=""><?php esc_html_e( 'All Categories', 'spst-library' ); ?></option>
                    <?php foreach ( $categories as $cat ) : ?>
                    <option value="<?php echo esc_attr( $cat->id ); ?>"><?php echo esc_html( $cat->name ); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="spst-pub-book-grid" id="spstCatalogueGrid">
            <?php foreach ( $books as $book ) : ?>
                <div class="spst-pub-book-card" data-category="<?php echo esc_attr( $book->category_id ?? '' ); ?>"
                     data-title="<?php echo esc_attr( strtolower( $book->title ) ); ?>">
                    <?php if ( $book->cover_image ) : ?>
                    <img src="<?php echo esc_url( wp_get_attachment_url( $book->cover_image ) ); ?>" alt="<?php echo esc_attr( $book->title ); ?>">
                    <?php else : ?>
                    <div class="spst-pub-book-cover-ph">📚</div>
                    <?php endif; ?>
                    <div class="spst-pub-book-info">
                        <div class="spst-pub-book-title"><?php echo esc_html( $book->title ); ?></div>
                        <div class="spst-pub-book-author"><?php echo esc_html( $book->author_name ?? '' ); ?></div>
                        <span class="spst-pub-badge <?php echo $book->available_copies > 0 ? 'badge-success' : 'badge-secondary'; ?>">
                            <?php echo $book->available_copies > 0
                                ? esc_html( $book->available_copies . ' ' . __( 'Available', 'spst-library' ) )
                                : esc_html__( 'Checked Out', 'spst-library' ); ?>
                        </span>
                    </div>
                </div>
            <?php endforeach; ?>
            </div>
        </div>
        <script>
        (function(){
            var si = document.getElementById('spstCatalogueSearch');
            var sf = document.getElementById('spstCatFilter');
            function filter(){
                var q = si ? si.value.toLowerCase() : '';
                var c = sf ? sf.value : '';
                document.querySelectorAll('#spstCatalogueGrid .spst-pub-book-card').forEach(function(el){
                    var matchQ = !q || el.dataset.title.includes(q);
                    var matchC = !c || el.dataset.category === c;
                    el.style.display = (matchQ && matchC) ? '' : 'none';
                });
            }
            if(si) si.addEventListener('input', filter);
            if(sf) sf.addEventListener('change', filter);
        })();
        </script>
        <?php
        return ob_get_clean();
    }

    // ─── [spst_membership_card] ───────────────────────────────────────────

    public function membership_card( $atts ): string {
        if ( ! is_user_logged_in() ) {
            return $this->login_notice();
        }
        $db         = new SPST_DB_Members();
        $membership = $db->get_user_membership( get_current_user_id() );
        $user       = wp_get_current_user();
        ob_start();
        ?>
        <div class="spst-public">
        <?php if ( ! $membership ) : ?>
            <div class="spst-pub-alert spst-pub-alert-info">
                <?php esc_html_e( 'You do not have an active library membership. Please contact the library.', 'spst-library' ); ?>
            </div>
        <?php else :
            $days_left = $membership->expiry_date ? (int) ceil( ( strtotime( $membership->expiry_date ) - time() ) / DAY_IN_SECONDS ) : 0;
        ?>
            <div class="spst-pub-id-card">
                <div class="spst-pub-id-header">
                    <strong>SPST Smart Library</strong>
                    <span>Member Card</span>
                </div>
                <div class="spst-pub-id-body">
                    <div class="spst-pub-id-avatar"><?php echo esc_html( strtoupper( substr( $user->display_name, 0, 1 ) ) ); ?></div>
                    <div class="spst-pub-id-info">
                        <div class="spst-pub-id-name"><?php echo esc_html( $user->display_name ); ?></div>
                        <div class="spst-pub-id-meta"><?php esc_html_e( 'Membership No:', 'spst-library' ); ?> <strong><?php echo esc_html( $membership->membership_no ?? '—' ); ?></strong></div>
                        <div class="spst-pub-id-meta"><?php esc_html_e( 'Plan:', 'spst-library' ); ?> <?php echo esc_html( $membership->plan_name ?? '—' ); ?></div>
                        <div class="spst-pub-id-meta"><?php esc_html_e( 'Valid Till:', 'spst-library' ); ?> <?php echo esc_html( SPST_Library_Helpers::format_date( $membership->expiry_date ) ); ?>
                            <?php if ( $days_left > 0 ) : ?>
                            <span class="spst-pub-badge <?php echo $days_left <= 30 ? 'badge-warning' : 'badge-success'; ?>"><?php echo esc_html( $days_left ); ?> days</span>
                            <?php else : ?>
                            <span class="spst-pub-badge badge-danger"><?php esc_html_e( 'Expired', 'spst-library' ); ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
        </div>
        <?php
        return ob_get_clean();
    }

    // ─── [spst_room_booking] ─────────────────────────────────────────────

    public function room_booking( $atts ): string {
        if ( ! is_user_logged_in() ) {
            return $this->login_notice();
        }
        $db    = new SPST_DB_Bookings();
        $rooms = $db->get_rooms();
        ob_start();
        ?>
        <div class="spst-public spst-room-booking">
            <h3 class="spst-public-title"><?php esc_html_e( 'Book a Reading Room', 'spst-library' ); ?></h3>
            <div id="spstRoomBookingMsg"></div>
            <form id="spstRoomBookingForm" class="spst-pub-form">
                <input type="hidden" name="action" value="spst_book_room">
                <input type="hidden" name="nonce" value="<?php echo esc_attr( wp_create_nonce( 'spst_ajax_nonce' ) ); ?>">
                <div class="spst-pub-form-group">
                    <label><?php esc_html_e( 'Select Room *', 'spst-library' ); ?></label>
                    <select name="room_id" class="spst-public-input" required>
                        <option value=""><?php esc_html_e( 'Choose a room…', 'spst-library' ); ?></option>
                        <?php foreach ( $rooms as $room ) : ?>
                        <option value="<?php echo esc_attr( $room->id ); ?>"><?php echo esc_html( $room->name ); ?> (<?php echo esc_html( $room->capacity ); ?> seats)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="spst-pub-form-group">
                    <label><?php esc_html_e( 'Date *', 'spst-library' ); ?></label>
                    <input type="date" name="booking_date" class="spst-public-input" min="<?php echo esc_attr( date( 'Y-m-d' ) ); ?>" required>
                </div>
                <div class="spst-pub-form-row">
                    <div class="spst-pub-form-group">
                        <label><?php esc_html_e( 'Start Time *', 'spst-library' ); ?></label>
                        <input type="time" name="start_time" class="spst-public-input" required>
                    </div>
                    <div class="spst-pub-form-group">
                        <label><?php esc_html_e( 'End Time *', 'spst-library' ); ?></label>
                        <input type="time" name="end_time" class="spst-public-input" required>
                    </div>
                </div>
                <div class="spst-pub-form-group">
                    <label><?php esc_html_e( 'Purpose', 'spst-library' ); ?></label>
                    <input type="text" name="purpose" class="spst-public-input" placeholder="<?php esc_attr_e( 'Study, group project…', 'spst-library' ); ?>">
                </div>
                <button type="submit" class="spst-public-btn"><?php esc_html_e( 'Book Room', 'spst-library' ); ?></button>
            </form>
        </div>
        <?php
        return ob_get_clean();
    }

    // ─── [spst_membership_register] ──────────────────────────────────────

    public function membership_register( $atts ): string {
        if ( ! is_user_logged_in() ) {
            return $this->login_notice();
        }
        $db   = new SPST_DB_Members();
        $existing = $db->get_user_membership( get_current_user_id() );
        if ( $existing && $existing->status === 'active' ) {
            return '<div class="spst-public"><div class="spst-pub-alert spst-pub-alert-success">' .
                esc_html__( 'You already have an active membership. No action needed.', 'spst-library' ) .
                '</div></div>';
        }
        $plans = $db->get_plans();
        ob_start();
        ?>
        <div class="spst-public spst-membership-register">
            <h3 class="spst-public-title"><?php esc_html_e( 'Apply for Library Membership', 'spst-library' ); ?></h3>
            <div id="spstRegisterMsg"></div>
            <div class="spst-pub-plans-grid">
            <?php foreach ( $plans as $plan ) : ?>
                <div class="spst-pub-plan-card">
                    <div class="spst-pub-plan-name"><?php echo esc_html( $plan->name ); ?></div>
                    <div class="spst-pub-plan-fee"><?php echo esc_html( SPST_Library_Helpers::format_currency( $plan->fee ) ); ?></div>
                    <div class="spst-pub-plan-meta">
                        <?php echo esc_html( $plan->duration_days ); ?> <?php esc_html_e( 'days', 'spst-library' ); ?>
                        &bull; <?php echo esc_html( $plan->max_books ); ?> <?php esc_html_e( 'books', 'spst-library' ); ?>
                    </div>
                    <form class="spst-pub-plan-form" data-plan-id="<?php echo esc_attr( $plan->id ); ?>">
                        <input type="hidden" name="action" value="spst_apply_membership">
                        <input type="hidden" name="plan_id" value="<?php echo esc_attr( $plan->id ); ?>">
                        <input type="hidden" name="nonce" value="<?php echo esc_attr( wp_create_nonce( 'spst_ajax_nonce' ) ); ?>">
                        <button type="submit" class="spst-public-btn" style="width:100%;margin-top:1rem;"><?php esc_html_e( 'Apply Now', 'spst-library' ); ?></button>
                    </form>
                </div>
            <?php endforeach; ?>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }

    // ─── Helper ──────────────────────────────────────────────────────────

    private function login_notice(): string {
        return '<div class="spst-public"><div class="spst-pub-alert spst-pub-alert-info">' .
            sprintf(
                wp_kses( __( 'Please <a href="%s">log in</a> to access this feature.', 'spst-library' ), [ 'a' => [ 'href' => [] ] ] ),
                esc_url( wp_login_url( get_permalink() ) )
            ) .
            '</div></div>';
    }
}

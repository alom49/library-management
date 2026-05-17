<?php
/**
 * Digital Library Page — browse and manage e-resources.
 *
 * @package SPST_Library
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
if ( ! is_user_logged_in() ) { wp_die( 'Please log in.' ); }

$db_digital  = new SPST_DB_Digital();
$user_id     = get_current_user_id();
$can_manage  = current_user_can( 'spst_manage_digital' ) || current_user_can( 'manage_options' );

$args = [];
if ( ! $can_manage ) {
    $args['access_level'] = 'all';
}
$resources   = $db_digital->get_resources( array_merge( $args, [ 'status' => 'active' ] ) );

$types = [ 'ebook', 'journal', 'thesis', 'video', 'other' ];

$page_title    = __( 'Digital Library', 'spst-library' );
$page_icon     = 'dashicons-cloud';
$page_subtitle = __( 'Access e-books, journals, theses and video lectures', 'spst-library' );
if ( $can_manage ) {
    $header_actions = '<a href="' . esc_url( admin_url( 'admin.php?page=spst-digital-manager' ) ) . '" class="spst-btn spst-btn-primary"><span class="dashicons dashicons-plus-alt2"></span> ' . esc_html__( 'Add Resource', 'spst-library' ) . '</a>';
}
require SPST_LIB_PATH . 'admin/views/partials/header.php';
?>
<div class="spst-dashboard">

    <!-- Search + Type Filter -->
    <div class="spst-card" style="margin-bottom:1.5rem;">
        <div class="spst-card-body" style="display:flex;gap:1rem;flex-wrap:wrap;align-items:flex-end;">
            <div class="spst-form-group" style="flex:1;min-width:200px;margin:0;">
                <label><?php esc_html_e( 'Search Resources', 'spst-library' ); ?></label>
                <input type="text" id="digitalSearch" class="spst-input" placeholder="<?php esc_attr_e( 'Title, keyword, author...', 'spst-library' ); ?>">
            </div>
            <div class="spst-form-group" style="margin:0;">
                <label><?php esc_html_e( 'Type', 'spst-library' ); ?></label>
                <select id="digitalTypeFilter" class="spst-input">
                    <option value=""><?php esc_html_e( 'All Types', 'spst-library' ); ?></option>
                    <?php foreach ( $types as $t ) : ?>
                    <option value="<?php echo esc_attr( $t ); ?>"><?php echo esc_html( ucfirst( $t ) ); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
    </div>

    <!-- Stats Row -->
    <?php
    $by_type = [];
    foreach ( $resources as $r ) {
        $by_type[ $r->resource_type ] = ( $by_type[ $r->resource_type ] ?? 0 ) + 1;
    }
    ?>
    <div style="display:flex;gap:.75rem;flex-wrap:wrap;margin-bottom:1.5rem;">
        <button class="spst-btn spst-btn-primary js-type-filter active" data-type="">
            <?php esc_html_e( 'All', 'spst-library' ); ?> <span class="spst-badge badge-light" style="margin-left:.3rem;"><?php echo count( $resources ); ?></span>
        </button>
        <?php foreach ( $types as $t ) : if ( empty( $by_type[ $t ] ) ) continue; ?>
        <button class="spst-btn spst-btn-outline js-type-filter" data-type="<?php echo esc_attr( $t ); ?>">
            <?php echo esc_html( ucfirst( $t ) ); ?> <span class="spst-badge badge-secondary" style="margin-left:.3rem;"><?php echo esc_html( $by_type[ $t ] ); ?></span>
        </button>
        <?php endforeach; ?>
    </div>

    <!-- Resource Cards Grid -->
    <div class="spst-resource-cards-grid" id="digitalResourceGrid">
        <?php foreach ( $resources as $res ) :
            $icon_map = [
                'ebook'   => 'dashicons-book-alt',
                'journal' => 'dashicons-media-text',
                'thesis'  => 'dashicons-portfolio',
                'video'   => 'dashicons-video-alt3',
                'other'   => 'dashicons-media-document',
            ];
            $icon = $icon_map[ $res->resource_type ] ?? 'dashicons-media-document';
            $color_map = [
                'ebook'   => '#6366f1',
                'journal' => '#0ea5e9',
                'thesis'  => '#8b5cf6',
                'video'   => '#ef4444',
                'other'   => '#64748b',
            ];
            $color = $color_map[ $res->resource_type ] ?? '#64748b';
        ?>
        <div class="spst-resource-item" data-type="<?php echo esc_attr( $res->resource_type ); ?>"
             data-title="<?php echo esc_attr( strtolower( $res->title ) ); ?>">
            <div class="resource-item-icon" style="background:<?php echo esc_attr( $color ); ?>20;color:<?php echo esc_attr( $color ); ?>;">
                <span class="dashicons <?php echo esc_attr( $icon ); ?>"></span>
            </div>
            <div class="resource-item-body">
                <div class="resource-item-title"><?php echo esc_html( $res->title ); ?></div>
                <div class="resource-item-meta">
                    <span class="spst-badge badge-info" style="font-size:.72rem;"><?php echo esc_html( ucfirst( $res->resource_type ) ); ?></span>
                    <?php if ( $res->description ) : ?>
                    <span style="color:#64748b;font-size:.82rem;margin-left:.5rem;"><?php echo esc_html( wp_trim_words( $res->description, 10 ) ); ?></span>
                    <?php endif; ?>
                </div>
                <div style="font-size:.78rem;color:#94a3b8;margin-top:.25rem;">
                    <?php esc_html_e( 'Downloads:', 'spst-library' ); ?> <?php echo esc_html( number_format( $res->download_count ) ); ?>
                </div>
            </div>
            <div class="resource-item-actions">
                <a href="<?php echo esc_url( $res->file_url ); ?>" target="_blank"
                   class="spst-btn spst-btn-sm spst-btn-primary js-digital-open"
                   data-id="<?php echo esc_attr( $res->id ); ?>">
                    <span class="dashicons dashicons-visibility"></span> <?php esc_html_e( 'Open', 'spst-library' ); ?>
                </a>
                <?php if ( $can_manage ) : ?>
                <button class="spst-btn spst-btn-sm spst-btn-danger js-delete-resource" data-id="<?php echo esc_attr( $res->id ); ?>">
                    <span class="dashicons dashicons-trash"></span>
                </button>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>

        <?php if ( empty( $resources ) ) : ?>
        <div style="grid-column:1/-1;text-align:center;padding:3rem;color:#64748b;">
            <span class="dashicons dashicons-cloud" style="font-size:3rem;height:auto;width:auto;"></span>
            <p><?php esc_html_e( 'No digital resources available yet.', 'spst-library' ); ?></p>
        </div>
        <?php endif; ?>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const grid = document.getElementById('digitalResourceGrid');
    const items = grid ? grid.querySelectorAll('.spst-resource-item') : [];

    function applyFilters() {
        const q    = (document.getElementById('digitalSearch').value || '').toLowerCase();
        const type = document.getElementById('digitalTypeFilter').value;
        items.forEach(function (el) {
            const matchType  = !type || el.dataset.type === type;
            const matchQuery = !q || el.dataset.title.includes(q);
            el.style.display = (matchType && matchQuery) ? '' : 'none';
        });
    }

    document.getElementById('digitalSearch').addEventListener('input', applyFilters);
    document.getElementById('digitalTypeFilter').addEventListener('change', applyFilters);

    document.querySelectorAll('.js-type-filter').forEach(function (btn) {
        btn.addEventListener('click', function () {
            document.querySelectorAll('.js-type-filter').forEach(b => {
                b.classList.remove('active', 'spst-btn-primary');
                b.classList.add('spst-btn-outline');
            });
            this.classList.add('active', 'spst-btn-primary');
            this.classList.remove('spst-btn-outline');
            document.getElementById('digitalTypeFilter').value = this.dataset.type;
            applyFilters();
        });
    });

    // Log download click via AJAX
    document.querySelectorAll('.js-digital-open').forEach(function (link) {
        link.addEventListener('click', function () {
            jQuery.post(window.SPST_Library ? SPST_Library.ajax_url : '/wp-admin/admin-ajax.php', {
                action: 'spst_log_digital_access',
                nonce: '<?php echo esc_js( wp_create_nonce( "spst_ajax_nonce" ) ); ?>',
                resource_id: this.dataset.id
            });
        });
    });
});
</script>

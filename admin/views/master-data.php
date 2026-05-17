<?php
/**
 * Master Data Page — manage Categories, Shelves, and Membership Plans.
 *
 * @package SPST_Library
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
if ( ! current_user_can( 'spst_manage_books' ) && ! current_user_can( 'manage_options' ) ) {
    wp_die( esc_html__( 'Access denied.', 'spst-library' ) );
}

$db_books   = new SPST_DB_Books();
$categories = $db_books->get_categories();
$shelves    = $db_books->get_shelves();

$db_members = new SPST_DB_Members();
$plans      = current_user_can( 'manage_options' ) ? $db_members->get_plans( false ) : [];

$page_title    = __( 'Master Data', 'spst-library' );
$page_icon     = 'dashicons-database';
$page_subtitle = __( 'Manage library categories, shelves, and membership plans', 'spst-library' );
require SPST_LIB_PATH . 'admin/views/partials/header.php';
?>
<div class="spst-dashboard">

    <!-- Tabs Navigation -->
    <ul class="nav nav-tabs" id="masterDataTabs" role="tablist" style="margin-bottom:1.5rem;">
        <li class="nav-item" role="presentation">
            <button class="nav-link active" id="categories-tab" data-bs-toggle="tab" data-bs-target="#categories" type="button" role="tab"><?php esc_html_e('Book Categories', 'spst-library'); ?></button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="shelves-tab" data-bs-toggle="tab" data-bs-target="#shelves" type="button" role="tab"><?php esc_html_e('Shelves', 'spst-library'); ?></button>
        </li>
        <?php if ( current_user_can( 'manage_options' ) ) : ?>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="plans-tab" data-bs-toggle="tab" data-bs-target="#plans" type="button" role="tab"><?php esc_html_e('Membership Plans', 'spst-library'); ?></button>
        </li>
        <?php endif; ?>
    </ul>

    <div class="tab-content" id="masterDataTabsContent">
        
        <!-- Categories Tab -->
        <div class="tab-pane fade show active" id="categories" role="tabpanel">
            <div class="spst-card">
                <div class="spst-card-header" style="display:flex;justify-content:space-between;align-items:center;">
                    <h3 style="margin:0;">Categories</h3>
                    <button class="spst-btn spst-btn-primary" onclick="openModal('categoryModal', 'categoryForm', 'Add Category')"><span class="dashicons dashicons-plus-alt2"></span> Add Category</button>
                </div>
                <div class="spst-card-body">
                    <table class="spst-table spst-datatable">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Slug</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ( $categories as $cat ) : ?>
                            <tr>
                                <td><?php echo esc_html( $cat->id ); ?></td>
                                <td><?php echo esc_html( $cat->name ); ?></td>
                                <td><code><?php echo esc_html( $cat->slug ); ?></code></td>
                                <td>
                                    <button class="spst-btn spst-btn-sm spst-btn-outline js-edit-cat" data-id="<?php echo esc_attr( $cat->id ); ?>" data-name="<?php echo esc_attr( $cat->name ); ?>"><span class="dashicons dashicons-edit"></span></button>
                                    <button class="spst-btn spst-btn-sm spst-btn-danger js-delete-cat" data-id="<?php echo esc_attr( $cat->id ); ?>"><span class="dashicons dashicons-trash"></span></button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Shelves Tab -->
        <div class="tab-pane fade" id="shelves" role="tabpanel">
            <div class="spst-card">
                <div class="spst-card-header" style="display:flex;justify-content:space-between;align-items:center;">
                    <h3 style="margin:0;">Shelves</h3>
                    <button class="spst-btn spst-btn-primary" onclick="openModal('shelfModal', 'shelfForm', 'Add Shelf')"><span class="dashicons dashicons-plus-alt2"></span> Add Shelf</button>
                </div>
                <div class="spst-card-body">
                    <table class="spst-table spst-datatable">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Rack No</th>
                                <th>Shelf No</th>
                                <th>Location</th>
                                <th>Capacity</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ( $shelves as $shelf ) : ?>
                            <tr>
                                <td><?php echo esc_html( $shelf->id ); ?></td>
                                <td><?php echo esc_html( $shelf->rack_no ); ?></td>
                                <td><?php echo esc_html( $shelf->shelf_no ); ?></td>
                                <td><?php echo esc_html( $shelf->location ); ?></td>
                                <td><?php echo esc_html( $shelf->capacity ); ?></td>
                                <td>
                                    <button class="spst-btn spst-btn-sm spst-btn-outline js-edit-shelf" data-id="<?php echo esc_attr( $shelf->id ); ?>" data-rack="<?php echo esc_attr( $shelf->rack_no ); ?>" data-shelf="<?php echo esc_attr( $shelf->shelf_no ); ?>" data-loc="<?php echo esc_attr( $shelf->location ); ?>" data-cap="<?php echo esc_attr( $shelf->capacity ); ?>"><span class="dashicons dashicons-edit"></span></button>
                                    <button class="spst-btn spst-btn-sm spst-btn-danger js-delete-shelf" data-id="<?php echo esc_attr( $shelf->id ); ?>"><span class="dashicons dashicons-trash"></span></button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Plans Tab -->
        <?php if ( current_user_can( 'manage_options' ) ) : ?>
        <div class="tab-pane fade" id="plans" role="tabpanel">
            <div class="spst-card">
                <div class="spst-card-header" style="display:flex;justify-content:space-between;align-items:center;">
                    <h3 style="margin:0;">Membership Plans</h3>
                    <button class="spst-btn spst-btn-primary" onclick="openModal('planModal', 'planForm', 'Add Plan')"><span class="dashicons dashicons-plus-alt2"></span> Add Plan</button>
                </div>
                <div class="spst-card-body">
                    <table class="spst-table spst-datatable">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Price</th>
                                <th>Days</th>
                                <th>Max Books</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ( $plans as $plan ) : ?>
                            <tr>
                                <td><?php echo esc_html( $plan->id ); ?></td>
                                <td><strong><?php echo esc_html( $plan->name ); ?></strong></td>
                                <td><?php echo esc_html( SPST_Library_Helpers::format_currency( (float)$plan->price ) ); ?></td>
                                <td><?php echo esc_html( $plan->duration_days ); ?></td>
                                <td><?php echo esc_html( $plan->max_books ); ?></td>
                                <td><span class="spst-badge badge-<?php echo $plan->is_active ? 'success' : 'secondary'; ?>"><?php echo $plan->is_active ? 'Active' : 'Inactive'; ?></span></td>
                                <td>
                                    <button class="spst-btn spst-btn-sm spst-btn-outline js-edit-plan" data-id="<?php echo esc_attr( $plan->id ); ?>" data-name="<?php echo esc_attr( $plan->name ); ?>" data-price="<?php echo esc_attr( $plan->price ); ?>" data-days="<?php echo esc_attr( $plan->duration_days ); ?>" data-books="<?php echo esc_attr( $plan->max_books ); ?>" data-active="<?php echo esc_attr( $plan->is_active ); ?>"><span class="dashicons dashicons-edit"></span></button>
                                    <button class="spst-btn spst-btn-sm spst-btn-danger js-delete-plan" data-id="<?php echo esc_attr( $plan->id ); ?>"><span class="dashicons dashicons-trash"></span></button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <?php endif; ?>

    </div>
</div>

<!-- Modals -->

<!-- Category Modal -->
<div class="spst-modal" id="categoryModal" style="display:none;">
    <div class="spst-modal-overlay" onclick="closeModal('categoryModal')"></div>
    <div class="spst-modal-dialog">
        <div class="spst-modal-header">
            <h3 id="categoryModalTitle">Add Category</h3>
            <button class="spst-modal-close" onclick="closeModal('categoryModal')">&times;</button>
        </div>
        <div class="spst-modal-body">
            <form id="categoryForm" method="post" class="spst-form-grid" data-action="spst_save_category">
                <?php wp_nonce_field( 'spst_ajax_nonce', 'spst_nonce' ); ?>
                <input type="hidden" name="action" value="spst_save_category">
                <input type="hidden" name="id" id="categoryId" value="">
                
                <div class="spst-form-group" style="grid-column:1/-1;">
                    <label>Category Name *</label>
                    <input type="text" name="name" id="categoryName" class="spst-input" required>
                </div>
                
                <div style="grid-column:1/-1;display:flex;gap:1rem;justify-content:flex-end;">
                    <button type="button" class="spst-btn spst-btn-outline" onclick="closeModal('categoryModal')">Cancel</button>
                    <button type="submit" class="spst-btn spst-btn-primary">Save Category</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Shelf Modal -->
<div class="spst-modal" id="shelfModal" style="display:none;">
    <div class="spst-modal-overlay" onclick="closeModal('shelfModal')"></div>
    <div class="spst-modal-dialog">
        <div class="spst-modal-header">
            <h3 id="shelfModalTitle">Add Shelf</h3>
            <button class="spst-modal-close" onclick="closeModal('shelfModal')">&times;</button>
        </div>
        <div class="spst-modal-body">
            <form id="shelfForm" method="post" class="spst-form-grid" data-action="spst_save_shelf">
                <?php wp_nonce_field( 'spst_ajax_nonce', 'spst_nonce' ); ?>
                <input type="hidden" name="action" value="spst_save_shelf">
                <input type="hidden" name="id" id="shelfId" value="">
                
                <div class="spst-form-group">
                    <label>Rack No</label>
                    <input type="text" name="rack_no" id="shelfRack" class="spst-input">
                </div>
                <div class="spst-form-group">
                    <label>Shelf No</label>
                    <input type="text" name="shelf_no" id="shelfNo" class="spst-input">
                </div>
                <div class="spst-form-group">
                    <label>Location / Room</label>
                    <input type="text" name="location" id="shelfLoc" class="spst-input">
                </div>
                <div class="spst-form-group">
                    <label>Capacity</label>
                    <input type="number" name="capacity" id="shelfCap" class="spst-input" min="1" value="100">
                </div>
                
                <div style="grid-column:1/-1;display:flex;gap:1rem;justify-content:flex-end;">
                    <button type="button" class="spst-btn spst-btn-outline" onclick="closeModal('shelfModal')">Cancel</button>
                    <button type="submit" class="spst-btn spst-btn-primary">Save Shelf</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Plan Modal -->
<?php if ( current_user_can( 'manage_options' ) ) : ?>
<div class="spst-modal" id="planModal" style="display:none;">
    <div class="spst-modal-overlay" onclick="closeModal('planModal')"></div>
    <div class="spst-modal-dialog">
        <div class="spst-modal-header">
            <h3 id="planModalTitle">Add Plan</h3>
            <button class="spst-modal-close" onclick="closeModal('planModal')">&times;</button>
        </div>
        <div class="spst-modal-body">
            <form id="planForm" method="post" class="spst-form-grid" data-action="spst_save_plan">
                <?php wp_nonce_field( 'spst_ajax_nonce', 'spst_nonce' ); ?>
                <input type="hidden" name="action" value="spst_save_plan">
                <input type="hidden" name="id" id="planId" value="">
                
                <div class="spst-form-group" style="grid-column:1/-1;">
                    <label>Plan Name *</label>
                    <input type="text" name="name" id="planName" class="spst-input" required>
                </div>
                <div class="spst-form-group">
                    <label>Price (₹)</label>
                    <input type="number" name="price" id="planPrice" class="spst-input" step="0.01" value="0.00">
                </div>
                <div class="spst-form-group">
                    <label>Duration (Days)</label>
                    <input type="number" name="duration_days" id="planDays" class="spst-input" value="30">
                </div>
                <div class="spst-form-group">
                    <label>Max Books at a time</label>
                    <input type="number" name="max_books" id="planBooks" class="spst-input" value="1">
                </div>
                <div class="spst-form-group">
                    <label>Status</label>
                    <select name="is_active" id="planActive" class="spst-input">
                        <option value="1">Active</option>
                        <option value="0">Inactive</option>
                    </select>
                </div>
                
                <div style="grid-column:1/-1;display:flex;gap:1rem;justify-content:flex-end;">
                    <button type="button" class="spst-btn spst-btn-outline" onclick="closeModal('planModal')">Cancel</button>
                    <button type="submit" class="spst-btn spst-btn-primary">Save Plan</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<script>
function openModal(modalId, formId, title) {
    document.getElementById(formId).reset();
    document.getElementById(formId).querySelector('input[name="id"]').value = '';
    document.getElementById(modalId + 'Title').textContent = title;
    document.getElementById(modalId).style.display = 'flex';
}
function closeModal(modalId) {
    document.getElementById(modalId).style.display = 'none';
}

document.addEventListener('DOMContentLoaded', function() {
    
    // Handlers for edit buttons
    jQuery('.js-edit-cat').on('click', function() {
        const id = jQuery(this).data('id');
        const name = jQuery(this).data('name');
        document.getElementById('categoryId').value = id;
        document.getElementById('categoryName').value = name;
        document.getElementById('categoryModalTitle').textContent = 'Edit Category';
        document.getElementById('categoryModal').style.display = 'flex';
    });

    jQuery('.js-edit-shelf').on('click', function() {
        const id = jQuery(this).data('id');
        document.getElementById('shelfId').value = id;
        document.getElementById('shelfRack').value = jQuery(this).data('rack');
        document.getElementById('shelfNo').value = jQuery(this).data('shelf');
        document.getElementById('shelfLoc').value = jQuery(this).data('loc');
        document.getElementById('shelfCap').value = jQuery(this).data('cap');
        document.getElementById('shelfModalTitle').textContent = 'Edit Shelf';
        document.getElementById('shelfModal').style.display = 'flex';
    });

    jQuery('.js-edit-plan').on('click', function() {
        const id = jQuery(this).data('id');
        document.getElementById('planId').value = id;
        document.getElementById('planName').value = jQuery(this).data('name');
        document.getElementById('planPrice').value = jQuery(this).data('price');
        document.getElementById('planDays').value = jQuery(this).data('days');
        document.getElementById('planBooks').value = jQuery(this).data('books');
        document.getElementById('planActive').value = jQuery(this).data('active');
        document.getElementById('planModalTitle').textContent = 'Edit Plan';
        document.getElementById('planModal').style.display = 'flex';
    });
});
</script>

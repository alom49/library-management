/**
 * SPST Smart Library — Public / Frontend JavaScript
 * Handles all shortcode interactions via AJAX.
 *
 * global jQuery, SPST_Public
 */
/* jshint esversion:6 */
(function ($) {
    'use strict';

    const API    = SPST_Public.ajax_url;
    const NONCE  = SPST_Public.nonce;
    const I18N   = SPST_Public.i18n;

    // ── Helper: show inline message ─────────────────────────────────────────
    function showMsg(selector, message, type) {
        type = type || 'info';
        const classMap = { success: 'spst-pub-alert-success', danger: 'spst-pub-alert-danger', info: 'spst-pub-alert-info', warning: 'spst-pub-alert-warning' };
        $(selector).html('<div class="spst-pub-alert ' + (classMap[type] || classMap.info) + '">' + message + '</div>').show();
    }

    // ── [spst_book_search] — Live AJAX search ───────────────────────────────
    (function initSearch() {
        const $input   = $('#spstPublicSearch');
        const $btn     = $('#spstPublicSearchBtn');
        const $results = $('#spstPublicSearchResults');
        if (!$input.length) return;

        let timer;

        function doSearch() {
            const q = $input.val().trim();
            if (q.length < 2) { $results.hide(); return; }

            $results.html('<div class="spst-search-no-results">' + I18N.loading + '</div>').show();

            $.post(API, { action: 'spst_search_books', nonce: NONCE, query: q }, function (res) {
                if (!res.success || !res.data.length) {
                    $results.html('<div class="spst-search-no-results">' + I18N.no_books + '</div>').show();
                    return;
                }
                const html = res.data.map(function (b) {
                    const avail = b.available_copies > 0
                        ? '<span class="spst-pub-badge badge-success">' + b.available_copies + ' Available</span>'
                        : '<span class="spst-pub-badge badge-secondary">Checked Out</span>';
                    return '<div class="spst-search-result-item">' +
                        '<div><div class="spst-search-result-title">' + escHtml(b.title) + '</div>' +
                        '<div class="spst-search-result-meta">' + escHtml(b.author_name || '') + (b.isbn ? ' &bull; ISBN: ' + escHtml(b.isbn) : '') + '</div></div>' +
                        avail + '</div>';
                }).join('');
                $results.html(html).show();
            }).fail(function () {
                $results.html('<div class="spst-search-no-results">' + I18N.error + '</div>').show();
            });
        }

        $input.on('input', function () { clearTimeout(timer); timer = setTimeout(doSearch, 350); });
        $btn.on('click', doSearch);
        $input.on('keypress', function (e) { if (e.key === 'Enter') { clearTimeout(timer); doSearch(); } });

        // Close on outside click
        $(document).on('click', function (e) {
            if (!$(e.target).closest('.spst-search-widget').length) $results.hide();
        });
    })();

    // ── [spst_room_booking] — Room booking form submission ──────────────────
    (function initRoomBooking() {
        const $form = $('#spstRoomBookingForm');
        if (!$form.length) return;

        $form.on('submit', function (e) {
            e.preventDefault();
            const $btn = $form.find('button[type=submit]');
            $btn.prop('disabled', true).text(I18N.loading);

            $.post(API, $form.serialize(), function (res) {
                if (res.success) {
                    showMsg('#spstRoomBookingMsg', res.data.message || 'Booking confirmed!', 'success');
                    $form[0].reset();
                } else {
                    showMsg('#spstRoomBookingMsg', res.data || I18N.error, 'danger');
                }
            }).fail(function () {
                showMsg('#spstRoomBookingMsg', I18N.error, 'danger');
            }).always(function () {
                $btn.prop('disabled', false).text('Book Room');
            });
        });
    })();

    // ── [spst_membership_register] — Plan application ───────────────────────
    (function initMembershipRegister() {
        const $forms = $('.spst-pub-plan-form');
        if (!$forms.length) return;

        $forms.on('submit', function (e) {
            e.preventDefault();
            const $form = $(this);
            const $btn  = $form.find('button');
            $btn.prop('disabled', true).text(I18N.loading);

            $.post(API, $form.serialize(), function (res) {
                if (res.success) {
                    showMsg('#spstRegisterMsg', res.data.message || 'Application submitted!', 'success');
                    $forms.find('button').prop('disabled', true);
                } else {
                    showMsg('#spstRegisterMsg', res.data || I18N.error, 'danger');
                    $btn.prop('disabled', false).text('Apply Now');
                }
            }).fail(function () {
                showMsg('#spstRegisterMsg', I18N.error, 'danger');
                $btn.prop('disabled', false).text('Apply Now');
            });
        });
    })();

    // ── Utility: escape HTML ────────────────────────────────────────────────
    function escHtml(str) {
        if (!str) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

})(jQuery);

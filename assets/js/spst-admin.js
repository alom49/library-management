/**
 * SPST Smart Library Management System — Admin JavaScript
 * Handles AJAX, charts, DataTables, dark mode, toasts, barcode scanner
 */

/* global SPST_Library, jQuery, Chart, $ */
(function ($) {
  'use strict';

  const API = {
    url: SPST_Library.ajax_url,
    nonces: SPST_Library.nonces,

    post(action, data, nonce_key) {
      return $.ajax({
        url: this.url,
        method: 'POST',
        data: { action, nonce: this.nonces[nonce_key || 'book'], ...data },
      });
    },
  };

  /* ── Toast Notifications ────────────────────────────────────────────── */
  const Toast = {
    container: null,

    init() {
      this.container = $('<div id="spst-toast-container"></div>').appendTo('body');
    },

    show(message, type = 'success', duration = 3500) {
      const icons = { success: 'bi-check-circle-fill', error: 'bi-x-circle-fill', warning: 'bi-exclamation-triangle-fill', info: 'bi-info-circle-fill' };
      const colors = { success: '#22c55e', error: '#ef4444', warning: '#f59e0b', info: '#3b82f6' };
      const icon = icons[type] || icons.info;
      const color = colors[type] || colors.info;

      const toast = $(`
        <div class="spst-toast ${type}">
          <i class="bi ${icon}" style="color:${color};font-size:1.1rem;flex-shrink:0"></i>
          <span>${message}</span>
          <button onclick="this.parentElement.remove()" style="margin-left:auto;background:none;border:none;cursor:pointer;opacity:.5;font-size:1rem">✕</button>
        </div>
      `).appendTo(this.container);

      setTimeout(() => {
        toast.addClass('removing');
        setTimeout(() => toast.remove(), 300);
      }, duration);
    },
  };

  /* ── Dark Mode ──────────────────────────────────────────────────────── */
  const DarkMode = {
    toggle: null,
    key: 'spst_dark_mode',

    init() {
      this.toggle = $('#spst-dark-toggle');
      const saved = localStorage.getItem(this.key) ?? (SPST_Library.dark_mode ? '1' : '0');
      if (saved === '1') this.enable();
      this.toggle.on('click', () => this.toggle_mode());
    },

    enable() {
      $('body').addClass('spst-dark-mode');
      $('#spst-dark-toggle').addClass('active');
      localStorage.setItem(this.key, '1');
    },

    disable() {
      $('body').removeClass('spst-dark-mode');
      $('#spst-dark-toggle').removeClass('active');
      localStorage.setItem(this.key, '0');
    },

    toggle_mode() {
      $('body').hasClass('spst-dark-mode') ? this.disable() : this.enable();
    },
  };

  /* ── DataTables Init ────────────────────────────────────────────────── */
  const Tables = {
    init() {
      $('.spst-datatable').each(function () {
        if (!$.fn.DataTable.isDataTable(this)) {
          $(this).DataTable({
            responsive: true,
            pageLength: 25,
            language: { search: '', searchPlaceholder: 'Search…' },
            dom: "<'row'<'col-sm-12 col-md-6'l><'col-sm-12 col-md-6'f>>" +
                 "<'row'<'col-sm-12'tr>>" +
                 "<'row'<'col-sm-12 col-md-5'i><'col-sm-12 col-md-7'p>>",
          });
        }
      });
    },
  };

  /* ── Charts ─────────────────────────────────────────────────────────── */
  const Charts = {
    instances: {},

    init() {
      this.load_issue_trend();
      this.load_category_chart();
    },

    async load_issue_trend() {
      const canvas = document.getElementById('spst-chart-issue-trend');
      if (!canvas) return;

      try {
        const res = await API.post('spst_get_chart_data', { chart_type: 'issue_trend' }, 'analytics');
        const d = res.data;
        this.render_line(canvas, d.labels, d.values, 'Books Issued', '#3a5bd9');
      } catch (e) { console.warn('Chart load failed', e); }
    },

    async load_category_chart() {
      const canvas = document.getElementById('spst-chart-categories');
      if (!canvas) return;

      try {
        const res = await API.post('spst_get_chart_data', { chart_type: 'categories' }, 'analytics');
        const d = res.data;
        this.render_doughnut(canvas, d.labels, d.values);
      } catch (e) { console.warn('Chart load failed', e); }
    },

    async load_membership_growth() {
      const canvas = document.getElementById('spst-chart-membership');
      if (!canvas) return;

      try {
        const res = await API.post('spst_get_chart_data', { chart_type: 'membership_growth' }, 'analytics');
        const d = res.data;
        this.render_bar(canvas, d.labels, d.values, 'New Members', '#22c55e');
      } catch (e) { console.warn('Chart load failed', e); }
    },

    render_line(canvas, labels, data, label, color) {
      const id = canvas.id;
      if (this.instances[id]) this.instances[id].destroy();
      this.instances[id] = new Chart(canvas, {
        type: 'line',
        data: {
          labels,
          datasets: [{
            label,
            data,
            borderColor: color,
            backgroundColor: color + '18',
            tension: 0.4,
            fill: true,
            pointBackgroundColor: color,
            pointRadius: 4,
            pointHoverRadius: 6,
          }],
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          plugins: { legend: { display: false }, tooltip: { mode: 'index', intersect: false } },
          scales: {
            y: { beginAtZero: true, grid: { color: 'rgba(100,116,139,.1)' }, ticks: { color: '#64748b' } },
            x: { grid: { display: false }, ticks: { color: '#64748b' } },
          },
        },
      });
    },

    render_bar(canvas, labels, data, label, color) {
      const id = canvas.id;
      if (this.instances[id]) this.instances[id].destroy();
      this.instances[id] = new Chart(canvas, {
        type: 'bar',
        data: {
          labels,
          datasets: [{
            label,
            data,
            backgroundColor: color + 'cc',
            borderRadius: 6,
            hoverBackgroundColor: color,
          }],
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          plugins: { legend: { display: false } },
          scales: {
            y: { beginAtZero: true, grid: { color: 'rgba(100,116,139,.1)' }, ticks: { color: '#64748b' } },
            x: { grid: { display: false }, ticks: { color: '#64748b' } },
          },
        },
      });
    },

    render_doughnut(canvas, labels, data) {
      const id = canvas.id;
      if (this.instances[id]) this.instances[id].destroy();
      const colors = ['#3a5bd9','#22c55e','#f59e0b','#ef4444','#8b5cf6','#14b8a6','#f97316','#3b82f6','#ec4899','#84cc16'];
      this.instances[id] = new Chart(canvas, {
        type: 'doughnut',
        data: {
          labels,
          datasets: [{ data, backgroundColor: colors.slice(0, data.length), borderWidth: 2, borderColor: 'transparent' }],
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          cutout: '65%',
          plugins: {
            legend: { position: 'right', labels: { padding: 16, font: { size: 12 }, color: '#64748b' } },
          },
        },
      });
    },
  };

  /* ── Book Search (AJAX live search) ─────────────────────────────────── */
  const BookSearch = {
    timer: null,

    init() {
      $(document).on('input', '#spst-book-search', function () {
        clearTimeout(BookSearch.timer);
        const q = $(this).val().trim();
        if (q.length < 2) { $('#spst-book-results').addClass('d-none'); return; }

        BookSearch.timer = setTimeout(() => {
          API.post('spst_search_books', { query: q }, 'book').done(res => {
            if (res.success) BookSearch.render(res.data.items || []);
          });
        }, 300);
      });
    },

    render(books) {
      const $res = $('#spst-book-results');
      if (!books.length) {
        $res.html('<div class="p-3 text-muted text-center">No books found.</div>').removeClass('d-none');
        return;
      }
      const html = books.map(b => `
        <div class="d-flex align-items-center gap-3 p-3 spst-book-result-item border-bottom" data-id="${b.id}" style="cursor:pointer">
          ${b.cover_image
            ? `<img src="${b.cover_image}" class="spst-book-cover" alt="">`
            : '<div class="spst-book-cover-placeholder"><i class="bi bi-book"></i></div>'}
          <div>
            <div class="fw-600">${b.title}</div>
            <div class="spst-text-muted" style="font-size:.8125rem">${b.author_name || ''} · ${b.barcode}</div>
            <div>${b.available_copies > 0
              ? '<span class="spst-badge spst-badge-success">Available</span>'
              : '<span class="spst-badge spst-badge-danger">Not Available</span>'}</div>
          </div>
          <div class="ms-auto text-end">
            <div class="fw-600" style="font-size:1.25rem">${b.available_copies}</div>
            <div class="spst-text-muted" style="font-size:.75rem">copies</div>
          </div>
        </div>`).join('');
      $res.html(html).removeClass('d-none');
    },
  };

  /* ── User Search (member lookup for issue/return) ───────────────────── */
  const UserSearch = {
    timer: null,

    init() {
      $(document).on('input', '#spst-user-search', function () {
        clearTimeout(UserSearch.timer);
        const q = $(this).val().trim();
        if (q.length < 2) { $('#spst-user-results').addClass('d-none'); return; }

        UserSearch.timer = setTimeout(() => {
          API.post('spst_search_users', { query: q }, 'users').done(res => {
            if (res.success) UserSearch.render(res.data);
          });
        }, 300);
      });
    },

    render(users) {
      const $res = $('#spst-user-results');
      if (!users.length) {
        $res.html('<div class="p-3 text-muted text-center">No users found.</div>').removeClass('d-none');
        return;
      }
      const html = users.map(u => `
        <div class="d-flex align-items-center gap-3 p-3 spst-user-result-item border-bottom" data-id="${u.id}" data-name="${u.name}" style="cursor:pointer">
          <div class="spst-avatar">${u.name[0].toUpperCase()}</div>
          <div>
            <div class="fw-600">${u.name}</div>
            <div class="spst-text-muted" style="font-size:.8125rem">${u.email}</div>
          </div>
        </div>`).join('');
      $res.html(html).removeClass('d-none');
    },
  };

  /* ── Issue Book Form ────────────────────────────────────────────────── */
  const IssueForm = {
    init() {
      // Select book from search results.
      $(document).on('click', '.spst-book-result-item', function () {
        const id = $(this).data('id');
        const title = $(this).find('.fw-600').first().text();
        $('#spst-selected-book-id').val(id);
        $('#spst-book-search').val(title);
        $('#spst-book-results').addClass('d-none');
      });

      // Select user from search results.
      $(document).on('click', '.spst-user-result-item', function () {
        const id   = $(this).data('id');
        const name = $(this).data('name');
        $('#spst-selected-user-id').val(id);
        $('#spst-user-search').val(name);
        $('#spst-user-results').addClass('d-none');
        // Load user's active issues to show count.
        IssueForm.load_user_issues(id);
      });

      // Submit issue.
      $('#spst-issue-form').on('submit', function (e) {
        e.preventDefault();
        const book_id = $('#spst-selected-book-id').val();
        const user_id = $('#spst-selected-user-id').val();
        const due_date = $('#spst-due-date').val();

        if (!book_id || !user_id) {
          Toast.show('Please select both a book and a member.', 'error');
          return;
        }

        const $btn = $(this).find('[type=submit]');
        $btn.prop('disabled', true).html('<span class="spst-spinner"></span> Issuing…');

        API.post('spst_issue_book', { book_id, user_id, due_date }, 'issue')
          .done(res => {
            if (res.success) {
              Toast.show(res.data.message, 'success');
              this.reset();
              $('#spst-selected-book-id,#spst-selected-user-id').val('');
              delete_transient_cache();
            } else {
              Toast.show(res.data.message, 'error');
            }
          })
          .always(() => $btn.prop('disabled', false).html('<i class="bi bi-check-lg"></i> Issue Book'));
      });
    },

    load_user_issues(user_id) {
      API.post('spst_get_user_issues', { user_id }, 'issue').done(res => {
        if (res.success) {
          const count = res.data.total;
          $('#spst-user-issue-count').text(`${count} book(s) currently issued`).closest('.spst-alert').removeClass('d-none');
        }
      });
    },
  };

  /* ── Return Book Form ───────────────────────────────────────────────── */
  const ReturnForm = {
    init() {
      $('#spst-return-form').on('submit', function (e) {
        e.preventDefault();
        const issue_id = $('#spst-issue-id').val();
        const condition = $('#spst-condition').val();
        const collect_fine = $('#spst-collect-fine').is(':checked') ? 1 : 0;
        const payment_method = $('#spst-payment-method').val();

        if (!issue_id) { Toast.show('Please enter an Issue ID.', 'error'); return; }

        const $btn = $(this).find('[type=submit]');
        $btn.prop('disabled', true).html('<span class="spst-spinner"></span> Processing…');

        API.post('spst_return_book', { issue_id, condition, collect_fine, payment_method }, 'return')
          .done(res => {
            if (res.success) {
              Toast.show(res.data.message, 'success');
              if (res.data.fine_amount > 0) {
                $('#spst-return-fine-msg')
                  .text(`Fine: ${SPST_Library.currency}${parseFloat(res.data.fine_amount).toFixed(2)} for ${res.data.overdue_days} overdue day(s).`)
                  .removeClass('d-none');
              }
              this.reset();
            } else {
              Toast.show(res.data.message, 'error');
            }
          })
          .always(() => $btn.prop('disabled', false).html('<i class="bi bi-arrow-return-left"></i> Return Book'));
      });
    },
  };

  /* ── Delete Confirmation ─────────────────────────────────────────────── */
  const Confirm = {
    init() {
      $(document).on('click', '.spst-delete-book', function (e) {
        e.preventDefault();
        const id = $(this).data('id');
        const name = $(this).data('name') || 'this item';
        if (!confirm(`Delete "${name}"? This cannot be undone.`)) return;

        API.post('spst_delete_book', { book_id: id }, 'book').done(res => {
          if (res.success) {
            Toast.show(res.data.message, 'success');
            $(this).closest('tr').fadeOut(300, function () { $(this).remove(); });
          } else {
            Toast.show(res.data.message, 'error');
          }
        });
      });
    },
  };

  /* ── Fine Actions ────────────────────────────────────────────────────── */
  const Fines = {
    init() {
      $(document).on('click', '.spst-collect-fine-btn', function () {
        const id = $(this).data('id');
        const amount = $(this).data('amount');
        if (!confirm(`Collect fine of ${SPST_Library.currency}${amount}?`)) return;

        API.post('spst_collect_fine', { fine_id: id, amount, payment_method: 'cash' }, 'fine').done(res => {
          if (res.success) {
            Toast.show('Fine collected.', 'success');
            $(this).closest('tr').find('.fine-status').html('<span class="spst-badge spst-badge-success">Paid</span>');
            $(this).remove();
          } else {
            Toast.show(res.data.message, 'error');
          }
        });
      });

      $(document).on('click', '.spst-waive-fine-btn', function () {
        const id = $(this).data('id');
        if (!confirm('Waive this fine?')) return;
        API.post('spst_waive_fine', { fine_id: id }, 'fine').done(res => {
          if (res.success) {
            Toast.show('Fine waived.', 'success');
            $(this).closest('tr').find('.fine-status').html('<span class="spst-badge spst-badge-secondary">Waived</span>');
            $(this).siblings('.spst-collect-fine-btn').remove();
            $(this).remove();
          }
        });
      });
    },
  };

  /* ── Settings Form ────────────────────────────────────────────────────── */
  const Settings = {
    init() {
      $('#spst-settings-form').on('submit', function (e) {
        e.preventDefault();
        const $btn = $(this).find('[type=submit]');
        $btn.prop('disabled', true).html('<span class="spst-spinner"></span> Saving…');

        const data = {};
        $(this).serializeArray().forEach(f => { data[f.name] = f.value; });

        API.post('spst_save_settings', data, 'settings').done(res => {
          if (res.success) {
            Toast.show(res.data.message, 'success');
          } else {
            Toast.show(res.data.message || SPST_Library.i18n.error, 'error');
          }
        }).always(() => $btn.prop('disabled', false).html('<i class="bi bi-save"></i> Save Settings'));
      });
    },
  };

  /* ── Renewal Actions ─────────────────────────────────────────────────── */
  const Renewals = {
    init() {
      $(document).on('click', '.spst-approve-renewal', function () {
        const id = $(this).data('id');
        API.post('spst_approve_renewal', { renewal_id: id, extra_days: 14 }, 'issue').done(res => {
          if (res.success) {
            Toast.show(res.data.message, 'success');
            $(this).closest('tr').find('.renewal-status').html('<span class="spst-badge spst-badge-success">Approved</span>');
            $(this).remove();
          } else {
            Toast.show(res.data.message, 'error');
          }
        });
      });
    },
  };

  /* ── Master Data ─────────────────────────────────────────────────────── */
  const MasterData = {
    init() {
      // Form Submissions
      $('#categoryForm, #shelfForm, #planForm').on('submit', function (e) {
        e.preventDefault();
        const $btn = $(this).find('[type=submit]');
        const action = $(this).data('action');
        $btn.prop('disabled', true).html('<span class="spst-spinner"></span> Saving…');

        const data = {};
        $(this).serializeArray().forEach(f => { data[f.name] = f.value; });

        $.ajax({
          url: API.url,
          method: 'POST',
          data: data
        }).done(res => {
          if (res.success) {
            Toast.show(res.data.message, 'success');
            setTimeout(() => window.location.reload(), 1000);
          } else {
            Toast.show(res.data.message || SPST_Library.i18n.error, 'error');
          }
        }).always(() => $btn.prop('disabled', false).html('Save'));
      });

      // Deletions
      $(document).on('click', '.js-delete-cat, .js-delete-shelf, .js-delete-plan', function (e) {
        e.preventDefault();
        if (!confirm('Delete this item? This cannot be undone.')) return;

        const id = $(this).data('id');
        let action = '';
        if ($(this).hasClass('js-delete-cat')) action = 'spst_delete_category';
        if ($(this).hasClass('js-delete-shelf')) action = 'spst_delete_shelf';
        if ($(this).hasClass('js-delete-plan')) action = 'spst_delete_plan';
        
        const spst_nonce = $('#spst_nonce').val() || '';
        
        $.ajax({
          url: API.url,
          method: 'POST',
          data: { action: action, id: id, spst_nonce: spst_nonce }
        }).done(res => {
          if (res.success) {
            Toast.show(res.data.message, 'success');
            $(this).closest('tr').fadeOut(300, function () { $(this).remove(); });
          } else {
            Toast.show(res.data.message || SPST_Library.i18n.error, 'error');
          }
        });
      });
    }
  };

  /* ── Digital Resources ───────────────────────────────────────────────── */
  const DigitalResources = {
    init() {
      $('#uploadResourceForm').on('submit', function (e) {
        e.preventDefault();
        const $btn = $(this).find('[type=submit]');
        $btn.prop('disabled', true).html('<span class="spst-spinner"></span> Uploading…');

        const data = {};
        $(this).serializeArray().forEach(f => { data[f.name] = f.value; });

        $.ajax({
          url: API.url,
          method: 'POST',
          data: data
        }).done(res => {
          if (res.success) {
            Toast.show(res.data.message, 'success');
            setTimeout(() => window.location.reload(), 1000);
          } else {
            Toast.show(res.data.message || SPST_Library.i18n.error, 'error');
          }
        }).always(() => $btn.prop('disabled', false).html('Upload Resource'));
      });

      $(document).on('click', '.js-delete-resource', function (e) {
        e.preventDefault();
        if (!confirm('Delete this resource? This cannot be undone.')) return;

        const id = $(this).data('id');
        const spst_nonce = $('#spst_nonce').val() || '';
        
        $.ajax({
          url: API.url,
          method: 'POST',
          data: { action: 'spst_delete_digital_resource', id: id, spst_nonce: spst_nonce }
        }).done(res => {
          if (res.success) {
            Toast.show(res.data.message, 'success');
            $(this).closest('tr').fadeOut(300, function () { $(this).remove(); });
          } else {
            Toast.show(res.data.message || SPST_Library.i18n.error, 'error');
          }
        });
      });
    },
  };

  /* ── Stats refresh ─────────────────────────────────────────────────────── */
  function refresh_stats() {
    API.post('spst_get_stats', {}, 'analytics').done(res => {
      if (!res.success) return;
      const s = res.data;
      Object.keys(s).forEach(k => {
        $(`[data-stat="${k}"]`).text(typeof s[k] === 'number' && k.includes('fine')
          ? SPST_Library.currency + parseFloat(s[k]).toFixed(2)
          : s[k]);
      });
    });
  }

  function delete_transient_cache() { /* Server-side only; triggers on next load */ }

  /* ── Init ────────────────────────────────────────────────────────────── */
  $(document).ready(function () {
    Toast.init();
    DarkMode.init();
    Tables.init();
    Charts.init();
    BookSearch.init();
    UserSearch.init();
    IssueForm.init();
    ReturnForm.init();
    Confirm.init();
    Fines.init();
    Settings.init();
    Renewals.init();
    DigitalResources.init();
    MasterData.init();

    // Close dropdowns on outside click.
    $(document).on('click', function (e) {
      if (!$(e.target).closest('#spst-book-search, #spst-book-results').length) {
        $('#spst-book-results').addClass('d-none');
      }
      if (!$(e.target).closest('#spst-user-search, #spst-user-results').length) {
        $('#spst-user-results').addClass('d-none');
      }
    });

    // Refresh stats every 60s.
    if ($('[data-stat]').length) {
      setInterval(refresh_stats, 60000);
    }

    // Load membership growth chart if present.
    if (document.getElementById('spst-chart-membership')) {
      Charts.load_membership_growth();
    }
  });

  // Expose globally so inline HTML can call.
  window.SPST_Toast   = Toast;
  window.SPST_Charts  = Charts;

}(jQuery));

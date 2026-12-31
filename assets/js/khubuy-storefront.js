(function ($) {
  'use strict';

  var WISHLIST_KEY = 'khubuy_wishlist_ids';

  function showToast(msg) {
    var $toast = $('#kb-toast');
    if (!$toast.length) return;
    $toast.text(msg).addClass('is-visible');
    clearTimeout(window._kbToastTimer);
    window._kbToastTimer = setTimeout(function () {
      $toast.removeClass('is-visible');
    }, 2800);
  }

  /* ========================================================================
     1. Wishlist (localStorage + Live Badge + Wishlist Page)
     ======================================================================== */
  function getWishlist() {
    try {
      var raw = localStorage.getItem(WISHLIST_KEY);
      var parsed = raw ? JSON.parse(raw) : [];
      return Array.isArray(parsed) ? parsed.map(Number).filter(Boolean) : [];
    } catch (e) {
      return [];
    }
  }

  function saveWishlist(ids) {
    try {
      localStorage.setItem(WISHLIST_KEY, JSON.stringify(ids));
    } catch (e) {}
    syncWishlistUI();
  }

  function syncWishlistUI() {
    var ids = getWishlist();
    $('#kb-header-wishlist-count').text(ids.length);
    $('.kb-wishlist-toggle').each(function () {
      var pid = Number($(this).data('product-id'));
      $(this).toggleClass('is-active', ids.indexOf(pid) !== -1);
    });
  }

  $(document).on('click', '.kb-wishlist-toggle', function (e) {
    e.preventDefault();
    var pid = Number($(this).data('product-id'));
    if (!pid) return;
    var ids = getWishlist();
    var idx = ids.indexOf(pid);
    if (idx === -1) {
      ids.push(pid);
      showToast('Saved to your Khubuy Wishlist');
    } else {
      ids.splice(idx, 1);
      showToast('Removed from Wishlist');
    }
    saveWishlist(ids);

    if ($('#kb-wishlist-page-container').length) {
      loadWishlistPage();
    }
  });

  function loadWishlistPage() {
    var $wrap = $('#kb-wishlist-page-container');
    if (!$wrap.length || typeof KhubuyConfig === 'undefined') return;
    var ids = getWishlist();
    $.post(
      KhubuyConfig.ajaxUrl,
      { action: 'khubuy_wishlist_items', ids: ids.join(',') },
      function (res) {
        if (res && res.success && res.data && res.data.html) {
          $wrap.html(res.data.html);
          syncWishlistUI();
        }
      }
    );
  }

  /* ========================================================================
     2. Live Instant Product Search
     ======================================================================== */
  var searchTimer = null;
  var $searchInput = $('#kb-live-search-input');
  var $searchResults = $('#kb-live-search-results');

  $searchInput.on('input focus', function () {
    var q = $.trim($(this).val());
    var cat = $('.kb-search-cat').val() || '';
    clearTimeout(searchTimer);

    if (q.length < 2) {
      $searchResults.removeClass('is-open').empty();
      return;
    }

    searchTimer = setTimeout(function () {
      $.get(
        KhubuyConfig.ajaxUrl,
        { action: 'khubuy_live_search', q: q, cat: cat },
        function (res) {
          if (!res || !res.success) return;
          var items = res.data.items || [];
          if (!items.length) {
            $searchResults
              .html('<div class="kb-sr-empty">No products found for "' + $('<div>').text(q).html() + '"</div>')
              .addClass('is-open');
            return;
          }
          var html = '';
          items.forEach(function (item) {
            html +=
              '<a class="kb-sr-item" href="' +
              item.url +
              '">' +
              '<img src="' +
              item.image +
              '" alt="" />' +
              '<span class="kb-sr-info">' +
              '<span class="kb-sr-title">' +
              $('<div>').text(item.title).html() +
              '</span>' +
              '<span class="kb-sr-meta">' +
              $('<div>').text(item.price).html() +
              (item.in_stock ? ' <span class="kb-sr-stock">In Stock</span>' : '') +
              '</span>' +
              '</span>' +
              '</a>';
          });
          $searchResults.html(html).addClass('is-open');
        }
      );
    }, 220);
  });

  $(document).on('click', function (e) {
    if (!$(e.target).closest('.kb-search-form').length) {
      $searchResults.removeClass('is-open');
    }
  });

  /* ========================================================================
     3. Quick View Modal
     ======================================================================== */
  var $qvModal = $('#kb-qv-modal');
  var $qvContent = $('#kb-qv-content');

  $(document).on('click', '.kb-quick-view-btn', function (e) {
    e.preventDefault();
    var pid = Number($(this).data('product-id'));
    if (!pid) return;
    $qvContent.html('<div class="kb-qv-loading">Loading product details...</div>');
    $qvModal.addClass('is-open').attr('aria-hidden', 'false');

    $.get(
      KhubuyConfig.ajaxUrl,
      { action: 'khubuy_quick_view', product_id: pid },
      function (res) {
        if (res && res.success && res.data && res.data.html) {
          $qvContent.html(res.data.html);
        } else {
          $qvContent.html('<div class="kb-qv-loading">Could not load product.</div>');
        }
      }
    );
  });

  $('#kb-qv-close, #kb-qv-modal').on('click', function (e) {
    if (e.target === this) {
      $qvModal.removeClass('is-open').attr('aria-hidden', 'true');
    }
  });

  /* ========================================================================
     4. Flash Sale Countdown Timer (Daily Reset at Midnight)
     ======================================================================== */
  function startCountdown() {
    var $el = $('.kb-countdown');
    if (!$el.length) return;

    function tick() {
      var now = new Date();
      var end = new Date();
      end.setHours(23, 59, 59, 999);
      var diff = Math.max(0, Math.floor((end - now) / 1000));
      var h = Math.floor(diff / 3600);
      var m = Math.floor((diff % 3600) / 60);
      var s = diff % 60;
      $el.find('[data-unit="h"]').text(String(h).padStart(2, '0'));
      $el.find('[data-unit="m"]').text(String(m).padStart(2, '0'));
      $el.find('[data-unit="s"]').text(String(s).padStart(2, '0'));
    }

    tick();
    setInterval(tick, 1000);
  }

  /* ========================================================================
     5. All Departments Mega-Menu Dropdown, Mobile Drawer & Newsletter
     ======================================================================== */
  var $deptDropdown = $('#kb-dept-dropdown');
  var $deptTrigger = $('#kb-dept-trigger');

  $deptTrigger.on('click', function (e) {
    e.preventDefault();
    e.stopPropagation();
    var isOpen = $deptDropdown.toggleClass('is-open').hasClass('is-open');
    $deptTrigger.attr('aria-expanded', isOpen ? 'true' : 'false');
  });

  $(document).on('click', function (e) {
    if (!$(e.target).closest('#kb-dept-dropdown').length) {
      $deptDropdown.removeClass('is-open');
      $deptTrigger.attr('aria-expanded', 'false');
    }
  });

  $(document).on('keydown', function (e) {
    if (e.key === 'Escape') {
      $deptDropdown.removeClass('is-open');
      $deptTrigger.attr('aria-expanded', 'false');
      $qvModal.removeClass('is-open').attr('aria-hidden', 'true');
      $('#kb-mobile-drawer, #kb-drawer-backdrop').removeClass('is-open');
    }
  });

  $('#kb-mobile-open').on('click', function () {
    $('#kb-mobile-drawer, #kb-drawer-backdrop').addClass('is-open');
  });

  $('#kb-mobile-close, #kb-drawer-backdrop').on('click', function () {
    $('#kb-mobile-drawer, #kb-drawer-backdrop').removeClass('is-open');
  });

  $('#kb-newsletter-form').on('submit', function (e) {
    e.preventDefault();
    var $form = $(this);
    var email = $.trim($form.find('input[name="email"]').val());
    var $msg = $('#kb-newsletter-msg');
    if (!email) return;

    $.post(
      KhubuyConfig.ajaxUrl,
      {
        action: 'khubuy_newsletter_subscribe',
        nonce: KhubuyConfig.nonce,
        email: email
      },
      function (res) {
        if (res && res.success) {
          $msg.text(res.data.message);
          $form[0].reset();
        } else if (res && res.data && res.data.message) {
          $msg.text(res.data.message);
        }
      }
    );
  });

  $(document.body).on('added_to_cart', function () {
    showToast('Added to your Khubuy Cart!');
  });

  $(function () {
    syncWishlistUI();
    loadWishlistPage();
    startCountdown();

    // Highlight & focus Login or Register box when arriving from header buttons
    var params = new URLSearchParams(window.location.search);
    var authMode = params.get('kb_auth');
    if (authMode === 'register' || window.location.hash === '#kb-register') {
      var $regCol = $('#customer_login .u-column2');
      if ($regCol.length) {
        $regCol.addClass('kb-auth-highlight');
        $regCol.find('input[type="email"], input[type="text"]').first().trigger('focus');
      }
    } else if (authMode === 'login') {
      var $logCol = $('#customer_login .u-column1');
      if ($logCol.length) {
        $logCol.addClass('kb-auth-highlight');
        $logCol.find('input[type="text"], input[type="email"]').first().trigger('focus');
      }
    }
  });
})(jQuery);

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
    initCustomTeeStudio();
    initPrintReadyTabs();
    initHeroSlider();
    initValentineAutoCarousel();
    initWhatsAppPopup();
    initContactForm();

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

  /* ========================================================================
     6. Print-Ready Tees Filter Tabs (/print-ready-tees/)
     ======================================================================== */
  function initPrintReadyTabs() {
    var $tabs = $('.kb-pr-tab');
    if (!$tabs.length) return;
    $tabs.on('click', function () {
      var filter = $(this).data('filter');
      $tabs.removeClass('is-active');
      $(this).addClass('is-active');
      if (filter === 'all') {
        $('.kb-pr-group').show();
      } else {
        $('.kb-pr-group').hide().filter('[data-group="' + filter + '"]').show();
      }
    });
  }

  /* ========================================================================
     7. Custom Tee Live Mockup Studio & AJAX Upload (/design-your-tee/)
     ======================================================================== */
  function initCustomTeeStudio() {
    var $form = $('#kb-custom-tee-form');
    if (!$form.length) return;

    function recalcEstimate() {
      var base = Number($('#kb-pod-garment option:selected').data('price')) || 115;
      var add = Number($('#kb-pod-placement option:selected').data('add')) || 74;
      var qty = Math.max(1, parseInt($('#kb-pod-qty').val(), 10) || 1);
      var unit = base + add;
      var discount = 0;
      if (qty >= 25) discount = 0.25;
      else if (qty >= 10) discount = 0.15;
      else if (qty >= 5) discount = 0.10;
      var finalUnit = Math.round(unit * (1 - discount));
      var total = finalUnit * qty;

      $('#kb-est-unit').text('R' + finalUnit);
      $('#kb-est-qty-label').text(qty + (qty === 1 ? ' tee' : ' tees'));
      $('#kb-est-total').text('R' + total.toLocaleString('en-ZA'));

      if (total >= 1000) {
        $('#kb-est-note').text(
          (discount > 0 ? Math.round(discount * 100) + '% bulk discount applied! · ' : '') +
            '✓ Qualifies for FREE Nationwide SA Delivery!'
        );
      } else {
        $('#kb-est-note').text(
          (discount > 0 ? Math.round(discount * 100) + '% bulk discount applied! · ' : '') +
            'Bulk discounts: 10% off 5+ · 15% off 10+ · 25% off 25+ · Free Delivery over R1,000'
        );
      }
    }

    // Swatch live shirt colour change
    $('#kb-pod-swatches').on('click', '.kb-swatch', function () {
      var hex = $(this).data('hex');
      var name = $(this).data('color');
      $('#kb-pod-swatches .kb-swatch').removeClass('is-active');
      $(this).addClass('is-active');
      $('#kb-tee-fill-path').attr('fill', hex);
      $('#kb-pod-colour').val(name);
    });

    // Live custom text & ink preview
    $('#kb-pod-text').on('input', function () {
      var val = $.trim($(this).val());
      $('#kb-tee-text-preview').text(val);
    });

    $('#kb-pod-ink').on('change', function () {
      var val = $(this).val();
      if (val && val.charAt(0) === '#') {
        $('#kb-tee-text-preview').css('color', val);
      }
    });

    // Live artwork upload preview on the T-shirt chest!
    $('#kb-pod-file').on('change', function () {
      var file = this.files && this.files[0];
      if (!file) {
        $('#kb-upload-filename').text('');
        $('#kb-tee-upload-preview').hide().attr('src', '');
        return;
      }
      $('#kb-upload-filename').text('Selected: ' + file.name + ' (' + Math.round(file.size / 1024) + ' KB)');
      if (file.type && file.type.indexOf('image/') === 0) {
        var reader = new FileReader();
        reader.onload = function (ev) {
          $('#kb-tee-upload-preview').attr('src', ev.target.result).show();
        };
        reader.readAsDataURL(file);
      } else {
        $('#kb-tee-upload-preview').hide();
      }
    });

    $('#kb-pod-garment, #kb-pod-placement, #kb-pod-qty').on('change input', recalcEstimate);
    recalcEstimate();

    // AJAX Form Submit with Multipart File Upload
    $form.on('submit', function (e) {
      e.preventDefault();
      var $btn = $('#kb-pod-submit-btn');
      var $fb = $('#kb-pod-feedback');
      var fd = new FormData(this);
      fd.append('action', 'khubuy_submit_custom_tee');
      fd.append('nonce', KhubuyConfig.nonce);

      $btn.prop('disabled', true).text('Uploading design & submitting...');
      $fb.removeClass('is-success is-error').text('');

      $.ajax({
        url: KhubuyConfig.ajaxUrl,
        type: 'POST',
        data: fd,
        processData: false,
        contentType: false,
        success: function (res) {
          if (res && res.success) {
            $fb.addClass('is-success').text(res.data.message);
            showToast('Custom Tee request ' + res.data.ref + ' sent!');
            $form[0].reset();
            $('#kb-upload-filename').text('');
            $('#kb-tee-upload-preview').hide().attr('src', '');
            recalcEstimate();
          } else {
            $fb.addClass('is-error').text((res && res.data && res.data.message) || 'Could not submit request. Please try again.');
          }
        },
        error: function () {
          $fb.addClass('is-error').text('Connection error while uploading. Please try again.');
        },
        complete: function () {
          $btn.prop('disabled', false).html('&#10084;&#65039; Submit Custom Tee Design &amp; Get Instant Confirmation');
        }
      });
    });
  }

  /* ========================================================================
     8. Homepage 3-Banner Hero Slider (Left/Right Arrows + Dots + Auto)
     ======================================================================== */
  function initHeroSlider() {
    var $slider = $('#kb-hero-slider');
    if (!$slider.length) return;
    var $slides = $slider.find('.kb-hero-slide');
    var $dots = $slider.find('.kb-hero-dot');
    if ($slides.length < 2) return;

    var current = 0;
    var timer = null;

    function goTo(idx) {
      current = (idx + $slides.length) % $slides.length;
      $slides.removeClass('is-active').eq(current).addClass('is-active');
      $dots.removeClass('is-active').eq(current).addClass('is-active');
    }

    function startAuto() {
      stopAuto();
      timer = setInterval(function () {
        goTo(current + 1);
      }, 7000);
    }

    function stopAuto() {
      if (timer) {
        clearInterval(timer);
        timer = null;
      }
    }

    $('#kb-hero-next').on('click', function () {
      goTo(current + 1);
      startAuto();
    });
    $('#kb-hero-prev').on('click', function () {
      goTo(current - 1);
      startAuto();
    });
    $dots.on('click', function () {
      goTo(parseInt($(this).data('slide'), 10) || 0);
      startAuto();
    });

    $slider.on('mouseenter', stopAuto).on('mouseleave', startAuto);
    startAuto();
  }

  /* ========================================================================
     9. Auto-Sliding Couples & Valentine's T-Shirts Carousel
     ======================================================================== */
  function initValentineAutoCarousel() {
    var viewport = document.getElementById('kb-val-viewport');
    if (!viewport) return;

    var step = 285;
    var paused = false;

    function slideBy(delta) {
      var maxScroll = viewport.scrollWidth - viewport.clientWidth;
      if (maxScroll <= 10) return;
      if (delta > 0 && viewport.scrollLeft >= maxScroll - 12) {
        viewport.scrollTo({ left: 0, behavior: 'smooth' });
      } else if (delta < 0 && viewport.scrollLeft <= 12) {
        viewport.scrollTo({ left: maxScroll, behavior: 'smooth' });
      } else {
        viewport.scrollBy({ left: delta, behavior: 'smooth' });
      }
    }

    $('#kb-val-next').on('click', function () { slideBy(step); });
    $('#kb-val-prev').on('click', function () { slideBy(-step); });

    $(viewport)
      .on('mouseenter touchstart', function () { paused = true; })
      .on('mouseleave touchend', function () { paused = false; });

    setInterval(function () {
      if (!paused) slideBy(step);
    }, 3600);
  }

  /* ========================================================================
     10. Floating WhatsApp Chat Widget + 15-Second Auto Popup (084 283 9292)
     ======================================================================== */
  function initWhatsAppPopup() {
    var $popup = $('#kb-wa-popup');
    var $fab = $('#kb-wa-fab');
    if (!$popup.length || !$fab.length) return;

    var waNum = (typeof KhubuyConfig !== 'undefined' && KhubuyConfig.waNumber) ? KhubuyConfig.waNumber : '27842839292';
    var delaySec = (typeof KhubuyConfig !== 'undefined' && KhubuyConfig.waDelaySec >= 0) ? Number(KhubuyConfig.waDelaySec) : 15;

    function openWaUrl(msg) {
      var text = encodeURIComponent(msg || 'Hi Khubuy! I would like to chat from your website.');
      window.open('https://wa.me/' + waNum + '?text=' + text, '_blank', 'noopener');
    }

    $fab.on('click', function () {
      var isOpen = $popup.toggleClass('is-open').hasClass('is-open');
      $popup.attr('aria-hidden', isOpen ? 'false' : 'true');
    });

    $('#kb-wa-close').on('click', function () {
      $popup.removeClass('is-open').attr('aria-hidden', 'true');
      try { sessionStorage.setItem('kb_wa_dismissed', '1'); } catch (e) {}
    });

    $popup.on('click', '.kb-wa-chip', function () {
      openWaUrl($(this).data('msg'));
    });

    $('#kb-wa-form').on('submit', function (e) {
      e.preventDefault();
      var val = $.trim($('#kb-wa-input').val());
      openWaUrl(val || 'Hi Khubuy! I need help from your website.');
    });

    // Auto-open popup after 15 seconds (once per browser session)
    var alreadyShown = false;
    try { alreadyShown = sessionStorage.getItem('kb_wa_dismissed') === '1'; } catch (e) {}
    if (!alreadyShown && delaySec > 0) {
      setTimeout(function () {
        if (!$popup.hasClass('is-open')) {
          $popup.addClass('is-open').attr('aria-hidden', 'false');
          try { sessionStorage.setItem('kb_wa_dismissed', '1'); } catch (e) {}
        }
      }, delaySec * 1000);
    }
  }

  /* ========================================================================
     11. Contact Page AJAX Form ([khubuy_contact_form])
     ======================================================================== */
  function initContactForm() {
    var $cForm = $('#kb-contact-form');
    if (!$cForm.length) return;
    $cForm.on('submit', function (e) {
      e.preventDefault();
      var $btn = $('#kb-contact-submit');
      var $fb = $('#kb-contact-feedback');
      $btn.prop('disabled', true).text('Sending...');
      $fb.removeClass('is-success is-error').text('');

      var data = $cForm.serializeArray();
      data.push({ name: 'action', value: 'khubuy_submit_contact' });
      data.push({ name: 'nonce', value: KhubuyConfig.nonce });

      $.post(KhubuyConfig.ajaxUrl, data, function (res) {
        if (res && res.success) {
          $fb.addClass('is-success').text(res.data.message);
          $cForm[0].reset();
        } else {
          $fb.addClass('is-error').text((res && res.data && res.data.message) || 'Could not send message. Please WhatsApp 084 283 9292.');
        }
      }).always(function () {
        $btn.prop('disabled', false).html('Send Message &rarr;');
      });
    });
  }
})(jQuery);

(function ($) {
  'use strict';

  function escapeHtml(str) {
    return String(str || '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  window.showStoreToast = function (msg) {
    var toast = document.getElementById('storeToastContainer');
    if (!toast) {
      toast = document.createElement('div');
      toast.id = 'storeToastContainer';
      toast.className = 'store-toast-container';
      document.body.appendChild(toast);
    }
    toast.innerHTML = '<i class="fas fa-check-circle" style="color:#10B981; font-size:18px;"></i> <span>' + escapeHtml(msg) + '</span>';
    toast.classList.add('show');
    clearTimeout(window.storeToastTimer);
    window.storeToastTimer = setTimeout(function () {
      toast.classList.remove('show');
    }, 3200);
  };

  window.toggleNavSearch = function (forceState) {
    var dropdown = document.getElementById('navSearchDropdown');
    var btn = document.getElementById('navSearchToggleBtn');
    var input = document.getElementById('dropdownNavSearchInput');
    if (!dropdown) return;
    var isOpen = dropdown.classList.contains('open');
    var shouldOpen = typeof forceState === 'boolean' ? forceState : !isOpen;
    if (shouldOpen) {
      dropdown.classList.add('open');
      if (btn) btn.classList.add('active');
      setTimeout(function () { if (input) input.focus(); }, 150);
    } else {
      dropdown.classList.remove('open');
      if (btn) btn.classList.remove('active');
    }
  };

  window.openCartDrawer = function () {
    if (typeof window.toggleNavSearch === 'function') {
      window.toggleNavSearch(false);
    }
    var drawer = document.getElementById('cartDrawer');
    var overlay = document.getElementById('cartDrawerOverlay');
    if (drawer && overlay) {
      drawer.classList.add('active');
      overlay.classList.add('active');
      document.body.style.overflow = 'hidden';
    }
  };

  window.closeCartDrawer = function () {
    var drawer = document.getElementById('cartDrawer');
    var overlay = document.getElementById('cartDrawerOverlay');
    if (drawer && overlay) {
      drawer.classList.remove('active');
      overlay.classList.remove('active');
      document.body.style.overflow = '';
    }
  };

  window.openMobileDrawer = function () {
    var drawer = document.getElementById('mobileMenuDrawer');
    var overlay = document.getElementById('mobileMenuOverlay');
    if (drawer && overlay) {
      drawer.classList.add('active');
      overlay.classList.add('active');
      document.body.style.overflow = 'hidden';
    }
  };

  window.closeMobileDrawer = function () {
    var drawer = document.getElementById('mobileMenuDrawer');
    var overlay = document.getElementById('mobileMenuOverlay');
    if (drawer && overlay) {
      drawer.classList.remove('active');
      overlay.classList.remove('active');
      document.body.style.overflow = '';
    }
  };

  var _hintTimer = null;
  window.showCartHint = function () {
    var cartBtn = document.getElementById('navCartBtn');
    var hint = document.getElementById('cartHintTooltip');
    if (!cartBtn || !hint) return;
    hint.style.display = 'flex';
    var cartRect = cartBtn.getBoundingClientRect();
    hint.style.left = Math.max(8, Math.min(cartRect.right + 12, window.innerWidth - 240)) + 'px';
    hint.style.top = Math.max(8, cartRect.top + cartRect.height / 2 - 22) + 'px';
    hint.style.opacity = '1';
    if (_hintTimer) clearTimeout(_hintTimer);
    _hintTimer = setTimeout(window.hideCartHint, 5000);
  };

  window.hideCartHint = function () {
    var hint = document.getElementById('cartHintTooltip');
    if (!hint) return;
    hint.style.opacity = '0';
    if (_hintTimer) { clearTimeout(_hintTimer); _hintTimer = null; }
    setTimeout(function () {
      if (hint.style.opacity === '0') hint.style.display = 'none';
    }, 350);
  };

  window.closeLiveReviewPopup = function () {
    var popup = document.getElementById('liveReviewPopup');
    if (popup) popup.classList.remove('active');
  };

  // Activation Guide Tabs + Hash Deep-Linking (#receiver, #lg-samsung, ...)
  window.switchGuideTab = function (target) {
    if (!target) return;
    var cards = document.querySelectorAll('.act-device-card');
    var panels = document.querySelectorAll('.act-panel');
    var targetPanel = document.getElementById('panel-' + target);
    if (!targetPanel) return;

    cards.forEach(function (c) {
      c.classList.toggle('active', c.getAttribute('data-target') === target);
    });
    panels.forEach(function (p) {
      p.classList.toggle('active', p.id === 'panel-' + target);
    });
  };

  // WooCommerce AJAX Add to Cart Handler for SONIX product cards
  window.sonixWcAddToCart = function (formEl, btn) {
    if (!formEl || !window.sonixWpData) return;
    var productId = formEl.getAttribute('data-product-id');
    if (!productId) return;

    var origHTML = btn ? (btn.getAttribute('data-orig-html') || btn.innerHTML) : '';
    if (btn) {
      btn.setAttribute('data-orig-html', origHTML);
      btn.disabled = true;
      btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> <span>' + escapeHtml(sonixWpData.i18n.adding) + '</span>';
    }

    var endpoint = sonixWpData.wcAjaxUrl
      ? sonixWpData.wcAjaxUrl.replace('%%endpoint%%', 'add_to_cart')
      : '';

    if (!endpoint) {
      formEl.submit();
      return;
    }

    $.post(endpoint, { product_id: productId, quantity: 1 })
      .done(function (response) {
        if (response && response.error && response.product_url) {
          window.location.href = response.product_url;
          return;
        }
        if (response && response.fragments) {
          $.each(response.fragments, function (selector, html) {
            $(selector).replaceWith(html);
          });
        }
        $(document.body).trigger('added_to_cart', [response.fragments || {}, response.cart_hash || '', $(btn)]);
        window.showCartHint();
        window.showStoreToast(sonixWpData.i18n.addedToCart);

        if (btn) {
          btn.innerHTML = '<i class="fas fa-check"></i> <span>' + escapeHtml(sonixWpData.i18n.added) + '</span>';
          setTimeout(function () {
            btn.innerHTML = origHTML;
            btn.disabled = false;
          }, 1800);
        }
      })
      .fail(function () {
        if (btn) {
          btn.innerHTML = origHTML;
          btn.disabled = false;
        }
        window.showStoreToast(sonixWpData.i18n.addError);
      });
  };

  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
      window.closeCartDrawer();
      window.closeMobileDrawer();
      window.toggleNavSearch(false);
    }
  });

  document.addEventListener('DOMContentLoaded', function () {
    // Support hash navigation on Activation Guide page
    if (window.location.hash && document.querySelector('.act-guide-wrap')) {
      var target = window.location.hash.replace('#', '');
      window.switchGuideTab(target);
    }

    // WooCommerce Cart Fragment Sync Hooks (when items removed or updated natively)
    $(document.body).on('removed_from_cart added_to_cart wc_fragments_refreshed', function (event, fragments) {
      if (fragments && typeof fragments === 'object') {
        $.each(fragments, function (selector, html) {
          if (selector === '#navCartCount' || selector === '#drawerCartBadge' || selector === '#cartDrawerContent') {
            $(selector).replaceWith(html);
          }
        });
      }
    });

    // Subtle Live Review Popup reveal on homepage
    var popup = document.getElementById('liveReviewPopup');
    if (popup) {
      setTimeout(function () {
        popup.classList.add('active');
      }, 3500);
    }
  });
})(jQuery);

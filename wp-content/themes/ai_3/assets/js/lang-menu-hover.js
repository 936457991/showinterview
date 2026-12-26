/**
 * Language menu hardening:
 * - Click/tap to pin open (mobile + desktop)
 * - Click outside / ESC to close
 * - No dependency on jQuery
 */
(function () {
  function ready(fn) {
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', fn, { once: true });
    else fn();
  }

  ready(function () {
    function getDirectSubmenu(item) {
      return item ? item.querySelector(':scope > .sub-menu') : null;
    }

    function submenuLooksLikeLanguageMenu(submenu) {
      return !!(
        submenu &&
        (
          submenu.querySelector('.trp-language-switcher-container') ||
          submenu.querySelector('.menu-item-object-language_switcher') ||
          submenu.querySelector('.menu-item-type-language_switcher') ||
          submenu.querySelector('.current-language-menu-item') ||
          submenu.querySelector('.trp-ls-language-name') ||
          submenu.querySelector('[hreflang]')
        )
      );
    }

    function findLanguageMenuItem() {
      var selectors = [
        '#menus #menu-item-733',
        '#menus li.trp-language-switcher-container',
        '#menus li.menu-item-object-language_switcher',
        '#menus li.menu-item-type-language_switcher',
        '#menus li.lang-item'
      ];

      for (var i = 0; i < selectors.length; i++) {
        var match = document.querySelector(selectors[i]);
        if (getDirectSubmenu(match)) return match;
      }

      var candidates = document.querySelectorAll('#menus li');
      for (var j = 0; j < candidates.length; j++) {
        var item = candidates[j];
        var submenu = getDirectSubmenu(item);
        if (!submenu) continue;

        var link = item.querySelector(':scope > a, :scope > span > a');
        var text = link ? link.textContent.replace(/\s+/g, ' ').trim().toLowerCase() : '';
        if (
          text === 'language' ||
          submenuLooksLikeLanguageMenu(submenu)
        ) {
          return item;
        }
      }

      return null;
    }

    var li = findLanguageMenuItem();
    if (!li) return;
    li.classList.add('pk-lang-menu');

    var trigger = li.querySelector(':scope > a, :scope > span > a');
    var submenu = getDirectSubmenu(li);
    if (!trigger || !submenu) return;

    var closeTimer = null;
    var pinned = false;
    var header = document.getElementById('header');
    var hoverCloseDelay = 1400;
    submenu.classList.add('pk-lang-portal');
    document.body.appendChild(submenu);

    function clamp(n, min, max) {
      return Math.max(min, Math.min(max, n));
    }

    function updatePortalTop() {
      // Keep submenu vertically aligned with the trigger, even when the right sidebar scrolls.
      var tr = trigger.getBoundingClientRect();
      var sr = submenu.getBoundingClientRect();
      var half = Math.max(0, sr.height / 2);
      var desired = tr.top + tr.height / 2;
      var top = clamp(desired, 12 + half, window.innerHeight - 12 - half);
      var navWidth = parseFloat(getComputedStyle(document.documentElement).getPropertyValue('--pk-nav-w')) || 200;
      document.documentElement.style.setProperty('--pk-lang-top', Math.round(top) + 'px');
      document.documentElement.style.setProperty('--pk-lang-right', Math.max(0, navWidth - 2) + 'px');
    }

    function setOpen(open) {
      li.classList.toggle('pk-lang-open', open);
      submenu.classList.toggle('pk-lang-open', open);
      try {
        trigger.setAttribute('aria-expanded', open ? 'true' : 'false');
      } catch (e) {}
      if (open) updatePortalTop();
    }

    function scheduleClose(delayMs) {
      if (closeTimer) window.clearTimeout(closeTimer);
      closeTimer = window.setTimeout(function () {
        if (!pinned) setOpen(false);
      }, delayMs);
    }

    function cancelClose() {
      if (closeTimer) window.clearTimeout(closeTimer);
      closeTimer = null;
    }

    // Initial a11y state
    trigger.setAttribute('aria-haspopup', 'true');
    trigger.setAttribute('aria-expanded', 'false');

    // Toggle on click/tap
    trigger.addEventListener('click', function (e) {
      // Prevent "#" navigation and allow toggle behavior
      e.preventDefault();
      e.stopPropagation();
      pinned = !pinned;
      if (pinned) {
        cancelClose();
        setOpen(true);
      } else {
        // Give hover users enough time to move from the fixed sidebar to the flyout.
        scheduleClose(hoverCloseDelay);
      }
    });

    // Keep open when clicking inside submenu
    submenu.addEventListener('click', function (e) {
      e.stopPropagation();
    });

    // Desktop hover: keep open, close with a small delay (requested: don't disappear too fast)
    li.addEventListener('mouseenter', function () {
      cancelClose();
      updatePortalTop();
      setOpen(true);
    });
    li.addEventListener('mouseleave', function () {
      if (!pinned) scheduleClose(hoverCloseDelay);
    });

    submenu.addEventListener('mouseenter', function () {
      cancelClose();
      setOpen(true);
    });
    submenu.addEventListener('mouseleave', function () {
      if (!pinned) scheduleClose(hoverCloseDelay);
    });

    // Keep the portal aligned on resize and when the sidebar scrolls.
    window.addEventListener('resize', function () {
      if (li.classList.contains('pk-lang-open')) updatePortalTop();
    });
    if (header) {
      header.addEventListener('scroll', function () {
        if (li.classList.contains('pk-lang-open')) updatePortalTop();
      }, { passive: true });
    }

    // Close when clicking outside
    document.addEventListener('click', function () {
      pinned = false;
      setOpen(false);
    });

    // Close on ESC
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') {
        pinned = false;
        setOpen(false);
      }
    });
  });
})();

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
    var li = document.getElementById('menu-item-733');
    if (!li) return;

    var trigger = li.querySelector(':scope > a');
    var submenu = li.querySelector(':scope > .sub-menu');
    if (!trigger || !submenu) return;

    var closeTimer = null;
    var pinned = false;
    var header = document.getElementById('header');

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
      document.documentElement.style.setProperty('--pk-lang-top', Math.round(top) + 'px');
    }

    function setOpen(open) {
      li.classList.toggle('pk-lang-open', open);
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
        // Give a short grace period so it doesn't feel "snappy"
        scheduleClose(220);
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
      if (!pinned) scheduleClose(220);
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



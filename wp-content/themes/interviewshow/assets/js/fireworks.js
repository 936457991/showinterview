(function () {
  "use strict";

  // Respect system preference and reduce motion for performance/UX.
  var reduceMotion = false;
  try {
    reduceMotion = window.matchMedia && window.matchMedia("(prefers-reduced-motion: reduce)").matches;
  } catch (e) {}
  if (reduceMotion) return;

  // Avoid double-binding under PJAX/InstantClick or duplicate script loads.
  if (window.__pk_click_fx_bound) return;
  window.__pk_click_fx_bound = true;

  function onReady(fn) {
    if (document.readyState === "complete" || document.readyState === "interactive") fn();
    else document.addEventListener("DOMContentLoaded", fn, { once: true });
  }

  onReady(function () {
    // If the theme setting is turned off, we expose a simple guard by data-attr (optional).
    // (The PHP enqueue is the main guard; this is just defensive.)
    if (document.documentElement && document.documentElement.getAttribute("data-pk-fireworks") === "0") {
      return;
    }

    function isDarkNow() {
      try {
        return !!(document.body && document.body.classList && document.body.classList.contains("puock-dark"));
      } catch (e) {
        return false;
      }
    }

    // Light theme: fireworks are hard to see and the canvas fade can reduce readability.
    // Use a clean "tech ripple pulse" instead. We switch dynamically based on current mode.
    var styleId = "pk-click-pulse-style";
    function ensurePulseStyle() {
      if (document.getElementById(styleId)) return;
      var style = document.createElement("style");
      style.id = styleId;
      style.textContent =
        ".pk-click-pulse{position:fixed;left:0;top:0;width:18px;height:18px;transform:translate(-50%,-50%) scale(.4);border-radius:999px;pointer-events:none;z-index:999999;opacity:0;}" +
        ".pk-click-pulse::before{content:\"\";position:absolute;inset:-6px;border-radius:999px;border:2px solid rgba(45,123,255,.72);box-shadow:0 0 0 1px rgba(0,209,255,.22),0 10px 24px rgba(45,123,255,.18);}" +
        ".pk-click-pulse::after{content:\"\";position:absolute;inset:-10px;border-radius:999px;background:radial-gradient(closest-side,rgba(0,209,255,.18),rgba(124,58,237,.12),transparent 72%);filter:blur(6px);opacity:.9;}" +
        ".pk-click-pulse.pk-on{animation:pkPulse 520ms ease-out 1;}" +
        "@keyframes pkPulse{0%{opacity:0;transform:translate(-50%,-50%) scale(.35);}10%{opacity:1;}100%{opacity:0;transform:translate(-50%,-50%) scale(8.8);}}";
      document.head.appendChild(style);
    }

    var last = 0;
    function pulseAt(x, y) {
      var now = Date.now();
      if (now - last < 280) return; // avoid double-fire (touchstart + click)
      last = now;
      ensurePulseStyle();
      var el = document.createElement("span");
      el.className = "pk-click-pulse";
      el.style.left = x + "px";
      el.style.top = y + "px";
      document.body.appendChild(el);
      // next tick to ensure animation triggers
      requestAnimationFrame(function () {
        el.classList.add("pk-on");
      });
      el.addEventListener("animationend", function () {
        if (el && el.parentNode) el.parentNode.removeChild(el);
      });
      // safety cleanup
      setTimeout(function () {
        if (el && el.parentNode) el.parentNode.removeChild(el);
      }, 1200);
    }

    // Fireworks (dark mode) — created lazily to keep light mode clean.
    var canvas = null;
    var ctx = null;
    var dpr = Math.max(1, Math.min(2, window.devicePixelRatio || 1));
    var colors = ["#1c60f3", "#22d3ee", "#ff4d8d", "#f59e0b", "#22c55e", "#a78bfa"];
    var particles = [];
    var rafId = 0;
    var lastTs = 0;

    function ensureCanvas() {
      if (canvas && ctx) return true;
      canvas = document.createElement("canvas");
      canvas.className = "pk-fireworks-canvas";
      canvas.setAttribute("aria-hidden", "true");
      ctx = canvas.getContext("2d", { alpha: true });
      if (!ctx) return false;
      document.body.appendChild(canvas);
      resize();
      window.addEventListener("resize", resize, { passive: true });
      return true;
    }

    function resize() {
      if (!canvas || !ctx) return;
      var w = window.innerWidth || document.documentElement.clientWidth || 0;
      var h = window.innerHeight || document.documentElement.clientHeight || 0;
      canvas.width = Math.floor(w * dpr);
      canvas.height = Math.floor(h * dpr);
      canvas.style.width = w + "px";
      canvas.style.height = h + "px";
      ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
    }

    function rand(min, max) {
      return min + Math.random() * (max - min);
    }

    function burst(x, y, power) {
      if (!ensureCanvas()) return;
      power = power || 1;
      var count = Math.floor(26 * power);
      for (var i = 0; i < count; i++) {
        var angle = Math.random() * Math.PI * 2;
        var speed = rand(2.5, 6.5) * power;
        particles.push({
          x: x,
          y: y,
          vx: Math.cos(angle) * speed,
          vy: Math.sin(angle) * speed - rand(0, 2.2),
          g: rand(0.06, 0.11) * power,
          r: rand(1.2, 2.2) * (1 / power + 0.7),
          a: 1,
          da: rand(0.012, 0.02),
          c: colors[(Math.random() * colors.length) | 0],
        });
      }
      showCanvas(true);
      start();
    }

    function showCanvas(show) {
      if (!canvas) return;
      canvas.style.display = show ? "" : "none";
      if (!show) {
        particles.length = 0;
        stop();
      }
    }

    function start() {
      if (rafId) return;
      lastTs = 0;
      rafId = requestAnimationFrame(tick);
    }

    function stop() {
      if (!rafId) return;
      cancelAnimationFrame(rafId);
      rafId = 0;
      lastTs = 0;
      if (ctx && canvas) ctx.clearRect(0, 0, canvas.width, canvas.height);
    }

    function tick(ts) {
      rafId = requestAnimationFrame(tick);
      if (!ctx || !canvas) return;
      if (!lastTs) lastTs = ts;
      var dt = Math.min(32, ts - lastTs);
      lastTs = ts;

      // Clear with slight trailing for nicer effect without heavy blur.
      ctx.globalCompositeOperation = "source-over";
      ctx.fillStyle = "rgba(0,0,0,0.10)";
      ctx.fillRect(0, 0, canvas.width, canvas.height);

      ctx.globalCompositeOperation = "lighter";

      var alive = 0;
      for (var i = 0; i < particles.length; i++) {
        var p = particles[i];
        if (!p || p.a <= 0) continue;

        p.vy += p.g * (dt / 16);
        p.x += p.vx * (dt / 16);
        p.y += p.vy * (dt / 16);
        p.a -= p.da * (dt / 16);

        if (p.y > (window.innerHeight + 40) || p.x < -40 || p.x > (window.innerWidth + 40)) {
          p.a = 0;
          continue;
        }

        ctx.beginPath();
        ctx.fillStyle = p.c;
        ctx.globalAlpha = Math.max(0, Math.min(1, p.a));
        ctx.arc(p.x, p.y, p.r, 0, Math.PI * 2);
        ctx.fill();
        alive++;
      }

      // Compact array occasionally
      if (particles.length > 600) {
        particles = particles.filter(function (p) {
          return p && p.a > 0;
        });
      }

      // Stop when no particles remain (saves CPU)
      if (alive === 0) {
        particles.length = 0;
        stop();
        // Keep canvas hidden until next dark click (prevents light-mode overlay if user switches)
        showCanvas(false);
      }
    }

    // Trigger on click/touch — choose effect based on *current* mode, so switching is instant.
    function handlePointer(e) {
      if (e.target.closest?.("#header, #mobile-menu, .show-feedback")) return;
      // ignore right-click
      if (e && typeof e.button === "number" && e.button !== 0) return;
      var x = (e.touches && e.touches[0] ? e.touches[0].clientX : e.clientX) || 0;
      var y = (e.touches && e.touches[0] ? e.touches[0].clientY : e.clientY) || 0;
      if (isDarkNow()) {
        burst(x, y, 1);
      } else {
        showCanvas(false);
        pulseAt(x, y);
      }
    }

    document.addEventListener("click", handlePointer, { passive: true });
    document.addEventListener("touchstart", handlePointer, { passive: true });

    // A tiny welcome burst (once) — only if we're currently in dark mode.
    setTimeout(function () {
      if (!isDarkNow()) return;
      burst(Math.floor(window.innerWidth * 0.5), Math.floor(window.innerHeight * 0.25), 0.8);
    }, 650);
  });
})();



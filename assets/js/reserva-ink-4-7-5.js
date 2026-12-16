/* Reserva INK — motor de scroll ultra-fluido (inércia, trackpad/wheel, snap, marquee, progress bar) v5.6.1 */
(function () {
  'use strict';

  function clamp(v, lo, hi) {
    return Math.max(lo, Math.min(hi, v));
  }

  function init(section) {
    var viewport = section.querySelector('.cds-reserva__viewport');
    var track = section.querySelector('.cds-reserva__products');
    if (!viewport || !track || track.dataset.cdsReady === '1') return;

    var cards = Array.prototype.slice.call(track.querySelectorAll('.cds-reserva-card'));
    if (!cards.length) return;
    track.dataset.cdsReady = '1';

    var mode = section.dataset.scrollMode || 'smooth';
    if (mode === 'grid') {
      section.classList.add('is-at-start', 'is-at-end');
      return;
    }

    var stepMode = section.dataset.scrollStep || 'card';
    var prevBtns = Array.prototype.slice.call(section.querySelectorAll('.cds-reserva__nav--prev'));
    var nextBtns = Array.prototype.slice.call(section.querySelectorAll('.cds-reserva__nav--next'));
    var dotsWrap = section.querySelector('.cds-reserva__dots');
    var progressFill = section.querySelector('.cds-reserva__progress-fill');
    var counterEl = section.querySelector('.cds-reserva__counter');
    var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var autoplay = section.dataset.autoplay === '1' && !reduce;
    var interval = clamp(parseInt(section.dataset.interval, 10) || 5000, 2000, 12000);

    var step = 280;
    var perPage = 1;
    var maxScroll = 0;
    var totalPages = 1;
    var activePage = 0;
    var lastBuiltDots = -1;
    var timer = null;
    var marqueeRaf = null;
    var marqueeLast = 0;
    var scrollRaf = null;
    var hovered = false;
    var focused = false;
    var dragging = false;
    var inView = true;

    // Mouse drag com inércia/momentum real (sem interferir no swipe nativo touch)
    var mouseDown = false;
    var startX = 0;
    var startScroll = 0;
    var lastX = 0;
    var lastTime = 0;
    var velocity = 0;
    var suppressClick = false;
    var resetClickTimer = null;
    var inertiaRaf = null;

    function cancelInertia() {
      if (inertiaRaf !== null) {
        cancelAnimationFrame(inertiaRaf);
        inertiaRaf = null;
      }
    }

    function measure() {
      var style = window.getComputedStyle(track);
      var gap = parseFloat(style.columnGap || style.gap) || 0;
      var cardW = cards[0].getBoundingClientRect().width || 240;
      step = Math.max(1, cardW + gap);
      perPage = Math.max(1, Math.floor((viewport.clientWidth + gap + 2) / step));
      maxScroll = Math.max(0, viewport.scrollWidth - viewport.clientWidth);
      var stride = stepMode === 'page' ? Math.max(step, perPage * step) : step;
      totalPages = maxScroll > 6 ? Math.max(2, Math.ceil(maxScroll / stride) + 1) : 1;
      buildDots(totalPages);
      syncUI();
      return stride;
    }

    function buildDots(pages) {
      if (!dotsWrap) return;
      if (pages <= 1) {
        if (lastBuiltDots !== 0) {
          dotsWrap.innerHTML = '';
          lastBuiltDots = 0;
        }
        return;
      }
      var maxDots = Math.min(pages, 10);
      if (lastBuiltDots === maxDots) return;
      lastBuiltDots = maxDots;
      dotsWrap.innerHTML = '';
      for (var i = 0; i < maxDots; i++) {
        (function (dotIdx) {
          var btn = document.createElement('button');
          btn.type = 'button';
          btn.className = 'cds-reserva__dot';
          btn.setAttribute('role', 'tab');
          btn.setAttribute('aria-label', 'Ir para grupo ' + (dotIdx + 1));
          btn.addEventListener('click', function () {
            var ratio = maxDots > 1 ? dotIdx / (maxDots - 1) : 0;
            scrollToX(Math.round(ratio * maxScroll), false);
            play();
          });
          dotsWrap.appendChild(btn);
        })(i);
      }
    }

    function syncUI() {
      var x = viewport.scrollLeft;
      maxScroll = Math.max(0, viewport.scrollWidth - viewport.clientWidth);
      var atStart = x <= 4;
      var atEnd = maxScroll <= 4 || x >= maxScroll - 4;
      section.classList.toggle('is-at-start', atStart);
      section.classList.toggle('is-at-end', atEnd);
      section.classList.toggle('is-scrollable', maxScroll > 6);

      for (var i = 0; i < prevBtns.length; i++) {
        prevBtns[i].disabled = maxScroll <= 6;
      }
      for (var j = 0; j < nextBtns.length; j++) {
        nextBtns[j].disabled = maxScroll <= 6;
      }

      var ratio = maxScroll > 0 ? clamp(x / maxScroll, 0, 1) : 0;
      if (progressFill) {
        var minPct = Math.max(12, Math.min(100, Math.round((viewport.clientWidth / Math.max(1, viewport.scrollWidth)) * 100)));
        var pct = maxScroll > 0 ? (minPct + (100 - minPct) * ratio) : 100;
        progressFill.style.width = pct.toFixed(1) + '%';
      }

      activePage = totalPages > 1 ? Math.round(ratio * (totalPages - 1)) : 0;
      if (dotsWrap && dotsWrap.children.length) {
        var count = dotsWrap.children.length;
        var activeDot = Math.round(ratio * (count - 1));
        for (var k = 0; k < count; k++) {
          var on = k === activeDot;
          dotsWrap.children[k].classList.toggle('is-active', on);
          dotsWrap.children[k].setAttribute('aria-selected', on ? 'true' : 'false');
        }
      }

      if (counterEl) {
        if (totalPages > 1) {
          counterEl.textContent = (activePage + 1) + ' / ' + totalPages;
          counterEl.hidden = false;
        } else {
          counterEl.hidden = true;
        }
      }
    }

    function scrollToX(targetX, instant) {
      cancelInertia();
      var dest = clamp(targetX, 0, maxScroll);
      if (instant || reduce) {
        viewport.scrollLeft = dest;
        syncUI();
        return;
      }
      try {
        viewport.scrollTo({ left: dest, behavior: 'smooth' });
      } catch (e) {
        viewport.scrollLeft = dest;
      }
    }

    function move(dir) {
      var stride = measure();
      if (maxScroll <= 6) return;
      var x = viewport.scrollLeft;
      if (dir > 0 && x >= maxScroll - 8) {
        scrollToX(0, false);
      } else if (dir < 0 && x <= 8) {
        scrollToX(maxScroll, false);
      } else {
        var target = x + dir * stride;
        // Encaixa no card mais próximo para nunca cortar camisa pela metade
        if (target > 10 && target < maxScroll - 10) {
          target = Math.round(target / step) * step;
        }
        scrollToX(target, false);
      }
    }

    // ── Modo Marquee (esteira contínua suave) ──
    function stopMarquee() {
      if (marqueeRaf !== null) {
        cancelAnimationFrame(marqueeRaf);
        marqueeRaf = null;
      }
    }

    function startMarquee() {
      stopMarquee();
      if (mode !== 'marquee' || reduce || !inView || hovered || focused || dragging || document.hidden || maxScroll <= 6) {
        return;
      }
      marqueeLast = performance.now();
      var pxPerSec = Math.max(24, Math.min(72, Math.round(280000 / Math.max(2000, interval))));
      var tick = function (now) {
        if (mode !== 'marquee' || !inView || hovered || focused || dragging || document.hidden) {
          marqueeRaf = null;
          return;
        }
        var dt = Math.min(0.05, (now - marqueeLast) / 1000);
        marqueeLast = now;
        var nextX = viewport.scrollLeft + pxPerSec * dt;
        if (nextX >= maxScroll - 1) {
          viewport.scrollLeft = 0;
        } else {
          viewport.scrollLeft = nextX;
        }
        syncUI();
        marqueeRaf = requestAnimationFrame(tick);
      };
      marqueeRaf = requestAnimationFrame(tick);
    }

    function stop() {
      if (timer !== null) {
        clearInterval(timer);
        timer = null;
      }
      stopMarquee();
    }

    function play() {
      stop();
      if (mode === 'marquee') {
        startMarquee();
        return;
      }
      if (autoplay && inView && !hovered && !focused && !dragging && !document.hidden && maxScroll > 6) {
        timer = setInterval(function () { move(1); }, interval);
      }
    }

    for (var pb = 0; pb < prevBtns.length; pb++) {
      prevBtns[pb].addEventListener('click', function () { move(-1); play(); });
    }
    for (var nb = 0; nb < nextBtns.length; nb++) {
      nextBtns[nb].addEventListener('click', function () { move(1); play(); });
    }

    // Sincroniza UI a 60fps durante scroll nativo (touch/trackpad/wheel)
    viewport.addEventListener('scroll', function () {
      if (scrollRaf !== null) return;
      scrollRaf = requestAnimationFrame(function () {
        scrollRaf = null;
        syncUI();
      });
    }, { passive: true });

    // Suporte a Shift+Scroll ou roda horizontal do trackpad/mouse
    viewport.addEventListener('wheel', function (e) {
      if (maxScroll <= 6) return;
      if (e.shiftKey && Math.abs(e.deltaY) > Math.abs(e.deltaX)) {
        e.preventDefault();
        cancelInertia();
        viewport.scrollLeft += e.deltaY * 1.15;
        play();
      } else if (Math.abs(e.deltaX) > Math.abs(e.deltaY) && Math.abs(e.deltaX) > 2) {
        cancelInertia();
        play();
      }
    }, { passive: false });

    // Arraste com mouse no desktop + inércia suave com snap ao soltar
    viewport.addEventListener('mousedown', function (e) {
      if (e.button !== 0 || maxScroll <= 6) return;
      cancelInertia();
      mouseDown = true;
      dragging = false;
      startX = e.clientX;
      lastX = e.clientX;
      lastTime = performance.now();
      startScroll = viewport.scrollLeft;
      velocity = 0;
      stop();
    });

    window.addEventListener('mousemove', function (e) {
      if (!mouseDown) return;
      var dx = e.clientX - startX;
      if (!dragging && Math.abs(dx) > 6) {
        dragging = true;
        suppressClick = true;
        section.classList.add('is-dragging');
      }
      if (!dragging) return;
      e.preventDefault();
      var now = performance.now();
      var dt = Math.max(1, now - lastTime);
      velocity = (lastX - e.clientX) / dt; // px/ms
      lastX = e.clientX;
      lastTime = now;
      viewport.scrollLeft = clamp(startScroll - dx, 0, maxScroll);
      syncUI();
    });

    function endMouseDrag() {
      if (!mouseDown) return;
      mouseDown = false;
      if (dragging) {
        dragging = false;
        section.classList.remove('is-dragging');
        // Aplica inércia suave e encaixa no card mais próximo
        var projected = viewport.scrollLeft + velocity * 260;
        var snapped = clamp(Math.round(projected / step) * step, 0, maxScroll);
        scrollToX(snapped, false);
        clearTimeout(resetClickTimer);
        resetClickTimer = setTimeout(function () { suppressClick = false; }, 180);
      }
      play();
    }

    window.addEventListener('mouseup', endMouseDrag);
    viewport.addEventListener('dragstart', function (e) { e.preventDefault(); });
    viewport.addEventListener('click', function (e) {
      if (suppressClick) {
        e.preventDefault();
        e.stopImmediatePropagation();
        suppressClick = false;
      }
    }, true);

    // Pausa autoplay enquanto o usuário desliza com o dedo no celular
    viewport.addEventListener('touchstart', function () { dragging = true; stop(); }, { passive: true });
    viewport.addEventListener('touchend', function () { dragging = false; play(); }, { passive: true });
    viewport.addEventListener('touchcancel', function () { dragging = false; play(); }, { passive: true });

    track.addEventListener('keydown', function (e) {
      if (e.key !== 'ArrowLeft' && e.key !== 'ArrowRight') return;
      e.preventDefault();
      move(e.key === 'ArrowRight' ? 1 : -1);
      play();
    });

    section.addEventListener('mouseenter', function () { hovered = true; stop(); });
    section.addEventListener('mouseleave', function () { hovered = false; play(); });
    section.addEventListener('focusin', function () { focused = true; stop(); });
    section.addEventListener('focusout', function (e) {
      if (e.relatedTarget && section.contains(e.relatedTarget)) return;
      focused = false;
      play();
    });
    document.addEventListener('visibilitychange', play);

    if (window.IntersectionObserver) {
      var io = new IntersectionObserver(function (entries) {
        if (entries[0]) {
          inView = entries[0].isIntersecting;
          if (inView) play();
          else stop();
        }
      }, { threshold: 0.12 });
      io.observe(section);
    }

    var rRaf = null;
    function onResize() {
      if (rRaf !== null) cancelAnimationFrame(rRaf);
      rRaf = requestAnimationFrame(function () {
        rRaf = null;
        measure();
        play();
      });
    }
    if (window.ResizeObserver) {
      new ResizeObserver(onResize).observe(viewport);
    } else {
      window.addEventListener('resize', onResize, { passive: true });
    }

    measure();
    play();
  }

  function boot() {
    var homeStores = document.querySelectorAll('section.cds-reserva.cds-reserva--ctx-home');
    for (var i = 1; i < homeStores.length; i++) {
      homeStores[i].remove();
    }
    var stores = document.querySelectorAll('section.cds-reserva');
    for (var j = 0; j < stores.length; j++) {
      init(stores[j]);
    }
  }

  window.cdsReservaInit = boot;
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot);
  else boot();
})();

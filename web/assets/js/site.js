// MGB Custom Homes — public site. Everything works without this file; it only adds polish.
(function () {
  'use strict';

  // Mobile menu: a native <details>. Close it on Escape, on a wide screen and when coming back with the Back button.
  var menu = document.querySelector('details.mnav');
  if (menu) {
    var close = function () { menu.open = false; };
    window.addEventListener('pageshow', function (e) { if (e.persisted) close(); });
    window.addEventListener('keydown', function (e) { if (e.key === 'Escape') close(); });
    window.matchMedia('(min-width:1024px)').addEventListener('change', function (e) { if (e.matches) close(); });
  }

  // Home cover: as the pinned cover scrolls away, the logo travels into the header and the phrase lifts and fades.
  var home = document.querySelector('.home');
  var track = home && home.querySelector('.cover-track');
  var stage = home && home.querySelector('.cover');
  if (track && stage) {
    var logo = stage.querySelector('.cover__logo');
    var say = stage.querySelector('.cover__say');
    var cue = stage.querySelector('.cover__cue');
    var frame = 0;
    // Browsers that tie animations to the scroll position do all of this in CSS; this script then only ends the intro.
    var native = !!(window.CSS && CSS.supports && CSS.supports('animation-timeline: scroll()') && CSS.supports('animation-range: 0px 100px')) &&
      window.matchMedia('(prefers-reduced-motion: no-preference)').matches;
    // how much the logo shrinks on its way to the header: a plain number, which CSS cannot work out from two lengths
    var measure = function () {
      var wide = logo.firstElementChild.offsetWidth;
      var docked = parseFloat(getComputedStyle(home).getPropertyValue('--dock-w'));
      if (wide && docked) logo.style.setProperty('--ls', (docked / wide).toFixed(4));
    };
    // The opening text can be edited and is longer in Spanish: make it smaller until it clears the scroll line below it.
    var fit = function () {
      say.style.fontSize = '';
      var size = parseFloat(getComputedStyle(say).fontSize);
      while (size > 15 && say.offsetTop + say.offsetHeight > cue.offsetTop - 28) {
        size -= 0.5;
        say.style.fontSize = size + 'px';
      }
    };
    var update = function () {
      frame = 0;
      var t = track.getBoundingClientRect();
      var s = stage.getBoundingClientRect();
      var span = t.height - s.height;
      var p = span > 0 ? Math.min(1, Math.max(0, (s.top - t.top) / span)) : 0; // 0 at the top, 1 when the cover is gone
      if (!native) {
        var until = function (k) { return Math.min(1, p / k).toFixed(4); };
        // each value is set on the one element that uses it, so a scroll frame restyles three elements, not the page
        logo.style.setProperty('--q', until(0.6));
        say.style.setProperty('--up', until(0.75));
        say.style.setProperty('--out', Math.min(1, Math.max(0, (p - 0.5) / 0.25)).toFixed(4));
        cue.style.setProperty('--cue', until(0.12));
      }
      if (p > 0.02) home.classList.add('is-skipped'); // scrolling ends the intro at once
    };
    var schedule = function () { if (!frame) frame = requestAnimationFrame(update); };
    document.addEventListener('scroll', schedule, { passive: true });
    window.addEventListener('resize', function () { measure(); fit(); schedule(); });
    if (document.fonts && document.fonts.ready) document.fonts.ready.then(fit); // the real typeface is wider or narrower than the stand-in
    measure();
    fit();
    update();

    // Clicking the logo plays the intro again.
    var replay = stage.querySelector('[data-replay]');
    if (replay) {
      replay.addEventListener('click', function () {
        home.classList.remove('is-skipped');
        home.classList.add('is-resetting');
        window.scrollTo({ top: 0, behavior: 'instant' });
        setTimeout(function () { home.classList.remove('is-resetting'); }, 80);
      });
    }
  }

  // Photo viewer: "View all photos" opens every photo of the home full screen, one at a time.
  var box = document.querySelector('dialog.lightbox');
  var openers = document.querySelectorAll('[data-lightbox]');
  if (box && box.showModal && openers.length) {
    var photos = JSON.parse(box.dataset.photos || '[]');
    var img = box.querySelector('img');
    var count = box.querySelector('.lightbox__count');
    var at = 0;
    var show = function (i) {
      at = (i + photos.length) % photos.length; // past the last photo comes the first
      var ph = photos[at];
      img.classList.add('is-loading');
      img.sizes = '100vw';
      img.srcset = ph.srcset;
      img.src = ph.src;
      img.alt = ph.alt;
      img.width = ph.w;
      img.height = ph.h;
      count.textContent = (at + 1) + ' / ' + photos.length;
      new Image().src = photos[(at + 1) % photos.length].src; // have the next one ready
    };
    var shown = function () { img.classList.remove('is-loading'); };
    img.addEventListener('load', shown);
    img.addEventListener('error', shown);
    if (photos.length) {
      openers.forEach(function (a) {
        a.addEventListener('click', function (e) { e.preventDefault(); show(0); box.showModal(); box.focus(); });
      });
      box.addEventListener('click', function (e) {
        var step = e.target.closest('[data-step]');
        if (step) show(at + Number(step.dataset.step));
        else if (e.target.closest('[data-close]') || !e.target.closest('img')) box.close(); // the X, or the dark area
      });
      box.addEventListener('keydown', function (e) {
        if (e.key === 'ArrowLeft') show(at - 1);
        if (e.key === 'ArrowRight') show(at + 1);
      });
      // on a phone, swipe sideways
      var startX = null;
      box.addEventListener('touchstart', function (e) { startX = e.touches.length === 1 ? e.touches[0].clientX : null; }, { passive: true });
      box.addEventListener('touchend', function (e) {
        if (startX === null) return;
        var dx = e.changedTouches[0].clientX - startX;
        startX = null;
        if (Math.abs(dx) > 50) show(at + (dx < 0 ? 1 : -1));
      });
    }
  }
})();

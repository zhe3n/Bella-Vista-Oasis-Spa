(function () {
  'use strict';

  var root = document.documentElement;
  var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  /* sticky nav shadow */
  var nav = document.querySelector('.cu-nav');
  if (nav) {
    var onScroll = function () { nav.classList.toggle('scrolled', window.scrollY > 8); };
    onScroll();
    window.addEventListener('scroll', onScroll, { passive: true });
  }

  /* smooth in-page scrolling */
  document.querySelectorAll('[data-scroll], .cu-nav--landing a[href*="landing.php#"]').forEach(function (a) {
    a.addEventListener('click', function (e) {
      var href = a.getAttribute('href') || '';
      var id = href.indexOf('#') > -1 ? href.slice(href.indexOf('#')) : '';
      var t = id.length > 1 ? document.querySelector(id) : null;
      if (!t) return;
      e.preventDefault();
      t.scrollIntoView({ behavior: reduce ? 'auto' : 'smooth', block: 'start' });
      if (history.replaceState) history.replaceState(null, '', id);
    });
  });

  /* close mobile menu after choosing a link */
  var navLinks = document.getElementById('cuNav');
  if (navLinks) {
    navLinks.addEventListener('click', function (e) {
      if (e.target.closest('a') && navLinks.classList.contains('open')) {
        navLinks.classList.remove('open');
        var tg = document.querySelector('.cu-nav-toggle');
        if (tg) tg.setAttribute('aria-expanded', 'false');
      }
    });
  }

  /* scroll reveal (content stays visible if JS or IntersectionObserver is unavailable) */
  var items = document.querySelectorAll('[data-reveal]');
  if (!items.length || reduce || !('IntersectionObserver' in window)) return;
  root.classList.add('lh-js');
  var io = new IntersectionObserver(function (entries) {
    entries.forEach(function (en) {
      if (en.isIntersecting) { en.target.classList.add('in'); io.unobserve(en.target); }
    });
  }, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });
  items.forEach(function (el) { io.observe(el); });

  /* highlight the nav link of the section in view (logged-out anchors) */
  var anchors = {};
  document.querySelectorAll('.cu-nav--landing .cu-nav-links a[href*="landing.php#"]').forEach(function (a) {
    anchors[a.getAttribute('href').split('#')[1]] = a;
  });
  var ids = Object.keys(anchors);
  if (ids.length) {
    var so = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) {
        if (!en.isIntersecting) return;
        ids.forEach(function (k) { anchors[k].classList.toggle('active', k === en.target.id); });
      });
    }, { rootMargin: '-45% 0px -50% 0px' });
    ids.forEach(function (k) { var s = document.getElementById(k); if (s) so.observe(s); });
  }
})();
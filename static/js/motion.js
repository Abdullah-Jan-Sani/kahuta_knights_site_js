(function () {
  'use strict';

  const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const finePointer = window.matchMedia('(hover: hover) and (pointer: fine)').matches;

  // 1. Scroll-triggered 3D reveal (also fixes existing .reveal elements such as footer)
  function initScrollReveals() {
    const autoTargets = document.querySelectorAll(
      '.stats-strip .stat, .section-heading, .core-card, .team-card, .timeline-item, ' +
      '.ranking-block, .contact-card, .athlete-stat-card, .athlete-panel, .athlete-highlights-panel, ' +
      '.tournament-countdown, .entry-pass-card'
    );

    autoTargets.forEach((el, idx) => {
      if (!el.classList.contains('reveal')) {
        el.classList.add('reveal', 'reveal-3d');
        const delayIdx = (idx % 4) + 1;
        el.classList.add('reveal-delay-' + delayIdx);
      }
    });

    const allReveals = document.querySelectorAll('.reveal');
    if (reducedMotion || !('IntersectionObserver' in window)) {
      allReveals.forEach(el => el.classList.add('visible'));
      return;
    }

    const observer = new IntersectionObserver(
      (entries, obs) => {
        entries.forEach(entry => {
          if (entry.isIntersecting) {
            entry.target.classList.add('visible');
            obs.unobserve(entry.target);
          }
        });
      },
      { threshold: 0.08, rootMargin: '0px 0px -32px 0px' }
    );

    allReveals.forEach(el => observer.observe(el));
  }

  // 2. Subtle pointer-driven 3D tilt + gold sheen on cards (desktop fine-pointer only)
  function initCardTilt() {
    if (reducedMotion || !finePointer) return;

    const tiltTargets = document.querySelectorAll(
      '.core-card, .team-card, .contact-card, .athlete-stat-card, .entry-pass-card, .tournament-countdown'
    );

    tiltTargets.forEach(card => {
      const isLarge = card.classList.contains('entry-pass-card') || card.classList.contains('tournament-countdown');
      const maxDeg = isLarge ? 3.5 : 6;
      let rafId = null;

      card.classList.add('tilt-3d');

      card.addEventListener('mousemove', event => {
        const rect = card.getBoundingClientRect();
        if (!rect.width || !rect.height) return;

        const px = (event.clientX - rect.left) / rect.width;
        const py = (event.clientY - rect.top) / rect.height;
        const rotateY = (px - 0.5) * (maxDeg * 2);
        const rotateX = (0.5 - py) * (maxDeg * 2);

        if (rafId) cancelAnimationFrame(rafId);
        rafId = requestAnimationFrame(() => {
          card.style.setProperty('--rx', rotateX.toFixed(2) + 'deg');
          card.style.setProperty('--ry', rotateY.toFixed(2) + 'deg');
          card.style.setProperty('--mx', (px * 100).toFixed(1) + '%');
          card.style.setProperty('--my', (py * 100).toFixed(1) + '%');
          card.classList.add('is-tilting');
        });
      });

      card.addEventListener('mouseleave', () => {
        if (rafId) cancelAnimationFrame(rafId);
        card.classList.remove('is-tilting');
        card.style.removeProperty('--rx');
        card.style.removeProperty('--ry');
      });
    });
  }

  // 3. Subtle 3D hero parallax on desktop
  function initHeroParallax() {
    if (reducedMotion || !finePointer) return;

    const hero = document.querySelector('.hero');
    const content = hero ? hero.querySelector('.hero-content') : null;
    const watermark = hero ? hero.querySelector('.hero-watermark') : null;
    if (!hero || !content) return;

    let rafId = null;

    hero.addEventListener('mousemove', event => {
      const rect = hero.getBoundingClientRect();
      if (!rect.width || !rect.height) return;
      const dx = (event.clientX - rect.left) / rect.width - 0.5;
      const dy = (event.clientY - rect.top) / rect.height - 0.5;

      if (rafId) cancelAnimationFrame(rafId);
      rafId = requestAnimationFrame(() => {
        content.style.transform =
          'perspective(1100px) rotateX(' + (-dy * 3).toFixed(2) + 'deg) rotateY(' + (dx * 4).toFixed(2) + 'deg) translateZ(8px)';
        if (watermark) {
          watermark.style.transform =
            'translate(calc(-50% + ' + (-dx * 18).toFixed(1) + 'px), calc(-50% + ' + (-dy * 14).toFixed(1) + 'px)) scale(1.02)';
        }
      });
    });

    hero.addEventListener('mouseleave', () => {
      if (rafId) cancelAnimationFrame(rafId);
      content.style.transform = '';
      if (watermark) watermark.style.transform = '';
    });
  }

  function init() {
    initScrollReveals();
    initCardTilt();
    initHeroParallax();
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();

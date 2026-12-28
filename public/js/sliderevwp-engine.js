/**
 * SlideRevWP Frontend Engine v1.1.0 (Vanilla JS + Web Animations API).
 * Soporta Auto/Full-Width/Full-Screen con Offset Containers, Plantillas de Movimiento PRO,
 * Acciones de botones, Parallax 3D por mouse, Ken Burns, swipe táctil y teclado.
 */
(function () {
  'use strict';

  const KEYFRAMES_IN = {
    fadeIn: [{ opacity: 0 }, { opacity: 1 }],
    fadeUp: [
      { opacity: 0, transform: 'translate3d(0, 32px, 0)' },
      { opacity: 1, transform: 'translate3d(0, 0, 0)' },
    ],
    fadeDown: [
      { opacity: 0, transform: 'translate3d(0, -32px, 0)' },
      { opacity: 1, transform: 'translate3d(0, 0, 0)' },
    ],
    slideLeft: [
      { opacity: 0, transform: 'translate3d(48px, 0, 0)' },
      { opacity: 1, transform: 'translate3d(0, 0, 0)' },
    ],
    slideRight: [
      { opacity: 0, transform: 'translate3d(-48px, 0, 0)' },
      { opacity: 1, transform: 'translate3d(0, 0, 0)' },
    ],
    zoomIn: [
      { opacity: 0, transform: 'scale(0.84)' },
      { opacity: 1, transform: 'scale(1)' },
    ],
    blurIn: [
      { opacity: 0, filter: 'blur(12px)', transform: 'scale(1.05)' },
      { opacity: 1, filter: 'blur(0px)', transform: 'scale(1)' },
    ],
    clipReveal: [
      { opacity: 0.2, clipPath: 'inset(0 100% 0 0)' },
      { opacity: 1, clipPath: 'inset(0 0% 0 0)' },
    ],
    flip3d: [
      { opacity: 0, transform: 'perspective(900px) rotateX(68deg) translate3d(0, 24px, 0)' },
      { opacity: 1, transform: 'perspective(900px) rotateX(0deg) translate3d(0, 0, 0)' },
    ],
    skewSlide: [
      { opacity: 0, transform: 'translate3d(52px, 0, 0) skewX(-12deg)' },
      { opacity: 1, transform: 'translate3d(0, 0, 0) skewX(0deg)' },
    ],
    elasticPop: [
      { opacity: 0, transform: 'scale(0.65)' },
      { opacity: 1, transform: 'scale(1.06)', offset: 0.72 },
      { opacity: 1, transform: 'scale(1)' },
    ],
  };

  const KEYFRAMES_LOOP = {
    float: [
      { transform: 'translate3d(0, 0, 0)' },
      { transform: 'translate3d(0, -10px, 0)' },
      { transform: 'translate3d(0, 0, 0)' },
    ],
    pulse: [
      { transform: 'scale(1)' },
      { transform: 'scale(1.045)' },
      { transform: 'scale(1)' },
    ],
    swing: [
      { transform: 'rotate(0deg)' },
      { transform: 'rotate(2.5deg)' },
      { transform: 'rotate(-2.5deg)' },
      { transform: 'rotate(0deg)' },
    ],
    glow: [
      { filter: 'drop-shadow(0 0 0px rgba(56,189,248,0))' },
      { filter: 'drop-shadow(0 0 18px rgba(56,189,248,0.65))' },
      { filter: 'drop-shadow(0 0 0px rgba(56,189,248,0))' },
    ],
  };

  class SlideRevInstance {
    constructor(root) {
      this.root = root;
      this.config = this.parseJson(root.dataset.srwpConfig, {});
      this.slides = Array.from(root.querySelectorAll('.srwp-slide'));
      this.bullets = Array.from(root.querySelectorAll('.srwp-bullet'));
      this.progressBar = root.querySelector('.srwp-progress-bar');

      this.currentIndex = 0;
      this.autoplayTimer = null;
      this.progressAnim = null;
      this.activeLayerAnims = [];
      this.activeKenBurnsAnim = null;
      this.isHovered = false;
      this.isVisible = true;
      this.reducedMotion =
        Boolean(this.config.settings?.respectMotion) &&
        window.matchMedia('(prefers-reduced-motion: reduce)').matches;

      this.init();
    }

    parseJson(raw, fallback) {
      try {
        return raw ? JSON.parse(raw) : fallback;
      } catch {
        return fallback;
      }
    }

    init() {
      if (this.slides.length === 0) return;

      this.setupResponsiveScale();
      this.bindControls();
      this.bindLayerActions();
      this.bindParallax();
      this.bindTouchSwipe();
      this.observeVisibility();
      this.activateSlide(0, true);
    }

    computeFullScreenHeight() {
      if (this.config.layout !== 'fullscreen') return;

      let offsetPx = 0;
      const containers = (this.config.sizing?.offsetContainers || '')
        .split(',')
        .map((s) => s.trim())
        .filter(Boolean);

      containers.forEach((selector) => {
        try {
          const el = document.querySelector(selector);
          if (el) offsetPx += el.getBoundingClientRect().height;
        } catch {
          // Ignorar selectores inválidos.
        }
      });

      const extra = String(this.config.sizing?.fullScreenOffset || '').trim();
      if (extra.endsWith('%')) {
        offsetPx += (window.innerHeight * parseFloat(extra)) / 100;
      } else if (extra) {
        offsetPx += parseFloat(extra) || 0;
      }

      const targetH = Math.max(320, Math.round(window.innerHeight - offsetPx));
      this.root.style.setProperty('--srwp-fs-height', `${targetH}px`);
    }

    setupResponsiveScale() {
      const updateLayout = () => {
        this.computeFullScreenHeight();

        const containerWidth = this.root.clientWidth || window.innerWidth;
        const bps = this.config.breakpoints || {};

        let activeBp = 'desktop';
        if (containerWidth <= 540 && bps.mobile) {
          activeBp = 'mobile';
        } else if (containerWidth <= 840 && bps.tablet) {
          activeBp = 'tablet';
        } else if (containerWidth <= 1120 && bps.laptop) {
          activeBp = 'laptop';
        }

        const dims = bps[activeBp] || bps.desktop || { width: 1240, height: 640 };
        const scale = Math.min(1, containerWidth / dims.width);

        this.root.style.setProperty('--srwp-base-w', `${dims.width}px`);
        this.root.style.setProperty('--srwp-base-h', `${dims.height}px`);
        this.root.style.setProperty('--srwp-scale', String(scale));

        this.root.querySelectorAll('.srwp-layer').forEach((layerEl) => {
          const positions = this.parseJson(layerEl.dataset.srwpPositions, {});
          const rect = positions[activeBp] || positions.desktop;
          if (!rect) return;
          layerEl.style.left = `${rect.x}px`;
          layerEl.style.top = `${rect.y}px`;
          layerEl.style.width = `${rect.w}px`;
          layerEl.style.height = `${rect.h}px`;
        });
      };

      updateLayout();

      if (typeof ResizeObserver !== 'undefined') {
        const ro = new ResizeObserver(updateLayout);
        ro.observe(this.root);
      }
      window.addEventListener('resize', updateLayout, { passive: true });
    }

    bindControls() {
      const prevBtn = this.root.querySelector('.srwp-nav-prev');
      const nextBtn = this.root.querySelector('.srwp-nav-next');

      prevBtn?.addEventListener('click', () => this.goTo(this.currentIndex - 1));
      nextBtn?.addEventListener('click', () => this.goTo(this.currentIndex + 1));

      this.bullets.forEach((btn) => {
        btn.addEventListener('click', () => {
          const target = Number(btn.dataset.srwpGoto);
          if (!Number.isNaN(target)) this.goTo(target);
        });
      });

      if (this.config.settings?.pauseOnHover) {
        this.root.addEventListener('mouseenter', () => {
          this.isHovered = true;
          this.pauseAutoplay();
        });
        this.root.addEventListener('mouseleave', () => {
          this.isHovered = false;
          this.startAutoplay();
        });
      }

      if (this.config.navigation?.keyboard) {
        this.root.setAttribute('tabindex', '0');
        this.root.addEventListener('keydown', (e) => {
          if (e.key === 'ArrowRight') this.goTo(this.currentIndex + 1);
          if (e.key === 'ArrowLeft') this.goTo(this.currentIndex - 1);
        });
      }
    }

    bindLayerActions() {
      this.root.querySelectorAll('[data-srwp-action]').forEach((el) => {
        el.addEventListener('click', (e) => {
          const action = el.dataset.srwpAction;
          if (!action || action === 'link') return;
          e.preventDefault();

          if (action === 'nextSlide') {
            this.goTo(this.currentIndex + 1);
          } else if (action === 'prevSlide') {
            this.goTo(this.currentIndex - 1);
          } else if (action === 'gotoSlide') {
            const idx = Number(el.dataset.srwpSlideTarget || 0);
            this.goTo(idx);
          } else if (action === 'scrollBelow') {
            const rect = this.root.getBoundingClientRect();
            window.scrollTo({
              top: window.scrollY + rect.bottom,
              behavior: this.reducedMotion ? 'auto' : 'smooth',
            });
          }
        });
      });
    }

    bindParallax() {
      if (this.reducedMotion || !this.config.parallax?.enabled) return;

      const intensity = Number(this.config.parallax.intensity || 24);
      const tilt3d = Boolean(this.config.parallax.tilt3d);

      this.root.addEventListener(
        'pointermove',
        (e) => {
          const rect = this.root.getBoundingClientRect();
          const nx = (e.clientX - rect.left) / rect.width - 0.5;
          const ny = (e.clientY - rect.top) / rect.height - 0.5;

          const activeSlide = this.slides[this.currentIndex];
          if (!activeSlide) return;

          if (tilt3d) {
            const stage = activeSlide.querySelector('.srwp-stage');
            const scale = getComputedStyle(this.root).getPropertyValue('--srwp-scale') || '1';
            if (stage) {
              stage.style.transform = `scale(${scale}) perspective(1200px) rotateY(${(nx * 6).toFixed(2)}deg) rotateX(${(-ny * 6).toFixed(2)}deg)`;
            }
          }

          activeSlide.querySelectorAll('[data-srwp-parallax-depth]').forEach((layerEl) => {
            const depth = Number(layerEl.dataset.srwpParallaxDepth || 0);
            if (depth <= 0) return;
            const moveX = (nx * intensity * (depth / 5)).toFixed(1);
            const moveY = (ny * intensity * (depth / 5)).toFixed(1);
            layerEl.style.translate = `${moveX}px ${moveY}px`;
          });
        },
        { passive: true }
      );

      this.root.addEventListener('pointerleave', () => {
        const activeSlide = this.slides[this.currentIndex];
        if (!activeSlide) return;
        const stage = activeSlide.querySelector('.srwp-stage');
        if (stage && tilt3d) stage.style.transform = '';
        activeSlide.querySelectorAll('[data-srwp-parallax-depth]').forEach((layerEl) => {
          layerEl.style.translate = '0px 0px';
        });
      });
    }

    bindTouchSwipe() {
      if (!this.config.navigation?.touchSwipe || this.slides.length <= 1) return;
      let startX = 0;

      this.root.addEventListener(
        'touchstart',
        (e) => {
          startX = e.changedTouches[0]?.clientX ?? 0;
        },
        { passive: true }
      );

      this.root.addEventListener(
        'touchend',
        (e) => {
          const endX = e.changedTouches[0]?.clientX ?? 0;
          const diff = startX - endX;
          if (Math.abs(diff) > 45) {
            this.goTo(diff > 0 ? this.currentIndex + 1 : this.currentIndex - 1);
          }
        },
        { passive: true }
      );
    }

    observeVisibility() {
      if (typeof IntersectionObserver === 'undefined') return;
      const io = new IntersectionObserver(
        (entries) => {
          entries.forEach((entry) => {
            this.isVisible = entry.isIntersecting;
            if (this.isVisible) this.startAutoplay();
            else this.pauseAutoplay();
          });
        },
        { threshold: 0.2 }
      );
      io.observe(this.root);
    }

    goTo(targetIndex) {
      if (this.slides.length <= 1) return;
      const total = this.slides.length;
      const next = this.config.loop
        ? ((targetIndex % total) + total) % total
        : Math.max(0, Math.min(total - 1, targetIndex));

      if (next === this.currentIndex) return;
      this.activateSlide(next, false);
    }

    activateSlide(nextIndex, isInitial) {
      const prevSlide = this.slides[this.currentIndex];
      const nextSlide = this.slides[nextIndex];
      if (!nextSlide) return;

      this.pauseAutoplay();
      this.cancelLayerAnimations();

      const meta = this.parseJson(nextSlide.dataset.srwpSlide, {});
      const transDur = this.reducedMotion || isInitial ? 0 : meta.transition?.duration || 700;
      const transType = meta.transition?.type || 'fade';

      if (!isInitial && prevSlide && prevSlide !== nextSlide) {
        prevSlide.classList.remove('is-active');
        prevSlide.classList.add('is-leaving');
        prevSlide.setAttribute('aria-hidden', 'true');
        window.setTimeout(() => prevSlide.classList.remove('is-leaving'), transDur);
      }

      nextSlide.classList.add('is-active');
      nextSlide.setAttribute('aria-hidden', 'false');

      if (!isInitial && transDur > 0 && typeof nextSlide.animate === 'function') {
        const transFrames =
          transType === 'zoom'
            ? [
                { opacity: 0, transform: 'scale(1.06)' },
                { opacity: 1, transform: 'scale(1)' },
              ]
            : transType === 'blur'
              ? [
                  { opacity: 0, filter: 'blur(12px)' },
                  { opacity: 1, filter: 'blur(0px)' },
                ]
              : transType === 'slide'
                ? [
                    { opacity: 0.4, transform: 'translate3d(6%, 0, 0)' },
                    { opacity: 1, transform: 'translate3d(0, 0, 0)' },
                  ]
                : [{ opacity: 0 }, { opacity: 1 }];

        nextSlide.animate(transFrames, {
          duration: transDur,
          easing: meta.transition?.easing || 'cubic-bezier(0.22, 1, 0.36, 1)',
          fill: 'forwards',
        });
      }

      // Efecto Ken Burns en fondo de imagen si está habilitado.
      if (this.activeKenBurnsAnim) {
        this.activeKenBurnsAnim.cancel();
        this.activeKenBurnsAnim = null;
      }
      const kbEl = nextSlide.querySelector('.srwp-bg-kenburns');
      if (kbEl && meta.kenBurns && !this.reducedMotion && typeof kbEl.animate === 'function') {
        const kb = meta.kenBurns;
        this.activeKenBurnsAnim = kbEl.animate(
          [
            { transform: `scale(${kb.scaleStart || 1}) translate3d(0, 0, 0)` },
            { transform: `scale(${kb.scaleEnd || 1.14}) translate3d(${kb.panX || 20}px, ${kb.panY || -10}px, 0)` },
          ],
          {
            duration: Number(kb.duration) || 8000,
            easing: 'ease-out',
            fill: 'forwards',
          }
        );
      }

      this.currentIndex = nextIndex;
      this.updateBullets();
      this.animateLayers(nextSlide);
      this.startAutoplay(meta.duration || this.config.delay || 6000);
    }

    animateLayers(slideEl) {
      slideEl.querySelectorAll('.srwp-layer').forEach((layerEl) => {
        const anim = this.parseJson(layerEl.dataset.srwpAnim, {});
        const inCfg = anim.in || { type: 'fadeUp', delay: 200, duration: 600, easing: 'ease-out' };
        const loopCfg = anim.loop || { type: 'none' };

        if (this.reducedMotion || typeof layerEl.animate !== 'function') {
          layerEl.style.opacity = '1';
          return;
        }

        const frames = KEYFRAMES_IN[inCfg.type] || KEYFRAMES_IN.fadeIn;
        const inAnim = layerEl.animate(frames, {
          delay: Number(inCfg.delay) || 0,
          duration: Number(inCfg.duration) || 600,
          easing: inCfg.easing || 'cubic-bezier(0.22, 1, 0.36, 1)',
          fill: 'both',
        });

        this.activeLayerAnims.push(inAnim);

        if (loopCfg.type && loopCfg.type !== 'none' && KEYFRAMES_LOOP[loopCfg.type]) {
          inAnim.finished
            .then(() => {
              const loopAnim = layerEl.animate(KEYFRAMES_LOOP[loopCfg.type], {
                duration: Number(loopCfg.duration) || 3000,
                iterations: Infinity,
                easing: 'ease-in-out',
              });
              this.activeLayerAnims.push(loopAnim);
            })
            .catch(() => {});
        }
      });
    }

    cancelLayerAnimations() {
      this.activeLayerAnims.forEach((anim) => {
        try {
          anim.cancel();
        } catch {
          // Ignorar.
        }
      });
      this.activeLayerAnims = [];
    }

    updateBullets() {
      this.bullets.forEach((btn, idx) => {
        const active = idx === this.currentIndex;
        btn.classList.toggle('is-active', active);
        btn.setAttribute('aria-selected', active ? 'true' : 'false');
      });
    }

    startAutoplay(durationOverride) {
      if (!this.config.autoplay || this.slides.length <= 1 || this.isHovered || !this.isVisible) {
        return;
      }

      const activeSlide = this.slides[this.currentIndex];
      const meta = this.parseJson(activeSlide?.dataset.srwpSlide, {});
      const delay = durationOverride || meta.duration || this.config.delay || 6000;

      this.pauseAutoplay();

      if (this.progressBar && typeof this.progressBar.animate === 'function') {
        this.progressAnim = this.progressBar.animate([{ width: '0%' }, { width: '100%' }], {
          duration: delay,
          easing: 'linear',
          fill: 'forwards',
        });
      }

      this.autoplayTimer = window.setTimeout(() => {
        this.goTo(this.currentIndex + 1);
      }, delay);
    }

    pauseAutoplay() {
      if (this.autoplayTimer) {
        window.clearTimeout(this.autoplayTimer);
        this.autoplayTimer = null;
      }
      if (this.progressAnim) {
        this.progressAnim.cancel();
        this.progressAnim = null;
      }
    }
  }

  function initAll(scope) {
    const container = scope || document;
    container.querySelectorAll('.srwp-slider:not([data-srwp-initialized])').forEach((el) => {
      el.setAttribute('data-srwp-initialized', '1');
      new SlideRevInstance(el);
    });
  }

  window.SlideRevWP = { init: initAll };

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => initAll(document));
  } else {
    initAll(document);
  }
})();

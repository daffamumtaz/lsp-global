/* Komponen interaktif Beranda: video profil dan carousel review. */
document.addEventListener('alpine:init', () => {
  const activeAnimations = new WeakMap();

  function cancelScrollAnimation(element) {
    const state = activeAnimations.get(element);
    if (!state) return;
    cancelAnimationFrame(state.frame);
    element.style.scrollSnapType = '';
    element.style.scrollBehavior = '';
    activeAnimations.delete(element);
  }

  function smoothScrollTo(element, targetLeft, duration = 480) {
    cancelScrollAnimation(element);
    const maxScroll = Math.max(0, element.scrollWidth - element.clientWidth);
    const clamped = Math.max(0, Math.min(maxScroll, targetLeft));

    if (window.LspMotion?.shouldReduce() || duration <= 0 || Math.abs(clamped - element.scrollLeft) < 1) {
      element.scrollLeft = clamped;
      return;
    }

    const startLeft = element.scrollLeft;
    const distance = clamped - startLeft;
    const startTime = performance.now();

    element.style.scrollSnapType = 'none';
    element.style.scrollBehavior = 'auto';

    const step = (now) => {
      const elapsed = now - startTime;
      const progress = Math.min(1, elapsed / duration);
      const eased = progress < 0.5
        ? 4 * progress * progress * progress
        : 1 - Math.pow(-2 * progress + 2, 3) / 2;

      element.scrollLeft = startLeft + distance * eased;

      if (progress < 1) {
        const frame = requestAnimationFrame(step);
        activeAnimations.set(element, { frame });
      } else {
        element.style.scrollSnapType = '';
        element.style.scrollBehavior = '';
        activeAnimations.delete(element);
      }
    };

    const frame = requestAnimationFrame(step);
    activeAnimations.set(element, { frame });
  }

  Alpine.data('profileVideo', () => ({
    started: false,
    failed: false,

    init() {
      const video = this.$refs.video;
      if (video && video.error) this.failed = true;
    },
    play() {
      const video = this.$refs.video;
      if (!video) return;
      Promise.resolve(video.play()).catch(() => {
        this.failed = true;
      });
    },
  }));

  Alpine.data('reviewCarousel', (count) => ({
    paused: false,
    timer: null,

    init() {
      const element = this.$refs.viewport;
      if (element) {
        element.addEventListener('pointerdown', () => cancelScrollAnimation(element), { passive: true });
        element.addEventListener('wheel', () => cancelScrollAnimation(element), { passive: true });
      }
      if (count < 2) return;
      this.timer = setInterval(() => {
        const viewport = this.$refs.viewport;
        if (!viewport || this.paused || document.hidden || window.LspMotion.shouldPauseCarousel(this.$root)) return;
        const maxScroll = Math.max(0, viewport.scrollWidth - viewport.clientWidth);
        if (maxScroll <= 1) return;
        const atEnd = viewport.scrollLeft >= maxScroll - 2;
        smoothScrollTo(viewport, atEnd ? 0 : viewport.scrollLeft + viewport.clientWidth);
      }, 3000);
    },
    destroy() {
      clearInterval(this.timer);
      if (this.$refs.viewport) cancelScrollAnimation(this.$refs.viewport);
    },
    move(direction) {
      const element = this.$refs.viewport;
      if (!element) return;
      const maxScroll = Math.max(0, element.scrollWidth - element.clientWidth);
      if (maxScroll <= 1) return;
      const atEnd = element.scrollLeft >= maxScroll - 2;
      const atStart = element.scrollLeft <= 2;
      const target = direction > 0 && atEnd
        ? 0
        : direction < 0 && atStart
          ? maxScroll
          : element.scrollLeft + direction * element.clientWidth;
      smoothScrollTo(element, target);
    },
    togglePause() {
      this.paused = !this.paused;
    },
  }));

  Alpine.data('partnerPager', (pageCount) => ({
    currentPage: 0,
    paused: false,
    timer: null,

    init() {
      const element = this.$refs.viewport;
      if (element) {
        element.addEventListener('pointerdown', () => cancelScrollAnimation(element), { passive: true });
        element.addEventListener('wheel', () => cancelScrollAnimation(element), { passive: true });
      }
      if (pageCount < 2) return;
      this.timer = setInterval(() => {
        const viewport = this.$refs.viewport;
        if (!viewport || this.paused || document.hidden || window.LspMotion?.shouldPauseCarousel(this.$root)) return;
        const maxScroll = Math.max(0, viewport.scrollWidth - viewport.clientWidth);
        if (maxScroll <= 1) return;
        const nextPage = (this.currentPage + 1) % pageCount;
        this.goTo(nextPage);
      }, 3000);
    },
    destroy() {
      clearInterval(this.timer);
      if (this.$refs.viewport) cancelScrollAnimation(this.$refs.viewport);
    },
    goTo(index) {
      const element = this.$refs.viewport;
      if (!element || pageCount < 2) return;
      const targetIndex = ((index % pageCount) + pageCount) % pageCount;
      this.currentPage = targetIndex;
      smoothScrollTo(element, targetIndex * element.clientWidth);
    },
    move(direction) {
      this.goTo(this.currentPage + direction);
    },
    syncPage() {
      const element = this.$refs.viewport;
      if (!element || element.clientWidth <= 0) return;
      this.currentPage = Math.max(0, Math.min(pageCount - 1, Math.round(element.scrollLeft / element.clientWidth)));
    },
    togglePause() {
      this.paused = !this.paused;
    },
  }));
});

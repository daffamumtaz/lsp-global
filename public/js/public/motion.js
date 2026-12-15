/* Preferensi motion: port dari frontend/src/lib/motion.ts. Dimuat sinkron di <head> agar tidak berkedip. */
(function () {
  const storageKey = 'lsp-motion';
  let sessionPreference = 'full';

  function prefersReduced() {
    return typeof matchMedia === 'function' && matchMedia('(prefers-reduced-motion: reduce)').matches;
  }

  function read() {
    try {
      return localStorage.getItem(storageKey) === 'device' ? 'device' : 'full';
    } catch (error) {
      return sessionPreference;
    }
  }

  function write(preference) {
    sessionPreference = preference;
    try {
      localStorage.setItem(storageKey, preference);
    } catch (error) {
      /* Pilihan tetap berlaku untuk tab ini bila storage tidak tersedia. */
    }
  }

  function resolve(preference, reduce) {
    return preference === 'device' && (reduce === undefined ? prefersReduced() : reduce) ? 'reduced' : 'full';
  }

  function apply(preference, reduce) {
    document.documentElement.dataset.motion = resolve(preference, reduce);
  }

  window.LspMotion = {
    read,
    write,
    apply,
    resolve,
    shouldReduce() {
      return document.documentElement.dataset.motion === 'reduced';
    },
    shouldPauseCarousel(root) {
      return this.shouldReduce()
        || Boolean(root && root.matches(':focus-within'))
        || (matchMedia('(hover: hover) and (pointer: fine)').matches && Boolean(root && root.matches(':hover')));
    },
  };

  try {
    apply(read());
  } catch (error) {
    document.documentElement.dataset.motion = 'full';
  }
})();

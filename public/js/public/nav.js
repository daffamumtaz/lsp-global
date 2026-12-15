/* Navigasi, pencarian header, dan preferensi motion (Alpine, dibundel bersama Livewire 4). */
document.addEventListener('alpine:init', () => {
  Alpine.data('headerNav', () => ({
    mobileOpen: false,
    openDropdown: null,

    close() {
      this.mobileOpen = false;
      this.openDropdown = null;
    },
    toggleMobile() {
      this.mobileOpen = !this.mobileOpen;
      this.openDropdown = null;
    },
    toggleDropdown(key) {
      this.openDropdown = this.openDropdown === key ? null : key;
    },
    hoverOpen(key) {
      if (window.matchMedia('(hover: hover) and (min-width: 1200px)').matches) this.openDropdown = key;
    },
    hoverClose(event, key) {
      if (!event.currentTarget.contains(document.activeElement) && this.openDropdown === key) this.openDropdown = null;
    },
    itemBlur(event, key) {
      if (!event.currentTarget.contains(event.relatedTarget) && this.openDropdown === key) this.openDropdown = null;
    },
    rootBlur(event) {
      if (!event.currentTarget.contains(event.relatedTarget)) this.close();
    },
    outside(event) {
      if (!this.$root.contains(event.target)) this.close();
    },
    escape() {
      if (this.openDropdown) {
        const key = this.openDropdown;
        this.$root.querySelector(`[data-dropdown-button="${key}"]`)?.focus();
        this.openDropdown = null;
      } else {
        this.mobileOpen = false;
        this.$refs.menuButton?.focus();
      }
    },
  }));

  Alpine.data('headerSearch', () => ({
    open() {
      const dialog = this.$refs.dialog;
      this.overflow = document.body.style.overflow;
      dialog.showModal();
      dialog.querySelector('input[type="search"]')?.focus();
      document.body.style.overflow = 'hidden';
    },
    closed() {
      document.body.style.overflow = this.overflow ?? '';
    },
    backdrop(event) {
      if (event.target !== event.currentTarget) return;
      const bounds = event.currentTarget.getBoundingClientRect();
      if (event.clientX < bounds.left || event.clientX > bounds.right || event.clientY < bounds.top || event.clientY > bounds.bottom) {
        event.currentTarget.close();
      }
    },
  }));

  Alpine.data('motionControl', () => ({
    preference: 'full',

    init() {
      this.preference = window.LspMotion.read();
      this.apply();
      window.addEventListener('storage', () => this.sync());
      window.addEventListener('lsp-motion-change', () => this.sync());
      const media = matchMedia('(prefers-reduced-motion: reduce)');
      media.addEventListener('change', () => this.apply());
    },
    sync() {
      this.preference = window.LspMotion.read();
      this.apply();
    },
    apply() {
      window.LspMotion.apply(this.preference);
    },
    get fullMotion() {
      return this.preference === 'full';
    },
    toggle() {
      const next = this.preference === 'full' ? 'device' : 'full';
      window.LspMotion.write(next);
      this.preference = next;
      this.apply();
      window.dispatchEvent(new Event('lsp-motion-change'));
    },
  }));
});

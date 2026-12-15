/* Komponen viewer galeri fullscreen reusable (<dialog>, zoom 100-300%, crop, keyboard, video). */
document.addEventListener('alpine:init', () => {
  const dateFormatter = new Intl.DateTimeFormat('id-ID', {
    day: 'numeric',
    month: 'long',
    year: 'numeric',
    timeZone: 'UTC',
  });

  Alpine.data('gallerySectionScroller', () => ({
    scrollToTop() {
      const reduce = window.LspMotion ? window.LspMotion.shouldReduce() : false;
      this.$el.scrollIntoView({
        block: 'start',
        behavior: reduce ? 'instant' : 'smooth',
      });
    },
  }));

  Alpine.data('galleryViewer', () => ({
    isOpen: false,
    items: [],
    index: 0,
    zoom: 100,
    showMetadata: true,
    opener: null,
    dialogEl: null,
    prevOverflow: '',
    popStateHandler: null,

    get current() {
      return this.items[this.index] ?? null;
    },

    formatDate(date) {
      if (!date) {
        return 'Tanggal belum tersedia';
      }
      const parsed = new Date(`${date}T00:00:00Z`);
      if (Number.isNaN(parsed.getTime())) {
        return 'Tanggal belum tersedia';
      }

      return dateFormatter.format(parsed);
    },

    open(detail) {
      const incoming = Array.isArray(detail?.items) ? detail.items : [];
      if (incoming.length === 0) {
        return;
      }

      this.items = incoming;
      const found = incoming.findIndex((item) => String(item.media?.id) === String(detail?.initialMediaId ?? ''));
      this.index = Math.max(0, found);
      this.zoom = 100;
      this.showMetadata = detail?.showMetadata ?? true;
      this.opener = detail?.opener ?? null;

      if (!this.isOpen) {
        this.prevOverflow = document.body.style.overflow;
        document.body.style.overflow = 'hidden';
      }

      this.isOpen = true;

      if (!this.popStateHandler) {
        this.popStateHandler = () => this.close();
        window.addEventListener('popstate', this.popStateHandler);
      }
    },

    onDialogMount(dialog) {
      this.dialogEl = dialog;
      if (dialog && !dialog.open) {
        dialog.showModal();
      }
      this.$nextTick(() => {
        this.$refs.closeBtn?.focus({ preventScroll: true });
        this.scrollActiveThumbnail();
      });
    },

    close() {
      if (this.dialogEl && this.dialogEl.open) {
        this.dialogEl.close();
        return;
      }
      this.handleClose();
    },

    handleClose() {
      if (!this.isOpen) {
        return;
      }
      this.$refs.video?.pause();
      this.dialogEl = null;
      this.isOpen = false;
      document.body.style.overflow = this.prevOverflow;

      if (this.popStateHandler) {
        window.removeEventListener('popstate', this.popStateHandler);
        this.popStateHandler = null;
      }

      const target = this.opener;
      this.opener = null;
      if (target && target.isConnected) {
        target.focus({ preventScroll: true });
      }
    },

    select(next) {
      this.$refs.video?.pause();
      this.index = Math.max(0, Math.min(this.items.length - 1, next));
      this.zoom = 100;
      this.$nextTick(() => this.scrollActiveThumbnail());
    },

    move(delta) {
      this.select(this.index + delta);
    },

    adjustZoom(delta) {
      this.zoom = Math.max(100, Math.min(300, this.zoom + delta));
    },

    resetZoom() {
      this.zoom = 100;
    },

    scrollThumbnails(delta) {
      this.$refs.thumbnails?.scrollBy({ left: delta, behavior: 'auto' });
    },

    scrollActiveThumbnail() {
      this.$refs.thumbnails
        ?.querySelector('[aria-current="true"]')
        ?.scrollIntoView({ block: 'nearest', inline: 'nearest' });
    },

    onKeyDown(event) {
      if (event.ctrlKey || event.metaKey || event.altKey) {
        return;
      }
      if (event.target instanceof Element && event.target.closest('video, input, select, textarea')) {
        return;
      }
      if (event.key === 'ArrowLeft' || event.key === 'ArrowRight') {
        event.preventDefault();
        this.move(event.key === 'ArrowLeft' ? -1 : 1);
      }
    },

    cropFrameStyle(media) {
      if (!media?.crop) {
        return {};
      }
      const ratio = media.crop.width / media.crop.height;
      return {
        aspectRatio: String(ratio),
        width: `min(100%, ${ratio * 100}cqh)`,
      };
    },

    croppedImgStyle(media) {
      if (!media?.crop) {
        return {};
      }
      return {
        position: 'absolute',
        maxWidth: 'none',
        width: `${(media.width / media.crop.width) * 100}%`,
        height: `${(media.height / media.crop.height) * 100}%`,
        left: `${(-media.crop.left / media.crop.width) * 100}%`,
        top: `${(-media.crop.top / media.crop.height) * 100}%`,
      };
    },

    croppedThumbStyle(media) {
      if (!media?.crop) {
        return {};
      }
      const dx = media.width - media.crop.width;
      const dy = media.height - media.crop.height;
      const posX = dx > 0 ? (media.crop.left / dx) * 100 : 0;
      const posY = dy > 0 ? (media.crop.top / dy) * 100 : 0;

      return {
        backgroundImage: `url(${JSON.stringify(media.src)})`,
        backgroundSize: `${(media.width / media.crop.width) * 100}% ${(media.height / media.crop.height) * 100}%`,
        backgroundPosition: `${posX}% ${posY}%`,
      };
    },
  }));
});

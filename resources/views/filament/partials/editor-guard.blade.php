<script>
    window.editorPage = function (initialSection = 'hero') {
        return {
            activeSection: (window.location.hash || '').slice(1) || initialSection,
            dirtySections: [],
            pendingHref: null,
            init() {
                this.trackActiveSection();
                this.beforeUnload = (event) => {
                    if (! this.hasDirty()) {
                        return;
                    }
                    event.preventDefault();
                    event.returnValue = '';
                };
                window.addEventListener('beforeunload', this.beforeUnload);
                this.documentClick = (event) => this.handleLinkClick(event);
                document.addEventListener('click', this.documentClick, true);
                this.confirmLeave = () => this.leaveNow();
                window.addEventListener('editor-confirm-leave', this.confirmLeave);
            },
            destroy() {
                window.removeEventListener('beforeunload', this.beforeUnload);
                document.removeEventListener('click', this.documentClick, true);
                window.removeEventListener('editor-confirm-leave', this.confirmLeave);
                if (this.sectionObserver) {
                    this.sectionObserver.disconnect();
                }
            },
            handleLinkClick(event) {
                if (! this.hasDirty() || event.defaultPrevented || event.button !== 0
                    || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
                    return;
                }

                const anchor = event.target.closest('a[href]');
                const rawHref = anchor?.getAttribute('href') || '';

                if (! anchor || rawHref === '' || rawHref.startsWith('#') || anchor.target === '_blank'
                    || anchor.hasAttribute('download') || anchor.closest('#editor-leave')) {
                    return;
                }

                const url = new URL(anchor.href, window.location.href);

                if (url.pathname === window.location.pathname && url.search === window.location.search && url.hash) {
                    return;
                }

                event.preventDefault();
                event.stopImmediatePropagation();
                this.pendingHref = anchor.href;
                this.$dispatch('open-modal', { id: 'editor-leave' });
            },
            trackActiveSection() {
                const sections = this.$el.querySelectorAll('[data-editor-section]');
                if (! sections.length || ! ('IntersectionObserver' in window)) {
                    return;
                }
                this.sectionObserver = new IntersectionObserver((entries) => {
                    entries.filter((entry) => entry.isIntersecting).forEach((entry) => {
                        this.activeSection = entry.target.dataset.editorSection;
                    });
                }, { rootMargin: '-140px 0px -55% 0px', threshold: 0 });
                sections.forEach((section) => this.sectionObserver.observe(section));
            },
            markDirty(id) {
                if (id && ! this.dirtySections.includes(id)) {
                    this.dirtySections.push(id);
                }
            },
            markClean(id) {
                this.dirtySections = this.dirtySections.filter((section) => section !== id);
            },
            isDirty(id) {
                return this.dirtySections.includes(id);
            },
            hasDirty() {
                return this.dirtySections.length > 0;
            },
            guardLeave(event) {
                if (! this.hasDirty()) {
                    return;
                }
                event.preventDefault();
                this.pendingHref = event.currentTarget.href;
                this.$dispatch('open-modal', { id: 'editor-leave' });
            },
            leaveNow() {
                const href = this.pendingHref;
                this.dirtySections = [];
                this.pendingHref = null;
                window.removeEventListener('beforeunload', this.beforeUnload);
                this.$dispatch('close-modal', { id: 'editor-leave' });
                if (href) {
                    window.location.assign(href);
                }
            },
            backToNav() {
                document.getElementById('editor-nav')?.scrollIntoView({ behavior: 'smooth' });
            },
        };
    };
</script>

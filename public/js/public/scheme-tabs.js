/* Interaksi katalog skema (filter kategori lokal & scroll hasil) serta tab detail skema (WAI-ARIA & paginasi unit). */
document.addEventListener('alpine:init', () => {
  Alpine.data('schemeCategoryFilter', (allCategories = []) => ({
    categoryQuery: '',

    matches(category) {
      const needle = this.categoryQuery.trim().toLocaleLowerCase('id');
      if (!needle) {
        return true;
      }

      return String(category).toLocaleLowerCase('id').includes(needle);
    },

    get hasVisible() {
      const needle = this.categoryQuery.trim().toLocaleLowerCase('id');
      if (!needle) {
        return true;
      }

      return allCategories.some((category) => String(category).toLocaleLowerCase('id').includes(needle));
    },
  }));

  Alpine.data('schemeResultsScroller', () => ({
    scrollToResults() {
      const reduce = window.LspMotion ? window.LspMotion.shouldReduce() : false;
      this.$el.scrollIntoView({
        block: 'start',
        behavior: reduce ? 'instant' : 'smooth',
      });
    },
  }));

  Alpine.data('schemeDetailTabs', () => ({
    active: 0,

    selectTab(index) {
      this.active = index;
    },

    onTabKeyDown(event, index) {
      let next;
      if (event.key === 'ArrowRight') {
        next = (index + 1) % 2;
      } else if (event.key === 'ArrowLeft') {
        next = (index + 1) % 2;
      } else if (event.key === 'Home') {
        next = 0;
      } else if (event.key === 'End') {
        next = 1;
      } else {
        return;
      }

      event.preventDefault();
      this.active = next;
      this.$refs[`tab${next}`]?.focus();
    },
  }));
});

/* Direktori TUK & asesor client-side, peta interaktif Leaflet + MarkerCluster, dan stepper alur sertifikasi. */
document.addEventListener('alpine:init', () => {
  const indonesiaBounds = [[-10, 98], [5, 140]];
  const tileUrl = 'https://tile.openstreetmap.org/{z}/{x}/{y}.png';
  const tileAttribution = '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors';

  function hasCoordinates(tuk) {
    return typeof tuk?.latitude === 'number'
      && Number.isFinite(tuk.latitude)
      && Math.abs(tuk.latitude) <= 90
      && typeof tuk?.longitude === 'number'
      && Number.isFinite(tuk.longitude)
      && Math.abs(tuk.longitude) <= 180;
  }

  function safeExternalUrl(raw) {
    if (!raw || typeof raw !== 'string') {
      return null;
    }
    try {
      const parsed = new URL(raw);
      if (parsed.protocol === 'https:' && !parsed.username && !parsed.password) {
        return parsed.toString();
      }
    } catch {
      return null;
    }
    return null;
  }

  function compareLocale(a, b) {
    return String(a ?? '').localeCompare(String(b ?? ''), 'id', { numeric: true });
  }

  function formatTemplate(template, values) {
    return String(template ?? '').replace(/\{([a-z_]+)\}/g, (match, key) => {
      return Object.prototype.hasOwnProperty.call(values, key) ? String(values[key]) : match;
    });
  }

  Alpine.data('directoryTable', (config) => ({
    id: config.id,
    title: config.title,
    entries: Array.isArray(config.entries) ? config.entries : [],
    tuks: Array.isArray(config.tuks) ? config.tuks : null,
    filterKey: config.filterKey,
    copy: config.copy ?? {},
    columns: Array.isArray(config.columns) ? config.columns : [],

    query: '',
    filter: '',
    sortKey: 'name',
    direction: 'asc',
    page: 1,
    pageSize: 5,
    selectedIds: null,
    mapMoved: false,

    get filters() {
      const unique = [...new Set(this.entries.map((entry) => entry[this.filterKey]).filter(Boolean))];
      return unique.sort(compareLocale);
    },

    get filteredEntries() {
      const needle = this.query.trim().toLocaleLowerCase('id');
      const selected = this.selectedIds ? new Set(this.selectedIds) : null;
      const factor = this.direction === 'asc' ? 1 : -1;

      return this.entries
        .filter((entry) => {
          if (selected && !selected.has(String(entry.id))) {
            return false;
          }
          if (this.filter && entry[this.filterKey] !== this.filter) {
            return false;
          }
          if (!needle) {
            return true;
          }
          return Object.entries(entry).some(([key, value]) => {
            return key !== 'id' && typeof value === 'string' && value.toLocaleLowerCase('id').includes(needle);
          });
        })
        .sort((a, b) => compareLocale(a[this.sortKey] ?? '', b[this.sortKey] ?? '') * factor);
    },

    get mapEntries() {
      if (!this.tuks) {
        return [];
      }
      const needle = this.query.trim().toLocaleLowerCase('id');
      const matchingIds = new Set(
        this.entries
          .filter((entry) => {
            if (this.filter && entry[this.filterKey] !== this.filter) {
              return false;
            }
            if (!needle) {
              return true;
            }
            return Object.entries(entry).some(([key, value]) => {
              return key !== 'id' && typeof value === 'string' && value.toLocaleLowerCase('id').includes(needle);
            });
          })
          .map((entry) => String(entry.id)),
      );

      return this.tuks.filter((tuk) => matchingIds.has(String(tuk.id)));
    },

    get total() {
      return this.filteredEntries.length;
    },

    get effectivePageSize() {
      return this.pageSize === 0 ? Math.max(1, this.entries.length) : Math.max(1, Number(this.pageSize));
    },

    get pageCount() {
      return Math.ceil(this.total / this.effectivePageSize);
    },

    get currentPage() {
      return Math.max(1, Math.min(this.page, this.pageCount || 1));
    },

    get start() {
      return this.total ? ((this.currentPage - 1) * this.effectivePageSize) + 1 : 0;
    },

    get end() {
      return Math.min(this.currentPage * this.effectivePageSize, this.total);
    },

    get rows() {
      const offset = (this.currentPage - 1) * this.effectivePageSize;
      return this.filteredEntries.slice(offset, offset + this.effectivePageSize);
    },

    get pageSizeOptions() {
      return [1, 3, 5, 10, 25, 50, 100].filter((size) => size <= this.total);
    },

    get selectedPageSize() {
      return this.pageSize > this.total ? 0 : this.pageSize;
    },

    get isDefaultState() {
      return !this.query && !this.filter && this.sortKey === 'name' && this.direction === 'asc' && !this.selectedIds && !this.mapMoved;
    },

    get resultText() {
      return this.total
        ? formatTemplate(this.copy.results ?? 'Menampilkan {start}–{end} dari {total} hasil', {
            start: this.start,
            end: this.end,
            total: this.total,
          })
        : (this.copy.no_results ?? 'Tidak ada hasil');
    },

    get emptyText() {
      return formatTemplate(this.copy.empty ?? 'Tidak ada {title} yang sesuai.', {
        title: this.title.toLocaleLowerCase('id'),
      });
    },

    sort(key) {
      this.direction = this.sortKey === key && this.direction === 'asc' ? 'desc' : 'asc';
      this.sortKey = key;
      this.page = 1;
    },

    onFilterChange() {
      this.selectedIds = null;
      this.page = 1;
    },

    onQueryChange() {
      this.selectedIds = null;
      this.page = 1;
    },

    onMapMoved() {
      this.mapMoved = true;
    },

    kindBadgeClass(kind) {
      const normalized = String(kind ?? '').trim().toLowerCase();
      if (!normalized) {
        return '';
      }
      return normalized === 'mandiri' ? 'dir-pill dir-pill-green' : 'dir-pill dir-pill-gray';
    },

    reset() {
      this.selectedIds = null;
      this.query = '';
      this.filter = '';
      this.sortKey = 'name';
      this.direction = 'asc';
      this.page = 1;
      this.mapMoved = false;
      if (this.tuks) {
        window.dispatchEvent(new CustomEvent('tuk-map-reset', { detail: { id: this.id } }));
      }
    },

    clearSelection() {
      this.selectedIds = null;
      this.page = 1;
    },

    selectFromMap(ids) {
      this.selectedIds = ids;
      this.page = 1;
    },

    goToPage(nextPage) {
      this.page = nextPage;
      this.scrollToResults();
    },

    changePageSize(value) {
      this.pageSize = Number(value);
      this.page = 1;
      this.scrollToResults();
    },

    scrollToResults() {
      this.$nextTick(() => {
        const reduce = window.LspMotion ? window.LspMotion.shouldReduce() : false;
        this.$refs.resultsView?.scrollIntoView({
          block: 'start',
          behavior: reduce ? 'instant' : 'smooth',
        });
      });
    },

    mapsHref(entry) {
      return entry.maps_href || safeExternalUrl(entry.maps_url);
    },

    pageAriaLabel(number) {
      return formatTemplate(this.copy.page ?? 'Halaman {page} untuk {title}', {
        page: number,
        title: this.title,
      });
    },
  }));

  Alpine.data('tukMap', () => {
    let map = null;
    let group = null;
    let resizeObserver = null;
    let pendingEntries = null;
    let disposed = false;
    let resetting = false;

    return {
      failed: false,
      unavailable: false,
      hasLocations: true,

      init() {
        const element = this.$refs.mapEl;
        if (!element || typeof window.L === 'undefined' || typeof window.L.markerClusterGroup !== 'function') {
          this.unavailable = true;
          return;
        }

        const L = window.L;
        const mapInstance = L.map(element, {
          scrollWheelZoom: false,
          zoomControl: false,
          maxZoom: 19,
          zoomSnap: 0.25,
        });
        map = mapInstance;

        L.control.zoom({ position: 'bottomleft' }).addTo(mapInstance);
        resetting = true;
        mapInstance.once('moveend', () => {
          resetting = false;
        });
        mapInstance.fitBounds(indonesiaBounds, { padding: [12, 12] });
        mapInstance.on('dragend', () => {
          if (!resetting) {
            this.$dispatch('tuk-map-moved');
          }
        });
        mapInstance.on('zoomend', () => {
          if (!resetting) {
            this.$dispatch('tuk-map-moved');
          }
        });

        L.tileLayer(tileUrl, {
          attribution: tileAttribution,
          maxZoom: 19,
        })
          .on('tileerror', () => {
            this.failed = true;
          })
          .addTo(mapInstance);

        const groupInstance = L.markerClusterGroup({
          zoomToBoundsOnClick: false,
          spiderfyOnMaxZoom: true,
          showCoverageOnHover: false,
          iconCreateFunction(cluster) {
            const count = cluster.getChildCount();
            cluster.options.title = `${count} TUK dalam kelompok. Pilih untuk memperbesar dan melihat daftar.`;
            return L.divIcon({
              html: `<span role="img" aria-label="${count} TUK dalam kelompok. Pilih untuk memperbesar dan melihat daftar.">${count}</span>`,
              className: 'tuk-map-cluster',
              iconSize: [44, 44],
            });
          },
        }).addTo(mapInstance);
        group = groupInstance;

        groupInstance.on('clusterclick', (event) => {
          const cluster = event.layer;
          const selected = cluster
            .getAllChildMarkers()
            .map((marker) => marker.options?.tukId)
            .filter(Boolean);
          this.$dispatch('tuk-map-select', selected);

          const bounds = cluster.getBounds();
          const samePoint = bounds.getNorthEast().equals(bounds.getSouthWest());
          if (samePoint || mapInstance.getZoom() >= mapInstance.getMaxZoom()) {
            cluster.spiderfy();
          } else {
            cluster.zoomToBounds({ padding: [36, 36] });
          }
        });

        mapInstance.on('layeradd', (event) => {
          if (event.layer instanceof L.Marker && !(event.layer instanceof L.MarkerCluster)) {
            const markerEl = event.layer.getElement();
            if (markerEl) {
              markerEl.setAttribute('aria-label', event.layer.options.title || 'Pilih TUK');
            }
          }
        });

        resizeObserver = new ResizeObserver(() => {
          if (disposed || !element.isConnected || map !== mapInstance) {
            return;
          }
          const maxWidth = Math.min(260, Math.max(120, element.clientWidth - 112));
          mapInstance.invalidateSize();
          groupInstance.eachLayer((layer) => {
            if (disposed || map !== mapInstance) {
              return;
            }
            if (!(layer instanceof L.Marker)) {
              return;
            }
            const popup = layer.getPopup();
            if (!popup) {
              return;
            }
            popup.options.maxWidth = maxWidth;
            if (popup.isOpen()) {
              popup.update();
            }
          });
        });
        resizeObserver.observe(element);

        if (pendingEntries !== null) {
          const pending = pendingEntries;
          pendingEntries = null;
          this.syncEntries(pending);
        }
      },

      destroy() {
        disposed = true;
        resizeObserver?.disconnect();
        resizeObserver = null;
        if (group) {
          group.clearLayers();
          group = null;
        }
        if (map) {
          map.remove();
          map = null;
        }
      },

      syncEntries(entries) {
        if (disposed) {
          return;
        }
        if (!group || !this.$refs.mapEl) {
          pendingEntries = entries;
          return;
        }
        const L = window.L;
        const list = Array.isArray(entries) ? entries : [];
        const located = list.filter(hasCoordinates);
        this.hasLocations = located.length > 0;

        const element = this.$refs.mapEl;
        group.clearLayers();

        for (const tuk of located) {
          const kindLabel = tuk.kind || 'Lokasi TUK';
          const marker = L.marker([tuk.latitude, tuk.longitude], {
            tukId: String(tuk.id),
            title: `Pilih ${tuk.name} — ${kindLabel}`,
            icon: L.divIcon({
              html: '<span aria-hidden="true">●</span>',
              className: 'tuk-map-marker',
              iconSize: [44, 44],
            }),
          }).on('click', () => {
            this.$dispatch('tuk-map-select', [String(tuk.id)]);
          });

          const details = document.createElement('div');
          details.className = 'tuk-map-details';
          const name = document.createElement('strong');
          name.textContent = tuk.name;
          details.append(name);
          if (tuk.address) {
            const address = document.createElement('p');
            address.textContent = tuk.address;
            details.append(address);
          }

          const mapsHref = tuk.maps_href || safeExternalUrl(tuk.maps_url);
          if (mapsHref) {
            const link = document.createElement('a');
            link.href = mapsHref;
            link.target = '_blank';
            link.rel = 'noopener noreferrer';
            link.textContent = 'Buka di Google Maps ↗';
            link.setAttribute('aria-label', `Buka ${tuk.name} di Google Maps (tab baru)`);
            details.append(link);
          }

          marker.bindPopup(details, {
            maxWidth: Math.min(260, Math.max(120, element.clientWidth - 112)),
            minWidth: 120,
            autoPanPadding: [20, 20],
          });
          group.addLayer(marker);
        }
      },

      resetView() {
        if (!map) {
          return;
        }
        resetting = true;
        map.closePopup();
        map.once('moveend', () => {
          resetting = false;
        });
        map.fitBounds(indonesiaBounds, { padding: [12, 12] });
      },

      onKeyDown(event) {
        if (event.key === 'Escape') {
          map?.closePopup();
        }
        if ((event.key === ' ' || event.key === 'Enter')
          && event.target instanceof HTMLElement
          && event.target.classList.contains('leaflet-marker-icon')) {
          event.preventDefault();
          event.target.click();
        }
      },
    };
  });

  Alpine.data('certificationStepper', (initialId) => ({
    selected: initialId,

    select(id) {
      this.selected = id;
    },
  }));
});

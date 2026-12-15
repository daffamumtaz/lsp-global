<div
    x-data="galleryViewer()"
    @open-gallery-viewer.window="open($event.detail)"
    @gallery-close-viewer.window="close()"
>
    <template x-if="isOpen">
        <dialog
            class="gallery-viewer"
            aria-labelledby="gallery-viewer-title"
            x-init="onDialogMount($el)"
            @close="handleClose()"
            @keydown="onKeyDown($event)"
        >
            <div class="gallery-viewer-layout">
                <div class="gallery-viewer-toolbar">
                    <span class="gallery-viewer-count" role="status" aria-live="polite" x-text="(index + 1) + ' / ' + items.length"></span>
                    <div class="gallery-viewer-controls">
                        <template x-if="current && current.media.type === 'photo'">
                            <div class="flex items-center gap-2">
                                <button
                                    type="button"
                                    aria-label="Perkecil foto"
                                    :disabled="zoom === 100"
                                    @click="adjustZoom(-25)"
                                >−</button>
                                <output aria-live="polite" x-text="zoom + '%'"></output>
                                <button
                                    type="button"
                                    aria-label="Perbesar foto"
                                    :disabled="zoom === 300"
                                    @click="adjustZoom(25)"
                                >+</button>
                                <button
                                    type="button"
                                    aria-label="Kembalikan ukuran foto"
                                    :disabled="zoom === 100"
                                    @click="resetZoom()"
                                >Reset</button>
                            </div>
                        </template>
                        <button
                            type="button"
                            class="gallery-close-button"
                            x-ref="closeBtn"
                            aria-label="Tutup tampilan fullscreen"
                            @click="close()"
                        >×</button>
                    </div>
                </div>

                <div class="gallery-viewer-stage">
                    <button
                        type="button"
                        class="gallery-previous-media"
                        aria-label="Media sebelumnya"
                        :disabled="index === 0"
                        @click="move(-1)"
                    >‹</button>

                    <div
                        class="gallery-media-viewport"
                        tabindex="0"
                        role="region"
                        :aria-label="current && current.media.type === 'photo' ? 'Foto; gunakan kontrol zoom dan gulir untuk melihat detail' : 'Pemutar video'"
                    >
                        <template x-if="current && current.media.type === 'photo'">
                            <div class="gallery-photo-stage" :style="{ width: zoom + '%', height: zoom + '%' }">
                                <template x-if="current.media.crop">
                                    <div class="gallery-crop-frame" :style="cropFrameStyle(current.media)">
                                        <img
                                            :src="current.media.src"
                                            :alt="current.media.alt"
                                            :width="current.media.width"
                                            :height="current.media.height"
                                            :style="croppedImgStyle(current.media)"
                                        >
                                    </div>
                                </template>
                                <template x-if="!current.media.crop">
                                    <img
                                        :src="current.media.src"
                                        :alt="current.media.alt"
                                        class="gallery-full-photo"
                                    >
                                </template>
                            </div>
                        </template>

                        <template x-if="current && current.media.type === 'video'">
                            <video
                                x-ref="video"
                                class="gallery-full-video"
                                controls
                                playsinline
                                preload="metadata"
                                :src="current.media.src"
                            >Browser Anda tidak mendukung video.</video>
                        </template>
                    </div>

                    <button
                        type="button"
                        class="gallery-next-media"
                        aria-label="Media berikutnya"
                        :disabled="index === items.length - 1"
                        @click="move(1)"
                    >›</button>
                </div>

                <div class="gallery-viewer-caption">
                    <h2 id="gallery-viewer-title" x-text="current ? current.activity.title : ''"></h2>
                    <template x-if="showMetadata">
                        <p class="gallery-viewer-meta">
                            <span class="gallery-metadata">
                                <x-heroicon-o-map-pin aria-hidden="true" />
                                <span x-text="(current && current.activity.location) ? current.activity.location : 'Lokasi belum tersedia'"></span>
                            </span>
                            <span class="gallery-metadata">
                                <x-heroicon-o-calendar-days aria-hidden="true" />
                                <span x-text="current ? formatDate(current.activity.date) : 'Tanggal belum tersedia'"></span>
                            </span>
                        </p>
                    </template>
                    <template x-if="!showMetadata && current && current.activity.description">
                        <p x-text="current.activity.description"></p>
                    </template>
                </div>

                <div class="gallery-thumbnail-section">
                    <div class="gallery-thumbnail-navigation">
                        <button
                            type="button"
                            aria-label="Geser thumbnail ke kiri"
                            @click="scrollThumbnails(-300)"
                        >←</button>
                        <div
                            x-ref="thumbnails"
                            class="gallery-thumbnails"
                            role="group"
                            aria-label="Pilih media"
                        >
                            <template x-for="(item, position) in items" :key="item.media.id + '-' + position">
                                <button
                                    type="button"
                                    :aria-current="position === index ? 'true' : null"
                                    :aria-label="item.activity.title + ', media ' + (position + 1)"
                                    @click="select(position)"
                                >
                                    <template x-if="item.media.type === 'video'">
                                        <video
                                            muted
                                            playsinline
                                            preload="metadata"
                                            :src="item.media.src + '#t=0.1'"
                                            aria-hidden="true"
                                        ></video>
                                    </template>
                                    <template x-if="item.media.type !== 'video' && item.media.crop">
                                        <span class="gallery-cropped-thumbnail" :style="croppedThumbStyle(item.media)"></span>
                                    </template>
                                    <template x-if="item.media.type !== 'video' && !item.media.crop">
                                        <img
                                            :src="item.media.thumbnail"
                                            alt=""
                                            width="104"
                                            height="64"
                                        >
                                    </template>
                                </button>
                            </template>
                        </div>
                        <button
                            type="button"
                            aria-label="Geser thumbnail ke kanan"
                            @click="scrollThumbnails(300)"
                        >→</button>
                    </div>
                </div>
            </div>
        </dialog>
    </template>
</div>

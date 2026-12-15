@props([
    'nodes' => [],
    'unavailable' => false,
    'preview' => false,
])
@php
    $nodeList = is_array($nodes) ? array_values($nodes) : [];
    $activeCount = $preview
        ? count($nodeList)
        : count(array_filter($nodeList, static fn (array $node): bool => (bool) ($node['is_active'] ?? false)));
@endphp
@if ($unavailable)
    <p class="org-empty" role="status">Struktur organisasi belum dapat dimuat. Silakan muat ulang halaman.</p>
@elseif ($activeCount === 0)
    <p class="org-empty">Struktur organisasi belum tersedia.</p>
@else
    <div class="org-chart" x-data="organizationChart(@js($nodeList), @js((bool) $preview))">
        <div class="org-toolbar">
            <div>
                <strong>Struktur Organisasi</strong>
            </div>
        </div>

        <template x-if="failed">
            <p class="org-empty" role="status">Struktur organisasi belum dapat dimuat. Silakan muat ulang halaman.</p>
        </template>

        <div class="org-viewport" x-show="!failed">
            <div class="org-controls" aria-label="Kontrol bagan">
                <button type="button" aria-label="Perkecil bagan" @click="zoomOut()">
                    <x-heroicon-o-minus aria-hidden="true" />
                </button>
                <button type="button" aria-label="Perbesar bagan" @click="zoomIn()">
                    <x-heroicon-o-plus aria-hidden="true" />
                </button>
                <button type="button" aria-label="Sesuaikan bagan" @click="fitView()">
                    <x-heroicon-o-arrows-pointing-out aria-hidden="true" />
                    <span>Sesuaikan</span>
                </button>
            </div>

            <div
                x-ref="canvas"
                class="org-canvas"
                :class="{ 'org-canvas--dragging': isDragging }"
                role="region"
                aria-label="Bagan struktur organisasi"
                @pointerdown="onPointerDown($event)"
                @pointermove="onPointerMove($event)"
                @pointerup="onPointerUp($event)"
                @pointercancel="onPointerUp($event)"
            >
                <div x-ref="stage" class="org-stage" :style="stageStyle">
                    <svg class="org-edges" width="1" height="1" aria-hidden="true" x-html="edgesSvg"></svg>

                    <template x-for="node in nodes" :key="node.id">
                        <article
                            class="org-node"
                            :data-org-node-id="node.id"
                            :style="`left: ${node.position.x}px; top: ${node.position.y}px;`"
                        >
                            <h3 x-text="node.positionData.title"></h3>
                            <div class="org-members">
                                <template x-for="(member, mIndex) in node.members" :key="mIndex">
                                    <p x-text="member.person_name + (member.credentials ? ', ' + member.credentials : '')"></p>
                                </template>
                            </div>
                        </article>
                    </template>
                </div>
            </div>
        </div>
    </div>
@endif

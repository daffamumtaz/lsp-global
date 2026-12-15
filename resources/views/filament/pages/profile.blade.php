<x-filament-panels::page>
    @include('filament.partials.editor-guard')

    <div
        class="profile-editor landing-editor"
        x-data="editorPage('profile')"
        x-on:editor-dirty.window="markDirty($event.detail.id)"
        x-on:editor-section-saved.window="markClean($event.detail.section)"
    >
        <nav class="landing-editor-nav" id="editor-nav" aria-label="Bagian Tentang Kami">
            <strong>Bagian halaman</strong>
            @foreach ([
                'profile' => 'Tentang Kami',
                'vision' => 'Visi dan Misi',
                'certificates' => 'Sertifikat',
            ] as $sectionId => $sectionLabel)
                <a
                    href="#{{ $sectionId }}"
                    x-bind:class="activeSection === '{{ $sectionId }}' ? 'is-active' : ''"
                    x-bind:aria-current="activeSection === '{{ $sectionId }}' ? 'true' : null"
                    x-on:click="activeSection = '{{ $sectionId }}'"
                >{{ $sectionLabel }}</a>
            @endforeach
        </nav>

        <div class="landing-editor-sections">
            @if ($errors->any())
                <div class="content-error" role="alert"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
            @endif

            <section id="profile" class="landing-editor-card" data-editor-section="profile" aria-labelledby="profile-heading">
                <div class="editor-section-head">
                    <h2 id="profile-heading">Tentang Kami</h2>
                    <span class="editor-unsaved" x-show="isDirty('profile')" x-cloak>Belum disimpan</span>
                </div>
                <form
                    wire:submit="saveProfile"
                    class="editor-form"
                    x-on:input="$dispatch('editor-dirty', { id: 'profile' })"
                    x-on:change="$dispatch('editor-dirty', { id: 'profile' })"
                >
                    {{ $this->profileForm }}
                    <div class="editor-actions">
                        <x-filament::button type="submit" color="success" icon="heroicon-o-check">Simpan Tentang Kami</x-filament::button>
                    </div>
                </form>
                <x-editor.nav-back />
            </section>

            <section id="vision" class="landing-editor-card" data-editor-section="vision" aria-labelledby="vision-heading">
                <div class="editor-section-head">
                    <h2 id="vision-heading">Visi dan Misi</h2>
                    <span class="editor-unsaved" x-show="isDirty('vision')" x-cloak>Belum disimpan</span>
                </div>
                <form
                    wire:submit="saveVision"
                    class="editor-form"
                    x-on:input="$dispatch('editor-dirty', { id: 'vision' })"
                    x-on:change="$dispatch('editor-dirty', { id: 'vision' })"
                >
                    {{ $this->visionForm }}
                    <div class="editor-actions">
                        <x-filament::button type="submit" color="success" icon="heroicon-o-check">Simpan Visi dan Misi</x-filament::button>
                    </div>
                </form>
                <x-editor.nav-back />
            </section>

            <section id="certificates" class="landing-editor-card" data-editor-section="certificates" aria-labelledby="certificates-heading">
                <div class="content-items-toolbar">
                    <div class="editor-section-head">
                        <h2 id="certificates-heading">Sertifikat</h2>
                    </div>
                    <x-filament::button
                        type="button"
                        color="gray"
                        icon="heroicon-o-plus"
                        wire:click="mountAction('editCertificate')"
                    >Tambah Sertifikat</x-filament::button>
                </div>

                <div class="content-list">
                    @forelse ($certificatesData as $index => $certificate)
                        <article class="content-list-item" wire:key="certificate-{{ $certificate['id'] }}">
                            <div class="content-item-main">
                                @if (! empty($certificate['image_path']) || ! empty($certificate['fallback_image']))
                                    <img
                                        class="content-item-thumb"
                                        src="{{ ! empty($certificate['image_path']) ? \Illuminate\Support\Facades\Storage::disk('public')->url($certificate['image_path']) : asset('figma/'.$certificate['fallback_image']) }}"
                                        alt="Dokumen {{ $certificate['title'] }}"
                                    />
                                @else
                                    <span class="content-item-thumb is-placeholder" aria-hidden="true">
                                        <x-filament::icon icon="heroicon-o-document-text" />
                                    </span>
                                @endif
                                <div class="content-item-copy">
                                    <h3>{{ $certificate['title'] }}</h3>
                                    @if (filled($certificate['number'] ?? null))
                                        <span class="content-item-meta">{{ $certificate['number'] }}</span>
                                    @endif
                                    @if (filled($certificate['description'] ?? null))
                                        <p>{{ $certificate['description'] }}</p>
                                    @endif
                                </div>
                            </div>
                            <div class="content-item-side">
                                @if (! ($certificate['visible'] ?? true))
                                    <span class="dashboard-status is-warning">Disembunyikan</span>
                                @endif
                                <div class="content-row-actions">
                                    <button type="button" aria-label="Naikkan sertifikat {{ $index + 1 }}" wire:click="moveCertificateById({{ $certificate['id'] }}, -1)" @disabled($loop->first)>↑</button>
                                    <button type="button" aria-label="Turunkan sertifikat {{ $index + 1 }}" wire:click="moveCertificateById({{ $certificate['id'] }}, 1)" @disabled($loop->last)>↓</button>
                                    <x-filament::button type="button" size="sm" color="gray" wire:click="mountAction('editCertificate', { id: {{ $certificate['id'] }} })">Edit</x-filament::button>
                                    <x-filament::button type="button" size="sm" color="danger" outlined wire:click="mountAction('deleteCertificate', { id: {{ $certificate['id'] }} })">Hapus</x-filament::button>
                                </div>
                            </div>
                        </article>
                    @empty
                        <p class="content-empty">Belum ada sertifikat.</p>
                    @endforelse
                </div>
                <x-editor.nav-back />
            </section>
        </div>
    </div>

    @include('filament.partials.editor-leave-modal')
</x-filament-panels::page>

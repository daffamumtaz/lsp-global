@props(['src', 'poster'])
<div class="profile-video relative w-full overflow-hidden rounded-xl" x-data="profileVideo()">
    <video
        x-ref="video"
        controls
        playsinline
        preload="metadata"
        poster="{{ $poster }}"
        src="{{ $src }}"
        aria-label="Video profil LSP TIK Global"
        x-on:play="started = true"
        x-on:ended="started = false"
        x-on:error="failed = true"
        class="aspect-video w-full bg-black"
    >
        Browser Anda tidak mendukung pemutaran video. <a href="{{ $src }}">Buka video profil</a>.
    </video>
    <button
        type="button"
        aria-label="Putar video profil"
        x-show="!started && !failed"
        x-on:click="play()"
        class="absolute left-1/2 top-1/2 flex size-16 -translate-x-1/2 -translate-y-1/2 items-center justify-center rounded-full bg-black/75 text-white shadow-lg hover:bg-black/90 focus-visible:outline-4 focus-visible:outline-offset-4 focus-visible:outline-white"
    >
        <svg aria-hidden="true" viewBox="0 0 24 24" class="size-8"><path fill="currentColor" d="M8 5v14l11-7z" /></svg>
    </button>
    <p x-show="failed" x-cloak role="alert" class="bg-brand-dark p-4 text-sm text-white">
        Video tidak dapat diputar. <a href="{{ $src }}" class="underline underline-offset-4">Buka video profil</a>.
    </p>
</div>

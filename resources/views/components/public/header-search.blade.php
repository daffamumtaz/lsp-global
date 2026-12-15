<div x-data="headerSearch()">
    <button
        class="header-search-trigger"
        type="button"
        aria-label="Buka pencarian skema"
        aria-haspopup="dialog"
        aria-controls="header-search-dialog"
        x-on:click="open()"
    >
        <x-heroicon-o-magnifying-glass aria-hidden="true" />
    </button>

    <dialog
        x-ref="dialog"
        id="header-search-dialog"
        class="header-search-dialog"
        x-on:close="closed()"
        x-on:click="backdrop($event)"
    >
        <x-public.search-field />
    </dialog>
</div>

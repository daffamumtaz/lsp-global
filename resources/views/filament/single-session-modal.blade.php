@if (session('single_session_kicked'))
    <div id="lsp-single-session-modal" role="alertdialog" aria-modal="true" aria-labelledby="lsp-single-session-title" aria-describedby="lsp-single-session-desc" style="position:fixed;inset:0;z-index:9999;display:flex;align-items:center;justify-content:center;padding:1rem;background:rgba(15,23,42,.65);backdrop-filter:blur(2px);">
        <div style="width:min(26rem,100%);padding:1.5rem;border-radius:.75rem;background:#ffffff;color:#0f172a;border:1px solid #e2e8f0;box-shadow:0 20px 25px -5px rgba(0,0,0,.25);">
            <h2 id="lsp-single-session-title" style="margin:0 0 .5rem;font-size:1.125rem;font-weight:700;color:#b4173a;">Sesi Berakhir (Login di Perangkat Lain)</h2>
            <p id="lsp-single-session-desc" style="margin:0 0 1.25rem;font-size:.9375rem;line-height:1.5;color:#475569;">
                {{ session('status', 'Akun ini baru saja digunakan untuk masuk di perangkat lain. Demi keamanan (Single Session), sesi Anda di perangkat ini telah dihentikan.') }}
            </p>
            <div style="display:flex;justify-content:flex-end;">
                <button type="button" onclick="document.getElementById('lsp-single-session-modal')?.remove()" style="padding:.6rem 1.25rem;border:0;border-radius:.5rem;background:#2896d3;color:#fff;font-weight:600;font-size:.875rem;cursor:pointer;">Mengerti</button>
            </div>
        </div>
    </div>
@endif

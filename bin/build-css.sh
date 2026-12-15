#!/usr/bin/env bash
# Kompilasi CSS tanpa Node/npm memakai Tailwind CSS standalone CLI.
# Pemakaian: bin/build-css.sh [--watch]
# Binary diunduh otomatis ke bin/tailwindcss (diabaikan git) bila belum ada.
set -euo pipefail

cd "$(dirname "$0")/.."

TAILWIND_VERSION=4.3.3
BIN="bin/tailwindcss"

case "$(uname -s)-$(uname -m)" in
    Linux-x86_64) asset=tailwindcss-linux-x64; checksum=dc61b3ac6b8c9ca874c0cc4c57b2409791a64c5540404ca5f5367360babc313a ;;
    Linux-aarch64) asset=tailwindcss-linux-arm64; checksum=55fd0b241214eff3de1e8ee4f22796662f2d2e7a49bcfca7477cfd0bac398195 ;;
    Darwin-arm64) asset=tailwindcss-macos-arm64; checksum=cdf646702987a743464dff4d9c60fd4480d1c1e73dd819a9a67f1078815dce9d ;;
    Darwin-x86_64) asset=tailwindcss-macos-x64; checksum=7922e0953f2110c05976e3bf58f14e643d90427575e766b7d433f5f80cbee7e1 ;;
    *) echo "Platform tidak didukung: $(uname -s)-$(uname -m)" >&2; exit 1 ;;
esac

verify_checksum() {
    local digest
    if command -v sha256sum >/dev/null; then
        digest=$(sha256sum "$1") || return
    else
        digest=$(shasum -a 256 "$1") || return
    fi
    [ "${digest%% *}" = "$checksum" ]
}

if [ ! -x "$BIN" ] || ! verify_checksum "$BIN"; then
    temp_binary=$(mktemp "${BIN}.XXXXXX")
    trap 'rm -f "$temp_binary"' EXIT
    echo "Mengunduh Tailwind CSS v${TAILWIND_VERSION} (${asset})..."
    curl -fsSL --connect-timeout 10 --max-time 300 -o "$temp_binary" "https://github.com/tailwindlabs/tailwindcss/releases/download/v${TAILWIND_VERSION}/${asset}"
    if ! verify_checksum "$temp_binary"; then
        echo "Checksum Tailwind CSS tidak cocok." >&2
        exit 1
    fi
    chmod +x "$temp_binary"
    mv -f "$temp_binary" "$BIN"
    trap - EXIT
fi

watch=()
if [ "${1:-}" = "--watch" ]; then
    watch=(--watch=always)
else
    watch=(--minify)
fi

mkdir -p public/css/filament/admin

"$BIN" -i resources/css/public.css -o public/css/public.css "${watch[@]}" &
public_pid=$!
"$BIN" -i resources/css/filament/admin/theme.css -o public/css/filament/admin/theme.css "${watch[@]}" &
admin_pid=$!

status=0
wait "$public_pid" || status=$?
wait "$admin_pid" || status=$?
exit "$status"

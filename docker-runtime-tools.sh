#!/bin/sh
# Released Cbox tools only. No OS packages or mutable release selection.
set -eu
arch=${1:?Expected amd64 or arm64}
out=${2:?Expected output directory}
case "$arch" in
  amd64)
    init_sha=ef00ee73ba337d0619cf2f0b3671e7ca722c3139ebe39eeeebd81d6a02b662c6
    exporter_sha=f563eac10ad53081b2ee876597671acabd54345616aab6af2d7ea160d27fd5ac
    ;;
  arm64)
    init_sha=7772c067832af08a576a39027f1805d091165346a97e0dfff0b1fe0002042e24
    exporter_sha=c8e99365e7e49c50c2c1d2d4e3e76bbf27abbfe438bbc0e08401313af9026cdb
    ;;
  *) echo 'Unsupported runtime architecture' >&2; exit 1 ;;
esac
case "$arch" in
  amd64) init_asset=896373107; exporter_asset=896369527 ;;
  arm64) init_asset=896373110; exporter_asset=896370156 ;;
esac
mkdir -p "$out"
# The public release URL sometimes answers 504 while the API serves the same asset;
# the pinned SHA-256 below decides integrity whichever source answered.
fetch() {
  curl --fail --silent --show-error --location --proto '=https' --proto-redir '=https' --connect-timeout 15 --max-time 180 \
    --retry 4 --retry-all-errors --retry-delay 5 "$2" -o "$1" \
  || curl --fail --silent --show-error --location --proto '=https' --proto-redir '=https' --connect-timeout 15 --max-time 180 \
    --retry 4 --retry-all-errors --retry-delay 5 -H 'Accept: application/octet-stream' "$3" -o "$1"
}
fetch "$out/cbox-init" "https://github.com/cboxdk/init/releases/download/v3.10.1/cbox-init-linux-$arch" \
  "https://api.github.com/repos/cboxdk/init/releases/assets/$init_asset"
fetch "$out/fpm-exporter" "https://github.com/cboxdk/fpm-exporter/releases/download/v3.1.4/fpm-exporter-linux-$arch" \
  "https://api.github.com/repos/cboxdk/fpm-exporter/releases/assets/$exporter_asset"
printf '%s  %s\n' "$init_sha" "$out/cbox-init" "$exporter_sha" "$out/fpm-exporter" | sha256sum -c -
chmod 0755 "$out/cbox-init" "$out/fpm-exporter"

#!/usr/bin/env bash
# Sinkronisasi satu folder lokal ke server lewat FTPS (lftp) untuk workflow Deploy.
#   ftp-sync.sh <folder-lokal> <folder-server/> [file-exclude]
# Butuh env: FTP_SERVER, FTP_USERNAME, LFTP_PASSWORD (password tidak pernah ditulis ke perintah/log).
set -euo pipefail

local_dir="$1"
remote_dir="${2%/}"
exclude_file="${3:-}"
here="$(cd "$(dirname "$0")" && pwd)"
work="$(mktemp -d)"
trap 'rm -rf "$work"' EXIT

# Rantai sertifikat selalu diverifikasi; nama host hanya bisa dicek bila FTP_SERVER berupa nama host (bukan IP).
check_hostname=true
if [[ "$FTP_SERVER" =~ ^[0-9.]+$ || "$FTP_SERVER" == *:* ]]; then
    check_hostname=false
fi

settings=$(cat <<EOF
set dns:order "inet"
set ftp:passive-mode true
set ftp:ssl-force true
set ftp:ssl-protect-data true
set ftp:ssl-protect-list true
set ftp:ssl-copy-sid true
set ssl:verify-certificate true
set ssl:check-hostname $check_hostname
set net:timeout 60
set net:max-retries 5
set net:reconnect-interval-base 5
set xfer:clobber true
open --env-password -u "$FTP_USERNAME" "ftp://$FTP_SERVER"
EOF
)

echo "→ Mengambil manifest deploy sebelumnya dari $remote_dir/"
lftp -c "$settings
mkdir -p -f \"$remote_dir\"
cd \"$remote_dir\"
get -O \"$work\" .ftp-deploy-manifest" >/dev/null 2>&1 || echo "  (belum ada manifest: semua file akan diunggah)"

python3 "$here/ftp-plan.py" \
    --local "$local_dir" \
    --old-manifest "$work/.ftp-deploy-manifest" \
    --new-manifest "$work/new-manifest" \
    --script "$work/transfer.lftp" \
    ${exclude_file:+--exclude-file "$exclude_file"}

echo "→ Mengunggah perubahan ke $remote_dir/"
lftp -c "$settings
set cmd:fail-exit true
lcd \"$local_dir\"
cd \"$remote_dir\"
source \"$work/transfer.lftp\"
put -O . \"$work/new-manifest\" -o .ftp-deploy-manifest"

echo "✓ Selesai: $remote_dir/"

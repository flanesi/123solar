#!/bin/bash
# Try this version beside the 123Solar in use, without touching it.
#
#   sudo bash trial.sh            install the trial copy, or renew it
#   sudo bash trial.sh remove     remove it
#
# The folder of the 123Solar in use can follow: sudo bash trial.sh install /srv/http/123solar
#
# The trial copy is a folder with -trial at the end of its name. It has a copy
# of the configuration, and it only reads the data of the 123Solar in use.
# It can't query the inverter: there the logger, the protocols, the start/stop
# button and the updater are replaced by files that do nothing.
set -euo pipefail

ACTION=${1:-install}
SRC=$(realpath -m "${2:-/var/www/123solar}")
DST=$SRC-trial
URL=${TRIAL_URL:-https://codeload.github.com/flanesi/123solar/tar.gz/refs/heads/sviluppo-2.0}
MARK=$DST/.123solar-trial

die() { echo "ERROR: $*" >&2; echo "The 123Solar in use has not been changed." >&2; exit 1; }

remove() {
	[ -f "$MARK" ] || die "$DST is not a trial copy, it is not removed"
	[ ! -L "$DST/data" ] || rm "$DST/data" # only the link, the data stay
	[ ! -e "$DST/data" ] || die "$DST/data is not a link, remove $DST by hand"
	rm -rf --one-file-system "$DST"
}

[ "$(id -u)" = 0 ] || die "run it with sudo"
if [ "$ACTION" = remove ]; then
	[ -e "$DST" ] || { echo "There is no trial copy in $DST"; exit 0; }
	remove
	echo "Removed $DST. The 123Solar in use has not been changed."
	exit 0
fi
[ "$ACTION" = install ] || die "use install or remove"
[ -f "$SRC/config/config_main.php" ] && [ -d "$SRC/data" ] || die "no 123Solar in $SRC, write its folder: sudo bash $0 install /folder/123solar"
php -r 'exit(PHP_VERSION_ID < 70400 ? 1 : 0);' || die "PHP 7.4 or later is needed"
[ ! -e "$DST" ] || [ -f "$MARK" ] || die "$DST exists and is not a trial copy"

TMP=$(mktemp -d)
trap 'rm -rf "$TMP"' EXIT
echo "Downloading..."
curl -fsSL --max-time 300 "$URL" -o "$TMP/a.tar.gz" || die "download failed"
mkdir "$TMP/new"
tar -xzf "$TMP/a.tar.gz" -C "$TMP/new" --strip-components=1 --no-same-owner || die "the archive is damaged"
NEW=$TMP/new
[ -f "$NEW/ui/index.php" ] || die "the archive is not the expected one"

# Configuration: a copy
rm -rf "$NEW/config" "$NEW/data"
cp -a "$SRC/config" "$NEW/config"
[ ! -f "$DST/config/config_ui.php" ] || cp -a "$DST/config/config_ui.php" "$NEW/config/" # from the trial that is renewed
for s in "$SRC"/styles/*/; do
	[ -d "$NEW/styles/$(basename "$s")" ] || cp -a "$s" "$NEW/styles/"
done

# Nothing here may query the inverter or write in the data in use
for f in "$NEW"/scripts/protocols/*.php; do
	echo "<?php \$RET = 'NOK'; \$CMD_POOLING = 'Trial copy, the inverter is not queried'; \$CMD_RETURN = ''; return false; ?>" > "$f"
done
for f in "$NEW"/scripts/{123solar,boot123s,daemon_start,daemon_stop}.php "$NEW"/scripts/daemons/*.php; do
	[ ! -f "$f" ] || echo "<?php die('Trial copy, the logger does not run here'); ?>" > "$f"
done
for f in admin_new comtester update update2 updater admin_pvo2; do
	echo "<?php echo \"Not available in the trial copy. <a href='admin.php'>Back</a>\"; ?>" > "$NEW/admin/$f.php"
done
sed -i "s/\$startstop = \$_GET\['startstop'\];/\$startstop = null; \/\/ trial copy/" "$NEW/admin/admin.php"
sed -i -E '/^\s*(mkdir|chmod)\("\.\.\/data\//d' "$NEW/admin/admin_invt2.php"
! grep -q "startstop = \$_GET" "$NEW/admin/admin.php" && ! grep -qE '(mkdir|chmod)\(' "$NEW/admin/admin_invt2.php" || die "the start button could not be disabled"
php -l "$NEW/admin/admin.php" > /dev/null && php -l "$NEW/admin/admin_invt2.php" > /dev/null || die "the trial copy is not correct"

touch "$NEW/.123solar-trial"
chmod 755 "$NEW"
# Everything belongs to the user of the web server, the owner of the configuration in use
OWNER=$(stat -c %U:%G "$SRC/config")
[ "$OWNER" != root:root ] || ! id www-data > /dev/null 2>&1 || OWNER=www-data:www-data
chown -R "$OWNER" "$NEW" # before the link, that must not be followed
ln -s "$SRC/data" "$NEW/data"
chown -h "$OWNER" "$NEW/data"
[ ! -e "$DST" ] || remove
mv "$NEW" "$DST"

echo "
Done. The trial copy is in $DST, all its files belong to $OWNER
Open the address of your 123Solar, with -trial after 123solar.
For example: http://$(hostname -I 2>/dev/null | cut -d' ' -f1)/$(basename "$DST")/
To remove it: sudo bash $0 remove $([ "$SRC" = /var/www/123solar ] || echo "$SRC")"

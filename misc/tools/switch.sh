#!/bin/bash
# Replace the 123Solar in use with this version, with a complete backup.
#
#   sudo bash switch.sh           only check, nothing is changed
#   sudo bash switch.sh go        backup and switch
#   sudo bash switch.sh back      return to the previous version, keeping the new data
#
# The folder of 123Solar can follow: sudo bash switch.sh go /srv/http/123solar
#
# The previous folder is moved, whole, to /var/backups/123solar/DATE: it is the
# backup. Configuration, data, own styles and own protocols are copied from it.
# If something goes wrong the previous version is put back and started again.
set -euo pipefail

ACTION=${1:-check}
SRC=$(realpath -m "${2:-/var/www/123solar}")
URL=${SWITCH_URL:-https://codeload.github.com/flanesi/123solar/tar.gz/refs/heads/sviluppo-2.0}
BASE=${SWITCH_BACKUP:-/var/backups/123solar}
SYSTEMD=${SWITCH_SYSTEMD:-/etc/systemd/system}
STAGE=0 # 1 logger stopped, 2 previous version moved away
MODE=none UNIT= DROPIN= WAS=0 TMP= BK=

die() { echo "ERROR: $*" >&2; exit 1; }
say() { echo "- $*"; }

# ---------- The logger ----------
# Processes of the logger that belong to a folder
pids() {
	local p
	for p in $(pgrep -f '123solar\.php' || true); do
		[[ "$(cat "/proc/$p/comm" 2>/dev/null)" == php* ]] || continue
		case "$(readlink "/proc/$p/cwd" 2>/dev/null)/" in "$1"/*) echo "$p" ;; esac
	done
}
find_unit() {
	local f n found=()
	command -v systemctl > /dev/null || return 0
	for f in "$SYSTEMD"/*.service /lib/systemd/system/*.service; do
		[ -f "$f" ] && grep -qE '^Exec[A-Za-z]*=.*(123solar|boot123s)\.php' "$f" || continue
		n=$(basename "$f")
		{ systemctl is-enabled "$n" || systemctl is-active "$n"; } > /dev/null 2>&1 || continue
		[[ " ${found[*]:-} " == *" $n "* ]] || found+=("$n")
		[ -n "$UNIT" ] || UNITFILE=$f
		UNIT=$n
	done
	[ ${#found[@]} -lt 2 ] || die "more than one service starts 123Solar: ${found[*]}. Disable the one you don't use"
	[ -n "$UNIT" ] || return 0
	if grep -qE '^ExecStart=.*boot123s\.php' "$UNITFILE"; then
		MODE=boot
		return 0
	fi
	MODE=service
	EXEC=$(sed -nE 's/^ExecStart=(.*[^ ]) *$/\1/p' "$UNITFILE" | tail -1)
	[[ "$EXEC" == *123solar.php || "$EXEC" == *'123solar.php --service' ]] || die "$UNITFILE: ExecStart is not the expected one: $EXEC"
	[ "$(realpath -m "$(sed -n 's/^WorkingDirectory=//p' "$UNITFILE" | tail -1)")" = "$SRC/scripts" ] || die "$UNITFILE is for another folder"
}
stop_logger() {
	local i p
	[ "$MODE" != service ] || systemctl stop "$UNIT"
	for p in $(pids "$SRC"); do kill "$p" 2>/dev/null || true; done
	for i in $(seq 40); do
		[ -n "$(pids "$SRC")" ] || { rm -f "$SRC/scripts/123solar.pid"; return 0; }
		sleep .5
	done
	return 1
}
start_logger() {
	case $MODE in
	service) systemctl start "$UNIT" ;;
	*) # the same command of the admin
		runuser -u "${OWNER%%:*}" -- sh -c 'cd "$1/scripts" && { nohup php 123solar.php > /dev/null 2>&1 & echo $! > 123solar.pid; }' sh "$SRC" ;;
	esac
}
# Total counter of the live values, one line for each inverter: number, seconds, kWh
counters() {
	php -r '
	define("checkaccess", TRUE); chdir($argv[1] . "/scripts");
	include "../config/config_main.php"; include "../config/memory.php";
	$l = is_file($LIVEMEMORY) ? json_decode(file_get_contents($LIVEMEMORY), true) : array();
	$m = is_file($MEMORY) ? json_decode(file_get_contents($MEMORY), true) : array();
	for ($i = 1; $i <= $NUMINV; $i++) {
		echo $i, " ", (int) ($l["SDTE$i"] ?? 0), " ", (float) ($l["KWHT$i"] ?? 0), " ", empty($m["awake"]) ? 0 : 1, "\n";
	}' "$1"
}

# ---------- Undo ----------
put_back() {
	[ ! -d "$SRC" ] || mv "$SRC" "$BK/new-not-used-$RANDOM"
	mv "$BK/123solar" "$SRC"
	if [ -n "$DROPIN" ] && [ -f "$DROPIN" ]; then
		rm "$DROPIN"
		rmdir "$(dirname "$DROPIN")" 2>/dev/null || true
		systemctl daemon-reload
	fi
}
finish() {
	local rc=$?
	trap - EXIT INT TERM HUP
	set +e
	[ -z "$TMP" ] || rm -rf "$TMP"
	if [ "$rc" != 0 ] && [ "$STAGE" -gt 0 ]; then
		echo "Going back to the previous version..." >&2
		if [ "$STAGE" -ge 2 ]; then
			stop_logger
			put_back || { echo "It could not be put back. It is whole in $BK/123solar" >&2; exit 2; }
		fi
		[ "$WAS" = 0 ] || start_logger
		echo "The previous version is in place, as before." >&2
	elif [ "$rc" != 0 ]; then
		echo "Nothing has been changed." >&2
	fi
	exit "$rc"
}
trap finish EXIT
trap 'exit 130' INT TERM HUP

[ "$(id -u)" = 0 ] || die "run it with sudo"
case $ACTION in check|go|back) ;; *) die "use check, go or back" ;; esac
[ -f "$SRC/config/config_main.php" ] && [ -d "$SRC/data" ] && [ ! -L "$SRC/data" ] || die "no 123Solar in $SRC, write its folder: sudo bash $0 $ACTION /folder/123solar"
OWNER=$(stat -c %U:%G "$SRC/config")
[ "$OWNER" != root:root ] || ! id www-data > /dev/null 2>&1 || OWNER=www-data:www-data
find_unit
[ -z "$(pids "$SRC")" ] || WAS=1

# ---------- Back to the previous version ----------
if [ "$ACTION" = back ]; then
	BK=$(cat "$BASE/last" 2>/dev/null || true)
	[ -n "$BK" ] && [ -d "$BK/123solar" ] || die "there is no backup made by this command"
	[ "$(cat "$BK/folder")" = "$SRC" ] || die "the last backup is of $(cat "$BK/folder")"
	DROPIN=$(cat "$BK/dropin" 2>/dev/null || true)
	echo "Going back to the version saved in $BK"
	STAGE=1
	stop_logger || die "123Solar does not stop"
	# What has been recorded in the meantime is not lost
	rm -rf "$BK/data-new"
	cp -a "$SRC/data" "$BK/data-new"
	rm -f "$BK/data-new/123solar.stop"
	mv "$BK/123solar/data" "$BK/data-before-switch"
	mv "$BK/data-new" "$BK/123solar/data"
	put_back
	rm "$BASE/last"
	STAGE=0
	WAS=$(cat "$BK/running")
	[ "$WAS" = 0 ] || start_logger
	echo "Done. The previous version is in $SRC, with the data recorded until now."
	exit 0
fi

# ---------- Checks ----------
echo "Checking $SRC"
php -r 'exit(PHP_VERSION_ID < 70400 ? 1 : 0);' || die "PHP 7.4 or later is needed"
grep -q "UPDATEURL" "$SRC/scripts/version.php" && die "this version is already in use. To go back: sudo bash $0 back"
say "version in use: $(php -r 'include $argv[1]; echo $VERSION;' "$SRC/scripts/version.php")"
say "files of: $OWNER"
case $MODE in
service) say "started by the system: $UNITFILE" ;;
boot) say "started at boot through the web server: $UNITFILE" ;;
none) say "started from the administration" ;;
esac
say "logger: $([ "$WAS" = 1 ] && echo running || echo stopped)"
mkdir -p "$BASE"
chmod 700 "$BASE"
[ "$(stat -c %d "$BASE")" = "$(stat -c %d "$(dirname "$SRC")")" ] || die "$BASE is on another disk, choose a folder on the same one out of the web server: sudo SWITCH_BACKUP=/folder bash $0 $ACTION"
NEED=$(($(du -sm "$SRC/data" | cut -f1) + 100)) FREE=$(df -Pm "$BASE" | awk 'NR == 2 { print $4 }')
say "disk: ${NEED} MB needed, $FREE MB free"
[ "$FREE" -gt "$NEED" ] || die "not enough free space"

# A correction of the counter written by hand in the protocol becomes a setting
OFFSETS=$(php -r '
	define("checkaccess", TRUE); chdir($argv[1] . "/scripts"); include "../config/config_main.php";
	for ($i = 1; $i <= $NUMINV; $i++) {
		include "../config/config_invt$i.php";
		$p = @file_get_contents("protocols/" . ${"PROTOCOL$i"} . ".php");
		if (empty(${"KWHTOFFSET$i"}) && preg_match("/^\s*\\\$KWHT_OFFSET\s*=\s*(-?\d+(?:\.\d+)?)\s*;/m", $p, $x) && preg_match("/\+\s*\\\$KWHT_OFFSET/", $p)) {
			echo "$i $x[1]\n";
		}
	}' "$SRC")
[ -z "$OFFSETS" ] || while read -r i v; do say "inverter $i: correction of the counter $v kWh, it will be in the settings"; done <<< "$OFFSETS"
BEFORE=$(counters "$SRC")
while read -r i _ k _; do say "inverter $i: counter $k kWh"; done <<< "$BEFORE"

TMP=$(mktemp -d "$BASE/tmp.XXXXXX")
echo "Downloading..."
curl -fsSL --max-time 300 "$URL" -o "$TMP/a.tar.gz" || die "download failed"
mkdir "$TMP/new"
tar -xzf "$TMP/a.tar.gz" -C "$TMP/new" --strip-components=1 --no-same-owner || die "the archive is damaged"
NEW=$TMP/new
[ -f "$NEW/ui/index.php" ] && grep -q UPDATEURL "$NEW/scripts/version.php" || die "the archive is not the expected one"
say "new version: $(php -r 'include $argv[1]; echo $VERSION;' "$NEW/scripts/version.php")"

# Protocols, styles and protections of the web server that are not in this version
for f in "$SRC"/scripts/protocols/* "$SRC"/styles/*/; do
	r=${f#"$SRC"/}
	[ -e "$NEW/${r%/}" ] || { say "own file, it is kept: ${r%/}"; cp -a "${f%/}" "$NEW/${r%/}"; }
done
while IFS= read -r f; do
	say "own file, it is kept: ${f#"$SRC"/}"
	mkdir -p "$NEW/$(dirname "${f#"$SRC"/}")"
	cp -a "$f" "$NEW/${f#"$SRC"/}"
done < <(find "$SRC" \( -path "$SRC/data" -o -path "$SRC/.git" \) -prune -o -type f \( -name .htaccess -o -name .htpasswd -o -name .user.ini \) -print)
cp -a "$SRC/config/." "$NEW/config/"
if [ ! -f "$SRC/config/config_ui.php" ] && [ -f "$SRC-trial/config/config_ui.php" ]; then
	say "the settings of the web interface come from the trial copy"
	cp -a "$SRC-trial/config/config_ui.php" "$NEW/config/"
fi
[ -z "$OFFSETS" ] || while read -r i v; do
	php -r '
	$f = $argv[1]; $n = "KWHTOFFSET$argv[2]"; $s = file_get_contents($f);
	$s = preg_replace("/^\s*\\\$$n\s*=.*\R/m", "", $s);
	$k = strrpos($s, "?>"); $k = $k === false ? strlen($s) : $k;
	file_put_contents($f, rtrim(substr($s, 0, $k)) . "\n\$$n=$argv[3];\n?>\n");
	define("checkaccess", TRUE); include $f;
	exit((float) ${$n} === (float) $argv[3] ? 0 : 1);' "$NEW/config/config_invt$i.php" "$i" "$v" || die "the correction of the counter could not be saved"
done <<< "$OFFSETS"
for f in "$NEW"/config/config_*.php "$NEW"/scripts/*.php; do php -l "$f" > /dev/null || die "$f is not correct"; done

if [ "$ACTION" = check ]; then
	echo "
Everything is ready, nothing has been changed. To switch: sudo bash $0 go $([ "$SRC" = /var/www/123solar ] || echo "$SRC")"
	exit 0
fi

# ---------- Switch ----------
BK=$BASE/$(date +%Y%m%d-%H%M%S)
mkdir "$BK"
echo "$SRC" > "$BK/folder"
echo "$WAS" > "$BK/running"
[ -z "$UNIT" ] || cp -a "$UNITFILE" "$BK/"
STAGE=1
echo "Stopping the logger..."
stop_logger || die "123Solar does not stop"
echo "Copying the data..."
rm -rf "$NEW/data"
cp -a "$SRC/data" "$NEW/data"
chmod 755 "$NEW"
chown -R "$OWNER" "$NEW"
sync
mv "$SRC" "$BK/123solar"
STAGE=2
mv "$NEW" "$SRC"
if [ "$MODE" = service ] && [[ "$EXEC" != *--service ]]; then # so that the start/stop button works
	DROPIN=$SYSTEMD/$UNIT.d/123solar2.conf
	mkdir -p "$(dirname "$DROPIN")"
	echo "$DROPIN" > "$BK/dropin"
	printf '# Written by misc/tools/switch.sh of 123Solar\n[Service]\nExecStart=\nExecStart=%s --service\n' "$EXEC" > "$DROPIN"
	! grep -q '^ExecStartPost=.*123solar\.pid' "$UNITFILE" || echo 'ExecStartPost=' >> "$DROPIN"
	systemctl daemon-reload
fi

if [ "$WAS" = 1 ]; then
	echo "Starting the logger..."
	T0=$(date +%s)
	start_logger
	sleep 5
	[ -n "$(pids "$SRC")" ] || die "123Solar does not start"
	# By day, the counter must go on from where it was
	if grep -q ' 1$' <<< "$BEFORE"; then
		echo "Waiting for the first reading..."
		OK=
		for _ in $(seq "${SWITCH_WAIT:-45}"); do
			sleep 2
			OK=1
			while read -r i s k _ && read -r _ _ b _ <&3; do
				[ "$s" -ge "$T0" ] || { OK=; continue; }
				awk "BEGIN { exit ($b > 0 && ($k - $b > 100 || $b - $k > 100)) }" || die "inverter $i: the counter was $b kWh and now is $k kWh"
			done < <(counters "$SRC") 3<<< "$BEFORE"
			[ -z "$OK" ] || break
		done
		[ -n "$OK" ] && say "reading received: $(counters "$SRC" | awk '{ print "inverter " $1 ", counter " $3 " kWh" }' | paste -sd';')" || echo "No reading yet: look at the page in some minutes"
	fi
	[ -n "$(pids "$SRC")" ] || die "123Solar stopped by itself"
fi
echo "$BK" > "$BASE/last"
STAGE=0
echo "
Done. 123Solar $(php -r 'include $argv[1]; echo str_replace("123Solar ", "", $VERSION);' "$SRC/scripts/version.php") is in $SRC, all its files belong to $OWNER
The previous version is whole in $BK/123solar
To go back to it, keeping the data recorded in the meantime: sudo bash $0 back $([ "$SRC" = /var/www/123solar ] || echo "$SRC")"
[ ! -f "$SRC-trial/.123solar-trial" ] || echo "The trial copy is not needed anymore: sudo bash trial.sh remove"

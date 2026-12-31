// Compare '123Solar 2.0.0' like versions. A suffix (2.0.0-dev) comes before its release
function isNewerVersion(last, current) {
	function parse(v) {
		var m = /(\d+(?:\.\d+)+)(-\S+)?/.exec(v || '');
		return m ? { n: m[1].split('.').map(Number), pre: !!m[2] } : null;
	}
	var a = parse(last), b = parse(current);
	if (!a || !b) { return false; }
	for (var i = 0; i < Math.max(a.n.length, b.n.length); i++) {
		var d = (a.n[i] || 0) - (b.n[i] || 0);
		if (d) { return d > 0; }
	}
	return b.pre && !a.pre;
}

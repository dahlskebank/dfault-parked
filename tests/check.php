<?php
// =====================================================================
//  tests/check.php — render every page for many hosts, check the HTML
// ---------------------------------------------------------------------
//  PHP isn't on PATH, so run it with Laragon's PHP from the project root:
//    "E:/vlaragon/bin/php/php-8.3.30-Win32-vs16-x64/php.exe" tests/check.php
//  Options:
//    --dump=DIR    also save every rendered page into DIR (for diffing)
//    --dump-only   only save pages, skip the checks
//  Exit code 0 = all checks passed, 1 = something failed, 2 = wrong options.
// =====================================================================

$root = dirname(__DIR__) . '/src';

// Load the domain list the same way the site does.
$_SERVER['HTTP_HOST'] = '';
require $root . '/config.php';

$dump = null;
$dumpOnly = in_array('--dump-only', $argv, true);
foreach ($argv as $arg) {
	if (strpos($arg, '--dump=') === 0) {
		$dump = substr($arg, 7);
		if (!is_dir($dump)) {
			mkdir($dump, 0777, true);
		}
	}
}

if ($dumpOnly && !$dump) {
	fwrite(STDERR, "--dump-only needs --dump=DIR, or there is nowhere to save the pages\n");
	exit(2);
}

$checks = 0;
$failures = 0;
function check($ok, $label) {
	global $checks, $failures;
	$checks++;
	if (!$ok) {
		$failures++;
		echo "FAIL  $label\n";
	}
}

// Run PHP code in its own process, so pages can't leak variables into each
// other. Returns [what it printed, its error messages].
function run_php($code, $args) {
	$cmd = array_merge([PHP_BINARY, '-d', 'display_errors=stderr', '-d', 'error_reporting=-1', '-r', $code, '--'], $args);
	$proc = proc_open($cmd, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
	$out = stream_get_contents($pipes[1]);
	$err = stream_get_contents($pipes[2]);
	fclose($pipes[1]);
	fclose($pipes[2]);
	proc_close($proc);
	return [$out, trim($err)];
}

// Render one page as if the browser sent "Host: $host".
function render($page, $host) {
	global $root;
	return run_php('$_SERVER["HTTP_HOST"] = $argv[1]; chdir($argv[2]); include $argv[3];', [$host, $root, $page]);
}

// Render only the <head>, with this Google Analytics ID in the config.
function render_head_with_ga($gaId) {
	global $root;
	$code = '$_SERVER["HTTP_HOST"] = "kiande.com"; require $argv[1] . "/config.php";
		$settings["ga_id"] = json_decode($argv[2]);
		$pageTitle = "Test"; $robots = "noindex"; $isHome = false;
		require $argv[1] . "/partials/head.php";';
	return run_php($code, [$root, json_encode($gaId)]);
}

// Mistakes in one domain's entry that the page itself hides, because a
// missing or misspelled key silently falls back to $defaults.
function config_problems($entry, $defaults) {
	$problems = [];
	foreach (array_diff(array_keys($entry), array_keys($defaults)) as $key) {
		$problems[] = "unknown key '$key'";
	}
	foreach (['title', 'background_image', 'gradient', 'bg_opacity', 'overlay_opacity'] as $key) {
		if (!isset($entry[$key])) {
			$problems[] = "missing '$key'";
		}
	}
	foreach (['bg_opacity', 'overlay_opacity'] as $key) {
		$v = $entry[$key] ?? 0;
		if (!(is_int($v) || is_float($v)) || $v < 0 || $v > 1) {
			$problems[] = "'$key' must be a number from 0 to 1";
		}
	}
	return $problems;
}

// WCAG contrast between two hex colours, 1 (same) to 21 (black on white).
function contrast($a, $b) {
	$light = function ($hex) {
		$sum = 0;
		foreach ([1 => 0.2126, 3 => 0.7152, 5 => 0.0722] as $pos => $weight) {
			$c = hexdec(substr($hex, $pos, 2)) / 255;
			$sum += $weight * ($c <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4);
		}
		return $sum + 0.05;
	};
	return max($light($a), $light($b)) / min($light($a), $light($b));
}

// Pull the bits we check out of the HTML.
function inspect($html) {
	$dom = new DOMDocument();
	libxml_use_internal_errors(true);
	$dom->loadHTML($html !== '' ? $html : '<html></html>'); // PHP 8 throws on an empty string
	libxml_clear_errors();
	$x = new DOMXPath($dom);
	$first = function ($query) use ($x) {
		$nodes = $x->query($query);
		return $nodes->length ? $nodes->item(0)->nodeValue : null;
	};
	return [
		'title'     => $first('//title'),
		'robots'    => $first('//meta[@name="robots"]/@content'),
		'canonical' => $first('//link[@rel="canonical"]/@href'),
		'og_url'    => $first('//meta[@property="og:url"]/@content'),
		'og_title'  => $first('//meta[@property="og:title"]/@content'),
		'og_desc'   => $first('//meta[@property="og:description"]/@content'),
		'og_image'  => $first('//meta[@property="og:image"]/@content'),
		'tw_card'   => $first('//meta[@name="twitter:card"]/@content'),
		'tw_image'  => $first('//meta[@name="twitter:image"]/@content'),
		'theme'     => $first('//meta[@name="theme-color"]/@content'),
		'style'     => $first('//head/style'),
		'h1_count'  => $x->query('//h1')->length,
		'footer'    => $first('//footer'),
		'links'     => array_map(function ($a) { return $a->nodeValue; }, iterator_to_array($x->query('//footer//a[@target]/@href'))),
	];
}

// 1. Lint every PHP file.
if (!$dumpOnly) {
	foreach (array_merge(glob("$root/*.php"), glob("$root/partials/*.php")) as $file) {
		exec(escapeshellarg(PHP_BINARY) . ' -l ' . escapeshellarg($file) . ' 2>&1', $lint, $status);
		check($status === 0, 'lint ' . basename($file) . ': ' . implode(' ', $lint));
		$lint = [];
	}
	if (!isset($defaults)) {
		echo "FAIL  config.php has no \$defaults yet (old structure)\n";
		exit(1);
	}
}

// 2. Hosts to try: [what the browser sends, config key it must resolve to (null = unknown)].
$hosts = [];
foreach (array_keys($configs) as $d) {
	$hosts[] = [$d, $d];
}
$hosts[] = ['kiande.com:443', 'kiande.com'];
$hosts[] = ['kiande.com.', 'kiande.com'];
$hosts[] = ['WWW.Kiande.com', 'kiande.com'];
$hosts[] = ['unknown.example', null];
$hosts[] = ['', null];

$pages = [
	'index.php' => ['suffix' => 'Coming Soon',        'robots' => 'index, follow', 'home' => true],
	'404.php'   => ['suffix' => '404 Page Not Found', 'robots' => 'noindex',       'home' => false],
	'403.php'   => ['suffix' => '403 Access Denied',  'robots' => 'noindex',       'home' => false],
];

foreach ($pages as $page => $p) {
	foreach ($hosts as [$host, $key]) {
		[$html, $err] = render($page, $host);
		$label = sprintf('%-9s %-24s', $page, $host === '' ? '(empty)' : $host);
		if ($dump) {
			$name = str_replace('.php', '', $page) . '__' . preg_replace('/[^a-z0-9.]+/i', '_', $host === '' ? 'empty' : $host);
			file_put_contents("$dump/$name.html", $html);
		}
		if ($dumpOnly) {
			continue;
		}

		check($err === '', "$label PHP printed: " . strtok($err, "\n"));
		check($html !== '', "$label rendered an empty page");
		if ($html === '') {
			continue; // nothing to inspect
		}

		$i     = inspect($html);
		$known = $key !== null;
		$s     = $known ? array_merge($defaults, $configs[$key]) : $defaults;
		$ogT   = $s['og_title'] !== null ? $s['og_title'] : $s['title'];
		$seo   = $known && $p['home'];
		$img   = $s['background_image'];
		$url   = "https://$key/";
		$wantAccent = strtolower($s['accent']);
		$wantGrad   = array_map('strtolower', $s['gradient'] ?? []);
		$wantTheme  = $wantGrad[0] ?? '(no gradient in config)';
		// Share images carry ?v= too, or link previews could show an old one.
		$isImg = function ($got) use ($key, $img) {
			return (bool) preg_match('#^' . preg_quote("https://$key$img", '#') . '\?v=\d+$#', (string) $got);
		};

		check($i['title'] === ($known ? "{$s['title']} | {$p['suffix']}" : $p['suffix']), "$label title is '{$i['title']}'");
		check($i['robots'] === ($known ? $p['robots'] : 'noindex'), "$label robots is '{$i['robots']}'");
		check($i['canonical'] === ($seo ? $url : null), "$label canonical is '" . ($i['canonical'] ?? 'none') . "'");
		check($i['og_url'] === ($seo ? $url : null), "$label og:url is '" . ($i['og_url'] ?? 'none') . "'");
		check($i['og_title'] === ($seo ? $ogT : null), "$label og:title is '" . ($i['og_title'] ?? 'none') . "'");
		check($i['og_desc'] === ($seo ? $s['og_description'] : null), "$label og:description is '" . ($i['og_desc'] ?? 'none') . "'");
		check($seo && $img ? $isImg($i['og_image']) : $i['og_image'] === null, "$label og:image is '" . ($i['og_image'] ?? 'none') . "'");
		check($seo && $img ? $isImg($i['tw_image']) : $i['tw_image'] === null, "$label twitter:image is '" . ($i['tw_image'] ?? 'none') . "'");
		check($i['tw_card'] === ($seo ? ($img ? 'summary_large_image' : 'summary') : null), "$label twitter:card is '" . ($i['tw_card'] ?? 'none') . "'");
		if ($img) {
			check(strpos((string) $i['style'], $img . '?v=') !== false, "$label background image missing or not cache-busted");
		}
		if ($img) {
			check(is_file($root . $img), "$label background image file missing: $img");
			check(strpos((string) $i['style'], "--bg-opacity: {$s['bg_opacity']};") !== false, "$label --bg-opacity is not {$s['bg_opacity']}");
			check(strpos((string) $i['style'], "--overlay-opacity: {$s['overlay_opacity']};") !== false, "$label --overlay-opacity is not {$s['overlay_opacity']}");
		}
		// Footer: all four labels everywhere, but no link to the page you're on.
		foreach (['dfault.it' => 'D-FAULT PARKED', 'dahlskebank.com' => 'Powered by dB', 'danieldahl.com' => 'Fueled by dD', 'dxd.no' => 'Pinnacle of dxD'] as $site => $text) {
			check(strpos((string) $i['footer'], $text) !== false, "$label footer lacks '$text'");
			check(in_array("https://$site/", $i['links'], true) === ($key !== $site), "$label footer link to $site: " . ($key === $site ? 'links to itself' : 'missing'));
		}
		// The address bar takes the gradient's first colour; text keeps the accent.
		check($i['theme'] === $wantTheme, "$label theme-color is '{$i['theme']}', expected $wantTheme");
		check(strpos((string) $i['style'], "--accent: $wantAccent;") !== false, "$label --accent is not $wantAccent");
		$wantCss = '--bg-gradient: linear-gradient(90deg, ' . implode(', ', $wantGrad) . ');';
		check($wantGrad && strpos((string) $i['style'], $wantCss) !== false, "$label missing '$wantCss'");
		check($i['h1_count'] === 1, "$label has {$i['h1_count']} <h1> elements, expected 1");
		check(stripos($html, 'bootstrap') === false && stripos($html, 'bootswatch') === false, "$label still references Bootstrap");
		$hasCountdown = strpos($html, 'id="days"') !== false;
		$hasScript = (bool) preg_match('#<script src="/dfault\.js\?v=\d+"></script>#', $html);
		check($hasCountdown === $p['home'], "$label countdown markup present: " . var_export($hasCountdown, true));
		check($hasScript === $p['home'], "$label dfault.js loaded: " . var_export($hasScript, true));
	}
}

// Accent validation (Review Focus 2): a bad value must never reach the CSS.
if (!$dumpOnly) {
	require_once $root . '/partials/helpers.php';
	if (function_exists('color_or')) {
		check(color_or('#A1B2C3', '#ffc107') === '#a1b2c3', 'color_or keeps a valid colour, lower-cased');
		check(color_or('#ffc10', '#ffc107') === '#ffc107', 'color_or rejects a 5-digit typo');
		check(color_or('red', '#ffc107') === '#ffc107', 'color_or rejects colour names');
		check(color_or('#fff;}body{display:none', '#ffc107') === '#ffc107', 'color_or rejects CSS injection');
		check(color_or(null, '#ffc107') === '#ffc107', 'color_or handles a missing value');
	} else {
		check(false, 'color_or() is not defined in partials/helpers.php');
	}
	if (function_exists('gradient_or') && function_exists('color_or')) { // it calls color_or()
		$fb = ['#33b7e2', '#5e62b0', '#dc307c'];
		check(gradient_or(['#A53E1D', '#7e741b'], $fb) === ['#a53e1d', '#7e741b'], 'gradient_or keeps two valid colours, lower-cased');
		check(gradient_or(['#a53e1d', '#7e741b', '#1b637e', '#3d170b'], $fb) === ['#a53e1d', '#7e741b', '#1b637e', '#3d170b'], 'gradient_or allows four colours');
		check(gradient_or(['#a53e1d'], $fb) === $fb, 'gradient_or needs at least two colours');
		check(gradient_or(['#111111', '#222222', '#333333', '#444444', '#555555'], $fb) === $fb, 'gradient_or allows at most four colours');
		check(gradient_or(['#a53e1d', 'red'], $fb) === $fb, 'gradient_or rejects a bad colour');
		check(gradient_or(['#a53e1d', ['#7e741b']], $fb) === $fb, 'gradient_or rejects a nested array');
		check(gradient_or('#a53e1d', $fb) === $fb, 'gradient_or rejects a plain string');
		check(gradient_or(['#a53e1d', '#7e741b);}body{display:none'], $fb) === $fb, 'gradient_or rejects CSS injection');
		check(gradient_or(null, $fb) === $fb, 'gradient_or handles a missing value');
	} else {
		check(false, 'gradient_or() or color_or() is not defined in partials/helpers.php');
	}
}

// Every domain's config entry is complete, with no misspelled keys.
if (!$dumpOnly) {
	foreach ($configs as $d => $entry) {
		check(!config_problems($entry, $defaults), "config $d: " . implode(', ', config_problems($entry, $defaults)));
	}
	$good = ['title' => 'T', 'background_image' => '/img/t.jpg', 'gradient' => ['#111111', '#222222'], 'bg_opacity' => 0.65, 'overlay_opacity' => 0.00];
	$bad  = ['gradiant' => ['#111111', '#222222']] + $good;
	check(config_problems($good, $defaults) === [], 'config_problems accepts a complete entry');
	check(config_problems($bad, $defaults) === ["unknown key 'gradiant'"], 'config_problems finds a misspelled key');
	unset($bad['gradiant'], $bad['gradient']);
	check(config_problems($bad, $defaults) === ["missing 'gradient'"], 'config_problems finds a missing key');
	check(config_problems(['bg_opacity' => '0,65'] + $good, $defaults) === ["'bg_opacity' must be a number from 0 to 1"], 'config_problems finds a decimal comma');
	check(config_problems(['overlay_opacity' => 35] + $good, $defaults) === ["'overlay_opacity' must be a number from 0 to 1"], 'config_problems finds a percentage');

	// Unknown hosts show the text right on the default gradient, with no dark
	// overlay. 4.5 is the WCAG minimum for normal text such as the footer.
	check(round(contrast('#000000', '#ffffff'), 1) === 21.0, 'contrast() of black on white is 21');
	foreach ($defaults['gradient'] as $colour) {
		$ratio = round(contrast($defaults['accent'], $colour), 2);
		check($ratio >= 4.5, "default gradient $colour: amber text has contrast $ratio, needs 4.5");
	}

	// Google Analytics loads only when there is an ID.
	foreach ([null, ''] as $off) {
		[$html, $err] = render_head_with_ga($off);
		check($err === '' && stripos($html, 'gtag') === false, 'ga_id ' . var_export($off, true) . " must turn Analytics off. $err");
	}
	[$html, $err] = render_head_with_ga('G-TEST123');
	check(strpos($html, 'gtag/js?id=G-TEST123"') !== false && strpos($html, "gtag('config', \"G-TEST123\")") !== false, 'a real ga_id loads Analytics');
}

// 3. Literal spot checks, so a bug in the merge logic can't hide behind
//    expectations computed from the same config.
if (!$dumpOnly) {
	$i = inspect(render('index.php', 'WWW.KIANDE.COM:80')[0]);
	check($i['title'] === 'KiAnDe | Coming Soon', "spot: kiande title is '{$i['title']}'");
	$i = inspect(render('index.php', 'darkdictator.com')[0]);
	check($i['og_title'] === "Dark Dictator | Yes We're The Villains And We're Honest About It", "spot: apostrophes in og:title");
	$i = inspect(render('index.php', 'unknown.example')[0]);
	check($i['title'] === 'Coming Soon' && $i['canonical'] === null, "spot: unknown host title/canonical");
}

if ($dumpOnly) {
	echo "Dumped pages to $dump\n";
	exit(0);
}
echo $failures ? "$failures of $checks checks failed\n" : "All $checks checks passed\n";
exit($failures ? 1 : 0);

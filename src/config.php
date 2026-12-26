<?php
// =====================================================================
//  D-FAULT PARKED — domain config
// ---------------------------------------------------------------------
//  Every parked domain points at this same folder. This file works out
//  which domain the visitor typed, then picks that domain's settings.
//
//  Adding a domain: put its image in /img/, then add an entry to
//  $configs below with only the keys that differ from $defaults.
// =====================================================================

// ---------------------------------------------------------------------
// 1. Which domain is this?
// ---------------------------------------------------------------------
// HTTP_HOST is whatever the browser sent, e.g. "www.Kiande.com",
// "kiande.com:443" or "kiande.com." (a trailing dot is valid DNS).
// Normalise so all of those match the 'kiande.com' key.
$host   = strtolower(trim($_SERVER['HTTP_HOST'] ?? ''));
$host   = preg_replace('/:\d+$/', '', $host);   // strip :port
$host   = rtrim($host, '.');                    // strip trailing dot
$domain = preg_replace('/^www\./', '', $host);  // strip www.

// ---------------------------------------------------------------------
// 2. Defaults — every setting a domain can have, with its fallback
// ---------------------------------------------------------------------
$defaults = [
	'title'            => 'Coming Soon',
	'background_image' => '',        // '/img/name.jpg', or '' for gradient only
	'bg_opacity'       => 0.50,      // opacity of the whole image layer
	'overlay_opacity'  => 0.35,      // black overlay on top of the image
	'accent'           => '#ffc107', // text highlight: dfault "construction" amber
	'gradient'         => ['#115b74', '#383b75', '#9d1b55'], // 2–4 colours behind the image (Quartz's, darkened so amber stays readable without an image)
	'og_title'         => null,      // null = use title
	'og_description'   => 'D-FAULT PARKED',
	'ga_id'            => '',        // Google Analytics ID, '' or null = off
];

// ---------------------------------------------------------------------
// 3. Domains — only what differs from $defaults
// ---------------------------------------------------------------------
// Opacities stay listed on every domain because they're tuned per image.
$configs = [
	'arksanity.com' => [
		'title'				=> 'Arksanity Server',
		'background_image'	=> '/img/arksanity.jpg',
		'gradient'			=> ['#a53e1d', '#7e741b'],
		'bg_opacity'		=> 0.65,
		'overlay_opacity'	=> 0.50,
		'og_title'			=> 'Arksanity - ARK: Survival Evolved',
		'og_description'	=> 'Dedicated Linux Server for the Popular Game ARK: Survival Evolved'
	],
	'brutalina.com' => [
		'title'				=> 'Brutalina the Movie',
		'background_image'	=> '/img/brutalina.jpg',
		'gradient'			=> ['#a5691d', '#1b637e'],
		'bg_opacity'		=> 0.75,
		'overlay_opacity'	=> 0.50,
		'og_title'			=> 'Brutalina the Movie | Too Violent For Your Therapist',
		'og_description'	=> 'The bloodiest cinematic experience of the decade. So unhinged they almost cancelled it before filming started. Coming soonTM (probably).'
	],
	'compoundcomplex.com' => [
		'title'				=> 'Compound Complex',
		'background_image'	=> '/img/compoundcomplex.jpg',
		'gradient'			=> ['#1d6ba5', '#7e421b'],
		'bg_opacity'		=> 0.60,
		'overlay_opacity'	=> 0.75,
		'og_title'			=> 'Compound Complex | Sentences That Make English Teachers Quit',
		'og_description'	=> 'Grammar so convoluted even linguists need therapy. The only website that requires a flowchart to understand itself.'
	],
	'cybabes.org' => [
		'title'				=> 'Cybabes Society',
		'background_image'	=> '/img/cybabes.jpg',
		'gradient'			=> ['#1d84a5', '#7e341b'],
		'bg_opacity'		=> 0.75,
		'overlay_opacity'	=> 0.55,
		'og_title'			=> 'Cybabes | Your AI Waifus Are Finally Online (Fashionably 27 Years Late)',
		'og_description'	=> 'Virtual girlfriends who reply... eventually. Better personalities than your ex. Zero emotional baggage (until the update).'
	],
	'cybocop.com' => [
		'title'				=> 'Cybo Cop (TV Series)',
		'background_image'	=> '/img/cybocop.jpg',
		'gradient'			=> ['#a5521d', '#1b637e'],
		'bg_opacity'		=> 0.75,
		'overlay_opacity'	=> 0.35,
		'og_title'			=> 'Cybocop | Half Cop, Half Machine, All Existential Dread',
		'og_description'	=> 'Policing the Internet one bad take at a time. Will arrest you for bad grammar and poor life choices.'
	],
	'dahlskebank.com' => [
		'title'				=> 'Dahlske Bank',
		'background_image'	=> '/img/dahlskebank.jpg',
		'gradient'			=> ['#a5581d', '#1b537e'],
		'bg_opacity'		=> 0.65,
		'overlay_opacity'	=> 0.25,
		'og_title'			=> 'Dahlske Bank | Norwegian Banking With Questionable Ethics',
		'og_description'	=> 'Where your money goes to die... slowly and with excellent customer service. Coming soon (after the next audit).'
	],
	'danieldahl.com' => [
		'title'				=> 'Daniel Dahl',
		'background_image'	=> '/img/danieldahl.jpg',
		'gradient'			=> ['#a5401d', '#577e1b'],
		'bg_opacity'		=> 0.55,
		'overlay_opacity'	=> 0.65,
		'og_title'			=> 'Daniel Dahl | Professional Human, Amateur God',
		'og_description'	=> 'Full-time professional at being Daniel Dahl. Part-time deity. 100% Norwegian chaos energy.'
	],
	'darkdictator.com' => [
		'title'				=> 'The Dark Dictator',
		'background_image'	=> '/img/darkdictator.jpg',
		'gradient'			=> ['#a5541d', '#1b567e'],
		'bg_opacity'		=> 0.65,
		'overlay_opacity'	=> 0.50,
		'og_title'			=> 'Dark Dictator | Yes We\'re The Villains And We\'re Honest About It',
		'og_description'	=> 'Total world domination in progress. Please stand by. (Or else.)'
	],
	'fatalityfacilitator.com' => [
		'title'				=> 'Fatality Facilitator',
		'background_image'	=> '/img/fatalityfacilitator.jpg',
		'gradient'			=> ['#1d9aa5', '#7e241b'],
		'bg_opacity'		=> 0.35,
		'overlay_opacity'	=> 0.00,
		'og_title'			=> 'Fatality Facilitator | Making Death Slightly More Convenient',
		'og_description'	=> 'Professional help with your inevitable demise since 2005. Fast, discreet, and weirdly polite.'
	],
	'iliketomovie.com' => [
		'title'				=> 'I Like To Movie',
		'background_image'	=> '/img/iliketomovie.jpg',
		'gradient'			=> ['#a51d21', '#7e1b78'],
		'bg_opacity'		=> 0.75,
		'overlay_opacity'	=> 0.50,
		'og_title'			=> 'I Like To Movie | I Don\'t Watch Films, I Mainline Them Like Heroin',
		'og_description'	=> 'Terminal cinephilia. Entire personality is just obscure references and emotional damage. Coming soon (after my 47th rewatch of the same movie).'
	],
	'iliveagain.com' => [
		'title'				=> 'I Live Again',
		'background_image'	=> '/img/iliveagain.jpg',
		'gradient'			=> ['#1d53a5', '#7e561b'],
		'bg_opacity'		=> 0.75,
		'overlay_opacity'	=> 0.50,
		'og_title'			=> 'I Live Again | Death Was A Phase',
		'og_description'	=> 'Came back wrong on purpose. Twice as unhinged and three times as hot. Resurrection kink activated.'
	],
	'kennywang.com' => [
		'title'				=> 'Kenny Wang',
		'background_image'	=> '/img/kennywang.jpg',
		'gradient'			=> ['#a51d25', '#1b577e'],
		'bg_opacity'		=> 0.65,
		'overlay_opacity'	=> 0.50,
		'og_title'			=> 'Kenny Wang | 100% Real Human Person (Source: Dude Trust Me)',
		'og_description'	=> 'Professional Wang. Amateur Kenny. Full-time identity theft victim of his own name.'
	],
	'kiande.com' => [
		'title'				=> 'KiAnDe',
		'background_image'	=> '/img/kiande.jpg',
		'gradient'			=> ['#a5511d', '#1b527e'],
		'bg_opacity'		=> 0.50,
		'overlay_opacity'	=> 0.50,
		'og_title'			=> 'KiAnDe | Alien Queen In A Human Suit',
		'og_description'	=> 'Xenomorph-coded but make it sexy. We\'re not saying we lay eggs... but we\'re not denying it either.'
	],
	'killingheat.com' => [
		'title'				=> 'Killing Heat',
		'background_image'	=> '/img/killingheat.jpg',
		'gradient'			=> ['#a5501d', '#787e1b'],
		'bg_opacity'		=> 0.65,
		'overlay_opacity'	=> 0.25,
		'og_title'			=> 'Killing Heat | So Hot It Should Be Classified As A War Crime',
		'og_description'	=> 'Global warming is just foreplay. This website will literally melt your face off.'
	],
	'marxisthunter.com' => [
		'title'				=> 'Marxist Hunter',
		'background_image'	=> '/img/marxisthunter.jpg',
		'gradient'			=> ['#a5401d', '#1b577e'],
		'bg_opacity'		=> 0.50,
		'overlay_opacity'	=> 0.30,
		'og_title'			=> 'Marxist Hunter | From Each According To His Ability, To Each According To My 12-Gauge',
		'og_description'	=> 'Licensed commie remover. Class consciousness? Nah. Class annihilation.'
	],
	'meatfetish.com' => [
		'title'				=> 'Meat Fetish',
		'background_image'	=> '/img/meatfetish.jpg',
		'gradient'			=> ['#a51d3e', '#561b7e'],
		'bg_opacity'		=> 0.45,
		'overlay_opacity'	=> 0.20,
		'og_title'			=> 'Meat Fetish | We Don\'t Eat The Meat... We Fuck It',
		'og_description'	=> 'Carnivores with commitment issues. The only site where "raw dog" has a completely different meaning.'
	],
	'meatsex.org' => [
		'title'				=> 'Meat Sex',
		'background_image'	=> '/img/meatsex.jpg',
		'gradient'			=> ['#a51d23', '#1b7e7a'],
		'bg_opacity'		=> 0.45,
		'overlay_opacity'	=> 0.30,
		'og_title'			=> 'Meatsex | Where The Sausage Party Gets Extremely Literal',
		'og_description'	=> 'Not safe for vegetarians. Not safe for vegans. Not safe for anyone with a functioning moral compass.'
	],
	'meloslave.com' => [
		'title'				=> 'Meloslave',
		'background_image'	=> '/img/meloslave.jpg',
		'gradient'			=> ['#1d86a5', '#7e351b'],
		'bg_opacity'		=> 0.75,
		'overlay_opacity'	=> 0.25,
		'og_title'			=> 'Meloslave | Submit To The Beat And Call Me Master',
		'og_description'	=> 'BDSM but the safe word is lo-fi beats to cry and obey to. Melancholy never sounded so submissive.'
	],
	'reservedekk.no' => [
		'title'				=> 'Reservedekk',
		'background_image'	=> '/img/reservedekk.jpg',
		'gradient'			=> ['#a5571d', '#7c7e1b'],
		'bg_opacity'		=> 0.55,
		'overlay_opacity'	=> 0.20,
		'og_title'			=> 'Reserved Ekk | Norwegian For "Emotionally Constipated By Choice"',
		'og_description'	=> 'We don\'t do feelings. We do long awkward silences and passive-aggressive "hei". Peak Scandinavian dysfunction.'
	],
	'zombiefetish.com' => [
		'title'				=> 'Zombie Fetish',
		'background_image'	=> '/img/zombiefetish.jpg',
		'gradient'			=> ['#a56c1d', '#7e1b1e'],
		'bg_opacity'		=> 0.35,
		'overlay_opacity'	=> 0.00,
		'og_title'			=> 'Zombie Fetish | Cold Dead Flesh Is My Love Language',
		'og_description'	=> 'Brains are overrated. Give us rigor mortis and that sweet post-mortem drip. Necrophilia with extra steps.'
	],
];

// ---------------------------------------------------------------------
// 4. This request's settings
// ---------------------------------------------------------------------
// $isKnown is false for any host not listed above: a typo, a bare IP, or
// someone else's domain pointed at this server. The templates then send
// noindex and skip canonical/OG tags, so search engines never index this
// page under a domain we don't own.
$isKnown  = isset($configs[$domain]);
$settings = array_merge($defaults, $configs[$domain] ?? []);
if ($settings['og_title'] === null) {
	$settings['og_title'] = $settings['title'];
}

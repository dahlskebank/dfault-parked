// tests/build.test.js — checks what the build puts in _site/, and what it
// leaves out. Builds a small fake src/ in _temp/, with the real config.
// Run from the project root:  node tests/build.test.js
const fs = require("fs");
const path = require("path");
const { execFileSync } = require("child_process");

const root = path.join(__dirname, "..");
const work = path.join(root, "_temp", "build-test");

const wanted = [".htaccess", ".well-known/security.txt", "img/a.jpg", "index.php", "partials/head.php"];
const unwanted = [
	".env", ".git/HEAD", "README.md", "Thumbs.db", "_notes.txt", "_private/a.txt",
	"img/.DS_Store", "img/README.md", "img/_old/a.jpg", "img/desktop.ini",
];

fs.rmSync(work, { recursive: true, force: true });
for (const file of [...wanted, ...unwanted]) {
	const full = path.join(work, "src", file);
	fs.mkdirSync(path.dirname(full), { recursive: true });
	fs.writeFileSync(full, "<?php // {{ not a template }} " + file);
}
execFileSync(process.execPath, [path.join(root, "node_modules/@11ty/eleventy/cmd.cjs"), "--quiet", "--config=../../eleventy.config.js"], { cwd: work });

const site = path.join(work, "_site");
const built = fs.readdirSync(site, { recursive: true, withFileTypes: true })
	.filter((entry) => entry.isFile())
	.map((entry) => path.relative(site, path.join(entry.parentPath, entry.name)).replace(/\\/g, "/"))
	.sort();

let failures = 0;
function check(ok, label) {
	if (!ok) {
		failures++;
		console.log("FAIL  " + label);
	}
}
for (const file of wanted) check(built.includes(file), file + " is missing from _site/");
for (const file of built) check(wanted.includes(file), file + " must not be in _site/");
for (const file of wanted.filter((f) => built.includes(f))) {
	check(fs.readFileSync(path.join(site, file)).equals(fs.readFileSync(path.join(work, "src", file))), file + " was changed by the build");
}

console.log(failures ? failures + " build check(s) failed" : "All build checks passed");
process.exit(failures ? 1 : 0);

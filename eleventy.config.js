/*
 * ============================================================
 *  ELEVENTY CONFIGURATION  —  eleventy.config.js
 * ============================================================
 *  A copy-only build: src/ is copied to _site/ byte for byte.
 *  Nothing is templated. The pages stay plain PHP, because the
 *  server has to pick the domain on every request.
 *
 *  Why build at all, then? So the web only ever sees _site/. The
 *  docs, tests, original images and .env live outside src/, so they
 *  can't be served or uploaded by mistake.
 *
 *    npm run build  →  empty _site/, then copy
 *    npm run watch  →  copy again on every save
 * ============================================================
 */

module.exports = function (eleventyConfig) {
	// [] = no template formats, so no file is ever rendered.
	// (Not "": Eleventy reads an empty string as "not set" and falls
	// back to its defaults.)
	eleventyConfig.setTemplateFormats([]);

	// Passthrough copy takes everything it's pointed at, so the filter
	// keeps out what must not go live. relPath is relative to src/:
	//   - names starting with "_" (private notes and scratch folders)
	//   - names starting with "." except .htaccess and .well-known/
	//   - README.md notes and the files Windows leaves in folders
	const skip = /(^|[\\/])(_[^\\/]*|\.(?!htaccess$|well-known([\\/]|$))[^\\/]*|README\.md|Thumbs\.db|desktop\.ini)([\\/]|$)/i;
	eleventyConfig.addPassthroughCopy({ src: "/" }, { filter: (relPath) => !skip.test(relPath) });

	return { dir: { input: "src", output: "_site" } };
};

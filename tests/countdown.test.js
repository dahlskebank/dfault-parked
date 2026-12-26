// tests/countdown.test.js — checks dfault.js without a browser.
// Run from the project root:  node tests/countdown.test.js
const fs = require("fs");
const path = require("path");
const vm = require("vm");

const src = fs.readFileSync(path.join(__dirname, "..", "src", "dfault.js"), "utf8");
let failures = 0;
function check(ok, label) {
	if (!ok) {
		failures++;
		console.log("FAIL  " + label);
	}
}

// Run dfault.js in a sandbox with a fake document and a fake clock.
// tick(ms) moves the clock, then runs what the page asked setInterval for.
function run(withCountdown) {
	let now = 1800000000000;
	const timers = [];
	class FakeDate extends Date {
		static now() {
			return now;
		}
	}
	const els = {};
	for (const id of ["days", "hours", "minutes", "seconds"]) els[id] = { textContent: "--" };
	const ctx = vm.createContext({
		document: { getElementById: (id) => (withCountdown ? els[id] || null : null) },
		setInterval: (callback, delay) => timers.push({ callback, delay }),
		Date: FakeDate, Math, String, Number,
	});
	let error = null;
	try {
		vm.runInContext(src, ctx);
	} catch (e) {
		error = e;
	}
	const tick = (ms) => {
		now += ms;
		for (const timer of timers) timer.callback();
	};
	return { els, ctx, error, timers, tick };
}

// 1. A page with the countdown (index.php)
const a = run(true);
check(a.error === null, "throws on the landing page: " + a.error);
const days = Number(a.els.days.textContent);
check(days >= 29 && days <= 180, "days outside 29–180: " + a.els.days.textContent);
for (const id of ["hours", "minutes", "seconds"]) {
	check(/^\d\d$/.test(a.els[id].textContent), id + " is not two digits: " + a.els[id].textContent);
}
check(vm.runInContext("typeof minDays", a.ctx) === "undefined", "leaks minDays into the page's global scope");

// 2. It really counts down
function secondsLeft(els) {
	const n = (id) => Number(els[id].textContent);
	return n("days") * 86400 + n("hours") * 3600 + n("minutes") * 60 + n("seconds");
}
check(a.timers.length === 1 && a.timers[0].delay === 1000, "doesn't update once a second");
const start = secondsLeft(a.els);
a.tick(1000);
check(secondsLeft(a.els) === start - 1, "one second later it went from " + start + " to " + secondsLeft(a.els));
a.tick(86400000);
check(secondsLeft(a.els) === start - 86401, "a day later it went from " + start + " to " + secondsLeft(a.els));
a.tick(200 * 86400000);
check(secondsLeft(a.els) === 0, "past the target it should stop at 0, shows " + secondsLeft(a.els));

// 3. A page without it (404/403, or a future page)
const b = run(false);
check(b.error === null, "throws when #days is missing: " + b.error);
check(b.timers.length === 0, "starts a timer on a page without a countdown");

console.log(failures ? failures + " countdown check(s) failed" : "All countdown checks passed");
process.exit(failures ? 1 : 0);

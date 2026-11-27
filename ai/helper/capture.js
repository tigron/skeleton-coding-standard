/**
 * capture.js — take a screenshot with Playwright, driven by a job file.
 *
 * Runs inside the container built from Dockerfile.capture; it is not meant to be
 * executed on the host. The job is passed as JSON so that nothing sensitive has
 * to appear on a command line, where it would land in shell history and in the
 * process table.
 *
 * Job shape:
 *   {
 *     "url":            "http://…",              required
 *     "output":         "/out/shot.png",          required, inside the mount
 *     "viewport":       { "width": 1280, "height": 900 },
 *     "selector":       "#content",               optional: crop to one element
 *     "wait_until":     "networkidle",            optional
 *     "extra_wait_ms":  1500,                     optional settle time
 *     "block":          ["google-analytics.com"], optional request hosts to kill
 *     "auth": {                                   optional login step first
 *       "login_url":       "http://…/login",
 *       "username":        "…",
 *       "password":        "…",
 *       "success_selector":"#dashboard",
 *       "fields": { "username": "…", "password": "…", "submit": "…" }
 *     },
 *     "dump": false                               true: print the rendered DOM
 */

const fs = require('fs');

const args = process.argv.slice(2);
const jobPath = (args.find((a) => a.startsWith('--job=')) || '').split('=')[1];

if (!jobPath || !fs.existsSync(jobPath)) {
	console.error('capture: --job=<path> is required and must exist');
	process.exit(2);
}

const job = JSON.parse(fs.readFileSync(jobPath, 'utf8'));

if (!job.url || !job.output) {
	console.error('capture: job needs at least url and output');
	process.exit(2);
}

const viewport = job.viewport || { width: 1280, height: 900 };
const fields = (job.auth && job.auth.fields) || {};

const username_selector = fields.username || '#username, input[name="username"]';
const password_selector = fields.password || '#password, input[type="password"]';
const submit_selector = fields.submit || '#login-form button, button[type="submit"], input[type="submit"]';

/**
 * Navigate, retrying once when a pending client-side redirect aborts us.
 *
 * An ERR_ABORTED here almost always means our navigation collided with a
 * redirect the page started itself; waiting for the page to settle and trying
 * once is enough, and a second failure is reported as it is.
 */
async function goto_settled(page, url, wait_until) {
	try {
		await page.goto(url, { waitUntil: wait_until, timeout: 45000 });
		return;
	} catch (error) {
		if (String(error.message).includes('ERR_ABORTED') === false) {
			throw error;
		}
	}

	console.log('capture: navigation aborted, settling and retrying once');
	await page.waitForLoadState('domcontentloaded', { timeout: 15000 }).catch(() => {});
	await page.waitForTimeout(750);
	await page.goto(url, { waitUntil: wait_until, timeout: 45000 });
}

/**
 * Take page furniture out of the document entirely.
 *
 * Removing the node, rather than hiding it, is what makes this usable: the
 * cookie wall re-applies its own styles, so display:none is undone by its script,
 * and clicking its buttons reloads the page and drops whatever step the flow had
 * reached. Neither is part of the feature being documented, so neither should
 * stand in the way of the actions that follow.
 */
async function hide_furniture(page, job) {
	if (!Array.isArray(job.hide)) {
		return;
	}

	for (const selector of job.hide) {
		const nodes = await page.$$(selector);

		for (const node of nodes) {
			await node.evaluate((el) => {
				el.remove();
			});
		}

		if (nodes.length > 0) {
			console.log('capture: removed ' + nodes.length + ' x ' + selector);
		}
	}
}

(async () => {
	const { chromium, firefox, webkit } = require('playwright');

	/*
	 * The house playwright-server container is started with PW_BROWSER=firefox,
	 * and connect() validates the browser type against what the server launched:
	 * asking a firefox server for chromium is refused with a bare 400. So the
	 * type must be chosen, not assumed.
	 */
	const browser_name = String(process.env.PW_BROWSER || job.browser || 'firefox').toLowerCase();
	const browser_type = browser_name === 'chromium' ? chromium : (browser_name === 'webkit' ? webkit : firefox);

	/*
	 * Two ways to get a browser. With a server we connect to it, which keeps client
	 * and browser on the same Playwright version — the client must match the server
	 * exactly, so this script is run from that same image. Without one, it launches
	 * locally, which is what you want in CI or on a machine with no daemon.
	 */
	const server = process.env.PW_SERVER || job.server || null;
	const browser = server
		? await browser_type.connect(server)
		: await browser_type.launch({ args: ['--no-sandbox'] });

	console.log('capture: ' + browser_name + (server ? ' connected to ' + server : ' launched locally'));
	const context = await browser.newContext({
		viewport: viewport,
		/*
		 * A page shot scaled to 170mm loses crispness before it loses size;
		 * rendering at 2x keeps edges and small type clean on paper and in zoom.
		 */
		deviceScaleFactor: Number(job.scale || 1),
		ignoreHTTPSErrors: true,
	});

	if (Array.isArray(job.block) && job.block.length > 0) {
		await context.route('**/*', (route) => {
			const request_url = route.request().url();
			const blocked = job.block.some((host) => request_url.includes(host));
			if (blocked === true) {
				route.abort().catch(() => {});
				return;
			}
			route.continue().catch(() => {});
		});
	}

	/*
	 * Removal that starts before the page's own scripts run.
	 *
	 * Hiding after load loses a race: a widget that re-renders itself (a cookie
	 * wall is the usual culprit) simply puts its node back between our removal and
	 * the click, and the click is then intercepted by something nobody asked to
	 * touch. An observer installed as an init script keeps it gone for the life of
	 * the page, which is what a reproducible figure actually needs.
	 */
	if (Array.isArray(job.remove) && job.remove.length > 0) {
		await context.addInitScript((selectors) => {
			const drop = () => {
				selectors.forEach((selector) => {
					document.querySelectorAll(selector).forEach((node) => node.remove());
				});
			};

			const start = () => {
				drop();
				new MutationObserver(drop).observe(document.documentElement, { childList: true, subtree: true });
			};

			if (document.readyState === 'loading') {
				document.addEventListener('DOMContentLoaded', start, { once: true });
			} else {
				start();
			}
		}, job.remove);
	}

	const page = await context.newPage();

	try {
		if (job.auth) {
			await page.goto(job.auth.login_url, { waitUntil: 'domcontentloaded', timeout: 30000 });
			await page.fill(username_selector, job.auth.username);
			await page.fill(password_selector, job.auth.password);
			await page.click(submit_selector);
			await page.waitForSelector(job.auth.success_selector, { timeout: 30000 });

			/* The login posts over AJAX and then redirects on its own. Navigating
			 * while that redirect is in flight makes Playwright abort the new
			 * navigation with ERR_ABORTED, so let the page finish moving first. */
			await page.waitForLoadState('domcontentloaded', { timeout: 15000 }).catch(() => {});
			await page.waitForTimeout(Number(job.auth.settle_ms || 1000));
			console.log('capture: logged in');
		}

		await goto_settled(page, job.url, job.wait_until || 'load');

		/*
		 * Furniture comes off before anything else: a cookie alert that intercepts
		 * pointer events will block every click in the job, and it is not part of
		 * the feature being documented.
		 */
		await hide_furniture(page, job);

		/*
		 * Actions run on the target page, before the shot: this is how a figure is
		 * taken of a state that has to be reached by clicking (installing an
		 * integration, opening a modal) rather than by a URL alone. Each step is
		 * reported so a failed sequence is visible instead of producing a picture
		 * of the wrong screen.
		 */
		if (Array.isArray(job.actions)) {
			for (const action of job.actions) {
				/*
				 * Before every step, not just once: the cookie alert is injected by its
				 * own script some time after load, so a single early pass leaves the
				 * later clicks blocked by an element nobody asked to interact with.
				 */
				await hide_furniture(page, job);

				if (action.goto) {
					/*
					 * Some widgets (cookie consent among them) reload the page once the
					 * choice is made, which drops whatever step the flow had reached. A
					 * step that re-navigates makes the sequence expressible instead of
					 * silently clicking against a page that is no longer the one asked for.
					 */
					await goto_settled(page, action.goto, action.until || 'domcontentloaded');
					console.log('capture: navigated to ' + action.goto);
				}

				if (action.wait_ms) {
					await page.waitForTimeout(Number(action.wait_ms));
				}

				if (action.click) {
					await page.click(action.click, { timeout: 15000 });
					console.log('capture: clicked ' + action.click);
				}

				if (action.fill) {
					await page.fill(action.fill, action.value || '');
					console.log('capture: filled ' + action.fill);
				}

				if (action.type) {
					/*
					 * Some widgets react to keystrokes, not to a value being set: filling
					 * an input never fires what an autocomplete listens for. Typing with a
					 * delay is what makes a suggestion list appear at all.
					 */
					await page.click(action.type);
					await page.keyboard.type(action.value || '', { delay: Number(action.delay || 55) });
					console.log('capture: typed into ' + action.type);
				}

				if (action.select) {
					/*
					 * Native selects are often hidden behind a styled widget
					 * (bootstrap-select here), where clicking the visible list races
					 * against another script. selectOption drives the real control the
					 * form posts from, and works while it is not visible.
					 */
					const values = Array.isArray(action.values) ? action.values : [action.value];
					await page.selectOption(action.select, values);
					console.log('capture: selected [' + values.join(', ') + '] in ' + action.select);
				}

				if (action.evaluate) {
					/*
					 * Run a page expression for states a URL and plain clicks cannot
					 * reach on their own: a transient state (a button locked mid-submit,
					 * an inline validation message) whose markup a synchronous script
					 * applies so the screenshot catches it before a response would
					 * tear the page down.
					 */
					await page.evaluate(action.evaluate);
					console.log('capture: evaluated js');
				}

				if (action.expect) {
					await page.waitForSelector(action.expect, { timeout: 15000 });
					console.log('capture: saw ' + action.expect);
				}

				/*
				 * Toggles are idempotent only if you check them first: clicking a switch
				 * that is already on turns it off, which is how a "capture the enabled
				 * state" run silently saves the disabled one.
				 */
				if (action.ensure_on || action.ensure_off) {
					const group = action.ensure_on || action.ensure_off;
					const want = action.ensure_on ? 'on' : 'off';
					const present = await page.$(group + ' .bootstrap-switch-' + want);

					if (present === null) {
						await page.click(group + ' .bootstrap-switch');
						console.log('capture: switched ' + want + ' :: ' + group);
					} else {
						console.log('capture: already ' + want + ' :: ' + group);
					}

					await page.waitForTimeout(250);
				}
			}
		}

		if (job.extra_wait_ms) {
			await page.waitForTimeout(Number(job.extra_wait_ms));
		}

		// A second pass: some furniture is injected only after the page settles.
		await hide_furniture(page, job);

		if (Array.isArray(job.annotate) && job.annotate.length > 0) {
			/*
			 * Marking the subject beats cropping it out: the reader keeps the
			 * breadcrumb, the menu and the page around the thing they are looking
			 * for, and still cannot miss the target. Boxes come from Playwright's own
			 * boundingBox() so :has-text() selectors work; the overlay is injected as
			 * plain coordinates, which the page's querySelector never has to parse.
			 */
			const boxes = [];

			for (const target of job.annotate) {
				const selector = typeof target === 'string' ? target : target.selector;
				const handle = await page.$(selector);

				if (handle === null) {
					throw new Error('annotate: selector not found: ' + selector);
				}

				const box = await handle.boundingBox();

				if (box === null) {
					throw new Error('annotate: element has no box (visible?): ' + selector);
				}

				boxes.push({
					x: box.x, y: box.y, w: box.width, h: box.height,
					label: typeof target === 'string' ? null : (target.label || null),
				});
			}

			await page.evaluate((marks) => {
				const color = '#116FE3';

				marks.forEach((m) => {
					const ring = document.createElement('div');
					ring.style.cssText = 'position:absolute;z-index:2147483000;pointer-events:none;' +
						'left:' + (m.x + window.scrollX - 8) + 'px;top:' + (m.y + window.scrollY - 8) + 'px;' +
						'width:' + (m.w + 16) + 'px;height:' + (m.h + 16) + 'px;' +
						'border:3px solid ' + color + ';border-radius:8px;' +
						'box-shadow:0 0 0 8px rgba(17,111,227,0.16);';

					if (m.label) {
						const tag = document.createElement('div');
						tag.textContent = m.label;

						/*
						 * Pinned to the ring's own corner: a chip above or below the box
						 * lands on whatever the page happens to have there — in this case
						 * the banner text — and "flip if there is room" cannot know what is
						 * readable underneath. Inside the corner it only ever covers the
						 * thing we are pointing at.
						 */
						tag.style.cssText = 'position:absolute;left:0;top:0;background:' + color + ';color:#fff;' +
							'font:600 13px "Nunito Sans",Arial,sans-serif;padding:3px 9px;' +
							'border-radius:5px 0 6px 0;white-space:nowrap;';
						ring.appendChild(tag);
					}

					document.body.appendChild(ring);
				});
			}, boxes);

			console.log('capture: annotated ' + boxes.length + ' element(s)');
		}

		if (job.dump === true) {
			const scope = job.dump_selector || '[id],[class]';

			/*
			 * page.$$ understands Playwright's own selector syntax (:has-text, :visible),
			 * which document.querySelectorAll rejects — so the probe must go through the
			 * engine the clicks themselves use, or it reports selectors that can never
			 * be used in an action.
			 */
			const handles = await page.$$(scope);
			const summary = [];

			for (const handle of handles.slice(0, 40)) {
				const info = await handle.evaluate((node) => {
					const classes = Array.from(node.classList).slice(0, 3).map((c) => '.' + c).join('');
					const text = (node.textContent || '').replace(/\s+/g, ' ').trim().slice(0, 30);
					return node.tagName.toLowerCase() + (node.id ? '#' + node.id : '') + classes + ' | ' + text;
				});

				summary.push(info);
			}

			console.log('capture: selectors for ' + scope + ' ' + JSON.stringify(Array.from(new Set(summary)).slice(0, 30), null, 1));
		}

		/*
		 * clip_to takes several selectors and shoots the rectangle that contains
		 * them all — the header with its breadcrumb plus the control being
		 * described. A figure of a switch without the page it lives on tells the
		 * reader nothing about where to look for it.
		 */
		const crop_selectors = job.clip_to || (job.selector ? [job.selector] : null);

		if (crop_selectors) {
			let box = null;

			for (const selector of crop_selectors) {
				const handle = await page.waitForSelector(selector, { timeout: 20000 });

				if (!handle) {
					throw new Error('selector not found: ' + selector);
				}

				const part = await handle.boundingBox();

				if (part === null) {
					throw new Error('element has no bounding box (is it visible?): ' + selector);
				}

				if (box === null) {
					box = { x: part.x, y: part.y, width: part.width, height: part.height };
					continue;
				}

				const right = Math.max(box.x + box.width, part.x + part.width);
				const bottom = Math.max(box.y + box.height, part.y + part.height);
				box.x = Math.min(box.x, part.x);
				box.y = Math.min(box.y, part.y);
				box.width = right - box.x;
				box.height = bottom - box.y;
			}

			/*
			 * An element's own box is not enough: Bootstrap rows carry negative
			 * margins, so labels sit outside the container that reports the box.
			 * Clipping the page with a grown rectangle is what keeps the text whole.
			 */
			const pad = Number(job.pad || 24);
			await page.screenshot({
				path: job.output,
				clip: {
					x: Math.max(0, box.x - pad),
					y: Math.max(0, box.y - pad),
					width: box.width + (pad * 2),
					height: box.height + (pad * 2),
				},
			});
			console.log('capture: wrote clipped ' + crop_selectors.join(' + ') + ' -> ' + job.output);
		} else {
			await page.screenshot({ path: job.output, fullPage: job.full_page === true });
			console.log('capture: wrote page -> ' + job.output);
		}
	} catch (error) {
		console.error('capture: FAILED ' + error.message);
		await browser.close();
		process.exit(1);
	}

	await browser.close();
})();

#!/usr/bin/env php
<?php

declare(strict_types=1);

/**
 * Capture a screenshot for a customer manual.
 *
 * Thin host-side wrapper around the container built from
 * doc/helper/Dockerfile: it assembles a job description as JSON, runs
 * doc/helper/capture.js inside the image, and reports the PNG it produced.
 *
 * Everything goes through a JSON file rather than command-line arguments so that
 * a login password never appears in the process table or in shell history. The
 * job file is written 0600 and removed whatever happens to the run.
 *
 * Usage:
 *   php doc/helper/capture-screenshot.php <url> <output.png> [options]
 *
 *   --selector=CSS      crop to one element (the house rule: no browser chrome)
 *   --viewport=WxH      default 1280x900
 *   --wait=MS           extra settle time after the page settles
 *   --auth=FILE         JSON with base_url, login, password  (default /tmp/opencode/capture.json)
 *   --success=CSS       selector that proves the login worked (default body)
 *   --block=host,host   request hosts to abort, e.g. analytics, for stable shots
 *   --full              full page instead of the viewport (avoid for manuals)
 *   --dump              print the selectors present on the rendered page
 *   --image=TAG         client image (default: the house playwright-server image)
 *
 * This file is a committed helper in doc/helper/ (see doc/README.md). It needs
 * docker on the host and the house Playwright server running:
 *   util/bin/start-playwright
 * The client runs from that same image, so client and server always speak the
 * same Playwright version — a mismatch there fails with an obscure protocol
 * error rather than a clean message.
 *
 * @author Roan Buysse <roan@tigron.be>
 */

const DEFAULT_IMAGE = 'registry.gitlab.tigron.be/tigron/container/playwright/playwright-server-vnc:latest';
const DEFAULT_SERVER = 'ws://127.0.0.1:3000/playwright';
const DEFAULT_BROWSER = 'firefox';
const CAPTURE_SCRIPT = __DIR__ . '/capture.js';
const DEFAULT_AUTH_FILE = '/tmp/opencode/capture.json';
const MIN_OUTPUT_BYTES = 1024;
const SERVER_PORT = 3000;

$arguments = array_slice($argv, 1);
$positional = [];
$options = [
	'selector' => null,
	'clip-to' => null,
	'hide' => null,
	'remove' => null,
	'annotate' => null,
	'annotate-label' => null,
	'scale' => null,
	'pad' => null,
	'viewport' => '1280x900',
	'wait' => null,
	'until' => 'load',
	'auth' => DEFAULT_AUTH_FILE,
	'success' => 'body',
	'block' => null,
	'full' => false,
	'dump' => false,
	'dump-selector' => null,
	'no-auth' => false,
	'image' => DEFAULT_IMAGE,
	'server' => DEFAULT_SERVER,
	'browser' => DEFAULT_BROWSER,
	'job' => null,
];

foreach ($arguments as $argument) {
	if (strpos($argument, '--') !== 0) {
		$positional[] = $argument;
		continue;
	}

	$pair = explode('=', substr($argument, 2), 2);
	$key = $pair[0];
	$value = $pair[1] ?? true;

	if (array_key_exists($key, $options) === false) {
		fwrite(STDERR, 'unknown option: --' . $key . PHP_EOL);
		exit(2);
	}

	$options[$key] = $value;
}

if (count($positional) < 2) {
	fwrite(STDERR, 'Usage: php doc/helper/capture-screenshot.php <url> <output.png> [--selector=CSS] [--auth=FILE]' . PHP_EOL);
	exit(2);
}

$url = $positional[0];
$output_path = $positional[1];

if (trim((string) @exec('command -v docker 2>/dev/null')) === '') {
	fwrite(STDERR, 'docker is not available on this host; build the image first (doc/helper/Dockerfile)' . PHP_EOL);
	exit(1);
}

$image_exists = trim((string) @exec('docker image inspect ' . escapeshellarg($options['image']) . ' >/dev/null 2>&1 && echo present'));
if ($image_exists !== 'present') {
	fwrite(STDERR, 'client image ' . $options['image'] . ' is not available locally; run:' . PHP_EOL);
	fwrite(STDERR, '  util/bin/start-playwright' . PHP_EOL);
	fwrite(STDERR, 'which pulls and starts the house Playwright server this tool connects to.' . PHP_EOL);
	exit(1);
}

if (strpos($url, 'https://') === 0) {
	fwrite(STDERR, 'note: this host serves the apps over plain HTTP only — an https URL will be refused' . PHP_EOL);
}

$allowed_wait_until = ['load', 'domcontentloaded', 'networkidle'];
if (in_array((string) $options['until'], $allowed_wait_until) === false) {
	fwrite(STDERR, 'invalid --until, expected one of: ' . implode(', ', $allowed_wait_until) . PHP_EOL);
	exit(2);
}

$job = [
	'url' => $url,
	'output' => '/out/' . basename($output_path),
	'viewport' => parse_viewport($options['viewport']),
	'wait_until' => (string) $options['until'],
];

if ($options['selector'] !== null && $options['selector'] !== true) {
	$job['selector'] = $options['selector'];

	if ($options['pad'] !== null && $options['pad'] !== true) {
		$job['pad'] = (int) $options['pad'];
	}
}

/*
 * Multiple selectors are separated by "|" — CSS already uses commas, so a comma
 * separator would make --clip-to unusable on real style sheets.
 */
if ($options['clip-to'] !== null && $options['clip-to'] !== true) {
	$job['clip_to'] = array_map('trim', explode('|', (string) $options['clip-to']));
}

if ($options['hide'] !== null && $options['hide'] !== true) {
	$job['hide'] = array_map('trim', explode('|', (string) $options['hide']));
}

/*
 * --remove is for anything that puts itself back: a cookie wall re-renders
 * faster than a post-load removal can keep up with, and the click it blocks
 * then looks like a broken selector.
 */
if ($options['remove'] !== null && $options['remove'] !== true) {
	$job['remove'] = array_map('trim', explode('|', (string) $options['remove']));
}

if ($options['annotate'] !== null && $options['annotate'] !== true) {
	$target = ['selector' => (string) $options['annotate']];

	if ($options['annotate-label'] !== null && $options['annotate-label'] !== true) {
		$target['label'] = (string) $options['annotate-label'];
	}

	$job['annotate'] = [$target];
}

if ($options['scale'] !== null && $options['scale'] !== true) {
	$job['scale'] = (float) $options['scale'];
}

if ($options['wait'] !== null && $options['wait'] !== true) {
	$job['extra_wait_ms'] = (int) $options['wait'];
}

if ($options['full'] === true) {
	$job['full_page'] = true;
}

if ($options['dump'] === true) {
	$job['dump'] = true;

	if ($options['dump-selector'] !== null && $options['dump-selector'] !== true) {
		$job['dump_selector'] = (string) $options['dump-selector'];
	}
}

if ($options['block'] !== null && $options['block'] !== true) {
	$job['block'] = array_map('trim', explode(',', (string) $options['block']));
}

$auth_file = $options['auth'];
if ($auth_file !== DEFAULT_AUTH_FILE && is_file($auth_file) === false) {
	$auth_file = DEFAULT_AUTH_FILE;
}

if (is_file($auth_file) === true && $options['no-auth'] !== true) {
	$credentials = json_decode((string) file_get_contents($auth_file), true);

	if (is_array($credentials) === true && isset($credentials['login'], $credentials['password'], $credentials['base_url'])) {
		$job['auth'] = [
			'login_url' => rtrim((string) $credentials['base_url'], '/') . '/',
			'username' => (string) $credentials['login'],
			'password' => (string) $credentials['password'],
			'success_selector' => $options['success'],
		];
		echo 'capture: using credentials from ' . $auth_file . ' (password not shown)' . PHP_EOL;
	}
}

/*
 * --job merges a hand-written job description: the escape hatch for multi-step
 * sequences — click to install, confirm a modal, then shoot — that a URL alone
 * cannot express. The url, output and auth of this run always win, so a stale
 * job file cannot send a screenshot somewhere unexpected.
 */
if ($options['job'] !== null && $options['job'] !== true) {
	$extra = json_decode((string) file_get_contents((string) $options['job']), true);

	if (is_array($extra) === false) {
		fwrite(STDERR, 'the --job file is not valid JSON: ' . $options['job'] . PHP_EOL);
		exit(2);
	}

	$job = array_merge($extra, $job);
}

$job_directory = sys_get_temp_dir() . '/capture-job-' . getmypid();
if (is_dir($job_directory) === false) {
	mkdir($job_directory, 0700, true);
}

$job_file = $job_directory . '/job.json';
file_put_contents($job_file, json_encode($job));
chmod($job_file, 0600);

register_shutdown_function(static function () use ($job_directory): void {
	array_map('unlink', glob($job_directory . '/*') ?: []);
	@rmdir($job_directory);
});

$output_directory = dirname($output_path);

if (strpos($output_path, '/') !== 0) {
	$output_directory = getcwd() . '/' . $output_directory;
}

$resolved_directory = realpath($output_directory);

if ($resolved_directory === false) {
	fwrite(STDERR, 'output directory does not exist, and this helper will not create it: ' . $output_directory . PHP_EOL);
	exit(2);
}

$output_directory = $resolved_directory;

/*
 * The browser server has to be up. It is a long-running container started by
 * util/bin/start-playwright, and the client below must be the same image so that
 * client and server speak the same Playwright version.
 */
$server_reachable = trim((string) @exec('timeout 5 bash -c \'cat </dev/null >/dev/tcp/127.0.0.1/' . SERVER_PORT . '\' 2>/dev/null && echo up; exit 0'));
if ($server_reachable !== 'up') {
	fwrite(STDERR, 'no playwright server on 127.0.0.1:' . SERVER_PORT . PHP_EOL);
	fwrite(STDERR, '  start it first:  util/bin/start-playwright' . PHP_EOL);
	exit(1);
}

$command = 'docker run --rm'
	. ' --user ' . getmyuid() . ':' . getmygid()
	. ' --network=host --ipc=host --shm-size=1g'
	. ' -e HOME=/tmp'
	/*
	 * The image installs playwright under the pwuser home and globally; a client
	 * mounted at /helper resolves neither without this, and fails as
	 * "Cannot find module 'playwright'" rather than anything informative.
	 */
	. ' -e NODE_PATH=/usr/local/lib/node_modules'
	. ' -e PW_SERVER=' . escapeshellarg((string) $options['server'])
	. ' -e PW_BROWSER=' . escapeshellarg((string) $options['browser'])
	. ' --entrypoint node'
	. ' -v ' . escapeshellarg(dirname(CAPTURE_SCRIPT)) . ':/helper:ro'
	. ' -v ' . escapeshellarg($job_directory) . ':/job:ro'
	. ' -v ' . escapeshellarg($output_directory) . ':/out'
	. ' ' . escapeshellarg($options['image'])
	. ' /helper/capture.js --job=/job/job.json'
	. ' 2>&1';

$lines = [];
exec($command, $lines);

foreach ($lines as $line) {
	/* Belt and braces: the password lives in the job file, not in argv, but any
	 * child that echoes its environment must not leak it into the terminal. */
	echo preg_replace('/(password"?\s*[:=]\s*)[^,\s"]+/i', '$1***', $line), PHP_EOL;
}

$produced = $output_directory . '/' . basename($output_path);

if (is_file($produced) === false) {
	fwrite(STDERR, 'capture: no file was produced for ' . $url . PHP_EOL);
	exit(1);
}

echo 'written: ', realpath($produced),
	' (', number_format((int) round(filesize($produced) / 1024)), ' KiB',
	isset($job['selector']) ? ', cropped to ' . $job['selector'] : (isset($job['full_page']) ? ', full page' : ', viewport'),
	')', PHP_EOL;

if (filesize($produced) < MIN_OUTPUT_BYTES) {
	fwrite(STDERR, 'warning: suspiciously small output — check the page actually rendered (fonts, login, selectors)' . PHP_EOL);
	exit(1);
}

/**
 * Turn "1280x900" into a viewport object for the job
 *
 * @access public
 * @param string $viewport
 * @return array{width: int, height: int}
 */
function parse_viewport(string $viewport): array
{
	$parts = explode('x', strtolower($viewport));

	if (count($parts) !== 2 || is_numeric($parts[0]) === false || is_numeric($parts[1]) === false) {
		fwrite(STDERR, 'invalid --viewport, expected WxH: ' . $viewport . PHP_EOL);
		exit(2);
	}

	return [
		'width' => (int) $parts[0],
		'height' => (int) $parts[1],
	];
}

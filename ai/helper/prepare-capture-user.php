<?php

declare(strict_types=1);

/**
 * Prepare a reusable user for capturing documentation screenshots.
 *
 * Creates (or repairs) a throwaway account that the capture helper can log in
 * with, scoped to one organisation, and stores its credentials outside the
 * repository. It exists so that screenshotting a manual is repeatable without
 * anyone re-typing a password or borrowing a colleague's account.
 *
 * Guard rails, in one place, because this writes to the database:
 *   - it will only ever touch a username beginning with doc-capture
 *   - the credentials file is written 0600 outside the tree, and the password is
 *     never printed to the terminal
 *   - --remove deletes exactly what --create made
 *
 * Usage:
 *   php doc/helper/prepare-capture-user.php --organization=48 [--role=admin] [--remove]
 *
 * This file is a committed helper in doc/helper/ (see doc/README.md): it boots
 * the framework for its autoloader, config and models, and it writes to the
 * database — creating or repairing one capture user and its organisation link.
 * Nothing else is touched, and --remove undoes exactly what this creates.
 *
 * PROJECT-SPECIFIC: the argument defaults below and the model access in
 * find_or_create_user(), default_language_id(), link_user_to_organization(),
 * remove_capture_user(), base_url_for() and login_url_for() come from one
 * skeleton project's user/tenant model. Port those to your own models and
 * hostnames — and keep the guard rails: only doc-capture* accounts are ever
 * touched, credentials live 0600 outside the tree, and --remove deletes
 * exactly what a run created.
 *
 * @author Roan Buysse <roan@tigron.be>
 */

const CAPTURE_PREFIX = 'doc-capture';
const CREDENTIALS_FILE = '/tmp/opencode/capture.json';
const FILE_MODE = 0600;

/* ---------- project configuration (adapt per project) ---------- */
const CAPTURE_ROLES = ['admin', 'backoffice', 'both'];
const APP_NAMES = [ 'admin' => 'admin', 'backoffice' => 'backoffice' ];  // role => app
const APP_HOST_SUFFIX = 'example.be';                                    // apps are <app>.<environment>.<suffix>

$arguments = [];
foreach (array_slice($argv, 1) as $argument) {
	$pair = explode('=', substr($argument, 2), 2);
	$arguments[$pair[0]] = $pair[1] ?? true;
}

$organization_id = isset($arguments['organization']) ? (string) $arguments['organization'] : '0';
$organization_ids = array_values(array_filter(array_map('trim', explode(',', $organization_id)), static fn (string $v): bool => $v !== '' && (int) $v > 0));
$reseller_id = isset($arguments['reseller']) ? (int) $arguments['reseller'] : 1;
$role = isset($arguments['role']) ? (string) $arguments['role'] : 'admin';
$remove = isset($arguments['remove']) === true;
$username = isset($arguments['username']) ? (string) $arguments['username'] : CAPTURE_PREFIX . '-' . $role . '-' . $reseller_id;

if (strpos($username, CAPTURE_PREFIX) !== 0) {
	fwrite(STDERR, 'refusing: a capture account must be named "' . CAPTURE_PREFIX . '*" so this script can never touch a real user' . PHP_EOL);
	exit(2);
}

if (in_array($role, CAPTURE_ROLES) === false) {
	fwrite(STDERR, 'invalid --role, expected one of: ' . implode(', ', CAPTURE_ROLES) . PHP_EOL);
	exit(2);
}

require_once dirname(__FILE__, 3) . '/lib/base/Bootstrap.php';
Bootstrap::boot();

if ($remove === true) {
	remove_capture_user($username);
	exit(0);
}

/*
 * More than one organisation can be linked, so a manual that spans tenants is
 * captured with the same throwaway account instead of granting rights ad hoc.
 */
$organizations = [];

foreach ($organization_ids as $organization_id) {
	try {
		$organizations[] = \Organization::get_by_id((int) $organization_id);
	} catch (\Exception $e) {
		fwrite(STDERR, 'organisation ' . $organization_id . ' does not exist' . PHP_EOL);
		exit(1);
	}
}

foreach ($organizations as $organization) {
	if ((int) $organization->reseller_id !== $reseller_id) {
		fwrite(STDERR, 'refusing: organisation ' . $organization->id . ' belongs to reseller ' . $organization->reseller_id . ', not ' . $reseller_id . PHP_EOL);
		exit(1);
	}
}

$user = find_or_create_user($username);
$password = generate_password();
$user->set_password($password);
$user->tfa_enabled = 0;
$user->tfa_secret_key = null;
$user->archived = null;

if ($role !== 'admin') {
	$user->reseller_id = $reseller_id;
}

/*
 * can_access_module() reads these flags from the user, not from the
 * user_organization row — setting them only on the link yields a 403 on every
 * admin screen while the login itself succeeds.
 */
if ($role !== 'backoffice') {
	$user->organization_administrator = 1;
}

$user->save();

if ($role !== 'backoffice') {
	foreach ($organizations as $organization) {
		link_user_to_organization($user, $organization);
	}
}

$primary_organization = $organizations[0] ?? null;

$credentials = [
	'base_url' => base_url_for($role),
	'login_url' => login_url_for($role, $primary_organization?->slug),
	'login' => $user->username,
	'password' => $password,
	'reseller_id' => $reseller_id,
	'organization_id' => $primary_organization?->id,
	'organization_slug' => $primary_organization?->slug,
	'organizations' => array_map(static fn (Organization $o): array => [ 'id' => $o->id, 'slug' => $o->slug, 'name' => $o->name ], $organizations),
	'user_id' => $user->id,
];

write_credentials($credentials);

echo 'capture account ready: user ' . $user->id . ' (' . $user->username . ')', PHP_EOL;
echo '  tfa_enabled=0, archived=NULL, role=' . $role . PHP_EOL;

foreach ($organizations as $organization) {
	echo '  organisation ' . $organization->id . ' (' . $organization->slug . ', ' . $organization->name . ') linked', PHP_EOL;
}
echo '  credentials written to ' . CREDENTIALS_FILE . ' (0600, password not shown here)', PHP_EOL;

/**
 * Find the capture user, creating it when it does not exist yet
 *
 * @access public
 * @param string $username
 * @return User $user
 */
function find_or_create_user(string $username): User {
	try {
		$user = \User::get_by_username($username);

		if ($user->archived !== null) {
			$user->archived = null;
		}

		echo '  reusing existing capture user ' . $user->id . PHP_EOL;
		return $user;
	} catch (\Exception $e) {
		/* not found — fall through and create it */
	}

	$user = new \User();
	$user->username = $username;
	$user->firstname = 'Documentation';
	$user->lastname = 'Capture';
	$user->email = $username . '@example.invalid';
	$user->language_id = default_language_id();
	$user->administrator = 0;
	$user->report_subscribed = 0;

	echo '  created capture user' . PHP_EOL;
	return $user;
}

/**
 * The id of the platform default language, which the user record requires
 *
 * @access public
 * @return int $language_id
 */
function default_language_id(): int
{
	$short_name = (string) \Skeleton\Core\Config::get()->default_language;

	try {
		return (int) \Language::get_by_name_short($short_name)->id;
	} catch (\Exception $e) {
		fwrite(STDERR, 'no language "' . $short_name . '" to attach the capture account to' . PHP_EOL);
		exit(1);
	}
}

/**
 * Give the user the rights needed to open the organisation's screens
 *
 * @access public
 * @param User $user
 * @param Organization $organization
 * @return void
 */
function link_user_to_organization(User $user, Organization $organization): void {
	$existing = \Skeleton\Database\Database::get()->get_one(
		'SELECT id FROM user_organization WHERE user_id=? AND organization_id=?',
		[ $user->id, $organization->id ]
	);

	if ($existing !== null) {
		$link = \User_Organization::get_by_id((int) $existing);
	} else {
		$link = new \User_Organization();
		$link->user_id = $user->id;
		$link->organization_id = $organization->id;
		$link->reseller_administrator = 0;
		$link->administrator = 0;
		$link->access_all_modules = 0;
	}

	$link->organization_administrator = 1;
	$link->access_all_events = 1;
	$link->save();
}

/**
 * Remove the capture account and its organisation links
 *
 * @access public
 * @param string $username
 * @return void
 */
function remove_capture_user(string $username): void {
	try {
		$user = \User::get_by_username($username);
	} catch (\Exception $e) {
		echo 'no capture user named ' . $username . PHP_EOL;
		return;
	}

	$links = \Skeleton\Database\Database::get()->get_all('SELECT id FROM user_organization WHERE user_id=?', [ $user->id ]);
	foreach ($links as $row) {
		\User_Organization::get_by_id((int) $row['id'])->delete();
	}

	$user->delete();

	if (is_file(CREDENTIALS_FILE) === true) {
		unlink(CREDENTIALS_FILE);
	}

	echo 'removed capture user ' . $user->id . ' and its organisation links' . PHP_EOL;
}

/**
 * A password that satisfies the platform rules, held only in the credentials file
 *
 * @access public
 * @return string $password
 */
function generate_password(): string
{
	$alphabet = 'abcdefghijkmnopqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789!@#$%';
	$password = '';
	$maximum = strlen($alphabet) - 1;

	for ($position = 0; $position < 20; $position++) {
		$password .= $alphabet[random_int(0, $maximum)];
	}

	return $password;
}

/**
 * Where the app under capture lives on this host
 *
 * PROJECT-SPECIFIC: the environment segment is the *short* hostname
 * (`hostname -f`'s first label), and the app name comes from APP_NAMES —
 * adapt the pattern to the project's publishing scheme. Using the wrong
 * form here produces a host that does not exist, and the login page
 * silently never renders.
 *
 * @access public
 * @param string $role
 * @return string $url
 */
function base_url_for(string $role): string
{
	$labels = explode('.', gethostname());
	$environment = $labels[0];
	$app = APP_NAMES[($role === 'backoffice') ? 'backoffice' : 'admin'];

	return 'http://' . $app . '.' . $environment . '.' . APP_HOST_SUFFIX . '/';
}

/**
 * The login page for the app under capture
 *
 * The admin app is scoped by organisation — every route begins with the
 * organisation segment — so its login lives at /{slug}/login. The backoffice
 * serves a plain /login.
 *
 * @access public
 * @param string $role
 * @param string|null $organization_slug
 * @return string $url
 */
function login_url_for(string $role, ?string $organization_slug = null): string
{
	if ($role === 'backoffice') {
		return base_url_for($role) . 'login';
	}

	if ($organization_slug === null || $organization_slug === '') {
		return base_url_for($role) . 'login';
	}

	return base_url_for($role) . $organization_slug . '/login';
}

/**
 * Write the credentials file, never the password to stdout
 *
 * @access public
 * @param array<string, mixed> $credentials
 * @return void
 */
function write_credentials(array $credentials): void
{
	$directory = dirname(CREDENTIALS_FILE);

	if (is_dir($directory) === false) {
		mkdir($directory, 0700, true);
	}

	file_put_contents(CREDENTIALS_FILE, json_encode($credentials, JSON_PRETTY_PRINT));
	chmod(CREDENTIALS_FILE, FILE_MODE);
}

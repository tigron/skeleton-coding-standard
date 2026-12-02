#!/usr/bin/env php
<?php

declare(strict_types=1);

/**
 * Generate a white PDF of a markdown spec.
 *
 * Two audiences, two outputs. By default it renders a whole spec for internal
 * review into tmp/spec-pdf/, beside the file it documents. With --customer the
 * input is a customer manual under doc/manual/customer/: it is guarded in full
 * and rendered next to its markdown, and the run refuses when the text contains
 * implementation detail — a client document is authored, not redacted.
 *
 * Plain white A4 pages, the project's configured typeface (default: Nunito
 * Sans, the face the platform's own PDF templates use), the project's brand
 * mark in the top left of every page, and a cover page
 * carrying the spec name and the generation date. The styling contract and the
 * dompdf rationale live in doc/project/spec-pdf-generation.md.
 *
 * Screenshots are not part of this house style; the only images that render are
 * authored figures committed beside the spec (diagrams, maps, charts).
 *
 * Usage: php doc/helper/spec-pdf.php doc/spec/2-build/my-spec.md [output.pdf]
 *        php doc/helper/spec-pdf.php doc/spec/2-build/my-spec.md --customer
 *        SPEC_PDF_DEBUG=1 php doc/helper/spec-pdf.php …  # also writes the HTML
 *
 * This file is a committed helper in doc/helper/ (see doc/README.md): it boots
 * the framework for its autoloader and config but is not loaded by it.
 *
 * @author Roan Buysse <roan@tigron.be>
 */

/*
 * ---------- project configuration ----------
 *
 * These are the project-specific knobs; everything else in this script is
 * portable. Ask the developer which typeface the project's PDFs must use:
 * put the brand mark and the font's .ttf files (with their .ufm metrics) in
 * the PDF media store — the chroot below — before the first run, and adjust
 * the #header img dimensions to the mark's own aspect ratio.
 */
const BRAND_IMAGE = 'brand.png';       // rendered top left of every page
const BRAND_KICKER = 'Project guide';  // cover kicker for --customer output

/* Nunito Sans is the platform default (the face its own PDF templates use) */
const PDF_FONT_FAMILY = 'Nunito-Sans';
const PDF_FONT_FACES = [
	[ 'file' => 'NunitoSans-Regular.ttf', 'weight' => 'normal' ],
	[ 'file' => 'NunitoSans-Bold.ttf', 'weight' => 'bold' ],
	[ 'file' => 'NunitoSans-ExtraBold.ttf', 'weight' => '600' ],
];

require_once dirname(__FILE__, 3) . '/lib/base/Bootstrap.php';
Bootstrap::boot();

use Dompdf\Dompdf;
use Dompdf\Options;
use Michelf\MarkdownExtra;

/**
 * Width of the printable content area in mm (A4 210mm - 2 x 20mm page margin),
 * minus a small working margin.
 *
 * An image is laid out at its declared width *plus* its border, so sizing a
 * figure to the exact content width lets it spill past the box. Three
 * millimetres is invisible on the page and is the difference between a figure
 * that fits and one that leans on the margin.
 *
 * This is a safety net, not the fix for clipped labels: those came from a crop
 * taken with too little padding — see the capture rules in doc/helper/README.md.
 */
const CONTENT_WIDTH_MM = 167;

/**
 * Images wider than this are resampled down before they are embedded
 */
const MAX_IMAGE_PX = 1600;

/**
 * Root of the repository, three levels up from doc/helper/
 */
const ROOT_PATH = __DIR__ . '/../..';

/**
 * Terms that must never reach a customer document, alongside the structural
 * checks in find_prohibited_content(). This mirrors the Never-expose list in
 * doc/project/release-note-configuration.md — extend both, not one.
 */
const PROHIBITED_TERMS = [
	'placekit',
];

$argv_flags = array_slice($argv, 1);
$customer_mode = in_array('--customer', $argv_flags, true);
$positional = array_values(array_filter($argv_flags, fn (string $a): bool => strpos($a, '--') !== 0));

$spec_path = $positional[0] ?? null;
if ($spec_path === null || is_file($spec_path) === false) {
	echo 'Usage: php doc/helper/spec-pdf.php <path/to/file.md> [output.pdf] [--customer]', PHP_EOL;
	echo '       (no flag)   render a spec for internal review into tmp/spec-pdf/', PHP_EOL;
	echo '       --customer  render a customer manual from doc/manual/customer/, guarded', PHP_EOL;
	exit(1);
}

$spec_path = realpath($spec_path);
$spec_directory = dirname($spec_path);
$spec_filename = basename($spec_path);
$markdown = (string) file_get_contents($spec_path);

$generated_on = new DateTimeImmutable('now', new DateTimeZone('UTC'));
$title = extract_title($markdown);
$slug = slugify($title);

$body_markdown = strip_first_heading($markdown);

if ($customer_mode === true) {
	/*
	 * A customer manual is authored as its own document under
	 * doc/manual/customer/ — not as a section inside a technical spec, which is
	 * a developer record an agent must not edit. The whole file is guarded:
	 * whatever it says is what a customer will read. The title also loses any
	 * document-type suffix ("— Technical scope") copy-pasted from a spec.
	 */
	$title = customer_title($title);
	$slug = slugify($title);

	$violations = find_prohibited_content($markdown);
	if (count($violations) > 0) {
		echo 'refusing: this manual contains implementation detail:', PHP_EOL;
		foreach ($violations as $violation) {
			echo '  line ', $violation[0], ': ', $violation[1], PHP_EOL;
		}
		echo '          rewrite those lines in business language and run it again.', PHP_EOL;
		exit(2);
	}
}

$html_body = hard_break_preamble($body_markdown);
$html_body = transform_markdown($html_body);
$html_body = embed_images($html_body, $spec_directory);
$html_body = normalize_newlines($html_body);
$html = build_document($title, $spec_filename, $generated_on, $html_body, $customer_mode);

$config = \Skeleton\Core\Config::get();

/*
 * dompdf may only read from the platform's own PDF media store: that is where
 * the configured font faces, their .ufm metrics and the brand mark live.
 */
$media_directory = realpath(ROOT_PATH . '/store/dompdf/master/media') . '/';
$temp_directory = $config->tmp_dir . '/dompdf';

if ($customer_mode === true) {
	/* A delivered PDF lives beside its markdown source, same stem. */
	$output_path = $positional[1] ?? ($spec_directory . '/' . basename($spec_path, '.md') . '.pdf');
} else {
	$output_path = $positional[1] ?? ($config->tmp_dir . '/spec-pdf/' . $slug . '_' . $generated_on->format('Ymd') . '.pdf');
}

if (is_dir($temp_directory) === false) {
	mkdir($temp_directory, 0755, true);
}

$options = new Options();
$options->set([
	'dpi' => 150,
	'isPhpEnabled' => false,
	'isHtml5ParserEnabled' => true,
	'isRemoteEnabled' => false,
	'isFontSubsettingEnabled' => true,
	'defaultMediaType' => 'all',
	'fontDir' => $media_directory,
	'fontMetrics' => $media_directory . '/installed-fonts.json',
	'tempDir' => $temp_directory,
	'chroot' => [$media_directory],
]);

$dompdf = new Dompdf($options);
$dompdf->setBasePath($media_directory);
$dompdf->setPaper('A4', 'portrait');
$dompdf->loadHtml($html, 'UTF-8');
$dompdf->render();

add_running_footer($dompdf, $title);

if (is_dir(dirname($output_path)) === false) {
	mkdir(dirname($output_path), 0755, true);
}

if (getenv('SPEC_PDF_DEBUG') !== false) {
	file_put_contents($output_path . '.html', $html);
	echo 'debug html: ', $output_path, '.html', PHP_EOL;
}

file_put_contents($output_path, $dompdf->output());

echo 'written: ', realpath(dirname($output_path)) . '/' . basename($output_path),
	' (', number_format((int) round(filesize($output_path) / 1024)), ' KiB, ',
	$dompdf->getCanvas()->get_page_count(), ' pages)', PHP_EOL;

/**
 * Convert markdown to HTML with the bundled MarkdownExtra parser
 *
 * \Michelf\MarkdownExtra passes a null attribute string to doExtraAttributes()
 * for any heading without an id/class block, which raises a PHP 8.1 deprecation
 * inside preg_match_all(). The Skeleton error handler promotes deprecations to
 * exceptions (it honours error_reporting()), so the notice would abort the run
 * over a vendor quirk we are not going to patch. Deprecations are silenced for
 * this call only and the previous level is restored straight afterwards.
 *
 * @access public
 * @param string $markdown
 * @return string $html
 */
function transform_markdown(string $markdown): string {
	$parser = new MarkdownExtra();
	$parser->header_id_func = fn (string $header): string => slugify($header);

	$error_reporting = error_reporting();
	error_reporting($error_reporting & ~E_DEPRECATED);

	$html = $parser->transform($markdown);

	error_reporting($error_reporting);

	return $html;
}

/**
 * The first level-one heading is the name of the spec (and of the cover page)
 *
 * @access public
 * @param string $markdown
 * @return string $title
 */
function extract_title(string $markdown): string {
	if (preg_match('/^#\s+(.+)$/m', $markdown, $matches) === 1) {
		return trim($matches[1]);
	}

	return 'Specification';
}

/**
 * Remove the level-one heading: it is printed on the cover page instead
 *
 * @access public
 * @param string $markdown
 * @return string $markdown
 */
function strip_first_heading(string $markdown): string {
	return (string) preg_replace('/^#\s+.+$\n+?/m', '', $markdown, 1);
}

/**
 * The name of a spec as a customer should see it
 *
 * Spec titles carry a document-type suffix ("… — Technical scope") that tells a
 * developer which artefact they are reading and means nothing to a customer. It
 * is stripped for client output; the internal rendering keeps the real title.
 *
 * @access public
 * @param string $title
 * @return string $title
 */
function customer_title(string $title): string {
	$clean = (string) preg_replace(
		'/\s*[-–—:]+\s*(?:technical|functional|solution|impact|reference)?\s*(?:scope|spec|specification|analysis)\s*$/i',
		'',
		$title
	);
	$clean = (string) preg_replace(
		'/\s+(?:technical|functional)\s+(?:scope|spec|specification)\s*$/i',
		'',
		$clean
	);
	$clean = trim($clean, " \t\n\r\0\x0B-–—:");

	if ($clean === '') {
		return $title;
	}

	return $clean;
}

/**
 * Find implementation detail that must never reach a customer document
 *
 * Checks the raw markdown line by line against the structural patterns below
 * plus the terms in PROHIBITED_TERMS. It reports rather than rewrites: the
 * author fixes the prose, because a document that leaves the building is not
 * something to trust to pattern-based redaction.
 *
 * @access public
 * @param string $section
 * @return array<array{int, string}> list of [line number, line text]
 */
function find_prohibited_content(string $section): array {
	$patterns = [
		'file path' => '/\b[\w.\/-]*\.(php|twig|js|css|sql|po|mo|yaml|yml|json|lock|md)\b/i',
		'class or constant' => '/\b[A-Z][A-Za-z0-9_]*::[A-Za-z_\/~]/',
		'property access' => '/->\s*[A-Za-z_~]/',
		'variable' => '/\$\w[\w.]*/',
		'code span' => '/`[^`]+`/',
		'code fence' => '/^\s*```/',
		'function call' => '/\b(?:display|handle|get|set|render|save|load|find|check|build)_[a-z0-9_]+\s*\(/i',
		'column list' => '/\b(?:table|column|ALTER|CREATE TABLE|FOREIGN KEY)\b/i',
		'migration timestamp' => '/\b20\d{6}_\d{6}\b/',
	];

	$term_pattern = '/\b(' . implode('|', array_map(fn (string $t): string => preg_quote($t, '/'), PROHIBITED_TERMS)) . ')\b/i';

	$violations = [];
	$lines = preg_split('/\R/', $section) ?: [];

	foreach ($lines as $index => $line) {
		/* A URL is content a customer may legitimately be given; masking it
		 * first stops the secret-shaped check from firing on query strings. */
		$probe = (string) preg_replace('/https?:\/\/\S+/', ' ', $line);

		foreach ($patterns as $label => $pattern) {
			if (preg_match($pattern, $probe) === 1) {
				$violations[] = [$index + 1, $label . ': ' . trim($line)];
				continue 2;
			}
		}

		if (preg_match($term_pattern, $probe) === 1) {
			$violations[] = [$index + 1, 'forbidden term: ' . trim($line)];
			continue;
		}

		if (preg_match('/\b[A-Za-z0-9]{24,}\b/', $probe) === 1) {
			$violations[] = [$index + 1, 'secret-shaped token: ' . trim($line)];
		}
	}

	return array_slice($violations, 0, 20);
}

/**
 * Keep the metadata block on its own lines
 *
 * The lines between the title and the first section (Status, Date, ticket, ...)
 * are spec metadata: markdown would glue them into a single paragraph, so they
 * are turned into hard line breaks.
 *
 * @access public
 * @param string $markdown
 * @return string $markdown
 */
function hard_break_preamble(string $markdown): string {
	if (preg_match('/^(-{3}$|##\s)/m', $markdown, $matches, PREG_OFFSET_CAPTURE) !== 1) {
		return $markdown;
	}

	$offset = $matches[0][1];
	$preamble = substr($markdown, 0, $offset);
	$remainder = substr($markdown, $offset);

	return (string) preg_replace('/(?<! )\n/', "  \n", $preamble) . $remainder;
}

/**
 * Filesystem-safe name for the output file
 *
 * @access public
 * @param string $text
 * @return string $slug
 */
function slugify(string $text): string {
	$text = strtolower($text);
	$text = (string) preg_replace('/[^a-z0-9]+/', '-', $text);

	return trim($text, '-');
}

/**
 * Turn every <img> into an inline data: URI sized to fit the content area
 *
 * Only authored figures are expected here: an image committed next to the spec,
 * or referenced from the repository root. dompdf may not read those from disk —
 * its chroot is the PDF media store — so they are embedded as base64 instead.
 * The alt text becomes a numbered caption.
 *
 * @access public
 * @param string $html
 * @param string $spec_directory
 * @return string $html
 */
function embed_images(string $html, string $spec_directory): string {
	$figure_number = 0;

	return (string) preg_replace_callback(
		'/<img\b[^>]*>/i',
		function ($matches) use ($spec_directory, &$figure_number) {
			$tag = $matches[0];
			preg_match('/\bsrc=(["\'])(.*?)\1/i', $tag, $src);
			preg_match('/\balt=(["\'])(.*?)\1/i', $tag, $alt);

			$source = $src[2] ?? '';
			$caption = trim($alt[2] ?? '');

			$path = resolve_image_path($source, $spec_directory);
			if ($path === null) {
				echo '  ! image not embedded: ', $source, PHP_EOL;

				return '<em>[ image not embedded: ' . $source . ' ]</em>';
			}

			$information = @getimagesize($path);
			if ($information === false) {
				echo '  ! unreadable image: ', $path, PHP_EOL;

				return '<em>[ unreadable image: ' . $path . ' ]</em>';
			}

			$mime = $information['mime'];
			$binary = (string) file_get_contents($path);

			/*
			 * Diagrams exported from design tools are frequently rendered at
			 * device pixel ratio, which makes for enormous PDFs: anything wider
			 * than MAX_IMAGE_PX is resampled down first.
			 */
			if ($information[0] > MAX_IMAGE_PX && function_exists('imagecreatetruecolor') === true) {
				$resized = resize_image($binary, $information[0], $information[1]);
				if ($resized !== null) {
					$mime = 'image/png';
					$binary = $resized;
				}
			}

			$width_mm = min(CONTENT_WIDTH_MM, round($information[0] * 25.4 / 96, 1));
			$height_mm = round($width_mm * $information[1] / $information[0], 1);

			$figure_number++;
			$caption_html = $caption === '' ?
				'' :
				'<div class="caption">Figure ' . $figure_number . ' &mdash; ' . $caption . '</div>';

			return '<div class="figure">' .
				'<img src="data:' . $mime . ';base64,' . base64_encode($binary) . '"' .
				' style="width: ' . $width_mm . 'mm; height: ' . $height_mm . 'mm">' .
				$caption_html .
				'</div>';
		},
		$html
	);
}

/**
 * Shrink an oversized image, keeping transparency
 *
 * @access public
 * @param string $binary
 * @param int $width
 * @param int $height
 * @return string|null the re-encoded PNG, or null when GD cannot help
 */
function resize_image(string $binary, int $width, int $height): ?string {
	$scale = MAX_IMAGE_PX / $width;
	$new_width = (int) round($width * $scale);
	$new_height = (int) round($height * $scale);

	$source = @imagecreatefromstring($binary);
	if ($source === false) {
		return null;
	}

	$target = imagecreatetruecolor($new_width, $new_height);
	imagealphablending($target, false);
	imagesavealpha($target, true);
	imagecopyresampled($target, $source, 0, 0, 0, 0, $new_width, $new_height, $width, $height);

	ob_start();
	imagepng($target, null, 6);
	$resized = (string) ob_get_clean();

	imagedestroy($source);
	imagedestroy($target);

	return $resized;
}

/**
 * Look for an image next to the spec, then in the repository
 *
 * @access public
 * @param string $source
 * @param string $spec_directory
 * @return string|null $path
 */
function resolve_image_path(string $source, string $spec_directory): ?string {
	if ($source === '' || strpos($source, 'data:') === 0 || strpos($source, 'http') === 0) {
		return null;
	}

	$candidates = [
		$spec_directory . '/' . $source,
		realpath(ROOT_PATH) . '/' . $source,
		$source,
	];

	foreach ($candidates as $candidate) {
		if (is_file($candidate) === true) {
			return realpath($candidate);
		}
	}

	return null;
}

/**
 * Collapse the newlines that markdown produces inside its paragraphs
 *
 * Specs are hard-wrapped in the editor. The dompdf HTML parser keeps those
 * newlines as extra line breaks, and it swallows the space between inline tags,
 * so every newline outside a code block is reduced to a single space. Code
 * blocks are set aside first: they need their layout.
 *
 * @access public
 * @param string $html
 * @return string $html
 */
function normalize_newlines(string $html): string {
	$code_blocks = [];

	$html = (string) preg_replace_callback(
		'/<pre\b[^>]*>.*?<\/pre>/s',
		function ($matches) use (&$code_blocks) {
			$code_blocks[] = $matches[0];

			return 'ATOMICCODEBLOCK' . (count($code_blocks) - 1) . 'ATOMICCODEBLOCK';
		},
		$html
	);

	$html = (string) preg_replace('/\s*\R\s*/u', ' ', $html);

	return (string) preg_replace_callback(
		'/ATOMICCODEBLOCK(\d+)ATOMICCODEBLOCK/',
		function ($matches) use ($code_blocks) {
			return $code_blocks[(int) $matches[1]];
		},
		$html
	);
}

/**
 * The @font-face declarations for the configured typeface
 *
 * dompdf resolves the family from the media store (its chroot); the .ufm
 * metrics are generated on first use. Keep one entry per available weight
 * in PDF_FONT_FACES, and do not rely on synthetic italics: dompdf falls
 * back to an oblique Helvetica when the family has no italic face.
 *
 * @access public
 * @return string $css
 */
function font_face_css(): string {
	$css = '';

	foreach (PDF_FONT_FACES as $face) {
		$css .= "\t\t@font-face {\n";
		$css .= "\t\t\tfont-family: '" . PDF_FONT_FAMILY . "';\n";
		$css .= "\t\t\tsrc: url('" . $face['file'] . "') format('truetype');\n";
		$css .= "\t\t\tfont-weight: " . $face['weight'] . ";\n";
		$css .= "\t\t\tfont-style: normal;\n";
		$css .= "\t\t}\n";
	}

	return $css;
}

/**
 * Assemble the complete HTML document
 *
 * White page, the brand mark in the top left corner of every page, a cover page
 * with the spec name and generation date, then the converted spec body.
 *
 * @access public
 * @param string $title
 * @param string $spec_filename
 * @param DateTimeImmutable $generated_on
 * @param string $html_body
 * @return string $html
 */
function build_document(string $title, string $spec_filename, DateTimeImmutable $generated_on, string $html_body, bool $customer_mode): string {
	$escaped_title = htmlspecialchars($title, ENT_QUOTES);
	$date_label = $generated_on->format('d F Y');

	if ($customer_mode === true) {
		$kicker = BRAND_KICKER;
		$meta = 'Issued ' . $date_label;

		/* The internal spec filename means nothing to a customer — and naming
		 * files in the repo is exactly the implementation detail the client
		 * document is supposed to be free of. */
		$source_html = '';
	} else {
		$kicker = 'Specification';
		$meta = 'Generated on ' . $date_label;
		$source_html = '<div class="source">' . htmlspecialchars($spec_filename, ENT_QUOTES) . '</div>';
	}

	return '<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="utf-8">
	<title>' . $escaped_title . '</title>
	<style type="text/css">
		/*
		 * The @font-face declarations are built from PDF_FONT_FAMILY and
		 * PDF_FONT_FACES at the top of this script — the files must live in
		 * the PDF media store. Without them dompdf cannot resolve the family
		 * and silently falls back to Helvetica — which is exactly what the
		 * media store\'s hashed .ufm files are there to prevent.
		 */
' . font_face_css() . '

		@page { margin: 30mm 20mm 22mm 20mm; }

		html, body { background-color: #ffffff; }

		body {
			/* no default 8px margin: a figure sized to the full 170mm content
			 * width would otherwise overflow the page and lose its left edge */
			margin: 0;
			padding: 0;
			/* the configured face — set PDF_FONT_FAMILY to the project\'s typeface */
			font-family: "' . PDF_FONT_FAMILY . '", sans-serif;
			font-weight: normal;
			font-size: 9pt;
			/* dompdf multiplies line-height by the font\'s natural leading */
			line-height: 1;
			color: #1a1a1a;
		}

		#header { position: fixed; top: -24mm; left: 0; width: 100%; }
		/* brand mark aspect: at 40mm wide, a 265x59 px mark is 8.9mm tall —
		 * adjust to this project\'s mark */
		#header img { width: 40mm; height: 8.9mm; }

		/* ---------- cover page ---------- */
		#cover { page-break-after: always; }
		#cover .kicker {
			font-size: 8pt;
			letter-spacing: 2.5pt;
			text-transform: uppercase;
			color: #888888;
			margin: 70mm 0 4mm 0;
		}
		#cover h1 {
			font-size: 26pt;
			font-weight: 600;
			line-height: 0.85;
			color: #1a1a1a;
			border: none;
			margin: 0 0 8mm 0;
		}
		#cover .rule { border-top: 0.7pt solid #cccccc; width: 60mm; margin-bottom: 6mm; }
		#cover .generated { font-size: 11pt; color: #1a1a1a; margin-bottom: 2mm; }
		#cover .source { font-size: 8pt; color: #888888; }

		/* ---------- headings ---------- */
		h1 { font-size: 15pt; font-weight: 600; color: #1a1a1a; margin: 8mm 0 3mm 0; page-break-after: avoid; }
		h2 { font-size: 12pt; font-weight: 600; color: #1a1a1a; margin: 6mm 0 2mm 0; page-break-after: avoid; }
		h3 { font-size: 10pt; font-weight: 600; color: #444444; margin: 5mm 0 2mm 0; page-break-after: avoid; }
		h4 { font-size: 9pt; font-weight: 600; color: #666666; margin: 4mm 0 1mm 0; page-break-after: avoid; }

		p { margin: 0 0 2.5mm 0; }
		/* bullets are kept: unlike the invoice templates, this is a document to read */
		ul, ol { margin: 0 0 2.5mm 0; padding-left: 5mm; }
		li { margin-bottom: 1mm; }
		hr { border: none; border-top: 0.5pt solid #dddddd; margin: 5mm 0; }
		a { color: #1a1a1a; text-decoration: underline; }
		strong { font-weight: 600; }

		/* ---------- code ---------- */
		code, pre { font-family: "DejaVu Sans Mono", monospace; font-size: 7.5pt; }
		/* no background on inline code: dompdf only paints backgrounds of block frames */
		code { color: #1a1a1a; }
		pre {
			background-color: #f6f6f6;
			border: 0.5pt solid #dddddd;
			padding: 2.5mm;
			margin: 0 0 3mm 0;
			white-space: pre-wrap;
			word-wrap: break-word;
			page-break-inside: avoid;
		}
		pre code { background-color: transparent; padding: 0; }

		/* ---------- tables ---------- */
		table { width: 100%; border-collapse: collapse; margin: 2mm 0 4mm 0; }
		th {
			background-color: #eeeeef;
			text-align: left;
			font-weight: 600;
			font-size: 8pt;
			padding: 1.5mm 2mm;
			border: 0.5pt solid #cccccc;
			word-wrap: break-word;
		}
		td { padding: 1.5mm 2mm; border: 0.5pt solid #dddddd; vertical-align: top; font-size: 8pt; word-wrap: break-word; }
		.even td { background-color: #f6f6f6; }

		blockquote {
			margin: 2mm 0 3mm 0;
			padding: 2mm 3mm;
			border-left: 2pt solid #cccccc;
			background-color: #f6f6f6;
			color: #333333;
		}

		/* ---------- authored figures only; screenshots are captured, never committed ---------- */
		.figure { margin: 2mm 0 4mm 0; page-break-inside: avoid; }
		.figure img { border: 0.5pt solid #bbbbbb; box-sizing: border-box; max-width: 100%; }
		/* not italic: there is no italic face for the configured family in the
		   media store, and a
		   Helvetica oblique caption in an otherwise single-family document looks
		   like a bug rather than a choice */
		.figure .caption { font-size: 7.5pt; color: #777777; margin-top: 1mm; }
	</style>
</head>
<body>
	<div id="header">
		<img src="' . BRAND_IMAGE . '">
	</div>

	<div id="cover">
		<div class="kicker">' . htmlspecialchars($kicker, ENT_QUOTES) . '</div>
		<h1>' . $escaped_title . '</h1>
		<div class="rule"></div>
		<div class="generated">' . htmlspecialchars($meta, ENT_QUOTES) . '</div>
		' . $source_html . '
	</div>

	<div id="content">
		' . $html_body . '
	</div>
</body>
</html>
';
}

/**
 * Print the spec name and the pagination in the footer of every page after the
 * cover
 *
 * Done with the canvas API after rendering: page_text() replays its callback for
 * every page, so filtering on the page number has to happen in the callback
 * itself. Verdana 8 in grey [0.4, 0.4, 0.4] at these offsets is what the
 * platform's own page counter uses in
 * store/dompdf/master_v2/template/_default/layout.base.twig, which keeps the
 * footer of a spec PDF aligned with the footer of an invoice.
 *
 * @access public
 * @param Dompdf $dompdf
 * @param string $title
 * @return void
 */
function add_running_footer(Dompdf $dompdf, string $title): void {
	$dompdf->getCanvas()->page_script(
		function ($page_number, $page_count, $pdf, $font_metrics) use ($title): void {
			if ($page_number === 1) {
				return;
			}

			$font = $font_metrics->getFont('verdana', 'normal');
			$size = 8;
			$grey = [0.4, 0.4, 0.4];
			$y = $pdf->get_height() - 41;
			$margin = 62;

			$pdf->text($margin - 5, $y, $title, $font, $size, $grey);

			$pagination = 'Page ' . $page_number . ' of ' . $page_count;
			$pagination_width = $font_metrics->getTextWidth($pagination, $font, $size);

			$pdf->text($pdf->get_width() - $margin - $pagination_width, $y, $pagination, $font, $size, $grey);
		}
	);
}

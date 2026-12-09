<?php

/**
 * @package     Joomla.Rector
 * @subpackage  Tools
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

/**
 * Checks that every Rector rule under `rules/` is actually reachable for users:
 *
 *   1. it has a documentation section in docs/rules/joomla<N>.md (or is covered by docs/mvc.md),
 *   2. it is listed in the rule index docs/rules.md,
 *   3. it is reachable from the example configuration assets/rector.php: either the rule is
 *      mentioned there directly, or it is registered in a set under config/sets/ that
 *      assets/rector.php loads (directly or through another set). Commented-out set references
 *      don't count.
 *
 * Without this check the three drift apart as soon as the number of rules grows: a rule gets
 * written, and nobody notices that no user can find it.
 *
 * Usage:
 *   php tools/check-rule-consistency.php
 *
 * Exits with 1 and a list of problems if anything is missing.
 */

$root = \dirname(__DIR__);

/**
 * Rules that are intentionally not offered to users directly.
 *
 * Keep this list short and justify every entry. It is an escape hatch, not a place to park
 * undocumented work.
 */
const INTERNAL_RULES = [
    // Applied by the Joomla 3 MVC pipeline through RenamedClassHandlerService, driven by the
    // generated class map rather than configured by the user. Documented as part of docs/mvc.md.
    'JoomlaPostRefactoringClassRenameRector',
];

$ruleFiles = [];

$iterator = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($root . '/rules', FilesystemIterator::SKIP_DOTS)
);

/** @var SplFileInfo $file */
foreach ($iterator as $file) {
    if ($file->getExtension() !== 'php') {
        continue;
    }

    if (!str_ends_with($file->getBasename('.php'), 'Rector')) {
        continue;
    }

    $ruleFiles[] = $file->getPathname();
}

sort($ruleFiles);

if ($ruleFiles === []) {
    fwrite(\STDERR, "No rule classes found under rules/.\n");
    exit(1);
}

/**
 * Returns the PHP code of a file with all comments removed.
 */
function codeWithoutComments(string $file): string
{
    $code = '';

    foreach (token_get_all((string) file_get_contents($file)) as $token) {
        if (\is_array($token)) {
            if (\in_array($token[0], [\T_COMMENT, \T_DOC_COMMENT], true)) {
                continue;
            }

            $code .= $token[1];

            continue;
        }

        $code .= $token;
    }

    return $code;
}

/**
 * Returns the set files (basenames under config/sets/) that the given code loads, either by path
 * (".../config/sets/joomla6.php") or through a JoomlaSetList constant.
 *
 * @param   array<string, string>  $setConstants  JoomlaSetList constant name => set file basename
 *
 * @return  string[]
 */
function referencedSets(string $code, array $setConstants): array
{
    $sets = [];

    if (preg_match_all('#config/sets/([\w-]+\.php)#', $code, $matches)) {
        $sets = $matches[1];
    }

    if (preg_match_all('/JoomlaSetList::(\w+)/', $code, $matches)) {
        foreach ($matches[1] as $constant) {
            if (isset($setConstants[$constant])) {
                $sets[] = $setConstants[$constant];
            }
        }
    }

    return array_values(array_unique($sets));
}

// JoomlaSetList constant name => set file basename, e.g. JOOMLA_6_PLUGINS => joomla6-plugins.php
$setConstants = [];

if (preg_match_all(
    '#const\s+(\w+)\s*=\s*__DIR__\s*\.\s*[\'"]/\.\./\.\./config/sets/([\w-]+\.php)[\'"]#',
    (string) file_get_contents($root . '/rules/Set/JoomlaSetList.php'),
    $matches,
    \PREG_SET_ORDER
)) {
    foreach ($matches as $match) {
        $setConstants[$match[1]] = $match[2];
    }
}

// Walk the sets assets/rector.php loads, following sets that load other sets.
$pendingSets = referencedSets(codeWithoutComments($root . '/assets/rector.php'), $setConstants);
$loadedSets  = [];

while ($pendingSets !== []) {
    $set = array_shift($pendingSets);

    if (isset($loadedSets[$set]) || !is_file($root . '/config/sets/' . $set)) {
        continue;
    }

    $loadedSets[$set] = codeWithoutComments($root . '/config/sets/' . $set);
    $pendingSets      = array_merge($pendingSets, referencedSets($loadedSets[$set], $setConstants));
}

/**
 * Is the rule registered (not just mentioned in a comment) in one of the loaded sets?
 */
function isInLoadedSet(string $shortName, array $loadedSets): bool
{
    foreach ($loadedSets as $code) {
        if (preg_match('/\b' . preg_quote($shortName, '/') . '::class\b/', $code) === 1) {
            return true;
        }
    }

    return false;
}

$assetsConfig = (string) file_get_contents($root . '/assets/rector.php');
$ruleIndex    = (string) file_get_contents($root . '/docs/rules.md');
$mvcDoc       = is_file($root . '/docs/mvc.md') ? (string) file_get_contents($root . '/docs/mvc.md') : '';

$problems = [];
$checked  = 0;
$skipped  = 0;

foreach ($ruleFiles as $ruleFile) {
    $shortName = basename($ruleFile, '.php');

    if (\in_array($shortName, INTERNAL_RULES, true)) {
        $skipped++;
        continue;
    }

    $checked++;

    $relativePath = str_replace('\\', '/', substr($ruleFile, \strlen($root) + 1));

    // The Joomla version comes from the namespace, e.g. rules/Joomla6/Plugin/FooRector.php.
    if (!preg_match('#^rules/Joomla(\d)/#', $relativePath, $matches)) {
        $problems[] = \sprintf('%s: cannot determine the Joomla version from the path.', $relativePath);
        continue;
    }

    $version     = $matches[1];
    $versionDoc  = $root . '/docs/rules/joomla' . $version . '.md';
    $documented  = false;

    if (is_file($versionDoc)) {
        $documented = preg_match('/^## ' . preg_quote($shortName, '/') . '\r?$/m', (string) file_get_contents($versionDoc)) === 1;
    }

    // The structural Joomla 3 MVC rules are documented in the MVC guide instead.
    if (!$documented && str_contains($mvcDoc, $shortName)) {
        $documented = true;
    }

    if (!$documented) {
        $problems[] = \sprintf(
            '%s: no "## %s" section in docs/rules/joomla%s.md and not mentioned in docs/mvc.md.',
            $relativePath,
            $shortName,
            $version
        );
    }

    if (!str_contains($ruleIndex, $shortName)) {
        $problems[] = \sprintf('%s: not listed in the rule index docs/rules.md.', $relativePath);
    }

    if (!str_contains($assetsConfig, $shortName) && !isInLoadedSet($shortName, $loadedSets)) {
        $problems[] = \sprintf(
            '%s: neither listed in assets/rector.php nor part of a set that assets/rector.php loads.',
            $relativePath
        );
    }
}

if ($problems !== []) {
    fwrite(\STDERR, "Rule consistency check failed:\n\n");

    foreach ($problems as $problem) {
        fwrite(\STDERR, '  - ' . $problem . "\n");
    }

    fwrite(\STDERR, \sprintf("\n%d problem(s) in %d rule(s).\n", \count($problems), $checked));

    exit(1);
}

echo \sprintf(
    "Rule consistency check passed: %d rule(s) documented and configured, %d internal rule(s) skipped.\n",
    $checked,
    $skipped
);

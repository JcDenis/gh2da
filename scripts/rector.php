<?php

/**
 * Rector configuration for Dotclear modules.
 *
 * Used by the informative Rector step of dotclear-module.yml (job check) and of dotclear-local.php.
 * Same prepared sets as the Dotclear core (rector.php of Dotclear), but the PHP level is the minimal
 * PHP version of the Dotclear version used (php_min of its release.json), so the suggested code
 * runs everywhere this Dotclear version runs.
 *
 * Environment:
 *   DC_RECTOR_MODULE    module directory (default: current directory)
 *   DC_RECTOR_DOTCLEAR  Dotclear directory (classes for types, release.json for the PHP level)
 *   DC_RECTOR_DEPS      dependency directories, separated by PATH_SEPARATOR
 *   DC_RECTOR_CACHE     cache directory (default: system temporary directory)
 *
 * Usage:
 *   rector process --dry-run --config path/to/gh2da/scripts/rector.php            (whole module, suggestions only)
 *   rector process --config path/to/gh2da/scripts/rector.php src/Backend.php ...  (apply to some files)
 */
declare(strict_types=1);

use Rector\Caching\ValueObject\Storage\FileCacheStorage;
use Rector\CodingStyle\Rector\String_\SimplifyQuoteEscapeRector;
use Rector\Config\RectorConfig;

$env    = fn (string $name, string $default = ''): string => (string) (getenv($name) ?: $default);
$module = rtrim($env('DC_RECTOR_MODULE', (string) getcwd()), '/');
$dc     = rtrim($env('DC_RECTOR_DOTCLEAR'), '/');
$deps   = array_filter(explode(PATH_SEPARATOR, $env('DC_RECTOR_DEPS')));
$cache  = $env('DC_RECTOR_CACHE', sys_get_temp_dir() . '/gh2da-rector');

$config = RectorConfig::configure();
// Parameters known by this Rector version (sets are added over time)
$known = fn (string $method): array => array_map(
    fn (ReflectionParameter $p): string => $p->getName(),
    (new ReflectionMethod($config, $method))->getParameters()
);

// PHP level: minimal PHP of Dotclear (release.json), 8.1 if unknown
$php = '8.1';
if ($dc !== '' && is_file($dc . '/release.json')) {
    $release = json_decode((string) file_get_contents($dc . '/release.json'), true);
    if (is_array($release) && is_string($release['php_min'] ?? null) && preg_match('/^(\d+)\.(\d+)/', $release['php_min'], $m)) {
        $php = $m[1] . '.' . $m[2];
    }
}
$level = 'php' . str_replace('.', '', $php);
if (!in_array($level, $known('withPhpSets'), true)) {
    $level = 'php81';
}

// Same prepared sets as Dotclear core
$sets = array_intersect_key([
    'deadCode'                 => true,
    'codeQuality'              => true,
    'codingStyle'              => true,
    'typeDeclarations'         => true,
    'typeDeclarationDocblocks' => true,
    'privatization'            => true,
], array_flip($known('withPreparedSets')));

// Module code checked like PHPStan: src/ and _define.php
$paths = array_values(array_filter([$module . '/src', $module . '/_define.php'], 'file_exists'));

// Classes of Dotclear and dependencies, for types only (not changed)
$autoload = [];
foreach ([$dc . '/src', $dc . '/plugins', $dc . '/inc'] as $dir) {
    if ($dc !== '' && is_dir($dir)) {
        $autoload[] = $dir;
    }
}
foreach ($deps as $dir) {
    $autoload[] = is_dir($dir . '/src') ? $dir . '/src' : $dir;
}
// Other module directories with PHP files (ex: lib, inc), like PHPStan scanDirectories
foreach (glob($module . '/*', GLOB_ONLYDIR) ?: [] as $dir) {
    if (!in_array(basename($dir), ['src', 'locales', 'default-templates', 'js', 'css', 'img', 'tpl', 'vendor', 'docs'], true)) {
        $autoload[] = $dir;
    }
}

return $config
    ->withPaths($paths)
    ->withAutoloadPaths($autoload)
    ->withPhpSets(...[$level => true])
    ->withPreparedSets(...$sets)
    ->withCache(cacheClass: FileCacheStorage::class, cacheDirectory: $cache)
    ->withSkip([
        // Excluded by Dotclear core too
        SimplifyQuoteEscapeRector::class,
        $module . '/vendor',
    ]);

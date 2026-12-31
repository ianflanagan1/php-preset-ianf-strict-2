<?php

declare(strict_types=1);

/**
 * A PHPStan setting that no code reads: a hash of the code of every package of ours in the project's
 * vendor/, among them the rules PHPStan runs. phpstan.neon includes this file, and PHPStan analyses
 * every file again when a setting changes, so changing a rule's code does that too (decided
 * 2026-12-31). PHPStan's own result cache follows composer.lock, which doesn't change when a package
 * linked from its clone does: it passed files that a changed rule reports. The hash covers all our
 * packages, not only the phpstan- ones, because a library can hold rules, and all of src/, because
 * some keep theirs in directories below it.
 *
 * The paths are relative to the project's root, which the tasks run PHPStan from.
 */
$directories = glob('vendor/ianflanagan1/*/src');
$hashes = [];
foreach ($directories === false ? [] : $directories as $directory) {
    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(
        directory: $directory,
        flags: FilesystemIterator::SKIP_DOTS | FilesystemIterator::CURRENT_AS_PATHNAME,
    ));
    foreach ($files as $file) {
        if (is_string($file)) {
            $hashes[] = $file . ' ' . hash_file(
                algo: 'sha256',
                filename: $file,
                binary: false,
            );
        }
    }
}
sort($hashes, SORT_STRING);

return [
    'parameters' => [
        'ourPackagesCode' => hash(
            algo: 'sha256',
            data: implode("\n", $hashes),
            binary: false,
        ),
    ],
];

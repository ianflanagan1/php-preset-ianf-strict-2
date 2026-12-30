<?php

declare(strict_types=1);

use IanFlanagan\PhpCsFixerRules\PutCallArgumentsAllOnOneLineOrEachOnItsOwn\PutCallArgumentsAllOnOneLineOrEachOnItsOwnFixer;
use PhpCsFixer\Config;
use PhpCsFixer\Runner\Parallel\ParallelConfigFactory;

/*
 * PHP-CS-Fixer's settings for every project on this preset. The fix task passes this file with
 * --config and gives the project's PHP files on the command line, so it sets no finder.
 *
 * setRiskyAllowed(true) lets it run declare_strict_types, which PHP-CS-Fixer calls risky because
 * adding the declaration to a file can change what its code does.
 *
 * IanFlanagan/put_call_arguments_all_on_one_line_or_each_on_its_own decides whether each call's
 * arguments go on one line or on a line each, from the arguments and a width of 120 columns, so the
 * author's own line breaks between them don't count (decided 2026-12-28). It writes the trailing comma
 * itself, so trailing_comma_in_multiline isn't needed for calls. It leaves the names of arguments out of
 * the width, except beside a bare literal, so
 * MakeArgumentsAllNamedOrAllPositionalInParameterOrderRector, in rector.php, can add and remove them by
 * the layout without changing it (decided 2026-12-29). The cost is that a line can run past column 120
 * by the length of its names. The line breaks in arrays, method chains, ternaries and match stay the
 * author's.
 *
 * The cache's path is relative, so it is in the cache/ of the project the task runs in. Its name holds a
 * hash of our own fixers' code, so changing one starts a new cache, as in rector.php: PHP-CS-Fixer
 * compares only the rules' names and settings (decided 2026-12-29).
 *
 * Each further set or rule is a decision of its own: it rewrites code in every project at once.
 */
$files = glob('vendor/ianflanagan1/php-cs-fixer-*/src/*.php');
$ruleFiles = $files === false ? [] : $files;
$ruleHashes = array_map(
    callback: static fn (string $file): string|false => hash_file(
        algo: 'sha256',
        filename: $file,
        binary: false,
    ),
    array: $ruleFiles,
);

return new Config()
    ->registerCustomFixers([new PutCallArgumentsAllOnOneLineOrEachOnItsOwnFixer()])
    ->setParallelConfig(ParallelConfigFactory::detect())
    ->setCacheFile(
        'cache/php-cs-fixer-' . hash(
            algo: 'sha256',
            data: implode(separator: '', array: $ruleHashes),
            binary: false,
        ) . '.json',
    )
    ->setRiskyAllowed(true)
    ->setRules([
        '@PSR12' => true,
        'IanFlanagan/put_call_arguments_all_on_one_line_or_each_on_its_own' => true,
        'declare_strict_types' => true,
        'fully_qualified_strict_types' => ['import_symbols' => true],
        'global_namespace_import' => [
            'import_classes' => true,
            'import_constants' => false,
            'import_functions' => false,
        ],
        'no_unused_imports' => true,
        'ordered_class_elements' => [
            'order' => [
                'use_trait',
                'case',
                'constant_public',
                'constant_protected',
                'constant_private',
                'property_public_static',
                'property_public',
                'property_protected_static',
                'property_protected',
                'property_private_static',
                'property_private',
                'construct',
                'destruct',
                'magic',
                'phpunit',
                'method_public_static',
                'method_public',
                'method_protected_static',
                'method_protected',
                'method_private_static',
                'method_private',
            ],
            'sort_algorithm' => 'none',
        ],
        'ordered_imports' => [
            'sort_algorithm' => 'alpha',
            'imports_order' => ['const', 'class', 'function'],
        ],
        'phpdoc_var_without_name' => true,
        'single_quote' => true,
    ]);

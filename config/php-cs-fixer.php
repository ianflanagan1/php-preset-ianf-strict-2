<?php

declare(strict_types=1);

use PhpCsFixer\Config;
use PhpCsFixer\Runner\Parallel\ParallelConfigFactory;

/*
 * PHP-CS-Fixer's settings for every project on this preset. The fix task passes this file with
 * --config and gives the project's PHP files on the command line, so it sets no finder.
 *
 * setRiskyAllowed(true) lets it run declare_strict_types, which PHP-CS-Fixer calls risky because
 * adding the declaration to a file can change what its code does.
 *
 * The cache's path is relative, so it is in the cache/ of the project the task runs in.
 *
 * Each further set or rule is a decision of its own: it rewrites code in every project at once.
 */
return new Config()
    ->setParallelConfig(ParallelConfigFactory::detect())
    ->setCacheFile('cache/php-cs-fixer.json')
    ->setRiskyAllowed(true)
    ->setRules([
        '@PSR12' => true,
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

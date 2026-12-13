<?php

declare(strict_types=1);

use IanFlanagan\RectorRules\NameAllArguments\NameAllArgumentsRector;
use Rector\Config\RectorConfig;

/*
 * Rector's settings for every project on this preset. The fix task passes this file with
 * --config and gives the project's PHP files on the command line.
 *
 * withPhpSets() with no argument reads the PHP version from the project's composer.json, whose
 * require.php lint holds at the minor release plugin.json pins, so the code takes up each new
 * syntax that release brings. name-all-arguments names every argument of a call once one is
 * named or is a bare literal. Each further set or rule is a decision of its own: it rewrites
 * code in every project at once.
 */
return RectorConfig::configure()
    ->withPhpSets()
    ->withRules([NameAllArgumentsRector::class]);

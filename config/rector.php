<?php

declare(strict_types=1);

use IanFlanagan\RectorRules\NameAllArguments\NameAllArgumentsRector;
use Rector\CodingStyle\Rector\FuncCall\CallUserFuncToMethodCallRector;
use Rector\CodingStyle\Rector\FuncCall\FunctionFirstClassCallableRector;
use Rector\Config\RectorConfig;
use Rector\Php81\Rector\Array_\ArrayToFirstClassCallableRector;

/*
 * Rector's settings for every project on this preset. The fix task passes this file with
 * --config and gives the project's PHP files on the command line.
 *
 * withPhpSets() with no argument reads the PHP version from the project's composer.json, whose
 * require.php lint holds at the minor release plugin.json pins, so the code takes up each new
 * syntax that release brings. name-all-arguments names every argument of a call once one is
 * named or is a bare literal.
 *
 * Callables are rewritten so PHPStan can follow each call (decided 2026-12-27):
 * - ArrayToFirstClassCallableRector turns [$this, 'method'] and [Foo::class, 'method'] into
 *   $this->method(...) and Foo::method(...). The PHP 8.1 set already brings it; it is listed so
 *   the decision survives a change to the set. The value becomes a Closure, so code that used it
 *   as an array (an offset, a comparison) changes; PHPStan reports each such use.
 * - CallUserFuncToMethodCallRector turns call_user_func([$object, 'method'], ...) into
 *   $object->method(...). A method that takes a parameter by reference now gets it by reference;
 *   call_user_func passed a copy and raised a warning, which fails PHPUnit's run.
 *
 * Left out, because each can rewrite a string callable into a call to a different function or
 * class: a string callable names a function or class from the global namespace, and the same
 * name in code is read from the file's namespace.
 * - FunctionFirstClassCallableRector, which the PHP 8.1 set brings, so it is skipped. In a
 *   namespaced file it turns 'Helper::shout' into Helper::shout(...), which names Helper in the
 *   file's namespace, not \Helper.
 * - CallUserFuncArrayToVariadicRector, which isn't enabled. It turns
 *   call_user_func_array('strlen', $args) into strlen(...$args), which calls the file's
 *   namespace's strlen where one is declared, and 'Helper::shout' into Helper::shout(...$args),
 *   as above.
 *
 * Each further set or rule is a decision of its own: it rewrites code in every project at once.
 */
return RectorConfig::configure()
    ->withPhpSets()
    ->withRules([
        NameAllArgumentsRector::class,
        ArrayToFirstClassCallableRector::class,
        CallUserFuncToMethodCallRector::class,
    ])
    ->withSkip([FunctionFirstClassCallableRector::class]);

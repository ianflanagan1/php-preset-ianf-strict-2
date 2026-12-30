<?php

declare(strict_types=1);

use IanFlanagan\RectorRules\AddOverrideAttributes\AddOverrideAttributesRector;
use IanFlanagan\RectorRules\MakeArgumentsAllNamedOrAllPositionalInParameterOrder\MakeArgumentsAllNamedOrAllPositionalInParameterOrderRector;
use IanFlanagan\RectorRules\MakeNonAbstractClassesFinal\MakeNonAbstractClassesFinalRector;
use IanFlanagan\RectorRules\NameForeachValuesAfterPluralVariablesAndProperties\NameForeachValuesAfterPluralVariablesAndPropertiesRector;
use IanFlanagan\RectorRules\NameVariablesHoldingSuccessOrFailureAsResults\NameVariablesHoldingSuccessOrFailureAsResultsRector;
use IanFlanagan\RectorRules\RemoveNoDiscardAttributes\RemoveNoDiscardAttributesRector;
use IanFlanagan\RectorRules\ReplaceScalarConversionFunctionsWithCasts\ReplaceScalarConversionFunctionsWithCastsRector;
use Rector\CodingStyle\Rector\FuncCall\CallUserFuncToMethodCallRector;
use Rector\CodingStyle\Rector\FuncCall\FunctionFirstClassCallableRector;
use Rector\Config\RectorConfig;
use Rector\Privatization\Rector\ClassConst\PrivatizeFinalClassConstantRector;
use Rector\Privatization\Rector\ClassMethod\PrivatizeFinalClassMethodRector;
use Rector\Privatization\Rector\Property\PrivatizeFinalClassPropertyRector;

/*
 * Rector's settings for every project on this preset. The fix task passes this file with
 * --config and gives the project's PHP files on the command line.
 *
 * withPhpSets() with no argument reads the PHP version from the project's composer.json, whose
 * require.php lint holds at the minor release plugin.json pins, so the code takes up each new
 * syntax that release brings.
 *
 * MakeArgumentsAllNamedOrAllPositionalInParameterOrderRector names every argument of a call or none,
 * whatever the author wrote (decided 2026-12-29). It names them when the call leaves out a parameter
 * before the last it gives, or has two or more arguments and is multi-line or has a bare literal. The
 * layout comes from PHP-CS-Fixer, so the fix task runs both twice.
 * phpstan-no-renamed-parameters-on-overriding-methods and phpstan-no-renamed-parameters-on-closures,
 * which config/phpstan.neon includes, report each override and each closure that would break a named
 * call. Never enable this rule without both.
 *
 * Callables are rewritten so PHPStan can follow each call (decided 2026-12-27):
 * - ArrayToFirstClassCallableRector turns [$this, 'method'] and [Foo::class, 'method'] into
 *   $this->method(...) and Foo::method(...). The PHP 8.1 set brings it. It isn't listed below,
 *   since Rector warns about a rule registered twice, and still passes. The value becomes a
 *   Closure, so code that used it as an array (an offset, a comparison) changes; PHPStan reports
 *   each such use.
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
 * The three Privatize rules make a final class's protected constants, methods and properties
 * private, since no subclass can use them, unless a parent or trait declares the member (decided
 * 2026-12-27). They replace PHP-CS-Fixer's protected_to_private, which leaves out every class that extends
 * another or uses a trait. Unlike it, they leave protected an enum's members, magic methods
 * (__construct among them), a const statement that declares several constants, and protected(set).
 * They are listed one by one because Rector's privatization set also brings
 * PrivatizeLocalGetterToPropertyRector, which replaces a call to a getter with the property.
 *
 * NameForeachValuesAfterPluralVariablesAndPropertiesRector names a foreach value for the singular of the
 * plural variable or property it loops over (decided 2026-12-27). It leaves a loop alone where renaming
 * might change what the code does, and
 * phpstan-no-misnamed-foreach-values-over-plural-variables-and-properties, which config/phpstan.neon
 * includes, reports each it leaves. Never enable one without the other.
 *
 * NameVariablesHoldingSuccessOrFailureAsResultsRector names a variable that holds a Success or a Failure
 * $result, or for the call that gives it where a function has several (decided 2026-12-29). It leaves a
 * variable alone where renaming might change what the code does, and
 * phpstan-no-success-or-failure-variables-not-named-as-results-or-others-that-are, which
 * config/phpstan.neon includes, reports each it leaves. Never enable one without the other.
 *
 * ReplaceScalarConversionFunctionsWithCastsRector turns intval($x), floatval($x), doubleval($x), strval($x) and
 * boolval($x) into casts (decided 2026-12-27). It replaces PHP-CS-Fixer's modernize_types_casting, which writes
 * code that doesn't parse for an argument make-arguments-all-named-or-all-positional-in-parameter-order
 * has named: strval(value: 5) became (string) (value: 5), so PHP-CS-Fixer failed on the file.
 *
 * AddOverrideAttributesRector adds #[\Override] to each method that overrides or implements another
 * and lacks it (decided 2026-12-27): the methods checkMissingOverrideMethodAttribute, in
 * config/phpstan.neon, reports. That setting stays, to catch what the rule misses. The cost is that
 * a method that overrides another by accident, as when a library adds one of the same name to an
 * interface, is marked as meant rather than reported, and shows only in the diff.
 *
 * RemoveNoDiscardAttributesRector removes PHP's #[\NoDiscard] (decided 2026-12-28), since
 * phpstan-no-dropped-return-values, which config/phpstan.neon includes, reports every dropped value
 * of a function of ours without it, a (void) cast and an unread variable among them. Never enable
 * this rule without that one. The cost is PHP's own warning when the code runs, for a caller that
 * isn't on this preset.
 *
 * MakeNonAbstractClassesFinalRector makes every named class final unless it is abstract (decided 2026-12-28).
 * phpstan-no-extends-except-php-exceptions-and-listed-parents already stops a class extending one
 * of the project's own; final says so in the class itself, and lets the three rules above make its
 * protected members private.
 *
 * The cache of files Rector found nothing to change in is in the cache/ of the project the task runs
 * in, as the path is relative (decided 2026-12-28). Rector's default is one directory for the whole
 * machine, keyed by each file's path in its project, and it isn't cleared for a config file Rector
 * hasn't run with before. So a project that moved to this file kept the results of its old config,
 * and Rector reported nothing to do where it had 77 files to change.
 *
 * The cache's name holds a hash of our own rules' code, so changing a rule starts a new cache (decided
 * 2026-12-29). Rector compares only the rules' names, so it skipped every file it had found clean under a
 * rule's old code. Each of our packages keeps its code directly in src/, where the hash looks. The cost
 * is an old cache left in cache/ for each change, which can be deleted at any time.
 *
 * Each further set or rule is a decision of its own: it rewrites code in every project at once.
 */
$ruleFiles = [];
// Some of the Rector rules use the code of a PHPStan rule, which can use a facts package's
foreach (['rector-*', 'phpstan-*', 'php-facts-*'] as $packages) {
    $files = glob("vendor/ianflanagan1/{$packages}/src/*.php");
    $ruleFiles = [...$ruleFiles, ...($files === false ? [] : $files)];
}
$ruleHashes = array_map(
    callback: static fn (string $file): string|false => hash_file(
        algo: 'sha256',
        filename: $file,
        binary: false,
    ),
    array: $ruleFiles,
);

return RectorConfig::configure()
    ->withCache('cache/rector-' . hash(
        algo: 'sha256',
        data: implode(separator: '', array: $ruleHashes),
        binary: false,
    ))
    ->withPhpSets()
    ->withRules([
        MakeArgumentsAllNamedOrAllPositionalInParameterOrderRector::class,
        NameForeachValuesAfterPluralVariablesAndPropertiesRector::class,
        NameVariablesHoldingSuccessOrFailureAsResultsRector::class,
        ReplaceScalarConversionFunctionsWithCastsRector::class,
        AddOverrideAttributesRector::class,
        MakeNonAbstractClassesFinalRector::class,
        RemoveNoDiscardAttributesRector::class,
        CallUserFuncToMethodCallRector::class,
        PrivatizeFinalClassConstantRector::class,
        PrivatizeFinalClassMethodRector::class,
        PrivatizeFinalClassPropertyRector::class,
    ])
    ->withSkip([FunctionFirstClassCallableRector::class]);

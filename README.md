# php-preset-ianf-strict-2

The tools, settings and tasks that PHP projects on the ianf-strict-2 setup
share. It is the PHP counterpart of go-preset-ianf-strict-2 and
python-preset-ianf-strict-2.

## What it is

A preset: it names and pins the tools a project's checks run, holds their
settings, and gives every project the same tasks, with Go's names and meanings.
It holds no check of its own and no code a project calls: its custom PHPStan,
Rector and PHP-CS-Fixer rules are packages of their own, which the preset requires:
the PHPStan ones that [Custom PHPStan rules](#custom-phpstan-rules) lists,
rector-add-override-attributes,
rector-make-arguments-all-named-or-all-positional-in-parameter-order,
rector-name-foreach-values-after-plural-variables-and-properties,
rector-remove-no-discard-attributes and
rector-replace-scalar-conversion-functions-with-casts. So is its custom
PHP-CS-Fixer rule, php-cs-fixer-put-call-arguments-all-on-one-line-or-each-on-its-own.
What checks that a project leaves those guardrails whole is a package of its own too,
[guardrail-integrity](https://github.com/ianflanagan1/guardrail-integrity): the
preset holds only its policy, `config/guardrail-integrity.toml`.

Its purpose is compulsory guardrails: everything in it applies to every project
that uses it, and a project can't turn any of it off. A check on how one
library is used ships in that library's package, not here, and `analyze` runs it
in each project that requires the library: see [Rules that come with a
library](#rules-that-come-with-a-library). The one exception so far is the [array
function ban](#array-functions). It includes no library for a project's own code to call: a project
requires each one it uses itself, since the preset is in `require-dev`, which a
production install leaves out.

It is a Composer package. Its dependencies are the tools, each pinned exactly,
so a project that requires it in `require-dev` gets those versions in its
`composer.lock`, the same in the main worktree, a pool worktree and CI.

## What a project gets

| File | What it holds | How a project uses it |
|---|---|---|
| `composer.json` | The tools, pinned: PHPStan, PHP-CS-Fixer, PHPUnit, Rector, Infection, and the custom rules' packages, which [What it is](#what-it-is) names | `"ianflanagan1/php-preset-ianf-strict-2": "dev-main"` in its `require-dev`, with the repositories below |
| `plugin.json` | The devbox packages: PHP, Composer, pcov (Infection's coverage driver), go-task, coupled and guardrail-integrity | `"include": ["path:$HOME/projects/php/presets/php-preset-ianf-strict-2/plugin.json"]` in its `devbox.json` |
| `Taskfile.project.yml` | `setup`, `pre-commit`, `check`, `fix`, `fix:check`, `lint`, `analyze`, `test:unit`, `test:all` (alias `test`), `test:mutation` and `purity-report`, each run in the project's directory | Each task in its `Taskfile.yml` runs `task -t vendor/ianflanagan1/php-preset-ianf-strict-2/Taskfile.project.yml <task>` |
| `config/phpstan.neon` | PHPStan at level 10, with the [custom rules](#custom-phpstan-rules) and their settings, and checked exceptions | The tasks pass it with `--configuration` |
| `config/phpstan-with-collections.neon` | `config/phpstan.neon`, and the [ban on PHP's array functions](#array-functions) | `analyze` passes it instead for a project whose `composer.json` requires `ianflanagan1/php-value-collections` |
| `config/phpstan-applications.neon` | shipmonk/dead-code-detector | `analyze` adds it for a project whose `composer.json` has the type `project` |
| `config/exemptions.neon` | Every exemption the preset gives a PHPStan rule; see [Exemptions](#exemptions) | `config/phpstan.neon` includes it |
| `config/php-cs-fixer.php` | PHP-CS-Fixer's rules | The tasks pass it with `--config` |
| `config/rector.php` | Rector's PHP-version set, for the release `composer.json` asks for, make-arguments-all-named-or-all-positional-in-parameter-order, name-foreach-values-after-plural-variables-and-properties, replace-scalar-conversion-functions-with-casts, add-override-attributes, remove-no-discard-attributes, the rules that rewrite array callables and `call_user_func`, and those that make a final class's protected members private | The tasks pass it with `--config` |
| `config/mutation-exemptions.json` | The directories `test:mutation` counts only where a test runs them; see [Exemptions](#exemptions) | `test:mutation` reads it |
| `config/phpunit.xml`, `config/infection.json5` | PHPUnit's and Infection's settings, as templates | The tasks write each to the project's `cache/` with the project's absolute path in it, and pass that copy |
| `config/guardrail-integrity.toml` | What must hold in a project for the preset's checks to apply to it, with the message for each failure, and which files are the project's PHP files | `lint` passes it to `guardrail-integrity check`, and the tasks that take the project's PHP files to `guardrail-integrity files` |
| `.github/workflows/check.yml` | CI: `task setup`, then `task check`, on each push and pull request, each action pinned by commit SHA | A reusable workflow: `uses: ianflanagan1/php-preset-ianf-strict-2/.github/workflows/check.yml@<commit SHA>`. It can't pass until the preset is published, since CI can't reach a path on this machine |

PHPUnit and Infection read each path from the directory of
the file that names it, so their settings are written to the project's `cache/` before each run, with the
project's directories in them. PHPStan expands `%currentWorkingDirectory%`, so
its settings are used where they are.

The preset's tasks fix no layout. A project's code is in the directories its
`composer.json` maps namespaces to in `autoload.psr-4`, and its tests in those
of `autoload-dev.psr-4`: PHPUnit's source and Infection read the first,
PHPUnit's test suite the second. A script is any file without an extension
whose first line is a shebang naming php, wherever it is. A namespace mapped to
the project's root fails the tasks, since its code would take in `vendor/` and
`cache/`.

### Rules that come with a library

A library can hold PHPStan rules for the code that calls it, as php-escaped-html-templates does for its templates. `analyze` runs them in every project whose `composer.json` names the library in `require` or `require-dev`, with nothing to set up. The library:

- is a package of `ianflanagan1/`, of type `library`
- names its rules' files in its `composer.json`, as phpstan/extension-installer reads them: `"extra": {"phpstan": {"includes": ["rules.neon"]}}`
- keeps `phpstan/phpstan` out of its `require`, so that a production install doesn't get it

`analyze` writes `cache/phpstan-with-library-rules.neon`, which includes those files and then the preset's own, so the preset's settings win. It doesn't run a library's rules on the library itself, nor those of a package that only another package requires.

Would the rule mean anything in a project without the library? If not, it belongs in the library. If so, it is a package of its own that this preset pins.

A project can't add settings of its own for PHPStan,
PHP-CS-Fixer, PHPUnit, Rector or Infection, and can't require
phpstan/extension-installer: `lint` refuses them, because the tasks pass the
preset's on the command line and would ignore a project's, or a project's would
change what the checks mean.

Composer reads repositories only from the root package, so each project lists
them itself:

```json
"repositories": [
    {"type": "path", "url": "$HOME/projects/php/presets/php-preset-ianf-strict-2"},
    {"type": "path", "url": "$HOME/projects/php/facts/interface-kinds"},
    {"type": "path", "url": "$HOME/projects/php/facts/method-kinds"},
    {"type": "path", "url": "$HOME/projects/php/rector-variable-renames"},
    {"type": "path", "url": "$HOME/projects/php/php-cs-fixer-rules/*"},
    {"type": "path", "url": "$HOME/projects/php/php-rule-exemptions"},
    {"type": "path", "url": "$HOME/projects/php/phpstan-name-bans"},
    {"type": "path", "url": "$HOME/projects/php/phpstan-rules/*"},
    {"type": "path", "url": "$HOME/projects/php/rector-rules/*"}
],
"minimum-stability": "dev",
"prefer-stable": true
```

Each `*` offers Composer every PHPStan, Rector or PHP-CS-Fixer rule's clone, so a rule the
preset adds needs only `composer update` in a project. Composer installs just
those the preset requires.

The preset requires each PHPStan rule at `^0.1`. A clone's `main` satisfies
that through the branch alias in the rule's `composer.json`, which makes
Composer read `dev-main` as `0.1.x-dev`. So a project still runs the clone,
not the release on Packagist. When a rule releases `0.2.0`, change its alias to
`0.2.x-dev` and its constraint here together.

`minimum-stability` is `dev` because the rules' clones are development
versions, and because the preset, the Rector rules and the PHP-CS-Fixer rule are required at `dev-main`
until they are tagged; `prefer-stable` keeps every other package at a release.

| Task | Runs |
|---|---|
| `fix` | Every fixer, fixes applied: `composer install` (`vendor/` follows `composer.lock`), then Rector and PHP-CS-Fixer, twice, since which calls Rector names the arguments of depends on their layout. It fails only when a tool errors, never on a finding it can't fix |
| `fix:check` | The same without fixing: Rector with `--dry-run` and PHP-CS-Fixer's `check`. It fails if either would change a file |
| `lint` | `composer validate` (which fails on a stale `composer.lock`); `guardrail-integrity`, which checks the pinned PHP (devbox's, the release `plugin.json` pins, with `require.php` at its minor release and no `config.platform.php`), no autoloading but `psr-4` in `composer.json`, `/cache/` in `.gitignore`, the ban on comments and attributes that turn a check off, the ban on a project's own tool settings and, unless `CI=true`, that git looks for hooks in `.githooks`, which `task setup` sets in each clone: without it every commit skips `pre-commit`; and `coupled` |
| `analyze` | PHPStan and `composer audit` |
| `test:unit` | PHPUnit, every test not in the `integration` group |
| `test:all` (alias `test`) | PHPUnit, every test, including those in the `integration` group, which need real outside services |
| `test:mutation` | Infection over the project's code (`autoload.psr-4`'s directories), running every test against each mutant. It prints two scores and fails unless both are 100%: MSI, the share of the mutants of all the code that a test kills, and Covered Code MSI, the share of those in the code a test runs. A directory in `config/mutation-exemptions.json` is held to the second alone |
| `pre-commit` | `fix`, `lint`, `analyze`, `test:unit`, in that order: the fast local gate a project's git pre-commit hook runs |
| `check` | `fix:check`, `lint`, `analyze`, `test:all`, `test:mutation`: for CI, and changes nothing |
| `purity-report` | php-facts-proven-purity: prints whether each function and method is proven pure or proven-purity-preserving, and what fails each one that isn't, then the count of each grade, and writes the verdicts to `cache/proven-purity/verdicts.json` and the project's facts, which the projects that require it read its code through, to `cache/proven-purity/facts.json`. It checks nothing, so neither `check` nor `pre-commit` runs it; see [The purity report](#the-purity-report) |

Rector, PHP-CS-Fixer and the ban on comments that turn a check off take the project's
PHP files on the command line: each tracked or untracked file that isn't
ignored and ends in `.php`, and each script. `guardrail-integrity files` lists
them, and a task fails when it can't, such as when git fails.

PHPStan instead takes, from the same list, each top-level directory that holds such a `.php` file,
and the `.php` files at the root and each script without an extension whose
first line is a shebang naming php, file by file. PHPStan keeps its result
cache only when at least one path it analyses is a directory, so a second run
reanalyses only what changed. A change to the code of any package of ours in
`vendor/`, such as a rule's, has it reanalyse every file: `config/phpstan-rule-code.php`
puts a hash of that code in PHPStan's settings, because PHPStan doesn't notice such a
change in a package linked from its clone. It therefore analyses every `.php` file in those
directories, ignored ones too. The paths are worked out on each run, so a new
top-level directory changes them, and that run reanalyses every file once.
`analyze` leaves out the preset's own `config/` in its own clone, where the
preset's own `Taskfile.yml` analyses it with `phpstan-own-config.neon`:
`config/phpstan.neon`, a setting that stops `config/rector.php` crashing
PHPStan, and an exemption from the nine bans on impure operations (the clock,
files, databases, the network, processes, configuration, randomness, console or
log writes and web requests). Those bans keep impure operations behind ports, and a
file that only configures a third-party tool, and that the tool itself loads, has
no architectural role: the tool is the program. Every other check applies to it,
and logic worth testing goes in a package. A project gets no such exemption:
`lint` refuses tool settings of its own, and its `config/` can be its
application's.

`lint` refuses `classmap`, `files` and `psr-0` in `autoload` and
`autoload-dev`, because they load code from a file of any name or place, and
the checks read only `.php` files and scripts: a class in an `.inc` file that a
`classmap` names would run with nothing reported. Composer's `psr-4` finds only
`.php` files. An `include` or `require` could load a file of any name too, so
phpstan-no-includes-or-requires-except-composers-autoloader reports each but
one of the project's own `vendor/autoload.php`.

A stale `composer.lock` fails `lint`, not `fix:check`, because no fixer can
bring it up to date: that takes `composer update`, which chooses versions.
`composer validate` runs with `--no-check-all`, which leaves out only its
warnings about version constraints, since the preset's are exact on purpose.

### The purity report

`purity-report` runs PHPStan with the settings and paths `analyze` gives it and
php-facts-proven-purity's extension, which reports nothing itself and writes
every function's verdict to a JSON file. A verdict counts only from a run that
reports nothing, and the extension writes the file whatever the run reports, so
PHPStan writes it to `cache/proven-purity/verdicts.pending.json`, and the task
moves it to `cache/proven-purity/verdicts.json` only where PHPStan exits 0. It
removes the old file first, so the file there always holds verdicts that
count. The report it prints is read from that file.

The file holds a hash of each file and of the catalog, taken while PHPStan read
them, which a reader such as Rector compares with the files it reads. A file
edited while PHPStan runs could be hashed beside verdicts of the code before
the edit, so the task hashes every file and the catalog before PHPStan starts,
and keeps the verdicts only where each hash in the file is the one it took.

The same run writes the project's facts file, `cache/proven-purity/facts.json`,
through `cache/proven-purity/facts.pending.json` under the same guards, and
reads the facts file of each package of ours (under `ianflanagan1/`) that the
project requires, so that a call into one is judged by the package's own code
rather than failing (php-facts-proven-purity's README, "The facts file"). A
package's facts are refused, and each call into it fails with the reason, where
any file they rest on has changed since, or where the package has none: run
`purity-report` in the package first. The files of the packages that the
project needs where it runs are among those the task hashes before PHPStan
starts, since the facts rest on their declarations too, as are Composer's
`installed.json` and, of each package of ours, its facts file and each file it
lists; the verdict file lists those of the packages whose facts the run read,
in `packageFiles`, and the task keeps it only where each is as it was before
PHPStan started. Don't commit the facts file: it is made again from the code.

It fails only when PHPStan can't run, reports something, or finds a file
changed while it ran, which leaves no verdict that counts; never because a
function isn't proven. Its PHPStan result cache, `cache/phpstan-purity-report/`,
is apart from `analyze`'s, and the extension makes it follow the catalog and
the extension's own code.

The extension reads code-rulebook's operation-catalog for PHP, which says what
each of PHP's built-in functions does. The task reads it, unpinned, from a clone
of code-rulebook at
`~/projects/code-rulebook/rulebook/vocabulary/operation-catalogs/php.yaml`;
`PURITY_CATALOG=<path>` in the environment names another
(`PURITY_CATALOG=<path> devbox run -- task purity-report`).

The preset doesn't require php-facts-proven-purity until it is published, so a
project that runs the report requires `ianflanagan1/php-facts-proven-purity` at
`dev-main` in its own `require-dev`, with a path repository for
`$HOME/projects/php/facts/proven-purity` and for each one that its
`composer.json` lists and the project's doesn't. The task says so where it
isn't installed.

## Exemptions

A custom PHPStan rule that needs exemptions takes a list of them from a
parameter, in the one form php-rule-exemptions
(`~/projects/php/php-rule-exemptions`) gives every rule. `config/exemptions.neon`
holds every list, of three kinds:

- `ownTests` names a class or method, and holds only in the tests of the project
  that declares it.
- `approvedCode` names a method whose own code may do what the rule reports, such
  as the adapter that reads the clock. It holds only while the method's file has
  the hash that was approved.
- `approvedDeclarations` names a class or method that may be declared as the rule
  reports, such as a class that holds the connection it opens.

Each entry gives the reason. A project has no way to add one of its own: an
entry is a commit here. phpstan-no-clock-reads, phpstan-no-sleeping, the bans on
the other impure operations, phpstan-no-writable-properties,
phpstan-no-comparing-objects-by-identity-or-conversion, phpstan-no-weak-hashes, whose list is
empty, and phpstan-no-closure-captures-by-reference are the only rules the preset runs that take a list.
PHPStan's own rules and other packages' take none.

Every `approvedCode` entry but proven-purity's is for a method of one of the packages below, which the preset
doesn't require, since an entry only names it. A project that needs an operation
requires the package itself:

| Operation | Package | How a project uses it |
|---|---|---|
| The time of day | php-clock | Its orchestrators hold the `Clock` port; `SystemClock` implements it |
| Random bytes | php-randomness, and php-uuid for IDs made from them | Its orchestrators hold the `Randomness` port; `SystemRandomness` implements it |
| Reading, writing and deleting files, and listing and creating directories | php-files | An adapter of its own, behind its own port, holds `LocalFiles`, `FileWriter`, `FileDeleter`, `DirectoryLister` or `DirectoryCreator` |
| Postgres | php-database | The same, with `PostgresDatabase` |
| Redis | php-redis | The same, with `RedisDatabase` |
| Sending an HTTP request | php-http-client | The same, with `HttpClient` |
| Running a program | php-processes | The same, with `ProcessRunner` |
| Standard input, output and error | php-console | An adapter or the entrypoint holds `StandardInput` or `Console` |
| A log | php-log | Its orchestrators and its catch-all hold the `Log` port; `ConsoleLog` implements it, through php-console |
| Environment variables | php-environment | Its entrypoint calls `Environment` |
| Web requests and responses | php-http-server | `public/index.php` calls `WebExchange`, and passes the request to the driving adapter |
| Sessions | php-sessions | Its orchestrators hold the `Sessions` port; `RedisSessions` implements it, through php-redis |

Each is in `~/projects/php/`. The entries that aren't plain from that table:

- `noClockReads.approvedCode` has `IanFlanagan\PhpProcesses\ProcessRunner::finish()`,
  which times a program out with `hrtime()`, since that never goes back, as the
  time of day can.
- `noFileAccess.approvedCode` has `IanFlanagan\PhpConsole\Console::write()`, which
  opens `php://stdout` and `php://stderr`, since the constants for them don't
  exist under PHP-FPM, and `IanFlanagan\PhpConsole\StandardInput::parts()`,
  which opens `php://stdin`.
- `noSleeping.approvedCode` has `IanFlanagan\PhpProcesses\ProcessPipes::exchange()`,
  which sleeps for a millisecond at a time once a program has closed its pipes,
  since PHP has no wait for a process with a timeout.

`config/mutation-exemptions.json` holds one more list: the directories whose code
`test:mutation` counts only where a test runs it, by project, each with its reason.
It has php-facts-proven-purity's `src/Adapters/Driving/PhpStan`, which runs inside a
PHPStan that the tests start, where coverage can't see it.

## Tools

### In use

| Tool | How |
|---|---|
| PHPStan | `analyze`, at level 10, with checked exceptions, the [custom rules](#custom-phpstan-rules), `checkMissingOverrideMethodAttribute`, `reportMaybesInMethodSignatures` (an override whose PHPDoc `@param` takes less, or whose `@return` gives more, than the method it overrides), `reportUnsafeArrayStringKeyCasting: prevent` (an array typed `array<string, …>` whose keys can be text such as `"7"`, which PHP turns into an integer), `checkUninitializedProperties` (a property that can be read before it has a value; a test's `setUp()` counts as a constructor), and PHPStan's other checks that are off at level 10, which `config/phpstan.neon` lists, but for `reportAlwaysTrueInLastCondition`, which reports the last arm of an exhaustive `match` |
| phpstan-deprecation-rules | `analyze`: a use of what its author, PHP or a package marks deprecated |
| shipmonk/dead-code-detector | `analyze`, in an application alone (the type `project` in `composer.json`), with `config/phpstan-applications.neon`: a method, constant or enum case that nothing uses. A library's users call what nothing of its own does |
| PHP-CS-Fixer | `fix`, and as `check` in `fix:check`, with `config/php-cs-fixer.php`: PSR-12 and the rules it adds, among them the order of a class's members: by kind, then public, protected, private, and in each of those static first. Members of one group stay in the order they were written, so related ones can sit together. php-cs-fixer-put-call-arguments-all-on-one-line-or-each-on-its-own puts each call's arguments on one line or on a line each, whatever line breaks the author wrote, and leaves the names of arguments out of the width: its README gives the rules |
| Rector | `fix`, and with `--dry-run` in `fix:check`: the PHP-version set for the minor release `composer.json` asks for, make-arguments-all-named-or-all-positional-in-parameter-order (every argument of a call is named, or none is, whatever the author wrote: all when the call leaves out a parameter before the last it gives, or has two or more arguments and is multi-line or has a bare literal; phpstan-no-renamed-parameters-on-overriding-methods and phpstan-no-renamed-parameters-on-closures report the overrides and the closures that would break a named call), name-foreach-values-after-plural-variables-and-properties (`$classes as $c` becomes `$classes as $class`; phpstan-no-misnamed-foreach-values-over-plural-variables-and-properties reports each loop it leaves, so neither is enabled without the other), name-variables-holding-success-or-failure-as-results (`$url = SafeUrl::parse($text)` becomes `$result = …`, and each of several results in a function is named for its call; phpstan-no-success-or-failure-variables-not-named-as-results-or-others-that-are reports each it leaves, so neither is enabled without the other), replace-scalar-conversion-functions-with-casts (`intval($x)` becomes `(int) $x`, and likewise `floatval`, `doubleval`, `strval` and `boolval`; PHP-CS-Fixer's `modernize_types_casting` is off, since it breaks a call whose argument is named), make-non-abstract-classes-final (`final` on every named class that isn't abstract), add-override-attributes (`#[\Override]` on each method that overrides or implements another; PHPStan's `checkMissingOverrideMethodAttribute` stays on to catch what it misses), remove-no-discard-attributes (removes `#[\NoDiscard]`, since phpstan-no-dropped-return-values reports each dropped value without it, so it is never enabled without that rule), and, so PHPStan can follow each call, `ArrayToFirstClassCallableRector` (`[$this, 'method']` becomes `$this->method(...)`; the set already brings it) and `CallUserFuncToMethodCallRector` (`call_user_func([$object, 'method'], $x)` becomes `$object->method($x)`), without the set's `FunctionFirstClassCallableRector`; and `PrivatizeFinalClassConstantRector`, `PrivatizeFinalClassMethodRector` and `PrivatizeFinalClassPropertyRector`, which make a final class's protected members private unless a parent or trait declares them. Each further set or rule is a decision of its own, since it rewrites every project at once |
| PHPUnit | `test:unit` and `test:all`, failing on every issue it reports (`failOnAllIssues`), and strict about output and global state. A test that runs for 30 seconds is aborted and fails the run, and the task says how to fix it; `config/phpunit.xml` names the hangs the limit can't stop |
| Infection | `test:mutation`, with pcov, at 100% MSI, counting the mutants of code no test runs, and 100% Covered Code MSI |
| `composer validate`, `composer audit` | `lint` and `analyze` |
| coupled | `lint`; pinned in `plugin.json` |
| guardrail-integrity | `lint`, with `config/guardrail-integrity.toml`, and to list the project's PHP files; pinned in `plugin.json` |

### Custom PHPStan rules

Each is a package of its own, under `~/projects/php/phpstan-rules/`, whose README says exactly what it reports.

| Package | Reports | Set by the preset |
|---|---|---|
| phpstan-no-phpdoc-tags-that-phpstan-does-not-verify | Every PHPDoc tag PHPStan takes as true without checking it, `@throws` and conditional types among them | |
| phpstan-no-misnamed-foreach-values-over-plural-variables-and-properties | A `foreach` value the Rector rule above couldn't safely rename | |
| phpstan-no-success-or-failure-variables-not-named-as-results-or-others-that-are | A variable that holds a `Success` or a `Failure` and that the Rector rule above couldn't safely rename, and one named a result that holds anything else | |
| phpstan-no-match-defaults-or-switches-on-closed-families | A default arm in a `match` on an enum, a sealed type or a union of final classes, and a `switch` on one | |
| phpstan-no-parameter-defaults-except-inherited | A parameter with a default value, in an interface too, unless the method it overrides or implements has it | |
| phpstan-no-calls-relying-on-unsafe-or-unclear-standard-library-defaults | A call of a standard-library function that leaves out an argument whose default is unsafe (it hides a failure, loses a value or compares loosely, as `json_encode()`'s `flags` and `sort()`'s `flags` do) or unclear (it decides the form of the result, as `json_decode()`'s `associative` and `array_slice()`'s `preserve_keys` do). A call may pass the default's own value, and a call of `array_slice()` or `array_reverse()` that is itself spread may leave out `preserve_keys`, since the spread renumbers integer keys anyway | |
| phpstan-no-renamed-parameters-on-overriding-methods | A parameter named differently from the same one of the method it overrides or implements, since a call through that type that names it fails | |
| phpstan-no-descriptions-or-repeated-tags-on-overriding-methods | PHPDoc on a method that overrides or implements another: a `@param`, `@return` or `{@inheritDoc}` that says only what PHPStan inherits, and a description, which belongs on the method it implements | |
| phpstan-no-renamed-parameters-on-closures | A closure whose parameters are named differently from those of the closure type it is given to, or that has fewer, where the type names them, since a call through that type that names one fails | `ownNamespaces`: `IanFlanagan`, so a closure passed to one of our packages is held to the rule too |
| phpstan-no-extends-except-php-exceptions-and-listed-parents | A class that extends another, unless the parent is one of PHP's own exceptions or is listed | `allowedParents`: `PHPUnit\Framework\TestCase` and `PHPStan\Testing\RuleTestCase`, which the tests of a library's own PHPStan rules extend |
| phpstan-no-dependency-cycles-between-classes | Classes that depend on each other in a cycle, a sealed type and its variants counted as one | |
| phpstan-no-static-state-outside-listed-paths | A static property or static variable | `paths`: `tests/*` |
| phpstan-no-static-methods-taking-their-own-class | A static method that takes a value of its own class, which should be an instance method: `$bag->count($member)`, not `ImmutableBag::count($bag, $member)` | |
| phpstan-no-getters | A method that only returns a property, unless an interface or a parent declares it | |
| phpstan-no-implicitly-called-methods | Code that PHP runs with no call that names it: a magic method other than the constructor, a property hook with a body, and a class that takes on `ArrayAccess`, `Countable`, `Iterator`, `IteratorAggregate`, `JsonSerializable` or `Serializable`. A magic method or interface that a package's interface or class has is allowed | |
| phpstan-no-dropped-return-values | A call that drops the value it returns: as a statement, by a `(void)` cast, or in a variable the function never reads. It covers the project's functions and, by the settings, those of every `IanFlanagan` package, and any function's value that is or holds a `Success` or a `Failure` | `ownNamespaces`: `IanFlanagan`; `resultTypes`: php-result-type's `Success` and `Failure` |
| phpstan-no-loose-comparisons | `==` and `!=`, and a `case` of a `switch` that could match a different value, since PHP converts both sides first: it finds `'1e1'` equal to `'10'` |  |
| phpstan-no-conditions-on-non-boolean-values | A condition, or an operand of `!`, `&&` or `\|\|`, that may not be a boolean; `empty()`; and `array_filter()` without a callback. `'0'` counts as false in each |  |
| phpstan-no-loose-ordering-comparisons | `<`, `<=`, `>`, `>=` or `<=>` between two values that aren't both numbers, both dates, or both strings of which one is never numeric (PHP compares two numeric strings as numbers) |  |
| phpstan-no-null-operands | What may be null in arithmetic, beside `.`, or inside `"…"`, where PHP takes it as `0` or `''` |  |
| phpstan-no-useless-casts | A cast to the type the value already has |  |
| phpstan-no-variables-that-change-type | A variable given a value of a type that has nothing in common with that of the one it holds. Null, and another class with a parent or interface in common, are allowed |  |
| phpstan-no-variable-variables | A variable or property reached by a name an expression gives, as in `$$name` and `$object->$name` |  |
| phpstan-no-appending-to-undeclared-arrays | `$list[] = …` where `$list` may have no value yet, of which PHP makes an array |  |
| phpstan-no-loops-that-overwrite-variables | A `foreach` or `for` that sets a variable which already has a value |  |
| phpstan-no-unused-closure-parameters | A parameter at the end of a closure's list that its body never reads, unless the closure type it is given to names it |  |
| phpstan-no-exceptions-rethrown-without-their-cause | An exception made and thrown in a `catch` without the one caught, though it has a parameter that takes it |  |
| phpstan-no-weak-hashes | `md5()`, `sha1()`, `crc32()`, `crypt()`, and `hash()` and its relatives unless every algorithm the call can be given is SHA-2 or SHA-3 of 256 bits or more | `approvedCode`: none |
| phpstan-no-assert-calls | A call of `assert()`, whose condition PHPStan takes as true without checking it, and which a production build can skip | |
| phpstan-no-callable-type | `callable` in a native type or in PHPDoc, which accepts a function's name held in a string. `Closure` is allowed | |
| phpstan-no-calls-through-a-name-held-in-a-variable | A call whose function, method or class is named by a string, an array, a `callable` or an invokable object, which PHPStan can't follow to a declaration | |
| phpstan-only-promoted-parameters-in-constructors | A constructor with a body, or with a parameter it doesn't promote. A class that extends another may call `parent::__construct()`, with arguments that take no work | |
| phpstan-verified-built-in-result-types | A call of one of PHP's functions whose result type was verified at another PHP release than the code is read as. It also gives calls of the verified functions their types in place of PHPStan's own, for every rule: `array_sum()` of ints can be a float | |
| phpstan-no-value-classes-that-can-be-built-unchecked-or-changed | A class marked as a value that isn't `final readonly`, has no private constructor or no factory method, calls its constructor in two places, or has a property that is hidden, nullable or holds an object that is no value | `marker`: `IanFlanagan\PhpResultType\Value` |
| phpstan-no-reassigning-modifying-or-passing-parameters-by-reference | A parameter that its function reassigns, takes by reference, passes by reference or, where it is an object, changes | |
| phpstan-no-false-in-union-return-types | A return type that is a union with `false`, such as `Order\|false` | |
| phpstan-no-array-casts-of-objects | An `(array)` cast of what is or may be an object, whose private properties it gives out. A cast of a `mixed` isn't reported | |
| phpstan-no-empty-branches | An `if`, `elseif`, `else` or `catch` whose body is empty or only a comment | |
| phpstan-no-concrete-type-tests-on-open-interfaces | A test of which class a value is (`instanceof`, `$x::class`, `is_a()`) where its type is an open interface the project declares | |
| phpstan-no-sealed-variants-in-other-namespaces | A variant that a `@phpstan-sealed` tag lists and that is in another namespace | |
| phpstan-no-includes-or-requires-except-composers-autoloader | Every `include` and `require`, a test's among them, but one of the project's own `vendor/autoload.php` by a path written out in the source. An included file can have any name, and the checks take only `.php` files and scripts | |
| phpstan-no-traits | A trait, and each use of one | |
| phpstan-no-boolean-parameters-or-properties | A boolean parameter or property, for which an enum names each choice. A set, `array<K, true>`, is allowed | |
| phpstan-no-tuples | A parameter, return type or property that is a tuple, such as `array{int, int}`, whose values only their position tells apart | |
| phpstan-no-functions-over-a-cognitive-complexity-limit | A function with a cognitive complexity over the limit, which counts branches and loops, and nested ones more | `limit`: 10; `excludePaths`: `tests/*` |
| phpstan-no-clock-reads | Code that reads the clock or the default time zone, such as `time()` or `new DateTimeImmutable`, even of a fixed date. `gmdate()` is allowed with a timestamp that can't be null | `approvedCode`: php-clock's `SystemClock::now()` and php-processes' `ProcessRunner::finish()`, in `config/exemptions.neon`; `excludePaths`: `tests/*` |
| phpstan-no-file-access | Code that reads, writes or looks at a file or directory, such as `file_get_contents()` or `new SplFileObject` | `approvedCode`: php-files' `LocalFiles::read()` and the methods of its other four adapters, php-console's `Console::write()` and `StandardInput::parts()`, and php-http-server's `WebExchange::receive()`, in `config/exemptions.neon`; `excludePaths`: `tests/*` |
| phpstan-no-database-access | Code that uses PDO or another of PHP's database extensions, Redis and Memcached among them | `approvedCode`: the five methods of php-database's `PostgresDatabase` that use PDO and php-redis' `RedisDatabase::run()`, in `config/exemptions.neon`; `excludePaths`: `tests/*` |
| phpstan-no-network-access | Code that uses the network, such as `curl_exec()`, a socket, a DNS lookup or `mail()` | `approvedCode`: php-http-client's `HttpClient::send()`, in `config/exemptions.neon`; `excludePaths`: `tests/*` |
| phpstan-no-process-control | Code that starts, changes or ends a process, such as `exec()`, backticks or `exit` | `approvedCode`: php-processes' `ProcessRunner::run()` and `finish()`, in `config/exemptions.neon`; `excludePaths`: `tests/*`; `exitPaths`, where `exit` alone is allowed: `bin/*` and `public/*` |
| phpstan-no-access-to-environment-settings-machine-or-process-information | Code that reads or changes the environment or PHP's settings, such as `getenv()`, `$_SERVER` or `ini_set()`, or reads a fact about the machine, such as `PHP_OS_FAMILY` | `approvedCode`: php-environment's `Environment::variable()` and php-http-server's `WebExchange::receive()`, in `config/exemptions.neon`; `excludePaths`: `tests/*` |
| phpstan-no-randomness | Code that makes a random value, such as `random_bytes()`, `shuffle()` or `uniqid()`. `password_hash()` is allowed, since it can't be given its random part | `approvedCode`: php-randomness's `SystemRandomness::bytes()`, in `config/exemptions.neon`; `excludePaths`: `tests/*` |
| phpstan-no-console-output-buffer-or-log-access | Code that writes to the output or a log, such as `echo` or `error_log()`, or reads the terminal | `approvedCode`: php-http-server's `WebExchange::send()`, in `config/exemptions.neon`; `excludePaths`: `tests/*` |
| phpstan-no-web-request-access | Code that reads the web request or changes its response, such as `$_POST`, `header()` or `setcookie()`, or uses PHP's sessions, `public/index.php` included | `approvedCode`: php-http-server's `WebExchange::send()`, in `config/exemptions.neon`; `excludePaths`: `tests/*` |
| phpstan-no-sleeping | `sleep()` and the like, a test's among them | `approvedCode`: php-processes' `ProcessPipes::exchange()`, in `config/exemptions.neon` |
| phpstan-no-eval-or-call-user-func | `eval()`, `call_user_func()` and `call_user_func_array()` | |
| phpstan-no-private-member-access-through-bound-closures-or-reflection | A closure bound to a class, and a property or method reached through reflection | |
| phpstan-no-building-objects-by-unserializing-database-fetches-or-reflection | A call that builds an object without its factory method: a database driver's, `unserialize()` that may build one, `newInstanceWithoutConstructor()`, and the four calls that make a lazy object | |
| phpstan-no-mocking-libraries | A double built by PHPUnit, and any use of Mockery or Prophecy | |
| phpstan-no-dependency-injection-containers | Any use of a container's package | |
| phpstan-no-globals-outside-listed-paths | `global` and `$GLOBALS` | `paths`: `tests/*` |
| phpstan-no-writable-properties | An instance property that isn't `readonly`, unless it has hooks or an ancestor declares it | `approvedDeclarations`, in `config/exemptions.neon`: four fakes (`FakeClock`, `FakeLog`, `FakeRandomness`, `FakeSessions`), php-processes' `ProcessPipes`, php-redis' `RedisDatabase` and proven-purity's `CensusVisitor`; `excludePaths`: `tests/*` |
| phpstan-no-regex-end-anchors-that-allow-a-newline | `$` or `\Z` in a regex given to a `preg_` function, which match before a final newline too; `\z` doesn't | |
| phpstan-no-comparing-objects-by-identity-or-conversion | Two objects compared by `===` or `==`, a `match`, a `switch` or an array search, and an object used as a key of an `SplObjectStorage` or `WeakMap` or given to `spl_object_id()`. Enum cases are allowed, and so is `===` between two functions | `approvedCode`: proven-purity's `SyntaxMarks::markWrittenAgain()`, in `config/exemptions.neon` |
| phpstan-no-closure-captures-by-reference | A closure's `use (&$x)` | `approvedCode`: php-http-client's `HttpClient::send()` and php-redis' `RedisDatabase::run()`, in `config/exemptions.neon` |
| phpstan-no-references-in-arrays | Code that leaves a reference in an array, such as `[&$x]`, `$xs[0] = &$x` or a `foreach` by reference, and an element passed by reference | |
| phpstan-no-error-handlers-that-hold-arrays-or-objects | A handler given to `set_error_handler()` that holds an array or an object, or that isn't written in the call | |
| phpstan-no-declarations-that-depend-on-what-has-run | A function or class declared inside other code, and a call that declares one or a constant, such as `define()` or `class_alias()` | |
| phpstan-require-64-bit-php | A `composer.json` that doesn't require `php-64bit` | |
| phpstan-no-array-walk-or-iterator-apply | `array_walk()`, `array_walk_recursive()` and `iterator_apply()` | |
| phpstan-no-php-functions-that-compute-from-arrays | A PHP function that computes from an array, only in a project with php-value-collections: see [Array functions](#array-functions) | |
| phpstan-no-loops-that-php-value-collections-replaces | A `foreach` over an array that only does what a method of php-value-collections does, such as `map()`, `some()` or `fold()`, only in a project with that package | |

### Rules left out

A rule considered for the preset and left out, so that it isn't weighed again from the start. Bring one back when its reason no longer holds.

| Rule | Why |
|---|---|
| phpstan-no-inferable-var-tag-names | The preset already covers what it reports (decided 2026-12-31): phpstan-no-phpdoc-tags-that-phpstan-does-not-verify bans `@var` on a statement, and PHP-CS-Fixer's `phpdoc_var_without_name` takes the name off a property's or a constant's. Only a promoted parameter's `@var` is left, which none of the 23 projects checked used |
| `reportAlwaysTrueInLastCondition`, a setting of PHPStan's | It reports the last arm of an exhaustive `match (true)`, which the preset asks for on a sealed type |

### Array functions

In a project whose `composer.json` requires `ianflanagan1/php-value-collections`, no code calls a PHP function that computes a value from an array: a collection's own operation does it. phpstan-no-php-functions-that-compute-from-arrays reports each call and says what to write instead. The ban holds in tests and adapters too, which make a list of an array that PHP's or a package's code gives them (`ImmutableList::fromArray($rows)->map(...)`).

| | Functions |
|---|---|
| Banned | Every `array_*` function but those allowed below and `array_walk`, which phpstan-no-array-walk-or-iterator-apply bans in every project; `count`, `sizeof`, `iterator_count`, `in_array`, `implode`, `join`, `range`, `key_exists`, `preg_grep`, `shuffle`, `compact` and `extract`; the functions that sort an array or move its internal pointer; and `max` and `min` of one array |
| Allowed | `array_values`, `array_keys` and `iterator_to_array`, which give the list `fromArray()` takes; `array_is_list` and `array_key_exists`, which parse an array from outside; and functions that split a string into an array, such as `explode` |

A project that doesn't require the package has nothing to call instead, so the ban leaves it alone. That covers the packages the collections are built from, and php-value-collections itself, with no list of exemptions.

### Known gaps

| Gap | Why |
|---|---|
| Nothing checks which role's code references which | deptrac did, with layers that told each role from a directory named for it, such as `src/Core/`. Code is named for its subject now, so the preset stopped running deptrac on 2026-12-27. A check that tells roles from the code is to replace it |
| A package from elsewhere that does the operation isn't reported | The rules report PHP's own functions and classes, so Symfony's `Yaml::parseFile()` and Guzzle pass. Each rule's README lists what it can't find |
| `check.yml` starts no Postgres or Redis server | The integration tests of php-database, php-redis and php-sessions need one, so their `check` can't pass in CI until their workflows start it |
| Core code that is passed an adapter can call it | The rules report the operation itself, not a call of code that does it |
| Nothing stops code in a project with php-value-collections from holding an array | Adapters and entrypoints may hold arrays, so a rule on array types waits on a check that tells roles from the code |
| Some loops that a collection's method could replace aren't reported | phpstan-no-loops-that-php-value-collections-replaces reports a loop only where the method gives the same result; its README lists what it doesn't find |
| Nothing reports a long function or script in an adapter or entrypoint | Their limit differs from other code's, so it waits on a check that tells roles from the code |
| Nothing reports a conversion between two of a project's types declared on one of them | A conversion (`Celsius::toFahrenheit()`) has the same signature as a view that gives another type (`Order::total()`) and as a factory method (`ImmutableSet::fromList()`), so no check could tell them apart. What a conversion on each type leads to, the two depending on each other, phpstan-no-dependency-cycles-between-classes reports |
| String callables aren't rewritten | Rector's two rules for them can name a different function or class than the string did: a string callable names one from the global namespace, and the same name in code is read from the file's namespace. `FunctionFirstClassCallableRector`, which the PHP-version set brings and `config/rector.php` skips, turns `'Helper::shout'` in a namespaced file into `Helper::shout(...)`, which names the namespace's `Helper`. `CallUserFuncArrayToVariadicRector`, which isn't enabled, turns `call_user_func_array('strlen', $args)` into `strlen(...$args)`, which calls the namespace's `strlen` where one is declared, and `'Helper::shout'` likewise. With Rector 2.9.4 |
| A project's own code that uses Rector's classes, such as a Rector rule, can crash PHPStan ("Cannot redeclare interface Rector\RuleDoc\Contract\DocumentedRuleInterface") | Rector's bootstrap autoloader loads Rector's own autoloader, which declares that interface, then includes its file again when that interface is the first class asked for. With Rector 2.9.7 and PHPStan 2.4.1. Loading `vendor/rector/rector/vendor/autoload.php` through PHPStan's `bootstrapFiles` stops it, as `phpstan-own-config.neon` does for this preset's own `config/rector.php`. `config/phpstan.neon` doesn't, because that autoloader puts Rector's own `nikic/php-parser` before the project's |

## Local development

The preset isn't published yet, so a project names its clone through
`$HOME`, which Composer expands, in a Composer path repository, which links `vendor/ianflanagan1/php-preset-ianf-strict-2`
to this clone: a change here reaches every project at once, as a change to
the Go preset does through the shared workspace. Once it's on GitHub with a
tag, each project names it by tag instead. Until then `composer.lock` records
the expanded path, and CI can't install it.

## Developing

Run `devbox run -- task setup` once after cloning: it turns on the git
pre-commit hook in `.githooks/` and installs the tools into `vendor/`. Before
each commit the hook runs `task pre-commit`, which gives this repository the
checks it gives every project, and adds the fixers' changes to the commit.
Stage everything first (`git add -A`): the hook refuses a commit that leaves
changes unstaged or files untracked. `devbox run -- task check` is CI's
version. `devbox run -- task --list` lists the rest.

After a change that projects see, `devbox run -- task projects:check` runs `check`
in every project under `~/projects/php/` whose `composer.json` requires the preset.
When the change is to what the preset requires, run `devbox run -- task
projects:update` first. It updates each project in a pool worktree of its worktree
pool, and lands the commit once the project's checks pass. A project that fails is
left in its pool worktree, which the output names, with its main worktree as it was.

To run parallel Claude Code sessions, each in its own worktree, start each with
`task pool:start` from the repository root. That needs the pool-worktrees
repository cloned at `~/projects/go/pool-worktrees`; the other tasks work
without it.

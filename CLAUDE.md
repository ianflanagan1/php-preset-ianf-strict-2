# php-preset-ianf-strict-2

See README.md.

## Checks

Every linter, analyzer and unit test runs from the git pre-commit hook,
`.githooks/pre-commit`, which `task setup` turns on. It runs `task
pre-commit`, the fast local gate, which adds what the fixers changed to the
commit. That task refuses to run while the working tree has unstaged changes
or untracked files, so commit with `git add -A && git commit -m "…"`, and
stage everything before running it by hand. No Claude
Code hook checks this project.

Run each as `devbox run -- task <name>`:

| Task | Runs |
|---|---|
| `fix` | Every fixer, fixes applied: `composer install`, Rector and Pint. Fails only when a tool errors, never on a finding it can't fix |
| `fix:check` | The same without fixing: Rector `--dry-run` and Pint `--test`; fails if either would change a file |
| `lint` | The project's own guardrails: `composer validate`, the pinned PHP, php-ianf-strict-baseline's `verify`, no comment that turns a check off, no tool settings of the project's own, and `coupled` |
| `analyze` | PHPStan (level 10, with the baseline's rules) and `composer audit` |
| `test:unit` | PHPUnit, every test not in the `integration` group |
| `test:all` (alias `test`) | PHPUnit, every test |
| `test:mutation` | Infection at 100% MSI and 100% covered MSI |
| `pre-commit` | Refuses unless everything is staged, then `fix`, `lint`, `analyze`, `test:unit`, in that order, then `git add -A`; the hook and `task agent:land` run it |
| `check` | `fix:check`, `lint`, `analyze`, `test:all`, `test:mutation`; for CI, and changes nothing |

Each task in `Taskfile.yml` runs the one of the same name in
`Taskfile.project.yml`, so this repository gets the checks it gives every
project.

## Tools and layout

- This repository is a preset: it pins tools and holds their settings and the shared tasks. It holds no check of its own and no code a project calls. A PHPStan rule belongs in php-ianf-strict-baseline, a Rector rule in a repository of its own, which the preset then pins.
- The files projects use are `Taskfile.project.yml`, `plugin.json` and `config/`. `Taskfile.yml` and `devbox.json` are this repository's. A tool's pin is in `composer.json`'s `require`; PHP, Composer, pcov, go-task and coupled are in `plugin.json`.
- `config/exemptions.neon` holds every exemption the preset gives a PHPStan rule. Never add or widen one without the user's agreement, and never to get a project's check to pass.
- Projects name this checkout through `$HOME` in a Composer path repository until it is published, so a change to a project-facing file takes effect in every project at once: run `devbox run -- task check` after one in each project under `~/projects/php/` on the preset: php-result-object, php-test-only, php-value-equality, php-value-collections and php-email-address.
- When a tool or rule is left out, or a check can't reach something, record why in the file that leaves it out and in README.md.

Parallel agent sessions each work in a slot of the agent worktree pool
(`task agent:start`; see `~/projects/go/agent-worktrees/README.md`), configured by
`.config/agent-worktrees.toml`. A slot is at `~/agent-worktrees/php/presets/php-preset-ianf-strict-2/slot-NN`,
so a path to anything outside the repository must not be relative. Each slot
installs its own `vendor/` from `composer.lock`. Projects use the main
checkout's copy, so a change made in a slot reaches them only when it lands.

@~/projects/go/agent-worktrees/AGENT.md

## Depends on a repository being phased out

php-ianf-strict-baseline is being phased out, and this preset is what replaces it, but the preset still requires the baseline, from GitHub, for its PHPStan and Pint rules and `verify`, and every project on the preset runs `php-ianf-strict-baseline verify` in `lint` and lists the baseline's GitHub repository in its `composer.json`. Before the baseline goes, move those into this preset or a package of their own, then drop the requirement here and the repository entry and `verify` call from each project and from php-ianf-strict-template.

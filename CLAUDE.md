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
| `fix` | Every fixer, fixes applied: `composer install`, then Rector and PHP-CS-Fixer, twice. Fails only when a tool errors, never on a finding it can't fix |
| `fix:check` | The same without fixing: Rector `--dry-run` and PHP-CS-Fixer's `check`; fails if either would change a file |
| `lint` | The project's own guardrails: `composer validate`; `guardrail-integrity` (the pinned PHP, no autoloading but `psr-4`, `/cache/` in `.gitignore`, no comment that turns a check off, no tool settings of the project's own and, outside CI, that git runs `.githooks/pre-commit`); and `coupled` |
| `analyze` | PHPStan (level 10) and `composer audit`, then `analyze:own-config` |
| `analyze:own-config` | PHPStan over this preset's own `config/`, with `phpstan-own-config.neon`; `pre-commit` and `check` run it too |
| `test:unit` | PHPUnit, every test not in the `integration` group |
| `test:all` (alias `test`) | PHPUnit, every test |
| `test:mutation` | Infection at 100% MSI and 100% covered MSI |
| `pre-commit` | Refuses unless everything is staged, then `fix`, `lint`, `analyze`, `test:unit`, in that order, then `git add -A`; the hook and `task agent:land` run it |
| `check` | `fix:check`, `lint`, `analyze`, `test:all`, `test:mutation`; for CI, and changes nothing |
| `projects:check` | `check` in every project under `~/projects/php/` whose `composer.json` requires the preset, three at a time; fails if any fails |
| `projects:update` | `composer update` of the preset in each of the same projects, in a slot of the project's pool. Commits it, with `MESSAGE=<message>` or "Update the preset", lands it on the branch the project's checkout is on and runs `composer install` there. Fails if any project does, and leaves its work in the slot it names, for `task agent:resume` |

Each task in `Taskfile.yml` but `analyze:own-config` and the `projects:` ones runs the
one of the same name in `Taskfile.project.yml`, so this repository gets the checks it gives every
project.

## Tools and layout

- This repository is a preset: it pins tools and holds their settings and the shared tasks. It holds no check of its own and no code a project calls. A PHPStan, Rector or PHP-CS-Fixer rule belongs in a repository of its own, which the preset then pins.
- What `lint` requires of a project's setup is data in `config/guardrail-integrity.toml`, not shell in the task. A kind of check its format lacks is added, with tests, to guardrail-integrity (`~/projects/go/guardrail-integrity`), then released and pinned here.
- The files projects use are `Taskfile.project.yml`, `plugin.json` and `config/`. `Taskfile.yml` and `devbox.json` are this repository's. A tool's pin is in `composer.json`'s `require`; PHP, Composer, pcov, go-task, coupled and guardrail-integrity are in `plugin.json`.
- `config/exemptions.neon` holds every exemption the preset gives a PHPStan rule. Never add or widen one without the user's agreement, and never to get a project's check to pass.
- Projects name this checkout through `$HOME` in a Composer path repository until it is published, so a change to a project-facing file takes effect in every project at once: after one, run `devbox run -- task projects:check`, and first `devbox run -- task projects:update` if it changed what the preset requires. Both find the projects by their `composer.json`, and use the preset's main checkout, so land a slot's change before running them. `projects:check` checks each project's main checkout.
- When a tool or rule is left out, or a check can't reach something, record why in the file that leaves it out and in README.md.

Parallel agent sessions each work in a slot of the agent worktree pool
(`task agent:start`; see `~/projects/go/agent-worktrees/README.md`), configured by
`.config/agent-worktrees.toml`. A slot is at `~/agent-worktrees/php/presets/php-preset-ianf-strict-2/slot-NN`,
so a path to anything outside the repository must not be relative. Each slot
installs its own `vendor/` from `composer.lock`. Projects use the main
checkout's copy, so a change made in a slot reaches them only when it lands.

@~/projects/go/agent-worktrees/AGENT.md

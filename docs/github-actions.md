# GitHub Actions

Automation for asset builds and npm dependency maintenance on the `develop` branch.

## Operating model

Pumpkin’s GitHub **default branch** is `master`. Active theme development and integration happen on **`develop`**. The two workflows behave differently with respect to where their YAML must live.

| Workflow | What it does | When it runs after merge to `develop` |
| --- | --- | --- |
| **assets-build** | `npm ci` + webpack dev/prod builds | **Works** on pull requests targeting `develop` and on pushes to `develop` (path filters apply). No need for the workflow file on `master`. |
| **npm-dependencies** | Bi-weekly / manual npm bumps, PR to `develop` | **Does not run** on schedule or from **Run workflow** until `npm-dependencies.yml` also exists on the **default branch** (`master` today). The job definition can stay the same (it still checks out `develop` and opens PRs to `develop`). |

GitHub registers `schedule` and lists `workflow_dispatch` workflows from the **default branch** only. Merging this automation only into `develop` leaves npm dependency updates inactive until you complete one of the steps below.

### Enabling npm dependency automation

Choose one approach (do not change release policy unless you intend to):

1. **Promote workflows with your usual release** (recommended for `master` as default): When you merge `develop` → `master` (release or sync), include `.github/workflows/` on `master`. Schedules and manual runs then use those files; jobs continue to check out `develop` and target PRs at `develop`.
2. **Change the default branch to `develop`** (repository **Settings → General → Default branch**): After workflows exist on `develop`, schedule and **Run workflow** work without copying YAML to `master`. Only do this if that matches how you want the repo presented on GitHub.

Until npm-dependencies is on the default branch, asset builds on `develop` still work; scheduled and manual npm updates do not.

---

## Assets build (`assets-build.yml`)

Runs on pull requests targeting `develop` and on pushes to `develop` when asset-related files change (`package.json`, `package-lock.json`, `src/**`, `templates/**`, `.nvmrc`).

Steps:

1. Node.js version from `.nvmrc`
2. `npm ci`
3. `npm run build` (development webpack mode)
4. `npm run build:prod` (production webpack mode)

`npm run lint` is not part of this workflow; run it locally when changing styles or scripts.

## npm dependencies (`npm-dependencies.yml`)

Updates npm packages on a schedule (1st and 15th of each month, 08:00 UTC) and on demand. See **Operating model** above before relying on cron or the Actions UI.

### Manual run (after workflow is on the default branch)

1. Open the repository on GitHub → **Actions**
2. Select **npm dependencies**
3. Click **Run workflow** (branch selector uses the default branch copy of the workflow)

The job updates `package.json` with `npm-check-updates` (**minor and patch only**, no automatic major bumps), refreshes `package-lock.json`, runs both webpack builds, and opens a PR to `develop` named `chore/npm-dependencies-YYYY-MM-DD` when there are changes. If builds fail, no PR is created.

Dependabot is not enabled for npm in this repository; dependency PRs come from this workflow only.
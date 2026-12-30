# GitHub Actions

Automation for asset builds and npm dependency maintenance on the `develop` branch.

## Assets build (`assets-build.yml`)

Runs on pull requests targeting `develop` and on pushes to `develop` when asset-related files change (`package.json`, `package-lock.json`, `src/**`, `templates/**`, `.nvmrc`).

Steps:

1. Node.js version from `.nvmrc`
2. `npm ci`
3. `npm run build` (development webpack mode)
4. `npm run build:prod` (production webpack mode)

`npm run lint` is not part of this workflow; run it locally when changing styles or scripts.

## npm dependencies (`npm-dependencies.yml`)

Updates npm packages on a schedule (1st and 15th of each month, 08:00 UTC) and on demand.

### Manual run

1. Open the repository on GitHub → **Actions**
2. Select **npm dependencies**
3. Click **Run workflow** (uses the `develop` branch)

The job updates `package.json` with `npm-check-updates` (**minor and patch only**, no automatic major bumps), refreshes `package-lock.json`, runs both webpack builds, and opens a PR to `develop` named `chore/npm-dependencies-YYYY-MM-DD` when there are changes. If builds fail, no PR is created.

Dependabot is not enabled for npm in this repository; dependency PRs come from this workflow only.
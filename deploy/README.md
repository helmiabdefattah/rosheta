# Automatic deployment

| Push to | Updates |
|---|---|
| `develop` | https://dev.mostashfaon.com |
| `main` | https://mostashfaon.com (live immediately, no approval step) |

`.github/workflows/deploy.yml` runs the tests, then logs in to the server as that
site's own user. The key can only run `/usr/local/bin/rosheta-deploy`, which backs up the
database, shows a maintenance page, updates code and packages, runs migrations and
checks the site. If a step fails, the previous code comes back and the GitHub run
fails. **The database is never restored automatically**, and migrations that already
ran stay applied, so write migrations the previous code can live with.

On the server, in the site user's home: `deploy.log` (full output) and
`deploy-backups/` (last 5 databases and any hand edits found on the server).
Do not edit code on the server: the next deploy replaces it.

**Roll back code:** revert the commit and push.

**Change `deploy.sh`:** deploys do not update the installed copy. As root:
`install -m 755 deploy.sh /usr/local/bin/rosheta-deploy`

**Demo database:** the free trial runs on the dev site but keeps its clinics in a separate
database with its own user (`DEMO_DB_*` in that site's `.env`). After migrations, the deploy
adds any new tables and columns to it.

**Tests** load `tests/schema.sql` (table structure and location lists, no patient data),
then run any newer migrations. The full migration history cannot build an empty database.

**Repository secrets:** `DEV_SSH_KEY`, `PROD_SSH_KEY`, `DEPLOY_HOST`, `DEPLOY_KNOWN_HOSTS`.

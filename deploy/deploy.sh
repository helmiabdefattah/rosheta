#!/usr/bin/env bash
# Deploys one commit to a site. See deploy/README.md.
#
# Root installs this at /usr/local/bin/rosheta-deploy. Each site user's deploy key
# is locked to it in authorized_keys, so the key can do nothing else.
# The commit arrives as the SSH command; a short-lived GitHub token as stdin.
set -Eeuo pipefail
trap '' HUP PIPE # finish or roll back even if GitHub drops the connection
umask 022

case "${1:-}" in
    dev)        dir=$HOME/htdocs/mostashfaon-dev  branch=develop url=https://dev.mostashfaon.com ;;
    production) dir=$HOME/htdocs/mostashfaon.com  branch=main    url=https://mostashfaon.com ;;
    *) echo "usage: rosheta-deploy dev|production" >&2; exit 2 ;;
esac

sha=${SSH_ORIGINAL_COMMAND:-}
[[ $sha =~ ^[0-9a-f]{40}$ ]] || { echo "Expected a full commit id" >&2; exit 2; }
IFS= read -r -t 30 token || true

backups=$HOME/deploy-backups
mkdir -p -m 700 "$backups"
log=$HOME/deploy.log
touch "$log"; chmod 600 "$log"

# GitHub's logs can be public and errors can contain patient data: only step names go there.
exec 3>&1 >>"$log" 2>&1
step() { local m="[$(date '+%F %T')] $*"; echo "$m"; echo "$m" >&3 || true; } # a dropped connection must not fail the deploy

exec 9>"$HOME/.deploy.lock"
flock -w 900 9 || { step "Another deploy is still running"; exit 1; }
trap 'step "FAILED before anything changed. Details: $log on the server"; exit 1' ERR

cd "$dir"
step "Deploying $sha to $1"

if [[ -n ${token:-} ]]; then
    auth=$(printf 'x-access-token:%s' "$token" | base64 -w0)
    export GIT_CONFIG_COUNT=1 GIT_CONFIG_KEY_0=http.https://github.com/.extraheader
    export GIT_CONFIG_VALUE_0="AUTHORIZATION: basic $auth"
fi
git fetch --no-tags https://github.com/helmiabdefattah/rosheta.git "+$branch:refs/remotes/origin/$branch"
unset token auth GIT_CONFIG_COUNT GIT_CONFIG_KEY_0 GIT_CONFIG_VALUE_0
git merge-base --is-ancestor "$sha" "origin/$branch" # only commits that are on the branch
old=$(git rev-parse HEAD)

step "Backing up the database"
stamp=$(date +%Y%m%d-%H%M%S)
my_cnf() {
    php -r 'require "vendor/autoload.php"; $e = Dotenv\Dotenv::parse(file_get_contents(".env"));
        $q = fn ($v) => "\"".addcslashes($v, "\\\"")."\"";
        echo "[client]\nhost=", $q($e["DB_HOST"]), "\nport=", $e["DB_PORT"] ?? 3306,
             "\nuser=", $q($e["DB_USERNAME"]), "\npassword=", $q($e["DB_PASSWORD"]), "\n";'
}
db=$(php -r 'require "vendor/autoload.php"; echo Dotenv\Dotenv::parse(file_get_contents(".env"))["DB_DATABASE"];')
(
    umask 077
    mysqldump --defaults-extra-file=<(my_cnf) --single-transaction --no-tablespaces --set-gtid-purged=OFF "$db" \
        | gzip > "$backups/$stamp.sql.gz"
    git diff HEAD > "$backups/$stamp.server-edits.patch" # hand edits the reset below would drop
)
ls -1t "$backups"/*.sql.gz | tail -n +6 | xargs -r rm --
ls -1t "$backups"/*.patch | tail -n +6 | xargs -r rm --

install_commit() {
    git reset --hard "$1"
    composer install --no-dev --no-interaction --no-progress --optimize-autoloader
    php artisan livewire:publish --assets
    php artisan view:clear
}
healthy() {
    sleep 3 # opcache rechecks files every 2 seconds
    curl -fsSL --max-time 30 --retry 3 --retry-delay 3 --retry-all-errors -o /dev/null "$url/up" \
        && curl -fsSL --max-time 30 --retry 3 --retry-delay 3 --retry-all-errors -o /dev/null "$url/"
}
rollback() {
    trap - ERR INT TERM
    set +e
    step "FAILED. Restoring the previous code ($old)"
    install_commit "$old"
    php artisan up
    if healthy; then step "Previous version is back online"; else step "THE SITE IS NOT HEALTHY, it needs attention now"; fi
    step "The database was not restored. Backup: $backups/$stamp.sql.gz. Details: $log"
    exit 1
}
trap rollback ERR INT TERM

step "Updating the code (maintenance page on)"
php artisan down --render=errors::503 --retry=15
install_commit "$sha"

step "Running migrations"
php artisan migrate --force
if [[ $(php artisan tinker --execute='echo config("demo.enabled") && config("demo.connection") !== "mysql" ? "yes" : "no";') == *yes* ]]; then
    step "Updating the demo database's structure"
    php artisan demo:sync-structure --apply || step "Demo structure NOT updated, the demo may fail. Details: $log"
fi
php artisan up

step "Checking the site"
healthy
step "Done: $url is running $sha"

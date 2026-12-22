#!/usr/bin/env bash
# Zero-downtime release on the production server (roadmap D19.4), run by CI over SSH as the deploy user:
#   release.sh deploy <commit> <build>   copy a release built by CI (a folder CI synced with rsync, or a .tar.gz),
#                                        prepare it, switch to it
#   release.sh rollback [<commit>]                switch back to a kept release (the previous one by default)
#
# Layout under /var/www/hutana (APP_ROOT):
#   releases/<commit>/   one folder per release (code, vendor without dev packages, built assets)
#   shared/.env          the production environment, written by hand once
#   shared/storage/      uploads, logs, cache: kept across releases
#   current -> releases/<commit>   what Nginx, Octane, Horizon and the scheduler run
#   releases/<commit>/.went-live   set when a release goes live; a rollback only goes back to these
#
# Migrations run before the switch and are not undone by a rollback: keep each migration compatible with the
# release before it.
set -euo pipefail
umask 002

APP_ROOT="${APP_ROOT:-/var/www/hutana}"
KEEP_RELEASES="${KEEP_RELEASES:-5}"
PHP_FPM_SERVICE="${PHP_FPM_SERVICE:-php8.5-fpm}"

RELEASES="${APP_ROOT}/releases"
SHARED="${APP_ROOT}/shared"
CURRENT="${APP_ROOT}/current"

# Runs detached from the SSH session that started it. On a 1 GB, single-core server a slow step can outlast the
# connection, and a dropped connection used to kill a migration halfway: MySQL cannot undo a CREATE TABLE, so the
# table stayed without its row in "migrations" and every later deploy failed on "Table already exists". The caller
# still sees the output and the exit status; if the connection drops, the release carries on, logged in release.log.
if [[ -z "${HUTANA_RELEASE_DETACHED:-}" ]]; then
    release_log="${SHARED}/storage/logs/release.log"
    : > "${release_log}"
    HUTANA_RELEASE_DETACHED=1 setsid "${BASH_SOURCE[0]}" "$@" >> "${release_log}" 2>&1 < /dev/null &
    release_pid=$!
    tail -n +1 --pid="${release_pid}" -f "${release_log}"
    wait "${release_pid}"
    exit $?
fi

# One release at a time: a retry must not migrate while an earlier, detached run is still going.
exec 9> "${APP_ROOT}/release.lock"
flock -n 9 || { echo "Another release.sh is still running: see ${SHARED}/storage/logs/release.log." >&2; exit 1; }

# Each line shows the seconds since the script started, so a slow command stands out in the CI log.
log() {
    printf '==> [%3ss] %s\n' "${SECONDS}" "$*"
}

artisan() {
    php "$1/artisan" "${@:2}" --no-interaction
}

# The release that went live most recently, other than the one live now: what a rollback goes back to. A release
# that failed before its switch never went live (it may lack migrations' code paths, caches or assets).
previous_live_release() {
    local live
    live="$(readlink -f "${CURRENT}" || true)"
    find "${RELEASES}" -mindepth 2 -maxdepth 2 -name .went-live -printf '%T@ %h\n' \
        | sort -rn \
        | cut -d' ' -f2- \
        | { grep -vxF "${live}" || true; } \
        | head -n 1
}

# Points "current" at a release in one rename, so no request ever sees a half-switched link.
activate() {
    local release="$1"

    ln -sfn "${release}" "${APP_ROOT}/current.next"
    mv -Tf "${APP_ROOT}/current.next" "${CURRENT}"
    touch "${release}/.went-live"
    log "Switched; restarting Octane, Horizon and the scheduler"

    # While Nginx still sends requests to PHP-FPM (the move to Octane, deploy/README.md), it starts over too.
    if systemctl is-active --quiet "${PHP_FPM_SERVICE}"; then
        sudo systemctl restart "${PHP_FPM_SERVICE}"
    fi
    # Octane's workers keep the release folder they booted from (and OPcache never re-checks files,
    # deploy/php/production.ini), so on every deploy Supervisor starts them over from the new release: a restart, not
    # "octane:reload", which would boot the old release again and keep its OPcache and JIT memory (on 2026-11-29 a
    # PHP-FPM reload left that memory corrupted and product pages crashed). Requests while the workers boot (about
    # two seconds) get a 502.
    sudo supervisorctl restart hutana:hutana-octane > /dev/null
    # Horizon finishes its running jobs and exits, and Supervisor starts it again from the new release (it runs as
    # www-data, so the deploy user signals it through Supervisor; "artisan horizon:terminate" could not). "start" also
    # brings it up when a deploy stopped it, or on the first release (until then Supervisor has nothing to run).
    sudo -n supervisorctl signal TERM hutana:hutana-horizon > /dev/null 2>&1 || true
    # The «فرمان‌ها» worker (hutana-commands, deploy user) exits after its current command; Supervisor starts it
    # again from the new release.
    artisan "${CURRENT}" queue:restart || true
    sudo supervisorctl start hutana:hutana-horizon > /dev/null || true
    sudo supervisorctl restart hutana:hutana-scheduler

    log "Live: $(basename "${release}")"
}

# Horizon is paused for the deploy (owner, 2026-12-23): it starts no new job, so none runs against a half-migrated
# database, while the job it is running finishes. Stopping it made the deploy wait for that job (an 11-minute Search
# Console snapshot held a deploy for 7 minutes, with Horizon down all along). The scheduler is stopped. activate
# restarts both from the new release. Meilisearch keeps running: the live site's listing and search pages read it. If a
# step fails, start_services lets Horizon carry on and starts the scheduler again on the release still live. A server
# whose sudoers predates the "signal" rules (deploy/setup.sh) falls back to stopping Horizon.
stop_services() {
    log "Pausing Horizon and stopping the scheduler for the deploy"
    trap start_services EXIT
    if sudo -n supervisorctl signal USR2 hutana:hutana-horizon > /dev/null 2>&1; then
        sudo -n supervisorctl stop hutana:hutana-scheduler > /dev/null
    else
        log "Horizon cannot be paused here (sudoers): stopping it until its running jobs finish"
        sudo -n supervisorctl stop hutana:hutana-horizon hutana:hutana-scheduler > /dev/null
    fi
}

start_services() {
    sudo -n supervisorctl signal CONT hutana:hutana-horizon > /dev/null 2>&1 || true
    sudo -n supervisorctl start hutana:hutana-horizon > /dev/null 2>&1 || true
    sudo -n supervisorctl restart hutana:hutana-scheduler > /dev/null 2>&1 || true
}

deploy() {
    local commit="$1" build="$2"
    local release="${RELEASES}/${commit}"

    [[ -f "${SHARED}/.env" ]] || { echo "Missing ${SHARED}/.env (see deploy/README.md)." >&2; exit 1; }
    [[ -e "${build}" ]] || { echo "Missing build ${build}." >&2; exit 1; }

    stop_services

    log "Copying ${commit}"
    rm -rf "${release}"
    mkdir -p "${release}"
    if [[ -d "${build}" ]]; then
        # The folder CI synced (incoming/tree) stays as it is: the next upload only sends what differs from it.
        cp -a "${build}/." "${release}/"
    else
        tar -xzf "${build}" -C "${release}"
        rm -f "${build}"
    fi

    # Shared state: the environment and storage live outside the release.
    rm -rf "${release}/storage"
    ln -s "${SHARED}/storage" "${release}/storage"
    ln -sfn "${SHARED}/.env" "${release}/.env"
    ln -sfn ../storage/app/public "${release}/public/storage"
    mkdir -p "${release}/bootstrap/cache"

    log "Migrations"
    artisan "${release}" migrate --force
    log "Seeders"
    # Starting data: each seeder only adds what is missing.
    artisan "${release}" db:seed --force
    log "Search index settings"
    artisan "${release}" scout:sync-index-settings
    log "Caches"
    artisan "${release}" optimize
    artisan "${release}" filament:optimize

    activate "${release}"
    trap - EXIT

    # Provinces and cities from Tipax (D4.3) after the switch and in the background: a slow or unreachable Tipax
    # must not hold up the release. The scheduler syncs them again every night; the result is in tipax-sync.log.
    log "Tipax cities sync started in the background"
    setsid nohup php "${CURRENT}/artisan" tipax:sync-cities --no-interaction \
        >> "${SHARED}/storage/logs/tipax-sync.log" 2>&1 < /dev/null 9>&- &

    # Search documents rebuilt by the new code at once (a release may add document fields the storefront filters on),
    # instead of waiting for the nightly run; it only queues bulk jobs for Horizon.
    log "Search indexes reconciled"
    artisan "${CURRENT}" search:reconcile || true

    # Static page images still missing their AVIF copy: only pages that lack one are queued. Image sizes a preset gains
    # are not regenerated here (owner, 2026-12-23): «media-library:regenerate --only-missing» queued one job for every
    # image on each deploy, and the queue never drained. After changing a preset, run «media:regenerate-missing» by hand
    # (or from «فرمان‌ها»): it queues only the images missing a file.
    log "Missing page image copies queued"
    artisan "${CURRENT}" content:page-images || true

    log "Keeping the last ${KEEP_RELEASES} releases"
    local keep_live
    keep_live="$(previous_live_release)"
    find "${RELEASES}" -mindepth 1 -maxdepth 1 -type d -printf '%T@ %p\n' \
        | sort -rn \
        | tail -n +"$((KEEP_RELEASES + 1))" \
        | cut -d' ' -f2- \
        | while read -r old; do
            # Never the live release, nor the one a rollback would go back to.
            [[ "$(readlink -f "${CURRENT}")" == "${old}" || "${keep_live}" == "${old}" ]] || rm -rf "${old}"
        done
}

rollback() {
    local target="${1:-}" live
    live="$(readlink -f "${CURRENT}")"

    if [[ -z "${target}" ]]; then
        target="$(previous_live_release)"
    else
        target="${RELEASES}/${target}"
        [[ -f "${target}/.went-live" ]] || { echo "$(basename "${target}") never went live: not rolling back to it." >&2; exit 1; }
    fi

    [[ -n "${target}" && -d "${target}" ]] || { echo "No release that went live before to roll back to." >&2; exit 1; }
    # Releases from before Octane ran on PHP-FPM and cannot be started by Octane: going back to one is by
    # hand (deploy/README.md, "Back to PHP-FPM").
    [[ -d "${target}/vendor/laravel/octane" ]] || { echo "$(basename "${target}") has no Octane: roll back to it by hand (deploy/README.md)." >&2; exit 1; }

    log "Rolling back to $(basename "${target}")"
    # The release being left failed: it is no longer a rollback target itself.
    [[ -z "${live}" ]] || rm -f "${live}/.went-live"
    activate "${target}"
}

case "${1:-}" in
    deploy) deploy "${2:?commit required}" "${3:?build required}" ;;
    rollback) rollback "${2:-}" ;;
    *) echo "Usage: $0 deploy <commit> <build folder or .tar.gz> | rollback [<commit>]" >&2; exit 2 ;;
esac

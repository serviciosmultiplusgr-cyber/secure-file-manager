#!/usr/bin/env bash
# Instalar fuera del repositorio como comando restringido de una clave exclusiva de staging.
set -euo pipefail
umask 077
export GIT_TERMINAL_PROMPT=0
[[ ${SSH_ORIGINAL_COMMAND:-} =~ ^deploy\ ([0-9a-f]{40})$ ]] || exit 64
sha=${BASH_REMATCH[1]}
cd "$HOME/domains/it.datasoftech.net/archivo"
for tool in php git composer curl flock; do command -v "$tool" >/dev/null || exit 69; done
exec 9>"$HOME/.sfm-deploy.lock"
flock -w 60 9 || exit 75
[[ $(git branch --show-current) == main && -z $(git status --porcelain) && -f .env ]] || exit 65
[[ $(php -r 'require "vendor/autoload.php"; $app=require "bootstrap/app.php"; $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap(); echo $app->environment();') == staging ]] || exit 65
git fetch --quiet origin refs/heads/main:refs/remotes/origin/main
[[ $(git rev-parse origin/main) == "$sha" ]] || { echo 'El commit ya no es la punta de main.'; exit 66; }
old=$(git rev-parse HEAD)
git merge-base --is-ancestor "$old" "$sha" || exit 66
echo "SFM anterior=$old nuevo=$sha"
# Nunca levantar un mantenimiento iniciado por otra persona.
[[ ! -e storage/framework/down ]] || exit 75
maintenance=0
migrating=0
updated=0
finish() {
    code=$?
    trap - EXIT
    if ((code != 0)); then
        echo "Despliegue fallido. Revisar en Hostinger. Anterior=$old"
        if ((migrating)); then
            echo 'Revisar esquema y respaldo. No se ejecuta rollback automático de datos.'
            exit "$code"
        fi
        if ((updated)) && [[ "$old" != "$sha" ]]; then
            set -e
            if ((!maintenance)); then php artisan down; maintenance=1; fi
            git switch --detach "$old"
            composer install --prefer-dist --no-interaction --no-progress --optimize-autoloader
            php artisan config:clear
            php artisan route:clear
            php artisan view:cache
            echo 'Código anterior restaurado en HEAD separado. Requiere revisión antes de otro despliegue.'
        fi
        if ((maintenance)); then php artisan up; fi
    fi
    exit "$code"
}
trap finish EXIT
php artisan down
maintenance=1
git merge --ff-only "$sha"
updated=1
composer install --prefer-dist --no-interaction --no-progress --optimize-autoloader
php artisan config:clear
php artisan route:clear
migrating=1
php artisan migrate --force
migrating=0
php artisan view:cache
php artisan up
maintenance=0
for attempt in 1 2 3; do
    if curl -fsS --max-time 12 -H 'Cache-Control: no-cache' https://it.datasoftech.net/health |
        php -r '$v=json_decode(stream_get_contents(STDIN),true); exit(($v["status"]??"") === "ok" ? 0 : 1);'; then
        echo "Staging verificado $sha"
        exit 0
    fi
    sleep 3
done
exit 70

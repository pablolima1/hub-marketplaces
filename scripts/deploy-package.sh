#!/usr/bin/env bash
#
# Gera um .zip pronto para upload na hospedagem compartilhada (HostGator/cPanel).
#
# Uso (dentro do container de desenvolvimento, que tem PHP 8.3, Composer, Node e zip):
#   docker compose exec app scripts/deploy-package.sh
#
# O pacote é montado a partir do ÚLTIMO COMMIT (git archive), em dist/build,
# sem tocar no vendor/node_modules do seu ambiente de desenvolvimento.
# Resultado: dist/<projeto>-<versão>.zip (sem node_modules, .git, tests e .env).
#
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT"

for cmd in git php composer npm zip; do
    command -v "$cmd" >/dev/null 2>&1 || { echo "Erro: '$cmd' não encontrado no PATH." >&2; exit 1; }
done

if [ -n "$(git status --porcelain)" ]; then
    echo "Aviso: há alterações não commitadas; elas NÃO entram no pacote." >&2
fi

# Nome do pacote: parte após a "/" do "name" no composer.json (ex.: app/hub-marketplaces → hub-marketplaces).
NAME="${PACKAGE_NAME:-$(php -r 'echo explode("/", json_decode(file_get_contents("composer.json"))->name)[1] ?? "app";')}"
VERSION="$(git describe --tags --always 2>/dev/null || date +%Y%m%d%H%M)"
DIST="$ROOT/dist"
BUILD="$DIST/build"
ZIP="$DIST/${NAME}-${VERSION}.zip"

echo "==> Exportando o commit atual ($VERSION) para $BUILD"
rm -rf "$BUILD" "$ZIP"
mkdir -p "$BUILD"
git archive HEAD | tar -x -C "$BUILD"
cd "$BUILD"

echo "==> composer install --no-dev --optimize-autoloader"
composer install --no-dev --optimize-autoloader --no-interaction --no-progress --prefer-dist

echo "==> npm ci && npm run build"
# O build do Vite chama `php artisan wayfinder:generate`, que precisa de um .env.
cp .env.example .env
php artisan key:generate --force --no-interaction >/dev/null
npm ci --no-audit --no-fund
npm run build

echo "==> Limpando arquivos que não vão para produção"
rm -f .env public/hot
rm -rf node_modules bootstrap/cache/*.php storage/logs/*.log

echo "==> Gerando $ZIP"
zip -rq "$ZIP" . \
    -x '.git/*' 'node_modules/*' 'tests/*' '.env' \
       'docker/*' '.github/*' '.claude/*' 'dist/*' \
       'resources/js/*' 'resources/css/*' \
       'compose.yaml' 'phpunit.xml' 'phpstan.neon' 'pint.json' \
       'vite.config.ts' 'tsconfig.json' 'components.json' \
       'package.json' 'package-lock.json' '.npmrc' \
       '.mcp.json' 'boost.json' 'CLAUDE.md' '.editorconfig' '.gitattributes'

cd "$ROOT"
rm -rf "$BUILD"

echo ""
echo "Pacote gerado: dist/$(basename "$ZIP") ($(du -h "$ZIP" | cut -f1))"
echo "Próximos passos: docs/DEPLOY-HOSTGATOR.md"

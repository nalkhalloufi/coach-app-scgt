#!/bin/sh
# Sauvegarde quotidienne de la base de production (à lancer par cron sur le serveur).
# Garde 30 jours de sauvegardes dans /srv/sauvegardes/coach-scgt.
set -eu

DOSSIER_APP=$(cd "$(dirname "$0")/.." && pwd)
DOSSIER=/srv/sauvegardes/coach-scgt
FICHIER="$DOSSIER/coach_app-$(date +%Y-%m-%d_%H%M).sql.gz"

mkdir -p "$DOSSIER"
chmod 700 "$DOSSIER"
cd "$DOSSIER_APP"

docker compose --env-file .env.prod -f compose.prod.yaml exec -T database \
    sh -c 'pg_dump --clean --if-exists -U "$POSTGRES_USER" "$POSTGRES_DB"' | gzip > "$FICHIER.tmp"
mv "$FICHIER.tmp" "$FICHIER"
chmod 600 "$FICHIER"

find "$DOSSIER" -name 'coach_app-*.sql.gz' -mtime +30 -delete
echo "Sauvegarde : $FICHIER ($(du -h "$FICHIER" | cut -f1))"

# Mise en ligne (VPS)

L'application tourne sur un VPS Linux avec Docker. FrankenPHP (Caddy) obtient seul le certificat HTTPS (Let's Encrypt). La base PostgreSQL n'est pas exposée sur Internet.

Adresse : tant que le club n'a pas de nom de domaine, on utilise l'adresse gratuite **sslip.io**, qui pointe vers l'IP du serveur. Pour l'IP `51.75.12.34`, l'adresse est `51-75-12-34.sslip.io`. Pour passer plus tard à un vrai domaine, il suffit de changer `SERVER_NAME` (voir plus bas).

## 1. Préparer le serveur (une seule fois)

Serveur Debian 12 ou Ubuntu 24.04, connecté en `root` ou avec `sudo` :

```bash
apt update && apt upgrade -y
curl -fsSL https://get.docker.com | sh            # Docker + docker compose
apt install -y git ufw unattended-upgrades       # mises à jour de sécurité automatiques
ufw allow OpenSSH && ufw allow 80/tcp && ufw allow 443 && ufw --force enable
```

## 2. Installer l'application

```bash
git clone https://github.com/nalkhalloufi/coach-app-scgt.git /srv/coach-scgt
cd /srv/coach-scgt
```

Créer le fichier des secrets `.env.prod`. Il reste sur le serveur et n'est jamais commité. Remplacez l'adresse par celle du serveur :

```bash
cat > .env.prod <<EOF
SERVER_NAME=51-75-12-34.sslip.io
APP_SECRET=$(openssl rand -hex 32)
POSTGRES_PASSWORD=$(openssl rand -hex 24)
EOF
chmod 600 .env.prod
```

Démarrer l'application. La première construction prend quelques minutes, et les migrations de la base s'appliquent toutes seules :

```bash
docker compose --env-file .env.prod -f compose.prod.yaml up -d --build --wait
```

L'application répond sur `https://51-75-12-34.sslip.io` (le certificat peut mettre une minute à arriver).

Pour ne pas retaper les options, ajoutez un alias dans `~/.bashrc` :

```bash
echo "alias dc='docker compose --env-file /srv/coach-scgt/.env.prod -f /srv/coach-scgt/compose.prod.yaml'" >> ~/.bashrc && . ~/.bashrc
```

## 3. Premières données

1. **Premier administrateur** (le mot de passe est demandé de façon masquée) :
   ```bash
   dc exec php bin/console app:creer-utilisateur email@exemple.fr Prénom Nom --admin
   ```
2. Dans l'administration (`/admin`) :
   - créer la **saison** et la marquer comme active ;
   - créer les **catégories**, avec leurs années de naissance ;
   - créer les **équipes** ;
   - créer les comptes des **coachs**, puis leurs **affectations**.
3. **Import des licences Footclubs**. Depuis votre PC, envoyez le PDF sur le serveur :
   ```bash
   scp "LICENCES U13.pdf" root@51.75.12.34:/tmp/licences.pdf
   ```
   Puis sur le serveur : simulation, import, et suppression du PDF.
   ```bash
   dc exec -T php bin/console app:importer-licences - < /tmp/licences.pdf
   dc exec -T php bin/console app:importer-licences - --confirmer < /tmp/licences.pdf
   rm /tmp/licences.pdf
   ```
4. Les coachs règlent ensuite le **planning** (créneaux, vacances) et la **répartition dans les équipes** depuis l'application.

## 4. Sauvegardes

Sauvegarde quotidienne de la base à 3 h. Les 30 derniers jours sont gardés dans `/srv/sauvegardes/coach-scgt` :

```bash
(crontab -l 2>/dev/null; echo "0 3 * * * /srv/coach-scgt/deploiement/sauvegarde.sh >> /var/log/sauvegarde-coach.log 2>&1") | crontab -
/srv/coach-scgt/deploiement/sauvegarde.sh     # premier essai
```

Une sauvegarde gardée sur le serveur ne protège pas d'une panne du serveur lui-même. De temps en temps, rapatriez-en une copie sur votre PC :

```bash
scp "root@51.75.12.34:/srv/sauvegardes/coach-scgt/*.sql.gz" .
```

Restaurer une sauvegarde (**remplace** la base actuelle) :

```bash
gunzip -c /srv/sauvegardes/coach-scgt/coach_app-AAAA-MM-JJ_HHMM.sql.gz | dc exec -T database sh -c 'psql -U "$POSTGRES_USER" "$POSTGRES_DB"'
```

## 5. Mettre à jour l'application

Après un `git push` sur `develop` :

```bash
cd /srv/coach-scgt
git pull
dc up -d --build --wait      # reconstruit l'image et applique les nouvelles migrations
```

## 6. Passer à un vrai nom de domaine

1. Chez le registraire du domaine, créer un enregistrement DNS `A` (par exemple `coach.scgt.fr`) qui pointe vers l'IP du serveur.
2. Remplacer `SERVER_NAME` dans `.env.prod`.
3. Relancer : `dc up -d --wait`. Le nouveau certificat est obtenu automatiquement.

## En cas de problème

```bash
dc ps                 # état des conteneurs
dc logs -f php        # journaux de l'application (Ctrl+C pour quitter)
dc restart php
```

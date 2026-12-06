#!/bin/sh
set -e

if [ "$1" = 'frankenphp' ] || [ "$1" = 'php' ] || [ "$1" = 'bin/console' ]; then
	# Premier démarrage : création du squelette Symfony s'il n'existe pas encore
	if [ ! -f composer.json ]; then
		echo "Création du projet Symfony..."
		rm -Rf tmp/
		composer create-project "symfony/skeleton ${SYMFONY_VERSION}" tmp --stability="${STABILITY:-stable}" --prefer-dist --no-progress --no-interaction --no-install

		cd tmp
		cp -Rp . ..
		cd -
		rm -Rf tmp/

		composer require "php:>=8.4" runtime/frankenphp-symfony
		composer config --json extra.symfony.docker 'true'

		# Rendre les fichiers générés modifiables par l'utilisateur de l'hôte (WSL)
		chown -R "${HOST_UID:-1000}:${HOST_GID:-1000}" . || true
	fi

	if [ -z "$(ls -A 'vendor/' 2>/dev/null)" ]; then
		composer install --prefer-dist --no-progress --no-interaction
	fi

	# Base de données : attente puis migrations (dès que Doctrine est installé)
	if [ -f bin/console ] && grep -q ^DATABASE_URL= .env 2>/dev/null; then
		echo "Attente de la base de données..."
		ATTEMPTS_LEFT_TO_REACH_DATABASE=60
		until [ $ATTEMPTS_LEFT_TO_REACH_DATABASE -eq 0 ] || DATABASE_ERROR=$(php bin/console dbal:run-sql -q "SELECT 1" 2>&1); do
			sleep 1
			ATTEMPTS_LEFT_TO_REACH_DATABASE=$((ATTEMPTS_LEFT_TO_REACH_DATABASE - 1))
		done

		if [ $ATTEMPTS_LEFT_TO_REACH_DATABASE -eq 0 ]; then
			echo "La base de données est injoignable :"
			echo "$DATABASE_ERROR"
			exit 1
		fi

		if [ "$(find ./migrations -iname '*.php' -print -quit 2>/dev/null)" ]; then
			php bin/console doctrine:migrations:migrate --no-interaction --all-or-nothing
		fi
	fi

	mkdir -p var
	setfacl -R -m u:www-data:rwX -m u:"$(whoami)":rwX var
	setfacl -dR -m u:www-data:rwX -m u:"$(whoami)":rwX var
fi

exec docker-php-entrypoint "$@"

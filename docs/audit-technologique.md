# Audit technologique

État relevé le 21 décembre 2026, avant toute mise à niveau de l’issue #30.

## Versions actuelles

| Composant | Version déclarée | Version verrouillée ou observée |
| --- | --- | --- |
| PHP | `^8.1` dans `composer.json` | `8.1-fpm-alpine` dans le Dockerfile ; les dépendances verrouillées limitent actuellement l’installation à PHP 8.1 ou 8.2 |
| Laravel | `^10.10` | `10.48.29` |
| React / React DOM | `^18.3.1` | `18.3.1` |
| TypeScript | `~5.8.3` | `5.8.3` |
| Vite | `^6.3.5` | `6.3.5` |
| Node.js | Node 20 dans la CI de déploiement | `24.11.0` sur la machine d’audit ; aucune version n’est épinglée dans `package.json` |

Le workflow de déploiement installe Composer sur le serveur et lance `php artisan`
avec le PHP de cet hébergement. Sa version n’est pas déclarée dans le dépôt et reste
à confirmer avant toute mise en production.

## Incompatibilités relevées lors de l’audit initial

- Avant la mise à niveau, PHP 8.6 était bloqué par les versions verrouillées de `lcobucci/clock`,
  `nette/schema`, `nette/utils` et `sabberworm/php-css-parser`. Ces dépendances
  ont été mises à niveau avec leurs dépendances parentes dans cette branche.
- Laravel 13 nécessite PHP 8.3 au minimum. Plusieurs composants PHP initiaux ne
  déclarent pas encore Laravel 13 compatible, notamment Laravel UI, Sanctum,
  Collision, Laravel Dompdf, Spatie Activitylog et Eloquent Filter. Leurs versions
  ont été mises à niveau ou vérifiées par la résolution du nouveau lockfile.
- React 19 n’était pas déclaré compatible avec `react-quill@2.0.0` ni
  `react-text-mask@5.5.0`. Ils ont été remplacés respectivement par
  `react-quill-new` et `react-imask`.

## Vérifications initiales

- Tests Laravel avec une clé d’application temporaire réservée au test, dans un
  environnement PHP 8.2.36 : 11 tests réussis, 2 avertissements parce que certains
  tests lisent le fichier `.env`, absent du dépôt. Sans cette clé temporaire, le
  test d’exemple échoue faute de `APP_KEY`.
- `npm run build` réussit avec Node.js 24.11.0 et Vite 6.3.5. Sass signale des
  syntaxes dépréciées, notamment `@import`, des fonctions globales et des
  déclarations imbriquées.

## Cibles retenues pour la branche de mise à niveau

La branche met maintenant à niveau PHP vers 8.6, Laravel vers 13, React vers
19.3 et Node.js vers 26 LTS. Le PHP de l’hébergement de production n’est pas
encore confirmé : cette migration ne doit pas être déployée avant cette vérification.

Les nouveaux `composer.json` et `package.json` précisent les versions compatibles.
Les dépendances React Quill et React Text Mask, incompatibles avec React 19, sont
remplacées par `react-quill-new` et `react-imask`. La version de Quill est verrouillée
sur `2.0.2`, car la version `2.0.3` présente une vulnérabilité connue et aucune
version corrigée n’est publiée à la date de cet audit.

Vérifications effectuées sur cette branche :

- L’image Docker PHP 8.6 se construit et `composer check-platform-reqs` passe.
- PHPUnit 13.5.4 : 13 tests réussis, 27 assertions.
- `npm ci`, `npx tsc --noEmit`, ESLint ciblé, `npm audit` et le build frontend
  passent. Le build a été vérifié avec Node.js 26.15.1, la version épinglée dans
  `.nvmrc`.
- `composer validate` et `composer audit --locked` passent.

La commande `php artisan test` signale encore des avertissements de lecture du
fichier `.env`, absent du dépôt ; le lancement direct de PHPUnit passe sans ces
avertissements.

Le build frontend signale encore des dépréciations Sass, des références de
polices résolues à l’exécution et des chunks dépassant 500 kB. Ces avertissements
n’empêchent pas la compilation ; leur correction est indépendante de la mise à
niveau des versions.

## Vérification requise avant fusion sur `develop`

Le workflow `recette.yml` déploie automatiquement chaque mise à jour de `develop`.
Le serveur exécute `composer install` avec son propre PHP, dont la version n’est
pas connue. Il faut donc confirmer qu’il prend en charge PHP 8.6 avant de fusionner
la branche, afin d’éviter un échec du déploiement en recette.

Références officielles :

- [Versions PHP prises en charge](https://www.php.net/supported-versions.php)
- [Politique de support Laravel](https://laravel.com/docs/13.x/releases#support-policy)
- [Versions de React](https://react.dev/versions)
- [Versions et statut de support Node.js](https://nodejs.org/en/about/previous-releases)

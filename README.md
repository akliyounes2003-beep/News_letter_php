# News Letter PHP

Application web de publication d’actualités développée en PHP. Elle permet de consulter des articles, rechercher du contenu, gérer un compte utilisateur et publier des commentaires.

## Fonctionnalités

- Affichage des derniers articles
- Classement des articles les plus commentés
- Pages « Toute l’actu » et recherche
- Création et modification de compte utilisateur
- Inscription et connexion avec mots de passe hachés
- Gestion des articles pour les rédacteurs
- Publication et suppression de commentaires
- Images illustrant les articles
- Protection contre les injections SQL et les attaques XSS
- Gestion des erreurs MySQL/MariaDB

## Technologies

- PHP
- HTML5
- CSS3
- MySQL / MariaDB
- Sessions PHP
- OpenSSL

## Structure du projet

```text
News_letter_php/
├── css/
│   └── style.css
├── html/
│   ├── index.html
│   ├── actus.html
│   ├── article.html
│   ├── compte.html
│   └── nouveau.html
├── images/
├── php/
│   ├── actus.php
│   ├── article.php
│   ├── bibli.php
│   ├── compte.php
│   ├── connexion.php
│   ├── deconnexion.php
│   ├── echo.php
│   ├── inscription.php
│   ├── recherche.php
│   └── redaction.php
├── upload/
└── index.php
```

## Prérequis

- PHP 8 ou supérieur
- MariaDB ou MySQL
- Serveur Apache ou compatible
- Extensions PHP :
  - `mysqli`
  - `openssl`
  - `mbstring`

## Installation

1. Clonez le dépôt :

```bash
git clone https://github.com/akliyounes2003-beep/News_letter_php.git
cd News_letter_php
```

2. Créez une base de données nommée `echo_bd`.

3. Créez l’utilisateur MySQL :

```sql
CREATE USER 'echo_user'@'localhost' IDENTIFIED BY 'echo_passe';
GRANT ALL PRIVILEGES ON echo_bd.* TO 'echo_user'@'localhost';
FLUSH PRIVILEGES;
```

4. Configurez la connexion dans `php/echo.php` :

```php
define('BD_NAME', 'echo_bd');
define('BD_USER', 'echo_user');
define('BD_PASS', 'echo_passe');
define('BD_SERVER', 'localhost');
```

5. Placez le projet dans le dossier du serveur web :

```text
/var/www/html/News_letter_php
```

6. Lancez le serveur PHP :

```bash
php -S localhost:8000
```

7. Ouvrez :

```text
http://localhost:8000
```

## Base de données

Le projet utilise les tables suivantes :

- `utilisateur`
- `article`
- `commentaire`

Exemples de champs utilisés :

- Utilisateur : `utPseudo`, `utPasse`, `utPrenom`, `utNom`, `utEmail`, `utRedacteur`
- Article : `arID`, `arTitre`, `arResume`, `arTexte`, `arAuteur`, `arDatePublication`
- Commentaire : `coID`, `coTexte`, `coAuteur`, `coDate`, `coArticle`

## Images des articles

Les illustrations sont stockées dans `upload/`. Chaque article utilise son identifiant comme nom de fichier :

```text
upload/<identifiant>.jpg
```

Si aucune image n’est disponible, l’application utilise `images/none.jpg`.

## Sécurité

Avant un déploiement en production :

- Remplacez les clés de chiffrement présentes dans `php/bibli.php`
- Désactivez l’affichage des erreurs en définissant `IS_DEV` sur `false`
- Utilisez des identifiants de base de données sécurisés
- Configurez HTTPS
- Vérifiez les droits d’écriture des dossiers de téléchargement
- Ne commitez jamais les informations sensibles

## Auteur

**Younes Akli**

- GitHub : [@akliyounes2003-beep](https://github.com/akliyounes2003-beep)

## Licence

Aucune licence n’a actuellement été ajoutée à ce projet.

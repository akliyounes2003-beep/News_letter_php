<?php

// Force l'affichage des erreurs
ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting( E_ALL );

// Phase de développement (IS_DEV = true) ou de production (IS_DEV = false)
define ('IS_DEV', true);

/** Constantes : les paramètres de connexion au serveur MySQL */
define ('BD_NAME', 'echo_bd');
define ('BD_USER', 'echo_user');
define ('BD_PASS', 'echo_passe');
define ('BD_SERVER', 'mariadb-hostname');

// Définit le fuseau horaire par défaut à utiliser. Disponible depuis PHP 5.1
date_default_timezone_set('Europe/Paris');

define('LMIN_PSEUDO', 4);
// longueur max du champ utPseudo de la table utilisateur
define('LMAX_PSEUDO', 20);

// longueurs max des champs utNom, utPrenom et utEmail de la table utilisateur
define('LMAX_NOM', 50);
define('LMAX_PRENOM', 100);
define('LMAX_EMAIL', 255);

// utilisée dans les scripts inscription.php et compte.php
define('NB_ANNEE_DATE_NAISSANCE', 100);
define('AGE_MINIMUM', 18);

// longueur max du champ coTexte de la table commentaire
define('LMAX_COMMENTAIRE', 255);


//_______________________________________________________________
/**
 * Vérification d'une session. Redirection sur la page
 * connexion.php si la session n'est pas ouverte.
 *
 * @return void
 */
function sessionVerifie(): void {
    if (! isset($_SESSION['user'])) {
        sessionExit('./connexion.php');
    }
}


//_______________________________________________________________
/**
 * Termine une session et effectue une redirection vers la page transmise en paramètre
 *
 * Cette fonction est appelée quand l'utilisateur se déconnecte "normalement" et quand une
 * tentative de piratage est détectée. On pourrait améliorer l'application en différenciant ces
 * 2 situations. Et en cas de tentative de piratage, on pourrait faire des traitements pour
 * stocker par exemple l'adresse IP, etc.
 *
 * @param string    $page URL de la page vers laquelle l'utilisateur est redirigé
 *
 * @return void
 */
function sessionExit(string $page = '../index.php'): void {

    // suppression de toutes les variables de session
    $_SESSION = array();

    if (ini_get("session.use_cookies")) {
        // suppression du cookie de session
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 86400,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }

    session_destroy();

    header("Location: $page");
    exit();
}


//_______________________________________________________________
/**
 *  Affichage de l'entete HTML + entete de la page web (bandeau de titre + menu)
 *
 *  @param  string  $title  Le titre de la page (<head>)
 *  @param  string  $css    Le nom du fichier de feuille de styles à inclure (situé dans le répertoire css)
 *  @param  string  $prefix Le préfix du chemin relatif vers la racine du site
 *
 *  @return void
 */
function affEntete(string $title, string $css = 'style.css', string $prefix = '..'): void {

    echo
        '<!doctype html>',
        '<html lang="fr">',
            '<head>',
                '<meta charset="UTF-8">',
                '<title>L\'écho de l\'EAD | ', $title, '</title>',
                '<link rel="stylesheet" type="text/css" href="', $prefix, '/css/', $css, '">',
                '</head>',
            '<body>';

    affMenu($prefix);

    echo '<header>',
            '<img src="', $prefix, '/images/titre.png" alt="L\'écho de l\'EAD" width="685" height="83">',
            '<h1>', $title, '</h1>',
        '</header>';
}


//_______________________________________________________________
/**
 *  Génère le code du menu de navigation.
 *
 *  @param  string  $prefix     le préfix du chemin relatif vers la racine du site
 *
 *  @return void
 */
function affMenu(string $prefix):void {

    echo '<nav><ul>',
            '<li><a href="', $prefix, '/index.php">Accueil</a></li>',
            '<li><a href="', $prefix, '/php/actus.php">Toute l\'actu</a></li>',
            '<li><a href="', $prefix, '/php/recherche.php">Recherche</a></li>',
            '<li><a href="', $prefix, '/php/redaction.php">La rédac\'</a></li>',
            '<li>';

    // dernier item du menu ("se connecter" ou sous-menu gestion compte)
    if (isset($_SESSION['user'])) {
        echo '<a href="#">', $_SESSION['user']['pseudo'], '</a>',
                '<ul>',
                    '<li><a href="', $prefix, '/php/compte.php">Mon profil</a></li>',
                    '<li><a href="', $prefix, '/php/deconnexion.php">Se déconnecter</a></li>',
                '</ul>';
    }
    else {
        echo '<a href="', $prefix, '/php/connexion.php">Se connecter</a>';
    }

    echo '</li></ul></nav>';
}


//_______________________________________________________________
/**
 *  Affichage du pied de page du document.
 *
 *  @return void
 */
function affPied(): void {
    echo  '<footer>&copy; Master EAD Informatique - Janvier 2026 - Tous droits réservés</footer>',
        '</body>',
    '</html>';
}


//_______________________________________________________________
/**
 *  Affichage d'une tableau d'articles sous forme de vignettes.
 *
 *  @param  string  $titre  le titre de la <section>
 *  @param  array   $tab    le tableau des enregistrements à afficher (issus de la table "article")
 *  @param  string  $prefix le chemin relatif vers la racine du site
 *
 *  @return void
 */
function affVignettes(string $titre, array $tab, string $prefix='..'): void {

    echo '<section class="vignettes"><h2>', $titre, '</h2>';

    foreach ($tab as $value) {
        affUneVignette($value, $prefix);
    }

    echo '</section>';
}


//_______________________________________________________________
/**
 *  Affichage d'un article sous forme de vignette (image + titre de l'article)
 *
 *  @param  array   $value  tableau associatif issu des enregistrements de la table "article"
 *  @param  string  $prefix le chemin relatif vers la racine du site
 *
 *  @return void
 */
function affUneVignette(array $value, string $prefix='..'): void {

    $value = htmlProtegerSortie($value);
    $id = $value['arID'];

    echo '<article>',
            '<a href="', $prefix, '/php/article.php?id=', chiffreSigneURL($id), '">',
                '<img src="', urlImageIllustration($id, $prefix), '" alt="Photo d\'illustration | ', $value['arTitre'], '">',
                '<h3>', $value['arTitre'], '</h3>',
            '</a>',
        '</article>';
}


//_______________________________________________________________
/**
 *  Génère l'URL de l'image d'illustration d'un article, en fonction de son ID
 *
 *  - si l'image existe dans le répertoire /upload, on l'utilise
 *  - si l'article n'existe pas : image générique "image non disponible"
 *
 *  @param  int     $id         l'identifiant de l'article
 *  @param  string  $prefix     le chemin relatif vers la racine du site
 *
 *  @return string              l'URL menant à l'image à inclure
 */
function urlImageIllustration(int $id, string $prefix='..'): string {

    $url = "{$prefix}/upload/{$id}.jpg";

    if (! is_file($url)) {
        $url = "{$prefix}/images/none.jpg";
    }

    return $url;
}


//_______________________________________________________________
/**
 *  Calcule le résultat d'une requête SQL et place ceux-ci dans un tableau.
 *
 *  @param  mysqli  $co     la connexion à la base de données
 *  @param  string  $sql    la requête SQL à considérer
 *
 *  @return array           un tableau contenant les résultats
 */
function bdRequeteArticles(mysqli $co, string $sql): array {

    // envoi de la requête au serveur de bases de données
    $res = bdSendRequest($co, $sql);

    // tableau de résultat (à remplir)
    $ret = array();

    // parcours des résultats
    while ($t = $res->fetch_assoc()) {
        $ret[$t['arID']] = $t;
    }

    $res->free();

    return $ret;
}


//_______________________________________________________________
/**
 *  Affchage d'un message d'erreur dans une zone dédiée de la page.
 *
 *  @param  string  $msg    le message d'erreur à afficher.
 *
 *  @return void
 */
function affErreur(string $msg): void {
    echo '<main>',
            '<section>',
                '<h2>Oups, il y a une erreur...</h2>',
                '<p>La page que vous avez demandée a terminé son exécution avec le message d\'erreur suivant :</p>',
                '<blockquote>', $msg, '</blockquote>',
            '</section>',
        '</main>';
}


//_______________________________________________________________
/**
 *  Affichage d'une date format AAAAMMJJHHMM au format JJ mois AAAA à HH:MM
 *
 *  @param  int     $date   la date à afficher.
 *
 *  @return string  la date au format attendu.
 */
function dateIntToStr(int $date): string {
    // si un article a été publié avant l'an 1000, ça marche encore :-)
    $min = substr($date, -2);
    $heure = (int)substr($date, -4, 2); //conversion en int pour supprimer le 0 de '07' pax exemple
    $jour = (int)substr($date, -6, 2);
    $mois = substr($date, -8, 2);
    $annee = substr($date, 0, -8);

    $month = getTableauMois();

    return $jour. ' '. mb_strtolower($month[$mois - 1], 'UTF-8'). ' '. $annee . ' à ' . $heure . ':' . $min;
}


//_______________________________________________________________
/**
 *  Traitement du texte pour remplacer les pseudo-balises par des vraies balises HTML.
 *
 *  @param  string  $texte      le texte à traiter
 *
 *  @return string              le texte modifié
 */
function htmlTraiteTexte(string $texte): string {

    // remplacement des balises communes (strong, em, blockquote)
    $balises = array('p' => 'p', 'gras' => 'strong', 'it' => 'em', 'citation' => 'blockquote', 'liste' => 'ul', 'item' => 'li');

    foreach ($balises as $ici => $la) {
        $texte = str_replace("[$ici]", "<{$la}>", $texte);
        $texte = str_replace("[/$ici]", "</{$la}>", $texte);
    }

    // remplacement des retours à la ligne
    $texte = str_replace('[br]', '<br>', $texte);

    // remplacement des liens [a:url]support[/a] --> <a href="url">support</a>
    $texte = preg_replace('#\\[a\\:([^]]+)\\]([^[]+)\\[/a\\]#u', '<a href="$1">$2</a>', $texte);

    return $texte;
}


//_______________________________________________________________
/**
 *  Affichage du résumé des articles - utilisé pour les pages "Toute l'actu" et "Recherche",
 *  avec groupement dans les sections par mois de publication (indiqué dans le titre de section).
 *
 *  @param  array   $res    le tableau des enregistrements à afficher.
 *
 *  @return void
 */
function affResume(array $res): void {

    $mois = getTableauMois();

    $last = 0;

    echo '<section>';

    foreach ($res as $t) {
        $t = htmlProtegerSortie($t);
        $moisAnneeCourant = (int) substr($t['arDatePublication'], 0, -6);
        if ($last != $moisAnneeCourant) {
            if ($last != 0) {
                echo '</section><section>';
            }
            echo '<h2>', $mois[substr($t['arDatePublication'], -8, 2) - 1], ' ',  (int)($t['arDatePublication']/100000000), '</h2>';
            $last = $moisAnneeCourant;
        }
        echo '<article class="resume">',
                '<aside>',
                    '<img src="', urlImageIllustration($t['arID'], '..'), '" alt="Photo d\'illustration | ', $t['arTitre'], '">',
                '</aside>',
                '<h3>', $t['arTitre'], '</h3>',
                '<p>', $t['arResume'], '</p>',
                '<footer><a href="article.php?id=', chiffreSigneURL($t['arID']), '">Lire l\'article</a></footer>',
            '</article>';
    }
    echo '</section>';
}

/*** Fonctions utiles pour le devoir 2 ***/

//___________________________________________________________________
/**
 * Vérification des champs texte des formulaires
 *
 * - utilisé par les pages edition.php, nouveau.php, inscription.php, compte.php et article.php
 *
 * @param  string       $texte texte à vérifier
 * @param  string       $nom chaîne à ajouter dans celle qui décrit l'erreur
 * @param  array        $erreurs tableau dans lequel les erreurs sont ajoutées
 * @param  ?int         $long longueur maximale du champ correspondant dans la base de données
 *
 * @return void
 */
function texteVerifie(string $texte, string $nom, array &$erreurs, ?int $long = null): void {
    if (empty($texte)){
        $erreurs[] = "$nom ne doit pas être vide.";
    }
    else {
        if(strip_tags($texte) != $texte){
            $erreurs[] = "$nom ne doit pas contenir de tags HTML";
        }

        if ($long !== null && mb_strlen($texte, encoding:'UTF-8') > $long){
            $erreurs[] = "$nom ne peut pas dépasser $long caractères";
        }
    }
}


//___________________________________________________________________
/**
 * Affiche le résultat (succès ou erreur(s)) d'une demande de modification
 * - utilisé par les pages compte.php, edition.php, inscription.php et nouveau.php
 *
 * En absence de soumission, $resultat est égal à FALSE et la fonction n'affiche rien
 * Si soumission d'un formulaire :
 * - en cas de modification réussie, $resultat est une chaîne non vide
 * - quand la demande de modification échoue, $resultat est un tableau de chaînes
 *
 * @param string|array      $resultat string ou array
 * @param string    $titre titre du bloc div affiché en cas d'erreur
 *
 * @return void
 */
function affResultatSoumission(string|array $resultat, string $titre = 'Les erreurs suivantes ont été relevées'): void {
    if ($resultat) {
        if (is_array($resultat)) {
            echo '<div class="erreur">', $titre, ' :<ul>';
            foreach ($resultat as $err) {
                echo '<li>', $err, '</li>';
            }
            echo '</ul></div>';
        }
        else {
            echo '<p class="succes">', $resultat, '</p>';
        }
    }
}

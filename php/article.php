<?php

require_once('./echo.php');
require_once('./bibli.php');

// bufferisation des sorties
ob_start();

// démarrage de la session
session_start();

// si il y a une autre clé que id dans $_GET, la session est détruite et l'utilisateur
// est redirigé vers index.php
if (!parametresControle('get', array(), array('id'))) {
    sessionExit();
}

// affichage de l'entête
affEntete('L\'actu');

// affichage du contenu (article + commentaires)
affArticleL();

// pied de page
affPied();

// fin du script
ob_end_flush();


/**
 * Affichage de l'article et de ses commentaires
 *
 * NB : habituellement, on ferait plutôt une seule requête pour récupérer
 * l'article et ses commentaires associés.
 * Toutefois ici, on a besoin de vérifier que l'article est bien valide avant de
 * pouvoir faire l'insertion d'un commentaire. De plus, on souhaite afficher le commentaire
 * qui vient d'être ajouté, ou ne pas afficher celui qui vient d'être supprimé.
 *
 * Donc c'est plus simple de faire le traitement en 3 étapes en utilisant 2 requêtes SQL :
 * - 1 : vérification que l'article d'ID passé dans l'URL existe et affichage de l'article (=> 1ère requête SQL)
 * - 2 : traitement des publication / suppression de commentaires
 * - 3 : récupération et affichage des commentaires (=> 2ème requête SQL)
 *
 * @return void
 */
function affArticleL(): void {

    /* ----------- Etape 1 --------------------------- */

    // vérification du format du paramètre dans l'URL
    if (!isset($_GET['id'])) {
        affErreur('Identifiant d\'article non reconnu.');
        return;
    }

    $id = dechiffreSigneURL($_GET['id']);

    if (!estEntier($id) || $id <= 0) {
        affErreur('Identifiant d\'article non reconnu.');
        return;
    }
    $id = (int)$id;

    // ouverture de la connexion à la base de données
    $co = bdConnect();

    // Récupération de l'article concerné
    $sql = "SELECT *
            FROM (article INNER JOIN utilisateur ON arAuteur = utPseudo)
            WHERE arID = {$id}";

    $res = bdSendRequest($co, $sql);

    // pas d'articles --> fin de la fonction
    if ($res->num_rows == 0) {
        affErreur('Identifiant d\'article non reconnu.');
        $res->free();
        $co->close();
        return;
    }

    // ---------------- GENERATION DE L'ARTICLE ------------------

    // affichage de l'article et des commentaires associés
    echo '<main id="actus">';

    $tab = $res->fetch_assoc();

    $res->free();

    $tab = htmlProtegerSortie($tab);

    // génération du bloc <article>

    $imgFile = "../upload/{$id}.jpg";

    echo '<article>',
            '<h3>', $tab['arTitre'], '</h3>',
            ((is_file($imgFile)) ? "<img src='{$imgFile}' alt=\"Photo d\'illustration | {$tab['arTitre']}\">" : ''),
            htmlTraiteTexte($tab['arTexte']),
            "<footer>Publié par <a href='../php/redaction.php#{$tab['utPseudo']}'>{$tab['utPrenom']} {$tab['utNom']}</a> le ",
                dateIntToStr($tab['arDatePublication']);

    // ajout dans le pied d'article d'une éventuelle date de modification
    if ($tab['arDateModification']) {
        echo ' modifié le ', dateIntToStr($tab['arDateModification']);
    }

    // fin du bloc <article>
    echo '</footer>',
        '</article>';

    /* ----------- Etape 2 --------------------------- */

    // traitement éventuel d'un commentaire ajouté
    if (isset($_POST['btnPublier'])) {
        $erreurs = traitementPublicationL($co, $id);
    }

    // traitement d'une éventuelle suppression d'un commentaire
    if (isset($_POST['btnSupprimer'])) {
        traitementSuppressionL($co, $id);
    }

    /* ----------- Etape 3 --------------------------- */

    // Récupération des commentaires de l'article concerné
    $sql = "SELECT * FROM commentaire WHERE coArticle = $id";

    $res = bdSendRequest($co, $sql);

    // Génération du début de la zone de commentaires
    echo '<section id="comments">',
            '<h2>Réactions</h2>';

    // s'il existe des commentaires, on les affiche un par un.
    if ($res->num_rows > 0) {
        echo '<ul>';
        while ($tab = $res->fetch_assoc()) {
            echo '<li>';
            if (isset($_SESSION['user']) && ($_SESSION['user']['redacteur'] || $tab['coAuteur'] == $_SESSION['user']['pseudo'])) {
                echo '<form action="article.php?id=', chiffreSigneURL($id), '#comments" method="post">',
                        '<input type="hidden" value="', $tab['coID'],'" name="idCommentaire">',
                        '<input type="hidden" name="idArticle" value="', $id, '">',
                        '<input type="submit" value="Supprimer le commentaire" name="btnSupprimer">',
                    '</form>';

            }
            echo '<p>Commentaire de <strong>', htmlProtegerSortie($tab['coAuteur']), '</strong>, le ',
                    dateIntToStr($tab['coDate']),
                '</p>';
            echo '<blockquote>', htmlProtegerSortie($tab['coTexte']), '</blockquote>',
                '</li>';
        }
        echo '</ul>';
    }
    // sinon on indique qu'il n'y a pas de commentaires
    else {
        echo '<p>Il n\'y a pas de commentaires à cet article. </p>';
    }

    // libération des ressources
    $res->free();

    // si l'utilisateur est connecté, on affiche le formulaire de commentaires
    if (isset($_SESSION['user'])) {

        echo '<form action="article.php?id=', chiffreSigneURL($id), '#comments" method="post">',
            '<fieldset><legend>Ajoutez un commentaire</legend>';

        $textarea = '';
        // affichage des éventuelles erreurs au moment du traitement.
        if (isset($erreurs)) {
            affResultatSoumission($erreurs);
            $textarea = htmlProtegerSortie(trim($_POST['txtCommentaire']));
        }

        echo  '<textarea name="txtCommentaire">', $textarea,'</textarea>',
                '<input type="hidden" name="idArticle" value="', $id, '">',
                '<p><input type="submit" name="btnPublier" value="Publier ce commentaire"></p>',
            '</fieldset>',
        '</form>';
    }
    // s'il n'y a pas d'utilisateur connecté on l'invite à le faire.
    else {
        echo '<p>',
                '<a href="connexion.php">Connectez-vous</a> ou <a href="inscription.php">inscrivez-vous</a> ',
                'pour pouvoir commenter cet article !',
             '</p>';
    }

    echo
        '</section></main>';

    // fermeture de la connexion à la base de données
    $co->close();
}


/**
 *  Traitement d'une éventuelle demande de publication d'un commentaire.
 *
 *  @param  mysqli          $co     objet représentant la connexion au serveur MySQL
 *  @param  int             $id     identifiant du commentaire à supprimer.
 *
 *  @return ?array         null si le traitement réussi, ou un tableau de chaînes indiquant les erreurs
 */
function traitementPublicationL(mysqli $co, int $id): ?array {

    if (!parametresControle('post', array('txtCommentaire', 'idArticle', 'btnPublier'))) {
        sessionExit();
    }

    if (!estEntier($_POST['idArticle']) || $_POST['idArticle'] != $id) { //piratage ?
        sessionExit();
    }

    // si l'utilisateur n'est pas connecté --> piratage ?
    if (!(isset($_SESSION['user']))) {
        sessionExit();
    }

    $text = trim($_POST['txtCommentaire']);
    $erreurs = array();
    texteVerifie($text, 'Le texte du commentaire', $erreurs, LMAX_COMMENTAIRE);
    if (count($erreurs) > 0){
        return $erreurs;
    }

    // requête d'ajout dans la base de données
    $sql = 'INSERT INTO commentaire(coTexte, coAuteur, coDate, coArticle) VALUES ("' . bdProtegerEntree($co, $text)
        . '", "'. bdProtegerEntree($co, $_SESSION['user']['pseudo']) . '", '. date('YmdHi'). ",$id)";

    // envoi de la requête à la base de données
    bdSendRequest($co, $sql);
    return NULL;
}


/**
 *  Traitement d'une éventuelle demande de suppression d'un commentaire.
 *
 *  @param  mysqli  $co objet représentant la connexion au serveur MySQL
 *  @param  int     $id identifiant du commentaire à supprimer.
 *
 *  @return void
 */
function traitementSuppressionL(mysqli $co, int $id): void {

    if (!parametresControle('post', array('idCommentaire', 'btnSupprimer', 'idArticle'))) {
        sessionExit();
    }

    $coID = $_POST['idCommentaire'];
    if (! estEntier($coID) || $coID <= 0){
        sessionExit();
    }
    $coID = (int) $coID;

    if (!estEntier($_POST['idArticle']) || $_POST['idArticle'] != $id) { //piratage ?
        sessionExit();
    }

    // si l'utilisateur n'est pas connecté --> piratage ?
    if (!(isset($_SESSION['user']))) {
        sessionExit();
    }
    if ($_SESSION['user']['redacteur'] == 1) {
        // l'ID de l'article n'est normalement pas utile, mais on l'ajoute comme vérification supplémentaire.
        $sql = "DELETE FROM commentaire WHERE coID={$coID} AND coArticle={$id}";
    }
    else {
        $pseudo = bdProtegerEntree($co, $_SESSION['user']['pseudo']);
        $sql = "DELETE FROM commentaire WHERE coID={$coID} AND coArticle={$id} AND coAuteur='{$pseudo}'";
    }

    bdSendRequest($co, $sql);
}

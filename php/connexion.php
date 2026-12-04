<?php

require_once('./echo.php');
require_once('./bibli.php');

// bufferisation des sorties
ob_start();

// démarrage de la session
session_start();

// si l'utilisateur est déjà authentifié
if (isset($_SESSION['user'])){
    header ('location: ../index.php');
    exit();
}

// si formulaire soumis, vérification des infos de connexion
if (isset($_POST['btnConnexion'])) {
    $erreur = traitementConnexionL();
}
else{
    $erreur = false;
}

// génération de la page
affEntete('Connexion');

affContenuL($erreur);

affPied();

ob_end_flush();


/**
 * Contenu de la page : affichage du formulaire de connexion. 
 *
 * En absence de soumission, $erreur est égal à FALSE
 * Quand l'authentification échoue, $erreur est égal à TRUE  
 *
 *  @param bool    $erreur
 *
 *  @return void
 */
function affContenuL(bool $erreur): void {
    if ($erreur){
        $pseudo = htmlProtegerSortie($_POST['pseudo']);
        // conservation de la même valeur dans l'input de type hidden
        $source = $_POST['redirection'];

    }
    else{
        $pseudo = '';
        // $_SERVER['HTTP_REFERER'] n'est pas défini quand l'utilisateur saisit directement l'url
        // de la page dans la barre d'adresse ou quand la page est appelée suite à une redirection
        $source = isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : '../index.php';
    }
    
    echo
        '<main>',
        '<section>',
            '<h2>Formulaire de connexion</h2>',
            '<p>Pour vous identifier, remplissez le formulaire ci-dessous.</p>',            
            '<form action="connexion.php" method="post">',
                ($erreur ? '<p class="erreur">&Eacute;chec d\'authentification. Utilisateur inconnu ou mot de passe incorrect.</p>' : ''),
                '<table>',
                    '<tr>', 
                        '<td><label for="txtPseudo">Pseudo :</label></td>',
                        '<td><input type="text" name="pseudo" id="txtPseudo" value="', $pseudo, '"></td>', 
                    '</tr>',
                    '<tr>',
                        '<td><label for="txtPassword">Mot de passe :</label></td>',
                        '<td><input type="password" name="password" id="txtPassword"></td>',
                    '</tr>',
                    '<tr>',
                        '<td colspan="2">',
                            '<input type="submit" name="btnConnexion" value="Se connecter">',
                            '<input type="reset" value="Annuler">', 
                        '</td>',
                    '</tr>',
                '</table>',
                '<input type="hidden" name="redirection" value="', $source, '">', 
            '</form>',
            '<p>Pas encore inscrit ? N\'attendez pas, <a href="inscription.php">inscrivez-vous</a> !</p>', 
        '</section></main>';
}


/**
 *  Traitement d'une demande d'authentification 
 *
 *  @return true    si une erreur a eu lieu.
 */
function traitementConnexionL(): bool {
    
    if (! parametresControle('post', array('pseudo', 'password', 'btnConnexion', 'redirection'))){
        sessionExit();
    }
    
    if (strip_tags($_POST['redirection']) != $_POST['redirection']){
        sessionExit();
    }
    
    // ouverture de la connexion à la base 
    $co = bdConnect();
    
    // nettoyage des données saisies
    $pseudo = bdProtegerEntree($co, trim($_POST['pseudo']));            
    
    // création de la requête SQL
    $sql = "SELECT utPseudo, utPasse, utRedacteur FROM utilisateur WHERE utPseudo = '{$pseudo}'";

    // envoi de la requête
    $res = bdSendRequest($co, $sql);
    
    if ($res->num_rows == 0) {
        // libération des ressources
        $res->free();
        // fermeture de la connexion à la base de données
        $co->close();
        return true;
    }
    
    $tab = $res->fetch_assoc();
    
    // libération des ressources
    $res->free();

    // fermeture de la connexion à la base de données
    $co->close();
    
    // vérification du mot de passe 
    if (! password_verify($_POST['password'], $tab['utPasse'])) {
        return true; 
    }
    
    // enregistrement de la variable de session
    $_SESSION['user'] = array('pseudo' => $tab['utPseudo'], 'redacteur' => $tab['utRedacteur']);
    
    // redirection sur la page d'origine
    header("location: {$_POST['redirection']}");
    exit();
}

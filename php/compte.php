<?php

/* Architecture de la page (similaire à celle de la page edition.php) :
 * - étape 1 : vérification que l'utilisateur a le droit d'accéder à la page
 * - étape 2 : traitement des soumissions
 * - étape 3 : génération du code HTML de la page
 */

require_once('./echo.php');
require_once('./bibli.php');

// bufferisation des sorties
ob_start();

// démarrage de la session
session_start();

/*------------------------- Etape 1 ----------------------------------
---- vérification que l'utilisateur a le droit d'accéder à la page ---
=> requête SQL pour récupérer les infos de l'utilisateur
---------------------------------------------------------------------*/
sessionVerifie();

$co = bdConnect();

$pseudo = bdProtegerEntree($co, $_SESSION['user']['pseudo']);
$sql = "SELECT * FROM utilisateur WHERE utPseudo = '{$pseudo}'";

$res = bdSendRequest($co, $sql);

if ($res->num_rows == 0) { // ne devrait pas arriver, piratage ?
    $res->free();
    $co->close();
    sessionExit();
}

$infos = $res->fetch_assoc();

$res->free();

/*------------------------- Etape 2 -----------------------------------
-------------------- traitement des soumissions -----------------------
---------------------------------------------------------------------*/
if (isset($_POST['btnUpdate1'])) {
    $resultatInfos = traitementInfosL();
}
else{
    $resultatInfos = FALSE;
}

if (isset($_POST['btnUpdate2'])) {
    $resultatMdp = traitementMdpL();
}
else{
    $resultatMdp = FALSE;
}

// fermeture de la connexion à la base de données
$co->close();

/*------------------------- Etape 3 -----------------------------------
---------------------- génération de la page --------------------------
---------------------------------------------------------------------*/
//  
affEntete('Mon compte');

echo '<main>';

affInfosL($infos, $resultatInfos);

affMdpL($resultatMdp);

echo '</main>';

affPied();


ob_end_flush();


/**
 *  Affichage du formulaire de modification des infos de l'utilisateur
 *
 * En absence de soumission, $resultat est égal à FALSE
 * Si soumission du formulaire :
 * - en cas de modification réussie, $resultat est une chaîne non vide
 * - quand la demande de modification échoue, $resultat est un tableau de chaînes  
 *
 *  @param array                $infos infos de l'utilisateur récupérées en début du script (utilisées lors du 1er affichage)
 *  @param array|string|bool    $resultat un tableau de chaînes, une chaîne ou FALSE
 *
 *  @return void
 */
function affInfosL(array $infos, array|string|bool $resultat): void {
    
    if (isset($_POST['btnUpdate1'])){
        $nom = trim($_POST['nom']);
        $prenom = trim($_POST['prenom']);
        $email = trim($_POST['email']);
        $jour = (int)$_POST['jour'];
        $mois = (int)$_POST['mois'];
        $annee = (int)$_POST['annee'];
    }
    else{
        // 1er affichage
        $nom = $infos['utNom'];
        $prenom = $infos['utPrenom'];
        $email = $infos['utEmail'];
        $jour = (int) substr($infos['utDateNaissance'], -2);
        $mois = (int) substr($infos['utDateNaissance'], -4, 2);
        $annee = (int) substr($infos['utDateNaissance'], 0, -4);
    }
        
    echo
        '<section>',
            '<h2>Informations personnelles</h2>',
            '<p>Vous pouvez modifier les informations suivantes.</p>',            
            '<form action="compte.php" method="post">';
    
    affResultatSoumission($resultat); //n'affiche rien si pas de soumission

    echo '<table>',
            '<tr>', 
                '<td><label for="txtNom">Votre nom :</label></td>',
                '<td><input type="text" name="nom" id="txtNom" value="', htmlProtegerSortie($nom), '"></td>', 
            '</tr>',
            '<tr>', 
                '<td><label for="txtPrenom">Votre prénom :</label></td>',
                '<td><input type="text" name="prenom" id="txtPrenom" value="', htmlProtegerSortie($prenom), '"></td>', 
            '</tr>',
            '<tr>', 
                '<td>Votre date de naissance :</td>',
                '<td>';
    affListeNombre('jour', 1, 31, 1, $jour);
    affListeMois('mois', $mois);
    $anneeCourante = (int) date('Y');
    affListeNombre('annee', $anneeCourante - NB_ANNEE_DATE_NAISSANCE + 1, $anneeCourante, -1, $annee);
    echo '</td>', 
            '</tr>',
            '<tr>', 
                '<td><label for="txtEmail">Votre email :</label></td>',
                '<td><input type="email" name="email" id="txtEmail" value="', htmlProtegerSortie($email), '"></td>',
            '</tr>',        
            '<tr>',
                '<td colspan="2">',
                    '<input type="submit" name="btnUpdate1" value="Enregistrer">',
                    '<input type="reset" value="Réinitialiser">', 
                '</td>',
            '</tr>',
        '</table>',
        '</form>',
        '</section>';
}


/**
 *  Affichage du formulaire de changement de mot de passe
 *
 * En absence de soumission, $resultat est égal à FALSE
 * Si soumission du formulaire :
 * - en cas de modification réussie, $resultat est une chaîne non vide
 * - quand la demande de modification échoue, $resultat est un tableau de chaînes  
 *
 *  @param array|string|bool    $resultat un tableau de chaînes, une chaîne ou FALSE
 *
 *  @return void
 */
function affMdpL(array|string|bool $resultat): void {
 
    echo
        '<section>',
            '<h2>Authentification</h2>',
            '<p>Vous pouvez modifier votre mot de passe ci-dessous.</p>',            
            '<form action="compte.php" method="post">';
    
    affResultatSoumission($resultat); //n'affiche rien si pas de soumission

    echo '<table>',
            '<tr>',
                '<td><label for="txtPassword1">Choissiez un mot de passe :</label></td>',
                '<td><input type="password" name="passe1" id="txtPassword1"></td>',
            '</tr>',
            '<tr>',
                '<td><label for="txtPassword2">Répétez le mot de passe :</label></td>',
                '<td><input type="password" name="passe2" id="txtPassword2"></td>',
            '</tr>',
            '<tr>',
                '<td colspan="2">',
                    '<input type="submit" name="btnUpdate2" value="Enregistrer">',
                '</td>',
            '</tr>',

        '</table>',
        '</form>',
        '</section>';
}



/**
 *  Traitement d'une demande de modification des infos de l'utilisateur
 *
 *  @return array|string    un tableau de chaînes en cas d'erreur, une chaîne non vide sinon
 */
function traitementInfosL(): array|string {
    
    if (!parametresControle('post', array('btnUpdate1', 'nom', 'prenom', 'jour', 'mois', 'annee', 'email'))) {
        sessionExit();   
    }
    
    $erreurs = array();
    
    // vérification des noms et prénoms
    $nom = trim($_POST['nom']);
    $prenom = trim($_POST['prenom']);
    texteVerifie($nom, 'Le nom', $erreurs, LMAX_NOM);
    texteVerifie($prenom, 'Le prénom', $erreurs, LMAX_PRENOM);
    
    // vérification de la date
    if (! estEntier($_POST['jour']) || ! estEntre($_POST['jour'], 1, 31)){
        sessionExit();
    }
    if (! estEntier($_POST['mois']) || ! estEntre($_POST['mois'], 1, 12)){
        sessionExit();
    }
    $anneeCourante = (int) date('Y');
    if (! (estEntier($_POST['annee']) && estEntre($_POST['annee'], $anneeCourante  - NB_ANNEE_DATE_NAISSANCE + 1, $anneeCourante))){
		sessionExit();
	}
    $jour = (int)$_POST['jour'];
    $mois = (int)$_POST['mois'];
    $annee = (int)$_POST['annee'];
    if (!checkdate($mois, $jour, $annee)) {
        $erreurs[] = 'La date de naissance n\'est pas valide.';
    }
    else if (mktime(0,0,0,$mois,$jour,$annee + AGE_MINIMUM) > time()) {
        $erreurs[] = 'Vous devez avoir au moins ' .AGE_MINIMUM . ' ans pour vous inscrire.';
    }
    
    // vérification du format de l'adresse email
    $email = trim($_POST['email']);
    texteVerifie($email, 'L\'adresse email', $erreurs, LMAX_EMAIL);
    if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erreurs[] = 'L\'adresse email saisie n\'est pas dans un format valide.';
    }
    
    // si erreurs --> retour
    if (count($erreurs) > 0) {
        return $erreurs;   //===> FIN DE LA FONCTION
    }
    
    global $co;
    
    // vérification de l'existence de l'adresse mail
    $pseudo = bdProtegerEntree($co, $_SESSION['user']['pseudo']);
    // fait par principe, mais inutile ici car le pseudo ne contient que des caractères alphanumériques
    $email = bdProtegerEntree($co, $email);
    $sql = "SELECT utPseudo FROM utilisateur WHERE utEmail = '{$email}' AND utPseudo <> '{$pseudo}'";
    $res = bdSendRequest($co, $sql);
    if ($res->num_rows > 0) {
        $erreurs[] = 'Cette adresse email est déjà inscrite.';
        $res->free();
        return $erreurs;   //===> FIN DE LA FONCTION
    }
    $res->free();
    
    $nom = bdProtegerEntree($co, $nom);
    $prenom = bdProtegerEntree($co, $prenom);
    
    $dateNaissance = $annee*10000 + $mois*100 + $jour;
    
    $sql = "UPDATE utilisateur 
            SET utEmail = '{$email}', 
                utNom = '{$nom}', 
                utPrenom = '{$prenom}', 
                utDateNaissance = $dateNaissance
            WHERE utPseudo = '{$pseudo}'";
        
    bdSendRequest($co, $sql);
    
    return 'Les informations ont été mises à jour avec succès.';
}



/**
 *  Traitement d'une demande de modification du mot de passe
 *
 *  @return array|string    un tableau de chaînes en cas d'erreur, une chaîne non vide sinon
 */
function traitementMdpL(): array|string {
    
    if (!parametresControle('post', array('btnUpdate2', 'passe1', 'passe2'))) {
        sessionExit();
    }
    
    $erreurs = array();    
    
    $passe1 = $_POST['passe1'];
    $passe2 = $_POST['passe2'];
    
    // vérification des mots de passe vides
    if (empty($passe1) || empty($passe2)) {
        $erreurs[] = 'Les mots de passe ne doivent pas être vides.';
    }    
    // vérification des mots de passe identiques
    else if ($passe1 !== $passe2) {
        $erreurs[] = 'Les mots de passe doivent être identiques.';
    }

    // si erreurs --> retour
    if (count($erreurs) > 0) {
        return $erreurs;   
    }
    
    global $co;
    
    // calcul du hash du mot de passe pour enregistrement dans la base.
    $passe = password_hash($passe1, PASSWORD_DEFAULT);
    $passe = bdProtegerEntree($co, $passe);
    $pseudo = bdProtegerEntree($co, $_SESSION['user']['pseudo']);

    $sql = "UPDATE utilisateur 
            SET utPasse = '{$passe}'
            WHERE utPseudo = '{$pseudo}'";
        
    bdSendRequest($co, $sql);
    
    return 'Le mot de passe a été changé avec succès.';
}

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

// si formulaire soumis, traitement de la demande d'inscription
if (isset($_POST['btnInscription'])) {
    $erreurs = traitementInscriptionL();
}
else{
    $erreurs = FALSE;
}

// génération de la page
affEntete('Inscription');

affContenuL($erreurs);

affPied();

ob_end_flush();


/**
 * Contenu de la page : affichage du formulaire d'inscription
 *
 * En absence de soumission, $erreurs est égal à FALSE
 * Quand l'inscription échoue, $erreurs est un tableau de chaînes  
 *
 * @param array|bool    $erreurs
 *
 * @return void
 */
function affContenuL(array|bool $erreurs): void {
    
    if (isset($_POST['btnInscription'])){
        $pseudo = htmlProtegerSortie(trim($_POST['pseudo']));
        $nom = htmlProtegerSortie(trim($_POST['nom']));
        $prenom = htmlProtegerSortie(trim($_POST['prenom']));
        $email = htmlProtegerSortie(trim($_POST['email']));
        $jour = (int)$_POST['jour'];
        $mois = (int)$_POST['mois'];
        $annee = (int)$_POST['annee'];
    }
    else{
        $pseudo = $nom = $prenom = $email = '';
        $jour = $mois = 1;
        $annee = (int) date('Y');
    }
    
    echo
        '<main>',
        '<section>',
            '<h2>Formulaire d\'inscription</h2>',
            '<p>Pour vous inscrire, remplissez le formulaire ci-dessous.</p>',            
            '<form action="inscription.php" method="post">';
    
    //n'affiche rien si pas de soumission
    affResultatSoumission($erreurs, 'Les erreurs suivantes ont été relevées lors de votre inscription');
    
    echo '<table>',
            '<tr>', 
                '<td><label for="txtPseudo">Choisissez un pseudo :</label></td>',
                '<td><input type="text" name="pseudo" id="txtPseudo" value="', $pseudo, '"></td>', 
            '</tr>',
            '<tr>', 
                '<td><label for="txtNom">Votre nom :</label></td>',
                '<td><input type="text" name="nom" id="txtNom" value="', $nom, '"></td>', 
            '</tr>',
            '<tr>', 
                '<td><label for="txtPrenom">Votre prénom :</label></td>',
                '<td><input type="text" name="prenom" id="txtPrenom" value="', $prenom, '"></td>', 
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
                '<td><input type="email" name="email" id="txtEmail" value="', $email, '"></td>',
            '</tr>',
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
                    '<input type="submit" name="btnInscription" value="S\'inscrire">',
                    '<input type="reset" value="Réinitialiser">', 
                '</td>',
            '</tr>',
        '</table>',
        '</form>',
        '</section></main>';
}


/**
 *  Traitement d'une demande d'inscription. 
 *  
 *  Si l'inscription réussit, un nouvel enregistrement est ajouté dans la table utilisateur, 
 *  la variable de session $_SESSION['user'] est créée et l'utilisateur est redirigé vers la
 *  page index.php
 *
 *  @return array    un tableau contenant les erreurs s'il y en a
 */
function traitementInscriptionL(): array {
    
    if( !parametresControle('post', array('pseudo', 'nom', 'prenom', 'jour', 'mois', 'annee', 
                                              'passe1', 'passe2', 'email', 'btnInscription'))) {
        sessionExit();   
    }
    
    $erreurs = array();
    
    // vérification du pseudo
    $pseudo = trim($_POST['pseudo']);

    if (!preg_match('/^[[:alnum:]]{' . LMIN_PSEUDO . ',' . LMAX_PSEUDO . '}$/u',$pseudo)) {
        $erreurs[] = 'Le pseudo doit contenir entre '. LMIN_PSEUDO .' et '. LMAX_PSEUDO . ' caractères alphanumériques (lettres ou chiffres).';
    }
    
    // vérification des noms et prénoms
    $nom = trim($_POST['nom']);
    $prenom = trim($_POST['prenom']);
    texteVerifie($nom, 'Le nom', $erreurs, LMAX_NOM);
    texteVerifie($prenom, 'Le prénom', $erreurs, LMAX_PRENOM);
    
    // vérification de la date de naissance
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
    
    // vérification des mots de passe
    $passe1 = $_POST['passe1'];
    $passe2 = $_POST['passe2'];
    if (empty($passe1) || empty($passe2)) {
        $erreurs[] = 'Les mots de passe ne doivent pas être vides.';
    }
    else if ($passe1 !== $passe2) {
        $erreurs[] = 'Les mots de passe doivent être identiques.';
    }
    
    // si erreurs --> retour
    if (count($erreurs) > 0) {
        return $erreurs;   //===> FIN DE LA FONCTION
    }

    // on vérifie si le pseudo et l'adresse email ne sont pas encore utilisés que si tous les autres champs
    // sont valides car ces 2 dernières vérifications nécessitent une connexion au serveur de base de données
    // consommatrice de ressources système
    
    // ouverture de la connexion à la base 
    $co = bdConnect();
    
    // vérification de l'existence du pseudo ou de l'email
    $pseudoe = bdProtegerEntree($co, $pseudo); // fait par principe, mais inutile ici car on a déjà vérifié que le pseudo
                                            // ne contenait que des caractères alphanumériques
    $emaile = bdProtegerEntree($co, $email);

    /*$sql = "SELECT utPseudo, utEmail FROM utilisateur WHERE utPseudo = '{$pseudoe}' OR utEmail = '{$emaile}'";
    $res = bdSendRequest($co, $sql);

    while($tab = $res->fetch_assoc()) {
        if ($tab['utPseudo'] == $pseudo){
            $erreurs[] = 'Le pseudo choisi existe déjà.';
        }
        if ($tab['utEmail'] == $email){
            $erreurs[] = 'Cette adresse email est déjà inscrite.';
        }
    }
    if ($res->num_rows > 0){
        $erreurs[] = 'Debug : le pseudo ou l\'email sont déjà utilisés.';
    }*/
    /*
     * Le code ci-dessus pose des problèmes car le moteur de la base de données est insensible aux accents.
     * Par exemple, il considère que les chaînes 'éric' et 'eric' sont égales. En revanche, PHP est lui sensible
     * aux accents : il considère que les 2 chaînes sont différentes.
     */
    $sql = "SELECT 1 AS type, utPseudo AS notused FROM utilisateur WHERE utPseudo = '{$pseudoe}'
            UNION
            SELECT 2 AS type, utEmail AS notused FROM utilisateur WHERE utEmail = '{$emaile}'";
    $res = bdSendRequest($co, $sql);

    while($tab = $res->fetch_assoc()) {
        if ($tab['type'] == 1){
            $erreurs[] = 'Le pseudo choisi existe déjà.';
        }
        else {
            $erreurs[] = 'Cette adresse email est déjà inscrite.';
        }
    }
    $res->free();

    // si erreurs --> retour
    if (count($erreurs) > 0) {
        // fermeture de la connexion à la base de données
        $co->close();
        return $erreurs;   //===> FIN DE LA FONCTION
    }
    
    // calcul du hash du mot de passe pour enregistrement dans la base.
    $passe = password_hash($passe1, PASSWORD_DEFAULT);
    
    $passe = bdProtegerEntree($co, $passe);
    
    if ($mois < 10) {
        $mois = '0' . $mois;   
    }
    if ($jour < 10) {
        $jour = '0' . $jour;   
    }
    
    $nom = bdProtegerEntree($co, $nom);
    $prenom = bdProtegerEntree($co, $prenom);
    
    $sql = "INSERT INTO utilisateur(utPseudo, utPasse, utEmail, utNom, utPrenom, utDateNaissance) 
            VALUES ('{$pseudoe}','{$passe}','{$emaile}', '{$nom}', '{$prenom}', {$annee}{$mois}{$jour})";
        
    bdSendRequest($co, $sql);

    // fermeture de la connexion à la base de données
    $co->close();
    
    // enregistrement dans la variable de session du pseudo avant passage par la fonction proteger_entree()
    // car, d'une façon générale, celle-ci risque de rajouter des antislashs
    // Rappel : ici, elle ne rajoute jamais d'antislash car le pseudo ne peut contenir que des caractères alphanumériques
    $_SESSION['user'] = array('pseudo' => $pseudo, 'redacteur' => 0);
    
    // redirection sur la page index.php
    header('location: ../index.php');
    exit(); //===> Fin du script
}

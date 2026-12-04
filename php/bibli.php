<?php

/*********************************************************
 *        Bibliothèque de fonctions génériques
 *
 * Les régles de nommage sont les suivantes.
 * Les noms des fonctions respectent la notation camel case.
 *
 * Ils commencent en général par un terme définisant le "domaine" de la fonction :
 *  aff   la fonction affiche du code html / texte destiné au navigateur
 *  html  la fonction renvoie du code html / texte
 *  bd    la fonction gère la base de données
 *
 * Les fonctions qui ne sont utilisés que dans un seul script
 * sont définies dans le script et les noms de ces fonctions se
 * sont suffixées avec la lettre 'L'.
 *
 *********************************************************/

//___________________________________________________________________
 /**
 * Arrêt du script si erreur de base de données
 *
 * Affichage d'un message d'erreur, puis arrêt du script
 * Fonction appelée quand une erreur 'base de données' se produit :
 *      - lors de la phase de connexion au serveur MySQL
 *      - ou lorsque l'envoi d'une requête échoue
 *
 * @param array    $err    Informations utiles pour le débogage
 *
 * @return void
 */
function bdErreurExit(array $err):void {
    ob_end_clean(); // Suppression de tout ce qui a pu être déja généré

    echo    '<!DOCTYPE html><html lang="fr"><head><meta charset="UTF-8">',
            '<title>Erreur',
            IS_DEV ? ' base de données': '', '</title>',
            '</head><body>';
    if (IS_DEV){
        // Affichage de toutes les infos contenues dans $err
        echo    '<h4>', $err['titre'], '</h4>',
                '<pre>',
                    '<strong>Erreur mysqli</strong> : ',  $err['code'], "\n",
                    $err['message'], "\n";
        if (isset($err['autres'])){
            echo "\n";
            foreach($err['autres'] as $cle => $valeur){
                echo    '<strong>', $cle, '</strong> :', "\n", $valeur, "\n";
            }
        }
        echo    "\n",'<strong>Pile des appels de fonctions :</strong>', "\n", $err['appels'],
                '</pre>';
    }
    else {
        echo 'Une erreur s\'est produite';
    }

    echo    '</body></html>';

    if (! IS_DEV){
        // Mémorisation des erreurs dans un fichier de log
        $fichier = @fopen('error.log', 'a');
        if($fichier){
            fwrite($fichier, '['.date('d/m/Y').' '.date('H:i:s')."]\n");
            fwrite($fichier, $err['titre']."\n");
            fwrite($fichier, "Erreur mysqli : {$err['code']}\n");
            fwrite($fichier, "{$err['message']}\n");
            if (isset($err['autres'])){
                foreach($err['autres'] as $cle => $valeur){
                    fwrite($fichier,"{$cle} :\n{$valeur}\n");
                }
            }
            fwrite($fichier,"Pile des appels de fonctions :\n");
            fwrite($fichier, "{$err['appels']}\n\n");
            fclose($fichier);
        }
    }
    exit(1);        // ==> ARRET DU SCRIPT
}


//____________________________________________________________________________
/**
 *  Ouverture de la connexion à la base de données en gérant les erreurs.
 *
 *  En cas d'erreur de connexion, une page "propre" avec un message d'erreur
 *  adéquat est affiché ET le script est arrêté.
 *
 *  @return mysqli  objet connecteur à la base de données
 */
function bdConnect(): mysqli {
    // pour forcer la levée de l'exception mysqli_sql_exception
    // si la connexion échoue
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    try{
        $conn = mysqli_connect(BD_SERVER, BD_USER, BD_PASS, BD_NAME);
    }
    catch(mysqli_sql_exception $e){
        $err['titre'] = 'Erreur de connexion';
        $err['code'] = $e->getCode();
        // $e->getMessage() est encodée en ISO-8859-1, il faut la convertir en UTF-8
        $err['message'] = mb_convert_encoding($e->getMessage(), 'UTF-8', 'ISO-8859-1');
        $err['appels'] = $e->getTraceAsString(); //Pile d'appels
        $err['autres'] = array('Paramètres' =>   'BD_SERVER : '. BD_SERVER
                                                    ."\n".'BD_USER : '. BD_USER
                                                    ."\n".'BD_PASS : '. BD_PASS
                                                    ."\n".'BD_NAME : '. BD_NAME);
        bdErreurExit($err); // ==> ARRET DU SCRIPT
    }
    try{
        //mysqli_set_charset() définit le jeu de caractères par défaut à utiliser lors de l'envoi
        //de données depuis et vers le serveur de base de données.
        mysqli_set_charset($conn, 'utf8');
        return $conn;     // ===> Sortie connexion OK
    }
    catch(mysqli_sql_exception $e){
        $err['titre'] = 'Erreur lors de la définition du charset';
        $err['code'] = $e->getCode();
        $err['message'] = mb_convert_encoding($e->getMessage(), 'UTF-8', 'ISO-8859-1');
        $err['appels'] = $e->getTraceAsString();
        bdErreurExit($err); // ==> ARRET DU SCRIPT
    }
}


//____________________________________________________________________________
/**
 * Envoie une requête SQL au serveur de BdD en gérant les erreurs.
 *
 * En cas d'erreur, une page propre avec un message d'erreur est affichée et le
 * script est arrêté. Si l'envoi de la requête réussit, cette fonction renvoie :
 *      - un objet de type mysqli_result dans le cas d'une requête SELECT
 *      - true dans le cas d'une requête INSERT, DELETE ou UPDATE
 *
 * @param   mysqli              $bd     Objet connecteur sur la base de données
 * @param   string              $sql    Requête SQL
 *
 * @return  mysqli_result|bool          Résultat de la requête
 */
function bdSendRequest(mysqli $bd, string $sql): mysqli_result|bool {
    try{
        return mysqli_query($bd, $sql);
    }
    catch(mysqli_sql_exception $e){
        $err['titre'] = 'Erreur de requête';
        $err['code'] = $e->getCode();
        $err['message'] = $e->getMessage();
        $err['appels'] = $e->getTraceAsString();
        $err['autres'] = array('Requête' => $sql);
        bdErreurExit($err);    // ==> ARRET DU SCRIPT
    }
}


//___________________________________________________________________
/**
 *  Protection des sorties (code HTML généré à destination du client).
 *
 *  Fonction à appeler pour toutes les chaines provenant de :
 *      - de saisies de l'utilisateur (formulaires)
 *      - de la bdD
 *  Permet de se protéger contre les attaques XSS (Cross site scripting)
 *  Convertit tous les caractères éligibles en entités HTML, notamment :
 *      - les caractères ayant une signification spéciales en HTML (<, >, ...)
 *      - les caractères accentués
 *
 *  Si on lui transmet un tableau, la fonction renvoie un tableau où toutes les chaines
 *  qu'il contient sont protégées, les autres données du tableau ne sont pas modifiées.
 *
 * @param  array|string  $content   la chaine à protéger ou un tableau contenant des chaines à protéger
 *
 * @return array|string             la chaîne protégée ou le tableau
 */
function htmlProtegerSortie(array|string $content): array|string {
    if (is_array($content)) {
        foreach ($content as &$value) {
            if (is_array($value) || is_string($value)){
                $value = htmlProtegerSortie($value);
            }
        }
        unset ($value); // à ne pas oublier (de façon générale)
        return $content;
    }
    // $content est de type string
    return htmlentities($content, ENT_QUOTES, encoding:'UTF-8');
}


//___________________________________________________________________
/**
 *  Protection des entrées (chaînes envoyées au serveur MySQL)
 *
 * Avant insertion dans une requête SQL, certains caractères spéciaux doivent être échappés (", ', ...).
 * Toutes les chaines de caractères provenant de saisies de l'utilisateur doivent être protégées
 * en utilisant la fonction mysqli_real_escape_string() (si elle est disponible)
 * Cette dernière fonction :
 * - protège les caractères spéciaux d'une chaîne (en particulier les guillemets)
 * - permet de se protéger contre les attaques de type injections SQL.
 *
 *  Si on lui transmet un tableau, la fonction renvoie un tableau où toutes les chaines
 *  qu'il contient sont protégées, les autres données du tableau ne sont pas modifiées.
 *
 *   @param    mysqli         $bd         l'objet représantant la connexion au serveur MySQL
 *   @param    array|string   $content    la chaine à protéger ou un tableau contenant des chaines à protéger
 *
 *   @return   array|string               la chaîne protégée ou le tableau
*/
function bdProtegerEntree(mysqli $bd, array|string $content): array|string {
    if (is_array($content)) {
        foreach ($content as &$value) {
            if (is_array($value) || is_string($value)){
                $value = bdProtegerEntree($bd,$value);
            }
        }
        unset ($value); // à ne pas oublier (de façon générale)
        return $content;
    }
    // $content est de type string
    if (function_exists('mysqli_real_escape_string')) {
        return mysqli_real_escape_string($bd, $content);
    }
    if (function_exists('mysqli_escape_string')) {
        return mysqli_escape_string($bd, $content);
    }
    return addslashes($content);
}


//___________________________________________________________________
/**
 * Teste si une valeur est une valeur entière
 *
 * @param   mixed    $x  valeur à tester
 *
 * @return  bool     true si entier, false sinon
 */
function estEntier(mixed $x):bool {
    return is_numeric($x) && ($x == (int) $x);
}


//___________________________________________________________________
// Clé de chiffrement et de hachage encodées en Base64
define('CLE_CHIFFREMENT', 'O3ktOCHd8rtJ+wsatSnfqg==');
define('CLE_HACHAGE', 'TEY1GGeYd/Wwhyv13qyAcDChsF4qsrRfRLSwgcotbwM=');


//___________________________________________________________________
/**
 * Chiffre une valeur pour la passer dans une URL.
 *
 * @param  string   $val	La valeur à chiffrer
 *
 * @return string	La valeur chiffrée encodée URL
 */
function chiffreSigneURL(string $val) : string {
    // -- longueur du vecteur d'initialisation
    $ivlen = openssl_cipher_iv_length($cipher='AES-128-CBC');
    // -- génération du vecteur d'initialisation
    $iv = openssl_random_pseudo_bytes($ivlen);
    // -- chiffrement de $val
    $x = openssl_encrypt($val, $cipher, base64_decode(CLE_CHIFFREMENT), OPENSSL_RAW_DATA, $iv);
    // -- calcul de la signature de la valeur chiffrée
    $hmac = hash_hmac('sha256', $x, base64_decode(CLE_HACHAGE), true);
    $sha2len = 32;
    $x = substr($hmac, 0, $sha2len/2).$iv.$x.substr($hmac, $sha2len/2);
    $x = base64_encode($x);
    return urlencode($x);
}


//___________________________________________________________________
/**
 * Déchiffre une valeur chiffrée avec la chiffreSigneURL()
 *
 * @param  string	     $x	La valeur à déchiffrer
 *
 * @return string|false	 La valeur déchiffrée ou false si erreur
 */
function dechiffreSigneURL(string $x) : string|false {
    $ivlen = openssl_cipher_iv_length($cipher='AES-128-CBC');
    $x = base64_decode($x);
    $sha2len=32;
    $hmac = substr($x, 0, $sha2len/2).substr($x, -$sha2len/2);
    $iv = substr($x, $sha2len/2, $ivlen);
    $x = substr($x, $sha2len/2 + $ivlen, -$sha2len/2);
    // calcul de  la signature de la chaine chiffrée reçue
    $hmacCalc = hash_hmac('sha256', $x, base64_decode(CLE_HACHAGE), true);
    if (! hash_equals($hmac, $hmacCalc)){
        return false;
    }
    return openssl_decrypt($x, $cipher, base64_decode(CLE_CHIFFREMENT), OPENSSL_RAW_DATA, $iv);
}


//___________________________________________________________________
/**
 * Contrôle des clés présentes dans les tableaux $_GET ou $_POST - piratage ?
 *
 * Soit $x l'ensemble des clés contenues dans $_GET ou $_POST
 * L'ensemble des clés obligatoires doit être inclus dans $x.
 * De même $x doit être inclus dans l'ensemble des clés autorisées,
 * formé par l'union de l'ensemble des clés facultatives et de
 * l'ensemble des clés obligatoires. Si ces 2 conditions sont
 * vraies, la fonction renvoie true, sinon, elle renvoie false.
 * Dit autrement, la fonction renvoie false si une clé obligatoire
 * est absente ou si une clé non autorisée est présente; elle
 * renvoie true si "tout va bien"
 *
 * @param string    $tabGlobal 'post' ou 'get'
 * @param array     $clesObligatoires tableau contenant les clés
 *                  qui doivent obligatoirement être présentes
 * @param array     $clesFacultatives tableau contenant
 *                  les clés facultatives
 *
 * @return bool     true si les paramètres sont corrects, false sinon
 */
function parametresControle(string $tabGlobal, array $clesObligatoires, array $clesFacultatives = []): bool{
    $x = strtolower($tabGlobal) == 'post' ? $_POST : $_GET;

    $x = array_keys($x);
    // $clesObligatoires doit être inclus dans $x
    if (count(array_diff($clesObligatoires, $x)) > 0){
        return false;
    }
    // $x doit être inclus dans
    // $clesObligatoires Union $clesFacultatives
    if (count(array_diff($x, array_merge($clesObligatoires, $clesFacultatives))) > 0){
        return false;
    }
    return true;
}


//___________________________________________________________________
/**
 * Renvoie un tableau contenant le nom des mois (utile pour certains affichages)
 *
 * @return array     Tableau à indices numériques contenant les noms des mois
 */
function getTableauMois() : array {
    return array('Janvier', 'Février', 'Mars', 'Avril', 'Mai', 'Juin', 'Juillet', 'Août', 'Septembre', 'Octobre', 'Novembre', 'Décembre');
}


/*** Fonctions utiles pour le devoir 2 ***/


//___________________________________________________________________
/**
 * Teste si un entier est compris entre 2 autres
 *
 * Les bornes $min et $max sont incluses.
 *
 * @param   int    $x  valeur à tester
 * @param   int    $min  valeur minimale
 * @param   int    $max  valeur maximale
 *
 * @return  bool   true si $min <= $x <= $max
 */
function estEntre(int $x, int $min, int $max):bool {
    return ($x >= $min) && ($x <= $max);
}


//___________________________________________________________________
/**
 * Créé une liste déroulante à partir des options passées en paramètres.
 *
 * @param string     $nom       Le nom de la liste déroulante
 * @param array      $options   Un tableau associatif donnant la liste des options sous la forme valeur => libelle
 * @param string     $default   La valeur qui doit être sélectionnée par défaut.
 *
 * @return void
 */
function affListe(string $nom, array $options, string $defaut): void {
    echo '<select name="', $nom, '">';
    foreach ($options as $valeur => $libelle) {
        echo '<option value="', $valeur, '"', (($defaut == $valeur) ? ' selected' : '') ,'>', $libelle, '</option>';
    }
    echo '</select>';
}


//___________________________________________________________________
/**
 * Créé une liste déroulante d'une suite de nombre à partir des options passées en paramètres.
 *
 * @param string     $nom       Le nom de la liste déroulante
 * @param int        $min       La valeur minimale de la liste
 * @param int        $max       La valeur maximale de la liste
 * @param int        $pas       La pas d'itération (si positif, énumération croissante, sinon décroissante)
 * @param int        $default   La valeur qui doit être sélectionnée par défaut.
 *
 * @return void
 */
function affListeNombre(string $nom, int $min, int $max, int $pas, int $defaut): void {
    echo '<select name="', $nom, '">';
    if ($pas > 0) {
        for ($i=$min; $i <= $max; $i += $pas) {
            echo '<option value="', $i, '"', (($defaut == $i) ? ' selected' : '') ,'>', $i, '</option>';
        }
    }
    else {
        for ($i=$max; $i >= $min; $i += $pas) {
            echo '<option value="', $i, '"', (($defaut == $i) ? ' selected' : '') ,'>', $i, '</option>';
        }
    }
    echo '</select>';
}


//___________________________________________________________________
/**
 * Affiche une liste déroulante représentant les 12 mois de l'année
 *
 * @param string    $nom      Le nom de la liste déroulante (valeur de l'attribut name)
 * @param int       $defaut   Le mois qui doit être sélectionné par défaut (1 pour janvier)
 *
 * @return void
 */
function affListeMois(string $nom, int $defaut): void {
    $mois = getTableauMois();
    $m = array();
    foreach ($mois as $k => $v) {
        $m[$k+1] = mb_strtolower($v, encoding:'UTF-8');
    }
    affListe($nom, $m, $defaut);
}

<?php
require 'gdt/gautentificationf5.php';
require_once '/data/dataweb/GoelandWeb/webservice/employe/clCNWSEmployeSecurite.php';
require_once 'gdt/cldbgoeland.php';
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers:  *");
header("Access-Control-Allow-Methods:  POST");
$idCaller = 0;
if (array_key_exists('empid', $_SESSION)) {
    $idCaller = $_SESSION['empid'];
}
$messageErreur = '';
if ($idCaller > 0) {
    $pseudoWSEmployeSecurite = new CNWSEmployeSecurite();
    if ($pseudoWSEmployeSecurite->isInGroupe($idCaller, 'GoelandManager')) {
        $jsonData = file_get_contents('php://input');
        if ($oData = json_decode($jsonData, false)) {
            $idActeurSource = $oData->idacteursource;
            $idActeurCible = $oData->idacteurcible;
            if (preg_match('/^[0-9]{1,10}$/', $idActeurSource)
                && preg_match('/^[0-9]{1,10}$/', $idActeurCible)) {
                $dbgo = new DBGoeland();
                $sSql = "cn_acteur_roles_transfert $idCaller, $idActeurSource, $idActeurCible,'transfert'";
                $dbgo->queryRetJson($sSql, 'w');
                $sJson = $dbgo->resString;
                unset($dbgo);
                echo $sJson;
            } else {
                $messageErreur = "IDENTIFIANTS ACTEUR INVALIDE";
            }
        }  else {
            $messageErreur = "DONNEES JSON INVALIDES";
        }
    } else {
        $messageErreur = "UTILISATEUR NON AUTORISE (GoelandManager)";
    }
} else {
    $messageErreur = "UTILISATEUR NON IDENTIFIE";
}
if ($messageErreur != '') {
    echo '[{"message_erreur" : "' . $messageErreur . '"}]';
}
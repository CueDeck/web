<?php
namespace config;

class Validation {

    static function val_action($action) {

        if (!isset($action)) {
            throw new \Exception('pas d\'action');
            //on pourrait aussi utiliser
            //$action = $_GET['action'] ?? 'no';
            // This is equivalent to:
            //$action =  if (isset($_GET['action'])) $action=$_GET['action']  else $action='no';
        }
    }

    static function val_formDevice(string &$model, string &$brand, string &$type, int &$address, array &$dVueError) {
        if ($model != filter_var($model, FILTER_SANITIZE_FULL_SPECIAL_CHARS)) {
            $dVueError[] = "code injection attempt : Enter a valid model name";
        }

        if ($brand != filter_var($brand, FILTER_SANITIZE_FULL_SPECIAL_CHARS)) {
            $dVueError[] = "code injection attempt : Enter a valid brand name";
        }

        if ($type != filter_var($type, FILTER_SANITIZE_FULL_SPECIAL_CHARS)) {
            $dVueError[] = "code injection attempt : Enter a valid type";
        }

        if($type == "")
        {
            $type = NULL;
        }

        if (!isset($address) || !filter_var($address, FILTER_VALIDATE_INT)) {
            $address=NULL;
        }
    }

    static function val_formScene(string &$nom, int &$duree, int &$fadeIn, int &$fadeOut, int &$intensite, array &$dVueErreur) {

        if ($nom != filter_var($nom, FILTER_SANITIZE_FULL_SPECIAL_CHARS))
        {
            $dVueErreur[] =	"tentative d'injection de code (attaque sécurité)";
        }

        if (!isset($duree)||!filter_var($duree, FILTER_VALIDATE_INT)) {
            $duree=0;
        }
        if (!isset($fadeIn)||!filter_var($fadeIn, FILTER_VALIDATE_INT)) {
            $fadeIn=0;
        }
        if (!isset($fadeOut)||!filter_var($fadeOut, FILTER_VALIDATE_INT)) {
            $fadeOut=0;
        }
        if (!isset($intensite)||!filter_var($intensite, FILTER_VALIDATE_INT)) {
            $intensite=255;
        }

    }

    static function val_formConf(int &$scene, int &$canal, int &$value, array &$vueError){
        if (!isset($scene)||!filter_var($scene, FILTER_VALIDATE_INT)){
            $vueError[] = "Seulement des nombres sont acceptés dans ce champs !!";
        }
        if (!isset($canal)||!filter_var($canal, FILTER_VALIDATE_INT)){
            $vueError[] = "Seulement des nombres sont acceptés dans ce champs !!";
        }
        if (!isset($value)||!filter_var($value, FILTER_VALIDATE_INT)){
            $vueError[] = "Seulement des nombres sont acceptés dans ce champs !!";
        }
    }

    static function val_formConfInteger(int &$canal, int &$value, array &$cVueError){
        if (!isset($canal)||!filter_var($canal, FILTER_VALIDATE_INT)){
            $cVueError[] = "Seulement des nombres sont acceptés dans ce champs !!";
        }
        if (!isset($value)||!filter_var($value, FILTER_VALIDATE_INT)){
            $cVueError[] = "Seulement des nombres sont acceptés dans ce champs !!";
        }
    }

    static function val_idScene(int &$id, array &$dVueErreur){
        if (!filter_var($id, FILTER_VALIDATE_INT)){
            $dVueErreur[] = "tentative d'injection de code (attaque sécurité)";
        }
    }

    static function val_formChannels(int &$numChannels, array &$channelTypes, array &$channelTechnical, array &$dVueError) {
        ### Validation du nombre de channels
        if ($numChannels < 0 || $numChannels > 33) {
            $dVueError[] = "Number of channels must be between 0 and 32";
            $numChannels = 0;
            return;
        }

        ### Validation des types de channels avec les constantes
        for ($i = 0; $i < $numChannels; $i++) {
            if (!isset($channelTypes[$i]) || !in_array($channelTypes[$i], \entities\Channel::VALID_TYPES)) {
                $dVueError[] = "Invalid channel type for channel " . ($i + 1);
                $channelTypes[$i] = \entities\Channel::TYPE_R; // valeur par défaut : Rouge
            }
        }

        ### Validation des valeurs technical (boolean)
        for ($i = 0; $i < $numChannels; $i++) {
            $channelTechnical[$i] = isset($channelTechnical[$i]) && $channelTechnical[$i] == '1';
        }
    }

    static function val_swapChannels(int &$deviceId, int &$channel1Num, int &$channel2Num, array &$dVueError) {
        ### Validation du deviceId
        if (!isset($deviceId) || !filter_var($deviceId, FILTER_VALIDATE_INT) || $deviceId <= 0) {
            $dVueError[] = "ID de device invalide";
        }

        ### Validation du numéro du channel 1
        if (!isset($channel1Num) || !filter_var($channel1Num, FILTER_VALIDATE_INT) || $channel1Num <= 0) {
            $dVueError[] = "Numéro de channel 1 invalide";
        }

        ### Validation du numéro du channel 2
        if (!isset($channel2Num) || !filter_var($channel2Num, FILTER_VALIDATE_INT) || $channel2Num <= 0) {
            $dVueError[] = "Numéro de channel 2 invalide";
        }

        ### Validation que les deux channels sont différents
        if (isset($channel1Num) && isset($channel2Num) && $channel1Num === $channel2Num) {
            $dVueError[] = "Impossible d'échanger un channel avec lui-même";
        }
    }

    public static function sanitize(&$value, $rule, array &$dVueErreur = []) {
        switch ($rule) {
            case 'string':
                if($value != filter_var($value, FILTER_SANITIZE_FULL_SPECIAL_CHARS)) {
                    $dVueErreur[] = "code injection attempt : Enter a valid string";
                }
                break;
            case 'email':
                if($value != filter_var($value, FILTER_SANITIZE_EMAIL)) {
                    $dVueErreur[] = "code injection attempt : Enter a valid email";
                }
                break;
            case 'int':
                if($value != filter_var($value, FILTER_SANITIZE_NUMBER_INT)) {
                    $dVueErreur[] = "code injection attempt : Enter a valid integer";
                }
                break;
            default:
                break;
        }
    }

}
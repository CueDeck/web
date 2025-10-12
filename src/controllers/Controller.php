<?php
namespace controller;

use models\DeviceModel;
use models\SequenceModel;

class Controller
{
    public function __construct() {
        global $twig;
        session_start();

        $dVueError = [];

        try {
            $action = $_REQUEST['action'] ?? null;

            switch ($action) {
                case null:
                    // $this->showDevices();
                    // $this->showListSequence();
                    $this->goToAddSequence();
                    break;
                
                    case 'addSequence':
                        $this->addSequence();

                default:
                    $dVueError[] = 'Erreur';
                    echo $twig->render();
            }
        } catch (PDOexection $e){
            $dVueError[] = 'Erreur BDD';
        } catch (Exception $e2){
            $dVueError[] = 'Erreur';
            echo $twig->render('er', ['dVueError' => $dVueError]);
        }
        exit(0);
    }
    public function showDevices(): void
    {
        global $twig;
        $model = new DeviceModel();
        echo $twig->render('DeviceView.html', [
            'devices' => $model->getAllDevices()
        ]);
         // Call the view
    }


    /**
     * 
     */
    public function showListSequence(): void
    {
        global $twig;
        $model = new SequenceModel();
        echo $twig->render('ListSequenceView.html', [
            'sequences' => $model->getAllSequence()
        ]);
         // Call the view
    }

    public function addSequence(): void
    {
        $name = $_POST['name'] ?? null;
        var_dump($name);
        echo "</br>";
        $model = new SequenceModel();
        $model->addSequence($name);
        // validation
        $this->showListSequence();
        
    }

    public function goToAddSequence(): void
    {
        global $twig;
        echo $twig->render('AddSequenceView.html');
         // Call the view
    }
}
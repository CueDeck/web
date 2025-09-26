<?php

namespace Controller;

use Model\DeviceModel;

class DeviceController
{
    public function __construct() {
        $action = $_REQUEST['action'] ?? null;

        switch ($action) {
            case null:
                $this->showDevices();
                break;
            default:
                $this->error();
        }
    }

    public function showDevices(): void
    {
        global $twig;
        $model = new deviceModel();
        $devices = $model->getAllDevices();
        echo $twig->render('DeviceView.html', ['dView' => $devices]); // Call the view
    }

    function error(): void
    {
        // Call the error view
    }
}
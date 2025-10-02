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
        $model = new deviceModel();
        $devices = $model->getAllDevices();
        // Call the view
    }

    function error(): void
    {
        // Call the error view
    }
}
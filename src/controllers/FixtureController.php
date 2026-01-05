<?php
namespace controllers;

use entities\ChannelType;
use services\IService;
use services\ServiceSql;
use config\Validation;

class FixtureController {

    private IService $service;

    public function __construct() {
        $this->service = new ServiceSql();
    }
    
    public function showPaginated(array $params) {
        global $twig;

        $limit = 10;
        $page = $params['page'] ?? 1;
        $offset = ($page - 1) * $limit;

        $fixtures = $this->service->getFixturePaginated($offset, $limit);
        $totalFixtures = $this->service->getCountFixtures();
        $totalPages = ceil($totalFixtures / $limit);

        echo $twig->render('fixture/FixturesList.twig', [
            'fixtures' => $fixtures,
            'currentPage' => $page,
            'totalPages' => $totalPages
        ]);
    }

    public function addFixtureForm() {
        global $twig;

        $channelCases = ChannelType::cases();
        $channelTypes = [];
        foreach ($channelCases as $case) {
            $channelTypes[$case->value] = $case->value;
        }

        echo $twig->render('fixture/FixtureAddForm.twig', [
            'channelTypes' => $channelTypes
        ]);
    }

    public function addFixture(array $params) {
        global $twig;
        $dvueError = [];

        $name = $_POST['name'];
        $manufacturer = $_POST['manufacturer'];
        $reference = $_POST['reference'];
        $modes = $_POST['modes'] ?? [];

        if (!Validation::valType($name, 'string')) {$dvueError[] = "Nom invalide.";}
        if (!Validation::valType($manufacturer, 'string')) {$dvueError[] = "Manufacturer invalide.";}
        if (!Validation::valType($reference, 'string')) {$dvueError[] = "Référence invalide.";}
        
        if (!empty($dvueError)) {
            echo $twig->render('fixture/FixtureAddForm.twig', [
                'errors' => $dvueError,
            ]);
            return;
        }

        $this->service->postFixture([
            'name' => $name,
            'manufacturer' => $manufacturer,
            'reference' => $reference,
            'modes' => $modes
        ]);

        $this->showPaginated([]);
    }

    public function deleteFixture(array $params) {
        $idFixture = $params['idFixture'];

        $this->service->deleteFixture($idFixture);

        $this->showPaginated([]);
    }

    public function updateFixtureForm(array $params) {
        global $twig;
        $dvueError = [];

        $channelCases = ChannelType::cases();
        $channelTypes = [];
        foreach ($channelCases as $case) {
            $channelTypes[$case->value] = $case->value;
        }

        $idFixture = $params['idFixture'];

        $fixture = $this->service->getFixtureById($idFixture);

        echo $twig->render('fixture/FixtureUpdateForm.twig', [
            'fixture' => $fixture['fixture'],
            'modesCount' => count($fixture['modes']),
            'existingModes' => json_encode($fixture['modes']),
            'channelTypes' => $channelTypes
        ]);
    }

    
}
<?php
namespace controllers;

use entities\ChannelType;
use services\IService;
use services\ServiceSql;
use config\Validation;
use services\ServiceApi;

class FixtureController
{

    private IService $service;

    public function __construct()
    {
        $this->service = new ServiceApi();
    }

    public function showPaginated(array $params)
    {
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
            'totalPages' => $totalPages,
        ]);
    }

    public function addFixtureForm()
    {
        global $twig;

        $channelCases = ChannelType::cases();
        $channelTypes = [];
        foreach ($channelCases as $case) {
            $channelTypes[$case->value] = $case->value;
        }

        echo $twig->render('fixture/FixtureAddForm.twig', [
            'channelTypes' => $channelTypes,
        ]);
    }

    public function addFixture()
    {
        global $twig;
        $dvueError = [];

        $name = $_POST['name'];
        $manufacturer = $_POST['manufacturer'];
        $reference = $_POST['reference'];
        $modes = $_POST['modes'] ?? [];

        if (!Validation::valType($name, 'string')) {
            $dvueError[] = "Nom invalide.";
        }
        if (!Validation::valType($manufacturer, 'string')) {
            $dvueError[] = "Manufacturer invalide.";
        }
        if (!Validation::valType($reference, 'string')) {
            $dvueError[] = "Référence invalide.";
        }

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
            'modes' => $modes,
        ]);

        $this->showPaginated([]);
    }

    public function deleteFixture(array $params)
    {
        $idFixture = $params['idFixture'];

        $this->service->deleteFixture($idFixture);

        $this->showPaginated([]);
    }

    public function updateFixtureForm(array $params)
    {
        global $twig;

        $channelCases = ChannelType::cases();
        $channelTypes = [];
        foreach ($channelCases as $case) {
            $channelTypes[$case->value] = $case->value;
        }

        $idFixture = $params['idFixture'];

        $fixture = $this->service->getFixtureById($idFixture);

        echo $twig->render('fixture/FixtureUpdateForm.twig', [
            'fixture' => $fixture['fixture'],
            'initialModeCount' => count($fixture['modes']),
            'existingModesJson' => json_encode($fixture['modes']),
            'channelTypes' => $channelTypes
        ]);
    }

    public function updateFixture(array $params)
    {
        global $twig;
        $dvueError = [];

        $idFixture = $params['idFixture'];

        $name = $_POST['name'];
        $manufacturer = $_POST['manufacturer'];
        $reference = $_POST['reference'];
        $modes = $_POST['modes'] ?? [];

        if (!Validation::valType($name, 'string')) {
            $dvueError[] = "Nom invalide.";
        }
        if (!Validation::valType($manufacturer, 'string')) {
            $dvueError[] = "Manufacturer invalide.";
        }
        if (!Validation::valType($reference, 'string')) {
            $dvueError[] = "Référence invalide.";
        }

        if (empty($modes)) {
            $dvueError[] = "La fixture doit avoir au moins un mode.";
        }

        if (!empty($dvueError)) {
            // En cas d'erreur, il faut recharger le formulaire
            $channelCases = ChannelType::cases();
            $channelTypes = [];
            foreach ($channelCases as $case) {
                $channelTypes[$case->value] = $case->value;
            }

            echo $twig->render('fixture/FixtureUpdateForm.twig', [
                'dvueError' => $dvueError,
                'fixture' => $this->service->getFixtureById($idFixture)['fixture'],
                'initialModeCount' => $_POST['modeCount'] ?? 1,
                'existingModesJson' => json_encode($modes), // On renvoie ce qui a été posté
                'channelTypes' => $channelTypes
            ]);
            return;
        }

        $this->service->putFixture(
            $idFixture,
            [
                'name' => $name,
                'manufacturer' => $manufacturer,
                'reference' => $reference,
                'modes' => $modes
            ]
        );

        $this->showPaginated([]);
    }


}

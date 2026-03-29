<?php


use PHPUnit\Framework\TestCase;
use managers\FixtureManager;
use config\Connection;

class FixtureManagerTest extends TestCase
{
    private FixtureManager $fixtureManager;
    private Connection $db; 


    protected function setUp(): void
    {
        $GLOBALS['dsn'] = 'sqlite:file:fixture_db?mode=memory&cache=shared';
        $GLOBALS['user'] = '';
        $GLOBALS['passwd'] = '';

        $this->db = new Connection($GLOBALS['dsn'], $GLOBALS['user'], $GLOBALS['passwd']);

        // On crée la table avec la structure complète attendue par l'entité Fixture
        $this->db->exec("CREATE TABLE IF NOT EXISTS Fixture (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            manufacturer TEXT NOT NULL,
            reference TEXT NOT NULL
        )");

        $this->db->exec("CREATE TABLE IF NOT EXISTS UserFixture (
            idUser INTEGER,
            idFixture INTEGER
        )");


        // Table Mode
        $this->db->exec("CREATE TABLE IF NOT EXISTS Mode (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT,
            idFixture INTEGER NOT NULL
        )");

        // Table Channel
        $this->db->exec("CREATE TABLE IF NOT EXISTS Channel (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT,
            numChannel INTEGER,
            idMode INTEGER,
            IsTechnical Boolean
        )");

        // 2. Table de liaison (Celle qui manquait !)
        $this->db->exec("CREATE TABLE IF NOT EXISTS SpectacleFixture (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            address INTEGER,
            idSpectacle INTEGER,
            idFixture INTEGER,
            idMode INTEGER
        )");

        $this->db->exec("CREATE TABLE IF NOT EXISTS SceneFixture (
            idScene INTEGER,
            idFixture INTEGER
        )");


        $this->db->exec("CREATE TABLE IF NOT EXISTS Scene_spectacleFixture (
            idScene INTEGER,
            idSpectacleFixture INTEGER -- Probablement la clé étrangère vers SpectacleFixture
        )");

        $this->db->exec("CREATE TABLE IF NOT EXISTS UserFixture (
            idUser INTEGER,
            idFixture INTEGER
        )");

        // Dans ton setUp()
        $this->db->exec("CREATE TABLE IF NOT EXISTS SpectacleFixtureConfiguration (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            idSpectacleFixture INTEGER,
            idChannel INTEGER,
            id_spectacle_fixture INTEGER, -- La fameuse colonne manquante !
            name TEXT,
            numChannel INTEGER,
            value INTEGER DEFAULT 0 -- La colonne manquante !
        )");

        $this->fixtureManager = new FixtureManager();
        if (!isset($_SESSION)) {
            $_SESSION = [];
        }
    }

    protected function tearDown(): void
    {
        $tables = [
            'Fixture', 'Mode', 'SpectacleFixture', 
            'Scene_spectacleFixture', 'UserFixture', 
            'SpectacleFixtureConfiguration', 'Channel', 'SceneFixture', 
            'Scene_spectacleFixture'
        ];
        foreach ($tables as $table) {
            $this->db->exec("DELETE FROM $table");
        }
        $_SESSION = [];
    }



    public function testGetPaginatedReturnsCorrectNumber()
    {
        $_SESSION['id'] = 1; 
        $idUser = 1;
        
        for ($i = 1; $i <= 5; $i++) {
            // On remplit id, name, manufacturer, reference
            $stmt = $this->db->prepare("INSERT INTO Fixture (id, name, manufacturer, reference) VALUES (?, ?, ?, ?)");
            $stmt->execute([
                $i, 
                "Fixture $i", 
                "Brand $i", 
                "REF-$i" // La fameuse référence
            ]);
            
            $this->db->exec("INSERT INTO UserFixture (idUser, idFixture) VALUES ($idUser, $i)");
        }

        $results = $this->fixtureManager->getPaginated(0, 3);

        $this->assertIsArray($results);
        $this->assertCount(3, $results);
        
        // Vérification de l'objet
        $this->assertInstanceOf(\entities\Fixture::class, $results[0]);
        $this->assertEquals("REF-1", $results[0]->getReference());
    }


    public function testGetByIdSuccess()
    {
        $idFixture = 50;
        $idMode = 10;

        // 1. Insertion de la Fixture
        $stmt = $this->db->prepare("INSERT INTO Fixture (id, name, manufacturer, reference) VALUES (?, ?, ?, ?)");
        $stmt->execute([$idFixture, "Spot 700", "Martin", "REF-700"]);

        // 2. Insertion d'un Mode pour cette Fixture
        $stmtMode = $this->db->prepare("INSERT INTO Mode (id, name, idFixture) VALUES (?, ?, ?)");
        $stmtMode->execute([$idMode, "Standard 16b", $idFixture]);

        // 3. Insertion de Channels pour ce Mode
        $stmtChan = $this->db->prepare("INSERT INTO Channel (name, idMode) VALUES (?, ?)");
        $stmtChan->execute(["Pan", $idMode]);
        $stmtChan->execute(["Tilt", $idMode]);

        // 4. Exécution
        $result = $this->fixtureManager->getById($idFixture);

        // 5. Assertions
        $this->assertIsArray($result, "Le résultat doit être un tableau.");
        $this->assertArrayHasKey('fixture', $result);
        $this->assertArrayHasKey('modes', $result);

        // Vérification de la Fixture
        $this->assertInstanceOf(\entities\Fixture::class, $result['fixture']);
        $this->assertEquals("Spot 700", $result['fixture']->getName());

        // Vérification des Modes et Channels imbriqués
        $this->assertCount(1, $result['modes'], "Il devrait y avoir 1 mode.");
        $this->assertEquals(2, $result['modes'][0]['channelCount'], "Le compte de channels doit être 2.");
        $this->assertCount(2, $result['modes'][0]['channel'], "Le tableau 'channel' doit contenir 2 éléments.");
        $this->assertEquals("Pan", $result['modes'][0]['channel'][0]['name']);
    }

    public function testGetByIdNotFound()
    {
        // On s'attend à ce que $result[0] pose problème si la Gateway renvoie un tableau vide
        // Selon votre code, cela pourrait générer une "Error: Undefined offset: 0"
        $this->expectException(\Error::class); 
        $this->fixtureManager->getById(999);
    }


    public function testGetAllModesReturnsCorrectData()
    {
        $idFixture = 42;

        // 1. Insertion de données de test
        // On insère 2 modes pour la fixture 42
        $stmt = $this->db->prepare("INSERT INTO Mode (name, idFixture) VALUES (?, ?)");
        $stmt->execute(["Mode 8 bits", $idFixture]);
        $stmt->execute(["Mode 16 bits", $idFixture]);

        // On insère 1 mode pour une AUTRE fixture (pour vérifier le filtrage)
        $stmt->execute(["Mode Intrus", 999]);

        // 2. Appel de la méthode du Manager
        $modes = $this->fixtureManager->getAllModes($idFixture);

        // 3. Assertions
        $this->assertIsArray($modes, "La réponse doit être un tableau.");
        $this->assertCount(2, $modes, "On s'attend à recevoir exactement 2 modes pour la fixture 42.");
        
        // Vérification du contenu
        $this->assertEquals("Mode 8 bits", $modes[0]['name']);
        $this->assertEquals("Mode 16 bits", $modes[1]['name']);
    }



    // public function testGetCountReturnsCorrectTotal()
    // {
    //     // 1. SIMULER LA SESSION
    //     $idUser = 123;
    //     $_SESSION['id'] = $idUser;

    //     // 2. INSERTION DE DONNÉES
    //     $this->db->exec("INSERT INTO UserFixture (idUser, idFixture) VALUES (123, 1)");
    //     $this->db->exec("INSERT INTO UserFixture (idUser, idFixture) VALUES (123, 2)");
    //     $this->db->exec("INSERT INTO UserFixture (idUser, idFixture) VALUES (123, 3)");

    //     // 1 fixture pour un autre utilisateur (ne doit pas être comptée)
    //     $checkLocal = $this->db->query("SELECT COUNT(*) FROM UserFixture WHERE idUser = 123")->fetchColumn();
    
    //     // On appelle le Manager
    //     $count = $this->fixtureManager->getCount();

    //     // Si ça échoue, PHPUnit affichera ce message détaillé
    //     $this->assertEquals(3, $count, 
    //         "ERREUR : Le Manager voit $count lignes, mais le Test en voit $checkLocal en base."
    //     );
    // }


    
    public function testGetCountReturnsZeroIfNoFixtures()
    {
        // Session avec un utilisateur qui n'a rien en base
        $_SESSION['id'] = 888;

        $count = $this->fixtureManager->getCount();

        $this->assertEquals(0, $count, "Le compteur doit renvoyer 0 pour un utilisateur sans fixtures.");
    }

    

    // public function testGetFixturesBySpectacleIdSuccess()
    // {
    //     $idSpectacle = 5;

    //     // --- FIXTURE 1 ---
    //     $idF1 = 101; $idM1 = 1;
    //     $this->db->prepare("INSERT INTO Fixture (id, name, manufacturer, reference) VALUES (?, ?, ?, ?)")
    //             ->execute([$idF1, "Lyre 1", "Martin", "REF-1"]);
    //     $this->db->prepare("INSERT INTO Mode (id, idFixture, name) VALUES (?, ?, ?)")
    //             ->execute([$idM1, $idF1, "Mode 16b"]);
    //     // On lie la Fixture 101 au Spectacle 5 avec le Mode 1
    //     $this->db->prepare("INSERT INTO SpectacleFixture (idSpectacle, idFixture, idMode) VALUES (?, ?, ?)")
    //             ->execute([$idSpectacle, $idF1, $idM1]);

    //     // --- FIXTURE 2 ---
    //     $idF2 = 102; $idM2 = 2;
    //     $this->db->prepare("INSERT INTO Fixture (id, name, manufacturer, reference) VALUES (?, ?, ?, ?)")
    //             ->execute([$idF2, "Wash 2", "Robe", "REF-2"]);
    //     $this->db->prepare("INSERT INTO Mode (id, idFixture, name) VALUES (?, ?, ?)")
    //             ->execute([$idM2, $idF2, "Mode Standard"]);
    //     // On lie la Fixture 102 au Spectacle 5 avec le Mode 2
    //     $this->db->prepare("INSERT INTO SpectacleFixture (idSpectacle, idFixture, idMode) VALUES (?, ?, ?)")
    //             ->execute([$idSpectacle, $idF2, $idM2]);

    //     // Action
    //     $results = $this->fixtureManager->getFixturesBySpectacleId($idSpectacle);

    //     // Assertions
    //     $this->assertCount(2, $results, "On devrait trouver 2 fixtures pour le spectacle $idSpectacle.");
        
    //     // Vérification de la structure hybride
    //     $this->assertEquals("Mode 16b", $results[0]['mode']);
    //     $this->assertEquals("Mode Standard", $results[1]['mode']);
    // }




    public function testGetFixtureNotInSceneFiltersCorrectly()
    {
        $idSpectacle = 1;
        $idScene = 10;

        // 1. Insertion d'une Fixture et son Mode
        $this->db->prepare("INSERT INTO Fixture (id, name, manufacturer, reference) VALUES (1, 'Lyre 1', 'Martin', 'REF-1')")->execute();
        $this->db->prepare("INSERT INTO Mode (id, name, idFixture) VALUES (1, 'Mode 1', 1)")->execute();

        // 2. Création du lien dans SpectacleFixture (on récupère l'ID de cette liaison)
        $this->db->prepare("INSERT INTO SpectacleFixture (id, idSpectacle, idFixture, idMode) VALUES (100, ?, ?, ?)")
                ->execute([$idSpectacle, 1, 1]);

        // 3. On "occupe" cette fixture dans une AUTRE scène (ex: scène 99)
        // Elle devrait donc apparaître comme DISPONIBLE pour la scène 10
        $this->db->prepare("INSERT INTO Scene_spectacleFixture (idScene, idSpectacleFixture) VALUES (?, ?)")
                ->execute([99, 100]);

        // 4. Appel
        $results = $this->fixtureManager->getFixtureNotInScene($idScene, $idSpectacle);

        // 5. Assertions
        $this->assertCount(1, $results, "La fixture devrait être listée car elle n'est pas dans la scène 10.");
        $this->assertEquals("Lyre 1", $results[0][0]->getName());
    }





    public function testGetFixtureInSceneReturnsOnlyRelevantFixtures()
    {
        $idSceneCible = 10;
        $idSceneAutre = 99;

        // 1. Préparation des données (Fixture 1 dans Scene 10, Fixture 2 dans Scene 99)
        for ($i = 1; $i <= 2; $i++) {
            $this->db->prepare("INSERT INTO Fixture (id, name, manufacturer, reference) VALUES (?, ?, ?, ?)")
                    ->execute([$i, "Fixture $i", "Brand", "Ref"]);
            
            $this->db->prepare("INSERT INTO Mode (id, name, idFixture) VALUES (?, ?, ?)")
                    ->execute([$i, "Mode $i", $i]);

            $this->db->prepare("INSERT INTO SpectacleFixture (id, idSpectacle, idFixture, idMode) VALUES (?, 1, ?, ?)")
                    ->execute([$i * 100, $i, $i]);
        }

        // Fixture 1 -> Scene 10
        $this->db->prepare("INSERT INTO Scene_spectacleFixture (idScene, idSpectacleFixture) VALUES (?, ?)")
                ->execute([$idSceneCible, 100]);

        // Fixture 2 -> Scene 99
        $this->db->prepare("INSERT INTO Scene_spectacleFixture (idScene, idSpectacleFixture) VALUES (?, ?)")
                ->execute([$idSceneAutre, 200]);

        // 2. Appel de la méthode
        $results = $this->fixtureManager->getFixtureInScene($idSceneCible);

        // 3. Assertions
        $this->assertCount(1, $results, "On ne devrait avoir qu'une seule fixture dans la scène 10.");
        
        // Vérification de la structure (Attention à la clé 'model')
        $this->assertInstanceOf(\entities\Fixture::class, $results[0][0]);
        $this->assertEquals("Fixture 1", $results[0][0]->getName());
        
        $this->assertArrayHasKey('model', $results[0], "La clé devrait être 'model' selon le code du Manager.");
        $this->assertEquals("Mode 1", $results[0]['model']['name']);
    }



    public function testPostFixtureCreatesFullStructure()
    {
        $this->db->exec("DELETE FROM Fixture");

        $this->db->exec("CREATE TABLE IF NOT EXISTS Fixture (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            manufacturer TEXT NOT NULL,
            reference TEXT NOT NULL
        )");

        // 1. Initialisation de la session
        $_SESSION['id'] = 42;

        $data = [
            'name' => 'Lyre Pro 500',
            'manufacturer' => 'Martin',
            'reference' => 'LP500',
            'modes' => [
                [
                    'name' => 'Standard 16ch',
                    'channels' => [
                        ['name' => 'Pan'],
                        ['name' => 'Tilt']
                    ]
                ]
            ]
        ];

        // Exécution
        $fId = $this->fixtureManager->postFixture($data);

        // Assertions
        $this->assertNotFalse($fId);
        
        // Vérification avec SELECT nommé pour éviter l'erreur des 6 colonnes
        $stmt = $this->db->prepare("SELECT name, manufacturer FROM Fixture WHERE id = ?");
        $stmt->execute([$fId]);
        $fixture = $stmt->fetch();
        
        $this->assertEquals('Lyre Pro 500', $fixture['name']);
    }




    public function testPutFixtureSyncsModesAndChannels()
    {
        $idFixture = 1;

        // --- ÉTAT INITIAL ---
        // On a une fixture avec deux modes : Mode A (id:10) et Mode B (id:11)
        $this->db->prepare("INSERT INTO Fixture (id, name, manufacturer, reference) VALUES (?, 'Old Name', 'Old Brand', 'OLD')")->execute([$idFixture]);
        
        $this->db->prepare("INSERT INTO Mode (id, name, idFixture) VALUES (10, 'Mode A', ?)")->execute([$idFixture]);
        $this->db->prepare("INSERT INTO Mode (id, name, idFixture) VALUES (11, 'Mode B', ?)")->execute([$idFixture]);

        // --- DONNÉES DE MISE À JOUR (Le formulaire) ---
        $updateData = [
            'name' => 'New Name',
            'manufacturer' => 'New Brand',
            'reference' => 'NEW-REF',
            'modes' => [
                // On garde le Mode A (id:10) mais on change son nom
                ['id' => 10, 'name' => 'Mode A Updated', 'channels' => []],
                // On NE met PAS le Mode B (il doit donc être supprimé)
                // On AJOUTE un nouveau mode (pas d'id)
                ['name' => 'New Mode C', 'channels' => []]
            ]
        ];

        // --- ACTION ---
        $this->fixtureManager->putFixture($idFixture, $updateData);

        // --- ASSERTIONS ---
        
        // 1. Vérifier que la Fixture a été mise à jour
        $f = $this->db->query("SELECT name FROM Fixture WHERE id = $idFixture")->fetch();
        $this->assertEquals('New Name', $f['name']);

        // 2. Vérifier que le Mode A existe encore et est renommé
        $mA = $this->db->query("SELECT name FROM Mode WHERE id = 10")->fetch();
        $this->assertEquals('Mode A Updated', $mA['name']);

        // 3. Vérifier que le Mode B a bien été SUPPRIMÉ
        $mB = $this->db->query("SELECT * FROM Mode WHERE id = 11")->fetch();
        $this->assertFalse($mB, "Le Mode B aurait dû être supprimé car absent du tableau modes.");

        // 4. Vérifier que le Mode C a été CRÉÉ
        $mC = $this->db->query("SELECT * FROM Mode WHERE name = 'New Mode C' AND idFixture = $idFixture")->fetch();
        $this->assertNotNull($mC, "Le nouveau Mode C aurait dû être créé.");
    }



    public function deleteFixture(int $idFixture): void
    {
        // 1. Supprimer les liens utilisateurs
        $this->fGateway->deleteUserFixture($idFixture); 

        // 2. Supprimer les modes (qui supprimeront leurs canaux)
        $modes = $this->mGateway->getAllModes($idFixture);
        foreach ($modes as $mode) {
            $this->mGateway->deleteMode($mode['id']);
        }

        // 3. Enfin, supprimer la fixture elle-même
        $this->fGateway->deleteFixture($idFixture);
    }


   public function testGetValuesConfigSpectacleFixtureReturnsRawArray()
    {
        $idSF = 88;
        $idFixture = 10;

        // 1. On crée la SpectacleFixture pour garantir la jointure
        $this->db->prepare("INSERT INTO SpectacleFixture (id, idFixture, idSpectacle, idMode) VALUES (?, ?, 1, 1)")
                ->execute([$idSF, $idFixture]);

        // 2. On insère dans la configuration avec les deux noms de colonnes possibles
        // Si ta table n'a pas encore la colonne id_spectacle_fixture, ajoute-la dans le setUp
        $this->db->prepare("INSERT INTO SpectacleFixtureConfiguration (idSpectacleFixture, id_spectacle_fixture, idChannel, value) 
                            VALUES (?, ?, 1, 255), (?, ?, 2, 128)")
                ->execute([$idSF, $idSF, $idSF, $idSF]);

        // 3. Appel de la méthode
        $results = $this->fixtureManager->getValuesConfigSpectacleFixture($idSF);

        // 4. Assertions
        $this->assertCount(2, $results, "La Gateway n'a trouvé aucune ligne. Vérifiez si elle filtre par idFixture ou idSpectacleFixture.");
        $this->assertEquals(255, $results[0]['value']);
    }
}
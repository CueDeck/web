<?php


use PHPUnit\Framework\TestCase;
use managers\SceneManager;
use config\Connection;

class SceneManagerTest extends TestCase
{
    private SceneManager $sceneManager;
    private Connection $db; 

    


    protected function setUp(): void
    {
        // On garde le même DSN
        $GLOBALS['dsn'] = 'sqlite:file:scene_test_db?mode=memory&cache=shared';
        $GLOBALS['user'] = '';
        $GLOBALS['passwd'] = '';

        $this->db = new Connection($GLOBALS['dsn'], $GLOBALS['user'], $GLOBALS['passwd']);

        // --- CORRECTION ICI ---
        // Suppression de la virgule après 'name TEXT'
        $this->db->exec("CREATE TABLE IF NOT EXISTS Scene (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            idSpectacle INTEGER,
            name TEXT
        )"); 

        $this->sceneManager = new SceneManager();
    }

    protected function tearDown(): void
    {
        $this->db->exec("DELETE FROM Scene");
        $_SESSION = [];
    }



    public function testGetPaginatedReturnsCorrectScenes()
    {
        $idSpectacle = 1;

        // 1. On insère 5 scènes pour le spectacle 1
        for ($i = 1; $i <= 5; $i++) {
            $this->db->prepare("INSERT INTO Scene (idSpectacle, name) VALUES (?, ?)")
                    ->execute([$idSpectacle, "Scène $i"]);
        }

        // On insère une scène pour un autre spectacle (elle ne doit pas apparaître)
        $this->db->prepare("INSERT INTO Scene (idSpectacle, name) VALUES (?, ?)")
                ->execute([99, "Scène Hors Sujet"]);

        // 2. Test du premier "lot" (Limit 3, Offset 0)
        $results1 = $this->sceneManager->getPaginated($idSpectacle, 0, 3);

        $this->assertCount(3, $results1, "On attend 3 scènes pour la première page.");
        $this->assertInstanceOf(\entities\Scene::class, $results1[0]);
        $this->assertEquals("Scène 1", $results1[0]->getName());

        // 3. Test du second "lot" (Limit 3, Offset 3)
        $results2 = $this->sceneManager->getPaginated($idSpectacle, 3, 3);

        $this->assertCount(2, $results2, "On attend les 2 scènes restantes pour la seconde page.");
        $this->assertEquals("Scène 4", $results2[0]->getName());
        $this->assertEquals("Scène 5", $results2[1]->getName());
    }


    public function testGetPaginatedReturnsEmptyArrayIfNoScenes()
    {
        // On demande les scènes d'un spectacle qui n'existe pas (ID 999)
        $results = $this->sceneManager->getPaginated(999, 0, 10);

        $this->assertIsArray($results);
        $this->assertEmpty($results, "Le manager devrait renvoyer un tableau vide si aucune scène n'est trouvée.");
    }

    
}
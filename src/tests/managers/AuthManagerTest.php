<?php


use PHPUnit\Framework\TestCase;
use managers\AuthManager;
use config\Connection;

class AuthManagerTest extends TestCase
{
    private AuthManager $auth;
    private Connection $db; // C'est cette variable que nous allons utiliser pour le "prepare"

    


    protected function setUp(): void
    {
        // Utilisation d'un identifiant de fichier fictif avec cache partagé
        $GLOBALS['dsn'] = 'sqlite:file:auth_test_db?mode=memory&cache=shared';
        $GLOBALS['user'] = '';
        $GLOBALS['passwd'] = '';

        // 1. Connexion locale pour préparer le terrain
        $this->db = new Connection($GLOBALS['dsn'], $GLOBALS['user'], $GLOBALS['passwd']);

        // 2. Création de la table (Vérifiez bien les noms des colonnes !)
        $this->db->exec("CREATE TABLE IF NOT EXISTS User (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            username TEXT UNIQUE, 
            email TEXT UNIQUE, 
            password TEXT,
            isAdmin INTEGER DEFAULT 0
        )");

        // 3. Instanciation de l'objet à tester
        $this->auth = new AuthManager();
    }

    protected function tearDown(): void
    {
        // On vide la table après chaque test pour ne pas polluer le test suivant
        $this->db->exec("DELETE FROM User");
        $_SESSION = [];
    }

    public function testLogInByEmailSuccess()
    {
        $username = "testuser";
        $email = "test@exemple.com";
        $password = "secret123";
        $hash = password_hash($password, PASSWORD_BCRYPT);
        
        // CORRECTION : On utilise $this->db au lieu de $this->sharedPdo
        $stmt = $this->db->prepare("INSERT INTO User (email, username, password) VALUES (?, ?, ?)");
        $stmt->execute([$email, $username, $hash]);

        $result = $this->auth->logInByEmail($email, $password);
        
        $this->assertTrue($result, "Le login devrait réussir avec les bons identifiants.");
    }

    public function testLogInByEmailWrongPassword()
    {
        $email = "user@test.com";
        $hash = password_hash("password_reel", PASSWORD_BCRYPT);
        
        // CORRECTION : On utilise $this->db
        $stmt = $this->db->prepare("INSERT INTO User (email, password) VALUES (?, ?)");
        $stmt->execute([$email, $hash]);

        $result = $this->auth->logInByEmail($email, "mauvais_mdp");
        
        $this->assertFalse($result, "Le login devrait échouer avec un mauvais mot de passe.");
    }

    public function testLogInByEmailNonExistentUser()
    {
        $result = $this->auth->logInByEmail("inconnu@test.com", "nimporte_quoi");
        $this->assertFalse($result, "Le login devrait échouer si l'utilisateur n'existe pas.");
    }



    /**
     * Test de succès : Identifiants corrects
     */
    public function testLogInByUsernameSuccess()
    {
        $username = "lucas_dev";
        $password = "mon_mot_de_passe";
        $hash = password_hash($password, PASSWORD_BCRYPT);
        
        // Insertion de l'utilisateur de test
        $stmt = $this->db->prepare("INSERT INTO User (username, password) VALUES (?, ?)");
        $stmt->execute([$username, $hash]);

        // Exécution de la méthode à tester
        $result = $this->auth->logInByUsername($username, $password);
        
        // Assertions
        $this->assertTrue($result, "Le login devrait réussir avec un username valide.");
        $this->assertArrayHasKey('id', $_SESSION, "L'ID de l'utilisateur devrait être en session.");
        $this->assertNotEmpty($_SESSION['id'], "L'ID en session ne devrait pas être vide.");
    }

    /**
     * Test d'échec : Mauvais mot de passe
     */
    public function testLogInByUsernameWrongPassword()
    {
        $username = "jean_test";
        $password_reel = "vrai_pass";
        $hash = password_hash($password_reel, PASSWORD_BCRYPT);
        
        $stmt = $this->db->prepare("INSERT INTO User (username, password) VALUES (?, ?)");
        $stmt->execute([$username, $hash]);

        // Tentative avec un mauvais mot de passe
        $result = $this->auth->logInByUsername($username, "mauvais_pass");
        
        $this->assertFalse($result, "Le login devrait échouer avec un mauvais mot de passe.");
        $this->assertArrayNotHasKey('id', $_SESSION, "La session ne devrait pas contenir d'ID après un échec.");
    }

    /**
     * Test d'échec : Utilisateur inexistant
     */
    public function testLogInByUsernameInexistant()
    {
        // On n'insère rien en base
        $result = $this->auth->logInByUsername("fantome", "nimporte_quoi");
        
        $this->assertFalse($result, "Le login devrait échouer si l'utilisateur n'existe pas.");
        $this->assertArrayNotHasKey('id', $_SESSION, "La session devrait rester vide.");
    }



    /**
     * Test de succès : Nouvel utilisateur
     */
    public function testRegisterSuccess()
    {
        $username = "nouveau_user";
        $email = "nouveau@test.com";
        $password = "password123";

        // Action
        $result = $this->auth->register($username, $password, $email);

        // --- DEBUG : Si la table est vide, on cherche pourquoi ---
        $stmtCheck = $this->db->query("SELECT * FROM User");
        $allUsers = $stmtCheck->fetchAll(PDO::FETCH_ASSOC);
        
        if (empty($allUsers)) {
            // Affiche les erreurs SQL de ta connexion locale
            print_r($this->db->errorInfo()); 
            $this->fail("La table User est vide après register(). Vérifie les noms de colonnes dans UserGateway.");
        }
        // --- FIN DEBUG ---

        $this->assertNotEmpty($allUsers, "L'utilisateur devrait être présent en base.");
        $this->assertEquals($email, $allUsers[0]['username']);
    }

    /**
     * Test d'échec : Username déjà pris
     */
    public function testRegisterDuplicateUsername()
    {
        // 1. On insère un utilisateur existant
        $this->db->prepare("INSERT INTO User (username, email, password) VALUES (?, ?, ?)")
                 ->execute(['deja_pris', 'autre@test.com', 'hash']);

        // 2. Tentative d'inscription avec le MÊME username
        $result = $this->auth->register('deja_pris', 'nouveau@test.com', 'pass');

        // Assertion
        $this->assertFalse($result, "L'inscription devrait échouer si le username existe déjà.");
    }

    /**
     * Test d'échec : Email déjà utilisé
     */
    public function testRegisterDuplicateEmail()
    {
        $emailShared = 'deja@utilise.com';

        // 1. On pré-insère un utilisateur directement via $this->db
        $stmt = $this->db->prepare("INSERT INTO User (username, email, password) VALUES (?, ?, ?)");
        $stmt->execute(['ancien_user', $emailShared, 'hash_bidon']);

        // VERIFICATION : On s'assure que l'insertion a marché avant de tester register
        $check = $this->db->query("SELECT COUNT(*) FROM User WHERE email = '$emailShared'")->fetchColumn();
        $this->assertEquals(1, $check, "Le setup du test a échoué : l'utilisateur n'a pas été inséré.");

        // 2. Tentative d'inscription avec le MÊME email via AuthManager
        $result = $this->auth->register('nouveau_user', 'pass123', $emailShared);

        // 3. Assertion
        $this->assertFalse($result, "L'inscription devrait échouer (retourner false) si l'email existe déjà.");
    }
}
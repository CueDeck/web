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
        // 1. Définir les globales pour AuthManager
        $GLOBALS['dsn'] = 'sqlite:file:testdb?mode=memory&cache=shared';
        $GLOBALS['user'] = '';
        $GLOBALS['passwd'] = '';

        // 2. Créer la connexion locale pour le script de test
        // C'est elle qui permettra de faire les INSERT avant d'appeler AuthManager
        $this->db = new Connection($GLOBALS['dsn'], $GLOBALS['user'], $GLOBALS['passwd']);

        // 3. Créer la table (indispensable en In-Memory)
        $this->db->exec("CREATE TABLE IF NOT EXISTS User (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            username TEXT UNIQUE,
            email TEXT UNIQUE, 
            password TEXT,
            isAdmin INTEGER DEFAULT 0
        )");

        // 4. Instancier AuthManager (il créera sa propre connexion sur la même DB shared)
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
}
<?php


use PHPUnit\Framework\TestCase;
use managers\AuthManager;
use config\Connection;

class AuthManagerTest extends TestCase
{
    private AuthManager $auth;
    private Connection $db; 

    


    protected function setUp(): void
    {
        $GLOBALS['dsn'] = 'sqlite:file:auth_test_db?mode=memory&cache=shared';
        $GLOBALS['user'] = '';
        $GLOBALS['passwd'] = '';

        $this->db = new Connection($GLOBALS['dsn'], $GLOBALS['user'], $GLOBALS['passwd']);

        $this->db->exec("CREATE TABLE IF NOT EXISTS User (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            username TEXT UNIQUE, 
            email TEXT UNIQUE, 
            password TEXT,
            isAdmin INTEGER DEFAULT 0
        )");

        $this->auth = new AuthManager();
    }

    protected function tearDown(): void
    {
        $this->db->exec("DELETE FROM User");
        $_SESSION = [];
    }

    public function testLogInByEmailSuccess()
    {
        $username = "testuser";
        $email = "test@exemple.com";
        $password = "secret123";
        $hash = password_hash($password, PASSWORD_BCRYPT);
        
        $stmt = $this->db->prepare("INSERT INTO User (email, username, password) VALUES (?, ?, ?)");
        $stmt->execute([$email, $username, $hash]);

        $result = $this->auth->logInByEmail($email, $password);
        
        $this->assertTrue($result, "Le login devrait réussir avec les bons identifiants.");
    }

    public function testLogInByEmailWrongPassword()
    {
        $email = "user@test.com";
        $hash = password_hash("password_reel", PASSWORD_BCRYPT);
        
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



    
    public function testLogInByUsernameSuccess()
    {
        $username = "lucas_dev";
        $password = "mon_mot_de_passe";
        $hash = password_hash($password, PASSWORD_BCRYPT);
        
        $stmt = $this->db->prepare("INSERT INTO User (username, password) VALUES (?, ?)");
        $stmt->execute([$username, $hash]);

        $result = $this->auth->logInByUsername($username, $password);
        
        $this->assertTrue($result, "Le login devrait réussir avec un username valide.");
        $this->assertArrayHasKey('id', $_SESSION, "L'ID de l'utilisateur devrait être en session.");
        $this->assertNotEmpty($_SESSION['id'], "L'ID en session ne devrait pas être vide.");
    }

    
    public function testLogInByUsernameWrongPassword()
    {
        $username = "jean_test";
        $password_reel = "vrai_pass";
        $hash = password_hash($password_reel, PASSWORD_BCRYPT);
        
        $stmt = $this->db->prepare("INSERT INTO User (username, password) VALUES (?, ?)");
        $stmt->execute([$username, $hash]);

        $result = $this->auth->logInByUsername($username, "mauvais_pass");
        
        $this->assertFalse($result, "Le login devrait échouer avec un mauvais mot de passe.");
        $this->assertArrayNotHasKey('id', $_SESSION, "La session ne devrait pas contenir d'ID après un échec.");
    }

    
    public function testLogInByUsernameInexistant()
    {
        $result = $this->auth->logInByUsername("fantome", "nimporte_quoi");
        
        $this->assertFalse($result, "Le login devrait échouer si l'utilisateur n'existe pas.");
        $this->assertArrayNotHasKey('id', $_SESSION, "La session devrait rester vide.");
    }



    
    public function testRegisterSuccess()
    {
        $username = "nouveau_user";
        $email = "nouveau@test.com";
        $password = "password123";

        $result = $this->auth->register($username, $password, $email);

        $stmtCheck = $this->db->query("SELECT * FROM User");
        $allUsers = $stmtCheck->fetchAll(PDO::FETCH_ASSOC);
        
        if (empty($allUsers)) {
            print_r($this->db->errorInfo()); 
            $this->fail("La table User est vide après register(). Vérifie les noms de colonnes dans UserGateway.");
        }

        $this->assertNotEmpty($allUsers, "L'utilisateur devrait être présent en base.");
        $this->assertEquals($email, $allUsers[0]['username']);
    }

    
    public function testRegisterDuplicateUsername()
    {
        $this->db->prepare("INSERT INTO User (username, email, password) VALUES (?, ?, ?)")
                 ->execute(['deja_pris', 'autre@test.com', 'hash']);

        $result = $this->auth->register('deja_pris', 'nouveau@test.com', 'pass');

        $this->assertFalse($result, "L'inscription devrait échouer si le username existe déjà.");
    }

    
    public function testRegisterDuplicateEmail()
    {
        $emailShared = 'deja@utilise.com';

        $stmt = $this->db->prepare("INSERT INTO User (username, email, password) VALUES (?, ?, ?)");
        $stmt->execute(['ancien_user', $emailShared, 'hash_bidon']);

        $check = $this->db->query("SELECT COUNT(*) FROM User WHERE email = '$emailShared'")->fetchColumn();
        $this->assertEquals(1, $check, "Le setup du test a échoué : l'utilisateur n'a pas été inséré.");

        $result = $this->auth->register('nouveau_user', 'pass123', $emailShared);

        $this->assertFalse($result, "L'inscription devrait échouer (retourner false) si l'email existe déjà.");
    }
}
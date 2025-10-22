<?php
namespace controller;

use models\UserModel;


/**
 * Controller class for administrative user management.
 *
 * This controller handles operations such as deleting users,
 * changing passwords, displaying users, and rendering forms
 * related to user administration. All methods use the Twig
 * template engine to render views and interact with the UserModel.
 * 
 * @author Eliot CHIEZE
 */
class CtrlAdmin{
    public function __construct(){
    }


    /**
     * Deletes a user from the database.
     *
     * This method retrieves the user by ID from the provided parameters.
     * If the user exists, it deletes the user and redirects to the user list page.
     * If the user does not exist, it renders an error page.
     *
     * @param array $params Associative array containing 'idUser' => the ID of the user to delete.
     *
     * @return void
     */
    public function deleteUser(array $params): void {
        global $twig;
        $dVueError = [];
        
        $id = $params['idUser'];
        $userModel = new UserModel();
        $user = $userModel->getUserById($id);
        
        if ($user!==null) {
            $userModel->deleteUser($id);
            header('Location:' . $GLOBALS['path'] . '/admin/showUsers');
            exit();
        } else {
            $dVueError[] = "User not found.";
            echo $twig->render('Error.html', $dVueError);
        }
    }


    /**
     * Changes the password of an existing user.
     *
     * This method retrieves the user by ID and updates their password
     * with a hashed version of the new password provided in POST data.
     * After a successful update, it redirects to the user list page.
     * If the user does not exist, it renders an error page.
     *
     * @param array $params Associative array containing 'idUser' => the ID of the user to update.
     *
     * @return void
     */
    public function changePwd(array $params): void {
        global $twig;
        $dVueError = [];
        
        $id = $params['idUser'];
        $newPassword = $_POST['newPassword'];
        $userModel = new UserModel();
        $user = $userModel->getUserById($id);
        
        if ($user!==null) {
            $userModel->updatePassword($id, password_hash($newPassword, PASSWORD_DEFAULT));
            header('Location:' . $GLOBALS['path'] . '/admin/showUsers');
            exit();
        } else {
            $dVueError[] = "User not found.";
            echo $twig->render('Error.html', $dVueError);
        }
    }


    /**
     * Displays a paginated list of users.
     *
     * This method calculates the offset based on the page number
     * and retrieves a limited set of users for that page.
     * It also calculates the total number of pages and renders
     * the user list template with pagination data.
     *
     * @param array $params Associative array that may contain 'page' => the current page number.
     *
     * @return void
     */
    public function showUsers(array $params): void {
        global $twig;

        $limit = 10;
        $page = $params['page'] ?? 1;  
        $offset = ($page - 1) * $limit;
        
        $userModel = new UserModel();
        $users = $userModel->getUsersByPage($offset, $limit);
        $totalUsers = $userModel->getNbUsers();
        $totalPages = ceil($totalUsers / $limit);
        
        echo $twig->render('AdminShowUsers.html', ['users' => $users, 'page' => $page, 'totalPages' => $totalPages]);
    }


    /**
     * Displays the form to change a user's password.
     *
     * This method retrieves the user by ID and renders the password
     * change form. If the user does not exist, an error page is rendered.
     *
     * @param array $params Associative array containing 'idUser' => the ID of the user.
     *
     * @return void
     */
    public function changePwdForm(array $params): void {
        global $twig;
        $dVueError = [];
        
        $id = $params['idUser'];
        $userModel = new UserModel();
        $user = $userModel->getUserById($id);
        
        if ($user!==null) {
            echo $twig->render('AdminChangePwd.html', ['user' => $user[0]]);
        } else {
            $dVueError[] = "User not found.";
            echo $twig->render('Error.html', $dVueError);
        }
    }
}
<?php
namespace controller;

use models\UserModel;

class CtrlAdmin{
    public function __construct(){
    }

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
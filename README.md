<div align="center">
  <img src="media/logo.png" alt="logo" width="200" />
  <h1>RégieMaster</h1>
  <p>Une application faite pour les régisseurs lumière !</p>

<details>
  <summary>Autres logiciels liés</summary>
  <ul>
    <li>
      <a href="https://codefirst.iut.uca.fr/gitlab/IUT_INF63/projets-etudiants/SAE_assistant_regie/android">
      Application mobile</a>
    </li>
    <li>
        <a href="https://codefirst.iut.uca.fr/gitlab/IUT_INF63/projets-etudiants/SAE_assistant_regie/blazor">
        Application administrateur</a>
    </li>
    <li>
        <a href="https://codefirst.iut.uca.fr/gitlab/IUT_INF63/projets-etudiants/SAE_assistant_regie/server">
        Serveur Python</a>
    </li>
    <li>
        <a href="https://codefirst.iut.uca.fr/gitlab/IUT_INF63/projets-etudiants/SAE_assistant_regie/api-ef">
        API</a>
    </li>
  </ul>
</details>
</div>

## Fonctionnalité
Site web permettant de réaliser les opérations nécessaires à la configuration d'un ou de plusieurs projecteurs DMX.

## Utilisation
En entrant sur le [site web](https://codefirst.iut.uca.fr/kubernetes/iut-inf63-projets-etudiants-sae-assistant-regie/regie-master-php/), vous devez d'abord vous connecter ou enregistrer un compte afin d'accéder à l'interface de configuration DMX.

<img src="media/home.png" alt="home" width="300" /> 
<img src="media/editfixture.png" alt="editfix" width="300" />

Au préalable, si vous souhaitez que vos appareils communiquent avec votre DMX il faudra lancer le [serveur Python](https://codefirst.iut.uca.fr/gitlab/IUT_INF63/projets-etudiants/SAE_assistant_regie/server) et connecter votre DMX à votre ordinateur. Mais il n'est pas nécessaire d'avoir le serveur si vous souhaitez ajouter des appareils ou toutes autres choses qui ne nécessite pas communication avec le DMX.

<img src="media/showfixturelist.png" alt="home" width="300" /> 
<img src="media/listscene.png" alt="home" width="300" /> 
<img src="media/listsequence.png" alt="editfix" width="300" />

## Tests locaux

Prérequis : PHP 8.3+ avec les extensions `openssl`, `curl`, `zip`, `pdo_mysql`, `pdo_sqlite`, `mbstring` installées/enables.

Depuis `src/` :

1. Installer les dépendances :
    - `php composer.phar install` (ou `composer install` si Composer est global)
2. Lancer la suite PHPUnit :
    - `php composer.phar test` ou `vendor/bin/phpunit`

La configuration PHPUnit se trouve dans `src/phpunit.xml` et les tests dans `src/tests/`.

## Diagramme de classes
Voir le [home du wiki](https://codefirst.iut.uca.fr/gitlab/IUT_INF63/projets-etudiants/SAE_assistant_regie/php/-/wikis/home).


## Répartition des actions métiers
#### Gabriel CHATAIGNER
- Affichage des Sequence
- Ajouter une Sequence
#### Eliot CHIEZE
- Afficher les scnenes enregistrés dans la BDD
- Ajouter une scene dans la BDD
- Modifier une scene
- Supprimer une scene
- Supprimer un User
- Modifier le mot de passe d'un utilisateur
#### Mathis COQUARD
- Afficher les configurations enregistrés dans la BDD en fonction de la scène à laquelle elle appartient
- Ajouter une configuration dans la BDD en fonction de sa scène
- Supprimer une configuration de la BDD en fonction de sa scène et son canal
- Modifier la valeur d'une configuration de la BDD en fonction de sa scène et son canal
#### Gabriel COUDEL-KOUMBA
- Afficher les appareils enregistrés dans la BDD
- Rechercher un appareils par sa référence de modèle ou par sa marque
- Supprimer un appareil de la BDD
- Ajouter un appareil
- Modifier les valeurs d'un appareil
#### Inès DELINAC
- Inscription d'un utilisateur
- Connexion d'un utilisateur
#### Grégoire FORTUNÉ
- Échanger un channel avec un Ajouter
- Exporter un device en json
- Ajouter un appareil
- Modifier les valeurs d'un appareil
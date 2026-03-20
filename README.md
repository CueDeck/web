RégieMaster
Une application faite pour les régisseurs lumière !

<details>
  <summary>Autres logiciels liés</summary>
  <ol>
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
  </ol>
</details>

## Fonctionnalité
Site web permettant de réaliser les opérations nécessaires à la configuration d'un ou de plusieurs projecteurs DMX.

## Utilisation
En entrant sur le [site web](https://codefirst.iut.uca.fr/kubernetes/iut-inf63-projets-etudiants-sae-assistant-regie/regie-master-php/), vous devez d'abord vous connecter ou enregistrer un compte afin d'accéder à l'interface de configuration DMX.

Au préalable, si vous souhaitez que vos appareils communiquent avec votre DMX il faudra lancer le [serveur Python](https://codefirst.iut.uca.fr/gitlab/IUT_INF63/projets-etudiants/SAE_assistant_regie/server) et connecter votre DMX à votre ordinateur. Mais il n'est pas nécessaire d'avoir le serveur si vous souhaitez ajouter des appareils ou toutes autres choses qui ne nécessite pas communication avec le DMX.

## Tests locaux

Prérequis : PHP 8.3+ avec les extensions `openssl`, `curl`, `zip`, `pdo_mysql`, `pdo_sqlite`, `mbstring` installées/enables.

Depuis `src/` :

1. Installer les dépendances :
    - `php composer.phar install` (ou `composer install` si Composer est global)
2. Lancer la suite PHPUnit :
    - `php composer.phar test` ou `vendor/bin/phpunit`

La configuration PHPUnit se trouve dans `src/phpunit.xml` et les tests dans `src/tests/`.

## Diagramme de classes
```plantuml
@startuml
namespace entity {
    class Canal{
        - id : int
        - numChannel : int
        - value : int
        - type : string
        - isTechnical : bool

        + Channel(id : int, numChannel : int, value : int, type : string, isTechnical : bool)
    }

    class Device{
        - id : int
        - name : string
        - model : string
        - addressDep : int
        
        + Device(id : int, name :string, model : string, addressDep : int)
        + addCanal(canal : Canal)
        + deleteCanal(canal : Canal)
    }

    class Scene{
        -id : int
        - name : string
        - duree : int
        - fadeOut : int
        - fadeIn : int
        - intensite : int
        - date : string

        + Scene(id : int, name : string, fadeOut : int, fadeIn : int, intensite : int, date : string)
        + addDevice(device : Device)
        + deleteDevice(device :Device)
    }

    class Sequence{
        - id : int
        - name : string
        - dateCreation : string
        - dateLastModif : string


        + Sequence(id : int, name : string, dateCreation : string, dateLastModif : string)
        + addScene(scene : Scene)
        + deleetScene(scene : Scene)
    }

    class Task{
        - id : int
        - name : string

        + Task(id : int, name : string, completed : bool)
    }

    class CheckListe{
        - id : int
        - name : string

        + CheckListe(id : int, name : string)
        + addTask(task : Task)
        + deleteTask(task : Task)
    }

    class User{
        - id : int
        - name : string
        - email : string
        - password : string
        - admin : bool

        + User(id : int, name : string, email : string, password : string, admin : bool)
        + addDevice(d : Device)
        + deleteDevice(d : Device)
        + addScene(s : Scene)
        + deleteScene(s : Scene)
        + addSequence(s : Sequence)
        + deleteSequence(s : Sequence)
        + addCheckListe(c : CheckListe)
        + deleteCheckListe(c : CheckListe)
    }
}

namespace Controller{
    class IController{
        <<interface>>
        + getAllPaginate()
        + getById()
        + add()
        + update()
        + delete()
    }

    class FrontController{
        + FrontController()
        + setRoutes()
        + matching()
    }

    class UserController{
        + getAllPaginate()
        + getById()
        + add()
        + update()
        + delete()
        + login()
    }

    class DeviceController{
        + getAllPaginate()
        + getById()
        + add()
        + update
        + delete()
        + getCanauxByDevice()
        + addCanal()
        + updateCanal()
        + deleteCanal()
    }

    class SceneController{
        + getAllPaginate()
        + getById()
        + add()
        + update()
        + delete()
        + getDeviceByScene()
        + addDevice()
        + setConfig()
        + removeDevice()
    }

    class SequenceController{
        + getAllPaginate()
        + getById()
        + add()
        + update()
        + delete()
        + getSceneBySequence()
        + addScene()
        + changeSceneOrder()
        + removeScene()
    }

    class CheckListeController{
        + getAllPaginate()
        + getById()
        + add()
        + update()
        + delete()
        + getAllTaskByChekListe()
        + getAllTaskById()
        + addTask()
        + updateTask()
        + deleteTask()
    }
}

namespace Model {
    class IModel{
        <<interface>>
        + getAllPaginate(offset : int, limit : int) : array
        + delete(id : int) : bool
    }

    class DeviceModel{
        + getAllPaginate(offset : int, limit : int) : array
        + delete(id : int) : bool
        + add(name : string, model : string, addressDep : int)
        + update(id : int, name : string, model : string, addressDep : int)
        + getCanauxByDevice(id : int, offset : int, limit : int) : array
        + addCanal(value : int, type : string, isTechnical : bool, idDevice : int)
        + updateCanal(id : int, value : int, string : type, isTechnical : bool)
        + deleteCanal(id : int)
    }

    class SceneModel{
        + getAllPaginate(offset : int, limit : int) : array
        + delete(id : int) : bool
        + add(name :string, duree : int, fadeOut : int, fadeIn : int, intensite : int, date : string)
        + update(id : int, name : string, duree : int, fadeOut : int, fadeIn : int, intensite : int, date : string)
        + getConfigByScene(idScene : int, offset : int, limit : int) : array
        + addDevice(idDevice : int, idScene : int) 
        + setConfig(idDevice : int, idCanal : int, value : int, idScene : int)
        + removeDevice(idDevice : int, idCanal : int, idScene : int)
    }

    class SequenceModel{
        + getAllPaginate(offset : int, limit : int) : array
        + delete(id : int) : bool
        + getById(id : int) : Sequence
        + add(name : string, dateCreation : string, dateLastModif : string)
        + update(id : int, name : string, dateCreation : string, dateLastModif : string)
        + getSceneBySequence(idSequence : int, offset : int, limit : int)
        + addScene(idSequence : int, idScene : int)
        + changeSceneOrder(idSequence : idScene1 : int, idScene2 : int, ordreScene1 : int, ordreScene2 : int)
        + removeScene(idSequence : idScene)
    }

    class UserModel{
        + getAllPaginate(offset : int, limit : int) : array
        + delete(id : int) : bool
        + getById(id : int) : User
        + signUp(name : string, email : string, password : string)
        + update(id : int, name : string, email : string, password : string)
        + loginWithUsername(username : string, password : string)
        + loginWithEmail(email : string, password : string)
    }

    class CheckListeModel{
        + getAllPaginate(offset : int, limit : int) : array
        + delete(id : int) : bool
        + getById(id : int) : CheckListe
        + add(name : string)
        + update(id : int, name : string)
        + getAllTaskByCheckListe(idCheckListe : int) : Task
        + getAllTaskById(id : int) : Task
        + addTask(idCheckListe : int, name : string)
        + updateTask(idTask : int, name : string)
        + deleteTask(idTask)
    }
}

namespace Gateway{
    class Gateway{
        <<interface>>
        
        + selectByPage(offset : int, limit : int)
        + countElement() : int
        + selectById(id: int) : array
    }

    class GatewayBDD{
        <<abstract>>
        - co : Connection

        + GatewayBDD(co : Connection)
        + selectByPage(offset: int, limit : int) : array
        + countElement() : int
        + selectById(id: int) : array
    }

    class SceneGatewayBDD{
        - co : Connection

        + SceneGatewayBDD(co : Connection)
        + selectByPage(offset: int, limit : int) : array
        + countElement() : int
        + selectById(id: int) : array
        + insertScene(name : string, date : string, duree : int, fadein : int, fadeout : int, intensite : int) : bool
        + updateScene(id : int, name : string, date : string, duree : int, fadein : int, fadeout : int, intensite : int) : bool
        + deleteScene(id : int) : bool
    }

    class DeviceGatewayBDD{
        - co : Connection

        + DeviceGatewayBDD(co : Connection)
        + selectByPage(offset: int, limit : int) : array
        + countElement() : int
        + selectById(id: int) : array
        + searchDevice(arg : string) : array
        + updateDevice(id: int, address : int, brand : string, model : string) : bool
        + insertDevice(address : int, brand : string, model : string) : bool
        + deleteDevice(id : int) : bool
    }

    class SequenceGatewayBDD{
        - co : Connection

        + SequenceGatewayBDD(co : Connection)
        + selectByPage(offset: int, limit : int) : array
        + countElement() : int
        + selectById(id: int) : array
        + insertSequence(name: string, dateCreation : string, dateLastModif : string) : bool
        + updateSequence(id : int, name: string, dateCreation : string, dateLastModif : string) : bool
        + deleteSequence(id : int) : bool
        + getLastScene() : int
    }

    class CanalGatewayBDD{
        - co : Connection

        + CanalGatewayBDD(co : Connection)
        + selectByPage(offset: int, limit : int) : array
        + countElement() : int
        + selectById(id: int) : array
        + insertCanal(id : int, numCanal : int, typeCanal : string, isTechnical : bool) : bool
        + updateCanal(id : int, numCanal : int, typeCanal : string, isTechnical : bool) : bool
        + deleteCanal(id  : int) : bool
    }

    class UserGatewayBDD{
        - co : Connection

        + CanalGatewayBDD(co : Connection)
        + selectByPage(offset: int, limit : int) : array
        + countElement() : int
        + selectById(id: int) : array
        + selectByUserName(username : string) : array
        + insertUser(username : string, email : string, password : string, isAdmin : bool) : bool
        + updatePasswordById(id : int, password : string) : bool
        + deleteUser(id : int) : bool
    }

    class GatewayAPI{
        <<abstract>>
        - co : Connection

        + GatewayAPI(co : Connection)
        + selectByPage(offset: int, limit : int) : array
        + countElement() : int
        + selectById(id: int) : array
    }

    class SceneGatewayAPI{
        - co : Connection

        + SceneGatewayAPI(co : Connection)
        + selectByPage(offset: int, limit : int) : array
        + countElement() : int
        + selectById(id: int) : array
        + insertScene(name : string, date : string, duree : int, fadein : int, fadeout : int, intensite : int) : bool
        + updateScene(id : int, name : string, date : string, duree : int, fadein : int, fadeout : int, intensite : int) : bool
        + deleteScene(id : int) : bool
    }

    class DeviceGatewayAPI{
        - co : Connection

        + DeviceGatewayAPI(co : Connection)
        + selectByPage(offset: int, limit : int) : array
        + countElement() : int
        + selectById(id: int) : array
        + searchDevice(arg : string) : array
        + updateDevice(id: int, address : int, brand : string, model : string) : bool
        + insertDevice(address : int, brand : string, model : string) : bool
        + deleteDevice(id : int) : bool
    }

    class SequenceGatewayAPI{
        - co : Connection

        + SequenceGatewayAPI(co : Connection)
        + selectByPage(offset: int, limit : int) : array
        + countElement() : int
        + selectById(id: int) : array
        + insertSequence(name: string, dateCreation : string, dateLastModif : string) : bool
        + updateSequence(id : int, name: string, dateCreation : string, dateLastModif : string) : bool
        + deleteSequence(id : int) : bool
        + getLastScene() : int
    }

    class CanalGatewayAPI{
        - co : Connection

        + CanalGatewayAPI(co : Connection)
        + selectByPage(offset: int, limit : int) : array
        + countElement() : int
        + selectById(id: int) : array
        + insertCanal(id : int, numCanal : int, typeCanal : string, isTechnical : bool) : bool
        + updateCanal(id : int, numCanal : int, typeCanal : string, isTechnical : bool) : bool
        + deleteCanal(id  : int) : bool
    }

    class UserGatewayAPI{
        - co : Connection

        + CanalGatewayAPI(co : Connection)
        + selectByPage(offset: int, limit : int) : array
        + countElement() : int
        + selectById(id: int) : array
        + selectByUserName(username : string) : array
        + insertUser(username : string, email : string, password : string, isAdmin : bool) : bool
        + updatePasswordById(id : int, password : string) : bool
        + deleteUser(id : int) : bool
    }
}

namespace Fabrique {
    class IFabrique{
        <<interface>>
        + convertSequence(sequence : string[ ]) : Sequence[ ]
        + convertScene(scene : string[ ]) : Scene[ ]
        + convertDevice(device : string[ ]) : Device
        + convertCanal(canal : string[ ]) : Canal[ ]
        + convertUser(user : string[ ]) : User[ ]
        + convertCheckListe(checkListe : string[ ]) : CheckListe[ ]
        + convertTask(task : string[ ]) : Task[ ]
    }

    class FabriqueFromBDD{
        + convertSequence(sequence : string[ ]) : Sequence[ ]
        + convertScene(scene : string[ ]) : Scene[ ]
        + convertDevice(device : string[ ]) : Device[ ]
        + convertCanal(canal : string[ ]) : Canal[ ]
        + convertUser(user : string[ ]) : User[ ]
        + convertCheckListe(checkListe : string[]) : CheckListe[ ]
        + convertTask(task : string[ ]) : Task[ ]
    }

    class FabriqueFromAPI{
        + convertSequence(sequence : string[ ]) : Sequence[ ]
        + convertScene(scene : string[ ]) : Scene[ ]
        + convertDevice(device : string[ ]) : Device[ ]
        + convertCanal(canal : string[ ]) : Canal[ ]
        + convertUser(user : string[ ]) : User[ ]
        + convertCheckListe(checkListe : string[ ]) : CheckListe[ ]
        + convertTask(task : string[ ]) : Task[ ]
    }
}

namespace Config {
    class Connection{
        <<interface>>
    }

    class ConnectionBDD{
        - stmt

        + Connection(dsn : string, username : string, password : string)
        + executeQuery(query : string, parameters : array) : bool
        + getResults() : array
    }

    class ConnectionAPI{

    }

    class Validation{
        + static valFormDevice(model : string&, brand : string&, address : string&, vueError : array&)
        + static valFormScene(nom : string&, duree : int&, fadein : int&, fadeout : int&, intensite : int&, vueError : array&)
        + static valFormChannel(numChannel : int&, channelType : array&, channelTechical : array&, vueError array&)
        + static valSwapChannel(deviceId : int&, channel1Num : int&, channel2Num : int&, vueError : array&)
        + static sanitize(value : string&, rule : string&, vueError : array&)    
    }
}

Device "- canaux*" *-->  Canal
Scene "- config*" o--> Device
Sequence "- enchainement*" o--> Scene
CheckListe "- task*" *--> Task
User "- listDevice*" o--> Device
User "- listScene*" o--> Scene
User "- listSequence*" o--> Sequence
User "- checkListes*" o--> CheckListe

FrontController ..> IController
UserController ..|> IController
DeviceController ..|> IController
SceneController ..|> IController
SequenceController ..|> IController
CheckListeController ..|> IController

DeviceModel ..|> IModel
SceneModel ..|> IModel
SequenceModel ..|> IModel
UserModel ..|> IModel
CheckListeModel ..|> IModel


GatewayBDD ..|> Gateway
GatewayAPI ..|> Gateway
SceneGatewayBDD ..|> GatewayBDD
DeviceGatewayBDD ..|> GatewayBDD
SequenceGatewayBDD ..|> GatewayBDD
CanalGatewayBDD ..|> GatewayBDD
UserGatewayBDD ..|> GatewayBDD
SceneGatewayAPI ..|> GatewayAPI
DeviceGatewayAPI ..|> GatewayAPI
SequenceGatewayAPI ..|> GatewayAPI
CanalGatewayAPI ..|> GatewayAPI
UserGatewayAPI ..|> GatewayAPI

FabriqueFromBDD ..|> IFabrique
FabriqueFromAPI ..|> IFabrique

IFabrique ..> Canal
IFabrique ..> Device
IFabrique ..> Scene
IFabrique ..> Sequence
IFabrique ..> Task
IFabrique ..> User

IModel ..> IFabrique
IModel ..> Gateway

Gateway --> Connection

ConnectionBDD ..|> Connection
ConnectionAPI ..|> Connection

IController ..> IModel
IController ..> Validation
@enduml
```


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
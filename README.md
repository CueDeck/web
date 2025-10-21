# Php

## Diagramme de classes
```mermaid
classDiagram

class Channel
class Config
class Device
class Scene
class Sequence
class User

class ChannelGateway
class ConfigGateway
class DeviceGateway
class SceneGateway
class SequenceGateway
class UserGateway

class CtrlAdmin
class CtrlHome
class CtrlUser
class FrontController

class ChannelModel
class ConfigModel
class DeviceModel
class SceneModel 
class SequenceModel
class UserModel

class Validation
class Connexion

class AltoRouteur

FrontController --> AltoRouteur

FrontController ..> CtrlUser
FrontController ..> CtrlHome
FrontController ..> CtrlAdmin

CtrlUser ..> ChannelModel
CtrlUser ..> ConfigModel
CtrlUser ..> DeviceModel
CtrlUser ..> SceneModel
CtrlUser ..> SequenceModel
CtrlUser ..> Validation

CtrlHome ..> UserModel
CtrlHome ..> Validation

CtrlAdmin ..> UserModel
CtrlAdmin ..> Validation

ChannelModel --> ChannelGateway
ConfigModel --> ConfigGateway
DeviceModel --> DeviceGateway
SceneModel --> SceneGateway
SequenceModel --> SequenceGateway
UserModel --> UserGateway

ChannelModel ..> Channel
ConfigModel ..> Config
DeviceModel ..> Device
SceneModel ..> Scene
SequenceModel ..> Sequence
UserModel ..> User

ChannelGateway --> Connexion
ConfigGateway --> Connexion
DeviceGateway --> Connexion
SceneGateway --> Connexion
SequenceGateway --> Connexion
UserGateway --> Connexion
```
## Répartition des actions métiers
### Gabriel CHATAIGNER
### Eliot CHIEZE
- Afficher les scnenes enregistrés dans la BDD
- Ajouter une scene dans la BDD
- Modifier une scene
- Supprimer une scene
- Supprimer un User
- Modifier le mot de passe d'un utilisateur
### Mathis COQUART
### Gabriel COUDEL-KOUMBA
- Afficher les appareils enregistrés dans la BDD
- Rechercher un appareils par sa référence de modèle ou par sa marque
- Supprimer un appareil de la BDD
### Inès DELINAC
- Inscription d'un utilisateur
- Connexion d'un utilisateur
### Grégoire FORTUNÉ
- Échanger un channel avec un Ajouter
- Exporter un device en json
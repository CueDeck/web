# Php

## Diagramme de classes
```mermaid
classDiagram
namespace entity {
class Channel
class Config
class Device
class Scene
class Sequence
class User
}

namespace gateway {
class ChannelGateway
class ConfigGateway
class DeviceGateway
class SceneGateway
class SequenceGateway
class UserGateway
}

namespace controller {
class CtrlAdmin
class CtrlHome
class CtrlUser
class FrontController
}

namespace model {
class ChannelModel
class ConfigModel
class DeviceModel
class SceneModel
class SequenceModel
class UserModel
}

CtrUser -> ChannelModel
CtrUser -> ConfigModel
CtrUser -> DeviceModel
CtrUser -> SceneModel
CtrUser -> SequenceModel


ChannelModel -> ChannelGateway
ConfigModel -> ConfigGateway
DeviceModel -> DeviceGateway
SceneModel -> SceneGateway
SequenceModel -> SequenceGateway
UserModel -> UserGateway

ChannelModel -> Channel
ConfigModel -> Config
DeviceModel -> Device
SceneModel -> Scene
SequenceModel -> Sequence
UserModel -> User
```
## Répartition des actions métiers
### Gabriel CHATAIGNER
### Eliot CHIEZE
### Mathis COQUART
### Gabriel COUDEL-KOUMBA
- Afficher les appareils enregistrés dans la BDD
- Rechercher un appareils par sa référence de modèle ou par sa marque
- Supprimer un appareil de la BDD
### Inès DELINAC
### Grégoire FORTUNÉ
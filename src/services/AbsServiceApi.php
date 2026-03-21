<?php
namespace services;

abstract class AbsServiceApi
{

    protected $apiUrl =
        'https://codefirst.iut.uca.fr/kubernetes/iut-inf63-projets-etudiants-' .
        'sae-assistant-regie/regie-master/api/v2/';
    protected ?int $lastHttpCode = null;

    /**
     * Retourne l'URL de base de l'API pour les classes qui en ont besoin.
     */
    public static function getApiBase(): string
    {
        return 'https://codefirst.iut.uca.fr/kubernetes/iut-inf63-projets-etudiants-sae-assistant-regie/regie-master/api/v2/';
    }
    

    abstract protected function request(
        string $method,
        string $url,
        ?array $data = null,
        bool $retry = false,
        ?string $token = null
    );

    abstract protected function getUrl(string $url);

    abstract protected function postUrl(string $url, array $data);

    abstract protected function putUrl(string $url, array $data);

    abstract protected function deleteUrl(string $url);

}

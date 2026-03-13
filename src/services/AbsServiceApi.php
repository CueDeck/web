<?php
namespace services;

abstract class AbsServiceApi
{

    // protected $apiUrl =
    //     'https://codefirst.iut.uca.fr/kubernetes/iut-inf63-projets-etudiants-' .
    //     'sae-assistant-regie/regie-master/api/v2/';
    protected $apiUrl = 'https://localhost:7284/api/v2/';
    protected ?int $lastHttpCode = null;
    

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

<?php

class RedirectException extends \Exception
{
    private string $url;

    public function __construct(string $url)
    {
        parent::__construct("Redirect to $url");
        $this->url = $url;
    }

    public function getUrl(): string
    {
        return $this->url;
    }
}

/**
 * Redirect helper. In test environment it throws a RedirectException instead of
 * sending headers and exiting, which makes unit testing possible.
 */
function redirect(string $url): void
{
    if (defined('APP_ENV') && APP_ENV === 'test') {
        throw new RedirectException($url);
    }

    header('Location: ' . $url);
    exit;
}

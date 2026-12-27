<?php

declare(strict_types=1);

namespace SaQle\Html\Attributes;

use InvalidArgumentException;
use Stringable;

final class AjaxAttributes implements Stringable {

    private const PREFIX = 'data-saqle-request-';
    private const MARKER = 'data-saqle-request';

    private const TRIGGERS = ['click', 'change', 'input', 'blur'];

    private const SCOPES = ['field', 'form', 'none'];

    private const SWAPS = [
        'innerHTML',
        'outerHTML',
        'textContent',
        'beforebegin',
        'afterbegin',
        'beforeend',
        'afterend'
    ];

    /**
     * @var array<string, string|null>
     */
    private array $attributes = [
        self::MARKER => null
    ];

    /**
     * Set the request URL.
     */
    public function url(string $url): static {
        $url = trim($url);

        if($url === ''){
            throw new InvalidArgumentException('Request URL cannot be empty.');
        }

        return $this->set_attribute('url', $url);
    }

    /**
     * Set the HTTP request method.
     */
    public function method(string $method): static {
        $method = strtoupper(trim($method));

        if(!preg_match('/^[A-Z][A-Z0-9-]*$/D', $method)){
            throw new InvalidArgumentException("Invalid HTTP method: {$method}");
        }

        return $this->set_attribute('method', $method);
    }

    /**
     * Set the request URL and method.
     */
    private function set_method_and_url(string $method, ?string $url = null): static {
        
        $this->method($method);

        if($url !== null){
            $this->url($url);
        }

        return $this;
    }

    public function get(?string $url = null): static {
        return $this->set_method_and_url('GET', $url);
    }

    public function post(?string $url = null): static {
        return $this->set_method_and_url('POST', $url);
    }

    public function put(?string $url = null): static {
        return $this->set_method_and_url('PUT', $url);
    }

    public function patch(?string $url = null): static {
        return $this->set_method_and_url('PATCH', $url);
    }

    public function delete(?string $url = null): static {
        return $this->set_method_and_url('DELETE', $url);
    }

    /**
     * Specify the form whose data should be collected.
     */
    public function form(string $selector): static {
        return $this->set_non_empty_attribute('form', $selector, 'Form selector');
    }

    /**
     * Select which data is sent: field, form, or none.
     */
    public function scope(string $scope): static {
        $scope = strtolower(trim($scope));

        if(!in_array($scope, self::SCOPES, true)){
            throw new InvalidArgumentException(
                'Request scope must be field, form, or none.'
            );
        }

        return $this->set_attribute('scope', $scope);
    }

    /**
     * Send the request payload as JSON.
     */
    public function json(bool $enabled = true): static {
        return $this->set_toggle_attribute('json', $enabled);
    }

    /**
     * Specify the event that triggers the request.
     */
    public function trigger(string $event): static {
        $event = strtolower(trim($event));

        if(!in_array($event, self::TRIGGERS, true)){
            throw new InvalidArgumentException(
                'Request trigger must be click, change, input, or blur.'
            );
        }

        return $this->set_attribute('trigger', $event);
    }

    /**
     * Set the debounce delay in milliseconds.
     */
    public function debounce(int $milliseconds): static {
        if($milliseconds < 0 || $milliseconds > 60000){
            throw new InvalidArgumentException(
                'Debounce must be between 0 and 60000 milliseconds.'
            );
        }

        return $this->set_attribute('debounce', (string)$milliseconds);
    }

    /**
     * Set the minimum input length before a request is sent.
     */
    public function min_length(int $length): static {
        if($length < 0){
            throw new InvalidArgumentException(
                'Minimum input length cannot be negative.'
            );
        }

        return $this->set_attribute('min_length', (string)$length);
    }

    /**
     * Attach additional request data.
     */
    public function data(array $data): static {
        $json = json_encode(
            $data,
            JSON_THROW_ON_ERROR |
            JSON_UNESCAPED_SLASHES |
            JSON_UNESCAPED_UNICODE
        );

        return $this->set_attribute('data', $json);
    }

    /**
     * Display a confirmation before sending the request.
     */
    public function confirm(string $message): static {
        return $this->set_attribute('confirm', $message);
    }

    /**
     * Set custom loading text.
     */
    public function loading(string $text): static {
        return $this->set_attribute('loading', $text);
    }

    /**
     * Specify an element that displays a loading indicator.
     */
    public function loading_target(string $selector): static {
        return $this->set_non_empty_attribute(
            'loading_target',
            $selector,
            'Loading target selector'
        );
    }

    /**
     * Enable or disable success notifications.
     */
    public function success(bool $enabled = true): static {
        return $this->set_attribute('success', $enabled ? 'true' : 'false');
    }

    /**
     * Enable or disable error notifications.
     */
    public function error(bool $enabled = true): static {
        return $this->set_attribute('error', $enabled ? 'true' : 'false');
    }

    /**
     * Enable or disable automatic redirection.
     */
    public function redirect(bool $enabled = true): static {
        return $this->set_toggle_attribute('redirect', $enabled);
    }

    /**
     * Enable remote validation and specify its feedback element.
     *
     * Example: ->validate('#email-error')
     */
    public function validate(string $selector): static {
        return $this->set_non_empty_attribute(
            'validate',
            $selector,
            'Validation feedback selector'
        );
    }

    /**
     * Specify the element that receives an HTML response.
     */
    public function target(string $selector): static {
        return $this->set_non_empty_attribute(
            'target',
            $selector,
            'Response target selector'
        );
    }

    /**
     * Specify how an HTML response is inserted.
     */
    public function swap(string $strategy): static {
        if(!in_array($strategy, self::SWAPS, true)){
            throw new InvalidArgumentException(
                'Unsupported HTML swap strategy.'
            );
        }

        return $this->set_attribute('swap', $strategy);
    }

    /**
     * Set a non-empty string attribute.
     */
    private function set_non_empty_attribute(
        string $name,
        string $value,
        string $label
    ): static {
        $value = trim($value);

        if($value === ''){
            throw new InvalidArgumentException("{$label} cannot be empty.");
        }

        return $this->set_attribute($name, $value);
    }

    /**
     * Set an attribute.
     */
    private function set_attribute(string $name, ?string $value): static {
        $this->attributes[self::PREFIX . $name] = $value;

        return $this;
    }

    /**
     * Set or remove a boolean attribute.
     */
    private function set_toggle_attribute(string $name, bool $enabled): static {
        $attribute = self::PREFIX . $name;

        if($enabled){
            $this->attributes[$attribute] = null;
        }else{
            unset($this->attributes[$attribute]);
        }

        return $this;
    }

    /**
     * Render the HTML attributes.
     */
    public function render(): string {
        $rendered = [];

        foreach($this->attributes as $name => $value){

            if($value === null){
                $rendered[] = $name;
                continue;
            }

            $rendered[] = sprintf(
                '%s=%s',
                $name,
                htmlspecialchars(
                    $value,
                    ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5,
                    'UTF-8'
                )
            );
        }

        return implode(' ', $rendered);
    }

    /**
     * Convert the builder into HTML attributes.
     */
    public function __toString(): string {
        return $this->render();
    }
}
<?php

namespace App\Configs;

use App\Abstracts\Config;
use App\Contracts\Config as ConfigContract;

class SupportConfig extends Config implements ConfigContract
{
    public const string DEFAULT_EMAIL = 'hello@miagenie.com';

    public function group(): string
    {
        return 'support';
    }

    public function form(): array
    {
        return [
            'email' => self::DEFAULT_EMAIL,
        ];
    }

    public function encrypted(): array
    {
        return [
            'email' => false,
        ];
    }

    public function rules(): array
    {
        return [
            'email' => ['nullable', 'email', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [];
    }

    /**
     * A cleared address is stored as an empty string rather than null. The cache reads a stored
     * null as a miss, and the address is shared with every page, so null would cost a query on
     * each request.
     */
    public function persistData(string $name, mixed $payload): void
    {
        parent::persistData($name, $payload ?? '');
    }

    /**
     * The address the Support buttons write to. A field saved empty falls back to the default, so
     * a button never opens a message addressed to nobody.
     */
    public function email(): string
    {
        return $this->get('email') ?: self::DEFAULT_EMAIL;
    }
}

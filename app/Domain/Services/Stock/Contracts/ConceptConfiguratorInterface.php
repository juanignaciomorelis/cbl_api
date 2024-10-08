<?php

namespace App\Domain\Services\Stock\Contracts;

interface ConceptConfiguratorInterface
{
    public const OPERATOR_ADD = 'Suma';
    public const OPERATOR_SUBTRACT = 'Resta';

    /**
     * Configure the concept.
     *
     * @param array $concept The concept to configure.
     * @return array The configured concept.
     */
    public function configure(array $concept): array;
}
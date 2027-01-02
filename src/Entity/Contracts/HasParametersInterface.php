<?php

declare(strict_types=1);

namespace App\Entity\Contracts;

use App\Entity\Parameters\AbstractParameter;
use Doctrine\Common\Collections\Collection;

/**
 * An entity which can have parameters. Implemented by {@see \App\Entity\Parameters\ParametersTrait}.
 *
 * @template T of AbstractParameter
 */
interface HasParametersInterface
{
    /**
     * Return all associated parameters.
     * @return Collection<int, AbstractParameter>
     * @phpstan-return Collection<int, T>
     */
    public function getParameters(): Collection;

    /**
     * Add a new parameter.
     * @phpstan-param T $parameter
     * @return $this
     */
    public function addParameter(AbstractParameter $parameter): self;

    /**
     * Remove a parameter.
     * @phpstan-param T $parameter
     * @return $this
     */
    public function removeParameter(AbstractParameter $parameter): self;

    /**
     * Returns the parameters grouped by their group name.
     * @return array<string, array<int, AbstractParameter>>
     * @phpstan-return array<string, array<int, T>>
     */
    public function getGroupedParameters(): array;
}

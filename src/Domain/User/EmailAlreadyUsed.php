<?php

declare(strict_types=1);

namespace WorldGraph\Domain\User;

use DomainException;

final class EmailAlreadyUsed extends DomainException
{
}

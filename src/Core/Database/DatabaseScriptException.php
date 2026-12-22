<?php

declare(strict_types=1);

namespace WorldGraph\Core\Database;

use RuntimeException;

// Only fixed diagnostics and validated script names may cross the CLI boundary.
final class DatabaseScriptException extends RuntimeException
{
}

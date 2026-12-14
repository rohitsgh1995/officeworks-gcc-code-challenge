<?php

declare(strict_types=1);

namespace App\Catalogue\Exceptions;

use RuntimeException;

/**
 * The product data source could not be read or returned something unusable.
 * Rendered as a 503 so clients can tell "try again" apart from "not found".
 */
final class CatalogueUnavailableException extends RuntimeException {}

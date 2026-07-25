<?php

namespace App\Services\Asset;

/**
 * Raised when an asset cannot be depreciated (missing/contradictory config:
 * no method, no start date, missing life/rate, zero cost, etc.).
 */
class AssetDepreciationException extends AssetException
{
}

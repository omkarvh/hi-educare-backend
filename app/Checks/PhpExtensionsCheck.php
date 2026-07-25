<?php

namespace App\Checks;

use Spatie\Health\Checks\Check;
use Spatie\Health\Checks\Result;

class PhpExtensionsCheck extends Check
{
    protected array $requiredExtensions = [
        'BCMath', 'Ctype', 'cURL', 'DOM', 'Fileinfo', 'JSON',
        'Mbstring', 'OpenSSL', 'PCRE', 'PDO', 'Tokenizer', 'XML', 'zip',
    ];

    public function run(): Result
    {
        $this->label('Required PHP Extensions');

        $missingExtensions = collect($this->requiredExtensions)
            ->filter(fn (string $extension) => ! extension_loaded($extension))
            ->values()
            ->all();

        if (count($missingExtensions) > 0) {
            return Result::make()
                ->failed("The following required PHP extensions are missing: " . implode(', ', $missingExtensions))
                ->meta($missingExtensions);
        }

        return Result::make()->ok('All required PHP extensions are installed.');
    }
}
<?php

namespace App\Services\Gateways;

/**
 * Offline bank transfer. The school configures its bank account; the parent
 * transfers the fee and uploads proof for admin approval. Works in any country.
 */
class BankTransferGateway extends ManualGateway
{
    public static function schema(): array
    {
        return static::mergeSchema([
            'display_name' => 'Bank Transfer',
            'region'       => 'Global',
            'flow'         => 'manual',
            'webhook'      => ['signature_header' => null, 'verify' => 'none'],
            'fields'       => [
                ['key' => 'bank_name',       'label' => 'Bank Name',              'help' => '', 'type' => 'text',     'scope' => 'shared', 'required' => true],
                ['key' => 'account_name',    'label' => 'Account Holder Name',    'help' => '', 'type' => 'text',     'scope' => 'shared', 'required' => true],
                ['key' => 'account_number',  'label' => 'Account Number',         'help' => '', 'type' => 'text',     'scope' => 'shared', 'required' => true],
                ['key' => 'ifsc_iban_swift', 'label' => 'IFSC / IBAN / SWIFT',    'help' => 'Whichever code applies in your country.', 'type' => 'text', 'scope' => 'shared', 'required' => false],
                ['key' => 'branch',          'label' => 'Branch (optional)',      'help' => '', 'type' => 'text',     'scope' => 'shared', 'required' => false],
                ['key' => 'instructions',    'label' => 'Instructions to Parents','help' => 'e.g. use the student name as the transfer reference.', 'type' => 'textarea', 'scope' => 'shared', 'required' => false],
            ],
            'setup_steps'  => [
                'Enter your school’s bank account details above.',
                'Parents see these details, transfer the fee, and upload proof of payment.',
                'You approve or reject each proof under Fees → Online Payments; approval records the payment.',
            ],
        ]);
    }
}

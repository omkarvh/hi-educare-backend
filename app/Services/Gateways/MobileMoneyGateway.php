<?php

namespace App\Services\Gateways;

/**
 * Manual mobile-money collection (MTN MoMo, Airtel Money, M-Pesa Paybill, etc.)
 * where the school collects to its own wallet/till and confirms proof manually.
 * For fully-automated mobile money in a specific country, add a dedicated API
 * gateway instead — this covers the universal manual case.
 */
class MobileMoneyGateway extends ManualGateway
{
    public static function schema(): array
    {
        return static::mergeSchema([
            'display_name' => 'Mobile Money',
            'region'       => 'Global',
            'flow'         => 'manual',
            'webhook'      => ['signature_header' => null, 'verify' => 'none'],
            'fields'       => [
                ['key' => 'provider_name', 'label' => 'Mobile Money Provider', 'help' => 'e.g. MTN MoMo, Airtel Money, M-Pesa Till.', 'type' => 'text', 'scope' => 'shared', 'required' => true],
                ['key' => 'pay_number',    'label' => 'Pay-To Number / Till / Paybill', 'help' => '', 'type' => 'text', 'scope' => 'shared', 'required' => true],
                ['key' => 'account_name',  'label' => 'Registered Account Name', 'help' => '', 'type' => 'text', 'scope' => 'shared', 'required' => true],
                ['key' => 'instructions',  'label' => 'Instructions to Parents', 'help' => 'e.g. enter the student ID as the reference.', 'type' => 'textarea', 'scope' => 'shared', 'required' => false],
            ],
            'setup_steps'  => [
                'Enter your mobile-money provider, pay-to number and account name.',
                'Parents send the fee to that number and upload the confirmation SMS/screenshot.',
                'Approve each proof under Fees → Online Payments to record the payment.',
            ],
        ]);
    }
}

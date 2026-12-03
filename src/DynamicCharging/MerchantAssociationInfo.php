<?php

namespace Nafiur\Bkash\DynamicCharging;

/**
 * bKash `merchantAssociationInfo` TLV encoder.
 *
 * Format: Tag (2 letters) + Length (2 digits) + Value.
 * Supported tags: MI (Merchant Identifier), MW (Merchant Wallet Number),
 * RF (Payment Reference). Only needed for aggregators/system integrators.
 *
 * MerchantAssociationInfo::encode(['MI' => 'MID54', 'RF' => '123456789'])
 *   => 'MI05MID54RF09123456789'
 */
class MerchantAssociationInfo
{
    public const SUPPORTED_TAGS = ['MI', 'MW', 'RF'];

    /**
     * @param  array<string, string>  $fields  tag => value (e.g. ['MI' => ..., 'MW' => ..., 'RF' => ...])
     */
    public static function encode(array $fields): string
    {
        $out = '';

        foreach ($fields as $tag => $value) {
            $tag = strtoupper((string) $tag);
            $value = (string) $value;

            if (! in_array($tag, self::SUPPORTED_TAGS, true)) {
                throw new \InvalidArgumentException("Unsupported merchantAssociationInfo tag [{$tag}]; supported: MI, MW, RF.");
            }

            if (preg_match('/[<>&]/', $value)) {
                throw new \InvalidArgumentException('merchantAssociationInfo value may not contain <, > or &.');
            }

            $len = strlen($value);
            if ($len > 99) {
                throw new \InvalidArgumentException('merchantAssociationInfo value length must be 0-99.');
            }

            $out .= $tag.str_pad((string) $len, 2, '0', STR_PAD_LEFT).$value;
        }

        return $out;
    }
}

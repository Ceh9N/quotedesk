<?php

namespace App\Money;

/** Splits an amount in proportion to other amounts without losing a cent. */
final class Allocation
{
    /**
     * Every share is rounded down first. The cents left over go to the shares
     * that lost the largest fraction, and to the earlier one when equal.
     *
     * No share exceeds its own amount as long as $cents is not more than the
     * sum of $amounts.
     *
     * @param  array<int, int>  $amounts
     * @return array<int, int> shares under the same keys, adding up to $cents
     */
    public static function split(int $cents, array $amounts): array
    {
        $total = array_sum($amounts);

        if ($total === 0) {
            return array_map(fn () => 0, $amounts);
        }

        $shares = $fractions = [];
        foreach ($amounts as $key => $amount) {
            // Two amounts multiplied can pass 64 bits, so this step uses bcmath.
            $product = bcmul((string) $cents, (string) $amount, 0);
            $shares[$key] = (int) bcdiv($product, (string) $total, 0);
            $fractions[$key] = (int) bcmod($product, (string) $total, 0);
        }

        // PHP sorts are stable: equal fractions keep their order.
        arsort($fractions);
        foreach (array_slice(array_keys($fractions), 0, $cents - array_sum($shares)) as $key) {
            $shares[$key]++;
        }

        return $shares;
    }
}

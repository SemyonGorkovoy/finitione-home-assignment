<?php

namespace App\Services\Discounts;

use App\Data\CartLine;
use App\Models\DiscountRule;
use App\Models\User;
use Brick\Math\BigDecimal;
use Illuminate\Container\Attributes\Tag;
use Illuminate\Database\Eloquent\Collection;
use Laravel\Pennant\Feature;

/**
 * Finds the best discount for each cart line.
 *
 * Every active deal whose rule is switched on for the customer is tried on
 * every line, and each line keeps the single largest discount: discounts
 * never stack. A tie goes to the deal with the lowest id.
 *
 * Costs at most three queries per cart, whatever its size: the active deals,
 * the customer's feature flags, and their earlier order count (only when a
 * rule asks for it). Rules themselves run in memory.
 */
class DiscountEngine
{
    /** @var array<string, DiscountRuleInterface> Keyed by type(). */
    private array $rules = [];

    /**
     * @param  iterable<DiscountRuleInterface>  $rules  Every rule tagged 'discount-rules'.
     */
    public function __construct(
        #[Tag('discount-rules')] iterable $rules,
    ) {
        foreach ($rules as $rule) {
            $this->rules[$rule->type()] = $rule;
        }
    }

    /**
     * @param  list<CartLine>  $lines
     * @param  User|null  $customer  Null for a guest, whose flags are shared.
     * @return list<AppliedDiscount|null> One entry per line, in the same order.
     */
    public function bestDiscounts(array $lines, ?User $customer): array
    {
        if ($lines === []) {
            return [];
        }

        $deals = $this->dealsFor($customer);
        $context = new DiscountContext($customer);

        return array_map(fn (CartLine $line) => $this->bestFor($line, $deals, $context), $lines);
    }

    /**
     * Active deals of a known type whose rule is switched on for the
     * customer, lowest id first.
     *
     * @return Collection<int, DiscountRule>
     */
    private function dealsFor(?User $customer): Collection
    {
        // A deal whose type no rule handles (a removed rule, a typo) is skipped.
        $deals = DiscountRule::query()
            ->where('active', true)
            ->orderBy('id')
            ->get()
            ->filter(fn (DiscountRule $deal) => isset($this->rules[$deal->type]));

        if ($deals->isEmpty()) {
            return $deals;
        }

        $flags = Feature::for($customer);
        $features = $deals->map(fn (DiscountRule $deal) => $this->rules[$deal->type]->feature())->unique();

        // One query for all the flags; the checks below are then in memory.
        $flags->loadMissing($features->values()->all());

        return $deals->filter(fn (DiscountRule $deal) => $flags->active($this->rules[$deal->type]->feature()));
    }

    /**
     * @param  Collection<int, DiscountRule>  $deals
     */
    private function bestFor(CartLine $line, Collection $deals, DiscountContext $context): ?AppliedDiscount
    {
        $best = null;

        foreach ($deals as $deal) {
            $amount = $this->rules[$deal->type]->discountFor($line, $deal->settings, $context);

            if ($amount === null || ! $amount->isPositive()) {
                continue;
            }

            // A discount can make a line free, never negative.
            $amount = BigDecimal::min($amount, $line->subtotal())->toScale(2);

            // Strictly greater, so on a tie the earlier (lower id) deal stays.
            if ($best === null || $amount->isGreaterThan($best->amount)) {
                $best = new AppliedDiscount($deal, $amount);
            }
        }

        return $best;
    }
}

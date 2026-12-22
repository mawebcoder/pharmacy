<?php

declare(strict_types=1);

namespace App\Modules\Shipping\Pricing;

use App\Modules\Settings\Queries\StoreSettings;
use App\Modules\Shipping\Contracts\ShippingPriceStrategy;
use App\Modules\Shipping\Data\ShippingOptionData;
use App\Modules\Shipping\Data\ShippingPriceBreakdownData;
use App\Modules\Shipping\Data\ShippingPriceRequest;
use App\Modules\Shipping\Exceptions\ShippingPriceUnavailable;
use App\Modules\Shipping\Pricing\Strategies\FlatRateShippingPrice;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * The context of the shipping price strategies (roadmap S34, strategy pattern; owner 2026-11-18): asks every strategy
 * that supports the request, keeps each one's answer for a while per route and packing, and offers all options
 * cheapest first. When no strategy answers, the fallbacks are tried in order (the rate table «نرخ ارسال جایگزین»,
 * then the flat rate; S31, owner 2026-11-19).
 *
 * Every price is built from parts the customer sees (owner, 2026-12-22): the carrier's price; the box, packing and
 * trip to the branch (the handling fee plus the customer's share of each box's latest purchase price); and the store's
 * markup on Tipax's price, when set. Each part is rounded up to 1,000 toman on its own.
 */
final readonly class ShippingPriceCalculator
{
    public const string CARRIER_LABEL = 'کرایه تیپاکس';

    public const string ESTIMATED_CARRIER_LABEL = 'کرایه تیپاکس (تقریبی)';

    /**
     * @param  iterable<ShippingPriceStrategy>  $strategies
     * @param  list<ShippingPriceStrategy>  $fallbacks  tried in order; the last always answers
     */
    public function __construct(
        private iterable $strategies,
        private array $fallbacks,
        private StoreSettings $settings,
        private int $cacheMinutes,
        private int $roundUpToRial,
    ) {}

    /**
     * @return list<ShippingOptionData> never empty: the flat rate when nothing else answers
     */
    public function options(ShippingPriceRequest $request): array
    {
        $options = [];

        foreach ($this->strategies as $strategy) {
            if (! $strategy->supports($request)) {
                continue;
            }

            try {
                $options = [...$options, ...$this->cached($strategy, $request)];
            } catch (ShippingPriceUnavailable $unavailable) {
                Log::warning('Shipping price unavailable.', ['strategy' => $strategy->key(), 'reason' => $unavailable->getMessage()]);
            }
        }

        $packing = $this->packing($request);

        if ($options === []) {
            foreach ($this->fallbacks as $fallback) {
                if ($fallback->supports($request) && ($fallbackOptions = $fallback->options($request)) !== []) {
                    return array_map(fn (ShippingOptionData $option): ShippingOptionData => $this->estimated($option, $packing), $fallbackOptions);
                }
            }

            return [$this->estimated(FlatRateShippingPrice::option($this->settings->shippingFlatRate()), $packing)];
        }

        $markup = $this->settings->shippingMarkupPercent();
        $options = array_map(fn (ShippingOptionData $option): ShippingOptionData => $option->withBreakdown(new ShippingPriceBreakdownData(
            carrierLabel: self::CARRIER_LABEL,
            carrier: $this->rounded($option->price),
            packing: $packing,
            other: $markup > 0 ? $this->rounded($option->price * $markup / 100) : 0,
        )), $options);
        usort($options, fn (ShippingOptionData $a, ShippingOptionData $b): int => $a->price <=> $b->price);

        return $options;
    }

    /**
     * A strategy's options, from the cache when the same route and packing was priced lately. Failures are not kept.
     *
     * @return list<ShippingOptionData>
     *
     * @throws ShippingPriceUnavailable
     */
    private function cached(ShippingPriceStrategy $strategy, ShippingPriceRequest $request): array
    {
        $key = "shipping:price:{$strategy->key()}:{$request->cacheKey()}";
        $cached = Cache::get($key);

        if (is_array($cached)) {
            return array_values(array_map(fn (array $option): ShippingOptionData => ShippingOptionData::fromArray($option), $cached));
        }

        $options = $strategy->options($request);
        Cache::put($key, array_map(fn (ShippingOptionData $option): array => $option->toArray(), $options), now()->addMinutes($this->cacheMinutes));

        return $options;
    }

    /**
     * The flat rate with the handling fee, for a cart with no address yet (nothing packed, so no box share).
     */
    public function flatRateOption(): ShippingOptionData
    {
        return $this->estimated(FlatRateShippingPrice::option($this->settings->shippingFlatRate()), $this->rounded($this->settings->shippingHandlingFee()));
    }

    /**
     * The box, packing and trip to the branch (rial, rounded up): the handling fee plus the customer's share of the
     * latest purchase price of every parcel's box.
     */
    private function packing(ShippingPriceRequest $request): int
    {
        $boxes = 0;

        foreach ($request->parcels as $parcel) {
            $boxes += $parcel->box->latestPrice ?? 0;
        }

        return $this->rounded($this->settings->shippingHandlingFee() + $boxes * $this->settings->shippingBoxCostSharePercent() / 100);
    }

    /**
     * A fallback's price stands in for the carrier's; the store's markup is not added to it.
     */
    private function estimated(ShippingOptionData $option, int $packing): ShippingOptionData
    {
        return $option->withBreakdown(new ShippingPriceBreakdownData(
            carrierLabel: self::ESTIMATED_CARRIER_LABEL,
            carrier: $this->rounded($option->price),
            packing: $packing,
        ));
    }

    private function rounded(float $price): int
    {
        return $this->roundUpToRial > 0 ? (int) (ceil($price / $this->roundUpToRial) * $this->roundUpToRial) : (int) ceil($price);
    }
}

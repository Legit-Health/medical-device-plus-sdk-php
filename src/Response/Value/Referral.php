<?php

declare(strict_types=1);

namespace LegitHealth\MedicalDevicePlus\Response\Value;

/**
 * How soon the case needs referral, and whether referral is recommended (device 0.0.0.0 and later).
 */
final readonly class Referral
{
    /**
     * @param float|null $urgencyDays referral urgency of the case in days, to one decimal: the target referral time whose
     *                                urgency equals the probability-weighted urgency of the case. It orders cases by how
     *                                soon they need referral, lowest first, and is not a deadline. Null when every
     *                                condition with a target referral time has a probability of zero.
     * @param bool $isRecommended true when `urgencyDays` is at or below the validated referral operating point, false
     *                            otherwise, including when `urgencyDays` is null
     */
    public function __construct(
        public ?float $urgencyDays,
        public bool $isRecommended,
    ) {
    }

    /**
     * @param array<string, mixed> $json
     */
    public static function fromJson(array $json): self
    {
        return new self(Json::optionalFloat($json, 'urgencyDays'), Json::bool($json, 'isRecommended'));
    }
}

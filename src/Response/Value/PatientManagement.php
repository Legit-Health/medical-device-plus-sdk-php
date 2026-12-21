<?php

declare(strict_types=1);

namespace LegitHealth\MedicalDevicePlus\Response\Value;

/**
 * Values for the management of the patient in the care pathway, computed from the probability distribution through
 * the condition catalogue of the model version in use. Sent by device 0.0.0.0 and later, in place of `riskMetrics`.
 * The values support prioritisation and are not a diagnosis.
 */
final readonly class PatientManagement
{
    /**
     * @param ProbabilityNode $condition what kind of condition the image is likely to show. Its probability is 100 minus
     *                                   the probability of `Non-specific finding`; its categories are the seven
     *                                   epidemiological categories (infectious, inflammatory, neoplasm, autoimmune,
     *                                   vascular, genodermatoses, other). `category('neoplasm', 'malignant')` is the
     *                                   malignancy-prioritisation gauge; a low value does not rule out malignancy.
     * @param Referral $referral how soon the case needs referral, and whether referral is recommended
     */
    public function __construct(
        public ProbabilityNode $condition,
        public Referral $referral,
    ) {
    }

    /**
     * @param array<string, mixed> $json
     */
    public static function fromJson(array $json): self
    {
        return new self(
            ProbabilityNode::fromJson(Json::object($json, 'condition')),
            Referral::fromJson(Json::object($json, 'referral')),
        );
    }
}

<?php

declare(strict_types=1);

namespace LegitHealth\MedicalDevicePlus\Response\Value;

final readonly class DifferentialDiagnosis
{
    /**
     * Each device version sends one of the two blocks: 1.2.1.0 sends `riskMetrics`, 0.0.0.0 sends `patientManagement`.
     * At least one of them is set.
     *
     * @param list<ConditionHypothesis> $hypotheses ranked, highest probability first
     * @param RiskMetrics|null $riskMetrics sent by device 1.2.1.0, null when absent
     * @param PatientManagement|null $patientManagement sent by device 0.0.0.0 and later, null when absent
     */
    public function __construct(
        public array $hypotheses,
        public ?RiskMetrics $riskMetrics,
        public float $entropy,
        public ?PatientManagement $patientManagement = null,
    ) {
    }

    /**
     * @param array<string, mixed> $json
     */
    public static function fromJson(array $json): self
    {
        $riskMetrics = Json::optionalObject($json, 'riskMetrics');
        $patientManagement = Json::optionalObject($json, 'patientManagement');
        if ($riskMetrics === null && $patientManagement === null) {
            throw Json::unexpected('riskMetrics" or "patientManagement', 'an object');
        }

        return new self(
            array_map(ConditionHypothesis::fromJson(...), Json::list($json, 'hypotheses')),
            $riskMetrics === null ? null : RiskMetrics::fromJson($riskMetrics),
            Json::float($json, 'entropy'),
            $patientManagement === null ? null : PatientManagement::fromJson($patientManagement),
        );
    }

    public function topHypothesis(): ?ConditionHypothesis
    {
        return $this->hypotheses[0] ?? null;
    }
}

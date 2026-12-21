<?php

declare(strict_types=1);

namespace LegitHealth\MedicalDevicePlus\Tests\Unit;

use LegitHealth\MedicalDevicePlus\Response\DiagnosisSupportResponse;
use LegitHealth\MedicalDevicePlus\Tests\Support\Fixtures;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use UnexpectedValueException;

final class DiagnosisSupportResponseTest extends TestCase
{
    public function testParsesTheCanonicalDiagnosisReport(): void
    {
        $response = DiagnosisSupportResponse::fromJson(Fixtures::report(), 'report-123');

        self::assertSame('report-123', $response->reportId);
        self::assertSame('3f1c1b8e-8a5e-4b8a-9a43-0c6f7c1e2d11', $response->identifier);
        self::assertSame('2026-11-23T10:15:30+00:00', $response->issuedAt?->format(DATE_ATOM));
        self::assertSame(1.25, $response->analysisDurationInSeconds());

        $findings = $response->studyAggregate;
        self::assertSame('psoriasis', $findings->topHypothesis()?->identifier);
        self::assertSame(88.1, $findings->hypotheses[0]->probability);
        self::assertSame('EA90', $findings->hypotheses[0]->concepts[0]->code);
        self::assertSame('aGVhdG1hcA==', $findings->hypotheses[0]->attentionMap?->data);
        self::assertSame([], $findings->hypotheses[1]->concepts);
        self::assertNull($findings->hypotheses[1]->attentionMap);
        self::assertSame(23.4, $findings->entropy);

        $risk = $response->riskMetrics();
        self::assertNotNull($risk);
        self::assertSame(97.5, $risk->anyConditionProbability);
        self::assertSame(1.2, $risk->malignantConditionProbability);
        self::assertSame(0.8, $risk->pigmentedConditionProbability);
        self::assertSame(12.0, $risk->referralProbability);
        self::assertSame(2.5, $risk->urgentReferralProbability);
        self::assertSame(9.5, $risk->highPriorityReferralProbability);
        self::assertNull($findings->patientManagement);
        self::assertNull($response->imageAnalyses[0]->findings->patientManagement);

        self::assertCount(2, $response->imageAnalyses);
        $first = $response->imageAnalyses[0]->technicalSummary;
        self::assertTrue($first->isAssessable);
        self::assertSame('good', $first->imageQuality->interpretation);
        self::assertSame('dermatological', $first->imageDomain->category);
        self::assertSame('clinical', $first->imageModality?->category);
        $second = $response->imageAnalyses[1]->technicalSummary;
        self::assertSame(['blur'], $second->imageQuality->qualityIssues);
        self::assertNull($second->imageModality);
        self::assertSame([1], $response->indexesOfNonAssessableImages());
    }

    public function testFailsClearlyOnAnUnexpectedShape(): void
    {
        $report = Fixtures::report();
        unset($report['studyAggregate']['findings']['riskMetrics']);

        $this->expectException(UnexpectedValueException::class);
        $this->expectExceptionMessage('"riskMetrics"');
        DiagnosisSupportResponse::fromJson($report);
    }

    public function testParsesThePatientManagementOfDevice0000(): void
    {
        $response = DiagnosisSupportResponse::fromJson(Fixtures::patientManagementReport());

        $study = $response->studyAggregate;
        self::assertNull($study->riskMetrics);
        self::assertNull($response->riskMetrics());
        self::assertSame('Severe inflammatory acne', $study->topHypothesis()?->identifier);
        self::assertSame(53.424209312836666, $study->entropy);

        $management = $study->patientManagement;
        self::assertNotNull($management);
        self::assertSame(13.1, $management->referral->urgencyDays);
        self::assertTrue($management->referral->isRecommended);
        self::assertSame(99.93994825636037, $management->condition->probability);
        self::assertSame(
            ['infectious', 'inflammatory', 'neoplasm', 'autoimmune', 'vascular', 'genodermatoses', 'other'],
            array_keys($management->condition->categories),
        );
        self::assertSame(73.17730110662524, $management->condition->categories['other']->probability);
        self::assertSame([], $management->condition->categories['other']->categories);
        self::assertSame(['malignant', 'preMalignant', 'benign'], array_keys($management->condition->categories['neoplasm']->categories));

        self::assertCount(2, $response->imageAnalyses);
        $first = $response->imageAnalyses[0]->findings;
        self::assertNull($first->riskMetrics);
        self::assertSame(13.1, $first->patientManagement?->referral->urgencyDays);
        self::assertSame(2.328201965428889, $first->patientManagement->condition->category('neoplasm', 'malignant')?->probability);
        self::assertSame([], $response->imageAnalyses[0]->technicalSummary->imageQuality->qualityIssues);
        self::assertSame(100.0, $response->imageAnalyses[0]->technicalSummary->imageDomain->confidence);
    }

    public function testReadsAReferralThatIsNotNeeded(): void
    {
        $response = DiagnosisSupportResponse::fromJson(Fixtures::patientManagementReport());

        $referral = $response->imageAnalyses[1]->findings->patientManagement?->referral;
        self::assertNotNull($referral);
        self::assertNull($referral->urgencyDays);
        self::assertFalse($referral->isRecommended);
        self::assertSame(100.0, $response->imageAnalyses[1]->findings->patientManagement?->condition->probability);
        self::assertSame(13.1, $response->studyAggregate->patientManagement?->referral->urgencyDays);
    }

    public function testReachesADescendantOfTheConditionTreeByPath(): void
    {
        $condition = DiagnosisSupportResponse::fromJson(Fixtures::patientManagementReport())->studyAggregate->patientManagement?->condition;
        self::assertNotNull($condition);

        self::assertSame($condition, $condition->category());
        self::assertSame(6.819243292557076, $condition->category('neoplasm')?->probability);
        self::assertSame(0.1927079923916608, $condition->category('neoplasm', 'malignant', 'melanoma')?->probability);
        self::assertSame(2.135493973037228, $condition->category('neoplasm', 'malignant', 'otherMalignant')?->probability);
        self::assertSame([], $condition->category('neoplasm', 'malignant', 'melanoma')->categories);
        self::assertNull($condition->category('neoplasm', 'malignant', 'melanoma', 'nodular'));
        self::assertNull($condition->category('malignant'));
        self::assertNull($condition->category('neoplasm', 'other_malignant'));
    }

    public function testReadsBothBlocksWhenTheDeviceSendsBoth(): void
    {
        $report = Fixtures::report();
        $report['studyAggregate']['findings']['patientManagement'] = Fixtures::patientManagementReport()['studyAggregate']['findings']['patientManagement'];

        $study = DiagnosisSupportResponse::fromJson($report)->studyAggregate;
        self::assertSame(12.0, $study->riskMetrics?->referralProbability);
        self::assertSame(13.1, $study->patientManagement?->referral->urgencyDays);
    }

    public function testFailsWhenNeitherRiskMetricsNorPatientManagementIsSent(): void
    {
        $report = Fixtures::patientManagementReport();
        unset($report['imageAnalyses'][1]['findings']['patientManagement']);

        $this->expectException(UnexpectedValueException::class);
        $this->expectExceptionMessage('Unexpected response from Legit.Health Plus: "riskMetrics" or "patientManagement" should be an object');
        DiagnosisSupportResponse::fromJson($report);
    }

    public function testFailsWhenPatientManagementIsIncomplete(): void
    {
        $report = Fixtures::patientManagementReport();
        unset($report['studyAggregate']['findings']['patientManagement']['referral']['isRecommended']);

        $this->expectException(UnexpectedValueException::class);
        $this->expectExceptionMessage('"isRecommended" should be a boolean');
        DiagnosisSupportResponse::fromJson($report);
    }

    #[DataProvider('durations')]
    public function testParsesIso8601Durations(string $duration, float $seconds): void
    {
        $report = Fixtures::report();
        $report['analysisDuration'] = $duration;

        self::assertEqualsWithDelta($seconds, DiagnosisSupportResponse::fromJson($report)->analysisDurationInSeconds(), 1e-9);
    }

    /**
     * @return iterable<array{string, float}>
     */
    public static function durations(): iterable
    {
        yield ['PT0.5S', 0.5];
        yield ['PT2S', 2.0];
        yield ['PT1M3.25S', 63.25];
        yield ['PT1H', 3600.0];
        yield ['P1DT1S', 86401.0];
    }
}

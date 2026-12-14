<?php

declare(strict_types=1);

namespace LegitHealth\MedicalDevicePlus\Response;

use LegitHealth\MedicalDevicePlus\Response\Value\Json;

/**
 * The release of Legit.Health Plus that answers, from `GET /v1.0/device/release`.
 */
final readonly class DeviceReleaseResponse
{
    /**
     * @param string $version e.g. 1.2.0.2
     * @param string $environment e.g. staging or production
     */
    public function __construct(
        public string $name,
        public string $version,
        public string $environment,
    ) {
    }

    /**
     * @param array<mixed> $json
     */
    public static function fromJson(array $json): self
    {
        return new self(Json::string($json, 'name'), Json::string($json, 'version'), Json::string($json, 'environment'));
    }
}

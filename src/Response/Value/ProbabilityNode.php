<?php

declare(strict_types=1);

namespace LegitHealth\MedicalDevicePlus\Response\Value;

/**
 * A node of the condition tree in `patientManagement`: a probability from 0 to 100 and, when the node has children,
 * its categories. A parent equals the sum of its children.
 *
 * Device 0.0.0.0 sends this tree, keys in camelCase:
 * condition > infectious, inflammatory, neoplasm (> malignant (> melanoma, otherMalignant), preMalignant, benign),
 * autoimmune, vascular, genodermatoses, other.
 */
final readonly class ProbabilityNode
{
    /**
     * @param float $probability from 0 to 100
     * @param array<string, ProbabilityNode> $categories children by key, exactly as the device sends them; empty for a leaf
     */
    public function __construct(
        public float $probability,
        public array $categories,
    ) {
    }

    /**
     * @param array<string, mixed> $json
     */
    public static function fromJson(array $json): self
    {
        $categories = Json::optionalObject($json, 'categories') ?? [];
        $children = [];
        foreach (array_keys($categories) as $key) {
            $children[$key] = self::fromJson(Json::object($categories, $key));
        }

        return new self(Json::float($json, 'probability'), $children);
    }

    /**
     * The descendant at the given path of keys, e.g. `category('neoplasm', 'malignant', 'melanoma')`.
     * Returns null when a key on the path does not exist, and the node itself when no key is given.
     */
    public function category(string ...$path): ?self
    {
        $node = $this;
        foreach ($path as $key) {
            $node = $node->categories[$key] ?? null;
            if ($node === null) {
                return null;
            }
        }

        return $node;
    }
}

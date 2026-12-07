<?php

namespace App\Data;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;

class SparePartData extends Data
{
    public function __construct(
        public int $struct_id,
        public string $name,
        public string $part_number,
        public ?string $alternative_part_number,
        public ?string $eu_hs_code,
        public ?float $price = null,
        public ?string $discount_code,
        public int|float $stock,
        public string $group,
        public ?float $weight = null,
        public ?float $width = null,
        public ?float $length = null,
        public ?float $height = null,
    ) {}
}

<?php

namespace Tests\Unit;

use App\Services\StudioNames;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class StudioNamesTest extends TestCase
{
    public static function studios(): array
    {
        return [
            ['Team Cherry', ['Team Cherry']],
            ['Kyle Thompson, Top Hat Studios, Inc.', ['Kyle Thompson', 'Top Hat Studios, Inc.']],
            ['Kyle Thompson, Top Hat Studios Inc', ['Kyle Thompson', 'Top Hat Studios Inc']],
            ['Shanghai Hode Information Technology Co.,Ltd.', ['Shanghai Hode Information Technology Co.,Ltd.']],
            ['Gamirror Games, INTRAGAMES CO., LTD.', ['Gamirror Games', 'INTRAGAMES CO., LTD.']],
            ['WayForward, Limited Run Games', ['WayForward', 'Limited Run Games']],
            ['\"Klardonics Digital, Ltd, tsuwami\"', ['Klardonics Digital, Ltd', 'tsuwami']],
            ['Idea factory, Compile heart, HYDE', ['Idea factory', 'Compile heart', 'HYDE']],
            ['', []],
            [null, []],
        ];
    }

    #[DataProvider('studios')]
    public function test_it_splits_the_names(?string $studios, array $names): void
    {
        $this->assertSame($names, StudioNames::split($studios));
    }
}

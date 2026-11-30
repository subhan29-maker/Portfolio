<?php

namespace Tests\Unit;

use App\Enums\ProjectLiveStatus;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ProjectLiveStatusTest extends TestCase
{
    /**
     * @return array<string, array{ProjectLiveStatus, bool, bool}>
     */
    public static function liveStatusCases(): array
    {
        return [
            'automatic without URL' => [ProjectLiveStatus::Automatic, false, false],
            'automatic with URL' => [ProjectLiveStatus::Automatic, true, true],
            'manual live without URL' => [ProjectLiveStatus::ManualLive, false, true],
            'manual live with URL' => [ProjectLiveStatus::ManualLive, true, true],
            'manual not yet without URL' => [ProjectLiveStatus::ManualNotYet, false, false],
            'manual not yet with URL' => [ProjectLiveStatus::ManualNotYet, true, false],
        ];
    }

    #[DataProvider('liveStatusCases')]
    public function test_mode_and_url_resolve_the_public_live_state(
        ProjectLiveStatus $mode,
        bool $hasLiveUrl,
        bool $expectedLive,
    ): void {
        $this->assertSame($expectedLive, $mode->isLive($hasLiveUrl));
    }
}

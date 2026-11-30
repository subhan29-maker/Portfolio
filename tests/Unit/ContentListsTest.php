<?php

namespace Tests\Unit;

use App\Support\ContentLists;
use PHPUnit\Framework\TestCase;

class ContentListsTest extends TestCase
{
    public function test_lines_keep_repeated_non_empty_lines_in_order(): void
    {
        $this->assertSame(
            ['Laravel', 'Laravel', 'MySQL'],
            ContentLists::lines(" Laravel \n\nLaravel\nMySQL\n ")
        );
    }

    public function test_the_textarea_helpers_keep_repeated_rows(): void
    {
        $this->assertSame([
            ['label' => 'PHP', 'value' => 'Backend'],
            ['label' => 'PHP', 'value' => 'Tests'],
        ], ContentLists::pairs("PHP | Backend\nPHP | Tests"));

        $this->assertSame(
            "PHP | Backend\nPHP | Tests",
            ContentLists::pairsText([
                ['label' => 'PHP', 'value' => 'Backend'],
                ['label' => 'PHP', 'value' => 'Tests'],
            ])
        );
    }
}

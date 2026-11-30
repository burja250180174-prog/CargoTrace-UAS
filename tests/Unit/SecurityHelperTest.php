<?php

namespace Tests\Unit;

use App\Support\SecurityHelper;
use PHPUnit\Framework\TestCase;

class SecurityHelperTest extends TestCase
{
    public function test_sanitize_search_strips_control_characters_trims_and_bounds_length(): void
    {
        $dirty = "  \x00\x07CT-2026\n\t   ABC  ";
        $this->assertSame('CT-2026 ABC', SecurityHelper::sanitizeSearch($dirty));

        $long = str_repeat('A', 250);
        $sanitized = SecurityHelper::sanitizeSearch($long, 100);
        $this->assertSame(100, mb_strlen($sanitized));
    }

    public function test_escape_like_and_like_pattern_neutralize_sql_wildcards(): void
    {
        $this->assertSame('\\%\\_\\\\test', SecurityHelper::escapeLike('%_\\test'));
        $this->assertSame('%\\%\\_100%', SecurityHelper::likePattern('%_100'));
        $this->assertNull(SecurityHelper::likePattern("   \x00\t "));
    }
}

<?php
namespace Tests\Unit;
use App\Support\HtmlSanitizer;
use App\Support\Slugger;
use PHPUnit\Framework\TestCase;
class SluggerSanitizerTest extends TestCase
{
    public function test_persian_slug(): void { $this->assertSame('سلام-دنیا-۲۰۲۶', Slugger::make('سلام دنیا ۲۰۲۶!')); }
    public function test_sanitizer_removes_script_and_handlers(): void
    {
        $out = HtmlSanitizer::clean('<p onclick="x()">سلام</p><script>bad()</script><a href="https://example.com" target="_blank">لینک</a>');
        $this->assertStringContainsString('سلام', $out);
        $this->assertStringNotContainsString('script', $out);
        $this->assertStringNotContainsString('onclick', $out);
        $this->assertStringContainsString('rel="noopener noreferrer"', $out);
    }
}

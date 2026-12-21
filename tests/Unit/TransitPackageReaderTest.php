<?php

namespace Tests\Unit;

use App\Support\TransitPackageReader;
use PHPUnit\Framework\TestCase;

class TransitPackageReaderTest extends TestCase
{
    public function test_reads_language_pair_from_project_file(): void
    {
        $contents = "[Admin]\r\nVersion=2\r\n[Languages]\r\nIsSingleLangProj=0\r\nSourceLanguage=1031\r\nTargetLanguage=2057\r\n[Other]\r\nTargetLanguage=1036\r\n";

        $this->assertSame(['source' => 'DE', 'target' => 'EN-GB'], TransitPackageReader::parseProjectFile($contents));
    }

    public function test_unknown_language_code_is_kept_as_number(): void
    {
        $contents = "[Languages]\nSourceLanguage=9999\nTargetLanguage=1036\n";

        $this->assertSame(['source' => '9999', 'target' => 'FR'], TransitPackageReader::parseProjectFile($contents));
    }

    public function test_missing_languages_section_returns_null(): void
    {
        $this->assertNull(TransitPackageReader::parseProjectFile("[Admin]\nVersion=2\n"));
    }
}

<?php
declare(strict_types=1);
namespace App\Integrations\OCR;
use App\Integrations\Identity\{FixtureCase,FixtureRegistry,OcrResult};
use InvalidArgumentException;
final readonly class MockOcrProvider implements OcrProvider
{
    public function __construct(private FixtureRegistry $registry) {}
    public function extract(FixtureCase $case): OcrResult
    {
        $this->registry->requireTrusted($case);
        if ($case->method !== 'MOCK_OCR') throw new InvalidArgumentException('OCR method not allowed.');
        return $case->extracted === null ? OcrResult::failure() : OcrResult::success($case->extracted);
    }
}

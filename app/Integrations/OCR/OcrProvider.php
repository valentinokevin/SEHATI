<?php
declare(strict_types=1);
namespace App\Integrations\OCR;
use App\Integrations\Identity\{FixtureCase,OcrResult};
interface OcrProvider { public function extract(FixtureCase $case): OcrResult; }

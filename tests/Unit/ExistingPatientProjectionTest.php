<?php
 declare(strict_types=1);
 namespace Tests\Unit;
 use PHPUnit\Framework\TestCase;
 use App\Services\Identity\ExistingPatientProjection;
 final class ExistingPatientProjectionTest extends TestCase {
 public function test_unicode_and_nullable_fields_are_preserved(): void {
 $this->assertSame(['patient_id'=>'fixture','name_initials'=>'É. Á.','birth_year'=>null,'sex'=>null],ExistingPatientProjection::mask('fixture','Éva Áminah',null,null));
 $this->assertSame(['patient_id'=>'fixture','name_initials'=>'S. A.','birth_year'=>1968,'sex'=>'F'],ExistingPatientProjection::mask('fixture','Siti Aminah','1968-05-12','F'));
 }
 }

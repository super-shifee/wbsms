<?php

namespace Database\Seeders;

use App\Models\AcademicYear;
use App\Models\Semester;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AcademicYearSemesterSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            AcademicYear::query()->update(['is_active' => false]);

            $academicYears = [
                [
                    'label' => '2025/2026',
                    'start_date' => '2025-09-01',
                    'end_date' => '2026-08-31',
                    'is_active' => false,
                    'one' => ['2025-09-01', '2026-01-31', '2025-09-15', '2026-01-15', '2026-01-16', '2026-01-31'],
                    'two' => ['2026-02-01', '2026-06-30', '2026-02-15', '2026-06-15', '2026-06-16', '2026-06-30'],
                    'summer' => ['2026-07-01', '2026-08-31', '2026-07-01', '2026-08-15', '2026-08-16', '2026-08-31'],
                ],
                [
                    'label' => '2026/2027',
                    'start_date' => '2026-09-01',
                    'end_date' => '2027-08-31',
                    'is_active' => true,
                    'one' => ['2026-09-01', '2027-01-31', '2026-09-15', '2027-01-15', '2027-01-16', '2027-01-31'],
                    'two' => ['2027-02-01', '2027-06-30', '2027-02-15', '2027-06-15', '2027-06-16', '2027-06-30'],
                    'summer' => ['2027-07-01', '2027-08-31', '2027-07-01', '2027-08-15', '2027-08-16', '2027-08-31'],
                ],
                [
                    'label' => '2027/2028',
                    'start_date' => '2027-09-01',
                    'end_date' => '2028-08-31',
                    'is_active' => false,
                    'one' => ['2027-09-01', '2028-01-31', '2027-09-15', '2028-01-15', '2028-01-16', '2028-01-31'],
                    'two' => ['2028-02-01', '2028-06-30', '2028-02-15', '2028-06-15', '2028-06-16', '2028-06-30'],
                    'summer' => ['2028-07-01', '2028-08-31', '2028-07-01', '2028-08-15', '2028-08-16', '2028-08-31'],
                ],
            ];

            foreach ($academicYears as $academicYearData) {
                $academicYear = AcademicYear::updateOrCreate(
                    ['label' => $academicYearData['label']],
                    [
                        'label' => $academicYearData['label'],
                        'start_date' => $academicYearData['start_date'],
                        'end_date' => $academicYearData['end_date'],
                        'is_active' => $academicYearData['is_active'],
                    ],
                );

                $semesterData = [
                    1 => ['name' => 'Semester I', 'dates' => $academicYearData['one']],
                    2 => ['name' => 'Semester II', 'dates' => $academicYearData['two']],
                    3 => ['name' => 'Summer', 'dates' => $academicYearData['summer']],
                ];

                foreach ($semesterData as $number => $semester) {
                    [$startDate, $endDate, $classStart, $classEnd, $examStart, $examEnd] = $semester['dates'];

                    Semester::updateOrCreate(
                        ['academic_year_id' => $academicYear->id, 'number' => $number],
                        [
                            'name' => $semester['name'],
                            'start_date' => $startDate,
                            'end_date' => $endDate,
                            'class_start_date' => $classStart,
                            'class_end_date' => $classEnd,
                            'exam_period_start_date' => $examStart,
                            'exam_period_end_date' => $examEnd,
                        ],
                    );
                }
            }
        });
    }
}

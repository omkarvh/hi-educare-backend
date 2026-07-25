{{-- This view contains the complex logic for building the main marks table --}}
@php
    $grades = \App\Models\Grade::orderBy('max_percentage', 'desc')->get();

    function getGradeForPercentage($percentage, $grades) {
        foreach ($grades as $grade) {
            if ($percentage >= $grade->min_percentage && $percentage <= $grade->max_percentage) {
                return $grade->name;
            }
        }
        return 'N/A';
    }
@endphp

<table class="marks-table" style="width:100%; border-collapse: collapse; font-size: 12px;">
    <thead>
        <tr class="table-header" style="background-color: #f2f2f2; font-weight: bold;">
            <th rowspan="2" style="border: 1px solid #ccc; padding: 6px; text-align: center;">@term('subject')</th>
            @foreach ($setup->exams as $exam)
                <th colspan="3" style="border: 1px solid #ccc; padding: 6px; text-align: center;">{{ $exam->name }}</th>
            @endforeach
            <th colspan="3" style="border: 1px solid #ccc; padding: 6px; text-align: center;">Grand Total</th>
        </tr>
        <tr class="table-header" style="background-color: #f2f2f2; font-weight: bold;">
            @foreach ($setup->exams as $exam)
                <th style="border: 1px solid #ccc; padding: 6px; text-align: center;">Marks</th>
                <th style="border: 1px solid #ccc; padding: 6px; text-align: center;">Total</th>
                <th style="border: 1px solid #ccc; padding: 6px; text-align: center;">Grade</th>
            @endforeach
            <th style="border: 1px solid #ccc; padding: 6px; text-align: center;">Marks</th>
            <th style="border: 1px solid #ccc; padding: 6px; text-align: center;">Total</th>
            <th style="border: 1px solid #ccc; padding: 6px; text-align: center;">Grade</th>
        </tr>
    </thead>
    <tbody>
        @php
            $grandTotalObtained = 0;
            $grandTotalMax = 0;
        @endphp

        @foreach ($subjects as $subject)
            <tr>
                <td class="subject-name" style="border: 1px solid #ccc; padding: 6px; text-align: left; font-weight: bold;">{{ $subject->name }}</td>
                @php
                    $consolidatedSubjectObtained = 0;
                    $consolidatedSubjectMax = 0;
                @endphp

                @foreach ($setup->exams as $exam)
                    @php
                        $termMarks = $marks->where('distribution.exam_id', $exam->id)->where('distribution.subject_id', $subject->id);
                        $termMax = $termMarks->sum('distribution.max_marks');
                        $termObtained = $termMarks->sum('marks_obtained');
                        $isAbsent = $termMarks->where('attendance_status', 'absent')->isNotEmpty();
                        $termPercentage = ($termMax > 0) ? ($termObtained / $termMax) * 100 : 0;
                        $termGrade = getGradeForPercentage($termPercentage, $grades);
                    @endphp
                    <td class="marks-cell" style="border: 1px solid #ccc; padding: 6px; text-align: center;">{!! $isAbsent ? '<b>AB</b>' : $termObtained !!}</td>
                    <td class="marks-cell" style="border: 1px solid #ccc; padding: 6px; text-align: center;">{{ $termMax }}</td>
                    <td class="marks-cell" style="border: 1px solid #ccc; padding: 6px; text-align: center;">{{ $termGrade }}</td>
                    @php
                        $consolidatedSubjectObtained += $termObtained;
                        $consolidatedSubjectMax += $termMax;
                    @endphp
                @endforeach

                @php
                    $grandTotalObtained += $consolidatedSubjectObtained;
                    $grandTotalMax += $consolidatedSubjectMax;
                    $finalSubPercentage = ($consolidatedSubjectMax > 0) ? ($consolidatedSubjectObtained / $consolidatedSubjectMax) * 100 : 0;
                    $finalSubGrade = getGradeForPercentage($finalSubPercentage, $grades);
                @endphp

                <td class="total-marks-cell" style="border: 1px solid #ccc; padding: 6px; text-align: center; font-weight: bold; background-color: #f8f8f8;"><b>{{ $consolidatedSubjectObtained }}</b></td>
                <td class="total-marks-cell" style="border: 1px solid #ccc; padding: 6px; text-align: center; font-weight: bold; background-color: #f8f8f8;"><b>{{ $consolidatedSubjectMax }}</b></td>
                <td class="total-marks-cell" style="border: 1px solid #ccc; padding: 6px; text-align: center; font-weight: bold; background-color: #f8f8f8;"><b>{{ $finalSubGrade }}</b></td>
            </tr>
        @endforeach
    </tbody>
    <tfoot class="table-footer" style="font-weight: bold; background-color: #e9e9e9;">
        @php
            $finalPercentage = ($grandTotalMax > 0) ? ($grandTotalObtained / $grandTotalMax) * 100 : 0;
            $finalGrade = getGradeForPercentage($finalPercentage, $grades);
        @endphp
        <tr>
            <td colspan="{{ (count($setup->exams) * 3) + 1 }}" style="border: 1px solid #ccc; padding: 6px; text-align: right;">Overall Result</td>
            <td style="border: 1px solid #ccc; padding: 6px; text-align: center;"><b>{{ $grandTotalObtained }}</b></td>
            <td style="border: 1px solid #ccc; padding: 6px; text-align: center;"><b>{{ $grandTotalMax }}</b></td>
            <td style="border: 1px solid #ccc; padding: 6px; text-align: center;"><b>{{ $finalGrade }}</b></td>
        </tr>
    </tfoot>
</table>
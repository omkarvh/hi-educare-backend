{{-- This view contains the logic for building the cocurricular activities table --}}
@if($cocurricularGrades->isNotEmpty())
<br>
<h4 class="section-title" style="text-align: center; margin: 25px 0 15px 0; font-size: 18px; font-weight: 600; color: #4a90e2;">Co-Scholastic Areas</h4>
<table class="cocurricular-table" style="width: 100%; margin: 15px auto; border-collapse: collapse; font-size: 13px;">
    <thead>
        <tr class="table-header" style="background-color: #f2f2f2; font-weight: bold;">
            <th style="border: 1px solid #ddd; padding: 8px; text-align: center;">Activity / Skill</th>
            <th style="border: 1px solid #ddd; padding: 8px; text-align: center;">Grade</th>
            <th style="border: 1px solid #ddd; padding: 8px; text-align: center;">Remarks</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($cocurricularGrades as $grade)
            <tr>
                <td class="area-name" style="border: 1px solid #ddd; padding: 8px; text-align: left; font-weight: 600;">{{ $grade->area->name }}</td>
                <td class="grade-cell" style="border: 1px solid #ddd; padding: 8px; text-align: center; font-weight: bold;">{{ $grade->grade }}</td>
                <td style="border: 1px solid #ddd; padding: 8px; text-align: center;">{{ $grade->remarks }}</td>
            </tr>
        @endforeach
    </tbody>
</table>
@endif
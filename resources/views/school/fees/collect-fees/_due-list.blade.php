{{-- tplDataTable() adds the .tpl-table skin + wrapping .tpl-dt-card automatically
     (see index.blade.php js). Keep this markup minimal — no manual card/teal header. --}}
<table id="due-fees-table" class="table w-100">
    <thead>
        <tr>
            <th>Admission No</th>
            <th>Student Name</th>
            <th>@term('class') (@term('section'))</th>
            <th>Total Due Amount</th>
            <th>Action</th>
        </tr>
    </thead>
    <tbody></tbody>
</table>

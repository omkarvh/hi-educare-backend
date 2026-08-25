<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Generated Marksheet</title>
    <style>
        body {
            background-color: #f4f6f9;
            font-family: Arial, sans-serif;
        }

        .controls {
            padding: 15px;
            text-align: center;
            background-color: #343a40;
        }

        .btn {
            display: inline-block;
            font-weight: 400;
            color: #fff;
            text-align: center;
            vertical-align: middle;
            user-select: none;
            background-color: #007bff;
            border: 1px solid transparent;
            padding: .375rem .75rem;
            font-size: 1rem;
            line-height: 1.5;
            border-radius: .25rem;
            cursor: pointer;
            text-decoration: none;
        }

        .content-wrapper {
            background-color: #fff;
            padding: 20px;
            margin: 20px;
        }

        .alert {
            padding: 15px;
            margin-bottom: 20px;
            border: 1px solid transparent;
            border-radius: 4px;
        }

        .alert-danger {
            color: #a94442;
            background-color: #f2dede;
            border-color: #ebccd1;
        }

        .alert-success {
            color: #3c763d;
            background-color: #dff0d8;
            border-color: #d6e9c6;
        }

        .alert-warning {
            color: #8a6d3b;
            background-color: #fcf8e3;
            border-color: #faebcc;
        }

        @media print {

            .controls,
            .alert {
                display: none !important;
            }

            body {
                background-color: #fff;
            }

            .content-wrapper {
                margin: 0;
                padding: 0;
            }
        }
    </style>
</head>

<body>
    @if(session('error'))<div class="alert alert-danger" style="margin: 20px; text-align: center;">{{ session('error') }}</div>@endif
    @if(session('success'))<div class="alert alert-success" style="margin: 20px; text-align: center;">{{ session('success') }}</div>@endif
    @if(!empty($enrollmentLabel))<div class="alert alert-warning" style="margin: 20px; text-align: center;"><strong>Heads-up:</strong> {{ $student->full_name }} is marked <strong>{{ $enrollmentLabel }}</strong> in this session — this marksheet is being generated from the class register. (This note is hidden when you print.)</div>@endif
    <div class="controls">
        <a href="javascript:window.print()" class="btn">Print Marksheet</a>
        <!--a href="javascript:window.print()" class="btn">Print Marksheet</a-->
        <form action="{{ route('school.marksheet.download') }}" method="POST" style="display: inline-block; margin-left: 10px;">
            @csrf
            <input type="hidden" name="student_id" value="{{ $student->id }}">
            <input type="hidden" name="report_card_setup_id" value="{{ $setup->id }}">
            <button type="submit" class="btn" style="background-color: #28a745;">📄 Download PDF</button>
        </form>
    </div>
    <div class="content-wrapper">
        {!! $content !!}
    </div>
</body>

</html>
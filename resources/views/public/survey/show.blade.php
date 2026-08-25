<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $survey->title }} · {{ optional($survey->school)->name }}</title>
    <style>
        :root { --primary: #4f46e5; --bg: #f4f5fb; --card: #fff; --text: #1f2430; --muted: #6b7280; --border: #e5e7eb; }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; background: var(--bg); color: var(--text); }
        .wrap { max-width: 680px; margin: 0 auto; padding: 24px 16px 60px; }
        .brand { text-align: center; color: var(--muted); font-size: 14px; margin-bottom: 12px; }
        .card { background: var(--card); border: 1px solid var(--border); border-radius: 14px; overflow: hidden; box-shadow: 0 8px 30px rgba(0,0,0,.05); }
        .head { background: var(--primary); color: #fff; padding: 22px 24px; }
        .head h1 { margin: 0; font-size: 20px; }
        .body { padding: 24px; }
        .desc { color: var(--muted); margin-top: 0; }
        .q { margin-bottom: 26px; }
        .q label.qlabel { display: block; font-weight: 600; margin-bottom: 8px; }
        .req { color: #dc2626; }
        .help { color: var(--muted); font-size: 13px; margin: -4px 0 8px; }
        input[type=text], input[type=date], textarea, select { width: 100%; padding: 10px 12px; border: 1px solid var(--border); border-radius: 8px; font-size: 15px; font-family: inherit; }
        textarea { min-height: 90px; }
        .opt { display: flex; align-items: center; gap: 8px; padding: 8px 10px; border: 1px solid var(--border); border-radius: 8px; margin-bottom: 6px; cursor: pointer; }
        .scale { display: flex; flex-wrap: wrap; gap: 8px; }
        .scale label { border: 1px solid var(--border); border-radius: 8px; min-width: 46px; text-align: center; padding: 10px 0; cursor: pointer; }
        .scale input { display: none; }
        .scale input:checked + span { font-weight: 700; }
        .scale label:has(input:checked) { border-color: var(--primary); background: rgba(79,70,229,.08); }
        .err { color: #dc2626; font-size: 13px; margin-top: 4px; }
        .submit { width: 100%; background: var(--primary); color: #fff; border: 0; border-radius: 10px; padding: 14px; font-size: 16px; font-weight: 600; cursor: pointer; }
        .anon { background: #eef2ff; color: #3730a3; border-radius: 8px; padding: 10px 12px; font-size: 13px; margin-bottom: 16px; }
        .foot { text-align: center; color: var(--muted); font-size: 12px; margin-top: 18px; }
    </style>
</head>
<body>
    <div class="wrap">
        @if(optional($survey->school)->name)<div class="brand">{{ $survey->school->name }}</div>@endif
        <div class="card">
            <div class="head"><h1>{{ $survey->title }}</h1></div>
            <div class="body">
                @if($survey->description)<p class="desc">{{ $survey->description }}</p>@endif
                @if($survey->is_anonymous)<div class="anon">🔒 This survey is anonymous — your answers are not linked to you.</div>@endif

                <form method="POST" action="{{ route('public.survey.submit', $survey->public_token) }}">
                    @csrf
                    @foreach($survey->questions as $q)
                        @php $type = $q->type->value; @endphp
                        @if($type === 'section_break')
                            <h3 style="margin:26px 0 8px;color:var(--primary);">{{ $q->prompt }}</h3>
                            @continue
                        @endif

                        <div class="q">
                            <label class="qlabel">{{ $q->prompt }}@if($q->is_required)<span class="req"> *</span>@endif</label>
                            @if($q->help_text)<div class="help">{{ $q->help_text }}</div>@endif

                            @switch($type)
                                @case('rating')
                                    <div class="scale">
                                        @for($i = $q->scaleMin(); $i <= $q->scaleMax(); $i++)
                                            <label><input type="radio" name="answers[{{ $q->id }}]" value="{{ $i }}" @required($q->is_required)><span>{{ $i }}</span></label>
                                        @endfor
                                    </div>
                                    @break
                                @case('yes_no')
                                    <label class="opt"><input type="radio" name="answers[{{ $q->id }}]" value="yes" @required($q->is_required)> Yes</label>
                                    <label class="opt"><input type="radio" name="answers[{{ $q->id }}]" value="no"> No</label>
                                    @break
                                @case('single_choice')
                                    @foreach($q->choices() as $choice)
                                        <label class="opt"><input type="radio" name="answers[{{ $q->id }}]" value="{{ $choice['id'] }}" @required($q->is_required)> {{ $choice['label'] }}</label>
                                    @endforeach
                                    @break
                                @case('multi_choice')
                                    @foreach($q->choices() as $choice)
                                        <label class="opt"><input type="checkbox" name="answers[{{ $q->id }}][]" value="{{ $choice['id'] }}"> {{ $choice['label'] }}</label>
                                    @endforeach
                                    @break
                                @case('dropdown')
                                    <select name="answers[{{ $q->id }}]" @required($q->is_required)>
                                        <option value="">— Select —</option>
                                        @foreach($q->choices() as $choice)<option value="{{ $choice['id'] }}">{{ $choice['label'] }}</option>@endforeach
                                    </select>
                                    @break
                                @case('long_text')
                                    <textarea name="answers[{{ $q->id }}]" @required($q->is_required)></textarea>
                                    @break
                                @case('date')
                                    <input type="date" name="answers[{{ $q->id }}]" @required($q->is_required)>
                                    @break
                                @default
                                    <input type="text" name="answers[{{ $q->id }}]" maxlength="1000" @required($q->is_required)>
                            @endswitch

                            @error('answers.' . $q->id)<div class="err">{{ $message }}</div>@enderror
                        </div>
                    @endforeach

                    <button type="submit" class="submit">Submit</button>
                </form>
            </div>
        </div>
        <div class="foot">Powered by your school's survey platform</div>
    </div>
</body>
</html>

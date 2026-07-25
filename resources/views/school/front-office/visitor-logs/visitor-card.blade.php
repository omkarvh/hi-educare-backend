<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Visitor Pass #{{ $visitorLog->id }}</title>
    <style>
        /* Basic styling for the gate pass */
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 0;
        }
        .pass-container {
            width: 350px;
            height: 220px;
            border: 2px solid #000;
            padding: 15px;
            margin: 20px auto;
            display: flex;
            flex-direction: column;
        }
        .header {
            text-align: center;
            border-bottom: 1px solid #ccc;
            padding-bottom: 5px;
            margin-bottom: 10px;
        }
        .header h3 {
            margin: 0;
            font-size: 16px;
        }
        .header h4 {
            margin: 5px 0 0;
            font-size: 14px;
            font-weight: bold;
            background: #eee;
            padding: 2px;
        }
        .content {
            display: flex;
            font-size: 12px;
            flex-grow: 1;
        }
        .details {
            width: 70%;
            line-height: 1.6;
        }
        .photo {
            width: 30%;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .photo-box {
            width: 80px;
            height: 90px;
            border: 1px solid #ccc;
            text-align: center;
            line-height: 90px;
            color: #999;
        }
        .footer {
            font-size: 10px;
            text-align: center;
            margin-top: 10px;
            border-top: 1px solid #ccc;
            padding-top: 5px;
        }
        b {
            display: inline-block;
            width: 70px; /* Aligns the colons */
        }
        
        /* Styles for printing */
        @media print {
            body {
                background-color: #fff;
            }
            .pass-container {
                margin: 0;
                border: 2px solid #000;
                box-shadow: none;
            }
        }

        .photo-box {
            width: 80px;
            height: 90px;
            border: 1px solid #ccc;
            text-align: center;
            line-height: 90px;
            color: #999;
        }

        /* ADD THIS NEW CSS RULE */
        .photo-box img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

    </style>
</head>
<body>

    <div class="pass-container">
        <div class="header">
            <h3>{{ auth()->user()->school->name }}</h3>
            <h4>VISITOR CARD</h4>
        </div>

        <div class="content">
            <div class="details">
                <b>Pass No:</b> #{{ $visitorLog->id }} <br>
                <b>Name:</b> {{ $visitorLog->visitor_name }} <br>
                <b>To Meet:</b> {{ $visitorLog->person_to_meet }} <br>
                <b>Purpose:</b> {{ $visitorLog->purpose }} <br>
                <b>Date:</b> {{ $visitorLog->in_time ? $visitorLog->in_time->format('d M, Y') : ($visitorLog->appointment_datetime ? $visitorLog->appointment_datetime->format('d M, Y') : 'N/A') }} <br>
                <b>In-Time:</b> {{ $visitorLog->in_time ? $visitorLog->in_time->format('h:i A') : 'N/A' }}
            </div>
            <div class="photo">
                {{-- This is the updated photo box --}}
                <div class="photo-box">
                    @if($visitorLog->photo)
                        <img src="{{ \App\Support\Media::url($visitorLog->photo) }}" alt="Visitor Photo">
                    @else
                        Photo
                    @endif
                </div>
            </div>
        </div>

        <div class="footer">
            This pass is valid for a single entry on the date shown.
        </div>
    </div>

    <script>
        window.onload = function() {
            window.print();
        };
    </script>

</body>
</html>
@component('mail::message')
# New Contact Form Message

**Name:** {{ $data['name'] }}  
**Email:** {{ $data['email'] }}  
**Subject:** {{ $data['subject'] }}

**Message:**
@component('mail::panel')
{{ $data['message'] }}
@endcomponent

Thanks,<br>
{{ config('app.name') }}
@endcomponent

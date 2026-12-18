{{ $campaign->subject }}

Hello {{ $registration->first_name }},

{{ $campaign->message }}

With love,
The Made To Worship team

{{ config('mtw.date') }}
{{ config('mtw.venue') }}
{{ config('mtw.address') }}
Directions: {{ config('mtw.map_url') }}

RSVP on WhatsApp:
@foreach(config('mtw.rsvp') as $contact)
{{ $contact['label'] }} — https://wa.me/{{ $contact['number'] }}
@endforeach

You received this event update because you registered for MTW Malta. Contact an organiser to request removal from event communications.

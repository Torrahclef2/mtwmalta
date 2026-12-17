Hello {{ $registration->first_name }},
You are registered for {{ config('mtw.name') }}.
Reference: {{ $registration->reference }}
Date: {{ config('mtw.date') }}
Location: {{ config('mtw.location') }} — {{ config('mtw.venue') }}
Address: {{ config('mtw.address') }}
Directions: {{ config('mtw.map_url') }}
RSVP on WhatsApp:
@foreach(config('mtw.rsvp') as $contact)
{{ $contact['label'] }} — https://wa.me/{{ $contact['number'] }}
@endforeach
Attendees: {{ $registration->attendees }}
The incense must keep rising, and the fire must never go out!

YOUR EVENT PASS
Show the QR code in the HTML version of this email to an organiser at arrival.
If you cannot display it, use your reference: {{ $registration->reference }}.
Save this email or a screenshot of your pass. Please keep your personal pass safe.

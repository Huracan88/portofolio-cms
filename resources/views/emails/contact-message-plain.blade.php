NUEVO MENSAJE DE CONTACTO
============================================================

Remitente: {{ $contactMessage->name }}
Email: {{ $contactMessage->email }}
@if (filled($contactMessage->subject))
Asunto: {{ $contactMessage->subject }}
@endif
Fecha: {{ ($contactMessage->created_at ?? now())->format('Y-m-d H:i:s') }}

Mensaje:
------------------------------------------------------------
{{ $contactMessage->message }}
------------------------------------------------------------

Nota: Al responder a este correo, tu respuesta llegará directamente al remitente ({{ $contactMessage->email }}) gracias a la cabecera Reply-To. También puedes consultar este mensaje en el panel de administración (/admin).

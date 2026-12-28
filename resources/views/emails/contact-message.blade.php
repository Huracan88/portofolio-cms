<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $contactMessage->subject ?? 'Nuevo mensaje de contacto' }}</title>
</head>
<body style="font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; background-color: #f3f4f6; color: #1f2937; margin: 0; padding: 24px;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width: 600px; margin: 0 auto; background-color: #ffffff; border: 2px solid #111827; box-shadow: 4px 4px 0px #111827; border-radius: 4px; overflow: hidden;">
        <thead>
            <tr>
                <th style="background-color: #111827; color: #f9fafb; padding: 20px 24px; text-align: left;">
                    <h1 style="margin: 0; font-size: 20px; font-weight: 800; letter-spacing: -0.025em; text-transform: uppercase;">
                        ⚡ {{ config('app.name', 'Andrés Pinto') }} — Nuevo Mensaje
                    </h1>
                </th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td style="padding: 24px;">
                    <p style="margin: 0 0 16px 0; font-size: 15px; line-height: 1.5; color: #4b5563;">
                        Has recibido una nueva consulta enviada desde el formulario de contacto de tu portafolio:
                    </p>

                    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="margin-bottom: 24px; border: 1px solid #e5e7eb; border-radius: 4px; background-color: #f9fafb;">
                        <tr>
                            <td style="padding: 10px 14px; font-weight: 700; font-size: 13px; color: #6b7280; width: 100px; border-bottom: 1px solid #e5e7eb;">Remitente:</td>
                            <td style="padding: 10px 14px; font-size: 14px; font-weight: 600; color: #111827; border-bottom: 1px solid #e5e7eb;">{{ $contactMessage->name }}</td>
                        </tr>
                        <tr>
                            <td style="padding: 10px 14px; font-weight: 700; font-size: 13px; color: #6b7280; border-bottom: 1px solid #e5e7eb;">Email:</td>
                            <td style="padding: 10px 14px; font-size: 14px; color: #111827; border-bottom: 1px solid #e5e7eb;">
                                <a href="mailto:{{ $contactMessage->email }}" style="color: #2563eb; text-decoration: underline;">{{ $contactMessage->email }}</a>
                            </td>
                        </tr>
                        @if(filled($contactMessage->subject))
                        <tr>
                            <td style="padding: 10px 14px; font-weight: 700; font-size: 13px; color: #6b7280; border-bottom: 1px solid #e5e7eb;">Asunto:</td>
                            <td style="padding: 10px 14px; font-size: 14px; color: #111827; border-bottom: 1px solid #e5e7eb;">{{ $contactMessage->subject }}</td>
                        </tr>
                        @endif
                        <tr>
                            <td style="padding: 10px 14px; font-weight: 700; font-size: 13px; color: #6b7280;">Fecha:</td>
                            <td style="padding: 10px 14px; font-size: 13px; color: #4b5563;">{{ now()->format('Y-m-d H:i:s') }}</td>
                        </tr>
                    </table>

                    <div style="margin-bottom: 24px;">
                        <span style="display: block; font-size: 13px; font-weight: 700; color: #6b7280; text-transform: uppercase; margin-bottom: 8px;">Mensaje:</span>
                        <div style="background-color: #f3f4f6; border-left: 4px solid #111827; padding: 16px; font-size: 14px; line-height: 1.6; color: #1f2937; white-space: pre-wrap; word-break: break-word;">{{ $contactMessage->message }}</div>
                    </div>

                    <div style="text-align: center; margin-top: 24px; padding-top: 16px; border-top: 1px solid #e5e7eb;">
                        <a href="mailto:{{ $contactMessage->email }}?subject={{ rawurlencode('Re: ' . ($contactMessage->subject ?: 'Contacto')) }}"
                           style="display: inline-block; background-color: #111827; color: #ffffff; padding: 12px 24px; font-size: 14px; font-weight: 700; text-decoration: none; border-radius: 4px; box-shadow: 2px 2px 0px #4b5563;">
                            Responder a {{ $contactMessage->name }}
                        </a>
                    </div>
                </td>
            </tr>
        </tbody>
        <tfoot>
            <tr>
                <td style="padding: 16px 24px; background-color: #f9fafb; border-top: 1px solid #e5e7eb; font-size: 12px; color: #6b7280; text-align: center;">
                    Este correo fue generado automáticamente desde el formulario de contacto en <a href="{{ config('app.url') }}" style="color: #4b5563;">{{ config('app.url') }}</a>.
                </td>
            </tr>
        </tfoot>
    </table>
</body>
</html>

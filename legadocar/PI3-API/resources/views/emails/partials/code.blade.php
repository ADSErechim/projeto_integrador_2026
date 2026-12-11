<table role="presentation" width="100%" border="0" cellspacing="0" cellpadding="0" style="width: 100%; margin: 24px 0; border: 1px solid #d9e5f5; border-radius: 12px; background-color: #eef4ff;">
    <tr>
        <td align="center" bgcolor="#eef4ff" style="padding: 22px 12px; background-color: #eef4ff; border-radius: 12px;">
            <p style="margin: 0 0 10px; font-family: Arial, Helvetica, sans-serif; font-size: 12px; line-height: 18px; font-weight: 700; color: #074793;">{{ $codeLabel ?? 'Seu código de confirmação' }}</p>
            <p class="email-code" dir="ltr" style="margin: 0; font-family: Consolas, 'Courier New', monospace; font-size: 36px; line-height: 44px; font-weight: 700; letter-spacing: 8px; color: #062e67; white-space: nowrap;">{{ $code }}</p>
            <p style="margin: 10px 0 0; font-family: Arial, Helvetica, sans-serif; font-size: 12px; line-height: 18px; color: #4b586b;">Válido por <strong>{{ $expiresMinutes }} minutos</strong>.</p>
        </td>
    </tr>
</table>

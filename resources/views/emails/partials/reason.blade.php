{{-- Poruka koju je salon upisao pri odbijanju ili otkazivanju --}}
@if ($reason !== null && $reason !== '')
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin:0 0 22px;">
        <tr>
            <td style="border-left:3px solid #7d9c6f;background-color:#f5f8f1;padding:12px 16px;">
                <span style="display:block;margin-bottom:4px;font-size:13px;color:#6b7660;">Poruka salona</span>
                <span style="color:#2b2f26;">{!! nl2br(e($reason)) !!}</span>
            </td>
        </tr>
    </table>
@endif

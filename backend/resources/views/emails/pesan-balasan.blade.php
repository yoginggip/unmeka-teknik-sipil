<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Balasan Program Studi Teknik Sipil UNMEKA</title>
</head>
<body style="margin:0;padding:24px 12px;background:#f4f7fb;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Arial,sans-serif;color:#1e293b">
  <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:600px;margin:0 auto;background:#ffffff;border-radius:12px;overflow:hidden;border:1px solid #e2e8f0">
    <tr>
      <td style="height:4px;background:linear-gradient(90deg,#0b1d45,#1e3f8f,#f5c219)"></td>
    </tr>
    <tr>
      <td style="padding:24px 28px 16px;background:#0b1d45;color:#ffffff">
        <div style="font-size:11px;letter-spacing:1.4px;text-transform:uppercase;color:#f5c219;font-weight:700">Program Studi S1 Teknik Sipil</div>
        <div style="font-size:18px;font-weight:700;margin-top:4px">Universitas Nusa Megarkencana</div>
      </td>
    </tr>
    <tr>
      <td style="padding:26px 28px;font-size:15px;line-height:1.68;color:#1e293b">
        {!! nl2br(e($balasan)) !!}

        <div style="margin-top:26px;padding:14px 16px;background:#f8fafc;border-left:3px solid #cbd5e1;border-radius:6px;font-size:13px;color:#475569">
          <div style="font-weight:700;margin-bottom:4px">Pesan awal Anda ({{ $pesan->tanggal }} · {{ $pesan->topik }}):</div>
          <div>{!! nl2br(e($pesan->pesan)) !!}</div>
        </div>
      </td>
    </tr>
    <tr>
      <td style="padding:16px 28px;background:#f8fafc;border-top:1px solid #e2e8f0;font-size:12px;color:#64748b">
        Dibalas oleh {{ $adminNama }} · Fakultas Teknik dan Informatika · Universitas Nusa Megarkencana, Yogyakarta.
      </td>
    </tr>
  </table>
</body>
</html>

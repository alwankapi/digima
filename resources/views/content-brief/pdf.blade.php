@php
    $userIcon =
        'data:image/svg+xml;base64,' .
        base64_encode(
            '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="#4a5568">
            <circle cx="12" cy="8" r="4"/>
            <path d="M4 20c0-4 3.6-6 8-6s8 2 8 6z"/>
        </svg>',
        );

      $logoPath = public_path('images/digima-logo.png');
      $logo = 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath));
@endphp

<!DOCTYPE html>
<html lang="id">

    <head>
        <meta charset="UTF-8">
        <title>{{ $content->title }}</title>
        <style>
            @page {
                size: A4;
                margin: 18mm 16mm;
            }

            * {
                box-sizing: border-box;
            }

            body {
                margin: 0;
                padding: 0;
                font-family: Helvetica, Arial, sans-serif;
                font-size: {{ request('preview') ? '16px' : '13px' }};
                line-height: 1.6;
                color: #111827;
                {{ request('preview') ? 'transform: scale(1.2); transform-origin: top left; width: 83.33%;' : '' }}
            }

            /* ===== HEADER ===== */
            .header {
                width: 100%;
                border-collapse: collapse;
                padding-bottom: 14px;
                border-bottom: 3px solid #4169d8;
            }

            .header td {
                vertical-align: middle;
                padding: 0 0 14px 0;
            }

            .logo-cell {
                width: 64px;
            }

            .logo {
                width: 52px;
                height: 52px;
                background-color: #1a2a6c;
                border-radius: 12px;
                color: #ffffff;
                font-size: 30px;
                font-weight: bold;
                text-align: center;
                line-height: 52px;
            }

            .brand-name {
                font-size: 22px;
                font-weight: bold;
                letter-spacing: 1px;
                color: #1a2550;
                margin: 0;
                line-height: 1.2;
            }

            .brand-tagline {
                font-size: 10.5px;
                letter-spacing: 1.5px;
                text-transform: uppercase;
                color: #6b7a99;
                margin: 2px 0 0 0;
            }

            /* ===== JUDUL ===== */
            h1 {
                font-size: 26px;
                color: #1a2550;
                margin: 26px 0 20px 0;
                line-height: 1.25;
            }

            /* ===== KARTU INFO ===== */
            .cards {
                width: 100%;
                border-collapse: separate;
                border-spacing: 0;
                margin-bottom: 18px;
            }

            .cards td {
                width: 30%;
                vertical-align: top;
                font-size: 10px;
                font-weight: bold;
                text-transform: uppercase;
                letter-spacing: 1px;
                color: #4a5568;
            }

            .card {
                border: 1px solid #e3e5ea;
                border-radius: 10px;
                padding: 2px 12px;
            }

            .value-card {
                font-size: 9px;
                color: #1a2550;
            }

            .cards td.custom {
                padding-right: 8px;
            }

            /* ===== LABEL & ISI ===== */
            .label {
                font-size: 11.5px;
                font-weight: bold;
                text-transform: uppercase;
                letter-spacing: 1px;
                color: #4a5568;
                margin: 0 0 4px 0;
            }

            .value {
                font-size: 14px;
                margin: 0;
            }

            .section {
                margin-bottom: 16px;
                page-break-inside: avoid;
            }

            .section .value {
                font-size: 13.5px;
            }

            .section p.value {
                line-height: 1.75;
            }

            .person {
                border-collapse: collapse;
                margin-bottom: 4px;
            }

            .person td {
                padding: 0;
                vertical-align: middle;
            }

            .person .icon-cell {
                width: 20px;
            }

            .person img {
                width: 14px;
                height: 14px;
                display: block;
            }

            .person .name {
                font-size: 13.5px;
                line-height: 14px;
            }
        </style>
    </head>

    <body>

        <!-- HEADER -->
        <table class="header">
            <tr>
                <td class="logo-cell">
                    <img src="{{ $logo }}" width="52" height="52">
                    {{-- <div class="logo">D</div> --}}
                </td>
                <td>
                    <p class="brand-name">DIGIMA</p>
                    <p class="brand-tagline">Content Planning &amp; Management System</p>
                </td>
            </tr>
        </table>

        <!-- JUDUL -->
        <h1>{{ $content->title }}</h1>

        <!-- KAMPUS & CONTENT PILLAR -->
        <table class="cards">
            <tr>
                <td class="custom">
                    <div class="card">
                        <p>Kampus</p>
                        <p class="value-card">{{ $content->campus->name }}</p>
                    </div>
                </td>
                <td class="custom">
                    <div class="card">
                        <p>Bagian</p>
                        <p class="value-card">{{ $content->section }}</p>
                    </div>
                </td>
                <td class="custom">
                    <div class="card">
                        <p>Content Pillar</p>
                        <p class="value-card">{{ $content->pillar->name }}</p>
                    </div>
                </td>
                <td class="custom">
                    <div class="card">
                        <p>Jenis Konten</p>
                        <p class="value-card">{{ $content->type->name }}</p>
                    </div>
                </td>
            </tr>
        </table>

        <!-- TALENT & EDITOR -->
        <div class="section">
            <p class="label">Talent &amp; Editor</p>

            <div style="margin-top: 10px;">
              <table class="person">
                  <tr>
                      <td class="icon-cell"><img src="{{ $userIcon }}"></td>
                      <td class="name">{{ $content->talent?->name ?? '—' }}</td>
                  </tr>
              </table>

              <table class="person">
                  <tr>
                      <td class="icon-cell"><img src="{{ $userIcon }}"></td>
                      <td class="name">{{ $content->editor?->name ?? '—' }}</td>
                  </tr>
              </table>
            </div>
        </div>

        <!-- TANGGAL DRAFT KONTEN -->
        <div class="section">
            <p class="label">Tanggal Draft Konten</p>
            <p class="value">{{ $content->draft_date->locale('id')->isoFormat('D MMMM YYYY') }}</p>
        </div>

        <!-- TANGGAL Deadline Produksi -->
        <div class="section">
            <p class="label">Tanggal Deadline Produksi</p>
            <p class="value">{{ $content->production_deadline->locale('id')->isoFormat('D MMMM YYYY') }}</p>
        </div>

        <!-- BRIEF -->
        <div class="section">
            <p class="label">Brief</p>
            <p class="value">
                {{ $content->brief ?? 'Brief belum diisi.' }}
            </p>
        </div>

        <!-- CATATAN PRODUKSI -->
        <div class="section">
            <p class="label">Catatan Produksi</p>
            <p class="value">
                {{ $content->production_notes ?? 'Catatan produksi belum diisi.' }}
            </p>
        </div>

    </body>

</html>

<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} · {{ $number }}</title>
    <link rel="stylesheet" href="{{ asset('css/document-print.css') }}">
</head>
<body>
    <header class="preview-bar">
        <div><strong>Pratinjau cetak · {{ $number }}</strong><small>A4 potret · {{ $title }}</small></div>
        <nav aria-label="Kontrol pratinjau">
            @yield('actions')
            <label>Rangkap
                <select id="copies" aria-label="Jumlah rangkap">
                    @foreach(range(1, 4) as $copy)<option>{{ $copy }}</option>@endforeach
                </select>
            </label>
            <button type="button" onclick="window.print()">Cetak / Simpan PDF</button>
            <a href="{{ $back }}" id="close-preview">Tutup</a>
        </nav>
    </header>
    <main>
        <article class="sheet">
            <header class="doc-header">
                <div class="brand-block">
                    <img src="{{ asset($companyLogo) }}" alt="Logo Meditech">
                    <div>
                        <h2>{{ ($companySettings->company_name ?? null) ?: 'PT Meditech Cipta Inovasi' }}</h2>
                        <div>{{ ($companySettings?->company_address && $companySettings->company_address !== 'Alamat perusahaan perlu disesuaikan dengan data resmi perusahaan.') ? $companySettings->company_address : 'Jl. Neo Paloma II Blok S10 No 26 Cluster Garden Ville, Desa Ciakar, Kec. Panongan, Kab. Tangerang, Banten.' }}</div>
                        <div>Tel. {{ ($companySettings?->company_phone && $companySettings->company_phone !== '021-0000-0000') ? $companySettings->company_phone : '021 - 8908 - 8898' }} · {{ ($companySettings->company_email ?? null) ?: 'info@meditech.co.id' }}</div>
                        @if(!empty($companySettings->company_tax_number) && $companySettings->company_tax_number !== 'NPWP belum diatur')<div>NPWP {{ $companySettings->company_tax_number }}</div>@endif
                    </div>
                </div>
                <div class="doc-identity">
                    <div class="doc-kind">{{ $audience }}</div>
                    <h1>{{ $title }}</h1>
                    <div class="doc-number">{{ $number }}</div>
                </div>
            </header>
            <section class="meta" aria-label="Identitas dokumen">@include('print.partials.fields', ['fields' => $meta])</section>
            @foreach(array_filter($warnings ?? []) as $warning)<div class="warning">{{ $warning }}</div>@endforeach
            @if($needsReconciliation ?? false)<div class="warning">Rincian dan total tersimpan perlu direkonsiliasi sebelum penerbitan.</div>@endif
            @yield('content')
            <section class="signature">
                @foreach($signatures as $role => $name)
                    <div><strong>{{ $role }}</strong><div class="sign-space"></div><div class="sign-name">{{ $name }}</div><small>Tanggal: ____________________</small></div>
                @endforeach
            </section>
            <footer class="footer"><span>Meditech System</span><span>{{ $number }} · Rangkap <b data-copy>1/1</b></span></footer>
        </article>
    </main>
    <script>
        const paper = document.querySelector('.sheet');
        document.querySelector('#copies').addEventListener('change', event => {
            const count = Number(event.target.value);
            paper.parentElement.replaceChildren(paper);
            for (let index = 1; index <= count; index++) {
                const sheet = index === 1 ? paper : paper.cloneNode(true);
                sheet.querySelector('[data-copy]').textContent = index + '/' + count;
                if (index > 1) paper.parentElement.append(sheet);
            }
        });
        document.querySelector('#close-preview').addEventListener('click', () => {
            if (window.history.length === 1) window.close();
        });
        if (new URLSearchParams(window.location.search).has('autoprint')) {
            window.addEventListener('load', () => window.print());
        }
    </script>
</body>
</html>

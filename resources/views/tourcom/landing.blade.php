<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="theme-color" content="#103d39"><title>TourCom · Studio Kampanye Pariwisata</title><link rel="stylesheet" href="{{asset('tourcom/studio.css').'?v='.filemtime(public_path('tourcom/studio.css'))}}"></head>
<body class="landingbody">

<header class="landingheader">
    <a class="brand" href="{{url('/')}}"><span class="mark" aria-hidden="true">T</span>TourCom</a>
    <nav class="landingav" aria-label="Navigasi utama">
        <a href="#fitur">Fitur</a>
        <a href="#contoh">Contoh Konten</a>
        <a href="#peran">Peran</a>
        <a href="#tentang">Tentang</a>
    </nav>
    <a class="btn" href="{{url('/masuk')}}">Masuk ke workspace →</a>
</header>

<section class="landinghero">
    <div class="landinglines" aria-hidden="true"></div>
    <div class="heroinner">
        <div class="overline light">PAR 307 · STUDIO KAMPANYE</div>
        <h1>Platform studio<br><em>komunikasi pariwisata.</em></h1>
        <p>TourCom adalah workspace kolaboratif untuk merencanakan, menjalankan, dan mengevaluasi kampanye komunikasi destinasi wisata — mulai dari konten, etika, hingga analitik.</p>
        <div class="herocta">
            <a class="btn" href="{{url('/masuk')}}">Masuk ke workspace <span>→</span></a>
            <a class="secondary" href="#contoh">Lihat contoh materi</a>
        </div>
        <div class="herobadges">
            <span>✓ Kampanye multi-destinasi</span>
            <span>✓ Audit etika konten</span>
            <span>✓ Analitik real-time</span>
        </div>
    </div>
</section>

<section class="landingsection" id="fitur">
    <div class="sectioninner">
        <div class="overline">FITUR UTAMA</div>
        <h2>Semua yang dibutuhkan tim komunikasi wisata</h2>
        <div class="featuregrid">
            <div class="featurecard">
                <div class="featureicon">🗺️</div>
                <h3>Profil Destinasi</h3>
                <p>Kelola profil destinasi wisata beserta kanal distribusi kontennya secara terstruktur.</p>
            </div>
            <div class="featurecard">
                <div class="featureicon">📢</div>
                <h3>Kampanye Digital</h3>
                <p>Rencanakan kampanye lengkap dengan target audiens, jadwal, dan kanal distribusi.</p>
            </div>
            <div class="featurecard">
                <div class="featureicon">✍️</div>
                <h3>Manajemen Konten & Poster</h3>
                <p>Unggah poster, foto feed, story, dan video TikTok/Reels melalui alur kerja editorial terstandar.</p>
            </div>
            <div class="featurecard">
                <div class="featureicon">⚖️</div>
                <h3>Audit Etika</h3>
                <p>Reviewer etika meninjau setiap konten sebelum dipublikasikan ke publik.</p>
            </div>
            <div class="featurecard">
                <div class="featureicon">💬</div>
                <h3>Interaksi & Insiden</h3>
                <p>Pantau respons komunitas, kelola insiden risiko, dan jaga reputasi destinasi.</p>
            </div>
            <div class="featurecard">
                <div class="featureicon">📊</div>
                <h3>Analitik & Laporan</h3>
                <p>Ukur impresi, klik, dan pemesanan. Ekspor laporan evaluasi dalam format CSV.</p>
            </div>
        </div>
    </div>
</section>

<section class="landingsection alt" id="contoh">
    <div class="sectioninner">
        <div class="overline">GALERI KAMPANYE · KOTA LAMA SEMARANG</div>
        <h2>Contoh poster & konten siap pakai</h2>
        <p class="sectionnote">Materi komunikasi destinasi nyata untuk Instagram, TikTok, dan publikasi event yang sudah terpasang di workspace simulasi.</p>
        <div class="showcasegrid">
            <article class="showcasecard">
                <div class="showcasethumb"><img src="{{asset('tourcom/samples/poster-kota-lama.jpg')}}" alt="Poster Jelajah Kota Lama Semarang" loading="lazy"><span class="pill mediabadge">Poster Event</span></div>
                <div class="showcasebody"><small>Destinasi · Cetak & Digital</small><h3>Jelajah Kota Lama</h3><p>Poster promosi tur jalan kaki pagi akhir pekan lengkap dengan jadwal dan titik temu.</p></div>
            </article>
            <article class="showcasecard">
                <div class="showcasethumb"><img src="{{asset('tourcom/samples/ig-feed-heritage.jpg')}}" alt="Konten Instagram Feed Kota Lama Semarang" loading="lazy"><span class="pill mediabadge">Instagram Feed</span></div>
                <div class="showcasebody"><small>@kotalama.walks · Terbit</small><h3>Tiga Sudut Kota Lama</h3><p>Fotografi editorial golden hour untuk meningkatkan ketertarikan kunjungan pagi.</p></div>
            </article>
            <article class="showcasecard">
                <div class="showcasethumb"><img src="{{asset('tourcom/samples/tiktok-reel-galeri.jpg')}}" alt="Cover TikTok Reel Galeri Tua Semarang" loading="lazy"><span class="pill mediabadge">TikTok / Reels</span></div>
                <div class="showcasebody"><small>@kotalama.tiktok · Disetujui</small><h3>3 Sudut Galeri Tua Estetik</h3><p>Cover video vertikal 9:16 berdurasi singkat untuk menjangkau audiens muda.</p></div>
            </article>
            <article class="showcasecard">
                <div class="showcasethumb"><img src="{{asset('tourcom/samples/ig-story-rute-stasiun.jpg')}}" alt="Infografis Instagram Story Rute Stasiun Tawang" loading="lazy"><span class="pill mediabadge">Instagram Story</span></div>
                <div class="showcasebody"><small>@kotalama.walks · Menunggu audit</small><h3>Panduan Rute Pejalan Kaki</h3><p>Infografis aksesibilitas 10 menit dari Stasiun Tawang menuju titik temu tur.</p></div>
            </article>
        </div>
    </div>
</section>

<section class="landingsection" id="peran">
    <div class="sectioninner">
        <div class="overline">SISTEM RBAC</div>
        <h2>Delapan peran yang saling melengkapi</h2>
        <p class="sectionnote">Setiap anggota tim mendapat akses sesuai tanggung jawabnya. Tidak lebih, tidak kurang.</p>
        <div class="rolegrid">
            @foreach([
                ['Administrator','Kelola workspace, anggota, dan konfigurasi sistem.','🛡️'],
                ['Dosen / Lecturer','Bimbing mahasiswa, buat destinasi, kampanye, dan evaluasi.','🎓'],
                ['Mahasiswa / Student','Praktik membuat kampanye dan konten di mode simulasi.','📚'],
                ['Manajer Destinasi','Kelola destinasi, kanal, kampanye, dan insiden.','🏔️'],
                ['Manajer Komunitas','Kelola interaksi dan insiden komunitas wisatawan.','🤝'],
                ['Kreator Konten','Buat, unggah media, dan ajukan konten kampanye untuk ditinjau.','✍️'],
                ['Reviewer Etika','Tinjau dan setujui konten sebelum publikasi.','⚖️'],
                ['Analis Digital','Catat metrik, evaluasi kinerja, dan buat keputusan.','📈'],
            ] as [$role, $desc, $icon])
            <div class="rolecard">
                <span class="roleicon">{{$icon}}</span>
                <div>
                    <b>{{$role}}</b>
                    <p>{{$desc}}</p>
                </div>
            </div>
            @endforeach
        </div>
    </div>
</section>

<section class="landingsection alt" id="tentang">
    <div class="sectioninner aboutrow">
        <div class="abouttext">
            <div class="overline">TENTANG TOURCOM</div>
            <h2>Dikembangkan untuk studio PAR 307</h2>
            <p>TourCom adalah platform manajemen komunikasi pariwisata yang dirancang khusus untuk mata kuliah PAR 307. Platform ini menggabungkan praktik industri nyata — dari perencanaan kampanye hingga audit etika — dalam satu workspace terintegrasi.</p>
            <p>Mode <b>simulasi kelas</b> memungkinkan mahasiswa berlatih tanpa risiko, sementara mode <b>operasional</b> digunakan oleh pengelola destinasi sungguhan.</p>
        </div>
        <div class="aboutcard">
            <div class="overline">MULAI SEKARANG</div>
            <h3>Sudah punya akun?</h3>
            <p>Masuk dengan akun yang diberikan oleh administrator workspace Anda.</p>
            <a class="btn" href="{{url('/masuk')}}">Masuk ke workspace →</a>
            <div class="contacthint">Belum punya akun? Hubungi administrator untuk didaftarkan ke workspace.</div>
        </div>
    </div>
</section>

<footer class="landingfooter">
    <div>TourCom <span>· Komunikasi Digital Pariwisata · PAR 307</span></div>
    <div class="footerlinks">
        <a href="{{url('/masuk')}}">Masuk</a>
    </div>
</footer>

</body></html>

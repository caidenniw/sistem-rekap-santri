<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pondok Pesantren Syech Ahmad Chatib Al-Minangkabawi — Koto Tuo, Agam</title>
    <meta name="description" content="Pondok Pesantren Tahfizhul Qur'an Syech Ahmad Chatib Al-Minangkabawi di Koto Tuo, Ampek Angkek, Agam. Jenjang SMP, SMA, dan Salafiyah dengan program tahfizh 30 juz.">
    <meta name="theme-color" content="#10382c">
    <link rel="canonical" href="{{ url()->current() }}">
    <meta property="og:type" content="website">
    <meta property="og:locale" content="id_ID">
    <meta property="og:title" content="Pondok Pesantren Syech Ahmad Chatib Al-Minangkabawi">
    <meta property="og:description" content="Menjaga Al-Qur'an, membentuk santri rabbani. Pendidikan tahfizh di Koto Tuo, Ampek Angkek, Agam, Sumatera Barat.">
    <meta property="og:image" content="{{ asset('images/profil/kampus.jpg') }}">
    <meta name="twitter:card" content="summary_large_image">
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/profil/emblem.svg') }}">
    <link rel="stylesheet" href="{{ asset('profil.css') }}?v={{ filemtime(public_path('profil.css')) }}">
    <script src="{{ asset('profil-init.js') }}?v={{ filemtime(public_path('profil-init.js')) }}"></script>
</head>
<body>
<a class="skip-link" href="#utama">Lewati ke isi</a>

<header class="site-header" id="situs">
    <div class="wrap">
        <a class="brand" href="#beranda" aria-label="Pondok Pesantren Syech Ahmad Chatib — kembali ke atas">
            <img src="{{ asset('images/profil/emblem.svg') }}" width="52" height="52" alt="">
            <span class="brand-text">
                <strong>Syech Ahmad Chatib</strong>
                <span>Pondok Pesantren Tahfizhul Qur'an</span>
            </span>
        </a>
        <nav class="site-nav" id="navigasi" aria-label="Navigasi halaman">
            <a href="#tentang">Tentang</a>
            <a href="#program">Program</a>
            <a href="#kegiatan">Kegiatan</a>
            <a href="#sistem">Sistem Rekap</a>
            <a href="#pendaftaran">Pendaftaran</a>
        </nav>
        <a class="btn btn--gold btn--small header-cta" href="{{ auth()->check() ? route('dashboard') : route('login') }}">{{ auth()->check() ? 'Beranda' : 'Masuk Sistem' }}</a>
        <button class="nav-toggle" type="button" aria-controls="navigasi" aria-expanded="false">
            Menu <span aria-hidden="true"></span>
        </button>
    </div>
</header>

<main id="utama">
    <section class="hero" id="beranda">
        <img class="hero__bg" src="{{ asset('images/profil/kampus.jpg') }}" width="1280" height="720" alt="Bangunan dan halaman Pondok Pesantren Syech Ahmad Chatib di Koto Tuo, Agam" fetchpriority="high">
        <div class="wrap hero__inner">
            <p class="hero__eyebrow">Sejak 2001 · Koto Tuo, Ampek Angkek, Agam</p>
            <h1>Menjaga Al-Qur'an,<br><em>membentuk santri rabbani.</em></h1>
            <p class="hero__lede">Pondok Pesantren Tahfizhul Qur'an Syech Ahmad Chatib Al-Minangkabawi mendidik generasi yang hafal Al-Qur'an, berakhlak mulia, dan siap berkontribusi bagi masyarakat.</p>
            <div class="hero__actions">
                <a class="btn btn--gold" href="#tentang">
                    Kenali Pesantren
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                </a>
                <a class="btn btn--ghost" href="#pendaftaran">Pendaftaran Santri Baru</a>
            </div>
            <dl class="hero__stats">
                <div><dt>2001</dt><dd>Tahun berdiri</dd></div>
                <div><dt>240+</dt><dd>Santri mukim</dd></div>
                <div><dt>30 Juz</dt><dd>Target hafalan</dd></div>
                <div><dt>4</dt><dd>Jenjang pendidikan</dd></div>
            </dl>
        </div>
    </section>

    <section class="section section--surface" id="tentang">
        <div class="wrap about-grid">
            <div class="about-copy reveal">
                <p class="kicker">Tentang Pesantren</p>
                <h2 class="display">Tumbuh dari Koto Tuo, <em>menjaga warisan Qur'ani.</em></h2>
                <p class="lede">Berawal dari keinginan meneruskan jejak Syech Ahmad Chatib Al-Minangkabawi, sebuah ulama besar Minangkabau yang pernah mengajar di Masjidil Haram, Yayasan Syech Ahmad Chatib berdiri pada tahun 2001 dan membangun Ma'had Tahfizhul Qur'an di Koto Tuo, Balai Gurah.</p>
                <p class="lede">Proses belajar dimulai pada 2009 dengan izin operasional dari Dinas Pendidikan Kabupaten Agam. Kini pesantren menaungi jenjang SMP, SMA, serta Salafiyah Wustha dan Ulya, dengan santri putra dan putri dari berbagai daerah.</p>
                <div class="about-signature">
                    <img src="{{ asset('images/profil/emblem.svg') }}" width="46" height="46" alt="">
                    <div>
                        <strong>Ust. H. Afdhil Fadli, Lc., M.A.</strong>
                        <span>Pimpinan Pondok Pesantren</span>
                    </div>
                </div>
            </div>
            <figure class="about-figure reveal" data-delay="1">
                <img src="{{ asset('images/profil/tahfizh.jpg') }}" width="900" height="1600" alt="Santri membaca Al-Qur'an saat kegiatan tahfizh" loading="lazy">
                <figcaption>
                    <strong>Hidup bersama Al-Qur'an</strong>
                    <span>Koto Tuo · Ampek Angkek</span>
                </figcaption>
            </figure>
        </div>
    </section>

    <section class="section visi" id="visi">
        <div class="wrap visi-grid">
            <div class="reveal">
                <p class="kicker kicker--light">Visi &amp; Misi</p>
                <blockquote class="visi-quote">Terwujudnya hafizhul Qur'an yang memiliki kompetensi santri rabbani.</blockquote>
                <p class="visi-note">Kompetensi yang berakar pada aqidah, syari'ah, dan bahasa, sesuai dengan Al-Qur'an dan Sunnah.</p>
            </div>
            <ol class="misi reveal" data-delay="1">
                <li><b>01</b><span>Melahirkan kembali kader ulama Sumatera Barat yang mendalami aqidah, syari'ah, dan bahasa.</span></li>
                <li><b>02</b><span>Mendirikan dan mengembangkan pola pendidikan pesantren integral yang berbasis Al-Qur'an.</span></li>
                <li><b>03</b><span>Mensyiarkan dan menanamkan nilai-nilai Al-Qur'an di tengah masyarakat.</span></li>
                <li><b>04</b><span>Mengembangkan pusat kajian dan keilmuan Al-Qur'an.</span></li>
            </ol>
        </div>
    </section>

    <section class="section section--paper" id="program">
        <div class="wrap">
            <div class="section-head reveal">
                <div>
                    <p class="kicker">Jenjang Pendidikan</p>
                    <h2 class="display">Empat jenjang, <em>satu tujuan.</em></h2>
                </div>
                <p class="lede">Setiap jenjang memadukan kurikulum pendidikan nasional dengan pembinaan tahfizh dan adab, sehingga santri tumbuh seimbang antara ilmu, hafalan, dan akhlak.</p>
            </div>

            <div class="program-grid">
                <article class="program-card reveal">
                    <div class="program-card__no">01
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M3 21h18M5 21V8l7-4 7 4v13M9 21v-5h6v5M9 11h.01M15 11h.01"/></svg>
                    </div>
                    <h3>SMP Tahfizhul Qur'an</h3>
                    <p>Pendidikan menengah pertama dengan kurikulum nasional, pembinaan tahfizh, dan pembiasaan ibadah harian.</p>
                    <span class="program-card__meta">Kurikulum Diknas + Tahfizh</span>
                </article>
                <article class="program-card reveal" data-delay="1">
                    <div class="program-card__no">02
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="m2 9 10-5 10 5-10 5L2 9Z"/><path d="M6 11.5V17c0 1.7 2.7 3 6 3s6-1.3 6-3v-5.5M22 9v6"/></svg>
                    </div>
                    <h3>SMA Tahfizhul Qur'an</h3>
                    <p>Pendidikan menengah atas yang mempersiapkan santri melanjutkan studi sekaligus menjaga hafalan Al-Qur'an.</p>
                    <span class="program-card__meta">Kurikulum Diknas + Tahfizh</span>
                </article>
                <article class="program-card reveal" data-delay="2">
                    <div class="program-card__no">03
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M12 6.5C10 4.8 7.3 4 4 4v15c3.3 0 6 .8 8 2.5 2-1.7 4.7-2.5 8-2.5V4c-3.3 0-6 .8-8 2.5Z"/><path d="M12 6.5V21"/></svg>
                    </div>
                    <h3>Salafiyah Wustha</h3>
                    <p>Pendidikan diniyah tingkat menengah dengan kajian kitab kuning, bahasa Arab, dan pendalaman ilmu alat.</p>
                    <span class="program-card__meta">Kitab kuning &amp; bahasa Arab</span>
                </article>
                <article class="program-card reveal" data-delay="3">
                    <div class="program-card__no">04
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M12 2v3M12 19v3M4.2 4.2l2.1 2.1M17.7 17.7l2.1 2.1M2 12h3M19 12h3M4.2 19.8l2.1-2.1M17.7 6.3l2.1-2.1"/><circle cx="12" cy="12" r="4"/></svg>
                    </div>
                    <h3>Salafiyah Ulya</h3>
                    <p>Pendalaman ilmu agama dan tahfizh bagi santri yang ingin menguatkan bekal keilmuan dan kepemimpinan.</p>
                    <span class="program-card__meta">Pendalaman ilmu &amp; tahfizh</span>
                </article>
            </div>

            <div class="unggulan reveal">
                <div>
                    <h3>Program <em>unggulan</em> pesantren</h3>
                    <p>Bekal yang menyiapkan santri untuk hidup mandiri, percaya diri, dan bermanfaat.</p>
                </div>
                <ul>
                    <li>Tahfizh 30 juz bersanad</li>
                    <li>Bahasa Arab aktif</li>
                    <li>Kitab kuning</li>
                    <li>Bimbingan kuliah Timur Tengah</li>
                    <li>Pembinaan karakter</li>
                    <li>Pembiasaan ibadah harian</li>
                    <li>Komputer &amp; tilawah</li>
                    <li>Pidato &amp; beladiri</li>
                    <li>Futsal, memanah, voli</li>
                </ul>
            </div>
        </div>
    </section>

    <section class="section section--surface section--line" id="kegiatan">
        <div class="wrap routine-grid">
            <div class="routine-intro reveal">
                <p class="kicker">Kehidupan Santri</p>
                <h2 class="display">Sehari di pesantren, <em>sepanjang hari bersama Qur'an.</em></h2>
                <p class="lede">Rutinitas dibangun agar ibadah, belajar, dan pembinaan adab berjalan seimbang. Setiap kegiatan dicatat oleh petugas akademik dan pengasuhan.</p>
                <a class="link-arrow" href="#sistem">Lihat cara rekapnya dicatat
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                </a>
            </div>
            <div class="reveal" data-delay="1">
                <ol class="routine-list">
                    <li><time>04.45</time><div><strong>Salat Subuh</strong><small>Berjamaah, dzikir, dan pembacaan Al-Qur'an</small></div><span class="routine-tag">Pengasuhan</span></li>
                    <li><time>05.30</time><div><strong>Tahfizh &amp; Setoran</strong><small>Muraja'ah dan setoran hafalan bersama musyrif</small></div><span class="routine-tag">Pengasuhan</span></li>
                    <li><time>07.30</time><div><strong>PBM</strong><small>Proses belajar mengajar sekolah dan madrasah</small></div><span class="routine-tag">Akademik</span></li>
                    <li><time>12.15</time><div><strong>Salat Zuhur</strong><small>Salat berjamaah dan istirahat siang</small></div><span class="routine-tag">Akademik</span></li>
                    <li><time>15.00</time><div><strong>Salat Asar</strong><small>Salat berjamaah dan kegiatan sore</small></div><span class="routine-tag">Akademik</span></li>
                    <li><time>18.15</time><div><strong>Salat Magrib</strong><small>Berjamaah, tilawah, dan kajian singkat</small></div><span class="routine-tag">Pengasuhan</span></li>
                    <li><time>19.30</time><div><strong>Salat Isya</strong><small>Berjamaah dan belajar malam</small></div><span class="routine-tag">Pengasuhan</span></li>
                </ol>
                <p class="routine-note">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/></svg>
                    Jadwal ini adalah gambaran umum rutinitas. Waktu pelaksanaan dapat menyesuaikan kalender pesantren.
                </p>
            </div>
        </div>
    </section>

    <section class="section system" id="sistem">
        <div class="wrap system-grid">
            <div class="system-copy reveal">
                <p class="kicker">Sistem Rekap Kegiatan Santri</p>
                <h2 class="display">Semua kegiatan, <em>tercatat rapi.</em></h2>
                <p class="lede">Aplikasi internal pesantren mencatat kehadiran santri pada kegiatan akademik dan pengasuhan, lalu merangkumnya menjadi laporan yang mudah dibaca.</p>
                <ul class="feature-list">
                    <li>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>
                        <div><strong>Presensi per kegiatan</strong><span>PBM, tahfizh, dan setiap salat dicatat terpisah.</span></div>
                    </li>
                    <li>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>
                        <div><strong>Rekap akademik &amp; pengasuhan</strong><span>Ringkasan hadir, izin, sakit, dan alpa per santri.</span></div>
                    </li>
                    <li>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>
                        <div><strong>Laporan siap cetak</strong><span>Filter periode, kegiatan, atau santri, lalu cetak.</span></div>
                    </li>
                    <li>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>
                        <div><strong>Akses sesuai peran</strong><span>Admin, petugas akademik, petugas pengasuhan, dan wakur.</span></div>
                    </li>
                </ul>
                <div class="system-actions">
                    <a class="btn btn--dark" href="{{ route('login') }}">
                        Masuk ke sistem
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                    </a>
                    <span class="muted">Akun dikelola oleh admin pesantren.</span>
                </div>
            </div>
            <div class="mockup reveal" data-delay="1">
                <div class="browser">
                    <div class="browser__bar" aria-hidden="true"><i></i><i></i><i></i><span>sistem rekap santri / beranda</span></div>
                    <img src="{{ asset('images/profil/sistem-beranda.png') }}" width="1280" height="800" alt="Tampilan beranda Sistem Rekap Kegiatan Santri" loading="lazy">
                </div>
                <div class="phone" aria-hidden="true">
                    <img src="{{ asset('images/profil/sistem-mobile.png') }}" width="390" height="700" alt="" loading="lazy">
                </div>
                <div class="mockup__badge">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
                    <div><strong>Hadir · Izin · Sakit · Alpa</strong><span>Empat status, satu rekap.</span></div>
                </div>
            </div>
        </div>
    </section>

    <section class="section section--paper">
        <div class="wrap">
            <div class="section-head reveal">
                <div>
                    <p class="kicker">Prestasi &amp; Pembinaan</p>
                    <h2 class="display">Ikhtiar yang <em>berbuah.</em></h2>
                </div>
                <p class="lede">Prestasi bukan tujuan akhir, tetapi buah dari kebiasaan belajar, beribadah, dan saling menguatkan di pesantren.</p>
            </div>
            <div class="achievements">
                <article class="achievement reveal">
                    <b>Juara MTQ</b>
                    <strong>Tingkat kabupaten/kota</strong>
                    <span>Santri berkompetisi di ajang Musabaqah Tilawatil Qur'an se-Sumatera Barat.</span>
                </article>
                <article class="achievement reveal" data-delay="1">
                    <b>30 Juz</b>
                    <strong>Tasmi' hafalan</strong>
                    <span>Santri menyelesaikan setoran dan tasmi' hafalan 30 juz.</span>
                </article>
                <article class="achievement reveal" data-delay="2">
                    <b>Timur Tengah</b>
                    <strong>Bimbingan kuliah</strong>
                    <span>Persiapan bahasa dan keilmuan bagi santri yang ingin melanjutkan studi ke Timur Tengah.</span>
                </article>
            </div>
        </div>
    </section>

    <section class="section section--surface section--line" id="galeri">
        <div class="wrap">
            <div class="section-head reveal">
                <div>
                    <p class="kicker">Galeri</p>
                    <h2 class="display">Potret <em>kehidupan pesantren.</em></h2>
                </div>
                <p class="lede">Dari ruang kelas hingga lapangan, dari setoran hafalan hingga kegiatan bersama.</p>
            </div>
            <div class="gallery">
                <figure class="reveal" tabindex="0" role="button" aria-label="Perbesar foto: Juara MTQ" data-full="{{ asset('images/profil/mtq.jpg') }}" data-caption="Juara MTQ tingkat kabupaten/kota se-Sumatera Barat">
                    <img src="{{ asset('images/profil/mtq.jpg') }}" width="720" height="475" alt="Poster prestasi Juara 1 MTQ santri Fahri Rinaldi" loading="lazy">
                    <figcaption>Juara MTQ<span>Prestasi santri</span></figcaption>
                </figure>
                <figure class="reveal" data-delay="1" tabindex="0" role="button" aria-label="Perbesar foto: Bimtek guru" data-full="{{ asset('images/profil/bimtek.jpg') }}" data-caption="Bimbingan teknis guru SMP Tahfizhul Qur'an">
                    <img src="{{ asset('images/profil/bimtek.jpg') }}" width="1280" height="845" alt="Guru mengikuti bimbingan teknis di laboratorium komputer" loading="lazy">
                    <figcaption>Bimtek guru<span>Penguatan mutu</span></figcaption>
                </figure>
                <figure class="reveal" data-delay="2" tabindex="0" role="button" aria-label="Perbesar foto: Pemeriksaan kesehatan" data-full="{{ asset('images/profil/kesehatan.jpg') }}" data-caption="Pemeriksaan kesehatan santri bersama Puskesmas">
                    <img src="{{ asset('images/profil/kesehatan.jpg') }}" width="720" height="475" alt="Kegiatan pemeriksaan kesehatan santri" loading="lazy">
                    <figcaption>Kesehatan santri<span>Layanan pesantren</span></figcaption>
                </figure>
                <figure class="reveal" tabindex="0" role="button" aria-label="Perbesar foto: Seminar nasional" data-full="{{ asset('images/profil/seminar.jpg') }}" data-caption="Seminar nasional bersama Bank Indonesia">
                    <img src="{{ asset('images/profil/seminar.jpg') }}" width="720" height="475" alt="Santri mengikuti seminar nasional" loading="lazy">
                    <figcaption>Seminar nasional<span>Wawasan kebangsaan</span></figcaption>
                </figure>
                <figure class="reveal" data-delay="1" tabindex="0" role="button" aria-label="Perbesar foto: MKPP" data-full="{{ asset('images/profil/mkpp.jpg') }}" data-caption="Musyawarah Kerja Pimpinan Pesantren Kabupaten Agam">
                    <img src="{{ asset('images/profil/mkpp.jpg') }}" width="720" height="475" alt="Pertemuan pimpinan pondok pesantren Kabupaten Agam" loading="lazy">
                    <figcaption>MKPP Agam<span>Silaturahmi pimpinan</span></figcaption>
                </figure>
                <figure class="reveal" data-delay="2" tabindex="0" role="button" aria-label="Perbesar foto: TKA" data-full="{{ asset('images/profil/tka.jpg') }}" data-caption="Pelaksanaan Tes Kemampuan Akademik SMA/Ulya">
                    <img src="{{ asset('images/profil/tka.jpg') }}" width="720" height="475" alt="Pelaksanaan tes kemampuan akademik santri" loading="lazy">
                    <figcaption>TKA SMA/Ulya<span>Evaluasi belajar</span></figcaption>
                </figure>
            </div>
        </div>
    </section>

    <section class="section daftar" id="pendaftaran">
        <div class="wrap daftar-grid">
            <div class="daftar-copy reveal">
                <p class="kicker kicker--light">Penerimaan Santri Baru 2027/2028</p>
                <h2 class="display display--light">Mulai langkah <em>menjadi hafizh.</em></h2>
                <p class="lede">Pendaftaran dibuka untuk santri putra dan putri. Bergabunglah bersama keluarga besar Pondok Pesantren Syech Ahmad Chatib Al-Minangkabawi.</p>
                <dl class="daftar-facts">
                    <div><dt>Waktu pendaftaran</dt><dd>1 September 2026 — 31 Januari 2027</dd></div>
                    <div><dt>Jenjang</dt><dd>SMP, SMA, Salafiyah Wustha &amp; Ulya</dd></div>
                    <div><dt>Biaya pendaftaran</dt><dd>Rp 300.000</dd></div>
                    <div><dt>Informasi</dt><dd>0822-6146-1105 · 0838-4374-4840</dd></div>
                </dl>
                <div class="daftar-actions">
                    <a class="btn btn--gold" href="https://wa.me/6282261461105?text=Assalamu%27alaikum%2C%20saya%20ingin%20bertanya%20tentang%20pendaftaran%20santri%20baru%20Pondok%20Pesantren%20Syech%20Ahmad%20Chatib." target="_blank" rel="noopener">
                        <svg width="19" height="19" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12.04 2c-5.5 0-9.96 4.46-9.96 9.96 0 1.76.46 3.45 1.33 4.95L2 22l5.23-1.37a9.9 9.9 0 0 0 4.81 1.23h.01c5.5 0 9.96-4.46 9.96-9.96S17.54 2 12.04 2Zm5.8 14.1c-.24.68-1.4 1.3-1.94 1.35-.5.05-1.13.07-1.82-.11-.42-.13-.96-.31-1.65-.61-2.9-1.25-4.8-4.17-4.94-4.36-.15-.19-1.18-1.57-1.18-3s.75-2.13 1.02-2.42c.27-.3.58-.37.78-.37h.56c.18 0 .42-.07.66.5.24.58.83 2 .9 2.15.07.15.12.32.02.51-.1.19-.15.31-.29.48-.15.17-.31.38-.44.51-.15.15-.3.31-.13.61.17.3.76 1.25 1.63 2.03 1.12 1 2.06 1.31 2.36 1.46.3.15.47.13.64-.08.18-.2.74-.86.94-1.16.2-.3.4-.25.67-.15.27.1 1.7.8 1.99.95.29.15.48.22.55.34.07.12.07.7-.17 1.38Z"/></svg>
                        Tanya via WhatsApp
                    </a>
                    <a class="btn btn--ghost" href="{{ asset('images/profil/psb.webp') }}" target="_blank" rel="noopener">Lihat poster</a>
                    <small>Berkas: formulir, fotokopi akta &amp; KK, SKL, pas foto 3×4, KIP/PKH bila ada.</small>
                </div>
                <p class="fineprint">Pembayaran biaya pendaftaran melalui Bank Muamalat No. Rekening <strong>4220013411</strong> a.n. <strong>Syech Ahmad Chatib YYS</strong>. Informasi resmi juga tersedia di <a href="https://ponpesahmadchatib.com" target="_blank" rel="noopener">ponpesahmadchatib.com</a>.</p>
            </div>
            <figure class="daftar-poster reveal" data-delay="1">
                <img src="{{ asset('images/profil/psb.webp') }}" width="1100" height="1556" alt="Poster Penerimaan Santri Baru tahun ajaran 2027/2028" loading="lazy">
                <figcaption>Poster resmi Penerimaan Santri Baru 2027/2028</figcaption>
            </figure>
        </div>
    </section>

    <section class="section section--paper" id="kontak">
        <div class="wrap">
            <div class="section-head reveal">
                <div>
                    <p class="kicker">Kontak &amp; Lokasi</p>
                    <h2 class="display">Silaturahmi <em>ke Koto Tuo.</em></h2>
                </div>
                <p class="lede">Kami terbuka untuk kunjungan, konsultasi pendidikan, dan pertanyaan seputar pendaftaran santri baru.</p>
            </div>
            <div class="contact-grid">
                <article class="contact-card contact-card--wide reveal">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M20 10c0 6-8 12-8 12S4 16 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
                    <h3>Alamat</h3>
                    <p>Jln. Biaro–Lasi, Koto Tuo, Balai Gurah, Kec. Ampek Angkek, Kab. Agam, Sumatera Barat.</p>
                    <a class="link-arrow" href="https://www.google.com/maps/search/?api=1&amp;query=Pondok+Pesantren+Syech+Ahmad+Chatib+Koto+Tuo+Balai+Gurah+Ampek+Angkek+Agam" target="_blank" rel="noopener">Buka di Google Maps
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                    </a>
                </article>
                <article class="contact-card reveal" data-delay="1">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 1.9.7 2.8a2 2 0 0 1-.5 2.1L8.1 9.9a16 16 0 0 0 6 6l1.3-1.2a2 2 0 0 1 2.1-.5c.9.3 1.8.6 2.8.7a2 2 0 0 1 1.7 2Z"/></svg>
                    <h3>Telepon / WhatsApp</h3>
                    <p><a href="https://wa.me/6282261461105" target="_blank" rel="noopener">0822-6146-1105</a></p>
                    <p><a href="https://wa.me/6283843744840" target="_blank" rel="noopener">0838-4374-4840</a></p>
                </article>
                <article class="contact-card reveal" data-delay="2">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><path d="m8.6 10.5 6.8-4M8.6 13.5l6.8 4"/></svg>
                    <h3>Media sosial</h3>
                    <div class="socials">
                        <a href="https://www.instagram.com/ponpesahmadchatib" target="_blank" rel="noopener" aria-label="Instagram ponpesahmadchatib">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r=".8" fill="currentColor" stroke="none"/></svg>
                            Instagram
                        </a>
                        <a href="https://www.youtube.com/@sachatv2061" target="_blank" rel="noopener" aria-label="YouTube SACHA TV">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="2" y="5" width="20" height="14" rx="4"/><path d="m10 9 5 3-5 3V9Z" fill="currentColor" stroke="none"/></svg>
                            YouTube
                        </a>
                        <a href="https://ponpesahmadchatib.com" target="_blank" rel="noopener" aria-label="Situs resmi ponpesahmadchatib.com">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a15 15 0 0 1 0 18 15 15 0 0 1 0-18Z"/></svg>
                            Website
                        </a>
                    </div>
                </article>
            </div>
        </div>
    </section>
</main>

<footer class="site-footer">
    <div class="wrap">
        <div class="footer-top">
            <div class="footer-brand">
                <img src="{{ asset('images/profil/emblem.svg') }}" width="54" height="54" alt="">
                <div>
                    <strong>Pondok Pesantren Tahfizhul Qur'an<br>Syech Ahmad Chatib Al-Minangkabawi</strong>
                    <p>Koto Tuo, Balai Gurah, Ampek Angkek, Agam, Sumatera Barat. Mendidik generasi Qur'ani sejak 2001.</p>
                </div>
            </div>
            <nav class="footer-nav" aria-label="Navigasi footer">
                <a href="#tentang">Tentang</a>
                <a href="#program">Program</a>
                <a href="#kegiatan">Kegiatan</a>
                <a href="#sistem">Sistem Rekap</a>
                <a href="#pendaftaran">Pendaftaran</a>
                <a href="#kontak">Kontak</a>
                <a href="{{ auth()->check() ? route('dashboard') : route('login') }}">{{ auth()->check() ? 'Beranda' : 'Masuk Sistem' }}</a>
            </nav>
        </div>
        <div class="footer-bottom">
            <span>© <span id="tahun">2026</span> Pondok Pesantren Syech Ahmad Chatib Al-Minangkabawi.</span>
            <span>Sistem Rekap Kegiatan Santri · <a href="{{ route('login') }}">Area petugas</a></span>
        </div>
    </div>
</footer>

<a class="wa-float" href="https://wa.me/6282261461105?text=Assalamu%27alaikum%2C%20saya%20ingin%20bertanya%20tentang%20Pondok%20Pesantren%20Syech%20Ahmad%20Chatib." target="_blank" rel="noopener" aria-label="Hubungi pesantren melalui WhatsApp">
    <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12.04 2c-5.5 0-9.96 4.46-9.96 9.96 0 1.76.46 3.45 1.33 4.95L2 22l5.23-1.37a9.9 9.9 0 0 0 4.81 1.23h.01c5.5 0 9.96-4.46 9.96-9.96S17.54 2 12.04 2Zm5.8 14.1c-.24.68-1.4 1.3-1.94 1.35-.5.05-1.13.07-1.82-.11-.42-.13-.96-.31-1.65-.61-2.9-1.25-4.8-4.17-4.94-4.36-.15-.19-1.18-1.57-1.18-3s.75-2.13 1.02-2.42c.27-.3.58-.37.78-.37h.56c.18 0 .42-.07.66.5.24.58.83 2 .9 2.15.07.15.12.32.02.51-.1.19-.15.31-.29.48-.15.17-.31.38-.44.51-.15.15-.3.31-.13.61.17.3.76 1.25 1.63 2.03 1.12 1 2.06 1.31 2.36 1.46.3.15.47.13.64-.08.18-.2.74-.86.94-1.16.2-.3.4-.25.67-.15.27.1 1.7.8 1.99.95.29.15.48.22.55.34.07.12.07.7-.17 1.38Z"/></svg>
    <span>WhatsApp</span>
</a>

<dialog class="lightbox" id="lightbox" aria-label="Foto kegiatan">
    <button class="lightbox__close" type="button" aria-label="Tutup foto">&times;</button>
    <figure>
        <img id="lightbox-gambar" src="" alt="">
        <figcaption id="lightbox-keterangan"></figcaption>
    </figure>
</dialog>

<script src="{{ asset('profil.js') }}?v={{ filemtime(public_path('profil.js')) }}" defer></script>
<script type="application/ld+json">
{!! json_encode([
    '@@context' => 'https://schema.org',
    '@type' => 'EducationalOrganization',
    'name' => "Pondok Pesantren Tahfizhul Qur'an Syech Ahmad Chatib Al-Minangkabawi",
    'alternateName' => 'Pondok Pesantren Syech Ahmad Chatib',
    'url' => 'https://ponpesahmadchatib.com',
    'logo' => asset('images/profil/emblem.svg'),
    'image' => asset('images/profil/kampus.jpg'),
    'description' => "Pondok pesantren tahfizhul Qur'an di Koto Tuo, Ampek Angkek, Agam, Sumatera Barat, dengan jenjang SMP, SMA, dan Salafiyah.",
    'foundingDate' => '2001',
    'address' => [
        '@type' => 'PostalAddress',
        'streetAddress' => 'Jln. Biaro–Lasi, Koto Tuo, Balai Gurah',
        'addressLocality' => 'Ampek Angkek, Agam',
        'addressRegion' => 'Sumatera Barat',
        'addressCountry' => 'ID',
    ],
    'telephone' => '+6282261461105',
    'sameAs' => [
        'https://www.instagram.com/ponpesahmadchatib',
        'https://www.youtube.com/@sachatv2061',
    ],
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) !!}
</script>
</body>
</html>

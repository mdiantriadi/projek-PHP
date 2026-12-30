<?php

// ==========================================
// 807 GARAGE
// KONFIGURASI LOGIN GOOGLE OAUTH 2.0
// ==========================================

// ==========================================
// 1. MEMBACA KONFIGURASI GOOGLE
// ==========================================

function googleConfig()
{
    // Lokasi file kredensial Google

    $file = 'C:/xampp/807-google.json';

    // Membaca isi file JSON

    $raw = @file_get_contents($file);

    if ($raw === false) {
        return null;
    }

    // Mengubah JSON menjadi array

    $data = json_decode($raw, true);

    if (!is_array($data)) {
        return null;
    }

    // Mengambil konfigurasi Web Application

    $web = $data['web'] ?? [];

    // Memeriksa Client ID dan Client Secret

    if (
        empty($web['client_id'])
        || empty($web['client_secret'])
    ) {
        return null;
    }

    // Mengembalikan konfigurasi Google

    return $web;
}

// ==========================================
// 2. FUNGSI REQUEST KE SERVER GOOGLE
// ==========================================

function googleRequest($url, $params)
{
    // Inisialisasi cURL

    $ch = curl_init($url);

    // Lokasi sertifikat SSL pada XAMPP

    $ca = 'C:/xampp/apache/bin/curl-ca-bundle.crt';

    // Menggunakan sertifikat jika tersedia

    if (is_readable($ca)) {

        curl_setopt(
            $ch,
            CURLOPT_CAINFO,
            $ca
        );
    }

    // Pengaturan koneksi cURL

    curl_setopt_array($ch, [

        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 15,
        CURLOPT_CONNECTTIMEOUT => 6,
        CURLOPT_FAILONERROR    => true,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,

    ] + $params);

    // Menjalankan request

    $response = curl_exec($ch);

    // Mengambil status HTTP

    $httpCode = curl_getinfo(
        $ch,
        CURLINFO_HTTP_CODE
    );

    // Memeriksa hasil koneksi

    if (
        $response === false
        || $httpCode !== 200
    ) {

        throw new RuntimeException(
            'Gagal terhubung ke server Google.'
        );
    }

    // Mengembalikan hasil dalam bentuk array

    return json_decode(
        $response,
        true,
        32,
        JSON_THROW_ON_ERROR
    );
}

// ==========================================
// 3. MENGELOLA DATA AKUN GOOGLE
// ==========================================

function googleAccount($profile, $id)
{
    // Mengambil ID unik pengguna Google

    $sub = $profile['sub'] ?? '';

    // Mengambil email Google

    $email = strtolower(
        trim($profile['email'] ?? '')
    );

    // ======================================
    // VALIDASI DATA GOOGLE
    // ======================================

    if (
        !is_string($sub)
        || !preg_match('/^[!-~]{1,255}$/D', $sub)
        || ($profile['email_verified'] ?? false) !== true
        || !filter_var($email, FILTER_VALIDATE_EMAIL)
        || strlen($email) > 254
    ) {

        throw new DomainException(
            'Alamat email Google belum terverifikasi.'
        );
    }

    // Mengambil koneksi database

    $conn = db();

    // ======================================
    // MENCARI AKUN BERDASARKAN GOOGLE ID
    // ======================================

    $row = $conn->execute_query(

        "SELECT
            id_pelanggan,
            nama_lengkap,
            email,
            status

         FROM pelanggan

         WHERE google_sub = ?

         LIMIT 1",

        [$sub]

    )->fetch_assoc();

    // ======================================
    // JIKA AKUN GOOGLE SUDAH TERDAFTAR
    // ======================================

    if ($row) {

        // Memeriksa status akun

        if ($row['status'] !== 'Aktif') {

            throw new DomainException(
                'Akun pelanggan sedang dinonaktifkan.'
            );
        }

        // Mencegah Google terhubung ke akun lain

        if (
            $id !== null
            && $row['id_pelanggan'] != $id
        ) {

            throw new DomainException(
                'Akun Google sudah terhubung '
                . 'dengan akun pelanggan lain.'
            );
        }

        // Mengembalikan ID pelanggan

        return $row['id_pelanggan'];
    }

    // ======================================
    // 4. MENGHUBUNGKAN AKUN GOOGLE
    //    DENGAN AKUN PELANGGAN LAMA
    // ======================================

    if ($id !== null) {

        // Menghubungkan akun jika email sama

        $conn->execute_query(

            "UPDATE pelanggan

             SET
                google_sub = ?,
                email_diverifikasi = NOW()

             WHERE id_pelanggan = ?

             AND LOWER(email) = BINARY ?

             AND google_sub IS NULL

             AND status = 'Aktif'",

            [
                $sub,
                $id,
                $email
            ]

        );

        // Memeriksa apakah data berhasil diubah

        if ($conn->affected_rows !== 1) {

            throw new DomainException(
                'Gunakan akun Google dengan email '
                . 'yang sama dengan akun pembeli.'
            );
        }

        // Mengembalikan ID pelanggan

        return $id;
    }

    // ======================================
    // 5. MEMERIKSA EMAIL YANG SUDAH TERDAFTAR
    // ======================================

    $existing = $conn->execute_query(

        "SELECT
            id_pelanggan

         FROM pelanggan

         WHERE email = ?

         LIMIT 1",

        [$email]

    )->fetch_assoc();

    // Jika email sudah pernah didaftarkan
    // menggunakan registrasi manual

    if ($existing) {

        throw new DomainException(
            'Email sudah terdaftar. '
            . 'Silakan masuk menggunakan kata sandi '
            . 'terlebih dahulu, kemudian pilih '
            . 'Hubungkan Google.'
        );
    }

    // ======================================
    // 6. REGISTRASI OTOMATIS AKUN GOOGLE
    // ======================================

    // Mengambil nama lengkap dari Google

    $nama = trim($profile['name'] ?? '');

    // Jika nama tidak tersedia

    if ($nama === '') {

        $nama = explode('@', $email)[0];
    }

    // Membatasi panjang nama pelanggan

    $nama = mb_substr($nama, 0, 150);

    // Menyimpan data pelanggan baru

    $conn->execute_query(

        "INSERT INTO pelanggan (

            nama_lengkap,
            email,
            google_sub,
            email_diverifikasi,
            status

        ) VALUES (

            ?,
            ?,
            ?,
            NOW(),
            'Aktif'

        )",

        [
            $nama,
            $email,
            $sub
        ]

    );

    // Mengembalikan ID pelanggan baru

    return $conn->insert_id;
}

// ==========================================
// 7. PROSES AUTENTIKASI GOOGLE
// ==========================================

function googleFlow($config, $start)
{
    // ======================================
    // REDIRECT URI GOOGLE
    // ======================================

    $redirect = 'http://localhost/2TI02/akun/index.php';

    // Mengambil ID pelanggan yang sedang login

    $id = $_SESSION['id'] ?? null;

    // Memeriksa konfigurasi Google

    if (!$config) {

        throw new DomainException(
            'Konfigurasi Google belum tersedia.'
        );
    }

    // ======================================
    // 8. MEMULAI LOGIN GOOGLE
    // ======================================

    if ($start) {

        // Membuat state untuk keamanan OAuth

        $state = bin2hex(
            random_bytes(32)
        );

        // Membuat kode verifikasi PKCE

        $verifier = bin2hex(
            random_bytes(48)
        );

        // Membuat code challenge

        $challenge = rtrim(

            strtr(

                base64_encode(

                    hash(
                        'sha256',
                        $verifier,
                        true
                    )

                ),

                '+/',
                '-_'

            ),

            '='

        );

        // Menyimpan data autentikasi sementara

        $_SESSION['oauth'] = [

            'state'    => $state,
            'verifier' => $verifier,
            'id'       => $id,
            'expires'  => time() + 600,

        ];

        // ==================================
        // PARAMETER LOGIN GOOGLE
        // ==================================

        $parameter = [

            'client_id'             => $config['client_id'],

            'redirect_uri'          => $redirect,

            'response_type'         => 'code',

            'scope'                 => 'openid email profile',

            'prompt'                => 'select_account',

            'state'                 => $state,

            'code_challenge_method' => 'S256',

            'code_challenge'        => $challenge,

        ];

        // Membuat URL login Google

        $url = 'https://accounts.google.com/o/oauth2/v2/auth?'
             . http_build_query($parameter);

        // Mengarahkan pembeli ke halaman Google

        go($url);
    }

    // ======================================
    // 9. MENANGANI CALLBACK GOOGLE
    // ======================================

    // Mengambil session OAuth

    $flow = $_SESSION['oauth'] ?? null;

    // Menghapus session OAuth setelah digunakan

    unset($_SESSION['oauth']);

    // ======================================
    // VALIDASI SESSION GOOGLE
    // ======================================

    if (

        !$flow

        || $flow['expires'] < time()

        || $flow['id'] !== $id

        || !is_string($_GET['state'] ?? null)

        || !hash_equals(
            $flow['state'],
            $_GET['state']
        )

    ) {

        throw new DomainException(
            'Sesi Google tidak valid atau sudah '
            . 'kedaluwarsa. Silakan coba lagi.'
        );
    }

    // ======================================
    // MEMERIKSA PEMBATALAN LOGIN
    // ======================================

    if (

        isset($_GET['error'])

        || !is_string($_GET['code'] ?? null)

        || $_GET['code'] === ''

    ) {

        throw new DomainException(
            'Login Google dibatalkan. '
            . 'Silakan coba kembali.'
        );
    }

    // ======================================
    // 10. MENUKARKAN KODE DENGAN ACCESS TOKEN
    // ======================================

    $token = googleRequest(

        'https://oauth2.googleapis.com/token',

        [

            CURLOPT_POST => true,

            CURLOPT_POSTFIELDS => http_build_query([

                'client_id'     => $config['client_id'],

                'client_secret' => $config['client_secret'],

                'code'          => $_GET['code'],

                'code_verifier' => $flow['verifier'],

                'grant_type'    => 'authorization_code',

                'redirect_uri'  => $redirect,

            ]),

        ]

    );

    // Memeriksa access token

    if (empty($token['access_token'])) {

        throw new RuntimeException(
            'Access token Google tidak ditemukan.'
        );
    }

    // ======================================
    // 11. MENGAMBIL PROFIL PENGGUNA GOOGLE
    // ======================================

    $profile = googleRequest(

        'https://openidconnect.googleapis.com/v1/userinfo',

        [

            CURLOPT_HTTPHEADER => [

                'Authorization: Bearer '
                . $token['access_token'],

            ],

        ]

    );

    // ======================================
    // 12. MEMPROSES AKUN PELANGGAN
    // ======================================

    $customer = googleAccount(
        $profile,
        $id
    );

    // ======================================
    // 13. MEMBUAT SESSION LOGIN PEMBELI
    // ======================================

    session_regenerate_id(true);

    // Menyimpan session pelanggan

    $_SESSION = [

        'id'    => $customer,

        'token' => bin2hex(random_bytes(32)),

    ];

    // ======================================
    // 14. LOGIN GOOGLE BERHASIL
    // ======================================

    go();
}

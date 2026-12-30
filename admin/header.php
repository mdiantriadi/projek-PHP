<nav class="app-header navbar navbar-expand bg-body">

    <div class="container-fluid">

        <!-- Navbar Sebelah Kiri -->
        <ul class="navbar-nav">

            <!-- Tombol Sidebar -->
            <li class="nav-item">

                <a class="nav-link"
                   data-lte-toggle="sidebar"
                   href="#"
                   role="button"
                   aria-label="Buka atau tutup sidebar">

                    <i class="bi bi-list fs-4"></i>

                </a>

            </li>

            <!-- Nama Website -->
            <li class="nav-item d-none d-md-flex align-items-center">

                <a href="index.php"
                   class="nav-link fw-bold fs-5">

                    <span class="text-primary">807</span>
                    GARAGE

                </a>

            </li>

        </ul>

        <!-- Navbar Sebelah Kanan -->
        <ul class="navbar-nav ms-auto align-items-center">

            <!-- Tanggal -->
            <li class="nav-item d-none d-lg-block">

                <span class="nav-link">

                    <i class="bi bi-calendar3 me-1"></i>

                    <span id="tanggal"></span>

                </span>

            </li>

            <!-- Jam Digital -->
            <li class="nav-item d-none d-md-block">

                <span class="nav-link">

                    <i class="bi bi-clock me-1"></i>

                    <span id="jam"></span>

                </span>

            </li>

            <!-- Dark Mode -->
            <li class="nav-item">

                <button type="button"
                        class="nav-link"
                        id="toggleTheme"
                        title="Ganti Tema">

                    <i class="bi bi-moon-stars fs-5"
                       id="themeIcon"></i>

                </button>

            </li>

            <!-- Fullscreen -->
            <li class="nav-item">

                <a class="nav-link"
                   href="#"
                   data-lte-toggle="fullscreen"
                   role="button"
                   title="Layar Penuh">

                    <i data-lte-icon="maximize"
                       class="bi bi-arrows-fullscreen fs-5"></i>

                    <i data-lte-icon="minimize"
                       class="bi bi-fullscreen-exit d-none fs-5"></i>

                </a>

            </li>

            <!-- Profil Admin -->
            <li class="nav-item dropdown">

                <a href="#"
                   class="nav-link dropdown-toggle d-flex align-items-center"
                   data-bs-toggle="dropdown"
                   aria-expanded="false">

                    <i class="bi bi-person-circle fs-3 text-primary me-2"></i>

                    <span class="d-none d-md-inline fw-semibold">
                       <?= htmlspecialchars($_SESSION['nama_lengkap']); ?>
                    </span>

                </a>

                <ul class="dropdown-menu dropdown-menu-end shadow border-0"
                    style="min-width: 230px;">

                    <li class="text-center p-3">

                        <i class="bi bi-person-circle display-4 text-primary"></i>

                        <h6 class="mt-2 mb-1 fw-bold">
                           <?= htmlspecialchars($_SESSION['nama_lengkap']); ?>
                        </h6>

                      <small class="text-muted">

    <?= htmlspecialchars($_SESSION['level']); ?>

    | 807 Garage

</small>

                    </li>

                    <li>
                        <hr class="dropdown-divider">
                    </li>

                    <li>

                        <a class="dropdown-item"
                           href="index.php">

                            <i class="bi bi-speedometer2 me-2"></i>
                            Dashboard

                        </a>

                    </li>

                  <?php if ($_SESSION['level'] === 'Admin') { ?>

    <li>

        <a class="dropdown-item"
           href="index.php?page=halaman/user/tampil">

            <i class="bi bi-people me-2"></i>
            Data Pengguna

        </a>

    </li>

<?php } ?>

                    <li>
                        <hr class="dropdown-divider">
                    </li>

                    <li>

                        <form action="logout.php"
      method="POST"
      onsubmit="return confirm('Yakin ingin keluar dari aplikasi?')">

    <input type="hidden"
           name="token"
           value="<?= htmlspecialchars($_SESSION['csrf_token']); ?>">

    <button type="submit"
            class="dropdown-item text-danger">

        <i class="bi bi-box-arrow-right me-2"></i>
        Logout

    </button>

</form>

                    </li>

                </ul>

            </li>

        </ul>

    </div>

</nav>

<!-- JavaScript Tanggal dan Jam -->
<script>
    function updateWaktu() {

        const sekarang = new Date();

        const tanggal = sekarang.toLocaleDateString('id-ID', {
            weekday: 'long',
            day: 'numeric',
            month: 'long',
            year: 'numeric'
        });

        const jam = sekarang.toLocaleTimeString('id-ID', {
            hour: '2-digit',
            minute: '2-digit',
            second: '2-digit',
            hour12: false
        });

        document.getElementById('tanggal').textContent = tanggal;
        document.getElementById('jam').textContent = jam;

    }

    updateWaktu();

    setInterval(updateWaktu, 1000);
</script>

<!-- JavaScript Dark Mode -->
<script>
    const tombolTema = document.getElementById('toggleTheme');
    const ikonTema = document.getElementById('themeIcon');

    function ubahTema(tema) {

        document.documentElement.setAttribute(
            'data-bs-theme',
            tema
        );

        if (tema === 'dark') {

            ikonTema.className = 'bi bi-sun-fill fs-5 text-warning';

        } else {

            ikonTema.className = 'bi bi-moon-stars fs-5';

        }

        localStorage.setItem('tema807garage', tema);

    }

    const temaTersimpan =
        localStorage.getItem('tema807garage') || 'light';

    ubahTema(temaTersimpan);

    tombolTema.addEventListener('click', function () {

        const temaSekarang =
            document.documentElement.getAttribute('data-bs-theme');

        if (temaSekarang === 'dark') {

            ubahTema('light');

        } else {

            ubahTema('dark');

        }

    });
</script>
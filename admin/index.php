<?php

require_once __DIR__ . "/auth.php";
require_once __DIR__ . "/function.php";

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>807 Garage | Admin Dashboard</title>

    <!-- Google Font -->
    <link rel="stylesheet"
          href="https://cdn.jsdelivr.net/npm/@fontsource/source-sans-3@5.3.0/index.css">

    <!-- OverlayScrollbars -->
    <link rel="stylesheet"
          href="https://cdn.jsdelivr.net/npm/overlayscrollbars@2.16.0/styles/overlayscrollbars.min.css">

    <!-- Bootstrap Icons -->
    <link rel="stylesheet"
          href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">

    <!-- AdminLTE CSS -->
    <link rel="stylesheet" href="./css/adminlte.css">

    <!-- Custom CSS -->
    <style>

        body {
            font-family: 'Source Sans 3', sans-serif;
        }

        .sidebar-brand {
            font-size: 22px;
            font-weight: bold;
        }

        .brand-text {
            letter-spacing: 1px;
        }

        .app-sidebar .nav-link {
            border-radius: 8px;
            margin-bottom: 4px;
            transition: 0.2s;
        }

        .app-sidebar .nav-link:hover {
            background-color: rgba(255, 255, 255, 0.1);
        }

        .app-sidebar .nav-link.active {
            background-color: #0d6efd;
            color: white;
        }

        .nav-header {
            font-size: 12px;
            font-weight: 600;
            letter-spacing: 1px;
        }

        .card {
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
        }

        .card-header {
            padding: 16px;
        }

        .card-title {
            font-weight: 600;
        }

        .btn {
            border-radius: 6px;
        }

        .table th {
            vertical-align: middle;
        }

        .table td {
            vertical-align: middle;
        }

        .form-control {
            border-radius: 6px;
        }

        .app-content-header {
            padding-top: 20px;
            padding-bottom: 20px;
        }

    </style>

    <!-- Custom Design 807 Garage -->
<link rel="stylesheet"
      href="./css/custom.css?v=1.0">

    <link rel="stylesheet" href="../tampilan/dashboard.css?v=4">
</head>

<body class="layout-fixed sidebar-expand-lg bg-body-tertiary">

    <!-- Pembungkus Aplikasi -->
    <div class="app-wrapper">

        <!-- Header -->
        <?php include __DIR__ . "/header.php"; ?>

        <!-- Sidebar -->
        <?php include __DIR__ . "/sidebar.php"; ?>

        <!-- Konten Utama -->
        <main class="app-main">

            <?php include __DIR__ . "/page.php"; ?>

        </main>

        <!-- Footer -->
        <?php include __DIR__ . "/footer.php"; ?>

    </div>

    <!-- OverlayScrollbars -->
    <script src="https://cdn.jsdelivr.net/npm/overlayscrollbars@2.16.0/browser/overlayscrollbars.browser.es6.min.js"></script>

    <!-- Bootstrap dan Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>

    <!-- AdminLTE JS -->
    <script src="./js/adminlte.js"></script>

    <!-- Chart JS -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.5.1/dist/chart.umd.min.js"></script>

    <!-- Pengaturan Scroll Sidebar -->
    <script>
        document.addEventListener("DOMContentLoaded", function () {

            const sidebarWrapper =
                document.querySelector(".sidebar-wrapper");

            if (sidebarWrapper && window.OverlayScrollbarsGlobal) {

                OverlayScrollbarsGlobal.OverlayScrollbars(
                    sidebarWrapper,
                    {
                        scrollbars: {
                            theme: "os-theme-light",
                            autoHide: "leave",
                            clickScroll: true
                        }
                    }
                );

            }

        });
    </script>

    <!-- Grafik Dashboard Bawaan -->
    <script>
        document.addEventListener("DOMContentLoaded", function () {

            if (typeof Chart === "undefined") {
                return;
            }

            const salesChart = document.getElementById("sales-chart");

            if (salesChart) {

                new Chart(salesChart, {

                    type: "line",

                    data: {
                        labels: [
                            "Jan", "Feb", "Mar",
                            "Apr", "Mei", "Jun", "Jul"
                        ],

                        datasets: [
                            {
                                label: "Data Contoh 1",
                                data: [28, 48, 40, 19, 86, 27, 90],
                                borderColor: "#0d6efd",
                                backgroundColor: "rgba(13,110,253,0.15)",
                                fill: true,
                                tension: 0.4
                            },
                            {
                                label: "Data Contoh 2",
                                data: [65, 59, 80, 81, 56, 55, 40],
                                borderColor: "#20c997",
                                backgroundColor: "rgba(32,201,151,0.15)",
                                fill: true,
                                tension: 0.4
                            }
                        ]
                    },

                    options: {
                        responsive: true,
                        maintainAspectRatio: false
                    }

                });

            }

            const pieChart = document.getElementById("pie-chart");

            if (pieChart) {

                new Chart(pieChart, {

                    type: "doughnut",

                    data: {
                        labels: [
                            "Chrome",
                            "Edge",
                            "FireFox",
                            "Safari",
                            "Opera",
                            "IE"
                        ],

                        datasets: [
                            {
                                data: [700, 500, 400, 600, 300, 100],

                                backgroundColor: [
                                    "#0d6efd",
                                    "#20c997",
                                    "#ffc107",
                                    "#dc3545",
                                    "#6f42c1",
                                    "#6c757d"
                                ]
                            }
                        ]
                    },

                    options: {
                        responsive: true,
                        cutout: "65%"
                    }

                });

            }

        });
    </script>

</body>
</html>
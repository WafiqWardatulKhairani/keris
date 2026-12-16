<?php
$currentPath = trim(uri_string(), '/');

$mrKegiatanMenus = [
    'penetapan-konteks',
    'identifikasi-risiko',
    'analisis-risiko',
    'evaluasi-risiko',
    'rencana-penanganan',
    'pemantauan-risiko',
    'pelaporan-risiko'
];

$isMrKegiatanActive = false;

foreach ($mrKegiatanMenus as $menu) {
    if (
        $currentPath === $menu ||
        str_starts_with($currentPath, $menu . '/')
    ) {
        $isMrKegiatanActive = true;
        break;
    }
}
?>
<nav class="pc-sidebar">
    <div class="navbar-wrapper">
        <div class="keris-brand">
            <!-- ICON -->
            <img src="<?= base_url('assets/images/logo-keris-v2.png') ?>" class="keris-icon" alt="KERIS">

            <!-- TEXT KERIS -->
            <img src="<?= base_url('assets/images/logo-keris-text-v2.png') ?>" class="keris-text-logo" alt="KERIS TEXT">
        </div>
        <div class="navbar-content">
            <ul class="pc-navbar">

                <li class="pc-item">
                    <a href="<?= base_url('/') ?>" class="pc-link">
                        <span class="pc-micon"><i class="ti ti-dashboard"></i></span>
                        <span class="pc-mtext">Dashboard</span>
                    </a>
                </li>

                <?php if (in_array(session('user_role'), ['admin', 'operator', 'ketua', 'pimpinan'], true)): ?>
                    <li class="pc-item">
                        <a href="<?= base_url('glosarium') ?>" class="pc-link">
                            <span class="pc-micon"><i class="ti ti-bookmarks"></i></span>
                            <span class="pc-mtext">Glosarium</span>
                        </a>
                    </li>
                <?php endif; ?>

                <?php if (in_array(session('user_role'), ['admin', 'operator', 'ketua'], true)): ?>
                    <li class="pc-item">
                        <a href="<?= base_url('bank-risiko') ?>" class="pc-link">
                            <span class="pc-micon"><i class="ti ti-database"></i></span>
                            <span class="pc-mtext">Bank Risiko</span>
                        </a>
                    </li>
                <?php endif; ?>



                <?php if (in_array(session('user_role'), ['admin', 'operator', 'ketua'], true)): ?>
                    <li class="pc-item pc-hasmenu <?= $isMrKegiatanActive ? 'pc-trigger' : '' ?>">

                        <a href="javascript:void(0)" class="pc-link pc-parent">
                            <span class="pc-micon"><i class="ti ti-folders"></i></span>
                            <span class="pc-mtext">Manajemen Risiko</span>
                            <span class="pc-arrow"><i data-feather="chevron-right"></i></span>
                        </a>

                        <ul class="pc-submenu">

                            <li class="pc-item pc-hasmenu <?= $isMrKegiatanActive ? 'pc-trigger' : '' ?>">

                                <a href="javascript:void(0)" class="pc-link pc-parent">
                                    <span class="pc-micon"><i class="ti ti-clipboard-list"></i></span>
                                    <span class="pc-mtext">MR Kegiatan</span>
                                    <span class="pc-arrow"><i data-feather="chevron-right"></i></span>
                                </a>

                                <ul class="pc-submenu">

                                    <li class="pc-item menu-penetapan-konteks <?= (
                                                                                    $currentPath === 'penetapan-konteks' ||
                                                                                    str_starts_with($currentPath, 'penetapan-konteks/')
                                                                                ) ? 'active' : '' ?>">
                                        <a href="<?= base_url('penetapan-konteks') ?>" class="pc-link">
                                            <span class="pc-micon"><i class="ti ti-settings"></i></span>
                                            <span class="pc-mtext">Lingkup, Konteks, Selera Risiko</span>
                                        </a>
                                    </li>

                                    <li class="pc-item <?= $currentPath === 'identifikasi-risiko' ? 'active' : '' ?>">
                                        <a href="<?= base_url('identifikasi-risiko') ?>" class="pc-link">
                                            <span class="pc-micon"><i class="ti ti-search"></i></span>
                                            <span class="pc-mtext">Identifikasi Risiko</span>
                                        </a>
                                    </li>

                                    <li class="pc-item <?= $currentPath === 'analisis-risiko' ? 'active' : '' ?>">
                                        <a href="<?= base_url('analisis-risiko') ?>" class="pc-link">
                                            <span class="pc-micon"><i class="ti ti-chart-bar"></i></span>
                                            <span class="pc-mtext">Analisis Risiko</span>
                                        </a>
                                    </li>

                                    <li class="pc-item <?= $currentPath === 'evaluasi-risiko' ? 'active' : '' ?>">
                                        <a href="<?= base_url('evaluasi-risiko') ?>" class="pc-link">
                                            <span class="pc-micon"><i class="ti ti-clipboard-check"></i></span>
                                            <span class="pc-mtext">Evaluasi Risiko</span>
                                        </a>
                                    </li>

                                    <li class="pc-item <?= $currentPath === 'rencana-penanganan' ? 'active' : '' ?>">
                                        <a href="<?= base_url('rencana-penanganan') ?>" class="pc-link">
                                            <span class="pc-micon"><i class="ti ti-shield-check"></i></span>
                                            <span class="pc-mtext">RTP</span>
                                        </a>
                                    </li>

                                    <li class="pc-item <?= $currentPath === 'pemantauan-risiko' ? 'active' : '' ?>">
                                        <a href="<?= base_url('pemantauan-risiko') ?>" class="pc-link">
                                            <span class="pc-micon"><i class="ti ti-eye"></i></span>
                                            <span class="pc-mtext">Pemantauan Risiko</span>
                                        </a>
                                    </li>

                                    <li class="pc-item <?= $currentPath === 'pelaporan-risiko' ? 'active' : '' ?>">
                                        <a href="<?= base_url('pelaporan-risiko') ?>" class="pc-link">
                                            <span class="pc-micon"><i class="ti ti-file-report"></i></span>
                                            <span class="pc-mtext">Pelaporan Risiko</span>
                                        </a>
                                    </li>

                                </ul>
                            </li>
                        </ul>
                    </li>
                <?php endif; ?>


                <?php if (session()->get('user_role') === 'admin'): ?>
                    <li class="pc-item pc-caption"><label>Administrasi</label></li>

                    <li class="pc-item">
                        <a href="<?= base_url('manajemen-user') ?>" class="pc-link">
                            <span class="pc-micon"><i class="ti ti-users"></i></span>
                            <span class="pc-mtext">Manajemen User</span>
                        </a>
                    </li>

                    <!-- <li class="pc-item">
                        <a href="<?= base_url('rbac/role') ?>" class="pc-link">
                            <span class="pc-micon"><i class="ti ti-shield"></i></span>
                            <span class="pc-mtext">Role</span>
                        </a>
                    </li> -->

                    <!-- <li class="pc-item">
                        <a href="<?= base_url('rbac/permission') ?>" class="pc-link">
                            <span class="pc-micon"><i class="ti ti-key"></i></span>
                            <span class="pc-mtext">Permission</span>
                        </a>
                    </li> -->

                    <li class="pc-item pc-hasmenu">
                        <a href="javascript:void(0)" class="pc-link pc-parent">
                            <span class="pc-micon"><i class="ti ti-database"></i></span>
                            <span class="pc-mtext">Master Data</span>
                            <span class="pc-arrow"><i data-feather="chevron-right"></i></span>
                        </a>
                        <ul class="pc-submenu">
                            <li class="pc-item"><a href="<?= base_url('master/tim-kerja') ?>" class="pc-link"><span class="pc-mtext">Tim Kerja & Kegiatan</span></a></li>
                            <li class="pc-item"><a href="<?= base_url('master/pengelola-risiko') ?>" class="pc-link"><span class="pc-mtext">Pengelola Risiko</span></a></li>
                            <li class="pc-item"><a href="<?= base_url('master/penugasan-tim') ?>" class="pc-link"><span class="pc-mtext">Penugasan Tim</span></a></li>
                            <li class="pc-item"><a href="<?= base_url('master/sasaran-strategis') ?>" class="pc-link"><span class="pc-mtext">Sasaran Strategis</span></a></li>
                            <li class="pc-item"><a href="<?= base_url('master/bank-risiko') ?>" class="pc-link"><span class="pc-mtext">Bank Risiko</span></a></li>
                        </ul>
                    </li>
                <?php endif; ?>

            </ul>
        </div>
    </div>
</nav>
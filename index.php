<?php
// 1. Koneksi Database (Ganti nama DB jika berbeda)
$host = "localhost";
$user = "root";
$pass = "";
$db   = "finance";
$conn = mysqli_connect($host, $user, $pass, $db);

// Inisialisasi variabel agar tidak error saat pertama dimuat
$no_kontrak = "";
$show_result = false;

if (isset($_POST['hitung'])) {
    $otr = $_POST['otr'];
    $tenor = $_POST['tenor'];
    $client = "SUGUS";
    $no_kontrak = "AGR" . str_pad(rand(1, 99999), 5, '0', STR_PAD_LEFT);

    // 2. Logika Perhitungan
    $dpNominal = 0.2 * $otr;
    $pokokUtang = $otr - $dpNominal;

    if ($tenor <= 12) {
        $bungaPersen = 12;
    } elseif ($tenor <= 24) {
        $bungaPersen = 14;
    } else {
        $bungaPersen = 16.5;
    }

    $angsuran = ($pokokUtang + ($pokokUtang * ($bungaPersen / 100))) / $tenor;

    // 3. Simpan ke Database
    mysqli_query($conn, "INSERT INTO kontrak VALUES ('$no_kontrak', '$client', '$otr')");

    $tanggal_mulai = "2024-01-25";
    for ($i = 1; $i <= $tenor; $i++) {
        $jatuh_tempo = date('Y-m-d', strtotime("+$i month", strtotime($tanggal_mulai)));
        mysqli_query($conn, "INSERT INTO jadwal_angsuran (kontrak_no, angsuran_ke, angsuran_per_bulan, tanggal_jatuh_tempo) 
                             VALUES ('$no_kontrak', $i, $angsuran, '$jatuh_tempo')");
    }

    $show_result = true;

    // 3. Logika Reset
    if (isset($_POST['reset'])) {
        header("Location: " . $_SERVER['PHP_SELF']); // Refresh halaman ke kondisi awal
        exit;
    }

    // Menghitung Total Angsuran Jatuh Tempo per 14 Agustus 2024
    $query_total = "SELECT SUM(angsuran_per_bulan) as total_jatuh_tempo 
                FROM jadwal_angsuran 
                WHERE kontrak_no = '$no_kontrak' 
                AND tanggal_jatuh_tempo <= '2024-08-14'";
    $result_total = mysqli_query($conn, $query_total);
    $data_total = mysqli_fetch_assoc($result_total);
    $total_bayar = $data_total['total_jatuh_tempo'] ?? 0;
}

// Hitung Total Angsuran Jatuh Tempo per 14 Agustus 2024
$query_jatuh_tempo = "SELECT SUM(angsuran_per_bulan) as total FROM jadwal_angsuran 
                      WHERE kontrak_no = '$no_kontrak' AND tanggal_jatuh_tempo <= '2024-08-14'";
$res_jt = mysqli_query($conn, $query_jatuh_tempo);
$total_jt = mysqli_fetch_assoc($res_jt)['total'] ?? 0;

// Query untuk Perhitungan Denda (Bulan Juni & Juli 2024)
$query_denda = "SELECT angsuran_ke, tanggal_jatuh_tempo, angsuran_per_bulan,
                DATEDIFF('2024-08-14', tanggal_jatuh_tempo) as hari_telat
                FROM jadwal_angsuran 
                WHERE kontrak_no = '$no_kontrak' 
                AND tanggal_jatuh_tempo BETWEEN '2024-06-01' AND '2024-07-31'";
$res_denda = mysqli_query($conn, $query_denda);
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kalkulator Kredit Mobil - IMS Finance</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-slate-50 font-sans text-slate-900">

    <div class="max-w-5xl mx-auto py-10 px-4">
        <header class="text-center mb-10">
            <h1 class="text-4xl font-extrabold text-blue-800 tracking-tight">IMS Finance</h1>
            <p class="text-slate-500 mt-2 text-lg italic">Simulasi Angsuran Kredit Mobil Cepat & Akurat</p>
        </header>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <div class="bg-white p-8 rounded-2xl shadow-xl shadow-blue-100 border border-slate-200 h-fit">
                <h2 class="text-xl font-bold mb-6 text-slate-800 flex items-center">
                    <span class="w-2 h-6 bg-blue-600 rounded-full mr-3"></span>
                    Input Simulasi
                </h2>
                <form method="POST" action="" class="space-y-5">
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Harga Mobil (OTR)</label>
                        <input type="number" name="otr" placeholder="Masukkan Harga Mobil..." required
                            class="w-full border-slate-200 rounded-xl shadow-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500 p-3 bg-slate-50 border transition-all outline-none">
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Jangka Waktu (Bulan)</label>
                        <input type="number" name="tenor" placeholder="Contoh: 12, 18, 24..." required
                            class="w-full border-slate-200 rounded-xl shadow-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500 p-3 bg-slate-50 border transition-all outline-none">
                    </div>

                    <button type="submit" name="hitung"
                        class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-4 rounded-xl transition duration-300 shadow-lg shadow-blue-200 active:scale-95">
                        Hitung & Simpan Data
                    </button>

                    <?php if ($show_result): ?>
                        <button type="submit" name="reset"
                            class="w-full bg-slate-200 hover:bg-slate-300 text-slate-700 font-bold py-3 rounded-xl transition active:scale-95">
                            Reset Tampilan
                        </button>
                    <?php endif; ?>
                </form>
            </div>

            <div class="lg:col-span-2 space-y-6">
                <?php if ($show_result): ?>
                    <div class="bg-blue-600 rounded-2xl p-8 text-white shadow-xl shadow-blue-200 relative overflow-hidden">
                        <div class="relative z-10">
                            <h2 class="text-blue-100 font-medium mb-1">Hasil Perhitungan untuk <span class="font-bold text-white"><?= $no_kontrak ?></span></h2>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mt-4">
                                <div>
                                    <p class="text-blue-200 text-xs uppercase tracking-wider">Pokok Utang</p>
                                    <p class="text-xl font-bold">Rp <?= number_format($pokokUtang, 0, ',', '.') ?></p>
                                </div>
                                <div>
                                    <p class="text-blue-200 text-xs uppercase tracking-wider">Bunga Pertahun</p>
                                    <p class="text-xl font-bold"><?= $bungaPersen ?>%</p>
                                </div>
                            </div>
                            <div class="mt-6 pt-6 border-t border-blue-500/50">
                                <p class="text-blue-200 text-sm">Angsuran Per Bulan:</p>
                                <p class="text-4xl font-black italic">Rp <?= number_format($angsuran, 0, ',', '.') ?></p>
                            </div>
                        </div>
                        <div class="absolute -right-10 -bottom-10 w-40 h-40 bg-blue-500 rounded-full opacity-50"></div>
                    </div>

                    <div class="bg-white rounded-2xl shadow-xl shadow-slate-200 border border-slate-200 overflow-hidden">
                        <div class="p-6 border-b border-slate-100 bg-slate-50/50">
                            <h3 class="font-bold text-slate-800 italic text-lg">Jadwal Angsuran</h3>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="w-full text-left border-collapse">
                                <thead class="bg-slate-50">
                                    <tr>
                                        <th class="px-6 py-4 text-xs font-bold text-slate-500 uppercase">Kontrak No</th>
                                        <th class="px-6 py-4 text-xs font-bold text-slate-500 uppercase">Ke</th>
                                        <th class="px-6 py-4 text-xs font-bold text-slate-500 uppercase">Angsuran</th>
                                        <th class="px-6 py-4 text-xs font-bold text-slate-500 uppercase text-right">Jatuh Tempo</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    <?php
                                    $res = mysqli_query($conn, "SELECT * FROM jadwal_angsuran WHERE kontrak_no = '$no_kontrak'");
                                    while ($row = mysqli_fetch_assoc($res)):
                                    ?>
                                        <tr class="hover:bg-blue-50/50 transition-colors">
                                            <td class="px-6 py-4 text-sm font-medium text-slate-600"><?= $row['kontrak_no'] ?></td>
                                            <td class="px-6 py-4 text-sm font-bold text-slate-400 italic"><?= $row['angsuran_ke'] ?></td>
                                            <td class="px-6 py-4 text-sm font-extrabold text-blue-700">Rp <?= number_format($row['angsuran_per_bulan'], 0, ',', '.') ?></td>
                                            <td class="px-6 py-4 text-sm text-slate-500 text-right font-medium">
                                                <?= date('d M Y', strtotime($row['tanggal_jatuh_tempo'])) ?>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="mt-10 bg-white rounded-2xl shadow-xl border border-slate-200 overflow-hidden">
                        <div class="p-6 border-b border-slate-100 bg-amber-50">
                            <h3 class="font-bold text-slate-800 italic text-lg text-center">Laporan Saldo Jatuh Tempo</h3>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="w-full text-center border-collapse">
                                <thead class="bg-slate-50 uppercase text-xs font-bold text-slate-500">
                                    <tr>
                                        <th class="px-6 py-4 border-r border-slate-200">KONTRAK NO</th>
                                        <th class="px-6 py-4 border-r border-slate-200">CLIENT NAME</th>
                                        <th class="px-6 py-4">TOTAL ANGSURAN JATUH TEMPO</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 border-t border-slate-200">
                                    <tr class="font-bold text-slate-700">
                                        <td class="px-6 py-6 border-r border-slate-100"><?= $no_kontrak ?></td>
                                        <td class="px-6 py-6 border-r border-slate-100">SUGUS</td>
                                        <td class="px-6 py-6 text-xl text-red-600">
                                            Rp <?= number_format($total_bayar, 0, ',', '.') ?>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>


                    <!--  -->
                    <div class="mt-8 bg-white rounded-2xl shadow-xl border border-slate-200 overflow-hidden mb-10">
                        <div class="p-6 border-b border-slate-100 bg-red-50">
                            <h3 class="font-bold text-red-800 italic">Laporan Denda Keterlambatan (0,1% / Hari)</h3>
                        </div>
                        <table class="w-full text-center">
                            <thead class="bg-slate-50 text-xs font-bold text-slate-500 uppercase">
                                <tr>
                                    <th class="px-6 py-4 border-r">Kontrak No</th>
                                    <th class="px-6 py-4 border-r">Client Name</th>
                                    <th class="px-6 py-4 border-r">Installment No</th>
                                    <th class="px-6 py-4 border-r">Hari Keterlambatan</th>
                                    <th class="px-6 py-4">Total Denda</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <?php while ($d = mysqli_fetch_assoc($res_denda)):
                                    $denda_nominal = $d['angsuran_per_bulan'] * 0.001 * $d['hari_telat'];
                                ?>
                                    <tr>
                                        <td class="px-6 py-4 border-r text-sm"><?= $no_kontrak ?></td>
                                        <td class="px-6 py-4 border-r text-sm"><?= $client ?></td>
                                        <td class="px-6 py-4 border-r text-sm font-bold"><?= $d['angsuran_ke'] ?></td>
                                        <td class="px-6 py-4 border-r text-sm text-orange-600 font-bold"><?= $d['hari_telat'] ?> Hari</td>
                                        <td class="px-6 py-4 text-sm font-extrabold text-red-600">Rp <?= number_format($denda_nominal, 0, ',', '.') ?></td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>

                <?php else: ?>
                    <div class="h-full flex flex-col items-center justify-center text-center p-10 bg-slate-100 border-2 border-dashed border-slate-200 rounded-3xl">
                        <div class="w-20 h-20 bg-slate-200 rounded-full flex items-center justify-center mb-4">
                            <svg class="w-10 h-10 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"></path>
                            </svg>
                        </div>
                        <h3 class="text-xl font-bold text-slate-400 italic">Belum Ada Data</h3>
                        <p class="text-slate-400">Masukkan data di samping untuk melihat simulasi angsuran.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

</body>

</html>
<?php
// proses.php - Memproses jawaban pengguna dan memberikan rekomendasi hobi
include 'db.php'; // Memasukkan file koneksi database

// Memulai session untuk menyimpan pesan atau data jika diperlukan
session_start();

// Periksa apakah request adalah POST dan ada data jawaban yang dikirimkan
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['jawaban'])) {
    $selected_jawaban_ids = [];

    // Validasi dan kumpulkan semua id_jawaban yang dipilih pengguna
    // Hanya ambil nilai (id_jawaban) dari array $_POST['jawaban']
    foreach ($_POST['jawaban'] as $id_pertanyaan => $id_jawaban_chosen) {
        // Pastikan id_jawaban adalah integer dan tidak kosong (jika ada opsi default '-- Pilih Jawaban --')
        if (filter_var($id_jawaban_chosen, FILTER_VALIDATE_INT) && $id_jawaban_chosen > 0) {
            $selected_jawaban_ids[] = (int)$id_jawaban_chosen;
        }
    }

    // Periksa apakah ada id_jawaban yang valid dipilih
    if (empty($selected_jawaban_ids)) {
        $_SESSION['message'] = "Anda belum memilih jawaban apapun yang valid. Silakan coba lagi.";
        header("Location: index.php"); // Redirect kembali ke halaman utama
        exit();
    }

    // Ubah array ID jawaban menjadi string placeholder untuk SQL IN clause
    // Contoh: ?, ?, ?
    $jawaban_placeholders = implode(',', array_fill(0, count($selected_jawaban_ids), '?'));

    // SQL Query untuk menghitung total skor untuk setiap hobi
    // berdasarkan id_jawaban yang dipilih pengguna dan bobot di tabel asosiasi_jawaban_hobi
    $sql_rekomendasi = "SELECT
                            h.id_hobi,
                            h.nama_hobi,
                            SUM(ajh.bobot_kontribusi) AS total_skor
                        FROM
                            hobi h
                        JOIN
                            asosiasi_jawaban_hobi ajh ON h.id_hobi = ajh.id_hobi
                        WHERE
                            ajh.id_jawaban IN ($jawaban_placeholders)
                        GROUP BY
                            h.id_hobi, h.nama_hobi
                        ORDER BY
                            total_skor DESC"; // Urutkan dari skor tertinggi ke terendah

    // Persiapkan statement untuk mencegah SQL injection
    $stmt = $conn->prepare($sql_rekomendasi);

    // Buat string tipe data untuk binding parameter (semua id_jawaban adalah integer 'i')
    $types = str_repeat('i', count($selected_jawaban_ids));

    // Bind parameter secara dinamis
    // ...$selected_jawaban_ids digunakan untuk membongkar array menjadi argumen terpisah
    $stmt->bind_param($types, ...$selected_jawaban_ids);

    // Eksekusi query
    $stmt->execute();
    $result_rekomendasi = $stmt->get_result();

    // Tampilkan hasil rekomendasi
    echo '<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hasil Rekomendasi Hobi</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">';
    echo "<h2>Rekomendasi Hobi Berdasarkan Pilihanmu:</h2>";

    if ($result_rekomendasi->num_rows > 0) {
        // Ambil hobi dengan skor tertinggi (yang pertama dalam hasil yang sudah diurutkan)
        $top_hobi = $result_rekomendasi->fetch_assoc();
        echo "<p>Hobi yang paling cocok untukmu adalah:</p>";
        echo "<ul>";
        echo "<li><strong>" . htmlspecialchars($top_hobi['nama_hobi']) . "</strong> (Skor Kecocokan: " . $top_hobi['total_skor'] . ")</li>";
        echo "</ul>";

        // Opsional: Tampilkan beberapa hobi lain yang juga memiliki skor tinggi (jika ada)
        if ($result_rekomendasi->num_rows > 1) {
            echo "<h3>Hobi Lain yang Mungkin Juga Menarik:</h3>";
            echo "<ul>";
            // Lanjutkan mengambil hasil setelah top_hobi
            while ($row_hobi_lain = $result_rekomendasi->fetch_assoc()) {
                echo "<li>" . htmlspecialchars($row_hobi_lain['nama_hobi']) . " (Skor Kecocokan: " . $row_hobi_lain['total_skor'] . ")</li>";
            }
            echo "</ul>";
        }
    } else {
        echo "<p>Maaf, tidak ada hobi yang cocok berdasarkan kombinasi pilihan Anda. Coba lagi dengan pilihan berbeda!</p>";
        echo "<p>Pastikan data asosiasi_jawaban_hobi sudah terisi dengan baik.</p>";
    }

    echo "<p><a href='index.php'>Kembali ke Halaman Pertanyaan</a></p>";
    echo '</div>
</body>
</html>';

    $stmt->close(); // Tutup prepared statement

} else {
    // Jika tidak ada data POST atau akses langsung ke proses.php tanpa melalui form
    $_SESSION['message'] = "Tidak ada data yang dikirimkan. Silakan isi kuesioner.";
    header("Location: index.php"); // Redirect kembali ke halaman utama
    exit();
}

// Tutup koneksi database di akhir script proses
$conn->close();
?>
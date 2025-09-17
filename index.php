<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Pakar Hobi - Temukan Hobimu</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <h2>Ayo Temukan Hobimu</h2>
        <form action="proses.php" method="post">

        <?php
        // Memasukkan file koneksi database
        include 'db.php';

        // Ambil semua pertanyaan dari tabel 'pertanyaan'
        $sql_pertanyaan = "SELECT id_pertanyaan, isi_pertanyaan FROM pertanyaan ORDER BY id_pertanyaan ASC";
        $result_pertanyaan = $conn->query($sql_pertanyaan);

        // Periksa jika ada pertanyaan
        if ($result_pertanyaan->num_rows > 0) {
            while ($row_pertanyaan = $result_pertanyaan->fetch_assoc()) {
                $id_pertanyaan = $row_pertanyaan['id_pertanyaan'];
                $isi_pertanyaan = htmlspecialchars($row_pertanyaan['isi_pertanyaan']); // Amankan output

                echo "<div class='question-block'>";
                echo "<label for='q_" . $id_pertanyaan . "'>" . $isi_pertanyaan . "</label>";

                // Ambil semua jawaban untuk pertanyaan ini dari tabel 'jawaban'
                $sql_jawaban = "SELECT id_jawaban, jawaban FROM jawaban WHERE id_pertanyaan = ? ORDER BY id_jawaban ASC";
                $stmt_jawaban = $conn->prepare($sql_jawaban);
                $stmt_jawaban->bind_param("i", $id_pertanyaan);
                $stmt_jawaban->execute();
                $result_jawaban = $stmt_jawaban->get_result();

                echo "<select name='jawaban[" . $id_pertanyaan . "]' id='q_" . $id_pertanyaan . "' required>";
                echo "<option value=''>-- Pilih Jawaban --</option>"; // Opsi default
                if ($result_jawaban->num_rows > 0) {
                    while ($row_jawaban = $result_jawaban->fetch_assoc()) {
                        // PENTING: Value dari option harus id_jawaban agar bisa diproses di proses.php
                        echo "<option value='" . $row_jawaban['id_jawaban'] . "'>" . htmlspecialchars($row_jawaban['jawaban']) . "</option>";
                    }
                } else {
                    echo "<option value=''>Tidak ada jawaban tersedia</option>";
                }
                echo "</select>";
                echo "</div>"; // Tutup question-block
                $stmt_jawaban->close();
            }
        } else {
            echo "<p>Tidak ada pertanyaan yang ditemukan di database.</p>";
        }

        // Tutup koneksi setelah selesai mengambil data
        $conn->close();
        ?>

        <button type="submit">Lihat Rekomendasi</button>
        </form>
    </div>
</body>
</html>
<?php
// Sisa stok yang masih bisa dipesan = stok di toko - jumlah pada pesanan aktif yang belum diambil.
// - Kebaya "Berlangsung" sudah dikurangi admin dari stok_tersedia, dan kembali saat "Selesai".
// - Pesanan "Gagal", yang dihapus admin, atau "Belum Bayar" lebih dari 24 jam tidak menahan stok.
// stok_tersedia di database TIDAK diubah, supaya hitungan halaman admin tidak terpotong dua kali.
function sql_stok_sisa(string $v = 'v', int $kecualiPesanan = 0): string {
    $batas = (new DateTime('-24 hours', new DateTimeZone('Asia/Jakarta')))->format('Y-m-d H:i:s');
    return "GREATEST(CAST($v.stok_tersedia AS SIGNED) - COALESCE((SELECT SUM(ds.jumlah)
        FROM detail_pemesanan ds JOIN pemesanan ps ON ps.id_pemesanan = ds.id_pemesanan
        WHERE ds.id_varian = $v.id_varian AND ds.status_kebaya = 'Belum Diambil'
          AND ps.id_pemesanan <> $kecualiPesanan AND ps.deleted_at IS NULL AND ps.status_pemesanan <> 'Gagal'
          AND (ps.status_pemesanan <> 'Belum Bayar' OR ps.tgl_pemesanan >= '$batas')), 0), 0)";
}

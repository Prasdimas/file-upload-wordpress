<?php
/**
 * Plugin Name: File Upload Plugin
 * Description: A simple file upload plugin for WordPress.
 * Version: 1.0
 * Author: Dimas
 * Author URI: https://dimas-p.vercel.app/
 */

// Mencegah akses langsung ke file
if (!defined('ABSPATH')) {
    exit;
}

// Fungsi untuk menambahkan menu di dashboard admin
function fup_plugin_menu() {
    add_menu_page(
        'File Upload',        // Judul halaman
        'File Upload',        // Nama menu
        'manage_options',     // Hak akses (admin)
        'file-upload',        // Slug menu
        'fup_plugin_page',    // Fungsi untuk menampilkan halaman
        'dashicons-upload'    // Ikon menu
    );
}
add_action('admin_menu', 'fup_plugin_menu');

// Fungsi untuk menampilkan halaman form upload di admin
function fup_plugin_page() {
    ?>
    <div class="wrap">
        <h1>Upload File</h1>
        <form method="post" enctype="multipart/form-data">
            <label for="file_upload">Pilih File untuk Di-upload:</label><br>
            <input type="file" name="file_upload" id="file_upload" required /><br><br>
            <input type="submit" name="submit_file" value="Upload File" class="button-primary" />
        </form>

        <?php
        // Cek apakah ada file yang di-upload
        if (isset($_POST['submit_file'])) {
            fup_handle_file_upload();
        }
        ?>
    </div>
    <?php
}

// Fungsi untuk menangani upload file
function fup_handle_file_upload() {
    // Periksa apakah ada file yang di-upload
    if (!isset($_FILES['file_upload']) || $_FILES['file_upload']['error'] != 0) {
        echo "<p style='color: red;'>Terjadi kesalahan saat meng-upload file.</p>";
        return;
    }

    // Tentukan direktori tujuan
    $upload_dir = wp_upload_dir();
    $target_dir = $upload_dir['path'] . '/';  // Folder di dalam wp-content/uploads
    $file_name = basename($_FILES['file_upload']['name']);
    $target_file = $target_dir . $file_name;

    // Periksa tipe file (hanya gambar yang diizinkan)
    $file_type = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));
    $allowed_types = array('jpg', 'jpeg', 'png', 'gif', 'pdf', 'docx', 'txt');
    if (!in_array($file_type, $allowed_types)) {
        echo "<p style='color: red;'>Hanya file dengan tipe berikut yang diizinkan: jpg, jpeg, png, gif, pdf, docx, txt.</p>";
        return;
    }

    // Pindahkan file ke direktori tujuan
    if (move_uploaded_file($_FILES['file_upload']['tmp_name'], $target_file)) {
        echo "<p style='color: green;'>File berhasil di-upload: " . $file_name . "</p>";

        // Jika gambar lebih besar dari 100KB, kompres
        if (filesize($target_file) > 100000) {
            fup_compress_image($target_file);
        }

        // Menambahkan file ke Media Library WordPress
        $file_info = array(
            'guid'           => $upload_dir['url'] . '/' . $file_name,  // URL file
            'post_mime_type' => mime_content_type($target_file),       // Tipe MIME file
            'post_title'     => preg_replace('/\.[^.]+$/', '', $file_name), // Nama file tanpa ekstensi
            'post_content'   => '', // Konten post (biarkan kosong)
            'post_status'    => 'inherit' // Status untuk attachment
        );

        // Insert attachment ke database
        $attachment_id = wp_insert_attachment($file_info, $target_file);

        // Melakukan proses "generate metadata" untuk file
        require_once(ABSPATH . 'wp-admin/includes/image.php');
        $attachment_metadata = wp_generate_attachment_metadata($attachment_id, $target_file);
        wp_update_attachment_metadata($attachment_id, $attachment_metadata);

        echo "<p style='color: green;'>Gambar berhasil ditambahkan ke Media Library.</p>";
    } else {
        echo "<p style='color: red;'>Gagal meng-upload file. Pastikan file tidak terlalu besar.</p>";
    }
}

// Fungsi untuk mengkompres gambar menggunakan GD Library
function fup_compress_image($file_path) {
    $image_info = getimagesize($file_path);
    $mime_type = $image_info['mime'];
    
    // Tentukan kompresi berdasarkan tipe file
    switch ($mime_type) {
        case 'image/jpeg':
            $image = imagecreatefromjpeg($file_path);
            break;
        case 'image/png':
            $image = imagecreatefrompng($file_path);
            break;
        case 'image/gif':
            $image = imagecreatefromgif($file_path);
            break;
        default:
            echo "<p style='color: red;'>Tipe file tidak didukung untuk kompresi.</p>";
            return;
    }

    // Tentukan kualitas kompresi (misalnya, 75% untuk JPG)
    $quality = 75;

    // Simpan gambar terkompresi ke file yang sama
    switch ($mime_type) {
        case 'image/jpeg':
            imagejpeg($image, $file_path, $quality);
            break;
        case 'image/png':
            imagepng($image, $file_path, 6); // 6 adalah kualitas kompresi PNG
            break;
        case 'image/gif':
            imagegif($image, $file_path);
            break;
    }

    // Hapus gambar dari memori setelah selesai
    imagedestroy($image);

    echo "<p style='color: green;'>Gambar berhasil dikompres.</p>";
}

?>

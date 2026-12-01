<?php
$host     = 'localhost';
$port     = '5432';
$dbname   = 'himalkom'; // Ubah sesuai nama database di PostgreSQL
$user     = 'postgres';
$password = 'Password Anda';      // Ubah sesuai password PostgreSQL kamu

$conn = pg_connect("host=$host port=$port dbname=$dbname user=$user password=$password");

if (!$conn) {
    die("Koneksi gagal: " . pg_last_error());
}

// Ubah 'public' jika kamu menggunakan custom schema tertentu
pg_query($conn, "SET search_path TO public"); 
?>
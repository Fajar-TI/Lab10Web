<?php
/**
 * Class library Database (MySQLi + prepared statement).
 * Nama tabel/kolom dibatasi whitelist karena identifier tidak bisa di-bind sebagai parameter.
 */
class Database
{
    protected $conn;

    private static $schema = [
        "users"    => ["nama", "email", "password_hash", "role"],
        "kategori" => ["nama"],
        "artikel"  => ["judul", "isi", "id_kategori", "status", "tag"],
    ];

    public function __construct()
    {
        $config = require __DIR__ . '/../config.php';
        try {
            $this->conn = new mysqli(
                $config["host"], $config["username"],
                $config["password"], $config["db_name"]
            );
        } catch (mysqli_sql_exception $e) {
            error_log($e->getMessage());
            throw new RuntimeException("Koneksi database gagal.");
        }
        if ($this->conn->connect_error) {
            error_log($this->conn->connect_error);
            throw new RuntimeException("Koneksi database gagal.");
        }
        $this->conn->set_charset("utf8mb4");
    }

    private function cekTabel($table)
    {
        if (!isset(self::$schema[$table])) {
            throw new InvalidArgumentException("Tabel tidak diizinkan.");
        }
    }

    private function cekKolom($table, array $data)
    {
        foreach (array_keys($data) as $kolom) {
            if (!in_array($kolom, self::$schema[$table], true)) {
                throw new InvalidArgumentException("Kolom tidak diizinkan.");
            }
        }
    }

    private function jenis(array $params)
    {
        $t = "";
        foreach ($params as $p) {
            $t .= is_int($p) ? "i" : (is_float($p) ? "d" : "s");
        }
        return $t;
    }

    /** Menjalankan SQL dengan prepared statement. Mengembalikan mysqli_stmt. */
    public function query($sql, array $params = [])
    {
        $stmt = $this->conn->prepare($sql);
        if (!$stmt) {
            error_log($this->conn->error);
            throw new RuntimeException("Query gagal disiapkan.");
        }
        if ($params) {
            $stmt->bind_param($this->jenis($params), ...$params);
        }
        $stmt->execute();
        return $stmt;
    }

    /** Menjalankan SELECT dan mengembalikan array asosiatif. */
    public function fetchAll($sql, array $params = [])
    {
        return $this->query($sql, $params)->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    /** Mengambil seluruh baris sebuah tabel. */
    public function get($table)
    {
        $this->cekTabel($table);
        return $this->fetchAll("SELECT * FROM `$table` ORDER BY id DESC");
    }

    public function getById($table, $id)
    {
        $this->cekTabel($table);
        $rows = $this->fetchAll("SELECT * FROM `$table` WHERE id = ?", [(int)$id]);
        return $rows[0] ?? null;
    }

    public function insert($table, array $data)
    {
        $this->cekTabel($table);
        $this->cekKolom($table, $data);
        $kolom = implode(", ", array_map(function ($k) { return "`$k`"; }, array_keys($data)));
        $tanda = implode(", ", array_fill(0, count($data), "?"));
        $stmt = $this->query("INSERT INTO `$table` ($kolom) VALUES ($tanda)", array_values($data));
        return $stmt->affected_rows > 0;
    }

    public function update($table, $id, array $data)
    {
        $this->cekTabel($table);
        $this->cekKolom($table, $data);
        $set = implode(", ", array_map(function ($k) { return "`$k` = ?"; }, array_keys($data)));
        $params = array_values($data);
        $params[] = (int)$id;
        $stmt = $this->query("UPDATE `$table` SET $set WHERE id = ?", $params);
        return $stmt->errno === 0;
    }

    public function delete($table, $id)
    {
        $this->cekTabel($table);
        $stmt = $this->query("DELETE FROM `$table` WHERE id = ?", [(int)$id]);
        return $stmt->affected_rows > 0;
    }

    // ---------- Method khusus tabel users ----------
    public function getAllUsers()
    {
        // password_hash sengaja tidak ikut diambil.
        return $this->fetchAll("SELECT id, nama, email, role FROM users ORDER BY id");
    }

    /** Praktikum 11: mencari pengguna berdasarkan email (untuk login dan cek duplikasi). */
    public function findUserByEmail($email)
    {
        $stmt = $this->conn->prepare(
            "SELECT id, nama, email, password_hash, role
             FROM users WHERE email = ? LIMIT 1"
        );
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_assoc() ?: null;
    }

    /** Praktikum 11: registrasi publik. Role selalu "user", tidak bisa dipilih dari form. */
    public function registerUser($nama, $email, $passwordHash)
    {
        $role = "user";
        $stmt = $this->conn->prepare(
            "INSERT INTO users (nama, email, password_hash, role)
             VALUES (?, ?, ?, ?)"
        );
        $stmt->bind_param("ssss", $nama, $email, $passwordHash, $role);
        return $stmt->execute();
    }

    /**
     * Dipertahankan dari Praktikum 10. Kolom password_hash kini wajib, sehingga
     * jika password tidak diberikan dibuat hash acak (akun tidak bisa dipakai login).
     */
    public function insertUser($nama, $email, $password = null)
    {
        $password = $password ?? bin2hex(random_bytes(16));
        return $this->registerUser($nama, $email, password_hash($password, PASSWORD_DEFAULT));
    }

    public function deleteUser($id)
    {
        return $this->delete("users", $id);
    }

    public function lastInsertId()
    {
        return $this->conn->insert_id;
    }

    public function close()
    {
        $this->conn->close();
    }
}

<?php
class Database {
    private $pdo;

    public function __construct() {
        $this->pdo = new PDO('sqlite:' . __DIR__ . '/medilink_pager.db');
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->initializeTables();
        $this->createDefaultAdmin(); // Call to create the default admin if needed
    }

    private function initializeTables() {
        $queries = [
            "CREATE TABLE IF NOT EXISTS ward 
            (
                ward_id INTEGER PRIMARY KEY AUTOINCREMENT, 
                ward_number TEXT NOT NULL, 
                ward_name TEXT,
                assigned_pager_serial_number TEXT,
                pager_is_assigned INTEGER DEFAULT 0,
                registered_datetime TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            )",
    
            "CREATE TABLE IF NOT EXISTS doctor 
            (
                doctor_id INTEGER PRIMARY KEY AUTOINCREMENT, 
                doctor_number TEXT NOT NULL UNIQUE, 
                name TEXT NOT NULL, 
                telno TEXT, 
                availability TEXT CHECK (availability IN ('yes', 'no')) DEFAULT 'yes', 
                on_duty TEXT CHECK (on_duty IN ('yes', 'no')) DEFAULT 'no',
                registered_datetime TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            )",
    
            "CREATE TABLE IF NOT EXISTS pager_module 
            (
                serial_number TEXT PRIMARY KEY, 
                registered_datetime TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                type TEXT CHECK (type IN ('Generic', 'Ward', 'Doctor')) NOT NULL,
                status TEXT CHECK (status IN ('active', 'inactive', 'maintenance')) DEFAULT 'active' -- Added 'status' column
            );",
    
            "CREATE TABLE IF NOT EXISTS ward_module 
            (
                ward_id INTEGER, 
                pager_serial_number TEXT, 
                logged_datetime TEXT NOT NULL, 
                logout_datetime TEXT, 
                last_sync_datetime TEXT, 
                FOREIGN KEY (ward_id) REFERENCES ward(ward_id), 
                FOREIGN KEY (pager_serial_number) REFERENCES pager_module(serial_number)
            )",
    
            "CREATE TABLE IF NOT EXISTS doctor_module 
            (
                doctor_id INTEGER, 
                pager_serial_number TEXT, 
                logged_datetime TEXT NOT NULL, 
                logout_datetime TEXT, 
                last_sync_datetime TEXT, 
                FOREIGN KEY (doctor_id) REFERENCES doctor(doctor_number), 
                FOREIGN KEY (pager_serial_number) REFERENCES pager_module(serial_number)
            )",
    
            "CREATE TABLE IF NOT EXISTS log 
            (
                log_id INTEGER PRIMARY KEY AUTOINCREMENT, 
                transaction_id TEXT, 
                timestamp TEXT NOT NULL, 
                sender_id TEXT NOT NULL,
                sender_serial TEXT NOT NULL,
                receiver_id TEXT NOT NULL, 
                receiver_serial TEXT NOT NULL,
                alert_type TEXT CHECK (alert_type IN ('ward_alert', 'doctor_forward', 'central_hub')) NOT NULL, 
                delivered TEXT CHECK (delivered IN ('success', 'fail')) NOT NULL, 
                response TEXT CHECK (response IN ('accept', 'cancel', 'forward', 'not_answered')) NOT NULL
            )",
    
            "CREATE TABLE IF NOT EXISTS admin 
            (
                admin_id INTEGER PRIMARY KEY AUTOINCREMENT,
                username TEXT NOT NULL UNIQUE,
                password_hash TEXT NOT NULL,
                email TEXT UNIQUE,
                created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            )"
        ];
    
        foreach ($queries as $query) {
            $this->pdo->exec($query);
        }
    }

    private function createDefaultAdmin() {
        // Check if the admin table is empty
        $stmt = $this->pdo->query("SELECT COUNT(*) FROM admin");
        $adminCount = $stmt->fetchColumn();

        if ($adminCount == 0) {
            // If no admins are found, insert the default admin credentials
            $hashedPassword = password_hash('1234', PASSWORD_DEFAULT); // Hash the default password
            $stmt = $this->pdo->prepare("INSERT INTO admin (username, password_hash, email) VALUES (?, ?, ?)");
            $stmt->execute(['admin', $hashedPassword, 'admin@medilink.com']);
        }
    }

    public function getPDO() {
        return $this->pdo;
    }
}

// Initialize the database
$db = new Database();
?>

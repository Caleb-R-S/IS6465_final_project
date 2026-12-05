<?php

declare(strict_types=1);

namespace Biomat;

use PDO;
use RuntimeException;

final class Database
{
    private static ?PDO $connection = null;

    public static function connection(): PDO
    {
        if (self::$connection instanceof PDO) {
            return self::$connection;
        }

        $databasePath = getenv('BIOMAT_DB_PATH') ?: dirname(__DIR__) . '/data/biomat.sqlite';
        $directory = dirname($databasePath);

        if (!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory)) {
            throw new RuntimeException('The database directory could not be created.');
        }

        self::$connection = new PDO('sqlite:' . $databasePath, null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        self::$connection->exec('PRAGMA foreign_keys = ON');
        self::$connection->exec('PRAGMA busy_timeout = 5000');
        self::$connection->exec('PRAGMA journal_mode = WAL');

        self::initialize(self::$connection);

        return self::$connection;
    }

    private static function initialize(PDO $database): void
    {
        $database->exec(
            'CREATE TABLE IF NOT EXISTS users (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                username TEXT NOT NULL COLLATE NOCASE UNIQUE,
                email TEXT NOT NULL COLLATE NOCASE UNIQUE,
                password_hash TEXT NOT NULL,
                role TEXT NOT NULL CHECK (role IN ("donor", "personnel", "admin")),
                created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            )'
        );
        $database->exec(
            'CREATE TABLE IF NOT EXISTS donors (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER UNIQUE REFERENCES users(id) ON DELETE SET NULL,
                first_name TEXT NOT NULL,
                last_name TEXT NOT NULL,
                date_of_birth TEXT NOT NULL,
                ssn_hash TEXT,
                email TEXT NOT NULL,
                phone TEXT NOT NULL,
                address_line TEXT NOT NULL,
                city TEXT NOT NULL,
                state TEXT NOT NULL,
                postal_code TEXT NOT NULL,
                emergency_contact_name TEXT NOT NULL DEFAULT "",
                emergency_contact_phone TEXT NOT NULL DEFAULT "",
                emergency_contact_email TEXT NOT NULL DEFAULT "",
                blood_type TEXT NOT NULL DEFAULT "",
                weight_lbs REAL,
                height_inches REAL,
                created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            )'
        );
        $database->exec(
            'CREATE TABLE IF NOT EXISTS donation_centers (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT NOT NULL UNIQUE,
                address_line TEXT NOT NULL,
                city TEXT NOT NULL,
                state TEXT NOT NULL,
                postal_code TEXT NOT NULL,
                phone TEXT NOT NULL,
                active INTEGER NOT NULL DEFAULT 1 CHECK (active IN (0, 1))
            )'
        );
        $database->exec(
            'CREATE TABLE IF NOT EXISTS medical_personnel (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER UNIQUE REFERENCES users(id) ON DELETE SET NULL,
                first_name TEXT NOT NULL,
                last_name TEXT NOT NULL,
                title TEXT NOT NULL,
                personnel_type TEXT NOT NULL CHECK (personnel_type IN ("doctor", "nurse", "staff"))
            )'
        );
        $database->exec(
            'CREATE TABLE IF NOT EXISTS donations (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                donor_id INTEGER NOT NULL REFERENCES donors(id) ON DELETE CASCADE,
                center_id INTEGER NOT NULL REFERENCES donation_centers(id) ON DELETE RESTRICT,
                doctor_id INTEGER REFERENCES medical_personnel(id) ON DELETE SET NULL,
                nurse_id INTEGER REFERENCES medical_personnel(id) ON DELETE SET NULL,
                blood_type TEXT NOT NULL,
                amount_ml REAL NOT NULL CHECK (amount_ml > 0),
                donated_at TEXT NOT NULL
            )'
        );
        $database->exec(
            'CREATE TABLE IF NOT EXISTS appointments (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                donor_id INTEGER NOT NULL REFERENCES donors(id) ON DELETE CASCADE,
                center_id INTEGER NOT NULL REFERENCES donation_centers(id) ON DELETE RESTRICT,
                donation_id INTEGER REFERENCES donations(id) ON DELETE SET NULL,
                starts_at TEXT NOT NULL,
                status TEXT NOT NULL DEFAULT "booked"
                    CHECK (status IN ("booked", "cancelled", "completed"))
            )'
        );
        $database->exec(
            'CREATE TABLE IF NOT EXISTS compensations (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                donation_id INTEGER NOT NULL UNIQUE REFERENCES donations(id) ON DELETE CASCADE,
                amount_cents INTEGER NOT NULL CHECK (amount_cents >= 0),
                paid_at TEXT NOT NULL
            )'
        );
        $userColumns = array_column(
            $database->query('PRAGMA table_info(users)')->fetchAll(),
            'name'
        );
        if (!in_array('username', $userColumns, true)) {
            $database->exec('ALTER TABLE users ADD COLUMN username TEXT');
            $database->exec('UPDATE users SET username = email WHERE username IS NULL OR username = ""');
        }
        $database->exec('CREATE UNIQUE INDEX IF NOT EXISTS users_username_idx ON users(username COLLATE NOCASE)');
        $database->exec('CREATE INDEX IF NOT EXISTS donors_user_idx ON donors(user_id)');
        $database->exec('CREATE INDEX IF NOT EXISTS appointments_donor_idx ON appointments(donor_id, starts_at)');
        $database->exec('CREATE INDEX IF NOT EXISTS donations_date_idx ON donations(donated_at)');
        $database->exec('CREATE INDEX IF NOT EXISTS donations_center_idx ON donations(center_id)');

        $insertCenter = $database->prepare(
            'INSERT OR IGNORE INTO donation_centers
                (name, address_line, city, state, postal_code, phone)
             VALUES (:name, :address, :city, :state, :postal_code, :phone)'
        );

        foreach ([
            ['Biomat USA - Salt Lake City', '100 South Main Street', 'Salt Lake City', 'UT', '84101', '(801) 555-0101'],
            ['Biomat USA - West Valley City', '2500 South Redwood Road', 'West Valley City', 'UT', '84119', '(801) 555-0102'],
            ['Biomat USA - Ogden', '1750 Washington Boulevard', 'Ogden', 'UT', '84404', '(801) 555-0103'],
            ['Biomat USA - Provo', '420 North University Avenue', 'Provo', 'UT', '84601', '(801) 555-0104'],
            ['Biomat USA - Sandy', '9100 South State Street', 'Sandy', 'UT', '84070', '(801) 555-0105'],
            ['Biomat USA - Layton', '1240 North Main Street', 'Layton', 'UT', '84041', '(801) 555-0106'],
            ['Biomat USA - Orem', '680 South State Street', 'Orem', 'UT', '84058', '(801) 555-0107'],
            ['Biomat USA - Draper', '11950 South 700 East', 'Draper', 'UT', '84020', '(801) 555-0108'],
        ] as $center) {
            $insertCenter->execute([
                'name' => $center[0],
                'address' => $center[1],
                'city' => $center[2],
                'state' => $center[3],
                'postal_code' => $center[4],
                'phone' => $center[5],
            ]);
        }

        if ((int) $database->query('SELECT COUNT(*) FROM users')->fetchColumn() === 0) {
            $insertUser = $database->prepare(
                'INSERT INTO users (username, email, password_hash, role)
                 VALUES (:username, :email, :password_hash, :role)'
            );
            foreach ([
                ['bsmith', 'bsmith@test.utah.edu', 'mysecret', 'admin'],
                ['pjones', 'pjones@test.utah.edu', 'acrobat', 'donor'],
                ['jbeth', 'jbeth@test.utah.edu', 'staffpass1', 'personnel'],
                ['gsnow', 'gsnow@test.utah.edu', 'staffpass2', 'personnel'],
            ] as [$username, $email, $password, $role]) {
                $insertUser->execute([
                    'username' => $username,
                    'email' => $email,
                    'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                    'role' => $role,
                ]);
            }
        }

        self::seedSampleData($database);
    }

    private static function seedSampleData(PDO $database): void
    {
        if ((int) $database->query('SELECT COUNT(*) FROM donors')->fetchColumn() >= 5) {
            return;
        }

        $database->beginTransaction();
        try {
            $insertUser = $database->prepare(
                'INSERT OR IGNORE INTO users (username, email, password_hash, role)
                 VALUES (:username, :email, :password_hash, :role)'
            );
            $findUser = $database->prepare('SELECT id FROM users WHERE username = :username COLLATE NOCASE');

            $staffUsers = [
                ['gsnow', 'gsnow@test.utah.edu', 'staffpass2', 'George', 'Snow', 'Lead Physician', 'doctor'],
                ['jbeth', 'jbeth@test.utah.edu', 'staffpass1', 'Joan', 'Beth', 'Charge Nurse', 'nurse'],
                ['mchen', 'mchen@biomat.example', 'staffpass3', 'Marcus', 'Chen', 'Attending Physician', 'doctor'],
                ['erivera', 'erivera@biomat.example', 'staffpass4', 'Elena', 'Rivera', 'Staff Physician', 'doctor'],
                ['dkim', 'dkim@biomat.example', 'staffpass5', 'David', 'Kim', 'Senior Phlebotomist RN', 'nurse'],
                ['sbrooks', 'sbrooks@biomat.example', 'staffpass6', 'Sarah', 'Brooks', 'Registered Nurse', 'nurse'],
                ['tpatel', 'tpatel@biomat.example', 'staffpass7', 'Tara', 'Patel', 'Medical Screener', 'nurse'],
                ['lwright', 'lwright@biomat.example', 'staffpass8', 'Liam', 'Wright', 'Center Coordinator', 'staff'],
                ['nross', 'nross@biomat.example', 'staffpass9', 'Nora', 'Ross', 'Donor Intake Specialist', 'staff'],
                ['kallen', 'kallen@biomat.example', 'staffpass10', 'Kevin', 'Allen', 'Compliance Officer', 'staff'],
            ];

            $findPersonnel = $database->prepare(
                'SELECT id FROM medical_personnel WHERE first_name = :first_name AND last_name = :last_name'
            );
            $insertPersonnel = $database->prepare(
                'INSERT INTO medical_personnel (user_id, first_name, last_name, title, personnel_type)
                 VALUES (:user_id, :first_name, :last_name, :title, :personnel_type)'
            );

            foreach ($staffUsers as [$uname, $email, $pass, $first, $last, $title, $ptype]) {
                $insertUser->execute([
                    'username' => $uname,
                    'email' => $email,
                    'password_hash' => password_hash($pass, PASSWORD_DEFAULT),
                    'role' => 'personnel',
                ]);
                $findUser->execute(['username' => $uname]);
                $uid = (int) $findUser->fetchColumn();

                $findPersonnel->execute(['first_name' => $first, 'last_name' => $last]);
                if ($findPersonnel->fetchColumn() === false) {
                    $insertPersonnel->execute([
                        'user_id' => $uid,
                        'first_name' => $first,
                        'last_name' => $last,
                        'title' => $title,
                        'personnel_type' => $ptype,
                    ]);
                }
            }

            $donorSeeds = [
                ['pjones', 'Patrick', 'Jones', '1991-04-12', 'pjones@test.utah.edu', '(801) 555-1001', '142 Oak Ave', 'Salt Lake City', 'UT', '84101', 'Mary Jones', '(801) 555-2001', 'mjones@example.test', 'AB+', 178.0, 70.0],
                ['amiller', 'Ava', 'Miller', '1994-07-19', 'amiller@example.test', '(801) 555-1002', '88 Maple St', 'Ogden', 'UT', '84404', 'Ben Miller', '(801) 555-2002', 'bmiller@example.test', 'O+', 142.5, 65.0],
                ['cgarcia', 'Carlos', 'Garcia', '1988-11-03', 'cgarcia@example.test', '(801) 555-1003', '310 Elm Dr', 'Provo', 'UT', '84601', 'Lucia Garcia', '(801) 555-2003', 'lgarcia@example.test', 'A+', 185.0, 71.0],
                ['hlee', 'Hannah', 'Lee', '1997-02-25', 'hlee@example.test', '(801) 555-1004', '512 Cedar Ln', 'Sandy', 'UT', '84070', 'Daniel Lee', '(801) 555-2004', 'dlee@example.test', 'B+', 136.0, 64.0],
                ['nwalker', 'Noah', 'Walker', '1985-09-14', 'nwalker@example.test', '(801) 555-1005', '74 Pine Ct', 'West Valley City', 'UT', '84119', 'Grace Walker', '(801) 555-2005', 'gwalker@example.test', 'O-', 194.0, 73.0],
                ['syoung', 'Sophia', 'Young', '1999-06-08', 'syoung@example.test', '(801) 555-1006', '209 Birch Way', 'Orem', 'UT', '84058', 'Mark Young', '(801) 555-2006', 'myoung@example.test', 'A-', 129.0, 63.0],
                ['ehall', 'Ethan', 'Hall', '1990-12-30', 'ehall@example.test', '(801) 555-1007', '615 Spruce Rd', 'Layton', 'UT', '84041', 'Claire Hall', '(801) 555-2007', 'chall@example.test', 'B-', 172.0, 69.0],
                ['mking', 'Maya', 'King', '1993-03-17', 'mking@example.test', '(801) 555-1008', '93 Aspen Pl', 'Draper', 'UT', '84020', 'Owen King', '(801) 555-2008', 'oking@example.test', 'AB-', 148.0, 66.0],
                ['lscott', 'Logan', 'Scott', '1987-08-22', 'lscott@example.test', '(801) 555-1009', '401 Willow St', 'Salt Lake City', 'UT', '84102', 'Ella Scott', '(801) 555-2009', 'escott@example.test', 'O+', 188.0, 72.0],
                ['zadams', 'Zoe', 'Adams', '1996-05-11', 'zadams@example.test', '(801) 555-1010', '774 Poplar Ave', 'Provo', 'UT', '84604', 'Ryan Adams', '(801) 555-2010', 'radams@example.test', 'A+', 134.0, 64.5],
                ['mbaker', 'Mason', 'Baker', '1984-01-29', 'mbaker@example.test', '(801) 555-1011', '128 Valley Rd', 'Ogden', 'UT', '84401', 'Nina Baker', '(801) 555-2011', 'nbaker@example.test', 'O+', 202.0, 74.0],
                ['cnelson', 'Chloe', 'Nelson', '2000-10-05', 'cnelson@example.test', '(801) 555-1012', '852 Canyon Dr', 'Sandy', 'UT', '84092', 'Paul Nelson', '(801) 555-2012', 'pnelson@example.test', 'B+', 140.0, 65.5],
                ['jcarter', 'Jacob', 'Carter', '1992-07-07', 'jcarter@example.test', '(801) 555-1013', '339 Summit Blvd', 'Draper', 'UT', '84020', 'Amy Carter', '(801) 555-2013', 'acarter@example.test', 'A+', 175.0, 70.5],
                ['imitchell', 'Isla', 'Mitchell', '1995-11-18', 'imitchell@example.test', '(801) 555-1014', '603 Meadow Ln', 'Orem', 'UT', '84057', 'Sam Mitchell', '(801) 555-2014', 'smitchell@example.test', 'O-', 138.0, 63.5],
                ['wperez', 'William', 'Perez', '1989-04-02', 'wperez@example.test', '(801) 555-1015', '191 Highland Ave', 'West Valley City', 'UT', '84120', 'Rosa Perez', '(801) 555-2015', 'rperez@example.test', 'AB+', 183.0, 71.0],
                ['lroberts', 'Lily', 'Roberts', '1998-09-27', 'lroberts@example.test', '(801) 555-1016', '445 Foothill Dr', 'Salt Lake City', 'UT', '84108', 'Tom Roberts', '(801) 555-2016', 'troberts@example.test', 'A-', 131.0, 62.5],
                ['bturner', 'Benjamin', 'Turner', '1986-06-15', 'bturner@example.test', '(801) 555-1017', '722 Creek Rd', 'Layton', 'UT', '84040', 'Kate Turner', '(801) 555-2017', 'kturner@example.test', 'O+', 191.0, 72.5],
                ['gphillips', 'Grace', 'Phillips', '1993-12-09', 'gphillips@example.test', '(801) 555-1018', '508 Bench St', 'Provo', 'UT', '84606', 'Leo Phillips', '(801) 555-2018', 'lphillips@example.test', 'B+', 146.0, 66.0],
                ['acampbell', 'Alexander', 'Campbell', '1991-02-14', 'acampbell@example.test', '(801) 555-1019', '961 Ridge Way', 'Ogden', 'UT', '84403', 'Mia Campbell', '(801) 555-2019', 'mcampbell@example.test', 'O+', 180.0, 70.0],
                ['nparker', 'Nora', 'Parker', '1996-08-03', 'nparker@example.test', '(801) 555-1020', '217 Lakeview Ct', 'Sandy', 'UT', '84094', 'Jack Parker', '(801) 555-2020', 'jparker@example.test', 'A+', 137.0, 64.0],
                [null, 'Owen', 'Evans', '1983-05-21', 'oevans@example.test', '(801) 555-1021', '304 Sunset Ave', 'Draper', 'UT', '84020', 'Beth Evans', '(801) 555-2021', 'bevans@example.test', 'B-', 196.0, 73.0],
                [null, 'Ruby', 'Edwards', '1997-10-12', 'redwards@example.test', '(801) 555-1022', '819 Orchard Rd', 'Orem', 'UT', '84058', 'Carl Edwards', '(801) 555-2022', 'cedwards@example.test', 'AB+', 144.0, 65.0],
            ];

            $findDonor = $database->prepare('SELECT id FROM donors WHERE email = :email COLLATE NOCASE');
            $insertDonor = $database->prepare(
                'INSERT INTO donors
                    (user_id, first_name, last_name, date_of_birth, ssn_hash, email, phone,
                     address_line, city, state, postal_code, emergency_contact_name,
                     emergency_contact_phone, emergency_contact_email, blood_type, weight_lbs, height_inches)
                 VALUES
                    (:user_id, :first_name, :last_name, :date_of_birth, :ssn_hash, :email, :phone,
                     :address_line, :city, :state, :postal_code, :emergency_contact_name,
                     :emergency_contact_phone, :emergency_contact_email, :blood_type, :weight_lbs, :height_inches)'
            );

            $donorRecords = [];
            foreach ($donorSeeds as $idx => $d) {
                [$uname, $first, $last, $dob, $email, $phone, $addr, $city, $state, $zip, $ecName, $ecPhone, $ecEmail, $blood, $weight, $height] = $d;
                $uid = null;
                if ($uname !== null) {
                    $insertUser->execute([
                        'username' => $uname,
                        'email' => $email,
                        'password_hash' => password_hash($uname === 'pjones' ? 'acrobat' : 'donorpass123', PASSWORD_DEFAULT),
                        'role' => 'donor',
                    ]);
                    $findUser->execute(['username' => $uname]);
                    $uid = (int) $findUser->fetchColumn();
                }

                $findDonor->execute(['email' => $email]);
                $existingDonorId = $findDonor->fetchColumn();
                if ($existingDonorId === false) {
                    $insertDonor->execute([
                        'user_id' => $uid,
                        'first_name' => $first,
                        'last_name' => $last,
                        'date_of_birth' => $dob,
                        'ssn_hash' => hash('sha256', 'seed-ssn-' . $email),
                        'email' => $email,
                        'phone' => $phone,
                        'address_line' => $addr,
                        'city' => $city,
                        'state' => $state,
                        'postal_code' => $zip,
                        'emergency_contact_name' => $ecName,
                        'emergency_contact_phone' => $ecPhone,
                        'emergency_contact_email' => $ecEmail,
                        'blood_type' => $blood,
                        'weight_lbs' => $weight,
                        'height_inches' => $height,
                    ]);
                    $donorId = (int) $database->lastInsertId();
                } else {
                    $donorId = (int) $existingDonorId;
                }
                $donorRecords[] = ['id' => $donorId, 'blood_type' => $blood];
            }

            $centerIds = array_map('intval', $database->query('SELECT id FROM donation_centers ORDER BY id')->fetchAll(PDO::FETCH_COLUMN));
            $doctorIds = array_map('intval', $database->query('SELECT id FROM medical_personnel WHERE personnel_type = "doctor" ORDER BY id')->fetchAll(PDO::FETCH_COLUMN));
            $nurseIds = array_map('intval', $database->query('SELECT id FROM medical_personnel WHERE personnel_type = "nurse" ORDER BY id')->fetchAll(PDO::FETCH_COLUMN));

            $insertDonation = $database->prepare(
                'INSERT INTO donations (donor_id, center_id, doctor_id, nurse_id, blood_type, amount_ml, donated_at)
                 VALUES (:donor_id, :center_id, :doctor_id, :nurse_id, :blood_type, :amount_ml, :donated_at)'
            );
            $insertAppointment = $database->prepare(
                'INSERT INTO appointments (donor_id, center_id, donation_id, starts_at, status)
                 VALUES (:donor_id, :center_id, :donation_id, :starts_at, :status)'
            );
            $insertCompensation = $database->prepare(
                'INSERT INTO compensations (donation_id, amount_cents, paid_at)
                 VALUES (:donation_id, :amount_cents, :paid_at)'
            );

            // Spread 36 completed visits across this week, last week, this month, and earlier months
            $dayOffsets = [
                0, -1, -1, -2, -3, -4, -5, -6,
                -7, -8, -9, -10, -11, -12, -13,
                -15, -18, -20, -22, -25, -28,
                -35, -42, -50, -60, -75, -90,
                -105, -120, -140, -165, -190, -210, -240, -270, -300,
            ];
            $volumes = [690.0, 750.0, 800.0, 825.0, 880.0];
            $payouts = [4500, 5000, 5500, 6000, 7000];

            foreach ($dayOffsets as $i => $offset) {
                $donor = $donorRecords[$i % count($donorRecords)];
                $centerId = $centerIds[$i % count($centerIds)];
                $doctorId = $doctorIds[$i % count($doctorIds)];
                $nurseId = $nurseIds[$i % count($nurseIds)];
                $hour = 9 + ($i % 8);
                $timestamp = gmdate('Y-m-d', strtotime($offset . ' days')) . sprintf(' %02d:30:00', $hour);
                $amountMl = $volumes[$i % count($volumes)];

                $insertDonation->execute([
                    'donor_id' => $donor['id'],
                    'center_id' => $centerId,
                    'doctor_id' => $doctorId,
                    'nurse_id' => $nurseId,
                    'blood_type' => $donor['blood_type'],
                    'amount_ml' => $amountMl,
                    'donated_at' => $timestamp,
                ]);
                $donationId = (int) $database->lastInsertId();

                $insertAppointment->execute([
                    'donor_id' => $donor['id'],
                    'center_id' => $centerId,
                    'donation_id' => $donationId,
                    'starts_at' => $timestamp,
                    'status' => 'completed',
                ]);

                // Leave 2 recent donations pending compensation so "donations_without_compensation" has options in staff.php
                if ($i >= 2) {
                    $insertCompensation->execute([
                        'donation_id' => $donationId,
                        'amount_cents' => $payouts[$i % count($payouts)],
                        'paid_at' => $timestamp,
                    ]);
                }
            }

            // Add upcoming booked and cancelled appointments
            for ($j = 0; $j < 12; $j++) {
                $donor = $donorRecords[$j % count($donorRecords)];
                $centerId = $centerIds[$j % count($centerIds)];
                $futureDays = 2 + ($j * 2);
                $status = ($j % 4 === 3) ? 'cancelled' : 'booked';
                $startsAt = gmdate('Y-m-d', strtotime('+' . $futureDays . ' days')) . sprintf(' %02d:00:00', 10 + ($j % 6));

                $insertAppointment->execute([
                    'donor_id' => $donor['id'],
                    'center_id' => $centerId,
                    'donation_id' => null,
                    'starts_at' => $startsAt,
                    'status' => $status,
                ]);
            }

            $database->commit();
        } catch (\Throwable $exception) {
            if ($database->inTransaction()) {
                $database->rollBack();
            }
            throw $exception;
        }
    }
}

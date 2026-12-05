<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/runtime.php';
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/pdf.php';

requireLogin(['personnel', 'admin']);
$database = db();

function parseReportDate(string $value): ?string
{
    $trimmed = trim($value);
    if ($trimmed === '') {
        return null;
    }

    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $trimmed);
    $errors = DateTimeImmutable::getLastErrors();
    if (
        $date === false
        || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))
        || $date->format('Y-m-d') !== $trimmed
    ) {
        return null;
    }

    return $trimmed;
}

function csvSafeCell($value): string
{
    $stringValue = (string) $value;
    if ($stringValue !== '' && in_array($stringValue[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
        return "'" . $stringValue;
    }

    return $stringValue;
}

function streamCsv(string $filename, array $headers, array $rows): void
{
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('X-Content-Type-Options: nosniff');

    $output = fopen('php://output', 'wb');
    if ($output === false) {
        throw new RuntimeException('Could not open CSV output stream.');
    }

    fputcsv($output, $headers);
    foreach ($rows as $row) {
        fputcsv($output, array_map('csvSafeCell', $row));
    }
    fclose($output);
    exit;
}

function reportQueryString(array $overrides = []): string
{
    $params = array_merge([
        'start_date' => $_GET['start_date'] ?? '',
        'end_date' => $_GET['end_date'] ?? '',
        'donor_id' => $_GET['donor_id'] ?? '',
    ], $overrides);

    $filtered = [];
    foreach ($params as $key => $value) {
        $str = trim((string) $value);
        if ($str !== '') {
            $filtered[$key] = $str;
        }
    }

    $query = http_build_query($filtered);
    return $query === '' ? 'reports.php' : 'reports.php?' . $query;
}

$filterErrors = [];
$rawStartDate = (string) ($_GET['start_date'] ?? '');
$rawEndDate = (string) ($_GET['end_date'] ?? '');
$startDate = parseReportDate($rawStartDate);
$endDate = parseReportDate($rawEndDate);

if (trim($rawStartDate) !== '' && $startDate === null) {
    $filterErrors[] = 'Start date must be a valid YYYY-MM-DD date.';
}
if (trim($rawEndDate) !== '' && $endDate === null) {
    $filterErrors[] = 'End date must be a valid YYYY-MM-DD date.';
}
if ($startDate !== null && $endDate !== null && $startDate > $endDate) {
    [$startDate, $endDate] = [$endDate, $startDate];
}

$rawDonorId = trim((string) ($_GET['donor_id'] ?? ''));
$selectedDonorId = null;
if ($rawDonorId !== '') {
    $parsedDonorId = filter_var($rawDonorId, FILTER_VALIDATE_INT);
    if ($parsedDonorId === false || $parsedDonorId < 1) {
        $filterErrors[] = 'Choose a valid donor filter.';
    } else {
        $selectedDonorId = (int) $parsedDonorId;
    }
}

// Build shared WHERE clauses for donations (used for visits, blood types, and metrics)
$donationConditions = [];
$donationParams = [];
if ($startDate !== null) {
    $donationConditions[] = 'date(donations.donated_at) >= :start_date';
    $donationParams['start_date'] = $startDate;
}
if ($endDate !== null) {
    $donationConditions[] = 'date(donations.donated_at) <= :end_date';
    $donationParams['end_date'] = $endDate;
}
if ($selectedDonorId !== null) {
    $donationConditions[] = 'donations.donor_id = :donor_id';
    $donationParams['donor_id'] = $selectedDonorId;
}
$donationWhereSql = $donationConditions === [] ? '' : 'WHERE ' . implode(' AND ', $donationConditions);

// Join-scoped date conditions for LEFT JOINs (so centers/donors with 0 matching donations still appear)
$joinDateConditions = [];
$joinDateParams = [];
if ($startDate !== null) {
    $joinDateConditions[] = 'date(donations.donated_at) >= :start_date';
    $joinDateParams['start_date'] = $startDate;
}
if ($endDate !== null) {
    $joinDateConditions[] = 'date(donations.donated_at) <= :end_date';
    $joinDateParams['end_date'] = $endDate;
}
$joinDateSql = $joinDateConditions === [] ? '' : ' AND ' . implode(' AND ', $joinDateConditions);

// Handle exports (CSV & PDF)
$export = (string) ($_GET['export'] ?? '');
$rangeLabel = ($startDate ?? 'Start') . ' to ' . ($endDate ?? 'Present');
if ($startDate === null && $endDate === null) {
    $rangeLabel = 'All time';
}

if ($export === 'csv_visits') {
    $stmt = $database->prepare(
        'SELECT donations.id,
                donations.donated_at,
                donors.first_name || " " || donors.last_name AS donor_name,
                donors.email AS donor_email,
                donation_centers.name AS center_name,
                COALESCE(doctor.first_name || " " || doctor.last_name, "Unassigned") AS doctor_name,
                COALESCE(nurse.first_name || " " || nurse.last_name, "Unassigned") AS nurse_name,
                donations.blood_type,
                donations.amount_ml,
                COALESCE(compensations.amount_cents, 0) AS amount_cents,
                COALESCE(compensations.paid_at, "") AS paid_at
         FROM donations
         JOIN donors ON donors.id = donations.donor_id
         JOIN donation_centers ON donation_centers.id = donations.center_id
         LEFT JOIN medical_personnel AS doctor ON doctor.id = donations.doctor_id
         LEFT JOIN medical_personnel AS nurse ON nurse.id = donations.nurse_id
         LEFT JOIN compensations ON compensations.donation_id = donations.id
         ' . $donationWhereSql . '
         ORDER BY donations.donated_at DESC, donations.id DESC'
    );
    $stmt->execute($donationParams);
    $rows = [];
    foreach ($stmt->fetchAll() as $row) {
        $rows[] = [
            $row['id'],
            $row['donated_at'],
            $row['donor_name'],
            $row['donor_email'],
            $row['center_name'],
            $row['doctor_name'],
            $row['nurse_name'],
            $row['blood_type'],
            number_format((float) $row['amount_ml'], 1, '.', ''),
            number_format(((int) $row['amount_cents']) / 100, 2, '.', ''),
            $row['paid_at'],
        ];
    }
    streamCsv(
        'biomat-visits-report.csv',
        ['Donation ID', 'Date (UTC)', 'Donor', 'Email', 'Center', 'Attending Doctor', 'Attending Nurse', 'Blood Type', 'Amount (mL)', 'Compensation ($)', 'Paid At (UTC)'],
        $rows
    );
}

if ($export === 'csv_donors') {
    $donorWhere = $selectedDonorId !== null ? 'WHERE donors.id = :donor_id' : '';
    $params = $joinDateParams;
    if ($selectedDonorId !== null) {
        $params['donor_id'] = $selectedDonorId;
    }
    $stmt = $database->prepare(
        'SELECT donors.id,
                donors.first_name || " " || donors.last_name AS donor_name,
                donors.email,
                donors.phone,
                donors.blood_type,
                donors.emergency_contact_name,
                donors.emergency_contact_phone,
                COUNT(donations.id) AS donation_count,
                COALESCE(SUM(donations.amount_ml), 0) AS total_ml,
                COALESCE(SUM(compensations.amount_cents), 0) AS compensated_cents
         FROM donors
         LEFT JOIN donations ON donations.donor_id = donors.id' . $joinDateSql . '
         LEFT JOIN compensations ON compensations.donation_id = donations.id
         ' . $donorWhere . '
         GROUP BY donors.id
         ORDER BY donors.last_name, donors.first_name'
    );
    $stmt->execute($params);
    $rows = [];
    foreach ($stmt->fetchAll() as $row) {
        $rows[] = [
            $row['id'],
            $row['donor_name'],
            $row['email'],
            $row['phone'],
            $row['blood_type'],
            $row['emergency_contact_name'],
            $row['emergency_contact_phone'],
            $row['donation_count'],
            number_format((float) $row['total_ml'], 1, '.', ''),
            number_format(((int) $row['compensated_cents']) / 100, 2, '.', ''),
        ];
    }
    streamCsv(
        'biomat-donors-report.csv',
        ['Donor ID', 'Name', 'Email', 'Phone', 'Blood Type', 'Emergency Contact', 'Emergency Phone', 'Donations', 'Total Volume (mL)', 'Compensation ($)'],
        $rows
    );
}

if ($export === 'csv_centers') {
    $centerJoin = $joinDateSql;
    $params = $joinDateParams;
    if ($selectedDonorId !== null) {
        $centerJoin .= ' AND donations.donor_id = :donor_id';
        $params['donor_id'] = $selectedDonorId;
    }
    $stmt = $database->prepare(
        'SELECT donation_centers.name,
                donation_centers.city,
                donation_centers.state,
                COUNT(donations.id) AS donation_count,
                COALESCE(SUM(donations.amount_ml), 0) AS volume_ml
         FROM donation_centers
         LEFT JOIN donations ON donations.center_id = donation_centers.id' . $centerJoin . '
         GROUP BY donation_centers.id
         ORDER BY donation_count DESC, donation_centers.name'
    );
    $stmt->execute($params);
    $rows = [];
    foreach ($stmt->fetchAll() as $row) {
        $rows[] = [
            $row['name'],
            $row['city'],
            $row['state'],
            $row['donation_count'],
            number_format((float) $row['volume_ml'], 1, '.', ''),
        ];
    }
    streamCsv(
        'biomat-centers-report.csv',
        ['Center', 'City', 'State', 'Donations', 'Total Volume (mL)'],
        $rows
    );
}

if ($export === 'csv_blood_types') {
    $stmt = $database->prepare(
        'SELECT blood_type, COUNT(*) AS donations, COALESCE(SUM(amount_ml), 0) AS volume_ml
         FROM donations
         ' . $donationWhereSql . '
         GROUP BY blood_type
         ORDER BY blood_type'
    );
    $stmt->execute($donationParams);
    $rows = [];
    foreach ($stmt->fetchAll() as $row) {
        $rows[] = [
            $row['blood_type'],
            $row['donations'],
            number_format((float) $row['volume_ml'], 1, '.', ''),
        ];
    }
    streamCsv(
        'biomat-blood-types-report.csv',
        ['Blood Type', 'Donations', 'Total Volume (mL)'],
        $rows
    );
}

if ($export === 'pdf_donor') {
    if ($selectedDonorId === null) {
        $filterErrors[] = 'Select a specific donor before generating a Donor PDF report.';
    } else {
        $donorStmt = $database->prepare('SELECT * FROM donors WHERE id = :id');
        $donorStmt->execute(['id' => $selectedDonorId]);
        $donor = $donorStmt->fetch();

        if ($donor === false) {
            $filterErrors[] = 'The selected donor record could not be found.';
        } else {
            $visitStmt = $database->prepare(
                'SELECT donations.id,
                        donations.donated_at,
                        donation_centers.name AS center_name,
                        COALESCE(doctor.first_name || " " || doctor.last_name, "Unassigned") AS doctor_name,
                        COALESCE(nurse.first_name || " " || nurse.last_name, "Unassigned") AS nurse_name,
                        donations.blood_type,
                        donations.amount_ml,
                        COALESCE(compensations.amount_cents, 0) AS amount_cents
                 FROM donations
                 JOIN donation_centers ON donation_centers.id = donations.center_id
                 LEFT JOIN medical_personnel AS doctor ON doctor.id = donations.doctor_id
                 LEFT JOIN medical_personnel AS nurse ON nurse.id = donations.nurse_id
                 LEFT JOIN compensations ON compensations.donation_id = donations.id
                 ' . $donationWhereSql . '
                 ORDER BY donations.donated_at DESC, donations.id DESC'
            );
            $visitStmt->execute($donationParams);
            $visits = $visitStmt->fetchAll();

            $totalVolume = 0.0;
            $totalCents = 0;
            foreach ($visits as $visit) {
                $totalVolume += (float) $visit['amount_ml'];
                $totalCents += (int) $visit['amount_cents'];
            }

            $pdf = new SimplePdfDocument();
            $pdf->addHeading('Biomat USA - Donor Activity Report');
            $pdf->addLine('Generated (UTC): ' . gmdate('Y-m-d H:i') . '   |   Date Range: ' . $rangeLabel, 9.0);

            $pdf->addSubheading('Donor Profile');
            $pdf->addKeyValue('Donor ID', '#' . (int) $donor['id']);
            $pdf->addKeyValue('Name', $donor['first_name'] . ' ' . $donor['last_name']);
            $pdf->addKeyValue('Date of Birth', (string) $donor['date_of_birth']);
            $pdf->addKeyValue('Blood Type', (string) $donor['blood_type']);
            $pdf->addKeyValue('Email', (string) $donor['email']);
            $pdf->addKeyValue('Phone', (string) $donor['phone']);
            $pdf->addKeyValue('Address', $donor['address_line'] . ', ' . $donor['city'] . ', ' . $donor['state'] . ' ' . $donor['postal_code']);
            $pdf->addKeyValue(
                'Emergency Contact',
                trim($donor['emergency_contact_name'] . ' ' . $donor['emergency_contact_phone'] . ' ' . $donor['emergency_contact_email']) ?: 'Not recorded'
            );

            $pdf->addSubheading('Period Summary (' . $rangeLabel . ')');
            $pdf->addKeyValue('Total Donations', (string) count($visits));
            $pdf->addKeyValue('Total Volume', number_format($totalVolume, 1) . ' mL');
            $pdf->addKeyValue('Total Compensation', '$' . number_format($totalCents / 100, 2));

            $pdf->addSubheading('Visits and Attending Personnel');
            if ($visits === []) {
                $pdf->addLine('No donations recorded for this donor in the selected date range.');
            } else {
                $pdf->addTableRow([
                    ['text' => 'Date (UTC)', 'width' => 86.0],
                    ['text' => 'Center', 'width' => 118.0],
                    ['text' => 'Doctor', 'width' => 92.0],
                    ['text' => 'Nurse', 'width' => 92.0],
                    ['text' => 'mL', 'width' => 58.0],
                    ['text' => 'Paid', 'width' => 60.0],
                ], true);
                foreach ($visits as $visit) {
                    $pdf->addTableRow([
                        ['text' => substr((string) $visit['donated_at'], 0, 16), 'width' => 86.0],
                        ['text' => (string) $visit['center_name'], 'width' => 118.0],
                        ['text' => (string) $visit['doctor_name'], 'width' => 92.0],
                        ['text' => (string) $visit['nurse_name'], 'width' => 92.0],
                        ['text' => number_format((float) $visit['amount_ml'], 0) . ' mL', 'width' => 58.0],
                        ['text' => '$' . number_format(((int) $visit['amount_cents']) / 100, 2), 'width' => 60.0],
                    ]);
                }
            }

            $binary = $pdf->render();
            header('Content-Type: application/pdf');
            header('Content-Disposition: inline; filename="biomat-donor-' . (int) $donor['id'] . '-report.pdf"');
            header('Content-Length: ' . strlen($binary));
            header('X-Content-Type-Options: nosniff');
            echo $binary;
            exit;
        }
    }
}

// Fetch data for HTML page
$allDonors = $database->query(
    'SELECT id, first_name, last_name, email FROM donors ORDER BY last_name, first_name'
)->fetchAll();

$donorCount = (int) $database->query('SELECT COUNT(*) FROM donors')->fetchColumn();

$summaryStatement = $database->prepare(
    'SELECT COUNT(donations.id) AS donation_count,
            COALESCE(SUM(donations.amount_ml), 0) AS volume_ml,
            COALESCE(SUM(compensations.amount_cents), 0) AS compensation_cents
     FROM donations
     LEFT JOIN compensations ON compensations.donation_id = donations.id
     ' . $donationWhereSql
);
$summaryStatement->execute($donationParams);
$summaryMetrics = $summaryStatement->fetch();

$bloodTypeStatement = $database->prepare(
    'SELECT blood_type, COUNT(*) AS donations, COALESCE(SUM(amount_ml), 0) AS volume_ml
     FROM donations
     ' . $donationWhereSql . '
     GROUP BY blood_type
     ORDER BY blood_type'
);
$bloodTypeStatement->execute($donationParams);
$bloodTypeReport = $bloodTypeStatement->fetchAll();

$centerJoin = $joinDateSql;
$centerParams = $joinDateParams;
if ($selectedDonorId !== null) {
    $centerJoin .= ' AND donations.donor_id = :donor_id';
    $centerParams['donor_id'] = $selectedDonorId;
}
$centerStatement = $database->prepare(
    'SELECT donation_centers.name, donation_centers.city, COUNT(donations.id) AS donation_count,
            COALESCE(SUM(donations.amount_ml), 0) AS volume_ml
     FROM donation_centers
     LEFT JOIN donations ON donations.center_id = donation_centers.id' . $centerJoin . '
     GROUP BY donation_centers.id
     ORDER BY donation_count DESC, donation_centers.name'
);
$centerStatement->execute($centerParams);
$centerReport = $centerStatement->fetchAll();

$donorWhere = $selectedDonorId !== null ? 'WHERE donors.id = :donor_id' : '';
$donorReportParams = $joinDateParams;
if ($selectedDonorId !== null) {
    $donorReportParams['donor_id'] = $selectedDonorId;
}
$donorStatement = $database->prepare(
    'SELECT donors.id, donors.first_name, donors.last_name, donors.email,
            COUNT(donations.id) AS donation_count,
            COALESCE(SUM(compensations.amount_cents), 0) AS compensated_cents
     FROM donors
     LEFT JOIN donations ON donations.donor_id = donors.id' . $joinDateSql . '
     LEFT JOIN compensations ON compensations.donation_id = donations.id
     ' . $donorWhere . '
     GROUP BY donors.id
     ORDER BY donors.last_name, donors.first_name
     LIMIT 100'
);
$donorStatement->execute($donorReportParams);
$donorReport = $donorStatement->fetchAll();

$visitStatement = $database->prepare(
    'SELECT donations.id,
            donations.donated_at,
            donations.blood_type,
            donations.amount_ml,
            donors.id AS donor_id,
            donors.first_name || " " || donors.last_name AS donor_name,
            donors.email AS donor_email,
            donation_centers.name AS center_name,
            COALESCE(doctor.first_name || " " || doctor.last_name, "—") AS doctor_name,
            COALESCE(nurse.first_name || " " || nurse.last_name, "—") AS nurse_name,
            COALESCE(compensations.amount_cents, 0) AS amount_cents
     FROM donations
     JOIN donors ON donors.id = donations.donor_id
     JOIN donation_centers ON donation_centers.id = donations.center_id
     LEFT JOIN medical_personnel AS doctor ON doctor.id = donations.doctor_id
     LEFT JOIN medical_personnel AS nurse ON nurse.id = donations.nurse_id
     LEFT JOIN compensations ON compensations.donation_id = donations.id
     ' . $donationWhereSql . '
     ORDER BY donations.donated_at DESC, donations.id DESC
     LIMIT 100'
);
$visitStatement->execute($donationParams);
$visitReport = $visitStatement->fetchAll();

$today = gmdate('Y-m-d');
$thisWeekStart = gmdate('Y-m-d', strtotime('-6 days'));
$lastWeekStart = gmdate('Y-m-d', strtotime('-13 days'));
$lastWeekEnd = gmdate('Y-m-d', strtotime('-7 days'));
$thisMonthStart = gmdate('Y-m-01');
$thisYearStart = gmdate('Y-01-01');

renderHeader('Reports');
?>
<section class="page-heading">
    <p class="eyebrow">Operations overview</p>
    <h1>Donation &amp; visit reports</h1>
    <p>Filter by date range or donor, export CSV datasets, or generate a PDF report for a specific donor.</p>
</section>

<section class="panel report-filters" aria-label="Report filters and exports">
    <?php if ($filterErrors !== []): ?>
        <div class="notice notice-error" role="alert">
            <ul><?php foreach ($filterErrors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul>
        </div>
    <?php endif; ?>

    <form method="get" action="reports.php" class="filter-bar">
        <label>Start date
            <input type="date" name="start_date" value="<?= e($startDate ?? '') ?>">
        </label>
        <label>End date
            <input type="date" name="end_date" value="<?= e($endDate ?? '') ?>">
        </label>
        <label>Donor (optional / for PDF)
            <select name="donor_id">
                <option value="">All donors</option>
                <?php foreach ($allDonors as $donorOpt): ?>
                    <option value="<?= (int) $donorOpt['id'] ?>" <?= $selectedDonorId === (int) $donorOpt['id'] ? 'selected' : '' ?>>
                        <?= e($donorOpt['first_name'] . ' ' . $donorOpt['last_name'] . ' · ' . $donorOpt['email']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <div class="filter-actions">
            <button class="button button-small" type="submit">Apply filters</button>
            <a class="button button-outline button-small" href="reports.php">Reset</a>
        </div>
    </form>

    <div class="preset-row">
        <span class="preset-label">Quick ranges:</span>
        <a class="preset-link" href="<?= e(reportQueryString(['start_date' => $thisWeekStart, 'end_date' => $today])) ?>">This week</a>
        <a class="preset-link" href="<?= e(reportQueryString(['start_date' => $lastWeekStart, 'end_date' => $lastWeekEnd])) ?>">Last week</a>
        <a class="preset-link" href="<?= e(reportQueryString(['start_date' => $thisMonthStart, 'end_date' => $today])) ?>">This month</a>
        <a class="preset-link" href="<?= e(reportQueryString(['start_date' => $thisYearStart, 'end_date' => $today])) ?>">This year</a>
        <a class="preset-link" href="<?= e(reportQueryString(['start_date' => '', 'end_date' => ''])) ?>">All time</a>
    </div>

    <div class="export-row">
        <span class="preset-label">Exports (<?= e($rangeLabel) ?>):</span>
        <a class="button button-outline button-small" href="<?= e(reportQueryString(['export' => 'csv_visits'])) ?>">Visits CSV</a>
        <a class="button button-outline button-small" href="<?= e(reportQueryString(['export' => 'csv_donors'])) ?>">Donors CSV</a>
        <a class="button button-outline button-small" href="<?= e(reportQueryString(['export' => 'csv_centers'])) ?>">Centers CSV</a>
        <a class="button button-outline button-small" href="<?= e(reportQueryString(['export' => 'csv_blood_types'])) ?>">Blood types CSV</a>
        <?php if ($selectedDonorId !== null): ?>
            <a class="button button-small" href="<?= e(reportQueryString(['export' => 'pdf_donor'])) ?>" target="_blank" rel="noopener noreferrer">Donor PDF</a>
        <?php endif; ?>
    </div>
</section>

<section class="metric-grid" aria-label="Key metrics">
    <article class="metric-card"><span>Donor profiles</span><strong><?= $donorCount ?></strong><small>All demo donor records</small></article>
    <article class="metric-card"><span>Donations (<?= e($rangeLabel) ?>)</span><strong><?= (int) $summaryMetrics['donation_count'] ?></strong><small><?= number_format((float) $summaryMetrics['volume_ml']) ?> mL recorded</small></article>
    <article class="metric-card"><span>Compensation (<?= e($rangeLabel) ?>)</span><strong>$<?= number_format((int) $summaryMetrics['compensation_cents'] / 100, 2) ?></strong><small>Recorded disbursements</small></article>
</section>

<section class="report-grid">
    <article class="panel">
        <div class="section-heading"><div><p class="eyebrow"><?= e($rangeLabel) ?></p><h2>Donations by blood type</h2></div></div>
        <?php if ($bloodTypeReport === []): ?>
            <p class="muted-copy">No donation data has been recorded for this period.</p>
        <?php else: ?>
            <div class="table-wrap"><table>
                <thead><tr><th>Blood type</th><th>Donations</th><th>Volume</th></tr></thead>
                <tbody><?php foreach ($bloodTypeReport as $row): ?>
                    <tr><td><?= e($row['blood_type']) ?></td><td><?= (int) $row['donations'] ?></td><td><?= number_format((float) $row['volume_ml']) ?> mL</td></tr>
                <?php endforeach; ?></tbody>
            </table></div>
        <?php endif; ?>
    </article>
    <article class="panel">
        <div class="section-heading"><div><p class="eyebrow"><?= e($rangeLabel) ?></p><h2>Donation centers</h2></div></div>
        <div class="table-wrap"><table>
            <thead><tr><th>Center</th><th>Donations</th><th>Volume</th></tr></thead>
            <tbody><?php foreach ($centerReport as $row): ?>
                <tr><td><?= e($row['name']) ?><small class="table-subtitle"><?= e($row['city']) ?></small></td><td><?= (int) $row['donation_count'] ?></td><td><?= number_format((float) $row['volume_ml']) ?> mL</td></tr>
            <?php endforeach; ?></tbody>
        </table></div>
    </article>
</section>

<section class="panel report-panel">
    <div class="section-heading">
        <div><p class="eyebrow"><?= e($rangeLabel) ?></p><h2>Visit report (attending doctor &amp; nurse)</h2></div>
        <span class="record-count"><?= count($visitReport) ?> shown</span>
    </div>
    <div class="table-wrap"><table>
        <thead><tr><th>Date (UTC)</th><th>Donor</th><th>Center</th><th>Attending doctor</th><th>Attending nurse</th><th>Blood / Volume</th><th>Paid</th></tr></thead>
        <tbody>
        <?php if ($visitReport === []): ?><tr><td colspan="7">No visits recorded for the selected filters.</td></tr><?php endif; ?>
        <?php foreach ($visitReport as $row): ?>
            <tr>
                <td><?= e($row['donated_at']) ?></td>
                <td><?= e($row['donor_name']) ?><small class="table-subtitle"><?= e($row['donor_email']) ?></small></td>
                <td><?= e($row['center_name']) ?></td>
                <td><?= e($row['doctor_name']) ?></td>
                <td><?= e($row['nurse_name']) ?></td>
                <td><?= e($row['blood_type']) ?> · <?= number_format((float) $row['amount_ml']) ?> mL</td>
                <td>$<?= number_format((int) $row['amount_cents'] / 100, 2) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
</section>

<section class="panel report-panel">
    <div class="section-heading"><div><p class="eyebrow"><?= e($rangeLabel) ?></p><h2>Donations and compensation by donor</h2></div></div>
    <div class="table-wrap"><table>
        <thead><tr><th>Donor</th><th>Email</th><th>Donations</th><th>Compensation</th><th>Report</th></tr></thead>
        <tbody>
        <?php if ($donorReport === []): ?><tr><td colspan="5">No donor records have been added.</td></tr><?php endif; ?>
        <?php foreach ($donorReport as $row): ?>
            <tr>
                <td><?= e($row['first_name'] . ' ' . $row['last_name']) ?></td>
                <td><?= e($row['email']) ?></td>
                <td><?= (int) $row['donation_count'] ?></td>
                <td>$<?= number_format((int) $row['compensated_cents'] / 100, 2) ?></td>
                <td>
                    <a class="text-link" href="<?= e(reportQueryString(['donor_id' => (string) $row['id'], 'export' => 'pdf_donor'])) ?>" target="_blank" rel="noopener noreferrer">PDF</a>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
</section>
<?php renderFooter(); ?>

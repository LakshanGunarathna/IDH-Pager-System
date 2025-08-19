<?php
include 'includes/header.php'; // Include the header
include 'includes/sidebar.php'; // Include the sidebar
include 'includes/navbar.php'; // Include the navbar

include 'db/database.php'; // Include the database file
$db = new Database();
$pdo = $db->getPDO();

// Fetch on-duty doctors by joining `doctor` and `doctor_module`
$onDutyDoctorsQuery = $pdo->query("
    SELECT 
        d.doctor_id,
        d.doctor_number,
        d.name,
        COALESCE(dm.pager_serial_number, '-') AS pager_serial_number,
        COALESCE(dm.logged_datetime, '-') AS logged_datetime
    FROM 
        doctor d
    LEFT JOIN 
        doctor_module dm ON d.doctor_number = dm.doctor_id
    WHERE 
        d.on_duty = 'yes'
");
$onDutyDoctors = $onDutyDoctorsQuery->fetchAll(PDO::FETCH_ASSOC);


// Fetch ward data by joining `ward_module` and `ward`
$wardDataQuery = $pdo->query("
    SELECT 
        w.ward_number,
        wm.pager_serial_number,
        wm.logged_datetime
    FROM 
        ward_module wm
    JOIN 
        ward w ON wm.ward_id = w.ward_number
");
$wardData = $wardDataQuery->fetchAll(PDO::FETCH_ASSOC);

// Query to get today's transactions
// Query to get the last 10 transactions
$transactionsQuery = $pdo->query("
    SELECT * FROM log 
    ORDER BY timestamp DESC 
    LIMIT 10
");
$transactions = $transactionsQuery->fetchAll(PDO::FETCH_ASSOC);


?>

<!-- Begin Page Content -->
<div class="container-fluid">

<!-- Page Heading -->
<div class="d-sm-flex align-items-center justify-content-between mb-4">
    <h1 class="h3 mb-0 text-gray-800">Home</h1>
    <!-- <a href="#" class="d-none d-sm-inline-block btn btn-sm btn-primary shadow-sm"><i
            class="fas fa-download fa-sm text-white-50"></i> Generate Report</a> -->
</div>



<!-- Content Row -->

<div class="row equal-height">

    <!-- Area Chart -->
    <div class="col-xl-7 col-lg-7">
        <div class="card shadow mb-4">
            <!-- Card Header - Dropdown -->
            <div
                class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                <h6 class="m-0 font-weight-bold text-primary">On-Duty Doctors</h6>
                
            </div>
            <!-- Card Body -->
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered" id="dataTable" width="100%" cellspacing="0">
                        <thead>
                            <tr>
                                <th>Doctor ID</th>
                                <th>Name</th>
                                <th>Pager Module</th>
                                <th>Logged Time</th>
                                
                            </tr>
                        </thead>
                        
                        <tbody>
                        <?php if (!empty($onDutyDoctors)) : ?>
                            <?php foreach ($onDutyDoctors as $doctor) : ?>
                            <tr>
                                <td><?php echo htmlspecialchars($doctor['doctor_number']); ?></td>
                                <td><?php echo htmlspecialchars($doctor['name']); ?></td>
                                <td><?php echo htmlspecialchars($doctor['pager_serial_number']); ?></td>
                                <td><?php echo htmlspecialchars($doctor['logged_datetime']); ?></td>
                                
                            </tr>
                            <?php endforeach; ?>
                        <?php else : ?>
                            <tr>
                                <td colspan="4" class="text-center">No on-duty doctors available.</td>
                            </tr>
                        <?php endif; ?>
                            
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Pie Chart -->
    <div class="col-xl-5 col-lg-5">
        <div class="card shadow mb-4">
            <!-- Card Header - Dropdown -->
            <div
                class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                <h6 class="m-0 font-weight-bold text-primary">Ward Data</h6>
                
            </div>
            <!-- Card Body -->
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered" id="dataTable" width="100%" cellspacing="0">
                        <thead>
                            <tr>
                                <th>Ward Number</th>
                                <th>Pager Module</th>
                                <th>Logged Time</th>
                            </tr>
                        </thead>
                        
                        <tbody>
                        <?php if (!empty($wardData)) : ?>
                            <?php foreach ($wardData as $ward) : ?>
                            <tr>
                                <td><?php echo htmlspecialchars($ward['ward_number']); ?></td>
                                <td><?php echo htmlspecialchars($ward['pager_serial_number']); ?></td>
                                <td><?php echo htmlspecialchars($ward['logged_datetime']); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else : ?>
                            <tr>
                                <td colspan="3" class="text-center">No ward data available.</td>
                            </tr>
                        <?php endif; ?>
                            
                        </tbody>
                    </table>
                </div>
                
            </div>
        </div>
    </div>
</div>

<!-- Content Row -->
<div class="row">

    <!-- Pie Chart -->
    <div class="col-xl-12 col-lg-12">
        <div class="card shadow mb-4">
            <!-- Card Header - Dropdown -->
            <div
                class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                <h6 class="m-0 font-weight-bold text-primary">Recent Alert Transactions</h6>
                
            </div>
            <!-- Card Body -->
            <div class="card-body">              
                <div class="table-responsive">
                    <table class="table table-bordered" id="dataTable" width="100%" cellspacing="0">
                        <thead>
                            <tr>
                                <th>Transaction ID</th>
                                <th>Timestamp</th>
                                <th>Sender</th>
                                <th>Receiver</th>
                                <th>Type</th>
                                <th>Delivery</th>
                                <th>Response</th>
                            </tr>
                        </thead>
                        
                        <tbody>
                        <?php if (!empty($transactions)) : ?>
                            <?php foreach ($transactions as $transaction) : ?>
                            <tr>
                                <td><?php echo htmlspecialchars($transaction['transaction_id']); ?></td>
                                <td><?php echo htmlspecialchars($transaction['timestamp']); ?></td>
                                <td><?php echo htmlspecialchars($transaction['sender_id']); ?></td>
                                <td><?php echo htmlspecialchars($transaction['receiver_id']); ?></td>
                                <td><?php echo htmlspecialchars($transaction['alert_type']); ?></td>
                                <td><?php echo htmlspecialchars($transaction['delivered']); ?></td>
                                <td><?php echo htmlspecialchars($transaction['response']); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else : ?>
                            <tr>
                                <td colspan="7" class="text-center">No recent transactions.</td>
                            </tr>
                        <?php endif; ?>
                            
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

</div>
<!-- /.container-fluid -->

</div>
<!-- End of Main Content -->

<?php include 'includes/footer.php'; // Include the footer ?>
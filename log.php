<?php
include 'includes/header.php'; // Include the header
include 'includes/sidebar.php'; // Include the sidebar
include 'includes/navbar.php'; // Include the navbar

include 'db/database.php'; // Include the database file

$db = new Database();
$pdo = $db->getPDO();

// Fetch logs with optional filtering
$filter_query = "";
$filters = [];

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['filter_logs'])) {
    // Apply filters based on the selected options
    if (!empty($_POST['alert_type'])) {
        $filters[] = "alert_type = '" . $_POST['alert_type'] . "'";
    }
    if (!empty($_POST['delivered'])) {
        $filters[] = "delivered = '" . $_POST['delivered'] . "'";
    }
    if (!empty($_POST['response'])) {
        $filters[] = "response = '" . $_POST['response'] . "'";
    }

    if (count($filters) > 0) {
        $filter_query = " WHERE " . implode(' AND ', $filters);
    }
}

$query = "SELECT * FROM log" . $filter_query . " ORDER BY timestamp DESC";
$logs = $pdo->query($query)->fetchAll(PDO::FETCH_ASSOC);

?>

<!-- Begin Page Content -->
<div class="container-fluid">

<!-- Page Heading -->
<div class="d-sm-flex align-items-center justify-content-between mb-4">
    <h1 class="h3 mb-0 text-gray-800">Logs</h1>
    <!-- <a href="#" class="d-none d-sm-inline-block btn btn-sm btn-primary shadow-sm"><i
            class="fas fa-download fa-sm text-white-50"></i> Generate Report</a> -->
</div>


<!-- Content Row -->
<div class="row">

    <!-- Pie Chart -->
    <div class="col-xl-12 col-lg-12">
        <div class="card shadow mb-4">
            <!-- Card Header - Dropdown -->
            <div
                class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                <h6 class="m-0 font-weight-bold text-primary">All Alert Transactions</h6>
                
            </div>
            <!-- Card Body -->
            <div class="card-body">              
                <div class="table-responsive">
                    <table class="table table-bordered" id="dataTable" width="100%" cellspacing="0">
                        <thead>
                            <tr>
                                <th>Log ID</th>
                                <th>Transaction ID</th>
                                <th>Timestamp</th>
                                <th>Sender</th>
                                <th>Sender Module</th>
                                <th>Receiver</th>
                                <th>Receiver Module</th>
                                <th>Type</th>
                                <th>Delivery</th>
                                <th>Response</th>
                            </tr>
                        </thead>
                        
                        <tbody>
                        <?php if (!empty($logs)) : ?>
                            <?php foreach ($logs as $log): ?>
                            <tr>
                                <td><?php echo $log['log_id']; ?></td>
                                <td><?php echo $log['transaction_id']; ?></td>
                                <td><?php echo $log['timestamp']; ?></td>
                                <td><?php echo $log['sender_id']; ?></td>
                                <td><?php echo $log['sender_serial']; ?></td>
                                <td><?php echo $log['receiver_id']; ?></td>
                                <td><?php echo $log['receiver_serial']; ?></td>
                                <td><?php echo $log['alert_type']; ?></td>
                                <td><?php echo $log['delivered']; ?></td>
                                <td><?php echo $log['response']; ?></td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else : ?>
                            <tr>
                                <td colspan="10" class="text-center">No alert transactions.</td>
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

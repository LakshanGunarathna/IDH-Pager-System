<?php
ob_start(); // Start output buffering

include 'includes/header.php'; // Include the header
include 'includes/sidebar.php'; // Include the sidebar
include 'includes/navbar.php'; // Include the navbar

include 'db/database.php'; // Include the database file

$db = new Database();
$pdo = $db->getPDO();

// Fetch all wards
$wards = $pdo->query("SELECT * FROM ward")->fetchAll(PDO::FETCH_ASSOC);

// Fetch unassigned pager modules (those not assigned to any ward) with the type 'Generic'
$unassignedModulesQuery = $pdo->query("
    SELECT pm.serial_number FROM pager_module pm
    LEFT JOIN ward_module wm ON pm.serial_number = wm.pager_serial_number
    WHERE wm.pager_serial_number IS NULL AND pm.type = 'Generic'
");
$unassignedModules = $unassignedModulesQuery->fetchAll(PDO::FETCH_ASSOC);

// Insert Ward
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['insert'])) {
    $ward_number = $_POST['ward_number'];
    $ward_name = $_POST['ward_name'] ?? null;
    $assigned_pager_serial_number = $_POST['assigned_pager_serial_number'] ?? null;

    // Insert into the ward table
    $stmt = $pdo->prepare("INSERT INTO ward (ward_number, ward_name, assigned_pager_serial_number, pager_is_assigned) VALUES (?, ?, ?, 0)");
    $stmt->execute([$ward_number, $ward_name, $assigned_pager_serial_number]);

    // Update the pager module type to 'Ward' when it's assigned to a ward
    if ($assigned_pager_serial_number) {
        $stmt = $pdo->prepare("UPDATE pager_module SET type = 'Ward' WHERE serial_number = ?");
        $stmt->execute([$assigned_pager_serial_number]);

        $stmt = $pdo->prepare("UPDATE ward SET pager_is_assigned = 1 WHERE assigned_pager_serial_number = ?");
        $stmt->execute([$assigned_pager_serial_number]);
    }

    header("Location: ward.php");
    exit();
}

?>

<!-- Begin Page Content -->
<div class="container-fluid">

<!-- Page Heading -->
<div class="d-sm-flex align-items-center justify-content-between mb-4">
    <h1 class="h3 mb-0 text-gray-800">Wards</h1>

    <a data-toggle="modal" data-target="#addDoctorModal" class="d-none d-sm-inline-block btn btn-sm btn-primary shadow-sm">
        <i class="fas fa-plus fa-sm text-white-50"></i> Add Ward
    </a>
    
</div>

<!-- Add Doctor Modal -->
<div class="modal fade" id="addDoctorModal" tabindex="-1" role="dialog" aria-labelledby="addDoctorModal" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="exampleModalCenterTitle">Add Ward</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <form method="POST">
      <div class="modal-body">
        <div class="form-group">                      
            <label for="ward_number" class="form-label">Ward Number</label>
            <input type="text" class="form-control" id="ward_number" name="ward_number" required>
        </div>

        <div class="form-group">
            <label for="ward_name" class="form-label">Ward Name</label>
            <input type="text" class="form-control" id="ward_name" name="ward_name">
        </div>

        <div class="form-group">
            <label for="assigned_pager_serial_number" class="form-label">Assigned Pager Module:</label>
            <select class="form-control" id="assigned_pager_serial_number" name="assigned_pager_serial_number">
                <option value="">-- Select Pager Module --</option>
                <?php foreach ($unassignedModules as $module): ?>
                    <option value="<?php echo $module['serial_number']; ?>"><?php echo $module['serial_number']; ?></option>
                <?php endforeach; ?>
            </select>
        </div>
      </div>
      <div class="modal-footer">
        <div class="form-group row">
            <div class="col-sm-6 mb-3 mb-sm-0">
                <input type="button" class="btn btn-secondary btn-user btn-block" name="cancel" value="Cancel" data-dismiss="modal">
            </div>
            <div class="col-sm-6">
                <input type="submit" class="btn btn-primary btn-user btn-block" name="insert" value="Submit">
            </div>
        </div>
      </div>
      </form>
    </div>
  </div>
</div>



<!-- Content Row -->

<div class="row">

    <!-- Area Chart -->
    <div class="col-xl-12 col-lg-12">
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
                                <th>Ward Name</th>
                                <th>Assigned Pager</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        
                        <tbody>
                        <?php if (!empty($wards)) : ?>
                            <?php foreach ($wards as $ward): ?>
                            <tr>
                                <td><?php echo $ward['ward_number']; ?></td>
                                <td><?php echo $ward['ward_name']; ?></td>
                                <td><?php echo $ward['assigned_pager_serial_number'] ?: 'None'; ?></td>
                                <td>
                                    <a href="edit_ward.php?id=<?php echo $ward['ward_id']; ?>" class="btn btn-success">
                                        <i class="fas fa-edit"></i> <!-- Edit icon -->
                                    </a>
                                    <a href="delete_ward.php?id=<?php echo $ward['ward_id']; ?>" 
                                    onclick="return confirm('Are you sure you want to delete this ward?');" class="btn btn-danger">
                                        <i class="fas fa-trash"></i> <!-- Trash icon -->
                                    </a>
                                </td>
                           
                            </tr>
                            <?php endforeach; ?>
                        <?php else : ?>
                            <tr>
                                <td colspan="4" class="text-center">No ward data available.</td>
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

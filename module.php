<?php
ob_start(); // Start output buffering
include 'includes/header.php'; // Include the header
include 'includes/sidebar.php'; // Include the sidebar
include 'includes/navbar.php'; // Include the navbar

include 'db/database.php'; // Include the database file

$db = new Database();
$pdo = $db->getPDO();

// Fetch all pager modules
$allModulesQuery = $pdo->query("
    SELECT serial_number, registered_datetime, type, status
    FROM pager_module
");
$allModules = $allModulesQuery->fetchAll(PDO::FETCH_ASSOC);

// Fetch wards that do not have a pager assigned (pager_is_assigned = 0)
$unassignedWardsQuery = $pdo->query("
    SELECT ward_id, ward_number 
    FROM ward
    WHERE pager_is_assigned = 0
");
$unassignedWards = $unassignedWardsQuery->fetchAll(PDO::FETCH_ASSOC);

// Fetch data from ward_module
$wardModulesQuery = $pdo->query("
    SELECT ward_id, pager_serial_number, logged_datetime, logout_datetime, last_sync_datetime 
    FROM ward_module
");
$wardModules = $wardModulesQuery->fetchAll(PDO::FETCH_ASSOC);

// Fetch data from doctor_module
$doctorModulesQuery = $pdo->query("
    SELECT doctor_id, pager_serial_number, logged_datetime, logout_datetime, last_sync_datetime 
    FROM doctor_module
");
$doctorModules = $doctorModulesQuery->fetchAll(PDO::FETCH_ASSOC);

// Handle form submission for adding a new pager module
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $moduleType = $_POST['module_type'] ?? 'generic';
    $validModuleTypes = ['generic', 'ward', 'doctor'];

    if (!in_array($moduleType, $validModuleTypes)) {
        die('Invalid module type selected.');
    }

    $moduleType = ucfirst($moduleType);

    // Insert new module
    $stmt = $pdo->prepare("
        INSERT INTO pager_module (serial_number, registered_datetime, type, status)
        VALUES (:pager_serial_number, :registered_date, :module_type, :status)
    ");
    $stmt->execute([
        ':pager_serial_number' => $_POST['pager_serial_number'],
        ':registered_date' => date('Y-m-d H:i:s'),
        ':module_type' => $moduleType,
        ':status' => 'active',
    ]);

    if ($moduleType === 'Ward' && isset($_POST['ward_id'])) {
        $wardId = $_POST['ward_id'];

        $stmt = $pdo->prepare("
            UPDATE ward SET assigned_pager_serial_number = :pager_serial_number, pager_is_assigned = 1 WHERE ward_id = :ward_id
        ");
        $stmt->execute([
            ':pager_serial_number' => $_POST['pager_serial_number'],
            ':ward_id' => $wardId,
        ]);
    }

    header('Location: module.php');
    exit();
}

?>

<!-- Begin Page Content -->
<div class="container-fluid">


<!-- Page Heading -->
<div class="d-sm-flex align-items-center justify-content-between mb-4">
    <h1 class="h3 mb-0 text-gray-800">Modules</h1>

    <a data-toggle="modal" data-target="#addDoctorModal" class="d-none d-sm-inline-block btn btn-sm btn-primary shadow-sm">
        <i class="fas fa-plus fa-sm text-white-50"></i> Add Module
    </a>
    
</div>


<!-- Add Doctor Modal -->
<div class="modal fade" id="addDoctorModal" tabindex="-1" role="dialog" aria-labelledby="addDoctorModal" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="exampleModalCenterTitle">Add Module</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <form method="POST" action="module.php">
      <div class="modal-body">
        <div class="form-group">                      
            <label for="pager_serial_number" class="form-label">Pager Serial Number</label>
            <input type="text" class="form-control" id="pager_serial_number" name="pager_serial_number" required>
        </div>

        <div class="form-group">
            <label for="module_type" class="form-label">Module Type</label>
            <select class="form-control" id="module_type" name="module_type">
                <option value="generic">Generic</option>
                <option value="ward">Ward Module</option>
                <option value="doctor">Doctor Module</option>
            </select>
        </div>

        <div class="form-group" id="ward-section" style="display: none;">
            <label for="ward_id" class="form-label">Select Ward</label>
            <select class="form-control" id="ward_id" name="ward_id">
                <option value="">-- Select Ward --</option>
                <?php foreach ($unassignedWards as $ward): ?>
                    <option value="<?php echo $ward['ward_id']; ?>"><?php echo $ward['ward_number']; ?></option>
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
                <input type="submit" class="btn btn-primary btn-user btn-block" name="insert" value="Submit" >
            </div>
        </div>
      </div>
      </form>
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
                <h6 class="m-0 font-weight-bold text-primary">Pager Modules</h6>
                
            </div>
            <!-- Card Body -->
            <div class="card-body">              
                <div class="table-responsive">
                    <table class="table table-bordered" id="dataTable" width="100%" cellspacing="0">
                        <thead>
                            <tr>
                                <th>Pager Serial</th>
                                <th>Type</th>
                                <th>Registered Date</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        
                        <tbody>
                        <?php if (!empty($allModules)) : ?>
                            <?php foreach ($allModules as $module) : ?>
                            <tr>
                                <td><?php echo htmlspecialchars($module['serial_number']); ?></td>
                                <td><?php echo htmlspecialchars($module['type']); ?></td>
                                <td><?php echo htmlspecialchars($module['registered_datetime']); ?></td>
                                <td><?php echo htmlspecialchars($module['status']); ?></td>
                                <td>
                                    <a href="edit_module.php?serial=<?php echo urlencode($module['serial_number']); ?>" class="btn btn-success">
                                        <i class="fas fa-edit"></i>
                                    </a> 
                                    <a href="delete_module.php?serial=<?php echo urlencode($module['serial_number']); ?>" 
                                    onclick="return confirm('Are you sure?')" class="btn btn-danger">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </td>

                            </tr>
                            <?php endforeach; ?>
                        <?php else : ?>
                            <tr>
                                <td colspan="5" class="text-center">No module data available.</td>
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

<div class="row equal-height">

    <!-- Area Chart -->
    <div class="col-xl-7 col-lg-7">
        <div class="card shadow mb-4">
            <!-- Card Header - Dropdown -->
            <div
                class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                <h6 class="m-0 font-weight-bold text-primary">Doctor Modules</h6>
                
            </div>
            <!-- Card Body -->
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered" id="dataTable" width="100%" cellspacing="0">
                        <thead>
                            <tr>
                                <th>Doctor ID</th>
                                <th>Pager Serial</th>
                                <th>Logged Date</th>
                                <th>Logout Date</th>
                                <th>Last Sync</th>
                                
                            </tr>
                        </thead>
                        
                        <tbody>
                        <?php if (!empty($doctorModules)) : ?>
                            <?php foreach ($doctorModules as $doctorModule) : ?>
                            <tr>
                                <td><?php echo htmlspecialchars($doctorModule['doctor_id']); ?></td>
                                <td><?php echo htmlspecialchars($doctorModule['pager_serial_number']); ?></td>
                                <td><?php echo htmlspecialchars($doctorModule['logged_datetime']); ?></td>
                                <td><?php echo htmlspecialchars($doctorModule['logout_datetime'] ?? 'N/A'); ?></td>
                                <td><?php echo htmlspecialchars($doctorModule['last_sync_datetime'] ?? 'N/A'); ?></td>                               
                            </tr>
                            <?php endforeach; ?>
                        <?php else : ?>
                            <tr>
                                <td colspan="5" class="text-center">No doctor modules available.</td>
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
                <h6 class="m-0 font-weight-bold text-primary">Ward Modules</h6>
                
            </div>
            <!-- Card Body -->
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered" id="dataTable" width="100%" cellspacing="0">
                        <thead>
                            <tr>
                                <th>Ward ID</th>
                                <th>Pager Serial</th>
                                <th>Logged Date</th>
                                <th>Logout Date</th>
                                <th>Last Sync</th>
                            </tr>
                        </thead>
                        
                        <tbody>
                        <?php if (!empty($wardModules)) : ?>
                            <?php foreach ($wardModules as $wardModule) : ?>
                            <tr>
                                <td><?php echo htmlspecialchars($wardModule['ward_id']); ?></td>
                                <td><?php echo htmlspecialchars($wardModule['pager_serial_number']); ?></td>
                                <td><?php echo htmlspecialchars($wardModule['logged_datetime']); ?></td>
                                <td><?php echo htmlspecialchars($wardModule['logout_datetime'] ?? 'N/A'); ?></td>
                                <td><?php echo htmlspecialchars($wardModule['last_sync_datetime'] ?? 'N/A'); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else : ?>
                            <tr>
                                <td colspan="5" class="text-center">No ward modules available.</td>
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

<script>
    const moduleTypeSelect = document.getElementById('module_type');
    const wardSection = document.getElementById('ward-section');

    moduleTypeSelect.addEventListener('change', () => {
        wardSection.style.display = moduleTypeSelect.value === 'ward' ? 'block' : 'none';
    });
</script>


<?php include 'includes/footer.php'; // Include the footer ?>



<?php
include 'includes/header.php'; // Include the header
include 'includes/sidebar.php'; // Include the sidebar
include 'includes/navbar.php'; // Include the navbar

include 'db/database.php'; // Include the database file

$db = new Database();
$pdo = $db->getPDO();

// Fetch all admins
$adminsQuery = $pdo->query("SELECT * FROM admin");
$admins = $adminsQuery->fetchAll(PDO::FETCH_ASSOC);

// Handle form submission for adding a new admin
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create'])) {
    $username = $_POST['username'];
    $password = $_POST['password'];
    $email = $_POST['email'];

    // Check if the username already exists
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM admin WHERE username = ?");
    $stmt->execute([$username]);
    if ($stmt->fetchColumn() > 0) {
        die('Username already exists.');
    }

    // Hash the password before saving
    $passwordHash = password_hash($password, PASSWORD_DEFAULT);

    // Insert into the admin table
    $stmt = $pdo->prepare("INSERT INTO admin (username, password_hash, email) VALUES (?, ?, ?)");
    $stmt->execute([$username, $passwordHash, $email]);

    // Redirect to avoid form resubmission
    header("Location: admin.php");
    exit();
}
?>

<!-- Begin Page Content -->
<div class="container-fluid">


<!-- Page Heading -->
<div class="d-sm-flex align-items-center justify-content-between mb-4">
    <h1 class="h3 mb-0 text-gray-800">Admin</h1>

    <a data-toggle="modal" data-target="#addDoctorModal" class="d-none d-sm-inline-block btn btn-sm btn-primary shadow-sm">
        <i class="fas fa-plus fa-sm text-white-50"></i> Add Admin
    </a>
    
</div>


<!-- Add Doctor Modal -->
<div class="modal fade" id="addDoctorModal" tabindex="-1" role="dialog" aria-labelledby="addDoctorModal" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="exampleModalCenterTitle">Add Doctor</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <form method="POST" action="admin.php">
      <div class="modal-body">
        <div class="form-group">                      
            <label for="username" class="form-label">Username</label>
            <input type="text" class="form-control" id="username" name="username" required>
        </div>

        <div class="form-group">
            <label for="password" class="form-label">Password</label>
            <input type="password" class="form-control" id="password" name="password" required>
        </div>

        <div class="form-group">
            <label for="email" class="form-label">Email</label>
            <input type="email" class="form-control" id="email" name="email" required>
        </div>
      </div>
      <div class="modal-footer">
        <div class="form-group row">
            <div class="col-sm-6 mb-3 mb-sm-0">
                <input type="button" class="btn btn-secondary btn-user btn-block" name="cancel" value="Cancel" data-dismiss="modal">
            </div>
            <div class="col-sm-6">
                <input type="submit" class="btn btn-primary btn-user btn-block" name="create" value="Submit">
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
                <h6 class="m-0 font-weight-bold text-primary">Admin Data</h6>
                
            </div>
            <!-- Card Body -->
            <div class="card-body">              
                <div class="table-responsive">
                    <table class="table table-bordered" id="dataTable" width="100%" cellspacing="0">
                        <thead>
                            <tr>
                                <th>Username</th>
                                <th>Email</th>
                                <th>Created At</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        
                        <tbody>
                        <?php if (!empty($admins)) : ?>
                            <?php foreach ($admins as $admin): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($admin['username']); ?></td>
                                <td><?php echo htmlspecialchars($admin['email']); ?></td>
                                <td><?php echo htmlspecialchars($admin['created_at']); ?></td>
                                <td>
                                    <a href="edit_admin.php?id=<?php echo urlencode($admin['admin_id']); ?>">Edit</a> |
                                    <a href="delete_admin.php?id=<?php echo urlencode($admin['admin_id']); ?>" onclick="return confirm('Are you sure?')">Delete</a>
                                </td>
                                
                            </tr>
                            <?php endforeach; ?>
                        <?php else : ?>
                            <tr>
                                <td colspan="7" class="text-center">No Admin Data</td>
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






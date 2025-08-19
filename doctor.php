<?php
ob_start();

include 'includes/header.php'; // Include the header
include 'includes/sidebar.php'; // Include the sidebar
include 'includes/navbar.php'; // Include the navbar

include 'db/database.php'; // Include the database file

$db = new Database();
$pdo = $db->getPDO();

// Add Doctor
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_doctor'])) {
    $doctor_number = $_POST['doctor_number'];
    $name = $_POST['name'];
    $telno = $_POST['telno'];

    $availability = 'yes';
    $on_duty = 'no';

    // Check if doctor_number already exists
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM doctor WHERE doctor_number = ?");
    $stmt->execute([$doctor_number]);
    $exists = $stmt->fetchColumn();

    if ($exists) {
        // Redirect back with an error message
        header('Location: doctor.php?error=Doctor number already exists');
        exit();
    }

    // If not exists, insert the new doctor
    $stmt = $pdo->prepare("INSERT INTO doctor (doctor_number, name, telno, availability, on_duty) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$doctor_number, $name, $telno, $availability, $on_duty]);

    header('Location: doctor.php?success=Doctor added successfully');
    exit();
}


// Edit Doctor
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['edit_doctor'])) {
    $doctor_id = $_POST['doctor_id'];
    $doctor_number = $_POST['doctor_number'];
    $name = $_POST['name'];
    $telno = $_POST['telno'];

    $stmt = $pdo->prepare("UPDATE doctor SET doctor_number = ?, name = ?, telno = ? WHERE doctor_id = ?");
    $stmt->execute([$doctor_number, $name, $telno, $doctor_id]);

    header('Location: doctor.php');
    exit();
}

// Delete Doctor
if (isset($_GET['delete'])) {
    $doctor_id = $_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM doctor WHERE doctor_id = ?");
    $stmt->execute([$doctor_id]);

    header('Location: doctor.php');
    exit();
}

// Toggle Doctor Status (Availability or On Duty)
if (isset($_POST['toggle_status'])) {
    $doctor_id = $_POST['doctor_id'];
    $field = $_POST['field'];
    $value = $_POST['value'];

    if ($field === 'availability' && $value === 'no') {
        $pdo->prepare("UPDATE doctor SET availability = ?, on_duty = ? WHERE doctor_id = ?")
            ->execute([$value, 'no', $doctor_id]);
    } else {
        $stmt = $pdo->prepare("UPDATE doctor SET $field = ? WHERE doctor_id = ?");
        $stmt->execute([$value, $doctor_id]);
    }
    
    echo 'success';
    exit();
}

// Fetch all doctors
$doctors = $pdo->query("SELECT * FROM doctor")->fetchAll(PDO::FETCH_ASSOC);
?>

<!-- Begin Page Content -->
<div class="container-fluid">

<!-- Page Heading -->
<div class="d-sm-flex align-items-center justify-content-between mb-4">
    <h1 class="h3 mb-0 text-gray-800">Doctors</h1>

    <a data-toggle="modal" data-target="#addDoctorModal" class="d-none d-sm-inline-block btn btn-sm btn-primary shadow-sm">
        <i class="fas fa-plus fa-sm text-white-50"></i> Add Doctor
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
      <form method="POST" action="doctor.php">
      <div class="modal-body">
        <div class="form-group">                      
            <label for="doctorNumber" class="form-label">Doctor ID</label>
            <input type="text" class="form-control" id="doctorNumber" name="doctor_number" required>
        </div>

        <div class="form-group">
            <label for="doctorName" class="form-label">Name</label>
            <input type="text" class="form-control" id="doctorName" name="name" required>
        </div>

        <div class="form-group">
            <label for="doctorTel" class="form-label">Tel No</label>
            <input type="text" class="form-control" id="doctorTel" name="telno" required>
        </div>
      </div>
      <div class="modal-footer">
        <div class="form-group row">
            <div class="col-sm-6 mb-3 mb-sm-0">
                <input type="button" class="btn btn-secondary btn-user btn-block" name="cancel" value="Cancel" data-dismiss="modal">
            </div>
            <div class="col-sm-6">
                <input type="submit" class="btn btn-primary btn-user btn-block" name="add_doctor" value="Submit">
            </div>
        </div>
      </div>
      </form>
    </div>
  </div>
</div>


<!-- Edit Doctor Modal -->
<div class="modal fade" id="editDoctorModal" tabindex="-1" role="dialog" aria-labelledby="editDoctorModal" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Edit Doctor</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <form method="POST" action="doctor.php">
      <div class="modal-body">
        <input type="hidden" id="editDoctorId" name="doctor_id">
        <div class="form-group">                      
            <label for="editDoctorNumber">Doctor ID</label>
            <input type="text" class="form-control" id="editDoctorNumber" name="doctor_number" required>
        </div>
        <div class="form-group">
            <label for="editDoctorName">Name</label>
            <input type="text" class="form-control" id="editDoctorName" name="name" required>
        </div>
        <div class="form-group">
            <label for="editDoctorTel">Tel No</label>
            <input type="text" class="form-control" id="editDoctorTel" name="telno" required>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-primary" name="edit_doctor">Save Changes</button>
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
                <h6 class="m-0 font-weight-bold text-primary">Doctor Data</h6>
                
            </div>
            <!-- Card Body -->
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered" id="dataTable" width="100%" cellspacing="0">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Doctor ID</th>
                                <th>Name</th>
                                <th>Tel No</th>
                                <th>Available</th>
                                <th>On-Duty</th>
                                <th>Actions</th>   
                            </tr>
                        </thead>
                        
                        <tbody>
                        <?php if (!empty($doctors)) : ?>
                            <?php foreach ($doctors as $doctor): ?>
                            <tr>
                                <td><?php echo $doctor['doctor_id']; ?></td>
                                <td><?php echo $doctor['doctor_number']; ?></td>
                                <td><?php echo $doctor['name']; ?></td>
                                <td><?php echo $doctor['telno']; ?></td>
                                <td>
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" role="switch"
                                        <?php echo ($doctor['availability'] == 'yes') ? 'checked' : ''; ?>
                                        onchange="handleAvailabilityChange(this, <?php echo $doctor['doctor_id']; ?>)">
                                        <label class="form-check-label">
                                            <?php echo ($doctor['availability'] == 'yes') ? 'Available' : 'Unavailable'; ?>
                                        </label>
                                    </div>
                                </td>
                                
                                <td>
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" role="switch"
                                        id="on_duty_<?php echo $doctor['doctor_id']; ?>"
                                        <?php echo ($doctor['on_duty'] == 'yes') ? 'checked' : ''; ?>
                                        <?php echo ($doctor['availability'] == 'no') ? 'disabled' : ''; ?>
                                        onchange="toggleStatus(<?php echo $doctor['doctor_id']; ?>, 'on_duty', this.checked ? 'yes' : 'no')">
                                        <label class="form-check-label">
                                            <?php echo ($doctor['on_duty'] == 'yes') ? 'On Duty' : 'Off Duty'; ?>
                                        </label>
                                    </div>
                                </td>

                                <td>
                                    <button class="btn btn-success" onclick="openEditModal(<?php echo htmlspecialchars(json_encode($doctor)); ?>)">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button class="btn btn-danger" onclick="confirmDelete(<?php echo $doctor['doctor_id']; ?>)">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </td>
                               
                            </tr>
                            <?php endforeach; ?>
                        <?php else : ?>
                            <tr>
                                <td colspan="7" class="text-center">No doctor data available.</td>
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
    function toggleStatus(doctor_id, field, value) {
        var xhr = new XMLHttpRequest();
        xhr.open("POST", "doctor.php", true);
        xhr.setRequestHeader("Content-Type", "application/x-www-form-urlencoded");
        xhr.onreadystatechange = function () {
            if (xhr.readyState == 4 && xhr.status == 200) {
                location.reload();
            }
        };
        xhr.send("toggle_status=1&doctor_id=" + doctor_id + "&field=" + field + "&value=" + value);
    }

    function handleAvailabilityChange(checkbox, doctor_id) {
        let isChecked = checkbox.checked;
        toggleStatus(doctor_id, 'availability', isChecked ? 'yes' : 'no');

        let onDutySwitch = document.getElementById('on_duty_' + doctor_id);
        let onDutyLabel = document.getElementById('on_duty_label_' + doctor_id);

        if (!isChecked) {
            onDutySwitch.checked = false;
            onDutySwitch.disabled = true;
            onDutyLabel.textContent = 'no';
            toggleStatus(doctor_id, 'on_duty', 'no');
        } else {
            onDutySwitch.disabled = false;
        }
    }
</script>


<script>
    function openEditModal(doctor) {
        document.getElementById('editDoctorId').value = doctor.doctor_id;
        document.getElementById('editDoctorNumber').value = doctor.doctor_number;
        document.getElementById('editDoctorName').value = doctor.name;
        document.getElementById('editDoctorTel').value = doctor.telno;
        $('#editDoctorModal').modal('show');
    }

    function confirmDelete(doctorId) {
        Swal.fire({
            title: 'Enter Admin Password',
            input: 'password',
            inputLabel: 'Password',
            showCancelButton: true,
            inputValidator: (value) => {
                if (!value) {
                    return 'You need to enter the password!';
                }
            }
        }).then((result) => {
            if (result.isConfirmed) {
                const password = result.value;
                // Replace with your backend password verification
                if (password === 'admin_password') {
                    window.location.href = 'doctor.php?delete=' + doctorId;
                } else {
                    Swal.fire('Error', 'Incorrect password!', 'error');
                }
            }
        });
    }
</script>

<?php include 'includes/footer.php'; // Include the footer ?>



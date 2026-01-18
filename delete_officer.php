<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Delete Officer - Drop2Life</title>
<!-- Include SweetAlert2 -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body>

<script>
// Show attractive confirmation dialog
Swal.fire({
    title: 'Are you sure?',
    text: "Do you really want to delete this officer?",
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#007BFF',
    cancelButtonColor: '#6c757d',
    confirmButtonText: 'Yes, delete!',
    cancelButtonText: 'Cancel',
    allowOutsideClick: false,
    allowEscapeKey: false,
    customClass: {
        popup: 'swal2-drop2life-popup',
        title: 'swal2-drop2life-title',
        confirmButton: 'swal2-drop2life-confirm',
        cancelButton: 'swal2-drop2life-cancel'
    }
}).then((result) => {
    if (result.isConfirmed) {
        // Redirect to delete action
        window.location.href = 'delete_officer_exec.php?id=OFFICER_ID';
    } else {
        // Redirect back to officer list
        window.location.href = 'view_officers.php';
    }
});
</script>

<!-- Optional: Custom CSS to make dialog match Drop2Life theme -->
<style>
.swal2-drop2life-popup {
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    border-radius: 15px;
    border: 2px solid #007BFF;
}
.swal2-drop2life-title {
    color: #007BFF;
    font-weight: bold;
}
.swal2-drop2life-confirm {
    background-color: #007BFF !important;
    color: #fff !important;
    font-weight: bold;
    border-radius: 8px !important;
}
.swal2-drop2life-cancel {
    background-color: #6c757d !important;
    color: #fff !important;
    font-weight: bold;
    border-radius: 8px !important;
}
</style>

</body>
</html>

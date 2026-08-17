<!DOCTYPE html>
<html>

<head>

    <title>Contact CRUD</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

</head>

<body>


    <div class="container mt-5">

        <h2 class="text-center">Contact List</h2>


        <button class="btn btn-primary mb-3" onclick="addUser()">
            Add User
        </button>


        <table class="table table-bordered">

            <thead>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Mobile</th>
                    <th>Action</th>
                </tr>
            </thead>


            <tbody id="userData">

            </tbody>


        </table>


    </div>





    <!-- Modal -->

    <div class="modal fade" id="userModal">

        <div class="modal-dialog">

            <div class="modal-content">


                <div class="modal-header">

                    <h5 class="modal-title">
                        User Form
                    </h5>

                    <button class="btn-close" data-bs-dismiss="modal"></button>

                </div>



                <div class="modal-body">


                    <input type="hidden" id="id">


                    <div class="mb-3">

                        <label>Name</label>

                        <input type="text" id="name" class="form-control">

                    </div>


                    <div class="mb-3">

                        <label>Email</label>

                        <input type="email" id="email" class="form-control">

                    </div>


                    <div class="mb-3">

                        <label>Mobile</label>

                        <input type="text" id="mobile" class="form-control">

                    </div>


                </div>



                <div class="modal-footer">

                    <button class="btn btn-success" onclick="saveUser()">
                        Save
                    </button>

                </div>



            </div>

        </div>

    </div>




    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>


    <script src="ajax.js"></script>


</body>

</html>
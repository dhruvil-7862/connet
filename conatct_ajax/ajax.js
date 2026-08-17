
$(document).ready(function () {

    loadData();

});



function loadData() {

    $.ajax({

        url: "fetch.php",
        type: "GET",

        success: function (data) {

            $("#userData").html(data);

        }


    });


}




function addUser() {

    $("#id").val("");
    $("#name").val("");
    $("#email").val("");
    $("#mobile").val("");


    $("#userModal").modal("show");


}



function saveUser() {


    var id = $("#id").val();

    var name = $("#name").val();

    var email = $("#email").val();

    var mobile = $("#mobile").val();



    $.ajax({

        url: "save.php",

        type: "POST",

        data: {
            id: id,
            name: name,
            email: email,
            mobile: mobile
        },


        success: function (data) {


            $("#userModal").modal("hide");

            loadData();


        }


    });


}




function editUser(id) {

    $.ajax({

        url: "fetch.php",

        type: "POST",

        data: {
            edit_id: id
        },


        success: function (data) {


            var user = JSON.parse(data);


            $("#id").val(user.id);

            $("#name").val(user.name);

            $("#email").val(user.email);

            $("#mobile").val(user.mobile);



            $("#userModal").modal("show");


        }


    });


}




function deleteUser(id) {


    if (confirm("Are you sure?")) {


        $.ajax({

            url: "delete.php",

            type: "POST",

            data: {
                id: id
            },

            success: function () {

                loadData();

            }


        });


    }


}




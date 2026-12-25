function displayLoginForm() {
    document.getElementById("formType").value = "login";
    var registerFields = document.getElementsByClassName("registerInputField");
    for (var i = 0; i < registerFields.length; i++) {
        registerFields[i].style.display = "none";
    }
    document.getElementById("loginButton").style.display = "none";
    document.getElementById("registerButton").style.display = "block";

    document.getElementById("regTitle").style.display = "none";
    document.getElementById("loginTitle").style.display = "block";
}

function displayRegisterForm() {
    document.getElementById("formType").value = "register";
    var registerFields = document.getElementsByClassName("registerInputField");
    for (var i = 0; i < registerFields.length; i++) {
        registerFields[i].style.display = "block";
    }
    document.getElementById("registerButton").style.display = "none";
    document.getElementById("loginButton").style.display = "block";

    document.getElementById("loginTitle").style.display = "none";
    document.getElementById("regTitle").style.display = "block";
}



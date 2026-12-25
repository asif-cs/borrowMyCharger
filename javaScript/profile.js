// Entry point when the window loads
window.onload = function() {
    editUser();
};

// Elements
const editType = document.getElementById("editType");
const chargePointFields = document.getElementById('chargePointFields');
const editUserButton = document.getElementById('editUserButton');
const editCPButton = document.getElementById('editCPButton');

// Function to set up UI for editing user
function editUser() {
    editType.value = "user";
    if (!chargePointFields || !editUserButton || !editCPButton) {
        return;
    }
    chargePointFields.style.display = "none";
    editUserButton.style.display = "none";
    editCPButton.style.display = "block";
}

// Function to set up UI for editing charge point
function editChargePoint() {
    editType.value = "owner";
    chargePointFields.style.display = "block";
    editUserButton.style.display = "block";
    editCPButton.style.display = "none";
}

// DOMContentLoaded event for handling modals
document.addEventListener("DOMContentLoaded", function () {
    const editmodel = document.getElementById("edit-model");
    const registermodel = document.getElementById("register-model");
    const editButton = document.getElementById("edit-button");
    const editCloseButton = document.getElementById("edit-close");
    const registerCloseButton = document.getElementById("reg-close");
    const registerButton = document.getElementById("register-button");

    // Functions to control modals
    const openEditmodel = () => editmodel.style.display = "block";
    const openRegistermodel = () => registermodel.style.display = "block";
    const closemodel = () => {
        editmodel.style.display = "none";
        registermodel.style.display = "none";
    }

    // Event listeners for modals
    editButton?.addEventListener("click", openEditmodel);
    editCloseButton?.addEventListener("click", closemodel);
    registerCloseButton?.addEventListener("click", closemodel);
    registerButton?.addEventListener("click", openRegistermodel);

    // Close the modals when clicking outside
    window.addEventListener("click", event => {
        if (event.target === editmodel || event.target === registermodel) {
            closemodel();
        }
    });
});

// DOMContentLoaded event for handling map and userChargePointData
document.addEventListener("DOMContentLoaded", function () {
    const mapContainer = document.getElementById('my-CP-map');

    if (mapContainer && typeof userChargePointData !== 'undefined') {
        // Initialize the map
        const map = L.map('my-CP-map').setView([userChargePointData.lat, userChargePointData.lng], 13);

        // Add the map tile layer (MapTiler)
        L.tileLayer('https://api.maptiler.com/maps/streets-v2/256/{z}/{x}/{y}.png?key=O2KCgkonIp89HQ9fqoSL', {
            attribution: '&copy; <a href="https://maptiler.com/.">MapTiler</a> contributors'
        }).addTo(map);

        // Add a marker for the charge point
        const marker = L.marker([userChargePointData.lat, userChargePointData.lng]).addTo(map);

        // Attach mouseover and mouseout event listeners to the marker
        marker.on('mouseover', function () {
            this.bindPopup('My Charge Point', { closeButton: false }).openPopup();
        });

        marker.on('mouseout', function () {
            this.closePopup();
        });
    }
});



// Function to handle form submission
function handleSubmitForm(form, url) {
    let formData = new FormData(form);

    fetch(url, {
        method: 'POST',
        body: formData
    })
        .then(response => {
            if (!response.ok) {
                throw new Error('Network response was not ok');
            }
            return response.json();
        })
        .then(data => {
            const resultMessageElement = document.getElementById('resultMessage');

            if (data.status === 'success') {
                console.log(data.message);
                resultMessageElement.textContent = data.message; // Update the response message

                // Update the DOM with the new data
                document.querySelector('.user-name').textContent = formData.get('firstName') + ' ' + formData.get('lastName');
                document.querySelector('.info-content').textContent = formData.get('firstName') + ' ' + formData.get('lastName');
                if (formData.get('profilephoto') && formData.get('profilephoto').size > 0) {
                document.querySelector('.user-profile-icon img').src = URL.createObjectURL(formData.get('profilephoto'));
                }
                document.querySelectorAll('.info-content')[2].textContent = formData.get('username');
                document.querySelectorAll('.info-content')[3].textContent = formData.get('phoneNumber');

                // If user is a charge point owner, update the charge point information
                if (formData.get('action') === 'owner') {
                document.querySelector('.charge-point-info .info-content').textContent = formData.get('address1') + ', ' + formData.get('address2');
                document.querySelectorAll('.charge-point-info .info-content')[1].textContent = '£' + formData.get('cost') + '/hr';
                document.querySelectorAll('.charge-point-info .info-content')[2].textContent = formData.get('lat') + ', ' + formData.get('lng');
                }
                if (formData.get('action') === 'registerPoint'){
                    // After successful registration, refresh the page
                    if (data.status === 'success'){
                        window.location.reload();
                    }else{
                        resultMessageElement.textContent = data.message; // Update the response message
                    }
                }
                // Close the form
                document.getElementById('edit-model').style.display = 'none';
            } else {
                console.error(data.message);
                resultMessageElement.textContent = data.message; // Update the error message
                alert(data.message);
            }
        })
        .catch(error => {
            console.error('Fetch error:', error);
            alert("An error occurred. Please try again later.");
        });
}

// Event listeners for form submissions
document.getElementById('edit-form').addEventListener('submit', function(event) {
    event.preventDefault();
    handleSubmitForm(event.target, 'profile.php');
});

document.getElementById('CP-reg-form').addEventListener('submit', function(event) {
    event.preventDefault();
    handleSubmitForm(event.target, 'profile.php');
});
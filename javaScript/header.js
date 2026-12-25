// Function to handle logout
function handleLogout() {
    const isConfirmed = window.confirm("Are you sure you want to logout?");

    if (isConfirmed) {
        localStorage.clear();
        const formData = new FormData();
        formData.append('logout', 'true');

        fetch('index.php', {
            method: 'POST',
            body: formData
        })
            .then(response => response.text())
            .then(() => {
                window.location.href = 'index.php?page=home';
            });
    }
}

// Function to handle cookie consent
function handleCookieConsent() {
    const cookieConsentBanner = document.getElementById("cookieConsentBanner");
    const acceptCookiesBtn = document.getElementById("acceptCookiesBtn");
    const cookiesAllowed = localStorage.getItem("cookiesAllowed");

    if (cookieConsentBanner && acceptCookiesBtn) {
        if (cookiesAllowed === "true") {
            cookieConsentBanner.style.display = "none";
        } else {
            cookieConsentBanner.style.display = "block";

            acceptCookiesBtn.addEventListener("click", function () {
                localStorage.setItem("cookiesAllowed", "true");
                cookieConsentBanner.style.display = "none";
            });
        }
    }
}

// DOM content loaded event handler
document.addEventListener("DOMContentLoaded", function () {
    // Add event listener for logout button
    const logoutButton = document.querySelector('#logoutButton');
    if (logoutButton) {
        logoutButton.addEventListener('click', function (e) {
            e.preventDefault();
            handleLogout();
        });
    }

    // Handle cookie consent
    handleCookieConsent();
});

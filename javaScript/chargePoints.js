// -----------------
// Location Service
// -----------------
    // Manages geolocation retrieval for various purposes, globally accessible.
    // Standardises geolocation fetching, improving maintainability.
    // Reduces memory usage and optimises performance.
    // Handles geolocation unavailability and errors gracefully.
    // Utilises the Geolocation API for accurate data.
    // Supports usage in different parts of the application without duplication.
// -----------------

class LocationService {
    static lastLocation = null;  // Most recent real location
    static warnings = new Set(); // Messages already shown, so none of them repeats

    static warnOnce(message) {
        if (!this.warnings.has(message)) {
            this.warnings.add(message);
            alert(message);
        }
    }

    // Used when the browser can't give a location: the last known one, or central Manchester
    static getFallbackLocation() {
        if (this.lastLocation) {
            return this.lastLocation;
        }
        this.warnOnce("We couldn't get your location, so we're showing charge points around Manchester instead.");
        return { latitude: DEFAULT_MAP_COORDINATES[0], longitude: DEFAULT_MAP_COORDINATES[1] };
    }

    static async getLocation() {
        return new Promise((resolve) => {
            if (navigator.geolocation) {
                navigator.geolocation.getCurrentPosition(
                    position => {
                        if (position.coords.accuracy > 1000) {
                            //console.log("Location might not be accurate. Ensure location access is allowed.");
                            this.warnOnce("Location might not be accurate. Ensure location access is allowed.");
                        }
                        const userCoords = {
                            latitude: position.coords.latitude,
                            longitude: position.coords.longitude
                        };
                        this.lastLocation = userCoords;
                        resolve(userCoords);
                    },
                    geoError => {
                        console.error("Error fetching geolocation:", geoError);
                        resolve(this.getFallbackLocation());
                    },
                    { timeout: 10000, maximumAge: 10000 } // Allow slow phones 10 seconds, and reuse a recent location
                );
            } else {
                console.error("Geolocation API not available.");
                resolve(this.getFallbackLocation());
            }
        });
    }
}


// -------------------
// Charge Points Class
// -------------------
    // Manages retrieval and display of charge point data from an API.
    // Tracks and manages parameters like offset, limit, and token.
    // Handles UI elements, inputs, and listeners for search and filtering.
    // Integrates with Map and List views for rendering data.
    // Implements debounced fetching for enhanced search performance.
    // Provides loading feedback and displays results or errors.
    // Updates UI based on fetched data and view type.
    // Uses LocationService for geolocation retrieval.
    // Manages API token fetching, validation, and usage.
    // Handles parameter building and validation for API requests.
// -------------------
class GetChargePoints {
    constructor() {
        this.results = [];
        this.offset = 0;
        this.limit = 10;
        this.radiusValue = null;
        this.hasMoreData = true;
        this.token = null;
        this.isLoading = false;
        this.DEFAULT_HEADERS = {
            'Content-Type': 'application/x-www-form-urlencoded'
        };

        this.initDOMElements();
        this.initEventListeners();
        this.initialiseSliderValues();
    }

    // Initialise DOM elements for easier access
    initDOMElements() {
        this.searchInput = document.getElementById('search');
        this.sortByElement = document.getElementById('sort-by');
        this.orderElement = document.getElementById('order');
        this.radiusSlider = document.getElementById("radiusSlider");
        this.radiusValue = document.getElementById("radius");
        this.costValue = document.getElementById("cost");
        this.costSlider = document.getElementById("costSlider");

        this.chargePointData = document.getElementById('chargePointsList');
        this.mapContainer = document.getElementById('MapContainer');
    }
    getCostValue() {
        const costValue = parseFloat(this.costValue.value);
        return isNaN(costValue) ? null : costValue;
    }

    getRadiusValue() {
        if(Number(this.radiusValue.value)){
            return Number(this.radiusValue.value);
        }
        return null;
    }

    getViewParameterValue() {
        if (getComputedStyle(this.chargePointData).display === "none") {
            return "map";
        } else if (getComputedStyle(this.mapContainer).display === "none") {
            return "list";
        }
    }

    isInputValid(query, sortBy, order, lat, lng, radius, cost) {
        if (query && (typeof query !== 'string' || query.length > 255)) return false;
        if ((lat || lat === 0) && (typeof lat !== 'number' || lat < -90 || lat > 90)) return false;
        if ((lng || lng === 0) && (typeof lng !== 'number' || lng < -180 || lng > 180)) return false;
        return !(radius && (typeof radius !== 'number' || radius <= 0 || radius > 500)) && !(cost && (typeof cost !== 'number' || cost < 0));
    }

    // Get parameters' value from the UI
    async buildParams() {
        const location = await LocationService.getLocation();
        const params = {
            view: this.getViewParameterValue(),
            token: this.token,
            search: this.searchInput.value,
            sortBy: this.sortByElement.value,
            order: this.orderElement.value,
            lat: location.latitude,
            lng: location.longitude,
            offset: this.offset,
            limit: this.limit,
        };

        const radiusValue = this.getRadiusValue();
        if (radiusValue !== null && !isNaN(radiusValue)) {
            params.radius = radiusValue;
        }

        const costValue = this.getCostValue();
        if (costValue !== null && !isNaN(costValue)) {
            params.cost = costValue;
        }

        return params;
    }

    // Validate input parameters for the API request
    validateParams(params) {
        return this.isInputValid(
            params.search,
            params.sortBy,
            params.order,
            params.lat,
            params.lng,
            params.radius
        );
    }
    //  Fetch Token from API
    async fetchToken() {
        try {
            const response = await fetch('./search.php', {
                method: 'POST',
                headers: this.DEFAULT_HEADERS,
                body: 'get_token=true'
            });

            if (!response.ok) {
                const errorMessage = `Error fetching data: ${response.status} ${response.statusText}`;
                throw new Error(errorMessage);
            }

            const tokenData = await response.json();
            this.token = tokenData.token;
            return this.token;
        } catch (error) {
            console.error("Error fetching token:", error);
            return null;
        }
    }

    //  Fetch Token from API if we dont have valid token
    async handleToken() {
        if (!this.token) {
            await this.fetchToken();
        }
        if (!this.token) {
            console.error("Couldn't fetch data because we couldn't obtain a token.");
            throw new Error("Token is missing");
        }
    }

    // Fetch charge points data from the API
    async fetchData() {
        await this.handleToken();
        const params = await this.buildParams();
        if (!this.validateParams(params)) {
            throw new Error("Invalid parameters.");
        }
        if (!this.hasMoreData) {
            return;
        }
        const url = `./search.php?${new URLSearchParams(params).toString()}`;
        try {
            const response = await fetch(url, { headers: this.DEFAULT_HEADERS });
            //console.log(url)
            if (response.status === 404) {
                this.handleView([], "empty");
                return;
            }
            if (response.ok) {
                const results = await response.json();
                this.results = this.results.concat(results.data);
                this.hasMoreData = results.hasMore && results.data.length === this.limit; // A short page is the last one
                this.handleView(results.data, params.view);
            } else {
                throw new Error("Network response was not ok");
            }
        } catch (error) {
            console.error('Error fetching data:', error);
            if (error.message !== "Network response was not ok") {
                alert("There was an error fetching the data. Please try again later.");
            }
        }
    }

    // Update UI based on data and view type
    handleView(data, viewType) {
        if (viewType === "list" || this.getViewParameterValue() === "list") {
            viewManager.currentView.render(data);
        } else if (this.getViewParameterValue() === 'map') {
            viewManager.currentView.updateChargingPoints(data);
        }
    }

    initEventListeners() {
        this.searchInput.addEventListener('input', this.debouncedFetch.bind(this));
        this.radiusSlider.addEventListener('input', () => {
            this.radiusValue.value = (this.radiusSlider.value === "0") ? "All" : this.radiusSlider.value;

            // Update map in real-time as slider is being dragged
            const radiusValue = this.radiusValue.value === "All" ? null : Number(this.radiusValue.value);
            if (this.getViewParameterValue() === 'map' && viewManager.currentView && typeof viewManager.currentView.drawRadiusCircle === "function") {
                const radiusInMeters = radiusValue * 1000;
                viewManager.currentView.drawRadiusCircle(radiusInMeters);
            }
        });
        // Show the chosen maximum cost while the slider is being dragged
        this.costSlider.addEventListener('input', () => {
            this.costValue.value = (this.costSlider.value === "0") ? "None" : Number(this.costSlider.value).toFixed(2);
        });
        const filters = [
            { element: this.orderElement, handler: this.debouncedFetch.bind(this) },
            { element: this.radiusValue, handler: this.debouncedFetch.bind(this) },
            { element: this.costValue, handler: this.debouncedFetch.bind(this) },
            { element: this.sortByElement, handler: this.debouncedFetch.bind(this) },
            { element: this.radiusSlider, handler: this.debouncedFetch.bind(this) },
            { element: this.costSlider, handler: this.debouncedFetch.bind(this) }
        ];
        filters.forEach(filter => {
            filter.element.addEventListener('change', filter.handler);
        });
    }

    // Initialise slider values
    initialiseSliderValues() {
        // Initialise values
        this.radiusSlider.value = "20";  // set the radius low so the map view shows nearby charge points
        this.radiusValue.value = "20";
        this.costSlider.value = "0";
        this.costValue.value = "None";
    }

    // Fetch data with debouncing for better performance
    async debouncedFetch(isNewSearch = true) {
        this.iconElement = document.getElementById('loadingIcon');
        if (this.isLoading) {
            // Don't lose a new search or filter change made while more rows are loading
            if (isNewSearch) setTimeout(() => this.debouncedFetch(), 100);
            return;
        }
        clearTimeout(this.debounceTimer);
        const searchQuery = this.searchInput.value.trim();

        // Reset for new searches
        if (isNewSearch) {
            this.offset = 0;
            this.hasMoreData = true;
            if (this.getViewParameterValue() === 'list' && viewManager.currentView && viewManager.currentView.container) {
                viewManager.currentView.container.innerHTML = '';
            }
        }

        this.debounceTimer = setTimeout(async () => {
            this.isLoading = true;
            if (!isNewSearch) {
                this.offset += this.limit;
            }
            try {
                if (!searchQuery) {
                    this.showLoadingIcon(this.iconElement);
                    await this.fetchData();
                } else if (searchQuery.length < 3 && this.getViewParameterValue() === 'list' && viewManager.currentView && viewManager.currentView.container) {
                    viewManager.currentView.container.innerHTML = 'Your search term is too short. Please enter 3 or more characters.';
                } else if (searchQuery.length >= 3) {
                    this.showLoadingIcon(this.iconElement);
                    await this.fetchData();
                }

            } catch (error) {
                console.error("Error during data fetching:", error);
            } finally {
                this.isLoading = false;
                this.restoreOriginalIcon(this.iconElement);
            }
        }, isNewSearch ? 500 : 0); // Only wait for typing and filters, not for scrolling
    }
    // Show loading icon
    showLoadingIcon(iconElement) {
        iconElement.style.display = 'block';
    }

    // Hide loading icon
    restoreOriginalIcon(iconElement) {
        iconElement.style.display = 'none';
    }
}


// -------------------
// List View Class
// -------------------
    // Manages the list-based display of charge points.
    // Implements infinite scrolling for smooth result loading.
    // Renders charge point information in a tabular format.
    // Handles various result scenarios, including no results found.
    // Provides interactivity by attaching event listeners to rows.
    // Supports opening the contact form with relevant charge point data.
    // Enhances user experience by showcasing vital details.
    // Can optimise resource usage by not loading profile pictures by default.
// -------------------
class ListView {
    constructor() {
        this.container = document.getElementById('chargePointsList');
        this.attachEventListeners();
        this.infiniteScroll();
    }

    // Implement infinite scrolling behavior
    infiniteScroll() {
        document.getElementById('chargePointsList').addEventListener('scroll', (e) => {
            if (e.target.scrollTop > 0 && e.target.scrollHeight - e.target.scrollTop - e.target.clientHeight <= 600 && getChargePoints.hasMoreData) {
                // Fetch the next rows before the user reaches the end
                this.showStatus('Loading more...');
                getChargePoints.debouncedFetch(false);
            }
        });
    }

    // Render the list view based on results
    render(results) {
        // Nothing more to add when scrolling, so keep the rows already shown
        if (results.length === 0 && getChargePoints.offset > 0) {
            this.updateStatus();
            return;
        }
        // If there is no search query and no results
        if (getChargePoints.searchInput.value.trim() === '' && results.length === 0) {
            this.container.innerHTML = '';  // Clear the content or set to some default content
            return;
        }
        // If there are no results
        if (results.length === 0) {
            this.container.innerHTML = `
            <table id="chargePointTable">
                <tbody>
                    <tr><td>No results found</td></tr>
                </tbody>
            </table>
        `;
            return;
        }

        let html = '';
        results.forEach((result, index) => {
            // Use the provided distance directly
            html += `<tr id="row-${getChargePoints.offset + index}" class="result-row">${this.generateRowHTML(result)}</tr>`;
        });

        // If the table with ID 'chargePointTable' exists
        if (this.container.querySelector('#chargePointTable')) {
            this.container.querySelector('#chargePointTable tbody').insertAdjacentHTML('beforeend', html);
        } else {
            html = `
            <table id="chargePointTable">
                <tbody>
                    ${html}
                </tbody>
            </table>
        `;
            this.container.innerHTML = html;
        }
        this.updateStatus();
    }

    // Tell the user how many charge points are shown and whether there are more
    updateStatus() {
        const count = this.container.querySelectorAll('.table-row').length;
        const label = `${count} charge point${count === 1 ? '' : 's'}`;
        this.showStatus(getChargePoints.hasMoreData ? `Showing ${label} - scroll for more &darr;` : `${label} found`);
    }

    showStatus(message) {
        this.container.querySelector('#listStatus')?.remove();
        this.container.insertAdjacentHTML('beforeend', `<p id="listStatus">${message}</p>`);
    }

    // Generate HTML for a single result row
    generateRowHTML(result) {
        return `
        <tr class="table-row" data-chargepoint-id="${result.id}">
            <td class="first-dataset">
                <div class="lender-photo-container">
                    <!-- Can comment it out to use less resources-->
                    <img class="lender-profile-picture" src="${result.profilephoto}" alt="profile picture">
                </div>
            </td>
            <td>${result.address2}</td>
            <td><span class="mobile-th">Street Address:&nbsp</span>${result.address1}</td>
            <td><span class="mobile-th">Postcode:&nbsp</span>${result.postcode}</td>
            <td><span class="mobile-th">Cost:&nbsp</span>£${result.cost}/kWh</td>
            <td><span class="mobile-th">Distance:&nbsp</span>${parseFloat(result.distance).toFixed(2)} KM</td>
        </tr>
    `;
    }

    // Attach click event listeners to each row for opening the contact form
    attachEventListeners() {
        this.container.addEventListener('click', (event) => {
            // Start with the clicked element
            let targetElement = event.target;

            // Traverse up the DOM tree to find the row element that was clicked
            while (targetElement !== this.container && !targetElement.hasAttribute('data-chargepoint-id')) {
                targetElement = targetElement.parentElement;
            }

            // If a row with the charge point ID attribute is found
            if (targetElement && targetElement.hasAttribute('data-chargepoint-id')) {
                // Retrieve the charge point ID and find the corresponding result data
                const chargePointId = parseInt(targetElement.getAttribute('data-chargepoint-id'));
                const clickedResult = getChargePoints.results.find(result => result.id === chargePointId);

                // If the result data is found, open the contact form with the data
                if (clickedResult) {
                    contactForm.open(clickedResult);
                }
            }
        });
    }
}


// ------------------
// Constants & Config
// ------------------
const DEFAULT_MAP_COORDINATES = [53.5, -2.23];
const DEFAULT_MAP_ZOOM = 14;


// -----------------
// MapView Class
// -----------------
    // Manages the map-based display of charge points.
    // Enhances user experience with an interactive map interface.
    // Utilises LocationService for geolocation.
    // Presents charge point markers with relevant information.
    // Allows users to visually explore charge point locations.
    // Provides customisation options for map styles and markers.
    // Holds potential for further features such as route planning.
// -----------------

class MapView {
    // Constants and Static Properties
    static LOCATION_UPDATE_INTERVAL = 1000;  // Update every second
    static instance;

    // Constructor and Initialisation Methods
    constructor() {
        // Singleton pattern
        if (!MapView.instance) {
            this.initialiseProperties();
            this.initMap();
            this.addCenterOnUser();
            this.showUserLocation();
            this.addFullScreenControl();
            this.setupEventListeners();
            MapView.instance = this;
        }
        return MapView.instance;
    }

    initialiseProperties() {
        getChargePoints.fetchData(); //to initially display all charge points (Inside default radius)
        this.map = null;
        this.chargingPoints = [];
        this.userLocation = null;
        this.radiusCircle = null;
        this.shouldCenterOnUser = true;
    }

    initMap() {
        if (this.map) return;
        this.map = L.map('chargePointsMap');
        this.map.setView(DEFAULT_MAP_COORDINATES, DEFAULT_MAP_ZOOM);
        L.tileLayer('https://api.maptiler.com/maps/streets-v2/256/{z}/{x}/{y}.png?key=O2KCgkonIp89HQ9fqoSL',{
            attribution: '&copy; <a href="https://maptiler.com/.">MapTiler</a> contributors'
        }).addTo(this.map);
    }

    setupEventListeners() {
        const events = ['dragstart', 'dblclick', 'mousedown'];
        events.forEach(event => {
            this.map.on(event, this.handleMapInteraction);
        });
    }

    async showUserLocation() {
        try {
            const location = await LocationService.getLocation();
            this.setUserLocation(location);
            this.startLocationUpdates();
        } catch (error) {
            console.error("Error fetching user's location:", error);
        }
    }

    startLocationUpdates() {
        this.locationUpdateInterval = setInterval(async () => {
            try {
                const newLocation = await LocationService.getLocation();
                this.updateUserLocation(newLocation);
            } catch (error) {
                console.error("Location update error:", error);
                this.stopLocationUpdates();
            }
        }, MapView.LOCATION_UPDATE_INTERVAL);
    }

    stopLocationUpdates() {
        if (this.locationUpdateInterval !== null) {
            clearInterval(this.locationUpdateInterval);
            this.locationUpdateInterval = null;
        }
    }

    setUserLocation(coords) {
        const userIcon = L.icon({
            iconUrl: 'images/local/me.png',
            iconSize: [16, 16],
            iconAnchor: [8, 8],
            popupAnchor: [0, -90]
        });
        this.removeUserLocation();
        this.userLocation = L.marker([coords.latitude, coords.longitude], { icon: userIcon }).addTo(this.map);
        if (this.shouldCenterOnUser) {
            this.map.setView([coords.latitude, coords.longitude], 12);
        }
        if (this.radiusValue > 0) {
            const radiusInMeters = this.radiusValue * 1000;
            this.drawRadiusCircle(radiusInMeters);
        }
    }

    removeUserLocation() {
        if (this.userLocation) {
            this.map.removeLayer(this.userLocation);
        }
    }

    addCenterOnUser() {
        const centerButton = L.control({ position: 'bottomright' });

        centerButton.onAdd = () => {
            const div = L.DomUtil.create('div', 'center-button');
            div.innerHTML = '<img id="centerImage" src="images/local/centreMe.svg" alt="Center on Me" title="Center on Me">';
            div.onclick = this.handleCenterOnUser;
            return div;
        };

        centerButton.addTo(this.map);
    }

    handleCenterOnUser = () => {
        if (this.userLocation) {
            this.shouldCenterOnUser = true;
            const userLatLng = this.userLocation.getLatLng();
            this.map.flyTo(userLatLng, 12, {
                padding: [50, 50],
                animate: true,
                duration: 1
            });
        } else {
            alert("Geolocation not available");
        }
    }

    // - When the user clicks on the "Center on Me" button, the map view is centered on the user's location.
    // - If the user initiates a drag event (interacts with the map), the centering behavior is temporarily disabled.
    updateUserLocation(coords) {
        const newLatLng = new L.LatLng(coords.latitude, coords.longitude);
        //const currentZoom = this.map.getZoom(); //can use this to ensure same zoom level is kep while tracking user
        this.userLocation.setLatLng(newLatLng);
        if (this.shouldCenterOnUser) {
            this.map.flyTo(newLatLng, 16);
        }
    }

    handleMapInteraction = () => {
        this.shouldCenterOnUser = false;
    }

    addFullScreenControl() {
        const fullscreenButton = L.control({ position: 'topright' });
        const self = this;
        fullscreenButton.onAdd = function(map) {
            const div = L.DomUtil.create('div', 'fullscreen-button');
            const img = document.createElement('img');
            img.src = 'images/local/fullscreen.svg';
            img.alt = 'Full Screen';
            img.style.cursor = 'pointer';
            img.style.width = '30px';
            img.style.height = '30px';
            div.appendChild(img);

            img.addEventListener('click', function() {
                self.toggleFullScreen();
            });
            return div;
        };
        fullscreenButton.addTo(this.map);
    }

    toggleFullScreen() {
        const mapContainer = this.map.getContainer();
        if (document.fullscreenElement) {
            document.exitFullscreen();
        } else if (mapContainer.requestFullscreen) {
            mapContainer.requestFullscreen();
        }
    }
    generatePopupContent(point) {
        return `${point.address1}, ${point.address2}<br>
                ${point.postcode}<br>
                £${point.cost}/kWh<br> `;
    }

    setBounds(bounds) {
        if (bounds.isValid()) {
            this.map.flyToBounds(bounds, {
                padding: [50, 50],
                animate: true,
                duration: 2.5
            });
        }
    }
    addChargePoint(point) {
        const marker = L.marker([point.lat, point.lng])
            //each markers has click event to open contact form
            .on('click', () => contactForm.open(point))
            .bindPopup(this.generatePopupContent(point), { closeButton: false })
            .on('mouseover', function() { this.openPopup(); })
            .on('mouseout', function() { this.closePopup(); })
            .addTo(this.map);
        this.chargingPoints.push(marker);
    }
    updateChargingPoints(data) {
        this.clearMarkers();
        const bounds = L.latLngBounds();

        data.forEach(point => {
            if (point.lat && point.lng) {
                this.addChargePoint(point);
                bounds.extend([point.lat, point.lng]);
            }
        });
        this.handleMapInteraction();
        this.setBounds(bounds);
    }

    clearMarkers() {
        this.chargingPoints.forEach(marker => this.map.removeLayer(marker));
        this.chargingPoints = [];
    }

    // Draw radius circle on the map around user's current location
    drawRadiusCircle(radius) {
        // console.log("Trying to draw circle with radius:", radius);
        // console.log("User location:", this.userLocation);
        if (this.radiusCircle) {
            this.map.removeLayer(this.radiusCircle);
            this.radiusCircle = null; // Ensure the object is also cleared
        }
        if (this.userLocation && radius > 0) {
            const center = this.userLocation.getLatLng();
            // console.log("Drawing circle at center:", center);
            this.radiusCircle = L.circle(center, {
                radius: radius,
                fillColor: 'red',
                fillOpacity: 0.15,
                weight: 0
            }).addTo(this.map);
        }
    }
}


// -----------------
// ContactForm Class
// -----------------
    // Manages contact form to book a charge point.
    // Supports future expansion for added features such as form submission.
// -----------------

class ContactForm {
    constructor() {
        this.model = document.getElementById("contactFormModel");
        this.bookingForm = document.getElementById("bookingForm");
        this.initEventListeners();
    }

    open(result) {
        document.querySelector('#bookingForm .booking-profile-picture img').src = result.profilephoto;
        document.querySelector('#bookingForm .owner-info p:nth-child(1)').textContent = result.username;
        document.querySelector('#bookingForm .owner-info p:nth-child(2)').textContent = result.address1;
        document.querySelector('#bookingForm .owner-info p:nth-child(3)').textContent = result.address2 +', '+ result.postcode;
        document.querySelector('#bookingForm .owner-info p:nth-child(4)').textContent = `£${result.cost}/kWh`;
        let anchor = document.querySelector('#bookingForm .owner-info a:nth-child(6)');
        //can also provide street address
        anchor.href = `https://www.google.com/maps/place/${result.lat},${result.lng}/`;
        anchor.target = "_blank";
        this.model.style.display = 'block';
    }

    close() {
        this.model.style.display = 'none';
    }

    initEventListeners() {
        // Close the form when the user clicks anywhere outside the model
        window.onclick = (event) => {
            if (event.target === this.model) {
                this.close();
            }
        }
        // "Cancel" button to close the form
        document.querySelector("#contactFormModel button[type='button']").onclick = () => {
            this.close();
        }
        // Submit event listener to the booking form
        this.bookingForm.onsubmit = (event) => {
            event.preventDefault(); // Prevent the default form submission

            // code to handle the actual booking -----?
            this.close(); // Close the contact form model
        }
    }
}

// -----------------
// ViewManager Class
// -----------------
    // Class responsible for managing the switching between list and map views, enhancing user experience and flexibility.
    // Offer benefits such as context switching, data presentation options, and user preference memory.
    // Supports performance optimisation by loading appropriate view and data for the user's needs.
    // Utilises local storage to save and load user's preferred view, maintaining consistency and personalisation.
    // Handles accessibility considerations and allows future expansion to accommodate additional views.
// -----------------
class ViewManager {
    // Class managing the switching between list and map views
    constructor() {
        this.initDOMElements();
        this.attachToggleViewEventListener();
        this.attachSearchScrollEventListener();
        this.attachNavProfile();
        this.loadViewStateFromLocalStorage();
        this.initialiseView();
    }

    initDOMElements() {
        this.chargePointData = document.getElementById('chargePointsList');
        this.mapContainer = document.getElementById('MapContainer');
        this.toggleIcon = document.getElementById('toggleView');
        this.listFilters = document.getElementById('list-filters');
    }
    attachToggleViewEventListener() {
        this.toggleIcon.addEventListener('click', this.toggleView.bind(this));
    }

    attachSearchScrollEventListener() {
        const searchInput = document.getElementById("search");
        searchInput.addEventListener("focus", () => {
            const searchContainer = document.getElementById("charge-point-box");
            searchContainer.scrollIntoView({ behavior: "smooth", block: "start" });
        });
    }

    attachNavProfile() {
        const userProfile = document.querySelector("#user-profile");
        userProfile.addEventListener("click", () => {
            window.location.href = "index.php?page=profile";
        });
    }

    initialiseView() {
        if (this.mapContainer.style.display === 'block') {
            // Initialise the MapView
            this.currentView = new MapView(LocationService);
        } else if (this.chargePointData.style.display === 'block') {
            // Initialise the Pagination
            this.currentView = new ListView();
        }else{
            // Initial Display Settings
            this.chargePointData.style.display = 'block';
            this.listFilters.style.display = 'flex';
            this.mapContainer.style.display = 'none';
            this.currentView = new ListView();
        }
    }
    switchToListView() {
        this.mapContainer.style.display = 'none';
        this.chargePointData.style.display = 'block';
        this.toggleIcon.src = 'images/local/map.svg';
        this.toggleIcon.title = 'Switch to Map View';
        this.toggleIcon.alt = 'Switch to Map View';
        this.listFilters.style.display = "flex";
        this.currentView = new ListView();
    }

    switchToMapView() {
        this.mapContainer.style.display = 'block';
        this.chargePointData.style.display = 'none';
        this.toggleIcon.src = 'images/local/list.svg';
        this.toggleIcon.title = 'Switch to List View';
        this.toggleIcon.alt = 'Switch to List View';
        this.listFilters.style.display = "none";
        this.currentView = new MapView(LocationService);
    }

    toggleView() {
        if (this.mapContainer.style.display === 'block') {
            this.switchToListView();
        } else {
            this.switchToMapView();
        }
        getChargePoints.debouncedFetch(true);
        this.saveViewStateToLocalStorage();
    }
    saveViewStateToLocalStorage() {
        const state = {
            isMapView: this.mapContainer.style.display === 'block'
        };
        localStorage.setItem('viewState', JSON.stringify(state));
    }

    loadViewStateFromLocalStorage() {
        const savedState = localStorage.getItem('viewState');
        if (savedState) {
            const state = JSON.parse(savedState);
            if (state.isMapView) {
                this.switchToMapView();
            } else {
                this.switchToListView();
            }
        }
    }
}



// -------------------
// Initialisation
// -------------------
const contactForm = new ContactForm();
const getChargePoints = new GetChargePoints();
const viewManager = new ViewManager();

// Fill the list as soon as the page opens (the map view loads its own data)
if (getChargePoints.getViewParameterValue() === 'list') {
    getChargePoints.debouncedFetch();
}
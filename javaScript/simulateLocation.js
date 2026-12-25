// ------------------
// Constants & Config
// ------------------
let DEFAULT_MAP_COORDINATES = [53.5, -2.23];
const DEFAULT_MAP_ZOOM = 14;

// -----------------
// Simulate Location
// -----------------
class GLocationService {
    constructor() {
        this.minLatitude = 53.1;
        this.maxLatitude = 53.9;
        this.longitude = -2.23;
        this.currentLatitude = this.minLatitude;
        this.latitudeIncrement = 0.0005; // You can adjust the increment value as needed
    }

    async getLocation() {
        const latitude = this.currentLatitude;
        this.currentLatitude += this.latitudeIncrement;

        if (this.currentLatitude > this.maxLatitude) {
            this.currentLatitude = this.minLatitude;
        }

        return {
            latitude,
            longitude: this.longitude
        };
    }
}

const LocationService = new GLocationService();
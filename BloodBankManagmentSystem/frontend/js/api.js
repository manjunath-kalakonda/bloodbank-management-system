const API_BASE_URL = 'http://localhost/BloodBankManagmentSystem/bloodbank-api/api';

/**
 * Generic API caller
 * @param {string} endpoint - The API endpoint relative to base URl (e.g., '/auth/login')
 * @param {string} method - GET, POST, PUT, DELETE
 * @param {object} body - Optional payload for POST/PUT
 * @returns {Promise<any>}
 */
async function apiCall(endpoint, method = 'GET', body = null) {
    const headers = {
        'Content-Type': 'application/json',
        'Accept': 'application/json'
    };

    // If there's a token, attach it for protected routes
    const token = localStorage.getItem('token');
    if (token) {
        headers['Authorization'] = `Bearer ${token}`;
    }

    const config = {
        method,
        headers
    };

    if (body && (method === 'POST' || method === 'PUT')) {
        config.body = JSON.stringify(body);
    }

    try {
        const response = await fetch(`${API_BASE_URL}${endpoint}`, config);
        const data = await response.json();
        
        if (!response.ok) {
            throw new Error(data.message || data.error || 'API request failed');
        }

        return data;
    } catch (error) {
        console.error('API Error:', error);
        throw error;
    }
}

// Named exports/API services attached to a global object for Vanilla JS
window.API = {
    // Auth
    login: (data) => apiCall('/auth/login', 'POST', data),
    register: (data) => apiCall('/auth/register', 'POST', data),

    // Dashboard Data (Aggregated from distinct endpoints since there's no single /dashboard endpoint)
    // We will do parallel calls in the view layer

    // Donors
    getDonors: () => apiCall('/donors'),
    getDonor: (id) => apiCall(`/donors/${id}`),
    updateDonor: (id, data) => apiCall(`/donors/${id}`, 'PUT', data),

    // Patients
    getPatients: () => apiCall('/patients'),
    getPatient: (id) => apiCall(`/patients/${id}`),
    getPatientHistory: (id) => apiCall(`/patients/${id}/history`),

    // Donations
    getDonations: () => apiCall('/donations'),
    createDonation: (data) => apiCall('/donations', 'POST', data),
    getDonationsByDonor: (id) => apiCall(`/donations/donor/${id}`),

    // Blood Units
    getBloodUnits: () => apiCall('/blood-units'),
    createBloodUnit: (data) => apiCall('/blood-units', 'POST', data),
    getCompatibleUnits: (id, component = '') => {
        const url = `/blood-units/compatible/${id}` + (component ? `?component=${component}` : '');
        return apiCall(url);
    },

    // Transfusions
    getTransfusions: () => apiCall('/transfusions'),
    createTransfusion: (data) => apiCall('/transfusions', 'POST', data),
    getTransfusionsByPatient: (id) => apiCall(`/transfusions/patient/${id}`),

    // Blood Requests
    getBloodRequests: () => apiCall('/blood-requests'),
    getPatientRequests: (id) => apiCall(`/blood-requests/patient/${id}`),
    createBloodRequest: (data) => apiCall('/blood-requests', 'POST', data),
    approveBloodRequest: (id, remarks) => apiCall(`/blood-requests/${id}/approve`, 'PUT', { admin_remarks: remarks }),
    rejectBloodRequest: (id, remarks) => apiCall(`/blood-requests/${id}/reject`, 'PUT', { admin_remarks: remarks }),
};

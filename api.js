// ============================================
// API Functions for PHP MySQL Backend
// ============================================

const API_BASE = ''; // Relative path to PHP files

// Helper function for API calls
async function apiCall(endpoint, method = 'GET', data = null) {
    const options = {
        method: method,
        headers: {
            'Content-Type': 'application/json',
        }
    };
    
    if (data && (method === 'POST' || method === 'PUT')) {
        options.body = JSON.stringify(data);
    }
    
    try {
        const response = await fetch(API_BASE + endpoint, options);
        const result = await response.json();
        
        if (!result.success) {
            throw new Error(result.message || 'API Error');
        }
        
        return result;
    } catch (error) {
        console.error('API Error:', error);
        throw error;
    }
}

// ============================================
// AUTH API
// ============================================

async function login(userId, password) {
    return await apiCall('api_auth.php', 'POST', { userId, password });
}

// ============================================
// STOK API
// ============================================

async function getStok() {
    const result = await apiCall('api_stok.php', 'GET');
    return result.data || [];
}

async function saveStok(stokData) {
    return await apiCall('api_stok.php', 'POST', stokData);
}

async function updateStok(id, stokData) {
    return await apiCall('api_stok.php', 'PUT', { id, ...stokData });
}

async function deleteStokAPI(id) {
    return await apiCall(`api_stok.php?id=${id}`, 'DELETE');
}

// ============================================
// RIWAYAT API
// ============================================

async function getRiwayatPenerimaan() {
    const result = await apiCall('api_riwayat.php?type=penerimaan', 'GET');
    return result.data || [];
}

async function getRiwayatPengiriman() {
    const result = await apiCall('api_riwayat.php?type=pengiriman', 'GET');
    return result.data || [];
}

async function saveRiwayatPenerimaan(data) {
    return await apiCall('api_riwayat.php?type=penerimaan', 'POST', data);
}

async function saveRiwayatPengiriman(data) {
    return await apiCall('api_riwayat.php?type=pengiriman', 'POST', data);
}

async function deleteRiwayatPenerimaan(id) {
    return await apiCall(`api_riwayat.php?type=penerimaan&id=${id}`, 'DELETE');
}

async function deleteRiwayatPengiriman(id) {
    return await apiCall(`api_riwayat.php?type=pengiriman&id=${id}`, 'DELETE');
}

async function deleteRiwayatItem(riwayatId, kodeItem, type) {
    return await apiCall(`api_riwayat_item.php?type=${type}&riwayatId=${riwayatId}&kodeItem=${encodeURIComponent(kodeItem)}`, 'DELETE');
}


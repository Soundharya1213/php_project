<?php
// index.php
Require_once 'config.php';
// For demo, we'll simulate a logged-in user
if (!isset($_SESSION['user_id'])) {
    $_SESSION['user_id'] = 1; // Demo user
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Auto Parts Tracker – Find Nearby Shops</title>
    <link rel="stylesheet" href=https://unpkg.com/leaflet@1.9.4/dist/leaflet.css />
    <style>
    * { margin: 0; padding: 0; box-sizing: border-box; }
        Body { font-family: Arial, sans-serif; background: #f5f5f5; }
        .container { max-width: 1200px; margin: 0 auto; padding: 20px; }
        .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 30px; border-radius: 15px; margin-bottom: 20px; }
        .header h1 { font-size: 28px; margin-bottom: 10px; }
        .content { display: grid; grid-template-columns: 1fr 2fr; gap: 20px; }
        .sidebar { background: white; padding: 20px; border-radius: 15px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); }
        .btn { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border: none; padding: 12px 24px; border-radius: 8px; cursor: pointer; font-size: 14px; width: 100%; }
        .btn:hover { transform: translateY(-2px); transition: 0.2s; }
        .shop-card { background: white; border: 1px solid #e0e0e0; border-radius: 8px; padding: 15px; margin-bottom: 10px; cursor: pointer; }
        .shop-card:hover { border-color: #667eea; box-shadow: 0 2px 8px rgba(102, 126, 234, 0.2); }
        #map { height: 600px; border-radius: 15px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); }
        .status { padding: 12px; border-radius: 8px; margin-bottom: 15px; font-size: 14px; }
        .status.success { background: #d4edda; color: #155724; }
        .status.error { background: #f8d7da; color: #721c24; }
        .status.loading { background: #fff3cd; color: #856404; }
        @media (max-width: 768px) { .content { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1> Auto Parts Tracker</h1>
            <p>Find nearby mechanic shops and spare parts</p>
        </div>
        
        <div class="content">
            <div class="sidebar">
                <div id="status" class="status loading">Getting your location...</div>
                
                <div style="margin-bottom: 15px;">
                    <label>Max Distance (km):</label>
                    <input type="number" id="maxDistance" value="10" min="1" max="50" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 5px;">
                </div>
                
                <button class="btn" onclick="findNearbyShops()"> Find Nearby Shops</button>
                
                <div style="margin-top: 20px;">
                    <h3>Nearby Shops (<span id="shopCount">0</span>)</h3>
                    <div id="shopsList"></div>
                </div>
            </div>
            
            <div id="map"></div>
        </div>
    </div>

    <script src=https://unpkg.com/leaflet@1.9.4/dist/leaflet.js></script>
    <script>
        let map;
        let userMarker;
        let shopMarkers = [];
        let userLocation = null;

        function initMap(lat, lng) {
            if (!map) {
                Map = L.map('map').setView([lat, lng], 13);
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    Attribution: '© OpenStreetMap'
                }).addTo(map);
            } else {
                Map.setView([lat, lng], 13);
            }
        }

        function addUserMarker(lat, lng) {
            if (userMarker) map.removeLayer(userMarker);
            
            const icon = L.divIcon({
                Html: '<div style="background: #667eea; color: white; width: 40px; height: 40px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 20px; border: 3px solid white; box-shadow: 0 2px 8px rgba(0,0,0,0.3);"></div>',
                iconSize: [40, 40],
                iconAnchor: [20, 20]
            });
            
            userMarker = L.marker([lat, lng], { icon }).addTo(map).bindPopup('Your Location').openPopup();
        }

        function addShopMarkers(shops) {
            shopMarkers.forEach(m => map.removeLayer(m));
            shopMarkers = [];

            shops.forEach((shop, i) => {
                const icon = L.divIcon({
                    html: `<div style="background: #28a745; color: white; width: 35px; height: 35px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: bold; border: 2px solid white; box-shadow: 0 2px 8px rgba(0,0,0,0.3);">${i+1}</div>`,
                    iconSize: [35, 35],
                    iconAnchor: [17, 17]
                });

                const marker = L.marker([shop.latitude, shop.longitude], { icon })
                    .addTo(map)
                    .bindPopup(`
                        <div style="min-width: 200px;">
                            <h3>${shop.name}</h3>
                            <p><strong>Distance:</strong> ${shop.distance} km</p>
                            <p><strong>Services:</strong> ${shop.services}</p>
                            <p><strong>Phone:</strong> ${shop.phone}</p>
                            <p><strong>Rating:</strong> ⭐ ${shop.rating}</p>
                        </div>
                    `);
                
                shopMarkers.push(marker);
            });

            updateShopsList(shops);
        }

        function updateShopsList(shops) {
            Document.getElementById('shopCount').textContent = shops.length;
            const list = shops.map((shop, i) => `
                <div class="shop-card" onclick="focusShop(${i})">
                    <div style="font-weight: bold;">${i+1}. ${shop.name}</div>
                    <div style="font-size: 12px; color: #667eea;"> ${shop.distance} km away</div>
                    <div style="font-size: 12px; color: #666;"> ${shop.phone}</div>
                    <div style="font-size: 12px; color: #666;">⭐ ${shop.rating}</div>
                </div>
            `).join('');
            Document.getElementById('shopsList').innerHTML = list;
        }

        function focusShop(index) {
            if (shopMarkers[index]) {
                Map.setView(shopMarkers[index].getLatLng(), 15);
                shopMarkers[index].openPopup();
            }
        }

        async function findNearbyShops() {
            const status = document.getElementById('status');
            
            if (!userLocation) {
                Status.className = 'status loading';
                Status.textContent = 'Getting your location...';
                
                if ("geolocation" in navigator) {
                    Navigator.geolocation.getCurrentPosition(
                        async (position) => {
                            userLocation = {
                                lat: position.coords.latitude,
                                lng: position.coords.longitude
                            };
                            initMap(userLocation.lat, userLocation.lng);
                            addUserMarker(userLocation.lat, userLocation.lng);
                            await fetchNearbyShops();
                        },
                        (error) => {
                            Status.className = 'status error';
                            Status.textContent = 'Location access denied. Using default location.';
                            userLocation = { lat: 28.6139, lng: 77.2090 };
                            initMap(userLocation.lat, userLocation.lng);
                            addUserMarker(userLocation.lat, userLocation.lng);
                            fetchNearbyShops();
                        }
                    );
                } else {
                    userLocation = { lat: 28.6139, lng: 77.2090 };
                    initMap(userLocation.lat, userLocation.lng);
                    addUserMarker(userLocation.lat, userLocation.lng);
                    fetchNearbyShops();
                }
            } else {
                await fetchNearbyShops();
            }
        }

        async function fetchNearbyShops() {
            const status = document.getElementById('status');
            const maxDistance = document.getElementById('maxDistance').value;
            
            try {
                Status.className = 'status loading';
                Status.textContent = 'Searching for nearby shops...';
                
                const response = await fetch('api_nearby_shops.php', {
                    Method: 'POST',
                    Headers: { 'Content-Type': 'application/json' },
                    Body: JSON.stringify({
                        Latitude: userLocation.lat,
                        Longitude: userLocation.lng,
                        Max_distance: maxDistance
                    })
                });
                
                const data = await response.json();
                
                if (data.success) {
                    Status.className = 'status success';
                    Status.textContent = `Found ${data.count} shops nearby!`;
                    addShopMarkers(data.shops);
                } else {
                    Status.className = 'status error';
                    Status.textContent = data.error || 'Error finding shops';
                }
            } catch (error) {
                Status.className = 'status error';
                Status.textContent = 'Error connecting to server';
                Console.error(error);
            }
        }

        // Auto-load on page load
        findNearbyShops();
    </script>
</body>
</html>


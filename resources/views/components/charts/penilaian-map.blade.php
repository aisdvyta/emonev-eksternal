@include('components.charts.map-reset-control')
<script>
    (function() {
        window.initOperatorMap = function() {
            var mapContainer = document.getElementById('map-sebaran');
            if (!mapContainer) return;

            if (window.myMap) {
                if (window.myMap.getContainer() === mapContainer) {
                    setTimeout(function() {
                        window.myMap.invalidateSize();
                    }, 100);
                    return;
                }
                try {
                    window.myMap.remove();
                } catch (e) {
                    console.error("Error removing old map: ", e);
                }
                window.myMap = null;
            }

            var map = L.map('map-sebaran', {
                preferCanvas: true,
                zoomControl: true,
                scrollWheelZoom: false,
                attributionControl: false,
                bounceAtZoomLimits: false
            }).setView(window.MAP_HOME_VIEW.center, window.MAP_HOME_VIEW.zoom);

            window.myMap = map;

            // Tombol reset: kembali ke tampilan awal (didefinisikan di charts/map-reset-control)
            window.addMapResetControl(map);

            L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/Canvas/World_Light_Gray_Base/MapServer/tile/{z}/{y}/{x}', {
                maxZoom: 16,
                crossOrigin: true,
                updateWhenZooming: false,
                updateWhenIdle: true,
                keepBuffer: 2
            }).addTo(map);

            var satkerScores = @json($satkerScores);
            var userSatkerName =
                '{{ $submission && $submission->user ? $submission->user->masterSatker->nama_satker ?? '' : Auth::user()->masterSatker->nama_satker ?? '' }}';
            var cleanUserSatker = userSatkerName.replace('BPS', '').trim().toLowerCase();

            fetch('/data/east-java-districts.geojson')
                .then(response => response.json())
                .then(data => {
                    if (!document.getElementById('map-sebaran') || window.myMap !== map) return;

                    map.invalidateSize();

                    var geojsonLayer = L.geoJSON(data, {
                        style: function(feature) {
                            var rawName = feature.properties.NAME_2;
                            var typeName = feature.properties.TYPE_2 || '';
                            var normName = rawName.trim();
                            if (typeName === 'Kota') {
                                if (normName.startsWith('Kota')) {
                                    normName = 'Kota ' + normName.substring(4).trim();
                                } else {
                                    normName = 'Kota ' + normName;
                                }
                            } else if (typeName === 'Kabupaten') {
                                if (!normName.startsWith('Kabupaten')) {
                                    normName = 'Kabupaten ' + normName;
                                }
                            }
                            var cleanName = rawName.replace(/Kabupaten|Kota/g, '').trim();
                            var satkerData = satkerScores[normName] || satkerScores[rawName];
                            var fillColor = '#94a3b8';
                            var isUserSatker = (normName.toLowerCase() === cleanUserSatker.toLowerCase());

                            if (satkerData && satkerData.score > 0) {
                                fillColor = satkerData.color;
                            }

                            return {
                                fillColor: fillColor,
                                weight: 1.5,
                                opacity: 1,
                                color: 'white',
                                fillOpacity: 0.85
                            };
                        },
                        onEachFeature: function(feature, layer) {
                            var rawName = feature.properties.NAME_2;
                            var typeName = feature.properties.TYPE_2 || '';
                            var normName = rawName.trim();
                            if (typeName === 'Kota') {
                                if (normName.startsWith('Kota')) {
                                    normName = 'Kota ' + normName.substring(4).trim();
                                } else {
                                    normName = 'Kota ' + normName;
                                }
                            } else if (typeName === 'Kabupaten') {
                                if (!normName.startsWith('Kabupaten')) {
                                    normName = 'Kabupaten ' + normName;
                                }
                            }
                            var cleanName = rawName.replace(/Kabupaten|Kota/g, '').trim();
                            var satkerData = satkerScores[normName] || satkerScores[rawName];

                            var scoreVal = '0.00';
                            var statusVal = 'BELUM DINILAI';
                            var colorVal = '#94a3b8';

                            if (satkerData && satkerData.score > 0) {
                                scoreVal = parseFloat(satkerData.score).toFixed(2);
                                statusVal = satkerData.status;
                                colorVal = satkerData.color;
                            }

                            var isUserSatker = (normName.toLowerCase() === cleanUserSatker.toLowerCase());
                            var suffix = isUserSatker ? ' (Anda)' : '';
                            var upper = String(colorVal).toUpperCase();
                            var isPale = upper === '#F7B750';
                            var isLightGreen = upper === '#90CC93';
                            var scoreColor = isPale ? '#B45309' : (isLightGreen ? '#388E3C' : colorVal);
                            var badgeText = isPale ? '#713F12' : (isLightGreen ? '#14532D' : '#FFFFFF');

                            var tooltipContent = `
                        <div class="font-sans text-xs">
                            <div class="font-extrabold text-sm mb-1 text-slate-800">${normName}${suffix}</div>
                            <div class="flex items-center justify-between mb-1.5 gap-4">
                                <span class="text-slate-500 font-medium">Skor Indeks:</span>
                                <span class="font-black text-sm" style="color: ${scoreColor};">${scoreVal}</span>
                            </div>
                            <div class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-bold uppercase tracking-wider mb-2" style="background-color: ${colorVal}; color: ${badgeText};">
                                ${statusVal}
                            </div>
                        </div>
                    `;

                            layer.bindTooltip(tooltipContent, {
                                className: 'custom-tooltip',
                                direction: 'auto',
                                sticky: true
                            });

                            layer.on({
                                mouseover: function(e) {
                                    var lyr = e.target;
                                    lyr.setStyle({
                                        fillOpacity: 0.9,
                                        weight: 2.5,
                                        color: '#334155'
                                    });
                                    if (!L.Browser.ie && !L.Browser.opera && !L.Browser.edge) {
                                        lyr.bringToFront();
                                    }
                                },
                                mouseout: function(e) {
                                    geojsonLayer.resetStyle(e.target);
                                },
                                click: function(e) {
                                    if (isUserSatker) {
                                        map.fitBounds(e.target.getBounds(), {
                                            padding: [30, 30]
                                        });
                                    }
                                }
                            });

                            if (isUserSatker) {
                                var bounds = layer.getBounds();
                                var center = bounds.getCenter();
                                var redPinIcon = L.divIcon({
                                    className: '',
                                    html: '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="32" viewBox="0 0 24 32"><path d="M12 0C7.16 0 3.2 3.96 3.2 8.8c0 6.6 8.8 21.2 8.8 21.2s8.8-14.6 8.8-21.2C20.8 3.96 16.84 0 12 0zm0 13.2a4.4 4.4 0 1 1 0-8.8 4.4 4.4 0 0 1 0 8.8z" fill="#E82D1F"/><circle cx="12" cy="8.8" r="3" fill="white"/></svg>',
                                    iconSize: [24, 32],
                                    iconAnchor: [12, 32],
                                    popupAnchor: [0, -32]
                                });
                                L.marker(center, {
                                        icon: redPinIcon,
                                        zIndexOffset: 1000
                                    })
                                    .bindTooltip(
                                        '<strong style="color:#E82D1F;">📍 Wilayah Anda: ' +
                                        normName + '</strong>', {
                                            className: 'custom-tooltip',
                                            direction: 'top',
                                            permanent: false
                                        })
                                    .addTo(map);
                            }
                        }
                    }).addTo(map);

                    map.setView(window.MAP_HOME_VIEW.center, window.MAP_HOME_VIEW.zoom);

                    setTimeout(function() {
                        map.invalidateSize();
                    }, 200);
                });
        };

        setTimeout(function() {
            window.initOperatorMap();
        }, 150);

        if (window.mapNavigatedListener) {
            document.removeEventListener('livewire:navigated', window.mapNavigatedListener);
        }
        window.mapNavigatedListener = function() {
            setTimeout(function() {
                window.initOperatorMap();
            }, 150);
        };
        document.addEventListener('livewire:navigated', window.mapNavigatedListener);
    })();
</script>

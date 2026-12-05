{{--
    Dipakai bersama oleh peta Leaflet SAQ Review, Penilaian Akhir (operator) dan Evaluator.
    - window.MAP_HOME_VIEW : tampilan awal peta Jawa Timur (satu-satunya tempat koordinat & zoom awal).
    - window.addMapResetControl(map) : memasang tombol "Kembali ke tampilan awal" di pojok kiri atas peta.
    Di-include tepat sebelum <script> peta, jadi selalu sudah terdefinisi saat peta dibuat.
--}}
<script>
    window.MAP_HOME_VIEW = window.MAP_HOME_VIEW || { center: [-7.5360, 112.2384], zoom: 8 };

    if (typeof window.addMapResetControl !== 'function') {
        window.addMapResetControl = function (map) {
            var home = window.MAP_HOME_VIEW;
            var ResetViewControl = L.Control.extend({
                options: { position: 'topleft' },
                onAdd: function (m) {
                    var wrap = L.DomUtil.create('div', 'leaflet-bar leaflet-control');
                    var btn = L.DomUtil.create('a', '', wrap);
                    btn.href = '#';
                    btn.title = 'Kembali ke tampilan awal';
                    btn.setAttribute('role', 'button');
                    btn.setAttribute('aria-label', 'Kembali ke tampilan awal');
                    btn.style.display = 'flex';
                    btn.style.alignItems = 'center';
                    btn.style.justifyContent = 'center';
                    btn.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12a9 9 0 1 0 3-6.7"/><polyline points="3 3 3 9 9 9"/></svg>';
                    L.DomEvent.disableClickPropagation(wrap);
                    L.DomEvent.on(btn, 'click', function (e) {
                        L.DomEvent.preventDefault(e);
                        m.closePopup();
                        var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                        var icon = btn.querySelector('svg');
                        if (icon && !reduce) {
                            icon.style.transition = 'none';
                            icon.style.transform = 'rotate(0deg)';
                            void icon.offsetWidth; // restart animasi bila diklik berulang
                            icon.style.transition = 'transform 0.6s cubic-bezier(0.22, 1, 0.36, 1)';
                            icon.style.transform = 'rotate(-360deg)';
                        }
                        if (reduce) {
                            m.setView(home.center, home.zoom);
                        } else {
                            m.flyTo(home.center, home.zoom, { duration: 0.8, easeLinearity: 0.25 });
                        }
                    });
                    return wrap;
                }
            });
            map.addControl(new ResetViewControl());
        };
    }
</script>

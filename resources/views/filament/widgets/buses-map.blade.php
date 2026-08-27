<script>
document.addEventListener("livewire:navigated", function () {

    var map = L.map('map').setView([33.51, 36.28], 12);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 18,
    }).addTo(map);

    L.marker([33.51, 36.28]).addTo(map).bindPopup("Test Marker");
});
</script>
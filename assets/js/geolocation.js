// ============================================================
// GMS — Geolocation Capture (Objective 1)
//
// Used on: seller/listing_add.php, seller/listing_edit.php,
//          seller/profile.php, buyer/dashboard.php, index.php
//
// Looks for:
//   #detectLocationBtn  — trigger button
//   #listing_lat / #profile_lat / #user_lat  — lat input
//   #listing_lon / #profile_lon / #user_lon  — lon input
//   #location_status    — status message span
// ============================================================

(function () {
  const btn = document.getElementById("detectLocationBtn");
  const status = document.getElementById("location_status");

  if (!btn) return; // Page doesn't have location detection

  // Determine which lat/lon fields to populate
  function getLatField() {
    return (
      document.getElementById("listing_lat") ||
      document.getElementById("profile_lat") ||
      document.getElementById("user_lat")
    );
  }

  function getLonField() {
    return (
      document.getElementById("listing_lon") ||
      document.getElementById("profile_lon") ||
      document.getElementById("user_lon")
    );
  }

  function setStatus(msg, isError) {
    if (!status) return;
    status.textContent = msg;
    status.style.color = isError ? "#D32F2F" : "#2E7D32";
  }

  btn.addEventListener("click", function () {
    if (!navigator.geolocation) {
      setStatus(
        "Geolocation is not supported by your browser. Please enter coordinates manually.",
        true,
      );
      return;
    }

    btn.disabled = true;
    btn.textContent = "⏳ Detecting...";
    setStatus("Requesting location...", false);

    navigator.geolocation.getCurrentPosition(
      // Success
      function (position) {
        const lat = position.coords.latitude.toFixed(6);
        const lon = position.coords.longitude.toFixed(6);

        const latField = getLatField();
        const lonField = getLonField();

        if (latField) latField.value = lat;
        if (lonField) lonField.value = lon;

        setStatus("✅ Location detected: " + lat + ", " + lon, false);
        btn.disabled = false;
        btn.textContent = "📍 Detect My Location";
      },
      // Error
      function (error) {
        let message =
          "Could not detect location. Please enter coordinates manually.";
        if (error.code === error.PERMISSION_DENIED) {
          message =
            "Location permission denied. Please enter coordinates manually.";
        } else if (error.code === error.POSITION_UNAVAILABLE) {
          message = "Location unavailable. Please enter coordinates manually.";
        } else if (error.code === error.TIMEOUT) {
          message =
            "Location request timed out. Please try again or enter manually.";
        }
        setStatus(message, true);
        btn.disabled = false;
        btn.textContent = "📍 Detect My Location";
      },
      // Options
      {
        enableHighAccuracy: true,
        timeout: 10000,
        maximumAge: 0,
      },
    );
  });
})();
